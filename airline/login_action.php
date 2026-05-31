<?php
// login_action.php - Action controller for user login
require_once 'db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        header("Location: login.html?error=" . urlencode("All fields are required."));
        exit;
    }

    try {
        // Query user details
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Password verified, create user sessions
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            
            // Redirect to requested page if any, or homepage
            if (isset($_SESSION['redirect_after_login'])) {
                $redirect = $_SESSION['redirect_after_login'];
                unset($_SESSION['redirect_after_login']);
                header("Location: " . $redirect);
            } else {
                header("Location: index.html");
            }
            exit;
        } else {
            header("Location: login.html?error=" . urlencode("Invalid email or password."));
            exit;
        }

    } catch (PDOException $e) {
        header("Location: login.html?error=" . urlencode("Database error: " . $e->getMessage()));
        exit;
    }
} else {
    header("Location: login.html");
    exit;
}
?>
