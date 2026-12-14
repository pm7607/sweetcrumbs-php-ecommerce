<?php
session_start();
require_once 'config.php';
require_once 'discount_helper.php';

if (!isset($_SESSION['user_id'])) {
    $msg = urlencode("Please login to place an order.");
    header("Location: login.php?msg=$msg&redirect=ordernow.php?id=" . (isset($_GET['id']) ? $_GET['id'] : ''));
    exit();
}
$user_id = $_SESSION['user_id'];

// Fetch registered phone number for pre-filling
$_user_phone_q = mysqli_query($conn, "SELECT user_number FROM user WHERE user_id='$user_id'");
$_user_phone_row = mysqli_fetch_assoc($_user_phone_q);
$user_registered_phone = $_user_phone_row['user_number'] ?? '';

$pid = isset($_GET['id']) ? intval($_GET['id']) : 0;
$query = "SELECT * FROM product WHERE product_id = $pid";
$result = mysqli_query($conn, $query);
$product = mysqli_fetch_assoc($result);

if (!$product) {
    header("Location: products.php");
    exit();
}

$is_cake = true;
$is_hamper = false;
$is_pastry = false;
$is_cookie = false;
$is_bread = false;

$cat_id = $product['category_id'] ?? 0;
if ($cat_id > 0) {
    $cat_q = mysqli_query($conn, "SELECT category_name FROM categories WHERE category_id = '$cat_id'");
    if ($cat_row = mysqli_fetch_assoc($cat_q)) {
        $cname = strtolower($cat_row['category_name']);
        if (strpos($cname, 'hamper') !== false) {
            $is_cake = false;
            $is_hamper = true;
        } elseif (strpos($cname, 'pastry') !== false || strpos($cname, 'pastries') !== false) {
            $is_cake = false;
            $is_pastry = true;
        } elseif (strpos($cname, 'cookie') !== false) {
            $is_cake = false;
            $is_cookie = true;
        } elseif (strpos($cname, 'bread') !== false) {
            $is_cake = false;
            $is_bread = true;
        } elseif (strpos($cname, 'bowl') !== false) {
            $is_cake = false;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $qty = intval($_POST['quantity']);
    $raw_address = $_POST['delivery_address'] ?? '';
    $address = mysqli_real_escape_string($conn, $raw_address);
    $date = mysqli_real_escape_string($conn, $_POST['delivery_date']);
    $payment = mysqli_real_escape_string($conn, $_POST['payment_method']);
    $order_phone = trim($_POST['order_phone'] ?? ($_POST['customer_phone'] ?? ''));
    
    // Validate delivery address strictly for Rajkot
    require_once 'validate_address.php';
    $addrValidation = validateDeliveryAddress($raw_address);
    
    if (!$addrValidation['valid']) {
        $error = $addrValidation['message'];
    } elseif (!preg_match('/^[6-9][0-9]{9}$/', $order_phone)) {
        $error = "Please enter a valid 10-digit Indian mobile number.";
    } else {
        $message = isset($_POST['cake_message']) ? mysqli_real_escape_string($conn, $_POST['cake_message']) : '';
        $weight = isset($_POST['weight']) ? mysqli_real_escape_string($conn, $_POST['weight']) : 'Standard';
        
        $addons = isset($_POST['addons']) ? implode(", ", $_POST['addons']) : "";
        
        // Calculate addons charge dynamically
        $addons_charge = 0;
        if (isset($_POST['addons'])) {
            foreach ($_POST['addons'] as $addon) {
                if ($addon == 'Candles') $addons_charge += 50;
                if ($addon == 'Knife') $addons_charge += 20;
                if ($addon == 'Gift Card') $addons_charge += 100;
                
                if ($addon == 'Extra Box') $addons_charge += 40;
                if ($addon == 'Extra Chocolate') $addons_charge += 60;
                
                // Hamper addons
                if ($addon == 'Premium Ribbon') $addons_charge += 50;
                if ($addon == 'Greeting Card') $addons_charge += 80;
                if ($addon == 'Extra Chocolates') $addons_charge += 150;
                
                // Pastry addons
                if ($addon == 'Extra Chocolate Sauce') $addons_charge += 20;
                if ($addon == 'Extra Cream') $addons_charge += 15;
                if ($addon == 'Premium Pastry Box') $addons_charge += 30;
                
                // Cookie addons
                if ($addon == 'Extra Choco Chips') $addons_charge += 20;
                if ($addon == 'Warm & Fresh Packaging') $addons_charge += 30;
                if ($addon == 'Glass Jar Packaging') $addons_charge += 80;
                
                // Bread addons
                if ($addon == 'Extra Butter Packets') $addons_charge += 10;
                if ($addon == 'Garlic Herb Dip') $addons_charge += 20;
                if ($addon == 'Premium Paper Bag') $addons_charge += 15;
            }
        }
        
        $base_price = $product['product_price'] * $qty;
        $weight_mult = 1;
        $w_clean = strtolower(str_replace(' ', '', $weight));
        
        // Handle multipliers
        if ($is_cake) {
            if (strpos($w_clean, '1kg') !== false) $weight_mult = 2;
            if (strpos($w_clean, '2kg') !== false) $weight_mult = 4;
        } elseif ($is_pastry) {
            if (strpos($w_clean, '2piece') !== false || strpos($w_clean, '2p') !== false) $weight_mult = 2;
            if (strpos($w_clean, '4piece') !== false || strpos($w_clean, '4p') !== false) $weight_mult = 4;
            if (strpos($w_clean, '6piece') !== false || strpos($w_clean, '6p') !== false) $weight_mult = 6;
        } elseif ($is_cookie) {
            if (strpos($w_clean, '20g') !== false || strpos($w_clean, '20gram') !== false) $weight_mult = 2;
            if (strpos($w_clean, '50g') !== false || strpos($w_clean, '50gram') !== false) $weight_mult = 5;
            if (strpos($w_clean, '100g') !== false || strpos($w_clean, '100gram') !== false) $weight_mult = 10;
        } elseif ($is_bread) {
            if (strpos($w_clean, 'family') !== false) $weight_mult = 2;
            if (strpos($w_clean, 'jumbo') !== false) $weight_mult = 3;
        }
        
        $grand_total = $base_price * $weight_mult;
        
        // --- Calculate Discounts ---
        require_once 'discount_helper.php';
        
        $applied_coupon = $_SESSION['applied_coupon'] ?? null;
        $discount_percentage = 0;
        $discount_amount = 0;
        $discount_type = '';
        $coupon_code = '';
        $coupon_id = 0;
    
        // Calculate Group Discount FIRST
        $group_discount = calculateGroupDiscount($conn, $qty, $grand_total);
        
        if ($applied_coupon) {
            $coupon_id_temp = $applied_coupon['id'];
            
            // Validate coupon again
            $validation = validateCoupon($conn, $applied_coupon['code'], $user_id, $grand_total);
            
            if ($validation['valid']) {
                $discount_percentage = floatval($applied_coupon['discount_value'] ?? 0);
                if ($discount_percentage == 0 && isset($applied_coupon['offer_value'])) {
                    $discount_percentage = floatval($applied_coupon['offer_value']);
                }
                $discount_amount = calculateDiscountAmount($grand_total, $discount_percentage);
                $coupon_code = $applied_coupon['code'];
                $discount_type = $applied_coupon['offer_type'];
                $coupon_id = $applied_coupon['id'];
            } else {
                if ($group_discount['percentage'] > 0) {
                    $discount_percentage = $group_discount['percentage'];
                    $discount_amount = $group_discount['amount'];
                    $discount_type = $group_discount['type'];
                    $coupon_id = $group_discount['coupon_id'];
                }
            }
        } elseif ($group_discount['percentage'] > 0) {
            $discount_percentage = $group_discount['percentage'];
            $discount_amount = $group_discount['amount'];
            $discount_type = $group_discount['type'];
            $coupon_id = $group_discount['coupon_id'];
        }
    
        $final_total = $grand_total + $addons_charge - $discount_amount;
    
        $transaction_id = isset($_POST['transaction_id']) ? mysqli_real_escape_string($conn, $_POST['transaction_id']) : NULL;
        $payment_status = ($payment == 'Cash on Delivery') ? 'Pending' : 'Paid';
        $order_phone_escaped = mysqli_real_escape_string($conn, $order_phone);

        $sql = "INSERT INTO `order` (user_id, delivery_date, total_amount, payment_method, payment_status, delivery_address, customer_phone, cake_message, weight, add_ons, add_ons_charge, subtotal, coupon_code, discount_type, discount_percentage, discount, transaction_id) 
                VALUES ('$user_id', '$date', '$final_total', '$payment', '$payment_status', '$address', '$order_phone_escaped', '$message', '$weight', '$addons', '$addons_charge', '$grand_total', '$coupon_code', '$discount_type', '$discount_percentage', '$discount_amount', " . ($transaction_id ? "'$transaction_id'" : "NULL") . ")";
        
        if (mysqli_query($conn, $sql)) {
            $order_id = mysqli_insert_id($conn);
            $price = $product['product_price'] * $weight_mult;
            mysqli_query($conn, "INSERT INTO cart (order_id, product_id, quantity, price) VALUES ('$order_id', '$pid', '$qty', '$price')");
            
            // UPDATE USER ADDRESS
            mysqli_query($conn, "UPDATE user SET user_address='$address' WHERE user_id='$user_id'");
            
            if ($coupon_id > 0 && $discount_amount > 0) {
                recordCouponUsage($conn, $coupon_id, $user_id, $order_id, $discount_amount);
            }
            unset($_SESSION['applied_coupon']);
            
            $user_q2 = mysqli_query($conn, "SELECT user_email, user_name FROM user WHERE user_id='$user_id'");
            $user_info = mysqli_fetch_assoc($user_q2);
            if ($user_info && !empty($user_info['user_email'])) {
                require_once 'send_email.php';
                $to = $user_info['user_email'];
                $to_name = $user_info['user_name'];
                $subject_line = "Order Confirmation - Sweet Crumbs Bakery";
                
                $email_body = "Dear " . htmlspecialchars($to_name) . ",\n\n";
                $email_body .= "Thank you for your order! Your order #$order_id has been placed successfully.\n\n";
                $email_body .= "Order Total: Rs. " . number_format($final_total, 2) . "\n";
                $email_body .= "Payment: $payment\n";
                $email_body .= "Delivery Date: $date\n";
                $email_body .= "Delivery Address: $address\n\n";
                $email_body .= "You can track your order at: http://localhost/sweetcrumbs/track_order.php?id=$order_id\n\n";
                $email_body .= "Sweet Crumbs Bakery\n123 Demo Street, Rajkot, Gujarat\n";
                
                $pdf_items = [
                    ['name' => $product['product_name'], 'qty' => $qty, 'price' => $product['product_price'] * $weight_mult, 'image' => $product['product_image']]
                ];
                $pdfString = generateInvoicePDF($order_id, $to_name, $final_total, $payment, $date, $address, $pdf_items, $message, $weight, $discount_amount, $coupon_code, $addons_charge, $addons);
                sendOrderEmail($to, $to_name, $subject_line, $email_body, $pdfString);
            }
            
            header("Location: bill.php?order_id=$order_id");
            exit();
        } else {
            $error = "Failed to place order. " . mysqli_error($conn);
        }
    }
}
include 'header.php';

$p_img = trim($product['product_image']);
if (empty($p_img)) {
    $image_src = "https://placehold.co/400x300?text=Product+Image";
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

<div class="container py-5 mt-5">
    <div class="mb-4">
        <a href="javascript:history.back()" class="btn-back"><i class="bi bi-arrow-left me-1"></i> Back</a>
    </div>
    
    <?php if (isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>

    <div class="row g-5">
        <div class="col-lg-5">
            <div class="glass p-4 rounded-4 shadow-sm text-center">
                <img src="<?php echo htmlspecialchars($image_src); ?>" class="img-fluid rounded-4 mb-4" style="max-height: 350px; object-fit: cover; width: 100%;" alt="">
                <h3 class="font-playfair fw-bold"><?php echo htmlspecialchars($product['product_name']); ?></h3>
                <h4 class="text-pink mb-3">Rs. <span id="dynamic-price"><?php echo number_format($product['product_price'], 2); ?></span></h4>
                <p class="text-muted small">Complete your order by filling out the delivery details on the right.</p>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="glass p-4 p-md-5 rounded-4 shadow-sm">
                <h2 class="font-playfair mb-4 text-dark">Checkout Details</h2>
                <form method="POST" id="checkoutForm">
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Quantity</label>
                            <input type="number" name="quantity" id="qty-input" class="form-control" value="<?php echo htmlspecialchars($_POST['quantity'] ?? '1'); ?>" min="1" max="20" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Delivery Date</label>
                            <input type="date" name="delivery_date" class="form-control" required min="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($_POST['delivery_date'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold mb-2">Full Delivery Address</label>
                        <textarea name="delivery_address" id="delivery_address" class="form-control" rows="3" required placeholder="Enter complete address..."><?php echo htmlspecialchars($_POST['delivery_address'] ?? ''); ?></textarea>
                        <div class="form-text text-muted">
                            <i class="bi bi-info-circle me-1"></i>We only deliver in Rajkot.
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold"><i class="bi bi-telephone me-1"></i>Phone Number</label>
                        <input type="tel" name="order_phone" id="order_phone"
                               class="form-control"
                               value="<?php echo htmlspecialchars(isset($_POST['order_phone']) ? $_POST['order_phone'] : $user_registered_phone); ?>"
                               placeholder="Enter 10-digit mobile number"
                               maxlength="10"
                               required
                               pattern="[6-9][0-9]{9}">
                        <div class="form-text text-muted">
                            <i class="bi bi-info-circle me-1"></i>Enter the number for the recipient. You can change it if ordering for someone else.
                        </div>
                        <div id="phone-error" class="text-danger small mt-1" style="display:none;">
                            Please enter a valid 10-digit Indian mobile number.
                        </div>
                    </div>

                    <?php if ($is_cake): ?>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Select Weight</label>
                                <select name="weight" id="weight-select" class="form-select">
                                    <option value="500g">500g (Standard)</option>
                                    <option value="1kg">1 Kg (Double Price)</option>
                                    <option value="2kg">2 Kg (Quadruple Price)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Message on Cake</label>
                                <input type="text" name="cake_message" class="form-control" placeholder="e.g. Happy Birthday John" value="<?php echo htmlspecialchars($_POST['cake_message'] ?? ''); ?>">
                            </div>
                        </div>
                    <?php elseif ($is_pastry): ?>
                        <div class="mb-4">
                            <label class="form-label fw-bold">Select Pack Size</label>
                            <select name="weight" id="weight-select" class="form-select">
                                <option value="1 Piece">1 Piece (Standard)</option>
                                <option value="Box of 2 Pieces">Box of 2 Pieces (Double Price)</option>
                                <option value="Box of 4 Pieces">Box of 4 Pieces (Quadruple Price)</option>
                                <option value="Box of 6 Pieces">Box of 6 Pieces (6x Price)</option>
                            </select>
                        </div>
                    <?php elseif ($is_cookie): ?>
                        <div class="mb-4">
                            <label class="form-label fw-bold">Select Cookie Weight</label>
                            <select name="weight" id="weight-select" class="form-select">
                                <option value="10 Grams">10 Grams (Standard)</option>
                                <option value="20 Grams">20 Grams (Double Price)</option>
                                <option value="50 Grams">50 Grams (5x Price)</option>
                                <option value="100 Grams">100 Grams (10x Price)</option>
                            </select>
                        </div>
                    <?php elseif ($is_bread): ?>
                        <div class="mb-4">
                            <label class="form-label fw-bold">Select Loaf Size</label>
                            <select name="weight" id="weight-select" class="form-select">
                                <option value="Standard Loaf">Standard Loaf (Standard)</option>
                                <option value="Family Size Loaf">Family Size Loaf (Double Price)</option>
                                <option value="Jumbo Loaf">Jumbo Loaf (Triple Price)</option>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="mb-4">
                        <label class="form-label fw-bold mb-3">Add-ons</label>
                        <?php if ($is_cake): ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Candles">
                                <label class="form-check-label">Magic Candles (+₹50)</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Knife">
                                <label class="form-check-label">Premium Knife (+₹20)</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Gift Card">
                                <label class="form-check-label">Custom Gift Card (+₹100)</label>
                            </div>
                        <?php elseif ($is_hamper): ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Premium Ribbon">
                                <label class="form-check-label">Premium Ribbon Packaging (+₹50)</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Greeting Card">
                                <label class="form-check-label">Personalized Greeting Card (+₹80)</label>
                            </div>
                            <div class="form-check mb-2">   
                                <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Extra Chocolates">
                                <label class="form-check-label">Extra Imported Chocolates (+₹150)</label>
                            </div>
                        <?php elseif ($is_pastry): ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Extra Chocolate Sauce">
                                <label class="form-check-label">Extra Chocolate Sauce (+₹20)</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Extra Cream">
                                <label class="form-check-label">Extra Whipped Cream (+₹15)</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Premium Pastry Box">
                                <label class="form-check-label">Premium Pastry Box (+₹30)</label>
                            </div>
                        <?php elseif ($is_cookie): ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Extra Choco Chips">
                                <label class="form-check-label">Extra Choco Chips (+₹20)</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Warm & Fresh Packaging">
                                <label class="form-check-label">Warm & Fresh Foil Packaging (+₹30)</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Glass Jar Packaging">
                                <label class="form-check-label">Premium Glass Jar Packaging (+₹80)</label>
                            </div>
                        <?php elseif ($is_bread): ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Extra Butter Packets">
                                <label class="form-check-label">Extra Butter Packets (+₹10)</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Garlic Herb Dip">
                                <label class="form-check-label">Garlic Herb Dip (+₹20)</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Premium Paper Bag">
                                <label class="form-check-label">Premium Artisan Paper Bag (+₹15)</label>
                            </div>
                        <?php else: ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Extra Box">
                                <label class="form-check-label">Premium Gift Box (+₹40)</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Extra Chocolate">
                                <label class="form-check-label">Extra Chocolate Chips/Drizzle (+₹60)</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Gift Card">
                                <label class="form-check-label">Custom Gift Card (+₹100)</label>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Coupon Input Section -->
                    <div class="mb-4 bg-light p-3 rounded-4 border">
                        <label class="form-label fw-bold small text-muted mb-2"><i class="bi bi-ticket-perforated me-1"></i>Have a coupon?</label>
                        
                        <?php
                        $applied_coupon = $_SESSION['applied_coupon'] ?? null;
                        ?>
                        <div id="coupon-input-area" style="<?= $applied_coupon ? 'display: none;' : '' ?>">
                            <div class="d-flex gap-2">
                                <input type="text" id="coupon-code-input" class="form-control rounded-pill px-3" 
                                       placeholder="Enter coupon code" style="border: 2px solid #f8c8dc; text-transform: uppercase;">
                                <button type="button" id="apply-coupon-btn" class="btn rounded-pill px-4 fw-bold" 
                                        style="background: linear-gradient(135deg, #8b4513, #a0522d); color: white; white-space: nowrap; border: none;">
                                    Apply
                                </button>
                            </div>
                        </div>
                        
                        <div id="coupon-applied-area" style="<?= $applied_coupon ? '' : 'display: none;' ?>">
                            <div class="p-3 rounded-3" style="background: #e8f5e9; border: 1px solid #a5d6a7;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="fw-bold text-success" id="applied-coupon-code"><i class="bi bi-check-circle-fill me-1"></i><?= htmlspecialchars($applied_coupon['code'] ?? '') ?></span>
                                        <div class="small text-muted mt-1" id="applied-coupon-msg"><?= htmlspecialchars($applied_coupon['offer_name'] ?? '') ?></div>
                                    </div>
                                    <button type="button" id="remove-coupon-btn" class="btn btn-sm btn-outline-danger rounded-pill px-3">Remove</button>
                                </div>
                            </div>
                        </div>
                        
                        <div id="coupon-message" class="small mt-2"></div>
                        <div id="group-discount-msg" class="small mt-2 fw-bold" style="color: #e65100;"></div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Payment Method</label>
                        <select name="payment_method" class="form-select">
                            <option value="Cash on Delivery">Cash on Delivery</option>
                            <option value="Razorpay (Online Payment)">Razorpay (Online Payment)</option>
                        </select>
                    </div>                    <button type="submit" class="btn btn-pink w-100 py-3 rounded-pill fw-bold shadow-sm" style="font-size: 1.1rem; background: #e91e63;">
                        <i class="bi bi-check-circle me-2"></i> Confirm Order
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>


<?php include 'footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const basePrice = <?php echo (float)$product['product_price']; ?>;
    const isCake = <?php echo $is_cake ? 'true' : 'false'; ?>;
    const isPastry = <?php echo $is_pastry ? 'true' : 'false'; ?>;
    const isCookie = <?php echo $is_cookie ? 'true' : 'false'; ?>;
    const isBread = <?php echo $is_bread ? 'true' : 'false'; ?>;

    const qtyInput = document.getElementById('qty-input');
    const weightSelect = document.getElementById('weight-select');
    const addonCheckboxes = document.querySelectorAll('.addon-checkbox');
    const priceDisplay = document.getElementById('dynamic-price');

    let currentDiscountPercent = <?php echo floatval($_SESSION['applied_coupon']['discount_value'] ?? 0); ?>;
    
    function calculatePrice() {
        let qty = parseInt(qtyInput ? qtyInput.value : 1) || 1;
        let weightMult = 1;

        if (weightSelect) {
            let val = weightSelect.value;
            let vClean = val.toLowerCase().replace(/\s+/g, '');
            if (isCake) {
                if (vClean.includes('1kg')) weightMult = 2;
                if (vClean.includes('2kg')) weightMult = 4;
            } else if (isPastry) {
                if (vClean.includes('2piece') || vClean.includes('2p')) weightMult = 2;
                if (vClean.includes('4piece') || vClean.includes('4p')) weightMult = 4;
                if (vClean.includes('6piece') || vClean.includes('6p')) weightMult = 6;
            } else if (isCookie) {
                if (vClean.includes('20g') || vClean.includes('20gram')) weightMult = 2;
                if (vClean.includes('50g') || vClean.includes('50gram')) weightMult = 5;
                if (vClean.includes('100g') || vClean.includes('100gram')) weightMult = 10;
            } else if (isBread) {
                if (vClean.includes('family')) weightMult = 2;
                if (vClean.includes('jumbo')) weightMult = 3;
            }
        }

        let addonsCharge = 0;
        addonCheckboxes.forEach(cb => {
            if (cb.checked) {
                let v = cb.value;
                if (v === 'Candles' || v === 'Premium Ribbon') addonsCharge += 50;
                if (v === 'Knife' || v === 'Extra Chocolate Sauce' || v === 'Garlic Herb Dip' || v === 'Extra Choco Chips') addonsCharge += 20;
                if (v === 'Gift Card') addonsCharge += 100;
                if (v === 'Extra Box') addonsCharge += 40;
                if (v === 'Extra Chocolate') addonsCharge += 60;
                if (v === 'Greeting Card' || v === 'Glass Jar Packaging') addonsCharge += 80;
                if (v === 'Extra Chocolates') addonsCharge += 150;
                if (v === 'Extra Cream' || v === 'Premium Paper Bag') addonsCharge += 15;
                if (v === 'Premium Pastry Box' || v === 'Warm & Fresh Packaging') addonsCharge += 30;
                if (v === 'Extra Butter Packets') addonsCharge += 10;
            }
        });

        let subtotal = (basePrice * qty * weightMult);
        let finalDiscount = 0;
        
        let hasCoupon = currentDiscountPercent > 0;
        let groupMsgDiv = document.getElementById('group-discount-msg');
        let msg = '';
        
        if (hasCoupon) {
            finalDiscount = (subtotal * currentDiscountPercent) / 100;
            if (qty >= 5) {
                msg = '<i class="bi bi-info-circle me-1"></i>First Order Discount applied. Group Discount cannot be combined.';
            }
        } else {
            if (qty >= 10) {
                finalDiscount = (subtotal * 15) / 100;
                msg = '🎉 Group Discount unlocked! You receive 15% OFF.';
            } else if (qty >= 5) {
                finalDiscount = (subtotal * 10) / 100;
                let needed = 10 - qty;
                msg = '🎉 Group Discount unlocked! You receive 10% OFF.';
                if (needed <= 4) msg += ' Add ' + needed + ' more to unlock 15% OFF!';
            } else {
                let needed = 5 - qty;
                msg = 'Add ' + needed + ' more to unlock 10% Group Discount!';
            }
        }
        
        if (groupMsgDiv) {
            groupMsgDiv.innerHTML = msg;
            groupMsgDiv.style.display = msg ? 'block' : 'none';
        }

        let finalTotal = subtotal + addonsCharge - finalDiscount;
        if(priceDisplay) {
            let html = finalTotal.toFixed(2);
            if (finalDiscount > 0) {
                html += ' <span class="badge bg-success ms-2 fs-6">-Rs. ' + finalDiscount.toFixed(2) + '</span>';
            }
            priceDisplay.innerHTML = html;
        }
    }

    if (qtyInput) qtyInput.addEventListener('input', calculatePrice);
    if (weightSelect) weightSelect.addEventListener('change', calculatePrice);
    addonCheckboxes.forEach(cb => cb.addEventListener('change', calculatePrice));
    
    calculatePrice();
    
    // Handle Coupon Apply
    const applyBtn = document.getElementById('apply-coupon-btn');
    if (applyBtn) {
        applyBtn.addEventListener('click', function() {
            const code = document.getElementById('coupon-code-input').value.trim();
            if (!code) return;
            
            const msgDiv = document.getElementById('coupon-message');
            const originalText = this.innerText;
            this.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
            
            let qty = parseInt(qtyInput ? qtyInput.value : 1) || 1;
            let weight = weightSelect ? weightSelect.value : 'Standard';
            
            fetch('apply_coupon.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ 
                    coupon_code: code,
                    direct_product_id: <?php echo $pid; ?>,
                    direct_quantity: qty,
                    direct_weight: weight
                })
            })
            .then(res => res.json())
            .then(data => {
                this.innerText = originalText;
                if (data.success) {
                    currentDiscountPercent = data.discount_percentage;
                    
                    document.getElementById('coupon-input-area').style.display = 'none';
                    document.getElementById('coupon-applied-area').style.display = 'block';
                    document.getElementById('applied-coupon-code').innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>' + data.coupon_code;
                    document.getElementById('applied-coupon-msg').innerText = data.offer_name;
                    msgDiv.innerHTML = '';
                    
                    calculatePrice();
                } else {
                    msgDiv.innerHTML = `<span class="text-danger"><i class="bi bi-exclamation-circle me-1"></i>${data.error}</span>`;
                }
            })
            .catch(err => {
                console.error(err);
                this.innerText = originalText;
            });
        });
    }

    const removeBtn = document.getElementById('remove-coupon-btn');
    if (removeBtn) {
        removeBtn.addEventListener('click', function() {
            this.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
            fetch('remove_coupon.php', { method: 'POST' })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    currentDiscountPercent = 0;
                    document.getElementById('coupon-input-area').style.display = 'block';
                    document.getElementById('coupon-applied-area').style.display = 'none';
                    document.getElementById('coupon-code-input').value = '';
                    this.innerText = 'Remove';
                    calculatePrice();
                }
            });
        });
    }
    // Real-time phone validation feedback
    const phoneInput = document.getElementById('order_phone');
    const phoneError = document.getElementById('phone-error');
    const indianPhoneRegex = /^[6-9][0-9]{9}$/;

    function validatePhone() {
        const val = phoneInput ? phoneInput.value.trim() : '';
        if (!indianPhoneRegex.test(val)) {
            if (phoneError) phoneError.style.display = 'block';
            if (phoneInput) phoneInput.classList.add('is-invalid');
            return false;
        } else {
            if (phoneError) phoneError.style.display = 'none';
            if (phoneInput) phoneInput.classList.remove('is-invalid');
            return true;
        }
    }

    if (phoneInput) {
        phoneInput.addEventListener('input', validatePhone);
        phoneInput.addEventListener('keypress', function(e) {
            if (!/[0-9]/.test(e.key)) {
                e.preventDefault();
            }
        });
    }

    const form = document.getElementById('checkoutForm');
    if(form) {
        form.addEventListener('submit', function(e) {
            // Always validate phone first
            if (!validatePhone()) {
                e.preventDefault();
                if (phoneInput) phoneInput.focus();
                return;
            }

            const paymentMethod = document.querySelector('select[name="payment_method"]').value;
            if (paymentMethod === 'Razorpay (Online Payment)') {
                if (document.querySelector('input[name="transaction_id"]')) {
                    return; // already mock verified, allow submit
                }
                
                e.preventDefault(); 
                
                let totalDisplay = document.getElementById('dynamic-price') || document.getElementById('grand-total');
                let totalStr = totalDisplay ? totalDisplay.innerText : '0.00';
                
                Swal.fire({
                    title: 'Razorpay Secure Checkout',
                    html: '<h3 style="color: #e91e63;">Rs. ' + totalStr + '</h3><p style="font-size: 13px; color: #666; margin-top: 10px;"><b>Demo Payment Mode</b><br>Choose a test payment outcome:</p>',
                    icon: 'info',
                    showCancelButton: true,
                    showDenyButton: true,
                    confirmButtonText: '<i class="bi bi-check-circle"></i> Success',
                    denyButtonText: '<i class="bi bi-x-circle"></i> Fail',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#28a745',
                    denyButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d'
                }).then((result) => {
                    if (result.isConfirmed) {
                        const txId = 'pay_test_' + Math.random().toString(36).substr(2, 9);
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'transaction_id';
                        input.value = txId;
                        form.appendChild(input);
                        
                        Swal.fire({
                            title: 'Payment Successful',
                            text: 'Test Transaction ID: ' + txId,
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            form.submit();
                        });
                    } else if (result.isDenied) {
                        Swal.fire('Payment Failed', 'The simulated transaction was declined.', 'error');
                    } else {
                        Swal.fire('Cancelled', 'You cancelled the payment.', 'warning');
                    }
                });
            }
        });
    }

    // Geolocation and Address Validation Logic
    const btnGps = document.getElementById('btn-gps');
    const addressInput = document.getElementById('delivery_address');
    
    if(btnGps) {
        btnGps.addEventListener('click', function() {
            if(!navigator.geolocation) {
                Swal.fire('Not Supported', 'Geolocation is not supported by your browser.', 'error');
                return;
            }
            const originalText = btnGps.innerHTML;
            btnGps.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Locating...';
            btnGps.disabled = true;

            navigator.geolocation.getCurrentPosition(
                function(position) {
                    const lat = position.coords.latitude;
                    const lon = position.coords.longitude;
                    
                    fetch('validate_address.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: 'action=reverse_geocode&lat=' + lat + '&lon=' + lon
                    })
                    .then(response => response.json())
                    .then(data => {
                        btnGps.innerHTML = originalText;
                        btnGps.disabled = false;
                        if(data.valid && data.address) {
                            addressInput.value = data.address;
                            Swal.fire('Location Found', 'Your address has been auto-filled.', 'success');
                        } else {
                            Swal.fire('Outside Delivery Area', data.message || 'Sorry, we only deliver within Rajkot.', 'error');
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        btnGps.innerHTML = originalText;
                        btnGps.disabled = false;
                        Swal.fire('Error', 'Failed to retrieve location details. Please enter manually.', 'error');
                    });
                },
                function(error) {
                    btnGps.innerHTML = originalText;
                    btnGps.disabled = false;
                    let msg = 'Failed to get your location. Please type it manually.';
                    if(error.code === error.PERMISSION_DENIED) {
                        msg = 'Location permission denied. Please type your address manually.';
                    }
                    Swal.fire('Location Error', msg, 'warning');
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        });
    }

    // Client-side address validation on submit
    if(form && !form.dataset.hasAddressValidation) {
        form.dataset.hasAddressValidation = 'true';
        form.addEventListener('submit', function(e) {
            const pm = document.getElementById('payment_method');
            if (pm && pm.value === 'Razorpay' && !document.getElementById('transaction_id')) {
                // Let the Razorpay logic handle it, don't validate here to avoid double submit issues
                return;
            }

            const currentAddress = addressInput.value.trim();
            if(currentAddress.length < 6) return; // Let HTML5 required handle it

            e.preventDefault();
            Swal.fire({
                title: 'Validating Address...',
                text: 'Please wait while we check your delivery area.',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            fetch('validate_address.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=validate_address&address=' + encodeURIComponent(currentAddress)
            })
            .then(res => res.json())
            .then(data => {
                if(data.valid) {
                    Swal.close();
                    form.submit();
                } else {
                    Swal.fire('Invalid Delivery Area', data.message, 'error');
                }
            })
            .catch(err => {
                console.error(err);
                form.submit(); // fallback to server-side validation if AJAX fails
            });
        });
    }
});
</script>
</body>
</html>

