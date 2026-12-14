<?php
include('auth_check.php');
require_once __DIR__ . '/../config.php';
$admin_id = $_SESSION['admin_id'] ?? 1;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Handle Update
if (isset($_POST['update_customer'])) {
    $user_id = intval($_POST['user_id']);
    $user_name = mysqli_real_escape_string($conn, trim($_POST['user_name']));
    $user_email = mysqli_real_escape_string($conn, trim($_POST['user_email']));
    $user_number = mysqli_real_escape_string($conn, trim($_POST['user_number']));
    $user_address = mysqli_real_escape_string($conn, trim($_POST['user_address']));

    if (empty($user_name) || empty($user_email) || empty($user_number)) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Please fill in required fields', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='customers.php'; }); });</script>";
        exit();
    }

    $sql = "UPDATE user SET user_name = '$user_name', user_email = '$user_email', user_number = '$user_number', user_address = '$user_address' WHERE user_id = '$user_id'";
    if (mysqli_query($conn, $sql)) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Customer Updated Successfully!', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='customers.php'; }); });</script>";
        exit();
    }
}

// Handle Delete
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    try {
        $delete_sql = "DELETE FROM user WHERE user_id = '$delete_id'";
        if (mysqli_query($conn, $delete_sql)) {
            echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Customer Deleted Successfully!', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='customers.php'; }); });</script>";
            exit();
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1451) {
            echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Cannot delete customer! They have associated orders, cart items, or messages. Delete those first.', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='customers.php'; }); });</script>";
        } else {
            echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Database Error.', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='customers.php'; }); });</script>";
        }
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Customers | Sweet Crumbs Admin</title>

<!-- Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Bootstrap Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<!-- Google Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="css/dashboard.css">
<link rel="stylesheet" href="css/customers.css">

</head>

<body>
<div class="d-flex flex-column flex-lg-row min-vh-100">
    <?php include 'sidebar.php'; ?>
    <div class="main-content flex-grow-1">
        <h2 class="page-title fw-bold text-dark"><i class="bi bi-people-fill me-2 text-danger"></i>Customer Directory</h2>
        <div class="card p-4 mt-4 shadow-sm border-0 rounded-4">
            <div class="row g-3 mb-4">
                <div class="col-md-6 search-box">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 rounded-start-pill ps-3"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" id="customerSearchInput" class="form-control border-start-0 rounded-end-pill px-3" placeholder="Search customer name, email, phone...">
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="customersTable">
                    <thead class="table-light">
                        <tr>
                            <th class="py-3">Profile</th>
                            <th class="py-3">Name</th>
                            <th class="py-3">Email</th>
                            <th class="py-3">Phone</th>
                            <th class="py-3">Total Orders</th>
                            <th class="py-3">Total Spent</th>
                            <th class="py-3 text-center">Action</th>
                        </tr>
                    </thead>

                    <tbody>
<?php
$query = "SELECT u.*, 
            COUNT(o.order_id) as total_orders, 
            COALESCE(SUM(CASE WHEN o.order_status != 'Cancelled' AND o.order_status != 'Rejected' THEN o.total_amount ELSE 0 END), 0) as total_spent 
          FROM user u 
          LEFT JOIN `order` o ON u.user_id = o.user_id 
          GROUP BY u.user_id 
          ORDER BY u.user_id DESC";

$result = mysqli_query($conn, $query);
$customers = [];

if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $customers[] = $row;
        $u_id = $row['user_id'];
        $u_name = htmlspecialchars($row['user_name']);
        $u_email = htmlspecialchars($row['user_email']);
        $u_phone = htmlspecialchars($row['user_number']);
        $u_orders = $row['total_orders'];
        $u_spent = number_format($row['total_spent'], 2);
        
        $u_img = (!empty($row['profile_image']) && file_exists('../' . $row['profile_image'])) 
            ? '../' . htmlspecialchars($row['profile_image']) 
            : '../image/default_avatar.svg';
?>
<tr class="customer-row">
    <td>
        <img src="<?php echo $u_img; ?>" alt="<?php echo $u_name; ?>" style="width: 44px; height: 44px; border-radius: 50%; object-fit: cover; border: 2px solid #e91e63;">
    </td>
    <td class="fw-bold text-dark"><?php echo $u_name; ?></td>
    <td class="text-muted"><?php echo $u_email; ?></td>
    <td class="text-muted"><?php echo $u_phone; ?></td>
    <td><span class="badge bg-light text-dark border px-3 py-2"><?php echo $u_orders; ?> orders</span></td>
    <td class="fw-bold text-success">₹<?php echo $u_spent; ?></td>
    <td class="text-center">
        <button type="button" class="btn btn-info btn-sm text-white rounded-pill px-3 me-1" data-bs-toggle="modal" data-bs-target="#viewCustomerModal<?php echo $u_id; ?>">
            <i class="bi bi-eye-fill me-1"></i> Details
        </button>
        <button type="button" class="btn btn-warning btn-sm text-white rounded-circle me-1" data-bs-toggle="modal" data-bs-target="#editCustomerModal<?php echo $u_id; ?>" title="Edit Customer">
            <i class="bi bi-pencil"></i>
        </button>
        <a href="customers.php?delete_id=<?php echo $u_id; ?>" class="btn btn-danger btn-sm rounded-circle" title="Delete Customer" onclick="return confirm('Are you sure you want to delete customer <?php echo addslashes($u_name); ?>?');">
            <i class="bi bi-trash"></i>
        </a>
    </td>
</tr>
<?php
    }
} else {
    echo "<tr><td colspan='7' class='text-center py-5 text-muted'><i class='bi bi-people fs-2 d-block mb-2'></i>No customers found.</td></tr>";
}
?>
                    </tbody>
                </table>
            </div>
        </div>
