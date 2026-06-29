<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') { echo json_encode(['success'=>false,'error'=>'Неавторизован']); exit; }
$userId = $_SESSION['user_id'];
$childName = trim($_POST['child_name'] ?? '');
$childAge = trim($_POST['child_age'] ?? '');
if (empty($childName)) { echo json_encode(['success'=>false,'error'=>'Введите имя ребёнка']); exit; }
$stmt = $pdo->prepare("INSERT INTO children (parent_id, child_name, child_age) VALUES (?, ?, ?)");
if ($stmt->execute([$userId, $childName, $childAge])) echo json_encode(['success'=>true]);
else echo json_encode(['success'=>false,'error'=>'Ошибка добавления']);