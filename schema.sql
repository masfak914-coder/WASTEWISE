-- WasteWise Smart Waste Management System Database Schema
-- Database Name: wastewise_db

CREATE DATABASE IF NOT EXISTS `wastewise_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `wastewise_db`;

-- 1. Table: users
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `role` VARCHAR(50) NOT NULL DEFAULT 'Collector', -- 'Admin', 'Collector'
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Table: bins
CREATE TABLE IF NOT EXISTS `bins` (
  `bin_id` INT AUTO_INCREMENT PRIMARY KEY,
  `bin_name` VARCHAR(100) NOT NULL,
  `location` VARCHAR(255) NOT NULL,
  `capacity_cm` INT NOT NULL DEFAULT 100, -- Maximum distance measured by sensor when empty
  `status` VARCHAR(50) NOT NULL DEFAULT 'Active', -- 'Active', 'Maintenance', 'Inactive'
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Table: sensor_readings
CREATE TABLE IF NOT EXISTS `sensor_readings` (
  `reading_id` INT AUTO_INCREMENT PRIMARY KEY,
  `bin_id` INT NOT NULL,
  `fill_level` INT NOT NULL, -- Calculated fill level in percentage (0 to 100)
  `fill_cm` INT NOT NULL, -- Distance in cm measured by the ultrasonic sensor
  `gas_ppm` INT NOT NULL, -- MQ135 PPM reading
  `temperature` DECIMAL(5,2) NOT NULL, -- DHT11 Temp in °C
  `humidity` DECIMAL(5,2) NOT NULL, -- DHT11 Humidity in %
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_readings_bin` FOREIGN KEY (`bin_id`) REFERENCES `bins` (`bin_id`) ON DELETE CASCADE,
  INDEX `idx_readings_bin` (`bin_id`, `created_at` DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Table: alerts
CREATE TABLE IF NOT EXISTS `alerts` (
  `alert_id` INT AUTO_INCREMENT PRIMARY KEY,
  `bin_id` INT NOT NULL,
  `alert_type` VARCHAR(50) NOT NULL, -- 'FULL_BIN', 'GAS_ALERT'
  `message` TEXT NOT NULL,
  `is_resolved` TINYINT(1) DEFAULT 0,
  `resolved_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_alerts_bin` FOREIGN KEY (`bin_id`) REFERENCES `bins` (`bin_id`) ON DELETE CASCADE,
  INDEX `idx_alerts_bin` (`bin_id`, `is_resolved`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Table: complaints
CREATE TABLE IF NOT EXISTS `complaints` (
  `complaint_id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `location` VARCHAR(255) NOT NULL,
  `description` TEXT NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'Pending', -- 'Pending', 'In Progress', 'Resolved'
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Table: collection_schedule
CREATE TABLE IF NOT EXISTS `collection_schedule` (
  `schedule_id` INT AUTO_INCREMENT PRIMARY KEY,
  `bin_id` INT NOT NULL,
  `scheduled_time` DATETIME NOT NULL,
  `collector_name` VARCHAR(100) NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'Scheduled', -- 'Scheduled', 'Completed', 'Cancelled'
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_schedule_bin` FOREIGN KEY (`bin_id`) REFERENCES `bins` (`bin_id`) ON DELETE CASCADE,
  INDEX `idx_schedule_time` (`scheduled_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
