<?php
session_start();
require_once '../includes/db_connect.php';
include_once 'auth_check.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['role'] != 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Check if user_id is provided
if (!isset($_GET['user_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'User ID is required']);
    exit();
}

$userId = filter_var($_GET['user_id'], FILTER_SANITIZE_NUMBER_INT);

try {
    // Get user's orders with details
    $stmt = $pdo->prepare("
        SELECT o.*, 
            COUNT(oi.id) as total_items,
            GROUP_CONCAT(f.name) as food_names
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN foods f ON oi.food_id = f.id
        WHERE o.user_id = ?
        GROUP BY o.id
        ORDER BY o.order_date DESC
    ");
    $stmt->execute([$userId]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Send response
    header('Content-Type: application/json');
    echo json_encode(['orders' => $orders]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
} 