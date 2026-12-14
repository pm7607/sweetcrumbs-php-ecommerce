<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- ================= Mobile Navbar ================= -->
<nav class="navbar navbar-dark bg-dark d-lg-none px-3 py-2">
    <button class="btn btn-light" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu">
        <i class="bi bi-list fs-4"></i>
    </button>
    <span class="navbar-brand mb-0 fw-bold">🍰 Sweet Crumbs</span>
</nav>

<!-- ================= Desktop Sidebar ================= -->
<div class="sidebar d-none d-lg-flex flex-column">
    <h2 class="logo text-center py-4">🍰 Sweet Crumbs</h2>
    <ul class="nav flex-column flex-grow-1">
        <li class="nav-item">
            <a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>"><i class="bi bi-grid-fill"></i> Dashboard</a>
        </li>
        <li class="nav-item fw-bold px-3 pt-3 pb-1 text-secondary">CATALOG</li>
        <li class="nav-item"><a href="category.php" class="<?= $current_page == 'category.php' ? 'active' : '' ?>"><i class="bi bi-tags-fill"></i> Categories</a></li>
        <li class="nav-item"><a href="products.php" class="<?= $current_page == 'products.php' ? 'active' : '' ?>"><i class="bi bi-box-seam-fill"></i> Products</a></li>
        <li class="nav-item"><a href="coupons.php" class="<?= $current_page == 'coupons.php' ? 'active' : '' ?>"><i class="bi bi-ticket-perforated-fill"></i> Offers & Coupons</a></li>
        
        <li class="nav-item fw-bold px-3 pt-3 pb-1 text-secondary">ORDERS & CUSTOMERS</li>
        <li class="nav-item"><a href="orders.php" class="<?= $current_page == 'orders.php' ? 'active' : '' ?>"><i class="bi bi-bag-check-fill"></i> Orders</a></li>
        <li class="nav-item"><a href="customers.php" class="<?= $current_page == 'customers.php' ? 'active' : '' ?>"><i class="bi bi-people-fill"></i> Customers</a></li>
        <li class="nav-item"><a href="reviews.php" class="<?= $current_page == 'reviews.php' ? 'active' : '' ?>"><i class="bi bi-star-fill"></i> Reviews</a></li>

        <li class="nav-item fw-bold px-3 pt-3 pb-1 text-secondary">DELIVERY</li>
        <li class="nav-item"><a href="delivery.php" class="<?= $current_page == 'delivery.php' ? 'active' : '' ?>"><i class="bi bi-truck"></i> Delivery Areas</a></li>

        <li class="nav-item fw-bold px-3 pt-3 pb-1 text-secondary">WEBSITE & SYSTEM</li>
        <li class="nav-item"><a href="contact.php" class="<?= $current_page == 'contact.php' ? 'active' : '' ?>"><i class="bi bi-envelope-fill"></i> Contact Messages</a></li>
        <li class="nav-item"><a href="profile.php" class="<?= $current_page == 'profile.php' ? 'active' : '' ?>"><i class="bi bi-person-fill"></i> Admin Profile</a></li>
        <li class="nav-item"><a href="logout.php" class="<?= $current_page == 'logout.php' ? 'active' : '' ?>" style="color: #ff6b6b;"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
    </ul>
</div>

<!-- ================= Mobile Sidebar ================= -->
<div class="offcanvas offcanvas-start" tabindex="-1" id="sidebarMenu">
    <div class="offcanvas-header">
        <h4 class="fw-bold">🍰 Sweet Crumbs</h4>
        <button class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-0">
        <ul class="nav flex-column flex-grow-1 p-3">
            <li class="nav-item"><a href="dashboard.php" class="nav-link <?= $current_page == 'dashboard.php' ? 'active' : '' ?> text-dark"><i class="bi bi-grid-fill"></i> Dashboard</a></li>
            <li class="nav-item fw-bold px-3 pt-3 pb-1 text-secondary">CATALOG</li>
            <li class="nav-item"><a href="category.php" class="nav-link <?= $current_page == 'category.php' ? 'active' : '' ?> text-dark"><i class="bi bi-tags-fill"></i> Categories</a></li>
            <li class="nav-item"><a href="products.php" class="nav-link <?= $current_page == 'products.php' ? 'active' : '' ?> text-dark"><i class="bi bi-box-seam-fill"></i> Products</a></li>
            <li class="nav-item"><a href="coupons.php" class="nav-link <?= $current_page == 'coupons.php' ? 'active' : '' ?> text-dark"><i class="bi bi-ticket-perforated-fill"></i> Coupons</a></li>
            
            <li class="nav-item fw-bold px-3 pt-3 pb-1 text-secondary">ORDERS & CUSTOMERS</li>
            <li class="nav-item"><a href="orders.php" class="nav-link <?= $current_page == 'orders.php' ? 'active' : '' ?> text-dark"><i class="bi bi-bag-check-fill"></i> Orders</a></li>
            <li class="nav-item"><a href="customers.php" class="nav-link <?= $current_page == 'customers.php' ? 'active' : '' ?> text-dark"><i class="bi bi-people-fill"></i> Customers</a></li>
            <li class="nav-item"><a href="reviews.php" class="nav-link <?= $current_page == 'reviews.php' ? 'active' : '' ?> text-dark"><i class="bi bi-star-fill"></i> Reviews</a></li>

            <li class="nav-item fw-bold px-3 pt-3 pb-1 text-secondary">DELIVERY</li>
            <li class="nav-item"><a href="delivery.php" class="nav-link <?= $current_page == 'delivery.php' ? 'active' : '' ?> text-dark"><i class="bi bi-truck"></i> Delivery Areas</a></li>

            <li class="nav-item fw-bold px-3 pt-3 pb-1 text-secondary">WEBSITE & SYSTEM</li>
            <li class="nav-item"><a href="contact.php" class="nav-link <?= $current_page == 'contact.php' ? 'active' : '' ?> text-dark"><i class="bi bi-envelope-fill"></i> Contact Messages</a></li>
            <li class="nav-item"><a href="profile.php" class="nav-link <?= $current_page == 'profile.php' ? 'active' : '' ?> text-dark"><i class="bi bi-person-fill"></i> Profile</a></li>
            <li class="nav-item"><a href="logout.php" class="nav-link text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
        </ul>
    </div>
</div>

