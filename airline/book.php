<?php
// book.php - Flight Booking Form (Self-contained)
require_once 'db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Force Login
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header("Location: login.html?error=" . urlencode("Please login or register to book a flight."));
    exit;
}

$flight_id = intval($_GET['flight_id'] ?? 0);
if ($flight_id <= 0) {
    header("Location: index.html?error=" . urlencode("Invalid flight selection."));
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM flights WHERE id = ?");
    $stmt->execute([$flight_id]);
    $flight = $stmt->fetch();

    if (!$flight) {
        header("Location: index.html?error=" . urlencode("Flight not found."));
        exit;
    }

    if ($flight['available_seats'] <= 0) {
        header("Location: index.html?error=" . urlencode("This flight is fully booked."));
        exit;
    }

    // Fetch already occupied seats for this flight
    $seat_stmt = $pdo->prepare("SELECT seat_number FROM bookings WHERE flight_id = ? AND status = 'booked'");
    $seat_stmt->execute([$flight_id]);
    $occupied_seats = $seat_stmt->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    header("Location: index.html?error=" . urlencode("Database error: " . $e->getMessage()));
    exit;
}

// Handle Form Submission
$error_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $passenger_name = trim($_POST['passenger_name'] ?? '');
    $passenger_passport = trim($_POST['passenger_passport'] ?? '');
    $seat_number = trim($_POST['seat_number'] ?? '');
    $user_id = $_SESSION['user_id'];

    if (empty($passenger_name) || empty($passenger_passport) || empty($seat_number)) {
        $error_message = "Please fill in all passenger details and select a seat.";
    } elseif (in_array($seat_number, $occupied_seats)) {
        $error_message = "Seat $seat_number has already been booked. Please choose another seat.";
    } else {
        try {
            $pdo->beginTransaction();

            $lock_stmt = $pdo->prepare("SELECT available_seats FROM flights WHERE id = ? FOR UPDATE");
            $lock_stmt->execute([$flight_id]);
            $current_seats = $lock_stmt->fetchColumn();

            if ($current_seats <= 0) {
                $pdo->rollBack();
                header("Location: search_results.php?error=" . urlencode("Sorry, the last seat on this flight was just booked."));
                exit;
            }

            // Generate unique PNR
            $pnr = '';
            $pnr_exists = true;
            while ($pnr_exists) {
                $pnr = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 6));
                $pnr_check = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE booking_ref = ?");
                $pnr_check->execute([$pnr]);
                if ($pnr_check->fetchColumn() == 0) {
                    $pnr_exists = false;
                }
            }

            // Decrement seats
            $update_seats = $pdo->prepare("UPDATE flights SET available_seats = available_seats - 1 WHERE id = ?");
            $update_seats->execute([$flight_id]);

            // Save booking
            $insert_booking = $pdo->prepare("INSERT INTO bookings 
                (booking_ref, user_id, flight_id, passenger_name, passenger_passport, seat_number, status) 
                VALUES (?, ?, ?, ?, ?, ?, 'booked')");
            $insert_booking->execute([
                $pnr,
                $user_id,
                $flight_id,
                $passenger_name,
                $passenger_passport,
                $seat_number
            ]);

            $pdo->commit();
            header("Location: confirmation.php?booking_ref=" . $pnr);
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_message = "Booking process failed: " . $e->getMessage();
        }
    }
}

// Seat options generator
$seat_letters = ['A', 'B', 'C', 'D', 'E', 'F'];
$all_seats = [];
for ($row = 1; $row <= 15; $row++) {
    foreach ($seat_letters as $letter) {
        $all_seats[] = $row . $letter;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Flight - AeroReserve</title>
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

    <div style="max-width: 1200px; margin: 20px auto 0 auto; padding: 0 20px;">
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger">
                <span>✗</span> <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
    </div>

    <main>
        <div style="margin-bottom: 30px;">
            <a href="search_results.php" style="font-weight: 600; display: inline-flex; align-items: center; gap: 5px;">
                &larr; Back to Listings
            </a>
        </div>

        <div class="booking-grid">
            <!-- Form panel -->
            <div>
                <div class="card">
                    <h2 class="card-title">Passenger Details</h2>
                    
                    <form action="book.php?flight_id=<?php echo $flight['id']; ?>" method="POST" id="bookingForm" class="passenger-form">
                        <div class="form-group">
                            <label for="passenger_name">Passenger Full Name</label>
                            <input type="text" name="passenger_name" id="passenger_name" placeholder="Enter full name as on passport" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="passenger_passport">Passport / ID Number</label>
                            <input type="text" name="passenger_passport" id="passenger_passport" placeholder="Enter valid Passport or ID" required>
                        </div>

                        <div class="form-group">
                            <label for="seat_number">Choose Seat</label>
                            <select name="seat_number" id="seat_number" required>
                                <option value="">Select a seat...</option>
                                <?php foreach ($all_seats as $seat): 
                                    $is_occupied = in_array($seat, $occupied_seats);
                                ?>
                                    <option value="<?php echo $seat; ?>" <?php echo $is_occupied ? 'disabled style="color: #cbd5e1; background-color: #f1f5f9;"' : ''; ?>>
                                        Seat <?php echo $seat; ?> <?php echo $is_occupied ? '(Occupied)' : '(Available)'; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button type="submit" class="search-btn" style="width: 100%; margin-top: 15px;">Confirm Reservation</button>
                    </form>
                </div>
            </div>

            <!-- Summary sidebar panel -->
            <div>
                <div class="card" style="position: sticky; top: 100px;">
                    <h2 class="card-title">Flight Summary</h2>
                    
                    <div class="sidebar-flight-details">
                        <div class="details-row">
                            <strong>Airline</strong>
                            <span><?php echo htmlspecialchars($flight['airline']); ?></span>
                        </div>
                        <div class="details-row">
                            <strong>Flight Number</strong>
                            <span style="font-family: monospace; letter-spacing: 0.5px;"><?php echo htmlspecialchars($flight['flight_number']); ?></span>
                        </div>
                        <div class="details-row">
                            <strong>From</strong>
                            <span><?php echo htmlspecialchars($flight['departure_city']); ?></span>
                        </div>
                        <div class="details-row">
                            <strong>To</strong>
                            <span><?php echo htmlspecialchars($flight['arrival_city']); ?></span>
                        </div>
                        <div class="details-row">
                            <strong>Departure</strong>
                            <span><?php echo date('M d, Y H:i', strtotime($flight['departure_time'])); ?></span>
                        </div>
                        <div class="details-row">
                            <strong>Arrival</strong>
                            <span><?php echo date('M d, Y H:i', strtotime($flight['arrival_time'])); ?></span>
                        </div>
                        
                        <div class="details-row" style="border-bottom: none; margin-top: 20px; font-size: 1.1rem;">
                            <strong style="color: var(--text-primary);">Total Price</strong>
                            <span style="font-size: 1.5rem; color: var(--primary-dark); font-weight: 800;">$<?php echo number_format($flight['price'], 2); ?></span>
                        </div>
                    </div>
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
