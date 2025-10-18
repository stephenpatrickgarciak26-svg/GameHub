<?php
require_once __DIR__ . '/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user = current_user($pdo);
if (!$user) {
    header("Location: login.php");
    exit;
}

$updated = false;
$password_updated = false;

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $username = trim($_POST['username'] ?? '');
        $bio = trim($_POST['bio'] ?? '');

        // Load existing picture path (may be null)
        $profile_picture = isset($user['profile_picture']) ? $user['profile_picture'] : null;

        // Handle an uploaded file (validate type/size and move)
        if (isset($_FILES['profile_picture']) && is_uploaded_file($_FILES['profile_picture']['tmp_name']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['jpg','jpeg','png','gif','webp'];
            $tmp = $_FILES['profile_picture']['tmp_name'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $tmp);
            finfo_close($finfo);

            // Basic mime/type checks
            $ext = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) {
                $upload_error = 'Unsupported image type. Allowed: jpg, png, gif, webp.';
            } elseif (!preg_match('#^image/#', $mime)) {
                $upload_error = 'Uploaded file is not an image.';
            } else {
                // enforce size limit (5MB)
                $maxBytes = 5 * 1024 * 1024;
                if ($_FILES['profile_picture']['size'] > $maxBytes) {
                    $upload_error = 'Image is too large (max 5MB).';
                } else {
                    $upload_dir = __DIR__ . '/uploads/profile_pictures/';
                    if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

                    // use a secure filename
                    $filename = 'profile_' . $user['id'] . '.' . $ext;
                    $dest = $upload_dir . $filename;

                    if (move_uploaded_file($tmp, $dest)) {
                        // store relative path (web-facing) and reset cache by adding query param
                        $profile_picture = 'uploads/profile_pictures/' . $filename;
                    } else {
                        $upload_error = 'Failed to move uploaded file.';
                    }
                }
            }
        }

        // Update user info. Only update profile_picture if we have a valid path (prevents overwriting with null if upload failed)
        if (!empty($profile_picture)) {
            $stmt = $pdo->prepare("UPDATE users SET username = :username, bio = :bio, profile_picture = :pic WHERE id = :id");
            $stmt->execute([
                ':username' => $username,
                ':bio' => $bio,
                ':pic' => $profile_picture,
                ':id' => $user['id']
            ]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET username = :username, bio = :bio WHERE id = :id");
            $stmt->execute([
                ':username' => $username,
                ':bio' => $bio,
                ':id' => $user['id']
            ]);
        }

        $user = current_user($pdo);
        $updated = true;
    }

    // Handle password change
    if (isset($_POST['update_password'])) {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (password_verify($current_password, $user['password'])) {
            if ($new_password === $confirm_password && strlen($new_password) >= 6) {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = :pass WHERE id = :id");
                $stmt->execute([':pass' => $hashed, ':id' => $user['id']]);
                $password_updated = true;
            } else {
                $password_error = "Passwords do not match or are too short.";
            }
        } else {
            $password_error = "Current password is incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - GameHub</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #0a0e1a 0%, #1a1f35 100%);
            color: #f3f4f6;
            font-family: 'Inter', 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 50%, rgba(16, 185, 129, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(59, 130, 246, 0.15) 0%, transparent 50%);
            pointer-events: none;
            z-index: 0;
        }

        .profile-container {
            max-width: 680px;
            margin: 4rem auto;
            background: rgba(17, 24, 39, 0.95);
            backdrop-filter: blur(20px);
            padding: 3rem;
            border-radius: 24px;
            box-shadow: 
                0 20px 60px rgba(0, 0, 0, 0.6),
                0 0 0 1px rgba(255, 255, 255, 0.05);
            text-align: center;
            position: relative;
            z-index: 1;
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .profile-header {
            position: relative;
            margin-bottom: 2rem;
        }

        .profile-picture-wrapper {
            position: relative;
            width: 160px;
            height: 160px;
            margin: 0 auto 1.5rem;
        }

        .profile-picture-wrapper::before {
            content: '';
            position: absolute;
            inset: -4px;
            background: linear-gradient(135deg, #10b981, #3b82f6);
            border-radius: 50%;
            animation: rotate 3s linear infinite;
            opacity: 0.8;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .profile-picture {
            width: 160px;
            height: 160px;
            border-radius: 50%;
            border: 4px solid #111827;
            object-fit: cover;
            position: relative;
            z-index: 2;
            transition: transform 0.3s ease;
        }

        .profile-picture:hover {
            transform: scale(1.05);
        }

        .username {
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(135deg, #10b981, #3b82f6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
            letter-spacing: -0.5px;
        }

        .bio {
            color: #9ca3af;
            font-size: 1rem;
            line-height: 1.6;
            max-width: 500px;
            margin: 0 auto;
        }

        .button-group {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
            flex-wrap: wrap;
        }

        .button {
            background: #3b82f6; /* solid blue */
            border: none;
            padding: 0.875rem 1.75rem;
            color: white;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.28);
            position: relative;
            overflow: hidden;
        }

        .button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.12), transparent);
            transition: left 0.45s ease;
        }

        .button:hover::before {
            left: 100%;
        }

        .button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.36);
        }

        .button:active {
            transform: translateY(0);
        }

        .button.secondary {
            background: linear-gradient(135deg, #374151, #1f2937);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }

        .button.secondary:hover {
            background: linear-gradient(135deg, #4b5563, #374151);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.4);
        }

        .edit-section, .password-section {
            display: none;
            margin-top: 2.5rem;
            text-align: left;
            animation: fadeIn 0.4s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            color: #d1d5db;
            font-weight: 500;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        input[type="text"], 
        input[type="password"], 
        textarea {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 2px solid #374151;
            border-radius: 12px;
            background: #0f1419;
            color: #f3f4f6;
            font-size: 1rem;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        input[type="text"]:focus, 
        input[type="password"]:focus, 
        textarea:focus {
            outline: none;
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
            background: #111827;
        }

        textarea {
            resize: vertical;
            min-height: 100px;
        }

        input[type="file"] {
            display: block;
            width: 100%;
            padding: 0.875rem 1rem;
            color: #9ca3af;
            background: #0f1419;
            border: 2px dashed #374151;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        input[type="file"]:hover {
            border-color: #10b981;
            background: #111827;
        }

        .success-message {
            margin-top: 1.5rem;
            padding: 1rem 1.25rem;
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.3);
            border-radius: 12px;
            color: #34d399;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            animation: slideIn 0.4s ease-out;
        }

        .error-message {
            margin-top: 1.5rem;
            padding: 1rem 1.25rem;
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            border-radius: 12px;
            color: #f87171;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            animation: slideIn 0.4s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .form-actions .button {
            flex: 1;
        }

        @media (max-width: 640px) {
            .profile-container {
                margin: 2rem 1rem;
                padding: 2rem 1.5rem;
            }

            .username {
                font-size: 1.6rem;
            }

            .button-group {
                flex-direction: column;
            }

            .button {
                width: 100%;
            }
        }

        /* Navbar buttons: keep consistent size and prevent content wrap */
        .site-header .top-actions { display:flex; gap:0.5rem; align-items:center; }
        .site-header .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            white-space: nowrap;
            height: 40px;
            min-width: 40px;
            padding: 6px 12px;
            border-radius: 10px;
            font-size: 0.95rem;
            background: #3b82f6; /* solid blue */
            color: #fff;
        }
        .site-header .btn.create-post-btn { padding-left:10px; padding-right:10px; }
        /* Ensure icons inside buttons are sized properly */
        .site-header .btn svg { width:18px; height:18px; display:block; }

        /* Notification bell specific tweaks */
        #notifBell { position: relative; padding: 6px 10px; background: transparent; border: none; color: inherit; }
        #notifBell svg { width:20px; height:20px; }
        /* Badge positioned top-right of bell */
        #notifCount {
            position: absolute;
            top: -6px;
            right: -6px;
            display: none;
            transform: translate(0, 0);
            line-height: 1;
        }

        /* Focus and hover styles for accessibility and visual affordance */
        #notifBell {
            transition: transform 150ms ease, filter 150ms ease, box-shadow 160ms ease;
        }

        #notifBell:hover {
            filter: brightness(1.06);
            transform: translateY(-1px);
        }

        /* Use focus-visible to show outline only for keyboard users; fall back to :focus for older browsers */
        #notifBell:focus-visible, #notifBell:focus {
            outline: none; /* remove native outline */
            /* stronger, higher-contrast dual-ring to be noticeable on dark background */
            box-shadow: 0 0 0 6px rgba(16,185,129,0.16), 0 0 0 2px rgba(59,130,246,0.22);
            border-radius: 10px;
            transform: translateY(-1px);
        }

        /* Ensure the badge stays in the right place when outline is visible */
        #notifBell:focus-visible #notifCount, #notifBell:focus #notifCount {
            right: -6px; top: -6px;
        }

        /* Keep dropdown aligned and not affecting layout */
        #notifDropdown { right: 0; left: auto; }
    </style>
