<?php
session_start();
include 'includes/head.php';
require_once('includes/db_connect.php');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user information
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Get order history
$order_stmt = $conn->prepare("
    SELECT o.*, COUNT(oi.id) as total_items 
    FROM orders o 
    LEFT JOIN order_items oi ON o.id = oi.order_id 
    WHERE o.user_id = ? 
    GROUP BY o.id 
    ORDER BY o.order_date DESC
");
$order_stmt->bind_param("i", $user_id);
$order_stmt->execute();
$result = $order_stmt->get_result();
$orders = [];
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}
$order_stmt->close();

// Initialize message variables
$success = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = sanitizeInput($_POST['full_name']);
    $email = sanitizeInput($_POST['email']);
    $phone = sanitizeInput($_POST['phone']);
    
    // Update user information
    $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?");
    $stmt->bind_param("sssi", $full_name, $email, $phone, $user_id);
    
    if ($stmt->execute()) {
        $success = "Profile updated successfully";
        // Update session variables
        $_SESSION['full_name'] = $full_name;
        $_SESSION['email'] = $email;
        
        // Refresh user data
        $refresh_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
        $refresh_stmt->bind_param("i", $user_id);
        $refresh_stmt->execute();
        $result = $refresh_stmt->get_result();
        $user = $result->fetch_assoc();
        $refresh_stmt->close();
    } else {
        $error = "Error updating profile";
    }
    $stmt->close();
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_new_password = $_POST['confirm_new_password'];
    
    // Validate input
    if (empty($current_password) || empty($new_password) || empty($confirm_new_password)) {
        $error = "All password fields are required";
    } elseif ($new_password !== $confirm_new_password) {
        $error = "New passwords do not match";
    } elseif (strlen($new_password) < 6) {
        $error = "New password must be at least 6 characters long";
    } else {
        // Verify current password
        $pw_stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $pw_stmt->bind_param("i", $user_id);
        $pw_stmt->execute();
        $result = $pw_stmt->get_result();
        $user_data = $result->fetch_assoc();
        $user_password = $user_data['password'];
        $pw_stmt->close();
        
        if (password_verify($current_password, $user_password)) {
            // Update password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $update_stmt->bind_param("si", $hashed_password, $user_id);
            
            if ($update_stmt->execute()) {
                $success = "Password changed successfully";
            } else {
                $error = "Error changing password";
            }
            
            $update_stmt->close();
        } else {
            $error = "Current password is incorrect";
        }
    }
}

