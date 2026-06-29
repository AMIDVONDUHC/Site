<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_guard.php';

$user = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$user->execute([$_SESSION['user_id']]);
$user = $user->fetch();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Настройки – Админ</title>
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
            <a href="/admin/refunds.php"><i class="fas fa-undo"></i> Возвраты</a>
            <a href="/admin/settings.php" class="active"><i class="fas fa-cog"></i> Настройки</a>
        </nav>
    </aside>
    <main class="admin-content">
        <h1>Настройки аккаунта</h1>
        <div class="info-row"><div class="info-label">Email:</div><div class="info-value"><?= e($user['email']) ?></div></div>
        <div class="info-row"><div class="info-label">Имя:</div><div class="info-value"><?= e($user['full_name'] ?? '—') ?></div></div>

        <h2 style="margin-top:30px;">Смена пароля</h2>
        <div id="settings-message"></div>
        <form id="settings-form" class="admin-form">
            <div class="form-group"><label>Новый пароль:</label><input type="password" name="new_password" required></div>
            <div class="form-group"><label>Подтверждение:</label><input type="password" name="confirm_password" required></div>
            <button type="submit" class="btn-admin">Изменить пароль</button>
        </form>
        <div style="margin-top:30px;"><a href="/parent/logout.php" class="btn-admin btn-secondary">Выйти</a></div>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
<script>
document.getElementById('settings-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const msgDiv = document.getElementById('settings-message');
    try {
        const r = await fetch('/ajax/change-password.php', { method: 'POST', body: formData });
        const data = await r.json();
        msgDiv.innerHTML = data.success ? '<div class="alert-success">Пароль изменён</div>' : '<div class="alert-error">' + (data.error || 'Ошибка') + '</div>';
    } catch(err) { msgDiv.innerHTML = '<div class="alert-error">Ошибка соединения</div>'; }
});
</script>
</body></html>
