<?php
// admin_login_action.php - Action controller for admin login
require_once 'db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        header("Location: admin_login.html?error=" . urlencode("All fields are required."));
        exit;
    }

    try {
        // Query admin details
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            // Admin authenticated, write sessions
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            
            header("Location: admin_dashboard.php");
            exit;
        } else {
            header("Location: admin_login.html?error=" . urlencode("Invalid Administrator credentials."));
            exit;
        }

    } catch (PDOException $e) {
        header("Location: admin_login.html?error=" . urlencode("Database error: " . $e->getMessage()));
        exit;
    }
} else {
    header("Location: admin_login.html");
    exit;
}
?>
