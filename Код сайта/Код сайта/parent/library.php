<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/parent_guard.php';

$userId = $_SESSION['user_id'];
$children = getChildrenByUser($userId);
$hasSubscription = (bool)hasActiveSubscription($userId);
$subscription = getSubscriptionInfo($userId);

$libraryData = [];
foreach ($children as $child) {
    $childId = $child['child_id'];
    $library = getChildLibrary($childId);

    $grouped = [];
    foreach ($library as $item) {
        $bid = $item['book_id'];

        if (!isset($grouped[$bid])) {
            $formats = getBookFormats($bid);
            $hasAudio = false;
            $hasPdf = false;
            foreach ($formats as $f) {
                if ($f['type'] === 'audio') $hasAudio = true;
                if ($f['type'] === 'pdf') $hasPdf = true;
            }

            $audioProgress = 0;
            if ($hasAudio) {
                $progress = getAudioProgress($childId, $bid);
                if ($progress) {
                    $duration = 0;
                    foreach ($formats as $f) {
                        if ($f['type'] === 'audio' && $f['duration']) { $duration = $f['duration']; break; }
                    }
                    if ($duration > 0) {
                        $audioProgress = min(100, round(($progress['seconds_position'] / $duration) * 100));
                    }
                }
            }

            $grouped[$bid] = [
                'book_id' => $bid,
                'title' => $item['title'],
                'author' => $item['author'],
                'cover_image' => $item['cover_image'],
                'age_label' => $item['age_label'],
                'has_audio' => $hasAudio,
                'has_pdf' => $hasPdf,
                'audio_progress' => $audioProgress,
            ];
        }
    }

    $libraryData[$childId] = [
        'child' => $child,
        'books' => array_values($grouped),
        'total' => count($grouped),
    ];
}

