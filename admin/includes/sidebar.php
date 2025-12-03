<div class="sidebar col-md-3 col-lg-2 d-md-block collapse" id="sidebarMenu">
    <div class="sidebar-brand d-flex align-items-center">
        <i class="fas fa-utensils me-2"></i>
        Campus Dining Hub
    </div>
    <!-- Get count of new orders -->
    <?php
    $newOrdersStmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'");
    $newOrdersCount = $newOrdersStmt->fetchColumn();
    ?>
    <!-- Get active discounts count -->
    <?php
    $activeDiscountsStmt = isset($pdo) ? $pdo->query("SELECT COUNT(*) FROM discounts WHERE is_active = 1 AND NOW() BETWEEN start_date AND end_date") : null;
    $activeDiscountsCount = $activeDiscountsStmt ? $activeDiscountsStmt->fetchColumn() : 0;
    ?>
    <div class="position-sticky pt-3">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : ''; ?>" href="dashboard.php">
                    <i class="fas fa-home"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'manage_foods.php') ? 'active' : ''; ?>" href="manage_foods.php">
                    <i class="fas fa-utensils"></i> Foods
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'manage_categories.php') ? 'active' : ''; ?>" href="manage_categories.php">
                    <i class="fas fa-list"></i> Categories
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'manage_food_reviews.php') ? 'active' : ''; ?>" href="manage_food_reviews.php">
                    <i class="fas fa-utensils"></i> Food Reviews
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'manage_reviews.php') ? 'active' : ''; ?>" href="manage_reviews.php">
                    <i class="fas fa-comment-alt"></i> Feedback
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'manage_orders.php') ? 'active' : ''; ?>" href="manage_orders.php">
                    <i class="fas fa-shopping-cart"></i> Orders
                    <?php if ($newOrdersCount > 0): ?>
                    <span class="badge bg-danger rounded-pill ms-1"><?php echo $newOrdersCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'manage_discounts.php') ? 'active' : ''; ?>" href="manage_discounts.php">
                    <i class="fas fa-tags"></i> Discounts
                    <?php if ($activeDiscountsCount > 0): ?>
                    <span class="badge bg-success rounded-pill ms-1"><?php echo $activeDiscountsCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'manage_users.php') ? 'active' : ''; ?>" href="manage_users.php">
                    <i class="fas fa-users"></i> Users
                </a>
            </li>

            <li class="nav-item mt-4">
                <a class="nav-link text-danger" href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </li>
        </ul>
    </div>
</div>