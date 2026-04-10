<?php

namespace App\Production;

class QRService {
    /**
     * Generate a unique ID for a component's QR Code.
     */
    public static function generateId($projectId, $componentId) {
        return "MR-" . str_pad($projectId, 4, '0', STR_PAD_LEFT) . "-" . str_pad($componentId, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Get the viewer URL for a specific component.
     * This URL would be embedded in the QR code.
     */
    public static function getViewerUrl($qrCodeId) {
        // Base URL for the 3D viewer application
        $baseUrl = "https://viewer.marcenariarapida.com.br/view/";
        return $baseUrl . $qrCodeId;
    }

    /**
     * Parse a QR Code ID to get project and component info.
     */
    public static function parseId($qrCodeId) {
        $parts = explode('-', $qrCodeId);
        if (count($parts) !== 3 || $parts[0] !== 'MR') {
            return null;
        }

        return [
            'project_id' => (int)$parts[1],
            'component_id' => (int)$parts[2]
        ];
    }

    /**
     * Generate a QR Code Image URL using QuickChart API (zero dependency).
     */
    public static function generateQRCodeUrl($qrCodeId) {
        $data = urlencode(self::getViewerUrl($qrCodeId));
        return "https://quickchart.io/qr?text={$data}&size=200&margin=1";
    }

    /**
     * Get all labels for a project.
     */
    public static function getProjectLabels($projectId, $pdo) {
        $stmt = $pdo->prepare("
            SELECT c.*, p.name as project_name 
            FROM project_components c 
            JOIN projects p ON c.project_id = p.id 
            WHERE c.project_id = ?
        ");
        $stmt->execute([$projectId]);
        $components = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $labels = [];
        foreach ($components as $comp) {
            $qrId = self::generateId($projectId, $comp['id']);
            $labels[] = [
                'id' => $comp['id'],
                'qr_id' => $qrId,
                'name' => $comp['name'],
                'dimensions' => "{$comp['width']}x{$comp['height']}x{$comp['depth']} mm",
                'material' => $comp['material'],
                'qr_url' => self::generateQRCodeUrl($qrId),
                'viewer_url' => "http://localhost:5173/assembly/view/{$qrId}"
            ];
        }

        return $labels;
    }
}
