<?php
require_once __DIR__ . '/db.php';

// Accept optional period: today, week, all (default all)
$period = $_GET['period'] ?? 'all';
$where = '';
if ($period === 'today') {
    $where = "WHERE p.created_at >= CURDATE()";
} elseif ($period === 'week') {
    $where = "WHERE p.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
}

try {
    $sql = "SELECT p.*, u.username,
        (SELECT COUNT(*) FROM likes l WHERE l.post_id = p.id) AS likes_count,
        (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comments_count,
        (SELECT COUNT(*) FROM shares s WHERE s.post_id = p.id) AS shares_count
        FROM posts p JOIN users u ON p.user_id = u.id
        $where
        ORDER BY likes_count DESC, p.created_at DESC
        LIMIT 200";
    $stmt = $pdo->query($sql);
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'posts' => $posts]);
    exit;
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Could not load popular posts']);
    exit;
}
