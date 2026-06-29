<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') { echo json_encode(['success'=>false,'error'=>'Неавторизован']); exit; }
$userId = $_SESSION['user_id'];
$newPass = $_POST['new_password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';
if (strlen($newPass) < 6) { echo json_encode(['success'=>false,'error'=>'Пароль должен быть не менее 6 символов']); exit; }
if ($newPass !== $confirm) { echo json_encode(['success'=>false,'error'=>'Пароли не совпадают']); exit; }
$hash = password_hash($newPass, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
if ($stmt->execute([$hash, $userId])) echo json_encode(['success'=>true]);
else echo json_encode(['success'=>false,'error'=>'Ошибка БД']);