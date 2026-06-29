<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_guard.php';

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 30;
$offset = ($page - 1) * $perPage;
$total = (int)$pdo->query("SELECT COUNT(*) FROM admin_logs")->fetchColumn();
$totalPages = ceil($total / $perPage);

$logs = $pdo->query("SELECT al.*, u.full_name FROM admin_logs al LEFT JOIN users u ON al.admin_id = u.user_id ORDER BY al.log_id DESC LIMIT $perPage OFFSET $offset")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Логи – Админ</title>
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
            <a href="/admin/logs.php" class="active"><i class="fas fa-list"></i> Логи</a>
            <a href="/admin/refunds.php"><i class="fas fa-undo"></i> Возвраты</a>
            <a href="/admin/settings.php"><i class="fas fa-cog"></i> Настройки</a>
        </nav>
    </aside>
    <main class="admin-content">
        <h1>Журнал действий</h1>
        <?php if (empty($logs)): ?>
            <p>Логов пока нет.</p>
        <?php else: ?>
            <table class="admin-table">
                <thead><tr><th>ID</th><th>Админ</th><th>Действие</th><th>Детали</th><th>Дата</th></tr></thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?= $log['log_id'] ?></td>
                            <td><?= e($log['full_name'] ?? '—') ?></td>
                            <td><?= e($log['action_type']) ?></td>
                            <td><?= e($log['details'] ?? '') ?></td>
                            <td><?= date('d.m.Y H:i', strtotime($log['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?= $i ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body></html>
