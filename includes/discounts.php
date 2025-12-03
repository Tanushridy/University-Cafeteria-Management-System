<?php
/**
 * Helper functions for dealing with discounts
 */

/**
 * Get all active discounts that are currently valid
 * 
 * @param PDO $pdo Database connection
 * @param bool $for_registered_only Whether to return only discounts for registered users
 * @param string|null $user_role User's role to filter eligible discounts
 * @param int|null $user_id User's ID to check first-order discounts
 * @return array Array of discount objects
 */
function getActiveDiscounts($pdo, $for_registered_only = false, $user_role = null, $user_id = null) {
    // Start with base query
    $query = "
        SELECT * FROM discounts 
        WHERE is_active = 1 
        AND NOW() BETWEEN start_date AND end_date
        AND (usage_limit IS NULL OR current_usage < usage_limit)
    ";
    
    $params = [];
    
    // Add role filtering if applicable
    if ($user_role) {
        $query .= " AND (eligible_roles IS NULL OR FIND_IN_SET(?, eligible_roles) > 0)";
        $params[] = $user_role;
    }
    
    // Add first order filtering
    if ($user_id) {
        $query .= " AND (first_order_only = 0 OR (first_order_only = 1 AND (SELECT COUNT(*) FROM orders WHERE user_id = ? AND status != 'cancelled') = 0))";
        $params[] = $user_id;
    }
    
    $query .= " ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get active discounts that apply to a specific food item
 * 
 * @param PDO $pdo Database connection
 * @param int $food_id Food ID to check for
 * @param string|null $user_role User's role to filter eligible discounts
 * @param int|null $user_id User's ID to check first-order discounts
 * @return array Array of discount objects
 */
function getDiscountsForFood($pdo, $food_id, $user_role = null, $user_id = null) {
    // Start with base query
    $query = "
        SELECT d.* FROM discounts d
        WHERE d.is_active = 1 
        AND NOW() BETWEEN d.start_date AND d.end_date
        AND (d.usage_limit IS NULL OR d.current_usage < d.usage_limit)
        AND (
            d.applies_to = 'all' 
            OR d.id IN (
                SELECT discount_id FROM discount_foods WHERE food_id = ?
            )
        )
    ";
    
    $params = [$food_id];
    
    // Add role filtering if applicable
    if ($user_role) {
        $query .= " AND (d.eligible_roles IS NULL OR FIND_IN_SET(?, d.eligible_roles) > 0)";
        $params[] = $user_role;
    }
    
    // Add first order filtering
    if ($user_id) {
        $query .= " AND (d.first_order_only = 0 OR (d.first_order_only = 1 AND (SELECT COUNT(*) FROM orders WHERE user_id = ? AND status != 'cancelled') = 0))";
        $params[] = $user_id;
    }
    
    $query .= " ORDER BY d.created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Validate a discount code
 * 
 * @param PDO $pdo Database connection
 * @param string $code Discount code to check
 * @param float $order_total Total order amount
 * @param array $cart_items Items in the cart
 * @param bool $is_registered Whether the user is registered
 * @param string|null $user_role The user's role (student, normal, guest)
 * @param int|null $user_id The user's ID for checking first order status
 * @return array|false Discount data if valid, false otherwise with error message
 */
function validateDiscountCode($pdo, $code, $order_total, $cart_items, $is_registered = false, $user_role = null, $user_id = null) {
    // Registered users only check happens at the UI level, as this same function is used for admin too
    
    $stmt = $pdo->prepare("
        SELECT * FROM discounts 
        WHERE code = ? AND is_active = 1 
        AND NOW() BETWEEN start_date AND end_date
        AND (usage_limit IS NULL OR current_usage < usage_limit)
    ");
    
    $stmt->execute([strtoupper($code)]);
    $discount = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$discount) {
        return ['valid' => false, 'message' => 'Invalid or expired discount code.'];
    }
    
    // Check minimum order value
    if ($order_total < $discount['min_order_value']) {
        return [
            'valid' => false, 
            'message' => 'This discount requires a minimum order of $' . number_format($discount['min_order_value'], 2) . '.'
        ];
    }
    
    // Check role-based eligibility
    if ($discount['eligible_roles'] && $user_role) {
        $eligibleRoles = explode(',', $discount['eligible_roles']);
        if (!in_array($user_role, $eligibleRoles)) {
            return [
                'valid' => false,
                'message' => 'This discount is only available for ' . implode(', ', array_map('ucfirst', $eligibleRoles)) . ' users.'
            ];
        }
    }
    
    // Check if first-order only
    if ($discount['first_order_only'] && $user_id) {
        // Check if user has any previous orders
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM orders 
            WHERE user_id = ? AND status != 'cancelled'
        ");
        $stmt->execute([$user_id]);
        $orderCount = $stmt->fetchColumn();
        
        if ($orderCount > 0) {
            return [
                'valid' => false,
                'message' => 'This discount is only available for first-time orders.'
            ];
        }
    }
    
    // If specific foods, check if at least one item in cart qualifies
    if ($discount['applies_to'] === 'specific') {
        $stmt = $pdo->prepare("SELECT food_id FROM discount_foods WHERE discount_id = ?");
        $stmt->execute([$discount['id']]);
        $discountFoods = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $hasQualifyingItem = false;
        foreach ($cart_items as $item) {
            if (in_array($item['food_id'], $discountFoods)) {
                $hasQualifyingItem = true;
                break;
            }
        }
        
        if (!$hasQualifyingItem) {
            return [
                'valid' => false, 
                'message' => 'This discount only applies to specific menu items that are not in your cart.'
            ];
        }
    }
    
    // Calculate discount amount
    $discount_amount = 0;
    
    if ($discount['discount_type'] === 'percentage') {
        if ($discount['applies_to'] === 'all') {
            $discount_amount = $order_total * ($discount['discount_value'] / 100);
        } else {
            // Calculate only on qualifying items
            $stmt = $pdo->prepare("SELECT food_id FROM discount_foods WHERE discount_id = ?");
            $stmt->execute([$discount['id']]);
            $discountFoods = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            foreach ($cart_items as $item) {
                if (in_array($item['food_id'], $discountFoods)) {
                    $item_total = $item['price'] * $item['quantity'];
                    $discount_amount += $item_total * ($discount['discount_value'] / 100);
                }
            }
        }
    } else {
        // Fixed amount discount
        if ($discount['applies_to'] === 'all') {
            $discount_amount = min($order_total, $discount['discount_value']);
        } else {
            // Calculate total of qualifying items
            $stmt = $pdo->prepare("SELECT food_id FROM discount_foods WHERE discount_id = ?");
            $stmt->execute([$discount['id']]);
            $discountFoods = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            $qualifying_total = 0;
            foreach ($cart_items as $item) {
                if (in_array($item['food_id'], $discountFoods)) {
                    $qualifying_total += $item['price'] * $item['quantity'];
                }
            }
            
            $discount_amount = min($qualifying_total, $discount['discount_value']);
        }
    }
    
    return [
        'valid' => true,
        'discount' => $discount,
        'discount_amount' => $discount_amount,
        'new_total' => $order_total - $discount_amount
    ];
}

/**
 * Apply a discount to an order
 * 
 * @param PDO $pdo Database connection
 * @param int $order_id Order ID
 * @param int $user_id User ID (null for guest)
 * @param int $discount_id Discount ID
 * @param float $amount_saved Amount saved by the discount
 * @return bool Whether the discount was applied successfully
 */
function applyDiscountToOrder($pdo, $order_id, $user_id, $discount_id, $amount_saved) {
    try {
        $pdo->beginTransaction();
        
        // Update the order
        $stmt = $pdo->prepare("
            UPDATE orders o
            JOIN discounts d ON d.id = ?
            SET o.discount_amount = ?,
                o.discount_code = d.code
            WHERE o.id = ?
        ");
        $stmt->execute([$discount_id, $amount_saved, $order_id]);
        
        // Record usage for registered users
        if ($user_id) {
            $stmt = $pdo->prepare("
                INSERT INTO user_discounts (user_id, discount_id, order_id, amount_saved)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$user_id, $discount_id, $order_id, $amount_saved]);
        }
        
        // Increment usage count
        $stmt = $pdo->prepare("
            UPDATE discounts 
            SET current_usage = current_usage + 1
            WHERE id = ?
        ");
        $stmt->execute([$discount_id]);
        
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log('Error applying discount: ' . $e->getMessage());
        return false;
    }
}

/**
 * Format discount as user-friendly text
 * 
 * @param array $discount Discount data
 * @return string Formatted discount description
 */
function formatDiscountText($discount) {
    $text = '';
    
    if ($discount['discount_type'] === 'percentage') {
        $text = $discount['discount_value'] . '% off';
    } else {
        $text = '$' . number_format($discount['discount_value'], 2) . ' off';
    }
    
    if ($discount['applies_to'] === 'specific') {
        $text .= ' select items';
    } else {
        $text .= ' your order';
    }
    
    if ($discount['min_order_value'] > 0) {
        $text .= ' on orders over $' . number_format($discount['min_order_value'], 2);
    }
    
    return $text;
}

/**
 * Get discounts available for the current user
 * 
 * @param PDO $pdo Database connection
 * @param bool $is_registered Whether the user is registered
 * @param string|null $user_role The user's role
 * @param int|null $user_id The user's ID
 * @return array Available discounts
 */
function getAvailableDiscounts($pdo, $is_registered = false, $user_role = null, $user_id = null) {
    $discounts = getActiveDiscounts($pdo, $is_registered, $user_role, $user_id);
    
    // Format discounts for display
    foreach ($discounts as &$discount) {
        $discount['formatted_text'] = formatDiscountText($discount);
        
        // Add role eligibility info
        if ($discount['eligible_roles']) {
            $eligibleRoles = explode(',', $discount['eligible_roles']);
            $discount['role_text'] = 'Only for ' . implode(', ', array_map('ucfirst', $eligibleRoles)) . ' users';
        } else {
            $discount['role_text'] = 'All users';
        }
        
        // Add first order info
        if ($discount['first_order_only']) {
            $discount['first_order_text'] = 'First order only';
        } else {
            $discount['first_order_text'] = '';
        }
    }
    
    return $discounts;
}
?> 