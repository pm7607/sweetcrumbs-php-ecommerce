<?php
session_start();

// Enable error handling
mysqli_report(MYSQLI_REPORT_OFF);
require_once 'config.php';

// Check authentication
if (!isset($_SESSION['user_id'])) {
    $msg = urlencode("Please login to view or add products to your cart.");
    header("Location: login.php?msg=$msg&redirect=cart.php");
    exit();
}

// Initialize session cart array if not set or populate from DB
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

if (isset($_SESSION['user_id']) && empty($_SESSION['cart'])) {
    $uid = intval($_SESSION['user_id']);
    $db_c_res = mysqli_query($conn, "SELECT * FROM cart WHERE user_id='$uid' AND order_id IS NULL");
    if ($db_c_res) {
        while ($db_c = mysqli_fetch_assoc($db_c_res)) {
            if (!empty($db_c['product_id'])) {
                $_SESSION['cart'][$db_c['product_id']] = ['quantity' => (int)$db_c['quantity']];
            }
        }
    }
}

$cart_count = count($_SESSION['cart']);

// Calculate totals
$grand_total = 0;
$total_quantity = 0;
require_once 'discount_helper.php';

include 'header.php';
?>

<div class="container py-5 mt-5" style="min-height: 70vh;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="font-playfair text-pink mb-0">Your Cart</h1>
        <a href="index.php" class="btn-back"><i class="bi bi-arrow-left me-1"></i> Back to Home</a>
    </div>

    <?php if ($cart_count > 0): ?>
        <div class="row g-4">
            <!-- CART ITEMS -->
            <div class="col-lg-8">
                <?php
                foreach ($_SESSION['cart'] as $p_id => $item):
                    $p_qty = $item['quantity'];

                    // Fetch accurate info from products table
                    $q = mysqli_query($conn, "SELECT product_name, product_price, product_image FROM product WHERE product_id = '$p_id'");
                    if ($row = mysqli_fetch_assoc($q)) {
                        $p_name = $row['product_name'];
                        $p_price = floatval($row['product_price']);
                        $p_img = trim($row['product_image'] ?? '');
                    } else {
                        // Fallback if product no longer in DB
                        $p_name = "Unknown Product";
                        $p_price = 0;
                        $p_img = "";
                    }

                    $subtotal = $p_price * $p_qty;
                    $grand_total += $subtotal;
                    $total_quantity += $p_qty;

                    // Resolve image
                    if (empty($p_img)) {
                        $image_src = "https://placehold.co/400x300?text=No+Image";
                    } elseif (filter_var($p_img, FILTER_VALIDATE_URL)) {
                        $image_src = $p_img; 
                    } elseif (strpos($p_img, 'admin/uploads/') === 0) {
                        $image_src = $p_img;
                    } elseif (strpos($p_img, 'uploads/') === 0) {
                        $image_src = "admin/" . $p_img;
                    } elseif (strpos($p_img, 'images/') === 0) {
                        $image_src = $p_img;
                    } else {
                        $image_src = "admin/uploads/" . $p_img; 
                    }
                ?>
                    <!-- ITEM CARD -->
                    <div class="glass p-3 rounded-4 shadow-sm mb-3 d-flex flex-column flex-md-row align-items-center gap-3 position-relative">
                        <img src="<?php echo htmlspecialchars($image_src); ?>" 
                             onerror="this.onerror=null; this.src='https://placehold.co/100x100?text=Cake';" 
                             alt="<?php echo htmlspecialchars($p_name); ?>"
                             class="rounded-3 object-fit-cover"
                             style="width: 100px; height: 100px;">

                        <div class="flex-grow-1 text-center text-md-start">
                            <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($p_name); ?></h5>
                            <div class="text-pink fw-bold mb-2 fs-5">₹<?php echo number_format($p_price, 2); ?></div>

                            <!-- Quantity Controls -->
                            <div class="d-inline-flex align-items-center rounded-pill px-3 py-1 bg-white border border-light-subtle shadow-sm">
                                <button class="btn btn-sm btn-link text-dark text-decoration-none px-2 py-0 btn-ajax" data-action="decrease" data-id="<?php echo $p_id; ?>"><i class="bi bi-dash fs-5"></i></button>
                                <span class="mx-3 fw-bold" id="qty-<?php echo $p_id; ?>"><?php echo $p_qty; ?></span>
                                <button class="btn btn-sm btn-link text-dark text-decoration-none px-2 py-0 btn-ajax" data-action="increase" data-id="<?php echo $p_id; ?>"><i class="bi bi-plus fs-5"></i></button>
                            </div>
                        </div>

                        <div class="text-md-end text-center mt-3 mt-md-0 px-3">
                            <div class="text-muted small mb-1">Subtotal</div>
                            <div class="fw-bold fs-5 text-dark" id="subtotal-<?php echo $p_id; ?>">₹<?php echo number_format($subtotal, 2); ?></div>
                        </div>

                        <button class="btn btn-sm text-danger position-absolute top-0 end-0 mt-3 me-3 btn-ajax bg-transparent border-0 p-0" 
                                data-action="remove" data-id="<?php echo $p_id; ?>" title="Delete">
                            <i class="bi bi-trash3 fs-5"></i>
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- CART SUMMARY -->
            <div class="col-lg-4">
                <div class="glass p-4 rounded-4 shadow-sm position-sticky" style="top: 100px;">
                    <h3 class="font-playfair border-bottom pb-3 mb-4">Order Summary</h3>
                    
                    <?php
                    // Calculate discount
                    $applied_coupon = $_SESSION['applied_coupon'] ?? null;
                    $discount_percentage = 0;
                    $discount_amount = 0;
                    $discount_label = '';
                    $group_discount = calculateGroupDiscount($conn, $total_quantity, $grand_total);
                    $group_msg = getGroupDiscountMessage($conn, $total_quantity);
                    
                    if ($applied_coupon) {
                        // Coupon takes priority
                        $discount_percentage = floatval($applied_coupon['discount_value']);
                        $discount_amount = calculateDiscountAmount($grand_total, $discount_percentage);
                        $discount_label = $applied_coupon['offer_name'] ?? $applied_coupon['code'];
                        // Update session with recalculated amount
                        $_SESSION['applied_coupon']['discount_amount'] = $discount_amount;
                    } elseif ($group_discount['percentage'] > 0) {
                        // Auto group discount
                        $discount_percentage = $group_discount['percentage'];
                        $discount_amount = $group_discount['amount'];
                        $discount_label = $group_discount['label'];
                    }
                    
                    $final_total = $grand_total - $discount_amount;
                    ?>
                    
                    <!-- Coupon Input Section -->
                    <div class="mb-3" id="coupon-section">
                        <label class="form-label fw-bold small text-muted mb-2"><i class="bi bi-ticket-perforated me-1"></i>Have a coupon?</label>
                        
                        <?php if (!$applied_coupon): ?>
                        <div class="d-flex gap-2" id="coupon-input-area">
                            <input type="text" id="coupon-code-input" class="form-control rounded-pill px-3" 
                                   placeholder="Enter coupon code" style="border: 2px solid #f8c8dc; text-transform: uppercase;">
                            <button type="button" id="apply-coupon-btn" class="btn rounded-pill px-4 fw-bold" 
                                    style="background: linear-gradient(135deg, #8b4513, #a0522d); color: white; white-space: nowrap; border: none;">
                                Apply
                            </button>
                        </div>
                        <?php else: ?>
                        <div id="coupon-applied-area">
                            <div class="p-3 rounded-3" style="background: #e8f5e9; border: 1px solid #a5d6a7;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="fw-bold text-success"><i class="bi bi-check-circle-fill me-1"></i><?= htmlspecialchars($applied_coupon['code']) ?></span>
                                        <div class="small text-muted mt-1"><?= htmlspecialchars($applied_coupon['offer_name'] ?? '') ?> — You saved ₹<?= number_format($discount_amount, 2) ?></div>
                                    </div>
                                    <button type="button" id="remove-coupon-btn" class="btn btn-sm btn-outline-danger rounded-pill px-3">Remove</button>
                                </div>
                            </div>
                            <?php if ($total_quantity >= 5): ?>
                            <div class="small text-muted mt-2 fst-italic">
                                <i class="bi bi-info-circle me-1"></i>First Order Discount applied. Group Discount cannot be combined.
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        
                        <div id="coupon-message" class="small mt-2"></div>
                    </div>
                    
                    <!-- Group Discount Message -->
                    <?php if (!$applied_coupon && !empty($group_msg)): ?>
                    <div class="mb-3 p-2 rounded-3 small" id="group-discount-msg" 
                         style="background: <?= $total_quantity >= 5 ? '#fff3e0' : '#f3e5f5' ?>; color: <?= $total_quantity >= 5 ? '#e65100' : '#7b1fa2' ?>;">
                        <i class="bi bi-<?= $total_quantity >= 5 ? 'gift' : 'cart-plus' ?> me-1"></i><?= $group_msg ?>
                    </div>
                    <?php endif; ?>
                    
                    <hr class="text-muted">
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Total Items</span>
                        <span class="fw-bold" id="total-items-count"><?= $total_quantity ?></span>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span class="fw-bold" id="cart-subtotal">₹<?= number_format($grand_total, 2) ?></span>
                    </div>

                    <?php if ($discount_amount > 0): ?>
                    <div class="d-flex justify-content-between mb-2" id="discount-row">
                        <span class="text-success"><i class="bi bi-tag me-1"></i><?= htmlspecialchars($discount_label) ?></span>
                        <span class="fw-bold text-success" id="discount-amount">-₹<?= number_format($discount_amount, 2) ?></span>
                    </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted">Delivery</span>
                        <span class="text-success fw-bold">Free</span>
                    </div>

                    <hr class="text-muted">

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4 class="fw-bold mb-0">Total</h4>
                        <h3 class="fw-bold text-pink mb-0" id="grand-total-amount">₹<?= number_format($final_total, 2) ?></h3>
                    </div>

                    <a href="checkout.php" class="btn btn-pink rounded-pill w-100 py-3 shadow">
                        Proceed to Checkout <i class="bi bi-arrow-right ms-2"></i>
                    </a>
                </div>
            </div>

        </div>
    <?php else: ?>
        <!-- EMPTY CART STATE -->
        <div class="text-center py-5">
            <div class="glass p-5 rounded-4 shadow-sm d-inline-block">
                <i class="bi bi-cart-x text-muted mb-3 d-block" style="font-size: 5rem;"></i>
                <h2 class="fw-bold mb-3">Your cart is empty!</h2>
                <p class="text-muted mb-4">Looks like you haven't added any sweet treats yet.</p>
                <a href="categories.php" class="btn btn-pink rounded-pill px-5 py-3 shadow">Explore Products</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