// Handle account deletion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_account'])) {
    $password = $_POST['password'];
    $user_id = $_SESSION['user_id'];
    
    // Verify password
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user_data = $result->fetch_assoc();
    $stmt->close();
    
    if ($result->num_rows > 0 && password_verify($password, $user_data['password'])) {
        // Delete related records first (order items, orders, etc.)
        $conn->begin_transaction();
        
        try {
            // Delete order items
            $stmt = $conn->prepare("DELETE oi FROM order_items oi 
                                    JOIN orders o ON oi.order_id = o.id 
                                    WHERE o.user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->close();
            
            // Delete orders
            $stmt = $conn->prepare("DELETE FROM orders WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->close();
            
            // Check if food_reviews table exists and if it has a user_id column
            $check_table = $conn->query("SHOW TABLES LIKE 'food_reviews'");
            if ($check_table->num_rows > 0) {
                // Check for the correct column name for user reference
                $columns = $conn->query("SHOW COLUMNS FROM food_reviews");
                $user_column = null;
                while ($col = $columns->fetch_assoc()) {
                    if ($col['Field'] === 'user_id') {
                        $user_column = 'user_id';
                        break;
                    } else if ($col['Field'] === 'user') {
                        $user_column = 'user';
                        break;
                    } else if ($col['Field'] === 'user_reference') {
                        $user_column = 'user_reference';
                        break;
                    }
                }
                
                // Delete reviews if the user column was found
                if ($user_column) {
                    $stmt = $conn->prepare("DELETE FROM food_reviews WHERE $user_column = ?");
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $stmt->close();
                }
            }
            
            // Delete user account
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->close();
            
            $conn->commit();
            
            // Clear session and redirect to home
            session_unset();
            session_destroy();
            header("Location: index.php?message=account_deleted");
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to delete account: " . $e->getMessage();
        }
    } else {
        $error = "Incorrect password. Account deletion failed.";
    }
}

// Get cart count for navbar
$cartCount = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

// Include navigation bar
include 'includes/navbar.php';
?>

<!-- Custom CSS -->
<style>
    /* Color variables */
    
    /* Profile section styling */
    .profile-section {
        background-color: #f8f9fa;
        min-height: calc(100vh - 160px);
        padding-top: 10rem ;
        padding-bottom: 10rem;
    }
    
    /* Profile sidebar */
    .profile-sidebar {
        transition: all 0.3s ease;
    }
    
    .profile-sidebar .card:hover {
        box-shadow: var(--hover-shadow);
    }
    
    .profile-avatar {
        width: 120px;
        height: 120px;
        border: 4px solid #fff;
        box-shadow: 0 0 10px rgba(0,0,0,0.1);
        transition: all 0.3s ease;
    }
    
    .profile-avatar:hover {
        transform: scale(1.05);
    }
    
    /* Custom list group styling */
    .custom-list-group .list-group-item {
        border-left: 3px solid transparent;
        padding: 0.75rem 1.25rem;
        margin-bottom: 3px;
        transition: all 0.3s ease;
    }
    
    .custom-list-group .list-group-item:hover {
        background-color: #f1f1f1;
        border-left: 3px solid var(--primary-color);
    }
    
    .custom-list-group .list-group-item.active {
        background-color: #fff;
        color: var(--primary-color);
        border-left: 3px solid var(--primary-color);
        font-weight: 500;
    }
    
    .custom-list-group .list-group-item.active i {
        color: var(--primary-color);
    }
    
    /* Card styling */
    .custom-card {
        border: none;
        border-radius: 0.5rem;
        overflow: hidden;
        transition: all 0.3s ease;
    }
    
    .custom-card:hover {
        box-shadow: var(--hover-shadow);
    }
    
    .card-header {
        border-bottom: 1px solid var(--border-color);
        padding: 1rem 1.25rem;
    }
    
    /* Form controls */
    .form-control {
        border-radius: 0.375rem;
        padding: 0.625rem 0.75rem;
        border: 1px solid var(--border-color);
        transition: all 0.3s ease;
    }
    
    .form-control:focus {
        box-shadow: 0 0 0 0.2rem rgba(217, 83, 79, 0.25);
        border-color: var(--primary-color);
    }
    
    /* Buttons */
    .btn-danger {
        background-color: var(--primary-color);
        border-color: var(--primary-color);
        box-shadow: none;
        transition: all 0.3s ease;
    }
    
    .btn-danger:hover, .btn-danger:focus {
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    }
    
    /* Table styling */
    .table-hover tbody tr:hover {
        background-color: rgba(217, 83, 79, 0.075);
    }
    
    .custom-table th {
        font-weight: 500;
        text-transform: uppercase;
        font-size: 0.8rem;
        letter-spacing: 0.5px;
    }
    
    /* Order status badges */
    .badge-pending {
        background-color: #ffc107;
        color: #212529;
    }
    
    .badge-processing {
        background-color: #17a2b8;
    }
    
    .badge-completed {
        background-color: #28a745;
    }
    
    .badge-cancelled {
        background-color: #dc3545;
    }
    
    /* Animations */
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    
    .fade-in {
        animation: fadeIn 0.5s ease-in-out;
    }
    
    /* Alert styling */
    .alert {
        border-radius: 0.5rem;
        border: none;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    }
    
    .alert-success {
        background-color: #d4edda;
        color: #155724;
    }
    
    .alert-danger {
        background-color: #f8d7da;
        color: #721c24;
    }
    
    /* Action buttons */
    .action-btn {
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        transition: all 0.3s ease;
    }
    
    .action-btn:hover {
        transform: translateY(-2px);
    }
    
    /* Password strength indicator */
    .password-strength {
        height: 5px;
        margin-top: 5px;
        border-radius: 5px;
        transition: all 0.3s ease;
    }
    
    /* Modal customization */
    .modal-content {
        border: none;
        border-radius: 0.5rem;
        overflow: hidden;
    }
    
    /* Order details section */
    .order-info-section {
        background-color: #f8f9fa;
        border-radius: 0.5rem;
        padding: 1rem;
        margin-bottom: 1rem;
    }
</style>

<!-- Profile Section -->
<section class="profile-section py-9 fade-in">
    <div class="container">
        <!-- Alerts -->
        <?php if (!empty($success)): ?>
            <div class="alert alert-success alert-dismissible fade show mb-4">
                <div class="d-flex align-items-center">
                    <i class="fas fa-check-circle me-3 fa-lg"></i>
                    <div>
                        <strong>Success!</strong> <?php echo $success; ?>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-4">
                <div class="d-flex align-items-center">
                    <i class="fas fa-exclamation-circle me-3 fa-lg"></i>
                    <div>
                        <strong>Error!</strong> <?php echo $error; ?>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-3 mb-4">
                <div class="profile-sidebar">
                    <div class="card custom-card shadow-sm mb-4">
                        <div class="card-body text-center p-4">
                            <div class="position-relative mx-auto mb-3" style="display: flex; justify-content: center;">

                                <div class="rounded-circle profile-avatar d-flex align-items-center justify-content-center bg-light">
                                    <i class="fas fa-user-alt fa-4x text-secondary"></i>
                                </div>
                                <span class="position-absolute bottom-0 end-0 bg-success rounded-circle p-1" style="width: 16px; height: 16px; border: 2px solid #fff;"></span>
                            </div>
                            <h5 class="mb-1"><?php echo htmlspecialchars($user['full_name']); ?></h5>
                            <p class="text-muted mb-3"><?php echo htmlspecialchars($user['email']); ?></p>
                            <p class="mb-3">
                                <span class="badge text-bg-light text-muted">
                                    <i class="fas fa-map-marker-alt me-1"></i> 
                                    <?php echo !empty($user['address']) ? substr(htmlspecialchars($user['address']), 0, 20) . '...' : 'No address set'; ?>
                                </span>
                            </p>
                            <div class="d-grid">
                                <a href="logout.php" class="btn btn-sm btn-outline-danger">
                                    <i class="fas fa-sign-out-alt me-2"></i> Logout
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="custom-list-group list-group shadow-sm">
                        <a href="#profile" class="list-group-item list-group-item-action active" data-bs-toggle="list">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-user-circle me-3"></i>
                                <span>Profile</span>
                </div>
                    </a>
                    <a href="#orders" class="list-group-item list-group-item-action" data-bs-toggle="list">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-shopping-bag me-3"></i>
                                <span>Order History</span>
                                <span class="ms-auto badge rounded-pill text-bg-danger"><?php echo count($orders); ?></span>
                            </div>
                    </a>
                    <a href="#settings" class="list-group-item list-group-item-action" data-bs-toggle="list">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-cog me-3"></i>
                                <span>Settings</span>
                            </div>
                        </a>
                    </div>
                    
                    <!-- Account Summary Card -->
                    <div class="card custom-card shadow-sm mt-4">
                        <div class="card-body">
                            <h6 class="mb-3">Account Summary</h6>
                            <div class="d-flex align-items-center mb-3">
                                <div class="bg-light rounded-circle p-2 me-3">
                                    <i class="fas fa-shopping-bag text-danger"></i>
                                </div>
                                <div>
                                    <small class="text-muted d-block">Total Orders</small>
                                    <span class="fw-medium"><?php echo count($orders); ?></span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center mb-3">
                                <div class="bg-light rounded-circle p-2 me-3">
                                    <i class="fas fa-calendar-alt text-danger"></i>
                                </div>
                                <div>
                                    <small class="text-muted d-block">Member Since</small>
                                    <span class="fw-medium"><?php echo date('M Y', strtotime($user['created_at'] ?? date('Y-m-d'))); ?></span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center">
                                <div class="bg-light rounded-circle p-2 me-3">
                                    <i class="fas fa-shopping-cart text-danger"></i>
                                </div>
                                <div>
                                    <small class="text-muted d-block">Cart Items</small>
                                    <span class="fw-medium"><?php echo $cartCount; ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-lg-9">
                <div class="tab-content">
                    <!-- Profile Tab -->
                    <div class="tab-pane fade show active" id="profile">
                        <div class="card custom-card shadow-sm">
                            <div class="card-header bg-white">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-user-edit me-2 text-danger"></i>
                                <h5 class="mb-0">Personal Information</h5>
                                </div>
                            </div>
                            <div class="card-body p-4">
                                <form method="POST" action="">
                                    <div class="row g-3 mb-4">
                                        <div class="col-md-6">
                                            <label for="full_name" class="form-label">Full Name</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light border-end-0">
                                                    <i class="fas fa-user text-muted"></i>
                                                </span>
                                                <input type="text" class="form-control border-start-0" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" placeholder="Enter your full name">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="email" class="form-label">Email</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light border-end-0">
                                                    <i class="fas fa-envelope text-muted"></i>
                                                </span>
                                                <input type="email" class="form-control border-start-0" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" placeholder="Enter your email">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="phone" class="form-label">Phone</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light border-end-0">
                                                    <i class="fas fa-phone-alt text-muted"></i>
                                                </span>
                                                <input type="text" class="form-control border-start-0" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" placeholder="Enter your phone number">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="username" class="form-label">Username</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light border-end-0">
                                                    <i class="fas fa-at text-muted"></i>
                                                </span>
                                                <input type="text" class="form-control border-start-0 bg-light" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                            </div>
                                            <small class="text-muted">Username cannot be changed</small>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-end">
                                        <button type="submit" name="update_profile" class="btn btn-danger">
                                            <i class="fas fa-save me-2"></i> Save Changes
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Orders Tab -->
                    <div class="tab-pane fade" id="orders">
                        <div class="card custom-card shadow-sm">
                            <div class="card-header bg-white">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-shopping-bag me-2 text-danger"></i>
                                <h5 class="mb-0">Order History</h5>
                                    </div>

                                </div>
                            </div>
                            <div class="card-body p-0">
                                <?php if (count($orders) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover custom-table mb-0">
                                            <thead>
                                                <tr class="table-light">
                                                    <th class="ps-4">Order ID</th>
                                                    <th>Date</th>
                                                    <th>Items</th>
                                                    <th>Total</th>
                                                    <th>Status</th>
                                    
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($orders as $order): ?>
                                                    <tr>
                                                        <td class="ps-4 fw-medium">#<?php echo $order['id']; ?></td>
                                                        <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                                                        <td>
                                                            <span class="badge rounded-pill text-bg-light">
                                                                <?php echo $order['total_items']; ?> items
                                                            </span>
                                                        </td>
                                                        <td class="fw-medium">$<?php echo number_format($order['total_amount'], 2); ?></td>
                                                        <td>
                                                            <?php 
                                                            $status_class = '';
                                                            switch ($order['status']) {
                                                                case 'pending':
                                                                    $status_class = 'badge-pending';
                                                                    $icon = 'clock';
                                                                    break;
                                                                case 'processing':
                                                                    $status_class = 'badge-processing';
                                                                    $icon = 'spinner';
                                                                    break;
                                                                case 'completed':
                                                                    $status_class = 'badge-completed';
                                                                    $icon = 'check-circle';
                                                                    break;
                                                                case 'cancelled':
                                                                    $status_class = 'badge-cancelled';
                                                                    $icon = 'times-circle';
                                                                    break;
                                                                default:
                                                                    $status_class = 'badge-secondary';
                                                                    $icon = 'info-circle';
                                                            }
                                                            ?>
                                                            <span class="badge rounded-pill <?php echo $status_class; ?>">
                                                                <i class="fas fa-<?php echo $icon; ?> me-1"></i>
                                                                <?php echo ucfirst($order['status']); ?>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center p-5">
                                        <img src="assets/img/empty-order.svg" alt="No Orders" class="img-fluid mb-3" style="max-width: 150px;">
                                        <h5>No Orders Yet</h5>
                                        <p class="text-muted">You haven't placed any orders yet.</p>
                                        <a href="menu.php" class="btn btn-danger">
                                            <i class="fas fa-shopping-cart me-2"></i> Start Shopping
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Settings Tab -->
                    <div class="tab-pane fade" id="settings">
                        <div class="card custom-card shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-key me-2 text-danger"></i>
                                    <h5 class="mb-0">Change Password</h5>
                                </div>
                            </div>
                            <div class="card-body p-4">
                                <form method="POST" action="" id="passwordForm">
                                    <div class="mb-3">
                                        <label for="current_password" class="form-label">Current Password</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0">
                                                <i class="fas fa-lock text-muted"></i>
                                            </span>
                                            <input type="password" class="form-control border-start-0" id="current_password" name="current_password" required>
                                            <button class="btn btn-outline-secondary toggle-password" type="button" tabindex="-1">
                                                <i class="far fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="new_password" class="form-label">New Password</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0">
                                                <i class="fas fa-key text-muted"></i>
                                            </span>
                                            <input type="password" class="form-control border-start-0" id="new_password" name="new_password" required>
                                            <button class="btn btn-outline-secondary toggle-password" type="button" tabindex="-1">
                                                <i class="far fa-eye"></i>
                                            </button>
                                        </div>
                                        <div class="password-strength mt-2 bg-light"></div>
                                        <small class="text-muted">Password must be at least 6 characters long</small>
                                    </div>
                                    <div class="mb-4">
                                        <label for="confirm_new_password" class="form-label">Confirm New Password</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0">
                                                <i class="fas fa-check-circle text-muted"></i>
                                            </span>
                                            <input type="password" class="form-control border-start-0" id="confirm_new_password" name="confirm_new_password" required>
                                            <button class="btn btn-outline-secondary toggle-password" type="button" tabindex="-1">
                                                <i class="far fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-end">
                                        <button type="submit" name="change_password" class="btn btn-danger">
                                            <i class="fas fa-key me-2"></i> Change Password
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Additional Settings Card -->
                        <div class="card custom-card shadow-sm">
                            <div class="card-header bg-white">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-cog me-2 text-danger"></i>
                                    <h5 class="mb-0">Account Settings</h5>
                                </div>
                            </div>
                            
                                <div class="border-top pt-4">
                                    <div class="d-flex justify-content-between">
                                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">
                                            <i class="fas fa-trash-alt me-2"></i> Delete Account
                                        </button>
                                        <button type="button" class="btn btn-danger" id="saveSettings">
                                            <i class="fas fa-save me-2"></i> Save Settings
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Order Details Modal -->
<div class="modal fade" id="orderDetailsModal" tabindex="-1" aria-labelledby="orderDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="orderDetailsModalLabel">
                    <i class="fas fa-shopping-bag me-2 text-danger"></i> 
                    Order Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="orderModalBody">
                <div class="text-center p-4">
                    <div class="spinner-border text-danger" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2">Loading order details...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Account Modal -->
<div class="modal fade" id="deleteAccountModal" tabindex="-1" aria-labelledby="deleteAccountModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-danger" id="deleteAccountModalLabel">
                    <i class="fas fa-exclamation-triangle me-2"></i> Delete Account
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-4">
                    <i class="fas fa-user-times fa-4x text-danger mb-3"></i>
                    <h5>Are you sure you want to delete your account?</h5>
                    <p class="text-muted">This action cannot be undone. All your data will be permanently deleted.</p>
                </div>
                <form id="deleteAccountForm" method="POST" action="profile.php">
                    <div class="mb-3">
                        <label for="deleteConfirmPassword" class="form-label">Enter your password to confirm</label>
                        <input type="password" class="form-control" id="deleteConfirmPassword" name="password" required>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="confirmDelete" required>
                        <label class="form-check-label" for="confirmDelete">
                            I understand that this action is permanent and cannot be undone
                        </label>
                    </div>
                    <input type="hidden" name="delete_account" value="1">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="deleteAccountForm" class="btn btn-danger" id="confirmDeleteBtn" disabled>
                    <i class="fas fa-trash-alt me-2"></i> Delete Account
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Make sure Bootstrap JS is properly included -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Custom JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Fix for alert close button
    document.querySelectorAll('.alert .btn-close').forEach(button => {
        button.addEventListener('click', function() {
            const alert = this.closest('.alert');
            if (alert) {
                alert.classList.remove('show');
                setTimeout(() => {
                    alert.remove();
                }, 150);
            }
        });
    });
    
    // Initialize Bootstrap tabs
    const tabLinks = document.querySelectorAll('[data-bs-toggle="list"]');
    tabLinks.forEach(function(tabLink) {
        tabLink.addEventListener('click', function(event) {
            event.preventDefault();
            const tabId = this.getAttribute('href');
            const tabElement = document.querySelector(tabId);
            
            // Hide all tab panes
            document.querySelectorAll('.tab-pane').forEach(pane => {
                pane.classList.remove('show', 'active');
            });
            
            // Show the selected tab pane
            tabElement.classList.add('show', 'active');
            
            // Update active state on tabs
            document.querySelectorAll('.list-group-item').forEach(item => {
                item.classList.remove('active');
            });
            this.classList.add('active');
        });
    });
    
    // Toggle password visibility
    const togglePasswordButtons = document.querySelectorAll('.toggle-password');
    togglePasswordButtons.forEach(button => {
        button.addEventListener('click', function() {
            const passwordInput = this.previousElementSibling;
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            // Toggle eye icon
            const icon = this.querySelector('i');
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
        });
    });
    
    // Password strength indicator
    const newPassword = document.getElementById('new_password');
    const passwordStrength = document.querySelector('.password-strength');
    
    if (newPassword && passwordStrength) {
        newPassword.addEventListener('input', function() {
            const value = this.value;
            let strength = 0;
            
            // Calculate password strength
            if (value.length >= 6) strength += 20;
            if (value.length >= 10) strength += 20;
            if (/[A-Z]/.test(value)) strength += 20;
            if (/[0-9]/.test(value)) strength += 20;
            if (/[^A-Za-z0-9]/.test(value)) strength += 20;
            
            // Update strength indicator
            passwordStrength.style.width = strength + '%';
            
            // Set background color based on strength
            if (strength <= 40) {
                passwordStrength.style.backgroundColor = '#dc3545'; // Weak (red)
            } else if (strength <= 80) {
                passwordStrength.style.backgroundColor = '#ffc107'; // Medium (yellow)
            } else {
                passwordStrength.style.backgroundColor = '#28a745'; // Strong (green)
            }
        });
    }
    
    // Password confirmation validation
    const confirmPassword = document.getElementById('confirm_new_password');
    const passwordForm = document.getElementById('passwordForm');
    
    if (confirmPassword && passwordForm && newPassword) {
        passwordForm.addEventListener('submit', function(e) {
            if (newPassword.value !== confirmPassword.value) {
                e.preventDefault();
                alert('Passwords do not match!');
            }
        });
    }

    // Order details modal
    const viewOrderButtons = document.querySelectorAll('.view-order');
    const orderModalBody = document.getElementById('orderModalBody');

    if (viewOrderButtons && orderModalBody) {
        viewOrderButtons.forEach(button => {
            button.addEventListener('click', function() {
                const orderId = this.getAttribute('data-order-id');
                
                // Create and show modal
                const orderDetailsModal = new bootstrap.Modal(document.getElementById('orderDetailsModal'));
                
                // Show loading spinner
                orderModalBody.innerHTML = `
                    <div class="text-center p-4">
                        <div class="spinner-border text-danger" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2">Loading order details...</p>
                    </div>
                `;
                
                orderDetailsModal.show();
                
                // Fetch order details using AJAX
                fetch(`get_order_details.php?id=${orderId}`)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.json();
                    })
                    .then(data => {
                        // Process the response data here and update the modal
                        if (data.error) {
                            orderModalBody.innerHTML = `<div class="alert alert-danger">${data.error}</div>`;
                        } else {
                            displayOrderDetails(data);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        orderModalBody.innerHTML = `
                            <div class="alert alert-danger">
                                Error loading order details. Please try again later.
                                <br>Error: ${error.message}
                            </div>
                        `;
                    });
            });
        });
    }

    // Function to display order details in the modal
    function displayOrderDetails(data) {
        try {
            // Format order date
            const orderDate = new Date(data.order.order_date);
            const formattedDate = orderDate.toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
            
            // Determine status badge class
            let statusClass = '';
            let statusIcon = '';
            switch (data.order.status) {
                case 'pending':
                    statusClass = 'badge-pending';
                    statusIcon = 'clock';
                    break;
                case 'processing':
                    statusClass = 'badge-processing';
                    statusIcon = 'spinner';
                    break;
                case 'completed':
                    statusClass = 'badge-completed';
                    statusIcon = 'check-circle';
                    break;
                case 'cancelled':
                    statusClass = 'badge-cancelled';
                    statusIcon = 'times-circle';
                    break;
                default:
                    statusClass = 'badge-secondary';
                    statusIcon = 'info-circle';
            }
            
            // Generate items HTML
            let itemsHTML = '';
            let subtotal = 0;
            
            data.items.forEach(item => {
                const itemTotal = parseFloat(item.price) * parseInt(item.quantity);
                subtotal += itemTotal;
                
                itemsHTML += `
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-light rounded p-2 me-3">
                                    <img src="assets/img/foods/${item.image || 'placeholder.jpg'}" alt="${item.name}" width="50">
                                </div>
                                <div>
                                    <h6 class="mb-0">${item.name}</h6>
                                    <small class="text-muted">ID: ${item.food_id}</small>
                                </div>
                            </div>
                        </td>
                        <td>$${parseFloat(item.price).toFixed(2)}</td>
                        <td>${item.quantity}</td>
                        <td class="text-end">$${itemTotal.toFixed(2)}</td>
                    </tr>
                `;
            });
            
            // Calculate totals
            const tax = subtotal * 0.08;
            const total = parseFloat(data.order.total_amount);
            
            // Build the order details HTML
            orderModalBody.innerHTML = `
                <div class="order-info-section">
                    <div class="d-flex justify-content-between mb-3">
                        <div>
                            <h6 class="mb-1">Order #${data.order.id}</h6>
                            <p class="text-muted mb-0">Placed on ${formattedDate}</p>
                        </div>
                        <span class="badge rounded-pill ${statusClass}">
                            <i class="fas fa-${statusIcon} me-1"></i> ${data.order.status.charAt(0).toUpperCase() + data.order.status.slice(1)}
                        </span>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="bg-white p-3 rounded shadow-sm">
                                <h6 class="mb-2">Delivery Address</h6>
                                <p class="mb-0">
                                    ${data.order.delivery_address || 'No address provided'}
                                </p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="bg-white p-3 rounded shadow-sm">
                                <h6 class="mb-2">Payment Method</h6>
                                <p class="mb-0">
                                    ${data.order.payment_method || 'Cash on Delivery'}<br>
                                    Total: $${parseFloat(data.order.total_amount).toFixed(2)}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <h6 class="mb-3">Order Items</h6>
                <div class="table-responsive">
                    <table class="table table-hover custom-table">
                        <thead>
                            <tr class="table-light">
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${itemsHTML}
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="3" class="text-end fw-medium">Subtotal:</td>
                                <td class="text-end">$${subtotal.toFixed(2)}</td>
                            </tr>
                            <tr>
                                <td colspan="3" class="text-end fw-medium">Tax (8%):</td>
                                <td class="text-end">$${tax.toFixed(2)}</td>
                            </tr>
                            <tr>
                                <td colspan="3" class="text-end fw-bold">Total:</td>
                                <td class="text-end fw-bold">$${total.toFixed(2)}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            `;
        } catch (error) {
            console.error('Error displaying order details:', error);
            orderModalBody.innerHTML = `
                <div class="alert alert-danger">
                    Error processing order details data.
                    <br>Error: ${error.message}
                </div>
            `;
        }
    }
        
    // Delete account confirmation
    const confirmDeleteCheck = document.getElementById('confirmDelete');
    const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
    const deleteAccountForm = document.getElementById('deleteAccountForm');
    
    if (confirmDeleteCheck && confirmDeleteBtn && deleteAccountForm) {
        // Enable/disable delete button based on checkbox
        confirmDeleteCheck.addEventListener('change', function() {
            confirmDeleteBtn.disabled = !this.checked;
        });
        
        // Extra confirmation on form submission
        deleteAccountForm.addEventListener('submit', function(e) {
            if (!confirm("Are you ABSOLUTELY sure you want to delete your account? This action cannot be undone.")) {
                e.preventDefault();
            }
        });
    }
    
    // Print order details
    const printOrderBtn = document.getElementById('printOrderBtn');
    if (printOrderBtn) {
        printOrderBtn.addEventListener('click', function() {
            const printContents = orderModalBody.innerHTML;
            const originalContents = document.body.innerHTML;
            
            document.body.innerHTML = `
                <div class="p-4">
                    <div class="mb-4 text-center">
                        <h3>Order Details</h3>
                        <p class="text-muted">Thank you for your purchase!</p>
                    </div>
                    ${printContents}
                </div>
            `;
            
            window.print();
            document.body.innerHTML = originalContents;
            location.reload();
        });
    }
    
    // Order history filtering
    const filterOptions = document.querySelectorAll('.filter-option');
    const orderTable = document.querySelector('.custom-table');
    
    if (filterOptions && orderTable) {
        filterOptions.forEach(option => {
            option.addEventListener('click', function(e) {
                e.preventDefault();
                
                try {
                    const filter = this.getAttribute('data-filter');
                    const rows = orderTable.querySelectorAll('tbody tr');
                    
                    if (filter === 'all') {
                        rows.forEach(row => row.style.display = '');
                    } else if (filter === 'newest') {
                        // Sort rows by date (newest first)
                        const sortedRows = Array.from(rows).sort((a, b) => {
                            const dateA = new Date(a.cells[1].innerText);
                            const dateB = new Date(b.cells[1].innerText);
                            return dateB - dateA;
                        });
                        
                        // Re-append rows in the new order
                        const tbody = orderTable.querySelector('tbody');
                        if (tbody) {
                            sortedRows.forEach(row => tbody.appendChild(row));
                        }
                    } else if (filter === 'oldest') {
                        // Sort rows by date (oldest first)
                        const sortedRows = Array.from(rows).sort((a, b) => {
                            const dateA = new Date(a.cells[1].innerText);
                            const dateB = new Date(b.cells[1].innerText);
                            return dateA - dateB;
                        });
                        
                        // Re-append rows in the new order
                        const tbody = orderTable.querySelector('tbody');
                        if (tbody) {
                            sortedRows.forEach(row => tbody.appendChild(row));
                        }
                    } else {
                        // Filter by status
                        rows.forEach(row => {
                            const badgeEl = row.querySelector('.badge');
                            if (badgeEl) {
                                const status = badgeEl.innerText.trim().toLowerCase();
                                if (status === filter) {
                                    row.style.display = '';
                                } else {
                                    row.style.display = 'none';
                                }
                            }
                        });
                    }
                    
                    // Update dropdown button text
                    const dropdownBtn = document.getElementById('orderFilterDropdown');
                    if (dropdownBtn) {
                        dropdownBtn.innerHTML = `<i class="fas fa-filter me-1"></i> ${this.innerText}`;
                    }
                    
                    // Check if no visible rows
                    const visibleRows = Array.from(rows).filter(row => row.style.display !== 'none');
                    const cardBody = orderTable.closest('.card-body');
                    
                    if (visibleRows.length === 0 && cardBody) {
                        const noOrders = document.createElement('div');
                        noOrders.className = 'text-center p-4';
                        noOrders.id = 'noOrdersMessage';
                        noOrders.innerHTML = `
                            <img src="assets/img/empty-order.svg" alt="No Orders" class="img-fluid mb-3" style="max-width: 150px;">
                            <h5>No matching orders found</h5>
                            <p class="text-muted">Try another filter option</p>
                            <button class="btn btn-outline-danger reset-filter">Show All Orders</button>
                        `;
                        
                        // Remove existing no-orders message if any
                        const existingMsg = cardBody.querySelector('#noOrdersMessage');
                        if (existingMsg) {
                            existingMsg.remove();
                        }
                        
                        // Remove table if it's visible
                        const tableWrap = cardBody.querySelector('.table-responsive');
                        if (tableWrap) {
                            tableWrap.style.display = 'none';
                        }
                        
                        cardBody.appendChild(noOrders);
                        
                        // Add event listener to reset button
                        const resetBtn = noOrders.querySelector('.reset-filter');
                        if (resetBtn) {
                            resetBtn.addEventListener('click', function() {
                                rows.forEach(row => row.style.display = '');
                                noOrders.remove();
                                if (tableWrap) {
                                    tableWrap.style.display = '';
                                }
                                if (dropdownBtn) {
                                    dropdownBtn.innerHTML = '<i class="fas fa-filter me-1"></i> Filter';
                                }
                            });
                        }
                    } else {
                        // Show table if it was hidden
                        const tableWrap = cardBody.querySelector('.table-responsive');
                        if (tableWrap) {
                            tableWrap.style.display = '';
                        }
                        
                        // Remove any no-orders message
                        const noOrders = cardBody.querySelector('#noOrdersMessage');
                        if (noOrders) {
                            noOrders.remove();
                        }
                    }
                } catch (error) {
                    console.error('Error filtering orders:', error);
                    alert('Error filtering orders: ' + error.message);
                }
            });
        });
    }
    
    // Save settings button
    const saveSettingsBtn = document.getElementById('saveSettings');
    if (saveSettingsBtn) {
        saveSettingsBtn.addEventListener('click', function() {
            // This would be an AJAX call to your server in a real application
            
            // Show success message
            const alertHTML = `
                <div class="alert alert-success alert-dismissible fade show mb-4">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-check-circle me-3 fa-lg"></i>
                        <div>
                            <strong>Success!</strong> Your settings have been saved.
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            `;
            
            document.querySelector('.container').insertAdjacentHTML('afterbegin', alertHTML);
        });
    }
});
</script> 

<?php include 'includes/footer.php'; ?>