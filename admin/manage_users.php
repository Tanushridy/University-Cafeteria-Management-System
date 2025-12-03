<?php
session_start();
require_once '../includes/db_connect.php';
include_once 'auth_check.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['role'] != 'admin') {
    header('Location: admin.php');
    exit();
}

// Handle user deletion
if (isset($_GET['delete'])) {
    $id = filter_var($_GET['delete'], FILTER_SANITIZE_NUMBER_INT);
    if ($id != $_SESSION['user_id']) { // Prevent admin from deleting themselves
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
        $stmt->execute([$id]);
        header('Location: manage_users.php?msg=deleted');
        exit();
    }
}

// Get search query
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build the base query for students
$studentQuery = "SELECT u.*, 
    COUNT(DISTINCT o.id) as total_orders,
    COUNT(DISTINCT r.id) as total_reviews,
    COUNT(DISTINCT d.id) as total_discounts
    FROM users u 
    LEFT JOIN orders o ON u.id = o.user_id 
    LEFT JOIN reviews r ON u.email = r.email 
    LEFT JOIN discount_usage d ON u.id = d.user_id 
    WHERE u.role = 'student'";

// Build the base query for normal users
$userQuery = "SELECT u.*, 
    COUNT(DISTINCT o.id) as total_orders,
    COUNT(DISTINCT r.id) as total_reviews,
    COUNT(DISTINCT d.id) as total_discounts
    FROM users u 
    LEFT JOIN orders o ON u.id = o.user_id 
    LEFT JOIN reviews r ON u.email = r.email 
    LEFT JOIN discount_usage d ON u.id = d.user_id 
    WHERE u.role = 'normal'";

// Add search condition if search query exists
if (!empty($search)) {
    $searchCondition = " AND (u.email LIKE :search OR u.username LIKE :search)";
    $searchParam = "%$search%";
    $studentQuery .= $searchCondition;
    $userQuery .= $searchCondition;
}

// Add group by and order by
$studentQuery .= " GROUP BY u.id ORDER BY u.created_at DESC";
$userQuery .= " GROUP BY u.id ORDER BY u.created_at DESC";

