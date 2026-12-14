<?php
include('auth_check.php');
require_once __DIR__ . '/../config.php';
require_once("../send_email.php");

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$admin_id = $_SESSION['admin_id'] ?? 1;

// Handle Update Order Status
if (isset($_POST['update_order'])) {
    $order_id = intval($_POST['order_id']);
    $new_status = mysqli_real_escape_string($conn, trim($_POST['order_status']));
    $payment_status = isset($_POST['payment_status']) ? mysqli_real_escape_string($conn, trim($_POST['payment_status'])) : 'Pending';
    $reason = isset($_POST['reason']) ? mysqli_real_escape_string($conn, trim($_POST['reason'])) : '';

    // Get old status and user details
    $old_order_q = mysqli_query($conn, "SELECT o.order_status, o.total_amount, u.user_email, u.user_name FROM `order` o JOIN user u ON o.user_id = u.user_id WHERE o.order_id = '$order_id'");
    $order_data = mysqli_fetch_assoc($old_order_q);
    $old_status = $order_data['order_status'];

    $sql = "UPDATE `order` SET order_status = '$new_status', payment_status = '$payment_status' WHERE order_id = '$order_id'";
    
    if (mysqli_query($conn, $sql)) {
        if ($old_status != $new_status) {
            // Log history
            mysqli_query($conn, "INSERT INTO order_status_history (order_id, previous_status, new_status, admin_id, reason) VALUES ('$order_id', '$old_status', '$new_status', '$admin_id', '$reason')");

            
            // Email notifications
            $to_email = $order_data['user_email'];
            $to_name = $order_data['user_name'];
            $total = $order_data['total_amount'];
            
            if ($new_status == 'Accepted') {
                $subject = "Your Sweet Crumbs Order #$order_id Has Been Accepted";
                $body = "Hello $to_name,\n\nGreat news! Your order #$order_id has been accepted and is now being processed.\nOrder Total: Rs. $total\n\nThank you for choosing Sweet Crumbs Bakery!";
                sendOrderEmail($to_email, $to_name, $subject, $body);
            } elseif ($new_status == 'Rejected') {
                $subject = "Update Regarding Your Sweet Crumbs Order #$order_id";
                $body = "Hello $to_name,\n\nWe regret to inform you that your order #$order_id has been rejected.\nReason: $reason\n\nWe apologize for the inconvenience.\n\nSweet Crumbs Bakery";
                sendOrderEmail($to_email, $to_name, $subject, $body);
            } elseif ($new_status == 'Out for Delivery' || $new_status == 'Shipped') {
                $subject = "Your Sweet Crumbs Order #$order_id Has Been Shipped!";
                $body = "Hello $to_name,\n\nYour order #$order_id has been shipped / is out for delivery!\nIt will reach you shortly.\n\nSweet Crumbs Bakery";
                sendOrderEmail($to_email, $to_name, $subject, $body);
            } elseif ($new_status == 'Delivered') {
                $subject = "Your Sweet Crumbs Order #$order_id Has Been Delivered";
                $body = "Hello $to_name,\n\nYour order #$order_id has been successfully delivered!\nWe hope you enjoy your treats.\n\nSweet Crumbs Bakery";
                sendOrderEmail($to_email, $to_name, $subject, $body);
            }
        }
        
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Order Updated!', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='orders.php'; }); });</script>";
        exit();
    }
}

// Handle Delete Order (Optional - usually we shouldn't delete orders)
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    try {
        $delete_sql = "DELETE FROM `order` WHERE order_id = '$delete_id'";
        if (mysqli_query($conn, $delete_sql)) {
            echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Order Deleted Successfully!', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='orders.php'; }); });</script>";
            exit();
        }
    } catch (mysqli_sql_exception $e) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Database Error.', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='orders.php'; }); });</script>";
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Admin Dashboard | Sweet Crumbs Bakery</title>

<!-- Bootstrap -->

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Bootstrap Icons -->

