<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') { echo json_encode(['success'=>false,'error'=>'Неавторизован']); exit; }
$userId = $_SESSION['user_id'];
$childId = (int)($_GET['id'] ?? 0);
if (!$childId) { echo json_encode(['success'=>false,'error'=>'Неверный ID']); exit; }
$stmt = $pdo->prepare("DELETE FROM children WHERE child_id = ? AND parent_id = ?");
if ($stmt->execute([$childId, $userId])) echo json_encode(['success'=>true]);
else echo json_encode(['success'=>false,'error'=>'Ошибка удаления']);