<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/parent_guard.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_SESSION['user_id'];
    $name = trim($_POST['name'] ?? '');
    $ageLabel = trim($_POST['age_label'] ?? '');
    $timeLimit = 120;

    if (!empty($name)) {
        createChild($userId, $name, $ageLabel, $timeLimit);
    }
}
redirect('/parent/children.php');
