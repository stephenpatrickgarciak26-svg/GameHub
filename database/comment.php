<?php
require_once __DIR__ . '/db.php';
header('Content-Type: application/json');

$user = current_user($pdo);

function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

// 🟢 GET - Fetch all comments for a post
if ($method === 'GET') {
    $post_id = intval($_GET['post_id'] ?? 0);
    if ($post_id <= 0) respond(['success' => false, 'error' => 'Invalid post ID.'], 400);

    try {
        $stmt = $pdo->prepare("
            SELECT c.id, c.user_id, u.username, c.content, c.created_at
            FROM comments c 
            JOIN users u ON c.user_id = u.id
            WHERE c.post_id = :pid
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([':pid' => $post_id]);
        $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        respond(['success' => true, 'comments' => $comments, 'user' => $user]);
    } catch (Exception $e) {
        respond(['success' => false, 'error' => 'Failed to load comments.'], 500);
    }
}

// 🟡 POST - Add a new comment
elseif ($method === 'POST') {
    if (!$user) respond(['success' => false, 'error' => 'Login required.'], 403);

    $data = json_decode(file_get_contents("php://input"), true);
    $post_id = intval($data['post_id'] ?? 0);
    $content = trim($data['content'] ?? '');

    if ($post_id <= 0 || $content === '') respond(['success' => false, 'error' => 'Missing fields.'], 400);

    try {
        $stmt = $pdo->prepare("INSERT INTO comments (user_id, post_id, content, created_at) VALUES (:uid, :pid, :content, NOW())");
        $stmt->execute([
            ':uid' => $user['id'],
            ':pid' => $post_id,
            ':content' => htmlspecialchars($content, ENT_QUOTES, 'UTF-8')
        ]);

        $commentId = $pdo->lastInsertId();
        $stmt = $pdo->prepare("
            SELECT c.id, c.user_id, u.username, c.content, c.created_at
            FROM comments c 
            JOIN users u ON c.user_id = u.id
            WHERE c.id = :cid
        ");
        $stmt->execute([':cid' => $commentId]);
        $newComment = $stmt->fetch(PDO::FETCH_ASSOC);

        respond(['success' => true, 'comment' => $newComment]);
    } catch (Exception $e) {
        respond(['success' => false, 'error' => 'Failed to add comment.'], 500);
    }
}

// 🔴 DELETE - Remove a comment
elseif ($method === 'DELETE') {
    if (!$user) respond(['success' => false, 'error' => 'Login required.'], 403);

    $data = json_decode(file_get_contents("php://input"), true);
    $comment_id = intval($data['comment_id'] ?? 0);

    if ($comment_id <= 0) respond(['success' => false, 'error' => 'Invalid comment ID.'], 400);

    try {
        // check if the comment exists and belongs to the current user
        $stmt = $pdo->prepare("SELECT * FROM comments WHERE id = :cid");
        $stmt->execute([':cid' => $comment_id]);
        $comment = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$comment) {
            respond(['success' => false, 'error' => 'Comment not found.'], 404);
        }

        if ($comment['user_id'] != $user['id']) {
            respond(['success' => false, 'error' => 'You can only delete your own comment.'], 403);
        }

        // delete the comment
        $stmt = $pdo->prepare("DELETE FROM comments WHERE id = :cid");
        $stmt->execute([':cid' => $comment_id]);

        respond(['success' => true, 'message' => 'Comment deleted successfully.']);
    } catch (Exception $e) {
        respond(['success' => false, 'error' => 'Failed to delete comment.'], 500);
    }
}

// 🚫 Invalid method
else {
    respond(['success' => false, 'error' => 'Method not allowed.'], 405);
}
