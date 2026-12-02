-- RailEase Database Schema
-- Railway Reservation & Management System

CREATE DATABASE IF NOT EXISTS `railease` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `railease`;

-- Drop tables if exist in reverse order of FKs
DROP TABLE IF EXISTS `train_routes`;
DROP TABLE IF EXISTS `support_tickets`;
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `cancellations`;
DROP TABLE IF EXISTS `passengers`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `coupons`;
DROP TABLE IF EXISTS `coaches`;
DROP TABLE IF EXISTS `routes`;
DROP TABLE IF EXISTS `trains`;
DROP TABLE IF EXISTS `stations`;
DROP TABLE IF EXISTS `employees`;
DROP TABLE IF EXISTS `users`;

-- Users (Passengers) Table
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `fullname` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `phone` VARCHAR(15) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Railway Employees / Admins Table
CREATE TABLE `employees` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `emp_code` VARCHAR(20) NOT NULL UNIQUE,
  `fullname` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `role` ENUM('admin', 'station_master', 'clerk') DEFAULT 'admin',
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Stations Table
CREATE TABLE `stations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `station_code` VARCHAR(10) NOT NULL UNIQUE,
  `station_name` VARCHAR(100) NOT NULL,
  `city` VARCHAR(50) NOT NULL,
  `state` VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Trains Table
CREATE TABLE `trains` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `train_number` VARCHAR(10) NOT NULL UNIQUE,
  `train_name` VARCHAR(100) NOT NULL,
  `category` ENUM('Rajdhani', 'Vande Bharat', 'Superfast', 'Express', 'Tejas') DEFAULT 'Superfast',
  `image_path` VARCHAR(255) DEFAULT NULL,
  `source_station_id` INT NOT NULL,
  `dest_station_id` INT NOT NULL,
  `departure_time` TIME NOT NULL,
  `arrival_time` TIME NOT NULL,
  `total_seats_sleeper` INT DEFAULT 120,
  `total_seats_3ac` INT DEFAULT 64,
  `total_seats_2ac` INT DEFAULT 48,
  `total_seats_1ac` INT DEFAULT 24,
  `fare_sleeper` DECIMAL(10,2) NOT NULL DEFAULT 350.00,
  `fare_3ac` DECIMAL(10,2) NOT NULL DEFAULT 950.00,
  `fare_2ac` DECIMAL(10,2) NOT NULL DEFAULT 1450.00,
  `fare_1ac` DECIMAL(10,2) NOT NULL DEFAULT 2250.00,
  `status` ENUM('active', 'cancelled', 'delayed') DEFAULT 'active',
  FOREIGN KEY (`source_station_id`) REFERENCES `stations`(`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`dest_station_id`) REFERENCES `stations`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Coupons / Discount Table
CREATE TABLE `coupons` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(20) NOT NULL UNIQUE,
  `discount_percent` INT NOT NULL DEFAULT 10,
  `max_discount` DECIMAL(10,2) DEFAULT 500.00,
  `valid_until` DATE NOT NULL,
  `status` ENUM('active', 'expired') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Bookings (PNR) Table
CREATE TABLE `bookings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `pnr_number` VARCHAR(10) NOT NULL UNIQUE,
  `user_id` INT NOT NULL,
  `train_id` INT NOT NULL,
  `journey_date` DATE NOT NULL,
  `travel_class` ENUM('SL', '3A', '2A', '1A') NOT NULL,
  `total_passengers` INT NOT NULL DEFAULT 1,
  `base_fare` DECIMAL(10,2) NOT NULL,
  `discount_amount` DECIMAL(10,2) DEFAULT 0.00,
  `final_fare` DECIMAL(10,2) NOT NULL,
  `coupon_used` VARCHAR(20) DEFAULT NULL,
  `booking_status` ENUM('CONFIRMED', 'RAC', 'WAITLIST', 'CANCELLED') DEFAULT 'CONFIRMED',
  `auto_booked` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`train_id`) REFERENCES `trains`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Passengers Table
CREATE TABLE `passengers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `booking_id` INT NOT NULL,
  `fullname` VARCHAR(100) NOT NULL,
  `age` INT NOT NULL,
  `gender` ENUM('M', 'F', 'O') NOT NULL,
  `berth_preference` VARCHAR(20) DEFAULT 'NO_PREF',
  `allocated_berth` VARCHAR(20) DEFAULT NULL,
  `coach_number` VARCHAR(10) DEFAULT NULL,
  `current_status` VARCHAR(20) DEFAULT 'CNF',
  FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Payments Table (Real UPI / Dynamic QR Code Simulation)
