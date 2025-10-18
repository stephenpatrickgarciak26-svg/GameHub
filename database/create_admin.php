<?php
require_once 'db.php';

// Securely hash the password
$hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->execute(['admin', 'admin@example.com', $hashedPassword, 'admin']);

    echo "✅ Admin account created successfully!<br>";
    echo "👉 Username: admin<br>";
    echo "👉 Password: admin123<br>";
    echo "👉 Role: admin<br>";
} catch (Exception $e) {
    echo "⚠️ Error creating admin: " . $e->getMessage();
}
