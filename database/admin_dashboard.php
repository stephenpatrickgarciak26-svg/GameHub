<?php
// admin_dashboard.php
require_once 'db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// require admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

// Which section to show (default: users)
$section = $_GET['section'] ?? 'users';

// --- handle AJAX POST actions (delete, report handling, etc.) ---
$input = json_decode(file_get_contents('php://input'), true);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($input['action'])) {
    header('Content-Type: application/json');
    try {
        if ($input['action'] === 'delete_user') {
            $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$input['user_id']]);
            echo json_encode(['success'=>true]); exit;
        }
        if ($input['action'] === 'delete_post') {
            $pdo->prepare("DELETE FROM posts WHERE id=?")->execute([$input['post_id']]);
            echo json_encode(['success'=>true]); exit;
        }
        if ($input['action'] === 'report_action') {
            $rid = intval($input['report_id']);
            if (in_array($input['op'], ['delete', 'decline'])) {
                $pdo->prepare("DELETE FROM reports WHERE id=?")->execute([$rid]);
            }
            echo json_encode(['success'=>true]); exit;
        }
    } catch(Exception $e){
        echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
        exit;
    }
}

// --- DATA QUERIES ---

// USERS
$user_q = trim($_GET['user_q'] ?? '');
$user_like = "%$user_q%";
$users = $pdo->prepare("SELECT id, username, email, role, created_at FROM users WHERE username LIKE ? ORDER BY created_at DESC");
$users->execute([$user_like]);
$users = $users->fetchAll(PDO::FETCH_ASSOC);

