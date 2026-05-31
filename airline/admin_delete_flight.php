<?php
// admin_delete_flight.php - Delete an Existing Flight
require_once 'db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Force Admin Authentication
if (!isset($_SESSION['admin_id'])) {
    $_SESSION['error'] = "Access denied. Please log in as an Administrator.";
    header("Location: admin_login.php");
    exit;
}

$flight_id = intval($_GET['id'] ?? 0);

if ($flight_id > 0) {
    try {
        // Fetch flight number first for the logging message
        $stmt = $pdo->prepare("SELECT flight_number FROM flights WHERE id = ?");
        $stmt->execute([$flight_id]);
        $flight_number = $stmt->fetchColumn();

        if ($flight_number) {
            // Delete the flight. Bookings will automatically cascade delete (thanks to FOREIGN KEY constraints)
            $delete = $pdo->prepare("DELETE FROM flights WHERE id = ?");
            $delete->execute([$flight_id]);

            $_SESSION['success'] = "Flight schedule '$flight_number' has been deleted successfully.";
        } else {
            $_SESSION['error'] = "Flight schedule not found.";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Delete failed: " . $e->getMessage();
    }
} else {
    $_SESSION['error'] = "Invalid flight selection.";
}

header("Location: admin_dashboard.php");
exit;
?>
