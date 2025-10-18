<?php
require_once 'db.php';

$newPassword = 'admin123'; // you can change this if you want
$hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare("UPDATE users SET password = ?, role = 'admin' WHERE username = 'admin'");
    $stmt->execute([$hashedPassword]);
    echo "✅ Admin password updated successfully!<br>";
    echo "👉 Username: admin<br>";
    echo "👉 New Password: $newPassword<br>";
    echo "👉 Role set to: admin<br>";
} catch (Exception $e) {
    echo "⚠️ Error updating admin: " . $e->getMessage();
}
