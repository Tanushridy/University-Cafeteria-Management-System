<?php include 'includes/head.php'; ?>
<?php
    include 'includes/db_connect.php';
    include 'includes/discounts.php';
    
    // Check if user is logged in
    $isLoggedIn = isset($_SESSION['user_id']);
?>

<body>
    <!-- Navigation Bar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Menu Hero Section -->
    <section class="menu-hero">
        <div class="container text-center">
            <h1 class="hero-title">Our Menu</h1>
            <p class="hero-subtitle">Fresh, Delicious, and Nutritious Options</p>
            <?php if ($isLoggedIn): ?>
                <a href="discounts.php" class="btn btn-primary mt-2">
                    <i class="fas fa-tag me-1"></i> View Available Discounts
                </a>
            <?php else: ?>
                <div class="mt-3 badge bg-warning text-dark p-2">
                    <i class="fas fa-lock me-1"></i> 
                    <a href="login.php" class="text-dark text-decoration-none">Log in</a> to unlock special discounts!
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Menu Categories -->
    <section class="menu-categories py-5">
        <div class="container">
            <div class="category-tabs text-center">
                <?php
                // Fetch all categories from database
                $categoryQuery = "SELECT id, name, slug FROM categories ORDER BY id";
                $categoryResult = mysqli_query($conn, $categoryQuery);

                // Check if we have categories
                if(mysqli_num_rows($categoryResult) > 0) {
                ?>
                <div class="row justify-content-center mb-4">
                    <div class="col-md-10 col-lg-8">
                        <ul class="nav nav-pills d-inline-flex justify-content-center mb-4" id="menuTabs" role="tablist">
                            <?php
                            $firstTab = true;
                            while($category = mysqli_fetch_assoc($categoryResult)) {
                                $activeClass = $firstTab ? 'active' : '';
                                ?>
                                <li class="nav-item">
                                    <a class="nav-link <?php echo $activeClass; ?>" 
                                    data-bs-toggle="pill" 
                                    href="#<?php echo $category['slug']; ?>">
                                        <?php echo $category['name']; ?>
                                    </a>
                                </li>
                                <?php
                                $firstTab = false;
                            }
                            // Reset pointer for reuse
                            mysqli_data_seek($categoryResult, 0);
                            ?>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="tab-content">
                <?php
                $firstPane = true;
                while($category = mysqli_fetch_assoc($categoryResult)) {
                    $activeClass = $firstPane ? 'show active' : '';
                    ?>
                    <div class="tab-pane fade <?php echo $activeClass; ?>" id="<?php echo $category['slug']; ?>">
                        <div class="text-center">
                            <h3 class="category-title text-center mb-4"><?php echo $category['name']; ?></h3>
                        </div>
                        <div class="row">
                            <?php
                            // Get foods for this category
                            $foodQuery = "SELECT f.id, f.name, f.price, f.description, f.image_path 
                                        FROM foods f
                                        WHERE f.category_id = {$category['id']}";
                            $foodResult = mysqli_query($conn, $foodQuery);
                            
                            if(mysqli_num_rows($foodResult) > 0) {
                                while($food = mysqli_fetch_assoc($foodResult)) {
                            ?>
                            <div class="col-md-6 mb-4">
                                <div class="menu-card h-100 shadow-sm position-relative">
                                    <div class="row g-0">
                                        <div class="col-md-4">
                                            <div class="menu-img-container">
                                                <a href="single-food.php?id=<?php echo $food['id']; ?>">
                                                    <?php
                                                    // If image path is empty or doesn't exist, use a placeholder
                                                    $imagePath = (!empty($food['image_path'])) 
                                                        ? $food['image_path'] 
                                                        : "https://images.unsplash.com/photo-" . (1500000000 + $food['id'] * 5437) . "?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80";
                                                    ?>
                                                    <img src="<?php echo $imagePath; ?>" class="menu-card-img" alt="<?php echo $food['name']; ?>">
                                                </a>
                                            </div>
                                        </div>
                                        <div class="col-md-8">
                                            <div class="menu-card-body">
                                                <div class="menu-card-title">
                                                    <h5>
                                                        <a href="single-food.php?id=<?php echo $food['id']; ?>" 
                                                        class="text-decoration-none text-dark">
                                                            <?php echo $food['name']; ?>
                                                        </a>
                                                    </h5>
                                                    <span class="menu-card-price"><?php echo number_format($food['price'], 2); ?></span>
                                                </div>
                                                <p class="menu-card-text"><?php echo $food['description']; ?></p>
                                                <div class="menu-card-actions">
                                                    <a href="single-food.php?id=<?php echo $food['id']; ?>" 
                                                    class="btn btn-outline-primary btn-sm me-2">
                                                        <i class="fas fa-info-circle me-1"></i> Details
                                                    </a>
                                                    <a href="add_to_cart.php?add=<?php echo $food['id']; ?>&quantity=1" 
                                                    class="btn btn-primary btn-sm">
                                                        <i class="fas fa-cart-plus me-1"></i> Add to Cart
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php 
                                }
                            } else {
                                echo "<div class='col-12'><div class='alert alert-info text-center'>No items available in this category.</div></div>";
                            }
                            ?>
                        </div>
                    </div>
                    <?php
                    $firstPane = false;
                }
                ?>
            </div>
            <?php 
            } else {
                echo "<div class='alert alert-warning'>No menu categories found.</div>";
            }
            ?>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- JavaScript -->
    <?php
    if (function_exists('include_all_js')) {
        include_all_js();
    }
    ?>
    
    <!-- Add custom CSS for discount badge styling -->
    <style>
    .menu-card {
        overflow: hidden;
    }
    .badge {
        z-index: 1;
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    }
    </style>
</body>
</html>