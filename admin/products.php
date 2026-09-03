<?php
/**
 * Admin: Digital Products Management
 */

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';

use Classes\Auth;
use Classes\Database;

Auth::requireRole(['admin', 'editor']);
$db = Database::getInstance();

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: /admin/products.php?deleted=1");
    exit();
}

$stmt = $db->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN product_categories c ON p.category_id = c.id ORDER BY p.id DESC");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Digital Products - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 min-h-screen transition-colors duration-300">
<div class="flex min-h-screen">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="flex-1 p-6 md:p-8 overflow-y-auto">
        <header class="flex justify-between items-center pb-6 mb-8 border-b border-slate-200 dark:border-slate-800">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight">Digital Products</h1>
            </div>
            <a href="/admin/add-product.php" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                <i class="bi bi-plus-lg me-2"></i>Add Product
            </a>
        </header>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-950 text-slate-500 text-xs font-semibold uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                            <th class="p-4">Image</th>
                            <th class="p-4">Title</th>
                            <th class="p-4">Category</th>
                            <th class="p-4">Price</th>
                            <th class="p-4">Status</th>
                            <th class="p-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                        <?php if (empty($products)): ?>
                            <tr><td colspan="6" class="p-4 text-center text-slate-500">No products found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($products as $p): ?>
                                <tr>
                                    <td class="p-4">
                                        <?php if ($p['featured_image']): ?>
                                            <img src="<?php echo htmlspecialchars($p['featured_image']); ?>" class="w-12 h-12 object-cover rounded">
                                        <?php else: ?>
                                            <div class="w-12 h-12 bg-slate-200 dark:bg-slate-800 rounded flex items-center justify-center">
                                                <i class="bi bi-image text-slate-400"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4 font-medium"><?php echo htmlspecialchars($p['title']); ?></td>
                                    <td class="p-4"><?php echo htmlspecialchars($p['category_name'] ?? 'Uncategorized'); ?></td>
                                    <td class="p-4">$<?php echo htmlspecialchars($p['sale_price'] ?? $p['price']); ?></td>
                                    <td class="p-4">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?php echo $p['status'] === 'published' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700'; ?>">
                                            <?php echo ucfirst($p['status']); ?>
                                        </span>
                                    </td>
                                    <td class="p-4 text-right">
                                        <a href="/digital-product.php?slug=<?php echo $p['slug']; ?>" target="_blank" class="text-blue-500 hover:text-blue-700 me-2" title="View"><i class="bi bi-eye"></i></a>
                                        <a href="/admin/edit-product.php?id=<?php echo $p['id']; ?>" class="text-emerald-500 hover:text-emerald-700 me-2" title="Edit"><i class="bi bi-pencil-square"></i></a>
                                        <a href="/admin/products.php?delete=<?php echo $p['id']; ?>" class="text-rose-500 hover:text-rose-700" title="Delete" onclick="return confirm('Are you sure?');"><i class="bi bi-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
</body>
</html>
