<?php
// admin_dashboard.php - Administrator Control Panel (Self-contained)
require_once 'db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Force Admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.html?error=" . urlencode("Access denied. Please log in as an Administrator."));
    exit;
}

$flights = [];
$stats = [
    'flights' => 0,
    'bookings' => 0,
    'users' => 0,
    'revenue' => 0.00
];

try {
    // 1. Fetch Stats
    $stats['flights'] = $pdo->query("SELECT COUNT(*) FROM flights")->fetchColumn();
    $stats['bookings'] = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
    $stats['users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    
    $revenue_query = "
        SELECT SUM(f.price) FROM bookings b 
        JOIN flights f ON b.flight_id = f.id 
        WHERE b.status = 'booked'
    ";
    $stats['revenue'] = floatval($pdo->query($revenue_query)->fetchColumn());

    // 2. Fetch Flights
    $flights_stmt = $pdo->query("SELECT * FROM flights ORDER BY departure_time ASC");
    $flights = $flights_stmt->fetchAll();

} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - AeroReserve</title>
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
                <li><a href="admin_dashboard.php" class="nav-link active">Admin Dashboard</a></li>
                <li><a href="admin_add_flight.php" class="nav-link">Add Flight</a></li>
                <li style="color: #818cf8; font-weight: 600; font-size: 0.9rem; padding: 8px 12px; list-style: none;">Admin: <?php echo htmlspecialchars($_SESSION['admin_username']); ?></li>
                <li><a href="logout.php" class="nav-btn">Logout</a></li>
            </ul>
        </div>
    </header>

    <div style="max-width: 1200px; margin: 20px auto 0 auto; padding: 0 20px;">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <span>✓</span> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <span>✗</span> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>
    </div>

    <main>
        <div class="admin-header-actions">
            <div>
                <h2 style="font-size: 1.8rem; font-weight: 800;">Administration Panel</h2>
                <p style="color: var(--text-muted); font-size: 0.9rem;">Overview metrics and flight schedules management</p>
            </div>
            
            <a href="admin_add_flight.php" class="btn-add">
                <span>+</span> Add New Flight
            </a>
        </div>

        <!-- Administrative Stats Grid -->
        <div class="admin-stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Total Flights</h4>
                    <p><?php echo $stats['flights']; ?></p>
                </div>
                <div class="stat-icon">✈️</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Total Bookings</h4>
                    <p><?php echo $stats['bookings']; ?></p>
                </div>
                <div class="stat-icon">🎟️</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Registered Users</h4>
                    <p><?php echo $stats['users']; ?></p>
                </div>
                <div class="stat-icon">👥</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Gross Revenue</h4>
                    <p>$<?php echo number_format($stats['revenue'], 2); ?></p>
                </div>
                <div class="stat-icon">💰</div>
            </div>
        </div>

        <!-- Flights Schedule Table -->
        <section class="card" style="padding: 24px; overflow-x: auto;">
            <h3 class="card-title" style="margin-bottom: 15px;">Active Flight Schedules</h3>
            
            <?php if (empty($flights)): ?>
                <p style="text-align: center; color: var(--text-muted); padding: 20px;">No flights currently scheduled. Create one above.</p>
            <?php else: ?>
                <table class="bookings-table" style="box-shadow: none; border: 1px solid #f1f5f9;">
                    <thead>
                        <tr>
                            <th>Flight No.</th>
                            <th>Airline</th>
                            <th>From</th>
                            <th>To</th>
                            <th>Departure</th>
                            <th>Arrival</th>
                            <th>Price</th>
                            <th>Seats</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($flights as $flight): ?>
                            <tr>
                                <td style="font-family: monospace; font-weight: 700; letter-spacing: 0.5px;"><?php echo htmlspecialchars($flight['flight_number']); ?></td>
                                <td style="font-weight: 600; color: var(--text-primary);"><?php echo htmlspecialchars($flight['airline']); ?></td>
                                <td><?php echo htmlspecialchars($flight['departure_city']); ?></td>
                                <td><?php echo htmlspecialchars($flight['arrival_city']); ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($flight['departure_time'])); ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($flight['arrival_time'])); ?></td>
                                <td style="font-weight: 600; color: var(--primary-dark);">$<?php echo number_format($flight['price'], 2); ?></td>
                                <td>
                                    <strong style="color: <?php echo $flight['available_seats'] < 20 ? 'var(--danger)' : 'var(--text-primary)'; ?>;">
                                        <?php echo htmlspecialchars($flight['available_seats']); ?>
                                    </strong>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="admin_edit_flight.php?id=<?php echo $flight['id']; ?>" class="btn-edit-sm">Edit</a>
                                        <a href="admin_delete_flight.php?id=<?php echo $flight['id']; ?>" class="btn-delete-sm btn-delete-trigger">Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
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