$totalBooks = 0;
foreach ($libraryData as $ld) { $totalBooks += $ld['total']; }
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Моя библиотека – Чудо-сказка</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .lib-container{max-width:1100px;margin:0 auto;padding:40px 0;}
        .lib-title{font-size:2rem;margin-bottom:25px;}
        .lib-stats{display:flex;gap:15px;margin-bottom:30px;flex-wrap:wrap;}
        .lib-stat{background:white;border:1px solid #ffe0c4;border-radius:16px;padding:15px 25px;text-align:center;}
        .lib-stat h3{font-size:1.8rem;color:#c4562c;}
        .lib-stat p{color:#888;font-size:0.85rem;}
        .lib-stat.active{background:#e6f7e6;border-color:#8bc9b6;}
        .lib-stat.active h3{color:#5ba88e;}
        .lib-stat.inactive{background:#fff0ed;border-color:#ffc289;}
        .lib-stat.inactive h3{color:#ff6b3d;}
        .child-section{margin-bottom:40px;}
        .child-header{display:flex;align-items:center;gap:15px;margin-bottom:20px;padding-bottom:15px;border-bottom:2px solid #ffe0c4;}
        .child-avatar{width:50px;height:50px;border-radius:50%;background:linear-gradient(135deg,#ff9068,#ff6b3d);color:white;display:flex;align-items:center;justify-content:center;font-size:1.4rem;font-weight:700;flex-shrink:0;}
        .child-info h2{font-size:1.3rem;margin-bottom:2px;}
        .child-info p{color:#888;font-size:0.9rem;}
        .books-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:20px;}
        .lib-card{background:white;border:1px solid #ffe0c4;border-radius:16px;overflow:hidden;transition:0.2s;}
        .lib-card:hover{box-shadow:0 8px 20px rgba(0,0,0,0.08);transform:translateY(-3px);}
        .lib-card-cover{height:180px;background:#f4ece2;display:flex;align-items:center;justify-content:center;overflow:hidden;}
        .lib-card-cover img{width:100%;height:100%;object-fit:cover;}
        .lib-card-cover .no-cover{font-size:3rem;color:#ddd;}
        .lib-card-body{padding:15px;}
        .lib-card-body h3{font-size:1rem;margin-bottom:4px;color:#2d2a26;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
        .lib-card-body .author{color:#888;font-size:0.85rem;margin-bottom:8px;}
        .lib-card-meta{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:10px;}
        .format-badge{background:#fff3e8;color:#c4562c;padding:3px 10px;border-radius:20px;font-size:0.7rem;font-weight:600;}
        .age-badge{background:#f0f9ff;color:#5b8fb9;padding:3px 10px;border-radius:20px;font-size:0.7rem;font-weight:600;}
        .progress-section{margin-top:8px;}
        .progress-bar{height:5px;background:#f0e5da;border-radius:3px;overflow:hidden;}
        .progress-fill{height:100%;border-radius:3px;background:linear-gradient(90deg,#ff9068,#ff6b3d);}
        .progress-label{font-size:0.7rem;color:#888;margin-top:3px;display:flex;justify-content:space-between;}
        .lib-card-actions{margin-top:12px;display:flex;gap:8px;}
        .btn-lib{flex:1;padding:8px;border-radius:10px;text-align:center;text-decoration:none;font-weight:600;font-size:0.85rem;transition:0.2s;border:none;cursor:pointer;}
        .btn-lib.listen{background:linear-gradient(95deg,#ff9068,#ff6b3d);color:white;}
        .btn-lib.read{background:linear-gradient(95deg,#8bc9b6,#5ba88e);color:white;}
        .btn-lib:hover{transform:translateY(-1px);box-shadow:0 4px 10px rgba(0,0,0,0.1);}
        .empty-child{text-align:center;padding:30px;color:#aaa;font-size:0.95rem;}
        .empty-child a{color:#ff8a5c;text-decoration:none;}
    </style>
</head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>

<main>
    <div class="lib-container container">
        <h1 class="lib-title">Моя библиотека</h1>

        <div class="lib-stats">
            <div class="lib-stat"><h3><?= count($children) ?></h3><p>Детей</p></div>
            <div class="lib-stat"><h3><?= $totalBooks ?></h3><p>Книг</p></div>
            <?php if ($hasSubscription): ?>
                <div class="lib-stat active"><h3>Подписка</h3><p>Активна до <?= date('d.m', strtotime($subscription['expires_at'])) ?></p></div>
            <?php else: ?>
                <div class="lib-stat inactive"><h3>Нет</h3><p>Нет подписки</p></div>
            <?php endif; ?>
        </div>

        <?php if (empty($children)): ?>
            <div class="empty-child">
                <p>Пока нет профилей детей. <a href="/parent/children.php">Добавьте ребёнка</a></p>
            </div>
        <?php else: ?>
            <?php foreach ($libraryData as $childId => $ld): ?>
                <div class="child-section">
                    <div class="child-header">
                        <div class="child-avatar"><?= mb_substr($ld['child']['name'], 0, 1) ?></div>
                        <div class="child-info">
                            <h2><?= e($ld['child']['name']) ?></h2>
                            <p><?= e($ld['child']['age_label'] ?? '') ?> | <?= $ld['total'] ?> книг</p>
                        </div>
                    </div>

                    <?php if (empty($ld['books'])): ?>
                        <div class="empty-child">Книг пока нет. <a href="/catalog.php">Посмотреть каталог</a></div>
                    <?php else: ?>
                        <div class="books-grid">
                            <?php foreach ($ld['books'] as $book): ?>
                                <div class="lib-card" id="lib-book-<?= $book['book_id'] ?>">
                                    <a href="/book.php?id=<?= $book['book_id'] ?>" class="lib-card-cover" style="text-decoration:none;">
                                        <?php if (!empty($book['cover_image'])): ?>
                                            <img src="<?= UPLOADS_URL . 'covers/' . basename($book['cover_image']) ?>" alt="<?= e($book['title']) ?>">
                                        <?php else: ?>
                                            <div class="no-cover"><i class="fas fa-book"></i></div>
                                        <?php endif; ?>
                                    </a>
                                    <div class="lib-card-body">
                                        <h3><a href="/book.php?id=<?= $book['book_id'] ?>" style="color:inherit;text-decoration:none;"><?= e($book['title']) ?></a></h3>
                                        <p class="author"><?= e($book['author'] ?: 'Народная') ?></p>
                                        <div class="lib-card-meta">
                                            <?php if ($book['has_audio']): ?>
                                                <span class="format-badge"><i class="fas fa-headphones"></i> Аудио</span>
                                            <?php endif; ?>
                                            <?php if ($book['has_pdf']): ?>
                                                <span class="format-badge"><i class="fas fa-book-open"></i> Книга</span>
                                            <?php endif; ?>
                                            <?php if ($book['age_label']): ?>
                                                <span class="age-badge"><?= e($book['age_label']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($book['audio_progress'] > 0): ?>
                                            <div class="progress-section">
                                                <div class="progress-bar">
                                                    <div class="progress-fill" style="width:<?= $book['audio_progress'] ?>%"></div>
                                                </div>
                                                <div class="progress-label">
                                                    <span>Прослушано</span>
                                                    <span><?= $book['audio_progress'] ?>%</span>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                        <div class="lib-card-actions">
                                            <?php if ($book['has_audio'] && $book['has_pdf']): ?>
                                                <a href="/child/view.php?id=<?= $book['book_id'] ?>&child_id=<?= $ld['child']['child_id'] ?>" class="btn-lib listen"><i class="fas fa-book-open"></i> Открыть</a>
                                            <?php elseif ($book['has_audio']): ?>
                                                <a href="/child/view.php?id=<?= $book['book_id'] ?>&child_id=<?= $ld['child']['child_id'] ?>&mode=listen" class="btn-lib listen"><i class="fas fa-headphones"></i> Слушать</a>
                                            <?php elseif ($book['has_pdf']): ?>
                                                <a href="/child/view.php?id=<?= $book['book_id'] ?>&child_id=<?= $ld['child']['child_id'] ?>&mode=read" class="btn-lib read"><i class="fas fa-book-open"></i> Читать</a>
                                            <?php endif; ?>
                                            <button class="btn-lib" style="background:var(--accent-light);color:var(--accent);" onclick="removeBook(<?= $ld['child']['child_id'] ?>, <?= $book['book_id'] ?>)"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<div class="added-toast" id="toast"></div>

<script>
function showToast(msg) {
    var t = document.getElementById('toast');
    if (!t) return;
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(function() { t.classList.remove('show'); }, 2000);
}

function removeBook(childId, bookId) {
    if (!confirm('Удалить книгу из библиотеки?')) return;
    var fd = new FormData();
    fd.append('book_id', bookId);
    fd.append('child_id', childId);
    fd.append('action', 'remove');
    fetch('/ajax/bookmark.php', { method: 'POST', body: fd })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        if (d.success) {
            showToast('Книга удалена');
            var el = document.getElementById('lib-book-' + bookId);
            if (el) {
                el.style.opacity = '0';
                el.style.transform = 'scale(0.9)';
                el.style.transition = '0.3s';
                setTimeout(function() { el.remove(); }, 300);
            }
        } else {
            showToast(d.error || 'Ошибка');
        }
    });
}
</script>

<style>
.added-toast{position:fixed;top:24px;right:24px;background:var(--text-primary);color:white;padding:14px 24px;border-radius:var(--radius-sm);z-index:9999;opacity:0;transform:translateY(-10px);transition:0.3s;pointer-events:none;font-weight:600;}
.added-toast.show{opacity:1;transform:translateY(0);}
</style>
</body></html>
