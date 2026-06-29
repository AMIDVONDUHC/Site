<?php
if (empty($_SESSION['child_mode'])) {
    header('Location: /parent/dashboard.php');
    exit;
}
