<?php
// admin_edit_flight.php - Edit an Existing Flight Schedule (Self-contained)
require_once 'db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Force Admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.html?error=" . urlencode("Access denied. Please log in as an Administrator."));
    exit;
}

$flight_id = intval($_GET['id'] ?? 0);
if ($flight_id <= 0) {
    header("Location: admin_dashboard.php?error=" . urlencode("Invalid flight selection."));
    exit;
}

$flight = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM flights WHERE id = ?");
    $stmt->execute([$flight_id]);
    $flight = $stmt->fetch();

    if (!$flight) {
        header("Location: admin_dashboard.php?error=" . urlencode("Flight schedule not found."));
        exit;
    }
} catch (PDOException $e) {
    header("Location: admin_dashboard.php?error=" . urlencode("Database error: " . $e->getMessage()));
    exit;
}

$error_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flight_number = strtoupper(trim($_POST['flight_number'] ?? ''));
    $airline = trim($_POST['airline'] ?? '');
    $departure_city = trim($_POST['departure_city'] ?? '');
    $arrival_city = trim($_POST['arrival_city'] ?? '');
    $departure_time = $_POST['departure_time'] ?? '';
    $arrival_time = $_POST['arrival_time'] ?? '';
    $price = floatval($_POST['price'] ?? 0);
    $available_seats = intval($_POST['available_seats'] ?? 0);

    // Backend validations
    if (empty($flight_number) || empty($airline) || empty($departure_city) || empty($arrival_city) || empty($departure_time) || empty($arrival_time)) {
        $error_message = "All fields are required.";
    } elseif ($departure_city === $arrival_city) {
        $error_message = "Departure and Arrival cities cannot be identical.";
    } elseif (strtotime($arrival_time) <= strtotime($departure_time)) {
        $error_message = "Arrival time must be after departure time.";
    } elseif ($price <= 0 || $available_seats <= 0) {
        $error_message = "Price and seats capacity must be positive numbers.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM flights WHERE flight_number = ? AND id != ?");
            $stmt->execute([$flight_number, $flight_id]);
            if ($stmt->fetch()) {
                $error_message = "Flight number '$flight_number' is already scheduled on another flight.";
            } else {
                $update = $pdo->prepare("
                    UPDATE flights SET 
                        flight_number = ?, 
                        airline = ?, 
                        departure_city = ?, 
                        arrival_city = ?, 
                        departure_time = ?, 
                        arrival_time = ?, 
                        price = ?, 
                        available_seats = ? 
                    WHERE id = ?
                ");
                $update->execute([
                    $flight_number,
                    $airline,
                    $departure_city,
                    $arrival_city,
                    $departure_time,
                    $arrival_time,
                    $price,
                    $available_seats,
                    $flight_id
                ]);

                $_SESSION['success'] = "Flight $flight_number updated successfully!";
                header("Location: admin_dashboard.php");
                exit;
            }
        } catch (PDOException $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Flight - AeroReserve</title>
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
                <li><a href="admin_dashboard.php" class="nav-link">Admin Dashboard</a></li>
                <li><a href="admin_add_flight.php" class="nav-link">Add Flight</a></li>
                <li style="color: #818cf8; font-weight: 600; font-size: 0.9rem; padding: 8px 12px; list-style: none;">Admin: <?php echo htmlspecialchars($_SESSION['admin_username']); ?></li>
                <li><a href="logout.php" class="nav-btn">Logout</a></li>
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

    <main style="max-width: 600px;">
        <div style="margin-bottom: 25px;">
            <a href="admin_dashboard.php" style="font-weight: 600; display: inline-flex; align-items: center; gap: 5px;">
                &larr; Back to Dashboard
            </a>
        </div>

        <div class="card">
            <h2 class="card-title">Modify Flight Schedule</h2>
            
            <form action="admin_edit_flight.php?id=<?php echo $flight['id']; ?>" method="POST" id="flightForm" class="passenger-form">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="flight_number">Flight Number</label>
                        <input type="text" name="flight_number" id="flight_number" value="<?php echo htmlspecialchars($flight['flight_number']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="airline">Airline Brand</label>
                        <input type="text" name="airline" id="airline" value="<?php echo htmlspecialchars($flight['airline']); ?>" required>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="departure_city">Departure City</label>
                        <input type="text" name="departure_city" id="departure_city" value="<?php echo htmlspecialchars($flight['departure_city']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="arrival_city">Arrival City</label>
                        <input type="text" name="arrival_city" id="arrival_city" value="<?php echo htmlspecialchars($flight['arrival_city']); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="departure_time">Departure Date & Time</label>
                    <input type="datetime-local" name="departure_time" id="departure_time" 
                           value="<?php echo date('Y-m-d\TH:i', strtotime($flight['departure_time'])); ?>" required>
                </div>

                <div class="form-group">
                    <label for="arrival_time">Arrival Date & Time</label>
                    <input type="datetime-local" name="arrival_time" id="arrival_time" 
                           value="<?php echo date('Y-m-d\TH:i', strtotime($flight['arrival_time'])); ?>" required>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="price">Ticket Price ($)</label>
                        <input type="number" name="price" id="price" step="0.01" min="1" 
                               value="<?php echo htmlspecialchars($flight['price']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="available_seats">Seat Capacity</label>
                        <input type="number" name="available_seats" id="available_seats" min="1" 
                               value="<?php echo htmlspecialchars($flight['available_seats']); ?>" required>
                    </div>
                </div>

                <button type="submit" class="search-btn" style="width: 100%; margin-top: 15px; background-color: var(--primary);">
                    Update Flight Details
                </button>
            </form>
        </div>
    </main>

    <footer>
        <p>&copy; 2023 AeroReserve Inc. All rights reserved.</p>
    </footer>

    <script src="assets/js/validation.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>
