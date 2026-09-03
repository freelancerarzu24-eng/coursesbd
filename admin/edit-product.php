<?php
/**
 * Admin: Edit Digital Product
 */

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';

use Classes\Auth;
use Classes\Database;
use Classes\Security;

Auth::requireRole(['admin', 'editor']);
$db = Database::getInstance();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    die("Product not found.");
}

$categories = $db->query("SELECT * FROM product_categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !Security::validateCsrf($_POST['csrf_token'])) {
        die("CSRF token validation failed.");
    }

    $title = Security::sanitize($_POST['title'] ?? '');
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    $description = $_POST['description'] ?? '';
    $short_description = Security::sanitize($_POST['short_description'] ?? '');
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $price = (float)($_POST['price'] ?? 0);
    $sale_price = !empty($_POST['sale_price']) ? (float)$_POST['sale_price'] : null;
    $status = Security::sanitize($_POST['status'] ?? 'draft');
    $download_limit = !empty($_POST['download_limit']) ? (int)$_POST['download_limit'] : null;

    $allowed_image_exts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $allowed_file_exts = ['zip', 'pdf', 'rar', 'txt']; // Adjust as needed
    $upload_error = '';

    $featured_image = $product['featured_image'];
    if (!empty($_FILES['featured_image']['name']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
        $target_dir = __DIR__ . '/../uploads/products/';
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $ext = strtolower(pathinfo($_FILES['featured_image']['name'], PATHINFO_EXTENSION));

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['featured_image']['tmp_name']);
        finfo_close($finfo);

        if (in_array($ext, $allowed_image_exts) && strpos($mime, 'image/') === 0) {
            $new_name = uniqid('img_') . '.' . $ext;
            if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $target_dir . $new_name)) {
                $featured_image = '/uploads/products/' . $new_name;
            }
        } else {
            $upload_error .= "Invalid image file. ";
        }
    }

    $download_file = $product['download_file'];
    if (!empty($_FILES['download_file']['name']) && $_FILES['download_file']['error'] === UPLOAD_ERR_OK) {
        $target_dir = __DIR__ . '/../uploads/downloads/';
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $ext = strtolower(pathinfo($_FILES['download_file']['name'], PATHINFO_EXTENSION));

        if (in_array($ext, $allowed_file_exts)) {
            $new_name = uniqid('file_') . '.' . $ext;
            if (move_uploaded_file($_FILES['download_file']['tmp_name'], $target_dir . $new_name)) {
                $download_file = '/uploads/downloads/' . $new_name;
            }
        } else {
            $upload_error .= "Invalid download file type. Allowed: " . implode(', ', $allowed_file_exts) . ". ";
        }
    }

    if ($upload_error) {
        $error = trim($upload_error);
    } else {
        try {
            $stmt = $db->prepare("UPDATE products SET title = ?, slug = ?, description = ?, short_description = ?, category_id = ?, price = ?, sale_price = ?, featured_image = ?, download_file = ?, download_limit = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$title, $slug, $description, $short_description, $category_id, $price, $sale_price, $featured_image, $download_file, $download_limit, $status, $id]);
            header("Location: /admin/products.php?success=1");
            die();
        } catch (\Exception $e) {
            $error = "Failed to update product: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Digital Product - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 min-h-screen transition-colors duration-300">
<div class="flex min-h-screen">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="flex-1 p-6 md:p-8 overflow-y-auto">
        <header class="flex justify-between items-center pb-6 mb-8 border-b border-slate-200 dark:border-slate-800">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight">Edit Digital Product</h1>
            </div>
            <a href="/admin/products.php" class="px-4 py-2 bg-slate-200 dark:bg-slate-800 text-slate-800 dark:text-slate-200 rounded-lg hover:bg-slate-300 dark:hover:bg-slate-700 transition">
                Back to Products
            </a>
        </header>

        <?php if ($error): ?>
            <div class="mb-4 p-4 bg-rose-100 text-rose-700 rounded-lg border border-rose-200"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form action="" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <input type="hidden" name="csrf_token" value="<?php echo Security::generateToken(); ?>">
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Product Title</label>
                        <input type="text" name="title" value="<?php echo htmlspecialchars($product['title']); ?>" required class="w-full px-4 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600/20 text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Short Description</label>
                        <textarea name="short_description" rows="2" class="w-full px-4 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600/20 text-slate-800 dark:text-slate-100"><?php echo htmlspecialchars($product['short_description']); ?></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Full Description</label>
                        <textarea name="description" rows="6" class="w-full px-4 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600/20 text-slate-800 dark:text-slate-100" required><?php echo htmlspecialchars($product['description']); ?></textarea>
                    </div>
                </div>

                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm space-y-4">
                    <h3 class="font-bold border-b pb-2 mb-4 dark:border-slate-800">Files & Media</h3>
                    <div>
                        <label class="block text-sm font-medium mb-1">Featured Image</label>
                        <?php if ($product['featured_image']): ?>
                            <img src="<?php echo htmlspecialchars($product['featured_image']); ?>" class="w-32 h-32 object-cover rounded mb-2">
                        <?php endif; ?>
                        <input type="file" name="featured_image" accept="image/*" class="w-full text-sm">
                    </div>
                    <div class="mt-4">
                        <label class="block text-sm font-medium mb-1">Digital Download File</label>
                        <?php if ($product['download_file']): ?>
                            <p class="text-sm text-blue-500 mb-2">Current file exists.</p>
                        <?php endif; ?>
                        <input type="file" name="download_file" class="w-full text-sm">
                        <p class="text-xs text-slate-500 mt-1">Leave empty to keep existing file.</p>
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm space-y-4">
                    <h3 class="font-bold border-b pb-2 mb-4 dark:border-slate-800">Publishing</h3>
                    <div>
                        <label class="block text-sm font-medium mb-1">Status</label>
                        <select name="status" class="w-full px-4 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl text-slate-800 dark:text-slate-100">
                            <option value="draft" <?php echo $product['status'] === 'draft' ? 'selected' : ''; ?>>Draft</option>
                            <option value="published" <?php echo $product['status'] === 'published' ? 'selected' : ''; ?>>Published</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Category</label>
                        <select name="category_id" class="w-full px-4 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl text-slate-800 dark:text-slate-100">
                            <option value="">-- Select Category --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $product['category_id'] == $cat['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm space-y-4">
                    <h3 class="font-bold border-b pb-2 mb-4 dark:border-slate-800">Pricing & Limits</h3>
                    <div>
                        <label class="block text-sm font-medium mb-1">Regular Price ($)</label>
                        <input type="number" step="0.01" name="price" value="<?php echo htmlspecialchars($product['price']); ?>" class="w-full px-4 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl text-slate-800 dark:text-slate-100" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Sale Price ($) [Optional]</label>
                        <input type="number" step="0.01" name="sale_price" value="<?php echo htmlspecialchars($product['sale_price'] ?? ''); ?>" class="w-full px-4 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Download Limit [Optional]</label>
                        <input type="number" name="download_limit" value="<?php echo htmlspecialchars($product['download_limit'] ?? ''); ?>" class="w-full px-4 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl text-slate-800 dark:text-slate-100">
                    </div>
                </div>

                <button type="submit" class="w-full py-3 bg-blue-600 text-white font-bold rounded-xl hover:bg-blue-700 transition">Update Product</button>
            </div>
        </form>
    </main>
</div>
</body>
</html>
