<?php
// setup.php - Auto Database Setup Script

$host = 'localhost';
$username = 'root';
$password = ''; // Default XAMPP password is empty
$db_name = 'airline_db';
$setup_success = false;
$message = '';
$error = '';

try {
    // 1. Connect to MySQL Server (Without DB)
    $pdo = new PDO("mysql:host=$host", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // 2. Create Database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;");
    
    // 3. Connect to created Database
    $pdo->exec("USE `$db_name`;");

    // 4. Create Users Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) NOT NULL,
        `email` VARCHAR(100) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 5. Create Admin Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `admin` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 6. Create Flights Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `flights` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `flight_number` VARCHAR(20) NOT NULL UNIQUE,
        `airline` VARCHAR(100) NOT NULL,
        `departure_city` VARCHAR(100) NOT NULL,
        `arrival_city` VARCHAR(100) NOT NULL,
        `departure_time` DATETIME NOT NULL,
        `arrival_time` DATETIME NOT NULL,
        `price` DECIMAL(10, 2) NOT NULL,
        `available_seats` INT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 7. Create Bookings Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `bookings` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `booking_ref` VARCHAR(10) NOT NULL UNIQUE,
        `user_id` INT NOT NULL,
        `flight_id` INT NOT NULL,
        `passenger_name` VARCHAR(100) NOT NULL,
        `passenger_passport` VARCHAR(50) NOT NULL,
        `seat_number` VARCHAR(10) NOT NULL,
        `status` ENUM('booked', 'cancelled') DEFAULT 'booked',
        `booking_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`flight_id`) REFERENCES `flights`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 8. Seed Default Admin User
    $admin_pass = password_hash('aeroteam@123', PASSWORD_DEFAULT);
    // Delete existing admin to ensure password update
    $pdo->exec("DELETE FROM `admin` WHERE `username` = 'admin';");
    $insert_admin = $pdo->prepare("INSERT INTO `admin` (`username`, `password`) VALUES (?, ?)");
    $insert_admin->execute(['admin', $admin_pass]);

    // 9. Reset and Seed Sample Flights
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $pdo->exec("TRUNCATE TABLE `bookings`;");
    $pdo->exec("TRUNCATE TABLE `flights`;");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

    $indian_cities = ['Bangalore', 'Chennai', 'Delhi', 'Hyderabad', 'Kolkata', 'Mumbai'];
    $world_cities = [
        'Cairo', 'Cape Town', 'London', 'New York', 'Paris',
        'Rio de Janeiro', 'Singapore', 'Sydney', 'Tokyo', 'Toronto'
    ];
    $all_cities = array_merge($indian_cities, $world_cities);
    $num_cities = count($all_cities);

    $airlines = [
        'Skyline Airways', 'Pacific Blue', 'EuroSpeed', 'Emirates Link',
        'Trans-America', 'Indico Airlines', 'Maple Wings', 'AeroGlobe',
        'Italia Fly', 'Nile Air', 'Samba Jet', 'JetStream', 'Global Connect'
    ];

    $sample_flights = [];
    $flight_index = 101;

    // Helper closure to generate flight data
    $generate_flight = function($index, $dep, $arr, $airlines) {
        $flight_number = 'AR' . $index;
        $airline = $airlines[$index % count($airlines)];
        
        // Days offset: between 1 and 7 days from now
        $days_offset = ($index % 7) + 1;
        // Hours and minutes
        $hour = ($index * 3) % 24;
        $minute = ($index * 15) % 60;
        $dep_time_str = sprintf("+%d days %02d:%02d:00", $days_offset, $hour, $minute);
        $dep_time = date('Y-m-d H:i:s', strtotime($dep_time_str));
        
        // Flight duration: between 2 and 12 hours
        $duration_hours = ($index % 10) + 2;
        $arr_time = date('Y-m-d H:i:s', strtotime($dep_time . " + {$duration_hours} hours"));
        
        // Price: vary price (between $100 and $950)
        $price = 100.00 + (($index * 17) % 850);
        
        // Seats: vary between 100 and 240
        $seats = 100 + (($index * 10) % 150);
        
        return [
            'flight_number' => $flight_number,
            'airline' => $airline,
            'departure_city' => $dep,
            'arrival_city' => $arr,
            'departure_time' => $dep_time,
            'arrival_time' => $arr_time,
            'price' => $price,
            'available_seats' => $seats
        ];
    };

    // We want exactly 60 flights.
    // Pass 1: Ensure all cities are covered as departure and arrival cities (16 flights)
    for ($i = 0; $i < $num_cities; $i++) {
        $dep = $all_cities[$i];
        $arr = $all_cities[($i + 1) % $num_cities];
        $sample_flights[] = $generate_flight($flight_index++, $dep, $arr, $airlines);
    }

    // Pass 2: Introduce other combinations to make it realistic (16 flights)
    for ($i = 0; $i < $num_cities; $i++) {
        $dep = $all_cities[$i];
        $arr = $all_cities[($i + 5) % $num_cities];
        $sample_flights[] = $generate_flight($flight_index++, $dep, $arr, $airlines);
    }

    // Pass 3: More flight combinations (16 flights)
    for ($i = 0; $i < $num_cities; $i++) {
        $dep = $all_cities[$i];
        $arr = $all_cities[($i + 9) % $num_cities];
        $sample_flights[] = $generate_flight($flight_index++, $dep, $arr, $airlines);
    }

    // Pass 4: Final combinations to reach exactly 60 flights (12 flights)
    for ($i = 0; $i < 12; $i++) {
        $dep = $all_cities[$i];
        $arr = $all_cities[($i + 13) % $num_cities];
        $sample_flights[] = $generate_flight($flight_index++, $dep, $arr, $airlines);
    }

    $insert_flight = $pdo->prepare("INSERT INTO `flights` 
        (`flight_number`, `airline`, `departure_city`, `arrival_city`, `departure_time`, `arrival_time`, `price`, `available_seats`) 
        VALUES (:flight_number, :airline, :departure_city, :arrival_city, :departure_time, :arrival_time, :price, :available_seats)");
    
    foreach ($sample_flights as $flight) {
        $insert_flight->execute($flight);
    }

    $setup_success = true;
    $message = "Database 'airline_db' set up successfully!";

} catch (PDOException $e) {
    $setup_success = false;
    $error = "Database setup failed: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup - Airline Reservation System</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-gradient: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);
            --primary: #6366f1;
            --primary-hover: #4f46e5;
            --success: #10b981;
            --danger: #ef4444;
            --card-bg: rgba(30, 41, 59, 0.7);
            --card-border: rgba(255, 255, 255, 0.08);
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Outfit', sans-serif;
        }

        body {
            background: var(--bg-gradient);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 20px;
            padding: 40px;
            max-width: 500px;
            width: 100%;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(12px);
            animation: fadeIn 0.8s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .logo {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 20px;
            background: linear-gradient(to right, #818cf8, #c084fc);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .status-icon {
            font-size: 4rem;
            margin-bottom: 20px;
        }

        .status-icon.success {
            color: var(--success);
        }

        .status-icon.error {
            color: var(--danger);
        }

        h2 {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 12px;
        }

        p {
            color: var(--text-muted);
            line-height: 1.6;
            margin-bottom: 30px;
        }

        .details {
            background: rgba(15, 23, 42, 0.6);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 30px;
            text-align: left;
            font-size: 0.9rem;
            border-left: 4px solid var(--primary);
        }

        .details li {
            list-style: none;
            margin-bottom: 8px;
            color: var(--text-main);
        }

        .details li span {
            color: var(--text-muted);
        }

        .btn {
            display: inline-block;
            background: var(--primary);
            color: white;
            padding: 12px 30px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }

        .btn:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(99, 102, 241, 0.4);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">AeroReserve</div>
        
        <?php if ($setup_success): ?>
            <div class="status-icon success">✓</div>
            <h2>Database Configured!</h2>
            <p><?php echo htmlspecialchars($message); ?></p>
            
            <div class="details">
                <ul>
                    <li><strong>Database:</strong> <span>airline_db</span></li>
                    <li><strong>Default Admin:</strong> <span>admin</span></li>
                    <li><strong>Admin Password:</strong> <span>aeroteam@123</span></li>
                    <li><strong>Flights Seeded:</strong> <span><?php echo count($sample_flights); ?> flights</span></li>
                </ul>
            </div>
            
            <a href="index.html" class="btn">Go to Homepage</a>
        <?php else: ?>
            <div class="status-icon error">✗</div>
            <h2>Setup Failed</h2>
            <p><?php echo htmlspecialchars($error); ?></p>
            
            <div class="details">
                <p style="color: var(--danger); font-size: 0.85rem; margin: 0;">
                    Please ensure MySQL is running in your XAMPP Control Panel and user 'root' has no password set (default).
                </p>
            </div>
            
            <a href="setup.php" class="btn">Retry Connection</a>
        <?php endif; ?>
    </div>
</body>
</html>
