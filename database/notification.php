<?php
require_once __DIR__ . '/db.php';
$user = current_user($pdo);
if (!$user) {
    // For API calls, return JSON error when AJAX; otherwise redirect
    if (!empty($_GET['action']) || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Not authenticated']);
        exit;
    }
    header('Location: login.php');
    exit;
}

// Support AJAX/JSON API for fetching and marking notifications
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'fetch') {
    $stmt = $pdo->prepare("SELECT n.*, a.username AS actor_name FROM notifications n LEFT JOIN users a ON a.id = n.actor_id WHERE n.user_id = :uid ORDER BY n.created_at DESC LIMIT 200");
    $stmt->execute([':uid' => $user['id']]);
    $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
    $cntStmt->execute([':uid' => $user['id']]);
    $unread = (int)$cntStmt->fetchColumn();
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'unread' => $unread, 'notifications' => $notes]);
    exit;
}

// Mark single notification as read (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_read' && isset($_POST['id'])) {
    $id = (int)$_POST['id'];
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :uid");
    $stmt->execute([':id' => $id, ':uid' => $user['id']]);
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit;
}

// Mark all as read (support both form POST and AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['mark_all']) || (isset($_POST['action']) && $_POST['action'] === 'mark_all'))) {
    $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = :uid")->execute([':uid' => $user['id']]);
    if (isset($_POST['action']) && $_POST['action'] === 'mark_all') {
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit;
    }
    header('Location: notifications.php');
    exit;
}

$stmt = $pdo->prepare("SELECT n.*, a.username AS actor_name FROM notifications n LEFT JOIN users a ON a.id = n.actor_id WHERE n.user_id = :uid ORDER BY n.created_at DESC LIMIT 200");
$stmt->execute([':uid' => $user['id']]);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Notifications</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>body{background:#0b1220;color:#e6eef8}</style>
</head>
<body class="bg-gray-900 text-gray-100 p-6">
  <a href="index.php" class="text-green-400">← Back</a>
  <h1 class="text-2xl mt-4">Notifications</h1>
  <form method="post" class="mt-3"><button name="mark_all" class="px-3 py-1 bg-green-500 rounded">Mark all read</button></form>
  <div class="mt-4 space-y-2">
    <?php if (empty($notes)): ?>
      <div class="bg-gray-800 p-3 rounded">No notifications.</div>
    <?php else: foreach($notes as $n): ?>
      <div class="bg-gray-800 p-3 rounded <?= $n['is_read'] ? '' : 'border-l-4 border-green-400' ?>">
        <div class="text-sm text-gray-300"><?=htmlspecialchars($n['actor_name'] ?? 'System')?> • <?=htmlspecialchars($n['type'])?> • <?=htmlspecialchars($n['created_at'])?></div>
        <div class="mt-1 text-gray-200"><?=htmlspecialchars(json_encode(json_decode($n['payload'] ?? '{}'), JSON_UNESCAPED_UNICODE))?></div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</body>
</html>
