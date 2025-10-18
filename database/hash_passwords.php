<?php
require 'db.php';

// fetch all users
$users = $pdo->query("SELECT id, password FROM users")->fetchAll(PDO::FETCH_ASSOC);

foreach ($users as $u) {
    $pw = $u['password'];
    // skip if already hashed (starts with $2y$)
    if (strpos($pw, '$2y$') !== 0) {
        $hashed = password_hash($pw, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashed, $u['id']]);
        echo "Updated user ID {$u['id']} → hashed password<br>";
    }
}

echo "✅ All plain text passwords converted to hashed successfully!";
