<?php
/**
 * db.php – Подключение к базе данных
 * Создаёт объект PDO для работы с MySQL
 */

// Подключаем конфигурацию (чтобы получить параметры БД)
require_once __DIR__ . '/config.php';

try {
    // Создаём PDO-подключение
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    // Если ошибка подключения – показываем сообщение (в режиме отладки)
    if (defined('DEBUG_MODE') && DEBUG_MODE) {
        die("Ошибка подключения к базе данных:<br>" . $e->getMessage() .
            "<br>Проверьте параметры в config.php (хост, имя БД, логин, пароль).");
    } else {
        die("Извините, сайт временно недоступен. Попробуйте позже.");
    }
}

// Теперь переменная $pdo доступна во всех файлах, которые подключают db.php