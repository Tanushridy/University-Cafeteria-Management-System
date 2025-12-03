<?php
session_start();
require_once '../includes/db_connect.php';
include_once 'auth_check.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: admin.php');
    exit();
}

// Handle order status update
if (isset($_POST['update_status'])) {
    $order_id = filter_var($_POST['order_id'], FILTER_SANITIZE_NUMBER_INT);
    $new_status = filter_var($_POST['status'], FILTER_SANITIZE_STRING);
    
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    if ($stmt->execute([$new_status, $order_id])) {
        header('Location: manage_orders.php?msg=updated');
    } else {
        header('Location: manage_orders.php?error=update_failed');
    }
    exit();
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';


$query = "
    SELECT o.*, 
        u.full_name as customer_name, 
        u.email as customer_email,
        u.phone as customer_phone,
        CASE 
            WHEN u.role = 'guest' THEN 'Guest'
            WHEN u.role = 'student' THEN 'Student'
            ELSE 'Registered'
        END as user_type
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id
    WHERE 1=1
";

// Add status filter
if ($status_filter !== 'all') {
    $query .= " AND o.status = :status";
}

$query .= " ORDER BY o.order_date DESC";

// Prepare and execute the query
$stmt = $pdo->prepare($query);

if ($status_filter !== 'all') {
    $stmt->bindParam(':status', $status_filter, PDO::PARAM_STR);
}

$stmt->execute();
$orders = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>

<nav class="navbar navbar-light bg-light d-md-none fixed-top">
    <div class="container-fluid">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <a class="navbar-brand" href="index.php">Admin Dashboard</a>
    </div>
</nav>

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>

        <main class="col-md-9 col-lg-10 ms-sm-auto px-md-4 main-content fade-in">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Manage Orders</h1>
            </div>

            <?php if (isset($_GET['msg']) && $_GET['msg'] == 'updated'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    Order status updated successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php 
                    switch($_GET['error']) {
                        case 'update_failed': echo 'Failed to update order status. Please try again.'; break;
                        default: echo 'An error occurred. Please try again.';
                    }
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Filter Section -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">Filter by Status</label>
                            <select name="status" class="form-select">
                                <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Orders</option>
                                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="processing" <?php echo $status_filter === 'processing' ? 'selected' : ''; ?>>Processing</option>
                                <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-filter me-1"></i> Filter
                            </button>
                        </div>
                        <?php if($status_filter !== 'all'): ?>
                        <div class="col-md-2">
                            <a href="manage_orders.php" class="btn btn-outline-secondary w-100">
                                <i class="fas fa-times me-1"></i> Clear
                            </a>
                        </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Date</th>
                                    <th>Customer</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>#<?php echo $order['id']; ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($order['order_date'])); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($order['customer_name'] ?? 'Guest User'); ?></strong>
                                        <span class="badge bg-<?php echo $order['user_type'] == 'Registered' ? 'primary' : ($order['user_type'] == 'Student' ? 'info' : 'secondary'); ?> ms-1">
                                            <?php echo $order['user_type']; ?>
                                        </span>
                                        <br>
                                        <small>
                                            <?php echo htmlspecialchars($order['customer_email'] ?? 'No email'); ?><br>
                                            <?php echo htmlspecialchars($order['customer_phone'] ?? 'No phone'); ?>
                                        </small>
                                    </td>
                                    <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            if ($order['status'] == 'pending') echo 'warning';
                                            elseif ($order['status'] == 'processing') echo 'info';
                                            elseif ($order['status'] == 'completed') echo 'success';
                                            elseif ($order['status'] == 'cancelled') echo 'danger';
                                            else echo 'secondary';
                                        ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-info view-order" data-order-id="<?php echo $order['id']; ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-primary update-status" data-order-id="<?php echo $order['id']; ?>" data-status="<?php echo $order['status']; ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if (empty($orders)): ?>
                                <tr>
                                    <td colspan="7" class="text-center">No orders found.</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Order Details Modal -->
<div class="modal fade" id="orderDetailsModal" tabindex="-1" aria-labelledby="orderDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="orderDetailsModalLabel">Order Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6>Order Information</h6>
                        <div id="orderInfo"></div>
                    </div>
                    <div class="col-md-6">
                        <h6>Customer Information</h6>
                        <div id="customerInfo"></div>
                    </div>
                </div>
                <hr>
                <h6>Order Items</h6>
                <div id="orderItems"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="printOrderBtn">
                    <i class="fas fa-print"></i> Print Order
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Update Status Modal -->
<div class="modal fade" id="updateStatusModal" tabindex="-1" aria-labelledby="updateStatusModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="updateStatusModalLabel">Update Order Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="order_id" id="status_order_id">
                    <div class="mb-3">
                        <label for="status" class="form-label">Order Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="pending">Pending</option>
                            <option value="processing">Processing</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    // View order details
    $('.view-order').click(function() {
        const orderId = $(this).data('order-id');
        
        // Make AJAX request to get order details
        $.ajax({
            url: 'get_order_details.php',
            type: 'GET',
            data: { id: orderId },
            dataType: 'json',
            success: function(data) {
                // Update order info
                document.getElementById('orderInfo').innerHTML = `
                <p><strong>Order ID:</strong> #${data.id}</p>
                <p><strong>Date:</strong> ${data.order_date}</p>
                <p><strong>Status:</strong> <span class="badge bg-${getStatusBadgeClass(data.status)}">${capitalizeFirstLetter(data.status)}</span></p>
                <p><strong>Total:</strong> $${parseFloat(data.total_amount).toFixed(2)}</p>
                <p><strong>Payment Method:</strong> ${data.payment_method || 'N/A'}</p>
                `;
                
                // Update customer information
                document.getElementById('customerInfo').innerHTML = `
                <p><strong>Name:</strong> ${data.customer_name || 'Guest User'}</p>
                <p><strong>Email:</strong> ${data.customer_email || 'N/A'}</p>
                <p><strong>Phone:</strong> ${data.customer_phone || 'N/A'}</p>
                <p><strong>Type:</strong> ${data.user_type}</p>
                `;
                
                // Update order items
                let itemsHtml = '<div class="table-responsive"><table class="table table-sm">';
                itemsHtml += '<thead><tr><th>Item</th><th>Price</th><th>Quantity</th><th>Subtotal</th></tr></thead><tbody>';
                
                data.items.forEach(item => {
                    itemsHtml += `<tr>
                        <td>${item.name}</td>
                        <td>$${parseFloat(item.price).toFixed(2)}</td>
                        <td>${item.quantity}</td>
                        <td>$${(parseFloat(item.price) * parseInt(item.quantity)).toFixed(2)}</td>
                    </tr>`;
                });
                
                itemsHtml += '</tbody></table></div>';
                document.getElementById('orderItems').innerHTML = itemsHtml;
                
                // Show the modal
                $('#orderDetailsModal').modal('show');
            },
            error: function() {
                alert('Error fetching order details. Please try again.');
            }
        });
    });
    
    // Update status modal
    $('.update-status').click(function() {
        const orderId = $(this).data('order-id');
        const currentStatus = $(this).data('status');
        
        $('#status_order_id').val(orderId);
        $('#status').val(currentStatus);
        $('#updateStatusModal').modal('show');
    });
    
    // Print order button
    $('#printOrderBtn').click(function() {
        const modalContent = document.getElementById('orderDetailsModal').innerHTML;
        const printWindow = window.open('', '', 'height=500,width=800');
        printWindow.document.write('<html><head><title>Print Order</title>');
        printWindow.document.write('<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">');
        printWindow.document.write('</head><body>');
        printWindow.document.write('<div class="container py-5">');
        printWindow.document.write('<h1 class="mb-4">Order Details</h1>');
        printWindow.document.write($('.modal-body').html());
        printWindow.document.write('</div></body></html>');
        printWindow.document.close();
        printWindow.focus();
        setTimeout(function() {
            printWindow.print();
            printWindow.close();
        }, 250);
    });
    
    // Helper functions
    function getStatusBadgeClass(status) {
        switch(status) {
            case 'pending': return 'warning';
            case 'processing': return 'info';
            case 'completed': return 'success';
            case 'cancelled': return 'danger';
            default: return 'secondary';
        }
    }
    
    function capitalizeFirstLetter(string) {
        return string.charAt(0).toUpperCase() + string.slice(1);
    }
});
</script>

</body>
</html>