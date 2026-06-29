<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/parent_guard.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $childId = (int)($_POST['child_id'] ?? 0);
    $userId = $_SESSION['user_id'];
    $child = getChild($childId);
    if ($child && $child['user_id'] == $userId) {
        deleteChild($childId);
    }
}
redirect('/parent/children.php');
