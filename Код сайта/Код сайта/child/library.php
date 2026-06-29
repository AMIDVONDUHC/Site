<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/child_guard.php';

$child = getActiveChild();
if (!$child) redirect('/parent/dashboard.php');

$isBlocked = isChildBlocked($child['child_id']);
$remaining = getRemainingMinutes($child['child_id']);
$library = getChildLibrary($child['child_id']);

$grouped = [];
foreach ($library as $item) {
    $bid = $item['book_id'];
    if (!isset($grouped[$bid])) {
        $grouped[$bid] = [
            'book_id' => $bid,
            'title' => $item['title'],
            'author' => $item['author'],
            'cover_image' => $item['cover_image'],
            'age_label' => $item['age_label'],
            'has_audio' => false,
            'has_pdf' => false,
        ];
    }
    if ($item['format_type'] === 'audio') $grouped[$bid]['has_audio'] = true;
    if ($item['format_type'] === 'pdf') $grouped[$bid]['has_pdf'] = true;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Моя библиотека</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/child-style.css">
</head>
<body class="child-page">
<?php include __DIR__ . '/../includes/header.php'; ?>

<main>
    <div class="container">
        <div class="child-header">
            <h1>Привет, <?= e($child['name']) ?>!</h1>
            <div class="time-info">
                <?php if ($isBlocked): ?>
                    <span class="time-limit-exceeded">Время вышло! Попроси родителя продлить.</span>
                <?php else: ?>
                    <span class="time-remaining">Осталось времени: <?= formatMinutes($remaining) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <?php if (empty($grouped)): ?>
            <div class="empty-library">
                <h2>Библиотека пуста</h2>
                <p>Попроси родителя купить или добавить книги!</p>
                <a href="/catalog.php" class="btn-child">Посмотреть каталог</a>
            </div>
        <?php else: ?>
            <div style="display:flex;gap:20px;justify-content:center;margin-bottom:30px;flex-wrap:wrap;">
                <a href="/catalog.php" style="text-decoration:none;display:flex;flex-direction:column;align-items:center;gap:8px;cursor:pointer;">
                    <div style="width:100px;height:100px;border-radius:50%;overflow:hidden;box-shadow:0 6px 20px rgba(0,0,0,0.12);">
                        <img src="/assets/images/fairytale-chars.png" alt="Каталог" style="width:100%;height:100%;object-fit:cover;">
                    </div>
                    <span style="font-family:'Nunito',sans-serif;font-weight:700;font-size:0.9rem;color:#2c3e50;">Каталог</span>
                </a>
            </div>
            <div class="library-grid">
                <?php foreach ($grouped as $book): ?>
                    <div class="library-card">
                        <div class="book-cover">
                            <?php if (!empty($book['cover_image'])): ?>
                                <img src="<?= UPLOADS_URL . 'covers/' . basename($book['cover_image']) ?>" alt="<?= e($book['title']) ?>">
                            <?php else: ?>
                                <div class="no-cover-placeholder"></div>
                            <?php endif; ?>
                        </div>
                        <div class="book-info">
                            <h3><?= e($book['title']) ?></h3>
                            <p class="author"><?= e($book['author'] ?: 'Народная') ?></p>
                            <div class="format-badges">
                                <?php if ($book['has_audio']): ?><span class="format-badge">Аудио</span><?php endif; ?>
                                <?php if ($book['has_pdf']): ?><span class="format-badge">Книга</span><?php endif; ?>
                            </div>
                        </div>
                        <div class="book-actions">
                            <?php if ($book['has_audio'] && $book['has_pdf']): ?>
                                <a href="/child/view.php?id=<?= $book['book_id'] ?>" class="btn-child btn-listen">Открыть</a>
                            <?php elseif ($book['has_audio']): ?>
                                <a href="/child/view.php?id=<?= $book['book_id'] ?>&mode=listen" class="btn-child btn-listen">Слушать</a>
                            <?php elseif ($book['has_pdf']): ?>
                                <a href="/child/view.php?id=<?= $book['book_id'] ?>&mode=read" class="btn-child btn-read">Читать</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
