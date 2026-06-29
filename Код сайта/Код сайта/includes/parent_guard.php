<?php
if (empty($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    header('Location: /login.php');
    exit;
}
