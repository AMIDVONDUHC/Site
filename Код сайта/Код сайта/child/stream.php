<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$bookId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$childId = 0;
if (isset($_SESSION['child_id'])) {
    $childId = (int)$_SESSION['child_id'];
} elseif (isset($_SESSION['user_id']) && $_SESSION['role'] === 'parent') {
    $childId = isset($_GET['child_id']) ? (int)$_GET['child_id'] : 0;
}

if (!$bookId || !$childId) {
    http_response_code(403);
    exit;
}

$stmt = $pdo->prepare("SELECT type, file_path FROM book_formats WHERE book_id = ? AND type = 'audio' LIMIT 1");
$stmt->execute([$bookId]);
$format = $stmt->fetch();

if (!$format) {
    http_response_code(404);
    exit;
}

if (!childHasAccess($childId, $bookId, 'audio')) {
    http_response_code(403);
    exit;
}

$filePath = $_SERVER['DOCUMENT_ROOT'] . $format['file_path'];

if (!file_exists($filePath)) {
    http_response_code(404);
    echo "File not found: " . $format['file_path'];
    exit;
}

$fileSize = filesize($filePath);

header('Content-Type: audio/mpeg');
header('Accept-Ranges: bytes');
header("Content-Length: $fileSize");
header('Cache-Control: public, max-age=3600');

if (isset($_SERVER['HTTP_RANGE'])) {
    $range = $_SERVER['HTTP_RANGE'];
    preg_match('/bytes=(\d+)-(\d*)/', $range, $matches);
    $start = (int)$matches[1];
    $end = isset($matches[2]) && $matches[2] !== '' ? (int)$matches[2] : $fileSize - 1;
    $length = $end - $start + 1;

    header('HTTP/1.1 206 Partial Content');
    header("Content-Range: bytes $start-$end/$fileSize");
    header("Content-Length: $length");

    $fp = fopen($filePath, 'rb');
    fseek($fp, $start);
    echo fread($fp, $length);
    fclose($fp);
} else {
    readfile($filePath);
}
