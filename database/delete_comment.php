<?php
require_once __DIR__ . '/db.php';
$user = current_user($pdo);
if (!$user) die(json_encode(['success'=>false, 'error'=>'Not logged in']));

$data = json_decode(file_get_contents('php://input'), true);
$comment_id = intval($data['comment_id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM comments WHERE id=?");
$stmt->execute([$comment_id]);
$comment = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$comment || $comment['user_id'] != $user['id'])
  die(json_encode(['success'=>false, 'error'=>'Unauthorized']));

$pdo->prepare("DELETE FROM comments WHERE id=?")->execute([$comment_id]);
echo json_encode(['success'=>true]);
