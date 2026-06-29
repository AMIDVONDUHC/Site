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
$genre = isset($_GET['genre']) ? trim($_GET['genre']) : '';
$author = isset($_GET['author']) ? trim($_GET['author']) : '';
$age_filter = isset($_GET['age']) ? trim($_GET['age']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = defined('BOOKS_PER_PAGE') ? BOOKS_PER_PAGE : 12;
$offset = ($page - 1) * $limit;

$sql = "SELECT * FROM books WHERE is_active = 1";
$countSql = "SELECT COUNT(*) as total FROM books WHERE is_active = 1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (title LIKE :search OR author LIKE :search)";
    $countSql .= " AND (title LIKE :search OR author LIKE :search)";
    $params[':search'] = "%$search%";
}
if (!empty($genre)) {
    $sql .= " AND genre = :genre";
    $countSql .= " AND genre = :genre";
    $params[':genre'] = $genre;
}
if (!empty($author)) {
    $sql .= " AND author = :author";
    $countSql .= " AND author = :author";
    $params[':author'] = $author;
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

$genres = $pdo->query("SELECT DISTINCT genre FROM books WHERE is_active = 1 AND genre IS NOT NULL AND genre != '' ORDER BY genre")->fetchAll(PDO::FETCH_COLUMN);
$authors = $pdo->query("SELECT DISTINCT author FROM books WHERE is_active = 1 AND author IS NOT NULL AND author != '' ORDER BY author")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Каталог — Чудо-сказка</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>

<main>
    <section>
        <div class="container">
            <div class="section-header">
                <h2>Каталог книг</h2>
                <p>Ищите по названию, жанру, автору или возрасту</p>
            </div>

            <div class="catalog-filters">
                <form method="GET" class="filter-form">
                    <div class="filter-group"><input type="text" name="search" placeholder="Поиск по названию..." value="<?= htmlspecialchars($search) ?>"></div>
                    <div class="filter-group">
                        <select name="genre">
                            <option value="">Все жанры</option>
                            <?php foreach ($genres as $g): ?>
                                <option value="<?= htmlspecialchars($g) ?>" <?= $genre === $g ? 'selected' : '' ?>><?= htmlspecialchars($g) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <select name="author">
                            <option value="">Все авторы</option>
                            <?php foreach ($authors as $a): ?>
                                <option value="<?= htmlspecialchars($a) ?>" <?= $author === $a ? 'selected' : '' ?>><?= htmlspecialchars($a) ?></option>
                            <?php endforeach; ?>
                        </select>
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
                    <?php if (!empty($search) || !empty($age_filter) || !empty($genre) || !empty($author)): ?>
                        <a href="/catalog.php" class="btn-reset">Сбросить все</a>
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
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page-1])) ?>">&larr;</a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page+1])) ?>">&rarr;</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<div id="childModal" class="modal-overlay" style="display:none;">
    <div class="modal-box">
        <div class="modal-header"><h3>Выберите ребёнка</h3><button class="modal-close" onclick="closeModal()">&times;</button></div>
        <div class="modal-body" id="modalChildrenList"></div>
    </div>
</div>
<div class="added-toast" id="toast"></div>

<script>
var currentBookId = null;
function showToast(msg) { var t = document.getElementById('toast'); if (!t) return; t.textContent = msg; t.classList.add('show'); setTimeout(function(){ t.classList.remove('show'); }, 2000); }
function openChildSelector(el) {
    currentBookId = el.dataset.bookId;
    var children = <?= json_encode($childrenList, JSON_UNESCAPED_UNICODE) ?>;
    var list = document.getElementById('modalChildrenList');
    if (children.length === 0) { list.innerHTML = '<p style="text-align:center;color:var(--text-secondary);padding:20px;">Нет детей. <a href="/parent/children.php" style="color:var(--accent);">Добавьте</a></p>'; }
    else { var h = ''; children.forEach(function(ch) { h += '<button class="modal-child-btn" onclick="assignBook(' + ch.child_id + ')">+ ' + ch.name + '</button>'; }); list.innerHTML = h; }
    document.getElementById('childModal').style.display = 'flex';
}
function closeModal() { document.getElementById('childModal').style.display = 'none'; currentBookId = null; }
async function assignBook(childId) {
    if (!currentBookId) return;
    var r = await fetch('/ajax/bookmark.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'book_id='+currentBookId+'&child_id='+childId+'&action=assign' });
    var d = await r.json();
    if (d.success) { showToast(d.message || 'Готово'); closeModal(); } else { showToast(d.error || 'Ошибка'); }
}
document.getElementById('childModal').addEventListener('click', function(e) { if (e.target === this) closeModal(); });
</script>
<style>
.modal-overlay{position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.4);z-index:10000;display:flex;align-items:center;justify-content:center;backdrop-filter:blur(4px);}
.modal-box{background:white;border-radius:var(--radius-lg);padding:30px;max-width:380px;width:90%;box-shadow:var(--shadow-xl);}
.modal-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;}
.modal-header h3{margin:0;font-size:1.2rem;}
.modal-close{background:none;border:none;font-size:1.5rem;cursor:pointer;color:var(--text-secondary);transition:0.2s;}
.modal-close:hover{color:var(--accent);}
.modal-child-btn{display:block;width:100%;padding:14px 16px;margin-bottom:8px;border:2px solid var(--border);border-radius:var(--radius-sm);background:white;color:var(--text-primary);font-family:'Quicksand',sans-serif;font-size:0.95rem;font-weight:600;cursor:pointer;text-align:left;transition:0.2s;}
.modal-child-btn:hover{background:var(--accent-light);border-color:var(--accent);color:var(--accent);}
.added-toast{position:fixed;top:24px;right:24px;background:var(--text-primary);color:white;padding:14px 24px;border-radius:var(--radius-sm);z-index:9999;opacity:0;transform:translateY(-10px);transition:0.3s;pointer-events:none;font-weight:600;}
.added-toast.show{opacity:1;transform:translateY(0);}
</style>
</body></html>
