<?php
session_start();
if(isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}
require_once __DIR__ . '/../config.php';

if(isset($_POST['login']))
{
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if(empty($email) || empty($password)) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Please enter both Email and Password', icon: 'success', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='login.php'; }); });</script>";
        exit();
    }

    $email_clean = mysqli_real_escape_string($conn, $email);
    $sql = "SELECT * FROM admin WHERE admin_email='$email_clean'";
    $result = mysqli_query($conn, $sql);

    if(mysqli_num_rows($result) > 0){
        $row = mysqli_fetch_assoc($result);
        $db_password = $row['admin_password'];
        $authenticated = false;
        $needs_rehash = false;

        if (password_verify($password, $db_password)) {
            $authenticated = true;
        } elseif ($password === $db_password) {
            $authenticated = true;
            $needs_rehash = true;
        }

        if ($authenticated) {
            $admin_id = $row['admin_id'];
            if ($needs_rehash) {
                $new_hash = mysqli_real_escape_string($conn, password_hash($password, PASSWORD_DEFAULT));
                mysqli_query($conn, "UPDATE admin SET admin_password='$new_hash' WHERE admin_id='$admin_id'");
            }

            // Set admin as online
            mysqli_query($conn, "UPDATE admin SET is_online = 1 WHERE admin_id = '$admin_id'");

            $_SESSION['admin_id'] = $admin_id;
            $_SESSION['admin_email'] = $row['admin_email'];

            header("Location: dashboard.php");
            exit();
        } else {
            echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Invalid Admin Credentials.', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='login.php'; }); });</script>";
            exit();
        }
    } else {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({text: 'Invalid Admin Credentials.', icon: 'error', confirmButtonColor: '#e91e63', customClass: {popup: 'rounded-4'}}).then(() => { window.location='login.php'; }); });</script>";
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal Login | Sweet Crumbs Bakery</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:'Poppins',sans-serif;
        }

        body{
            background:#f5f0eb;
            min-height:100vh;
            display:flex;
            justify-content:center;
            align-items:center;
            padding:20px;
        }

        /* Main Container */
        .container{
            width:90%;
            max-width:1100px;
            background:white;
            border-radius:30px;
            overflow:hidden;
            box-shadow:0 20px 50px rgba(45,30,22,0.15);
            display:flex;
        }

        /* Left Side (Dark Chocolate Bakery Theme) */
        .left-side{
            width:50%;
            background:linear-gradient(135deg, #2d1e16, #8b4513);
            color:white;
            padding:60px 40px;
            display:flex;
            flex-direction:column;
            justify-content:center;
            align-items:center;
            text-align:center;
            position:relative;
        }

        .left-side::after {
            content: '';
            position: absolute;
            top: 0; right: 0; bottom: 0; left: 0;
            background: radial-gradient(circle, rgba(255,255,255,0.05) 0%, transparent 70%);
            pointer-events: none;
        }

        .left-side h1{
            font-size:38px;
            font-family:'Playfair Display',serif;
            margin-bottom:15px;
            color: #f7e6d7;
        }

        .left-side h2{
            font-size:24px;
            margin-bottom:20px;
            font-weight:400;
            opacity:0.9;
            letter-spacing: 1px;
        }

        .left-side p{
            font-size:15px;
            line-height:1.7;
            margin-bottom:30px;
            opacity:0.8;
            max-width: 380px;
        }

        .admin-badge {
            background: rgba(255,255,255,0.15);
            padding: 8px 20px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            border: 1px solid rgba(255,255,255,0.2);
            color: #ffd7b5;
        }

        /* Right Side */
        .right-side{
            width:50%;
            display:flex;
            justify-content:center;
            align-items:center;
            padding:50px;
        }

        .login-card{
            width:100%;
            max-width:380px;
        }

        .login-card h2{
            font-size:36px;
            color:#2d1e16;
            font-family:'Playfair Display',serif;
            margin-bottom: 5px;
        }

        .login-card p{
            color:#777;
            margin-bottom:30px;
            font-size: 14px;
        }

        .input-group{
            margin-bottom:22px;
        }

        .input-group label{
            display:block;
            margin-bottom:8px;
            font-weight:500;
            color: #444;
            font-size: 14px;
        }

        .input-group input{
            width:100%;
            padding:14px 18px;
            border:2px solid #e2d9d0;
            border-radius:15px;
            font-size:15px;
            outline:none;
            transition: 0.3s;
        }

        .input-group input:focus{
            border-color:#8b4513;
            box-shadow: 0 0 0 4px rgba(139,69,19,0.1);
        }

        /* Extra Links */
        .extra-links{
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:25px;
            font-size:14px;
            color: #666;
        }

        /* Login Button */
        .login-btn{
            width:100%;
            padding:15px;
            background:#8b4513;
            color:white;
            border:none;
            border-radius:15px;
            font-size:17px;
            font-weight:600;
            cursor:pointer;
            transition:0.3s;
            box-shadow: 0 8px 20px rgba(139,69,19,0.25);
        }

        .login-btn:hover{
            background:#6e350e;
            transform: translateY(-2px);
        }

        .back-link{
            text-align:center;
            margin-top:25px;
            font-size: 14px;
        }

        .back-link a{
            color:#8b4513;
            text-decoration:none;
            font-weight:600;
        }

        .back-link a:hover {
            text-decoration: underline;
        }

        /* Responsive */
        @media(max-width:900px){
            .container{
                flex-direction:column;
            }
            .left-side,
            .right-side{
                width:100%;
            }
            .left-side {
                padding: 40px 20px;
            }
        }
    </style>
</head>
<body>
<div class="container">

    <!-- Left Side (Chocolate Theme) -->
    <div class="left-side">
        <h1>🍰 Sweet Crumbs</h1>
        <h2>Admin Management Portal</h2>
        <p>Access sales metrics, catalog, order workflow, inventory controls, and system configurations.</p>
        <span class="admin-badge"><i class="bi bi-shield-lock-fill me-1"></i> Authorized Access</span>
    </div>

    <!-- Right Side -->
    <div class="right-side">
        <div class="login-card">
            <h2>Admin Login</h2>
            <p>Please enter your credentials to access control panel</p>

            <form action="login.php" method="POST">

                <div class="input-group">
                    <label>Admin Email</label>
                    <input type="email" name="email" placeholder="admin@sweetcrumbs.com" required>
                </div>

                <div class="input-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>

                <div class="extra-links">
                    <label>
                        <input type="checkbox">
                        Remember Session
                    </label>
                </div>

                <button type="submit" name="login" class="login-btn">
                    <i class="bi bi-box-arrow-in-right me-2"></i> Log In to Dashboard
                </button>

                <p class="back-link">
                    <a href="../index.php"><i class="bi bi-arrow-left me-1"></i> Return to Sweet Crumbs Website</a>
                </p>

            </form>
        </div>
    </div>

</div>
</body>
</html>