CREATE TABLE `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `booking_id` INT NOT NULL,
  `transaction_id` VARCHAR(50) NOT NULL UNIQUE,
  `upi_id` VARCHAR(100) DEFAULT NULL,
  `payment_method` ENUM('UPI_QR', 'UPI_ID', 'CARD', 'NETBANKING') DEFAULT 'UPI_QR',
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_status` ENUM('SUCCESS', 'PENDING', 'FAILED', 'REFUNDED') DEFAULT 'SUCCESS',
  `paid_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Cancellations Table
CREATE TABLE `cancellations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `booking_id` INT NOT NULL,
  `refund_amount` DECIMAL(10,2) NOT NULL,
  `cancellation_charge` DECIMAL(10,2) NOT NULL,
  `cancelled_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Audit Logs Table
CREATE TABLE `audit_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `actor_type` ENUM('user', 'employee') NOT NULL,
  `actor_id` INT NOT NULL,
  `action` VARCHAR(255) NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =======================================================
-- SEED INITIAL DATA
-- =======================================================

-- Passwords:
-- Passenger: User@123 => $2y$10$U6U9H4wVlK5eZ1Z.b6sRMe1Q11zDqE1z0aW5S7/g4eN2o5YgHkP2m (or generated dynamically in PHP)
-- Employee: Admin@123 => $2y$10$Y14E91JeqbVwQ1B3sCvefO3yKq4oFw/1P9N2r1V8W8u1G7b7K2u4y

INSERT INTO `users` (`fullname`, `email`, `phone`, `password`) VALUES
('Ankit Sharma', 'user@railease.test', '9876543210', '$2y$10$tZ337a7qVf2lG8XoG0H68.G5E8f8hE4Z1u9w3.aK6Zp9vC0oU3Pye');

INSERT INTO `employees` (`emp_code`, `fullname`, `email`, `role`, `password`) VALUES
('EMP001', 'Ankit (Chief Controller)', 'admin@railease.test', 'admin', '$2y$10$f3b4p6l1m8c2h0/oFzHnme1K9gP6Q9jV1zM7vA0uE9zG2wL5p8zT.'),
('EMP002', 'Raaj (System Controller)', 'raaj@railease.test', 'admin', '$2y$10$f3b4p6l1m8c2h0/oFzHnme1K9gP6Q9jV1zM7vA0uE9zG2wL5p8zT.');

