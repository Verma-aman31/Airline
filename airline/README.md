# AeroReserve - Airline Reservation System

A simple, clean, and modern Airline Reservation System project built with PHP, MySQL, CSS, and JavaScript. Ideal for college mini-projects or final year projects.

## Features
- **User Authentication**: Sign up and Log in.
- **Flight Searching**: Search by origin, destination, and departure date.
- **Interactive Booking**: Reserve passenger seats with live collision avoidance (occupied seats are blocked).
- **Printable Tickets**: Boarding pass design with layout print filters and barcode visuals.
- **My Bookings History**: List of active/past bookings and one-click ticket cancellation.
- **Admin Panel (CRUD)**: Manage statistics, schedule new flights, update price/seats, and remove old routes.

---

## Installation & Setup Instructions

Follow these simple steps to run this project on your system:

### 1. Prerequisites
Make sure you have **XAMPP** installed. If not, download and install it from [Apache Friends](https://www.apachefriends.org/).

### 2. Copy Project Files
1. Copy or extract this project folder (`airline`) into your XAMPP's webroot directory.
   - On Windows, this is usually at: `C:\xampp\htdocs\`
   - So the final path looks like: `C:\xampp\htdocs\airline\`

### 3. Start XAMPP Control Panel
1. Open the **XAMPP Control Panel**.
2. Click **Start** next to **Apache** and **MySQL**.

### 4. Automatic Database Installation
1. Open your web browser and navigate to:  
   👉 **[http://localhost/airline/setup.php](http://localhost/airline/setup.php)** *(or http://localhost:8080/airline/setup.php if your Apache is configured on port 8080)*
2. The installer page will run the database migrations and seed default files automatically.
3. Click **Go to Homepage** once successful.

---

## Default Access & Logins

### User Panel (Home)
- **URL**: [http://localhost/airline/index.html](http://localhost/airline/index.html)
- Register a new account directly on the register page.

### Admin Panel
- **URL**: [http://localhost/airline/admin_login.php](http://localhost/airline/admin_login.php)
- **Username**: `admin`
- **Password**: `aeroteam@123`
