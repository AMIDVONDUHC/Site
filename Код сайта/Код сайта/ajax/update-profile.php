<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') { echo json_encode(['success'=>false,'error'=>'Неавторизован']); exit; }
$userId = $_SESSION['user_id'];
$fullName = trim($_POST['full_name'] ?? '');
if (empty($fullName)) { echo json_encode(['success'=>false,'error'=>'Имя не может быть пустым']); exit; }
$stmt = $pdo->prepare("UPDATE users SET full_name = ? WHERE user_id = ?");
if ($stmt->execute([$fullName, $userId])) { $_SESSION['full_name'] = $fullName; echo json_encode(['success'=>true, 'full_name'=>$fullName]); }
else echo json_encode(['success'=>false,'error'=>'Ошибка БД']);