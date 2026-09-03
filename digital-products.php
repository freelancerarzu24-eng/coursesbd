<?php
/**
 * Frontend: Digital Product Marketplace
 */

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Security.php';
require_once __DIR__ . '/classes/Auth.php';

$db = \Classes\Database::getInstance();

$search = $_GET['q'] ?? '';
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : '';
$sort = $_GET['sort'] ?? 'newest';

$query = "SELECT p.*, c.name AS category_name FROM products p LEFT JOIN product_categories c ON p.category_id = c.id WHERE p.status = 'published'";
$params = [];

if ($search) {
    $query .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category_id) {
    $query .= " AND p.category_id = ?";
    $params[] = $category_id;
}

if ($sort === 'popular') {
    $query .= " ORDER BY p.featured DESC, p.id DESC";
} elseif ($sort === 'price_asc') {
    $query .= " ORDER BY p.price ASC";
} elseif ($sort === 'price_desc') {
    $query .= " ORDER BY p.price DESC";
} else {
    $query .= " ORDER BY p.id DESC"; // newest
}

$stmt = $db->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$categories = $db->query("SELECT * FROM product_categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="/assets/css/digital-products.css">

<div class="container py-5">
    <div class="row mb-5 align-items-center">
        <div class="col-md-6">
            <h1 class="fw-bold text-primary mb-2">Digital Products</h1>
            <p class="text-muted lead">Premium resources, templates, and courses to build your online success.</p>
        </div>
        <div class="col-md-6 text-md-end">
            <form action="" method="GET" class="d-inline-block">
                <div class="input-group">
                    <input type="text" name="q" class="form-control glass-input" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
                </div>
            </form>
        </div>
    </div>

    <div class="row">
        <!-- Sidebar Filters -->
        <aside class="col-lg-3 mb-4">
            <div class="card glass-card shadow-sm border-0 mb-4 p-4">
                <h5 class="fw-bold text-dark mb-4">Filter by Category</h5>
                <ul class="list-unstyled mb-0">
                    <li class="mb-2">
                        <a href="/digital-products.php" class="text-decoration-none <?php echo !$category_id ? 'fw-bold text-primary' : 'text-muted'; ?>">All Products</a>
                    </li>
                    <?php foreach ($categories as $cat): ?>
                        <li class="mb-2">
                            <a href="?category=<?php echo $cat['id']; ?>" class="text-decoration-none <?php echo $category_id == $cat['id'] ? 'fw-bold text-primary' : 'text-muted hover-primary'; ?>">
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="card glass-card shadow-sm border-0 p-4">
                <h5 class="fw-bold text-dark mb-4">Sort By</h5>
                <form action="" method="GET" id="sortForm">
                    <?php if ($search): ?><input type="hidden" name="q" value="<?php echo htmlspecialchars($search); ?>"><?php endif; ?>
                    <?php if ($category_id): ?><input type="hidden" name="category" value="<?php echo $category_id; ?>"><?php endif; ?>
                    <select name="sort" class="form-select glass-input" onchange="document.getElementById('sortForm').submit();">
                        <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                        <option value="popular" <?php echo $sort === 'popular' ? 'selected' : ''; ?>>Popular</option>
                        <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
                    </select>
                </form>
            </div>
        </aside>

        <!-- Product Grid -->
        <main class="col-lg-9">
            <?php if (empty($products)): ?>
                <div class="text-center p-5 bg-white rounded-4 glass-card shadow-sm border">
                    <i class="bi bi-inbox fs-1 text-muted mb-3 d-block"></i>
                    <h4 class="fw-bold">No products found</h4>
                    <p class="text-muted">Try adjusting your search or filters.</p>
                </div>
            <?php else: ?>
                <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
                    <?php foreach ($products as $p): ?>
                        <div class="col">
                            <div class="card h-100 product-card shadow-sm border-0 rounded-4 overflow-hidden position-relative">
                                <?php if ($p['sale_price'] && $p['sale_price'] < $p['price']): ?>
                                    <div class="position-absolute top-0 end-0 m-3 z-1">
                                        <span class="badge bg-danger rounded-pill px-3 py-2">Sale</span>
                                    </div>
                                <?php endif; ?>

                                <a href="/digital-product.php?slug=<?php echo htmlspecialchars($p['slug']); ?>" class="d-block overflow-hidden bg-light" style="aspect-ratio: 4/3;">
                                    <?php if ($p['featured_image']): ?>
                                        <img src="<?php echo htmlspecialchars($p['featured_image']); ?>" class="w-100 h-100 object-fit-cover transition-transform hover-scale">
                                    <?php else: ?>
                                        <div class="w-100 h-100 d-flex align-items-center justify-content-center text-muted">
                                            <i class="bi bi-image fs-1"></i>
                                        </div>
                                    <?php endif; ?>
                                </a>

                                <div class="card-body p-4 d-flex flex-column">
                                    <div class="text-xs text-primary fw-semibold mb-2 text-uppercase tracking-wider">
                                        <?php echo htmlspecialchars($p['category_name'] ?? 'Uncategorized'); ?>
                                    </div>
                                    <h5 class="card-title fw-bold mb-3">
                                        <a href="/digital-product.php?slug=<?php echo htmlspecialchars($p['slug']); ?>" class="text-dark text-decoration-none hover-primary">
                                            <?php echo htmlspecialchars($p['title']); ?>
                                        </a>
                                    </h5>

                                    <div class="mt-auto pt-3 border-top d-flex align-items-center justify-content-between">
                                        <div class="price-wrap">
                                            <?php if ($p['sale_price'] && $p['sale_price'] < $p['price']): ?>
                                                <span class="fs-5 fw-bold text-dark">$<?php echo htmlspecialchars($p['sale_price']); ?></span>
                                                <small class="text-muted text-decoration-line-through ms-2">$<?php echo htmlspecialchars($p['price']); ?></small>
                                            <?php else: ?>
                                                <span class="fs-5 fw-bold text-dark">$<?php echo htmlspecialchars($p['price']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <a href="/digital-product.php?slug=<?php echo htmlspecialchars($p['slug']); ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">View Details</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
