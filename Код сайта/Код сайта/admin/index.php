<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_guard.php';

$totalUsers = countUsers();
$totalChildren = countChildrenTotal();
$totalBooks = countBooks();
$totalOrders = countOrders();
$revenue = getTotalRevenue();

$recentOrders = $pdo->query("SELECT o.*, u.full_name FROM orders o LEFT JOIN users u ON o.user_id = u.user_id ORDER BY o.order_id DESC LIMIT 5")->fetchAll();
$recentLogs = getAdminLogs(5);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель управления</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <h3>Управление</h3>
        <nav>
            <a href="/admin/index.php" class="active"><i class="fas fa-home"></i> Дашборд</a>
            <a href="/admin/books.php"><i class="fas fa-book"></i> Книги</a>
            <a href="/admin/users.php"><i class="fas fa-users"></i> Пользователи</a>
            <a href="/admin/logs.php"><i class="fas fa-list"></i> Логи</a>
            <a href="/admin/refunds.php"><i class="fas fa-undo"></i> Возвраты</a>
            <a href="/admin/settings.php"><i class="fas fa-cog"></i> Настройки</a>
        </nav>
    </aside>

    <main class="admin-content">
        <h1>Дашборд</h1>

        <div class="stats-grid">
            <div class="stat-card"><div class="stat-icon"><i class="fas fa-users"></i></div><div class="stat-info"><h3><?= $totalUsers ?></h3><p>Пользователей</p></div></div>
            <div class="stat-card"><div class="stat-icon"><i class="fas fa-child"></i></div><div class="stat-info"><h3><?= $totalChildren ?></h3><p>Детей</p></div></div>
            <div class="stat-card"><div class="stat-icon"><i class="fas fa-book"></i></div><div class="stat-info"><h3><?= $totalBooks ?></h3><p>Книг</p></div></div>
            <div class="stat-card"><div class="stat-icon"><i class="fas fa-shopping-cart"></i></div><div class="stat-info"><h3><?= $totalOrders ?></h3><p>Заказов</p></div></div>
            <div class="stat-card"><div class="stat-icon"><i class="fas fa-ruble-sign"></i></div><div class="stat-info"><h3><?= formatPrice($revenue) ?></h3><p>Выручка</p></div></div>
        </div>

        <div class="admin-section">
            <h2>Последние заказы</h2>
            <?php if (empty($recentOrders)): ?>
                <p style="color:var(--text-secondary);">Заказов пока нет.</p>
            <?php else: ?>
                <table class="admin-table">
                    <thead><tr><th>#</th><th>Пользователь</th><th>Сумма</th><th>Статус</th><th>Дата</th></tr></thead>
                    <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td><?= $order['order_id'] ?></td>
                                <td><?= e($order['full_name'] ?? '—') ?></td>
                                <td><?= formatPrice($order['total_amount']) ?></td>
                                <td><span class="status-badge status-<?= $order['status'] ?>"><?= e($order['status']) ?></span></td>
                                <td><?= date('d.m.Y', strtotime($order['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="admin-section">
            <h2>Последние действия</h2>
            <?php if (empty($recentLogs)): ?>
                <p style="color:var(--text-secondary);">Логов пока нет.</p>
            <?php else: ?>
                <table class="admin-table">
                    <thead><tr><th>Админ</th><th>Действие</th><th>Дата</th></tr></thead>
                    <tbody>
                        <?php foreach ($recentLogs as $log): ?>
                            <tr>
                                <td><?= e($log['full_name'] ?? '—') ?></td>
                                <td><?= e($log['action_type']) ?></td>
                                <td><?= date('d.m.Y H:i', strtotime($log['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body></html>
