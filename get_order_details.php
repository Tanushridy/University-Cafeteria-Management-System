<?php
include('includes/db_connect.php');

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "Unauthorized access";
    exit();
}

// Check if order ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "Invalid order ID";
    exit();
}

$order_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// Get order details
$stmt = $pdo->prepare("
    SELECT o.*, u.full_name, u.email, u.phone
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if order exists and belongs to the user
if (!$order) {
    echo "Order not found or you don't have permission to view it";
    exit();
}

// Get order items
$stmt = $pdo->prepare("
    SELECT oi.*, f.name, f.image_path
    FROM order_items oi
    JOIN foods f ON oi.food_id = f.id
    WHERE oi.order_id = ?
");
$stmt->execute([$order_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="order-details">
    <div class="row mb-4">
        <div class="col-md-6">
            <h6 class="text-muted">Order Information</h6>
            <p class="mb-1"><strong>Order ID:</strong> #<?php echo $order['id']; ?></p>
            <p class="mb-1"><strong>Date:</strong> <?php echo date('F d, Y h:i A', strtotime($order['order_date'])); ?></p>
            <p class="mb-1"><strong>Status:</strong> 
                <?php 
                $status_class = '';
                switch ($order['status']) {
                    case 'pending':
                        $status_class = 'bg-warning';
                        break;
                    case 'processing':
                        $status_class = 'bg-info';
                        break;
                    case 'completed':
                        $status_class = 'bg-success';
                        break;
                    case 'cancelled':
                        $status_class = 'bg-danger';
                        break;
                }
                ?>
                <span class="badge <?php echo $status_class; ?>">
                    <?php echo ucfirst($order['status']); ?>
                </span>
            </p>
            <p class="mb-1"><strong>Total Amount:</strong> $<?php echo number_format($order['total_amount'], 2); ?></p>
        </div>
        <div class="col-md-6">
            <h6 class="text-muted">Customer Information</h6>
            <p class="mb-1"><strong>Name:</strong> <?php echo htmlspecialchars($order['full_name']); ?></p>
            <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></p>
            <p class="mb-1"><strong>Phone:</strong> <?php echo htmlspecialchars($order['phone']); ?></p>
            <p class="mb-1"><strong>Delivery Address:</strong> <?php echo htmlspecialchars($order['delivery_address']); ?></p>
        </div>
    </div>
    
    <h6 class="border-bottom pb-2 mb-3">Order Items</h6>
    
    <?php if (count($items) > 0): ?>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="table-light">
                    <tr>
                        <th width="60">Image</th>
                        <th>Item</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $subtotal = 0;
                    foreach ($items as $item): 
                        $item_total = $item['price'] * $item['quantity'];
                        $subtotal += $item_total;
                    ?>
                        <tr>
                            <td>
                                <img src="<?php echo htmlspecialchars($item['image_path']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="img-thumbnail" width="50">
                            </td>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td>$<?php echo number_format($item['price'], 2); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td>$<?php echo number_format($item_total, 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <th colspan="4" class="text-end">Subtotal:</th>
                        <th>$<?php echo number_format($subtotal, 2); ?></th>
                    </tr>
                    <tr>
                        <th colspan="4" class="text-end">Tax:</th>
                        <th>$<?php echo number_format($order['total_amount'] - $subtotal, 2); ?></th>
                    </tr>
                    <tr>
                        <th colspan="4" class="text-end">Total:</th>
                        <th>$<?php echo number_format($order['total_amount'], 2); ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-info">No items found for this order.</div>
    <?php endif; ?>
</div> 