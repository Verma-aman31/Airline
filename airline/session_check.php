<?php
// session_check.php - AJAX Session Check Endpoint
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

$response = [
    'logged_in' => false,
    'username' => '',
    'is_admin' => false
];

if (isset($_SESSION['admin_id'])) {
    $response['logged_in'] = true;
    $response['username'] = $_SESSION['admin_username'];
    $response['is_admin'] = true;
} elseif (isset($_SESSION['user_id'])) {
    $response['logged_in'] = true;
    $response['username'] = $_SESSION['username'];
    $response['is_admin'] = false;
}

echo json_encode($response);
exit;
?>
