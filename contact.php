<?php
/**
 * Contact Us Support Page
 */
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Security.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/App.php';

use Classes\Security;

$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $success = 'Thank you for reaching out! Our academic counselors will respond to your inquiry soon.';
}

include __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <div class="row g-5">
        <div class="col-lg-6">
            <h1 class="fw-bold text-primary mb-3">Get in Touch</h1>
            <p class="text-muted">Have suggestions, questions, or issues downloading premium booklets? Submit the quick support query card beside, or visit our central offices in Dhaka, Bangladesh.</p>

            <div class="mt-4">
                <div class="d-flex gap-3 align-items-center mb-3">
                    <i class="bi bi-geo-alt-fill text-danger fs-4"></i>
                    <div>
                        <div class="fw-bold">Central Office:</div>
                        <div class="small text-muted">Kazi Nazrul Islam Avenue, Shahbagh, Dhaka, Bangladesh</div>
                    </div>
                </div>
                <div class="d-flex gap-3 align-items-center">
                    <i class="bi bi-envelope-at-fill text-primary fs-4"></i>
                    <div>
                        <div class="fw-bold">Email Support:</div>
                        <div class="small text-muted">support@coursesbd.com</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card p-4 shadow-sm glass-card border">
                <h5 class="fw-bold mb-3">Submit Contact Inquiry</h5>
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success small"><?php echo $success; ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label small">Your Full Name</label>
                        <input type="text" name="name" class="form-control" placeholder="John Doe" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="john@example.com" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Detailed Message</label>
                        <textarea name="message" class="form-control" rows="4" placeholder="Explain your requirements..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Send Inquiry</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
