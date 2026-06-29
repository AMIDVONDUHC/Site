USE chudoskazka;

CREATE TABLE IF NOT EXISTS `subscriptions` (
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

INSERT INTO `subscriptions` (`user_id`, `plan`, `status`, `starts_at`, `expires_at`)
SELECT `user_id`, 'trial', 'active', NOW(), DATE_ADD(NOW(), INTERVAL 7 DAY)
FROM `users` WHERE `email` = 'parent@example.com';

CREATE TABLE IF NOT EXISTS `bookmarks` (
    `bookmark_id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `book_id` INT(11) NOT NULL,
    `added_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`bookmark_id`),
    UNIQUE KEY `user_book` (`user_id`, `book_id`),
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
    FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
