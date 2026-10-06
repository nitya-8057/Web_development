-- =========================================================
-- Database Name: complaint_db
-- Online Complaint Management System (Student Mini Project)
-- =========================================================

CREATE DATABASE IF NOT EXISTS `complaint_db`;
USE `complaint_db`;

-- 1. Users Table (Stores user and admin login info)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `phone` VARCHAR(20) NOT NULL,
    `password` VARCHAR(100) NOT NULL,
    `role` VARCHAR(20) DEFAULT 'user'
);

-- 2. Complaints Table (Stores complaints lodged by users)
CREATE TABLE IF NOT EXISTS `complaints` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `user_name` VARCHAR(100) NOT NULL,
    `category` VARCHAR(100) NOT NULL,
    `subject` VARCHAR(200) NOT NULL,
    `details` TEXT NOT NULL,
    `status` VARCHAR(50) DEFAULT 'Pending',
    `admin_remark` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sample Initial Data for Testing
INSERT INTO `users` (`name`, `email`, `phone`, `password`, `role`) VALUES 
('Admin', 'admin@gmail.com', '9876543210', 'admin123', 'admin'),
('Rahul Sharma', 'rahul@gmail.com', '9876543211', '123456', 'user');

INSERT INTO `complaints` (`user_id`, `user_name`, `category`, `subject`, `details`, `status`, `admin_remark`) VALUES
(2, 'Rahul Sharma', 'Internet / Wi-Fi', 'Wi-Fi not working in library', 'The Wi-Fi in the 2nd floor library is disconnected since yesterday.', 'In Progress', 'Technician is checking router.'),
(2, 'Rahul Sharma', 'Electricity & Power', 'Fan not working in Room 102', 'Ceiling fan is making loud noise and stopping.', 'Resolved', 'Replaced capacitor and serviced.');
