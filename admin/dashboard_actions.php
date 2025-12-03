<?php
require_once '../includes/db_connect.php';
session_start();

// Check if user is logged in and is an admin
if (!isset($_SESSION['logged_in']) || (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) && (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin')) {
    header('Location: ../login.php');
    exit();
}

// Function to sanitize input
function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $response = array('success' => false, 'message' => 'Invalid action');

    switch ($action) {
        case 'update_featured_items':
            $foodId = isset($_POST['food_id']) ? (int)$_POST['food_id'] : 0;
            $featured = isset($_POST['featured']) ? (int)$_POST['featured'] : 0;
            
            $stmt = $pdo->prepare("UPDATE foods SET is_featured = ? WHERE id = ?");
            if ($stmt->execute([$featured, $foodId])) {
                $response = array('success' => true, 'message' => 'Featured status updated successfully');
            } else {
                $response = array('success' => false, 'message' => 'Failed to update featured status');
            }
            break;

        case 'update_category_status':
            $categoryId = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
            $active = isset($_POST['active']) ? (int)$_POST['active'] : 0;
            
            $stmt = $pdo->prepare("UPDATE categories SET active = ? WHERE id = ?");
            if ($stmt->execute([$active, $categoryId])) {
                $response = array('success' => true, 'message' => 'Category status updated successfully');
            } else {
                $response = array('success' => false, 'message' => 'Failed to update category status');
            }
            break;

        case 'delete_review':
            $reviewId = isset($_POST['review_id']) ? (int)$_POST['review_id'] : 0;
            
            $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
            if ($stmt->execute([$reviewId])) {
                $response = array('success' => true, 'message' => 'Review deleted successfully');
            } else {
                $response = array('success' => false, 'message' => 'Failed to delete review');
            }
            break;

        case 'update_order_status':
            $orderId = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
            $status = isset($_POST['status']) ? sanitizeInput($_POST['status']) : '';
            
            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            if ($stmt->execute([$status, $orderId])) {
                $response = array('success' => true, 'message' => 'Order status updated successfully');
            } else {
                $response = array('success' => false, 'message' => 'Failed to update order status');
            }
            break;

        case 'get_dashboard_stats':
            try {
                // Get total orders today
                $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM orders WHERE DATE(order_date) = CURDATE()");
                $stmt->execute();
                $todayOrders = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

                // Get total revenue today
                $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as revenue FROM orders WHERE DATE(order_date) = CURDATE()");
                $stmt->execute();
                $todayRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['revenue'];

                // Get pending orders
                $stmt = $pdo->prepare("SELECT COUNT(*) as pending FROM orders WHERE status = 'pending'");
                $stmt->execute();
                $pendingOrders = $stmt->fetch(PDO::FETCH_ASSOC)['pending'];

                // Get total users
                $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM users WHERE role != 'admin'");
                $stmt->execute();
                $totalUsers = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

                $response = array(
                    'success' => true,
                    'data' => array(
                        'today_orders' => $todayOrders,
                        'today_revenue' => $todayRevenue,
                        'pending_orders' => $pendingOrders,
                        'total_users' => $totalUsers
                    )
                );
            } catch (PDOException $e) {
                $response = array('success' => false, 'message' => 'Failed to fetch dashboard stats');
            }
            break;

        case 'get_recent_orders':
            try {
                $stmt = $pdo->prepare("
                    SELECT o.*, u.full_name 
                    FROM orders o 
                    LEFT JOIN users u ON o.user_id = u.id 
                    ORDER BY o.order_date DESC 
                    LIMIT 10
                ");
                $stmt->execute();
                $recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                $response = array('success' => true, 'data' => $recentOrders);
            } catch (PDOException $e) {
                $response = array('success' => false, 'message' => 'Failed to fetch recent orders');
            }
            break;

        case 'get_popular_items':
            try {
                $stmt = $pdo->prepare("
                    SELECT f.*, COUNT(od.food_id) as order_count 
                    FROM foods f 
                    LEFT JOIN order_details od ON f.id = od.food_id 
                    GROUP BY f.id 
                    ORDER BY order_count DESC 
                    LIMIT 5
                ");
                $stmt->execute();
                $popularItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                $response = array('success' => true, 'data' => $popularItems);
            } catch (PDOException $e) {
                $response = array('success' => false, 'message' => 'Failed to fetch popular items');
            }
            break;

        case 'get_reviews':
            try {
                $stmt = $pdo->prepare("
                    SELECT r.*, f.name as food_name 
                    FROM reviews r 
                    LEFT JOIN foods f ON r.food_id = f.id 
                    ORDER BY r.date_posted DESC
                ");
                $stmt->execute();
                $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                $response = array('success' => true, 'data' => $reviews);
            } catch (PDOException $e) {
                $response = array('success' => false, 'message' => 'Failed to fetch reviews');
            }
            break;
    }

    // Send JSON response
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

// Handle GET requests
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = isset($_GET['action']) ? $_GET['action'] : '';
    $response = array('success' => false, 'message' => 'Invalid action');

    switch ($action) {
        case 'export_orders':
            // Set headers for CSV download
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="orders_export_' . date('Y-m-d') . '.csv"');
            
            // Create output stream
            $output = fopen('php://output', 'w');
            
            // Add CSV headers
            fputcsv($output, array('Order ID', 'Customer', 'Items', 'Total Amount', 'Status', 'Order Date'));
            
            // Get orders data
            $stmt = $pdo->prepare("
                SELECT o.id, u.full_name, o.items, o.total_amount, o.status, o.order_date 
                FROM orders o 
                LEFT JOIN users u ON o.user_id = u.id 
                ORDER BY o.order_date DESC
            ");
            $stmt->execute();
            
            // Add data rows
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                fputcsv($output, $row);
            }
            
            fclose($output);
            exit();
            
        case 'export_reviews':
            // Set headers for CSV download
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="reviews_export_' . date('Y-m-d') . '.csv"');
            
            // Create output stream
            $output = fopen('php://output', 'w');
            
            // Add CSV headers
            fputcsv($output, array('Date', 'Customer', 'Food Item', 'Rating', 'Comment'));
            
            // Build query with filters
            $params = array();
            $where = array();
            
            if (!empty($_GET['rating'])) {
                $where[] = "r.rating = ?";
                $params[] = $_GET['rating'];
            }
            
            if (!empty($_GET['food_id'])) {
                $where[] = "r.food_id = ?";
                $params[] = $_GET['food_id'];
            }
            
            if (!empty($_GET['date'])) {
                $where[] = "DATE(r.date_posted) = ?";
                $params[] = $_GET['date'];
            }
            
            $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
            
            // Get reviews data
            $stmt = $pdo->prepare("
                SELECT r.date_posted, r.name, f.name as food_name, r.rating, r.comment
                FROM reviews r 
                LEFT JOIN foods f ON r.food_id = f.id 
                $whereClause
                ORDER BY r.date_posted DESC
            ");
            $stmt->execute($params);
            
            // Add data rows
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                fputcsv($output, $row);
            }
            
            fclose($output);
            exit();
            
    }

    // Send JSON response for other GET actions
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
} 