<?php
// config.php - Конфигурация сайта

// Настройки сайта
define('SITE_NAME', 'Интерактивный учебник по матанализу');
define('SITE_URL', 'http://localhost:8000/'); // Поменяйте под свой порт

// Режим работы: 'database' - с БД
define('DATA_SOURCE', 'database');

// Настройки БД
define('DB_HOST', 'localhost');
define('DB_NAME', 'math_textbook');
define('DB_USER', 'root');
define('DB_PASS', 'Misha2006!');
define('DB_CHARSET', 'utf8mb4');

// Пути
define('BASE_PATH', __DIR__ . '/');
define('ASSETS_URL', SITE_URL . 'assets/');
?>