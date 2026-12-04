<?php
require_once __DIR__ . '/../security.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(['token' => csrfToken()]);
