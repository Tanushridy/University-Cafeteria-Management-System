<?php
require_once 'db_connect.php';

// Fetch cart count (assuming a session-based cart system)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$cartCount = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
$isLoggedIn = isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;

// Get current page for active menu highlighting
$currentPage = basename($_SERVER['PHP_SELF']);
$navbarClass = $currentPage === 'single-food.php' ? 'navbar-solid' : '';

// Helper function to determine if a nav item should be active
function isActive($pageName) {
    global $currentPage;
    if ($pageName === 'index.php' && ($currentPage === 'index.php' || $currentPage === '')) {
        return true;
    }
    return $currentPage === $pageName;
}
?>
<nav class="navbar navbar-expand-lg fixed-top <?php echo $navbarClass; ?>">
    <div class="container" style="background-color: black;">
        <a class="navbar-brand" href="index.php">Campus<span>Dining</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
            aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link <?php echo isActive('index.php') ? 'active' : ''; ?>" href="index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo isActive('menu.php') ? 'active' : ''; ?>" href="menu.php">Menu</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo isActive('about.php') ? 'active' : ''; ?>" href="about.php">About Us</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo isActive('feedback.php') ? 'active' : ''; ?>" href="feedback.php">Feedback</a>
                </li>
                
                <?php if ($isLoggedIn): ?>
                    <!-- Discounts link - only visible to logged-in users -->
                    <li class="nav-item">
                        <a class="nav-link <?php echo isActive('discounts.php') ? 'active' : ''; ?>" href="discounts.php">
                            Discounts
                        </a>
                    </li>
                    
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-circle me-1"></i> <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i> My Profile</a></li>
                            <li><a class="dropdown-item" href="profile.php#orders"><i class="fas fa-shopping-bag me-2"></i> My Orders</a></li>
                            <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                                <li><a class="dropdown-item" href="admin/index.php"><i class="fas fa-cog me-2"></i> Admin Panel</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo isActive('login.php') ? 'active' : ''; ?>" href="login.php">
                            <i class="fas fa-sign-in-alt me-1"></i> Login / Sign Up
                        </a>
                    </li>
                <?php endif; ?>
                
                <li class="nav-item">
                    <a class="nav-link cart-icon <?php echo isActive('cart.php') ? 'active' : ''; ?>" href="cart.php">
                        <i class="fas fa-shopping-cart"></i>
                        <?php if ($cartCount > 0): ?>
                            <span class="cart-count"><?php echo $cartCount; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>