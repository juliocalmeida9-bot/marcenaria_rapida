<?php
// Simple script to check if projects have scene_json
require_once __DIR__ . '/../config.php';
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $stmt = $pdo->query("SELECT id, name, scene_json FROM projects ORDER BY id DESC LIMIT 1");
    $project = $stmt->fetch(PDO::FETCH_ASSOC);
    header('Content-Type: application/json');
    echo $project['scene_json'];
} catch (Exception $e) {
    echo $e->getMessage();
}
