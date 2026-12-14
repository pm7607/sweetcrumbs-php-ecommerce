<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    $msg = urlencode("Please login to track your order.");
    header("Location: login.php?msg=$msg&redirect=my_orders.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch order — make sure it belongs to this user
$order_q = mysqli_query($conn, "SELECT * FROM `order` WHERE order_id='$order_id' AND user_id='$user_id'");
$order = mysqli_fetch_assoc($order_q);

if (!$order) {
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Order not found.', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='my_orders.php'; }); });</script>";
    exit;
}

$admin_status = $order['order_status'] ?? 'Pending';

// Map Admin Status to User Timeline Status
$display_status = $admin_status; // default fallback
if ($admin_status === 'Pending') $display_status = 'Pending';
elseif ($admin_status === 'Accepted' || $admin_status === 'Preparing') $display_status = 'Processing';
elseif ($admin_status === 'Ready') $display_status = 'Shipped';
elseif ($admin_status === 'Out for Delivery') $display_status = 'Out for Delivery';
elseif ($admin_status === 'Delivered') $display_status = 'Delivered';
elseif ($admin_status === 'Rejected') $display_status = 'Rejected';
elseif ($admin_status === 'Cancelled') $display_status = 'Cancelled';

// Define timeline steps
$steps = ['Pending', 'Processing', 'Shipped', 'Out for Delivery', 'Delivered'];
$current_index = array_search($display_status, $steps);
if ($current_index === false) $current_index = 0; // fallback

// Fetch order items
$items_q = mysqli_query($conn, "SELECT oi.*, p.product_name, p.product_image FROM cart oi LEFT JOIN product p ON oi.product_id = p.product_id WHERE oi.order_id = '$order_id'");

include 'header.php';
?>

<style>
    .timeline {
        position: relative;
        padding: 20px 0;
    }
    .timeline::before {
        content: '';
        position: absolute;
        left: 50%;
        transform: translateX(-50%);
        width: 4px;
        height: 100%;
        background: #f0e0d6;
        top: 0;
    }
    .timeline-step {
        position: relative;
        padding: 20px 0;
        display: flex;
        align-items: center;
    }
    .timeline-step:nth-child(odd) {
        flex-direction: row;
    }
    .timeline-step:nth-child(even) {
        flex-direction: row-reverse;
    }
    .timeline-content {
        width: 45%;
        padding: 20px;
        background: rgba(255,255,255,0.8);
        backdrop-filter: blur(10px);
        border-radius: 16px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    }
    .timeline-dot {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: #f0e0d6;
        display: flex;
        align-items: center;
        justify-content: center;
        position: absolute;
        left: 50%;
        transform: translateX(-50%);
        z-index: 2;
        font-size: 18px;
        border: 3px solid #fff;
    }
    .timeline-dot.active {
        background: #e91e63;
        color: #fff;
    }
    .timeline-dot.completed {
        background: #4caf50;
        color: #fff;
    }
    
    @media (max-width: 768px) {
        .timeline::before {
            left: 20px;
        }
        .timeline-step,
        .timeline-step:nth-child(even) {
            flex-direction: row !important;
            padding-left: 60px;
        }
        .timeline-content {
            width: 100%;
        }
        .timeline-dot {
            left: 20px;
            transform: translateX(-50%);
        }
    }
</style>

<div class="container py-5 mt-5">
    <a href="my_orders.php" class="btn-back text-decoration-none mb-4">
        <i class="bi bi-arrow-left me-1" style="color: #730a4d;"></i> Back to My Orders
    </a>
    
    <div class="glass p-5 rounded-4 shadow-sm mb-5">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
            <h2 class="font-playfair text-pink mb-0">Order #<?php echo $order['order_id']; ?></h2>
            <?php
            $badge_class = 'bg-warning text-dark';
            if ($display_status === 'Delivered') $badge_class = 'bg-success';
            elseif ($display_status === 'Shipped' || $display_status === 'Out for Delivery') $badge_class = 'bg-info text-dark';
            elseif ($display_status === 'Cancelled' || $display_status === 'Rejected') $badge_class = 'bg-danger';
            elseif ($display_status === 'Processing') $badge_class = 'bg-primary';
            ?>
            <span class="badge <?php echo $badge_class; ?> rounded-pill px-4 py-2 fs-6"><?php echo htmlspecialchars($display_status); ?></span>
        </div>
        
        <div class="row mb-4">
            <div class="col-md-4 mb-2">
                <p class="text-muted mb-1">Order Date</p>
                <p class="fw-bold"><?php echo date('d M Y, h:i A', strtotime($order['order_date'])); ?></p>
            </div>
            <?php if ($order['delivery_date']): ?>
            <div class="col-md-4 mb-2">
                <p class="text-muted mb-1">Delivery Date</p>
                <p class="fw-bold"><?php echo date('d M Y', strtotime($order['delivery_date'])); ?></p>
            </div>
            <?php endif; ?>
            <div class="col-md-4 mb-2">
                <p class="text-muted mb-1">Payment</p>
                <p class="fw-bold"><?php echo htmlspecialchars($order['payment_method'] ?? 'COD'); ?></p>
            </div>
        </div>
        
        <?php if ($order['delivery_address']): ?>
        <div class="mb-4">
            <p class="text-muted mb-1">Delivery Address</p>
            <p class="fw-bold"><?php echo htmlspecialchars($order['delivery_address']); ?></p>
        </div>
        <?php endif; ?>

        <?php 
        $order_track_phone = !empty($order['customer_phone']) ? $order['customer_phone'] : (!empty($order['phone_number']) ? $order['phone_number'] : '');
        if (!empty($order_track_phone)): ?>
        <div class="mb-4">
            <p class="text-muted mb-1">Contact Phone</p>
            <p class="fw-bold"><i class="bi bi-telephone me-1"></i><?php echo htmlspecialchars($order_track_phone); ?></p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Order Timeline -->
    <h3 class="font-playfair text-pink mb-4 text-center">Order Timeline</h3>
    
    <?php if ($display_status === 'Cancelled'): ?>
        <div class="text-center py-4">
            <div class="glass p-4 rounded-4 shadow-sm d-inline-block">
                <i class="bi bi-x-circle text-danger display-3 mb-3 d-block"></i>
                <h4 class="text-danger fw-bold">Order Cancelled</h4>
                <p class="text-muted">This order has been cancelled.</p>
            </div>
        </div>
    <?php elseif ($display_status === 'Rejected'): ?>
        <div class="text-center py-4">
            <div class="glass p-4 rounded-4 shadow-sm d-inline-block">
                <i class="bi bi-x-octagon text-danger display-3 mb-3 d-block"></i>
                <h4 class="text-danger fw-bold">Order Rejected</h4>
                <p class="text-muted">We're sorry, this order was rejected. <?php echo !empty($order['rejection_reason']) ? 'Reason: ' . htmlspecialchars($order['rejection_reason']) : ''; ?></p>
            </div>
        </div>
    <?php else: ?>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-5 px-3">
            <?php foreach ($steps as $i => $step): 
                $icon = 'bi-circle';
                $color = '#ccc';
                if ($i < $current_index) { $icon = 'bi-check-circle-fill'; $color = '#4caf50'; }
                elseif ($i == $current_index) { $icon = 'bi-record-circle-fill'; $color = '#e91e63'; }
            ?>
                <div class="text-center flex-fill">
                    <i class="bi <?php echo $icon; ?> d-block mb-2" style="font-size: 2rem; color: <?php echo $color; ?>;"></i>
                    <small class="fw-bold" style="color: <?php echo $color; ?>;"><?php echo $step; ?></small>
                    <?php if ($i < count($steps) - 1): ?>
                        <div style="height: 3px; background: <?php echo ($i < $current_index) ? '#4caf50' : '#eee'; ?>; margin-top: 10px;"></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Order Items -->
    <h3 class="font-playfair text-pink mb-4">Items Ordered</h3>
    <div class="glass p-4 rounded-4 shadow-sm">
        <?php while ($item = mysqli_fetch_assoc($items_q)): 
            $img = trim($item['product_image'] ?? '');
            if (empty($img)) { $img_src = "https://placehold.co/80x80?text=Cake"; }
            elseif (filter_var($img, FILTER_VALIDATE_URL)) { $img_src = $img; }
            elseif (strpos($img, 'admin/uploads/') === 0) { $img_src = $img; }
            elseif (strpos($img, 'uploads/') === 0) { $img_src = "admin/" . $img; }
            else { $img_src = "admin/uploads/" . $img; }
        ?>
            <div class="d-flex align-items-center justify-content-between mb-3 pb-3 border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <img src="<?php echo htmlspecialchars($img_src); ?>" alt="" style="width: 60px; height: 60px; object-fit: cover; border-radius: 12px;" onerror="this.src='https://placehold.co/60x60?text=Cake';">
                    <div>
                        <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($item['product_name'] ?? 'Product'); ?></h6>
                        <small class="text-muted">Qty: <?php echo $item['quantity']; ?> × ₹<?php echo number_format($item['price'], 2); ?></small>
                    </div>
                </div>
                <span class="fw-bold text-pink">₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
            </div>
        <?php endwhile; ?>
        
        <div class="d-flex justify-content-between pt-2">
            <h4 class="fw-bold">Grand Total</h4>
            <h4 class="fw-bold text-pink">₹<?php echo number_format($order['total_amount'], 2); ?></h4>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

