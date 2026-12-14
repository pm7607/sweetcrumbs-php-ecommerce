<?php
require_once __DIR__ . '/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Calculate total cart item quantity for badge
$_header_cart_qty = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $_header_cart_qty += (int)($item['quantity'] ?? 0);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sweet Crumbs Bakery</title>
<link rel="icon" type="image/jpeg" href="logo.jpg">

<!-- Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Google Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<!-- CSS -->
<link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
</head>
<body>

<!--================== NAVBAR ==================-->
<nav class="navbar navbar-expand-xl fixed-top glass-navbar" id="navbar">
    <div class="container">
        <!-- Logo -->
        <a class="navbar-brand logo d-flex align-items-center" href="index.php">
            <img src="logo.jpg" alt="Sweet Crumbs Logo" style="height: 65px; margin-right: 15px; border-radius: 50%;">
            <span class="logo-text">Sweet Crumbs</span>
        </a>

        <!-- Mobile Toggle -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Menu -->
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item">
                    <a class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : ''; ?>" href="index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'categories.php') ? 'active' : ''; ?>" href="categories.php">Shop</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'about.php') ? 'active' : ''; ?>" href="about.php">About Us</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'contact.php') ? 'active' : ''; ?>" href="contact.php">Contact</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'feedback.php') ? 'active' : ''; ?>" href="feedback.php">Feedback</a>
                </li>
            </ul>

            <!-- Right Side -->
            <div class="d-flex align-items-center flex-wrap gap-2 mt-3 mt-xl-0">
                <!-- Cart -->
                <a href="cart.php" class="cart-link me-2 position-relative" title="Cart">
                    <i class="bi bi-cart4 fs-4"></i>
                    <?php if ($_header_cart_qty > 0): ?>
                    <span class="cart-badge"><?php echo $_header_cart_qty; ?></span>
                    <?php endif; ?>
                </a>
                
                                <?php if (isset($_SESSION['user_id'])): ?>
                    <!-- Profile Icon -->
                    <a href="profile.php" class="profile-link me-2" title="Profile">
                        <?php 
                        $h_user_id = $_SESSION['user_id'];
                        $h_user_q = mysqli_query($conn, "SELECT profile_image FROM user WHERE user_id='$h_user_id'");
                        if ($h_user_q && mysqli_num_rows($h_user_q) > 0) {
                            $h_user = mysqli_fetch_assoc($h_user_q);
                            $h_avatar_src = (!empty($h_user['profile_image']) && file_exists($h_user['profile_image'])) 
                                ? htmlspecialchars($h_user['profile_image']) 
                                : 'image/default_avatar.svg';
                            echo '<img src="'.$h_avatar_src.'" alt="Profile" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover; border: 2px solid #e91e63;">';
                        } else {
                            echo '<i class="bi bi-person-circle fs-3"></i>';
                        }
                        ?>
                    </a>
                <?php else: ?>
                    <!-- Login -->
                    <a href="login.php" class="btn login-btn">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>


