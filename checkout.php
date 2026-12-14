<?php
session_start();
require_once 'config.php';
require_once 'validate_address.php';

if (!isset($_SESSION['user_id'])) {
    $msg = urlencode("Please login to place an order.");
    header("Location: login.php?msg=$msg&redirect=cart.php");
    exit();
}
$user_id = $_SESSION['user_id'];

// Fetch registered phone number for pre-filling
$_user_phone_q = mysqli_query($conn, "SELECT user_number FROM user WHERE user_id='$user_id'");
$_user_phone_row = mysqli_fetch_assoc($_user_phone_q);
$user_registered_phone = $_user_phone_row['user_number'] ?? '';

if (empty($_SESSION['cart'])) {
    header("Location: products.php");
    exit();
}

$grand_total = 0;
$total_quantity = 0;
$has_cake = false;
$has_hamper = false;
$has_pastry = false;
$has_cookie = false;
$has_bread = false;
$has_other = false;
$cart_items_display = [];

require_once 'discount_helper.php';

foreach ($_SESSION['cart'] as $pid => $item) {
    $q = mysqli_query($conn, "SELECT p.product_name, p.product_price, p.product_image, c.category_name FROM product p LEFT JOIN categories c ON p.category_id = c.category_id WHERE p.product_id='$pid'");
    if ($row = mysqli_fetch_assoc($q)) {
        $grand_total += $row['product_price'] * $item['quantity'];
        $total_quantity += $item['quantity'];
        
        $cname = strtolower($row['category_name'] ?? '');
        $categorized = false;
        if (strpos($cname, 'hamper') !== false) {
            $has_hamper = true;
            $categorized = true;
        } 
        if (strpos($cname, 'pastry') !== false || strpos($cname, 'pastries') !== false) {
            $has_pastry = true;
            $categorized = true;
        } 
        if (strpos($cname, 'cookie') !== false) {
            $has_cookie = true;
            $categorized = true;
        } 
        if (strpos($cname, 'bread') !== false) {
            $has_bread = true;
            $categorized = true;
        }
        
        if (!$categorized) {
            if (strpos($cname, 'bowl') !== false) {
                $has_other = true;
            } else {
                $has_cake = true;
            }
        }
        
        $cart_items_display[] = [
            'name' => $row['product_name'],
            'qty' => $item['quantity'],
            'price' => $row['product_price'],
            'img' => $row['product_image']
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw_address = $_POST['delivery_address'] ?? '';
    $address = mysqli_real_escape_string($conn, $raw_address);
    $date = mysqli_real_escape_string($conn, $_POST['delivery_date']);
    $payment = mysqli_real_escape_string($conn, $_POST['payment_method']);
    $order_phone = trim($_POST['order_phone'] ?? '');
    
    // Validate delivery address strictly for Rajkot
    $addrValidation = validateDeliveryAddress($raw_address);

    // Validate phone number (Indian 10-digit mobile: starts with 6-9)
    if (empty($order_phone)) {
        $error = "Phone number is required.";
    } elseif (!preg_match('/^[6-9][0-9]{9}$/', $order_phone)) {
        $error = "Please enter a valid 10-digit Indian mobile number.";
    } elseif (!$addrValidation['valid']) {
        $error = $addrValidation['message'];
    } else {
        $message = isset($_POST['cake_message']) ? mysqli_real_escape_string($conn, $_POST['cake_message']) : '';
        $addons = isset($_POST['addons']) ? implode(", ", $_POST['addons']) : "";
        
        $addons_charge = 0;
        if (isset($_POST['addons'])) {
            foreach ($_POST['addons'] as $addon) {
                // Cake addons
                if ($addon == 'Candles') $addons_charge += 50;
                if ($addon == 'Knife') $addons_charge += 20;
                if ($addon == 'Gift Card') $addons_charge += 100;
                
                // Other addons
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
    
        // Secure Discount Calculation
        require_once 'discount_helper.php';
        $applied_coupon = $_SESSION['applied_coupon'] ?? null;
        $discount_percentage = 0;
        $discount_amount = 0;
        $discount_type = '';
        $coupon_code = '';
        $coupon_id = 0;
    
        $group_discount = calculateGroupDiscount($conn, $total_quantity, $grand_total);
    
        if ($applied_coupon) {
            $validation = validateCoupon($conn, $applied_coupon['code'], $user_id, $grand_total);
            if ($validation['valid']) {
                $discount_percentage = floatval($applied_coupon['discount_value']);
                $discount_amount = calculateDiscountAmount($grand_total, $discount_percentage);
                $coupon_code = $applied_coupon['code'];
                $discount_type = $applied_coupon['offer_type'];
                $coupon_id = $applied_coupon['id'];
            } else {
                // Fallback to group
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
        
        $sql = "INSERT INTO `order` (user_id, delivery_date, total_amount, payment_method, payment_status, delivery_address, customer_phone, cake_message, add_ons, add_ons_charge, subtotal, coupon_code, discount_type, discount_percentage, discount, transaction_id) 
                VALUES ('$user_id', '$date', '$final_total', '$payment', '$payment_status', '$address', '$order_phone_escaped', '$message', '$addons', '$addons_charge', '$grand_total', '$coupon_code', '$discount_type', '$discount_percentage', '$discount_amount', " . ($transaction_id ? "'$transaction_id'" : "NULL") . ")";
        
        if (mysqli_query($conn, $sql)) {
            $order_id = mysqli_insert_id($conn);
            
            // UPDATE USER ADDRESS
            mysqli_query($conn, "UPDATE user SET user_address='$address' WHERE user_id='$user_id'");
            
            foreach ($_SESSION['cart'] as $pid => $item) {
                $qty = $item['quantity'];
                $q = mysqli_query($conn, "SELECT product_price FROM product WHERE product_id='$pid'");
                if ($row = mysqli_fetch_assoc($q)) {
                    $price = $row['product_price'];
                    mysqli_query($conn, "INSERT INTO cart (order_id, product_id, quantity, price) VALUES ('$order_id', '$pid', '$qty', '$price')");
                }
            }
            
            if ($coupon_id > 0 && $discount_amount > 0) {
                recordCouponUsage($conn, $coupon_id, $user_id, $order_id, $discount_amount);
            }
            unset($_SESSION['applied_coupon']);
            
            unset($_SESSION['cart']);
            mysqli_query($conn, "DELETE FROM cart WHERE user_id='$user_id'");
            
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
                
                $pdf_items = $cart_items_display; 
                $pdfString = generateInvoicePDF($order_id, $to_name, $final_total, $payment, $date, $address, $pdf_items, $message, '', $discount_amount, $coupon_code, $addons_charge, $addons);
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
?>

<div class="container py-5 mt-5">
    <div class="mb-4">
        <a href="cart.php" class="btn-back"><i class="bi bi-arrow-left me-1"></i> Back to Cart</a>
    </div>
    
    <?php if (isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>

    <div class="row g-5">
        <div class="col-lg-5">
            <div class="glass p-4 rounded-4 shadow-sm">
                <h4 class="font-playfair fw-bold mb-4">Cart Summary</h4>
                <div style="max-height: 350px; overflow-y: auto; padding-right: 10px;">
                <?php foreach($cart_items_display as $c_item): 
                    $img = trim($c_item['img']);
                    if (empty($img)) $src = "https://placehold.co/100x100?text=Cake";
                    elseif (filter_var($img, FILTER_VALIDATE_URL)) $src = $img;
                    else $src = "admin/uploads/" . $img;
                ?>
                    <div class="d-flex align-items-center mb-3 pb-3 border-bottom border-light">
                        <img src="<?php echo htmlspecialchars($src); ?>" class="rounded-3 shadow-sm me-3" style="width: 70px; height: 70px; object-fit: cover;">
                        <div class="flex-grow-1">
                            <h6 class="mb-1 fw-bold text-dark"><?php echo htmlspecialchars($c_item['name']); ?></h6>
                            <div class="text-muted small">Qty: <?php echo $c_item['qty']; ?></div>
                        </div>
                        <div class="fw-bold text-pink">
                            Rs. <?php echo number_format($c_item['price'] * $c_item['qty'], 2); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
                <div class="mt-4 pt-3">
                    <?php
                    // Recalculate discount for display
                    $display_discount_amount = 0;
                    $display_discount_label = '';
                    $applied = $_SESSION['applied_coupon'] ?? null;
                    $group = calculateGroupDiscount($conn, $total_quantity, $grand_total);
                    
                    if ($applied) {
                        $val = validateCoupon($conn, $applied['code'], $user_id, $grand_total);
                        if ($val['valid']) {
                            $display_discount_amount = calculateDiscountAmount($grand_total, floatval($applied['discount_value']));
                            $display_discount_label = $applied['offer_name'] ?? $applied['code'];
                        } elseif ($group['percentage'] > 0) {
                            $display_discount_amount = $group['amount'];
                            $display_discount_label = $group['label'];
                        }
                    } elseif ($group['percentage'] > 0) {
                        $display_discount_amount = $group['amount'];
                        $display_discount_label = $group['label'];
                    }
                    ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span class="fw-bold">Rs. <?php echo number_format($grand_total, 2); ?></span>
                    </div>
                    
                    <?php if ($display_discount_amount > 0): ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-success"><i class="bi bi-tag me-1"></i><?= htmlspecialchars($display_discount_label) ?></span>
                        <span class="fw-bold text-success">-Rs. <?= number_format($display_discount_amount, 2) ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Delivery</span>
                        <span class="text-success fw-bold">FREE</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-dark fs-5">Total</span>
                        <span class="fw-bold text-pink fs-4">Rs. <span id="grand-total"><?php echo number_format($grand_total, 2); ?></span></span>
                    </div>
                    <small class="text-muted d-block mt-2" style="font-size: 12px;">* Note: Additional charges will apply if Add-ons are selected.</small>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="glass p-4 p-md-5 rounded-4 shadow-sm">
                <h2 class="font-playfair mb-4 text-dark">Checkout Details</h2>
                <form method="POST">
                    <div class="mb-4">
                        <label class="form-label fw-bold">Delivery Date</label>
                        <input type="date" name="delivery_date" class="form-control" required min="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($_POST['delivery_date'] ?? ''); ?>">
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold mb-2">Full Delivery Address</label>
                        <textarea name="delivery_address" id="delivery_address" class="form-control" rows="3" required placeholder="Enter complete address..."><?php echo htmlspecialchars($_POST['delivery_address'] ?? ''); ?></textarea>
                        <small class="text-muted"><i class="bi bi-info-circle me-1"></i>We only deliver in Rajkot.</small>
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

                    <?php if ($has_cake): ?>
                        <div class="mb-4">
                            <label class="form-label fw-bold">Message on Cake</label>
                            <input type="text" name="cake_message" class="form-control" placeholder="e.g. Happy Birthday John" value="<?php echo htmlspecialchars($_POST['cake_message'] ?? ''); ?>">
                        </div>
                    <?php endif; ?>


                    <div class="mb-4">
                        <label class="form-label fw-bold mb-3 border-bottom pb-2 w-100">Optional Add-ons</label>
                        <div class="row">
                            <?php if ($has_cake): ?>
                                <div class="col-12 mb-3">
                                    <h6 class="text-pink fw-bold small text-uppercase">Cake Add-ons</h6>
                                    <div class="form-check">
                                        <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Candles">
                                        <label class="form-check-label">Magic Candles (+₹50)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Knife">
                                        <label class="form-check-label">Premium Knife (+₹20)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Gift Card">
                                        <label class="form-check-label">Custom Gift Card (+₹100)</label>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($has_hamper): ?>
                                <div class="col-12 mb-3">
                                    <h6 class="text-pink fw-bold small text-uppercase">Hamper Add-ons</h6>
                                    <div class="form-check">
                                        <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Premium Ribbon">
                                        <label class="form-check-label">Premium Ribbon Packaging (+₹50)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Greeting Card">
                                        <label class="form-check-label">Personalized Greeting Card (+₹80)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Extra Chocolates">
                                        <label class="form-check-label">Extra Imported Chocolates (+₹150)</label>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($has_pastry): ?>
                                <div class="col-12 mb-3">
                                    <h6 class="text-pink fw-bold small text-uppercase">Pastry Add-ons</h6>
                                    <div class="form-check">
                                        <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Extra Chocolate Sauce">
                                        <label class="form-check-label">Extra Chocolate Sauce (+₹20)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Extra Cream">
                                        <label class="form-check-label">Extra Whipped Cream (+₹15)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Premium Pastry Box">
                                        <label class="form-check-label">Premium Pastry Box (+₹30)</label>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($has_cookie): ?>
                                <div class="col-12 mb-3">
                                    <h6 class="text-pink fw-bold small text-uppercase">Cookie Add-ons</h6>
                                    <div class="form-check">
                                        <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Extra Choco Chips">
                                        <label class="form-check-label">Extra Choco Chips (+₹20)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Warm & Fresh Packaging">
                                        <label class="form-check-label">Warm Foil Packaging (+₹30)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Glass Jar Packaging">
                                        <label class="form-check-label">Premium Glass Jar (+₹80)</label>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($has_bread): ?>
                                <div class="col-12 mb-3">
                                    <h6 class="text-pink fw-bold small text-uppercase">Bread Add-ons</h6>
                                    <div class="form-check">
                                        <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Extra Butter Packets">
                                        <label class="form-check-label">Extra Butter Packets (+₹10)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Garlic Herb Dip">
                                        <label class="form-check-label">Garlic Herb Dip (+₹20)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Premium Paper Bag">
                                        <label class="form-check-label">Premium Artisan Paper Bag (+₹15)</label>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($has_other): ?>
                                <div class="col-12 mb-3">
                                    <h6 class="text-pink fw-bold small text-uppercase">Bowl Add-ons</h6>
                                    <div class="form-check">
                                        <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Extra Box">
                                        <label class="form-check-label">Premium Gift Box (+₹40)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input addon-checkbox" type="checkbox" name="addons[]" value="Extra Chocolate">
                                        <label class="form-check-label">Extra Chocolate Chips/Drizzle (+₹60)</label>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Payment Method</label>
                        <select name="payment_method" class="form-select">
                            <option value="Cash on Delivery">Cash on Delivery</option>
                            <option value="Razorpay (Online Payment)">Razorpay (Online Payment)</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-pink w-100 py-3 rounded-pill fw-bold shadow-sm" style="font-size: 1.1rem; background: #e91e63;">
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
    const baseTotal = <?php echo (float)$grand_total; ?>;
    const discountAmount = <?php echo (float)$display_discount_amount; ?>;
    const addonCheckboxes = document.querySelectorAll('.addon-checkbox');
    const totalDisplay = document.getElementById('grand-total');

    function calculateTotal() {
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

        let finalTotal = baseTotal + addonsCharge - discountAmount;
        if(totalDisplay) totalDisplay.innerText = finalTotal.toFixed(2);
    }

    addonCheckboxes.forEach(cb => cb.addEventListener('change', calculateTotal));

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
        // Allow only digits
        phoneInput.addEventListener('keypress', function(e) {
            if (!/[0-9]/.test(e.key)) e.preventDefault();
        });
    }

    const checkoutFormObj = document.getElementById('checkoutForm');
    // Also select the form by tag if no id
    const checkoutForm = form || document.querySelector('form[method="POST"]');
    if(checkoutForm) {
        checkoutForm.addEventListener('submit', function(e) {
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
                        checkoutForm.appendChild(input);
                        
                        Swal.fire({
                            title: 'Payment Successful',
                            text: 'Test Transaction ID: ' + txId,
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            checkoutForm.submit();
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
    const checkoutFormObj = document.getElementById('checkoutForm');
    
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

