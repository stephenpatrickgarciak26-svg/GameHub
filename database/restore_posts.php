<?php
// restore_posts.php
// Safe helper: re-inserts specific posts (from a recent SQL dump) if they are missing.
// Usage: visit this file in a browser or run `php restore_posts.php` from the command line.

require_once __DIR__ . '/db.php';

// Please BACKUP your database before running this script on production data.
// We'll only INSERT posts that do not exist (by id) to avoid duplicates.

$posts = [
  [ 'id' => 6, 'user_id' => 4, 'title' => 'League of Legends', 'category' => 'MOBA', 'content' => "The T1 2024 World championship skin is finally out", 'created_at' => '2025-08-31 01:58:13', 'media' => null, 'media_type' => null ],
  [ 'id' => 7, 'user_id' => 4, 'title' => 'Valorant', 'category' => 'FPS', 'content' => 'Sneek peek of the new agent', 'created_at' => '2025-08-31 01:59:18', 'media' => null, 'media_type' => null ],
  [ 'id' => 8, 'user_id' => 4, 'title' => 'JUst random', 'category' => 'MMORPG', 'content' => 'asdas', 'created_at' => '2025-08-31 02:31:03', 'media' => 'uploads/m_68b3b3e75665e.png', 'media_type' => 'image' ],
  [ 'id' => 26, 'user_id' => 8, 'title' => 'dada', 'category' => 'FPS', 'content' => 'addsdad', 'created_at' => '2025-10-10 16:45:04', 'media' => null, 'media_type' => null ],
  [ 'id' => 28, 'user_id' => 8, 'title' => 'qwerty', 'category' => 'FPS', 'content' => 'sd', 'created_at' => '2025-10-10 17:29:18', 'media' => null, 'media_type' => null ],
  [ 'id' => 29, 'user_id' => 8, 'title' => 'SDASDASDASD', 'category' => 'Battle Royale', 'content' => 'ASDSD', 'created_at' => '2025-10-10 17:49:09', 'media' => null, 'media_type' => null ],
];

try {
  $pdo->beginTransaction();

  $check = $pdo->prepare('SELECT COUNT(*) FROM posts WHERE id = :id');
  $ins = $pdo->prepare('INSERT INTO posts (id, user_id, title, category, content, created_at, media, media_type) VALUES (:id, :user_id, :title, :category, :content, :created_at, :media, :media_type)');

  $inserted = 0;
  $skipped = 0;
  foreach ($posts as $p) {
    $check->execute([':id' => $p['id']]);
    $exists = (int) $check->fetchColumn();
    if ($exists) { $skipped++; continue; }

    $ins->execute([
      ':id' => $p['id'],
      ':user_id' => $p['user_id'],
      ':title' => $p['title'],
      ':category' => $p['category'],
      ':content' => $p['content'],
      ':created_at' => $p['created_at'],
      ':media' => $p['media'],
      ':media_type' => $p['media_type']
    ]);
    $inserted++;
  }

  $pdo->commit();

  echo "Restore complete. Inserted: {$inserted}, Skipped (already existed): {$skipped}.\n";
  echo "You can now reload the site; categories are populated from posts.category.\n";
} catch (Exception $e) {
  $pdo->rollBack();
  echo "Error during restore: " . $e->getMessage();
}

exit;
