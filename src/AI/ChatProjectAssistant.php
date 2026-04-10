<?php

namespace App\AI;

require_once __DIR__ . '/GeminiClient.php';
require_once __DIR__ . '/../Production/ComponentGenerator.php';
require_once __DIR__ . '/../Production/QRService.php';

class ChatProjectAssistant {
    private $gemini;
    private $pdo;
    
    const STAGES = ['chat', 'image_analysis', 'validation', 'project', 'viewer', 'production', 'assembly'];

    public function __construct($gemini, $pdo) {
        $this->gemini = $gemini;
        $this->pdo = $pdo;
    }

    /**
     * Main entry point: processes a user message within a session.
     */
    public function processMessage($sessionId, $userMessage, $imageBase64 = null) {
        try {
            // Load or create conversation session
            $conversation = $this->loadOrCreateSession($sessionId);
            $stage = $conversation['stage'];
            $collectedData = json_decode($conversation['collected_data'] ?? '{}', true) ?: [];
            $messages = json_decode($conversation['messages'] ?? '[]', true) ?: [];

            // Store user message
            $messages[] = ['role' => 'user', 'content' => $userMessage, 'timestamp' => date('c')];

            // Handle image if provided
            if ($imageBase64) {
                $collectedData['has_image'] = true;
                $collectedData['image_data'] = $imageBase64;
            }

            // Route to stage handler
            $result = $this->handleStage($stage, $userMessage, $collectedData, $messages, $imageBase64);

            // Store AI response message
            $messages[] = ['role' => 'ai', 'content' => $result['message'], 'timestamp' => date('c')];

            // Update conversation in DB
            $this->updateSession($sessionId, $result['next_stage'] ?? $stage, $collectedData, $messages, $result['project_id'] ?? $conversation['project_id']);

            return [
                'status' => 'success',
                'stage' => $result['next_stage'] ?? $stage,
                'message' => $result['message'],
                'data' => $result['data'] ?? null,
                'questions' => $result['questions'] ?? [],
                'suggestions' => $result['suggestions'] ?? [],
                'progress' => $this->getProgress($result['next_stage'] ?? $stage)
            ];

        } catch (\Throwable $e) {
            return [
                'status' => 'error',
                'stage' => $stage ?? 'chat',
                'message' => 'Ocorreu um erro: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Route message to the correct stage handler.
     */
    private function handleStage($stage, $message, &$data, $messages, $imageBase64 = null) {
        switch ($stage) {
            case 'chat':
                return $this->handleChat($message, $data, $messages, $imageBase64);
            case 'image_analysis':
                return $this->handleImageAnalysis($data, $messages);
            case 'validation':
                return $this->handleValidation($message, $data, $messages);
            case 'project':
                return $this->handleProjectGeneration($data, $messages);
            case 'viewer':
                return $this->handleViewer($data);
            case 'production':
                return $this->handleProduction($data);
            case 'assembly':
                return $this->handleAssembly($data);
            default:
                return $this->handleChat($message, $data, $messages, $imageBase64);
        }
    }

    // ─────────────────────────────────────────────
    // STAGE 1: CHAT (Intelligent Data Collection)
    // ─────────────────────────────────────────────
    private function handleChat($message, &$data, $messages, $imageBase64 = null) {
        // Parse what info we already have
        $hasEnvironment = !empty($data['environment_type']);
        $hasFurniture   = !empty($data['furniture_type']);
        $hasMeasures    = !empty($data['measures']);

        // Use Gemini to intelligently parse the user's message and extract data
        $extractPrompt = "Você é um projetista de marcenaria planejada conduzindo uma conversa inteligente.
Analise a mensagem do usuário e extraia informações sobre o projeto.

DADOS JÁ COLETADOS:
" . json_encode($data, JSON_UNESCAPED_UNICODE) . "

REGRAS:
1. Extraia dados mencionados (tipo ambiente, tipo móvel, medidas, preferências)
2. Identifique o que AINDA FALTA coletar
3. Gere no máximo 3 perguntas objetivas e adaptativas
4. Se o usuário enviou imagem, reconheça e sugira continuar para análise
5. Se já temos ambiente + móvel + medidas, sugira ir para validação
6. Seja amigável e profissional

Retorne JSON:
{
  \"extracted\": {\"environment_type\": \"...\", \"furniture_type\": \"...\", \"measures\": {\"width\": 0, \"height\": 0, \"depth\": 0}, \"preferences\": {\"style\": \"\", \"colors\": \"\", \"material\": \"\"}},
  \"message\": \"sua mensagem ao usuario\",
  \"questions\": [\"pergunta 1\", \"pergunta 2\"],
  \"suggestions\": [\"resposta sugerida 1\", \"resposta sugerida 2\"],
  \"ready_for_next\": false
}

IMPORTANTE: 
- Campos que você NÃO conseguiu extrair devem ficar como null
- \"ready_for_next\" = true SOMENTE quando tivermos: tipo de ambiente, tipo de móvel e medidas básicas
- Medidas em milímetros (se o usuário deu em cm, converta)";

        $response = $this->gemini->conversationalResponse($extractPrompt, $message, array_slice($messages, -6));
        $text = $this->gemini->extractText($response);
        
        if (!$text) {
            $apiError = $response['error'] ?? 'Não foi possível extrair a resposta da IA.';
            $apiErrorStr = is_array($apiError) ? json_encode($apiError) : $apiError;
            return [
                'message' => 'Desculpe, houve um problema na API do Gemini: ' . $apiErrorStr . '. Verifique sua chave de API e tente novamente.',
                'questions' => [],
                'suggestions' => ['Tentar novamente']
            ];
        }

        $parsed = json_decode($text, true);
        if (!$parsed) {
            // Try to extract JSON from response
            if (preg_match('/\{.*\}/s', $text, $matches)) {
                $parsed = json_decode($matches[0], true);
            }
        }

        if (!$parsed) {
            return [
                'message' => 'Olá! Sou seu projetista virtual. Me conte sobre o ambiente que deseja projetar. Qual é o tipo de ambiente?',
                'questions' => ['Que tipo de ambiente deseja projetar?'],
                'suggestions' => ['Cozinha', 'Quarto', 'Banheiro', 'Sala / Painel']
            ];
        }

        // Merge extracted data
        $extracted = $parsed['extracted'] ?? [];
        foreach ($extracted as $key => $value) {
            if ($value !== null && $value !== '' && $value !== 0) {
                $data[$key] = $value;
            }
        }

        // Check if image was provided => go to image analysis
        if ($imageBase64 && !empty($data['has_image'])) {
            return [
                'message' => $parsed['message'] ?? 'Recebi a imagem do ambiente! Vou analisá-la agora para identificar pontos importantes.',
                'questions' => [],
                'suggestions' => ['Continuar análise'],
                'next_stage' => 'image_analysis'
            ];
        }

        // Check if ready to advance
        $readyForNext = $parsed['ready_for_next'] ?? false;
        if ($readyForNext && !empty($data['environment_type']) && !empty($data['furniture_type']) && !empty($data['measures'])) {
            return [
                'message' => $parsed['message'] ?? 'Ótimo! Tenho todas as informações essenciais. Vamos validar antes de gerar o projeto.',
                'questions' => [],
                'suggestions' => ['Confirmar e validar', 'Adicionar mais detalhes'],
                'next_stage' => 'validation'
            ];
        }

        return [
            'message' => $parsed['message'] ?? 'Me conte mais sobre o projeto.',
            'questions' => $parsed['questions'] ?? [],
            'suggestions' => $parsed['suggestions'] ?? []
        ];
    }

    // ─────────────────────────────────────────────
    // STAGE 2: IMAGE ANALYSIS
    // ─────────────────────────────────────────────
    private function handleImageAnalysis(&$data, $messages) {
        if (empty($data['image_data'])) {
            return [
                'message' => 'Não recebi nenhuma imagem. Deseja enviar uma foto do ambiente ou continuar sem imagem?',
                'questions' => [],
                'suggestions' => ['Enviar foto', 'Continuar sem foto'],
                'next_stage' => 'chat'
            ];
        }

        $response = $this->gemini->analyzeEnvironmentImage($data['image_data']);
        $text = $this->gemini->extractText($response);

        if (!$text) {
            return [
                'message' => 'Não consegui analisar a imagem completamente. Vamos continuar com as informações que temos.',
                'questions' => [],
                'suggestions' => ['Continuar'],
                'next_stage' => 'validation'
            ];
        }

        $analysis = json_decode($text, true);
        if (!$analysis) {
            if (preg_match('/\{.*\}/s', $text, $matches)) {
                $analysis = json_decode($matches[0], true);
            }
        }

        // Store analysis results
        $data['image_analysis'] = $analysis ?: [];
        
        // If estimated dimensions were detected, store them
        if (!empty($analysis['estimated_dimensions'])) {
            if (empty($data['measures'])) {
                $data['measures'] = $analysis['estimated_dimensions'];
            }
        }

        // Remove raw image data to save space
        unset($data['image_data']);

        $summaryParts = [];
        if (!empty($analysis['walls'])) $summaryParts[] = count($analysis['walls']) . " parede(s) identificada(s)";
        if (!empty($analysis['doors'])) $summaryParts[] = count($analysis['doors']) . " porta(s)";
        if (!empty($analysis['windows'])) $summaryParts[] = count($analysis['windows']) . " janela(s)";
        if (!empty($analysis['outlets'])) $summaryParts[] = count($analysis['outlets']) . " ponto(s) elétrico(s)";
        if (!empty($analysis['plumbing'])) $summaryParts[] = count($analysis['plumbing']) . " ponto(s) hidráulico(s)";
        if (!empty($analysis['obstacles'])) $summaryParts[] = count($analysis['obstacles']) . " obstáculo(s)";

        $summary = implode(', ', $summaryParts);
        $style = $analysis['style'] ?? 'indefinido';
        $obs = $analysis['observations'] ?? '';

        $msg = "📸 **Análise da imagem concluída!**\n\n";
        $msg .= "🔍 Encontrei: $summary.\n";
        $msg .= "🎨 Estilo detectado: **$style**\n";
        if ($obs) $msg .= "📝 Observações: $obs\n";
        $msg .= "\nVamos validar as informações antes de gerar o projeto?";

        return [
            'message' => $msg,
            'data' => ['image_analysis' => $analysis],
            'questions' => [],
            'suggestions' => ['Validar e continuar', 'Corrigir informações'],
            'next_stage' => 'validation'
        ];
    }

    // ─────────────────────────────────────────────
    // STAGE 3: VALIDATION
    // ─────────────────────────────────────────────
    private function handleValidation($message, &$data, $messages) {
        // If user says to proceed
        $proceedKeywords = ['confirmar', 'confirmo', 'sim', 'ok', 'validar', 'continuar', 'gerar', 'prosseguir', 'aprovar', 'correto'];
        $lowerMessage = mb_strtolower(trim($message));
        
        $shouldProceed = false;
        foreach ($proceedKeywords as $kw) {
            if (strpos($lowerMessage, $kw) !== false) {
                $shouldProceed = true;
                break;
            }
        }

        if ($shouldProceed) {
            return [
                'message' => "✅ Projeto validado! Gerando o projeto 3D agora... Isso pode levar alguns segundos. ⏳",
                'questions' => [],
                'suggestions' => [],
                'next_stage' => 'project'
            ];
        }

        // Build validation summary
        $env = $data['environment_type'] ?? 'Não informado';
        $furn = $data['furniture_type'] ?? 'Não informado';
        $measures = $data['measures'] ?? [];
        $prefs = $data['preferences'] ?? [];
        $imgAnalysis = $data['image_analysis'] ?? null;

        $w = $measures['width'] ?? '?';
        $h = $measures['height'] ?? '?';
        $d = $measures['depth'] ?? '?';

        $msg = "📋 **Resumo do Projeto para Validação:**\n\n";
        $msg .= "🏠 **Ambiente:** $env\n";
        $msg .= "🪑 **Tipo de Móvel:** $furn\n";
        $msg .= "📏 **Medidas:** {$w}mm (L) x {$h}mm (A) x {$d}mm (P)\n";
        
        if (!empty($prefs['style'])) $msg .= "🎨 **Estilo:** " . $prefs['style'] . "\n";
        if (!empty($prefs['material'])) $msg .= "🪵 **Material:** " . $prefs['material'] . "\n";
        if (!empty($prefs['colors'])) $msg .= "🎨 **Cores:** " . $prefs['colors'] . "\n";
        
        if ($imgAnalysis) {
            $msg .= "\n📸 **Análise da Imagem:**\n";
            if (!empty($imgAnalysis['obstacles'])) {
                $msg .= "⚠️ Obstáculos: " . implode(', ', array_column($imgAnalysis['obstacles'], 'description')) . "\n";
            }
        }

        $msg .= "\n**Está tudo correto?** Se houver algo para corrigir, me diga. Caso contrário, confirme para eu gerar o projeto.";

        // Check for inconsistencies
        $warnings = [];
        if ($w !== '?' && $w < 300) $warnings[] = "⚠️ Largura muito pequena ({$w}mm). Confirma?";
        if ($h !== '?' && $h > 3500) $warnings[] = "⚠️ Altura muito grande ({$h}mm). O padrão de pé direito é 2600-2800mm.";

        if (!empty($warnings)) {
            $msg .= "\n\n🚨 **Alertas detectados:**\n" . implode("\n", $warnings);
        }

        return [
            'message' => $msg,
            'data' => ['summary' => $data],
            'questions' => [],
            'suggestions' => ['✅ Confirmar e gerar projeto', '✏️ Corrigir medidas', '➕ Adicionar detalhes']
        ];
    }

    // ─────────────────────────────────────────────
    // STAGE 4: PROJECT GENERATION
    // ─────────────────────────────────────────────
    private function handleProjectGeneration(&$data, $messages) {
        $env = $data['environment_type'] ?? 'ambiente';
        $furn = $data['furniture_type'] ?? 'móvel planejado';
        $measures = $data['measures'] ?? ['width' => 3000, 'height' => 2600, 'depth' => 2000];
        $prefs = $data['preferences'] ?? [];

        $description = "$furn para $env";
        if (!empty($prefs['style'])) $description .= ", estilo " . $prefs['style'];
        if (!empty($prefs['material'])) $description .= ", material " . $prefs['material'];
        if (!empty($prefs['colors'])) $description .= ", cores " . $prefs['colors'];

        $dimensions = ($measures['width'] ?? 3000) . "x" . ($measures['height'] ?? 2600) . "x" . ($measures['depth'] ?? 2000);

        // Use existing image for inspiration if available
        $imageBase64 = $data['image_data'] ?? null;

        // Generate 3D Scene via Gemini
        $aiResponse = $this->gemini->generate3DScene($description, $dimensions, $imageBase64);

        if (isset($aiResponse['error'])) {
            return [
                'message' => "❌ Erro ao gerar o projeto: " . $aiResponse['error'] . "\nDeseja tentar novamente?",
                'questions' => [],
                'suggestions' => ['Tentar novamente', 'Ajustar dados']
            ];
        }

        $jsonContent = $this->gemini->extractText($aiResponse);
        if (!$jsonContent) {
            return [
                'message' => "❌ A IA não retornou dados válidos. Vamos tentar novamente?",
                'suggestions' => ['Tentar novamente']
            ];
        }

        // Clean and parse JSON
        $jsonContent = preg_replace('/```json\n?|```/', '', $jsonContent);
        if (preg_match('/\{.*\}/s', $jsonContent, $matches)) $jsonContent = $matches[0];
        $sceneData = json_decode($jsonContent, true);

        if (!$sceneData) {
            return [
                'message' => "❌ JSON inválido retornado pela IA. Tentando novamente...",
                'suggestions' => ['Tentar novamente']
            ];
        }

        // Save project to database
        $stmt = $this->pdo->prepare("INSERT INTO projects (name, description, dimensions, scene_json, status) VALUES (?, ?, ?, ?, 'budget')");
        $projectName = ucfirst($furn) . " - " . ucfirst($env);
        $stmt->execute([$projectName, $description, $dimensions, json_encode($sceneData)]);
        $projectId = $this->pdo->lastInsertId();

        $data['project_id'] = $projectId;
        $data['scene_data'] = $sceneData;

        $objectCount = count($sceneData['objects'] ?? []);
        $msg = "🎉 **Projeto gerado com sucesso!**\n\n";
        $msg .= "📦 **$projectName** (ID: #$projectId)\n";
        $msg .= "🧩 $objectCount componente(s) no projeto\n";
        $msg .= "📐 Dimensões da sala: $dimensions mm\n\n";
        $msg .= "Deseja visualizar o projeto 3D ou ir direto para a produção?";

        return [
            'message' => $msg,
            'data' => [
                'project_id' => $projectId,
                'scene_data' => $sceneData
            ],
            'questions' => [],
            'suggestions' => ['👁️ Ver Projeto 3D', '🏭 Ir para Produção', '✏️ Ajustar projeto'],
            'next_stage' => 'viewer',
            'project_id' => $projectId
        ];
    }

    // ─────────────────────────────────────────────
    // STAGE 5: VIEWER
    // ─────────────────────────────────────────────
    private function handleViewer(&$data) {
        $projectId = $data['project_id'] ?? null;
        if (!$projectId) {
            return [
                'message' => "Nenhum projeto encontrado. Vamos gerar um primeiro?",
                'next_stage' => 'project',
                'suggestions' => ['Gerar projeto']
            ];
        }

        $viewerUrl = "public/viewer.html?p=$projectId";

        $msg = "🖥️ **Visualização 3D pronta!**\n\n";
        $msg .= "🔗 [Abrir Visualizador 3D]($viewerUrl)\n\n";
        $msg .= "Você pode rotacionar, dar zoom e inspecionar cada peça.\n";
        $msg .= "Quando estiver satisfeito, podemos seguir para o plano de produção.";

        return [
            'message' => $msg,
            'data' => [
                'viewer_url' => $viewerUrl,
                'mobile_ready' => true
            ],
            'suggestions' => ['🏭 Gerar Plano de Produção', '✏️ Ajustar projeto', '📤 Compartilhar link'],
            'next_stage' => 'production'
        ];
    }

    // ─────────────────────────────────────────────
    // STAGE 6: PRODUCTION
    // ─────────────────────────────────────────────
    private function handleProduction(&$data) {
        $projectId = $data['project_id'] ?? null;
        $sceneData = $data['scene_data'] ?? null;

        if (!$projectId || !$sceneData) {
            return [
                'message' => "Projeto não encontrado. Preciso gerar o projeto primeiro.",
                'next_stage' => 'project',
                'suggestions' => ['Gerar projeto']
            ];
        }

        // Generate components using ComponentGenerator
        $objects = $sceneData['objects'] ?? [];
        $pieces = [];
        $materials = [];

        foreach ($objects as $obj) {
            $type = $obj['type'] ?? 'generic';
            if ($type === 'void' || $type === 'hardware') continue;
            
            $w = (float)($obj['dimensions']['w'] ?? 0);
            $h = (float)($obj['dimensions']['h'] ?? 0);
            $d = (float)($obj['dimensions']['d'] ?? 0);
            $mat = $obj['material'] ?? 'MDF 18mm';

            if (!in_array($mat, $materials)) $materials[] = $mat;

            if ($type === 'cabinet') {
                $pieces[] = ['name' => 'Lateral Esquerda (' . $obj['id'] . ')', 'w' => $d, 'h' => $h, 'material' => $mat, 'edge' => '1 lado longo'];
                $pieces[] = ['name' => 'Lateral Direita (' . $obj['id'] . ')', 'w' => $d, 'h' => $h, 'material' => $mat, 'edge' => '1 lado longo'];
                $pieces[] = ['name' => 'Base (' . $obj['id'] . ')', 'w' => max(1, $w - 36), 'h' => $d, 'material' => $mat, 'edge' => '1 lado frontal'];
                $pieces[] = ['name' => 'Tampo (' . $obj['id'] . ')', 'w' => max(1, $w - 36), 'h' => $d, 'material' => $mat, 'edge' => '1 lado frontal'];
                $pieces[] = ['name' => 'Fundo (' . $obj['id'] . ')', 'w' => max(1, $w - 10), 'h' => max(1, $h - 10), 'material' => 'MDF 3mm', 'edge' => 'nenhum'];
                $pieces[] = ['name' => 'Porta (' . $obj['id'] . ')', 'w' => max(1, $w - 4), 'h' => max(1, $h - 4), 'material' => $mat, 'edge' => '4 lados'];
            } else {
                $pieces[] = ['name' => 'Peça Principal (' . $obj['id'] . ')', 'w' => $w, 'h' => $h, 'material' => $mat, 'edge' => '4 lados'];
            }
        }

        // Save components to DB
        $compStmt = $this->pdo->prepare("INSERT INTO components (project_id, name, width, height, material, status) VALUES (?, ?, ?, ?, ?, 'waiting')");
        foreach ($pieces as $p) {
            if ($p['w'] > 0 && $p['h'] > 0) {
                $compStmt->execute([$projectId, $p['name'], $p['w'], $p['h'], $p['material']]);
            }
        }

        $data['pieces'] = $pieces;
        $data['materials'] = $materials;

        $msg = "🏭 **Plano de Produção Gerado!**\n\n";
        $msg .= "📦 **" . count($pieces) . " peças** para corte\n";
        $msg .= "🪵 **Materiais:** " . implode(', ', $materials) . "\n\n";
        $msg .= "| # | Peça | Largura | Altura | Material | Borda |\n";
        $msg .= "|---|------|---------|--------|----------|-------|\n";
        
        foreach ($pieces as $i => $p) {
            $num = $i + 1;
            $msg .= "| $num | {$p['name']} | {$p['w']}mm | {$p['h']}mm | {$p['material']} | {$p['edge']} |\n";
        }

        $msg .= "\nDeseja gerar as etiquetas QR e o mapa de montagem?";

        return [
            'message' => $msg,
            'data' => [
                'cutting_plan' => $pieces,
                'materials' => $materials,
                'total_pieces' => count($pieces)
            ],
            'suggestions' => ['📱 Gerar QR Codes + Montagem', '🖨️ Imprimir plano de corte'],
            'next_stage' => 'assembly'
        ];
    }

    // ─────────────────────────────────────────────
    // STAGE 7: ASSEMBLY
    // ─────────────────────────────────────────────
    private function handleAssembly(&$data) {
        $projectId = $data['project_id'] ?? null;
        if (!$projectId) {
            return [
                'message' => "Projeto não encontrado.",
                'next_stage' => 'chat',
                'suggestions' => ['Começar novo projeto']
            ];
        }

        // Get all components for this project
        $stmt = $this->pdo->prepare("SELECT id, name, width, height, material FROM components WHERE project_id = ?");
        $stmt->execute([$projectId]);
        $components = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        // Generate QR codes for each component
        $qrCodes = [];
        $mapping3D = [];
        $updateStmt = $this->pdo->prepare("UPDATE components SET qr_code_id = ? WHERE id = ?");

        foreach ($components as $comp) {
            $qrId = \App\Production\QRService::generateId($projectId, $comp['id']);
            $viewerUrl = \App\Production\QRService::getViewerUrl($qrId);
            
            $updateStmt->execute([$qrId, $comp['id']]);

            $qrCodes[] = [
                'component_id' => $comp['id'],
                'component_name' => $comp['name'],
                'qr_code_id' => $qrId,
                'viewer_url' => $viewerUrl
            ];

            $mapping3D[$qrId] = [
                'component_name' => $comp['name'],
                'dimensions' => ['w' => $comp['width'], 'h' => $comp['height']],
                'material' => $comp['material'],
                'instruction' => $this->getAssemblyInstruction($comp['name'])
            ];
        }

        $projectUUID = sprintf('MR-%04d-%s', $projectId, substr(md5($projectId . date('Ymd')), 0, 6));

        $msg = "🔧 **Montagem Configurada!**\n\n";
        $msg .= "📋 **ID do Projeto:** `$projectUUID`\n";
        $msg .= "📱 **" . count($qrCodes) . " QR Codes** gerados\n\n";
        $msg .= "Cada peça possui um QR Code único. Quando o montador escanear:\n";
        $msg .= "1. 🖥️ Abre o projeto 3D automaticamente\n";
        $msg .= "2. 🎯 Destaca a peça escaneada\n";
        $msg .= "3. 📍 Mostra posição exata de instalação\n";
        $msg .= "4. 📝 Exibe instrução de montagem\n\n";
        $msg .= "✅ **Projeto completo e pronto para produção!**";

        return [
            'message' => $msg,
            'data' => [
                'project_id' => $projectUUID,
                'qr_codes' => $qrCodes,
                '3d_mapping' => $mapping3D
            ],
            'suggestions' => ['🖨️ Imprimir etiquetas', '📤 Exportar projeto', '➕ Novo projeto']
        ];
    }

    /**
     * Get a simple assembly instruction based on piece name
     */
    private function getAssemblyInstruction($pieceName) {
        $lower = mb_strtolower($pieceName);
        if (strpos($lower, 'lateral esquerda') !== false) return 'Fixar na parede esquerda, verificar prumo (90°)';
        if (strpos($lower, 'lateral direita') !== false) return 'Fixar na parede direita, verificar prumo (90°)';
        if (strpos($lower, 'base') !== false) return 'Posicionar entre as laterais, fixar com minifix/parafuso';
        if (strpos($lower, 'tampo') !== false) return 'Posicionar no topo entre laterais, fixar com minifix';
        if (strpos($lower, 'fundo') !== false) return 'Encaixar no rebaixo traseiro, fixar com pregos/grampos';
        if (strpos($lower, 'porta') !== false) return 'Instalar dobradiças, verificar alinhamento e suavidade';
        if (strpos($lower, 'painel') !== false || strpos($lower, 'principal') !== false) return 'Fixar na parede com suporte francês ou mão-francesa';
        return 'Posicionar conforme projeto 3D e fixar';
    }

    // ─────────────────────────────────────────────
    // SESSION MANAGEMENT
    // ─────────────────────────────────────────────
    private function loadOrCreateSession($sessionId) {
        $stmt = $this->pdo->prepare("SELECT * FROM conversations WHERE session_id = ?");
        $stmt->execute([$sessionId]);
        $session = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$session) {
            $stmt = $this->pdo->prepare("INSERT INTO conversations (session_id, stage, collected_data, messages) VALUES (?, 'chat', '{}', '[]')");
            $stmt->execute([$sessionId]);
            return [
                'session_id' => $sessionId,
                'stage' => 'chat',
                'collected_data' => '{}',
                'messages' => '[]',
                'project_id' => null
            ];
        }

        return $session;
    }

    private function updateSession($sessionId, $stage, $data, $messages, $projectId = null) {
        // Remove image data from stored data to save space
        $dataToStore = $data;
        unset($dataToStore['image_data']);

        $sql = "UPDATE conversations SET stage = ?, collected_data = ?, messages = ?, project_id = ? WHERE session_id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $stage,
            json_encode($dataToStore, JSON_UNESCAPED_UNICODE),
            json_encode(array_slice($messages, -20), JSON_UNESCAPED_UNICODE), // Keep last 20 messages
            $projectId,
            $sessionId
        ]);
    }

    private function getProgress($stage) {
        $index = array_search($stage, self::STAGES);
        if ($index === false) return 0;
        return round(($index / (count(self::STAGES) - 1)) * 100);
    }
}