<link rel="stylesheet"
href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<!-- Google Fonts -->

<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="css/dashboard.css">
<link rel="stylesheet" href="css/orders.css">

</head>

<body>
<div class="d-flex flex-column flex-lg-row min-vh-100">
    <?php include 'sidebar.php'; ?>

    <!-- ================= Main Content ================= -->
    <div class="main-content flex-grow-1">

    <div class="d-flex flex-wrap justify-content-between align-items-center flex-wrap mb-4">

        <h2 class="page-title">📦 Orders</h2>

    </div>

    <div class="card p-4 shadow-sm border-0 rounded-4">
        <div class="row g-3 mb-4">
            <div class="col-md-6 search-box">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 rounded-start-pill ps-3"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="orderSearchInput" class="form-control border-start-0 rounded-end-pill px-3" placeholder="Search customer, item, phone...">
                </div>
            </div>
            <div class="col-md-4 ms-auto">
                <select id="orderStatusFilter" class="form-select rounded-pill px-3">
                    <option value="">All Statuses</option>
                    <option value="Pending">Pending</option>
                    <option value="Accepted">Accepted</option>
                    <option value="Preparing">Preparing</option>
                    <option value="Ready">Ready</option>
                    <option value="Out for Delivery">Out for Delivery</option>
                    <option value="Delivered">Delivered</option>
                    <option value="Cancelled">Cancelled</option>
                    <option value="Rejected">Rejected</option>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="ordersTable">
                <thead class="table-light">
                    <tr>
                        <th class="py-3">Customer</th>
                        <th class="py-3">Items</th>
                        <th class="py-3">Amount</th>
                        <th class="py-3">Payment Method</th>
                        <th class="py-3">Payment Status</th>
                        <th class="py-3">Order Status</th>
                        <th class="py-3">Order Date</th>
                        <th class="py-3">Delivery Date</th>
                        <th class="py-3">Phone</th>
                        <th class="py-3 text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
<?php
$query = "SELECT o.*, u.user_name FROM `order` o JOIN user u ON o.user_id = u.user_id ORDER BY o.order_id DESC";
$result = mysqli_query($conn, $query);
$orders = [];

if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $orders[] = $row;
        $o_id = $row['order_id'];
        $u_name = htmlspecialchars($row['user_name']);
        
        $product_text = 'Bakery Items'; 
        $items_q = mysqli_query($conn, "SELECT p.product_name, oi.quantity FROM cart oi LEFT JOIN product p ON oi.product_id = p.product_id WHERE oi.order_id = '$o_id'");
        $items_arr = [];
        if ($items_q) {
            while ($i_row = mysqli_fetch_assoc($items_q)) {
                $pname = $i_row['product_name'] ? htmlspecialchars($i_row['product_name']) : 'Deleted Product';
                $qty = $i_row['quantity'];
                $items_arr[] = "<div class='small text-dark fw-medium'>{$pname} <span class='badge bg-light text-dark border ms-1'>x{$qty}</span></div>";
            }
        }
        if (count($items_arr) > 0) {
            $product_text = implode("", $items_arr);
        } 
        
        $amount = $row['total_amount'];
        $status = $row['order_status'];
        $date = date("d M Y", strtotime($row['order_date']));
        $delivery_date = !empty($row['delivery_date']) ? date("d M Y", strtotime($row['delivery_date'])) : 'N/A';
        
        $st_badge = 'bg-secondary';
        if ($status == 'Pending') $st_badge = 'bg-warning text-dark';
        elseif ($status == 'Delivered') $st_badge = 'bg-success';
        elseif (in_array($status, ['Accepted', 'Preparing', 'Ready', 'Out for Delivery', 'Shipped'])) $st_badge = 'bg-info text-dark';
        elseif (in_array($status, ['Cancelled', 'Rejected'])) $st_badge = 'bg-danger';
