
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
<link rel="stylesheet" href="css/about.css">

</head>

<body>


<!-- ================= Mobile Navbar ================= -->

<nav class="navbar navbar-dark bg-dark d-lg-none px-3 py-2">

    <button class="btn btn-light"
            type="button"
            data-bs-toggle="offcanvas"
            data-bs-target="#sidebarMenu">

        <i class="bi bi-list fs-4"></i>

    </button>

    <span class="navbar-brand mb-0 fw-bold">
        🍰 Sweet Crumbs
    </span>

</nav>

<div class="d-flex">

    <!-- ================= Desktop Sidebar ================= -->

    <div class="sidebar d-none d-lg-flex flex-column">

        <h2 class="logo text-center py-4">

            🍰 Sweet Crumbs

        </h2>

        <ul class="nav flex-column flex-grow-1">

            <li class="nav-item">

                <a href="dashboard.php" >

                    <i class="bi bi-grid-fill"></i>

                    Dashboard

                </a>

            </li>
             <li class="nav-item">

                <a href="about.php" class="active">

                    <i class="bi bi-grid-fill"></i>

                    About us

                </a>

            </li>
            <li class="nav-item">

                <a href="category.php">

                    <i class="bi bi-cake2-fill"></i>

                    Category

                </a>

            </li>


            <li class="nav-item">

                <a href="orders.php">

                    <i class="bi bi-bag-check-fill"></i>

                    Orders

                </a>

            </li>

            <li class="nav-item">

                <a href="customers.php">

                    <i class="bi bi-people-fill"></i>

                    Customers

                </a>

            </li>

            <li class="nav-item">

                <a href="offers.php">

                    <i class="bi bi-tags-fill"></i>

                    Offers

                </a>

            </li>

            <li class="nav-item">

                <a href="contact.php">

                    <i class="bi bi-envelope-fill"></i>

                    Messages

                </a>

            </li>



            <li class="nav-item mt-auto">

                <a href="logout.php">

                    <i class="bi bi-box-arrow-right"></i>

                    Logout

                </a>

            </li>

        </ul>

    </div>

    <!-- ================= Mobile Sidebar ================= -->

    <div class="offcanvas offcanvas-start"
         tabindex="-1"
         id="sidebarMenu">

        <div class="offcanvas-header">

            <h4 class="fw-bold">

                🍰 Sweet Crumbs

            </h4>

            <button class="btn-close"
                    data-bs-dismiss="offcanvas">
            </button>

        </div>

        <div class="offcanvas-body">

            <ul class="nav flex-column">

                <li class="nav-item mb-2">

                    <a class="nav-link active"
                       href="dashboard.php">

                        <i class="bi bi-grid-fill"></i>

                        Dashboard

                    </a>

                </li>

                <li class="nav-item mb-2">

                    <a class="nav-link"
                       href="cake.php">

                        <i class="bi bi-cake2-fill"></i>

                        Cakes

                    </a>

                </li>

                <li class="nav-item mb-2">

                    <a class="nav-link"
                       href="pastries.php">

                        <i class="bi bi-cookie"></i>

                        Pastries

                    </a>

                </li>

                <li class="nav-item mb-2">

                    <a class="nav-link"
                       href="gift_hampers.php">

                        <i class="bi bi-gift-fill"></i>

                        Gift Hampers

                    </a>

                </li>

                <li class="nav-item mb-2">

                    <a class="nav-link"
                       href="orders.php">

                        <i class="bi bi-bag-check-fill"></i>

                        Orders

                    </a>

                </li>

                <li class="nav-item mb-2">

                    <a class="nav-link"
                       href="customers.php">

                        <i class="bi bi-people-fill"></i>

                        Customers

                    </a>

                </li>

                <li class="nav-item mb-2">

                    <a class="nav-link"
                       href="offers.php">

                        <i class="bi bi-tags-fill"></i>

                        Offers

                    </a>

                </li>

                <li class="nav-item mb-2">

                    <a class="nav-link"
                       href="contact.php">

                        <i class="bi bi-envelope-fill"></i>

                        Messages

                    </a>

                </li>



                <li class="nav-item mt-4">

                    <a class="nav-link text-danger"
                       href="logout.php">

                        <i class="bi bi-box-arrow-right"></i>

                        Logout

                    </a>

                </li>

            </ul>

        </div>

    </div>

    <!-- ================= Main Content ================= -->
<link rel="stylesheet" href="css/aboutus.css">

<div class="main-content">

<div class="d-flex justify-content-between align-items-center mb-4">

    <h2 class="page-title">
        <i class="bi bi-info-circle-fill"></i>
        About Us
    </h2>

    <button class="btn btn-save">
        <i class="bi bi-check-circle-fill"></i>
        Save Changes
    </button>

</div>

<div class="card p-4">

<form>

<div class="row">

<div class="col-lg-6 mb-4">

<label class="form-label">Bakery Name</label>

<input type="text"
class="form-control"
value="Sweet Crumbs">

</div>

<div class="col-lg-6 mb-4">

<label class="form-label">Owner Name</label>

<input type="text"
class="form-control"
value="Demo Owner">

</div>

<div class="col-lg-6 mb-4">

<label class="form-label">Email</label>

<input type="email"
class="form-control"
value="info@sweetcrumbs.example">

</div>

<div class="col-lg-6 mb-4">

<label class="form-label">Phone</label>

<input type="text"
class="form-control"
value="+91 90000 00000">

</div>

<div class="col-lg-12 mb-4">

<label class="form-label">Bakery Address</label>

<textarea class="form-control" rows="3">
123 Demo Street, Rajkot, Gujarat - 360001, India
</textarea>

</div>

<div class="col-lg-12 mb-4">

<label class="form-label">About Description</label>

<textarea class="form-control" rows="8">

Sweet Crumbs is a premium bakery dedicated to creating fresh cakes, pastries, cookies, breads, chocolates and gift hampers for every celebration. Our mission is to deliver happiness through freshly baked products prepared with the finest ingredients and exceptional customer service.

</textarea>

</div>

<div class="col-lg-6 mb-4">

<label class="form-label">
Mission
</label>

<textarea class="form-control" rows="5">

To make every celebration sweeter with fresh bakery products.

</textarea>

</div>

<div class="col-lg-6 mb-4">

<label class="form-label">
Vision
</label>

<textarea class="form-control" rows="5">

To become the most trusted bakery brand by providing quality products and outstanding customer experience.

</textarea>

</div>

<div class="col-lg-12 mb-4">

<label class="form-label">
Why Choose Us
</label>

<textarea class="form-control" rows="6">

✔ Freshly Baked Every Day
✔ Premium Ingredients
✔ Fast Delivery
✔ Customized Cakes
✔ Affordable Prices
✔ Hygienic Kitchen

</textarea>

</div>

<div class="col-lg-6 mb-4">

<label class="form-label">
Upload About Image
</label>

<input type="file" class="form-control">

</div>

<div class="col-lg-6 mb-4 text-center">

<img src="images/about.jpg" class="about-img">

</div>

</div>

</form>

</div>

</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>
<!-- dashboard.php -->