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

// Ensure default fields exist even if not set in DB
$user['bio'] = $user['bio'] ?? '';
$user['profile_picture'] = $user['profile_picture'] ?? 'assets/default-avatar.png';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $profile_picture = $user['profile_picture'];

    // Handle image upload
    if (!empty($_FILES['profile_picture']['name']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (in_array($ext, $allowed)) {
            $filename = 'profile_' . $user['id'] . '.' . $ext;
            $upload_dir = __DIR__ . '/uploads/profile_pictures/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_dir . $filename);
            $profile_picture = 'uploads/profile_pictures/' . $filename;
        }
    }

    // Update database
    $stmt = $pdo->prepare("
        UPDATE users 
        SET username = :username, bio = :bio, profile_picture = :pic 
        WHERE id = :id
    ");
    $stmt->execute([
        ':username' => $username,
        ':bio' => $bio,
        ':pic' => $profile_picture,
        ':id' => $user['id']
    ]);

    header("Location: profile.php?updated=true");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - GameHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="site-header">
        <div class="header-content">
            <h1 class="site-logo"><a href="index.php" aria-label="GameHub home">GameHub</a></h1>
            <nav class="nav-links">
                <a href="index.php" class="nav-link">Home</a>
                <a href="logout.php" class="nav-link">Logout</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <article class="profile-card">
            <header class="profile-header">
                <h2 class="profile-title">My Profile</h2>
            </header>

            <section class="avatar-section">
                <div class="avatar-wrapper">
                    <img 
                        src="<?= htmlspecialchars($user['profile_picture']) ?>" 
                        alt="Profile Picture" 
                        class="avatar-image"
                        id="profilePreview">
                    <label class="upload-button" title="Change profile picture">
                        <input 
                            type="file" 
                            name="profile_picture" 
                            accept="image/*" 
                            id="fileInput">
                        <span>📸</span>
                    </label>
                </div>
            </section>

            <form method="POST" enctype="multipart/form-data" class="profile-form">
                <div class="form-field">
                    <label for="username" class="field-label">Username</label>
                    <input 
                        type="text" 
                        id="username"
                        name="username" 
                        value="<?= htmlspecialchars($user['username']) ?>"
                        class="field-input" 
                        required>
                </div>

                <div class="form-field">
                    <label for="bio" class="field-label">Bio</label>
                    <textarea 
                        id="bio"
                        name="bio" 
                        rows="4"
                        class="field-textarea"
                        placeholder="Tell us your gaming story..."><?= htmlspecialchars($user['bio']) ?></textarea>
                </div>

                <div class="submit-section">
                    <button type="submit" class="submit-button">Save Changes</button>
                </div>
            </form>

            <?php if (isset($_GET['updated'])): ?>
                <div class="success-message">Profile updated successfully!</div>
            <?php endif; ?>
        </article>
    </main>

    <footer class="site-footer">
        © <?= date('Y') ?> GameHub. All rights reserved.
    </footer>

    <script>
        // Live image preview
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
</body>
</html>
