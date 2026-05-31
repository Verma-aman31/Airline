<?php
// bookings.php - User Booking History and Cancellation Management (Self-contained)
require_once 'db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Force Login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html?error=" . urlencode("Please log in to view your bookings."));
    exit;
}

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Handle Booking Cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel') {
    $booking_id = intval($_POST['booking_id'] ?? 0);

    if ($booking_id > 0) {
        try {
            $pdo->beginTransaction();

            // Fetch and lock booking row
            $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ? FOR UPDATE");
            $stmt->execute([$booking_id, $user_id]);
            $booking = $stmt->fetch();

            if (!$booking) {
                throw new Exception("Booking record not found or access denied.");
            }

            if ($booking['status'] === 'cancelled') {
                throw new Exception("This booking has already been cancelled.");
            }

            // Check if flight departed
            $flight_stmt = $pdo->prepare("SELECT departure_time, id FROM flights WHERE id = ?");
            $flight_stmt->execute([$booking['flight_id']]);
            $flight = $flight_stmt->fetch();

            if (!$flight) {
                throw new Exception("Flight schedule details not found.");
            }

            if (strtotime($flight['departure_time']) <= time()) {
                throw new Exception("Cannot cancel booking. The flight has already departed.");
            }

            // 1. Update status
            $update_booking = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
            $update_booking->execute([$booking_id]);

            // 2. Increment available seats
            $update_flight = $pdo->prepare("UPDATE flights SET available_seats = available_seats + 1 WHERE id = ?");
            $update_flight->execute([$booking['flight_id']]);

            $pdo->commit();
            $success_message = "Booking reference " . htmlspecialchars($booking['booking_ref']) . " has been successfully cancelled.";

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_message = $e->getMessage();
        }
    } else {
        $error_message = "Invalid booking details.";
    }
}

// Fetch user's bookings
$bookings = [];
try {
    $stmt = $pdo->prepare("
        SELECT b.id AS booking_id, b.booking_ref, b.passenger_name, b.seat_number, b.status, b.booking_date,
               f.id AS flight_id, f.flight_number, f.airline, f.departure_city, f.arrival_city, f.departure_time, f.price
        FROM bookings b
        JOIN flights f ON b.flight_id = f.id
        WHERE b.user_id = ?
        ORDER BY b.booking_date DESC
    ");
    $stmt->execute([$user_id]);
    $bookings = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - AeroReserve</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header>
        <div class="nav-container">
            <div class="logo">
                <a href="index.html">
                    <span>✈</span> AeroReserve
                </a>
            </div>
            
            <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation">☰</button>
            
            <ul class="nav-menu" id="navMenu">
                <li><a href="index.html" class="nav-link">Search Flights</a></li>
                <?php if (isset($_SESSION['admin_id'])): ?>
                    <li><a href="admin_dashboard.php" class="nav-link">Admin Dashboard</a></li>
                    <li><a href="admin_add_flight.php" class="nav-link">Add Flight</a></li>
                    <li style="color: #818cf8; font-weight: 600; font-size: 0.9rem; padding: 8px 12px; list-style: none;">Admin: <?php echo htmlspecialchars($_SESSION['admin_username']); ?></li>
                    <li><a href="logout.php" class="nav-btn">Logout</a></li>
                <?php elseif (isset($_SESSION['user_id'])): ?>
                    <li><a href="bookings.php" class="nav-link active">My Bookings</a></li>
                    <li style="color: #818cf8; font-weight: 600; font-size: 0.9rem; padding: 8px 12px; list-style: none;">Hello, <?php echo htmlspecialchars($_SESSION['username']); ?></li>
                    <li><a href="logout.php" class="nav-btn">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.html" class="nav-link">Login</a></li>
                    <li><a href="register.html" class="nav-link">Register</a></li>
                    <li><a href="admin_login.html" class="nav-link" style="border: 1px dashed rgba(255,255,255,0.2)">Admin Panel</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </header>

    <div style="max-width: 1200px; margin: 20px auto 0 auto; padding: 0 20px;">
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success">
                <span>✓</span> <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger">
                <span>✗</span> <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
    </div>

    <main>
        <section>
            <h2 class="section-title">My Booking History</h2>
            
            <?php if (empty($bookings)): ?>
                <div class="card" style="text-align: center; padding: 40px 20px;">
                    <div style="font-size: 3rem; margin-bottom: 15px;">✈️</div>
                    <h3 style="font-size: 1.25rem; margin-bottom: 10px;">No Bookings Found</h3>
                    <p style="color: var(--text-secondary); max-width: 450px; margin: 0 auto 20px auto;">
                        You haven't made any flight bookings yet. Search flights and grab your seat!
                    </p>
                    <a href="index.html" class="btn-book" style="display: inline-block;">Find Flights</a>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="bookings-table">
                        <thead>
                            <tr>
                                <th>PNR Code</th>
                                <th>Flight Details</th>
                                <th>Passenger</th>
                                <th>Seat</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $b): 
                                $is_upcoming = strtotime($b['departure_time']) > time();
                            ?>
                                <tr>
                                    <td style="font-family: monospace; font-weight: 700; letter-spacing: 0.5px;">
                                        <?php echo htmlspecialchars($b['booking_ref']); ?>
                                    </td>
                                    <td>
                                        <strong style="color: var(--text-primary);"><?php echo htmlspecialchars($b['airline']); ?></strong> 
                                        <span style="font-family: monospace; font-size: 0.85rem; color: var(--text-muted);">(<?php echo htmlspecialchars($b['flight_number']); ?>)</span>
                                        <div style="font-size: 0.85rem; color: var(--text-secondary); margin-top: 4px;">
                                            <?php echo htmlspecialchars($b['departure_city']); ?> &rarr; <?php echo htmlspecialchars($b['arrival_city']); ?>
                                        </div>
                                        <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 2px;">
                                            <?php echo date('M d, Y H:i', strtotime($b['departure_time'])); ?>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($b['passenger_name']); ?></td>
                                    <td style="font-weight: 600;">Seat <?php echo htmlspecialchars($b['seat_number']); ?></td>
                                    <td style="font-weight: 600; color: var(--primary-dark);">$<?php echo number_format($b['price'], 2); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $b['status']; ?>">
                                            <?php echo htmlspecialchars($b['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="table-actions">
                                            <a href="confirmation.php?booking_ref=<?php echo htmlspecialchars($b['booking_ref']); ?>" class="btn-view">
                                                Ticket
                                            </a>
                                            
                                            <?php if ($b['status'] === 'booked' && $is_upcoming): ?>
                                                <form action="bookings.php" method="POST" style="margin: 0; display: inline;">
                                                    <input type="hidden" name="booking_id" value="<?php echo $b['booking_id']; ?>">
                                                    <input type="hidden" name="action" value="cancel">
                                                    <button type="submit" class="btn-cancel btn-cancel-trigger">
                                                        Cancel
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer>
        <p>&copy; 2023 AeroReserve Inc. All rights reserved.</p>
    </footer>

    <script src="assets/js/validation.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>
