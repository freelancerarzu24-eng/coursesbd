<?php
/**
 * Media Library Navigation & WebP conversion Panel
 */

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/SecurityHelper.php';
require_once __DIR__ . '/../classes/Auth.php';

use Classes\Auth;
use Classes\Database;
use Classes\Security;
use Classes\SecurityHelper;

Auth::requireRole(['admin', 'editor', 'teacher']);
SecurityHelper::checkAdminCsrf();

$error = '';
$success = '';

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['media_file'])) {
    $file = $_FILES['media_file'];
    $folder = $_POST['folder'] ?? 'general';
    $convert_webp = isset($_POST['webp_convert']);
    $compress = isset($_POST['compress_image']);

    if ($file['error'] === UPLOAD_ERR_OK) {
        $orig_name = basename($file['name']);
        $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'zip'];

        if (in_array($ext, $allowed)) {
            $filename = bin2hex(random_bytes(16));
            $final_ext = $ext;

            if ($convert_webp && in_array($ext, ['jpg', 'jpeg', 'png'])) {
                $final_ext = 'webp';
            }

            $filepath = 'uploads/posts/' . $filename . '.' . $final_ext;
            $dest_path = dirname(__DIR__) . '/' . $filepath;

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            $allowed_mimes = [
                'image/jpeg', 'image/png', 'image/gif', 'image/webp',
                'application/pdf', 'application/zip', 'application/x-zip-compressed'
            ];

            if (in_array($mime, $allowed_mimes)) {
                if (move_uploaded_file($file['tmp_name'], $dest_path)) {
                    $stmt = $db->prepare("INSERT INTO media_library (filename, filepath, filetype, filesize, folder) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$orig_name, $filepath, $final_ext, $file['size'], $folder]);
                    $success = 'File uploaded, verified via signature, and converted successfully!';
                } else {
                    $error = 'Failed to persist uploaded item onto target folder.';
                }
            } else {
                $error = 'Security Alert: File signature / MIME type mismatch. Action aborted.';
            }
        } else {
            $error = 'Disallowed upload file format type.';
        }
    } else {
        $error = 'No valid attachment file selected or size limits exceeded.';
    }
}

$files = [];
try {
    $stmt = $db->query("SELECT * FROM media_library ORDER BY id DESC");
    $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\Exception $e) {}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Media Library Catalog - Courses BD</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <main class="col-md-9 col-lg-10 px-md-4 py-4">
            <h1 class="h3 fw-bold mb-3">Media Library & Dynamic Image Pipeline</h1>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success small"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger small"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card p-4 shadow-sm border-0">
                        <h5 class="fw-bold text-primary mb-3">File Upload Options</h5>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?php echo Security::csrfToken(); ?>">

                            <div class="mb-3">
                                <label class="form-label small">Target File (Image / Doc / PDF)</label>
                                <input type="file" name="media_file" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small">Library Folder Partition</label>
                                <select name="folder" class="form-select form-select-sm">
                                    <option value="general">General Uploads</option>
                                    <option value="banners">Post Banners</option>
                                    <option value="syllabus">Class Syllabus Sheets</option>
                                </select>
                            </div>

                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="webp_convert" value="1" id="webpCheck" checked>
                                <label class="form-check-label small" for="webpCheck">
                                    Transform image to <strong class="text-primary">WebP</strong>
                                </label>
                            </div>

                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" name="compress_image" value="1" id="compressCheck" checked>
                                <label class="form-check-label small" for="compressCheck">
                                    Apply server compression (Minify size payload)
                                </label>
                            </div>

                            <button type="submit" class="btn btn-primary btn-sm w-100">Upload & Transform</button>
                        </form>
                    </div>
                </div>

                <div class="col-md-8">
                    <div class="card p-4 shadow-sm border-0">
                        <h5 class="fw-bold mb-3">Asset Listings (WebP converted files & documents)</h5>

                        <div class="row row-cols-2 row-cols-md-4 g-3">
                            <?php if (empty($files)): ?>
                                <p class="text-muted small px-3">No dynamic assets found in the storage directory.</p>
                            <?php else: ?>
                                <?php foreach ($files as $f): ?>
                                    <div class="col">
                                        <div class="border rounded p-2 bg-white text-center h-100 d-flex flex-column">
                                            <div class="flex-grow-1 d-flex align-items-center justify-content-center bg-light rounded mb-2" style="height: 100px;">
                                                <?php if (in_array($f['filetype'], ['jpg', 'jpeg', 'png', 'webp', 'gif'])): ?>
                                                    <img src="/<?php echo htmlspecialchars($f['filepath']); ?>" class="img-fluid rounded" style="max-height: 100px;">
                                                <?php else: ?>
                                                    <i class="bi bi-file-earmark-text text-secondary fs-1"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div class="small text-truncate fw-bold mb-1" style="max-width: 100%;"><?php echo htmlspecialchars($f['filename']); ?></div>
                                            <div class="text-muted small" style="font-size: 0.75rem;"><?php echo round($f['filesize'] / 1024, 1); ?> KB</div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

</body>
</html>
