<?php
function calculateDiscount($conn, $user_id, $coupon_code = null) {
    return ['discount_amount' => 0, 'new_total' => 0, 'coupon_used' => false, 'messages' => [], 'coupon_id' => null];
}
function recordCouponUsage($conn, $coupon_id, $user_id, $order_id, $discount_amount) {
    return true;
}
function calculateGroupDiscount($conn, $total_quantity, $grand_total) {
    return ['percentage' => 0, 'amount' => 0, 'label' => '', 'discount_amount' => 0, 'new_total' => $grand_total, 'coupon_id' => null];
}
function getGroupDiscountMessage($conn, $total_quantity) {
    return '';
}
function validateCoupon($conn, $code, $user_id, $subtotal) {
    return ['valid' => false, 'message' => 'Coupons are disabled.', 'coupon' => null, 'discount_amount' => 0];
}
?>
