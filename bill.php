<?php
session_start();
require_once 'config.php';
require_once 'send_email.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$user_id = $_SESSION['user_id'];

// Fetch order
$q = mysqli_query($conn, "SELECT o.*, u.user_name, u.user_email FROM `order` o JOIN user u ON o.user_id = u.user_id WHERE o.order_id='$order_id' AND o.user_id='$user_id'");
$order = mysqli_fetch_assoc($q);

if (!$order) {
    // Try without join if users table has different structure
    $q = mysqli_query($conn, "SELECT * FROM `order` WHERE order_id='$order_id' AND user_id='$user_id'");
    $order = mysqli_fetch_assoc($q);
    if (!$order) {
        header("Location: index.php");
        exit();
    }
    $order['user_name'] = $_SESSION['user_name'] ?? 'Customer';
    $order['user_email'] = '';
}

// ============================================================
// SEND ORDER BILL EMAIL
// ============================================================

$email_sent = false;

if (!empty($order['user_email'])) {

    // Prevent sending the same order email again when bill.php is refreshed
    $email_session_key = 'order_email_sent_' . $order_id;

    if (!isset($_SESSION[$email_session_key])) {
    
        // Fetch items for the email
        $email_items_q = mysqli_query(
            $conn,
            "SELECT oi.*, p.product_name
             FROM cart oi
             JOIN product p ON oi.product_id = p.product_id
             WHERE oi.order_id='$order_id'"
        );

        $email_body = "";

        $email_body .= "SWEET CRUMBS BAKERY\n\n";
        $email_body .= "ORDER CONFIRMATION & BILL\n\n";

        $email_body .= "Order ID: #SC-" .
            str_pad($order['order_id'], 5, '0', STR_PAD_LEFT) . "\n";

        $email_body .= "Order Date: " .
            date('d M Y, h:i A', strtotime($order['order_date'])) . "\n";

        $email_body .= "------------------------------------\n\n";

        // Customer details
        $email_body .= "CUSTOMER DETAILS\n";
        $email_body .= "Name: " .
            ($order['user_name'] ?? 'Customer') . "\n";
        $email_body .= "Email: " .
            $order['user_email'] . "\n\n";

        // Delivery details
        $email_body .= "DELIVERY DETAILS\n";
        $email_body .= "Delivery Date: " .
            date('d M Y', strtotime($order['delivery_date'])) . "\n";
        $email_body .= "Address: " .
            ($order['delivery_address'] ?? '') . "\n";
        $email_body .= "Payment Method: " .
            ($order['payment_method'] ?? '') . "\n\n";

        // Items
        $email_body .= "ITEMS ORDERED\n";
        $email_body .= "------------------------------------\n";

        if ($email_items_q) {
            while ($email_item = mysqli_fetch_assoc($email_items_q)) {

                $item_total =
                    $email_item['price'] * $email_item['quantity'];

                $email_body .=
                    $email_item['product_name'] .
                    " x " .
                    $email_item['quantity'] .
                    " = ₹" .
                    number_format($item_total, 2) .
                    "\n";
            }
        }

        $email_body .= "------------------------------------\n\n";

        // Add-ons
        if (
            !empty($order['add_ons_charge']) &&
            $order['add_ons_charge'] > 0
        ) {
            $email_body .= "Add-ons: " .
                ($order['add_ons'] ?? '') . "\n";

            $email_body .= "Add-ons Charge: ₹" .
                number_format($order['add_ons_charge'], 2) . "\n";
        }

        // Total
        $email_body .= "\nTOTAL AMOUNT: ₹" .
            number_format($order['total_amount'], 2) . "\n\n";

        $email_body .=
            "Thank you for ordering from Sweet Crumbs Bakery! 🎂\n\n";

        $email_body .=
            "Your order has been successfully placed.\n\n";

        $email_body .= "Sweet Crumbs Bakery\n";
        $email_body .= "123 Demo Street, Rajkot, Gujarat\n";
        $email_body .= "📞 +91 90000 00000\n";
        $email_body .= "✉ info@sweetcrumbs.example\n";

        // Send email
        $email_sent = sendOrderEmail(
            $order['user_email'],
            $order['user_name'] ?? 'Customer',
            'Sweet Crumbs Bakery - Order Bill #' . $order['order_id'],
            $email_body
        );

        // Remember successful send so refresh does not resend it
        if ($email_sent) {
            $_SESSION[$email_session_key] = true;
        }

    } else {
        // Email was already sent for this order during this session
        $email_sent = true;
    }
}

