<?php
/**
 * Global Footer Template Included
 */
use Classes\App;
?>
<footer class="bg-dark text-white pt-5 pb-3 mt-5 border-top border-secondary">
    <div class="container">
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <h5 class="fw-bold mb-3"><i class="bi bi-mortarboard-fill me-2 text-primary"></i>Courses BD</h5>
                <p class="small text-muted">A beautiful, state-of-the-art educational catalog system designed for fast interactive testing, notes management, exam routine scheduling, and direct PDF learning.</p>
            </div>
            <div class="col-md-2 mb-3">
                <h6 class="fw-bold mb-3">Resources</h6>
                <ul class="list-unstyled small">
                    <li class="mb-1"><a href="/pdfs.php" class="text-muted text-decoration-none">PDF Catalog</a></li>
                    <li class="mb-1"><a href="/quiz.php" class="text-muted text-decoration-none">Quiz Center</a></li>
                    <li class="mb-1"><a href="/about.php" class="text-muted text-decoration-none">About Us</a></li>
                    <li class="mb-1"><a href="/contact.php" class="text-muted text-decoration-none">Contact Support</a></li>
                </ul>
            </div>
            <div class="col-md-2 mb-3">
                <h6 class="fw-bold mb-3">Legal Policy</h6>
                <ul class="list-unstyled small">
                    <li class="mb-1"><a href="/privacy.php" class="text-muted text-decoration-none">Privacy Policy</a></li>
                    <li class="mb-1"><a href="/terms.php" class="text-muted text-decoration-none">Terms of Service</a></li>
                </ul>
            </div>
            <div class="col-md-4 mb-3">
                <h6 class="fw-bold mb-3">Join Newsletter</h6>
                <p class="small text-muted">Get the latest suggestions, model test routines, and academic scholarship updates directly.</p>
                <form action="/index.php?newsletter=1" method="POST" class="input-group">
                    <input type="email" name="email" class="form-control form-control-sm" placeholder="yourname@gmail.com" required>
                    <button class="btn btn-primary btn-sm" type="submit">Subscribe</button>
                </form>
            </div>
        </div>
        <hr class="border-secondary mb-3">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center small text-muted">
            <div>&copy; <?php echo date('Y'); ?> Courses BD. All Rights Reserved.</div>
            <div class="d-flex gap-3 mt-2 mt-md-0">
                <a href="https://facebook.com" class="text-muted"><i class="bi bi-facebook fs-5"></i></a>
                <a href="https://youtube.com" class="text-muted"><i class="bi bi-youtube fs-5"></i></a>
                <a href="https://instagram.com" class="text-muted"><i class="bi bi-instagram fs-5"></i></a>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/main.js"></script>
<?php echo App::getSetting('custom_js', ''); ?>
</body>
</html>