-- Seed Stations (36 Major Pan-India Railway Junctions)
INSERT INTO `stations` (`station_code`, `station_name`, `city`, `state`) VALUES
('NDLS', 'New Delhi Railway Station', 'New Delhi', 'Delhi'),
('CNB', 'Kanpur Central', 'Kanpur', 'Uttar Pradesh'),
('PRYJ', 'Prayagraj Junction', 'Prayagraj', 'Uttar Pradesh'),
('BSB', 'Varanasi Junction', 'Varanasi', 'Uttar Pradesh'),
('HWH', 'Howrah Junction', 'Kolkata', 'West Bengal'),
('MMCT', 'Mumbai Central', 'Mumbai', 'Maharashtra'),
('PUNE', 'Pune Junction', 'Pune', 'Maharashtra'),
('ADI', 'Ahmedabad Junction', 'Ahmedabad', 'Gujarat'),
('SBC', 'KSR Bengaluru City', 'Bengaluru', 'Karnataka'),
('MAS', 'MGR Chennai Central', 'Chennai', 'Tamil Nadu'),
('GKP', 'Gorakhpur Junction', 'Gorakhpur', 'Uttar Pradesh'),
('PNBE', 'Patna Junction', 'Patna', 'Bihar'),
('LKO', 'Lucknow Charbagh NR', 'Lucknow', 'Uttar Pradesh'),
('AGC', 'Agra Cantt', 'Agra', 'Uttar Pradesh'),
('JP', 'Jaipur Junction', 'Jaipur', 'Rajasthan'),
('CDG', 'Chandigarh Junction', 'Chandigarh', 'Chandigarh'),
('JAT', 'Jammu Tawi', 'Jammu', 'Jammu & Kashmir'),
('ASR', 'Amritsar Junction', 'Amritsar', 'Punjab'),
('DDN', 'Dehradun Terminal', 'Dehradun', 'Uttarakhand'),
('VGLJ', 'Virangana Lakshmibai Jhansi', 'Jhansi', 'Uttar Pradesh'),
('SDAH', 'Sealdah Terminal', 'Kolkata', 'West Bengal'),
('RNC', 'Ranchi Junction', 'Ranchi', 'Jharkhand'),
('BBS', 'Bhubaneswar Railway Station', 'Bhubaneswar', 'Odisha'),
('GHY', 'Guwahati Junction', 'Guwahati', 'Assam'),
('PURI', 'Puri Railway Station', 'Puri', 'Odisha'),
('TATA', 'Tatanagar Junction', 'Jamshedpur', 'Jharkhand'),
('CSMT', 'Chhatrapati Shivaji Maharaj Terminus', 'Mumbai', 'Maharashtra'),
('ST', 'Surat Railway Station', 'Surat', 'Gujarat'),
('BRC', 'Vadodara Junction', 'Vadodara', 'Gujarat'),
('NGP', 'Nagpur Junction', 'Nagpur', 'Maharashtra'),
('BPL', 'Bhopal Junction', 'Bhopal', 'Madhya Pradesh'),
('INDB', 'Indore Junction', 'Indore', 'Madhya Pradesh'),
('SC', 'Secunderabad Junction', 'Hyderabad', 'Telangana'),
('BZA', 'Vijayawada Junction', 'Vijayawada', 'Andhra Pradesh'),
('ERS', 'Ernakulam Junction', 'Kochi', 'Kerala'),
('TVC', 'Thiruvananthapuram Central', 'Thiruvananthapuram', 'Kerala');

