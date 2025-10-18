<?php
require_once __DIR__ . '/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$username = isset($_GET['username']) ? trim($_GET['username']) : null;
$user = null;
if ($username) {
  $stmt = $pdo->prepare('SELECT * FROM users WHERE username = :u LIMIT 1');
  $stmt->execute([':u' => $username]);
  $user = $stmt->fetch(PDO::FETCH_ASSOC);
} else {
  $user = current_user($pdo);
}

if (!$user) {
  http_response_code(404);
  echo '<div class="bg-gray-800 p-4 rounded-xl shadow text-gray-400">User not found.</div>';
  exit;
}

// fetch posts for this user
$pst = $pdo->prepare("SELECT p.*, (SELECT COUNT(*) FROM likes l WHERE l.post_id = p.id) AS likes_count, (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comments_count, u.username FROM posts p JOIN users u ON p.user_id = u.id WHERE p.user_id = :uid ORDER BY p.created_at DESC");
$pst->execute([':uid' => $user['id']]);
$user_posts = $pst->fetchAll(PDO::FETCH_ASSOC);

// render fragment
?>
<div class="profile-fragment space-y-4">
  <div class="bg-gray-800 p-4 rounded-xl shadow flex items-center gap-4">
    <div style="flex:0 0 96px;"><img src="<?= htmlspecialchars($user['profile_picture'] ?? 'uploads/profile_pictures/profile_8.jpg') ?>" alt="avatar" class="w-24 h-24 rounded-full object-cover"></div>
    <div style="flex:1;">
      <div class="text-lg font-bold text-gray-100"><?= htmlspecialchars($user['username']) ?></div>
      <div class="text-sm text-gray-400"><?= intval(count($user_posts)) ?> posts • Joined <?= htmlspecialchars($user['created_at'] ?? '') ?></div>
      <div class="mt-2 text-gray-300"><?= nl2br(htmlspecialchars($user['bio'] ?? '')) ?></div>
    </div>
    <div style="flex:0 0 200px; text-align:right;">
      <?php if (current_user($pdo) && current_user($pdo)['id'] == $user['id']): ?>
        <a href="profile.php" class="px-4 py-2 bg-blue-600 rounded text-sm hover:bg-blue-700">Edit Profile</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="space-y-4">
    <?php if (empty($user_posts)): ?>
      <div class="bg-gray-800 p-4 rounded-xl shadow text-gray-400">No posts yet.</div>
    <?php else: foreach ($user_posts as $post): ?>
      <article class="bg-gray-800 p-4 rounded-xl shadow relative" data-post-id="<?= intval($post['id']) ?>">
        <div class="flex justify-between items-start">
          <div>
            <h3 class="text-lg font-bold"><?= htmlspecialchars($post['title']) ?></h3>
            <p class="text-gray-400 text-sm">Posted <?= htmlspecialchars($post['created_at']) ?> in <span class="text-green-400"><?= htmlspecialchars($post['category']) ?></span></p>
          </div>
          <div class="text-sm text-gray-400">
            <div><?= intval($post['likes_count'] ?? 0) ?> ↑</div>
            <div><?= intval($post['comments_count'] ?? 0) ?> comments</div>
          </div>
        </div>
        <?php if (!empty($post['media'])): 
          $m = htmlspecialchars($post['media']);
          $mt = $post['media_type'] ?: (preg_match('/\.(jpg|jpeg|png|gif)$/i', $post['media']) ? 'image' : 'video');
          if ($mt === 'image') echo '<img src="'.$m.'" class="w-full h-64 object-cover mt-3 rounded-lg"/>'; else echo '<video src="'.$m.'" controls class="w-full h-64 object-cover mt-3 rounded-lg"></video>';
        endif; ?>
        <p class="mt-3 text-gray-200"><?= nl2br(htmlspecialchars($post['content'])) ?></p>
      </article>
    <?php endforeach; endif; ?>
  </div>
</div>

<?php
exit;
