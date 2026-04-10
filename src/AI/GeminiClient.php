<?php

namespace App\AI;

class GeminiClient {
    private $apiKey;
    private $apiUrl;

    public function __construct($apiKey, $apiUrl) {
        $this->apiKey = $apiKey;
        $this->apiUrl = $apiUrl;
    }

    /**
     * Specialized prompt for interpreting furniture measures.
     */
    public function interpretMeasures($description, $measures) {
        $prompt = "Atue como um especialista em marcenaria. Interprete o seguinte texto e medidas para gerar uma lista de peças (nome, largura, altura, profundidade, material). 
        Descrição: $description
        Medidas: $measures
        Retorne apenas em formato JSON.";
        
        return $this->generateProjectData($prompt);
    }

    /**
     * Generates a 3D scene JSON based on room description and optional image.
     */
    public function generate3DScene($description, $dimensions, $imageBase64 = null) {
        $examples = file_get_contents(__DIR__ . '/examples.json');
        
        $systemPrompt = "Você é um arquiteto especialista em design de móveis planejados e marcenaria 4.0. 
        Sua tarefa é converter descrições de ambientes em um JSON técnico milimétrico.
        
        REGRAS TÉCNICAS:
        1. Gabinetes inferiores: Altura padrão 700mm a 800mm, Profundidade 600mm.
        2. Armários aéreos: Altura padrão 600mm a 900mm, Profundidade 350mm. Devem estar suspensos (y > 1400mm).
        3. Torre de fornos: Largura 600mm, Altura total até o teto.
        4. Painéis: Espessura 18mm ou 30mm.
        5. Medidas em milímetros (mm).
        6. Coordenadas: x=0 é a esquerda, z=0 é o fundo da sala. y=0 é o chão.
        
        EXEMPLOS DE REFERÊNCIA:
        $examples
        
        Siga o Schema:
        - room: {width, height, depth}
        - objects: array de {id, type, dimensions: {w,h,d}, position: {x,y,z}, rotation: {x,y,z}, material, color}
        
        REGRAS DE RETORNO:
        - Retorne APENAS o JSON puro. 
        - Não adicione explicações.";

        $userPrompt = "Ambiente solicitado: $description. Dimensões totais da sala: $dimensions.";
        
        $data = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $systemPrompt . "\n\n" . $userPrompt]
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature' => 0.2,
                'topP' => 0.95,
                'maxOutputTokens' => 8192,
                'responseMimeType' => 'application/json'
            ]
        ];

        if ($imageBase64) {
            $data['contents'][0]['parts'][] = [
                'inline_data' => [
                    'mime_type' => 'image/jpeg',
                    'data' => $imageBase64
                ]
            ];
            $data['contents'][0]['parts'][0]['text'] .= "\nUtilize a imagem anexada para inspirar o design, cores e materiais.";
        }
        
        return $this->callGemini($data);
    }

    /**
     * Analyze an environment image using Gemini Vision to detect walls, outlets, plumbing, obstacles.
     */
    public function analyzeEnvironmentImage($imageBase64) {
        $prompt = "Você é um especialista em marcenaria planejada. Analise esta imagem de ambiente e identifique:
1. PAREDES: quantidade, posição relativa (esquerda, fundo, direita)
2. PORTAS E JANELAS: posição e tamanho estimado
3. TOMADAS E INTERRUPTORES: posição aproximada
4. PONTOS HIDRÁULICOS: se visíveis (pias, registros)
5. OBSTÁCULOS: pilares, vigas, canos aparentes, desnível
6. ESTIMATIVA DE PROPORÇÕES: largura x altura x profundidade estimada em mm
7. ESTILO ATUAL: moderno, clássico, rústico, etc.

Retorne APENAS JSON no formato:
{
  \"walls\": [{\"side\": \"...\", \"estimated_length_mm\": 0}],
  \"doors\": [{\"position\": \"...\", \"width_mm\": 0, \"height_mm\": 0}],
  \"windows\": [{\"position\": \"...\", \"width_mm\": 0, \"height_mm\": 0}],
  \"outlets\": [{\"position\": \"...\", \"height_mm\": 0}],
  \"plumbing\": [{\"type\": \"...\", \"position\": \"...\"}],
  \"obstacles\": [{\"type\": \"...\", \"description\": \"...\"}],
  \"estimated_dimensions\": {\"width\": 0, \"height\": 0, \"depth\": 0},
  \"style\": \"...\",
  \"observations\": \"...\"
}";

        $data = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $prompt],
                        ['inline_data' => [
                            'mime_type' => 'image/jpeg',
                            'data' => $imageBase64
                        ]]
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature' => 0.2,
                'maxOutputTokens' => 4096,
                'responseMimeType' => 'application/json'
            ]
        ];

        return $this->callGemini($data);
    }

    /**
     * Send a conversational prompt with history context for intelligent follow-up.
     */
    public function conversationalResponse($systemPrompt, $userMessage, $conversationHistory = []) {
        $contents = [];

        // Build conversation history
        foreach ($conversationHistory as $msg) {
            $contents[] = [
                'role' => $msg['role'] === 'ai' ? 'model' : 'user',
                'parts' => [['text' => $msg['content']]]
            ];
        }

        // Add current message with system context
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $systemPrompt . "\n\nMensagem do usuário: " . $userMessage]]
        ];

        $data = [
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => 0.7,
                'topP' => 0.9,
                'maxOutputTokens' => 2048,
                'responseMimeType' => 'application/json'
            ]
        ];

        return $this->callGemini($data);
    }

    public function generateProjectData($prompt) {
        return $this->callGemini([
            'contents' => [['parts' => [['text' => $prompt]]]]
        ]);
    }

    /**
     * Extract text content from a Gemini API response.
     */
    public function extractText($response) {
        if (isset($response['error'])) {
            return null;
        }
        return $response['candidates'][0]['content']['parts'][0]['text'] ?? null;
    }

    private function callGemini($data) {
        $ch = curl_init($this->apiUrl . '?key=' . $this->apiKey);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            return ['error' => "Erro de Conexão (cURL): $curlError"];
        }

        if ($httpCode !== 200) {
            $errData = json_decode($response, true);
            $errMsg = $errData['error']['message'] ?? "Erro HTTP $httpCode";
            return ['error' => "Erro na API Gemini: $errMsg"];
        }

        return json_decode($response, true);
    }
}
