<?php
session_start();
unset($_SESSION['child_mode']);
unset($_SESSION['child_id']);
unset($_SESSION['child_name']);
header('Location: /parent/dashboard.php');
exit;
