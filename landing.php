<?php
/**
 * Professional Landing Page for CoursesBD
 */

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Security.php';
require_once __DIR__ . '/classes/Auth.php';

$db = \Classes\Database::getInstance();

// Fetch popular courses (from posts table using existing schema)
$stmtPosts = $db->query("SELECT p.*, c.name AS category_name FROM posts p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'published' AND p.post_type = 'post' ORDER BY p.views_count DESC LIMIT 3");
$popular_courses = $stmtPosts->fetchAll(PDO::FETCH_ASSOC);

// Fetch featured digital products
$stmtProducts = $db->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN product_categories c ON p.category_id = c.id WHERE p.status = 'published' AND p.featured = 1 ORDER BY p.id DESC LIMIT 4");
$featured_products = $stmtProducts->fetchAll(PDO::FETCH_ASSOC);
if (empty($featured_products)) {
    // Fallback if none are featured
    $stmtProducts = $db->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN product_categories c ON p.category_id = c.id WHERE p.status = 'published' ORDER BY p.id DESC LIMIT 4");
    $featured_products = $stmtProducts->fetchAll(PDO::FETCH_ASSOC);
}

// Categories for digital products
$stmtCats = $db->query("SELECT * FROM product_categories WHERE status = 'active' ORDER BY name ASC LIMIT 8");
$product_categories = $stmtCats->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="/assets/css/landing.css">

<!-- Hero Section -->
<section class="hero-section bg-primary text-white position-relative overflow-hidden py-5 mb-5">
    <div class="container position-relative z-1 py-5">
        <div class="row align-items-center">
            <div class="col-lg-6 text-center text-lg-start mb-5 mb-lg-0">
                <span class="badge bg-white text-primary rounded-pill px-3 py-2 fw-semibold mb-3">Welcome to CoursesBD</span>
                <h1 class="display-4 fw-bold mb-3">Learn Skills. Build Your Future.</h1>
                <p class="lead mb-4 text-white-50">Practical courses and digital resources designed to help you learn, create and earn online.</p>
                <div class="d-flex flex-column flex-sm-row gap-3 justify-content-center justify-content-lg-start">
                    <a href="#popular-courses" class="btn btn-light btn-lg rounded-pill fw-bold text-primary px-4 shadow-sm">Explore Courses</a>
                    <a href="/digital-products.php" class="btn btn-outline-light btn-lg rounded-pill fw-bold px-4">Shop Digital Products</a>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <img src="https://images.unsplash.com/photo-1516321318423-f06f85e504b3?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Learning" class="img-fluid rounded-4 shadow-lg border border-white border-opacity-25" style="max-height: 400px; object-fit: cover;">
            </div>
        </div>
    </div>
    <!-- Decorative background elements -->
    <div class="position-absolute top-0 end-0 mt-n5 me-n5 opacity-25">
        <svg width="400" height="400" viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg"><path fill="#ffffff" d="M44.7,-76.4C58.8,-69.2,71.8,-59.1,81.6,-46.2C91.4,-33.3,98,-16.7,97.7,-0.2C97.4,16.3,90.2,32.6,80.1,46.3C70,60,57,71.1,42.5,78.2C28,85.3,12,88.4,-3.3,94C-18.6,99.6,-33.2,107.7,-45.5,103.2C-57.8,98.7,-67.8,81.6,-77.1,66C-86.4,50.4,-95.1,36.3,-97.6,21.2C-100.1,6.1,-96.4,-10,-90.4,-24.5C-84.4,-39,-76.1,-51.9,-64.7,-61C-53.3,-70.1,-38.8,-75.4,-24.5,-77.8C-10.2,-80.2,30.6,-83.6,44.7,-76.4Z" transform="translate(100 100)" /></svg>
    </div>
</section>

