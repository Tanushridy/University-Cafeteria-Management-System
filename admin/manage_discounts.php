<?php
session_start();
require_once '../includes/db_connect.php';
include_once 'auth_check.php';

// Handle adding/editing discounts
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_discount']) || isset($_POST['edit_discount'])) {
        $code = strtoupper(filter_var($_POST['code'], FILTER_SANITIZE_STRING));
        $description = filter_var($_POST['description'], FILTER_SANITIZE_STRING);
        $discount_type = filter_var($_POST['discount_type'], FILTER_SANITIZE_STRING);
        $discount_value = filter_var($_POST['discount_value'], FILTER_VALIDATE_FLOAT);
        $min_order_value = filter_var($_POST['min_order_value'], FILTER_VALIDATE_FLOAT);
        $applies_to = filter_var($_POST['applies_to'], FILTER_SANITIZE_STRING);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $usage_limit = !empty($_POST['usage_limit']) ? filter_var($_POST['usage_limit'], FILTER_VALIDATE_INT) : null;
        
        // Process eligible roles
        $eligible_roles = isset($_POST['eligible_roles']) && is_array($_POST['eligible_roles']) 
            ? implode(',', $_POST['eligible_roles']) 
            : null;
        
        // Process first order only
        $first_order_only = isset($_POST['first_order_only']) ? 1 : 0;
        
        if (isset($_POST['edit_discount'])) {
            $discount_id = filter_var($_POST['discount_id'], FILTER_VALIDATE_INT);
            
            // Update discount
            $stmt = $pdo->prepare("
                UPDATE discounts SET
                code = ?, description = ?, discount_type = ?, discount_value = ?,
                min_order_value = ?, applies_to = ?, is_active = ?, 
                start_date = ?, end_date = ?, usage_limit = ?,
                eligible_roles = ?, first_order_only = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $code, $description, $discount_type, $discount_value, 
                $min_order_value, $applies_to, $is_active, 
                $start_date, $end_date, $usage_limit,
                $eligible_roles, $first_order_only, $discount_id
            ]);
            
            // Delete existing food associations if specific foods
            if ($applies_to === 'specific') {
                $pdo->prepare("DELETE FROM discount_foods WHERE discount_id = ?")->execute([$discount_id]);
                
                // Add selected foods
                if (isset($_POST['food_ids']) && is_array($_POST['food_ids'])) {
                    $stmt = $pdo->prepare("INSERT INTO discount_foods (discount_id, food_id) VALUES (?, ?)");
                    foreach ($_POST['food_ids'] as $food_id) {
                        $stmt->execute([$discount_id, $food_id]);
                    }
                }
            }
            
            header('Location: manage_discounts.php?msg=updated');
            exit();
        } else {
            // Add new discount
            $stmt = $pdo->prepare("
                INSERT INTO discounts 
                (code, description, discount_type, discount_value, min_order_value, 
                applies_to, is_active, start_date, end_date, usage_limit, eligible_roles, first_order_only)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $code, $description, $discount_type, $discount_value, 
                $min_order_value, $applies_to, $is_active, 
                $start_date, $end_date, $usage_limit, $eligible_roles, $first_order_only
            ]);
            
            $discount_id = $pdo->lastInsertId();
            
            // Add specific foods if applicable
            if ($applies_to === 'specific' && isset($_POST['food_ids']) && is_array($_POST['food_ids'])) {
                $stmt = $pdo->prepare("INSERT INTO discount_foods (discount_id, food_id) VALUES (?, ?)");
                foreach ($_POST['food_ids'] as $food_id) {
                    $stmt->execute([$discount_id, $food_id]);
                }
            }
            
            header('Location: manage_discounts.php?msg=added');
            exit();
        }
    } elseif (isset($_POST['delete_discount'])) {
        $discount_id = filter_var($_POST['discount_id'], FILTER_VALIDATE_INT);
        $stmt = $pdo->prepare("DELETE FROM discounts WHERE id = ?");
        $stmt->execute([$discount_id]);
        
        header('Location: manage_discounts.php?msg=deleted');
        exit();
    }
}

