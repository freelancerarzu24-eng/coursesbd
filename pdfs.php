<?php
/**
 * Frontend PDF Library Center
 */

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Security.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/PDFQuiz.php';

use Classes\Auth;
use Classes\PDFService;
use Classes\Database;

$current_user = Auth::getCurrentUser();
$pdfs = PDFService::getAll();

if (isset($_GET['download'])) {
    $pdfId = (int)$_GET['download'];
    try {
        $db = Database::getInstance();
        $stmt = $db->prepare("UPDATE pdf_library SET downloads_count = downloads_count + 1 WHERE id = ?");
        $stmt->execute([$pdfId]);

        $stmt = $db->prepare("SELECT file_path, is_premium FROM pdf_library WHERE id = ? LIMIT 1");
        $stmt->execute([$pdfId]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($doc) {
            if ($doc['is_premium'] && !$current_user) {
                header("Location: pdfs.php?error=premium_required");
                exit;
            }
            header("Location: /" . $doc['file_path']);
            exit;
        }
    } catch (\Exception $e) {}
}

include __DIR__ . '/includes/header.php';
?>

<div class="container mb-5">
    <div class="p-4 bg-white rounded-4 shadow-sm border mb-4 glass-card text-center">
        <h1 class="fw-bold text-primary mb-2"><i class="bi bi-file-earmark-pdf-fill me-2 text-danger"></i>Free & Premium Ebook PDF Library</h1>
        <p class="text-muted col-lg-8 mx-auto lead">Instantly preview or print official classroom syllabus booklets, test preparation catalogs, routines, and board suggestion PDF files compiled by top instructors.</p>
    </div>

    <?php if (isset($_GET['error']) && $_GET['error'] === 'premium_required'): ?>
        <div class="alert alert-warning mb-4"><i class="bi bi-shield-lock-fill me-2"></i><strong>Premium Access Required:</strong> You must create a Student or Teacher account and sign in to download premium syllabus booklets.</div>
    <?php endif; ?>

    <div class="row g-4">
        <?php if (empty($pdfs)): ?>
            <div class="col">
                <div class="card p-5 text-center shadow-sm glass-card">
                    <i class="bi bi-folder-x text-muted fs-1 mb-2"></i>
                    <p class="mb-0 text-muted">No syllabus PDF ebooks registered in the library. Upload some in the Admin Panel!</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($pdfs as $pdf): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card glass-card h-100 p-3">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <i class="bi bi-filetype-pdf text-danger fs-2"></i>
                            <?php if ($pdf['is_premium']): ?>
                                <span class="badge bg-warning text-dark"><i class="bi bi-star-fill me-1"></i>Premium</span>
                            <?php else: ?>
                                <span class="badge bg-success">Free</span>
                            <?php endif; ?>
                        </div>
                        <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($pdf['title']); ?></h5>
                        <div class="small text-muted mb-4"><?php echo htmlspecialchars($pdf['category_name'] ?? 'General Material'); ?></div>
                        <div class="mt-auto d-flex align-items-center justify-content-between">
                            <span class="small text-muted"><i class="bi bi-download me-1"></i><?php echo (int)$pdf['downloads_count']; ?> downloads</span>
                            <a href="/pdfs.php?download=<?php echo $pdf['id']; ?>" class="btn btn-sm btn-primary">Download PDF <i class="bi bi-download ms-1"></i></a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
