<?php

namespace App\Production;

class ComponentGenerator {
    /**
     * Breaks down 3D objects into individual cutting pieces.
     */
    public static function generateComponents($projectId, $sceneData, $pdo) {
        $objects = $sceneData['objects'] ?? [];
        
        foreach ($objects as $obj) {
            $type = $obj['type'] ?? 'generic';
            $w = (float)($obj['dimensions']['w'] ?? 0);
            $h = (float)($obj['dimensions']['h'] ?? 0);
            $d = (float)($obj['dimensions']['d'] ?? 0);
            $material = $obj['material'] ?? 'MDF 18mm';

            $pieces = [];

            if ($type === 'cabinet') {
                // Simplified logic for a standard box
                $pieces[] = ['name' => 'Lateral Esquerda', 'w' => $d, 'h' => $h];
                $pieces[] = ['name' => 'Lateral Direita', 'w' => $d, 'h' => $h];
                $pieces[] = ['name' => 'Base', 'w' => $w - 36, 'h' => $d]; // Assuming 18mm sides
                $pieces[] = ['name' => 'Tampo', 'w' => $w - 36, 'h' => $d];
                $pieces[] = ['name' => 'Fundo', 'w' => $w - 10, 'h' => $h - 10];
                $pieces[] = ['name' => 'Porta/Frente', 'w' => $w - 4, 'h' => $h - 4];
            } else if ($type === 'panel' || $type === 'shelf') {
                $pieces[] = ['name' => 'Peça Principal', 'w' => $w, 'h' => $h];
            }

            // Save pieces to database
            $stmt = $pdo->prepare("INSERT INTO components (project_id, name, width, height, material, status) VALUES (?, ?, ?, ?, ?, 'waiting')");
            foreach ($pieces as $p) {
                $stmt->execute([$projectId, $p['name'] . " (" . $obj['id'] . ")", $p['w'], $p['h'], $material]);
            }
        }
    }
}
