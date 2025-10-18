<?php
// db.php


// Always detect root path safely
$rootPath = __DIR__; // This will always point to the folder where db.php is

$DB_HOST = '127.0.0.1';
$DB_NAME = 'gamehub_db';
$DB_USER = 'patrick';
$DB_PASS = '123456'; // default XAMPP password is usually empty

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]
    );
} catch (Exception $e) {
    die("Could not connect to database: " . $e->getMessage());
}

function is_logged_in() {
    return !empty($_SESSION['user_id']);
}

function current_user($pdo) {
    if (!isset($_SESSION)) session_start();
    if (!isset($_SESSION['user_id'])) return null;

    // Return fields needed by the app (including profile_picture, bio and password hash for server-side checks)
    $stmt = $pdo->prepare("SELECT id, username, bio, profile_picture, password FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
