<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_guard.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user_id'])) {
    $userId = (int)$_POST['delete_user_id'];
    if ($userId && $userId != $_SESSION['user_id']) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->execute([$userId]);
        logAdminAction($_SESSION['user_id'], 'delete_user', 'Удалён пользователь #' . $userId);
    }
    redirect('/admin/users.php');
}

$users = $pdo->query("SELECT u.*, (SELECT COUNT(*) FROM child_profiles WHERE user_id = u.user_id) as child_count FROM users u ORDER BY u.user_id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Пользователи – Админ</title>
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
            <a href="/admin/users.php" class="active"><i class="fas fa-users"></i> Пользователи</a>
            <a href="/admin/logs.php"><i class="fas fa-list"></i> Логи</a>
            <a href="/admin/refunds.php"><i class="fas fa-undo"></i> Возвраты</a>
            <a href="/admin/settings.php"><i class="fas fa-cog"></i> Настройки</a>
        </nav>
    </aside>
    <main class="admin-content">
        <h1>Пользователи</h1>
        <table class="admin-table">
            <thead><tr><th>ID</th><th>Имя</th><th>Email</th><th>Роль</th><th>Статус</th><th>Детей</th><th>Регистрация</th><th>Действия</th></tr></thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= $u['user_id'] ?></td>
                        <td><?= e($u['full_name'] ?? '—') ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td><span class="status-badge status-<?= $u['role'] ?>"><?= e($u['role']) ?></span></td>
                        <td><?= $u['status'] ? 'Активен' : 'Заблокирован' ?></td>
                        <td><?= $u['child_count'] ?></td>
                        <td><?= date('d.m.Y', strtotime($u['created_at'])) ?></td>
                        <td>
                            <?php if ($u['user_id'] != $_SESSION['user_id']): ?>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Удалить пользователя <?= e($u['full_name'] ?? $u['email']) ?>? Это удалит все его данные!')">
                                    <input type="hidden" name="delete_user_id" value="<?= $u['user_id'] ?>">
                                    <button type="submit" class="btn-small btn-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body></html>
