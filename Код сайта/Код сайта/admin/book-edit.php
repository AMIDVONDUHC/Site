<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_guard.php';

$bookId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$book = $bookId ? getBookById($bookId) : null;
if (!$book) redirect('/admin/books.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $ageLabel = trim($_POST['age_label'] ?? '');
    $genre = trim($_POST['genre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if (empty($title)) { $error = 'Введите название'; }
    else {
        $stmt = $pdo->prepare("UPDATE books SET title=?, author=?, age_label=?, genre=?, description=?, price=?, is_active=? WHERE book_id=?");
        if ($stmt->execute([$title, $author, $ageLabel, $genre, $description, $price, $is_active, $bookId])) {
            logAdminAction($_SESSION['user_id'], 'edit_book', $title);
            redirect('/admin/books.php');
        } else { $error = 'Ошибка БД'; }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактировать книгу – Админ</title>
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
        <h1>Редактировать: <?= e($book['title']) ?></h1>
        <?php if ($error): ?><div class="alert-error"><?= e($error) ?></div><?php endif; ?>
        <form method="POST" class="admin-form">
            <div class="form-group"><label>Название *</label><input type="text" name="title" value="<?= e($book['title']) ?>" required></div>
            <div class="form-group"><label>Автор</label><input type="text" name="author" value="<?= e($book['author'] ?? '') ?>"></div>
            <div class="form-group"><label>Возраст</label><input type="text" name="age_label" value="<?= e($book['age_label'] ?? '') ?>"></div>
            <div class="form-group"><label>Жанр</label><input type="text" name="genre" value="<?= e($book['genre'] ?? '') ?>"></div>
            <div class="form-group"><label>Описание</label><textarea name="description" rows="4"><?= e($book['description'] ?? '') ?></textarea></div>
            <div class="form-group"><label>Цена (₽)</label><input type="number" name="price" step="0.01" value="<?= $book['price'] ?>"></div>
            <div class="form-group"><label><input type="checkbox" name="is_active" <?= $book['is_active'] ? 'checked' : '' ?>> Активна</label></div>
            <button type="submit" class="btn-admin">Сохранить</button>
            <a href="/admin/books.php" class="btn-admin btn-secondary">Отмена</a>
        </form>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body></html>
