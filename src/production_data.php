<?php
/**
 * Production Data Endpoint
 * GET: ?project_id=X&stage=production|assembly
 * Returns production or assembly data for a project.
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    require_once __DIR__ . '/../config.php';
    require_once __DIR__ . '/Production/QRService.php';

    $projectId = (int)($_GET['project_id'] ?? 0);
    $stage = $_GET['stage'] ?? 'production';

    if (!$projectId) {
        echo json_encode(['status' => 'error', 'message' => 'project_id é obrigatório.']);
        exit;
    }

    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // Get project
    $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
    $stmt->execute([$projectId]);
    $project = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$project) {
        echo json_encode(['status' => 'error', 'message' => 'Projeto não encontrado.']);
        exit;
    }

    // Get components
    $stmt = $pdo->prepare("SELECT * FROM components WHERE project_id = ? ORDER BY id");
    $stmt->execute([$projectId]);
    $components = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($stage === 'production') {
        $materials = [];
        foreach ($components as $comp) {
            if (!in_array($comp['material'], $materials)) {
                $materials[] = $comp['material'];
            }
        }

        echo json_encode([
            'status' => 'success',
            'stage' => 'production',
            'production' => [
                'project_name' => $project['name'],
                'pieces' => $components,
                'materials' => $materials,
                'total_pieces' => count($components),
                'cutting_plan' => array_map(function($c) {
                    return [
                        'name' => $c['name'],
                        'width' => $c['width'],
                        'height' => $c['height'],
                        'material' => $c['material'],
                        'status' => $c['status']
                    ];
                }, $components)
            ]
        ], JSON_UNESCAPED_UNICODE);

    } else if ($stage === 'assembly') {
        $labels = \App\Production\QRService::getProjectLabels($projectId, $pdo);

        echo json_encode([
            'status' => 'success',
            'stage' => 'assembly',
            'pieces' => $labels,
            'project_name' => $project['name']
        ], JSON_UNESCAPED_UNICODE);

    } else {
        echo json_encode(['status' => 'error', 'message' => 'Stage inválido. Use production ou assembly.']);
    }

} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Erro interno: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
