<?php
require_once 'includes/db_connect.php';
session_start();

// Initialize cart if it doesn't exist
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Process add to cart request
if (isset($_GET['add']) && isset($_GET['quantity'])) {
    $foodId = (int)$_GET['add'];
    $quantity = (int)$_GET['quantity'];
    
    // Validate quantity
    if ($quantity < 1) {
        $quantity = 1;
    } elseif ($quantity > 10) {
        $quantity = 10;
    }
    
    // Validate that the food item exists
    $stmt = $pdo->prepare("SELECT id FROM foods WHERE id = ?");
    $stmt->execute([$foodId]);
    $food = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($food) {
        // Add or update cart item
        if (isset($_SESSION['cart'][$foodId])) {
            $_SESSION['cart'][$foodId] += $quantity;
            // Cap at 10 items
            if ($_SESSION['cart'][$foodId] > 10) {
                $_SESSION['cart'][$foodId] = 10;
            }
        } else {
            $_SESSION['cart'][$foodId] = $quantity;
        }
        
        // Set success message
        $_SESSION['message'] = 'Item added to cart successfully!';
        $_SESSION['message_type'] = 'success';
    } else {
        // Set error message
        $_SESSION['message'] = 'Food item not found!';
        $_SESSION['message_type'] = 'danger';
    }
}

// Redirect back to referring page or menu
$redirect = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'menu.php';
header("Location: $redirect");
exit; 