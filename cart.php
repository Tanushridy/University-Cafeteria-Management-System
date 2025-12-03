<?php
require_once 'includes/db_connect.php';
session_start();

// Process cart updates
if (isset($_POST['update_cart'])) {
    foreach ($_POST['quantity'] as $id => $qty) {
        $id = (int)$id;
        $qty = (int)$qty;
        
        if ($qty > 0 && $qty <= 10) {
            $_SESSION['cart'][$id] = $qty;
        } elseif ($qty <= 0) {
            unset($_SESSION['cart'][$id]);
        } else {
            $_SESSION['cart'][$id] = 10; // Cap at 10
        }
    }
    
    $_SESSION['message'] = 'Cart updated successfully!';
    $_SESSION['message_type'] = 'success';
    
    // Redirect to refresh the page
    header("Location: cart.php");
    exit;
}

// Process item removal
if (isset($_GET['remove'])) {
    $id = (int)$_GET['remove'];
    if (isset($_SESSION['cart'][$id])) {
        unset($_SESSION['cart'][$id]);
        $_SESSION['message'] = 'Item removed from cart!';
        $_SESSION['message_type'] = 'success';
    }
    
    // Redirect to refresh the page
    header("Location: cart.php");
    exit;
}

$cartItems = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
$cartDetails = [];
$totalAmount = 0;

if (!empty($cartItems)) {
    $placeholders = implode(',', array_fill(0, count($cartItems), '?'));
    $stmt = $pdo->prepare("SELECT * FROM foods WHERE id IN ($placeholders)");
    $stmt->execute(array_keys($cartItems));
    $cartDetails = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate total amount
    foreach ($cartDetails as $item) {
        $totalAmount += $item['price'] * $cartItems[$item['id']];
    }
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
            <h1 class="display-4">Your Shopping Cart</h1>
            <p class="lead">Review your items before checkout</p>
        </div>
    </section>

    <!-- Cart Section -->
    <section class="py-5">
        <div class="container">
            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-<?php echo $_SESSION['message_type']; ?> alert-dismissible fade show mb-4 shadow-sm" role="alert">
                    <i class="fas fa-<?php echo $_SESSION['message_type'] === 'success' ? 'check-circle' : 'exclamation-circle'; ?> me-2"></i>
                    <?php echo $_SESSION['message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['message']); unset($_SESSION['message_type']); ?>
            <?php endif; ?>
            
            <?php if (empty($cartDetails)): ?>
                <div class="row justify-content-center">
                    <div class="col-md-8">
                        <div class="card shadow-sm border-0 mb-4">
                            <div class="card-body p-5 text-center">
                                <div class="mb-4">
                                    <i class="fas fa-shopping-cart text-muted" style="font-size: 4rem;"></i>
                                </div>
                                <h3 class="mb-3">Your cart is empty</h3>
                                <p class="text-muted mb-4">Looks like you haven't added any items to your cart yet.</p>
                                <a href="menu.php" class="btn btn-danger btn-lg px-5">
                                    <i class="fas fa-utensils me-2"></i> Browse Menu
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="row">
                    <div class="col-lg-8">
                        <div class="card shadow-sm border-0 mb-4">
                            <div class="card-header bg-light py-3">
                                <h4 class="mb-0"><i class="fas fa-shopping-basket me-2 text-danger"></i>Cart Items</h4>
                            </div>
                            <div class="card-body p-0">
                                <form action="cart.php" method="post">
                                    <div class="table-responsive">
                                        <table class="table table-hover mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th class="ps-4">Item</th>
                                                    <th>Price</th>
                                                    <th>Quantity</th>
                                                    <th>Total</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($cartDetails as $item): ?>
                                                    <tr>
                                                        <td class="align-middle ps-4">
                                                            <div class="d-flex align-items-center">
                                                                <?php 
                                                                // If image path is empty or doesn't exist, use a placeholder
                                                                $imagePath = (!empty($item['image_path'])) 
                                                                    ? $item['image_path'] 
                                                                    : "https://images.unsplash.com/photo-" . (1500000000 + $item['id'] * 4732) . "?ixlib=rb-4.0.3&auto=format&fit=crop&w=300&q=80";
                                                                ?>
                                                                <img src="<?php echo $imagePath; ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="img-fluid rounded me-3" style="width: 60px; height: 60px; object-fit: cover;">
                                                                <a href="single-food.php?id=<?php echo $item['id']; ?>" class="text-decoration-none text-dark fw-medium">
                                                                    <?php echo htmlspecialchars($item['name']); ?>
                                                                </a>
                                                            </div>
                                                        </td>
                                                        <td class="align-middle text-muted"><?php echo number_format($item['price'], 2); ?></td>
                                                        <td class="align-middle">
                                                            <div class="input-group input-group-sm" style="width: 100px;">
                                                                <input type="number" name="quantity[<?php echo $item['id']; ?>]" 
                                                                    value="<?php echo $cartItems[$item['id']]; ?>" 
                                                                    min="0" max="10" class="form-control text-center">
                                                            </div>
                                                        </td>
                                                        <td class="align-middle fw-bold"><?php echo number_format($item['price'] * $cartItems[$item['id']], 2); ?></td>
                                                        <td class="align-middle">
                                                            <a href="cart.php?remove=<?php echo $item['id']; ?>" 
                                                                class="btn btn-sm btn-outline-danger" 
                                                                onclick="return confirm('Are you sure you want to remove this item?');">
                                                                <i class="fas fa-trash me-1"></i> Remove
                                                            </a>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="p-4 border-top">
                                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center">
                                            <a href="menu.php" class="btn btn-outline-secondary mb-3 mb-md-0">
                                                <i class="fas fa-arrow-left me-2"></i> Continue Shopping
                                            </a>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="position-sticky" style="top: 2rem;">
                            <div class="card shadow-sm border-0 mb-4">
                                <div class="card-header bg-dark text-white py-3">
                                    <h4 class="mb-0"><i class="fas fa-receipt me-2"></i>Order Summary</h4>
                                </div>
                                <div class="card-body p-0">
                                    <div class="p-3">
                                        <div class="d-flex justify-content-between mb-3 pb-3 border-bottom">
                                            <span>Subtotal</span>
                                            <span class="fw-bold"><?php echo number_format($totalAmount, 2); ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-3 pb-3 border-bottom">
                                            <span>Tax</span>
                                            <span class="fw-bold">Calculated at checkout</span>
                                        </div>
                                        <div class="d-flex justify-content-between fw-bold mb-0">
                                            <span class="fs-5">Total</span>
                                            <span class="fs-5 text-danger"><?php echo number_format($totalAmount, 2); ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer p-4">
                                    <a href="checkout.php" class="btn btn-danger btn-lg w-100 py-3">
                                        <i class="fas fa-credit-card me-2"></i> Proceed to Checkout
                                    </a>
                                    <div class="mt-3 text-center">
                                        <small class="text-muted">Secure payment options available</small>
                                    </div>
                                </div>
                            </div>
                        
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

    <!-- JavaScript -->
    <?php
    if (function_exists('include_all_js')) {
        include_all_js();
    }
    ?>
</body>
</html>