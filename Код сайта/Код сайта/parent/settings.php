<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/parent_guard.php';

$userId = $_SESSION['user_id'];
$settings = getParentSettings($userId);
if (!$settings) {
    $stmt = $pdo->prepare("INSERT INTO parent_settings (user_id) VALUES (?)");
    $stmt->execute([$userId]);
    $settings = getParentSettings($userId);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $purchaseConf = isset($_POST['purchase_confirmation']) ? 1 : 0;
    $ageMode = $_POST['age_mode'] ?? 'school';

    $stmt = $pdo->prepare("UPDATE parent_settings SET purchase_confirmation = ?, age_mode = ? WHERE user_id = ?");
    $stmt->execute([$purchaseConf, $ageMode, $userId]);
    $settings = getParentSettings($userId);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Настройки — Чудо-сказка</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .settings-container{max-width:600px;margin:0 auto;padding:40px 0;}
        .settings-container h1{font-size:1.8rem;margin-bottom:24px;}
        .settings-card{background:white;border:1px solid var(--border);border-radius:var(--radius-md);padding:28px;}
        .setting-row{display:flex;align-items:center;justify-content:space-between;padding:16px 0;border-bottom:1px solid var(--border);}
        .setting-row:last-child{border-bottom:none;}
        .setting-label{font-weight:600;color:var(--text-primary);}
        .setting-desc{font-size:0.85rem;color:var(--text-secondary);margin-top:2px;}
        .setting-row input[type="text"],.setting-row select{padding:10px 14px;border:2px solid var(--border);border-radius:var(--radius-sm);font-family:'Quicksand',sans-serif;transition:0.2s;}
        .setting-row input[type="text"]:focus,.setting-row select:focus{outline:none;border-color:var(--accent);}
        .secret-word-input{width:200px;}
        .secret-word-input:focus{box-shadow:0 0 0 3px rgba(232,115,74,0.1);}
    </style>
</head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>

<main>
    <div class="settings-container container">
        <h1>Настройки родителя</h1>

        <form method="POST" class="settings-card">
            <div class="setting-row">
                <div>
                    <div class="setting-label">Подтверждение покупок</div>
                    <div class="setting-desc">Требовать подтверждение перед каждой покупкой</div>
                </div>
                <input type="checkbox" name="purchase_confirmation" value="1" <?= ($settings['purchase_confirmation'] ?? 1) ? 'checked' : '' ?> style="width:22px;height:22px;accent-color:var(--accent);cursor:pointer;">
            </div>

            <div class="setting-row">
                <div>
                    <div class="setting-label">Возрастной режим</div>
                    <div class="setting-desc">Определяет стиль интерфейса для ребёнка</div>
                </div>
                <select name="age_mode">
                    <option value="preschool" <?= ($settings['age_mode'] ?? '') === 'preschool' ? 'selected' : '' ?>>Дошкольный</option>
                    <option value="school" <?= ($settings['age_mode'] ?? '') === 'school' ? 'selected' : '' ?>>Школьный</option>
                    <option value="teen" <?= ($settings['age_mode'] ?? '') === 'teen' ? 'selected' : '' ?>>Подростковый</option>
                </select>
            </div>

            <div style="padding-top:16px;">
                <button type="submit" class="btn-save">Сохранить настройки</button>
            </div>
        </form>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body></html>
