<?php
// Начинаем сессию, если она еще не начата
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Проверяем, не объявлены ли уже функции
if (!function_exists('isLoggedIn')) {
    /**
     * Проверяет, авторизован ли пользователь
     */
    function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
}

if (!function_exists('isAdmin')) {
    /**
     * Проверяет, является ли пользователь администратором
     */
    function isAdmin() {
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
    }
}

if (!function_exists('getUserEmail')) {
    /**
     * Получает email пользователя
     */
    function getUserEmail() {
        return $_SESSION['user_email'] ?? null;
    }
}

if (!function_exists('getUserId')) {
    /**
     * Получает ID пользователя
     */
    function getUserId() {
        return $_SESSION['user_id'] ?? null;
    }
}

if (!function_exists('getUserRole')) {
    /**
     * Получает роль пользователя
     */
    function getUserRole() {
        return $_SESSION['user_role'] ?? null;
    }
}
?>