// Fetch items
$items_q = mysqli_query($conn, "SELECT oi.*, p.product_name, p.product_image FROM cart oi JOIN product p ON oi.product_id = p.product_id WHERE oi.order_id='$order_id'");
$cart = [];
while ($row = mysqli_fetch_assoc($items_q)) {
    $cart[] = $row;
}

// Calculate subtotal (before add-ons)
$subtotal = $order['total_amount'] - ($order['add_ons_charge'] ?? 0);

include 'header.php';
?>

<!-- Bill Page Styles -->
<style>
    /* ==================== BILL INVOICE ==================== */
    .bill-wrapper {
        padding: 60px 0 80px;
    }

    .invoice-card {
        background: #ffffff;
        border-radius: 30px;
        overflow: hidden;
        box-shadow: 0 20px 60px rgba(233, 30, 99, 0.08), 0 4px 20px rgba(0, 0, 0, 0.04);
        border: 1px solid rgba(233, 30, 99, 0.06);
    }

    /* ---- Header Banner ---- */
    .invoice-header {
        background: linear-gradient(135deg, #e91e63, #d81b60, #c2185b);
        padding: 45px 50px;
        position: relative;
        overflow: hidden;
    }
    .invoice-header::before {
        content: "";
        position: absolute;
        top: -50%;
        right: -15%;
        width: 320px;
        height: 320px;
        border-radius: 50%;
        background: rgba(255,255,255,0.06);
    }
    .invoice-header::after {
        content: "";
        position: absolute;
        bottom: -40%;
        left: -10%;
        width: 250px;
        height: 250px;
        border-radius: 50%;
        background: rgba(255,255,255,0.04);
    }
    .invoice-header .brand-logo {
        font-family: 'Playfair Display', serif;
        font-size: 32px;
        font-weight: 700;
        color: #fff;
        position: relative;
        z-index: 1;
    }
    .invoice-header .brand-logo .cake-icon {
        font-size: 36px;
        margin-right: 10px;
    }
    .invoice-header .invoice-label {
        font-family: 'Poppins', sans-serif;
        font-size: 13px;
        font-weight: 500;
        letter-spacing: 3px;
        text-transform: uppercase;
        color: rgba(255,255,255,0.7);
        margin-top: 5px;
        position: relative;
        z-index: 1;
    }
    .invoice-header .invoice-id {
        font-family: 'Poppins', sans-serif;
        font-size: 15px;
        color: rgba(255,255,255,0.9);
        position: relative;
        z-index: 1;
    }
    .invoice-header .order-date {
        font-size: 13px;
        color: rgba(255,255,255,0.65);
        position: relative;
        z-index: 1;
    }

    /* ---- Success Badge ---- */
    .success-strip {
        background: linear-gradient(90deg, #e8f5e9, #c8e6c9, #e8f5e9);
        padding: 16px 50px;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .success-strip i {
        font-size: 22px;
        color: #2e7d32;
    }
    .success-strip span {
        font-weight: 600;
        color: #2e7d32;
        font-size: 15px;
    }

    /* ---- Body ---- */
    .invoice-body {
        padding: 40px 50px;
    }

    /* Customer & Delivery Info Cards */
    .info-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 25px;
        margin-bottom: 35px;
    }
    .info-box {
        background: #fff8f3;
        border-radius: 18px;
        padding: 25px;
        border: 1px solid rgba(233, 30, 99, 0.06);
    }
    .info-box .info-label {
        font-family: 'Playfair Display', serif;
        font-size: 16px;
        font-weight: 700;
        color: #e91e63;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .info-box .info-label i {
        font-size: 18px;
    }
    .info-row {
        display: flex;
        margin-bottom: 8px;
        font-size: 14px;
    }
    .info-row .info-key {
        color: #888;
        min-width: 130px;
        font-weight: 500;
    }
    .info-row .info-val {
        color: #333;
        font-weight: 600;
    }

    /* ---- Customization Badges ---- */
    .custom-badges {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 35px;
    }
    .custom-badge {
        background: linear-gradient(135deg, #fce4ec, #fff8f3);
        border: 1px solid rgba(233, 30, 99, 0.12);
        border-radius: 50px;
        padding: 10px 20px;
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        font-weight: 500;
        color: #c2185b;
    }
    .custom-badge i {
        font-size: 16px;
    }

    /* ---- Items Table ---- */
    .items-section-title {
        font-family: 'Playfair Display', serif;
        font-size: 20px;
        font-weight: 700;
        color: #333;
        margin-bottom: 20px;
        padding-bottom: 12px;
        border-bottom: 2px solid #fce4ec;
    }

    .item-row {
        display: flex;
        align-items: center;
        padding: 18px 0;
        border-bottom: 1px solid #f5f5f5;
        gap: 20px;
    }
    .item-row:last-child {
        border-bottom: none;
    }
    .item-img {
        width: 70px;
        height: 70px;
        border-radius: 16px;
        object-fit: cover;
        box-shadow: 0 4px 12px rgba(0,0,0,0.06);
        flex-shrink: 0;
    }
    .item-info {
        flex: 1;
    }
    .item-info .item-name {
        font-weight: 600;
        font-size: 16px;
        color: #333;
        margin-bottom: 3px;
    }
    .item-info .item-meta {
        font-size: 13px;
        color: #999;
    }
    .item-price-col {
        text-align: right;
        flex-shrink: 0;
    }
    .item-price-col .item-unit {
        font-size: 13px;
        color: #999;
    }
    .item-price-col .item-total {
        font-size: 17px;
        font-weight: 700;
        color: #e91e63;
    }

    /* ---- Totals ---- */
    .totals-section {
        margin-top: 30px;
        background: #fafafa;
        border-radius: 18px;
        padding: 25px 30px;
        border: 1px solid #f0f0f0;
    }
    .total-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 0;
        font-size: 14px;
    }
    .total-row .total-label {
        color: #666;
        font-weight: 500;
    }
    .total-row .total-value {
        color: #333;
        font-weight: 600;
    }
    .total-divider {
        border: none;
        height: 2px;
        background: linear-gradient(90deg, transparent, #e91e63, transparent);
        margin: 12px 0;
    }
    .grand-total-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 5px 0;
    }
    .grand-total-row .gt-label {
        font-family: 'Playfair Display', serif;
        font-size: 20px;
        font-weight: 700;
        color: #333;
    }
    .grand-total-row .gt-value {
        font-family: 'Playfair Display', serif;
        font-size: 28px;
        font-weight: 700;
        color: #e91e63;
    }

    /* ---- Footer Strip ---- */
    .invoice-footer {
        background: #fff8f3;
        padding: 30px 50px;
        border-top: 1px solid rgba(233, 30, 99, 0.06);
        text-align: center;
    }
    .invoice-footer p {
        font-size: 13px;
        color: #999;
        margin-bottom: 5px;
    }
    .invoice-footer .thank-you {
        font-family: 'Playfair Display', serif;
        font-size: 18px;
        font-weight: 700;
        color: #e91e63;
        margin-bottom: 8px;
    }

    /* ---- Action Buttons ---- */
    .bill-actions {
        display: flex;
        gap: 15px;
        justify-content: center;
        margin-top: 35px;
    }
    .bill-actions .btn-sc-primary {
        background: linear-gradient(135deg, #e91e63, #d81b60);
        color: #fff;
        border: none;
        border-radius: 50px;
        padding: 14px 35px;
        font-weight: 600;
        font-size: 15px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 8px 25px rgba(233, 30, 99, 0.25);
        transition: all 0.3s ease;
    }
    .bill-actions .btn-sc-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 35px rgba(233, 30, 99, 0.35);
    }
    .bill-actions .btn-sc-outline {
        background: transparent;
        color: #e91e63;
        border: 2px solid #e91e63;
        border-radius: 50px;
        padding: 12px 35px;
        font-weight: 600;
        font-size: 15px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
    }
    .bill-actions .btn-sc-outline:hover {
        background: #e91e63;
        color: #fff;
        transform: translateY(-2px);
    }

    /* ---- Print ---- */
    .print-only-invoice {
        display: none;
    }
    @media print {
        @page { size: A4 portrait; margin: 10mm; }
        body { 
            background: #ffffff !important; 
            padding: 0 !important; 
            margin: 0 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            color: #333 !important;
        }
        /* Hide UI elements not meant for print */
        body > * { display: none !important; }
        .print-only-invoice { 
            display: block !important; 
        }
        .print-only-invoice * {
            display: block;
        }
        
        .pi-header { display: flex !important; justify-content: space-between !important; align-items: center !important; border-bottom: 3px solid #fce4ec !important; padding-bottom: 20px !important; margin-bottom: 30px !important; }
        .pi-logo-container { display: flex !important; flex-direction: column !important; align-items: flex-start !important; }
        .pi-logo { font-size: 32px !important; font-weight: 700 !important; color: #e91e63 !important; font-family: 'Playfair Display', serif !important; }
        .pi-logo span { font-size: 36px !important; margin-right: 8px !important; }
        .pi-subtitle { font-size: 14px !important; color: #666 !important; margin-top: 5px !important; }
        .pi-title-container { text-align: right !important; }
        .pi-title { font-size: 38px !important; font-weight: 700 !important; color: #e91e63 !important; font-family: 'Playfair Display', serif !important; text-transform: uppercase !important; letter-spacing: 2px !important; }
        
        .pi-details { display: flex !important; justify-content: space-between !important; margin-bottom: 40px !important; }
        .pi-box { width: 45% !important; }
        .pi-box-title { font-weight: bold !important; font-size: 16px !important; color: #333 !important; margin-bottom: 10px !important; border-bottom: 1px solid #eee !important; padding-bottom: 5px !important; }
        .pi-row { margin-bottom: 5px !important; font-size: 14px !important; display: flex !important; }
        .pi-key { font-weight: 600 !important; width: 120px !important; color: #555 !important; }
        .pi-val { color: #222 !important; }
        
        .pi-table { width: 100% !important; border-collapse: collapse !important; margin-bottom: 30px !important; display: table !important; }
        .pi-table thead, .pi-table tbody, .pi-table tr { display: table-row-group !important; }
        .pi-table tr { display: table-row !important; }
        .pi-table th, .pi-table td { display: table-cell !important; padding: 12px 15px !important; border-bottom: 1px solid #eee !important; text-align: left !important; font-size: 14px !important; }
        .pi-table th { background-color: #fff0f5 !important; color: #e91e63 !important; font-weight: bold !important; text-transform: uppercase !important; font-size: 12px !important; letter-spacing: 1px !important; }
        .pi-table td.text-end, .pi-table th.text-end { text-align: right !important; }
        
        .pi-totals { width: 40% !important; margin-left: auto !important; margin-bottom: 40px !important; }
        .pi-total-row { display: flex !important; justify-content: space-between !important; margin-bottom: 10px !important; font-size: 14px !important; padding-bottom: 8px !important; border-bottom: 1px solid #f9f9f9 !important; }
        .pi-grand-total { font-size: 20px !important; font-weight: bold !important; color: #e91e63 !important; border-bottom: none !important; border-top: 2px solid #fce4ec !important; padding-top: 10px !important; margin-top: 10px !important; }
        
        .pi-footer { text-align: center !important; font-size: 16px !important; color: #e91e63 !important; font-family: 'Playfair Display', serif !important; font-style: italic !important; margin-top: 60px !important; border-top: 2px dashed #fce4ec !important; padding-top: 30px !important; }
    }

    /* ---- Responsive ---- */
    @media (max-width: 768px) {
        .invoice-header { padding: 30px 25px; }
        .invoice-body { padding: 25px; }
        .invoice-footer { padding: 25px; }
        .success-strip { padding: 14px 25px; }
        .info-grid { grid-template-columns: 1fr; gap: 15px; }
        .invoice-header .brand-logo { font-size: 24px; }
        .grand-total-row .gt-value { font-size: 22px; }
        .item-img { width: 55px; height: 55px; }
        .bill-actions { flex-direction: column; align-items: stretch; }
    }
</style>

<!-- ==================== BILL CONTENT ==================== -->
<div class="bill-wrapper">
    <div class="container mt-5">
        <div class="mb-4">
            <a href="my_orders.php" class="btn-back"><i class="bi bi-arrow-left me-1"></i> Back to Orders</a>
        </div>
        
        <?php if ($email_sent): ?>
        <div class="alert alert-success rounded-pill text-center shadow-sm mb-4" style="border: 1px solid rgba(233,30,99,0.2);">
            <i class="bi bi-envelope-check-fill me-2 fs-5" style="color: #e91e63;"></i>
            A copy of this bill has been successfully emailed to your logged-in email address
            (<strong><?php echo htmlspecialchars($order['user_email']); ?></strong>).
        </div>
        <?php elseif (!empty($order['user_email'])): ?>
        <div class="alert alert-warning rounded-pill text-center shadow-sm mb-4" style="border: 1px solid rgba(255,193,7,0.3);">
            <i class="bi bi-exclamation-circle-fill me-2 fs-5"></i>
            Your order was placed successfully, but we could not send the bill email.
            Please check your email settings and try again.
        </div>
        <?php endif; ?>

        <div class="row justify-content-center">
            <div class="col-lg-9 col-xl-8">

                <div class="invoice-card">

                    <!-- ===== HEADER BANNER ===== -->
                    <div class="invoice-header d-flex justify-content-between align-items-start flex-wrap gap-3">
                        <div>
                            <div class="brand-logo">
                                <span class="cake-icon">🍰</span> Sweet Crumbs
                            </div>
                            <div class="invoice-label">Tax Invoice</div>
                        </div>
                        <div class="text-end">
                            <div class="invoice-id">Invoice #SC-<?php echo str_pad($order['order_id'], 5, '0', STR_PAD_LEFT); ?></div>
                            <div class="order-date">
                                <?php echo date('d M Y, h:i A', strtotime($order['order_date'])); ?>
                            </div>
                        </div>
                    </div>

                    <!-- ===== SUCCESS STRIP ===== -->
                    <div class="success-strip">
                        <i class="bi bi-check-circle-fill"></i>
                        <span>Order Placed Successfully — <?php echo htmlspecialchars($order['payment_method']); ?></span>
                    </div>

                    <!-- ===== BODY ===== -->
                    <div class="invoice-body">

                        <!-- Customer & Delivery Info -->
                        <div class="info-grid">
                            <div class="info-box">
                                <div class="info-label"><i class="bi bi-person-fill"></i> Customer Details</div>
                                <div class="info-row">
                                    <span class="info-key">Name</span>
                                    <span class="info-val"><?php echo htmlspecialchars($order['user_name'] ?? $_SESSION['user_name']); ?></span>
                                </div>
                                <div class="info-row">
                                    <span class="info-key">Order ID</span>
                                    <span class="info-val">#<?php echo $order['order_id']; ?></span>
                                </div>
                                <div class="info-row">
                                    <span class="info-key">Status</span>
                                    <span class="info-val" style="color: #e91e63;"><?php echo htmlspecialchars($order['order_status']); ?></span>
                                </div>
                            </div>
                            <div class="info-box">
                                <div class="info-label"><i class="bi bi-truck"></i> Delivery Info</div>
                                <div class="info-row">
                                    <span class="info-key">Delivery Date</span>
                                    <span class="info-val"><?php echo date('d M Y', strtotime($order['delivery_date'])); ?></span>
                                </div>
                                <div class="info-row">
                                    <span class="info-key">Address</span>
                                    <span class="info-val"><?php echo htmlspecialchars($order['delivery_address']); ?></span>
                                </div>
                                <div class="info-row">
                                    <span class="info-key">Payment</span>
                                    <span class="info-val"><?php echo htmlspecialchars($order['payment_method']); ?></span>
                                </div>
                                <?php 
                                $bill_phone = !empty($order['customer_phone']) ? $order['customer_phone'] : (!empty($order['phone_number']) ? $order['phone_number'] : ($order['user_number'] ?? ''));
                                if (!empty($bill_phone)): ?>
                                <div class="info-row">
                                    <span class="info-key">Phone</span>
                                    <span class="info-val"><?php echo htmlspecialchars($bill_phone); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Customization Badges -->
                        <?php if (!empty($order['cake_message']) || !empty($order['weight']) || !empty($order['add_ons'])): ?>
                        <div class="custom-badges">
                            <?php if (!empty($order['cake_message'])): ?>
                            <div class="custom-badge">
                                <i class="bi bi-chat-heart-fill"></i>
                                "<?php echo htmlspecialchars($order['cake_message']); ?>"
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($order['weight'])): ?>
                            <div class="custom-badge">
                                <i class="bi bi-box-fill"></i>
                                <?php echo htmlspecialchars($order['weight']); ?>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($order['add_ons'])): ?>
                            <?php foreach (explode(', ', $order['add_ons']) as $addon): ?>
                            <div class="custom-badge">
                                <i class="bi bi-gift-fill"></i>
                                <?php echo htmlspecialchars(trim($addon)); ?>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>

                        <!-- Items -->
                        <div class="items-section-title">🧁 Items Ordered</div>
                        
                        <?php 
                        $items_subtotal = 0;
                        foreach ($cart as $item): 
                            $line_total = $item['price'] * $item['quantity'];
                            $items_subtotal += $line_total;
                            
                            // Resolve image path
                            $p_img = trim($item['product_image'] ?? '');
                            if (empty($p_img)) {
                                $img_src = "https://placehold.co/70x70/fce4ec/e91e63?text=🍰";
                            } elseif (filter_var($p_img, FILTER_VALIDATE_URL)) {
                                $img_src = $p_img;
                            } elseif (strpos($p_img, 'admin/uploads/') === 0) {
                                $img_src = $p_img;
                            } elseif (strpos($p_img, 'uploads/') === 0) {
                                $img_src = "admin/" . $p_img;
                            } else {
                                $img_src = "admin/uploads/" . $p_img;
                            }
                        ?>
                        <div class="item-row">
                            <img src="<?php echo htmlspecialchars($img_src); ?>" 
                                 onerror="this.onerror=null; this.src='https://placehold.co/70x70/fce4ec/e91e63?text=🍰';" 
                                 class="item-img" 
                                 alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                            <div class="item-info">
                                <div class="item-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                                <div class="item-meta">Qty: <?php echo $item['quantity']; ?></div>
                            </div>
                            <div class="item-price-col">
                                <div class="item-unit">₹<?php echo number_format($item['price'], 2); ?> × <?php echo $item['quantity']; ?></div>
                                <div class="item-total">₹<?php echo number_format($line_total, 2); ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>

                        <!-- Totals -->
                        <div class="totals-section">
                            <div class="total-row">
                                <span class="total-label">Subtotal</span>
                                <span class="total-value">₹<?php echo number_format($items_subtotal, 2); ?></span>
                            </div>
                            <?php if (!empty($order['add_ons_charge']) && $order['add_ons_charge'] > 0): ?>
                            <div class="total-row">
                                <span class="total-label">Add-ons (<?php echo htmlspecialchars($order['add_ons']); ?>)</span>
                                <span class="total-value">+ ₹<?php echo number_format($order['add_ons_charge'], 2); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if (isset($order['discount']) && $order['discount'] > 0): ?>
                            <div class="total-row" style="color: #2e7d32; font-weight: 500;">
                                <span class="total-label">Discount (<?php echo htmlspecialchars($order['coupon_code'] ?? 'Offer'); ?>)</span>
                                <span class="total-value">- ₹<?php echo number_format($order['discount'], 2); ?></span>
                            </div>
                            <?php endif; ?>
                            <div class="total-row">
                                <span class="total-label">Delivery</span>
                                <span class="total-value" style="color: #2e7d32;">FREE</span>
                            </div>
                            <hr class="total-divider">
                            <div class="grand-total-row">
                                <span class="gt-label">Total Payable</span>
                                <span class="gt-value">₹<?php echo number_format($order['total_amount'], 2); ?></span>
                            </div>
                        </div>

                    </div>
                    <!-- /invoice-body -->

                    <!-- ===== FOOTER STRIP ===== -->
                    <div class="invoice-footer">
                        <div class="thank-you">Thank you for ordering from Sweet Crumbs! 🎂</div>
                        <p>📍 123 Demo Street, Rajkot, Gujarat &nbsp;|&nbsp; 📞 +91 90000 00000 &nbsp;|&nbsp; ✉ info@sweetcrumbs.example</p>
                        <p>This is a computer-generated invoice. No signature required.</p>
                    </div>

                </div>
                <!-- /invoice-card -->

                <!-- Action Buttons -->
                <div class="bill-actions">
                    <button onclick="window.print()" class="btn-sc-primary">
                        <i class="bi bi-printer-fill"></i> Print Invoice
                    </button>
                    <a href="categories.php" class="btn-sc-outline">
                        <i class="bi bi-bag-heart-fill"></i> Continue Shopping
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- ==================== PRINT ONLY INVOICE ==================== -->
<div class="print-only-invoice">
    <div class="pi-header">
        <div class="pi-logo-container">
            <div class="pi-logo"><span>🎂</span> Sweet Crumbs</div>
            <div class="pi-subtitle">Freshly Baked Every Day</div>
        </div>
        <div class="pi-title-container">
            <div class="pi-title">Invoice</div>
            <div class="pi-subtitle" style="margin-top: 10px;">Date: <?php echo date('d M Y', strtotime($order['order_date'])); ?></div>
            <div class="pi-subtitle">Invoice #: SC-<?php echo str_pad($order['order_id'], 5, '0', STR_PAD_LEFT); ?></div>
        </div>
    </div>
    
    <div class="pi-details">
        <div class="pi-box">
            <div class="pi-box-title">Billed To:</div>
            <div class="pi-row">
                <span class="pi-key">Customer:</span>
                <span class="pi-val"><?php echo htmlspecialchars($order['user_name'] ?? $_SESSION['user_name']); ?></span>
            </div>
            <div class="pi-row">
                <span class="pi-key">Payment:</span>
                <span class="pi-val"><?php echo htmlspecialchars($order['payment_method']); ?> (<?php echo htmlspecialchars($order['order_status']); ?>)</span>
            </div>
        </div>
        <div class="pi-box">
            <div class="pi-box-title">Ship To:</div>
            <div class="pi-row">
                <span class="pi-key">Delivery Date:</span>
                <span class="pi-val"><?php echo date('d M Y', strtotime($order['delivery_date'])); ?></span>
            </div>
            <div class="pi-row">
                <span class="pi-key">Address:</span>
                <span class="pi-val"><?php echo htmlspecialchars($order['delivery_address']); ?></span>
            </div>
        </div>
    </div>
    
    <table class="pi-table">
        <thead>
            <tr>
                <th>Product</th>
                <th>Qty</th>
                <th class="text-end">Price</th>
                <th class="text-end">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($cart as $item): 
                $line_total = $item['price'] * $item['quantity'];
            ?>
            <tr>
                <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                <td><?php echo $item['quantity']; ?></td>
                <td class="text-end">₹<?php echo number_format($item['price'], 2); ?></td>
                <td class="text-end">₹<?php echo number_format($line_total, 2); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <div class="pi-totals">
        <div class="pi-total-row">
            <span>Subtotal</span>
            <span>₹<?php echo number_format($items_subtotal, 2); ?></span>
        </div>
        <?php if (!empty($order['add_ons_charge']) && $order['add_ons_charge'] > 0): ?>
        <div class="pi-total-row">
            <span>Add-ons (<?php echo htmlspecialchars($order['add_ons']); ?>)</span>
            <span>+ ₹<?php echo number_format($order['add_ons_charge'], 2); ?></span>
        </div>
        <?php endif; ?>
        <?php if (isset($order['discount']) && $order['discount'] > 0): ?>
        <div class="pi-total-row" style="color: #2e7d32 !important;">
            <span>Discount</span>
            <span>- ₹<?php echo number_format($order['discount'], 2); ?></span>
        </div>
        <?php endif; ?>
        <div class="pi-total-row pi-grand-total">
            <span>Total</span>
            <span>₹<?php echo number_format($order['total_amount'], 2); ?></span>
        </div>
    </div>
    
    <div class="pi-footer">
        Thank you for your prompt payment and for choosing Sweet Crumbs Bakery! 🎂
    </div>
</div>

<?php include 'footer.php'; ?>


