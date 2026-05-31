<?php
// confirmation.php - Ticket Confirmation & Boarding Pass (Self-contained)
require_once 'db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_id'])) {
    header("Location: login.html?error=" . urlencode("Please log in to view booking confirmations."));
    exit;
}

$booking_ref = trim($_GET['booking_ref'] ?? '');
if (empty($booking_ref)) {
    header("Location: index.html?error=" . urlencode("Booking reference is required."));
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT b.*, f.flight_number, f.airline, f.departure_city, f.arrival_city, f.departure_time, f.arrival_time, f.price 
        FROM bookings b 
        JOIN flights f ON b.flight_id = f.id 
        WHERE b.booking_ref = ?
    ");
    $stmt->execute([$booking_ref]);
    $booking = $stmt->fetch();

    if (!$booking) {
        header("Location: index.html?error=" . urlencode("Booking not found."));
        exit;
    }

    if (!isset($_SESSION['admin_id']) && $_SESSION['user_id'] != $booking['user_id']) {
        header("Location: index.html?error=" . urlencode("You do not have permission to view this reservation."));
        exit;
    }

} catch (PDOException $e) {
    header("Location: index.html?error=" . urlencode("Database error: " . $e->getMessage()));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservation Confirmed - AeroReserve</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        @media print {
            header, footer, .btn-print-container, .alert {
                display: none !important;
            }
            body {
                background: white !important;
                color: black !important;
                padding: 0;
                margin: 0;
            }
            .boarding-pass-container {
                margin: 0 !important;
                box-shadow: none !important;
                border: none !important;
                width: 100% !important;
                max-width: 100% !important;
            }
            .boarding-pass {
                box-shadow: none !important;
                border: 2px solid #0f172a !important;
            }
            .pass-header {
                background: #0f172a !important;
                color: white !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .pass-footer {
                background: #f8fafc !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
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
                    <li><a href="bookings.php" class="nav-link">My Bookings</a></li>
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

    <main>
        <div class="btn-print-container" style="display: flex; justify-content: space-between; align-items: center; max-width: 700px; margin: 0 auto 20px auto;">
            <a href="bookings.php" style="font-weight: 600; display: inline-flex; align-items: center; gap: 5px;">
                &larr; View Booking History
            </a>
            
            <button onclick="window.print()" class="btn-book" style="background-color: var(--secondary); display: inline-flex; align-items: center; gap: 8px;">
                🖨️ Print Boarding Pass
            </button>
        </div>

        <div class="boarding-pass-container">
            <div class="boarding-pass">
                <!-- Pass Header -->
                <div class="pass-header">
                    <div>
                        <h3>BOARDING PASS</h3>
                        <p style="font-size: 0.8rem; color: #94a3b8; font-weight: 500;">
                            <?php echo htmlspecialchars($booking['airline']); ?>
                        </p>
                    </div>
                    <div class="pnr">
                        PNR: <?php echo htmlspecialchars($booking['booking_ref']); ?>
                    </div>
                </div>

                <!-- Pass Details -->
                <div class="pass-body">
                    <div class="pass-route">
                        <div class="pass-node">
                            <div class="pass-airport"><?php echo strtoupper(substr($booking['departure_city'], 0, 3)); ?></div>
                            <div class="pass-city"><?php echo htmlspecialchars($booking['departure_city']); ?></div>
                        </div>
                        
                        <div class="pass-icon">✈</div>
                        
                        <div class="pass-node right">
                            <div class="pass-airport"><?php echo strtoupper(substr($booking['arrival_city'], 0, 3)); ?></div>
                            <div class="pass-city"><?php echo htmlspecialchars($booking['arrival_city']); ?></div>
                        </div>
                    </div>

                    <div class="pass-details-grid">
                        <div class="pass-item">
                            <h5>Passenger</h5>
                            <p><?php echo htmlspecialchars($booking['passenger_name']); ?></p>
                        </div>
                        <div class="pass-item">
                            <h5>Passport / ID</h5>
                            <p><?php echo htmlspecialchars($booking['passenger_passport']); ?></p>
                        </div>
                        <div class="pass-item">
                            <h5>Status</h5>
                            <p>
                                <span class="status-badge <?php echo $booking['status']; ?>">
                                    <?php echo htmlspecialchars($booking['status']); ?>
                                </span>
                            </p>
                        </div>

                        <div class="pass-item">
                            <h5>Flight</h5>
                            <p style="font-family: monospace; letter-spacing: 0.5px;"><?php echo htmlspecialchars($booking['flight_number']); ?></p>
                        </div>
                        <div class="pass-item">
                            <h5>Seat Number</h5>
                            <p>Row <?php echo htmlspecialchars($booking['seat_number']); ?></p>
                        </div>
                        <div class="pass-item">
                            <h5>Price Paid</h5>
                            <p style="color: var(--primary-dark); font-weight: 700;">$<?php echo number_format($booking['price'], 2); ?></p>
                        </div>

                        <div class="pass-item" style="grid-column: span 3; border-top: 1px solid #f1f5f9; padding-top: 15px; margin-top: 5px;">
                            <h5>Departure Time</h5>
                            <p><?php echo date('l, F j, Y - H:i', strtotime($booking['departure_time'])); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Pass Footer -->
                <div class="pass-footer">
                    <div>
                        <span style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; display: block; margin-bottom: 2px;">
                            Booking Date
                        </span>
                        <span style="font-size: 0.9rem; font-weight: 600; color: var(--text-primary);">
                            <?php echo date('M d, Y', strtotime($booking['booking_date'])); ?>
                        </span>
                    </div>
                    <div class="pass-barcode" title="<?php echo htmlspecialchars($booking['booking_ref']); ?>"></div>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <p>&copy; 2023 AeroReserve Inc. All rights reserved.</p>
    </footer>

    <script src="assets/js/validation.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>
