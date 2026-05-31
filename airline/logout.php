<?php
// logout.php - Session destruction and redirect (Self-contained)
session_start();

// Unset session arrays
$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

// Redirect back to homepage with a logout success parameter
header("Location: index.html?success=" . urlencode("You have logged out successfully."));
exit;
?>
