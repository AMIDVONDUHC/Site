<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_guard.php';

$books = $pdo->query("SELECT * FROM books ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление книгами – Админ</title>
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
            <a href="/admin/books.php" class="active"><i class="fas fa-book"></i> Книги</a>
            <a href="/admin/users.php"><i class="fas fa-users"></i> Пользователи</a>
            <a href="/admin/logs.php"><i class="fas fa-list"></i> Логи</a>
            <a href="/admin/refunds.php"><i class="fas fa-undo"></i> Возвраты</a>
            <a href="/admin/settings.php"><i class="fas fa-cog"></i> Настройки</a>
        </nav>
    </aside>
    <main class="admin-content">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
            <h1>Книги</h1>
            <a href="/admin/book-create.php" class="btn-admin">+ Добавить книгу</a>
        </div>
        <table class="admin-table">
            <thead><tr><th>ID</th><th>Название</th><th>Автор</th><th>Возраст</th><th>Цена</th><th>Статус</th><th>Действия</th></tr></thead>
            <tbody>
                <?php foreach ($books as $book): ?>
                    <tr>
                        <td><?= $book['book_id'] ?></td>
                        <td><?= e($book['title']) ?></td>
                        <td><?= e($book['author'] ?? '—') ?></td>
                        <td><?= e($book['age_label'] ?? '—') ?></td>
                        <td><?= $book['price'] > 0 ? formatPrice($book['price']) : 'Бесплатно' ?></td>
                        <td><?= $book['is_active'] ? 'Активна' : 'Скрыта' ?></td>
                        <td>
                            <a href="/admin/book-edit.php?id=<?= $book['book_id'] ?>" class="btn-small">Изменить</a>
                            <form method="POST" action="/admin/book-delete.php" style="display:inline;" onsubmit="return confirm('Удалить?')">
                                <input type="hidden" name="book_id" value="<?= $book['book_id'] ?>">
                                <button type="submit" class="btn-small btn-danger">Удалить</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body></html>
