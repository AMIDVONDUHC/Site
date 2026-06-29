<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$isLoggedIn = isset($_SESSION['user_id']);
$userRole = $_SESSION['role'] ?? null;
$childMode = isset($_SESSION['child_mode']) && $_SESSION['child_mode'] === true;

$hasSubscription = false;
$childrenList = [];
if ($isLoggedIn && $userRole === 'parent') {
    $hasSubscription = (bool)hasActiveSubscription($_SESSION['user_id']);
    $childrenList = getChildrenByUser($_SESSION['user_id']);
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$age_filter = isset($_GET['age']) ? trim($_GET['age']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = BOOKS_PER_PAGE;
$offset = ($page - 1) * $limit;

$sql = "SELECT * FROM books WHERE is_active = 1";
$countSql = "SELECT COUNT(*) as total FROM books WHERE is_active = 1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (title LIKE :search OR author LIKE :search)";
    $countSql .= " AND (title LIKE :search OR author LIKE :search)";
    $params[':search'] = "%$search%";
}
if (!empty($age_filter)) {
    $sql .= " AND age_label = :age";
    $countSql .= " AND age_label = :age";
    $params[':age'] = $age_filter;
}

$sql .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) $stmt->bindValue($key, $value);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$books = $stmt->fetchAll();

$countStmt = $pdo->prepare($countSql);
foreach ($params as $key => $value) $countStmt->bindValue($key, $value);
$countStmt->execute();
$totalBooks = $countStmt->fetch()['total'];
$totalPages = ceil($totalBooks / $limit);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Чудо-сказка — Волшебство детского чтения</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<main>
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h1 class="hero-title">Откройте мир <span>волшебных сказок</span></h1>
                <p>Безопасная библиотека электронных книг и аудиосказок для детей. Без рекламы, с родительским контролем.</p>
            </div>
                <div class="hero-image" style="display:flex;align-items:center;justify-content:center;overflow:hidden;">
                    <img src="/assets/images/hero.png" alt="Сказки" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">
                </div>
        </div>
    </section>

    <section class="story-section">
        <div class="container">
            <div class="story-grid">
                <div class="story-text">
                    <h2>Библиотека для всей семьи</h2>
                    <p>«Чудо-сказка» — это место, где родитель управляет покупками и контролирует время чтения, а ребёнок наслаждается книгами в безопасной среде.</p>
                    <p>Аудиосказки с сохранением прогресса, электронные книги и полностью без рекламы.</p>
                    <a href="/about.php" class="read-more">Узнать больше &rarr;</a>
                </div>
                <div class="story-image" style="display:flex;align-items:center;justify-content:center;overflow:hidden;">
                    <img src="/assets/images/family.png" alt="Семья читает книги" style="width:100%;height:100%;object-fit:cover;">
                </div>
            </div>
        </div>
    </section>

    <?php if (!$isLoggedIn): ?>
    <section class="story-section" style="padding:40px 0;">
        <div class="container">
            <div style="background:linear-gradient(135deg,#ffeedd,#ffe0c4);border-radius:var(--radius-lg);padding:50px 40px;text-align:center;">
                <h2 style="margin-bottom:10px;">Пробный доступ на 7 дней</h2>
                <p style="color:var(--text-secondary);margin-bottom:24px;max-width:500px;margin-left:auto;margin-right:auto;">Зарегистрируйтесь и получите бесплатный доступ ко всем книгам и аудиосказкам на неделю.</p>
                <a href="/register.php" class="scroll-down"><i class="fas fa-book-open"></i> Начать бесплатно</a>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section id="catalog">
        <div class="container">
            <div class="section-header">
                <h2>Каталог книг</h2>
                <p>Новинки и классические сказки для детей любого возраста</p>
            </div>

            <div class="catalog-filters">
                <form method="GET" action="#catalog" class="filter-form">
                    <div class="filter-group">
                        <input type="text" name="search" placeholder="Поиск по названию или автору" value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="filter-group">
                        <select name="age">
                            <option value="">Все возрасты</option>
                            <option value="0+" <?= $age_filter === '0+' ? 'selected' : '' ?>>0+</option>
                            <option value="3+" <?= $age_filter === '3+' ? 'selected' : '' ?>>3+</option>
                            <option value="6+" <?= $age_filter === '6+' ? 'selected' : '' ?>>6+</option>
                            <option value="12+" <?= $age_filter === '12+' ? 'selected' : '' ?>>12+</option>
                        </select>
                    </div>
                    <button type="submit" class="btn-search">Найти</button>
                    <?php if (!empty($search) || !empty($age_filter)): ?>
                        <a href="/" class="btn-reset">Сбросить</a>
                    <?php endif; ?>
                </form>
            </div>

            <?php if (empty($books)): ?>
                <div class="no-results">Книги не найдены</div>
            <?php else: ?>
                <div class="books-grid">
                    <?php foreach ($books as $book): ?>
                        <div class="book-card">
                            <a href="/book.php?id=<?= $book['book_id'] ?>" class="book-link">
                                <div class="book-cover">
                                    <?php if (!empty($book['cover_image'])): ?>
                                        <img src="<?= UPLOADS_URL . 'covers/' . basename($book['cover_image']) ?>" alt="<?= htmlspecialchars($book['title']) ?>">
                                    <?php else: ?>
                                        <div class="no-cover"><i class="fas fa-book" style="font-size:2rem;color:#d4c0ae;"></i></div>
                                    <?php endif; ?>
                                </div>
                                <div class="book-info">
                                    <h3><?= htmlspecialchars($book['title']) ?></h3>
                                    <p class="author"><?= htmlspecialchars($book['author'] ?: 'Народная') ?></p>
                                </div>
                            </a>
                            <?php if ($isLoggedIn && $userRole === 'parent' && !$childMode): ?>
                                <button class="btn-bookmark" data-book-id="<?= $book['book_id'] ?>" onclick="openChildSelector(this)">+ В библиотеку</button>
                            <?php elseif (!$isLoggedIn): ?>
                                <a href="/register.php" class="btn-bookmark btn-trial"><i class="fas fa-gift"></i> Пробный 7 дней</a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&age=<?= urlencode($age_filter) ?>#catalog">&larr;</a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&age=<?= urlencode($age_filter) ?>#catalog" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&age=<?= urlencode($age_filter) ?>#catalog">&rarr;</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <section class="author-section">
        <div class="container">
            <div class="author-grid">
                <div class="author-image" style="display:flex;align-items:center;justify-content:center;overflow:hidden;">
                    <img src="/assets/images/author.png" alt="Дмитрий — разработчик" style="width:100%;height:100%;object-fit:cover;border-radius:var(--radius-lg);">
                </div>
                <div class="author-text">
                    <h2>Об авторе</h2>
                    <p>Привет! Меня зовут Дмитрий, и я — единственный разработчик «Чудо-сказки». Этот проект зародился из простой идеи: создать безопасное пространство, где дети могут читать и слушать книги.</p>
                    <p>Я разрабатывал «Чудо-сказку» как выпускную квалификационную работу на кафедре культурологии и дизайна Алтайского государственного университета.</p>
                    <p>Каждая деталь продумана с заботой о маленьких пользователях — от крупных кнопок до безопасной системы оплаты.</p>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<div id="childModal" class="modal-overlay" style="display:none;">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Выберите ребёнка</h3>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body" id="modalChildrenList"></div>
    </div>
