<?php
// Make sure session is started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Strong authentication check for admin access
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    // For backwards compatibility, also check is_admin
    if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
        // Log the unauthorized access attempt
        error_log("Unauthorized access attempt to admin area from IP: " . $_SERVER['REMOTE_ADDR'] . " to page: " . $_SERVER['PHP_SELF']);
        
        // Get the relative path to admin.php based on the current file location
        $redirect = dirname($_SERVER['PHP_SELF']);
        $redirect = substr($redirect, 0, strrpos($redirect, '/')) . '/admin.php';
        
        // Redirect to login page with error message
        $_SESSION['auth_error'] = "Please log in with admin credentials to access this area";
        header('Location: ' . $redirect);
        exit();
    }
}
?> 