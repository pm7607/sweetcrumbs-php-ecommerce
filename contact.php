<?php 
session_start();
require_once 'config.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $subject = mysqli_real_escape_string($conn, trim($_POST['subject']));
    $message = mysqli_real_escape_string($conn, trim($_POST['message']));
    $uid = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'NULL';
    
    if (empty($name) || empty($email) || empty($message)) {
        $error = 'Please fill out all required fields.';
    } else {
        $sql = "INSERT INTO contact (name, email, number, message) VALUES ('$name', '$email', '$subject', '$message')";
        if (mysqli_query($conn, $sql)) {
            $success = 'Thank you for reaching out! We will get back to you soon.';
        } else {
            $error = 'Failed to submit your message. ' . mysqli_error($conn);
        }
    }
}

include 'header.php'; 
?>

<div class="container py-5 mt-5">
    <div class="mb-4">
        <a href="index.php" class="btn-back"><i class="bi bi-arrow-left me-1"></i> Back to Home</a>
    </div>
    <div class="row align-items-center g-5">
        <div class="col-lg-6">
            <div class="glass p-5 rounded shadow-sm text-center text-lg-start h-100">
                <h1 class="display-4 fw-bold font-playfair mb-4 text-pink">Contact Us</h1>
                <p class="lead text-muted mb-4">
                    Have a question or want to place a custom order? Fill out the form or reach out via our contact details.
                </p>
                
                <div class="mt-5">
                    <h5 class="font-playfair"><i class="bi bi-geo-alt-fill text-danger me-2"></i> Address</h5>
                    <p class="text-muted ms-4">123 Demo Street, Rajkot, Gujarat - 360001</p>
                    
                    <h5 class="font-playfair mt-4"><i class="bi bi-telephone-fill text-danger me-2"></i> Phone</h5>
                    <p class="text-muted ms-4">+91 90000 00000</p>
                    
                    <h5 class="font-playfair mt-4"><i class="bi bi-envelope-fill text-danger me-2"></i> Email</h5>
                    <p class="text-muted ms-4">info@sweetcrumbs.example</p>

                    <div class="mt-4 rounded-4 overflow-hidden shadow-sm">
                        <iframe src="https://maps.google.com/maps?q=Rajkot,%20Gujarat,%20India&t=&z=12&ie=UTF8&iwloc=&output=embed" width="100%" height="250" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-6">
            <div class="glass p-5 rounded shadow-sm h-100">
                <h3 class="font-playfair mb-4">Send us a Message</h3>
                
                <?php if ($success) echo "<div class='alert alert-success'>$success</div>"; ?>
                <?php if ($error) echo "<div class='alert alert-danger'>$error</div>"; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Your Name *</label>
                        <input type="text" name="name" class="form-control" required value="<?php echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : ''; ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Email Address *</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Subject</label>
                        <input type="text" name="subject" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Your Message *</label>
                        <textarea name="message" class="form-control" rows="5" required placeholder="How can we help you?"></textarea>
                    </div>
                    <button type="submit" class="btn btn-pink rounded-pill px-5 py-2 w-100">Send Message</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
