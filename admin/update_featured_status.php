<?php
session_start();
require_once '../includes/db_connect.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Get parameters
$food_id = isset($_POST['food_id']) ? (int)$_POST['food_id'] : 0;
$featured = isset($_POST['featured']) ? (int)$_POST['featured'] : 0;

// Validate parameters
if (!$food_id) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid food ID']);
    exit();
}

// Update featured status
try {
    // First, if we're setting this item to featured, we might want to unfeatured others
    // depending on business logic. For example, limit to 3 featured items:
    if ($featured) {
        // Get current featured count
        $stmt = $pdo->query("SELECT COUNT(*) FROM foods WHERE is_featured = 1");
        $featuredCount = $stmt->fetchColumn();
        
        // If we already have 3 or more featured items, unfeatured the oldest one
        if ($featuredCount >= 3) {
            $stmt = $pdo->prepare("
                UPDATE foods 
                SET is_featured = 0 
                WHERE id != ? AND is_featured = 1 
                ORDER BY id ASC 
                LIMIT 1
            ");
            $stmt->execute([$food_id]);
        }
    }

    // Now update the requested item
    $stmt = $pdo->prepare("UPDATE foods SET is_featured = ? WHERE id = ?");
    $result = $stmt->execute([$featured, $food_id]);
    
    if ($result) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true, 
            'message' => $featured ? 'Food item is now featured' : 'Food item is no longer featured'
        ]);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Failed to update featured status']);
    }
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>