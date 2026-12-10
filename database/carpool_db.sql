-- ============================================================================
-- Online Car Pooling System - Database Schema & Seed Data
-- Database: carpool_db
-- ============================================================================

CREATE DATABASE IF NOT EXISTS carpool_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE carpool_db;

-- Drop tables in reverse foreign-key order for clean re-import
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS rides;
DROP TABLE IF EXISTS users;

-- 1. Users Table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Rides Table
CREATE TABLE rides (
    id INT AUTO_INCREMENT PRIMARY KEY,
    driver_id INT NOT NULL,
    source VARCHAR(150) NOT NULL,
    destination VARCHAR(150) NOT NULL,
    ride_date DATE NOT NULL,
    ride_time TIME NOT NULL,
    seats_available INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    car_details VARCHAR(150) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rides_driver
        FOREIGN KEY (driver_id) REFERENCES users(id)
        ON DELETE CASCADE,
    INDEX idx_rides_search (source, destination, ride_date)
) ENGINE=InnoDB;

-- 3. Bookings Table
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ride_id INT NOT NULL,
    passenger_id INT NOT NULL,
    seats_booked INT NOT NULL,
    status ENUM('booked', 'cancelled') NOT NULL DEFAULT 'booked',
    booked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bookings_ride
        FOREIGN KEY (ride_id) REFERENCES rides(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_bookings_passenger
        FOREIGN KEY (passenger_id) REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Reviews Table
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ride_id INT NOT NULL,
    reviewer_id INT NOT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reviews_ride
        FOREIGN KEY (ride_id) REFERENCES rides(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_reviews_reviewer
        FOREIGN KEY (reviewer_id) REFERENCES users(id)
        ON DELETE CASCADE,
    UNIQUE KEY uq_review_ride_user (ride_id, reviewer_id)
) ENGINE=InnoDB;

-- ============================================================================
-- Seed Data
-- Admin password: Admin@123
-- Sample user password: User@123
-- ============================================================================

INSERT INTO users (name, email, phone, password, role) VALUES
('System Admin', 'admin@carpool.com', '9876543210', '$2y$10$ImnF6sTjuJtKHzcg5/6n7uBPHVQFf4C0LAxhaial9HP1F0RuzR8Ti', 'admin'),
('Aarav Sharma', 'aarav@student.edu', '9876500001', '$2y$10$Ick.8a/zMYJbH6o4DhKk/OVPofg3SeUzbU58BLvOaNt6VWnS09bM.', 'user'),
('Priya Patel', 'priya@student.edu', '9876500002', '$2y$10$Ick.8a/zMYJbH6o4DhKk/OVPofg3SeUzbU58BLvOaNt6VWnS09bM.', 'user');

-- 4 Sample Rides with Future Dates
INSERT INTO rides (driver_id, source, destination, ride_date, ride_time, seats_available, price, car_details) VALUES
(2, 'Pune Station', 'Hinjewadi Phase 2', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '09:00:00', 3, 120.00, 'Maruti Swift (White) - MH12AB1234'),
(3, 'Kothrud', 'Magarpatta City', DATE_ADD(CURDATE(), INTERVAL 2 DAY), '08:30:00', 2, 150.00, 'Hyundai i20 (Silver) - MH12CD5678'),
(2, 'Wakad', 'Viman Nagar', DATE_ADD(CURDATE(), INTERVAL 3 DAY), '17:30:00', 4, 180.00, 'Maruti Swift (White) - MH12AB1234'),
(3, 'Mumbai Dadar', 'Pune Shivajinagar', DATE_ADD(CURDATE(), INTERVAL 5 DAY), '07:00:00', 3, 450.00, 'Honda City (Grey) - MH01EF9012');
