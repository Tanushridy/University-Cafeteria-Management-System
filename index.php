<?php 
// headers to prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once 'includes/db_connect.php';
session_start();

// Query for featured items
$stmt = $pdo->prepare("SELECT * FROM foods WHERE is_featured = 1 LIMIT 3");
$stmt->execute();
$featuredItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

// top rated reviews for testimonials
$reviewStmt = $pdo->prepare("SELECT name, rating, comment, category 
               FROM reviews 
               WHERE is_public = 1 
               ORDER BY rating DESC, date_posted DESC 
               LIMIT 3");
$reviewStmt->execute();
$topReviews = $reviewStmt->fetchAll();

include 'includes/head.php'; 
?>

<body>
    <!-- Navigation Bar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="hero-image" style="background-image: url('https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1170&q=80');">
            <div class="hero-overlay"></div>
            <div class="container h-100 d-flex flex-column justify-content-center">
                <h1 class="hero-title text-white">Welcome to Campus Dining Hub</h1>
                <p class="hero-subtitle text-white">Delicious, Nutritious, and Affordable Meals for Students and Staff</p>
                <div>
                    <a href="menu.php" class="btn btn-danger btn-lg mt-3">View Today's Menu</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features">
        <div class="container">
            <h2 class="section-title">Why Choose Us</h2>
            <div class="row mt-5">
                <div class="col-md-4 mb-4">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="fas fa-utensils"></i>
                        </div>
                        <h3>Fresh Ingredients</h3>
                        <p>We use only the freshest ingredients in all our dishes, sourced locally whenever possible.</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="fas fa-leaf"></i>
                        </div>
                        <h3>Healthy Options</h3>
                        <p>Our menu includes a variety of healthy options to suit different dietary needs and preferences.</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <h3>Student-Friendly Prices</h3>
                        <p>Enjoy quality meals at affordable prices, with special discounts for students.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Today's Specials Section -->
    <section class="specials">
        <div class="container">
            <h2 class="section-title">Our Specials</h2>
            <div class="row mt-5">
                <?php if (count($featuredItems) > 0): ?>
                    <?php foreach ($featuredItems as $item): 
                        if (!empty($item['image_path'])) {
                            // Make sure the path is properly formatted
                            $imagePath = $item['image_path'];
                            // Add the current timestamp to prevent caching
                            $imagePath .= (strpos($imagePath, '?') === false ? '?' : '&') . 'v=' . time();
                        } else {
                            $imagePath = "https://images.unsplash.com/photo-" . (1500000000 + $item['id'] * 7541) . "?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80";
                        }
                    ?>
                        <div class="col-md-4 mb-4">
                            <div class="menu-item">
                                <img src="<?php 
                                    // Properly handle image path
                                    if (strpos($imagePath, 'http') === 0) {
                                        echo htmlspecialchars($imagePath);
                                    } else {
                                        // For local images, ensure the path is correct
                                        echo htmlspecialchars($imagePath);
                                    }
                                ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="menu-img">
                                <div class="menu-info">
                                    <h4 class="menu-title"><?php echo htmlspecialchars($item['name']); ?></h4>
                                    <p><?php echo htmlspecialchars($item['description']); ?></p>
                                    <div class="d-flex justify-content-between align-items-center mt-3">
                                        <span class="menu-price"><?php echo number_format($item['price'], 2); ?></span>
                                        <a href="add_to_cart.php?add=<?php echo $item['id']; ?>&quantity=1"
                                            class="btn btn-sm btn-danger">Add to Cart</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center">
                        <p>No featured items available at the moment. Check back soon!</p>
                    </div>
                <?php endif; ?>
            </div>
            <div class="text-center mt-4">
                <a href="menu.php" class="btn btn-outline-danger">View Full Menu</a>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="testimonials py-5 bg-light">
        <div class="container">
            <h2 class="section-title text-center mb-5">What Our Customers Say</h2>
            <div class="row">
                <?php if (!empty($topReviews)): ?>
                    <?php foreach ($topReviews as $review): 
                        // Limit comment length for display
                        $comment = htmlspecialchars($review['comment']);
                        $comment = (strlen($comment) > 150) ? substr($comment, 0, 147) . '...' : $comment;
                    ?>
                        <div class="col-md-4 mb-4">
                            <div class="testimonial-box h-100 shadow-sm bg-white p-4 rounded">
                                <div class="testimonial-rating mb-3">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-danger' : 'text-muted'; ?>"></i>
                                    <?php endfor; ?>
                                    <span class="badge bg-secondary ms-2"><?php echo htmlspecialchars($review['category']); ?></span>
                                </div>
                                <div class="testimonial-text mb-4">
                                    <p class="mb-0 fst-italic">"<?php echo $comment; ?>"</p>
                                </div>
                                <div class="testimonial-author text-end">
                                    <p class="mb-0 fw-bold">- <?php echo htmlspecialchars($review['name']); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Fallback to static testimonials if no reviews in database -->
                    <div class="col-md-4 mb-4">
                        <div class="testimonial-box h-100 shadow-sm bg-white p-4 rounded">
                            <div class="testimonial-rating mb-3">
                                <i class="fas fa-star text-danger"></i>
                                <i class="fas fa-star text-danger"></i>
                                <i class="fas fa-star text-danger"></i>
                                <i class="fas fa-star text-danger"></i>
                                <i class="fas fa-star text-danger"></i>
                            </div>
                            <div class="testimonial-text mb-4">
                                <p class="mb-0 fst-italic">"The food is always fresh and delicious. My go-to place for lunch on campus!"</p>
                            </div>
                            <div class="testimonial-author text-end">
                                <p class="mb-0 fw-bold">- Sarah J., Student</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="testimonial-box h-100 shadow-sm bg-white p-4 rounded">
                            <div class="testimonial-rating mb-3">
                                <i class="fas fa-star text-danger"></i>
                                <i class="fas fa-star text-danger"></i>
                                <i class="fas fa-star text-danger"></i>
                                <i class="fas fa-star text-danger"></i>
                                <i class="fas fa-star text-muted"></i>
                            </div>
                            <div class="testimonial-text mb-4">
                                <p class="mb-0 fst-italic">"Great variety of healthy options. I appreciate the vegetarian and vegan choices."</p>
                            </div>
                            <div class="testimonial-author text-end">
                                <p class="mb-0 fw-bold">- Michael T., Professor</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="testimonial-box h-100 shadow-sm bg-white p-4 rounded">
                            <div class="testimonial-rating mb-3">
                                <i class="fas fa-star text-danger"></i>
                                <i class="fas fa-star text-danger"></i>
                                <i class="fas fa-star text-danger"></i>
                                <i class="fas fa-star text-danger"></i>
                                <i class="fas fa-star text-danger"></i>
                            </div>
                            <div class="testimonial-text mb-4">
                                <p class="mb-0 fst-italic">"Affordable prices and generous portions. Perfect for students on a budget!"</p>
                            </div>
                            <div class="testimonial-author text-end">
                                <p class="mb-0 fw-bold">- Emma L., Student</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="text-center mt-4">
                <a href="feedback.php" class="btn btn-outline-danger">See All Feedbacks</a>
            </div>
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
</body>

</html>