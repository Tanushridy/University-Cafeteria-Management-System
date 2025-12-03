<?php
/**
 * Database Connection Setup
 * Using standard XAMPP/WAMP credentials.
 * Note: Update these credentials if deploying to a live server.
 */

$servername = "localhost";
$username = "root"; // Default local username
$password = "";     // Default local password
$dbname = "mylittlecafe";

// 1. Create connection with MySQLi (Legacy support)
$conn = mysqli_connect($servername, $username, $password, $dbname);

if (!$conn) {
    die("MySQLi Connection failed: " . mysqli_connect_error());
}

// 2. Create connection with PDO (Modern support)
// Used for prepared statements and secure transactions
try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("PDO Connection failed: " . $e->getMessage());
}

/* -----------------------------------------------------
   HELPER FUNCTIONS
   ----------------------------------------------------- */

// Safely get GET parameters
if (!function_exists('getParam')) {
    function getParam($param, $default = null) {
        return isset($_GET[$param]) ? $_GET[$param] : $default;
    }
}

// Safely get POST parameters
if (!function_exists('postParam')) {
    function postParam($param, $default = null) {
        return isset($_POST[$param]) ? $_POST[$param] : $default;
    }
}

// Basic Input Sanitization
if (!function_exists('sanitizeInput')) {
    function sanitizeInput($input) {
        return htmlspecialchars(strip_tags(trim($input)));
    }
}
?>