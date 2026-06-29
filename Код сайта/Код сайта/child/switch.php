<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    redirect('/login.php');
}

$userId = $_SESSION['user_id'];
$children = getChildrenByUser($userId);

if (isset($_GET['switch']) && is_numeric($_GET['switch'])) {
    $childId = (int)$_GET['switch'];
    foreach ($children as $c) {
        if ($c['child_id'] == $childId) {
            $_SESSION['child_mode'] = true;
            $_SESSION['child_id'] = $childId;
            $_SESSION['child_name'] = $c['name'];
            redirect('/child/library.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Выбор ребёнка – Чудо-сказка</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/child-style.css">
</head>
<body class="child-page">
<?php include __DIR__ . '/../includes/header.php'; ?>

<main>
    <div class="container">
        <h1 style="text-align:center;margin:40px 0;">Выбери, за кого войти</h1>
        <?php if (empty($children)): ?>
            <p style="text-align:center;">У тебя пока нет профилей детей.</p>
        <?php else: ?>
            <div class="children-switch-grid">
                <?php foreach ($children as $child): ?>
                    <a href="?switch=<?= $child['child_id'] ?>" class="child-switch-card">
                        <div class="child-avatar-large">
                            <?php if (!empty($child['avatar'])): ?>
                                <img src="<?= e($child['avatar']) ?>" alt="<?= e($child['name']) ?>">
                            <?php else: ?>
                                <span class="avatar-placeholder"><?= mb_substr($child['name'], 0, 1) ?></span>
                            <?php endif; ?>
                        </div>
                        <h3><?= e($child['name']) ?></h3>
                        <p><?= e($child['age_label'] ?: '') ?></p>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div style="text-align:center;margin-top:30px;">
            <a href="/parent/dashboard.php" class="btn-child" style="background:#e0d6cb;color:#4a3b2c;">Назад в кабинет</a>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
