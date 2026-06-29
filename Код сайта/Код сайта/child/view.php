<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$child = null;
$isChild = isset($_SESSION['child_mode']) && $_SESSION['child_mode'] === true;
$isParent = isset($_SESSION['user_id']) && $_SESSION['role'] === 'parent';

if ($isChild) {
    $child = getActiveChild();
    if (!$child) redirect('/parent/dashboard.php');
} elseif ($isParent) {
    $childId = isset($_GET['child_id']) ? (int)$_GET['child_id'] : 0;
    if ($childId) {
        $child = getChild($childId);
        if (!$child || $child['user_id'] != $_SESSION['user_id']) redirect('/parent/library.php');
    }
}
if (!$child) redirect('/parent/library.php');

$isBlocked = isChildBlocked($child['child_id']);
$remaining = getRemainingMinutes($child['child_id']);

$bookId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$bookId) redirect('/child/library.php');
$book = getBookById($bookId);
if (!$book) redirect('/child/library.php');

$hasAudio = childHasAccess($child['child_id'], $bookId, 'audio');
$hasPdf = childHasAccess($child['child_id'], $bookId, 'pdf');

$mode = isset($_GET['mode']) ? $_GET['mode'] : 'choose';
if ($mode !== 'read' && $mode !== 'listen') $mode = 'choose';

$parentId = $child['user_id'];
$parentSettings = getParentSettings($parentId);
$secretWord = $parentSettings['secret_word'] ?? 'сказка';
$childBooks = getChildLibrary($child['child_id']);

$demoText = '';
if (!empty($book['full_content'])) $demoText = $book['full_content'];
elseif (!empty($book['demo_text'])) $demoText = $book['demo_text'];
elseif (!empty($book['description'])) $demoText = $book['description'];
else $demoText = '';

$progress = getAudioProgress($child['child_id'], $bookId);
$startPosition = $progress ? (int)$progress['seconds_position'] : 0;

$stmt = $pdo->prepare("SELECT scroll_position, font_size FROM reading_progress WHERE child_id = ? AND book_id = ?");
$stmt->execute([$child['child_id'], $bookId]);
$rp = $stmt->fetch();
$scrollPos = $rp ? (int)$rp['scroll_position'] : 0;
$savedFontSize = $rp ? (int)$rp['font_size'] : 20;

