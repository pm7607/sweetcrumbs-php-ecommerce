<?php 
session_start();
require_once 'config.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_id'])) {
        $msg = urlencode("Please login to give feedback.");
        header("Location: login.php?msg=$msg&redirect=feedback.php");
        exit();
    }

    $rating = intval($_POST['rating']);
    $message = mysqli_real_escape_string($conn, trim($_POST['message']));
    $user_id = $_SESSION['user_id'];
    
    // Fetch user details from database automatically
    $u_q = mysqli_query($conn, "SELECT user_name, user_email FROM user WHERE user_id = '$user_id'");
    if($u_q && mysqli_num_rows($u_q) > 0) {
        $u_row = mysqli_fetch_assoc($u_q);
        $name = mysqli_real_escape_string($conn, $u_row['user_name']);
        $email = mysqli_real_escape_string($conn, $u_row['user_email']);
    } else {
        $name = "Unknown";
        $email = "";
    }
    
    if (empty($message) || $rating < 1 || $rating > 5) {
        $error = 'Please fill out all required fields correctly.';
    } else {
        $sql = "INSERT INTO feedback (user_id, rating, comment) VALUES ('$user_id', '$rating', '$message')";
        if (mysqli_query($conn, $sql)) {
            $success = 'Thank you for your valuable feedback!';
        } else {
            $error = 'Failed to submit feedback. ' . mysqli_error($conn);
        }
    }
}

include 'header.php'; 
?>

<div class="container py-5 mt-5">
    <div class="mb-4">
        <a href="index.php" class="btn-back"><i class="bi bi-arrow-left me-1"></i> Back to Home</a>
    </div>
    
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="text-center mb-5">
                <h1 class="display-5 fw-bold font-playfair mb-3 text-pink">We Value Your Feedback</h1>
                <p class="text-muted">Your thoughts help us improve and continue serving the best treats in town. Let us know how we did!</p>
            </div>
            
            <div class="glass p-4 p-md-5 rounded-4 shadow-sm mx-auto">
                <?php if ($success) echo "<div class='alert alert-success rounded-3'>$success</div>"; ?>
                <?php if ($error) echo "<div class='alert alert-danger rounded-3'>$error</div>"; ?>
                
                                <?php if (!isset($_SESSION['user_id'])): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-lock text-pink mb-3" style="font-size: 4rem; color: #c7005b;"></i>
                        <h3 class="font-playfair fw-bold mb-3">Login Required</h3>
                        <p class="text-muted mb-4">Please log in to your account to share your feedback with us.</p>
                        <a href="login.php?redirect=feedback.php" class="btn btn-pink rounded-pill px-5 py-3 fw-bold shadow-sm" style="background-color: #c7005b; color: white; border: none; font-size: 18px;">Login to Continue</a>
                    </div>
                <?php else: ?>
                <form method="POST" action="">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold d-block">Rating *</label>
                        <div class="star-rating">
                            <input type="radio" id="star5" name="rating" value="5" required />
                            <label for="star5" title="5 stars"><i class="bi bi-star-fill"></i></label>
                            
                            <input type="radio" id="star4" name="rating" value="4" />
                            <label for="star4" title="4 stars"><i class="bi bi-star-fill"></i></label>
                            
                            <input type="radio" id="star3" name="rating" value="3" />
                            <label for="star3" title="3 stars"><i class="bi bi-star-fill"></i></label>
                            
                            <input type="radio" id="star2" name="rating" value="2" />
                            <label for="star2" title="2 stars"><i class="bi bi-star-fill"></i></label>
                            
                            <input type="radio" id="star1" name="rating" value="1" />
                            <label for="star1" title="1 star"><i class="bi bi-star-fill"></i></label>
                        </div>
                        <style>
                        .star-rating {
                            display: flex;
                            flex-direction: row-reverse;
                            justify-content: flex-end;
                            gap: 5px;
                        }
                        .star-rating input {
                            display: none;
                        }
                        .star-rating label {
                            font-size: 2rem;
                            color: #ddd;
                            cursor: pointer;
                            transition: color 0.2s ease-in-out;
                        }
                        .star-rating input:checked ~ label,
                        .star-rating label:hover,
                        .star-rating label:hover ~ label {
                            color: #ffc107;
                        }
                        </style>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold">Your Message *</label>
                        <textarea name="message" class="form-control rounded-4 px-4 py-3" rows="5" required placeholder="Tell us what you liked or how we can improve..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-pink rounded-pill px-5 py-3 w-100 shadow-sm fw-bold">
                        <i class="bi bi-send me-2"></i>Submit Feedback
                    </button>
                    <style>
                        .btn-pink {
    background-color: #c7005b;
    color: white;
    border: none;
    font-size: 18px;
    transition: 0.3s;
}

.btn-pink:hover {
    background-color: #a9004d;
    color: white;
    transform: translateY(-2px);
}
                        </style>
                    
                                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
