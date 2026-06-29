<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    header('Location: /login.php');
    exit;
}

$userId = $_SESSION['user_id'];
$fullName = $_SESSION['full_name'] ?? '';
$email = $_SESSION['email'] ?? '';

$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

$children = getChildrenByUser($userId);
$orders = getUserOrders($userId);
$activeTab = $_GET['tab'] ?? 'profile';

$history = $pdo->prepare("
    SELECT bh.*, b.title, b.author, b.cover_image, cp.name as child_name
    FROM book_history bh
    INNER JOIN books b ON bh.book_id = b.book_id
    INNER JOIN child_profiles cp ON bh.child_id = cp.child_id
    WHERE bh.user_id = ?
    ORDER BY bh.created_at DESC
    LIMIT 50
");
$history->execute([$userId]);
$historyRecords = $history->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет — Чудо-сказка</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .dash{display:flex;gap:24px;padding:40px 0;max-width:1200px;margin:0 auto;}
        .dash-sidebar{width:240px;min-width:240px;background:white;border-radius:var(--radius-md);border:1px solid var(--border);padding:16px;position:sticky;top:100px;align-self:flex-start;}
        .dash-sidebar ul{list-style:none;padding:0;}
        .dash-sidebar li{margin-bottom:4px;}
        .dash-sidebar a{display:flex;align-items:center;gap:10px;padding:10px 14px;border-radius:var(--radius-sm);color:var(--text-secondary);text-decoration:none;font-weight:600;font-size:0.9rem;transition:0.2s;}
        .dash-sidebar a:hover{background:var(--accent-light);color:var(--accent);}
        .dash-sidebar a.active{background:var(--accent);color:white;}
        .dash-sidebar a i{width:18px;text-align:center;}
        .dash-content{flex:1;background:white;border-radius:var(--radius-md);border:1px solid var(--border);padding:28px;min-width:0;}
        .dash-content p{word-wrap:break-word;overflow-wrap:break-word;}
        .dash-content h2{font-size:1.5rem;margin-bottom:20px;}
        .tab-pane{display:none;}.tab-pane.active{display:block;}
        .info-row{display:flex;padding:12px 0;border-bottom:1px solid var(--border);gap:12px;}
        .info-label{width:140px;font-weight:600;color:var(--text-secondary);font-size:0.9rem;}
        .info-value{flex:1;color:var(--text-primary);}
        .info-value input{width:100%;padding:10px 14px;border:2px solid var(--border);border-radius:var(--radius-sm);font-family:'Quicksand',sans-serif;transition:0.2s;box-sizing:border-box;}
        .info-value input:focus{outline:none;border-color:var(--accent);}
        .btn-save{padding:10px 24px;background:var(--accent);color:white;border:none;border-radius:100px;font-family:'Quicksand',sans-serif;font-weight:700;cursor:pointer;transition:0.2s;}
        .btn-save:hover{background:var(--accent-hover);}
        .child-item{display:flex;justify-content:space-between;align-items:center;padding:12px;background:var(--bg-body);border-radius:var(--radius-sm);margin-bottom:8px;}
        .child-item a{color:var(--accent);text-decoration:none;font-weight:600;font-size:0.85rem;}
        .child-item a:hover{text-decoration:underline;}
        .pricing-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-top:20px;}
        .pricing-card{background:var(--bg-body);border:1px solid var(--border);border-radius:var(--radius-md);padding:24px;text-align:center;}
        .pricing-card h3{font-size:1.2rem;color:var(--accent);margin-bottom:8px;}
        .pricing-price{font-size:1.8rem;font-weight:800;margin:10px 0;}
        .pricing-period{color:var(--text-secondary);font-size:0.85rem;margin-bottom:16px;}
        .btn-pricing{background:var(--accent);color:white;padding:10px 20px;border:none;border-radius:100px;font-family:'Quicksand',sans-serif;font-weight:600;cursor:pointer;}
        .btn-pricing:hover{background:var(--accent-hover);}
        .history-item{display:flex;gap:14px;padding:14px 0;border-bottom:1px solid var(--border);align-items:center;overflow:hidden;}
        .history-cover{width:50px;height:65px;border-radius:8px;background:var(--border);overflow:hidden;flex-shrink:0;}
        .history-cover img{width:100%;height:100%;object-fit:cover;}
        .history-info{flex:1;min-width:0;}
        .history-info h4{font-size:0.95rem;margin-bottom:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
        .history-info p{font-size:0.8rem;color:var(--text-secondary);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
        .history-action{font-size:0.75rem;padding:3px 10px;border-radius:100px;font-weight:600;}
        .history-action.added{background:var(--accent-green-light);color:var(--accent-green);}
        .history-action.removed{background:#fff0ed;color:var(--accent);}
        .history-delete{background:none;border:none;color:#ddd;cursor:pointer;font-size:1rem;padding:4px;transition:0.2s;}
        .history-delete:hover{color:var(--accent);}
        .alert-success{background:var(--accent-green-light);padding:10px 15px;border-radius:var(--radius-sm);margin-bottom:15px;color:#2e7d32;}
        .alert-error{background:var(--accent-light);padding:10px 15px;border-radius:var(--radius-sm);margin-bottom:15px;color:var(--accent);}
        .form-group{margin-bottom:14px;}
        .form-group input{padding:10px 14px;border:2px solid var(--border);border-radius:var(--radius-sm);width:100%;max-width:300px;box-sizing:border-box;font-family:'Quicksand',sans-serif;}
        @media(max-width:768px){
            .dash{flex-direction:column;padding:20px 0;}
            .dash-sidebar{width:100%;min-width:100%;position:static;}
            .dash-sidebar ul{display:flex;flex-wrap:wrap;gap:6px;}
            .dash-sidebar a{padding:8px 14px;font-size:0.85rem;}
            .dash-content{padding:20px;}
            .info-row{flex-direction:column;gap:5px;}
            .info-label{width:auto;}
            .pricing-grid{grid-template-columns:1fr;}
            .pricing-card{padding:20px;}
        }
    </style>
</head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container">
    <div class="dash">
        <aside class="dash-sidebar">
            <ul>
                <li><a data-tab="profile" class="tab-btn <?= $activeTab === 'profile' ? 'active' : '' ?>"><i class="fas fa-user"></i> Профиль</a></li>
                <li><a data-tab="children" class="tab-btn <?= $activeTab === 'children' ? 'active' : '' ?>"><i class="fas fa-child"></i> Дети</a></li>
                <li><a data-tab="subscription" class="tab-btn <?= $activeTab === 'subscription' ? 'active' : '' ?>"><i class="fas fa-tag"></i> Подписка</a></li>
                <li><a data-tab="history" class="tab-btn <?= $activeTab === 'history' ? 'active' : '' ?>"><i class="fas fa-clock-rotate-left"></i> История</a></li>
                <li><a data-tab="settings" class="tab-btn <?= $activeTab === 'settings' ? 'active' : '' ?>"><i class="fas fa-cog"></i> Настройки</a></li>
            </ul>
        </aside>

        <div class="dash-content">
            <!-- Профиль -->
            <div id="tab-profile" class="tab-pane <?= $activeTab === 'profile' ? 'active' : '' ?>">
                <h2>Профиль</h2>
                <div id="profile-message"></div>
                <div class="info-row"><div class="info-label">Email:</div><div class="info-value"><?= e($email) ?></div></div>
                <div class="info-row"><div class="info-label">Имя:</div><div class="info-value"><input type="text" name="full_name" id="profile-name" value="<?= e($fullName) ?>" required></div></div>
                <div class="info-row"><div class="info-label">Регистрация:</div><div class="info-value"><?= $user['created_at'] ? date('d.m.Y', strtotime($user['created_at'])) : '—' ?></div></div>
                <button class="btn-save" onclick="saveProfile()">Сохранить</button>
            </div>

            <!-- Дети -->
            <div id="tab-children" class="tab-pane <?= $activeTab === 'children' ? 'active' : '' ?>">
                <h2>Мои дети</h2>
                <div id="children-message"></div>
                <?php if (empty($children)): ?>
                    <p style="color:var(--text-secondary);">Пока нет детей</p>
                <?php else: ?>
                    <?php foreach ($children as $ch): ?>
                        <div class="child-item">
                            <span><strong><?= e($ch['name']) ?></strong> <?= $ch['age_label'] ? '(' . e($ch['age_label']) . ')' : '' ?></span>
                            <a href="/parent/child-edit.php?id=<?= $ch['child_id'] ?>">Изменить</a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                <h3 style="margin-top:24px;font-size:1.1rem;">Добавить ребёнка</h3>
                <form id="add-child-form" style="margin-top:10px;">
                    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                        <input type="text" name="name" placeholder="Имя" required style="padding:10px 14px;border:2px solid var(--border);border-radius:var(--radius-sm);font-family:'Quicksand',sans-serif;flex:1;min-width:120px;">
                        <input type="text" name="age_label" placeholder="Возраст" style="padding:10px 14px;border:2px solid var(--border);border-radius:var(--radius-sm);font-family:'Quicksand',sans-serif;flex:1;min-width:100px;">
                        <button type="submit" class="btn-save">Добавить</button>
                    </div>
                </form>
            </div>

            <!-- Подписка -->
            <div id="tab-subscription" class="tab-pane <?= $activeTab === 'subscription' ? 'active' : '' ?>">
                <h2>Подписка</h2>
                <?php
                $currentSub = hasActiveSubscription($userId);
                if ($currentSub): ?>
                    <div style="background:var(--accent-green-light);border-radius:var(--radius-sm);padding:16px 20px;margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;">
                        <div>
                            <strong style="color:var(--accent-green);">Подписка активна</strong>
                            <p style="color:var(--text-secondary);font-size:0.9rem;">Действует до <?= date('d.m.Y', strtotime($currentSub['expires_at'])) ?> (<?= $currentSub['plan'] ?>)</p>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="pricing-grid">
                    <div class="pricing-card" onclick="buySubscription('monthly')"><h3>1 месяц</h3><div class="pricing-price">399 &#8381;</div><div class="pricing-period">30 дней</div><button class="btn-pricing">Выбрать</button></div>
                    <div class="pricing-card" onclick="buySubscription('halfyear')"><h3>6 месяцев</h3><div class="pricing-price">1 990 &#8381;</div><div class="pricing-period">экономия 20%</div><button class="btn-pricing">Выбрать</button></div>
                    <div class="pricing-card" onclick="buySubscription('yearly')"><h3>1 год</h3><div class="pricing-price">3 490 &#8381;</div><div class="pricing-period">экономия 35%</div><button class="btn-pricing">Выбрать</button></div>
                </div>
            </div>

            <!-- История -->
            <div id="tab-history" class="tab-pane <?= $activeTab === 'history' ? 'active' : '' ?>">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                    <h2 style="margin:0;">История действий</h2>
                    <?php if (!empty($historyRecords)): ?>
                        <button class="btn-save" style="background:var(--accent);font-size:0.8rem;padding:8px 16px;" onclick="clearHistory()">Очистить всю историю</button>
                    <?php endif; ?>
                </div>
                <div id="history-message"></div>
                <?php if (empty($historyRecords)): ?>
                    <p style="color:var(--text-secondary);">История пуста</p>
                <?php else: ?>
                    <?php foreach ($historyRecords as $h): ?>
                        <div class="history-item" id="history-<?= $h['id'] ?>">
                            <div class="history-cover">
                                <?php if (!empty($h['cover_image'])): ?>
                                    <img src="<?= UPLOADS_URL . 'covers/' . basename($h['cover_image']) ?>" alt="">
                                <?php endif; ?>
                            </div>
                            <div class="history-info">
                                <h4><a href="/book.php?id=<?= $h['book_id'] ?>" style="color:inherit;text-decoration:none;transition:0.2s;" onmouseover="this.style.color='var(--accent)'" onmouseout="this.style.color='inherit'"><?= e($h['title']) ?></a></h4>
                                <p><?= e($h['child_name']) ?> &middot; <?= date('d.m.Y H:i', strtotime($h['created_at'])) ?></p>
                            </div>
                            <span class="history-action <?= $h['action'] ?>"><?= $h['action'] === 'added' ? 'Добавлено' : 'Удалено' ?></span>
                            <button class="history-delete" onclick="deleteHistory(<?= $h['id'] ?>)" title="Удалить"><i class="fas fa-trash"></i></button>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Настройки -->
            <div id="tab-settings" class="tab-pane <?= $activeTab === 'settings' ? 'active' : '' ?>">
                <h2>Настройки</h2>
                <div id="settings-message"></div>
                <form id="settings-form">
                    <div class="form-group"><label style="display:block;font-weight:600;font-size:0.85rem;color:var(--text-secondary);margin-bottom:6px;">Новый пароль:</label><input type="password" name="new_password" required></div>
                    <div class="form-group"><label style="display:block;font-weight:600;font-size:0.85rem;color:var(--text-secondary);margin-bottom:6px;">Подтверждение:</label><input type="password" name="confirm_password" required></div>
                    <button type="submit" class="btn-save">Изменить пароль</button>
                </form>
                <div style="margin-top:24px;"><a href="/parent/logout.php" style="color:var(--accent);font-weight:600;text-decoration:none;">Выйти из аккаунта</a></div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
document.querySelectorAll('.tab-btn').forEach(function(btn) {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        var tabId = this.dataset.tab;
        if (!tabId) return;
        document.querySelectorAll('.tab-pane').forEach(function(p) { p.classList.remove('active'); });
        document.getElementById('tab-' + tabId).classList.add('active');
        document.querySelectorAll('.tab-btn').forEach(function(b) { b.classList.remove('active'); });
        this.classList.add('active');
        var url = new URL(window.location);
        url.searchParams.set('tab', tabId);
        window.history.pushState({}, '', url);
    });
});

function showMsg(id, msg, isError) {
    var el = document.getElementById(id);
    if (el) el.innerHTML = '<div class="' + (isError ? 'alert-error' : 'alert-success') + '">' + msg + '</div>';
}

function saveProfile() {
    var name = document.getElementById('profile-name').value;
    var fd = new FormData();
    fd.append('full_name', name);
    fetch('/ajax/update-profile.php', { method: 'POST', body: fd })
    .then(function(r) { return r.json(); })
    .then(function(d) { showMsg('profile-message', d.success ? 'Сохранено' : (d.error || 'Ошибка'), !d.success); });
}

var addForm = document.getElementById('add-child-form');
if (addForm) addForm.addEventListener('submit', function(e) {
    e.preventDefault();
    var fd = new FormData(this);
    fetch('/ajax/add-child.php', { method: 'POST', body: fd })
    .then(function(r) { return r.json(); })
    .then(function(d) { if (d.success) location.reload(); else showMsg('children-message', d.error || 'Ошибка', true); });
});

document.querySelectorAll('.delete-child').forEach(function(btn) {
    btn.addEventListener('click', function() {
        if (!confirm('Удалить?')) return;
        fetch('/ajax/delete-child.php?id=' + this.dataset.id)
        .then(function(r) { return r.json(); })
        .then(function(d) { if (d.success) location.reload(); });
    });
});

document.getElementById('settings-form').addEventListener('submit', function(e) {
    e.preventDefault();
    var fd = new FormData(this);
    fetch('/ajax/change-password.php', { method: 'POST', body: fd })
    .then(function(r) { return r.json(); })
    .then(function(d) { showMsg('settings-message', d.success ? 'Пароль изменён' : (d.error || 'Ошибка'), !d.success); });
});

function deleteHistory(id) {
    var fd = new FormData();
    fd.append('action', 'delete_one');
    fd.append('id', id);
    fetch('/ajax/book-history.php', { method: 'POST', body: fd })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        if (d.success) {
            var el = document.getElementById('history-' + id);
            if (el) { el.style.opacity = '0'; el.style.transition = '0.3s'; setTimeout(function() { el.remove(); }, 300); }
        }
    });
}

function clearHistory() {
    if (!confirm('Очистить всю историю?')) return;
    var fd = new FormData();
    fd.append('action', 'clear_all');
    fetch('/ajax/book-history.php', { method: 'POST', body: fd })
    .then(function(r) { return r.json(); })
    .then(function(d) { if (d.success) location.reload(); });
}

function buySubscription(plan) {
    if (!confirm('Оформить подписку?')) return;
    var fd = new FormData();
    fd.append('plan', plan);
    fetch('/ajax/buy-subscription.php', { method: 'POST', body: fd })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        if (d.success) {
            showMsg('settings-message', d.message || 'Подписка оформлена!', false);
            setTimeout(function() { location.reload(); }, 1500);
        } else {
            showMsg('settings-message', d.error || 'Ошибка', true);
        }
    });
}
</script>
</body></html>
