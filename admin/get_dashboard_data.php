<?php
// File: get_dashboard_data.php
session_start();
require_once '../includes/db_connect.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['error' => 'Unauthorized access']);
    exit();
}

// Get today's orders count
$stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(order_date) = CURDATE()");
$todayOrderCount = $stmt->fetchColumn();

// Get today's revenue
$stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as revenue FROM orders WHERE DATE(order_date) = CURDATE()");
$todayRevenue = $stmt->fetchColumn();

// Get pending orders count
$stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'");
$pendingOrderCount = $stmt->fetchColumn();

// Get average rating
$stmt = $pdo->query("SELECT AVG(rating) FROM reviews");
$avgRating = round($stmt->fetchColumn(), 1);

// Get sales data for last 7 days
$salesData = array();
$dates = array();
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $dates[] = date('D', strtotime("-$i days"));
    
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as revenue FROM orders WHERE DATE(order_date) = ?");
    $stmt->execute([$date]);
    $salesData[] = $stmt->fetchColumn();
}

// Get order distribution by status
$stmt = $pdo->query("SELECT status, COUNT(*) as count FROM orders GROUP BY status");
$orderStatusData = $stmt->fetchAll(PDO::FETCH_ASSOC);
$statusLabels = array();
$statusCounts = array();
foreach ($orderStatusData as $status) {
    $statusLabels[] = ucfirst($status['status']);
    $statusCounts[] = $status['count'];
}

// Get top 5 selling foods
$stmt = $pdo->query("
    SELECT f.name, COUNT(od.food_id) as order_count 
    FROM foods f 
    JOIN order_details od ON f.id = od.food_id 
    GROUP BY f.id 
    ORDER BY order_count DESC 
    LIMIT 5
");
$topSellingFoods = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Return the data as JSON
header('Content-Type: application/json');
echo json_encode([
    'todayOrderCount' => $todayOrderCount,
    'todayRevenue' => $todayRevenue,
    'pendingOrderCount' => $pendingOrderCount,
    'avgRating' => $avgRating,
    'salesData' => [
        'dates' => $dates,
        'data' => $salesData
    ],
    'orderStatus' => [
        'labels' => $statusLabels,
        'data' => $statusCounts
    ],
    'topSellingFoods' => $topSellingFoods,
    'timestamp' => date('Y-m-d H:i:s')
]);
?>