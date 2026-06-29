<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

$book_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$book_id) {
    header('Location: /catalog.php');
    exit;
}

// Получаем данные книги
$stmt = $pdo->prepare("SELECT * FROM books WHERE book_id = ? AND is_active = 1");
$stmt->execute([$book_id]);
$book = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$book) {
    header('Location: /catalog.php');
    exit;
}

$isLoggedIn = isset($_SESSION['user_id']);
$userRole = $_SESSION['role'] ?? null;
$childMode = isset($_SESSION['child_mode']) && $_SESSION['child_mode'] === true;

// Определяем доступ к полной версии
$full_access = false;
if ($isLoggedIn) {
    // Если книга бесплатная (price == 0) - полный доступ
    if ($book['price'] == 0) {
        $full_access = true;
    } else {
        // Для платных книг – нужна подписка. Здесь упрощённо: проверяем наличие активной подписки у пользователя.
        // Для примера создадим таблицу subscriptions, но пока считаем, что подписка есть у любого залогиненного родителя.
        // Или можно добавить поле subscription_active в сессию.
        // Реализуем простую проверку: если роль родитель и не детский режим - считаем подписку активной.
        if ($userRole === 'parent' && !$childMode) {
            $full_access = true;
        }
        // Также можно добавить проверку на индивидуальную покупку книги (таблица purchases)
    }
}

// Демо-текст: если есть поле demo_text, иначе обрезаем full_content или описание
$demo_text = '';
if (!empty($book['demo_text'])) {
    $demo_text = $book['demo_text'];
} elseif (!empty($book['full_content']) && is_string($book['full_content'])) {
    // Если full_content - текст, берем первые 500 символов
    $demo_text = mb_substr(strip_tags($book['full_content']), 0, 500) . '...';
} elseif (!empty($book['description'])) {
    $demo_text = mb_substr($book['description'], 0, 500) . '...';
} else {
    $demo_text = 'Демо-версия отсутствует.';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($book['title']) ?> – Чудо-сказка</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>style.css">
    <style>
        .book-detail {
            padding: 60px 0;
        }
        .book-detail-grid {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 50px;
            background: white;
            border-radius: 48px;
            padding: 40px;
            box-shadow: 0 20px 35px rgba(0,0,0,0.05);
            border: 1px solid #ffe0c4;
        }
        .book-cover-large {
            background: #f4ece2;
            border-radius: 32px;
            overflow: hidden;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            height: 400px;
        }
        .book-cover-large img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .book-info-large h1 {
            font-size: 2.2rem;
            margin-bottom: 10px;
            color: #2d2a26;
        }
        .book-info-large .author {
            font-size: 1.1rem;
            color: #ff8a5c;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .book-info-large .age {
            display: inline-block;
            background: #f0e5da;
            padding: 5px 15px;
            border-radius: 30px;
            font-size: 0.8rem;
            margin-bottom: 20px;
        }
        .book-description {
            color: #4a3b2c;
            line-height: 1.7;
            margin-bottom: 30px;
        }
        .demo-section {
            background: #fffaf5;
            border-radius: 32px;
            padding: 25px;
            margin: 30px 0;
            border: 1px solid #ffe0c4;
        }
        .demo-section h3 {
            color: #c4562c;
            margin-bottom: 15px;
        }
        .demo-text {
            color: #5c4b38;
            line-height: 1.6;
            white-space: pre-wrap;
        }
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        .btn-subscribe, .btn-read, .btn-login {
            background: linear-gradient(95deg, #ff9068, #ff6b3d);
            border: none;
            padding: 12px 30px;
            border-radius: 40px;
            font-weight: 700;
            color: white;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: 0.3s;
        }
        .btn-subscribe:hover, .btn-read:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 14px rgba(255,107,61,0.3);
        }
        .btn-login {
            background: #e0d6cb;
            color: #4a3b2c;
        }
        .full-content {
            margin-top: 30px;
            border-top: 2px dashed #ffdec2;
            padding-top: 30px;
        }
        @media (max-width: 768px) {
            .book-detail-grid {
                grid-template-columns: 1fr;
                padding: 20px;
            }
            .book-cover-large {
                max-width: 250px;
                margin: 0 auto;
            }
        }
    </style>
</head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>

<main>
    <div class="container">
        <div class="book-detail">
            <div class="book-detail-grid">
                <div class="book-cover-large">
                    <?php if (!empty($book['cover_image'])): ?>
                        <img src="<?= UPLOADS_URL . 'covers/' . basename($book['cover_image']) ?>" alt="<?= htmlspecialchars($book['title']) ?>">
                    <?php else: ?>
                        <div style="height: 400px; background: #e5d9cf; display: flex; align-items: center; justify-content: center;">Обложка</div>
                    <?php endif; ?>
                </div>
                <div class="book-info-large">
                    <h1><?= htmlspecialchars($book['title']) ?></h1>
                    <?php if (!empty($book['author'])): ?>
                        <div class="author"><?= htmlspecialchars($book['author']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($book['age_label'])): ?>
                        <div class="age">Возраст: <?= htmlspecialchars($book['age_label']) ?></div>
                    <?php endif; ?>
                    <div class="book-description">
                        <?= nl2br(htmlspecialchars($book['description'] ?? 'Описание отсутствует.')) ?>
                    </div>

                    <!-- Демо-версия -->
                    <div class="demo-section">
                        <h3><i class="fas fa-book-open"></i> Читать демо-фрагмент</h3>
                        <div class="demo-text">
                            <?= nl2br(htmlspecialchars($demo_text)) ?>
                        </div>
                        <?php if (!$full_access && $isLoggedIn && $book['price'] > 0): ?>
                            <div class="action-buttons">
                                <a href="/subscription.php" class="btn-subscribe">Оформить подписку</a>
                            </div>
                        <?php elseif (!$isLoggedIn): ?>
                            <div class="action-buttons">
                                <a href="/login.php" class="btn-login">Войдите, чтобы читать полную версию</a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Полная версия (доступна) -->
                    <?php if ($full_access): ?>
                        <div class="full-content">
                            <h3>Полная версия</h3>
                            <?php if (!empty($book['full_content'])): ?>
                                <div class="full-text">
                                    <?php 
                                    // Если full_content содержит HTML-теги (например, из редактора), выводим как есть, но экранируем для безопасности
                                    // Лучше если full_content хранится в виде текста с HTML-разметкой, то выводим без экранирования
                                    // Для безопасности используем htmlspecialchars, если это простой текст.
                                    // Предположим, что full_content - это текст с возможными тегами, поэтому используем echo без экранирования,
                                    // но при вводе контента администратор должен быть доверенным.
                                    echo $book['full_content'];
                                    ?>
                                </div>
                            <?php elseif (!empty($book['file_path'])): ?>
                                <a href="<?= UPLOADS_URL . 'ebooks/' . basename($book['file_path']) ?>" class="btn-read" target="_blank">Скачать книгу</a>
                            <?php else: ?>
                                <p>Содержимое книги недоступно.</p>
                            <?php endif; ?>
                        </div>
                    <?php elseif ($isLoggedIn && $book['price'] == 0): ?>
                        <div class="full-content">
                            <h3>Эта книга бесплатна для зарегистрированных пользователей</h3>
                            <!-- Здесь также можно вывести полный контент -->
                            <?php if (!empty($book['full_content'])): ?>
                                <div class="full-text"><?= $book['full_content'] ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>