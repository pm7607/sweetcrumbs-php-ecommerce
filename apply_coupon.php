<?php
/**
 * apply_coupon.php - AJAX endpoint to validate and apply a coupon code
 */
session_start();
require_once 'config.php';
require_once 'discount_helper.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Please login to apply a coupon.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request.']);
    exit;
}

$user_id = intval($_SESSION['user_id']);
$code = isset($_POST['coupon_code']) ? strtoupper(trim($_POST['coupon_code'])) : '';

// Calculate totals from DB (never trust frontend)
$subtotal = 0;
$total_quantity = 0;

if (isset($_POST['direct_product_id'])) {
    // Single product direct checkout flow
    $pid = intval($_POST['direct_product_id']);
    $qty = intval($_POST['direct_quantity'] ?? 1);
    $weight = $_POST['direct_weight'] ?? 'Standard';
    
    $stmt = $conn->prepare("SELECT p.product_price, c.category_name FROM product p LEFT JOIN categories c ON p.category_id = c.category_id WHERE p.product_id = ?");
    $stmt->bind_param("i", $pid);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($row) {
        $base = floatval($row['product_price']);
        $cat = strtolower($row['category_name']);
        $mult = 1;
        
        if (strpos($cat, 'cake') !== false) {
            if ($weight == '1kg') $mult = 2;
            if ($weight == '2kg') $mult = 4;
        } elseif (strpos($cat, 'pastry') !== false) {
            if ($weight == 'Box of 2 Pieces') $mult = 2;
            if ($weight == 'Box of 4 Pieces') $mult = 4;
            if ($weight == 'Box of 6 Pieces') $mult = 6;
        } elseif (strpos($cat, 'cookie') !== false) {
            if ($weight == '20 Grams') $mult = 2;
            if ($weight == '50 Grams') $mult = 5;
            if ($weight == '100 Grams') $mult = 10;
        } elseif (strpos($cat, 'bread') !== false) {
            if ($weight == 'Family Size Loaf') $mult = 2;
            if ($weight == 'Jumbo Loaf') $mult = 3;
        }
        
        $subtotal = $base * $mult * $qty;
        $total_quantity = $qty;
    }
} else {
    // Standard Cart flow
    $cart_totals = calculateCartTotals($conn);
    $subtotal = $cart_totals['subtotal'];
    $total_quantity = $cart_totals['total_quantity'];
}

if ($subtotal <= 0) {
    echo json_encode(['success' => false, 'error' => 'Your cart is empty.']);
    exit;
}

// Validate the coupon
$validation = validateCoupon($conn, $code, $user_id, $subtotal);

if (!$validation['valid']) {
    echo json_encode(['success' => false, 'error' => $validation['error']]);
    exit;
}

$coupon = $validation['coupon'];

// Calculate discount
$discount_percentage = floatval($coupon['discount_value']);
$discount_amount = calculateDiscountAmount($subtotal, $discount_percentage);
$final_total = $subtotal - $discount_amount;

// Store in session
$_SESSION['applied_coupon'] = [
    'id' => $coupon['id'],
    'code' => $coupon['code'],
    'offer_name' => $coupon['offer_name'],
    'discount_type' => $coupon['discount_type'],
    'discount_value' => $discount_percentage,
    'offer_type' => $coupon['offer_type'],
    'discount_amount' => $discount_amount
];

// Build response
$response = [
    'success' => true,
    'coupon_code' => $coupon['code'],
    'offer_name' => $coupon['offer_name'],
    'discount_percentage' => $discount_percentage,
    'discount_amount' => $discount_amount,
    'subtotal' => $subtotal,
    'final_total' => $final_total,
    'message' => "✓ {$coupon['code']} applied! {$coupon['offer_name']} — You saved ₹" . number_format($discount_amount, 2)
];

// If group discount was active, notify it's been replaced
if ($total_quantity >= 5) {
    $response['priority_message'] = 'First Order Discount applied. Group Order Discount cannot be combined with this offer.';
}

echo json_encode($response);
?>
