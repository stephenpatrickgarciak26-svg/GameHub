<?php
require_once __DIR__ . '/db.php';
header('Content-Type: application/json');

$user = current_user($pdo);
if (!$user) {
  echo json_encode(['success' => false, 'error' => 'You must be logged in.']);
  exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$reason = trim($data['reason'] ?? '');
$post_id = isset($data['post_id']) ? intval($data['post_id']) : null;
$content = trim($data['content'] ?? ''); // Replaces comment_id

if (!$reason || (!$post_id && !$content)) {
  echo json_encode(['success' => false, 'error' => 'Invalid report data.']);
  exit;
}

// Ensure reports table exists with expected columns
try {
  $pdo->exec("CREATE TABLE IF NOT EXISTS reports (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    post_id INT DEFAULT NULL,
    content TEXT DEFAULT NULL,
    reason TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Exception $e) {
  // ignore create errors, will surface on insert
}

try {
  $stmt = $pdo->prepare("INSERT INTO reports (user_id, post_id, content, reason) VALUES (?, ?, ?, ?)");
  $stmt->execute([$user['id'], $post_id, $content, $reason]);
  echo json_encode(['success' => true]);
} catch (Exception $e) {
  echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
