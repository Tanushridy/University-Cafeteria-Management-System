<?php
require_once 'includes/db_connect.php';
require_once 'includes/discounts.php';
session_start();

// Redirect to cart if cart is empty
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    $_SESSION['message'] = 'Your cart is empty. Please add items before checkout.';
    $_SESSION['message_type'] = 'warning';
    header("Location: cart.php");
    exit;
}

// Helper function to sanitize input has been moved to db_connect.php

// Initialize variables
$orderSuccess = false;
$orderError = '';
$orderId = null;
$cartItems = $_SESSION['cart'] ?? [];
$cartDetails = [];
$totalAmount = 0;
$finalTotal = 0;
$discountCode = '';
$discountAmount = 0;
$discountMessage = '';
$discountValid = false;

// Fetch cart details first to calculate totals
if (!empty($cartItems)) {
    $placeholders = implode(',', array_fill(0, count($cartItems), '?'));
    $stmt = $pdo->prepare("SELECT * FROM foods WHERE id IN ($placeholders)");
    $stmt->execute(array_keys($cartItems));
    $cartDetails = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($cartDetails as $item) {
        $totalAmount += $item['price'] * $cartItems[$item['id']];
    }
    $finalTotal = $totalAmount;
}

// Process discount code application
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_discount'])) {
    $discountCode = strtoupper(sanitizeInput($_POST['discount_code'] ?? ''));
    
    if (empty($discountCode)) {
        $discountMessage = 'Please enter a discount code.';
    } else {
        // Prepare cart items in the format expected by validateDiscountCode
        $formattedCartItems = [];
        foreach ($cartDetails as $item) {
            $formattedCartItems[] = [
                'food_id' => $item['id'],
                'price' => $item['price'],
                'quantity' => $cartItems[$item['id']]
            ];
        }
        
        // Check if user is logged in (discounts only for registered users)
        $isRegistered = isset($_SESSION['user_id']);
        
        if (!$isRegistered) {
            $discountMessage = 'Discounts are only available for registered users. Please <a href="login.php">login</a> to apply this discount.';
        } else {
            // Get user's role
            $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $userRole = $stmt->fetchColumn();
            
            $result = validateDiscountCode($pdo, $discountCode, $totalAmount, $formattedCartItems, $isRegistered, $userRole, $_SESSION['user_id']);
            
            if ($result['valid']) {
                $discountValid = true;
                $discountAmount = $result['discount_amount'];
                $finalTotal = $result['new_total'];
                $discountMessage = 'Discount applied successfully!';
                
                // Store the discount information in the session
                $_SESSION['discount'] = [
                    'code' => $discountCode,
                    'id' => $result['discount']['id'],
                    'amount' => $discountAmount
                ];
            } else {
                $discountMessage = $result['message'];
            }
        }
    }
}

// Process order submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $name = sanitizeInput($_POST['name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $notes = sanitizeInput($_POST['notes'] ?? '');
    $payment_method = $_POST['payment_method'] ?? '';

    if (empty($name) || empty($email) || empty($phone) || empty($payment_method)) {
        $orderError = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $orderError = 'Please enter a valid email address.';
    } else {
        try {
            // Calculate totals before starting transaction
            if (!empty($cartItems)) {
                $placeholders = implode(',', array_fill(0, count($cartItems), '?'));
                $stmt = $pdo->prepare("SELECT * FROM foods WHERE id IN ($placeholders)");
                $stmt->execute(array_keys($cartItems));
                $cartDetails = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $totalAmount = 0;
                foreach ($cartDetails as $item) {
                    $totalAmount += $item['price'] * $cartItems[$item['id']];
                }
                $finalTotal = $totalAmount;
            }

            // Skip transactions altogether - perform operations directly
            
            // Check if user is logged in or create a new user
            $user_id = $_SESSION['user_id'] ?? null;
            if (!$user_id) {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user) {
                    $user_id = $user['id'];
                } else {
                    $username = explode('@', $email)[0] . '_' . time();
                    $stmt = $pdo->prepare("INSERT INTO users (username, email, full_name, phone, password, role) VALUES (?, ?, ?, ?, '', 'guest')");
                    $stmt->execute([$username, $email, $name, $phone]);
                    $user_id = $pdo->lastInsertId();
                }
            }

            // Get discount info from session if it exists
            $discountId = null;
            $discountAmount = 0;
            $discountCode = null;
            
            if (isset($_SESSION['discount'])) {
                $discountId = $_SESSION['discount']['id'];
                $discountAmount = $_SESSION['discount']['amount'];
                $discountCode = $_SESSION['discount']['code'];
                
                // Update final total with discount
                $finalTotal = $totalAmount - $discountAmount;
            }

            // Insert order with discount information
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, order_date, status, total_amount, discount_amount, discount_code) VALUES (?, NOW(), 'pending', ?, ?, ?)");
            $stmt->execute([$user_id, $finalTotal, $discountAmount, $discountCode]);
            $order_id = $pdo->lastInsertId();

            // Insert order items
            $stmt = $pdo->prepare("INSERT INTO order_items (order_id, food_id, quantity, price) VALUES (?, ?, ?, ?)");
            foreach ($cartDetails as $item) {
                $stmt->execute([$order_id, $item['id'], $cartItems[$item['id']], $item['price']]);
            }

            // If a discount was applied, record its usage
            if ($discountId && isset($_SESSION['user_id'])) {
                applyDiscountToOrder($pdo, $order_id, $_SESSION['user_id'], $discountId, $discountAmount);
            }

            $_SESSION['cart'] = [];
            unset($_SESSION['discount']); // Clear discount after order
            $orderSuccess = true;
            $orderId = $order_id;
        } catch (Exception $e) {
            // Simply catch and report errors without transaction management
            $orderError = 'An error occurred while processing your order: ' . $e->getMessage();
        }
    }
}

