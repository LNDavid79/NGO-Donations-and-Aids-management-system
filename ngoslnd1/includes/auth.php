<?php
// Start session only once
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!function_exists('isLoggedIn')) {
    function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
}

// Redirect if not logged in
if (!function_exists('requireLogin')) {
    function requireLogin() {
        if (!isLoggedIn()) {
            $_SESSION['login_redirect'] = $_SERVER['REQUEST_URI'];
            header("Location: login.php");
            exit();
        }
    }
}

// Check admin access
if (!function_exists('checkAdminAccess')) {
    function checkAdminAccess() {
        requireLogin();
        if ($_SESSION['role'] !== 'admin') {
            header("HTTP/1.1 403 Forbidden");
            die("Access denied. Admin privileges required.");
        }
    }
}

// CSRF Protection
if (!function_exists('generateCsrfToken')) {
    function generateCsrfToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('verifyCsrfToken')) {
    function verifyCsrfToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}

// Password strength validation
if (!function_exists('validatePassword')) {
    function validatePassword($password) {
        if (strlen($password) < 8) {
            return "Password must be at least 8 characters";
        }
        if (!preg_match('/[A-Z]/', $password)) {
            return "Password must contain at least one uppercase letter";
        }
        if (!preg_match('/[0-9]/', $password)) {
            return "Password must contain at least one number";
        }
        return true;
    }
}

// Logout function
if (!function_exists('logout')) {
    function logout() {
        $_SESSION = array();
        session_destroy();
        header("Location: login.php");
        exit();
    }
}
