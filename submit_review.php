<?php
session_start();
require_once 'includes/db_connect.php';

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get and sanitize form data
    $food_id = isset($_POST['food_id']) ? intval($_POST['food_id']) : 0;
    $reviewer_name = sanitizeInput($_POST['reviewer_name'] ?? '');
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 5;
    $comment = sanitizeInput($_POST['comment'] ?? '');
    
    // Basic validation
    if ($food_id <= 0) {
        $_SESSION['message'] = "Invalid food item";
        $_SESSION['message_type'] = "danger";
        header("Location: index.php");
        exit;
    }
    
    if (empty($reviewer_name) || empty($comment)) {
        $_SESSION['message'] = "Please fill in all required fields";
        $_SESSION['message_type'] = "danger";
        header("Location: single-food.php?id=" . $food_id);
        exit;
    }
    
    // Rating should be between 1 and 5
    $rating = max(1, min(5, $rating));
    
    try {
        // Insert the review
        $stmt = $pdo->prepare("
            INSERT INTO food_reviews (food_id, reviewer_name, rating, comment)
            VALUES (?, ?, ?, ?)
        ");
        
        $result = $stmt->execute([$food_id, $reviewer_name, $rating, $comment]);
        
        if ($result) {
            $_SESSION['message'] = "Thank you for your review!";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "Failed to submit your review. Please try again.";
            $_SESSION['message_type'] = "danger";
        }
    } catch (PDOException $e) {
        $_SESSION['message'] = "An error occurred: " . $e->getMessage();
        $_SESSION['message_type'] = "danger";
    }
    
    // Redirect back to the food item page
    header("Location: single-food.php?id=" . $food_id);
    exit;
} else {
    // If not a POST request, redirect to home
    header("Location: index.php");
    exit;
}
?>