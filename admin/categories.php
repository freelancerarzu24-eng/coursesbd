<?php
/**
 * Admin Panel - Manage Categories
 */

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/SecurityHelper.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Category.php';

use Classes\Auth;
use Classes\Category;
use Classes\Security;
use Classes\SecurityHelper;

Auth::requireRole(['admin', 'editor']);
SecurityHelper::checkAdminCsrf();

$user = Auth::getCurrentUser();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $icon = trim($_POST['icon'] ?? 'bi bi-folder');
    $desc = trim($_POST['description'] ?? '');

    if (empty($name) || empty($slug)) {
        $error = 'Category Name and Slug are required.';
    } else {
        try {
            $created = Category::create([
                'name' => $name,
                'slug' => $slug,
                'description' => $desc,
                'icon' => $icon
            ]);
            if ($created) {
                $success = 'Category created successfully!';
            } else {
                $error = 'Failed to create category. Slug might be already used.';
            }
        } catch (\Exception $e) {
            $error = 'Error occurred: ' . $e->getMessage();
        }
    }
}

$categories = Category::getAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Courses BD</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <main class="col-md-9 col-lg-10 px-md-4 py-4">
            <h1 class="h3 fw-bold mb-3">Manage Categories</h1>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-5 mb-4">
                    <div class="card p-4 shadow-sm border-0">
                        <h5 class="fw-bold mb-3">Create Category</h5>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo Security::csrfToken(); ?>">
                            <div class="mb-3">
                                <label class="form-label">Category Name</label>
                                <input type="text" name="name" class="form-control" placeholder="e.g. Programming" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Slug</label>
                                <input type="text" name="slug" class="form-control" placeholder="e.g. programming" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Icon Class</label>
                                <input type="text" name="icon" class="form-control" value="bi bi-folder">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="3"></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Create Category</button>
                        </form>
                    </div>
                </div>

                <div class="col-md-7">
                    <div class="card p-4 shadow-sm border-0">
                        <h5 class="fw-bold mb-3">All Categories</h5>
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Slug</th>
                                    <th>Icon</th>
                                    <th>Is Featured</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $cat): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($cat['name']); ?></td>
                                        <td><code><?php echo htmlspecialchars($cat['slug']); ?></code></td>
                                        <td><i class="<?php echo htmlspecialchars($cat['icon'] ?? 'bi bi-folder'); ?>"></i></td>
                                        <td><?php echo $cat['is_featured'] ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>'; ?></td>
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
