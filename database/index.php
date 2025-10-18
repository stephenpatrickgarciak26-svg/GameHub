<?php
// index.php

require_once __DIR__ . '/db.php';

// ensure support tables exist (likes, comments, shares)
try {
  $pdo->exec("CREATE TABLE IF NOT EXISTS likes (
    id INTEGER PRIMARY KEY AUTO_INCREMENT,
    user_id INTEGER NOT NULL,
    post_id INTEGER NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_like (user_id, post_id)
  )");

  $pdo->exec("CREATE TABLE IF NOT EXISTS comments (
    id INTEGER PRIMARY KEY AUTO_INCREMENT,
    user_id INTEGER NOT NULL,
    post_id INTEGER NOT NULL,
    content TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
  )");

  $pdo->exec("CREATE TABLE IF NOT EXISTS shares (
    id INTEGER PRIMARY KEY AUTO_INCREMENT,
    user_id INTEGER,
    post_id INTEGER NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
  )");
} catch (Exception $e) {
  // ignore table creation errors for minimal change
}

// handle search query (searches titles and categories)
$q = null;
if (!empty($_GET['q'])) {
  $q = trim($_GET['q']);
}

if ($q) {
  $like = "%" . $q . "%";
  // include counts via subqueries
  $stmt = $pdo->prepare("SELECT p.*, u.username,
    (SELECT COUNT(*) FROM likes l WHERE l.post_id = p.id) AS likes_count,
    (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comments_count,
    (SELECT COUNT(*) FROM shares s WHERE s.post_id = p.id) AS shares_count
    FROM posts p JOIN users u ON p.user_id = u.id
    WHERE p.title LIKE :q OR p.category LIKE :q
    ORDER BY p.created_at DESC");
  $stmt->execute([':q' => $like]);
} else {
  // fetch posts (latest first) with username + counts
  $stmt = $pdo->query("SELECT p.*, u.username,
    (SELECT COUNT(*) FROM likes l WHERE l.post_id = p.id) AS likes_count,
    (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comments_count,
    (SELECT COUNT(*) FROM shares s WHERE s.post_id = p.id) AS shares_count
    FROM posts p JOIN users u ON p.user_id = u.id
    ORDER BY p.created_at DESC");
}
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$user = current_user($pdo);

// ADDITION START: Expose current user ID to JS for delete button visibility
?>
<script>
  window.currentUserId = <?= $user ? intval($user['id']) : 'null'; ?>;
</script>
<?php
// ADDITION END
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>GameHub - Gaming Blog Platform</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="style.css">
  <style>
/* --- Fix sidebars on small screens --- */
@media (max-width: 768px) {
  main {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    padding: 1rem;
  }

  aside {
    width: 100% !important;
    order: initial;
  }

  /* Make sure feed or table content doesn't overflow */
  .overflow-x-auto {
    overflow-x: scroll;
  }

  /* Fix tables/text so they fit in small screens */
  table {
    font-size: 0.8rem;
  }

  h2 {
    font-size: 1.1rem;
  }

  /* Make buttons and inputs stack if too narrow */
  form.flex {
    flex-direction: column;
    align-items: stretch;
  }

  form.flex input,
  form.flex select,
  form.flex button {
    width: 100%;
  }
}
@media (max-width: 600px) {
  .popular-communities {
    display: none !important;
  }
}
/* Hide entire right sidebar on iPhone SE and other small screens */
@media (max-width: 640px) {
  .right-sidebar {
    display: none !important;
  }
  
}

</style>

  <style>
  /* Custom scrollbars: WebKit browsers */
  ::-webkit-scrollbar { width: 12px; height: 12px; }
  ::-webkit-scrollbar-track { background: #0f1419; border-radius: 10px; }
  ::-webkit-scrollbar-thumb {
    border-radius: 10px;
    background: linear-gradient(180deg, #10b981 0%, #3b82f6 100%);
    border: 3px solid rgba(15,20,25,0.6); /* inner padding to create a slim appearance */
  }
  ::-webkit-scrollbar-thumb:hover { filter: brightness(1.05); }

  /* Narrower scrollbar for the main feed which uses overflow-y-auto */
  section.flex-1.overflow-y-auto::-webkit-scrollbar { width: 10px; }

  /* Firefox: use scrollbar-color and scrollbar-width */
  html { scrollbar-color: rgba(59,130,246,0.9) rgba(15,20,25,0.6); scrollbar-width: thin; }

  /* Ensure scrollbars contrast well on very dark backgrounds */
  @media (prefers-color-scheme: dark) {
    ::-webkit-scrollbar-track { background: #0b0d10; }
  }
  </style>

</head>
<body class="bg-gray-900 text-gray-100 font-sans h-screen flex flex-col">

  <!-- Navbar -->
  <header class="site-header">
    <div class="site-logo">
      <a href="index.php" aria-label="GameHub home"><span class="logo-mark">GH</span></a>
    </div>

    <div class="top-search">
      <form method="get" action="index.php">
        <input name="q" type="text" placeholder="Search GameHub" value="<?= isset($q) ? htmlspecialchars($q) : '' ?>">
      </form>
    </div>

    <div class="top-actions">
      <?php if ($user): ?>
        <button id="createPostBtn" class="btn create-post-btn" onclick="openCreateModal()" aria-label="Create Post">
          <span class="cp-label">Create Post</span>
          <span class="cp-icon" aria-hidden="true">＋</span>
        </button>
        <div style="position:relative;">
          <button id="profileBtn" class="btn flex items-center gap-2" onclick="toggleDropdown()" aria-haspopup="true" aria-expanded="false" aria-label="Open profile menu">
            <img src="<?= !empty($user['profile_picture']) ? htmlspecialchars($user['profile_picture']) : '../stuffs/cat.jpg' ?>" alt="<?=htmlspecialchars($user['username'])?>" class="w-8 h-8 rounded-full object-cover">
            <span class="sr-only"><?=htmlspecialchars($user['username'])?></span>
          </button>
          <div id="profileDropdown" class="profile-dropdown hidden" role="menu" aria-label="Profile menu">
            <div class="profile-info">
              <div class="avatar">
                <?php
                $avatar = '../stuffs/cat.jpg';
                if (!empty($user['profile_picture'])) $avatar = htmlspecialchars($user['profile_picture']);
                ?>
                <img src="<?= $avatar ?>" alt="avatar">
              </div>
              <div class="profile-meta">
                <div class="username"><?=htmlspecialchars($user['username'])?></div>
              </div>
            </div>
            <div class="divider"></div>
            <a href="profile.php?username=<?=urlencode($user['username'])?>" class="menu-item" role="menuitem">My Profile</a>
            <a href="profile.php?username=<?=urlencode($user['username'])?>&tab=settings" class="menu-item" role="menuitem">User Settings</a>
            <div class="menu-row">
              <div class="label">Dark Mode</div>
              <button id="themeBtn" class="theme-toggle" aria-pressed="false" onclick="toggleThemeFromBtn()" title="Toggle light / dark"></button>
            </div>
            <div class="divider"></div>
            <a href="logout.php" class="menu-item logout" role="menuitem">Log Out</a>
          </div>
        </div>
      <?php else: ?>
        <a href="login.php" class="btn accent">Log In</a>
      <?php endif; ?>
    </div>
  </header>

  <!-- Main: left sidebar (fixed), center feed (scrollable), right sidebar (fixed) -->
  <main class="flex-1 flex p-6 overflow-hidden">
    <!-- Sidebar (left) -->
    <aside class="w-2/12 bg-gray-800 p-4 rounded-xl shadow flex-none left-nav">
      <h2 class="font-bold mb-3 text-lg">Navigation</h2>
      <nav>
        <a href="index.php" class="flex items-center"><span class="icon">🏠</span> Home</a>
  <a href="#" id="navPopular" data-action="open-popular" class="flex items-center"><span class="icon">🔥</span> Popular</a>
      </nav>

      <div class="category-block">
        <div class="topic-toggle category-toggle" onclick="this.parentNode.querySelector('.category-items').classList.toggle('open')">
          <strong>Categories</strong>
          <span>▸</span>
        </div>
        <div class="category-items">
          <ul class="space-y-2 text-gray-300">
          <?php
          // build a unique categories list from the currently fetched posts
         
        // fetch ALL categories from the database
        $catStmt = $pdo->query("SELECT DISTINCT category FROM posts WHERE category IS NOT NULL AND category != '' ORDER BY category ASC");
        $categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);
        // ensure these default categories are always available
        $defaultCats = ['Action','Puzzle','RPG','Strategy','News','Adventure','Sport','Shooter','Indie','Horror'];
        if (!is_array($categories)) $categories = [];
        foreach ($defaultCats as $c) {
          if (!in_array($c, $categories, true)) $categories[] = $c;
        }
        // keep list sorted and unique
        $categories = array_values(array_unique($categories));
        sort($categories, SORT_STRING);

          if (empty($categories)) {
            echo '<li class="text-gray-500">No categories</li>';
          } else {
            foreach ($categories as $cat) {
              $url = 'index.php?q=' . urlencode($cat);
              echo '<li><a href="' . htmlspecialchars($url) . '" class="hover:text-green-400">' . htmlspecialchars($cat) . '</a></li>';
            }
          }
          ?>
          </ul>
        </div>
      </div>
    </aside>
        <!-- -->
    <!-- Main Feed (ONLY this column scrolls) -->
    <section class="flex-1 px-6 overflow-y-auto space-y-6">
      <div id="feedContainer">
      <!-- Featured stories row -->
      <div class="featured-row">
        <a class="featured-card" href="https://playvalorant.com/en-gb/news/game-updates/valorant-patch-notes-1107b/" target="_blank" rel="noopener noreferrer" aria-label="Valorant Update">
          <img src="../stuffs/valo.png" alt="Valorant Update">
          <div class="headline">Valorant Patch Note 11.07B</div>
        </a>
        <a class="featured-card" href="https://www.leagueoflegends.com/en-us/news/game-updates/patch-25-20-notes/" target="_blank" rel="noopener noreferrer" aria-label="Major esports event announced">
          <img src="../stuffs/lol.png" alt="League Update">
          <div class="headline">League of Legend Patch Note 25.20</div>
        </a>
        <a class="featured-card" href="https://www.gamespot.com/gallery/best-reviewed-games-2025/2900-6127/" target="_blank" rel="noopener noreferrer" aria-label="New open-world indie surprise">
          <img src="../stuffs/Goty.png" alt="Best Games of Year 2025 ">
          <div class="headline">Best Games of Year 2025</div>
        </a>
      </div>
      <?php if ($user): ?>
        <?php else: ?>
        <div class="bg-gray-800 p-4 rounded-xl shadow">
          <p class="text-gray-300">Log in to create posts.</p>
          <a href="login.php" class="inline-block mt-3 px-4 py-2 bg-green-500 rounded hover:bg-green-600">Login</a>
        </div>
        <?php endif; ?>

        <!-- Search status -->
        <?php if ($q): ?>
          <div class="text-sm text-gray-400">Showing results for "<strong class="text-green-400"><?=htmlspecialchars($q)?></strong>"</div>
        <?php endif; ?>

        <!-- Posts listing -->
        <?php if (empty($posts)): ?>
          <div class="bg-gray-800 p-4 rounded-xl shadow text-gray-400">No posts found.</div>
        <?php endif; ?>

        <div id="postsList">
        <?php foreach ($posts as $post): ?>
        <article class="bg-gray-800 p-4 rounded-xl shadow relative" data-post-id="<?=intval($post['id'])?>">

        <!-- HEADER -->
  <div class="flex justify-between items-start">
    <div>
      <h3 class="text-lg font-bold"><?=htmlspecialchars($post['title'])?></h3>
      <p class="text-gray-400 text-sm">
        Posted <?=htmlspecialchars($post['created_at'])?> in 
        <span class="text-green-400"><?=htmlspecialchars($post['category'])?></span> by 
        <strong>
          <a class="hover:text-green-400" href="profile.php?username=<?=urlencode($post['username'])?>">
            <?=htmlspecialchars($post['username'])?>
          </a>
        </strong>
      </p>
    </div>

    <!-- TOP RIGHT: DELETE + REPOST -->
    <div class="flex gap-2">
      <button class="repost-btn px-3 py-1 bg-blue-600 rounded text-sm hover:bg-blue-700" data-post-id="<?=intval($post['id'])?>">
        🔁 Repost
      </button>
      <?php if ($user && $user['id'] == $post['user_id']): ?>
      <button class="delete-post-btn px-3 py-1 bg-red-600 rounded text-sm hover:bg-red-700" data-post-id="<?=intval($post['id'])?>">
        🗑️ Delete
      </button>
      <?php endif; ?>
    </div>
  </div>

  <!-- MEDIA -->
  <?php
    $media = isset($post['media']) ? trim($post['media']) : '';
    $media_type = isset($post['media_type']) ? $post['media_type'] : '';
    if ($media) {
      $media_url = htmlspecialchars($media);
      if (!$media_type) {
        if (preg_match('/\.(jpg|jpeg|png|gif)$/i', $media)) $media_type = 'image';
        else $media_type = 'video';
      }
      if ($media_type === 'image') {
        echo '<img src="'. $media_url .'" class="w-full h-64 md:h-96 object-cover mt-3 rounded-lg" alt="post image">';
      } else {
        echo '<video src="'. $media_url .'" controls class="w-full h-64 md:h-96 object-cover mt-3 rounded-lg"></video>';
      }
    }
  ?>

  <!-- CONTENT -->
  <p class="mt-3 text-gray-200"><?=nl2br(htmlspecialchars($post['content']))?></p>

  <!-- BOTTOM LEFT: LIKE, COMMENT, SHARE -->
  <div class="mt-3 flex justify-start items-center gap-4 text-gray-400">
    <button class="like-btn px-3 py-1 rounded bg-gray-700 hover:bg-gray-600 text-sm" data-post-id="<?=intval($post['id'])?>" aria-pressed="false">
      👍 <span class="like-count"><?=intval($post['likes_count'] ?? 0)?></span>
    </button>
    <button class="comment-toggle-btn px-3 py-1 rounded bg-gray-700 hover:bg-gray-600 text-sm" data-post-id="<?=intval($post['id'])?>">
      💬 <span class="comment-count"><?=intval($post['comments_count'] ?? 0)?></span>
    </button>
    <button class="share-btn px-3 py-1 rounded bg-gray-700 hover:bg-gray-600 text-sm" data-post-id="<?=intval($post['id'])?>">
      🔗 Share <span class="share-count"><?=intval($post['shares_count'] ?? 0)?></span>
    </button>
    <button class="report-post-btn px-3 py-1 rounded bg-gray-700 hover:bg-red-600 text-sm" data-post-id="<?=intval($post['id'])?>">
  🚩 Report
</button>

  </div>

  <!-- COMMENTS SECTION -->
  <div class="comments-area mt-3 hidden bg-gray-900 p-3 rounded">
    <div class="comments-list space-y-2 text-sm text-gray-300">
      <div class="text-xs text-gray-500">Loading comments...</div>
    </div>

    <?php if ($user): ?>
    <form class="comment-form mt-3" data-post-id="<?=intval($post['id'])?>">
      <textarea name="content" rows="2" required class="w-full px-2 py-1 bg-gray-800 rounded text-gray-100" placeholder="Write a comment..."></textarea>
      <div class="mt-2 flex gap-2">
        <button class="px-3 py-1 bg-green-500 rounded text-sm submit-comment-btn">Post Comment</button>
        <button type="button" class="px-3 py-1 bg-gray-700 rounded text-sm cancel-comment-btn">Cancel</button>
      </div>
    </form>
    <?php else: ?>
      <div class="mt-2 text-sm text-gray-400">
        Log in to comment. <a href="login.php" class="text-green-400">Login</a>
      </div>
    <?php endif; ?>
  </div>
</article>

  <?php endforeach; ?>
  </div>
    </div>
  </section>

    <!-- Right Sidebar -->
    <aside class="w-3/12 bg-gray-800 p-4 rounded-xl shadow flex-none right-suggest">

      <h2 class="font-bold mb-3 text-lg">Popular Communities</h2>
      <div class="space-y-3 text-gray-300">
        <div class="community"><div class="icon">🎮</div><div style="flex:1">GamingNews <div class="text-xs text-gray-500">12M members</div></div></div>
        <div class="community"><div class="icon">🦊</div><div style="flex:1">LeagueOfLegends <div class="text-xs text-gray-500">8.3M members</div></div></div>
        <div class="community"><div class="icon">🔫</div><div style="flex:1">CallOfDuty <div class="text-xs text-gray-500">6.1M members</div></div></div>
        <div class="community"><div class="icon">✨</div><div style="flex:1">Genshin_Impact <div class="text-xs text-gray-500">5.2M members</div></div></div>
        <div class="community"><div class="icon">🕹️</div><div style="flex:1">IndieGames <div class="text-xs text-gray-500">2.4M members</div></div></div>
      </div>
    </aside>
  </main>
  <!-- Hidden Category Dropdown (Mobile / Optional) -->
<div class="relative mb-4 hidden" id="categoryDropdownContainer">
  <button 
    onclick="toggleCategoryDropdown()" 
    class="w-full bg-gray-800 text-gray-100 px-4 py-2 rounded flex justify-between items-center">
    Categories
    <span>▼</span>
  </button>
  <ul id="categoryDropdownMenu" 
      class="absolute left-0 w-full bg-gray-800 mt-1 rounded shadow-lg hidden z-50 max-h-60 overflow-y-auto">
    <?php
    if (!empty($categories)) {
        foreach ($categories as $cat) {
            $url = 'index.php?q=' . urlencode($cat);
            echo '<li><a href="' . htmlspecialchars($url) . '" class="block px-4 py-2 hover:bg-gray-700">'
                  . htmlspecialchars($cat) . '</a></li>';
        }
    } else {
        echo '<li class="px-4 py-2 text-gray-500">No categories</li>';
    }
    ?>
  </ul>
</div>


  <script>
    
    function toggleDropdown(){
      const d = document.getElementById('profileDropdown');
      const btn = document.getElementById('profileBtn');
      if (!d || !btn) return;
      const isHidden = d.classList.contains('hidden');
      if (isHidden) {
        d.classList.remove('hidden');
        btn.setAttribute('aria-expanded','true');
        // focus first focusable menu item
        const first = d.querySelector('.menu-item, button, [role="menuitem"]');
        if (first) first.focus();
      } else {
        d.classList.add('hidden');
        btn.setAttribute('aria-expanded','false');
      }
    }

    // Close dropdown when clicking outside, and enable Escape key to close
    document.addEventListener('click', (e) => {
      const btn = document.getElementById('profileBtn');
      const d = document.getElementById('profileDropdown');
      if (!btn || !d) return;
      if (!btn.contains(e.target) && !d.contains(e.target)) {
        d.classList.add('hidden');
        btn.setAttribute('aria-expanded','false');
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        const d = document.getElementById('profileDropdown');
        const btn = document.getElementById('profileBtn');
        if (d && !d.classList.contains('hidden')) {
          d.classList.add('hidden');
          if (btn) btn.setAttribute('aria-expanded','false');
          btn && btn.focus();
        }
      }
    });

    // --- Popular posts loader ---
    async function loadPopular(period = 'all'){
      const container = document.getElementById('feedContainer');
      if (!container) return;
      // show loading state
      container.innerHTML = '<div class="bg-gray-800 p-4 rounded-xl shadow text-gray-400">Loading popular posts...</div>';
      try {
        const resp = await fetch('popular.php?period=' + encodeURIComponent(period), { headers: { 'Accept':'application/json' } });
        if (!resp.ok) {
          const txt = await resp.text();
          container.innerHTML = '<div class="bg-red-800 p-4 rounded-xl text-red-200">Server error: '+resp.status+'</div>';
          console.error('Popular fetch failed', resp.status, txt);
          return;
        }
        const data = await resp.json();
        if (!data.success) {
          container.innerHTML = '<div class="bg-red-800 p-4 rounded-xl text-red-200">Could not load popular posts.</div>';
          return;
        }
        renderPostsList(container, data.posts);
      } catch (err) {
        console.error(err);
        container.innerHTML = '<div class="bg-red-800 p-4 rounded-xl text-red-200">Network error loading popular posts.</div>';
      }
    }

    function renderPostsList(container, posts){
      if (!posts || posts.length === 0) {
        container.innerHTML = '<div class="bg-gray-800 p-4 rounded-xl shadow text-gray-400">No popular posts yet.</div>';
        return;
      }
      const wrap = document.createElement('div');
      wrap.className = 'space-y-4';
      for (const p of posts) {
        const art = document.createElement('article');
        art.className = 'bg-gray-800 p-4 rounded-xl shadow hover:shadow-lg transition';
        art.innerHTML = `
          <div class="flex justify-between items-start">
            <div>
              <div class="text-xs text-gray-400">r/${escapeHtml(p.category || '')} • Posted ${escapeHtml(p.created_at || '')} by <strong><a class="text-blue-400 hover:underline" href="profile.php?username=${encodeURIComponent(p.username)}">${escapeHtml(p.username)}</a></strong></div>
              <h3 class="text-lg font-bold mt-2">${escapeHtml(p.title)}</h3>
            </div>
            <div class="text-sm text-gray-400 text-right">
              <div class="text-blue-400 font-bold">${escapeHtml(p.likes_count || 0)} ↑</div>
              <div class="text-gray-500">${escapeHtml(p.comments_count || 0)} comments</div>
            </div>
          </div>
          <div class="mt-3 text-gray-200">${escapeHtml(p.content ? (p.content.length > 240 ? p.content.substring(0,240) + '...' : p.content) : '')}</div>
          ${p.media ? (p.media_type === 'image' ? '<img src="'+escapeHtml(p.media)+'" class="mt-3 w-full object-cover rounded"/>' : '<video src="'+escapeHtml(p.media)+'" controls class="mt-3 w-full object-cover rounded"></video>') : ''}
          <div class="mt-3 flex items-center gap-3 text-gray-400">
            <button class="like-btn px-3 py-1 rounded bg-gray-700 hover:bg-gray-600 text-sm" data-post-id="${escapeHtml(p.id)}">👍 <span class="like-count">${escapeHtml(p.likes_count||0)}</span></button>
            <button class="comment-toggle-btn px-3 py-1 rounded bg-gray-700 hover:bg-gray-600 text-sm" data-post-id="${escapeHtml(p.id)}">💬 <span class="comment-count">${escapeHtml(p.comments_count||0)}</span></button>
            <button class="share-btn px-3 py-1 rounded bg-gray-700 hover:bg-gray-600 text-sm" data-post-id="${escapeHtml(p.id)}">🔗 Share</button>
          </div>
        `;
        wrap.appendChild(art);
      }
      container.innerHTML = '';
      container.appendChild(wrap);
    }

    // handle sidebar Popular click
    const navPopular = document.getElementById('navPopular');
    if (navPopular) {
      navPopular.addEventListener('click', (ev) => {
        ev.preventDefault();
        // highlight nav
        document.querySelectorAll('.left-nav a').forEach(a => a.classList.remove('active-nav'));
        navPopular.classList.add('active-nav');
        // load popular
        loadPopular('all');
      });
    }

    // Ensure featured cards open in a new tab reliably (some global handlers may intercept clicks)
    (function(){
      document.querySelectorAll('.featured-card[href]').forEach(a => {
        a.addEventListener('click', function(ev){
          // stop other delegated handlers from blocking navigation
          ev.preventDefault();
          ev.stopPropagation();
          try {
            window.open(this.href, '_blank');
          } catch (e) {
            // fallback: navigate in same tab
            window.location.href = this.href;
          }
        });
      });
    })();

    // Load profile fragment into feedContainer without full page reload
    async function loadProfile(username, pushState = true) {
      const container = document.getElementById('feedContainer');
      if (!container) return;
      // small transition / loading
      container.style.opacity = '0.6';
      const prev = container.innerHTML;
      container.innerHTML = '<div class="bg-gray-800 p-4 rounded-xl shadow text-gray-400">Loading profile...</div>';
      try {
        const url = 'profile_view.php' + (username ? ('?username=' + encodeURIComponent(username)) : '');
        const resp = await fetch(url, { headers: { 'Accept': 'text/html' } });
        if (!resp.ok) {
          container.innerHTML = '<div class="bg-red-800 p-4 rounded-xl text-red-200">Could not load profile: '+resp.status+'</div>';
          container.style.opacity = '';
          return;
        }
        const html = await resp.text();
        container.innerHTML = html;
        container.style.transition = 'opacity .25s ease';
        container.style.opacity = '1';
        // update URL so it's bookmarkable
        if (pushState) {
          const newUrl = 'profile.php' + (username ? ('?username=' + encodeURIComponent(username)) : '');
          history.pushState({profile: username}, '', newUrl);
        }
      } catch (err) {
        console.error('Error loading profile', err);
        container.innerHTML = prev;
        container.style.opacity = '';
      }
    }

    // Intercept clicks inside profile dropdown to load profile via AJAX
    (function(){
      const pd = document.getElementById('profileDropdown');
      if (!pd) return;
      pd.addEventListener('click', (ev) => {
        const a = ev.target.closest('a');
        if (!a) return;
        const href = a.getAttribute('href') || '';
        if (href.includes('profile.php') && href.includes('username=')) {
          ev.preventDefault();
          // close dropdown
          pd.classList.add('hidden');
          const params = new URLSearchParams(href.split('?')[1]);
          const username = params.get('username');
          loadProfile(username || '');
        }
      });
    })();

    // Handle back/forward navigation for profile views
    window.addEventListener('popstate', (e) => {
      const qs = new URLSearchParams(location.search);
      const username = qs.get('username');
      if (location.pathname && location.pathname.endsWith('profile.php') || username) {
        loadProfile(username || '');
      } else {
        // reload the page to show default index feed when navigating back to home
        location.reload();
      }
    });

    // small helper class for active nav style
    (function(){
      const style = document.createElement('style');
      style.innerHTML = '.active-nav{ background:rgba(0,121,211,0.08); color:#fff; } .transition{ transition: box-shadow .15s ease, transform .08s ease; }';
      document.head.appendChild(style);
    })();
    // Theme handling: persist in localStorage and toggle class on body
    const THEME_KEY = 'gamehub_theme'; // 'dark' | 'light'

    function applyTheme(theme) {
      const body = document.body;
      const btn = document.getElementById('themeBtn');
      if (theme === 'light') {
        body.classList.add('light-mode');
        if (btn) { btn.classList.add('on'); btn.setAttribute('aria-pressed','true'); }
      } else {
        body.classList.remove('light-mode');
        if (btn) { btn.classList.remove('on'); btn.setAttribute('aria-pressed','false'); }
      }
    }

    function toggleThemeFromBtn(){
      const current = localStorage.getItem(THEME_KEY) || (document.body.classList.contains('light-mode') ? 'light' : 'dark');
      const next = current === 'light' ? 'dark' : 'light';
      localStorage.setItem(THEME_KEY, next);
      applyTheme(next);
    }

    // initialize theme on page load
    (function(){
      try {
        const stored = localStorage.getItem(THEME_KEY);
        if (stored === 'light' || stored === 'dark') {
          applyTheme(stored);
        } else {
          // default: follow prefers-color-scheme or dark fallback
          const prefersLight = window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches;
          applyTheme(prefersLight ? 'light' : 'dark');
        }
      } catch (e) {
        // ignore localStorage errors
      }
    })();

    async function apiPost(path, data) {
      const resp = await fetch(path, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
      });
      return resp.json();
    }

    async function apiGet(path) {
      const resp = await fetch(path);
      return resp.json();
    }

    document.addEventListener('click', async (e) => {
      // DELETE POST
  const delPostBtn = e.target.closest('.delete-post-btn');
  if (delPostBtn) {
    if (!confirm("Are you sure you want to delete this post?")) return;
    const postId = delPostBtn.getAttribute('data-post-id');
    try {
      const res = await apiPost('delete_post.php', { post_id: postId });
      if (res.success) {
        document.querySelector(`article[data-post-id="${postId}"]`).remove();
      } else alert(res.error || "Unable to delete post.");
    } catch (err) { console.error(err); }
    return;
  }

  // DELETE COMMENT (existing code)
const delCommentBtn = e.target.closest('.delete-comment-btn');
if (delCommentBtn) {
  if (!confirm("Delete this comment?")) return;
  const cid = delCommentBtn.getAttribute('data-comment-id');
  const pid = delCommentBtn.getAttribute('data-post-id');
  try {
    const res = await apiPost('delete_comment.php', { comment_id: cid });
    if (res.success) {
      const article = document.querySelector(`article[data-post-id="${pid}"]`);
      await loadComments(pid, article);
      
      // ADDITION START: Update comment count badge client-side (decrement by 1)
      const countSpan = article.querySelector('.comment-toggle-btn .comment-count');
      if (countSpan) {
        const currentCount = parseInt(countSpan.textContent) || 0;
        countSpan.textContent = Math.max(0, currentCount - 1); // Ensure it doesn't go negative
      }
      // ADDITION END
    } else alert(res.error || "Unable to delete comment.");
  } catch (err) { console.error(err); }
  return;
}

  // REPOST FUNCTION
  const repostBtn = e.target.closest('.repost-btn');
  if (repostBtn) {
    const postId = repostBtn.getAttribute('data-post-id');
    try {
      const res = await apiPost('repost.php', { post_id: postId });
      if (res.success) {
        alert("Reposted successfully!");
        location.reload();
      } else alert(res.error || "Unable to repost.");
    } catch (err) { console.error(err); }
    return;
  }
      // Like button
      const likeBtn = e.target.closest('.like-btn');
      if (likeBtn) {
        const postId = likeBtn.getAttribute('data-post-id');
        try {
          const res = await apiPost('like.php', { post_id: postId });
          if (res && res.success) {
            likeBtn.querySelector('.like-count').textContent = res.likes;
            likeBtn.setAttribute('aria-pressed', res.liked ? 'true' : 'false');
            likeBtn.classList.toggle('bg-green-600', res.liked);
          } else {
            alert(res && res.error ? res.error : 'Could not toggle like.');
          }
        } catch (err) {
          console.error(err);
        }
        return;
      }

      // Comment toggle
      const commentToggle = e.target.closest('.comment-toggle-btn');
      if (commentToggle) {
        const postId = commentToggle.getAttribute('data-post-id');
        const article = document.querySelector('article[data-post-id="'+postId+'"]');
        const commentsArea = article.querySelector('.comments-area');
        if (commentsArea.classList.contains('hidden')) {
          commentsArea.classList.remove('hidden');
          await loadComments(postId, article);
        } else {
          commentsArea.classList.add('hidden');
        }
        return;
      }

      // Share button
      const shareBtn = e.target.closest('.share-btn');
      if (shareBtn) {
        const postId = shareBtn.getAttribute('data-post-id');
        try {
          const res = await apiPost('share.php', { post_id: postId });
          if (res && res.success) {
            shareBtn.querySelector('.share-count').textContent = res.shares;
            // copy share link to clipboard
            const link = res.share_link || (window.location.origin + window.location.pathname + '?shared_post=' + postId);
            await navigator.clipboard.writeText(link);
            const old = shareBtn.textContent;
            shareBtn.textContent = 'Copied!';
            setTimeout(() => { shareBtn.innerHTML = '🔗 Share <span class="share-count">'+res.shares+'</span>'; }, 1200);
          } else {
            alert(res && res.error ? res.error : 'Could not share.');
          }
        } catch (err) {
          console.error(err);
        }
        return;
      }

      // Cancel comment
      const cancelBtn = e.target.closest('.cancel-comment-btn');
      if (cancelBtn) {
        const form = cancelBtn.closest('.comment-form');
        if (form) {
          form.querySelector('textarea').value = '';
          form.closest('.comments-area').classList.add('hidden');
        }
        return;
      }
    });

    // handle comment submit via delegation
    document.addEventListener('submit', async (e) => {
      const form = e.target.closest('.comment-form');
      if (!form) return;
      e.preventDefault();
      const postId = form.getAttribute('data-post-id');
      const textarea = form.querySelector('textarea[name="content"]');
      const content = textarea.value.trim();
      if (!content) return;
      try {
        const res = await apiPost('comment.php', { post_id: postId, content });
        if (res && res.success) {
          // append comment to list
          const article = document.querySelector('article[data-post-id="'+postId+'"]');
          await loadComments(postId, article); // reload comments
          // update comment count badge
          const toggleBtn = article.querySelector('.comment-toggle-btn .comment-count') || article.querySelector('.comment-toggle-btn .comment-count');
          const countSpan = article.querySelector('.comment-toggle-btn .comment-count');
          if (countSpan) countSpan.textContent = (parseInt(countSpan.textContent||'0') + 1);
          textarea.value = '';
        } else {
          alert(res && res.error ? res.error : 'Could not post comment.');
        }
      } catch (err) {
        console.error(err);
      }
    });

    async function loadComments(postId, articleEl) {
      const list = articleEl.querySelector('.comments-list');
      if (!list) return;
      list.innerHTML = '<div class="text-xs text-gray-500">Loading comments...</div>';
      try {
        const res = await apiGet('comment.php?post_id=' + encodeURIComponent(postId));
        if (res && res.success) {
          if (!res.comments || res.comments.length === 0) {
            list.innerHTML = '<div class="text-xs text-gray-500">No comments yet.</div>';
            return;
          }
          list.innerHTML = '';
          for (const c of res.comments) {
            // ADDITION START: Set can_delete client-side using window.currentUserId (assumes API returns c.user_id)
            c.can_delete = (c.user_id == window.currentUserId);
            // ADDITION END
            const div = document.createElement('div');
            div.className = 'p-2 bg-gray-800 rounded';
            let delBtn = '';
if (c.can_delete) {
  delBtn = '<button class="delete-comment-btn text-xs text-red-400 hover:text-red-300" data-comment-id="'+c.id+'" data-post-id="'+postId+'">Delete</button>';
}
let reportBtn = '<button class="report-comment-btn text-xs text-yellow-400 hover:text-yellow-300 ml-2" data-comment-id="'+c.id+'" data-post-id="'+postId+'">Report</button>';

let actionBtns = '<span class="inline-flex items-center space-x-2">' + delBtn + reportBtn + '</span>';

            div.innerHTML = `
              <div class="text-xs text-gray-400 flex justify-between">
                <span>By <strong>${escapeHtml(c.username)}</strong> • ${escapeHtml(c.created_at)}</span>
                ${actionBtns}

              </div>
              <div class="mt-1 text-gray-200">${escapeHtml(c.content)}</div>
            `;

            list.appendChild(div);
          }
        } else {
          list.innerHTML = '<div class="text-xs text-red-400">Could not load comments.</div>';
        }
      } catch (err) {
        list.innerHTML = '<div class="text-xs text-red-400">Error loading comments.</div>';
      }
    }

    function escapeHtml(str) {
      if (!str) return '';
      return String(str).replace(/[&<>"'`=\/]/g, function(s) {
        return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;','/':'&#x2F;','`':'&#x60;','=':'&#x3D;'}[s];
      });
    }
    document.addEventListener('click', async (e) => {
  // REPORT POST
  const reportPostBtn = e.target.closest('.report-post-btn');
  if (reportPostBtn) {
    const postId = reportPostBtn.getAttribute('data-post-id');
    const reason = prompt("Why are you reporting this post?");
    if (!reason) return;
    try {
      const res = await apiPost('report.php', { post_id: postId, reason });
      if (res.success) alert("Thank you! The post has been reported.");
      else alert(res.error || "Failed to send report.");
    } catch (err) {
      alert("Error reporting post.");
      console.error(err);
    }
    return;
  }

  // REPORT COMMENT
  const reportCommentBtn = e.target.closest('.report-comment-btn');
  if (reportCommentBtn) {
    const commentId = reportCommentBtn.getAttribute('data-comment-id');
    const reason = prompt("Why are you reporting this comment?");
    if (!reason) return;
    try {
      const res = await apiPost('report.php', { comment_id: commentId, reason });
      if (res.success) alert("Thank you! The comment has been reported.");
      else alert(res.error || "Failed to send report.");
    } catch (err) {
      alert("Error reporting comment.");
      console.error(err);
    }
    return;
  }
});

  </script>
    <!-- Create Post Modal -->
    <div id="createModalOverlay" class="modal-overlay" aria-hidden="true">
      <div id="createModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="createModalTitle">
        <div class="modal-header">
          <div class="modal-title" id="createModalTitle">Create a Post</div>
          <button class="modal-close" id="createModalClose" aria-label="Close">×</button>
        </div>

        <div class="modal-tabs" role="tablist">
          <button class="modal-tab active" data-type="text">Text</button>
          <button class="modal-tab" data-type="media">Image/Video</button>
          <button class="modal-tab" data-type="link">Link</button>
        </div>

        <form id="createPostForm" class="mt-2" enctype="multipart/form-data">
          <div class="field">
            <label class="text-xs text-gray-400">Category</label>
            <select name="category" required>
              <option value="">Select a category</option>
              <?php
              if (!empty($categories)) {
                foreach ($categories as $c) {
                  echo '<option value="' . htmlspecialchars($c) . '">' . htmlspecialchars($c) . '</option>';
                }
              } else {
                echo '<option value="General">General</option>';
              }
              ?>
            </select>
          </div>
          <div class="field">
            <input type="text" name="title" placeholder="Title" required>
          </div>
          <div class="field">
            <textarea name="content" placeholder="Write your post..."></textarea>
          </div>
          <div class="field media-field" style="display:none;">
            <label class="text-xs text-gray-400">Upload image or video</label>
            <input type="file" name="media" accept="image/*,video/*">
          </div>

          <div class="actions">
            <button type="button" class="btn-modal-cancel" id="createCancel">Cancel</button>
            <button type="submit" class="btn-modal-post">Post</button>
          </div>
        </form>
      </div>
    </div>

    <script>
      // Modal controls
      const createOverlay = document.getElementById('createModalOverlay');
      const createModal = document.getElementById('createModal');
      const createClose = document.getElementById('createModalClose');
      const createCancel = document.getElementById('createCancel');
      const createForm = document.getElementById('createPostForm');

      function openCreateModal(){
        createOverlay.classList.add('show');
        createModal.classList.add('show');
        createOverlay.setAttribute('aria-hidden','false');
        // focus first input
        const first = createForm.querySelector('select, input, textarea');
        first && first.focus();
      }

      function closeCreateModal(){
        createOverlay.classList.remove('show');
        createModal.classList.remove('show');
        createOverlay.setAttribute('aria-hidden','true');
      }

      // open modal when clicking Create Post in dropdown (delegated)
      document.addEventListener('click', (e) => {
        const cp = e.target.closest('.menu-item');
        if (!cp) return;
        if (cp.textContent.trim() === 'Create Post'){
          e.preventDefault();
          // close profile dropdown
          const pd = document.getElementById('profileDropdown');
          pd && pd.classList.add('hidden');
          openCreateModal();
        }
      });

      // tab switching for post type
      document.querySelectorAll('.modal-tab').forEach(t => t.addEventListener('click', (ev) =>{
        document.querySelectorAll('.modal-tab').forEach(x=>x.classList.remove('active'));
        ev.target.classList.add('active');
        const type = ev.target.getAttribute('data-type');
        document.querySelectorAll('.media-field').forEach(el => el.style.display = (type === 'media') ? 'block' : 'none');
        // adjust textarea placeholder for link type
        const ta = createForm.querySelector('textarea');
        if (type === 'link') { ta.placeholder = 'Paste your link here...'; }
        else ta.placeholder = 'Write your post...';
      }));

      // overlay close
      createOverlay.addEventListener('click', (ev) => {
        if (ev.target === createOverlay) closeCreateModal();
      });
      createClose.addEventListener('click', closeCreateModal);
      createCancel.addEventListener('click', closeCreateModal);

      // keyboard: Esc closes modal
      document.addEventListener('keydown', (ev) => {
        if (ev.key === 'Escape'){
          if (createOverlay.classList.contains('show')) closeCreateModal();
        }
      });

      // Submit form via fetch (FormData to support file upload). Optimistically prepend to feed.
      createForm.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const fd = new FormData(createForm);
        // Insert optimistic post into feed
        const title = fd.get('title') || 'Untitled';
        const content = fd.get('content') || '';
  const category = fd.get('category') || '';
        const tempId = 'tmp-' + Date.now();
        const article = document.createElement('article');
        article.className = 'bg-gray-800 p-4 rounded-xl shadow relative';
        article.setAttribute('data-post-id', tempId);
        article.innerHTML = `
          <div class="flex justify-between items-start">
            <div>
              <h3 class="text-lg font-bold">${escapeHtml(title)}</h3>
              <p class="text-gray-400 text-sm">Posted just now in <span class="text-green-400">${escapeHtml(category)}</span> by <strong><?=htmlspecialchars($user['username'])?></strong></p>
            </div>
          </div>
          <p class="mt-3 text-gray-200">${escapeHtml(content)}</p>
        `;
        // Insert the optimistic article into the posts list (below featured cards)
        const postsList = document.getElementById('postsList');
        if (postsList) {
          article.classList.add('post-enter');
          postsList.insertBefore(article, postsList.firstChild);
          // remove the enter class after animation
          setTimeout(() => article.classList.remove('post-enter'), 700);
        } else {
          const feed = document.querySelector('section.flex-1');
          if (feed) feed.insertBefore(article, feed.querySelector('#feedContainer')?.nextSibling || feed.firstChild);
        }
        closeCreateModal();

        try {
          const resp = await fetch('create_post.php', { method:'POST', headers: { 'X-Requested-With':'XMLHttpRequest','Accept':'application/json' }, body: fd });
          // If server responded with non-OK status, surface the response text
          if (!resp.ok) {
            const txt = await resp.text();
            console.error('Create post failed', resp.status, txt);
            article.remove();
            alert('Server error: ' + resp.status + '\n' + txt);
            return;
          }

          // Attempt to parse JSON response
          let res;
          try {
            res = await resp.json();
          } catch (parseErr) {
            const txt = await resp.text();
            console.error('Invalid JSON from server', parseErr, txt);
            article.remove();
            alert('Invalid response from server:\n' + txt);
            return;
          }

          if (res && res.success) {
            if (res.post && res.post.id) {
              article.setAttribute('data-post-id', res.post.id);
              // Replace optimistic content with server-canonical content
              const serverPost = res.post;
              article.innerHTML = `
                <div class="flex justify-between items-start">
                  <div>
                    <h3 class="text-lg font-bold">${escapeHtml(serverPost.title || title)}</h3>
                    <p class="text-gray-400 text-sm">Posted ${escapeHtml(serverPost.created_at || 'just now')} in <span class="text-green-400">${escapeHtml(serverPost.category || category)}</span> by <strong><a class="hover:text-green-400" href="profile.php?username=${encodeURIComponent(serverPost.username || 'You')}">${escapeHtml(serverPost.username || 'You')}</a></strong></p>
                  </div>
                </div>
                <p class="mt-3 text-gray-200">${escapeHtml(serverPost.content || content)}</p>
              `;
            }
          } else {
            console.error('Create post error', res);
            article.remove();
            alert(res && res.error ? res.error : 'Failed to create post');
          }
        } catch (err) {
          console.error('Network or fetch error', err);
          article.remove();
          alert('Network error while creating post: ' + (err && err.message ? err.message : String(err)));
        }
      });
    </script>
</body>
</html>