// Handle quantity and remove buttons
document.querySelectorAll('.btn-ajax').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        const action = this.getAttribute('data-action');
        const productId = this.getAttribute('data-id');
        
        const originalContent = this.innerHTML;
        if (action === 'remove') {
            this.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
        }
        
        fetch('cart_ajax.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ action: action, product_id: productId })
        })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                if(data.empty || data.coupon_dropped) {
                    location.reload();
                } else {
                    if(action === 'remove' || data.item_qty === 0) {
                        const itemCard = this.closest('.glass');
                        itemCard.style.transition = 'opacity 0.3s ease';
                        itemCard.style.opacity = '0';
                        setTimeout(() => itemCard.remove(), 300);
                    } else {
                        document.getElementById('qty-' + productId).innerText = data.item_qty;
                        document.getElementById('subtotal-' + productId).innerText = '₹' + parseFloat(data.item_subtotal).toFixed(2);
                        this.innerHTML = originalContent;
                    }
                    
                    // Always safely reload to update complex discount UI if discounts are active
                    // This ensures the green badges and group messages are rendered correctly via PHP
                    location.reload(); 
                }
            } else {
                alert(data.error);
                if (action === 'remove') this.innerHTML = originalContent;
            }
        })
        .catch(err => console.error('Cart update failed:', err));
    });
});

// Handle Apply Coupon
const applyBtn = document.getElementById('apply-coupon-btn');
if (applyBtn) {
    applyBtn.addEventListener('click', function() {
        const code = document.getElementById('coupon-code-input').value.trim();
        if (!code) return;
        
        const msgDiv = document.getElementById('coupon-message');
        const originalText = this.innerText;
        this.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
        
        fetch('apply_coupon.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ coupon_code: code })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                location.reload(); // Reload to show the green badge and updated totals
            } else {
                msgDiv.innerHTML = `<span class="text-danger"><i class="bi bi-exclamation-circle me-1"></i>${data.error}</span>`;
                this.innerText = originalText;
            }
        })
        .catch(err => {
            console.error('Apply coupon failed:', err);
            this.innerText = originalText;
        });
    });
}

// Handle Remove Coupon
const removeBtn = document.getElementById('remove-coupon-btn');
if (removeBtn) {
    removeBtn.addEventListener('click', function() {
        this.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
        fetch('remove_coupon.php', { method: 'POST' })
        .then(res => res.json())
        .then(data => {
            if (data.success) location.reload();
        })
        .catch(err => console.error('Remove coupon failed:', err));
    });
}
</script>

<?php include 'footer.php'; ?>
