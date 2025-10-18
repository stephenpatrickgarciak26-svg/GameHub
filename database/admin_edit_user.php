<?php
// admin_edit_user.php
require_once 'db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get user ID
$id = $_GET['id'] ?? null;
if (!$id) {
    die('User ID missing');
}

// Fetch user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die('User not found');
}

$success = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($username === '' || $email === '') {
        $errors[] = "Username and Email are required.";
    } else {
        // Update username and email
        $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
        $stmt->execute([$username, $email, $id]);

        // Change password if provided
        if ($new_password !== '') {
            if ($new_password !== $confirm_password) {
                $errors[] = "Passwords do not match.";
            } else {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashed, $id]);
            }
        }

        if (empty($errors)) {
            $success = "User updated successfully.";
            // Refresh user data
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit User</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        function togglePassword(id) {
            const field = document.getElementById(id);
            field.type = field.type === 'password' ? 'text' : 'password';
        }
    </script>
</head>
<body class="bg-gray-900 text-gray-100 flex justify-center items-center min-h-screen px-4">

<div class="w-full max-w-md bg-gray-800 p-6 rounded-2xl shadow-lg">
    <h2 class="text-2xl font-bold text-green-400 text-center mb-4">Edit User</h2>

    <?php if (!empty($errors)): ?>
        <div class="bg-red-700 p-3 rounded mb-3 text-sm">
            <?= implode('', array_map(fn($e) => "<div>".htmlspecialchars($e)."</div>", $errors)); ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="bg-green-700 p-3 rounded mb-3 text-sm">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <form method="post" class="space-y-3">
        <input 
            name="username"
            value="<?= htmlspecialchars($user['username'] ?? '') ?>"
            required
            placeholder="Username"
            class="w-full px-3 py-2 bg-gray-700 rounded focus:ring-2 focus:ring-green-400 outline-none">

        <input 
            name="email"
            value="<?= htmlspecialchars($user['email'] ?? '') ?>"
            required
            placeholder="Email"
            class="w-full px-3 py-2 bg-gray-700 rounded focus:ring-2 focus:ring-green-400 outline-none">

        <!-- Change password -->
        <div class="relative">
            <input
                id="new_password"
                name="new_password"
                type="password"
                placeholder="New Password (optional)"
                class="w-full px-3 py-2 bg-gray-700 rounded focus:ring-2 focus:ring-green-400 outline-none pr-10">
            <button type="button" onclick="togglePassword('new_password')" class="absolute right-2 top-2 text-sm text-green-400">👁</button>
        </div>

        <div class="relative">
            <input
                id="confirm_password"
                name="confirm_password"
                type="password"
                placeholder="Confirm Password"
                class="w-full px-3 py-2 bg-gray-700 rounded focus:ring-2 focus:ring-green-400 outline-none pr-10">
            <button type="button" onclick="togglePassword('confirm_password')" class="absolute right-2 top-2 text-sm text-green-400">👁</button>
        </div>

        <button
            class="w-full py-2 bg-green-500 rounded hover:bg-green-600 font-semibold text-gray-900 transition">
            Save Changes
        </button>
    </form>

    <!-- Back to Dashboard -->
    <div class="mt-4 text-center">
        <a href="admin_dashboard.php" class="inline-block px-4 py-2 bg-gray-600 hover:bg-gray-700 rounded text-gray-100 font-semibold transition">
            ← Back to Dashboard
        </a>
    </div>
</div>

</body>
</html>
