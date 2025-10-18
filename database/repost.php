<?php
require_once __DIR__ . '/db.php';
$user = current_user($pdo);
if (!$user) die(json_encode(['success'=>false, 'error'=>'Not logged in']));

$data = json_decode(file_get_contents('php://input'), true);
$post_id = intval($data['post_id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM posts WHERE id=?");
$stmt->execute([$post_id]);
$orig = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$orig) die(json_encode(['success'=>false, 'error'=>'Post not found']));

$stmt = $pdo->prepare("INSERT INTO posts (user_id, title, content, category, media, media_type, created_at)
                       VALUES (?, ?, ?, ?, ?, ?, NOW())");
$stmt->execute([
  $user['id'],
  "[Repost] " . $orig['title'],
  $orig['content'],
  $orig['category'],
  $orig['media'],
  $orig['media_type']
]);

echo json_encode(['success'=>true]);
