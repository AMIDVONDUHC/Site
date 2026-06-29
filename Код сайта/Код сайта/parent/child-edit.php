<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/parent_guard.php';

$childId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$child = $childId ? getChild($childId) : null;
if (!$child || $child['user_id'] != $_SESSION['user_id']) redirect('/parent/children.php');

$userId = $_SESSION['user_id'];
$parentSettings = getParentSettings($userId);
if (!$parentSettings) {
    $stmt = $pdo->prepare("INSERT INTO parent_settings (user_id) VALUES (?)");
    $stmt->execute([$userId]);
    $parentSettings = getParentSettings($userId);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $ageLabel = trim($_POST['age_label'] ?? '');
    $timeLimit = (int)($_POST['time_limit'] ?? 60);
    $secretWord = trim($_POST['secret_word'] ?? 'сказка');
    if (empty($secretWord)) $secretWord = 'сказка';

    if (!empty($name)) {
        updateChild($childId, $name, $ageLabel, $timeLimit);
    }

    $stmt = $pdo->prepare("UPDATE parent_settings SET secret_word = ? WHERE user_id = ?");
    $stmt->execute([$secretWord, $userId]);

    redirect('/parent/children.php');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактировать ребёнка — Чудо-сказка</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .edit-container{max-width:600px;margin:0 auto;padding:40px 0;}
        .edit-container h1{font-size:1.8rem;margin-bottom:24px;}
        .edit-card{background:white;border:1px solid var(--border);border-radius:var(--radius-md);padding:28px;}
        .form-group{margin-bottom:18px;}
        .form-group label{display:block;font-weight:600;font-size:0.9rem;color:var(--text-secondary);margin-bottom:6px;}
        .form-group input{width:100%;padding:12px 16px;border:2px solid var(--border);border-radius:var(--radius-sm);font-family:'Quicksand',sans-serif;font-size:0.95rem;transition:0.2s;box-sizing:border-box;}
        .form-group input:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px rgba(232,115,74,0.1);}
        .form-group small{display:block;margin-top:4px;color:var(--text-secondary);font-size:0.8rem;}
        .form-actions{display:flex;gap:12px;align-items:center;margin-top:8px;}
    </style>
</head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>

<main>
    <div class="edit-container container">
        <h1>Настройки: <?= e($child['name']) ?></h1>
        <form method="POST" class="edit-card">
            <div class="form-group">
                <label>Имя</label>
                <input type="text" name="name" value="<?= e($child['name']) ?>" required>
            </div>
            <div class="form-group">
                <label>Возраст</label>
                <input type="text" name="age_label" value="<?= e($child['age_label'] ?? '') ?>" placeholder="5-7 лет">
            </div>
            <div class="form-group">
                <label>Лимит времени (минут в день)</label>
                <input type="number" name="time_limit" value="<?= $child['time_limit'] ?>" min="0">
                <small>Сколько минут в день ребёнок может читать и слушать книги.</small>
            </div>
            <div class="form-group">
                <label>Кодовое слово для выхода</label>
                <input type="text" name="secret_word" value="<?= e($parentSettings['secret_word'] ?? 'сказка') ?>" placeholder="Например: сказка">
                <small>Ребёнок должен ввести это слово, чтобы выйти из режима чтения или прослушивания.</small>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-save" style="background:var(--accent);color:white;border:none;padding:12px 28px;border-radius:100px;font-family:'Quicksand',sans-serif;font-weight:700;cursor:pointer;transition:0.2s;">Сохранить изменения</button>
                <a href="/parent/children.php" style="color:var(--text-secondary);text-decoration:none;font-weight:600;">Отмена</a>
            </div>
        </form>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body></html>