?>
<tr class="order-row" data-status="<?= htmlspecialchars($status) ?>">
    <td class="fw-bold text-dark"><?php echo $u_name; ?></td>
    <td><?php echo $product_text; ?></td>
    <td class="fw-bold text-success">₹<?php echo number_format($amount, 2); ?></td>
    <td style="font-size: 13px; color: #555;">
        <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($row['payment_method'] ?? 'N/A'); ?></span>
        <?php if(!empty($row['transaction_id'])): ?>
            <div style="font-size: 11px; color: #888; font-family: monospace; margin-top: 4px;">TXN: <?php echo htmlspecialchars($row['transaction_id']); ?></div>
        <?php endif; ?>
    </td>
    <td>
        <?php 
        $p_stat = $row['payment_status'] ?? 'Pending';
        $p_badge = ($p_stat == 'Paid') ? 'bg-success' : 'bg-warning text-dark';
        ?>
        <span class="badge <?php echo $p_badge; ?> rounded-pill px-3 py-1">
            <?php echo htmlspecialchars($p_stat); ?>
        </span>
    </td>
    <td>
        <span class="badge <?php echo $st_badge; ?> rounded-pill px-3 py-1">
            <?php echo htmlspecialchars($status); ?>
        </span>
    </td>
    <td class="small text-muted"><?php echo $date; ?></td>
    <td class="small text-muted"><?php echo $delivery_date; ?></td>
    <td style="font-size: 13px;">
        <?php 
        $admin_ord_phone = !empty($row['customer_phone']) ? $row['customer_phone'] : (!empty($row['phone_number']) ? $row['phone_number'] : '');
        echo !empty($admin_ord_phone) ? htmlspecialchars($admin_ord_phone) : '<span class="text-muted">—</span>'; 
        ?>
    </td>
    <td class="text-center">
        <!-- Edit Status Button -->
        <button type="button" class="btn btn-sm btn-outline-warning rounded-circle" data-bs-toggle="modal" data-bs-target="#editOrderModal<?php echo $o_id; ?>" title="Update Status">
            <i class="bi bi-pencil-fill"></i>
        </button>
    </td>
</tr>
<?php
    }
} else {
    echo "<tr><td colspan='10' class='text-center py-5 text-muted'><i class='bi bi-box-seam fs-2 d-block mb-2'></i>No orders found.</td></tr>";
}
?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ================= EDIT ORDER POP-UP MODALS ================= -->
<?php foreach ($orders as $ord): 
    $o_id = $ord['order_id'];
    $current_status = $ord['order_status'];
