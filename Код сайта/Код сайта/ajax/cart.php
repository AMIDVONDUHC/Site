<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$action = $_POST['action'] ?? 'add';
$bookId = (int)($_POST['book_id'] ?? 0);

if (!$bookId) {
    echo json_encode(['success' => false, 'error' => 'No book ID']);
    exit;
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

switch ($action) {
    case 'add':
        if (isset($_SESSION['cart'][$bookId])) {
            $_SESSION['cart'][$bookId]['quantity']++;
        } else {
            $_SESSION['cart'][$bookId] = ['book_id' => $bookId, 'quantity' => 1];
        }
        break;
    case 'increase':
        if (isset($_SESSION['cart'][$bookId])) {
            $_SESSION['cart'][$bookId]['quantity']++;
        }
        break;
    case 'decrease':
        if (isset($_SESSION['cart'][$bookId])) {
            $_SESSION['cart'][$bookId]['quantity']--;
            if ($_SESSION['cart'][$bookId]['quantity'] <= 0) {
                unset($_SESSION['cart'][$bookId]);
            }
        }
        break;
    case 'remove':
        unset($_SESSION['cart'][$bookId]);
        break;
}

$total = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['quantity'] ?? 1;
}

echo json_encode([
    'success' => true,
    'cart_count' => $total,
    'action' => $action,
    'book_id' => $bookId
]);
