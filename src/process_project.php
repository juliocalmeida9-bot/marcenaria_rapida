<?php
// Trace Debug Version
function trace($msg) {
    file_put_contents(__DIR__ . '/trace.txt', date('Y-m-d H:i:s') . " - " . $msg . "\n", FILE_APPEND);
}

trace("Script Started");
ob_start(); // Catch any stray output that could corrupt JSON

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');
ini_set('memory_limit', '512M');
set_time_limit(120);

header('Content-Type: application/json');

try {
    trace("Loading Config");
    require_once __DIR__ . '/../config.php';
    
    trace("Loading GeminiClient");
    require_once __DIR__ . '/AI/GeminiClient.php';

    trace("Receiving Inputs");
    $description = $_POST['description'] ?? 'Test';
    $dimensions = $_POST['dimensions'] ?? '5000x2800x4000';
    $imageBase64 = $_POST['image'] ?? null;
    $imgLen = $imageBase64 ? strlen($imageBase64) : 0;
    trace("Description: " . substr($description, 0, 20) . " | Image Len: " . $imgLen);

    trace("Initializing Gemini");
    $client = new \App\AI\GeminiClient(GEMINI_API_KEY, GEMINI_API_URL);
    
    trace("Calling Gemini API...");
    $aiResponse = $client->generate3DScene($description, $dimensions, $imageBase64);
    
    if (isset($aiResponse['error'])) {
        trace("Gemini Error: " . $aiResponse['error']);
        echo json_encode(['success' => false, 'error' => $aiResponse['error']]);
        exit;
    }

    trace("Processing AI Response");
    $jsonContent = $aiResponse['candidates'][0]['content']['parts'][0]['text'] ?? null;
    if (!$jsonContent) throw new Exception("Resposta vazia da IA.");

    $jsonContent = preg_replace('/```json\n?|```/', '', $jsonContent);
    if (preg_match('/\{.*\}/s', $jsonContent, $matches)) $jsonContent = $matches[0];
    $sceneData = json_decode($jsonContent, true);
    if (!$sceneData) throw new Exception("JSON Inválido.");

    trace("Connecting to DB");
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    trace("Saving Project");
    $stmt = $pdo->prepare("INSERT INTO projects (name, description, dimensions, scene_json) VALUES (?, ?, ?, ?)");
    $stmt->execute(['Projeto IA', $description, $dimensions, json_encode($sceneData)]);
    $projectId = $pdo->lastInsertId();

    trace("Generating Components");
    $objects = $sceneData['objects'] ?? [];
    $compStmt = $pdo->prepare("INSERT INTO components (project_id, name, width, height, material, status) VALUES (?, ?, ?, ?, ?, 'waiting')");

    foreach ($objects as $obj) {
        $type = $obj['type'] ?? 'generic';
        if ($type === 'void' || $type === 'hardware') continue;
        $w = (float)($obj['dimensions']['w'] ?? 0);
        $h = (float)($obj['dimensions']['h'] ?? 0);
        $d = (float)($obj['dimensions']['d'] ?? 0);
        $mat = $obj['material'] ?? 'MDF 18mm';
        $pieces = [];
        if ($type === 'cabinet') {
            $pieces[] = ['n' => 'Lateral', 'w' => $d, 'h' => $h];
            $pieces[] = ['n' => 'Base', 'w' => max(1, $w - 36), 'h' => $d];
        } else {
            $pieces[] = ['n' => 'Principal', 'w' => $w, 'h' => $h];
        }
        foreach ($pieces as $p) {
            if ($p['w'] > 0 && $p['h'] > 0) {
                $compStmt->execute([$projectId, $p['n'] . " (" . $obj['id'] . ")", $p['w'], $p['h'], $mat]);
            }
        }
    }

    trace("Success! Project ID: $projectId");
    echo json_encode([
        'success' => true,
        'project_id' => $projectId,
        'viewer_url' => "public/viewer.html?p=" . $projectId
    ]);

} catch (Throwable $e) {
    ob_end_clean(); // Discard any buffered output
    trace("FATAL ERROR: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
ob_end_flush();
