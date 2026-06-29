<?php
if (!defined('ROOT_PATH')) {
    require_once __DIR__ . '/../includes/config.php';
}

$isLoggedIn = isset($_SESSION['user_id']);
$userRole = $_SESSION['role'] ?? null;
$childMode = isset($_SESSION['child_mode']) && $_SESSION['child_mode'] === true;
$childName = $_SESSION['child_name'] ?? '';
$fullName = $_SESSION['full_name'] ?? '';
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<link rel="stylesheet" href="<?= CSS_URL ?>style.css">

<header class="site-header">
    <div class="container">
        <div class="logo">
            <a href="/index.php">&#1063;&#1091;&#1076;&#1086;-&#1089;&#1082;&#1072;&#1079;&#1082;&#1072;</a>
        </div>

        <nav class="main-nav">
            <ul>
                <li><a href="/index.php">&#1043;&#1083;&#1072;&#1074;&#1085;&#1072;&#1103;</a></li>
                <li><a href="/catalog.php">&#1050;&#1085;&#1080;&#1075;&#1080;</a></li>
                <li><a href="/contact.php">&#1050;&#1086;&#1085;&#1090;&#1072;&#1082;&#1090;&#1099;</a></li>
            </ul>
        </nav>

        <div class="user-menu">
            <?php if ($isLoggedIn && $userRole === 'parent' && !$childMode): ?>
                <a href="/parent/library.php" class="header-icon" title="Моя библиотека">
                    <i class="fas fa-book-open"></i>
                </a>
                <a href="/parent/children.php" class="header-icon" title="Дети">
                    <i class="fas fa-child"></i>
                </a>
            <?php endif; ?>

            <?php if ($isLoggedIn): ?>
                <?php if ($childMode): ?>
                    <span class="user-name"><?= htmlspecialchars($childName) ?></span>
                    <a href="/child/switch.php">Сменить</a>
                    <a href="/child/mylogout.php">Выйти</a>
                <?php elseif ($userRole === 'parent'): ?>
                    <span class="user-name"><?= htmlspecialchars($fullName) ?></span>
                    <a href="/parent/dashboard.php">Кабинет</a>
                    <a href="/parent/logout.php">Выйти</a>
                <?php elseif ($userRole === 'admin'): ?>
                    <span class="user-name">Администратор</span>
                    <a href="/admin/index.php">Управление</a>
                    <a href="/parent/logout.php">Выйти</a>
                <?php endif; ?>
            <?php else: ?>
                <a href="/login.php">Войти</a>
            <?php endif; ?>
        </div>

        <button class="mobile-menu-toggle" aria-label="&#1052;&#1077;&#1085;&#1102;">&#9776;</button>
    </div>
</header>

<div class="mobile-menu">
    <ul>
        <li><a href="/index.php">&#1043;&#1083;&#1072;&#1074;&#1085;&#1072;&#1103;</a></li>
        <li><a href="/catalog.php">&#1050;&#1085;&#1080;&#1075;&#1080;</a></li>
        <li><a href="/contact.php">&#1050;&#1086;&#1085;&#1090;&#1072;&#1082;&#1090;&#1099;</a></li>
        <?php if ($isLoggedIn && $userRole === 'parent' && !$childMode): ?>
            <li><a href="/parent/library.php"><i class="fas fa-book-open"></i> &#1052;&#1086;&#1103; &#1073;&#1080;&#1073;&#1083;&#1080;&#1086;&#1090;&#1077;&#1082;&#1072;</a></li>
            <li><a href="/parent/children.php"><i class="fas fa-child"></i> &#1044;&#1077;&#1090;&#1080;</a></li>
        <?php endif; ?>
        <?php if ($isLoggedIn): ?>
            <?php if ($childMode): ?>
                <li><a href="/child/switch.php">&#1057;&#1084;&#1077;&#1085;&#1080;&#1090;&#1100; &#1088;&#1077;&#1073;&#1105;&#1085;&#1082;&#1072;</a></li>
                <li><a href="/child/mylogout.php">&#1042;&#1099;&#1081;&#1090;&#1080;</a></li>
            <?php elseif ($userRole === 'parent'): ?>
                <li><a href="/parent/dashboard.php">&#1051;&#1080;&#1095;&#1085;&#1099;&#1081; &#1082;&#1072;&#1073;&#1080;&#1085;&#1077;&#1090;</a></li>
                <li><a href="/parent/logout.php">&#1042;&#1099;&#1081;&#1090;&#1080;</a></li>
            <?php elseif ($userRole === 'admin'): ?>
                <li><a href="/admin/index.php">&#1055;&#1072;&#1085;&#1077;&#1083;&#1100; &#1091;&#1087;&#1088;&#1072;&#1074;&#1083;&#1077;&#1085;&#1080;&#1103;</a></li>
                <li><a href="/parent/logout.php">&#1042;&#1099;&#1081;&#1090;&#1080;</a></li>
            <?php endif; ?>
        <?php else: ?>
            <li><a href="/login.php">&#1042;&#1086;&#1081;&#1090;&#1080;</a></li>
            <li><a href="/register.php">&#1056;&#1077;&#1075;&#1080;&#1089;&#1090;&#1088;&#1072;&#1094;&#1080;&#1103;</a></li>
        <?php endif; ?>
    </ul>
</div>

<style>
.header-icon{display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;border-radius:50%;color:#4a3b2c;text-decoration:none;font-size:18px;transition:0.2s;}
.header-icon:hover{background:#ffe0c4;color:#c4562c;}
</style>

<script>
(function() {
    var toggle = document.querySelector('.mobile-menu-toggle');
    var menu = document.querySelector('.mobile-menu');
    if (toggle && menu) {
        toggle.addEventListener('click', function() { menu.classList.toggle('open'); });
        menu.querySelectorAll('a').forEach(function(link) {
            link.addEventListener('click', function() { menu.classList.remove('open'); });
        });
    }
})();
</script>
