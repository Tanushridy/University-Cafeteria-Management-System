<?php
session_start();

// If user is already logged in as admin, redirect to dashboard
if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1) {
    header('Location: dashboard.php');
    exit();
}

// Otherwise, redirect to admin login page
header('Location: admin.php');
exit();
?>