</div>

<div class="added-toast" id="toast"></div>

<script>
var currentBookId = null;

function showToast(msg) {
    var t = document.getElementById('toast');
    if (!t) return;
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(function() { t.classList.remove('show'); }, 2000);
}

function openChildSelector(el) {
    currentBookId = el.dataset.bookId;
    var list = document.getElementById('modalChildrenList');
    var children = <?= json_encode($childrenList, JSON_UNESCAPED_UNICODE) ?>;
    var bookId = currentBookId;

    if (children.length === 0) {
        list.innerHTML = '<p style="text-align:center;color:var(--text-secondary);padding:20px;">Нет профилей детей. <a href="/parent/children.php" style="color:var(--accent);">Добавьте</a></p>';
    } else {
        var html = '';
        children.forEach(function(ch) {
            html += '<button class="modal-child-btn" onclick="assignBook(' + ch.child_id + ')">+ ' + ch.name + '</button>';
        });
        list.innerHTML = html;
    }
    document.getElementById('childModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('childModal').style.display = 'none';
    currentBookId = null;
}

async function assignBook(childId) {
    if (!currentBookId) return;
    try {
        var resp = await fetch('/ajax/bookmark.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'book_id=' + currentBookId + '&child_id=' + childId + '&action=assign'
        });
        var data = await resp.json();
        if (data.success) {
            showToast(data.message || 'Книга добавлена');
            closeModal();
        } else {
            showToast(data.error || 'Ошибка');
        }
    } catch (err) {
        showToast('Ошибка');
    }
}

document.getElementById('childModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
</script>

<style>
.modal-overlay{position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.4);z-index:10000;display:flex;align-items:center;justify-content:center;backdrop-filter:blur(4px);}
.modal-box{background:white;border-radius:var(--radius-lg);padding:30px;max-width:380px;width:90%;box-shadow:var(--shadow-xl);}
.modal-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;}
.modal-header h3{margin:0;font-size:1.2rem;}
.modal-close{background:none;border:none;font-size:1.5rem;cursor:pointer;color:var(--text-secondary);padding:0 5px;transition:0.2s;}
.modal-close:hover{color:var(--accent);}
.modal-child-btn{display:block;width:100%;padding:14px 16px;margin-bottom:8px;border:2px solid var(--border);border-radius:var(--radius-sm);background:white;color:var(--text-primary);font-family:'Quicksand',sans-serif;font-size:0.95rem;font-weight:600;cursor:pointer;text-align:left;transition:0.2s;}
.modal-child-btn:hover{background:var(--accent-light);border-color:var(--accent);color:var(--accent);}
.added-toast{position:fixed;top:24px;right:24px;background:var(--text-primary);color:white;padding:14px 24px;border-radius:var(--radius-sm);z-index:9999;opacity:0;transform:translateY(-10px);transition:0.3s;pointer-events:none;font-weight:600;}
.added-toast.show{opacity:1;transform:translateY(0);}
</style>
</body>
</html>
