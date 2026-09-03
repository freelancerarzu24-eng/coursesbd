<?php
/**
 * Admin: Product Reviews
 */

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';

use Classes\Auth;
use Classes\Database;

Auth::requireRole(['admin', 'editor']);
$db = Database::getInstance();

if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    if ($_GET['action'] === 'approve') {
        $db->prepare("UPDATE product_reviews SET status = 'approved' WHERE id = ?")->execute([$id]);
    } elseif ($_GET['action'] === 'reject') {
        $db->prepare("UPDATE product_reviews SET status = 'rejected' WHERE id = ?")->execute([$id]);
    } elseif ($_GET['action'] === 'delete') {
        $db->prepare("DELETE FROM product_reviews WHERE id = ?")->execute([$id]);
    }
    header("Location: /admin/product-reviews.php");
    die();
}

$stmt = $db->query("SELECT r.*, p.title as product_title, u.username FROM product_reviews r JOIN products p ON r.product_id = p.id JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC");
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Reviews - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 min-h-screen transition-colors duration-300">
<div class="flex min-h-screen">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="flex-1 p-6 md:p-8 overflow-y-auto">
        <header class="pb-6 mb-8 border-b border-slate-200 dark:border-slate-800">
            <h1 class="text-3xl font-extrabold tracking-tight">Product Reviews</h1>
        </header>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-950 text-slate-500 text-xs font-semibold uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                            <th class="p-4">Product</th>
                            <th class="p-4">User</th>
                            <th class="p-4">Rating</th>
                            <th class="p-4">Review</th>
                            <th class="p-4">Status</th>
                            <th class="p-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                        <?php if (empty($reviews)): ?>
                            <tr><td colspan="6" class="p-4 text-center text-slate-500">No reviews found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($reviews as $r): ?>
                                <tr>
                                    <td class="p-4 font-medium"><?php echo htmlspecialchars($r['product_title']); ?></td>
                                    <td class="p-4"><?php echo htmlspecialchars($r['username']); ?></td>
                                    <td class="p-4">
                                        <div class="flex text-amber-500">
                                            <?php for($i=1; $i<=5; $i++) echo $i <= $r['rating'] ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>'; ?>
                                        </div>
                                    </td>
                                    <td class="p-4 max-w-xs truncate" title="<?php echo htmlspecialchars($r['review']); ?>">
                                        <?php echo htmlspecialchars($r['review']); ?>
                                    </td>
                                    <td class="p-4">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?php echo $r['status'] === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($r['status'] === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700'); ?>">
                                            <?php echo ucfirst($r['status']); ?>
                                        </span>
                                    </td>
                                    <td class="p-4 text-right">
                                        <?php if ($r['status'] !== 'approved'): ?>
                                            <a href="?action=approve&id=<?php echo $r['id']; ?>" class="text-emerald-500 hover:text-emerald-700 me-2" title="Approve"><i class="bi bi-check-circle"></i></a>
                                        <?php endif; ?>
                                        <?php if ($r['status'] !== 'rejected'): ?>
                                            <a href="?action=reject&id=<?php echo $r['id']; ?>" class="text-amber-500 hover:text-amber-700 me-2" title="Reject"><i class="bi bi-x-circle"></i></a>
                                        <?php endif; ?>
                                        <a href="?action=delete&id=<?php echo $r['id']; ?>" class="text-rose-500 hover:text-rose-700" onclick="return confirm('Delete?');" title="Delete"><i class="bi bi-trash"></i></a>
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
