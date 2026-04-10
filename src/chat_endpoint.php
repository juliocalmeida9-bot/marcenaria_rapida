<?php
/**
 * Chat Endpoint — Conversational AI Project Assistant
 * POST: {session_id, message, image?}
 * Returns structured JSON at each stage.
 */

ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');
ini_set('memory_limit', '512M');
set_time_limit(120);

// CORS headers for Vite dev server
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    require_once __DIR__ . '/../config.php';
    require_once __DIR__ . '/AI/GeminiClient.php';
    require_once __DIR__ . '/AI/ChatProjectAssistant.php';

    // Parse input
    $rawInput = file_get_contents('php://input');
    $input = json_decode($rawInput, true);

    if (!$input) {
        // Try form data fallback
        $input = [
            'session_id' => $_POST['session_id'] ?? null,
            'message' => $_POST['message'] ?? null,
            'image' => $_POST['image'] ?? null,
        ];
    }

    $sessionId = $input['session_id'] ?? null;
    $message   = $input['message'] ?? '';
    $image     = $input['image'] ?? null;

    // Validate inputs
    if (!$sessionId) {
        echo json_encode([
            'status' => 'error',
            'stage' => 'chat',
            'message' => 'session_id é obrigatório.'
        ]);
        exit;
    }

    if (empty(trim($message)) && !$image) {
        echo json_encode([
            'status' => 'error',
            'stage' => 'chat',
            'message' => 'Envie uma mensagem ou imagem para continuar.'
        ]);
        exit;
    }

    // Initialize services
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // Ensure conversations table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS conversations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        session_id VARCHAR(100) NOT NULL UNIQUE,
        stage ENUM('chat','image_analysis','validation','project','viewer','production','assembly') DEFAULT 'chat',
        collected_data JSON,
        messages JSON,
        project_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    $gemini = new \App\AI\GeminiClient(GEMINI_API_KEY, GEMINI_API_URL);
    $assistant = new \App\AI\ChatProjectAssistant($gemini, $pdo);

    // Process message
    $result = $assistant->processMessage($sessionId, $message, $image);

    ob_end_clean();
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (\Throwable $e) {
    ob_end_clean();
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'stage' => 'unknown',
        'message' => 'Erro interno: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
