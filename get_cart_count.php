<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Get cart count
$cartCount = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

// Return as JSON
header('Content-Type: application/json');
echo json_encode(['count' => $cartCount]);
exit; 