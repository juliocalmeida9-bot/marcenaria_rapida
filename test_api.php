<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/src/AI/GeminiClient.php';

$gemini = new \App\AI\GeminiClient(GEMINI_API_KEY, GEMINI_API_URL);
$response = $gemini->conversationalResponse("Diga 'Olá Mundo!'", "Olá", []);

echo "Response body: " . json_encode($response, JSON_PRETTY_PRINT) . "\n";