?>
<div class="modal fade" id="editOrderModal<?php echo $o_id; ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content style-modal" style="border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" style="color: #8b4513;">Update Order #<?php echo $o_id; ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form action="orders.php" method="POST">
                <div class="modal-body py-3">
                    <input type="hidden" name="order_id" value="<?php echo $o_id; ?>">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Payment Status</label>
                        <select name="payment_status" class="form-select" required style="border-radius: 10px;">
                            <option value="Pending" <?php echo (($ord['payment_status'] ?? 'Pending') == 'Pending') ? 'selected' : ''; ?>>Pending</option>
                            <option value="Paid" <?php echo (($ord['payment_status'] ?? 'Pending') == 'Paid') ? 'selected' : ''; ?>>Paid</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Order Status</label>
                        <select name="order_status" class="form-select status-select" required style="border-radius: 10px;">
                            <option value="Pending" <?php echo ($current_status == 'Pending') ? 'selected' : ''; ?>>Pending</option>
                            <option value="Accepted" <?php echo ($current_status == 'Accepted') ? 'selected' : ''; ?>>Accepted</option>
                            <option value="Rejected" <?php echo ($current_status == 'Rejected') ? 'selected' : ''; ?>>Rejected</option>
                            <option value="Preparing" <?php echo ($current_status == 'Preparing') ? 'selected' : ''; ?>>Preparing</option>
                            <option value="Ready" <?php echo ($current_status == 'Ready') ? 'selected' : ''; ?>>Ready</option>
                            <option value="Out for Delivery" <?php echo ($current_status == 'Out for Delivery') ? 'selected' : ''; ?>>Out for Delivery</option>
                            <option value="Delivered" <?php echo ($current_status == 'Delivered') ? 'selected' : ''; ?>>Delivered</option>
                            <option value="Cancelled" <?php echo ($current_status == 'Cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    
                    <div class="bg-light p-3 rounded-3 mb-3 border">
                        <div class="fw-semibold text-dark mb-2">Order Summary</div>
                        <div class="d-flex flex-wrap justify-content-between small text-muted mb-1">
                            <span>Subtotal</span>
                            <span>₹<?php echo number_format($ord['subtotal'] > 0 ? $ord['subtotal'] : $ord['total_amount'] - $ord['add_ons_charge'] + ($ord['discount'] ?? 0), 2); ?></span>
                        </div>
                        <?php if ($ord['add_ons_charge'] > 0): ?>
                        <div class="d-flex flex-wrap justify-content-between small text-muted mb-1">
                            <span>Add-ons</span>
                            <span>+₹<?php echo number_format($ord['add_ons_charge'], 2); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if (isset($ord['discount']) && $ord['discount'] > 0): ?>
                        <div class="d-flex flex-wrap justify-content-between small text-success fw-bold mb-1">
                            <span>Discount (<?php echo htmlspecialchars($ord['coupon_code'] ?? 'Group'); ?>)</span>
                            <span>-₹<?php echo number_format($ord['discount'], 2); ?></span>
                        </div>
                        <?php endif; ?>
                        <hr class="my-2">
                        <div class="d-flex flex-wrap justify-content-between fw-bold text-pink">
                            <span>Total</span>
                            <span>₹<?php echo number_format($ord['total_amount'], 2); ?></span>
                        </div>
                        <?php 
                        $admin_modal_phone = !empty($ord['customer_phone']) ? $ord['customer_phone'] : (!empty($ord['phone_number']) ? $ord['phone_number'] : '');
                        if (!empty($admin_modal_phone)): ?>
                        <hr class="my-2">
                        <div class="d-flex flex-wrap justify-content-between small text-muted">
                            <span><i class="bi bi-telephone me-1"></i>Order Phone</span>
                            <span class="fw-bold text-dark"><?php echo htmlspecialchars($admin_modal_phone); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-3 reason-group" style="display: <?php echo ($current_status == 'Rejected') ? 'block' : 'none'; ?>">
                        <label class="form-label fw-semibold">Rejection/Cancellation Reason</label>
                        <textarea name="reason" class="form-control" rows="2" style="border-radius: 10px;"></textarea>
                    </div>
                </div>

                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 10px;">Cancel</button>
                    <button type="submit" name="update_order" class="btn btn-primary px-4" style="background-color: #8b4513; border: none; border-radius: 10px; color: white;">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>
<script>
document.querySelectorAll('.status-select').forEach(select => {
    select.addEventListener('change', function() {
        const reasonGroup = this.closest('.modal-body').querySelector('.reason-group');
        if(this.value === 'Rejected') {
            reasonGroup.style.display = 'block';
        } else {
            reasonGroup.style.display = 'none';
        }
    });
});

// Live Search & Status Filter
const searchInput = document.getElementById('orderSearchInput');
const statusFilter = document.getElementById('orderStatusFilter');

function filterOrders() {
    const q = searchInput.value.toLowerCase().trim();
    const st = statusFilter.value.toLowerCase().trim();
    
    document.querySelectorAll('.order-row').forEach(row => {
        const text = row.innerText.toLowerCase();
        const rowStatus = (row.getAttribute('data-status') || '').toLowerCase();
        
        const matchesSearch = !q || text.includes(q);
        const matchesStatus = !st || rowStatus === st;
        
        if (matchesSearch && matchesStatus) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

searchInput?.addEventListener('input', filterOrders);
statusFilter?.addEventListener('change', filterOrders);
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