</div>
</div>

<!-- ================= CUSTOMER MODALS ================= -->
<?php foreach ($customers as $cust): 
    $c_id = $cust['user_id'];
    $c_name = htmlspecialchars($cust['user_name']);
    $c_email = htmlspecialchars($cust['user_email']);
    $c_phone = htmlspecialchars($cust['user_number']);
    $c_address = htmlspecialchars($cust['user_address'] ?? 'Not provided');
    $c_created = !empty($cust['created_at']) ? date('d M Y, h:i A', strtotime($cust['created_at'])) : 'N/A';
    $c_spent = number_format($cust['total_spent'], 2);
    $c_orders_cnt = $cust['total_orders'];

    $c_img = (!empty($cust['profile_image']) && file_exists('../' . $cust['profile_image'])) 
        ? '../' . htmlspecialchars($cust['profile_image']) 
        : '../image/default_avatar.svg';

    // Fetch Recent Orders for this customer
    $recent_orders_q = mysqli_query($conn, "SELECT order_id, order_date, total_amount, order_status FROM `order` WHERE user_id='$c_id' ORDER BY order_id DESC LIMIT 4");
?>

<!-- VIEW DETAILS MODAL -->
<div class="modal fade" id="viewCustomerModal<?php echo $c_id; ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content style-modal" style="border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" style="color: #8b4513;">Customer Details & Overview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row align-items-center mb-4 pb-3 border-bottom">
                    <div class="col-md-3 text-center mb-3 mb-md-0">
                        <img src="<?php echo $c_img; ?>" alt="<?php echo $c_name; ?>" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 4px solid #e91e63; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                    </div>
                    <div class="col-md-9">
                        <h4 class="fw-bold mb-1" style="color: #8b4513;"><?php echo $c_name; ?></h4>
                        <p class="text-muted mb-2"><i class="bi bi-envelope me-2"></i><?php echo $c_email; ?> | <i class="bi bi-telephone me-2"></i><?php echo $c_phone; ?></p>
                        <p class="text-muted mb-2"><i class="bi bi-geo-alt me-2"></i><?php echo $c_address; ?></p>
                        <p class="small text-secondary mb-0"><i class="bi bi-calendar-check me-2"></i>Registered: <?php echo $c_created; ?></p>
                    </div>
                </div>

                <!-- Stats summary -->
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="p-3 rounded-4 bg-light text-center border">
                            <div class="small text-muted fw-bold">TOTAL ORDERS</div>
                            <div class="fs-3 fw-bold text-dark"><?php echo $c_orders_cnt; ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 rounded-4 bg-light text-center border">
                            <div class="small text-muted fw-bold">TOTAL SPENT</div>
                            <div class="fs-3 fw-bold text-success">₹<?php echo $c_spent; ?></div>
                        </div>
                    </div>
                </div>

                <!-- Recent Orders -->
                <h6 class="fw-bold mb-3" style="color: #8b4513;"><i class="bi bi-clock-history me-2"></i>Recent Orders</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Order ID</th>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($recent_orders_q) > 0): ?>
                                <?php while ($ro = mysqli_fetch_assoc($recent_orders_q)): ?>
                                    <tr>
                                        <td>#<?php echo $ro['order_id']; ?></td>
                                        <td><?php echo date('d M Y', strtotime($ro['order_date'])); ?></td>
                                        <td class="fw-bold">₹<?php echo number_format($ro['total_amount'], 2); ?></td>
                                        <td><span class="badge bg-secondary"><?php echo htmlspecialchars($ro['order_status']); ?></span></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center text-muted py-2">No orders placed yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- EDIT CUSTOMER MODAL -->
<div class="modal fade" id="editCustomerModal<?php echo $c_id; ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content style-modal" style="border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" style="color: #8b4513;">Edit Customer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="customers.php" method="POST">
                <div class="modal-body py-3">
                    <input type="hidden" name="user_id" value="<?php echo $c_id; ?>">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Name</label>
                        <input type="text" name="user_name" class="form-control" value="<?php echo $c_name; ?>" required style="border-radius: 10px;">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" name="user_email" class="form-control" value="<?php echo $c_email; ?>" required style="border-radius: 10px;">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Phone</label>
                        <input type="text" name="user_number" class="form-control" value="<?php echo $c_phone; ?>" required style="border-radius: 10px;">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Address</label>
                        <textarea name="user_address" class="form-control" rows="2" style="border-radius: 10px;"><?php echo $c_address; ?></textarea>
                    </div>
                </div>

                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 10px;">Cancel</button>
                    <button type="submit" name="update_customer" class="btn btn-add px-4" style="background-color: #8b4513; border: none; border-radius: 10px; color: white;">Update Customer</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<script>
document.getElementById('customerSearchInput')?.addEventListener('input', function() {
    const q = this.value.toLowerCase().trim();
    document.querySelectorAll('.customer-row').forEach(row => {
        const text = row.innerText.toLowerCase();
        if (!q || text.includes(q)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

