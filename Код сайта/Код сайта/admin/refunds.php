<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_guard.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $refundId = (int)($_POST['refund_id'] ?? 0);
    if ($refundId && in_array($action, ['approved', 'rejected'])) {
        $stmt = $pdo->prepare("UPDATE refund_logs SET status = ? WHERE refund_id = ?");
        $stmt->execute([$action, $refundId]);
        if ($action === 'approved') {
            $refund = $pdo->prepare("SELECT order_id FROM refund_logs WHERE refund_id = ?");
            $refund->execute([$refundId]);
            $r = $refund->fetch();
            if ($r) {
                $stmt = $pdo->prepare("UPDATE orders SET status = 'refunded' WHERE order_id = ?");
                $stmt->execute([$r['order_id']]);
            }
        }
        logAdminAction($_SESSION['user_id'], "refund_$action", "Refund #$refundId");
    }
    redirect('/admin/refunds.php');
}

$refunds = $pdo->query("SELECT rl.*, o.total_amount, o.user_id, u.full_name FROM refund_logs rl LEFT JOIN orders o ON rl.order_id = o.order_id LEFT JOIN users u ON o.user_id = u.user_id ORDER BY rl.refund_id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Возвраты – Админ</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="/assets/css/style.css"><link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <h3>Управление</h3>
        <nav>
            <a href="/admin/index.php"><i class="fas fa-home"></i> Дашборд</a>
            <a href="/admin/books.php"><i class="fas fa-book"></i> Книги</a>
            <a href="/admin/users.php"><i class="fas fa-users"></i> Пользователи</a>
            <a href="/admin/logs.php"><i class="fas fa-list"></i> Логи</a>
            <a href="/admin/refunds.php" class="active"><i class="fas fa-undo"></i> Возвраты</a>
            <a href="/admin/settings.php"><i class="fas fa-cog"></i> Настройки</a>
        </nav>
    </aside>
    <main class="admin-content">
        <h1>Возвраты</h1>
        <?php if (empty($refunds)): ?>
            <p>Запросов на возврат нет.</p>
        <?php else: ?>
            <table class="admin-table">
                <thead><tr><th>#</th><th>Заказ</th><th>Пользователь</th><th>Сумма</th><th>Причина</th><th>Статус</th><th>Дата</th><th>Действия</th></tr></thead>
                <tbody>
                    <?php foreach ($refunds as $r): ?>
                        <tr>
                            <td><?= $r['refund_id'] ?></td>
                            <td><?= $r['order_id'] ?></td>
                            <td><?= e($r['full_name'] ?? '—') ?></td>
                            <td><?= formatPrice($r['total_amount'] ?? 0) ?></td>
                            <td><?= e($r['reason'] ?? '') ?></td>
                            <td><span class="status-badge status-<?= $r['status'] ?>"><?= e($r['status']) ?></span></td>
                            <td><?= date('d.m.Y', strtotime($r['created_at'])) ?></td>
                            <td>
                                <?php if ($r['status'] === 'requested'): ?>
                                    <form method="POST" style="display:inline;"><input type="hidden" name="refund_id" value="<?= $r['refund_id'] ?>"><input type="hidden" name="action" value="approved"><button class="btn-small">Одобрить</button></form>
                                    <form method="POST" style="display:inline;"><input type="hidden" name="refund_id" value="<?= $r['refund_id'] ?>"><input type="hidden" name="action" value="rejected"><button class="btn-small btn-danger">Отклонить</button></form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body></html>
