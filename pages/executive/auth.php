<?php

function requireExecutiveDirector($jsonResponse = false)
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $userId = (int)($_SESSION['user_id'] ?? 0);
    $role = strtolower(trim((string)($_SESSION['user_role'] ?? '')));
    if ($userId > 0 && in_array($role, ['executive', 'executive director'], true)) {
        return $userId;
    }

    if ($jsonResponse) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Please sign in as an executive director.']);
    } else {
        header('Location: ../login/login.php');
    }
    exit;
}
