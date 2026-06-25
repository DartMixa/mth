<?php
// logout.php - Выход из системы

require_once 'auth.php';

logout();

// Перенаправляем на главную
header('Location: index.php?message=Вы вышли из системы');
exit;
?>