<?php
/**
 * AI Facebook Post Generator - Audit logs & Activity monitoring log list
 */

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/App.php';

use Classes\Auth;
use Classes\Database;
use Classes\App;
use Classes\Security;

Auth::requireRole(['admin']);

App::loadSettings();
$db = Database::getInstance();
$csrf_token = Security::generateToken();
$msg = '';

if (isset($_POST['action']) && $_POST['action'] === 'clear') {
    if (!Security::validateToken($_POST['csrf_token'] ?? '')) {
        die("Security Error: CSRF Token mismatch.");
    }

    $db->query("DELETE FROM activity_logs");
    $stmtLog = $db->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'Clear Logs', 'Cleared all systemic action logs')");
    $stmtLog->execute([$_SESSION['user_id']]);
    $msg = "All systemic logs cleared successfully.";
}

// Fetch all logs
$stmtLogs = $db->query("SELECT a.*, u.username FROM activity_logs a LEFT JOIN users u ON a.user_id = u.id ORDER BY a.created_at DESC LIMIT 200");
$logs = $stmtLogs->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Logs - AI Post Generator</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: '#2563EB',
                        secondary: '#14B8A6',
                        accent: '#F59E0B',
                    }
                }
            }
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
    </style>
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 min-h-screen transition-colors duration-300">

<div class="flex min-h-screen">
    <!-- Sidebar Navigation -->
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <!-- Main Workspace -->
    <main class="flex-1 p-6 md:p-8 overflow-y-auto">
        <!-- Top Workspace Bar -->
        <header class="flex flex-col md:flex-row justify-between items-start md:items-center pb-6 mb-8 border-b border-slate-200 dark:border-slate-800">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight">System Logs</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Audit security traces, operational indicators and API triggers</p>
            </div>

            <div class="flex items-center gap-3 mt-4 md:mt-0">
                <button id="themeToggle" class="p-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors shadow-sm">
                    <i id="themeIcon" class="bi bi-moon-stars-fill text-slate-600 dark:text-slate-300"></i>
                </button>
            </div>
        </header>

        <?php if ($msg): ?>
            <div class="mb-6 p-4 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-600 dark:text-emerald-400 rounded-2xl text-sm font-semibold flex items-center gap-2">
                <i class="bi bi-check-circle-fill"></i>
                <span><?php echo $msg; ?></span>
            </div>
        <?php endif; ?>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <h3 class="text-base font-bold flex items-center gap-2"><i class="bi bi-list-columns text-primary"></i>Audit Activity logs (Last 200 items)</h3>
                <form method="POST" action="logs.php" onsubmit="return confirm('Clear all systemic activity logs from database?');">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="action" value="clear">
                    <button type="submit" class="px-4 py-2 bg-red-100 dark:bg-red-950/20 text-red-600 hover:bg-red-200 rounded-xl text-xs font-bold transition-all flex items-center gap-1">
                        <i class="bi bi-trash"></i> Clear Audit Logs
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-150 dark:border-slate-800 text-slate-400 font-semibold uppercase">
                            <th class="py-3 px-1">ID</th>
                            <th class="py-3 px-1">Operator</th>
                            <th class="py-3 px-1">Action Trigger</th>
                            <th class="py-3 px-1">Details</th>
                            <th class="py-3 px-1">IP & Client</th>
                            <th class="py-3 px-1">Timestamp</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-850">
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="6" class="py-6 text-center text-slate-400">No activity logs recorded.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-950/50 transition-colors">
                                    <td class="py-3 px-1 font-mono text-slate-400"><?php echo $log['id']; ?></td>
                                    <td class="py-3 px-1 font-bold"><?php echo htmlspecialchars($log['username'] ?: 'System'); ?></td>
                                    <td class="py-3 px-1 font-semibold text-primary dark:text-blue-400"><?php echo htmlspecialchars($log['action']); ?></td>
                                    <td class="py-3 px-1 text-slate-600 dark:text-slate-300 max-w-xs truncate" title="<?php echo htmlspecialchars($log['details']); ?>"><?php echo htmlspecialchars($log['details']); ?></td>
                                    <td class="py-3 px-1 text-slate-400 text-[10px] font-mono leading-tight">
                                        IP: <?php echo htmlspecialchars($log['ip_address'] ?: '127.0.0.1'); ?><br>
                                        UA: <?php echo substr(htmlspecialchars($log['user_agent'] ?: 'cli'), 0, 40); ?>...
                                    </td>
                                    <td class="py-3 px-1 text-slate-400 font-mono"><?php echo htmlspecialchars($log['created_at']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<script>
    // Theme Toggle Mechanics
    const themeBtn = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    const html = document.documentElement;

    if (localStorage.getItem('theme_preference') === 'dark' || (!('theme_preference' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        html.classList.add('dark');
        themeIcon.className = 'bi bi-sun-fill text-amber-500';
    } else {
        html.classList.remove('dark');
        themeIcon.className = 'bi bi-moon-stars-fill text-slate-600';
    }

    themeBtn.addEventListener('click', () => {
        if (html.classList.contains('dark')) {
            html.classList.remove('dark');
            localStorage.setItem('theme_preference', 'light');
            themeIcon.className = 'bi bi-moon-stars-fill text-slate-600';
        } else {
            html.classList.add('dark');
            localStorage.setItem('theme_preference', 'dark');
            themeIcon.className = 'bi bi-sun-fill text-amber-500';
        }
    });
</script>
</body>
</html>
