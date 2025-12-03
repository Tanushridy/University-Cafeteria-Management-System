<?php
session_start();
require_once '../includes/db_connect.php';
include_once 'auth_check.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access']);
    exit();
}

// Get discount ID from request
$discount_id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : null;

if (!$discount_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid discount ID']);
    exit();
}

try {
    // Get foods associated with this discount
    $stmt = $pdo->prepare("
        SELECT f.id, f.name, f.price 
        FROM foods f
        INNER JOIN discount_foods df ON f.id = df.food_id
        WHERE df.discount_id = ?
        ORDER BY f.name
    ");
    $stmt->execute([$discount_id]);
    $foods = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Return the foods data
    header('Content-Type: application/json');
    echo json_encode(['foods' => $foods]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error occurred']);
}
?> 