<!-- Why Choose Us -->
<section class="container mb-5 pb-5">
    <div class="text-center mb-5">
        <h2 class="fw-bold text-dark mb-2">Why Choose CoursesBD?</h2>
        <p class="text-muted">Empowering your learning journey with premium features.</p>
    </div>
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm rounded-4 p-4 text-center feature-card">
                <div class="icon-box bg-primary bg-opacity-10 text-primary mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 70px; height: 70px;">
                    <i class="bi bi-laptop fs-2"></i>
                </div>
                <h5 class="fw-bold">Practical Learning</h5>
                <p class="text-muted small mb-0">Learn real-world skills that you can apply immediately to your career or business.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm rounded-4 p-4 text-center feature-card">
                <div class="icon-box bg-success bg-opacity-10 text-success mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 70px; height: 70px;">
                    <i class="bi bi-cloud-arrow-down fs-2"></i>
                </div>
                <h5 class="fw-bold">Instant Digital Access</h5>
                <p class="text-muted small mb-0">Get immediate, secure access to your purchased digital products and course materials.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm rounded-4 p-4 text-center feature-card">
                <div class="icon-box bg-warning bg-opacity-10 text-warning mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 70px; height: 70px;">
                    <i class="bi bi-shield-check fs-2"></i>
                </div>
                <h5 class="fw-bold">Lifetime Resources</h5>
                <p class="text-muted small mb-0">Pay once and enjoy lifetime access to templates, tools, and updates.</p>
            </div>
        </div>
    </div>
</section>

<!-- Popular Courses -->
<section id="popular-courses" class="container mb-5 pb-5">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">Popular Courses</h2>
            <p class="text-muted mb-0">Our most viewed educational resources.</p>
        </div>
        <a href="/index.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">View All Courses</a>
    </div>

    <div class="row g-4">
        <?php foreach ($popular_courses as $course): ?>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden product-card">
                    <a href="/post.php?slug=<?php echo htmlspecialchars($course['slug']); ?>" class="d-block ratio ratio-16x9 bg-light">
                        <?php if ($course['featured_image']): ?>
                            <img src="<?php echo htmlspecialchars($course['featured_image']); ?>" class="object-fit-cover w-100 h-100 transition-transform hover-scale">
                        <?php else: ?>
                            <div class="d-flex align-items-center justify-content-center text-muted"><i class="bi bi-book fs-1"></i></div>
                        <?php endif; ?>
                    </a>
                    <div class="card-body p-4 d-flex flex-column">
                        <span class="badge bg-primary bg-opacity-10 text-primary mb-2 align-self-start rounded-pill"><?php echo htmlspecialchars($course['category_name'] ?? 'General'); ?></span>
                        <h5 class="fw-bold mb-2">
                            <a href="/post.php?slug=<?php echo htmlspecialchars($course['slug']); ?>" class="text-dark text-decoration-none hover-primary"><?php echo htmlspecialchars($course['title']); ?></a>
                        </h5>
                        <p class="text-muted small mb-4 flex-grow-1"><?php echo htmlspecialchars($course['excerpt'] ?? substr(strip_tags($course['content']), 0, 100) . '...'); ?></p>
                        <div class="d-flex justify-content-between align-items-center border-top pt-3 mt-auto">
                            <div class="text-muted small"><i class="bi bi-eye me-1"></i><?php echo (int)$course['views_count']; ?> Views</div>
                            <a href="/post.php?slug=<?php echo htmlspecialchars($course['slug']); ?>" class="btn btn-primary btn-sm rounded-pill px-3">View Course</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Categories -->
<section class="bg-light py-5 mb-5 border-top border-bottom">
    <div class="container py-4">
        <div class="text-center mb-5">
            <h2 class="fw-bold text-dark mb-2">Browse by Category</h2>
            <p class="text-muted">Find exactly what you need to level up.</p>
        </div>
        <div class="row row-cols-2 row-cols-md-4 g-4">
            <?php foreach ($product_categories as $cat): ?>
                <div class="col">
                    <a href="/digital-products.php?category=<?php echo $cat['id']; ?>" class="card h-100 border-0 shadow-sm rounded-4 text-center text-decoration-none cat-card p-4">
                        <h5 class="fw-bold text-dark mb-0"><?php echo htmlspecialchars($cat['name']); ?></h5>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Digital Products -->