// POSTS
$post_q = trim($_GET['post_q'] ?? '');
$post_like = "%$post_q%";
$filter = $_GET['filter'] ?? 'latest';
$orderBy = 'p.created_at DESC';
if ($filter === 'most_liked') $orderBy = 'likes_count DESC';
if ($filter === 'most_shared') $orderBy = 'shares_count DESC';
$posts_stmt = $pdo->prepare("
  SELECT p.id, p.user_id, p.title, p.category, p.content, p.created_at,
         (SELECT COUNT(*) FROM likes WHERE post_id=p.id) AS likes_count,
         (SELECT COUNT(*) FROM shares WHERE post_id=p.id) AS shares_count
  FROM posts p
  WHERE (p.title LIKE :q OR p.category LIKE :q)
  ORDER BY $orderBy
");
$posts_stmt->execute([':q'=>$post_like]);
$posts = $posts_stmt->fetchAll(PDO::FETCH_ASSOC);

// REPORTS (updated to use r.content instead of comment_id)
// REPORTS (fixed to pull post content from posts table)
$reports_stmt = $pdo->query("
  SELECT 
    r.id AS report_id, 
    r.user_id AS reporter_id, 
    r.post_id, 
    r.reason, 
    p.content
  FROM reports r
  LEFT JOIN posts p ON r.post_id = p.id
  ORDER BY r.created_at DESC
");


$reports = $reports_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Admin Dashboard - GameHub</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    .tab-content { display: none; }
    .tab-active { display: block; }
  </style>
</head>
<body class="bg-gray-900 text-gray-100 min-h-screen">

  <!-- HEADER -->
  <header class="bg-gray-800 p-4 flex items-center justify-between">
    <h1 class="text-2xl font-bold text-green-400">GameHub Admin</h1>
    <div class="flex items-center gap-4">
      <div class="text-sm text-gray-300">Signed in as <strong><?=htmlspecialchars($_SESSION['username'] ?? '')?></strong></div>
      <a href="logout.php" class="px-3 py-1 bg-gray-700 rounded hover:bg-red-600 text-sm text-red-400">Logout</a>
    </div>
  </header>

  <!-- NAVIGATION -->
  <div class="p-4 flex gap-2 border-b border-gray-700">
    <a href="?section=users" class="px-4 py-2 rounded <?= $section==='users'?'bg-green-500 hover:bg-green-600':'bg-gray-700 hover:bg-gray-600' ?>">Users</a>
    <a href="?section=posts" class="px-4 py-2 rounded <?= $section==='posts'?'bg-green-500 hover:bg-green-600':'bg-gray-700 hover:bg-gray-600' ?>">Posts</a>
    <a href="?section=reports" class="px-4 py-2 rounded <?= $section==='reports'?'bg-green-500 hover:bg-green-600':'bg-gray-700 hover:bg-gray-600' ?>">Reports</a>
  </div>

  <main class="p-6 space-y-6">

    <!-- USERS SECTION -->
    <?php if ($section === 'users'): ?>
    <section class="tab-content tab-active">

      <!-- Header + Add User Button -->
      <div class="flex items-center justify-between mb-4">
        <h2 class="text-xl font-semibold text-green-400">Manage Users</h2>
        <a href="admin_add_user.php"
           class="px-4 py-2 bg-green-500 hover:bg-green-600 rounded text-sm font-medium text-white transition">
           + Add User
        </a>
      </div>

      <!-- Search Bar -->
      <form method="get" class="mb-4 flex items-center gap-2">
        <input type="hidden" name="section" value="users">
        <input type="text" name="user_q" value="<?=htmlspecialchars($user_q)?>" 
               placeholder="Search username..." 
               class="px-3 py-2 bg-gray-800 rounded border border-gray-700 text-sm w-60">
        <button type="submit" class="px-4 py-2 bg-green-500 rounded hover:bg-green-600 text-sm font-medium">
          Search
        </button>
      </form>

      <!-- User Table -->
      <div class="overflow-x-auto bg-gray-900 rounded border border-gray-700">
        <table class="min-w-full text-left text-sm text-gray-300">
          <thead class="bg-gray-800 text-gray-300">
            <tr>
              <th class="px-4 py-2">ID</th>
              <th class="px-4 py-2">Username</th>
              <th class="px-4 py-2">Email</th>
              <th class="px-4 py-2">Role</th>
              <th class="px-4 py-2">Created</th>
              <th class="px-4 py-2">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-700">
            <?php foreach($users as $u): ?>
            <tr>
              <td class="px-4 py-2"><?= $u['id'] ?></td>
              <td class="px-4 py-2"><?= htmlspecialchars($u['username']) ?></td>
              <td class="px-4 py-2"><?= htmlspecialchars($u['email']) ?></td>
              <td class="px-4 py-2"><?= htmlspecialchars($u['role']) ?></td>
              <td class="px-4 py-2"><?= htmlspecialchars($u['created_at']) ?></td>
              <td class="px-4 py-2 flex gap-2">
                <a href="admin_edit_user.php?id=<?=$u['id']?>" class="text-yellow-400 hover:underline">Edit</a>
                <button class="delete-user-btn text-red-400" data-user-id="<?=$u['id']?>">Delete</button>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
    <?php endif; ?>

    <!-- POSTS SECTION -->
    <?php if ($section === 'posts'): ?>
    <section class="tab-content tab-active">
      <h2 class="text-xl font-semibold mb-4 text-green-400">Manage Posts</h2>

      <!-- Filters -->
      <form method="get" class="mb-4 flex items-center gap-2">
        <input type="hidden" name="section" value="posts">
        <select name="filter" class="px-3 py-2 bg-gray-800 rounded border border-gray-700 text-sm w-40">
          <option value="latest" <?= $filter === 'latest' ? 'selected' : '' ?>>Latest</option>
          <option value="most_liked" <?= $filter === 'most_liked' ? 'selected' : '' ?>>Most Liked</option>
          <option value="most_shared" <?= $filter === 'most_shared' ? 'selected' : '' ?>>Most Shared</option>
        </select>
        <input type="text" name="post_q" value="<?=htmlspecialchars($post_q)?>" 
               placeholder="Search title or category..." 
               class="px-3 py-2 bg-gray-800 rounded border border-gray-700 text-sm w-64">
        <button type="submit" class="px-4 py-2 bg-green-500 rounded hover:bg-green-600 text-sm font-medium">
          Search
        </button>
      </form>

      <!-- Posts Table -->
      <div class="overflow-x-auto bg-gray-900 rounded border border-gray-700">
        <table class="min-w-full text-left text-sm text-gray-300">
          <thead class="bg-gray-800 text-gray-300">
            <tr>
              <th class="px-4 py-2">ID</th>
              <th class="px-4 py-2">User ID</th>
              <th class="px-4 py-2">Title</th>
              <th class="px-4 py-2">Category</th>
              <th class="px-4 py-2">Likes</th>
              <th class="px-4 py-2">Shares</th>
              <th class="px-4 py-2">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-700">
            <?php foreach($posts as $p): ?>
            <tr>
              <td class="px-4 py-2"><?= $p['id'] ?></td>
              <td class="px-4 py-2"><?= $p['user_id'] ?></td>
              <td class="px-4 py-2"><?= htmlspecialchars($p['title']) ?></td>
              <td class="px-4 py-2"><?= htmlspecialchars($p['category']) ?></td>
              <td class="px-4 py-2 text-green-400"><?= $p['likes_count'] ?></td>
              <td class="px-4 py-2 text-blue-400"><?= $p['shares_count'] ?></td>
              <td class="px-4 py-2 flex gap-2">
                <button class="view-post-btn text-blue-400" data-content="<?=htmlspecialchars($p['content'])?>">View</button>
                <button class="delete-post-btn text-red-400" data-post-id="<?=$p['id']?>">Delete</button>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
    <?php endif; ?>

    <!-- REPORTS SECTION -->
    <?php if ($section === 'reports'): ?>
    <section class="tab-content tab-active">
      <h2 class="text-xl font-semibold mb-4 text-green-400">Reports</h2>
      <div class="overflow-x-auto bg-gray-900 rounded border border-gray-700">
        <table class="min-w-full text-left text-sm text-gray-300">
          <thead class="bg-gray-800">
            <tr>
              <th class="px-4 py-2">Report ID</th>
              <th class="px-4 py-2">Reporter ID</th>
              <th class="px-4 py-2">Post ID</th>
              <th class="px-4 py-2">Reason</th>
              <th class="px-4 py-2">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-700">
            <?php foreach($reports as $r): ?>
            <tr>
              <td class="px-4 py-2"><?= $r['report_id'] ?></td>
              <td class="px-4 py-2"><?= $r['reporter_id'] ?></td>
              <td class="px-4 py-2"><?= $r['post_id'] ?></td>
              <td class="px-4 py-2"><?= htmlspecialchars($r['reason']) ?></td>
              <td class="px-4 py-2 flex gap-2">
               <button class="view-report-content text-blue-400" data-content="<?=htmlspecialchars($r['content'])?>" data-reason="<?=htmlspecialchars($r['reason'])?>">View</button>


                <button class="report-delete-btn text-red-400" data-report-id="<?=$r['report_id']?>">Delete</button>
                <button class="report-decline-btn text-gray-400" data-report-id="<?=$r['report_id']?>">Decline</button>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
    <?php endif; ?>

  </main>

  <!-- MODAL -->
  <div id="modal" class="hidden fixed inset-0 z-50 bg-black bg-opacity-60 flex items-center justify-center p-4">
    <div class="bg-gray-800 rounded-lg p-6 w-full max-w-2xl overflow-y-auto">
      <h3 class="text-lg font-bold text-green-400 mb-2">Content</h3>
      <div id="modalBody" class="text-gray-200 mb-4 whitespace-pre-line"></div>
      <div id="modalReason" class="text-yellow-300 mb-4"></div>
      <div class="text-right">
        <button onclick="closeModal()" class="px-4 py-2 bg-green-500 rounded hover:bg-green-600">Close</button>
      </div>
    </div>
  </div>

<script>
  // Modal helpers
  function openModal(content, reason = '') {
    document.getElementById('modalBody').innerText = content || '(no content)';
    document.getElementById('modalReason').innerText = reason ? 'Reason: ' + reason : '';
    document.getElementById('modal').classList.remove('hidden');
  }
  function closeModal() { document.getElementById('modal').classList.add('hidden'); }

  // Click handlers (delegation)
  document.addEventListener('click', async (e) => {
    if (e.target.matches('.view-post-btn')) {
      openModal(e.target.dataset.content || '');
      return;
    }
    if (e.target.matches('.view-report-content')) {
      openModal(e.target.dataset.content || '', e.target.dataset.reason || '');
      return;
    }
    if (e.target.matches('.delete-user-btn')) {
      const id = e.target.dataset.userId;
      if (!confirm('Delete user ID ' + id + '?')) return;
      const res = await doAction('delete_user', { user_id: id });
      if (res.success) location.reload(); else alert(res.error || 'Failed');
      return;
    }
    if (e.target.matches('.delete-post-btn')) {
      const id = e.target.dataset.postId;
      if (!confirm('Delete post ID ' + id + '?')) return;
      const res = await doAction('delete_post', { post_id: id });
      if (res.success) location.reload(); else alert(res.error || 'Failed');
      return;
    }
    if (e.target.matches('.report-delete-btn')) {
      const id = e.target.dataset.reportId;
      if (!confirm('Delete reported content for report ID ' + id + '?')) return;
      const res = await doAction('report_action', { report_id: id, op: 'delete' });
      if (res.success) location.reload(); else alert(res.error || 'Failed');
      return;
    }
    if (e.target.matches('.report-decline-btn')) {
      const id = e.target.dataset.reportId;
      if (!confirm('Decline report ID ' + id + '?')) return;
      const res = await doAction('report_action', { report_id: id, op: 'decline' });
      if (res.success) location.reload(); else alert(res.error || 'Failed');
      return;
    }
  });

  async function doAction(action, payload = {}) {
    const body = Object.assign({ action }, payload);
    try {
      const resp = await fetch(location.pathname, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body)
      });
      return await resp.json();
    } catch (err) {
      console.error(err);
      return { success: false, error: 'Network error' };
    }
  }
</script>
</body>
</html>
