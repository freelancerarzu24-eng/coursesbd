<?php
/**
 * About Us Page
 */
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Security.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/App.php';

include __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <div class="p-5 bg-white rounded-4 shadow-sm border glass-card text-center mb-5">
        <h1 class="fw-bold text-primary mb-3">About Courses BD</h1>
        <p class="lead text-muted col-lg-8 mx-auto">Courses BD is Bangladesh's pioneering hub for scholastic suggestions, structured routines, scholarship alerts, and high-quality preparation materials. We empower teachers, editors, and students through modern quiz simulation and optimized file storage catalogs.</p>
    </div>

    <div class="row align-items-center g-5">
        <div class="col-md-6">
            <h3 class="fw-bold text-dark mb-3">Our Core Educational Mission</h3>
            <p class="text-muted">We construct customizable, secure, and intuitive platforms where learning stays unobstructed. By omitting bulky, slow systems, Courses BD brings high-performance, mobile-first index feeds right into your browser with minimal load delays.</p>
        </div>
        <div class="col-md-6 text-center">
            <i class="bi bi-mortarboard-fill text-primary display-1"></i>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
