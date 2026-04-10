<?php
/**
 * Share Project Utility
 * Generates a public link for a 3D project.
 */

function generatePublicLink($projectId) {
    $baseUrl = "http://marcenaria_rapida.test/public/viewer.html"; // In production, use real domain
    $token = hash('sha256', $projectId . "SECRET_SALT_2026");
    return $baseUrl . "?p=" . $projectId . "&t=" . $token;
}

// Example usage
if (isset($_GET['id'])) {
    echo "Public Link: " . generatePublicLink($_GET['id']);
}
