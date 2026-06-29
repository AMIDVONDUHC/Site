<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    echo json_encode(['success' => false, 'error' => 'Неавторизован']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Неверный метод']);
    exit;
}

$userId = $_SESSION['user_id'];
$plan = $_POST['plan'] ?? '';

$prices = [
    'monthly' => 399,
    'halfyear' => 1990,
    'yearly' => 3490,
];

$durations = [
    'monthly' => 30,
    'halfyear' => 180,
    'yearly' => 365,
];

if (!isset($prices[$plan])) {
    echo json_encode(['success' => false, 'error' => 'Неизвестный тариф']);
    exit;
}

$price = $prices[$plan];
$duration = $durations[$plan];

// Создаём запись заказа
$stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, status, payment_id) VALUES (?, ?, 'paid', ?)");
$paymentId = 'SUB_' . uniqid();
$stmt->execute([$userId, $price, $paymentId]);
$orderId = $pdo->lastInsertId();

// Создаём позицию заказа (подписка)
$stmt = $pdo->prepare("INSERT INTO order_items (order_id, book_id, format_type, price) VALUES (?, 0, 'subscription', ?)");
$stmt->execute([$orderId, $price]);

// Обновляем подписку
$stmt = $pdo->prepare("UPDATE subscriptions SET status = 'expired' WHERE user_id = ? AND status = 'active'");
$stmt->execute([$userId]);

$stmt = $pdo->prepare("INSERT INTO subscriptions (user_id, plan, status, starts_at, expires_at) VALUES (?, ?, 'active', NOW(), DATE_ADD(NOW(), INTERVAL ? DAY))");
$stmt->execute([$userId, $plan, $duration]);

logAdminAction($userId, 'purchase_subscription', "Тариф: $plan, Сумма: $price");

echo json_encode(['success' => true, 'message' => 'Подписка оформлена!']);
