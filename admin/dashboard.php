<?php
session_start();
require_once '../includes/db_connect.php';

// Strong authentication check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    // Log the unauthorized access attempt
    error_log("Unauthorized access attempt to admin dashboard from IP: " . $_SERVER['REMOTE_ADDR']);
    
    // Redirect to login page with error message
    $_SESSION['auth_error'] = "Please log in with admin credentials to access the dashboard";
    header('Location: admin.php');
    exit();
}

// Get counts for dashboard
$stmt = $pdo->query("SELECT COUNT(*) FROM foods");
$foodCount = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM orders");
$orderCount = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM users where role != 'guest'");
$userCount = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM reviews");
$reviewCount = $stmt->fetchColumn();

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



// Get top 5 selling foods
$stmt = $pdo->query("
    SELECT f.name, COUNT(oi.food_id) as order_count 
    FROM foods f 
    LEFT JOIN order_items oi ON f.id = oi.food_id 
    GROUP BY f.id 
    ORDER BY order_count DESC 
    LIMIT 5
");
$topFoods = $stmt->fetchAll();

// Get recent reviews
$recent_reviews = $pdo->query("
    SELECT r.*
    FROM reviews r 
    ORDER BY r.date_posted DESC 
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Campus Dining Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/admin.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<nav class="navbar navbar-light bg-light d-md-none fixed-top">
    <div class="container-fluid">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        
    </div>
</nav>

<div class="container-fluid">
    <div class="row">
        <!-- Include Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <main class="col-md-9 col-lg-10 ms-sm-auto px-md-4 main-content">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h2>Dashboard</h2>
    
            </div>
            
            <p class="text-muted">Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?></p>

            <!-- Stats Summary Row -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="card bg-light">
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-md-3 col-6 mb-3 mb-md-0">
                                    <h6 class="text-muted">Total Menu Items</h6>
                                    <h3><?php echo $foodCount; ?></h3>
                                </div>
                                <div class="col-md-3 col-6 mb-3 mb-md-0">
                                    <h6 class="text-muted">Total Orders</h6>
                                    <h3><?php echo $orderCount; ?></h3>
                                </div>
                                <div class="col-md-3 col-6">
                                    <h6 class="text-muted">Registered Users</h6>
                                    <h3><?php echo $userCount; ?></h3>
                                </div>
                                <div class="col-md-3 col-6">
                                    <h6 class="text-muted">Reviews</h6>
                                    <h3><?php echo $reviewCount; ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="row my-4">
                <div class="col-12 col-md-6 col-lg-3 mb-4">
                    <div class="stat-card p-3 bg-primary text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3 class="fs-2" id="today-orders"><?php echo $todayOrderCount; ?></h3>
                                <p class="mb-0">Today's Orders</p>
                            </div>
                            <i class="fas fa-shopping-bag fa-2x opacity-75"></i>
                        </div>
                        <div class="progress mt-3" style="height: 6px;">
                            <div class="progress-bar bg-white" role="progressbar" style="width: <?php echo min(100, ($todayOrderCount / max(1, $orderCount)) * 100); ?>%" aria-valuenow="<?php echo $todayOrderCount; ?>" aria-valuemin="0" aria-valuemax="<?php echo $orderCount; ?>"></div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-3 mb-4">
                    <div class="stat-card p-3 bg-success text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3 class="fs-2" id="today-revenue">$<?php echo number_format($todayRevenue, 2); ?></h3>
                                <p class="mb-0">Today's Revenue</p>
                            </div>
                            <i class="fas fa-dollar-sign fa-2x opacity-75"></i>
                        </div>
                        <div class="progress mt-3" style="height: 6px;">
                            <div class="progress-bar bg-white" role="progressbar" style="width: 75%" aria-valuenow="75" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-3 mb-4">
                    <div class="stat-card p-3 bg-warning text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3 class="fs-2" id="pending-orders"><?php echo $pendingOrderCount; ?></h3>
                                <p class="mb-0">Pending Orders</p>
                            </div>
                            <i class="fas fa-clock fa-2x opacity-75"></i>
                        </div>
                        <div class="progress mt-3" style="height: 6px;">
                            <div class="progress-bar bg-white" role="progressbar" style="width: <?php echo min(100, ($pendingOrderCount / max(1, $orderCount)) * 100); ?>%" aria-valuenow="<?php echo $pendingOrderCount; ?>" aria-valuemin="0" aria-valuemax="<?php echo $orderCount; ?>"></div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-3 mb-4">
                    <div class="stat-card p-3 bg-info text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3 class="fs-2" id="avg-rating"><?php echo $avgRating; ?><small>/5</small></h3>
                                <p class="mb-0">Average Rating</p>
                            </div>
                            <i class="fas fa-star fa-2x opacity-75"></i>
                        </div>
                        <div class="progress mt-3" style="height: 6px;">
                            <div class="progress-bar bg-white" role="progressbar" style="width: <?php echo ($avgRating / 5) * 100; ?>%" aria-valuenow="<?php echo $avgRating; ?>" aria-valuemin="0" aria-valuemax="5"></div>
                        </div>
                    </div>
                </div>
            </div>


            <div class="row">
                <!-- Recent Orders -->
                <div class="col-12 col-lg-12 mb-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Recent Orders</h5>
                            <a href="manage_orders.php" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover" id="recent-orders-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Status</th>
                                            <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query("
                                SELECT o.*, u.full_name 
                                FROM orders o 
                                JOIN users u ON o.user_id = u.id 
                                ORDER BY o.order_date DESC 
                                LIMIT 5
                            ");
                            while ($order = $stmt->fetch()): ?>
                                <tr>
                                    <td>#<?php echo $order['id']; ?></td>
                                    <td><?php echo htmlspecialchars($order['full_name']); ?></td>
                                    <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                    <td>
                                                    <span class="badge bg-<?php 
                                                        switch($order['status']) {
                                                            case 'completed': echo 'success'; break;
                                                            case 'pending': echo 'warning'; break;
                                                            case 'processing': echo 'info'; break;
                                                            case 'cancelled': echo 'danger'; break;
                                                            default: echo 'secondary';
                                                        }
                                                    ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                                <td><?php echo date('M d, H:i', strtotime($order['order_date'])); ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary view-order" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#orderDetailsModal"
                                                            data-order-id="<?php echo $order['id']; ?>">
                                                        <i class="fas fa-eye"></i> View
                                                    </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Popular Items & Latest Reviews -->
                <div class="row mb-4">
                    <!-- Popular Items -->
                    <div class="col-12 col-lg-6 mb-4 mb-lg-0">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Popular Items</h5>
                                <a href="manage_foods.php" class="btn btn-sm btn-primary">View All</a>
                            </div>
                            <div class="card-body p-0">
                                <ul class="list-group list-group-flush" id="popular-items-list">
                                    <?php
                                    $stmt = $pdo->query("
                                        SELECT f.id, f.name, f.price, f.is_featured, COUNT(oi.food_id) as order_count 
                                        FROM foods f 
                                        LEFT JOIN order_items oi ON f.id = oi.food_id 
                                        GROUP BY f.id 
                                        ORDER BY order_count DESC 
                                        LIMIT 5
                                    ");
                                    while ($item = $stmt->fetch()): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <div>
                                                <span><?php echo htmlspecialchars($item['name']); ?></span>
                                                <?php if ($item['is_featured']): ?>
                                                    <span class="badge bg-primary ms-2">Featured</span>
                                                <?php endif; ?>
                                                <small class="d-block text-muted">$<?php echo number_format($item['price'], 2); ?></small>
                                            </div>
                                            <span class="badge bg-secondary rounded-pill"><?php echo $item['order_count']; ?> orders</span>
                                        </li>
                                    <?php endwhile; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Latest Reviews -->
                    <div class="col-12 col-lg-6">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Latest Reviews</h5>
                                <a href="manage_reviews.php" class="btn btn-sm btn-primary">View All</a>
                            </div>
                            <div class="card-body p-0">
                                <ul class="list-group list-group-flush">
                                    <?php
                                    $stmt = $pdo->query("
                                        SELECT r.* 
                                        FROM reviews r 
                                        ORDER BY r.date_posted DESC 
                                        LIMIT 5
                                    ");
                                    while ($review = $stmt->fetch()): ?>
                                        <li class="list-group-item">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <strong><?php echo htmlspecialchars($review['name']); ?></strong>
                                                <div>
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                            <p class="mb-0 mt-1"><?php echo htmlspecialchars(substr($review['comment'], 0, 100)) . (strlen($review['comment']) > 100 ? '...' : ''); ?></p>
                                            <small class="text-muted"><?php echo date('M d, Y', strtotime($review['date_posted'])); ?></small>
                                        </li>
                                    <?php endwhile; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Bootstrap Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Chart initialization -->
<script>
document.addEventListener('DOMContentLoaded', function() {

    // Top Selling Items Chart
    const topSellingCtx = document.getElementById('topSellingChart').getContext('2d');
    const topSellingData = {
        labels: <?php echo json_encode(array_column($topFoods, 'name')); ?>,
        datasets: [{
            label: 'Orders',
            data: <?php echo json_encode(array_column($topFoods, 'order_count')); ?>,
            backgroundColor: 'rgba(52, 152, 219, 0.7)',
            borderColor: 'rgba(52, 152, 219, 1)',
            borderWidth: 1
        }]
    };
    
    const topSellingChart = new Chart(topSellingCtx, {
        type: 'bar',
        data: topSellingData,
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    grid: {
                        display: false
                    }
                },
                y: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
    
    // Function to generate distinct colors
    function generateDistinctColors(count) {
        const colors = [];
        const hueStep = 360 / count;
        
        for (let i = 0; i < count; i++) {
            const hue = i * hueStep;
            colors.push(`hsla(${hue}, 70%, 50%, 0.8)`);
        }
        
        return colors;
    }
    
    // Revenue by Category Chart
    const categoryRevenueCtx = document.getElementById('categoryRevenueChart').getContext('2d');
    const categoryLabels = <?php echo json_encode(array_column($categoryRevenue, 'name')); ?>;
    const categoryRevenueData = {
        labels: categoryLabels,
        datasets: [{
            data: <?php echo json_encode(array_column($categoryRevenue, 'revenue')); ?>,
            backgroundColor: generateDistinctColors(categoryLabels.length),
            borderWidth: 0
        }]
    };
    
    const categoryRevenueChart = new Chart(categoryRevenueCtx, {
        type: 'pie',
        data: categoryRevenueData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 20,
                        boxWidth: 12
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.label + ': $' + context.parsed.toFixed(2);
                        }
                    }
                }
            }
        }
    });
});

// Dashboard functions
function refreshDashboard() {
    // Simple refresh without full page reload
    fetch('get_dashboard_data.php')
    .then(response => response.json())
    .then(data => {
        // Update the dashboard elements with the new data
        document.getElementById('today-orders').textContent = data.todayOrderCount;
        document.getElementById('today-revenue').textContent = '$' + parseFloat(data.todayRevenue).toFixed(2);
        document.getElementById('pending-orders').textContent = data.pendingOrderCount;
        document.getElementById('avg-rating').innerHTML = data.avgRating + '<small>/5</small>';
        
        // Show a success message
        showNotification('Dashboard refreshed successfully', 'success');
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Failed to refresh dashboard data', 'danger');
    });
}

function exportDashboardReport() {
    // Show loading notification
    showNotification('Preparing dashboard report...', 'info');
    
    // Simulate a delay for report generation
    setTimeout(() => {
        // In a real implementation, this would make an AJAX request to generate the report
        showNotification('Dashboard report exported successfully', 'success');
        
        // Simulate download
        const link = document.createElement('a');
        link.href = 'reports/dashboard_export.xlsx'; // This would be a real file in production
        link.download = 'CampusDiningHub_Dashboard_' + formatDate(new Date()) + '.xlsx';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }, 1500);
}

// Helper functions
function formatDate(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function showNotification(message, type) {
    // Create a toast notification
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type} border-0 position-fixed bottom-0 end-0 m-3`;
    toast.setAttribute('role', 'alert');
    toast.setAttribute('aria-live', 'assertive');
    toast.setAttribute('aria-atomic', 'true');
    
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    `;
    
    document.body.appendChild(toast);
    const bsToast = new bootstrap.Toast(toast, { delay: 3000 });
    bsToast.show();
    
    // Remove toast after it's hidden
    toast.addEventListener('hidden.bs.toast', function() {
        document.body.removeChild(toast);
    });
}
</script>

<!-- Modals -->
<!-- Quick View Order Modal -->
<div class="modal fade" id="orderModal" tabindex="-1" aria-labelledby="orderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="orderModalLabel">Order Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="orderModalBody">
                <div class="text-center">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p>Loading order details...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <a href="#" id="viewFullOrderBtn" class="btn btn-primary">View Full Details</a>
            </div>
        </div>
    </div>
</div>

<!-- Order Details Modal -->
<div class="modal fade" id="orderDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Order Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6>Customer Information</h6>
                        <div id="customerInfo"></div>
                    </div>
                    <div class="col-md-6">
                        <h6>Order Information</h6>
                        <div id="orderInfo"></div>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-12">
                        <h6>Order Items</h6>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Quantity</th>
                                        <th>Price</th>
                                        <th>Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody id="orderItems"></tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="3" class="text-end"><strong>Total:</strong></td>
                                        <td id="orderTotal"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle view order button clicks
    const viewButtons = document.querySelectorAll('.view-order');
    viewButtons.forEach(button => {
        button.addEventListener('click', function() {
            const orderId = this.getAttribute('data-order-id');
            
            // Fetch order details
            fetch(`get_order_details.php?id=${orderId}`)
                .then(response => response.json())
                .then(data => {
                    // Update customer information
                    document.getElementById('customerInfo').innerHTML = `
                        <p><strong>Name:</strong> ${data.user_name || 'N/A'}</p>
                        <p><strong>Email:</strong> ${data.user_email || 'N/A'}</p>
                        <p><strong>Phone:</strong> ${data.user_phone || 'N/A'}</p>
                        <p><strong>Type:</strong> ${data.user_type || 'N/A'}</p>
                    `;
                    
                    // Update order information
                    document.getElementById('orderInfo').innerHTML = `
                        <p><strong>Order ID:</strong> #${data.id}</p>
                        <p><strong>Date:</strong> ${new Date(data.order_date).toLocaleString()}</p>
                        <p><strong>Status:</strong> ${data.status}</p>
                    `;
                    
                    // Update order items
                    const itemsHtml = data.items.map(item => `
                        <tr>
                            <td>${item.food_name}</td>
                            <td>${item.quantity}</td>
                            <td>$${parseFloat(item.price).toFixed(2)}</td>
                            <td>$${(parseFloat(item.price) * item.quantity).toFixed(2)}</td>
                        </tr>
                    `).join('');
                    document.getElementById('orderItems').innerHTML = itemsHtml;
                    
                    // Update total
                    document.getElementById('orderTotal').innerHTML = `$${parseFloat(data.total_amount).toFixed(2)}`;
                })
                .catch(error => {
                    console.error('Error fetching order details:', error);
                    alert('Error loading order details. Please try again.');
                });
        });
    });
});
</script>

</script>

</body>
</html>