// Execute queries
$stmt = $pdo->prepare($studentQuery);
if (!empty($search)) {
    $stmt->bindParam(':search', $searchParam);
}
$stmt->execute();
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare($userQuery);
if (!empty($search)) {
    $stmt->bindParam(':search', $searchParam);
}
$stmt->execute();
$normalUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Debug information
if (empty($normalUsers)) {
    echo '<!-- Debug: No normal users found -->';
    error_log('Debug - Normal Users Query: ' . $userQuery);
    error_log('Debug - Normal Users Count: 0');
} else {
    error_log('Debug - Normal Users Count: ' . count($normalUsers));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <title>Manage Users - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>

<nav class="navbar navbar-light bg-light d-md-none fixed-top">
    <div class="container-fluid">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <a class="navbar-brand" href="index.php">Admin Dashboard</a>
    </div>
</nav>

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>

        <main class="col-md-9 col-lg-10 ms-sm-auto px-md-4 main-content">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Manage Users</h1>
            </div>

            <?php if (isset($_GET['msg'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php 
                    switch($_GET['msg']) {
                        case 'deleted': echo 'User deleted successfully!'; break;
                        case 'updated': echo 'User updated successfully!'; break;
                    }
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Search Form -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-8">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="text" name="search" class="form-control" placeholder="Search by email or username" value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary">Search</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tabs -->
            <ul class="nav nav-tabs mb-4" id="userTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="students-tab" data-bs-toggle="tab" data-bs-target="#students" type="button" role="tab">
                        <i class="fas fa-user-graduate me-2"></i>Students
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="normal-users-tab" data-bs-toggle="tab" data-bs-target="#normal-users" type="button" role="tab">
                        <i class="fas fa-users me-2"></i>Normal Users
                    </button>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content" id="userTabsContent">
                <!-- Students Tab -->
                <div class="tab-pane fade show active" id="students" role="tabpanel">
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Username</th>
                                            <th>Joined</th>
                                            <th>Orders</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($students as $student): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                            <td><?php echo htmlspecialchars($student['email']); ?></td>
                                            <td><?php echo htmlspecialchars($student['username']); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($student['created_at'])); ?></td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-info" onclick="viewOrderHistory(<?php echo $student['id']; ?>)">
                                                    <i class="fas fa-history"></i> View Orders
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Normal Users Tab -->
                <div class="tab-pane fade" id="normal-users" role="tabpanel">
                    <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                                <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Username</th>
                                    <th>Joined</th>
                                            <th>Orders</th>
                                </tr>
                            </thead>
                            <tbody>
                                        <?php foreach ($normalUsers as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                                <button type="button" class="btn btn-sm btn-info" onclick="viewOrderHistory(<?php echo $user['id']; ?>)">
                                                    <i class="fas fa-history"></i> View Orders
                                                </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Order History Modal -->
<div class="modal fade" id="orderHistoryModal" tabindex="-1" aria-labelledby="orderHistoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="orderHistoryModalLabel">Order History</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="orderHistoryContent">
                    <!-- Order history will be loaded here -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Order Details Modal -->
<div class="modal fade" id="orderDetailsModal" tabindex="-1" aria-labelledby="orderDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="orderDetailsModalLabel">Order Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="orderDetailsContent">
                    <!-- Order details will be loaded here -->
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function viewOrderHistory(userId) {
    // Show loading state
    document.getElementById('orderHistoryContent').innerHTML = '<div class="text-center"><div class="spinner-border" role="status"></div></div>';
    
    // Show the modal
    const modal = new bootstrap.Modal(document.getElementById('orderHistoryModal'));
    modal.show();

    // Fetch order history
    fetch(`get_user_orders.php?user_id=${userId}`)
        .then(response => response.json())
        .then(data => {
            let html = '';
            if (data.orders.length === 0) {
                html = '<div class="alert alert-info">No orders found for this user.</div>';
            } else {
                html = '<div class="table-responsive"><table class="table">';
                html += '<thead><tr><th>Order ID</th><th>Date</th><th>Status</th><th>Total</th><th>Details</th></tr></thead><tbody>';
                
                data.orders.forEach(order => {
                    html += `<tr>
                        <td>#${order.id}</td>
                        <td>${new Date(order.order_date).toLocaleDateString()}</td>
                        <td><span class="badge bg-${getStatusColor(order.status)}">${order.status}</span></td>
                        <td>$${parseFloat(order.total_amount).toFixed(2)}</td>
                        <td><button class="btn btn-sm btn-primary" onclick="viewOrderDetails(${order.id})">View Details</button></td>
                    </tr>`;
                });
                
                html += '</tbody></table></div>';
            }
            document.getElementById('orderHistoryContent').innerHTML = html;
        })
        .catch(error => {
            document.getElementById('orderHistoryContent').innerHTML = '<div class="alert alert-danger">Error loading order history.</div>';
        });
}

function getStatusColor(status) {
    const colors = {
        'pending': 'warning',
        'processing': 'info',
        'completed': 'success',
        'cancelled': 'danger'
    };
    return colors[status.toLowerCase()] || 'secondary';
}

function viewOrderDetails(orderId) {
    // Show loading state
    document.getElementById('orderDetailsContent').innerHTML = '<div class="text-center"><div class="spinner-border" role="status"></div></div>';
    
    // Show the modal
    const modal = new bootstrap.Modal(document.getElementById('orderDetailsModal'));
    modal.show();

    // Fetch order details using jQuery AJAX
    $.ajax({
        url: 'get_order_details.php',
        type: 'GET',
        data: { id: orderId },
        dataType: 'json',
        success: function(data) {
            let html = '';
            if (data.error) {
                html = `<div class="alert alert-danger">${data.error}</div>`;
            } else {
                // Order Information
                html = `
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6>Order Information</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th>Order ID:</th>
                                    <td>#${data.id}</td>
                                </tr>
                                <tr>
                                    <th>Date:</th>
                                    <td>${new Date(data.order_date).toLocaleString()}</td>
                                </tr>
                                <tr>
                                    <th>Status:</th>
                                    <td><span class="badge bg-${getStatusColor(data.status)}">${data.status}</span></td>
                                </tr>
                                <tr>
                                    <th>Payment Method:</th>
                                    <td>${data.payment_method}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6>Customer Information</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th>Name:</th>
                                    <td>${data.full_name}</td>
                                </tr>
                                <tr>
                                    <th>Email:</th>
                                    <td>${data.email}</td>
                                </tr>
                                <tr>
                                    <th>Phone:</th>
                                    <td>${data.phone}</td>
                                </tr>
                                <tr>
                                    <th>Address:</th>
                                    <td>${data.address}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                `;

                // Order Items
                html += `
                    <h6>Order Items</h6>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Quantity</th>
                                    <th>Price</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                `;

                data.items.forEach(item => {
                    html += `
                        <tr>
                            <td>${item.name}</td>
                            <td>${item.quantity}</td>
                            <td>$${parseFloat(item.price).toFixed(2)}</td>
                            <td>$${parseFloat(item.total).toFixed(2)}</td>
                        </tr>
                    `;
                });

                // Order Summary
                html += `
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-end"><strong>Subtotal:</strong></td>
                                    <td>$${parseFloat(data.subtotal).toFixed(2)}</td>
                                </tr>
                                <tr>
                                    <td colspan="3" class="text-end"><strong>Tax:</strong></td>
                                    <td>$${parseFloat(data.tax).toFixed(2)}</td>
                                </tr>
                                <tr>
                                    <td colspan="3" class="text-end"><strong>Total:</strong></td>
                                    <td>$${parseFloat(data.total_amount).toFixed(2)}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                `;
            }
            document.getElementById('orderDetailsContent').innerHTML = html;
        },
        error: function(xhr, status, error) {
            document.getElementById('orderDetailsContent').innerHTML = '<div class="alert alert-danger">Error loading order details.</div>';
        }
    });
}
</script>
</body>
</html>