<?php

namespace App\Auth;

class AccessControl {
    const ROLE_MASTER = 1;
    const ROLE_SELLER = 2;
    const ROLE_CARPENTER = 3;
    const ROLE_ASSEMBLER = 4;

    /**
     * Check if user has permission for a specific action/resource.
     */
    public static function canAccess($userRole, $resource) {
        switch ($userRole) {
            case self::ROLE_MASTER:
                return true; // Master has access to everything
            
            case self::ROLE_SELLER:
                return in_array($resource, ['projects_view', 'projects_edit', '3d_viewer']);
            
            case self::ROLE_CARPENTER:
                return in_array($resource, ['cutting_plan', 'labels', 'qr_code_generation']);
            
            case self::ROLE_ASSEMBLER:
                return in_array($resource, ['qr_code_scan', '3d_viewer']);
            
            default:
                return false;
        }
    }

    /**
     * Get accessible Kanban statuses for a specific role.
     */
    public static function getAllowedStatuses($userRole) {
        switch ($userRole) {
            case self::ROLE_MASTER:
                return ['budget', '3d_project', 'cutting_plan', 'production', 'edge_banding', 'assembly', 'completed'];
            case self::ROLE_SELLER:
                return ['budget', '3d_project'];
            case self::ROLE_CARPENTER:
                return ['cutting_plan', 'production', 'edge_banding'];
            case self::ROLE_ASSEMBLER:
                return ['assembly', 'completed'];
            default:
                return [];
        }
    }
}
