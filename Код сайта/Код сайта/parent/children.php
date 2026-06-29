<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/parent_guard.php';

$userId = $_SESSION['user_id'];
$children = getChildrenByUser($userId);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мои дети – Чудо-сказка</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>

<main>
    <div class="container" style="padding:40px 0;max-width:800px;margin:0 auto;">
        <h1>Управление детьми</h1>

        <?php if (empty($children)): ?>
            <p>У вас ещё нет профилей детей.</p>
        <?php else: ?>
            <?php foreach ($children as $child): ?>
                <div style="display:flex;justify-content:space-between;align-items:center;background:white;border:1px solid #ffe0c4;border-radius:16px;padding:15px 20px;margin-bottom:10px;">
                    <div>
                        <strong><?= e($child['name']) ?></strong>
                        <?php if ($child['age_label']): ?>
                            <span style="color:#888;">(<?= e($child['age_label']) ?>)</span>
                        <?php endif; ?>
                        <span style="color:#aaa;font-size:0.85rem;margin-left:10px;">Лимит: <?= formatMinutes($child['time_limit']) ?>/день</span>
                    </div>
                    <div style="display:flex;gap:16px;align-items:center;">
                        <a href="/parent/child-edit.php?id=<?= $child['child_id'] ?>" style="color:#ff6b3d;text-decoration:none;font-weight:600;font-size:0.85rem;">Изменить</a>
                        <form method="POST" action="/parent/child-delete.php" onsubmit="return confirm('Удалить ребёнка?')" style="margin:0;">
                            <input type="hidden" name="child_id" value="<?= $child['child_id'] ?>">
                            <button type="submit" style="background:none;border:none;color:#ff6b3d;cursor:pointer;font-weight:600;font-size:0.85rem;padding:0;"><i class="fas fa-trash-can"></i></button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div style="margin-top:30px;background:white;border:1px solid #ffe0c4;border-radius:20px;padding:25px;">
            <h2 style="margin-bottom:15px;">Добавить ребёнка</h2>
            <form method="POST" action="/parent/child-create.php">
                <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                    <input type="text" name="name" placeholder="Имя ребёнка" required style="padding:10px 15px;border-radius:12px;border:1px solid #ffe0c4;flex:1;min-width:150px;">
                    <input type="text" name="age_label" placeholder="Возраст (5-7 лет)" style="padding:10px 15px;border-radius:12px;border:1px solid #ffe0c4;flex:1;min-width:120px;">
                    <button type="submit" style="background:linear-gradient(95deg,#ff9068,#ff6b3d);border:none;padding:10px 25px;border-radius:40px;color:white;font-weight:600;cursor:pointer;">Добавить</button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body></html>
