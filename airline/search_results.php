<?php
// search_results.php - Dynamic Flight Search Listings (Self-contained)
require_once 'db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$dep_city = trim($_GET['departure_city'] ?? '');
$arr_city = trim($_GET['arrival_city'] ?? '');
$dep_date = trim($_GET['departure_date'] ?? '');

$flights = [];
$is_search = !empty($dep_city) && !empty($arr_city);

try {
    if ($is_search) {
        if (!empty($dep_date)) {
            $query = "SELECT * FROM flights WHERE departure_city LIKE :dep AND arrival_city LIKE :arr AND DATE(departure_time) = :date AND available_seats > 0 ORDER BY departure_time ASC";
            $stmt = $pdo->prepare($query);
            $stmt->execute([
                'dep' => "%$dep_city%",
                'arr' => "%$arr_city%",
                'date' => $dep_date
            ]);
        } else {
            $query = "SELECT * FROM flights WHERE departure_city LIKE :dep AND arrival_city LIKE :arr AND available_seats > 0 ORDER BY departure_time ASC";
            $stmt = $pdo->prepare($query);
            $stmt->execute([
                'dep' => "%$dep_city%",
                'arr' => "%$arr_city%"
            ]);
        }
        $flights = $stmt->fetchAll();
    } else {
        $query = "SELECT * FROM flights WHERE departure_time >= NOW() AND available_seats > 0 ORDER BY departure_time ASC LIMIT 10";
        $stmt = $pdo->query($query);
        $flights = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results - AeroReserve</title>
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
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <span>✗</span> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>
    </div>

    <main>
        <div style="margin-bottom: 30px;">
            <a href="index.html" style="font-weight: 600; display: inline-flex; align-items: center; gap: 5px;">
                &larr; Back to Search
            </a>
        </div>

        <section>
            <?php if ($is_search): ?>
                <h2 class="section-title">
                    Search Results: <?php echo htmlspecialchars($dep_city); ?> to <?php echo htmlspecialchars($arr_city); ?>
                    <?php if (!empty($dep_date)): ?>
                        on <?php echo date('M d, Y', strtotime($dep_date)); ?>
                    <?php endif; ?>
                </h2>
            <?php else: ?>
                <h2 class="section-title">Upcoming Available Flights</h2>
            <?php endif; ?>

            <?php if (empty($flights)): ?>
                <div class="card" style="text-align: center; padding: 50px 20px;">
                    <div style="font-size: 3rem; margin-bottom: 15px;">🔍</div>
                    <h3 style="font-size: 1.4rem; margin-bottom: 10px;">No Flights Found</h3>
                    <p style="color: var(--text-secondary); max-width: 500px; margin: 0 auto 20px auto;">
                        We couldn't find any flights matching your criteria. Try adjusting your search query.
                    </p>
                    <a href="index.html" class="btn-book" style="display: inline-block;">Search Again</a>
                </div>
            <?php else: ?>
                <div class="flights-grid">
                    <?php foreach ($flights as $flight): ?>
                        <div class="flight-card">
                            <div class="airline-info">
                                <span class="airline-name"><?php echo htmlspecialchars($flight['airline']); ?></span>
                                <span class="flight-num"><?php echo htmlspecialchars($flight['flight_number']); ?></span>
                            </div>
                            
                            <div class="flight-route">
                                <div class="route-node">
                                    <div class="route-time"><?php echo date('H:i', strtotime($flight['departure_time'])); ?></div>
                                    <div class="route-city"><?php echo htmlspecialchars($flight['departure_city']); ?></div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 4px;">
                                        <?php echo date('D, M d', strtotime($flight['departure_time'])); ?>
                                    </div>
                                </div>
                                
                                <div class="route-divider"></div>
                                
                                <div class="route-node text-right">
                                    <div class="route-time"><?php echo date('H:i', strtotime($flight['arrival_time'])); ?></div>
                                    <div class="route-city"><?php echo htmlspecialchars($flight['arrival_city']); ?></div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 4px;">
                                        <?php echo date('D, M d', strtotime($flight['arrival_time'])); ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flight-price-container">
                                <div class="flight-price">$<?php echo number_format($flight['price'], 2); ?></div>
                                <div class="seats-left <?php echo $flight['available_seats'] < 20 ? 'low' : ''; ?>">
                                    <?php echo htmlspecialchars($flight['available_seats']); ?> seats left
                                </div>
                            </div>
                            
                            <a href="book.php?flight_id=<?php echo $flight['id']; ?>" class="btn-book">Book Flight</a>
                        </div>
                    <?php endforeach; ?>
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
