<?php
require_once __DIR__ . '/db.php';
$user = current_user($pdo);
if (!$user) die(json_encode(['success'=>false, 'error'=>'Not logged in']));

$data = json_decode(file_get_contents('php://input'), true);
$post_id = intval($data['post_id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM posts WHERE id=?");
$stmt->execute([$post_id]);
$post = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$post || $post['user_id'] != $user['id'])
  die(json_encode(['success'=>false, 'error'=>'Unauthorized']));

$pdo->prepare("DELETE FROM posts WHERE id=?")->execute([$post_id]);
$pdo->prepare("DELETE FROM comments WHERE post_id=?")->execute([$post_id]);
$pdo->prepare("DELETE FROM likes WHERE post_id=?")->execute([$post_id]);
$pdo->prepare("DELETE FROM shares WHERE post_id=?")->execute([$post_id]);

echo json_encode(['success'=>true]);
