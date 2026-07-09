<?php
/**
 * Post & Suggestion detail view with comments forum discussions
 */

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Security.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/Post.php';
require_once __DIR__ . '/classes/ExtraServices.php';

use Classes\Post;
use Classes\CommentService;
use Classes\Security;

$slug = $_GET['slug'] ?? '';
$post = Post::getBySlug($slug);

if (!$post) {
    header("Location: /index.php");
    exit;
}

Post::incrementViews($post['id']);

$success_comment = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_text'])) {
    $comment_text = trim($_POST['comment_text'] ?? '');
    $user_id = $_SESSION['user_id'] ?? null;
    if ($user_id && !empty($comment_text)) {
        CommentService::create([
            'post_id' => $post['id'],
            'user_id' => $user_id,
            'comment_text' => $comment_text
        ]);
        $success_comment = true;
    }
}

$comments = CommentService::getPostComments($post['id']);

include __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="row">
        <main class="col-lg-8 mx-auto">
            <article class="card glass-card p-4 p-md-5 mb-5 shadow-sm border border-opacity-50">
                <span class="badge bg-primary bg-opacity-10 text-primary mb-3 align-self-start fs-6"><?php echo htmlspecialchars($post['category_name'] ?? 'General'); ?></span>
                <h1 class="display-5 fw-bold text-dark mb-3"><?php echo htmlspecialchars($post['title']); ?></h1>

                <div class="d-flex align-items-center gap-3 mb-4 text-muted small pb-3 border-bottom">
                    <div><i class="bi bi-person me-1"></i><?php echo htmlspecialchars($post['author_name'] ?? 'Instructor'); ?></div>
                    <div><i class="bi bi-clock me-1"></i><?php echo (int)$post['reading_time']; ?> Min Read</div>
                    <div><i class="bi bi-eye me-1"></i><?php echo (int)$post['views_count']; ?> Reads</div>
                </div>

                <div class="post-text-content mb-4 lh-lg">
                    <?php echo nl2br(htmlspecialchars($post['content'])); ?>
                </div>

                <?php if (!empty($post['pdf_file'])): ?>
                    <div class="card bg-light p-3 border mb-4 rounded-3 text-center">
                        <i class="bi bi-file-earmark-pdf fs-1 text-danger mb-2"></i>
                        <h6 class="fw-bold">Downloadable suggestion sheet PDF is attached.</h6>
                        <a href="/<?php echo htmlspecialchars($post['pdf_file']); ?>" class="btn btn-danger btn-sm px-4 mt-2" download>Download PDF File</a>
                    </div>
                <?php endif; ?>
            </article>

            <!-- Nested Comment System View -->
            <section class="card glass-card p-4 mb-5 shadow-sm">
                <h4 class="fw-bold text-primary mb-4"><i class="bi bi-chat-text-fill me-2 text-primary"></i>Participant Comments (<?php echo count($comments); ?>)</h4>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <form method="POST" class="mb-4">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Leave an educational discussion comment</label>
                            <textarea name="comment_text" class="form-control" rows="3" placeholder="Contribute to debate, ask inquiries, or solve notes..." required></textarea>
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary">Publish Discussion Comment</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info p-2 small"><i class="bi bi-lock-fill me-2"></i>You must be logged in to participate in discussion threads. <a href="/auth.php?action=login" class="alert-link text-decoration-none">Sign In</a></div>
                <?php endif; ?>

                <div class="list-group list-group-flush">
                    <?php if (empty($comments)): ?>
                        <p class="small text-muted mb-0">No active discussion has occurred. Be the first to start.</p>
                    <?php else: ?>
                        <?php foreach ($comments as $com): ?>
                            <div class="list-group-item bg-transparent px-0 py-3">
                                <div class="d-flex gap-2 align-items-center mb-1">
                                    <div class="fw-bold small text-primary"><?php echo htmlspecialchars($com['username']); ?></div>
                                    <span class="text-muted small fs-7"><?php echo date('M d, Y h:i A', strtotime($com['created_at'])); ?></span>
                                </div>
                                <p class="small text-dark mb-0"><?php echo htmlspecialchars($com['comment_text']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
