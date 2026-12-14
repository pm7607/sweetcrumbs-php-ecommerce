<?php 
session_start();
include 'header.php'; 
?>

<div class="container py-5 mt-5">
    <div class="mb-4">
        <a href="index.php" class="btn-back text-decoration-none"><i class="bi bi-arrow-left me-1"></i> Back to Home</a>
    </div>
    
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="glass p-4 p-md-5 rounded-4 shadow-sm">
                <div class="text-center mb-5">
                    <h1 class="display-4 fw-bold font-playfair text-pink mb-3" style="color: #e91e63;">Privacy Policy</h1>
                    <p class="lead text-muted">Last updated: August 2026</p>
                    <div class="mx-auto mt-4" style="width: 80px; height: 4px; background: #e91e63; border-radius: 2px;"></div>
                </div>

                <div class="policy-content text-muted" style="line-height: 1.8;">
                    
                    <h4 class="fw-bold text-dark font-playfair mt-5 mb-3"><i class="bi bi-shield-check text-pink me-2"></i> 1. Introduction</h4>
                    <p>Welcome to <strong>Sweet Crumbs Bakery</strong>. We respect your privacy and are committed to protecting your personal data. This privacy policy will inform you as to how we look after your personal data when you visit our website and tell you about your privacy rights and how the law protects you.</p>
                    
                    <h4 class="fw-bold text-dark font-playfair mt-5 mb-3"><i class="bi bi-database text-pink me-2"></i> 2. The Data We Collect About You</h4>
                    <p>Personal data, or personal information, means any information about an individual from which that person can be identified. We may collect, use, store and transfer different kinds of personal data about you which we have grouped together as follows:</p>
                    <ul class="mb-4">
                        <li><strong>Identity Data</strong> includes first name, last name, username or similar identifier.</li>
                        <li><strong>Contact Data</strong> includes delivery address, email address and telephone numbers.</li>
                        <li><strong>Financial Data</strong> includes payment details (Note: We do not store raw credit card details, these are handled by our secure payment gateways).</li>
                        <li><strong>Transaction Data</strong> includes details about payments to and from you and other details of products you have purchased from us.</li>
                        <li><strong>Profile Data</strong> includes your purchases or orders made by you, your feedback, and survey responses.</li>
                    </ul>

                    <h4 class="fw-bold text-dark font-playfair mt-5 mb-3"><i class="bi bi-box-seam text-pink me-2"></i> 3. How We Use Your Data</h4>
                    <p>We will only use your personal data when the law allows us to. Most commonly, we will use your personal data in the following circumstances:</p>
                    <div class="row g-4 mb-4 mt-1">
                        <div class="col-md-6">
                            <div class="bg-white p-3 rounded-3 border h-100" style="border-color: rgba(233, 30, 99, 0.2) !important;">
                                <h6 class="fw-bold text-dark"><i class="bi bi-truck text-pink me-2"></i> Order Fulfillment</h6>
                                <p class="small mb-0">To process and deliver your orders, manage payments, and collect money owed to us.</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="bg-white p-3 rounded-3 border h-100" style="border-color: rgba(233, 30, 99, 0.2) !important;">
                                <h6 class="fw-bold text-dark"><i class="bi bi-envelope-heart text-pink me-2"></i> Communication</h6>
                                <p class="small mb-0">To manage our relationship with you which will include notifying you about changes to our terms or privacy policy.</p>
                            </div>
                        </div>
                    </div>

                    <h4 class="fw-bold text-dark font-playfair mt-5 mb-3"><i class="bi bi-lock text-pink me-2"></i> 4. Data Security</h4>
                    <p>We have put in place appropriate security measures to prevent your personal data from being accidentally lost, used, or accessed in an unauthorized way, altered, or disclosed. In addition, we limit access to your personal data to those employees, agents, contractors, and other third parties who have a business need to know. They will only process your personal data on our instructions and they are subject to a duty of confidentiality.</p>

                    <h4 class="fw-bold text-dark font-playfair mt-5 mb-3"><i class="bi bi-clock-history text-pink me-2"></i> 5. Data Retention</h4>
                    <p>We will only retain your personal data for as long as necessary to fulfill the purposes we collected it for, including for the purposes of satisfying any legal, accounting, or reporting requirements. By law, we have to keep basic information about our customers (including Contact, Identity, Financial, and Transaction Data) for tax purposes.</p>

                    <h4 class="fw-bold text-dark font-playfair mt-5 mb-3"><i class="bi bi-person-lines-fill text-pink me-2"></i> 6. Your Legal Rights</h4>
                    <p>Under certain circumstances, you have rights under data protection laws in relation to your personal data, including the right to:</p>
                    <ul class="mb-4">
                        <li>Request access to your personal data.</li>
                        <li>Request correction of your personal data.</li>
                        <li>Request erasure of your personal data.</li>
                        <li>Object to processing of your personal data.</li>
                    </ul>

                    <div class="mt-5 p-4 rounded-4 text-center" style="background: rgba(233, 30, 99, 0.05); border: 1px dashed rgba(233, 30, 99, 0.3);">
                        <h5 class="fw-bold text-dark font-playfair mb-3">Questions about your privacy?</h5>
                        <p class="mb-3">If you have any questions about this privacy policy, including any requests to exercise your legal rights, please contact us using the details below:</p>
                        <a href="contact.php" class="btn btn-pink rounded-pill px-4 py-2 shadow-sm">Contact Support</a>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
