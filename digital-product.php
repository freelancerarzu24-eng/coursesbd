<?php
/**
 * Frontend: Single Digital Product Page
 */

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Security.php';
require_once __DIR__ . '/classes/Auth.php';

$db = \Classes\Database::getInstance();

$slug = $_GET['slug'] ?? '';
if (!$slug) {
    header("Location: /digital-products.php");
    die();
}

$stmt = $db->prepare("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN product_categories c ON p.category_id = c.id WHERE p.slug = ? AND p.status = 'published'");
$stmt->execute([$slug]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    header("HTTP/1.0 404 Not Found");
    echo "Product not found.";
    die();
}

// Fetch Reviews
// Handle Review Submission
$review_msg = '';
$user = Auth::getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isset($_POST['csrf_token']) || !Security::validateCsrf($_POST['csrf_token'])) {
        die("CSRF token validation failed.");
    }

    if (!$user) {
        $review_msg = '<div class="alert alert-danger">You must be logged in to review.</div>';
    } else {
        // Check if user has purchased the product
        $stmtCheck = $db->prepare("
            SELECT o.id FROM orders o
            JOIN order_items oi ON o.id = oi.order_id
            WHERE o.user_id = ? AND oi.product_id = ? AND o.payment_status = 'paid' LIMIT 1
        ");
        $stmtCheck->execute([$user['id'], $product['id']]);
        if (!$stmtCheck->fetch()) {
            $review_msg = '<div class="alert alert-danger">You must purchase this product before reviewing.</div>';
        } else {
            $rating = (int)($_POST['rating'] ?? 5);
            $review_text = Security::sanitize($_POST['review'] ?? '');

            $stmtInsert = $db->prepare("INSERT INTO product_reviews (product_id, user_id, rating, review, status) VALUES (?, ?, ?, ?, 'pending')");
            if ($stmtInsert->execute([$product['id'], $user['id'], $rating, $review_text])) {
                $review_msg = '<div class="alert alert-success">Thank you! Your review has been submitted and is pending approval.</div>';
            } else {
                $review_msg = '<div class="alert alert-danger">An error occurred while submitting your review.</div>';
            }
        }
    }
}

$stmtReviews = $db->prepare("SELECT r.*, u.username FROM product_reviews r JOIN users u ON r.user_id = u.id WHERE r.product_id = ? AND r.status = 'approved' ORDER BY r.created_at DESC");
$stmtReviews->execute([$product['id']]);
$reviews = $stmtReviews->fetchAll(PDO::FETCH_ASSOC);
$avg_rating = $reviews ? array_sum(array_column($reviews, 'rating')) / count($reviews) : 0;

include __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="/assets/css/digital-products.css">