// Fetch all foods for selection in the form
$foods = $pdo->query("SELECT id, name, price, category_id FROM foods ORDER BY name")->fetchAll();

// Fetch all discounts
$stmt = $pdo->query("
    SELECT d.*, 
           (SELECT COUNT(*) FROM discount_foods WHERE discount_id = d.id) as food_count,
           (SELECT COUNT(*) FROM user_discounts WHERE discount_id = d.id) as usage_count
    FROM discounts d
    ORDER BY d.created_at DESC
");
$discounts = $stmt->fetchAll();

// Get discount food items for edit form
$discount_foods = [];
if (isset($_GET['edit'])) {
    $discount_id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    $stmt = $pdo->prepare("SELECT food_id FROM discount_foods WHERE discount_id = ?");
    $stmt->execute([$discount_id]);
    $food_items = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $discount_foods = array_flip($food_items); // Convert to associative array for easier checking
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Discounts - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="css/admin.css">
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
        <?php include 'includes/sidebar.php'; ?>

        <main class="col-md-9 col-lg-10 ms-sm-auto px-md-4 main-content fade-in">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Manage Discounts</h1>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#discountModal">
                    <i class="fas fa-plus"></i> Add New Discount
                </button>
            </div>

            <?php if (isset($_GET['msg'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php 
                    switch($_GET['msg']) {
                        case 'added': echo 'Discount added successfully!'; break;
                        case 'updated': echo 'Discount updated successfully!'; break;
                        case 'deleted': echo 'Discount deleted successfully!'; break;
                    }
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="btn-group mb-3" role="group">
                <a href="?filter=all" class="btn btn-outline-secondary<?php echo !isset($_GET['filter']) || $_GET['filter'] === 'all' ? ' active' : ''; ?>">All</a>
                <a href="?filter=active" class="btn btn-outline-secondary<?php echo isset($_GET['filter']) && $_GET['filter'] === 'active' ? ' active' : ''; ?>">Active</a>
                <a href="?filter=upcoming" class="btn btn-outline-secondary<?php echo isset($_GET['filter']) && $_GET['filter'] === 'upcoming' ? ' active' : ''; ?>">Upcoming</a>
                <a href="?filter=expired" class="btn btn-outline-secondary<?php echo isset($_GET['filter']) && $_GET['filter'] === 'expired' ? ' active' : ''; ?>">Expired</a>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Type</th>
                                    <th>Value</th>
                                    <th>Applies To</th>
                                    <th>Date Range</th>
                                    <th>Status</th>
                                    <th>Usage</th>
                                    <th>Role Restrictions</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($discounts as $discount): 
                                    $now = new DateTime();
                                    $start_date = new DateTime($discount['start_date']);
                                    $end_date = new DateTime($discount['end_date']);
                                    
                                    // Apply filter if set
                                    if (isset($_GET['filter'])) {
                                        $filter = $_GET['filter'];
                                        
                                        if ($filter === 'active' && ($now < $start_date || $now > $end_date || !$discount['is_active'])) {
                                            continue;
                                        } elseif ($filter === 'upcoming' && ($now >= $start_date || !$discount['is_active'])) {
                                            continue;
                                        } elseif ($filter === 'expired' && ($now <= $end_date && $discount['is_active'])) {
                                            continue;
                                        }
                                    }
                                    
                                    // Determine status
                                    if (!$discount['is_active']) {
                                        $status = 'Inactive';
                                        $status_class = 'secondary';
                                    } elseif ($now < $start_date) {
                                        $status = 'Upcoming';
                                        $status_class = 'info';
                                    } elseif ($now > $end_date) {
                                        $status = 'Expired';
                                        $status_class = 'danger';
                                    } else {
                                        $status = 'Active';
                                        $status_class = 'success';
                                    }
                                    
                                    // Determine if discount is limited by usage
                                    $usage_limited = $discount['usage_limit'] !== null;
                                    $usage_depleted = $usage_limited && $discount['current_usage'] >= $discount['usage_limit'];
                                    
                                    if ($usage_depleted) {
                                        $status = 'Depleted';
                                        $status_class = 'warning';
                                    }
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($discount['code']); ?></strong></td>
                                    <td>
                                        <?php if ($discount['discount_type'] === 'percentage'): ?>
                                            <span class="badge bg-primary">Percentage</span>
                                        <?php else: ?>
                                            <span class="badge bg-info">Fixed Amount</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($discount['discount_type'] === 'percentage'): ?>
                                            <?php echo htmlspecialchars($discount['discount_value']); ?>%
                                        <?php else: ?>
                                            $<?php echo htmlspecialchars(number_format($discount['discount_value'], 2)); ?>
                                        <?php endif; ?>
                                        <?php if ($discount['min_order_value'] > 0): ?>
                                            <small class="text-muted d-block">Min: $<?php echo htmlspecialchars(number_format($discount['min_order_value'], 2)); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($discount['applies_to'] === 'all'): ?>
                                            <span class="badge bg-success">All Items</span>
                                        <?php else: ?>
                                            <span class="badge bg-primary"><?php echo $discount['food_count']; ?> Items</span>
                                            <button type="button" class="btn btn-sm btn-link p-0 ms-1 view-foods" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#viewFoodsModal"
                                                    data-discount-id="<?php echo $discount['id']; ?>">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <small><?php echo $start_date->format('M d, Y'); ?></small> to 
                                        <small><?php echo $end_date->format('M d, Y'); ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $status_class; ?>">
                                            <?php echo $status; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo $discount['usage_count']; ?> uses
                                        <?php if ($usage_limited): ?>
                                            <small class="text-muted d-block">
                                                Limit: <?php echo $discount['usage_limit']; ?>
                                                (<?php echo $discount['current_usage']; ?> current)
                                            </small>
                                        <?php endif; ?>
                                        
                                        <?php if ($discount['first_order_only']): ?>
                                            <span class="badge bg-info mt-1">First Order Only</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                        if (empty($discount['eligible_roles'])): 
                                        ?>
                                            <span class="badge bg-success">All Users</span>
                                        <?php 
                                        else: 
                                            $roles = explode(',', $discount['eligible_roles']);
                                            foreach ($roles as $role):
                                                $roleClass = '';
                                                switch($role) {
                                                    case 'student': $roleClass = 'success'; break;
                                                    case 'normal': $roleClass = 'primary'; break;
                                                }
                                        ?>
                                            <span class="badge bg-<?php echo $roleClass; ?> me-1"><?php echo ucfirst($role); ?></span>
                                        <?php 
                                            endforeach;
                                        endif; 
                                        ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="?edit=<?php echo $discount['id']; ?>" class="btn btn-outline-primary">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <button type="button" class="btn btn-outline-danger delete-discount" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#deleteModal"
                                                    data-discount-id="<?php echo $discount['id']; ?>"
                                                    data-discount-code="<?php echo htmlspecialchars($discount['code']); ?>">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if (empty($discounts)): ?>
                                <tr>
                                    <td colspan="8" class="text-center">No discounts found.</td>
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

<!-- Add/Edit Discount Modal -->
<div class="modal fade" id="discountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo isset($_GET['edit']) ? 'Edit' : 'Add'; ?> Discount</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <?php
                    // If editing, get the discount details
                    $editDiscount = null;
                    if (isset($_GET['edit'])) {
                        $discount_id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
                        $stmt = $pdo->prepare("SELECT * FROM discounts WHERE id = ?");
                        $stmt->execute([$discount_id]);
                        $editDiscount = $stmt->fetch();
                    }
                    ?>
                    
                    <?php if (isset($_GET['edit'])): ?>
                        <input type="hidden" name="discount_id" value="<?php echo $editDiscount['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="code" class="form-label">Discount Code*</label>
                            <input type="text" class="form-control" id="code" name="code" required
                                   value="<?php echo isset($editDiscount) ? $editDiscount['code'] : ''; ?>"
                                   <?php echo isset($editDiscount) ? 'readonly' : ''; ?>>
                            <div class="form-text">Codes are case-insensitive and will be stored as uppercase.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="discount_type" class="form-label">Discount Type*</label>
                            <select class="form-select" id="discount_type" name="discount_type" required>
                                <option value="percentage" <?php echo isset($editDiscount) && $editDiscount['discount_type'] === 'percentage' ? 'selected' : ''; ?>>Percentage</option>
                                <option value="fixed" <?php echo isset($editDiscount) && $editDiscount['discount_type'] === 'fixed' ? 'selected' : ''; ?>>Fixed Amount</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="discount_value" class="form-label">Discount Value*</label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0" class="form-control" id="discount_value" name="discount_value" required
                                       value="<?php echo isset($editDiscount) ? $editDiscount['discount_value'] : ''; ?>">
                                <span class="input-group-text discount-symbol">%</span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label for="min_order_value" class="form-label">Minimum Order Value</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="0" class="form-control" id="min_order_value" name="min_order_value"
                                       value="<?php echo isset($editDiscount) ? $editDiscount['min_order_value'] : '0'; ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="2"><?php echo isset($editDiscount) ? $editDiscount['description'] : ''; ?></textarea>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="start_date" class="form-label">Start Date*</label>
                            <input type="datetime-local" class="form-control" id="start_date" name="start_date" required
                                   value="<?php echo isset($editDiscount) ? date('Y-m-d\TH:i', strtotime($editDiscount['start_date'])) : ''; ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="end_date" class="form-label">End Date*</label>
                            <input type="datetime-local" class="form-control" id="end_date" name="end_date" required
                                   value="<?php echo isset($editDiscount) ? date('Y-m-d\TH:i', strtotime($editDiscount['end_date'])) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="usage_limit" class="form-label">Usage Limit</label>
                            <input type="number" min="1" class="form-control" id="usage_limit" name="usage_limit"
                                   value="<?php echo isset($editDiscount) && $editDiscount['usage_limit'] !== null ? $editDiscount['usage_limit'] : ''; ?>">
                            <div class="form-text">Leave empty for unlimited usage.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="applies_to" class="form-label">Applies To*</label>
                            <select class="form-select" id="applies_to" name="applies_to" required>
                                <option value="all" <?php echo isset($editDiscount) && $editDiscount['applies_to'] === 'all' ? 'selected' : ''; ?>>All Menu Items</option>
                                <option value="specific" <?php echo isset($editDiscount) && $editDiscount['applies_to'] === 'specific' ? 'selected' : ''; ?>>Specific Items</option>
                            </select>
                        </div>
                    </div>
                    
                    <div id="specific_foods_section" class="mb-3" style="display: <?php echo isset($editDiscount) && $editDiscount['applies_to'] === 'specific' ? 'block' : 'none'; ?>;">
                        <label class="form-label">Select Food Items</label>
                        <div class="card">
                            <div class="card-body" style="max-height: 200px; overflow-y: auto;">
                                <?php foreach ($foods as $food): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="food_ids[]" 
                                           value="<?php echo $food['id']; ?>" id="food_<?php echo $food['id']; ?>"
                                           <?php echo isset($discount_foods[$food['id']]) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="food_<?php echo $food['id']; ?>">
                                        <?php echo htmlspecialchars($food['name']); ?> - $<?php echo number_format($food['price'], 2); ?>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Role-based discount section -->
                    <div class="mb-3">
                        <label class="form-label">Eligible User Roles</label>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Leave all unchecked to make this discount available to all user roles.
                        </div>
                        <div class="row">
                            <?php
                            // Get eligible roles from edited discount
                            $eligibleRoles = [];
                            if (isset($editDiscount) && $editDiscount['eligible_roles']) {
                                $eligibleRoles = explode(',', $editDiscount['eligible_roles']);
                            }
                            
                            // Define available roles
                            $roles = ['student', 'normal'];
                            foreach ($roles as $role):
                            ?>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="eligible_roles[]" 
                                           value="<?php echo $role; ?>" id="role_<?php echo $role; ?>"
                                           <?php echo in_array($role, $eligibleRoles) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="role_<?php echo $role; ?>">
                                        <?php echo ucfirst($role); ?> Users
                                    </label>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- First order only option -->
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="first_order_only" name="first_order_only"
                               <?php echo isset($editDiscount) && $editDiscount['first_order_only'] ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="first_order_only">
                            <strong>First Order Only</strong>
                            <span class="text-muted ms-2">This discount can only be used by customers on their first order</span>
                        </label>
                    </div>
                    
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active"
                               <?php echo !isset($editDiscount) || $editDiscount['is_active'] ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="is_active">Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="<?php echo isset($_GET['edit']) ? 'edit_discount' : 'add_discount'; ?>" class="btn btn-primary">
                        <?php echo isset($_GET['edit']) ? 'Update' : 'Add'; ?> Discount
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete Discount</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete the discount code <strong id="delete-code"></strong>?</p>
                <p class="text-danger">This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <form method="POST" action="">
                    <input type="hidden" id="delete-discount-id" name="discount_id">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_discount" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- View Foods Modal -->
<div class="modal fade" id="viewFoodsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Items With Discount</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="food-list">
                    <div class="text-center">
                        <i class="fas fa-spinner fa-spin"></i> Loading...
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Show modal if edit parameter is present
    <?php if (isset($_GET['edit'])): ?>
    var discountModal = new bootstrap.Modal(document.getElementById('discountModal'));
    discountModal.show();
    <?php endif; ?>

    // Delete modal handler
    const deleteButtons = document.querySelectorAll('.delete-discount');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function() {
            const discountId = this.getAttribute('data-discount-id');
            const discountCode = this.getAttribute('data-discount-code');
            
            document.getElementById('delete-discount-id').value = discountId;
            document.getElementById('delete-code').textContent = discountCode;
        });
    });
    
    // Toggle specific foods section based on applies_to selection
    const appliesToSelect = document.getElementById('applies_to');
    const specificFoodsSection = document.getElementById('specific_foods_section');
    
    appliesToSelect.addEventListener('change', function() {
        specificFoodsSection.style.display = this.value === 'specific' ? 'block' : 'none';
    });
    
    // Update discount symbol based on discount type
    const discountTypeSelect = document.getElementById('discount_type');
    const discountSymbol = document.querySelector('.discount-symbol');
    
    discountTypeSelect.addEventListener('change', function() {
        discountSymbol.textContent = this.value === 'percentage' ? '%' : '$';
    });
    
    // Load foods for a specific discount
    const viewFoodsButtons = document.querySelectorAll('.view-foods');
    viewFoodsButtons.forEach(button => {
        button.addEventListener('click', function() {
            const discountId = this.getAttribute('data-discount-id');
            const foodList = document.getElementById('food-list');
            
            // Show loading state
            foodList.innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
            
            // Make AJAX request to get discount foods
            fetch(`get_discount_foods.php?id=${discountId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.foods && data.foods.length > 0) {
                        const foodItems = data.foods.map(food => 
                            `<div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-medium">${food.name}</span>
                                <span class="text-muted">$${parseFloat(food.price).toFixed(2)}</span>
                             </div>`
                        ).join('');
                        
                        foodList.innerHTML = foodItems;
                    } else {
                        foodList.innerHTML = '<div class="text-center text-muted">No items found for this discount.</div>';
                    }
                })
                .catch(error => {
                    console.error('Error fetching food items:', error);
                    foodList.innerHTML = '<div class="text-center text-danger">Error loading food items.</div>';
                });
        });
    });
});
</script>

</body>
</html> 