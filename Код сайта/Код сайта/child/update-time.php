<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false]);
    exit;
}

if (!isset($_SESSION['child_id'])) {
    echo json_encode(['success' => false, 'error' => 'Неавторизован']);
    exit;
}

$childId = (int)$_SESSION['child_id'];
addUsageMinutes($childId, 1);
$remaining = getRemainingMinutes($childId);
$exceeded = isTimeLimitExceeded($childId);

echo json_encode([
    'success' => true,
    'remaining' => $remaining,
    'exceeded' => $exceeded
]);
