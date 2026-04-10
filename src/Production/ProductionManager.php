<?php

namespace App\Production;

use App\Auth\AccessControl;

class ProductionManager {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    /**
     * Update project status (Kanban move)
     */
    public function updateProjectStatus($projectId, $newStatus, $userId, $userRole) {
        // Validate if role can move to this status
        $allowedStatuses = AccessControl::getAllowedStatuses($userRole);
        if (!in_array($newStatus, $allowedStatuses)) {
            throw new \Exception("Usuário não tem permissão para mover para este status.");
        }

        // Get current status for logging
        $stmt = $this->db->prepare("SELECT status FROM projects WHERE id = ?");
        $stmt->execute([$projectId]);
        $oldStatus = $stmt->fetchColumn();

        // Update project
        $stmt = $this->db->prepare("UPDATE projects SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $projectId]);

        // Log the change
        $stmt = $this->db->prepare("INSERT INTO production_logs (project_id, old_status, new_status, updated_by) VALUES (?, ?, ?, ?)");
        $stmt->execute([$projectId, $oldStatus, $newStatus, $userId]);

        return true;
    }

    /**
     * Get Kanban board data
     */
    public function getKanbanBoard() {
        $stmt = $this->db->query("SELECT id, name, client_name, status FROM projects ORDER BY updated_at DESC");
        $projects = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $board = [
            'budget' => [],
            '3d_project' => [],
            'cutting_plan' => [],
            'production' => [],
            'edge_banding' => [],
            'assembly' => [],
            'completed' => []
        ];

        foreach ($projects as $project) {
            $board[$project['status']][] = $project;
        }

        return $board;
    }
}
