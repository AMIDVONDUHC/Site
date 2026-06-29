SET FOREIGN_KEY_CHECKS = 0;
DROP DATABASE IF EXISTS `chudoskazka`;
CREATE DATABASE `chudoskazka` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `chudoskazka`;

CREATE TABLE `users` (
    `user_id` INT(11) NOT NULL AUTO_INCREMENT,
    `email` VARCHAR(255) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(255) DEFAULT NULL,
    `role` ENUM('parent','admin') NOT NULL DEFAULT 'parent',
    `status` TINYINT(1) NOT NULL DEFAULT 1,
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
    `format_type` ENUM('pdf','epub','audio') NOT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (`item_id`),
    KEY `order_id` (`order_id`),
    KEY `book_id` (`book_id`),
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
    FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`) ON DELETE RESTRICT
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

-- ТЕСТОВЫЕ ДАННЫЕ

INSERT INTO `users` (`email`, `password_hash`, `full_name`, `role`, `status`) VALUES
('admin@chudoskazka.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Главный администратор', 'admin', 1);

INSERT INTO `users` (`email`, `password_hash`, `full_name`, `role`, `status`) VALUES
('parent@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Анна Петрова', 'parent', 1);

INSERT INTO `parent_settings` (`user_id`, `purchase_confirmation`, `age_mode`)
SELECT `user_id`, 1, 'school' FROM `users` WHERE `email` = 'parent@example.com';

INSERT INTO `child_profiles` (`user_id`, `name`, `age_label`, `time_limit`, `avatar`)
SELECT `user_id`, 'Алиса', '5-7 лет', 45, NULL FROM `users` WHERE `email` = 'parent@example.com'
UNION ALL
SELECT `user_id`, 'Богдан', '8-10 лет', 60, NULL FROM `users` WHERE `email` = 'parent@example.com';

INSERT INTO `books` (`title`, `author`, `age_label`, `genre`, `description`, `cover_image`, `price`, `is_active`) VALUES
('Колобок', 'Народная', '0+', 'Сказка', 'Сказка о колобке, который ушёл от бабушки и дедушки...', NULL, 0.00, 1),
('Репка', 'Народная', '0+', 'Сказка', 'Дед посадил репку, выросла репка большая-пребольшая...', NULL, 0.00, 1),
('Золушка', 'Шарль Перро', '6+', 'Сказка', 'История о девушке, которая потеряла хрустальную туфельку...', NULL, 99.90, 1),
('Три медведя', 'Лев Толстой', '3+', 'Сказка', 'Девочка заблудилась в лесу и нашла домик трёх медведей...', NULL, 49.90, 1);

INSERT INTO `book_formats` (`book_id`, `type`, `file_path`, `price`, `duration`)
SELECT `book_id`, 'pdf', '/uploads/ebooks/kolobok.pdf', 0.00, NULL FROM `books` WHERE `title` = 'Колобок'
UNION ALL
SELECT `book_id`, 'audio', '/uploads/audio/kolobok.mp3', 0.00, 480 FROM `books` WHERE `title` = 'Колобок'
UNION ALL
SELECT `book_id`, 'pdf', '/uploads/ebooks/repka.pdf', 0.00, NULL FROM `books` WHERE `title` = 'Репка'
UNION ALL
SELECT `book_id`, 'audio', '/uploads/audio/repka.mp3', 0.00, 520 FROM `books` WHERE `title` = 'Репка'
UNION ALL
SELECT `book_id`, 'pdf', '/uploads/ebooks/cinderella.pdf', 99.90, NULL FROM `books` WHERE `title` = 'Золушка'
UNION ALL
SELECT `book_id`, 'audio', '/uploads/audio/cinderella.mp3', 99.90, 1250 FROM `books` WHERE `title` = 'Золушка'
UNION ALL
SELECT `book_id`, 'pdf', '/uploads/ebooks/three_bears.pdf', 49.90, NULL FROM `books` WHERE `title` = 'Три медведя'
UNION ALL
SELECT `book_id`, 'audio', '/uploads/audio/three_bears.mp3', 49.90, 380 FROM `books` WHERE `title` = 'Три медведя';

INSERT IGNORE INTO `library_access` (`child_id`, `book_id`, `format_type`)
SELECT c.child_id, b.book_id, 'pdf' FROM `child_profiles` c, `books` b
WHERE c.name IN ('Алиса','Богдан') AND b.title IN ('Колобок','Репка')
UNION ALL
SELECT c.child_id, b.book_id, 'audio' FROM `child_profiles` c, `books` b
WHERE c.name IN ('Алиса','Богдан') AND b.title IN ('Колобок','Репка');

INSERT INTO `orders` (`user_id`, `total_amount`, `status`, `payment_id`)
SELECT `user_id`, 199.80, 'paid', 'PAY_demo001' FROM `users` WHERE `email` = 'parent@example.com';

SET @oid = LAST_INSERT_ID();
INSERT INTO `order_items` (`order_id`, `book_id`, `format_type`, `price`)
SELECT @oid, `book_id`, 'pdf', 99.90 FROM `books` WHERE `title` = 'Золушка'
UNION ALL
SELECT @oid, `book_id`, 'audio', 99.90 FROM `books` WHERE `title` = 'Золушка';

INSERT IGNORE INTO `library_access` (`child_id`, `book_id`, `format_type`)
SELECT c.child_id, b.book_id, 'pdf' FROM `child_profiles` c, `books` b
WHERE c.name IN ('Алиса','Богдан') AND b.title = 'Золушка'
UNION ALL
SELECT c.child_id, b.book_id, 'audio' FROM `child_profiles` c, `books` b
WHERE c.name IN ('Алиса','Богдан') AND b.title = 'Золушка';

INSERT IGNORE INTO `audio_progress` (`child_id`, `book_id`, `seconds_position`)
SELECT c.child_id, b.book_id, 120 FROM `child_profiles` c, `books` b
WHERE c.name = 'Алиса' AND b.title = 'Колобок'
UNION ALL
SELECT c.child_id, b.book_id, 340 FROM `child_profiles` c, `books` b
WHERE c.name = 'Алиса' AND b.title = 'Золушка';

INSERT INTO `admin_logs` (`admin_id`, `action_type`)
SELECT `user_id`, 'Добавлена книга "Три медведя"' FROM `users` WHERE `email` = 'admin@chudoskazka.com';

SET FOREIGN_KEY_CHECKS = 1;
