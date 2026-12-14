<?php
session_start();
include("config.php");

if(isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // 1. Basic Form Validations
    if(empty($email)) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Please Enter Email', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.history.back(); }); });</script>";
        exit();
    }
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Invalid Email Format', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.history.back(); }); });</script>";
        exit();
    }
    if(empty($password)) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Please Enter Password', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.history.back(); }); });</script>";
        exit();
    }
    if(strlen($password) < 8) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Password must be at least 8 characters.', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.history.back(); }); });</script>";
        exit();
    }

    // 2. User & Admin Authentication Check
    $email_clean = mysqli_real_escape_string($conn, $email);
    $check_user_sql = "SELECT * FROM user WHERE user_email='$email_clean'";
    $user_res = mysqli_query($conn, $check_user_sql);

    if (!$user_res || mysqli_num_rows($user_res) == 0) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'User not registered!', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='register.php'; }); });</script>";
        exit();
    }

    $row = mysqli_fetch_assoc($user_res);
    $db_password = $row['user_password'] ?? '';
    $authenticated = false;
    $needs_rehash = false;

    if (!empty($db_password)) {
        if (password_verify($password, $db_password)) {
            $authenticated = true;
        } elseif ($password === $db_password) {
            $authenticated = true;
            $needs_rehash = true;
        }
    }

    if ($authenticated) {
        $user_id = $row['user_id'];
        if ($needs_rehash) {
            $new_hash = mysqli_real_escape_string($conn, password_hash($password, PASSWORD_DEFAULT));
            mysqli_query($conn, "UPDATE user SET user_password='$new_hash' WHERE user_id='$user_id'");
        }

        // Handle Remember Me
        if (isset($_POST['remember'])) {
            setcookie('sweetcrumbs_email', $email, time() + (86400 * 30), "/");
            setcookie('sweetcrumbs_password', $password, time() + (86400 * 30), "/");
        } else {
            setcookie('sweetcrumbs_email', '', time() - 3600, "/");
            setcookie('sweetcrumbs_password', '', time() - 3600, "/");
        }

        

        // Customer Login
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_name'] = $row['user_name'];

        // Sync session cart with database cart table
        if (!empty($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $pid => $item) {
                $product_id = intval($pid);
                $qty = (int)$item['quantity'];
                
                $check = mysqli_query($conn, "SELECT * FROM cart WHERE user_id='$user_id' AND product_id='$product_id' AND order_id IS NULL");
                if (mysqli_num_rows($check) > 0) {
                    mysqli_query($conn, "UPDATE cart SET quantity = quantity + $qty WHERE user_id='$user_id' AND product_id='$product_id' AND order_id IS NULL");
                } else {
                    mysqli_query($conn, "INSERT INTO cart (order_id, user_id, product_id, quantity, price) VALUES (NULL, '$user_id', '$product_id', '$qty', (SELECT product_price FROM product WHERE product_id='$product_id'))");
                }
            }
        }
        
        // Fetch cart from DB to Session
        $_SESSION['cart'] = array();
        $cart_query = mysqli_query($conn, "SELECT * FROM cart WHERE user_id='$user_id' AND order_id IS NULL");
        while ($c = mysqli_fetch_assoc($cart_query)) {
            $_SESSION['cart'][$c['product_id']] = ['quantity' => (int)$c['quantity']];
        }

        $redirect = isset($_POST['redirect']) ? $_POST['redirect'] : 'index.php';
        header("Location: $redirect");
        exit();
    } else {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Incorrect password. Please try again.', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.history.back(); }); });</script>";
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Sweet Crumbs Bakery</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/login.css">
    <style>
        *{ margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }
        body{ background:#fff8f3; min-height:100vh; display:flex; justify-content:center; align-items:center; }
        .container{ width:90%; max-width:1200px; background:white; border-radius:30px; overflow:hidden; box-shadow:0 15px 40px rgba(0,0,0,0.1); display:flex; }
        .left-side{ width:50%; background:linear-gradient(135deg,#e91e63,#ff8fab); color:white; padding:60px; display:flex; flex-direction:column; justify-content:center; align-items:center; text-align:center; }
        .left-side h1{ font-size:40px; font-family:'Playfair Display',serif; margin-bottom:20px; }
        .left-side h2{ font-size:35px; margin-bottom:20px; }
        .left-side p{ font-size:17px; line-height:1.8; margin-bottom:30px; }
        .left-side img{ width:300px; }
        .right-side{ width:50%; display:flex; justify-content:center; align-items:center; padding:50px; }
        .login-card{ width:100%; max-width:400px; }
        .login-card h2{ font-size:40px; color:#2d2d2d; font-family:'Playfair Display',serif; }
        .login-card p{ color:#777; margin-bottom:30px; }
        .input-group{ margin-bottom:25px; }
        .input-group label{ display:block; margin-bottom:8px; font-weight:500; }
        .input-group input{ width:100%; padding:15px; border:2px solid #eee; border-radius:15px; font-size:16px; outline:none; }
        .input-group input:focus{ border-color:#e91e63; }
        .extra-links{ display:flex; justify-content:space-between; align-items:center; margin-bottom:30px; font-size:14px; }
        .extra-links a{ color:#e91e63; text-decoration:none; }
        .login-btn{ width:100%; padding:15px; background:#e91e63; color:white; border:none; border-radius:15px; font-size:18px; cursor:pointer; transition:0.3s; }
        .register-text{ text-align:center; margin-top:25px; }
        .register-text a{ color:#e91e63; text-decoration:none; font-weight:600; }
        @media(max-width:900px){ .container{ flex-direction:column; } .left-side, .right-side{ width:100%; } .left-side img{ width:220px; } }
    </style>
</head>
<body>
<div class="container">
    <!-- Left Side -->
    <div class="left-side">
        <h1>🎂 Sweet Crumbs</h1>
        <h2>Welcome Back!</h2>
        <p>Login to order your favourite cakes, pastries and desserts.</p>
    </div>
    <!-- Right Side -->
    <div class="right-side">
        <div class="login-card">
            <h2>Login</h2>
            <p>Sign in to continue</p>
            <?php if (isset($_GET['msg'])): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 10px; border-radius: 10px; margin-bottom: 20px; font-size: 14px;">
                    <?php echo htmlspecialchars($_GET['msg']); ?>
                </div>
            <?php endif; ?>
            <form action="login.php" method="POST">
                <?php if (isset($_GET['redirect'])): ?>
                    <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($_GET['redirect']); ?>">
                <?php endif; ?>
                <?php 
                $saved_email = isset($_COOKIE['sweetcrumbs_email']) ? $_COOKIE['sweetcrumbs_email'] : '';
                $saved_password = isset($_COOKIE['sweetcrumbs_password']) ? $_COOKIE['sweetcrumbs_password'] : '';
                $is_remembered = !empty($saved_email) ? 'checked' : '';
                ?>
                <div class="input-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="Enter your email" required value="<?php echo htmlspecialchars($saved_email); ?>">
                </div>
                <div class="input-group" style="position: relative;">
                    <label>Password</label>
                    <input type="password" name="password" id="login-password" placeholder="Enter your password" required minlength="8" style="padding-right: 40px;" value="<?php echo htmlspecialchars($saved_password); ?>">
                    <i class="bi bi-eye-slash" id="togglePassword" style="position: absolute; right: 15px; top: 40px; cursor: pointer; color: #666; font-size: 20px;"></i>
                </div>
                <div class="extra-links">
                    <label>
                        <input type="checkbox" name="remember" <?php echo $is_remembered; ?>>
                        Remember Me
                    </label>
                </div>
                <button type="submit" name="login" class="login-btn">
                    Login
                </button>
                <p class="register-text">
                    Don't have an account?
                    <a href="register.php">Register</a>
                </p>
            </form>
        </div>
    </div>
</div>
<script>
    const togglePassword = document.querySelector('#togglePassword');
    const password = document.querySelector('#login-password');
    if(togglePassword) {
        togglePassword.addEventListener('click', function (e) {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.classList.toggle('bi-eye');
            this.classList.toggle('bi-eye-slash');
        });
    }
</script>
</body>
</html>


