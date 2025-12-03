<!DOCTYPE html>
<html lang="en">
<?php include 'includes/head.php'; ?>


<body>
    <?php
    require_once 'includes/db_connect.php';
    require_once 'includes/discounts.php';

    // Get food item from URL parameter
    $foodId = isset($_GET['id']) ? intval($_GET['id']) : null;
    
    // Check if user is logged in
    $isLoggedIn = isset($_SESSION['user_id']);
    
    // Get discounts for this food if user is logged in
    $discounts = [];
    $bestDiscount = null;
    if ($isLoggedIn && $foodId) {
        $discounts = getDiscountsForFood($pdo, $foodId);
        if (!empty($discounts)) {
            $bestDiscount = $discounts[0]; // First discount will be best one due to ordering in the SQL
        }
    }

    // Fetch food details
    $stmt = $pdo->prepare("
        SELECT f.id, f.name, f.price, f.description, f.image_path, f.category_id,
               c.name as category_name, c.slug as category_slug
        FROM foods f
        JOIN categories c ON f.category_id = c.id
        WHERE f.id = ?
    ");
    $stmt->execute([$foodId]);
    $food = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$food) {
        header('Location: menu.php');
        exit;
    }

    // Fetch reviews from the new food_reviews table
    $stmt = $pdo->prepare("
        SELECT *
        FROM food_reviews
        WHERE food_id = ?
        ORDER BY date_posted DESC
    ");
    $stmt->execute([$food['id']]);
    $food['reviews'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate average rating
    $reviewCount = count($food['reviews']);
    $totalRating = array_sum(array_column($food['reviews'], 'rating'));
    $avgRating = $reviewCount > 0 ? round($totalRating / $reviewCount, 1) : 0;

    // Get related items
    $related_stmt = $pdo->prepare("
        SELECT f.id, f.name, f.price, f.image_path
        FROM foods f
        WHERE f.category_id = ? AND f.id != ?
        LIMIT 4
    ");
    $related_stmt->execute([$food['category_id'], $food['id']]);
    $relatedItems = $related_stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>

    <!-- Navigation Bar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Breadcrumb -->
    <section class="container mt-6 pt-5">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="menu.php">Menu</a></li>
                <li class="breadcrumb-item"><a href="menu.php#<?php echo $food['category_slug']; ?>"><?php echo $food['category_name']; ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo $food['name']; ?></li>
            </ol>
        </nav>
    </section>

    <!-- Food Details Section -->
    <section class="container my-4">
        <div class="row">
            <!-- Food Image -->
            <div class="col-md-6 mb-4">
                <?php
                // If image path is empty or doesn't exist, use a placeholder
                $imagePath = (!empty($food['image_path'])) 
                    ? $food['image_path'] 
                    : "https://images.unsplash.com/photo-" . (1500000000 + $food['id'] * 6787) . "?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80";
                ?>
                <img src="<?php echo $imagePath; ?>" alt="<?php echo $food['name']; ?>" class="img-fluid rounded food-detail-img">
                
                <?php if ($bestDiscount && $isLoggedIn): ?>
                <div class="discount-badge mt-3 bg-danger text-white p-3 rounded shadow-sm">
                    <h5 class="mb-1">
                        <i class="fas fa-tag me-2"></i> Special Discount
                    </h5>
                    <p class="mb-0">
                        <?php if ($bestDiscount['discount_type'] === 'percentage'): ?>
                            <?php echo $bestDiscount['discount_value']; ?>% off this item
                        <?php else: ?>
                            $<?php echo number_format($bestDiscount['discount_value'], 2); ?> off this item
                        <?php endif; ?>
                    </p>
                    <small>Use code: <strong><?php echo $bestDiscount['code']; ?></strong> at checkout</small>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Food Details -->
            <div class="col-md-6">
                <h1 class="food-title"><?php echo $food['name']; ?></h1>
                <p class="food-price fs-3 fw-bold text-primary">$<?php echo number_format($food['price'], 2); ?></p>
                
                <?php if (!$isLoggedIn && !empty($discounts)): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-lock me-2"></i> 
                    <a href="login.php" class="alert-link">Log in</a> to unlock special discounts on this item!
                </div>
                <?php endif; ?>
                
                <div class="food-description mb-4">
                    <p><?php echo $food['description']; ?></p>
                </div>
                
                <!-- Add to Cart Form -->
                <form action="add_to_cart.php" method="get" class="mb-4">
                    <div class="row g-3 align-items-center">
                        <div class="col-auto">
                            <label for="quantity" class="form-label">Quantity</label>
                        </div>
                        <div class="col-3">
                            <input type="number" class="form-control" id="quantity" name="quantity" value="1" min="1" max="10">
                        </div>
                        <div class="col">
                            <input type="hidden" name="add" value="<?php echo $food['id']; ?>">
                            <button type="submit" class="btn btn-primary btn-lg w-100 btn-add-cart">
                                Add to Cart <i class="fas fa-cart-plus ms-2"></i>
                            </button>
                        </div>
                    </div>
                </form>
                
                <?php if ($isLoggedIn && !empty($discounts) && count($discounts) > 1): ?>
                <div class="card mb-4">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fas fa-tags me-2"></i> Available Discounts</h5>
                    </div>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($discounts as $discount): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <strong><?php echo $discount['code']; ?></strong>
                                <div class="small text-muted">
                                    <?php echo formatDiscountText($discount); ?>
                                </div>
                            </div>
                            <button class="btn btn-sm btn-outline-primary copy-code" 
                                data-code="<?php echo $discount['code']; ?>">
                                <i class="fas fa-copy me-1"></i> Copy
                            </button>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    
    <!-- Reviews Section -->
    <section class="container my-5 py-3">
        <ul class="nav nav-tabs dark-tabs" id="foodDetailTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="description-tab" data-bs-toggle="tab" data-bs-target="#description" type="button" role="tab">
                    Description
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews" type="button" role="tab">
                    Reviews <span class="badge bg-secondary ms-2"><?php echo $reviewCount; ?></span>
                </button>
            </li>
        </ul>
        
        <div class="tab-content p-4 bg-white shadow-sm rounded-bottom" id="foodDetailTabsContent">
            <!-- Description Tab -->
            <div class="tab-pane fade show active" id="description" role="tabpanel" aria-labelledby="description-tab">
                <h3 class="mb-4">About this dish</h3>
                <div class="food-full-description">
                    <?php echo nl2br(htmlspecialchars($food['description'])); ?>
                </div>
            </div>
            
            <!-- Reviews Tab -->
            <div class="tab-pane fade" id="reviews" role="tabpanel" aria-labelledby="reviews-tab">
                <div class="row">
                    <div class="col-md-7 mb-4">
                        <!-- Review List -->
                        <h3 class="mb-4">Customer Reviews</h3>
                        
                        <?php if (empty($food['reviews'])): ?>
                            <div class="alert alert-info">
                                No reviews yet. Be the first to review this item!
                            </div>
                        <?php else: ?>
                            <?php foreach ($food['reviews'] as $review): ?>
                            <div class="review-card p-3 mb-3 border rounded">
                                <div class="d-flex review-header align-items-center mb-3">
                                    <div class="reviewer-avatar rounded-circle text-white d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; background-color: #<?php echo substr(md5($review['reviewer_name']), 0, 6); ?>">
                                        <?php echo strtoupper(substr($review['reviewer_name'], 0, 2)); ?>
                                    </div>
                                    <div>
                                        <h5 class="mb-0"><?php echo htmlspecialchars($review['reviewer_name']); ?></h5>
                                        <span class="text-muted"><?php echo date('F j, Y', strtotime($review['date_posted'])); ?></span>
                                    </div>
                                    <div class="ms-auto review-rating">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="<?php echo ($i <= $review['rating']) ? 'fas' : 'far'; ?> fa-star text-warning"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <div class="col-md-5">
                        <!-- Write Review Form -->
                        <div class="write-review p-4">
                            <h3 class="mb-4">Write a Review</h3>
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
                            <form action="submit_review.php" method="post">
                                <input type="hidden" name="food_id" value="<?php echo $food['id']; ?>">
                                <div class="mb-3">
                                    <label for="reviewName" class="form-label">Your Name</label>
                                    <input type="text" class="form-control" id="reviewName" name="reviewer_name" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Rating</label>
                                    <div class="rating-selector mb-2">
                                        <i class="far fa-star" data-rating="1"></i>
                                        <i class="far fa-star" data-rating="2"></i>
                                        <i class="far fa-star" data-rating="3"></i>
                                        <i class="far fa-star" data-rating="4"></i>
                                        <i class="far fa-star" data-rating="5"></i>
                                    </div>
                                    <input type="hidden" name="rating" id="rating-value" value="5">
                                </div>
                                <div class="mb-3">
                                    <label for="reviewComment" class="form-label">Your Review</label>
                                    <textarea class="form-control" id="reviewComment" name="comment" rows="4" required></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">Submit Review</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Related Items Section -->
    <?php if (!empty($relatedItems)): ?>
    <section class="container my-5">
        <h2 class="section-title">You Might Also Like</h2>
        <div class="row mt-4">
            <?php foreach ($relatedItems as $item): 
                // If image path is empty or doesn't exist, use a placeholder
                $relatedImagePath = (!empty($item['image_path'])) 
                    ? $item['image_path'] 
                    : "https://images.unsplash.com/photo-" . (1500000000 + $item['id'] * 3331) . "?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80";
            ?>
            <div class="col-md-3 col-6 mb-4">
                <div class="card related-card h-100">
                    <div class="related-img-container">
                        <img src="<?php echo $relatedImagePath; ?>" class="related-img" alt="<?php echo $item['name']; ?>">
                    </div>
                    <div class="card-body">
                        <h5 class="card-title"><?php echo $item['name']; ?></h5>
                        <div class="related-action">
                            <span class="related-price">$<?php echo number_format($item['price'], 2); ?></span>
                            <a href="single-food.php?id=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>
    
    <!-- JavaScript -->
    <?php
    if (function_exists('include_all_js')) {
        include_all_js();
    }
    ?>

    <!-- Star Rating Script -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Rating system for reviews
        const stars = document.querySelectorAll('.rating-selector i');
        const ratingInput = document.getElementById('rating-value');
        
        stars.forEach(star => {
            star.addEventListener('click', function() {
                const rating = parseInt(this.dataset.rating);
                ratingInput.value = rating;
                
                // Reset all stars
                stars.forEach(s => s.className = 'far fa-star');
                
                // Fill stars up to the selected rating
                for (let i = 0; i < rating; i++) {
                    stars[i].className = 'fas fa-star text-warning';
                }
            });
            
            star.addEventListener('mouseover', function() {
                const rating = parseInt(this.dataset.rating);
                
                // Preview the rating on hover
                stars.forEach((s, index) => {
                    s.className = index < rating ? 'fas fa-star text-warning' : 'far fa-star';
                });
            });
            
            star.addEventListener('mouseout', function() {
                const currentRating = parseInt(ratingInput.value);
                
                // Reset to the current rating on mouseout
                stars.forEach((s, index) => {
                    s.className = index < currentRating ? 'fas fa-star text-warning' : 'far fa-star';
                });
            });
        });
        
        // Initialize the rating display
        for (let i = 0; i < 5; i++) {
            stars[i].className = 'fas fa-star text-warning';
        }
        
        // Copy discount code functionality
        const copyButtons = document.querySelectorAll('.copy-code');
        copyButtons.forEach(button => {
            button.addEventListener('click', function() {
                const code = this.dataset.code;
                navigator.clipboard.writeText(code).then(() => {
                    // Change button text temporarily
                    const originalText = this.innerHTML;
                    this.innerHTML = '<i class="fas fa-check me-1"></i> Copied!';
                    this.classList.remove('btn-outline-primary');
                    this.classList.add('btn-success');
                    
                    setTimeout(() => {
                        this.innerHTML = originalText;
                        this.classList.remove('btn-success');
                        this.classList.add('btn-outline-primary');
                    }, 2000);
                });
            });
        });
    });
    </script>

    <style>
.dark-tabs .nav-link {
    color: var(--secondary-color) !important;
}

.dark-tabs .nav-link:hover {
    color: #ff0000 !important;
}

.dark-tabs .nav-link.active {
    background-color: #ffffff !important;
    color: var(--secondary-color) !important;
}

.mt-6 {
    margin-top: 5rem !important;
}

.breadcrumb {
    padding: 0.5rem 0;
}

/* Food Image Styles */
.food-detail-img {
    width: 100%;
    height: 400px;
    object-fit: cover;
    border-radius: 10px;
}

/* Review Card Styles */
.review-card {
    max-height: 300px;
    overflow-y: auto;
}

.review-card p {
    white-space: pre-wrap;
    word-wrap: break-word;
    overflow-wrap: break-word;
    max-height: 150px;
    overflow-y: auto;
}

/* Related Items Styles */
.related-img-container {
    height: 200px;
    overflow: hidden;
}

.related-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* Custom Scrollbar for Review Cards */
.review-card::-webkit-scrollbar {
    width: 6px;
}

.review-card::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

.review-card::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 3px;
}

.review-card::-webkit-scrollbar-thumb:hover {
    background: #555;
}

/* Responsive Adjustments */
@media (max-width: 768px) {
    .food-detail-img {
        height: 300px;
    }
    
    .review-card {
        max-height: 250px;
    }
    
    .review-card p {
        max-height: 120px;
    }
}

@media (max-width: 576px) {
    .food-detail-img {
        height: 250px;
    }
    
    .review-card {
        max-height: 200px;
    }
    
    .review-card p {
        max-height: 100px;
    }
}
    </style>
</body>
</html>