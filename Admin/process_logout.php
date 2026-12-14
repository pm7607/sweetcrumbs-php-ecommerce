<?php
session_start();
require_once __DIR__ . '/../config.php';

if (isset($_SESSION['admin_id'])) {
    $admin_id = $_SESSION['admin_id'];
    
    // Set admin as offline
    mysqli_query($conn, "UPDATE admin SET is_online = 0 WHERE admin_id = '$admin_id'");
    
    unset($_SESSION['admin_id']);
    unset($_SESSION['admin_email']);
    // Removed session_destroy() so we don't log out the user
}

header("Location: login.php");
exit();
?>

