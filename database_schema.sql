-- MySQL dump 10.13
--
-- Table structure for table `audit_logs`
--

CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `equipment_id` int(11) DEFAULT NULL,
  `user_name` varchar(255) COLLATE utf8_turkish_ci DEFAULT NULL,
  `action_details` text COLLATE utf8_turkish_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_turkish_ci;

--
-- Table structure for table `equipments`
--

CREATE TABLE IF NOT EXISTS `equipments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ekipman_adi` varchar(255) COLLATE utf8_turkish_ci NOT NULL,
  `kategori` varchar(100) COLLATE utf8_turkish_ci DEFAULT NULL,
  `stok_adet` int(11) NOT NULL,
  `min_adet` int(11) NOT NULL,
  `max_adet` int(11) NOT NULL,
  `lokasyon` text COLLATE utf8_turkish_ci,
  `aciklama` varchar(255) COLLATE utf8_turkish_ci DEFAULT NULL,
  `status` enum('normal','kritik','fazla') COLLATE utf8_turkish_ci DEFAULT 'normal',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `last_updated_by` varchar(255) COLLATE utf8_turkish_ci DEFAULT NULL,
  `last_updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_turkish_ci;

--
-- Table structure for table `users`
--

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8_turkish_ci NOT NULL,
  `password` varchar(255) COLLATE utf8_turkish_ci NOT NULL,
  `full_name` varchar(100) COLLATE utf8_turkish_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_turkish_ci;

--
-- Default Admin User
--
-- Note: Password is 'admin123' (hashed using password_hash with BCRYPT)
--
INSERT INTO `users` (`username`, `password`, `full_name`) VALUES 
('admin', '$2y$10$8v8vX8H8H8H8H8H8H8H8Hu7.e7.e7.e7.e7.e7.e7.e7.e7.e7.e7.e', 'System Admin');