</head>
<body class="bg-gray-900 text-gray-100 font-sans h-screen flex flex-col">

    <!-- Navbar (match index header) -->
    <header class="site-header">
        <div class="site-logo">
            <a href="index.php" aria-label="GameHub home"><span class="logo-mark">GH</span></a>
        </div>

        <div class="top-search">
            <form method="get" action="index.php">
                <input name="q" type="text" placeholder="Search GameHub">
            </form>
        </div>

        <div class="top-actions">
            <?php if ($user): ?>
                <button id="createPostBtn" class="btn create-post-btn" onclick="openCreateModal()" aria-label="Create Post">
                  <span class="cp-label">Create Post</span>
                  <span class="cp-icon" aria-hidden="true">＋</span>
                </button>
                <!-- Notification bell -->
                <div style="position:relative; margin-left:0.5rem;">
                    <button id="notifBell" class="btn" aria-haspopup="true" aria-expanded="false" title="Notifications">
                        <svg id="bellIcon" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" style="display:inline-block; vertical-align:middle;">
                          <path d="M10 2a6 6 0 00-6 6v3.586L3.293 13.293A1 1 0 004 15h12a1 1 0 00.707-1.707L16 11.586V8a6 6 0 00-6-6zM8 17a2 2 0 104 0H8z" />
                        </svg>
                        <span id="notifCount" class="ml-1 inline-block bg-red-500 text-white text-xs font-semibold px-2 py-0.5 rounded-full" style="display:none;">0</span>
                    </button>
                    <div id="notifDropdown" class="hidden" role="menu" aria-label="Notifications" style="position:absolute; right:0; width:360px; z-index:50;">
                        <div class="bg-gray-800 rounded-lg shadow-lg overflow-hidden">
                            <div class="px-4 py-3 flex items-center justify-between border-b border-gray-700">
                                <div class="font-semibold">Notifications</div>
                                <div class="flex items-center gap-2">
                                    <button id="markAllBtn" class="text-sm text-green-400 hover:underline">Mark all read</button>
                                    <button id="closeNotif" class="text-gray-400">✖</button>
                                </div>
                            </div>
                            <div id="notifList" class="max-h-72 overflow-auto">
                                <div class="p-4 text-gray-400">Loading…</div>
                            </div>
                            <div class="px-4 py-2 border-t border-gray-700 text-right text-xs text-gray-400">
                                <a href="notification.php" class="text-green-400 hover:underline">View all</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div style="position:relative;">
                    <button id="profileBtn" class="btn" onclick="toggleDropdown()" aria-haspopup="true" aria-expanded="false">
                        <?=htmlspecialchars($user['username'])?>
                    </button>
                    <div id="profileDropdown" class="profile-dropdown hidden" role="menu" aria-label="Profile menu">
                        <div class="profile-info">
                            <div class="avatar">
                                <?php
                                $avatar = 'assets/default-avatar.png';
                                if (!empty($user['profile_picture'])) {
                                    // validate and ensure the file exists on disk
                                    $candidate = $user['profile_picture'];
                                    // sanitize path - allow only uploads/profile_pictures/*
                                    if (strpos($candidate, 'uploads/profile_pictures/') === 0) {
                                        $full = __DIR__ . '/' . $candidate;
                                        if (is_file($full)) {
                                            // add cache-buster using file modification time
                                            $avatar = htmlspecialchars($candidate) . '?v=' . @filemtime($full);
                                        }
                                    }
                                }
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

    <div class="profile-container">
        <div class="profile-header">
            <div class="profile-picture-wrapper">
                <?php
                $display_profile_picture = 'assets/default-avatar.png';
                if (!empty($user['profile_picture'])) {
                    $candidate = $user['profile_picture'];
                    if (strpos($candidate, 'uploads/profile_pictures/') === 0) {
                        $full = __DIR__ . '/' . $candidate;
                        if (is_file($full)) {
                            $display_profile_picture = htmlspecialchars($candidate) . '?v=' . @filemtime($full);
                        }
                    }
                }
                ?>
                <img src="<?= $display_profile_picture ?>" 
                     alt="Profile Picture" 
                     class="profile-picture" 
                     id="profilePreview">
            </div>
            <h2 class="username"><?= htmlspecialchars($user['username']) ?></h2>
            <p class="bio"><?= htmlspecialchars($user['bio'] ?? 'No bio yet. Share something about yourself!') ?></p>
        </div>

        <div class="button-group">
            <button class="button" id="editBtn">✏️ Edit Profile</button>
            <button class="button secondary" id="passwordBtn">🔐 Change Password</button>
        </div>

        <!-- Edit Profile Form -->
        <form method="POST" enctype="multipart/form-data" class="edit-section" id="editSection">
            <input type="hidden" name="update_profile" value="1">
            
            <div class="form-group">
                <label>Profile Picture</label>
                <input type="file" name="profile_picture" accept="image/*" id="fileInput">
            </div>

            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
            </div>

            <div class="form-group">
                <label>Bio</label>
                <textarea name="bio" placeholder="Tell something about yourself..."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="button">💾 Save Changes</button>
                <button type="button" class="button secondary" id="cancelEdit">✖️ Cancel</button>
            </div>
        </form>

        <!-- Change Password Form -->
        <form method="POST" class="password-section" id="passwordSection">
            <input type="hidden" name="update_password" value="1">

            <div class="form-group">
                <label>Current Password</label>
                <input type="password" name="current_password" required>
            </div>

            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password" minlength="6" required>
            </div>

            <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" minlength="6" required>
            </div>

            <div class="form-actions">
                <button type="submit" class="button">🔒 Update Password</button>
                <button type="button" class="button secondary" id="cancelPassword">✖️ Cancel</button>
            </div>
        </form>

        <?php if (!empty($updated)): ?>
            <p class="success-message">✅ Profile updated successfully!</p>
        <?php endif; ?>

        <?php if (!empty($password_updated)): ?>
            <p class="success-message">🔐 Password updated successfully!</p>
        <?php elseif (!empty($password_error)): ?>
            <p class="error-message">⚠️ <?= htmlspecialchars($password_error) ?></p>
        <?php endif; ?>
    </div>

    <script>
        function toggleDropdown(){
            const d = document.getElementById('profileDropdown');
            if (!d) return;
            d.classList.toggle('hidden');
        }
        
        document.addEventListener('click', (e) => {
            const btn = document.getElementById('profileBtn');
            const d = document.getElementById('profileDropdown');
            if (!btn || !d) return;
            if (!btn.contains(e.target) && !d.contains(e.target)) d.classList.add('hidden');
        });

        const THEME_KEY = 'gamehub_theme';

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

        (function(){
            try {
                const stored = localStorage.getItem(THEME_KEY);
                if (stored === 'light' || stored === 'dark') {
                    applyTheme(stored);
                } else {
                    const prefersLight = window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches;
                    applyTheme(prefersLight ? 'light' : 'dark');
                }
            } catch (e) {}
        })();

        const editBtn = document.getElementById('editBtn');
        const passwordBtn = document.getElementById('passwordBtn');
        const editSection = document.getElementById('editSection');
        const passwordSection = document.getElementById('passwordSection');
        const cancelEdit = document.getElementById('cancelEdit');
        const cancelPassword = document.getElementById('cancelPassword');

        editBtn.addEventListener('click', () => {
            editSection.style.display = 'block';
            passwordSection.style.display = 'none';
        });

        passwordBtn.addEventListener('click', () => {
            passwordSection.style.display = 'block';
            editSection.style.display = 'none';
        });

        cancelEdit.addEventListener('click', () => editSection.style.display = 'none');
        cancelPassword.addEventListener('click', () => passwordSection.style.display = 'none');

        document.getElementById('fileInput').addEventListener('change', function(e) {
            if (e.target.files && e.target.files[0]) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    document.getElementById('profilePreview').src = event.target.result;
                };
                reader.readAsDataURL(e.target.files[0]);
            }
        });
    </script>

        <!-- Create Post Modal (same as index) -->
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
            // Modal controls (copied from index)
            const createOverlay = document.getElementById('createModalOverlay');
            const createModal = document.getElementById('createModal');
            const createClose = document.getElementById('createModalClose');
            const createCancel = document.getElementById('createCancel');
            const createForm = document.getElementById('createPostForm');

            function openCreateModal(){
                createOverlay.classList.add('show');
                createModal.classList.add('show');
                createOverlay.setAttribute('aria-hidden','false');
                const first = createForm.querySelector('select, input, textarea');
                first && first.focus();
            }

            function closeCreateModal(){
                createOverlay.classList.remove('show');
                createModal.classList.remove('show');
                createOverlay.setAttribute('aria-hidden','true');
            }

            // tab switching for post type
            document.querySelectorAll('.modal-tab').forEach(t => t.addEventListener('click', (ev) =>{
                document.querySelectorAll('.modal-tab').forEach(x=>x.classList.remove('active'));
                ev.target.classList.add('active');
                const type = ev.target.getAttribute('data-type');
                document.querySelectorAll('.media-field').forEach(el => el.style.display = (type === 'media') ? 'block' : 'none');
                const ta = createForm.querySelector('textarea');
                if (type === 'link') { ta.placeholder = 'Paste your link here...'; }
                else ta.placeholder = 'Write your post...';
            }));

            // overlay close
            createOverlay.addEventListener('click', (ev) => { if (ev.target === createOverlay) closeCreateModal(); });
            createClose.addEventListener('click', closeCreateModal);
            createCancel.addEventListener('click', closeCreateModal);

            // keyboard: Esc closes modal
            document.addEventListener('keydown', (ev) => {
                if (ev.key === 'Escape'){
                    if (createOverlay.classList.contains('show')) closeCreateModal();
                }
            });

            // Submit form via fetch (FormData) - reuse same logic as index
            createForm.addEventListener('submit', async (ev) => {
                ev.preventDefault();
                const fd = new FormData(createForm);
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
                const feed = document.querySelector('div.profile-container') || document.querySelector('section.flex-1');
                if (feed) feed.prepend(article);
                closeCreateModal();

                try {
                    const resp = await fetch('create_post.php', { method:'POST', headers: { 'X-Requested-With':'XMLHttpRequest','Accept':'application/json' }, body: fd });
                    if (!resp.ok) {
                        const txt = await resp.text();
                        console.error('Create post failed', resp.status, txt);
                        article.remove();
                        alert('Server error: ' + resp.status + '\n' + txt);
                        return;
                    }
                    let res;
                    try { res = await resp.json(); } catch (parseErr) { const txt = await resp.text(); article.remove(); alert('Invalid response from server:\n' + txt); return; }
                    if (res && res.success) { if (res.post && res.post.id) article.setAttribute('data-post-id', res.post.id); }
                    else { article.remove(); alert(res && res.error ? res.error : 'Failed to create post'); }
                } catch (err) { console.error('Network or fetch error', err); article.remove(); alert('Network error while creating post: ' + (err && err.message ? err.message : String(err))); }
            });
        </script>

    <script>
        // Notification client: fetches from notification.php?action=fetch
        const notifBell = document.getElementById('notifBell');
        const notifDropdown = document.getElementById('notifDropdown');
        const notifList = document.getElementById('notifList');
        const notifCount = document.getElementById('notifCount');
        const markAllBtn = document.getElementById('markAllBtn');
        const closeNotif = document.getElementById('closeNotif');

        async function fetchNotifications() {
            try {
                const resp = await fetch('notification.php?action=fetch', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!resp.ok) throw new Error('Network response not ok');
                const data = await resp.json();
                if (!data.success) throw new Error(data.error || 'Fetch failed');
                renderNotifications(data.notifications || []);
                updateUnreadCount(data.unread || 0);
            } catch (err) {
                notifList.innerHTML = '<div class="p-4 text-red-400">Failed to load notifications.</div>';
                console.error(err);
            }
        }

        function timeAgo(iso) {
            try {
                const then = new Date(iso);
                const diff = Math.floor((Date.now() - then.getTime()) / 1000);
                if (diff < 60) return diff + 's';
                if (diff < 3600) return Math.floor(diff/60) + 'm';
                if (diff < 86400) return Math.floor(diff/3600) + 'h';
                return Math.floor(diff/86400) + 'd';
            } catch (e) { return iso; }
        }

        function renderNotifications(notes) {
            if (!notes || notes.length === 0) {
                notifList.innerHTML = '<div class="p-4 text-gray-400">No notifications.</div>';
                return;
            }
            notifList.innerHTML = '';
            for (const n of notes) {
                const isNew = !n.is_read || n.is_read == 0;
                const item = document.createElement('div');
                item.className = 'px-4 py-3 hover:bg-gray-700 cursor-pointer flex items-start gap-3 ' + (isNew ? 'border-l-4 border-green-400 bg-gray-800' : 'bg-gray-800');
                item.setAttribute('data-id', n.id);
                const avatar = document.createElement('div');
                avatar.className = 'w-10 h-10 rounded-full bg-gray-700 flex items-center justify-center text-sm text-gray-200';
                avatar.textContent = (n.actor_name ? n.actor_name.charAt(0).toUpperCase() : 'S');
                const body = document.createElement('div');
                body.className = 'flex-1';
                const header = document.createElement('div');
                header.className = 'text-sm text-gray-200 font-semibold';
                header.textContent = (n.actor_name || 'System') + ' • ' + (n.type || 'notification');
                const time = document.createElement('div');
                time.className = 'text-xs text-gray-400';
                time.textContent = timeAgo(n.created_at) + ' ago';
                const content = document.createElement('div');
                content.className = 'mt-1 text-sm text-gray-300';
                // Try to decode JSON payload if possible
                let payloadText = '';
                try {
                    const p = typeof n.payload === 'string' ? JSON.parse(n.payload) : n.payload;
                    if (p && (p.text || p.message)) payloadText = p.text || p.message;
                    else if (p && p.post_id) payloadText = 'Post #' + p.post_id;
                    else payloadText = JSON.stringify(p);
                } catch (e) { payloadText = n.payload || ''; }
                content.textContent = payloadText;

                body.appendChild(header);
                body.appendChild(time);
                body.appendChild(content);

                const markBtn = document.createElement('button');
                markBtn.className = 'ml-2 text-xs text-gray-400 hover:text-green-400';
                markBtn.textContent = isNew ? 'Mark read' : 'Mark read';
                markBtn.addEventListener('click', async (ev) => {
                    ev.stopPropagation();
                    await markRead(n.id);
                    item.classList.remove('border-l-4','border-green-400');
                    updateUnreadCount(parseInt(notifCount.dataset.unread || '0') - 1);
                    markBtn.style.display = 'none';
                });

                item.addEventListener('click', async () => {
                    if (isNew) {
                        await markRead(n.id);
                        item.classList.remove('border-l-4','border-green-400');
                        updateUnreadCount(parseInt(notifCount.dataset.unread || '0') - 1);
                    }
                    // Optionally navigate somewhere based on payload
                    try {
                        const p = JSON.parse(n.payload || '{}');
                        if (p.post_id) window.location.href = 'index.php?post_id=' + encodeURIComponent(p.post_id);
                    } catch (e) {}
                });

                item.appendChild(avatar);
                item.appendChild(body);
                item.appendChild(markBtn);
                notifList.appendChild(item);
            }
        }

        async function markRead(id) {
            try {
                const fd = new FormData();
                fd.append('action', 'mark_read');
                fd.append('id', id);
                const resp = await fetch('notification.php', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!resp.ok) throw new Error('Network error');
                const data = await resp.json();
                if (!data.success) throw new Error(data.error || 'Failed');
                return true;
            } catch (e) { console.error(e); return false; }
        }

        async function markAll() {
            try {
                const fd = new FormData();
                fd.append('action', 'mark_all');
                const resp = await fetch('notification.php', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!resp.ok) throw new Error('Network error');
                const data = await resp.json();
                if (data.success) {
                    // update UI
                    notifList.querySelectorAll('[data-id]').forEach(it => {
                        it.classList.remove('border-l-4','border-green-400');
                        const btn = it.querySelector('button'); if (btn) btn.style.display = 'none';
                    });
                    updateUnreadCount(0);
                }
            } catch (e) { console.error(e); }
        }

        function updateUnreadCount(n) {
            const num = Math.max(0, Number(n) || 0);
            notifCount.dataset.unread = num;
            if (num > 0) {
                notifCount.style.display = 'inline-block';
                notifCount.textContent = num > 99 ? '99+' : String(num);
            } else {
                notifCount.style.display = 'none';
            }
        }

        notifBell.addEventListener('click', async (ev) => {
            ev.stopPropagation();
            notifDropdown.classList.toggle('hidden');
            const expanded = notifDropdown.classList.contains('hidden') ? 'false' : 'true';
            notifBell.setAttribute('aria-expanded', expanded);
            if (!notifDropdown.classList.contains('hidden')) {
                // load notifications when opened
                notifList.innerHTML = '<div class="p-4 text-gray-400">Loading…</div>';
                await fetchNotifications();
            }
        });

        closeNotif.addEventListener('click', () => { notifDropdown.classList.add('hidden'); });
        markAllBtn.addEventListener('click', async (ev) => { ev.stopPropagation(); await markAll(); });

        // close when clicking outside
        document.addEventListener('click', (e) => {
            const btn = document.getElementById('notifBell');
            const d = document.getElementById('notifDropdown');
            if (!btn || !d) return;
            if (!btn.contains(e.target) && !d.contains(e.target)) d.classList.add('hidden');
        });

        // initial poll for unread count
        (async function pollUnread(){
            await fetchNotifications();
            setInterval(fetchNotifications, 30000); // refresh every 30s
        })();
    </script>
</body>
</html>