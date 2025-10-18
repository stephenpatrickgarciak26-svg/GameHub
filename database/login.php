<?php
require_once 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($identifier === '' || $password === '') {
        $errors[] = 'Please fill in both fields.';
    } else {
        // Find user by username or email
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            // ✅ Correct password
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role']; // Make sure your DB has a 'role' column

            // ✅ Redirect based on role
            if ($user['role'] === 'admin') {
                header("Location: admin_dashboard.php");
                exit;
            } else {
                header("Location: index.php");
                exit;
            }
        } else {
            $errors[] = 'Invalid login credentials.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Login - GameHub-Website</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    body {
      background: linear-gradient(135deg, #0f172a, #1e293b);
    }
  </style>
</head>
<body class="text-gray-100 flex items-center justify-center min-h-screen px-4">
  <div class="w-full max-w-md bg-gray-800 p-6 sm:p-10 rounded-2xl shadow-lg">
    <div class="flex items-center justify-center mb-4">
      <div class="logo-mark" style="width:56px;height:56px;border-radius:12px;background:#3b82f6;display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;">GH</div>
    </div>

    <h2 class="text-2xl sm:text-3xl font-bold mb-2 text-center">Welcome To GameHub</h2>
    <p class="text-sm text-gray-400 mb-4 text-center">Sign in to continue to GameHub</p>

    <?php if (!empty($errors)): ?>
      <div role="alert" aria-live="assertive" class="bg-red-700/90 p-3 rounded mb-4 text-sm sm:text-base">
        <?= implode('', array_map(fn($e) => "<div>".htmlspecialchars($e, ENT_QUOTES)."</div>", $errors)); ?>
      </div>
    <?php endif; ?>

    <form method="post" class="space-y-4" novalidate>
      <label class="block text-sm text-gray-300">
        <span class="text-xs text-gray-400">Username or Email</span>
        <input 
          class="mt-1 block w-full px-3 py-2 bg-gray-700 rounded-lg focus:ring-2 focus:ring-green-400 focus:outline-none text-sm sm:text-base" 
          name="identifier" 
          value="<?= htmlspecialchars($_POST['identifier'] ?? '') ?>"
          placeholder="you@example.com or username" 
          required>
      </label>

      <label class="block text-sm text-gray-300">
        <span class="text-xs text-gray-400">Password</span>
        <input 
          id="pwField"
          class="mt-1 block w-full px-3 py-2 bg-gray-700 rounded-lg focus:ring-2 focus:ring-green-400 focus:outline-none text-sm sm:text-base" 
          name="password" 
          type="password" 
          placeholder="Your password" 
          required>
      </label>

  <button type="submit" class="w-full py-2 bg-blue-500 rounded-lg hover:bg-blue-600 font-semibold text-white transition text-sm sm:text-base">Sign in</button>
    </form>

    <div class="mt-4 text-center text-sm text-gray-400">
      Don’t have an account? <a href="register.php" class="text-green-400 hover:text-green-300 font-medium">Register</a>
    </div>
  </div>
  
</body>
</html>
