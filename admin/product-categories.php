<?php
/**
 * Admin: Product Categories
 */

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';

use Classes\Auth;
use Classes\Database;
use Classes\Security;

Auth::requireRole(['admin', 'editor']);
$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    if (!isset($_POST['csrf_token']) || !Security::validateCsrf($_POST['csrf_token'])) {
        die("CSRF token validation failed.");
    }

    $name = Security::sanitize($_POST['name'] ?? '');
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    if (!empty($name)) {
        try {
            $stmt = $db->prepare("INSERT INTO product_categories (name, slug) VALUES (?, ?)");
            $stmt->execute([$name, $slug]);
            header("Location: /admin/product-categories.php?success=1");
            die();
        } catch (\Exception $e) {}
    }
}

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM product_categories WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: /admin/product-categories.php?deleted=1");
    die();
}

$stmt = $db->query("SELECT * FROM product_categories ORDER BY name ASC");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Categories - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 min-h-screen transition-colors duration-300">
<div class="flex min-h-screen">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="flex-1 p-6 md:p-8 overflow-y-auto">
        <header class="pb-6 mb-8 border-b border-slate-200 dark:border-slate-800">
            <h1 class="text-3xl font-extrabold tracking-tight">Product Categories</h1>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="md:col-span-1">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm">
                    <h3 class="font-bold mb-4">Add Category</h3>
                    <form action="" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo Security::generateToken(); ?>">
                        <input type="hidden" name="action" value="add">
                        <div class="mb-4">
                            <label class="block text-sm font-medium mb-1">Name</label>
                            <input type="text" name="name" required class="w-full px-4 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600/20 text-slate-800 dark:text-slate-100">
                        </div>
                        <button type="submit" class="w-full py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">Save Category</button>
                    </form>
                </div>
            </div>
            <div class="md:col-span-2">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-950 text-slate-500 text-xs font-semibold uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                                <th class="p-4">Name</th>
                                <th class="p-4">Slug</th>
                                <th class="p-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                            <?php foreach ($categories as $cat): ?>
                                <tr>
                                    <td class="p-4 font-medium"><?php echo htmlspecialchars($cat['name']); ?></td>
                                    <td class="p-4 text-slate-500"><?php echo htmlspecialchars($cat['slug']); ?></td>
                                    <td class="p-4 text-right">
                                        <a href="/admin/product-categories.php?delete=<?php echo $cat['id']; ?>" class="text-rose-500 hover:text-rose-700" onclick="return confirm('Delete this category?');"><i class="bi bi-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>
</body>
</html>
