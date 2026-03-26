-- ============================================
-- ELECTRICITY BILLING SYSTEM - DATABASE DUMP
-- ============================================
-- NOTE: This database contains ONLY dummy/sample data for testing purposes.
-- All personal information, credentials, and sensitive data have been sanitized.
-- This file is safe for public distribution and GitHub uploads.
-- No real customer data, emails, or personal identifiers are included.
-- ============================================

CREATE DATABASE IF NOT EXISTS `electricity_billing_demo`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `electricity_billing_demo`;

-- ----------------------
-- TABLE: admin
-- ----------------------
CREATE TABLE IF NOT EXISTS `admin` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default admin: username = admin, password = admin123
INSERT INTO `admin` (`username`, `password`) VALUES
('admin', '$2y$10$MzyDjP26ED4dTy0oaxUGl.KAGH3Tl2wIB.JrZWaJHFU2iwCaaqOGG');

-- ----------------------
-- TABLE: customers
-- ----------------------
CREATE TABLE IF NOT EXISTS `customers` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `meter_number` VARCHAR(50) NOT NULL UNIQUE,
  `address` TEXT NOT NULL,
  `mobile` VARCHAR(15) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `connection_type` ENUM('Domestic','Commercial','Industrial','Agricultural') NOT NULL DEFAULT 'Domestic',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample customers (sanitized dummy data)
INSERT INTO `customers` (`name`, `meter_number`, `address`, `mobile`, `email`, `connection_type`) VALUES
('Customer One', 'MTR-001', '123 Example Street, Cityville', '0000000001', 'customer1@example.com', 'Domestic'),
('Customer Two', 'MTR-002', '456 Example Avenue, Townsville', '0000000002', 'customer2@example.com', 'Domestic'),
('Business One', 'MTR-003', '789 Example Road, Urbania', '0000000003', 'business1@example.com', 'Commercial');

-- ----------------------
-- TABLE: meter_readings
-- ----------------------
CREATE TABLE IF NOT EXISTS `meter_readings` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT(11) UNSIGNED NOT NULL,
  `previous_reading` INT(11) UNSIGNED NOT NULL DEFAULT 0,
  `current_reading` INT(11) UNSIGNED NOT NULL,
  `units` INT(11) UNSIGNED NOT NULL,
  `reading_date` DATE NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample meter readings (dummy data for testing)
INSERT INTO `meter_readings` (`customer_id`, `previous_reading`, `current_reading`, `units`, `reading_date`) VALUES
(1, 0, 120, 120, '2026-03-01'),
(2, 0, 85, 85, '2026-03-01'),
(3, 0, 250, 250, '2026-03-01');

-- ----------------------
-- TABLE: bills
-- ----------------------
CREATE TABLE IF NOT EXISTS `bills` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `bill_number` VARCHAR(30) NOT NULL UNIQUE,
  `customer_id` INT(11) UNSIGNED NOT NULL,
  `reading_id` INT(11) UNSIGNED NOT NULL,
  `energy_charge` DECIMAL(10,2) NOT NULL,
  `fixed_charge` DECIMAL(10,2) NOT NULL DEFAULT 150.00,
  `gst` DECIMAL(10,2) NOT NULL,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `bill_date` DATE NOT NULL,
  `email_sent` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`reading_id`) REFERENCES `meter_readings`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample bills (dummy data for testing)
-- Bill calculations based on slab rates: 0-100: ₹3, 101-300: ₹5, 301+: ₹7, Fixed: ₹150, GST: 5%
INSERT INTO `bills` (`bill_number`, `customer_id`, `reading_id`, `energy_charge`, `fixed_charge`, `gst`, `total_amount`, `bill_date`, `email_sent`) VALUES
('BILL-2603-TEST1', 1, 1, 360.00, 150.00, 25.50, 535.50, '2026-03-01', 0),
('BILL-2603-TEST2', 2, 2, 255.00, 150.00, 20.25, 425.25, '2026-03-01', 0),
('BILL-2603-TEST3', 3, 3, 1000.00, 150.00, 57.50, 1207.50, '2026-03-01', 0);
