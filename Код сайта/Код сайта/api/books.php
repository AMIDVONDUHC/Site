<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

$search = $_GET['search'] ?? '';
$age = $_GET['age'] ?? '';
$genre = $_GET['genre'] ?? '';

$sql = "SELECT book_id, title, author, age_label, genre, description, cover_image, price FROM books WHERE is_active = 1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (title LIKE ? OR author LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
if (!empty($age)) {
    $sql .= " AND age_label = ?";
    $params[] = $age;
}
if (!empty($genre)) {
    $sql .= " AND genre = ?";
    $params[] = $genre;
}

$sql .= " ORDER BY created_at DESC LIMIT 50";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);
