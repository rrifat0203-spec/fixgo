-- Database SQL Dump for MySQL Compatibility
-- Application Name: Fix & Go (Home Cleaning Service)

CREATE DATABASE IF NOT EXISTS `fix_and_go`;
USE `fix_and_go`;

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) UNIQUE NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'customer', 'cleaner') NOT NULL,
  `api_key` VARCHAR(255) UNIQUE NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `services`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `services` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `duration` VARCHAR(50) NOT NULL,
  `image_url` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `bookings`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT NOT NULL,
  `service_id` INT NOT NULL,
  `booking_date` DATE NOT NULL,
  `booking_time` TIME NOT NULL,
  `address` TEXT NOT NULL,
  `notes` TEXT NULL,
  `status` ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
  `total_price` DECIMAL(10,2) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`customer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`service_id`) REFERENCES `services`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Seeding Initial Data
-- --------------------------------------------------------
-- Default passwords:
-- admin@fixandgo.com -> admin123
-- cleaner1@fixandgo.com -> cleaner123
-- customer@fixandgo.com -> customer123
INSERT INTO `users` (`name`, `email`, `password`, `role`, `api_key`) VALUES
('Administrator Fix & Go', 'admin@fixandgo.com', '$2y$10$tZ8k0KqUe5n5Hq52g22g/.N0kGomgX.k3Z7vWj8wQ2t5aO7L47e1G', 'admin', NULL),
('Siti Cleaning Specialist', 'cleaner1@fixandgo.com', '$2y$10$w09Z/lU28271sV.g22g/.O1kGomgX.k3Z7vWj8wQ2t5aO7L47e1G', 'cleaner', NULL),
('Budi Customer', 'customer@fixandgo.com', '$2y$10$U2782/lU28271sV.g22g/.P2kGomgX.k3Z7vWj8wQ2t5aO7L47e1G', 'customer', 'cust_api_key_budi123');

INSERT INTO `services` (`name`, `description`, `price`, `duration`, `image_url`) VALUES
('Regular Cleaning', 'Pembersihan standar untuk kamar tidur, ruang tamu, dapur, dan kamar mandi. Menyapu, mengepel, dan merapikan ruangan.', 100000.00, '2 Hours', 'https://images.unsplash.com/photo-1581578731548-c64695cc6952?q=80&w=300&auto=format&fit=crop'),
('Deep Cleaning', 'Pembersihan menyeluruh termasuk area yang sulit dijangkau, pembersihan noda membandel, debu tebal, dan desinfektan.', 250000.00, '4 Hours', 'https://images.unsplash.com/photo-1527515637462-cff94eecc1ac?q=80&w=300&auto=format&fit=crop'),
('Kitchen Deep Clean', 'Fokus membersihkan noda minyak, kompor, kitchen set, kulkas bagian luar, bak cuci piring, dan lantai dapur.', 150000.00, '3 Hours', 'https://images.unsplash.com/photo-1556911220-e15b29be8c8f?q=80&w=300&auto=format&fit=crop'),
('Sofa & Bed Vacuuming', 'Vacuum tungau dan pembersihan debu untuk kasur, sofa, gorden, dan karpet menggunakan mesin khusus vacuum hydro.', 200000.00, '3 Hours', 'https://images.unsplash.com/photo-1540518614846-7eded433c457?q=80&w=300&auto=format&fit=crop');