<div class="container py-5">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/index.php" class="text-decoration-none text-muted">Home</a></li>
            <li class="breadcrumb-item"><a href="/digital-products.php" class="text-decoration-none text-muted">Digital Products</a></li>
            <?php if($product['category_name']): ?>
                <li class="breadcrumb-item"><a href="/digital-products.php?category=<?php echo $product['category_id']; ?>" class="text-decoration-none text-muted"><?php echo htmlspecialchars($product['category_name']); ?></a></li>
            <?php endif; ?>
            <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($product['title']); ?></li>
        </ol>
    </nav>

    <div class="row g-5 mb-5">
        <!-- Product Image Gallery -->
        <div class="col-lg-7">
            <div class="bg-white rounded-4 shadow-sm border p-2 position-relative overflow-hidden mb-4">
                <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                    <div class="position-absolute top-0 start-0 m-3 z-1">
                        <span class="badge bg-danger rounded-pill px-3 py-2 fs-6">Sale</span>
                    </div>
                <?php endif; ?>
                <div class="ratio ratio-4x3 bg-light rounded-3 overflow-hidden">
                    <?php if ($product['featured_image']): ?>
                        <img src="<?php echo htmlspecialchars($product['featured_image']); ?>" class="object-fit-cover w-100 h-100" alt="<?php echo htmlspecialchars($product['title']); ?>">
                    <?php else: ?>
                        <div class="d-flex align-items-center justify-content-center text-muted">
                            <i class="bi bi-image fs-1"></i>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Product Details & Buy Action -->
        <div class="col-lg-5">
            <h1 class="fw-bold mb-3"><?php echo htmlspecialchars($product['title']); ?></h1>

            <div class="d-flex align-items-center gap-3 mb-4">
                <div class="text-warning">
                    <?php
                        $stars = round($avg_rating);
                        for($i=1; $i<=5; $i++) echo $i <= $stars ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>';
                    ?>
                </div>
                <span class="text-muted small">(<?php echo count($reviews); ?> reviews)</span>
                <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill"><?php echo htmlspecialchars($product['category_name'] ?? 'General'); ?></span>
            </div>

            <div class="mb-4">
                <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                    <span class="fs-1 fw-bold text-dark">$<?php echo htmlspecialchars($product['sale_price']); ?></span>
                    <span class="fs-4 text-muted text-decoration-line-through ms-2">$<?php echo htmlspecialchars($product['price']); ?></span>
                    <?php
                        $discount = round((($product['price'] - $product['sale_price']) / $product['price']) * 100);
                        echo "<span class='badge bg-success ms-2'>{$discount}% OFF</span>";
                    ?>
                <?php else: ?>
                    <span class="fs-1 fw-bold text-dark">$<?php echo htmlspecialchars($product['price']); ?></span>
                <?php endif; ?>
            </div>

            <p class="text-muted lead mb-4"><?php echo htmlspecialchars($product['short_description']); ?></p>

            <div class="card bg-light border-0 rounded-4 mb-4">
                <div class="card-body p-4">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-3 d-flex align-items-center"><i class="bi bi-check-circle-fill text-success me-3 fs-5"></i>Instant Digital Access</li>
                        <li class="mb-3 d-flex align-items-center"><i class="bi bi-check-circle-fill text-success me-3 fs-5"></i>Secure Online Payment</li>
                        <li class="d-flex align-items-center"><i class="bi bi-check-circle-fill text-success me-3 fs-5"></i>Lifetime Updates Included</li>
                    </ul>
                </div>
            </div>

            <a href="/checkout.php?product_id=<?php echo $product['id']; ?>" class="btn btn-primary btn-lg w-100 py-3 rounded-pill fw-bold shadow-sm d-flex justify-content-center align-items-center gap-2">
                <i class="bi bi-cart-fill"></i> Buy Now
            </a>
        </div>
    </div>

    <!-- Details Tabs -->
    <div class="row">
        <div class="col-lg-8">
            <ul class="nav nav-tabs mb-4 border-bottom-0 gap-2" id="productTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active rounded-pill bg-light border-0 fw-semibold text-dark px-4 py-2" data-bs-toggle="tab" data-bs-target="#desc" type="button">Description</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link rounded-pill bg-light border-0 fw-semibold text-dark px-4 py-2" data-bs-toggle="tab" data-bs-target="#reviews" type="button">Reviews (<?php echo count($reviews); ?>)</button>
                </li>
            </ul>

            <div class="tab-content" id="productTabsContent">
                <div class="tab-pane fade show active bg-white p-4 p-md-5 rounded-4 shadow-sm border" id="desc">
                    <div class="prose max-w-none">
                        <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                    </div>
                </div>
                <div class="tab-pane fade bg-white p-4 p-md-5 rounded-4 shadow-sm border" id="reviews">

                    <?php echo $review_msg; ?>

                    <?php if ($user): ?>
                        <div class="mb-5 border-bottom pb-4">
                            <h5 class="fw-bold mb-3">Write a Review</h5>
                            <form action="" method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo Security::generateToken(); ?>">
                                <input type="hidden" name="submit_review" value="1">
                                <div class="mb-3">
                                    <label class="form-label">Rating</label>
                                    <select name="rating" class="form-select" style="max-width: 200px;">
                                        <option value="5">★★★★★ (5/5)</option>
                                        <option value="4">★★★★☆ (4/5)</option>
                                        <option value="3">★★★☆☆ (3/5)</option>
                                        <option value="2">★★☆☆☆ (2/5)</option>
                                        <option value="1">★☆☆☆☆ (1/5)</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Your Review</label>
                                    <textarea name="review" class="form-control" rows="3" required></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary rounded-pill px-4">Submit Review</button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <?php if (empty($reviews)): ?>
                        <p class="text-muted text-center py-5">No reviews yet. Be the first to review this product!</p>
                    <?php else: ?>
                        <?php foreach ($reviews as $r): ?>
                            <div class="border-bottom pb-4 mb-4 last:border-0 last:pb-0 last:mb-0">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($r['username']); ?></h6>
                                        <div class="text-warning small">
                                            <?php for($i=1; $i<=5; $i++) echo $i <= $r['rating'] ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>'; ?>
                                        </div>
                                    </div>
                                    <small class="text-muted"><?php echo date('M j, Y', strtotime($r['created_at'])); ?></small>
                                </div>
                                <p class="text-muted mb-0"><?php echo nl2br(htmlspecialchars($r['review'])); ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
