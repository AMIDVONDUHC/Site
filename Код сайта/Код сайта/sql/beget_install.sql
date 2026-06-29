SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `verification_codes`;
DROP TABLE IF EXISTS `admin_logs`;
DROP TABLE IF EXISTS `refund_logs`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `audio_progress`;
DROP TABLE IF EXISTS `reading_progress`;
DROP TABLE IF EXISTS `library_access`;
DROP TABLE IF EXISTS `book_formats`;
DROP TABLE IF EXISTS `books`;
DROP TABLE IF EXISTS `child_profiles`;
DROP TABLE IF EXISTS `parent_settings`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `book_history`;

CREATE TABLE `users` (
    `user_id` INT(11) NOT NULL AUTO_INCREMENT,
    `email` VARCHAR(255) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(255) DEFAULT NULL,
    `role` ENUM('parent','admin') NOT NULL DEFAULT 'parent',
    `status` TINYINT(1) NOT NULL DEFAULT 1,
    `email_verified` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`),
    UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `parent_settings` (
    `setting_id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `purchase_confirmation` TINYINT(1) NOT NULL DEFAULT 1,
    `age_mode` ENUM('preschool','school','teen') DEFAULT 'school',
    `secret_word` VARCHAR(100) DEFAULT 'skazka',
    PRIMARY KEY (`setting_id`),
    UNIQUE KEY `user_id` (`user_id`),
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `child_profiles` (
    `child_id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `age_label` VARCHAR(50) DEFAULT NULL,
    `time_limit` INT(11) NOT NULL DEFAULT 60,
    `avatar` VARCHAR(255) DEFAULT NULL,
    `is_blocked` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`child_id`),
    KEY `user_id` (`user_id`),
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `books` (
    `book_id` INT(11) NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(255) NOT NULL,
    `author` VARCHAR(255) DEFAULT NULL,
    `age_label` VARCHAR(50) DEFAULT NULL,
    `genre` VARCHAR(100) DEFAULT NULL,
    `description` TEXT,
    `full_content` LONGTEXT,
    `demo_text` TEXT,
    `cover_image` VARCHAR(255) DEFAULT NULL,
    `file_path` VARCHAR(255) DEFAULT NULL,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`book_id`),
    KEY `is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `book_formats` (
    `format_id` INT(11) NOT NULL AUTO_INCREMENT,
    `book_id` INT(11) NOT NULL,
    `type` ENUM('pdf','epub','audio') NOT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `duration` INT(11) DEFAULT NULL,
    PRIMARY KEY (`format_id`),
    KEY `book_id` (`book_id`),
    FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `library_access` (
    `access_id` INT(11) NOT NULL AUTO_INCREMENT,
    `child_id` INT(11) NOT NULL,
    `book_id` INT(11) NOT NULL,
    `format_type` ENUM('pdf','epub','audio') NOT NULL,
    `granted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`access_id`),
    UNIQUE KEY `child_book_format` (`child_id`,`book_id`,`format_type`),
    KEY `child_id` (`child_id`),
    KEY `book_id` (`book_id`),
    FOREIGN KEY (`child_id`) REFERENCES `child_profiles` (`child_id`) ON DELETE CASCADE,
    FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `audio_progress` (
    `progress_id` INT(11) NOT NULL AUTO_INCREMENT,
    `child_id` INT(11) NOT NULL,
    `book_id` INT(11) NOT NULL,
    `seconds_position` INT(11) NOT NULL DEFAULT 0,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`progress_id`),
    UNIQUE KEY `child_book_unique` (`child_id`,`book_id`),
    KEY `child_id` (`child_id`),
    KEY `book_id` (`book_id`),
    FOREIGN KEY (`child_id`) REFERENCES `child_profiles` (`child_id`) ON DELETE CASCADE,
    FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reading_progress` (
    `progress_id` INT(11) NOT NULL AUTO_INCREMENT,
    `child_id` INT(11) NOT NULL,
    `book_id` INT(11) NOT NULL,
    `scroll_position` INT(11) NOT NULL DEFAULT 0,
    `font_size` INT(11) NOT NULL DEFAULT 20,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`progress_id`),
    UNIQUE KEY `child_book_unique` (`child_id`,`book_id`),
    KEY `child_id` (`child_id`),
    KEY `book_id` (`book_id`),
    FOREIGN KEY (`child_id`) REFERENCES `child_profiles` (`child_id`) ON DELETE CASCADE,
    FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `orders` (
    `order_id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `status` ENUM('pending','paid','completed','cancelled','refunded') NOT NULL DEFAULT 'pending',
    `payment_id` VARCHAR(100) DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`order_id`),
    KEY `user_id` (`user_id`),
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_items` (
    `item_id` INT(11) NOT NULL AUTO_INCREMENT,
    `order_id` INT(11) NOT NULL,
    `book_id` INT(11) NOT NULL,
    `format_type` ENUM('pdf','epub','audio','subscription') NOT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (`item_id`),
    KEY `order_id` (`order_id`),
    KEY `book_id` (`book_id`),
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
    FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `subscriptions` (
    `subscription_id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `plan` ENUM('trial','monthly','halfyear','yearly') NOT NULL DEFAULT 'trial',
    `status` ENUM('active','expired','cancelled') NOT NULL DEFAULT 'active',
    `starts_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `expires_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`subscription_id`),
    KEY `user_id` (`user_id`),
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `refund_logs` (
    `refund_id` INT(11) NOT NULL AUTO_INCREMENT,
    `order_id` INT(11) NOT NULL,
    `reason` TEXT,
    `status` ENUM('requested','approved','rejected') NOT NULL DEFAULT 'requested',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`refund_id`),
    KEY `order_id` (`order_id`),
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `admin_logs` (
    `log_id` INT(11) NOT NULL AUTO_INCREMENT,
    `admin_id` INT(11) NOT NULL,
    `action_type` VARCHAR(255) NOT NULL,
    `details` TEXT,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`log_id`),
    KEY `admin_id` (`admin_id`),
    FOREIGN KEY (`admin_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `verification_codes` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `code` VARCHAR(6) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `verified` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `user_id` (`user_id`),
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `book_history` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `child_id` INT(11) NOT NULL,
    `book_id` INT(11) NOT NULL,
    `action` ENUM('added','removed') NOT NULL DEFAULT 'added',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `user_id` (`user_id`),
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
    FOREIGN KEY (`child_id`) REFERENCES `child_profiles` (`child_id`) ON DELETE CASCADE,
    FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO `users` (`email`, `password_hash`, `full_name`, `role`, `status`) VALUES
('admin@chudoskazka.com', '$2y$10$ZApshyyoht83Eexfp3jU6efxjHPuPy0H0Y7y2npE3zbD3E2aUpCwO', 'Admin', 'admin', 1);
