<?php
/**
 * Admin Panel - Manage PDFs
 */

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/SecurityHelper.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Category.php';
require_once __DIR__ . '/../classes/PDFQuiz.php';

use Classes\Auth;
use Classes\Category;
use Classes\PDFService;
use Classes\Security;
use Classes\SecurityHelper;

Auth::requireRole(['admin', 'editor', 'teacher']);
SecurityHelper::checkAdminCsrf();

$user = Auth::getCurrentUser();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $is_premium = isset($_POST['is_premium']) ? 1 : 0;
    $category_id = $_POST['category_id'] ?? null;

    $pdf_file_path = 'uploads/pdf/mock_syllabus_2026.pdf';

    if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
        $name = basename($_FILES['pdf_file']['name']);
        $ext = pathinfo($name, PATHINFO_EXTENSION);
        if (strtolower($ext) === 'pdf') {
            // Secure random name validation
            $filename = bin2hex(random_bytes(16));
            $dest = dirname(__DIR__) . '/uploads/pdf/' . $filename . '.pdf';
            if (move_uploaded_file($_FILES['pdf_file']['tmp_name'], $dest)) {
                $pdf_file_path = 'uploads/pdf/' . $filename . '.pdf';
            }
        } else {
            $error = 'Invalid file format. Only PDF files are permitted.';
        }
    }

    if (empty($title) || empty($slug)) {
        $error = 'PDF Title and Slug are required.';
    } elseif (empty($error)) {
        try {
            $created = PDFService::create([
                'title' => $title,
                'slug' => $slug,
                'file_path' => $pdf_file_path,
                'category_id' => $category_id ?: null,
                'is_premium' => $is_premium
            ]);
            if ($created) {
                $success = 'PDF document cataloged successfully!';
            } else {
                $error = 'Failed to catalog PDF. Check for duplicate slugs.';
            }
        } catch (\Exception $e) {
            $error = 'Error occurred: ' . $e->getMessage();
        }
    }
}

$pdfs = PDFService::getAll();
$categories = Category::getAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage PDF Library - Courses BD</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <main class="col-md-9 col-lg-10 px-md-4 py-4">
            <h1 class="h3 fw-bold mb-3">Manage PDF Ebook Library</h1>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-5 mb-4">
                    <div class="card p-4 shadow-sm border-0">
                        <h5 class="fw-bold mb-3">Upload / Catalog PDF Document</h5>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?php echo Security::csrfToken(); ?>">
                            <div class="mb-3">
                                <label class="form-label">Document Title</label>
                                <input type="text" name="title" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Slug</label>
                                <input type="text" name="slug" class="form-control" placeholder="pdf-document-slug" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-select">
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3 form-check">
                                <input type="checkbox" name="is_premium" class="form-check-input" id="premiumPdfCheck">
                                <label class="form-check-label" for="premiumPdfCheck">Premium PDF (Requires Student Account Login)</label>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Upload PDF File (Optional, fallback provided)</label>
                                <input type="file" name="pdf_file" class="form-control" accept="application/pdf">
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Catalog PDF</button>
                        </form>
                    </div>
                </div>

                <div class="col-md-7">
                    <div class="card p-4 shadow-sm border-0">
                        <h5 class="fw-bold mb-3">Library Catalog Items</h5>
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Category</th>
                                    <th>Access Status</th>
                                    <th>Downloads</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pdfs as $pdf): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($pdf['title']); ?></td>
                                        <td><?php echo htmlspecialchars($pdf['category_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo $pdf['is_premium'] ? '<span class="badge bg-warning">Premium</span>' : '<span class="badge bg-success">Free</span>'; ?></td>
                                        <td><code><?php echo (int)$pdf['downloads_count']; ?></code></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

</body>
</html>
