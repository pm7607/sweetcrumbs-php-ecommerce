<?php
// Include database configuration
include("config.php");

if(isset($_POST['submit']))
{
    // Get Form Data
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    
    // ==========================
    // Name Validation
    // ==========================
    if(empty($fullname)) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Please Enter Your Name', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.history.back(); }); });</script>";
        exit();
    }

    if(!preg_match("/^[a-zA-Z ]+$/",$fullname)) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Name should contain only alphabets', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.history.back(); }); });</script>";
        exit();
    }

    // ==========================
    // Email Validation
    // ==========================
    if(empty($email)) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Please Enter Email', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.history.back(); }); });</script>";
        exit();
    }

    if(!filter_var($email,FILTER_VALIDATE_EMAIL)) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Invalid Email Format', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.history.back(); }); });</script>";
        exit();
    }

    // ==========================
    // Phone Validation
    // ==========================
    if(empty($phone)) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Please Enter Phone Number', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.history.back(); }); });</script>";
        exit();
    }

    if(!preg_match("/^[6-9][0-9]{9}$/",$phone)) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Please enter a valid 10-digit Indian mobile number', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.history.back(); }); });</script>";
        exit();
    }

    // ==========================
    // Password Validation
    // ==========================
    if(strlen($password) < 8) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Password must be at least 8 characters.', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.history.back(); }); });</script>";
        exit();
    }

    // ==========================
    // Check Duplicate Email
    // ==========================
    $check = "SELECT * FROM user WHERE user_email='$email'";
    $result = mysqli_query($conn, $check);

    if(mysqli_num_rows($result) > 0) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Email Already Registered', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.history.back(); }); });</script>";
        exit();
    }

    // ==========================
    // Insert Query
    // ==========================
    // Using the variables you already cleaned and validated at the top!
   // ==========================
    // Insert Query (DEBUG MODE)
    // ==========================
    $sql = "INSERT INTO user (user_name, user_email, user_number, user_password) 
            VALUES ('$fullname', '$email', '$phone', '$password')";

    if(mysqli_query($conn, $sql)) {
        // If it works, it will stop the page and print this massive success message
           echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Registration successful!', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='login.php'; }); });</script>";
        exit();
    } else {
        // If it fails, it will print the EXACT error from your database
        echo "<h1 style='color:red;'>DATABASE ERROR: " . mysqli_error($conn) . "</h1>";
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Sweet Crumbs Bakery</title>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <link rel="stylesheet" href="css/register.css">
    <style>
        *{ margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }
        body{ background:#fff8f3; min-height:100vh; display:flex; justify-content:center; align-items:center; padding:30px; }
        .container{ width:95%; max-width:1200px; background:white; border-radius:30px; overflow:hidden; box-shadow:0 15px 40px rgba(0,0,0,0.1); display:flex; }
        .left-side{ width:50%; background:linear-gradient(135deg,#e91e63,#ff8fab); color:white; padding:60px; display:flex; flex-direction:column; justify-content:center; align-items:center; text-align:center; }
        .left-side h1{ font-size:40px; font-family:'Playfair Display',serif; margin-bottom:20px; }
        .left-side h2{ font-size:35px; margin-bottom:20px; }
        .left-side p{ line-height:1.8; margin-bottom:30px; }
        .left-side img{ width:280px; }
        .right-side{ width:50%; display:flex; justify-content:center; align-items:center; padding:50px; }
        .register-card{ width:100%; max-width:420px; }
        .register-card h2{ font-size:40px; font-family:'Playfair Display',serif; margin-bottom:10px; }
        .register-card p{ color:#777; margin-bottom:25px; }
        .input-group{ margin-bottom:20px; }
        .input-group label{ display:block; margin-bottom:8px; font-weight:500; }
        .input-group input{ width:100%; padding:15px; border:2px solid #eee; border-radius:15px; outline:none; font-size:16px; }
        .input-group input:focus{ border-color:#e91e63; }
        .register-btn{ width:100%; padding:15px; background:#e91e63; color:white; border:none; border-radius:15px; font-size:18px; cursor:pointer; margin-top:10px; transition:0.3s; }
        .register-btn:hover{  }
        .login-text{ text-align:center; margin-top:25px; }
        .login-text a{ color:#e91e63; text-decoration:none; font-weight:600; }
        @media(max-width:900px){
            .container{ flex-direction:column; }
            .left-side, .right-side{ width:100%; }
            .left-side img{ width:220px; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="left-side">
        <h1>🍰 Sweet Crumbs</h1>
        <h2>Create Your Account</h2>
        <p>Join us and order delicious cakes, pastries and desserts for every celebration.</p>
    </div>

    <div class="right-side">
        <div class="register-card">
            <h2>Register</h2>
            <p>Create your account to continue.</p>

            <?php if (isset($_GET['msg'])): ?>
                <div style="background: #d4edda; color: #155724; padding: 10px; border-radius: 10px; margin-bottom: 20px; font-size: 14px;">
                    <?php echo htmlspecialchars($_GET['msg']); ?>
                </div>
            <?php endif; ?>

            <form action="register.php" method="POST">

                <div class="input-group">
                    <label>Full Name</label>
                    <input type="text" name="fullname" placeholder="Enter your full name">
                </div>

                <div class="input-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="Enter your email">
                </div>
                <div class="input-group">
                    <label>Mobile Number</label>
                    <input type="tel" name="phone" placeholder="Enter 10-digit mobile number" required minlength="10" maxlength="10" pattern="[6-9][0-9]{9}">
                </div>

                <div class="input-group" style="position: relative;">
                    <label>Password</label>
                    <input type="password" name="password" id="register-password" placeholder="Create password" required minlength="8" style="padding-right: 40px; margin-bottom: 5px;">
                    <i class="bi bi-eye-slash" id="toggleRegPassword" style="position: absolute; right: 15px; top: 40px; cursor: pointer; color: #666; font-size: 20px;"></i>
                </div>

                <button type="submit" name="submit" class="register-btn">
                    Create Account
                </button>

                <p class="login-text">
                    Already have an account?
                    <a href="login.php">Login</a>
                </p>

            </form>
        </div>
    </div>
</div>
<script>
    const toggleRegPassword = document.querySelector('#toggleRegPassword');
    const regPassword = document.querySelector('#register-password');
    if(toggleRegPassword) {
        toggleRegPassword.addEventListener('click', function (e) {
            const type = regPassword.getAttribute('type') === 'password' ? 'text' : 'password';
            regPassword.setAttribute('type', type);
            this.classList.toggle('bi-eye');
            this.classList.toggle('bi-eye-slash');
        });
    }
</script>
</body>
</html>
