<?php
session_start();
require_once '../includes/db_connect.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: admin.php');
    exit();
}

// Get export parameters
$format = isset($_POST['export_format']) ? $_POST['export_format'] : 'csv';
$date_range = isset($_POST['export_date_range']) ? $_POST['export_date_range'] : 'all';

// Prepare date filters based on selected range
$date_condition = '';
$params = [];

switch ($date_range) {
    case 'today':
        $date_condition = " AND DATE(r.date_posted) = CURDATE()";
        break;
    case 'week':
        $date_condition = " AND r.date_posted >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
        break;
    case 'month':
        $date_condition = " AND r.date_posted >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
        break;
    case 'year':
        $date_condition = " AND r.date_posted >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
        break;
    case 'custom':
        if (!empty($_POST['export_date_from'])) {
            $date_condition .= " AND r.date_posted >= ?";
            $params[] = $_POST['export_date_from'] . ' 00:00:00';
        }
        if (!empty($_POST['export_date_to'])) {
            $date_condition .= " AND r.date_posted <= ?";
            $params[] = $_POST['export_date_to'] . ' 23:59:59';
        }
        break;
    default: // 'all' - no date filtering
        break;
}

// Build the query
$sql = "SELECT r.id, f.name AS food_name, r.reviewer_name, r.rating, r.comment, r.date_posted 
        FROM food_reviews r 
        LEFT JOIN foods f ON r.food_id = f.id 
        WHERE 1=1" . $date_condition . "
        ORDER BY r.date_posted DESC";

// Execute the query
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Set the filename
$filename = 'food_reviews_export_' . date('Y-m-d') . '.' . ($format == 'excel' ? 'xlsx' : $format);

// Handle different export formats
switch ($format) {
    case 'csv':
        // Set headers for CSV download
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        // Open output stream
        $output = fopen('php://output', 'w');
        
        // Add CSV headers
        fputcsv($output, ['ID', 'Food Item', 'Customer', 'Rating', 'Review', 'Date Posted']);
        
        // Add data rows
        foreach ($reviews as $review) {
            fputcsv($output, [
                $review['id'],
                $review['food_name'],
                $review['reviewer_name'] ?? 'Anonymous',
                $review['rating'],
                $review['comment'],
                date('Y-m-d H:i:s', strtotime($review['date_posted']))
            ]);
        }
        
        fclose($output);
        break;
        
    case 'excel':
        // For Excel, let's redirect to CSV for simplicity
        // In a real application, you would use a library like PhpSpreadsheet to generate Excel files
        header('Location: manage_food_reviews.php?error=Excel export not implemented');
        break;
        
    case 'pdf':
        // For PDF, let's redirect back for simplicity
        // In a real application, you would use a library like TCPDF or MPDF to generate PDF files
        header('Location: manage_food_reviews.php?error=PDF export not implemented');
        break;
        
    default:
        header('Location: manage_food_reviews.php?error=Invalid export format');
        break;
}

exit;
?>