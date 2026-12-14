<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $product_id = $_POST['product_id'] ?? null;
    $action = $_POST['action'];

    if ($product_id !== null) {
        $pid = intval($product_id);
        $p_res = mysqli_query($conn, "SELECT product_price FROM product WHERE product_id = '$pid'");
        $unit_price = ($p_row = mysqli_fetch_assoc($p_res)) ? floatval($p_row['product_price']) : 0;

        if ($action === 'increase') {
            $_SESSION['cart'][$product_id]['quantity'] = ($_SESSION['cart'][$product_id]['quantity'] ?? 0) + 1;
            $check_db = mysqli_query($conn, "SELECT * FROM cart WHERE user_id='$user_id' AND product_id='$pid' AND order_id IS NULL");
            if (mysqli_num_rows($check_db) > 0) {
                $c_row = mysqli_fetch_assoc($check_db);
                $new_qty = $c_row['quantity'] + 1;
                mysqli_query($conn, "UPDATE cart SET quantity = '$new_qty', price = '$unit_price' WHERE user_id='$user_id' AND product_id='$pid' AND order_id IS NULL");
            } else {
                mysqli_query($conn, "INSERT INTO cart (order_id, user_id, product_id, quantity, price) VALUES (NULL, '$user_id', '$pid', 1, '$unit_price')");
            }
        } elseif ($action === 'decrease') {
            if (isset($_SESSION['cart'][$product_id])) {
                $_SESSION['cart'][$product_id]['quantity'] -= 1;
                if ($_SESSION['cart'][$product_id]['quantity'] <= 0) {
                    unset($_SESSION['cart'][$product_id]);
                    mysqli_query($conn, "DELETE FROM cart WHERE user_id='$user_id' AND product_id='$pid' AND order_id IS NULL");
                } else {
                    $new_qty = $_SESSION['cart'][$product_id]['quantity'];
                    mysqli_query($conn, "UPDATE cart SET quantity = '$new_qty', price = '$unit_price' WHERE user_id='$user_id' AND product_id='$pid' AND order_id IS NULL");
                }
            }
        } elseif ($action === 'remove') {
            unset($_SESSION['cart'][$product_id]);
            mysqli_query($conn, "DELETE FROM cart WHERE user_id='$user_id' AND product_id='$pid' AND order_id IS NULL");
        }
    }

    // Now recalculate totals
    require_once 'discount_helper.php';
    
    $grand_total = 0;
    $total_quantity = 0;
    $item_subtotal = 0;
    $item_qty = 0;
    
    foreach ($_SESSION['cart'] as $id => $item) {
        $qty = $item['quantity'];
        // Fetch price from DB always to be accurate
        $q = mysqli_query($conn, "SELECT product_price FROM product WHERE product_id = '$id'");
        if ($row = mysqli_fetch_assoc($q)) {
            $price = floatval($row['product_price']);
            $grand_total += $price * $qty;
            $total_quantity += $qty;
            if ($id == $product_id) {
                $item_subtotal = $price * $qty;
                $item_qty = $qty;
            }
        }
    }
    
    // Calculate discounts
    $applied_coupon = $_SESSION['applied_coupon'] ?? null;
    $discount_percentage = 0;
    $discount_amount = 0;
    $discount_label = '';
    
    $group_discount = calculateGroupDiscount($conn, $total_quantity, $grand_total);
    $group_msg = getGroupDiscountMessage($conn, $total_quantity);
    
    if ($applied_coupon) {
        // Re-validate coupon against new subtotal
        $validation = validateCoupon($conn, $applied_coupon['code'], $user_id, $grand_total);
        if (!$validation['valid']) {
            // Coupon no longer valid (e.g., dropped below min order)
            unset($_SESSION['applied_coupon']);
            $applied_coupon = null;
            // Fallback to group discount if any
            if ($group_discount['percentage'] > 0) {
                $discount_percentage = $group_discount['percentage'];
                $discount_amount = $group_discount['amount'];
                $discount_label = $group_discount['label'];
            }
        } else {
            // Coupon still valid, recalculate amount
            $discount_percentage = floatval($applied_coupon['discount_value']);
            $discount_amount = calculateDiscountAmount($grand_total, $discount_percentage);
            $discount_label = $applied_coupon['offer_name'] ?? $applied_coupon['code'];
            $_SESSION['applied_coupon']['discount_amount'] = $discount_amount;
        }
    } elseif ($group_discount['percentage'] > 0) {
        $discount_percentage = $group_discount['percentage'];
        $discount_amount = $group_discount['amount'];
        $discount_label = $group_discount['label'];
    }
    
    $final_total = $grand_total - $discount_amount;
    
    $cart_count = count($_SESSION['cart']);
    echo json_encode([
        'success' => true,
        'grand_total' => $grand_total,
        'final_total' => $final_total,
        'discount_amount' => $discount_amount,
        'discount_label' => $discount_label,
        'group_msg' => $group_msg,
        'total_quantity' => $total_quantity,
        'item_subtotal' => $item_subtotal,
        'item_qty' => $item_qty,
        'cart_count' => $cart_count,
        'empty' => empty($_SESSION['cart']),
        'coupon_dropped' => (isset($_SESSION['applied_coupon']) && !$applied_coupon) // Indicates coupon was dropped due to validation failure
    ]);
    exit;
}
