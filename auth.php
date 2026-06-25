<?php
// auth.php - Функции аутентификации

require_once 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    return getUserById($_SESSION['user_id']);
}

function isTeacher() {
    $user = getCurrentUser();
    return $user && $user['role'] === 'teacher';
}

function isStudent() {
    $user = getCurrentUser();
    return $user && $user['role'] === 'student';
}

function requireTeacher() {
    if (!isLoggedIn() || !isTeacher()) {
        header('Location: login.php?error=Доступ только для учителей');
        exit;
    }
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php?error=Пожалуйста, войдите в систему');
        exit;
    }
}

function logout() {
    $_SESSION = [];
    session_destroy();
}
?>