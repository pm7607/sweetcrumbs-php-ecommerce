<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Please login first.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request.']);
    exit;
}

$user_id = intval($_SESSION['user_id']);
$product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
$rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
$review_text = isset($_POST['review_text']) ? trim($_POST['review_text']) : '';

// Validate rating
if ($rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'error' => 'Please select a rating between 1 and 5 stars.']);
    exit;
}

// Validate product exists
if ($product_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid product.']);
    exit;
}

// Security check: Verify the user actually ordered this product AND it was delivered
$verify_q = mysqli_query($conn, "
    SELECT oi.product_id 
    FROM cart oi 
    JOIN `order` o ON oi.order_id = o.order_id AND oi.order_id IS NOT NULL 
    WHERE o.user_id = '$user_id' 
      AND oi.product_id = '$product_id' 
      AND o.order_status = 'Delivered' 
    LIMIT 1
");

if (!$verify_q || mysqli_num_rows($verify_q) === 0) {
    echo json_encode(['success' => false, 'error' => 'You can only review products from delivered orders.']);
    exit;
}

// Check if user already reviewed this product
$existing_q = mysqli_query($conn, "
    SELECT id FROM feedback 
    WHERE user_id = '$user_id' AND product_id = '$product_id' 
    LIMIT 1
");

if ($existing_q && mysqli_num_rows($existing_q) > 0) {
    echo json_encode(['success' => false, 'error' => 'You have already reviewed this product.']);
    exit;
}

// Sanitize review text
$review_text = mysqli_real_escape_string($conn, $review_text);

// Insert the review (is_approved = 0 by default, pending admin moderation)
$insert_q = mysqli_query($conn, "
    INSERT INTO feedback (user_id, product_id, rating, comment) 
    VALUES ('$user_id', '$product_id', '$rating', '$review_text')
");

if ($insert_q) {
    echo json_encode(['success' => true, 'message' => 'Thank you for your review! It will appear after admin approval.']);
} else {
    echo json_encode(['success' => false, 'error' => 'Something went wrong. Please try again.']);
}
?>

