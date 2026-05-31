<?php
// register_action.php - Action controller for user registration
require_once 'db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Backend validations
    if (empty($username) || empty($email) || empty($password)) {
        header("Location: register.html?error=" . urlencode("All fields are required."));
        exit;
    } 
    
    if (strlen($username) < 3) {
        header("Location: register.html?error=" . urlencode("Username must be at least 3 characters."));
        exit;
    } 
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: register.html?error=" . urlencode("Please enter a valid email address."));
        exit;
    } 
    
    if (strlen($password) < 6) {
        header("Location: register.html?error=" . urlencode("Password must be at least 6 characters."));
        exit;
    } 
    
    if ($password !== $confirm_password) {
        header("Location: register.html?error=" . urlencode("Passwords do not match."));
        exit;
    }

    try {
        // Duplicate check
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            header("Location: register.html?error=" . urlencode("Email is already registered. Please login."));
            exit;
        }

        // Hashing
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insertion
        $insert = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $insert->execute([$username, $email, $hashed_password]);

        header("Location: login.html?success=" . urlencode("Registration successful! You can now login."));
        exit;

    } catch (PDOException $e) {
        header("Location: register.html?error=" . urlencode("Database error: " . $e->getMessage()));
        exit;
    }
} else {
    header("Location: register.html");
    exit;
}
?>
