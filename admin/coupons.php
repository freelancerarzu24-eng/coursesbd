<?php
/**
 * Admin: Manage Coupons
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

    $code = strtoupper(trim(Security::sanitize($_POST['code'] ?? '')));
    $discount_type = $_POST['discount_type'] ?? 'percentage';
    $discount_amount = (float)($_POST['discount_amount'] ?? 0);

    $minimum_order = !empty($_POST['minimum_order']) ? (float)$_POST['minimum_order'] : null;
    $maximum_discount = !empty($_POST['maximum_discount']) ? (float)$_POST['maximum_discount'] : null;
    $usage_limit = !empty($_POST['usage_limit']) ? (int)$_POST['usage_limit'] : null;
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;

    if (!empty($code) && $discount_amount > 0) {
        try {
            $stmt = $db->prepare("INSERT INTO coupons (code, discount_type, discount_amount, minimum_order, maximum_discount, usage_limit, start_date, expiry_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$code, $discount_type, $discount_amount, $minimum_order, $maximum_discount, $usage_limit, $start_date, $expiry_date]);
            header("Location: /admin/coupons.php?success=1");
            die();
        } catch (\Exception $e) {}
    }
}

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $db->prepare("DELETE FROM coupons WHERE id = ?")->execute([$id]);
    header("Location: /admin/coupons.php?deleted=1");
    die();
}

$stmt = $db->query("SELECT * FROM coupons ORDER BY created_at DESC");
$coupons = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coupons - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 min-h-screen transition-colors duration-300">
<div class="flex min-h-screen">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="flex-1 p-6 md:p-8 overflow-y-auto">
        <header class="pb-6 mb-8 border-b border-slate-200 dark:border-slate-800">
            <h1 class="text-3xl font-extrabold tracking-tight">Manage Coupons</h1>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="md:col-span-1">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm">
                    <h3 class="font-bold mb-4">Add Coupon</h3>
                    <form action="" method="POST" class="space-y-4">
                        <input type="hidden" name="csrf_token" value="<?php echo Security::generateToken(); ?>">
                        <input type="hidden" name="action" value="add">
                        <div>
                            <label class="block text-sm font-medium mb-1">Coupon Code</label>
                            <input type="text" name="code" required placeholder="e.g. SUMMER50" class="w-full px-4 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600/20 text-slate-800 dark:text-slate-100 uppercase">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Discount Type</label>
                            <select name="discount_type" class="w-full px-4 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl text-slate-800 dark:text-slate-100">
                                <option value="percentage">Percentage (%)</option>
                                <option value="fixed">Fixed Amount ($)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Discount Amount</label>
                            <input type="number" step="0.01" name="discount_amount" required class="w-full px-4 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600/20 text-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Minimum Order ($)</label>
                            <input type="number" step="0.01" name="minimum_order" placeholder="Leave empty for none" class="w-full px-4 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600/20 text-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Maximum Discount ($)</label>
                            <input type="number" step="0.01" name="maximum_discount" placeholder="Only for Percentage" class="w-full px-4 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600/20 text-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Usage Limit (Total)</label>
                            <input type="number" name="usage_limit" placeholder="Leave empty for unlimited" class="w-full px-4 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600/20 text-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Start Date</label>
                            <input type="datetime-local" name="start_date" class="w-full px-4 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600/20 text-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Expiry Date</label>
                            <input type="datetime-local" name="expiry_date" class="w-full px-4 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600/20 text-slate-800 dark:text-slate-100">
                        </div>
                        <button type="submit" class="w-full py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">Create Coupon</button>
                    </form>
                </div>
            </div>
            <div class="md:col-span-2">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-950 text-slate-500 text-xs font-semibold uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                                <th class="p-4">Code</th>
                                <th class="p-4">Discount</th>
                                <th class="p-4">Usage</th>
                                <th class="p-4">Status</th>
                                <th class="p-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                            <?php if(empty($coupons)): ?>
                                <tr><td colspan="5" class="p-4 text-center text-slate-500">No coupons found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($coupons as $c): ?>
                                    <tr>
                                        <td class="p-4 font-medium text-blue-600"><?php echo htmlspecialchars($c['code']); ?></td>
                                        <td class="p-4">
                                            <?php echo $c['discount_type'] === 'percentage' ? htmlspecialchars($c['discount_amount']) . '%' : '$' . htmlspecialchars($c['discount_amount']); ?>
                                        </td>
                                        <td class="p-4">
                                            <?php echo $c['usage_count']; ?> / <?php echo $c['usage_limit'] ? $c['usage_limit'] : '∞'; ?>
                                        </td>
                                        <td class="p-4">
                                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?php echo $c['status'] === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700'; ?>">
                                                <?php echo ucfirst($c['status']); ?>
                                            </span>
                                        </td>
                                        <td class="p-4 text-right">
                                            <a href="/admin/coupons.php?delete=<?php echo $c['id']; ?>" class="text-rose-500 hover:text-rose-700" onclick="return confirm('Delete?');"><i class="bi bi-trash"></i></a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>
</body>
</html>
