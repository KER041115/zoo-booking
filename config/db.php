<?php
/**
 * Database Configuration
 * Compatible with PHP 5.6+
 */

// Error reporting (development environment)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'zoo_booking';

// Connect to database
$conn = mysqli_connect($host, $user, $pass, $db);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, "utf8mb4");

// ========== FIX: Session settings MUST be BEFORE session_start() ==========

// Session security settings - Set BEFORE session starts
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);

// Session timeout settings
ini_set('session.gc_maxlifetime', 1800);
ini_set('session.cookie_lifetime', 0);

// Start session (ONLY AFTER all ini settings are set)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Session timeout check (only after session is started)
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > 1800)) {
    session_unset();
    session_destroy();
    session_start();
}
$_SESSION['LAST_ACTIVITY'] = time();

/**
 * Sanitize input data
 */
function sanitize($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return mysqli_real_escape_string($conn, $data);
}

/**
 * Get ticket prices
 */
function getPrices() {
    return array(
        'Malaysian Adult' => 15.00,
        'Malaysian Child' => 8.00,
        'Malaysian Senior' => 10.00,
        'Foreigner Adult' => 25.00,
        'Foreigner Child' => 15.00
    );
}

/**
 * Check if booking can be edited
 */
function canEdit($visit_date) {
    $today = date('Y-m-d');
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    return $visit_date >= $tomorrow;
}

/**
 * Get status badge class
 */
function getStatusClass($status) {
    switch ($status) {
        case 'confirmed':
            return 'bg-success';
        case 'paid':
            return 'bg-info';
        case 'pending':
            return 'bg-warning';
        default:
            return 'bg-secondary';
    }
}

/**
 * Get status text
 */
function getStatusText($status) {
    switch ($status) {
        case 'confirmed':
            return 'Confirmed';
        case 'paid':
            return 'Paid';
        case 'pending':
            return 'Pending';
        default:
            return ucfirst($status);
    }
}

/**
 * Generate CSRF Token (PHP 5.6 compatible)
 */
function generateCsrfToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = md5(uniqid(rand(), true));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF Token
 */
function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && $_SESSION['csrf_token'] === $token;
}
?>