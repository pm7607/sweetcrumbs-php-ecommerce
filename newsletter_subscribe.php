<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['email'])) {
    echo json_encode(['success' => false, 'message' => 'Please provide an email address.']);
    exit;
}

$email = mysqli_real_escape_string($conn, trim($_POST['email']));

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

// Check if already registered/subscribed
$check = mysqli_query($conn, "SELECT user_id, is_subscribed_newsletter FROM user WHERE user_email='$email'");
if ($check && mysqli_num_rows($check) > 0) {
    $u_row = mysqli_fetch_assoc($check);
    if ((int)$u_row['is_subscribed_newsletter'] === 1) {
        echo json_encode(['success' => false, 'message' => 'You are already subscribed!']);
        exit;
    } else {
        mysqli_query($conn, "UPDATE user SET is_subscribed_newsletter = 1 WHERE user_email='$email'");
        echo json_encode(['success' => true, 'message' => 'Successfully subscribed! Thank you.']);
        exit;
    }
}

$insert = mysqli_query($conn, "INSERT INTO user (user_name, user_email, user_number, user_password, is_subscribed_newsletter) VALUES ('Subscriber', '$email', '', '', 1)");
if ($insert) {
    echo json_encode(['success' => true, 'message' => 'Successfully subscribed! Thank you.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Something went wrong. Please try again.']);
}
?>
