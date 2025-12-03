<?php
session_start();
require_once '../includes/db_connect.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: admin.php');
    exit();
}

// Get filter parameters
$food_id = isset($_GET['food_id']) && $_GET['food_id'] !== '' ? intval($_GET['food_id']) : 0;
$rating = isset($_GET['rating']) && $_GET['rating'] !== '' ? intval($_GET['rating']) : 0;
$date_from = isset($_GET['date_from']) && $_GET['date_from'] !== '' ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) && $_GET['date_to'] !== '' ? $_GET['date_to'] : '';

// Prepare the SQL query with filters
$sql = "SELECT r.*, f.name as food_name 
        FROM food_reviews r 
        LEFT JOIN foods f ON r.food_id = f.id 
        WHERE 1=1";

$params = [];

if ($food_id > 0) {
    $sql .= " AND r.food_id = ?";
    $params[] = $food_id;
}

if ($rating > 0) {
    $sql .= " AND r.rating = ?";
    $params[] = $rating;
}

if ($date_from) {
    $sql .= " AND r.date_posted >= ?";
    $params[] = $date_from . ' 00:00:00';
}

if ($date_to) {
    $sql .= " AND r.date_posted <= ?";
    $params[] = $date_to . ' 23:59:59';
}

$sql .= " ORDER BY r.date_posted DESC";

// Prepare and execute the statement
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all foods for the filter dropdown
$foodsStmt = $pdo->query("SELECT id, name FROM foods ORDER BY name ASC");
$foods = $foodsStmt->fetchAll(PDO::FETCH_ASSOC);

// Get review statistics
$statsStmt = $pdo->query("SELECT 
                            COUNT(*) as total_reviews,
                            ROUND(AVG(rating), 1) as avg_rating,
                            COUNT(DISTINCT food_id) as reviewed_items
                          FROM food_reviews");
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);


