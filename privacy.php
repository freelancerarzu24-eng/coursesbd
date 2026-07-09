<?php
/**
 * Privacy Policy
 */
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Security.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/App.php';

include __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <div class="card p-4 p-md-5 glass-card shadow-sm border col-lg-9 mx-auto">
        <h1 class="fw-bold text-primary mb-3">Privacy & Data Protection</h1>
        <p class="text-muted small">Effective Date: July 2026</p>
        <hr class="mb-4">

        <h5 class="fw-bold mb-3">1. Information We Collect</h5>
        <p class="text-muted">Courses BD stores limited account metadata, such as email addresses, hashed passkeys, and verified examination/quiz results to support progress archives. No tracking coordinates or external marketing payloads are monitored or shared.</p>

        <h5 class="fw-bold mb-3 mt-4">2. Security & SQL Shielding</h5>
        <p class="text-muted">To keep your accounts secure, password validation employs standard multi-cost Blowfish hashes. Prepared statements protect individual database tables against dynamic SQL exploitation.</p>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
