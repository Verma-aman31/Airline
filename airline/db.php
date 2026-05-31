<?php
// db.php - Database connection helper using PDO

$host = 'localhost';
$username = 'root';
$password = '';
$db_name = 'airline_db';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    // If database does not exist or connection fails, check if setup.php is available to guide the user
    // We redirect to setup.php to make deployment trivial for college students!
    if (file_exists(__DIR__ . '/setup.php')) {
        header("Location: setup.php");
        exit;
    } else {
        die("Database connection failed: " . $e->getMessage());
    }
}
?>
