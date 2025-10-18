<?php
// admin_login.php
require_once 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($identifier === '' || $password === '') {
        $errors[] = 'Please fill both fields.';
    } else {
        // find admin by username or email
        $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND role = 'admin'");
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            // ✅ correct admin password
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            header("Location: admin_dashboard.php");
            exit;
        } else {
            $errors[] = 'Invalid admin credentials.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Admin Login - GameHub</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- ✅ Responsive -->
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    body {
      background: linear-gradient(135deg, #0f172a, #1e293b);
    }
  </style>
</head>
<body class="text-gray-100 flex items-center justify-center min-h-screen px-4">
  <div class="w-full max-w-sm sm:max-w-md bg-gray-800 p-6 sm:p-8 rounded-2xl shadow-lg">
    <h2 class="text-2xl sm:text-3xl font-bold mb-4 text-yellow-400 text-center">Admin Login</h2>

    <?php if (!empty($errors)): ?>
      <div class="bg-red-700 p-3 rounded mb-3 text-sm sm:text-base">
        <?= implode('', array_map(fn($e) => "<div>".htmlspecialchars($e, ENT_QUOTES)."</div>", $errors)); ?>
      </div>
    <?php endif; ?>

    <form method="post" class="space-y-3">
      <input 
        class="w-full px-3 py-2 bg-gray-700 rounded focus:ring-2 focus:ring-yellow-400 focus:outline-none text-sm sm:text-base"
        name="identifier" 
        placeholder="Admin Username or Email" 
        required>

      <input 
        class="w-full px-3 py-2 bg-gray-700 rounded focus:ring-2 focus:ring-yellow-400 focus:outline-none text-sm sm:text-base"
        name="password" 
        type="password" 
        placeholder="Password" 
        required>

      <button 
        class="w-full py-2 bg-yellow-500 rounded hover:bg-yellow-600 font-semibold text-gray-900 transition text-sm sm:text-base">
        Log in as Admin
      </button>
    </form>

    <p class="mt-3 text-xs sm:text-sm text-gray-400 text-center">
      <a href="login.php" class="text-green-400 hover:text-green-300 font-medium">← Back to User Login</a>
    </p>
  </div>
</body>
</html>
