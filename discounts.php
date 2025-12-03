<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/discounts.php';

// Only allow registered users to view discounts
$isRegistered = isset($_SESSION['user_id']);
if (!$isRegistered) {
    $_SESSION['message'] = 'Please log in to view and use discounts.';
    $_SESSION['message_type'] = 'warning';
    header('Location: login.php');
    exit;
}

// Get available discounts
$userRole = isset($_SESSION['role']) ? $_SESSION['role'] : null;
$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$discounts = getAvailableDiscounts($pdo, true, $userRole, $userId);

// Get user's discount usage history
$discountHistory = [];
if ($isRegistered) {
    $stmt = $pdo->prepare("
        SELECT ud.*, d.code, d.discount_type, d.discount_value, o.order_date
        FROM user_discounts ud
        JOIN discounts d ON ud.discount_id = d.id
        JOIN orders o ON ud.order_id = o.id
        WHERE ud.user_id = ?
        ORDER BY o.order_date DESC
        LIMIT 10
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $discountHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

include 'includes/head.php';
?>

<body>
    <?php include 'includes/navbar.php'; ?>

    <!-- Hero Section -->
    <section class="hero-section" style="margin-top: 80px;">
        <div class="container text-center">
            <h1 class="hero-title">Special Discounts</h1>
            <p class="hero-subtitle">Exclusive offers for our registered users</p>
        </div>
    </section>

    <div class="container py-5">
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-<?php echo $_SESSION['message_type']; ?> alert-dismissible fade show" role="alert">
                <?php 
                echo $_SESSION['message'];
                unset($_SESSION['message']);
                unset($_SESSION['message_type']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'student'): ?>
        <div class="alert alert-success mb-4">
            <div class="d-flex align-items-center">
                <div class="me-3">
                    <i class="fas fa-graduation-cap fa-2x"></i>
                </div>
                <div>
                    <h5 class="mb-1">Student Discount Available!</h5>
                    <p class="mb-0">As a student, you have access to exclusive discounts just for you! Browse our special student offers below.</p>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-8">
                <div class="card shadow-sm mb-4">
                    <div class="section-title p-4">
                        <h4 class="mb-0"><i class="fas fa-tag me-2"></i>Current Discounts</h4>
                    </div>
                    <div class="card-body">
                        <?php if (empty($discounts)): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i> No active discounts available at the moment. Check back soon!
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($discounts as $discount): ?>
                                    <div class="col-md-6 mb-4">
                                        <div class="card h-100">
                                            <div class="card-header">
                                                <h5 class="mb-0">
                                                    <?php if ($discount['discount_type'] === 'percentage'): ?>
                                                        <i class="fas fa-percent me-2"></i>
                                                    <?php else: ?>
                                                        <i class="fas fa-dollar-sign me-2"></i>
                                                    <?php endif; ?>
                                                    <?php echo $discount['code']; ?>
                                                </h5>
                                            </div>
                                            <div class="card-body">
                                                <h6 class="card-title"><?php echo htmlspecialchars($discount['description']); ?></h6>
                                                <p class="card-text">
                                                    <strong><?php echo $discount['formatted_text']; ?></strong>
                                                </p>
                                                <p class="card-text small">
                                                    Valid until: <?php echo date('F j, Y', strtotime($discount['end_date'])); ?>
                                                </p>
                                                <?php if (!empty($discount['eligible_roles'])): ?>
                                                <p class="card-text small text-info">
                                                    <i class="fas fa-user-tag me-1"></i> <?php echo $discount['role_text']; ?>
                                                </p>
                                                <?php endif; ?>
                                                <?php if ($discount['first_order_only']): ?>
                                                <p class="card-text small text-primary">
                                                    <i class="fas fa-star me-1"></i> First order only
                                                </p>
                                                <?php endif; ?>
                                                <?php if ($discount['applies_to'] === 'specific'): ?>
                                                    <p class="card-text">
                                                        <a href="#" class="view-foods" data-discount-id="<?php echo $discount['id']; ?>">
                                                            <i class="fas fa-utensils me-1"></i> See eligible items
                                                        </a>
                                                    </p>
                                                <?php endif; ?>
                                            </div>
                                            <div class="card-footer bg-light">
                                                <a href="menu.php" class="btn btn-sm btn-outline-dark">
                                                    <i class="fas fa-shopping-basket me-1"></i> Shop Now
                                                </a>
                                                <button class="btn btn-sm btn-outline-secondary copy-code float-end" 
                                                    data-code="<?php echo $discount['code']; ?>">
                                                    <i class="fas fa-copy me-1"></i> Copy Code
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4">
                <div class="card shadow-sm mb-4">
                    <div class="card-title p-4">
                        <h4 class="mb-0"><i class="fas fa-history me-2"></i>Your Discount History</h4>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($discountHistory)): ?>
                            <div class="alert alert-info m-3">
                                <i class="fas fa-info-circle me-2"></i> You haven't used any discounts yet.
                            </div>
                        <?php else: ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($discountHistory as $history): ?>
                                    <li class="list-group-item">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong><?php echo $history['code']; ?></strong>
                                                <div class="text-muted small">
                                                    Used on: <?php echo date('M j, Y', strtotime($history['order_date'])); ?>
                                                </div>
                                            </div>
                                            <div class="text-success">
                                                <?php if ($history['discount_type'] === 'percentage'): ?>
                                                    <?php echo $history['discount_value']; ?>% off
                                                <?php else: ?>
                                                    $<?php echo number_format($history['discount_value'], 2); ?> off
                                                <?php endif; ?>
                                                <div class="text-muted small">
                                                    Saved: $<?php echo number_format($history['amount_saved'], 2); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card shadow-sm">
                    <div class="card-header bg-secondary text-white py-3">
                        <h4 class="mb-0"><i class="fas fa-info-circle me-2"></i>How to Use Discounts</h4>
                    </div>
                    <div class="card-body">
                        <ol class="mb-0">
                            <li class="mb-2">Browse available discount codes on this page.</li>
                            <li class="mb-2">Copy the code you want to use.</li>
                            <li class="mb-2">Add items to your cart from our <a href="menu.php">menu</a>.</li>
                            <li class="mb-2">Apply the discount code during checkout.</li>
                            <li>Enjoy the savings!</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal for displaying eligible foods -->
    <div class="modal fade" id="eligibleFoodsModal" tabindex="-1" aria-labelledby="eligibleFoodsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title" id="eligibleFoodsModalLabel">Eligible Menu Items</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="eligible-foods-container">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="mt-2">Loading eligible items...</p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="menu.php" class="btn btn-primary">Go to Menu</a>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
    
    <!-- JavaScript -->
    <?php
    if (function_exists('include_all_js')) {
        include_all_js();
    }
    ?>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Copy discount code to clipboard
        const copyButtons = document.querySelectorAll('.copy-code');
        copyButtons.forEach(button => {
            button.addEventListener('click', function() {
                const code = this.dataset.code;
                navigator.clipboard.writeText(code).then(() => {
                    // Change button text temporarily
                    const originalText = this.innerHTML;
                    this.innerHTML = '<i class="fas fa-check me-1"></i> Copied!';
                    this.classList.remove('btn-outline-secondary');
                    this.classList.add('btn-success');
                    
                    setTimeout(() => {
                        this.innerHTML = originalText;
                        this.classList.remove('btn-success');
                        this.classList.add('btn-outline-secondary');
                    }, 2000);
                });
            });
        });
        
        // Show eligible foods for a discount
        const viewFoodsLinks = document.querySelectorAll('.view-foods');
        const eligibleFoodsModal = new bootstrap.Modal(document.getElementById('eligibleFoodsModal'));
        
        viewFoodsLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const discountId = this.dataset.discountId;
                const container = document.getElementById('eligible-foods-container');
                
                // Show loading state
                container.innerHTML = `
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2">Loading eligible items...</p>
                    </div>
                `;
                
                // Show the modal
                eligibleFoodsModal.show();
                
                // Fetch eligible foods
                fetch(`admin/get_discount_foods.php?id=${discountId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.length === 0) {
                            container.innerHTML = `
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i> No specific items found for this discount.
                                </div>
                            `;
                            return;
                        }
                        
                        let html = '<div class="row">';
                        data.forEach(food => {
                            html += `
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h6 class="card-title">${food.name}</h6>
                                            <p class="card-text text-success">$${parseFloat(food.price).toFixed(2)}</p>
                                            <p class="card-text small">${food.description.substring(0, 60)}${food.description.length > 60 ? '...' : ''}</p>
                                            <span class="badge bg-secondary">${food.category_name}</span>
                                        </div>
                                    </div>
                                </div>
                            `;
                        });
                        html += '</div>';
                        
                        container.innerHTML = html;
                    })
                    .catch(error => {
                        container.innerHTML = `
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle me-2"></i> Error loading eligible items. Please try again.
                            </div>
                        `;
                        console.error('Error fetching eligible foods:', error);
                    });
            });
        });
    });
    </script>
</body>
</html> 