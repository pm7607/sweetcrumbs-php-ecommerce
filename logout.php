<?php
session_start();

if (isset($_POST['confirm_logout'])) {
    if ($_POST['confirm_logout'] === 'yes') {
        // Unset only the user session variables, preserving admin session if active
        unset($_SESSION['user_id']);
        unset($_SESSION['user_name']);
        unset($_SESSION['cart']); // Optional: Clear user cart from session
        
        $msg = urlencode("You have been logged out successfully.");
        header("Location: login.php?msg=$msg");
        exit();
    } else {
        header("Location: index.php");
        exit();
    }
}
include 'header.php';
?>
<div class="container my-5 text-center d-flex flex-column justify-content-center align-items-center" style="min-height: 50vh;">
    <div class="p-5 glass rounded-4 shadow-sm" style="max-width: 500px; width: 100%;">
        <h2 class="mb-4 font-playfair text-pink">Logout</h2>
        <p class="mb-4 text-muted fs-5">Are you sure you want to logout?</p>
        <form method="POST" class="mt-4 d-flex justify-content-center gap-3">
            <button type="submit" name="confirm_logout" value="yes" class="btn btn-pink rounded-pill px-5 py-2">YES</button>
            <button type="submit" name="confirm_logout" value="no" class="btn btn-outline-pink rounded-pill px-5 py-2">NO</button>
        </form>
    </div>
</div>
<?php include 'footer.php'; ?>
