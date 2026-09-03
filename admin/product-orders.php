<?php
/**
 * Admin: Product Orders
 */

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';

use Classes\Auth;
use Classes\Database;

Auth::requireRole(['admin', 'editor']);
$db = Database::getInstance();

$stmt = $db->query("SELECT o.*, u.username, u.email FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC");
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Orders - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 min-h-screen transition-colors duration-300">
<div class="flex min-h-screen">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="flex-1 p-6 md:p-8 overflow-y-auto">
        <header class="pb-6 mb-8 border-b border-slate-200 dark:border-slate-800">
            <h1 class="text-3xl font-extrabold tracking-tight">Product Orders</h1>
        </header>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-950 text-slate-500 text-xs font-semibold uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                            <th class="p-4">Order #</th>
                            <th class="p-4">Customer</th>
                            <th class="p-4">Total</th>
                            <th class="p-4">Payment</th>
                            <th class="p-4">Status</th>
                            <th class="p-4">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                        <?php if (empty($orders)): ?>
                            <tr><td colspan="6" class="p-4 text-center text-slate-500">No orders found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($orders as $o): ?>
                                <tr>
                                    <td class="p-4 font-medium">#<?php echo htmlspecialchars($o['order_number']); ?></td>
                                    <td class="p-4">
                                        <?php if ($o['username']): ?>
                                            <div><?php echo htmlspecialchars($o['username']); ?></div>
                                            <div class="text-xs text-slate-500"><?php echo htmlspecialchars($o['email']); ?></div>
                                        <?php else: ?>
                                            <span class="text-slate-500">Guest</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4">$<?php echo htmlspecialchars($o['total']); ?></td>
                                    <td class="p-4">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?php echo $o['payment_status'] === 'paid' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'; ?>">
                                            <?php echo ucfirst($o['payment_status']); ?>
                                        </span>
                                    </td>
                                    <td class="p-4"><?php echo ucfirst($o['order_status']); ?></td>
                                    <td class="p-4 text-slate-500"><?php echo date('M j, Y H:i', strtotime($o['created_at'])); ?></td>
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
