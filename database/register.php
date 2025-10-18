<?php
// register.php
require_once 'db.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$username || !$email || !$password) {
        $errors[] = "All fields are required.";
    }

    if (empty($errors)) {
    try {
      // check duplicates (username or email)
      $check = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
      $check->execute([$username, $email]);
      if ($check->fetch()) {
        $errors[] = "Username or email already exists.";
      } else {
        // hash password before inserting
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $insert = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
        $insert->execute([$username, $email, $hashedPassword, 'user']);

        header("Location: login.php");
        exit;
      }
    } catch (PDOException $e) {
      // Log or expose a friendly error message
      $errors[] = "Registration failed: " . $e->getMessage();
    }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Register - GameHub</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-gray-100 flex items-center justify-center min-h-screen p-4">
  <div class="w-full max-w-md bg-gray-800 p-6 sm:p-10 rounded-2xl shadow-lg">
    <div class="flex items-center justify-center mb-4">
      <div class="logo-mark" style="width:56px;height:56px;border-radius:12px;background:linear-gradient(135deg,#10b981,#3b82f6);display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;">GH</div>
    </div>

    <h2 class="text-2xl sm:text-3xl font-bold mb-2 text-center">Create your account</h2>
    <p class="text-sm text-gray-400 mb-4 text-center">Join GameHub to post, comment and connect</p>

    <?php if ($errors): ?>
      <div role="alert" aria-live="assertive" class="bg-red-700/90 p-3 rounded mb-4 text-sm sm:text-base">
        <?php foreach ($errors as $e) echo "<div>".htmlspecialchars($e, ENT_QUOTES)."</div>"; ?>
      </div>
    <?php endif; ?>

    <form method="post" class="space-y-4" novalidate>
      <label class="block text-sm text-gray-300">
        <span class="text-xs text-gray-400">Username</span>
        <input class="mt-1 block w-full px-3 py-2 bg-gray-700 rounded-lg focus:ring-2 focus:ring-green-400 focus:outline-none text-sm sm:text-base" name="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" placeholder="Choose a username" required>
      </label>

      <label class="block text-sm text-gray-300">
        <span class="text-xs text-gray-400">Email</span>
        <input class="mt-1 block w-full px-3 py-2 bg-gray-700 rounded-lg focus:ring-2 focus:ring-green-400 focus:outline-none text-sm sm:text-base" name="email" type="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="you@example.com" required>
      </label>

      <label class="block text-sm text-gray-300 relative">
        <span class="text-xs text-gray-400">Password</span>
        <input id="pwFieldReg" class="mt-1 block w-full px-3 py-2 bg-gray-700 rounded-lg focus:ring-2 focus:ring-green-400 focus:outline-none text-sm sm:text-base pr-10" name="password" type="password" placeholder="Create a password" required>
        <button type="button" id="togglePwReg" aria-label="Show password" class="absolute right-2 top-8 text-gray-400 text-sm">Show</button>
      </label>

      <button type="submit" class="w-full py-2 bg-gradient-to-r from-green-500 to-blue-500 rounded-lg hover:from-green-600 hover:to-blue-600 font-semibold text-gray-900 transition text-sm sm:text-base">Register</button>
    </form>

    <div class="mt-4 text-center text-sm text-gray-400">
      Already have an account? <a href="login.php" class="text-green-400 hover:text-green-300 font-medium">Login</a>
    </div>
  </div>

  <script>
    (function(){
      const pw = document.getElementById('pwFieldReg');
      const btn = document.getElementById('togglePwReg');
      if (!pw || !btn) return;
      btn.addEventListener('click', () => {
        if (pw.type === 'password') { pw.type = 'text'; btn.textContent = 'Hide'; btn.setAttribute('aria-pressed','true'); }
        else { pw.type = 'password'; btn.textContent = 'Show'; btn.setAttribute('aria-pressed','false'); }
        pw.focus();
      });
    })();
  </script>
</body>
</html>
