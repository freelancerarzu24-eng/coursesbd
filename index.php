<?php
/**
 * Courses BD - Homepage
 */

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Security.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/Category.php';
require_once __DIR__ . '/classes/Post.php';

use Classes\Category;
use Classes\Post;

if (isset($_GET['newsletter']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (!empty($email)) {
        try {
            $db = \Classes\Database::getInstance();
            $stmt = $db->prepare("INSERT INTO subscribers (email) VALUES (?)");
            $stmt->execute([$email]);
        } catch (\Exception $e) {}
    }
    header("Location: index.php?subscribed=1");
    exit;
}

$categories = Category::getFeatured();
$featured_posts = Post::getLatest('post', 6);
$notices = Post::getLatest('notice', 5);
$routines = Post::getLatest('routine', 5);
$scholarships = Post::getLatest('scholarship', 5);
$circulars = Post::getLatest('circular', 5);

include __DIR__ . '/includes/header.php';
?>

<!-- Hero Slider Section -->
<section class="container mb-5">
    <div class="p-5 text-center bg-white rounded-4 glass-card shadow-sm border">
        <h1 class="display-4 fw-bold text-primary mb-3">Learn Smarter. Excel Faster.</h1>
        <p class="col-lg-8 mx-auto lead text-muted">Access Bangladesh's premium educational directory offering chapter-wise PDF booklets, question bank analysis, exam model tests, interactive MCQ quizzes, scholarship guides, and latest routines.</p>
        <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
            <a href="/quiz.php" class="btn btn-primary px-4 py-2 fw-semibold">Take Interactive Quiz</a>
            <a href="/pdfs.php" class="btn btn-outline-secondary px-4 py-2">Explore PDF Library</a>
        </div>
    </div>
</section>

<!-- Search system -->
<section class="container mb-5">
    <div class="card glass-card p-4 shadow-sm border border-opacity-50">
        <h5 class="fw-bold text-primary mb-3"><i class="bi bi-search me-2"></i>Live Dynamic AJAX Search</h5>
        <form action="/search.php" method="GET">
            <div class="input-group">
                <input type="text" name="q" id="searchBox" class="form-control" placeholder="Search routines, question banks, HSC suggestions..." required>
                <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i>Search</button>
            </div>
            <div id="searchSuggestions" class="list-group mt-2 position-absolute w-100 z-3 shadow-sm bg-white rounded d-none"></div>
        </form>
    </div>
</section>

<!-- Featured Categories -->
<section class="container mb-5">
    <h3 class="fw-bold mb-4 text-primary"><i class="bi bi-grid-fill me-2"></i>Featured Educational Categories</h3>
    <div class="row row-cols-1 row-cols-md-3 row-cols-lg-4 g-4">
        <?php foreach ($categories as $cat): ?>
            <div class="col">
                <div class="card glass-card h-100 p-3 text-center">
                    <div class="text-primary mb-3"><i class="<?php echo htmlspecialchars($cat['icon'] ?? 'bi bi-folder-fill'); ?> fs-2"></i></div>
                    <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($cat['name']); ?></h5>
                    <p class="small text-muted mb-3"><?php echo htmlspecialchars($cat['description'] ?? 'Study notes & prep items'); ?></p>
                    <a href="/category.php?slug=<?php echo htmlspecialchars($cat['slug']); ?>" class="btn btn-sm btn-outline-primary mt-auto">Browse Catalog</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Main Feed layout -->
<div class="container">
    <div class="row">
        <!-- Main blog column -->
        <main class="col-lg-8">
            <h3 class="fw-bold mb-4 text-primary"><i class="bi bi-bookmark-star-fill me-2"></i>Latest Suggestion Booklets</h3>
            <div class="row g-4 mb-5">
                <?php if (empty($featured_posts)): ?>
                    <div class="col">
                        <div class="card glass-card p-4 text-center">
                            <i class="bi bi-info-circle fs-2 text-muted mb-2"></i>
                            <p class="mb-0 text-muted">No premium booklets published yet.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($featured_posts as $post): ?>
                        <div class="col-md-6">
                            <div class="card glass-card h-100">
                                <div class="card-body d-flex flex-column">
                                    <span class="badge bg-primary bg-opacity-10 text-primary mb-2 align-self-start"><?php echo htmlspecialchars($post['category_name'] ?? 'General'); ?></span>
                                    <h5 class="card-title fw-bold"><a href="/post.php?slug=<?php echo htmlspecialchars($post['slug']); ?>" class="text-decoration-none text-dark"><?php echo htmlspecialchars($post['title']); ?></a></h5>
                                    <p class="small text-muted mb-4"><?php echo htmlspecialchars($post['excerpt'] ?? 'Click to open details and print notes'); ?></p>
                                    <div class="mt-auto d-flex justify-content-between align-items-center small">
                                        <span class="text-muted"><i class="bi bi-eye me-1"></i><?php echo (int)$post['views_count']; ?> Views</span>
                                        <span class="text-muted"><i class="bi bi-clock me-1"></i><?php echo (int)$post['reading_time']; ?> min</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>

        <!-- Sidebar column: Routines, Admissions, etc. -->
        <aside class="col-lg-4">
            <!-- Notice Board -->
            <div class="card glass-card p-4 mb-4 shadow-sm">
                <h5 class="fw-bold text-primary mb-3"><i class="bi bi-bell-fill me-2 text-warning"></i>Routines & Exam Board</h5>
                <ul class="list-group list-group-flush bg-transparent">
                    <?php if (empty($routines)): ?>
                        <li class="list-group-item bg-transparent text-muted small px-0">No exam routine details.</li>
                    <?php else: ?>
                        <?php foreach ($routines as $rt): ?>
                            <li class="list-group-item bg-transparent px-0">
                                <a href="/post.php?slug=<?php echo htmlspecialchars($rt['slug']); ?>" class="text-decoration-none text-dark small fw-semibold d-block"><?php echo htmlspecialchars($rt['title']); ?></a>
                                <span class="small text-muted"><i class="bi bi-calendar-event me-1"></i><?php echo date('M d, Y', strtotime($rt['created_at'])); ?></span>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Job Circulars -->
            <div class="card glass-card p-4 mb-4 shadow-sm">
                <h5 class="fw-bold text-primary mb-3"><i class="bi bi-briefcase-fill me-2 text-info"></i>Job Circulars</h5>
                <ul class="list-group list-group-flush bg-transparent">
                    <?php if (empty($circulars)): ?>
                        <li class="list-group-item bg-transparent text-muted small px-0">No job circulars.</li>
                    <?php else: ?>
                        <?php foreach ($circulars as $circ): ?>
                            <li class="list-group-item bg-transparent px-0">
                                <a href="/post.php?slug=<?php echo htmlspecialchars($circ['slug']); ?>" class="text-decoration-none text-dark small fw-semibold d-block"><?php echo htmlspecialchars($circ['title']); ?></a>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Scholarship and Bursaries -->
            <div class="card glass-card p-4 mb-4 shadow-sm">
                <h5 class="fw-bold text-primary mb-3"><i class="bi bi-award-fill me-2 text-success"></i>Scholarship News</h5>
                <ul class="list-group list-group-flush bg-transparent">
                    <?php if (empty($scholarships)): ?>
                        <li class="list-group-item bg-transparent text-muted small px-0">No scholarship posts yet.</li>
                    <?php else: ?>
                        <?php foreach ($scholarships as $sch): ?>
                            <li class="list-group-item bg-transparent px-0">
                                <a href="/post.php?slug=<?php echo htmlspecialchars($sch['slug']); ?>" class="text-decoration-none text-dark small fw-semibold d-block"><?php echo htmlspecialchars($sch['title']); ?></a>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </aside>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const searchBox = document.getElementById("searchBox");
    const suggestions = document.getElementById("searchSuggestions");

    if (searchBox) {
        searchBox.addEventListener("input", () => {
            const val = searchBox.value.trim();
            if (val.length < 2) {
                suggestions.classList.add("d-none");
                return;
            }
            fetch(`/api/search_suggest.php?q=${encodeURIComponent(val)}`)
                .then(r => r.json())
                .then(data => {
                    suggestions.innerHTML = "";
                    if (data.length > 0) {
                        suggestions.classList.remove("d-none");
                        data.forEach(item => {
                            const btn = document.createElement("a");
                            btn.href = `/post.php?slug=${item.slug}`;
                            btn.className = "list-group-item list-group-item-action small";
                            btn.textContent = item.title;
                            suggestions.appendChild(btn);
                        });
                    } else {
                        suggestions.classList.add("d-none");
                    }
                });
        });
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
