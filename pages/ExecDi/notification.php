<?php
require_once __DIR__ . '/auth.php';
requireProgramDirector(true);

header('Content-Type: application/json; charset=utf-8');
http_response_code(410);
echo json_encode([
    'status' => 'error',
    'message' => 'Event and task creation is not available from the Program Director dashboard.',
]);
