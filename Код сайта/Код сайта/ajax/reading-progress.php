<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$childId = isset($_POST['child_id']) ? (int)$_POST['child_id'] : 0;
$bookId = isset($_POST['book_id']) ? (int)$_POST['book_id'] : 0;
$scrollPos = isset($_POST['scroll_position']) ? (int)$_POST['scroll_position'] : 0;
$fontSize = isset($_POST['font_size']) ? (int)$_POST['font_size'] : 20;

if (!$childId || !$bookId) {
    echo json_encode(['success' => false, 'error' => 'Missing parameters: child_id=' . $childId . ' book_id=' . $bookId]);
    exit;
}

$stmt = $pdo->prepare("INSERT INTO reading_progress (child_id, book_id, scroll_position, font_size) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE scroll_position = VALUES(scroll_position), font_size = VALUES(font_size), updated_at = NOW()");
$result = $stmt->execute([$childId, $bookId, $scrollPos, $fontSize]);

echo json_encode(['success' => $result, 'child_id' => $childId, 'book_id' => $bookId, 'scroll' => $scrollPos]);
