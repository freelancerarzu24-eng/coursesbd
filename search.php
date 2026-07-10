<?php
/**
 * Search results and advanced filters - Courses BD
 */

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Security.php';
require_once __DIR__ . '/classes/Post.php';

use Classes\Post;
use Classes\Database;

session_start();

$q = trim($_GET['q'] ?? '');
$category_filter = (int)($_GET['category'] ?? 0);
$type_filter = trim($_GET['type'] ?? '');

$results = [];

// Log search query
if (!empty($q)) {
    try {
        $db = Database::getInstance();
        $stmtLog = $db->prepare("INSERT INTO search_logs (query, user_id) VALUES (?, ?)");
        $stmtLog->execute([$q, $_SESSION['user_id'] ?? null]);
    } catch (\Exception $e) {}

    // Run custom search query
    $sql = "SELECT p.*, c.name AS category_name FROM posts p LEFT JOIN categories c ON p.category_id = c.id WHERE (p.title LIKE ? OR p.content LIKE ?)";
    $params = ["%{$q}%", "%{$q}%"];

    if ($category_filter > 0) {
        $sql .= " AND p.category_id = ?";
        $params[] = $category_filter;
    }
    if (!empty($type_filter)) {
        $sql .= " AND p.post_type = ?";
        $params[] = $type_filter;
    }

    $sql .= " ORDER BY p.created_at DESC";

    try {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll();
    } catch (\Exception $e) {
        $results = [];
    }
}

// Fetch all categories for filter options
try {
    $db = Database::getInstance();
    $categories = $db->query("SELECT id, name FROM categories ORDER BY sort_order ASC")->fetchAll();
    // Get popular searches
    $popular_searches = $db->query("SELECT query, COUNT(*) as qty FROM search_logs GROUP BY query ORDER BY qty DESC LIMIT 5")->fetchAll();
} catch (\Exception $e) {
    $categories = [];
    $popular_searches = [];
}

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row">
        <!-- Sidebar filters -->
        <aside class="col-lg-3 mb-4">
            <div class="card glass-card p-4 shadow-sm border">
                <h5 class="fw-bold mb-3 text-primary"><i class="bi bi-funnel-fill me-1"></i>Advanced Filters</h5>
                <form action="search.php" method="GET">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Keywords</label>
                        <input type="text" name="q" class="form-control form-control-sm" value="<?php echo htmlspecialchars($q); ?>" placeholder="Search term...">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Category</label>
                        <select name="category" class="form-select form-select-sm">
                            <option value="0">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $category_filter === (int)$cat['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Content Type</label>
                        <select name="type" class="form-select form-select-sm">
                            <option value="">All Formats</option>
                            <option value="post" <?php echo $type_filter === 'post' ? 'selected' : ''; ?>>Suggestion Posts</option>
                            <option value="routine" <?php echo $type_filter === 'routine' ? 'selected' : ''; ?>>Exam Routines</option>
                            <option value="scholarship" <?php echo $type_filter === 'scholarship' ? 'selected' : ''; ?>>Scholarship guides</option>
                            <option value="circular" <?php echo $type_filter === 'circular' ? 'selected' : ''; ?>>Job Circulars</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold"><i class="bi bi-search me-1"></i>Apply Filters</button>
                </form>

                <?php if (!empty($popular_searches)): ?>
                    <hr class="my-4">
                    <h6 class="fw-bold text-muted small mb-2">Popular Searches</h6>
                    <div class="d-flex flex-wrap gap-1">
                        <?php foreach ($popular_searches as $ps): ?>
                            <a href="search.php?q=<?php echo urlencode($ps['query']); ?>" class="badge bg-light text-dark border text-decoration-none small"><?php echo htmlspecialchars($ps['query']); ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </aside>

        <!-- Search Results Column -->
        <main class="col-lg-9">
            <div class="card glass-card p-4 shadow-sm border mb-4">
                <h3 class="fw-bold text-primary mb-1"><i class="bi bi-search me-2"></i>Search Results</h3>
                <p class="text-muted small mb-0">
                    <?php if (!empty($q)): ?>
                        Found <?php echo count($results); ?> results for "<strong><?php echo htmlspecialchars($q); ?></strong>"
                    <?php else: ?>
                        Enter keywords or apply filters on the left to start searching.
                    <?php endif; ?>
                </p>
            </div>

            <div class="row g-4">
                <?php if (empty($results)): ?>
                    <div class="col-12">
                        <div class="card glass-card p-5 text-center border">
                            <i class="bi bi-search-heart fs-1 text-muted mb-3"></i>
                            <h5 class="fw-bold text-dark">No suggestion booklets found</h5>
                            <p class="text-muted small">Try different spelling or browse featured categories on the homepage.</p>
                            <a href="index.php" class="btn btn-outline-primary btn-sm mt-2">Back to Homepage</a>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($results as $post): ?>
                        <div class="col-md-6">
                            <div class="card glass-card h-100 border">
                                <div class="card-body d-flex flex-column">
                                    <span class="badge bg-primary bg-opacity-10 text-primary mb-2 align-self-start"><?php echo htmlspecialchars($post['category_name'] ?? 'General'); ?></span>
                                    <h5 class="fw-bold card-title"><a href="post.php?slug=<?php echo htmlspecialchars($post['slug']); ?>" class="text-decoration-none text-dark"><?php echo htmlspecialchars($post['title']); ?></a></h5>
                                    <p class="small text-muted mb-4"><?php echo htmlspecialchars($post['excerpt'] ?? 'Click to view full notes and download PDF files.'); ?></p>
                                    <div class="mt-auto d-flex justify-content-between align-items-center small text-muted">
                                        <span><i class="bi bi-eye me-1"></i><?php echo (int)$post['views_count']; ?> Views</span>
                                        <span><i class="bi bi-clock me-1"></i><?php echo (int)$post['reading_time']; ?> min</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
