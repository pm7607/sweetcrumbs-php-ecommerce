<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    $msg = urlencode("Please login to view your orders.");
    header("Location: login.php?msg=$msg&redirect=my_orders.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch all orders for this user
$orders_q = mysqli_query($conn, "SELECT * FROM `order` WHERE user_id='$user_id' ORDER BY order_date DESC");

include 'header.php';
?>

<div class="container py-5 mt-5">
    <div class="mb-4 text-start">
        <a href="profile.php" class="btn-back"><i class="bi bi-arrow-left me-1"></i> Back to Profile</a>
    </div>
    <h1 class="font-playfair text-pink mb-4 text-center">My Orders</h1>

    <?php if (mysqli_num_rows($orders_q) > 0): ?>
        <div class="row g-4">
            <?php while ($order = mysqli_fetch_assoc($orders_q)): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="glass p-4 rounded-4 shadow-sm h-100">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0">Order #<?php echo $order['order_id']; ?></h5>
                            <?php 
                            $status = $order['order_status'] ?? 'Pending';
                            $badge_class = 'bg-warning text-dark';
                            if ($status === 'Delivered') $badge_class = 'bg-success';
                            elseif ($status === 'Shipped' || $status === 'Out for Delivery') $badge_class = 'bg-info text-dark';
                            elseif ($status === 'Cancelled') $badge_class = 'bg-danger';
                            elseif ($status === 'Processing') $badge_class = 'bg-primary';
                            ?>
                            <span class="badge <?php echo $badge_class; ?> rounded-pill px-3 py-2"><?php echo htmlspecialchars($status); ?></span>
                        </div>
                        
                        <p class="text-muted mb-1"><i class="bi bi-calendar3 me-2"></i><?php echo date('d M Y, h:i A', strtotime($order['order_date'])); ?></p>
                        
                        <?php if ($order['delivery_date']): ?>
                            <p class="text-muted mb-1"><i class="bi bi-truck me-2"></i>Delivery: <?php echo date('d M Y', strtotime($order['delivery_date'])); ?></p>
                        <?php endif; ?>
                        
                        <p class="text-muted mb-1"><i class="bi bi-credit-card me-2"></i><?php echo htmlspecialchars($order['payment_method'] ?? 'COD'); ?></p>
                        
                        <?php 
                        $order_phone_val = !empty($order['customer_phone']) ? $order['customer_phone'] : (!empty($order['phone_number']) ? $order['phone_number'] : '');
                        if (!empty($order_phone_val)): ?>
                        <p class="text-muted mb-1"><i class="bi bi-telephone me-2"></i><?php echo htmlspecialchars($order_phone_val); ?></p>
                        <?php endif; ?>
                        
                        <hr>
                        
                        <?php
                        // Fetch order items
                        $items_q = mysqli_query($conn, "SELECT oi.*, p.product_name FROM cart oi LEFT JOIN product p ON oi.product_id = p.product_id WHERE oi.order_id = '{$order['order_id']}'");
                        while ($item = mysqli_fetch_assoc($items_q)):
                        ?>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted"><?php echo htmlspecialchars($item['product_name'] ?? 'Product'); ?> x<?php echo $item['quantity']; ?></span>
                                <span class="fw-bold">₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                            </div>
                        <?php endwhile; ?>
                        
                        <?php if (isset($order['discount']) && $order['discount'] > 0): ?>
                        <div class="mt-2 text-end">
                            <span class="badge bg-success-subtle text-success px-2 py-1 border border-success-subtle rounded-3">
                                <i class="bi bi-tag-fill me-1"></i><?= htmlspecialchars($order['coupon_code'] ?? 'Group Discount') ?>
                                <span class="ms-1">-₹<?= number_format($order['discount'], 2) ?></span>
                            </span>
                        </div>
                        <?php endif; ?>

                        <hr>
                        <div class="d-flex justify-content-between">
                            <h5 class="fw-bold text-pink mb-0">Total</h5>
                            <h5 class="fw-bold text-pink mb-0">₹<?php echo number_format($order['total_amount'], 2); ?></h5>
                        </div>
                        
                        <a href="track_order.php?id=<?php echo $order['order_id']; ?>" class="btn btn-outline-pink rounded-pill w-100 mt-3">
                            <i class="bi bi-geo-alt me-1"></i> Track Order
                        </a>
                        
                        <?php if ($status === 'Delivered'): 
                            // Check if there are unreviewed products in this order
                            $review_check_q = mysqli_query($conn, "
                                SELECT oi.product_id, p.product_name, p.product_image,
                                       (SELECT COUNT(*) FROM feedback r WHERE r.product_id = oi.product_id AND r.user_id = '$user_id') as is_reviewed
                                FROM cart oi 
                                JOIN product p ON oi.product_id = p.product_id 
                                WHERE oi.order_id = '{$order['order_id']}'
                            ");
                            $has_unreviewed = false;
                            $order_products_for_review = [];
                            while ($ritem = mysqli_fetch_assoc($review_check_q)) {
                                if ($ritem['is_reviewed'] == 0) $has_unreviewed = true;
                                $order_products_for_review[] = $ritem;
                            }
                        ?>
                            <?php if ($has_unreviewed): ?>
                                <button type="button" class="btn btn-pink rounded-pill w-100 mt-2 rate-order-btn" 
                                        data-order-id="<?php echo $order['order_id']; ?>"
                                        data-products='<?php echo htmlspecialchars(json_encode($order_products_for_review)); ?>'
                                        style="background: linear-gradient(135deg, #ffc107, #ff9800); border: none; color: #333; font-weight: 600;">
                                    <i class="bi bi-star-fill me-1"></i> Rate Products
                                </button>
                            <?php else: ?>
                                <div class="text-center mt-2">
                                    <span class="badge bg-success rounded-pill px-3 py-2">
                                        <i class="bi bi-check-circle me-1"></i> All Products Reviewed
                                    </span>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="text-center py-5">
            <div class="glass p-5 rounded-4 shadow-sm d-inline-block">
                <i class="bi bi-bag-x display-1 text-muted mb-3 d-block"></i>
                <h3 class="fw-bold mb-3">No Orders Yet</h3>
                <p class="text-muted mb-4">You haven't placed any orders. Start exploring our delicious treats!</p>
                <a href="products.php" class="btn btn-pink rounded-pill px-5 py-2">Explore Products</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>