$pdfPath = null;
if ($mode === 'read') {
    $formats = getBookFormats($bookId);
    foreach ($formats as $f) {
        if ($f['type'] === 'pdf') { $pdfPath = $f['file_path']; break; }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($book['title']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Nunito',sans-serif;min-height:100vh;overflow-x:hidden;}
        body.mode-choose{background:linear-gradient(180deg,#e8f4f8,#d4ecf7,#c8e6f5);}
        body.mode-read{background:linear-gradient(180deg,#e8f4f8,#d4ecf7,#c8e6f5);}
        body.mode-listen{background:linear-gradient(180deg,#fce4ec,#f8bbd0,#f48fb1);}

        .child-topbar{position:fixed;top:0;left:0;right:0;z-index:100;background:linear-gradient(135deg,#ff9a9e,#fad0c4);padding:12px 20px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 4px 15px rgba(255,154,158,0.3);}
        .topbar-left{display:flex;gap:12px;align-items:center;}
        .header-btn{cursor:pointer;transition:transform 0.2s;}
        .header-btn:hover{transform:scale(1.1);}
        .header-btn-inner{width:80px;height:80px;border-radius:50%;overflow:hidden;box-shadow:0 4px 12px rgba(0,0,0,0.12);}
        .header-btn-inner img{width:100%;height:100%;object-fit:cover;}
        .exit-text{background:white;color:#ff6b6b;border:none;padding:10px 24px;border-radius:50px;font-family:'Nunito',sans-serif;font-weight:700;font-size:0.95rem;cursor:pointer;transition:0.2s;}
        .exit-text:hover{transform:scale(1.05);box-shadow:0 4px 12px rgba(0,0,0,0.1);}

        .child-content{padding:90px 24px 40px;max-width:800px;margin:0 auto;}
        .book-title-big{text-align:center;margin-bottom:40px;}
        .book-title-big h1{font-size:2.8rem;font-weight:800;color:#2c3e50;}
        .book-title-big .author{color:#7f8c8d;font-size:1.1rem;margin-top:4px;}

        .mode-buttons{display:flex;gap:40px;justify-content:center;flex-wrap:wrap;margin-bottom:30px;}
        .mode-btn{background:none;border:none;cursor:pointer;transition:transform 0.3s;display:flex;flex-direction:column;align-items:center;gap:12px;padding:10px;}
        .mode-btn:hover{transform:scale(1.08);}
        .mode-btn:active{transform:scale(0.95);}
        .mode-btn-label{font-family:'Nunito',sans-serif;font-size:1.2rem;font-weight:700;color:#2c3e50;}
        .mode-btn-icon{width:250px;height:250px;border-radius:50%;overflow:hidden;display:flex;align-items:center;justify-content:center;box-shadow:0 12px 35px rgba(0,0,0,0.12);transition:0.3s;}
        .mode-btn:hover .mode-btn-icon{box-shadow:0 18px 50px rgba(0,0,0,0.18);}
        .mode-btn-icon img{width:100%;height:100%;object-fit:cover;}
        .mode-btn.listen .mode-btn-icon{background:#fff0f3;}
        .mode-btn.read .mode-btn-icon{background:#f0f8ff;}

        .reading-area{background:white;border-radius:20px;overflow:hidden;box-shadow:0 10px 40px rgba(0,0,0,0.08);min-height:70vh;}
        .reading-text{font-size:1.3rem;line-height:2;color:#34495e;white-space:pre-wrap;text-align:justify;background:white;border-radius:30px;padding:40px;box-shadow:0 10px 40px rgba(0,0,0,0.08);position:relative;overflow:hidden;}
        .reading-text::before{content:'';position:absolute;top:0;left:0;right:0;height:6px;background:linear-gradient(90deg,#90caf9,#64b5f6,#42a5f5);border-radius:30px 30px 0 0;}
        .reading-text::first-letter{font-size:3rem;font-weight:800;color:#42a5f5;float:left;margin:0 10px 0 0;line-height:1;}

        .cover-art{width:260px;height:260px;border-radius:50%;margin:0 auto 25px;background:white;box-shadow:0 20px 60px rgba(0,0,0,0.15);overflow:hidden;display:flex;align-items:center;justify-content:center;}
        .cover-art img{width:100%;height:100%;object-fit:cover;}
        .cover-art .placeholder{font-size:5rem;color:#f48fb1;}
        .cover-art.playing{animation:spin 8s linear infinite;}
        @keyframes spin{from{transform:rotate(0deg);}to{transform:rotate(360deg);}}
        .audio-card{background:white;border-radius:30px;padding:30px;box-shadow:0 10px 40px rgba(0,0,0,0.08);}
        .progress-bar-bg{width:100%;height:8px;background:#f0f0f0;border-radius:10px;cursor:pointer;}
        .progress-bar-fill{height:100%;background:linear-gradient(90deg,#ff9a9e,#f48fb1);border-radius:10px;transition:width 0.1s;}
        .time-display{display:flex;justify-content:space-between;margin-top:8px;font-size:0.8rem;color:#999;font-weight:600;}
        .controls{display:flex;align-items:center;justify-content:center;gap:20px;margin:20px 0;}
        .ctrl-btn{width:56px;height:56px;border-radius:50%;border:none;font-size:1.1rem;cursor:pointer;transition:0.2s;display:flex;align-items:center;justify-content:center;}
        .ctrl-btn:hover{transform:scale(1.1);}
        .ctrl-btn.skip{background:#f0f0f0;color:#666;}
        .ctrl-btn.play{width:80px;height:80px;background:linear-gradient(135deg,#ff9a9e,#f48fb1);color:white;font-size:1.8rem;box-shadow:0 8px 25px rgba(244,143,177,0.4);}

        .exit-modal{display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:1000;align-items:center;justify-content:center;backdrop-filter:blur(5px);}
        .exit-modal.show{display:flex;}
        .exit-card{background:white;border-radius:30px;padding:40px;max-width:400px;width:90%;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,0.2);}
        .exit-card h2{font-size:1.5rem;margin-bottom:8px;}
        .exit-card p{color:#7f8c8d;margin-bottom:20px;}
        .exit-card input{width:100%;padding:14px;text-align:center;font-size:1.2rem;border:3px solid #e0e0e0;border-radius:16px;font-family:'Nunito',sans-serif;font-weight:700;transition:0.2s;box-sizing:border-box;}
        .exit-card input:focus{outline:none;border-color:#ff9a9e;}
        .exit-card .exit-actions{display:flex;gap:10px;margin-top:16px;}
        .exit-card .exit-actions button{flex:1;padding:12px;border-radius:16px;font-family:'Nunito',sans-serif;font-weight:700;font-size:1rem;cursor:pointer;border:none;transition:0.2s;}
        .exit-card .exit-actions .btn-cancel{background:#e0e0e0;color:#666;}
        .exit-card .exit-actions .btn-confirm{background:linear-gradient(135deg,#ff9a9e,#fad0c4);color:white;}
        .exit-card .exit-actions button:hover{transform:translateY(-2px);}
        .exit-error{color:#ff6b6b;font-weight:700;margin-top:10px;font-size:0.9rem;}

        .book-item{display:flex;gap:12px;padding:12px;border-radius:16px;cursor:pointer;transition:0.2s;align-items:center;border:2px solid transparent;}
        .book-item:hover{background:#fff0f3;border-color:#ff9a9e;}
        .book-item.active{background:#fff0f3;border-color:#ff9a9e;}
        .book-item-cover{width:50px;height:65px;border-radius:8px;overflow:hidden;background:#f0e5da;flex-shrink:0;}
        .book-item-cover img{width:100%;height:100%;object-fit:cover;}
        .book-item-info h4{font-size:0.95rem;color:#2c3e50;margin-bottom:2px;}
        .book-item-info p{font-size:0.8rem;color:#7f8c8d;}

        .time-badge{position:fixed;bottom:20px;right:20px;background:white;padding:10px 18px;border-radius:50px;font-weight:700;font-size:0.9rem;color:#7f8c8d;box-shadow:0 4px 12px rgba(0,0,0,0.1);z-index:50;}
        .time-badge.warning{background:#fff3cd;color:#856404;}
        .time-badge.danger{background:#ffe0e0;color:#c0392b;}
        @media(max-width:600px){
            .header-btn-inner{width:40px;height:40px;}
            .topbar-left{gap:8px;}
        }
    </style>
</head>
<body class="mode-<?= $mode ?>">

<div class="child-topbar">
    <div class="topbar-left">
        <?php if ($mode !== 'choose'): ?>
            <div class="header-btn" onclick="showBooksModal()">
                <div class="header-btn-inner"><img src="/assets/images/fairytale-chars.png" alt="Books"></div>
            </div>
            <?php if ($hasAudio && $mode === 'read'): ?>
                <div class="header-btn" onclick="switchMode()">
                    <div class="header-btn-inner"><img src="/assets/images/ear-listen.png" alt=""></div>
                </div>
            <?php endif; ?>
            <?php if ($hasPdf && $mode === 'listen'): ?>
                <div class="header-btn" onclick="switchMode()">
                    <div class="header-btn-inner"><img src="/assets/images/book-icon.svg" alt=""></div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <button class="exit-text" onclick="showExitModal()">&#1042;&#1099;&#1081;&#1090;&#1080;</button>
</div>

<div class="child-content">
    <div class="book-title-big">
        <h1><?= e($book['title']) ?></h1>
    </div>

<?php if ($mode === 'choose'): ?>
    <div class="mode-buttons">
        <?php if ($hasAudio): ?>
            <button class="mode-btn listen" onclick="location.href='?id=<?= $bookId ?>&child_id=<?= $child['child_id'] ?>&mode=listen'">
                <div class="mode-btn-icon"><img src="/assets/images/ear-listen.png" alt=""></div>
                <div class="mode-btn-label">&#1057;&#1083;&#1091;&#1096;&#1072;&#1090;&#1100;</div>
            </button>
        <?php endif; ?>
        <?php if ($hasPdf): ?>
            <button class="mode-btn read" onclick="location.href='?id=<?= $bookId ?>&child_id=<?= $child['child_id'] ?>&mode=read'">
                <div class="mode-btn-icon"><img src="/assets/images/book-icon.svg" alt=""></div>
                <div class="mode-btn-label">&#1063;&#1080;&#1090;&#1072;&#1090;&#1100;</div>
            </button>
        <?php endif; ?>
    </div>

<?php elseif ($mode === 'read'): ?>
    <div class="reading-area">
        <?php if ($pdfPath && file_exists($_SERVER['DOCUMENT_ROOT'] . $pdfPath)): ?>
            <div id="pdfContainer" style="width:100%;min-height:70vh;"></div>
            <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
            <script>
            pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
            pdfjsLib.getDocument('<?= $pdfPath ?>').promise.then(function(pdf) {
                for (var i = 1; i <= pdf.numPages; i++) {
                    pdf.getPage(i).then(function(page) {
                        var v = page.getViewport({scale:1.5});
                        var c = document.createElement('canvas');
                        c.height = v.height; c.width = v.width;
                        c.style.width = '100%'; c.style.height = 'auto'; c.style.display = 'block';
                        document.getElementById('pdfContainer').appendChild(c);
                        page.render({canvasContext: c.getContext('2d'), viewport: v});
                    });
                }
            });
            </script>
        <?php else: ?>
            <div class="reading-text" id="readingText"><?= nl2br(e($demoText)) ?></div>
        <?php endif; ?>
    </div>

<?php elseif ($mode === 'listen'): ?>
    <div style="text-align:center;">
        <div class="cover-art" id="coverArt">
            <?php if (!empty($book['cover_image'])): ?>
                <img src="<?= UPLOADS_URL . 'covers/' . basename($book['cover_image']) ?>" alt="">
            <?php else: ?>
                <div class="placeholder">&#127925;</div>
            <?php endif; ?>
        </div>
        <div class="audio-card">
            <div class="progress-bar-bg" id="progressBar"><div class="progress-bar-fill" id="progressFill"></div></div>
            <div class="time-display"><span id="currentTime">0:00</span><span id="duration">0:00</span></div>
            <div class="controls">
                <button class="ctrl-btn skip" onclick="skip(-15)">&#9664;&#9664;</button>
                <button class="ctrl-btn play" id="playBtn" onclick="togglePlay()">&#9654;</button>
                <button class="ctrl-btn skip" onclick="skip(15)">&#9654;&#9654;</button>
            </div>
        </div>
    </div>
    <audio id="audioPlayer" preload="metadata">
        <source src="/child/stream.php?id=<?= $bookId ?>&child_id=<?= $child['child_id'] ?>" type="audio/mpeg">
    </audio>
<?php endif; ?>
</div>

<?php if ($isBlocked): ?>
    <div class="time-badge danger">&#1042;&#1088;&#1077;&#1084;&#1103; &#1074;&#1099;&#1096;&#1083;&#1086;!</div>
<?php else: ?>
    <div class="time-badge" id="timeBadge"></div>
<?php endif; ?>

<div class="exit-modal" id="booksModal">
    <div class="exit-card" style="max-width:500px;max-height:80vh;overflow-y:auto;">
        <h2>&#1052;&#1086;&#1080; &#1089;&#1082;&#1072;&#1079;&#1082;&#1080;</h2>
        <p style="margin-bottom:20px;">&#1042;&#1099;&#1073;&#1077;&#1088;&#1080; &#1089;&#1082;&#1072;&#1079;&#1082;&#1091;</p>
        <div id="booksList"></div>
        <div class="exit-actions"><button class="btn-cancel" onclick="document.getElementById('booksModal').classList.remove('show')">&#1047;&#1072;&#1082;&#1088;&#1099;&#1090;&#1100;</button></div>
    </div>
</div>

<div class="exit-modal" id="exitModal">
    <div class="exit-card">
        <h2>&#1042;&#1099;&#1093;&#1086;&#1076;</h2>
        <p>&#1055;&#1086;&#1087;&#1088;&#1086;&#1089;&#1080; &#1088;&#1086;&#1076;&#1080;&#1090;&#1077;&#1083;&#1103; &#1074;&#1074;&#1077;&#1089;&#1090;&#1080; &#1089;&#1083;&#1086;&#1074;&#1086;</p>
        <input type="text" id="secretInput" placeholder="&#1050;&#1086;&#1076;&#1086;&#1074;&#1086;&#1077; &#1089;&#1083;&#1086;&#1074;&#1086;..." autocomplete="off">
        <div class="exit-error" id="exitError"></div>
        <div class="exit-actions">
            <button class="btn-cancel" onclick="hideExitModal()">&#1054;&#1089;&#1090;&#1072;&#1090;&#1100;&#1089;&#1103;</button>
            <button class="btn-confirm" onclick="confirmExit()">&#1042;&#1099;&#1081;&#1090;&#1080;</button>
        </div>
    </div>
</div>

<script>
var secretWord = '<?= e($secretWord) ?>';
var exitUrl = <?= $isParent ? '"/parent/library.php"' : '"/child/library.php"' ?>;
var bookId = <?= $bookId ?>;
var childId = <?= $child['child_id'] ?>;
var currentMode = '<?= $mode ?>';
var childBooks = <?= json_encode($childBooks, JSON_UNESCAPED_UNICODE) ?>;
var currentBookId = <?= $bookId ?>;
var remainingSeconds = <?= $remaining * 60 ?>;
var isBlocked = <?= $isBlocked ? 'true' : 'false' ?>;
var timeBadge = document.getElementById('timeBadge');
var savedScrollPos = <?= $scrollPos ?>;
var savedFontSize = <?= $savedFontSize ?>;

function switchMode() {
    <?php if ($mode === 'read'): ?>saveReadingProgress();<?php endif; ?>
    <?php if ($mode === 'listen'): ?>if (typeof audio !== 'undefined') saveProgress();<?php endif; ?>
    var newMode = currentMode === 'read' ? 'listen' : 'read';
    window.location.href = '?id=' + bookId + '&child_id=' + childId + '&mode=' + newMode;
}

function changeFontSize(d) {
    var el = document.getElementById('readingText');
    if (!el) return;
    var size = parseInt(window.getComputedStyle(el).fontSize) + d;
    size = Math.max(14, Math.min(32, size));
    el.style.fontSize = size + 'px';
    saveReadingProgress();
}

function saveReadingProgress() {
    var el = document.getElementById('readingText');
    if (!el) return;
    var form = document.createElement('form');
    form.method = 'POST'; form.action = '/ajax/reading-progress.php'; form.target = 'saveFrame'; form.style.display = 'none';
    var fields = {book_id: bookId, child_id: childId, scroll_position: window.scrollY, font_size: parseInt(window.getComputedStyle(el).fontSize)};
    for (var k in fields) { var i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = fields[k]; form.appendChild(i); }
    document.body.appendChild(form); form.submit(); document.body.removeChild(form);
}

<?php if ($mode === 'read'): ?>
setInterval(saveReadingProgress, 5000);
window.addEventListener('load', function() {
    if (savedScrollPos > 0) setTimeout(function() { window.scrollTo(0, savedScrollPos); }, 200);
    if (savedFontSize !== 20) { var el = document.getElementById('readingText'); if (el) el.style.fontSize = savedFontSize + 'px'; }
});
var scrollTimer;
window.addEventListener('scroll', function() { clearTimeout(scrollTimer); scrollTimer = setTimeout(saveReadingProgress, 500); });
<?php endif; ?>

function updateTimer() {
    if (!timeBadge) return;
    if (isBlocked || remainingSeconds <= 0) {
        timeBadge.innerHTML = '&#1042;&#1088;&#1077;&#1084;&#1103; &#1074;&#1099;&#1096;&#1083;&#1086;!'; timeBadge.className = 'time-badge danger';
        if (typeof audio !== 'undefined' && !audio.paused) audio.pause();
        if (!document.getElementById('exitModal').classList.contains('show')) showExitModal();
        return;
    }
    var m = Math.floor(remainingSeconds / 60); var s = remainingSeconds % 60;
    timeBadge.innerHTML = m + ':' + (s < 10 ? '0' : '') + s;
    if (remainingSeconds <= 300) timeBadge.className = 'time-badge warning';
    remainingSeconds--;
}
updateTimer();
setInterval(updateTimer, 1000);
setInterval(function() {
    if (!isBlocked && remainingSeconds > 0) fetch('/child/update-time.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'child_id=' + childId});
}, 60000);

function showBooksModal() {
    var list = document.getElementById('booksList');
    var html = '';
    childBooks.forEach(function(b) {
        var active = b.book_id == currentBookId;
        var cover = b.cover_image ? '<img src="/uploads/covers/' + b.cover_image.split('/').pop() + '">' : '<div style="width:100%;height:100%;background:#f0e5da;display:flex;align-items:center;justify-content:center;">&#128214;</div>';
        html += '<div class="book-item' + (active ? ' active' : '') + '" onclick="goToBook(' + b.book_id + ')"><div class="book-item-cover">' + cover + '</div><div class="book-item-info"><h4>' + b.title + '</h4><p>' + (b.author || '') + '</p></div></div>';
    });
    list.innerHTML = html;
    document.getElementById('booksModal').classList.add('show');
}

function goToBook(id) { window.location.href = '?id=' + id + '&child_id=' + childId + '&mode=' + currentMode; }

<?php if ($mode === 'listen'): ?>
var audio = document.getElementById('audioPlayer');
var playIcon = document.getElementById('playBtn');
var coverArt = document.getElementById('coverArt');
var progressFill = document.getElementById('progressFill');
var progressBar = document.getElementById('progressBar');
var startPosition = <?= $startPosition ?>;
var saveTimer;

audio.addEventListener('loadedmetadata', function() { if (startPosition > 0) audio.currentTime = startPosition; document.getElementById('duration').textContent = formatTime(audio.duration); });
audio.addEventListener('timeupdate', function() { if (audio.duration) { progressFill.style.width = (audio.currentTime / audio.duration * 100) + '%'; document.getElementById('currentTime').textContent = formatTime(audio.currentTime); } });
audio.addEventListener('play', function() { playIcon.innerHTML = '&#9646;&#9646;'; coverArt.classList.add('playing'); saveTimer = setInterval(saveProgress, 5000); });
audio.addEventListener('pause', function() { playIcon.innerHTML = '&#9654;'; coverArt.classList.remove('playing'); clearInterval(saveTimer); saveProgress(); });

function togglePlay() { if (audio.paused) audio.play(); else audio.pause(); }
function skip(s) { audio.currentTime = Math.max(0, Math.min(audio.duration || 0, audio.currentTime + s)); }
function formatTime(s) { if (isNaN(s)) return '0:00'; var m = Math.floor(s/60); var sec = Math.floor(s%60); return m + ':' + (sec < 10 ? '0' : '') + sec; }
function saveProgress() {
    if (audio.currentTime > 0) { var form = document.createElement('form'); form.method = 'POST'; form.action = '/child/save-progress.php'; form.target = 'saveFrame'; form.style.display = 'none';
    var fields = {book_id: bookId, child_id: childId, seconds: Math.floor(audio.currentTime)}; for (var k in fields) { var i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = fields[k]; form.appendChild(i); }
    document.body.appendChild(form); form.submit(); document.body.removeChild(form); }
}
progressBar.addEventListener('click', function(e) { var r = this.getBoundingClientRect(); audio.currentTime = ((e.clientX - r.left) / r.width) * (audio.duration || 0); });
<?php endif; ?>

function showExitModal() {
    <?php if ($mode === 'listen'): ?>if (typeof audio !== 'undefined') audio.pause();<?php endif; ?>
    document.getElementById('exitModal').classList.add('show');
    document.getElementById('secretInput').value = '';
    document.getElementById('exitError').textContent = '';
    document.getElementById('secretInput').focus();
}
function hideExitModal() { if (isBlocked || remainingSeconds <= 0) return; document.getElementById('exitModal').classList.remove('show'); }
function confirmExit() {
    if (document.getElementById('secretInput').value.trim().toLowerCase() === secretWord.toLowerCase()) {
        <?php if ($mode === 'listen'): ?>if (typeof audio !== 'undefined' && audio.currentTime > 0) { var p = new URLSearchParams(); p.append('book_id', bookId); p.append('child_id', childId); p.append('seconds', Math.floor(audio.currentTime)); navigator.sendBeacon('/child/save-progress.php', p); }<?php endif; ?>
        <?php if ($mode === 'read'): ?>saveReadingProgress();<?php endif; ?>
        window.location.href = exitUrl;
    } else { document.getElementById('exitError').textContent = '&#1053;&#1077;&#1074;&#1077;&#1088;&#1085;&#1086;&#1077; &#1089;&#1083;&#1086;&#1074;&#1086;!'; document.getElementById('secretInput').value = ''; document.getElementById('secretInput').focus(); }
}
document.getElementById('secretInput').addEventListener('keydown', function(e) { if (e.key === 'Enter') confirmExit(); });
document.getElementById('exitModal').addEventListener('click', function(e) { if (remainingSeconds <= 0) return; if (e.target === this) hideExitModal(); });

window.addEventListener('beforeunload', function() {
    <?php if ($mode === 'read'): ?>
    var el = document.getElementById('readingText');
    if (el) { var p = new URLSearchParams(); p.append('book_id', bookId); p.append('child_id', childId); p.append('scroll_position', window.scrollY); p.append('font_size', parseInt(window.getComputedStyle(el).fontSize)); navigator.sendBeacon('/ajax/reading-progress.php', p); }
    <?php endif; ?>
    <?php if ($mode === 'listen'): ?>
    if (typeof audio !== 'undefined' && audio.currentTime > 0) { var p = new URLSearchParams(); p.append('book_id', bookId); p.append('child_id', childId); p.append('seconds', Math.floor(audio.currentTime)); navigator.sendBeacon('/child/save-progress.php', p); }
    <?php endif; ?>
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'F11' || e.key === 'F5' || e.key === 'F12') { e.preventDefault(); e.stopPropagation(); return false; }
    if (e.ctrlKey && (e.key === 'r' || e.key === 'w' || e.key === 'u')) { e.preventDefault(); return false; }
    if (e.altKey && e.key === 'F4') { e.preventDefault(); return false; }
    if (e.ctrlKey && e.shiftKey && (e.key === 'I' || e.key === 'J' || e.key === 'C')) { e.preventDefault(); return false; }
}, true);

document.addEventListener('fullscreenchange', function() {
    if (!document.fullscreenElement && isFullScreen && remainingSeconds > 0 && !isBlocked) showExitModal();
});
</script>

<iframe name="saveFrame" style="display:none;"></iframe>
</body>
</html>
