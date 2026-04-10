<?php
/**
 * Configuration for Marcenaria Rápida
 */

// Load .env file
if (file_exists(__DIR__ . '/.env')) {
    $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if (strpos($line, '#') === 0 || strpos($line, '=') === false) continue;
        list($name, $value) = explode('=', $line, 2);
        putenv(trim($name) . '=' . trim($value));
    }
}

// Database Configuration
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'marcenaria_rapida');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

// Gemini API Configuration
define('GEMINI_API_KEY', getenv('GEMINI_API_KEY'));
define('GEMINI_API_URL', 'https://generativelanguage.googleapis.com/v1beta/models/gemini-flash-latest:generateContent');

// Project Statuses (Kanban)
$projectStatuses = [
    'budget' => 'Orçamento',
    '3d_project' => 'Projeto 3D',
    'cutting_plan' => 'Plano de Corte',
    'production' => 'Produção',
    'edge_banding' => 'Colagem de Bordo',
    'assembly' => 'Montagem',
    'completed' => 'Finalizado'
];
