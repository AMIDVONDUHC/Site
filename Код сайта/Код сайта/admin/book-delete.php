<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_guard.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookId = (int)($_POST['book_id'] ?? 0);
    if ($bookId) {
        $book = getBookById($bookId);
        $stmt = $pdo->prepare("DELETE FROM books WHERE book_id = ?");
        $stmt->execute([$bookId]);
        logAdminAction($_SESSION['user_id'], 'delete_book', $book['title'] ?? "ID: $bookId");
    }
}
redirect('/admin/books.php');
