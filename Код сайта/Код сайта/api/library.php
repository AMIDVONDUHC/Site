<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$childId = (int)($_GET['child_id'] ?? $_SESSION['child_id'] ?? 0);
if (!$childId) {
    echo json_encode(['error' => 'child_id required']);
    exit;
}

$library = getChildLibrary($childId);
echo json_encode($library, JSON_UNESCAPED_UNICODE);