<section class="container mb-5 pb-5">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">Featured Digital Products</h2>
            <p class="text-muted mb-0">Premium templates, eBooks, and tools.</p>
        </div>
        <a href="/digital-products.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">Shop All Products</a>
    </div>

    <div class="row g-4">
        <?php foreach ($featured_products as $p): ?>
            <div class="col-md-3">
                <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden product-card position-relative">
                    <?php if ($p['sale_price'] && $p['sale_price'] < $p['price']): ?>
                        <div class="position-absolute top-0 end-0 m-2 z-1">
                            <span class="badge bg-danger rounded-pill px-2 py-1 small">Sale</span>
                        </div>
                    <?php endif; ?>
                    <a href="/digital-product.php?slug=<?php echo htmlspecialchars($p['slug']); ?>" class="d-block bg-light" style="aspect-ratio: 4/3;">
                        <?php if ($p['featured_image']): ?>
                            <img src="<?php echo htmlspecialchars($p['featured_image']); ?>" class="w-100 h-100 object-fit-cover transition-transform hover-scale">
                        <?php else: ?>
                            <div class="w-100 h-100 d-flex align-items-center justify-content-center text-muted"><i class="bi bi-image fs-1"></i></div>
                        <?php endif; ?>
                    </a>
                    <div class="card-body p-3 d-flex flex-column">
                        <div class="text-xs text-primary fw-semibold mb-1 text-uppercase tracking-wider" style="font-size:0.7rem;"><?php echo htmlspecialchars($p['category_name'] ?? 'General'); ?></div>
                        <h6 class="fw-bold mb-2">
                            <a href="/digital-product.php?slug=<?php echo htmlspecialchars($p['slug']); ?>" class="text-dark text-decoration-none hover-primary"><?php echo htmlspecialchars($p['title']); ?></a>
                        </h6>
                        <div class="mt-auto d-flex align-items-center justify-content-between pt-2">
                            <div class="fw-bold text-dark">
                                <?php if ($p['sale_price'] && $p['sale_price'] < $p['price']): ?>
                                    $<?php echo htmlspecialchars($p['sale_price']); ?>
                                    <small class="text-muted text-decoration-line-through fw-normal ms-1">$<?php echo htmlspecialchars($p['price']); ?></small>
                                <?php else: ?>
                                    $<?php echo htmlspecialchars($p['price']); ?>
                                <?php endif; ?>
                            </div>
                            <a href="/digital-product.php?slug=<?php echo htmlspecialchars($p['slug']); ?>" class="btn btn-outline-primary btn-sm rounded-pill px-2 py-0" style="font-size:0.8rem;">View</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- How It Works -->
<section class="container mb-5 pb-5">
    <div class="text-center mb-5">
        <h2 class="fw-bold text-dark mb-2">How It Works</h2>
        <p class="text-muted">Start learning and building in 4 simple steps.</p>
    </div>
    <div class="row text-center position-relative g-4">
        <div class="col-md-3">
            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3 shadow" style="width:60px; height:60px; font-size:1.5rem fw-bold;">1</div>
            <h5 class="fw-bold">Choose Resource</h5>
            <p class="text-muted small">Find the perfect course or digital product.</p>
        </div>
        <div class="col-md-3">
            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3 shadow" style="width:60px; height:60px; font-size:1.5rem fw-bold;">2</div>
            <h5 class="fw-bold">Make Payment</h5>
            <p class="text-muted small">Securely complete your purchase online.</p>
        </div>
        <div class="col-md-3">
            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3 shadow" style="width:60px; height:60px; font-size:1.5rem fw-bold;">3</div>
            <h5 class="fw-bold">Get Access</h5>
            <p class="text-muted small">Instantly receive your secure download link.</p>
        </div>
        <div class="col-md-3">
            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3 shadow" style="width:60px; height:60px; font-size:1.5rem fw-bold;">4</div>
            <h5 class="fw-bold">Learn & Build</h5>
            <p class="text-muted small">Use the resources to grow your skills.</p>
        </div>
    </div>
</section>

<!-- Newsletter / CTA -->
<section class="bg-primary text-white py-5 rounded-4 shadow-lg mb-5 container text-center position-relative overflow-hidden">
    <div class="position-relative z-1 py-4">
        <h2 class="fw-bold mb-3">Start Learning & Building Today</h2>
        <p class="lead text-white-50 mb-4 mx-auto" style="max-width: 600px;">Join thousands of students and professionals scaling their success with CoursesBD.</p>
        <div class="d-flex justify-content-center gap-3">
            <a href="/index.php" class="btn btn-light btn-lg rounded-pill fw-bold text-primary px-4 shadow-sm">Explore Courses</a>
            <a href="/digital-products.php" class="btn btn-outline-light btn-lg rounded-pill fw-bold px-4">Shop Digital Products</a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
