<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$childId = isset($_POST['child_id']) ? (int)$_POST['child_id'] : 0;
$bookId = isset($_POST['book_id']) ? (int)$_POST['book_id'] : 0;
$seconds = isset($_POST['seconds']) ? (int)$_POST['seconds'] : 0;

if (!$childId || !$bookId) {
    echo json_encode(['success' => false, 'error' => 'Missing parameters']);
    exit;
}

saveAudioProgress($childId, $bookId, $seconds);

echo json_encode(['success' => true, 'child_id' => $childId, 'book_id' => $bookId, 'seconds' => $seconds]);
