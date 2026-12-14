<?php
include('auth_check.php');
require_once __DIR__ . '/../config.php';
$admin_id = $_SESSION['admin_id'] ?? 1;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Handle Delete Message
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    try {
        $delete_sql = "DELETE FROM contact WHERE id = '$delete_id'";
        if (mysqli_query($conn, $delete_sql)) {
            echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Message Deleted Successfully!', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='contact.php'; }); });</script>";
            exit();
        }
    } catch (mysqli_sql_exception $e) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Database Error.', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='contact.php'; }); });</script>";
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Contact Messages | Sweet Crumbs Bakery Admin</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/contact.css">
</head>

<body>
<div class="d-flex flex-column flex-lg-row min-vh-100">
    <?php include 'sidebar.php'; ?>
    <div class="main-content flex-grow-1">
        <div class="container py-4">
            <h2 class="page-title fw-bold text-dark"><i class="bi bi-envelope-heart-fill me-2 text-danger"></i>Customer Messages</h2>
            <div class="card mt-4 p-4" style="border-radius: 15px; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">

            <?php
            $query = "SELECT * FROM contact ORDER BY id DESC";
            $result = mysqli_query($conn, $query);

            if ($result && mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
                    $c_id = $row['id'];
                    $name = htmlspecialchars($row['name'] ?: 'Guest User');
                    $email = htmlspecialchars($row['email'] ?: 'N/A');
                    $number = htmlspecialchars($row['number'] ?: 'N/A');
                    $msg = htmlspecialchars($row['message'] ?: '');
                    $created_at = date('d M Y, h:i A', strtotime($row['created_at']));
            ?>
            <div class="message-box mb-3 p-3 rounded-4" style="border: 1px solid #f0f0f0; background: #fafafa;">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                    <div>
                        <span class="message-name fw-bold me-2" style="color: #8b4513; font-size: 1.1rem;"><?= $name ?></span>
                        <small class="text-muted"><i class="bi bi-clock me-1"></i><?= $created_at ?></small>
                    </div>
                    <a href="contact.php?delete_id=<?= $c_id ?>" class="btn btn-sm btn-outline-danger rounded-circle" onclick="return confirm('Are you sure you want to delete this message from <?= addslashes($name) ?>?');">
                        <i class="bi bi-trash-fill"></i>
                    </a>
                </div>
                <div class="small text-secondary mb-2">
                    <span class="me-3"><i class="bi bi-envelope me-1"></i><?= $email ?></span>
                    <span><i class="bi bi-telephone me-1"></i><?= $number ?></span>
                </div>
                <p class="text-dark bg-white p-3 rounded-3 border mb-3">
                    <?= nl2br($msg) ?>
                </p>
                <?php if ($email !== 'N/A'): ?>
                <a href="mailto:<?= $email ?>?subject=Reply from Sweet Crumbs Bakery" class="reply-btn btn px-4 btn-sm" style="background-color: #8b4513; color: white; border-radius: 20px;">
                    <i class="bi bi-reply-fill me-1"></i> Reply via Email
                </a>
                <?php endif; ?>
            </div>
            <?php
                }
            } else {
                echo "<div class='text-center text-muted py-5'><i class='bi bi-inbox fs-1 d-block mb-2'></i>No customer messages found.</div>";
            }
            ?>

            </div>
        </div>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
