<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isset($_SESSION['child_id'])) {
    echo json_encode(['success' => false, 'error' => 'Неавторизован']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Неверный метод']);
    exit;
}

$childId = (int)$_SESSION['child_id'];
$bookId = (int)($_POST['book_id'] ?? 0);
$seconds = (int)($_POST['seconds'] ?? 0);

if ($bookId && $seconds >= 0) {
    saveAudioProgress($childId, $bookId, $seconds);
}

echo json_encode(['success' => true]);
