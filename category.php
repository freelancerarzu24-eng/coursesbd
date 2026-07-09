<?php
/**
 * Category Archive Lists
 */

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Security.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/Category.php';
require_once __DIR__ . '/classes/Post.php';

use Classes\Category;
use Classes\Post;

$slug = $_GET['slug'] ?? '';
$category = Category::getBySlug($slug);

if (!$category) {
    header("Location: /index.php");
    exit;
}

$posts = Post::getLatest('post', 50, $category['id']);

include __DIR__ . '/includes/header.php';
?>

<div class="container mb-5">
    <div class="p-4 p-md-5 bg-white rounded-4 shadow-sm border mb-4 glass-card">
        <h1 class="fw-bold text-primary mb-2"><i class="<?php echo htmlspecialchars($category['icon'] ?? 'bi bi-folder-fill'); ?> me-2"></i><?php echo htmlspecialchars($category['name']); ?></h1>
        <p class="text-muted lead mb-0"><?php echo htmlspecialchars($category['description'] ?? 'Browse educational booklets'); ?></p>
    </div>

    <div class="row g-4">
        <?php if (empty($posts)): ?>
            <div class="col">
                <div class="card p-5 text-center shadow-sm glass-card">
                    <i class="bi bi-folder2-open text-muted fs-1 mb-2"></i>
                    <p class="mb-0 text-muted">No premium booklets or routine attachments published under this category yet.</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($posts as $post): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card glass-card h-100">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title fw-bold"><a href="/post.php?slug=<?php echo htmlspecialchars($post['slug']); ?>" class="text-decoration-none text-dark"><?php echo htmlspecialchars($post['title']); ?></a></h5>
                            <p class="small text-muted mb-4"><?php echo htmlspecialchars($post['excerpt'] ?? 'View preparation materials, files, and updates'); ?></p>
                            <div class="mt-auto d-flex justify-content-between align-items-center small text-muted">
                                <span><i class="bi bi-clock me-1"></i><?php echo (int)$post['reading_time']; ?> min</span>
                                <span><i class="bi bi-eye me-1"></i><?php echo (int)$post['views_count']; ?> Views</span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
