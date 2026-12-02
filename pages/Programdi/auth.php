<?php

function requireProgramDirector($jsonResponse = false)
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $userId = (int)($_SESSION['user_id'] ?? 0);
    $role = strtolower(trim((string)($_SESSION['user_role'] ?? '')));
    if ($userId > 0 && in_array($role, ['program', 'program director'], true)) {
        return $userId;
    }

    if ($jsonResponse) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Please sign in as a program director.']);
    } else {
        header('Location: ../login/login.php');
    }
    exit;
}
