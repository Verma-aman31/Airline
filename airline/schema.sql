-- Database creation script for Airline Reservation System
-- Can be imported directly or automatically set up using setup.php

CREATE DATABASE IF NOT EXISTS `airline_db`;
USE `airline_db`;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Admin Table
CREATE TABLE IF NOT EXISTS `admin` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Flights Table
CREATE TABLE IF NOT EXISTS `flights` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `flight_number` VARCHAR(20) NOT NULL UNIQUE,
  `airline` VARCHAR(100) NOT NULL,
  `departure_city` VARCHAR(100) NOT NULL,
  `arrival_city` VARCHAR(100) NOT NULL,
  `departure_time` DATETIME NOT NULL,
  `arrival_time` DATETIME NOT NULL,
  `price` DECIMAL(10, 2) NOT NULL,
  `available_seats` INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Bookings Table
CREATE TABLE IF NOT EXISTS `bookings` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert Seed Data for Admin
-- Initial Admin credentials: username = admin, password = aeroteam@123
-- Hashed using password_hash('aeroteam@123', PASSWORD_DEFAULT) inside setup.php
-- We'll insert a hashed password in setup.php directly to ensure compatibility.
