<?php
include('auth_check.php');
require_once __DIR__ . '/../config.php';

if (isset($_GET['delete_feedback'])) {
    $id = intval($_GET['delete_feedback']);
    mysqli_query($conn, "DELETE FROM feedback WHERE id='$id'");
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({title: 'Deleted', text: 'Review Deleted', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='reviews.php'; }); });</script>";
    exit();
}

if (isset($_GET['delete_contact'])) {
    $id = intval($_GET['delete_contact']);
    mysqli_query($conn, "DELETE FROM contact WHERE id='$id'");
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({title: 'Deleted', text: 'Contact Message Deleted', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='reviews.php'; }); });</script>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reviews & Feedback | Sweet Crumbs Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body>
<div class="d-flex flex-column flex-lg-row min-vh-100">
    <?php include 'sidebar.php'; ?>
    <div class="main-content flex-grow-1 p-4">
        <h2 class="page-title mb-4">⭐ Product Reviews & Customer Feedback</h2>

        <!-- Product Reviews -->
        <div class="card p-4 shadow-sm border-0 rounded-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold text-dark m-0"><i class="bi bi-star-fill text-warning me-2"></i>Product Reviews & Ratings</h5>
                <input type="text" id="reviewSearchInput" class="form-control rounded-pill px-3" style="max-width: 300px;" placeholder="Search review or customer...">
            </div>
            <div class="table-responsive">
                <table class="table align-middle table-hover mb-0" id="reviewsTable">
                    <thead class="table-light">
                        <tr>
                            <th class="py-3">Customer</th>
                            <th class="py-3">Product</th>
                            <th class="py-3">Rating</th>
                            <th class="py-3">Review Comment</th>
                            <th class="py-3">Date</th>
                            <th class="py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $res2 = mysqli_query($conn, "
                            SELECT f.*, u.user_name, p.product_name 
                            FROM feedback f 
                            LEFT JOIN user u ON f.user_id = u.user_id 
                            LEFT JOIN product p ON f.product_id = p.product_id 
                            ORDER BY f.id DESC
                        ");
                        if ($res2 && mysqli_num_rows($res2) > 0) {
                            while ($row = mysqli_fetch_assoc($res2)) {
                                $rating = intval($row['rating']);
                                $stars = str_repeat('⭐', $rating);
                                $cust_name = !empty($row['user_name']) ? htmlspecialchars($row['user_name']) : 'Guest User';
                                $prod_name = !empty($row['product_name']) ? htmlspecialchars($row['product_name']) : 'General Bakery Review';
                                echo "<tr class='review-row'>
                                    <td class='fw-bold text-dark'>{$cust_name}</td>
                                    <td><span class='badge bg-light text-dark border px-3 py-2'>{$prod_name}</span></td>
                                    <td>
                                        <span class='badge bg-warning-subtle text-dark px-2 py-1 rounded-pill fw-bold'>
                                            {$stars} ({$rating}/5)
                                        </span>
                                    </td>
                                    <td class='text-secondary'>" . htmlspecialchars($row['comment']) . "</td>
                                    <td class='small text-muted'>" . date('d M Y, h:i A', strtotime($row['created_at'])) . "</td>
                                    <td class='text-center'>
                                        <a href='reviews.php?delete_feedback={$row['id']}' onclick=\"return confirm('Are you sure you want to delete this review?');\" class='btn btn-sm btn-outline-danger rounded-circle' title='Delete Review'>
                                            <i class='bi bi-trash'></i>
                                        </a>
                                    </td>
                                </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='6' class='text-center py-5 text-muted'><i class='bi bi-chat-square-quote fs-2 d-block mb-2'></i>No product reviews submitted yet.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script>
document.getElementById('reviewSearchInput')?.addEventListener('input', function() {
    const q = this.value.toLowerCase().trim();
    document.querySelectorAll('.review-row').forEach(row => {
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

