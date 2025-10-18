<?php
// admin_add_user.php
require_once 'db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
  header("Location: admin_login.php");
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username']);
  $email = trim($_POST['email']);
  $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
  $role = $_POST['role'] ?? 'user';

  $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())");
  $stmt->execute([$username, $email, $password, $role]);
  header("Location: admin_dashboard.php?section=users");
  exit;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Add User - GameHub Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-gray-100 min-h-screen flex items-center justify-center">
  <form method="post" class="bg-gray-800 p-6 rounded-lg w-full max-w-md">
    <h2 class="text-xl font-bold text-green-400 mb-4">Add New User</h2>
    <input type="text" name="username" placeholder="Username" required class="w-full mb-3 px-3 py-2 bg-gray-700 rounded">
    <input type="email" name="email" placeholder="Email" required class="w-full mb-3 px-3 py-2 bg-gray-700 rounded">
    <input type="password" name="password" placeholder="Password" required class="w-full mb-3 px-3 py-2 bg-gray-700 rounded">
    <select name="role" class="w-full mb-4 px-3 py-2 bg-gray-700 rounded">
      <option value="user">User</option>
      <option value="admin">Admin</option>
    </select>
    <div class="flex justify-between">
      <a href="admin_dashboard.php?section=users" class="px-4 py-2 bg-gray-700 rounded hover:bg-gray-600">Cancel</a>
      <button type="submit" class="px-4 py-2 bg-green-500 hover:bg-green-600 rounded">Add User</button>
    </div>
  </form>
</body>
</html>
