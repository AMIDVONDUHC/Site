<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/parent_guard.php';

$userId = $_SESSION['user_id'];
$orders = getUserOrders($userId);
$showSuccess = isset($_GET['success']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мои заказы – Чудо-сказка</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>

<main>
    <div class="container" style="padding:40px 0;max-width:900px;margin:0 auto;">
        <h1>Мои заказы</h1>

        <?php if ($showSuccess): ?>
            <div style="background:#e6f7e6;padding:12px 20px;border-radius:16px;margin-bottom:20px;color:#2e7d32;">Заказ успешно оформлен!</div>
        <?php endif; ?>

        <?php if (empty($orders)): ?>
            <p>У вас пока нет заказов. <a href="/catalog.php">Перейти к покупкам</a></p>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <div class="order-card" style="background:white;border:1px solid #ffe0c4;border-radius:20px;padding:20px;margin-bottom:15px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                        <strong>Заказ #<?= $order['order_id'] ?></strong>
                        <span class="status-badge status-<?= $order['status'] ?>"><?= e($order['status']) ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;color:#888;">
                        <span><?= formatPrice($order['total_amount']) ?></span>
                        <span><?= date('d.m.Y H:i', strtotime($order['created_at'])) ?></span>
                    </div>
                    <?php
                    $items = getOrderItems($order['order_id']);
                    if (!empty($items)): ?>
                        <div style="margin-top:10px;padding-top:10px;border-top:1px dashed #ffe0c4;">
                            <?php foreach ($items as $item): ?>
                                <p style="font-size:0.9rem;color:#666;"><?= e($item['title']) ?> (<?= e($item['format_type']) ?>) — <?= formatPrice($item['price']) ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body></html>