// Fetch user data if logged in
$userData = ['name' => '', 'email' => '', 'phone' => ''];
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT full_name, email, phone FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $userData = [
            'name' => $user['full_name'],
            'email' => $user['email'],
            'phone' => $user['phone'] ?? ''
        ];
    }
}

// Calculate total
$finalTotal = $totalAmount;
if (isset($_SESSION['discount'])) {
    $finalTotal = $totalAmount - $_SESSION['discount']['amount'];
}
?>

<!DOCTYPE html>
<html lang="en">
<?php include 'includes/head.php'; ?>

<body>
    <?php include 'includes/navbar.php'; ?>

    <!-- Hero Section -->
    <section class="py-5 bg-danger text-white" style="margin-top: 80px;">
        <div class="container text-center">
            <h1 class="display-4">Checkout</h1>
            <p class="lead">Complete your order and enjoy our delicious food!</p>
        </div>
    </section>

    <div class="container py-5">
        <?php if ($orderSuccess): ?>
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card border-success shadow-sm">
                        <div class="card-header bg-success text-white py-3">
                            <h3 class="mb-0 text-center">Order Placed Successfully!</h3>
                        </div>
                        <div class="card-body p-5">
                            <div class="text-center mb-4">
                                <i class="fas fa-check-circle text-success" style="font-size: 6rem;"></i>
                            </div>
                            <h4 class="text-center mb-4">Thank you for your order!</h4>
                            <div class="alert alert-light border text-center">
                                <p class="mb-0">Your order number: <strong>#<?php echo $orderId; ?></strong></p>
                            </div>
                            <p class="text-center mb-4">We've received your order and will begin processing it right away. You will receive a confirmation email shortly.</p>
                            
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <p class="text-center">You can view your order details and track the status in your <a href="profile.php#orders" class="text-danger fw-bold">profile page</a>.</p>
                            <?php else: ?>
                                <p class="text-center">Create an account or log in to track your order status and manage your orders.</p>
                            <?php endif; ?>
                            
                            <div class="text-center mt-4">
                                <a href="menu.php" class="btn btn-danger btn-lg px-4">
                                    <i class="fas fa-utensils me-2"></i> Continue Shopping
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <?php if (!empty($orderError)): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i> <?php echo $orderError; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <div class="row">
                <div class="col-lg-8">
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-light py-3">
                            <h4 class="mb-0"><i class="fas fa-user-circle me-2 text-danger"></i>Personal Information</h4>
                        </div>
                        <div class="card-body p-4">
                            <form action="checkout.php" method="post" id="checkout-form">
                                <div class="row mb-3">
                                    <div class="col-md-6 mb-3 mb-md-0">
                                        <label for="name" class="form-label">Full Name</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                                            <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($userData['name']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="email" class="form-label">Email Address</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($userData['email']); ?>" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6 mb-3 mb-md-0">
                                        <label for="phone" class="form-label">Phone Number</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                            <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($userData['phone']); ?>" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="notes" class="form-label">Order Notes (Optional)</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-pencil-alt"></i></span>
                                        <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Special instructions for delivery or food preparation"><?php echo isset($notes) ? htmlspecialchars($notes) : ''; ?></textarea>
                                    </div>
                                </div>

                                <div class="card mb-4">
                                    <div class="card-header bg-light py-3">
                                        <h5 class="mb-0"><i class="fas fa-credit-card me-2 text-danger"></i>Payment Method</h5>
                                    </div>
                                    <div class="card-body p-3">
                                        <div class="form-check mb-3">
                                            <input class="form-check-input" type="radio" name="payment_method" id="payment_cash" value="cash" checked>
                                            <label class="form-check-label" for="payment_cash">
                                                <i class="fas fa-money-bill-wave me-2 text-success"></i>Cash on Delivery
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" name="place_order" class="btn btn-danger btn-lg py-3">
                                        <i class="fas fa-check-circle me-2"></i> Place Order
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="position-sticky" style="top: 2rem;">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-dark text-white py-3">
                                <h4 class="mb-0"><i class="fas fa-shopping-basket me-2"></i>Order Summary</h4>
                            </div>
                            <div class="card-body p-0">
                                <ul class="list-group list-group-flush">
                                    <?php if (!empty($cartDetails)): ?>
                                        <?php foreach ($cartDetails as $item): ?>
                                            <li class="list-group-item py-3">
                                                <div class="d-flex">
                                                    <div class="flex-shrink-0">
                                                        <?php
                                                        $imagePath = !empty($item['image_path']) 
                                                            ? $item['image_path'] 
                                                            : "https://images.unsplash.com/photo-" . (1500000000 + $item['id'] * 5437) . "?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80";
                                                        ?>
                                                        <img src="<?php echo $imagePath; ?>" alt="<?php echo $item['name']; ?>" class="img-thumbnail" style="width: 60px;">
                                                    </div>
                                                    <div class="flex-grow-1 ms-3">
                                                        <h6 class="my-0"><?php echo $item['name']; ?></h6>
                                                        <small class="text-muted">
                                                            <?php echo $cartItems[$item['id']]; ?> x $<?php echo number_format($item['price'], 2); ?>
                                                        </small>
                                                    </div>
                                                    <span class="text-dark fw-bold">
                                                        $<?php echo number_format($item['price'] * $cartItems[$item['id']], 2); ?>
                                                    </span>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <li class="list-group-item py-3">
                                            <div class="alert alert-warning mb-0">
                                                <i class="fas fa-exclamation-triangle me-2"></i> Your cart is empty.
                                            </div>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <!-- Discount Code Section -->
                                    <li class="list-group-item py-3">
                                        <form action="checkout.php" method="post" id="discount-form">
                                            <div class="mb-2">
                                                <label for="discount_code" class="form-label fw-bold">
                                                    <i class="fas fa-tag me-1 text-success"></i> Discount Code
                                                    <?php if (!isset($_SESSION['user_id'])): ?>
                                                        <span class="badge bg-danger ms-1">Registered Users Only</span>
                                                    <?php endif; ?>
                                                </label>
                                                <div class="input-group mb-2">
                                                    <input type="text" class="form-control" id="discount_code" 
                                                        name="discount_code" placeholder="Enter code" 
                                                        value="<?php echo htmlspecialchars($discountCode); ?>"
                                                        <?php echo isset($_SESSION['user_id']) ? '' : 'disabled'; ?>>
                                                    <button class="btn btn-success" type="submit" name="apply_discount" 
                                                        id="apply_discount" <?php echo isset($_SESSION['user_id']) ? '' : 'disabled'; ?>>
                                                        Apply
                                                    </button>
                                                </div>
                                                <?php if ($discountMessage): ?>
                                                    <div class="<?php echo $discountValid ? 'text-success' : 'text-danger'; ?> small">
                                                        <?php echo $discountMessage; ?>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!isset($_SESSION['user_id'])): ?>
                                                    <div class="text-muted small">
                                                        <i class="fas fa-info-circle me-1"></i> 
                                                        <a href="login.php">Log in</a> or <a href="register.php">create an account</a> to use discount codes.
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </form>
                                    </li>
                                    
                                    <li class="list-group-item d-flex justify-content-between py-3">
                                        <span class="fw-bold">Subtotal:</span>
                                        <span>$<?php echo number_format($totalAmount, 2); ?></span>
                                    </li>
                                    <?php if ($discountAmount > 0): ?>
                                    <li class="list-group-item d-flex justify-content-between py-3 text-success">
                                        <span class="fw-bold"><i class="fas fa-tag me-1"></i> Discount:</span>
                                        <span>-$<?php echo number_format($discountAmount, 2); ?></span>
                                    </li>
                                    <?php endif; ?>
                                    <li class="list-group-item d-flex justify-content-between py-3 bg-light">
                                        <span class="fw-bold fs-5">Total:</span>
                                        <span class="fw-bold fs-5">$<?php echo number_format($finalTotal, 2); ?></span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="card shadow-sm mb-4">
                            <div class="card-body">
                                <h5 class="card-title mb-3"><i class="fas fa-shield-alt me-2 text-danger"></i>Secure Checkout</h5>
                                <hr>
                                <p class="card-text small text-muted mb-0">
                                    <i class="fas fa-utensils me-1"></i> Enjoy your meal!
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php include 'includes/footer.php'; ?>

    <!-- JavaScript -->
    <?php
    if (function_exists('include_all_js')) {
        include_all_js();
    }
    ?>
</body>
</html>