-- Intermediate Route Stops Table
CREATE TABLE `train_routes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `train_id` INT NOT NULL,
  `station_id` INT NOT NULL,
  `stop_order` INT NOT NULL,
  `arrival_time` TIME DEFAULT NULL,
  `departure_time` TIME DEFAULT NULL,
  `day_number` INT DEFAULT 1,
  `distance_km` INT DEFAULT 0,
  `platform_number` VARCHAR(5) DEFAULT '1',
  FOREIGN KEY (`train_id`) REFERENCES `trains`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`station_id`) REFERENCES `stations`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Trains (Bidirectional Major Indian Railway Network)
-- Stations IDs: 1:NDLS, 2:CNB, 3:PRYJ, 4:BSB, 5:HWH, 6:MMCT, 7:PUNE, 8:ADI, 9:SBC, 10:MAS, 11:GKP, 12:PNBE
INSERT INTO `trains` (`train_number`, `train_name`, `category`, `source_station_id`, `dest_station_id`, `departure_time`, `arrival_time`, `total_seats_sleeper`, `total_seats_3ac`, `total_seats_2ac`, `total_seats_1ac`, `fare_sleeper`, `fare_3ac`, `fare_2ac`, `fare_1ac`) VALUES
('12301', 'Howrah Rajdhani Express', 'Rajdhani', 1, 5, '16:55:00', '09:55:00', 0, 180, 80, 36, 0.00, 1950.00, 2750.00, 4200.00),
('12302', 'New Delhi Rajdhani Express', 'Rajdhani', 5, 1, '16:50:00', '10:05:00', 0, 180, 80, 36, 0.00, 1950.00, 2750.00, 4200.00),
('12556', 'Gorakhdham Superfast Express', 'Superfast', 1, 11, '21:25:00', '09:45:00', 250, 120, 60, 24, 425.00, 1120.00, 1610.00, 2680.00),
('12555', 'Gorakhdham Return Superfast', 'Superfast', 11, 1, '16:35:00', '05:25:00', 250, 120, 60, 24, 425.00, 1120.00, 1610.00, 2680.00),
('12952', 'Mumbai Rajdhani Express', 'Rajdhani', 1, 6, '16:55:00', '08:35:00', 0, 210, 96, 40, 0.00, 2150.00, 3100.00, 4850.00),
('12951', 'Mumbai Central - New Delhi Rajdhani', 'Rajdhani', 6, 1, '17:00:00', '08:32:00', 0, 210, 96, 40, 0.00, 2150.00, 3100.00, 4850.00),
('12953', 'August Kranti Tejas Rajdhani', 'Tejas', 6, 1, '17:10:00', '09:43:00', 0, 180, 84, 32, 0.00, 2240.00, 3210.00, 4950.00),
('12954', 'August Kranti Tejas Return', 'Tejas', 1, 6, '17:15:00', '10:05:00', 0, 180, 84, 32, 0.00, 2240.00, 3210.00, 4950.00),
('22436', 'Varanasi Vande Bharat Express', 'Vande Bharat', 1, 4, '06:00:00', '14:00:00', 0, 350, 100, 52, 0.00, 1450.00, 2100.00, 3350.00),
('22435', 'New Delhi Vande Bharat Express', 'Vande Bharat', 4, 1, '15:00:00', '23:00:00', 0, 350, 100, 52, 0.00, 1450.00, 2100.00, 3350.00),
('12424', 'Dibrugarh Rajdhani Express', 'Rajdhani', 1, 12, '16:20:00', '04:15:00', 100, 160, 70, 30, 480.00, 1380.00, 1980.00, 3200.00),
('12423', 'Patna - New Delhi Rajdhani', 'Rajdhani', 12, 1, '21:45:00', '10:30:00', 100, 160, 70, 30, 480.00, 1380.00, 1980.00, 3200.00),
('12626', 'Kerala Superfast Express', 'Superfast', 1, 10, '20:10:00', '04:30:00', 300, 140, 64, 24, 595.00, 1590.00, 2290.00, 3850.00),
('12625', 'Chennai - New Delhi Express', 'Express', 10, 1, '19:30:00', '05:10:00', 300, 140, 64, 24, 595.00, 1590.00, 2290.00, 3850.00),
('12452', 'Shram Shakti Superfast', 'Superfast', 1, 2, '23:55:00', '06:20:00', 220, 110, 50, 20, 310.00, 820.00, 1180.00, 1980.00),
('12451', 'Kanpur - New Delhi Shram Shakti', 'Superfast', 2, 1, '23:55:00', '06:00:00', 220, 110, 50, 20, 310.00, 820.00, 1180.00, 1980.00),
('12418', 'Prayagraj Superfast Express', 'Superfast', 1, 3, '22:10:00', '07:00:00', 240, 120, 60, 24, 385.00, 1020.00, 1480.00, 2450.00),
('12417', 'Prayagraj - New Delhi Express', 'Express', 3, 1, '22:10:00', '07:00:00', 240, 120, 60, 24, 385.00, 1020.00, 1480.00, 2450.00),
('20901', 'Mumbai - Ahmedabad Vande Bharat', 'Vande Bharat', 6, 8, '06:00:00', '11:25:00', 0, 320, 90, 40, 0.00, 1220.00, 1780.00, 2650.00),
('20902', 'Ahmedabad - Mumbai Vande Bharat', 'Vande Bharat', 8, 6, '14:05:00', '19:30:00', 0, 320, 90, 40, 0.00, 1220.00, 1780.00, 2650.00),
('12123', 'Mumbai - Pune Deccan Queen', 'Superfast', 6, 7, '17:10:00', '20:25:00', 180, 120, 48, 0, 145.00, 480.00, 790.00, 0.00),
('12124', 'Pune - Mumbai Deccan Queen', 'Superfast', 7, 6, '07:15:00', '10:25:00', 180, 120, 48, 0, 145.00, 480.00, 790.00, 0.00),
('20607', 'Chennai - Bengaluru Vande Bharat', 'Vande Bharat', 10, 9, '05:50:00', '10:20:00', 0, 300, 80, 36, 0.00, 995.00, 1490.00, 2150.00),
('20608', 'Bengaluru - Chennai Vande Bharat', 'Vande Bharat', 9, 10, '13:00:00', '17:25:00', 0, 300, 80, 36, 0.00, 995.00, 1490.00, 2150.00),
('12628', 'Karnataka Superfast Express', 'Superfast', 1, 9, '20:20:00', '12:00:00', 260, 140, 64, 24, 790.00, 2050.00, 2950.00, 4850.00),
('12627', 'Bengaluru - New Delhi Karnataka', 'Superfast', 9, 1, '19:20:00', '09:00:00', 260, 140, 64, 24, 790.00, 2050.00, 2950.00, 4850.00);

-- Seed Coupons
INSERT INTO `coupons` (`code`, `discount_percent`, `max_discount`, `valid_until`, `status`) VALUES
('RAIL10', 10, 200.00, '2027-12-31', 'active'),
('FESTIVE20', 20, 500.00, '2027-12-31', 'active'),
('ANKITVIP', 25, 1000.00, '2027-12-31', 'active');

-- Support Tickets Table (RailMadad Customer Grievance)
CREATE TABLE `support_tickets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ticket_ref` VARCHAR(20) NOT NULL UNIQUE,
  `user_id` INT DEFAULT NULL,
  `pnr_number` VARCHAR(10) DEFAULT NULL,
  `category` ENUM('MEDICAL_EMERGENCY', 'TICKET_REFUND', 'COACH_CLEANLINESS', 'TRAIN_DELAY', 'FOOD_CATERING', 'SECURITY', 'OTHER') NOT NULL,
  `passenger_name` VARCHAR(100) NOT NULL,
  `passenger_phone` VARCHAR(15) NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `description` TEXT NOT NULL,
  `status` ENUM('OPEN', 'IN_PROGRESS', 'RESOLVED', 'CLOSED') DEFAULT 'OPEN',
  `admin_reply` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Sample Support Tickets
INSERT INTO `support_tickets` (`ticket_ref`, `user_id`, `pnr_number`, `category`, `passenger_name`, `passenger_phone`, `subject`, `description`, `status`, `admin_reply`) VALUES
('RM-89210', 1, '2458910482', 'COACH_CLEANLINESS', 'Ankit Sharma', '9876543210', 'Coach B1 Cleanliness Request', 'Requesting coach floor cleaning and fresh bedroll in coach B1 berth 24.', 'RESOLVED', 'Onboard Housekeeping Staff (OBHS) attended at CNB station and resolved.'),
('RM-93041', 1, '2117849201', 'TICKET_REFUND', 'Rahul Verma', '9871122334', 'Refund Status for Cancelled Ticket', 'Cancelled ticket on 26th Nov, inquiry regarding UPI instant refund credit.', 'IN_PROGRESS', 'Your refund of ₹780 has been processed via UPI Gateway, reference TXN987213.');