// Get highest rated food
$highestRatedStmt = $pdo->query("SELECT f.name as food_name, ROUND(AVG(r.rating), 1) as avg_rating 
                               FROM food_reviews r 
                               JOIN foods f ON r.food_id = f.id 
                               GROUP BY r.food_id 
                               ORDER BY avg_rating DESC, COUNT(*) DESC 
                               LIMIT 1");
$highestRated = $highestRatedStmt->fetch(PDO::FETCH_ASSOC);



// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $review_id = isset($_POST['review_id']) ? intval($_POST['review_id']) : 0;
        
        if ($review_id) {
            // Delete the review
            $deleteStmt = $pdo->prepare("DELETE FROM food_reviews WHERE id = ?");
            $deleteStmt->execute([$review_id]);
            header("Location: manage_food_reviews.php?success=Review deleted successfully");
            exit;
        }
    }
}
?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Food Reviews Management - Campus Dining Hub</title>
    <!-- Base Admin Styles -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="css/admin.css">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* Custom styling for content area only - sidebar uses admin.css */
        :root {
            --primary-color:#4cb3f7;
            --secondary-color:rgb(16, 48, 123);
            --accent-color: #FF9800;
            --success-color: #66BB6A;
            --info-color: #26C6DA;
            --warning-color: #FFA726;
            --danger-color:rgb(184, 11, 8);
            --light-color: #F5F5F5;
            --dark-color:rgb(29, 49, 58);
        }
        
        /* Ensure font-family doesn't override sidebar */
        .main-content {
            font-family: 'Poppins', sans-serif;
            padding-bottom: 2rem;
        }
        
        .card {
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s, box-shadow 0.2s;
            margin-bottom: 1.5rem;
            border: none;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 15px rgba(0, 0, 0, 0.1);
        }
        
        .card-header {
            border-top-left-radius: 12px !important;
            border-top-right-radius: 12px !important;
            font-weight: 600;
            padding: 1rem 1.25rem;
        }
        
        .stat-card {
            transition: all 0.3s ease;
            color: white;
            border-radius: 12px;
            padding: 0.5rem;
            height: 100%;
        }
        
        .stat-card i {
            opacity: 0.8;
        }
        
        .stat-card:hover i {
            opacity: 1;
            transform: scale(1.1);
            transition: transform 0.3s ease;
        }
        
        .stat-card.bg-bluei {
            background-color: rgb(7, 133, 229);
        }
        
        .stat-card.bg-success {
            background-color: var(--success-color) !important;
        }
        
        .stat-card.bg-info {
            background-color: var(--info-color) !important;
        }
        
        .stat-card.bg-warning {
            background-color: var(--warning-color) !important;
            color: var(--dark-color);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
        }
        
        .btn-outline-primary {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-outline-primary:hover {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        .btn-secondary {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
        }
        
        .btn-secondary:hover {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-outline-secondary {
            color: var(--secondary-color);
            border-color: var(--secondary-color);
        }
        
        .btn-outline-secondary:hover {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .table {
            vertical-align: middle;
        }
        
        .table thead th {
            background-color: #f8f9fa;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
            padding: 0.75rem;
        }
        
        .table tbody tr:nth-of-type(odd) {
            background-color: rgba(0, 0, 0, 0.02);
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(93, 64, 55, 0.05);
        }
        
        .fa-star, .fa-star-half-alt {
            color: #FFC107;
        }
        
        
        .alert {
            border-radius: 8px;
            border-left: 4px solid;
        }
        
        .alert-success {
            border-left-color: var(--success-color);
        }
        
        .badge {
            font-weight: 500;
            padding: 0.5em 0.85em;
            border-radius: 6px;
        }
        
        .modal-content {
            border-radius: 12px;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .modal-header {
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            padding: 1.25rem;
        }
        
        .modal-footer {
            border-top: 1px solid rgba(0, 0, 0, 0.05);
            padding: 1.25rem;
        }
        
        .form-control, .form-select {
            /* padding: 0.75rem; */
            border-radius: 8px;
            border: 1px solid #ced4da;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--bluei-color);
            box-shadow: 0 0 0 0.25rem rgba(93, 64, 55, 0.25);
        }
        
        /* DataTables customization */
        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: var(--bluei-color) !important;
            color: white !important;
            border: 1px solid var(--bluei-color) !important;
            border-radius: 6px;
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: var(--secondary-color) !important;
            color: white !important;
            border: 1px solid var(--secondary-color) !important;
        }
        
        /* Custom animation for loading */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .fade-in {
            animation: fadeIn 0.5s ease-in-out;
        }
    </style>
</head>
<body>
<!-- Admin navbar for mobile -->
<nav class="navbar navbar-light bg-light d-md-none fixed-top">
    <div class="container-fluid">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        
    </div>
</nav>

<div class="container-fluid">
    <div class="row">
        <?php include_once 'includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content fade-in">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4 border-bottom">
                <h1 class="h2"><i class="fas fa-comment-alt me-2"></i>Food Reviews Management</h1>
            </div>
            
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert">
                    <i class="fas fa-check-circle me-2"></i> <?php echo htmlspecialchars($_GET['success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="card stat-card bg-bluei h-100">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col">
                                    <div class="text-xs text-uppercase mb-1 opacity-75 fw-bold">Total Reviews</div>
                                    <div class="h2 mb-0 fw-bold"><?php echo $stats['total_reviews']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-comments fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="card stat-card bg-success h-100">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col">
                                    <div class="text-xs text-uppercase mb-1 opacity-75 fw-bold">Average Rating</div>
                                    <div class="h2 mb-0 fw-bold">
                                        <?php echo $stats['avg_rating']; ?>
                                        <span class="fs-6">/5</span>
                                    </div>
                                    <div class="mt-2">
                                            <?php for($i = 1; $i <= 5; $i++): ?>
                                                <?php if($i <= round($stats['avg_rating'])): ?>
                                                    <i class="fas fa-star"></i>
                                                <?php else: ?>
                                                    <i class="far fa-star"></i>
                                                <?php endif; ?>
                                            <?php endfor; ?>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-star fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="card stat-card bg-info h-100">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col">
                                    <div class="text-xs text-uppercase mb-1 opacity-75 fw-bold">Highest Rated</div>
                                    <div class="h5 mb-0 fw-bold">
                                        <?php echo htmlspecialchars($highestRated['food_name'] ?? 'No ratings yet'); ?>
                                        <?php if(isset($highestRated['avg_rating'])): ?>
                                        <div class="small mt-1">
                                            <?php echo $highestRated['avg_rating']; ?> / 5
                                            <?php for($i = 1; $i <= 5; $i++): ?>
                                                <i class="<?php echo $i <= round($highestRated['avg_rating']) ? 'fas' : 'far'; ?> fa-star"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-trophy fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="card stat-card bg-warning h-100">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col">
                                    <div class="text-xs text-uppercase mb-1 opacity-75 fw-bold">Reviewed Items</div>
                                    <div class="h2 mb-0 fw-bold"><?php echo $stats['reviewed_items']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-utensils fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Filter Form -->
            <div class="card mb-4 shadow-sm">
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 text-dark">
                        <i class="fas fa-filter me-2"></i> Filter Reviews
                    </h5>
                    <button class="btn btn-link btn-sm text-primary" type="button" data-bs-toggle="collapse" data-bs-target="#filterCollapse" aria-expanded="true" aria-controls="filterCollapse">
                            <i class="fas fa-chevron-down"></i>
                        </button>
                </div>
                <div class="collapse show" id="filterCollapse">
                    <div class="card-body">
                        <form action="" method="get" class="row g-3">
                            <div class="col-md-3">
                                <label for="food_id" class="form-label fw-medium">Food Item</label>
                                <select class="form-select" id="food_id" name="food_id">
                                    <option value="">All Items</option>
                                    <?php foreach($foods as $food): ?>
                                        <option value="<?php echo $food['id']; ?>" <?php echo ($food_id == $food['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($food['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="rating" class="form-label fw-medium">Rating</label>
                                <select class="form-select" id="rating" name="rating">
                                    <option value="">All Ratings</option>
                                    <?php for($i = 5; $i >= 1; $i--): ?>
                                        <option value="<?php echo $i; ?>" <?php echo ($rating == $i) ? 'selected' : ''; ?>>
                                            <?php echo $i; ?> Stars
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="date_from" class="form-label fw-medium">Date From</label>
                                <input type="date" class="form-control" id="date_from" name="date_from" value="<?php echo $date_from; ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="date_to" class="form-label fw-medium">Date To</label>
                                <input type="date" class="form-control" id="date_to" name="date_to" value="<?php echo $date_to; ?>">
                            </div>
                            <div class="col-md-1 d-flex align-items-end">
                                <div class="btn-group">
                                    <button type="submit" class="btn btn-secondary">
                                        <i class="fas fa-search me-1"></i> Filter
                                    </button>
                                    <?php if($food_id || $rating || $date_from || $date_to): ?>
                                    <a href="manage_food_reviews.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-1"></i> Clear
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Reviews Table -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center bg-light">
                    <h6 class="m-0 fw-bold text-dark">
                        <i class="fas fa-list me-2"></i> Review Listings
                    </h6>
                    <span class="badge bg-secondary"><?php echo count($reviews); ?> Reviews</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" id="reviewsTable" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th width="5%">ID</th>
                                    <th width="15%">Food Item</th>
                                    <th width="10%">Rating</th>
                                    <th width="12%">Customer</th>
                                    <th>Review</th>
                                    <th width="12%">Date</th>
                                    <th width="10%">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($reviews) > 0): ?>
                                    <?php foreach($reviews as $review): ?>
                                        <tr>
                                            <td><?php echo $review['id']; ?></td>
                                            <td class="fw-medium"><?php echo htmlspecialchars($review['food_name']); ?></td>
                                            <td>
                                                <?php for($i = 1; $i <= 5; $i++): ?>
                                                    <?php if($i <= $review['rating']): ?>
                                                        <i class="fas fa-star"></i>
                                                    <?php else: ?>
                                                        <i class="far fa-star"></i>
                                                    <?php endif; ?>
                                                <?php endfor; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($review['reviewer_name'] ?? 'Anonymous'); ?></td>
                                            <td>
                                                <?php 
                                                $commentField = isset($review['comment']) ? $review['comment'] : '';
                                                $shortReview = strlen($commentField) > 50 ? 
                                                    substr(htmlspecialchars($commentField), 0, 100) . '...' : 
                                                    htmlspecialchars($commentField); 
                                                echo $shortReview;
                                                ?>
                                                
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark">
                                                    <i class="far fa-calendar-alt me-1"></i>
                                                    <?php echo date('M d, Y', strtotime($review['date_posted'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex gap-1">
                                                    <a href="#" class="btn btn-sm btn-outline-secondary view-review" data-review-id="<?php echo $review['id']; ?>">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <form method="post" class="d-inline">
                                                        <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                                        <input type="hidden" name="action" value="delete">
                                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this review? This action cannot be undone.')">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5">
                                            <i class="fas fa-comment-slash fa-3x text-muted mb-3"></i>
                                            <p class="h5 text-muted">No reviews found</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted"><i class="fas fa-info-circle me-1"></i> Showing reviews filtered by your criteria</small>
                        </div>
                        
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Single Review Detail Modal -->
<div class="modal fade" id="reviewDetailModal" tabindex="-1" aria-labelledby="reviewDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="reviewDetailModalLabel">
                    <i class="fas fa-comment-alt me-2 text-primary"></i>
                    Review Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="reviewDetailContent">
                <!-- Content will be loaded dynamically -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <form method="post" style="display:inline;" id="deleteReviewForm">
                    <input type="hidden" name="review_id" id="modalReviewId">
                    <input type="hidden" name="action" value="delete">
                    <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this review? This action cannot be undone.')">
                        <i class="fas fa-trash me-1"></i> Delete Review
                </button>
                </form>
            </div>
        </div>
    </div>
</div>





<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>

<script>
    // Initialize DataTable
    $(document).ready(function() {
        $('#reviewsTable').DataTable({
            "order": [[5, "desc"]], // Order by date column
            "pageLength": 25, // Show more reviews per page
            "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
            "language": {
                "emptyTable": "No reviews found",
                "zeroRecords": "No matching reviews found"
            },
            "initComplete": function() {
                // Remove the pagination from card footer as DataTables adds its own
                $('.card-footer .pagination').parent().remove();
            }
        });
        
        // Handle review detail view
        $('.view-review').on('click', function(e) {
            e.preventDefault();
            const reviewId = $(this).data('review-id');
            const modal = new bootstrap.Modal(document.getElementById('reviewDetailModal'));
            
            // Find the review data from the page
            const review = <?php echo json_encode($reviews); ?>.find(r => r.id == reviewId);
            
            if (review) {
                // Update modal content
                let content = `
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">
                                <i class="fas fa-utensils me-2"></i> Food Item
                            </h6>
                            <p class="fs-5 fw-medium">${review.food_name}</p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">
                                <i class="fas fa-star me-2"></i> Rating
                            </h6>
                            <p class="fs-5">
                                ${Array(5).fill(0).map((_, i) => 
                                    `<i class="fa${i < review.rating ? 's' : 'r'} fa-star fa-lg"></i>`
                                ).join('')}
                                <span class="ms-2">(${review.rating} / 5)</span>
                            </p>
                        </div>
                    </div>
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">
                                <i class="fas fa-user me-2"></i> Customer
                            </h6>
                            <p class="fs-5">${review.reviewer_name || 'Anonymous'}</p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">
                                <i class="fas fa-calendar-alt me-2"></i> Date Posted
                            </h6>
                            <p class="fs-5">${new Date(review.date_posted).toLocaleDateString('en-US', { 
                                year: 'numeric', 
                                month: 'long', 
                                day: 'numeric' 
                            })}</p>
                        </div>
                    </div>
                    <div class="mb-3">
                        <h6 class="text-primary mb-3">
                            <i class="fas fa-comment me-2"></i> Review
                        </h6>
                        <div class="p-4 bg-light rounded shadow-sm">
                            ${review.comment ? review.comment.replace(/\n/g, '<br>') : ''}
                        </div>
                    </div>`;
                
                $('#reviewDetailContent').html(content);
                $('#modalReviewId').val(reviewId);
                modal.show();
            }
        });

      
    });
</script>

</body>
</html>