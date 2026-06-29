<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    echo json_encode(['success' => false, 'error' => 'Not authorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$userId = $_SESSION['user_id'];
$bookId = (int)($_POST['book_id'] ?? 0);
$action = $_POST['action'] ?? 'assign';
$childId = (int)($_POST['child_id'] ?? 0);

if (!$bookId) {
    echo json_encode(['success' => false, 'error' => 'No book ID']);
    exit;
}

$sub = hasActiveSubscription($userId);
if (!$sub) {
    echo json_encode(['success' => false, 'error' => 'No subscription']);
    exit;
}

if ($action === 'assign') {
    if (!$childId) {
        echo json_encode(['success' => false, 'error' => 'Select a child']);
        exit;
    }

    $child = getChild($childId);
    if (!$child || $child['user_id'] != $userId) {
        echo json_encode(['success' => false, 'error' => 'Child not found']);
        exit;
    }

    $formats = getBookFormats($bookId);
    $added = 0;
    foreach ($formats as $fmt) {
        if (!childHasAccess($childId, $bookId, $fmt['type'])) {
            grantBookAccess($childId, $bookId, $fmt['type']);
            $added++;
        }
    }

    if ($added > 0) {
        $stmt = $pdo->prepare("INSERT INTO book_history (user_id, child_id, book_id, action) VALUES (?, ?, ?, 'added')");
        $stmt->execute([$userId, $childId, $bookId]);
        echo json_encode(['success' => true, 'message' => 'Book assigned to ' . $child['name']]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Already in library']);
    }
    exit;
}

if ($action === 'remove') {
    if (!$childId) {
        echo json_encode(['success' => false, 'error' => 'Select a child']);
        exit;
    }
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM library_access WHERE child_id = ? AND book_id = ?");
    $stmt->execute([$childId, $bookId]);
    $stmt = $pdo->prepare("INSERT INTO book_history (user_id, child_id, book_id, action) VALUES (?, ?, ?, 'removed')");
    $stmt->execute([$userId, $childId, $bookId]);
    echo json_encode(['success' => true, 'message' => 'Book removed']);
    exit;
}

echo json_encode(['success' => false, 'error' => 'Unknown action']);
