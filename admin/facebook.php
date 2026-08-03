<?php
/**
 * AI Facebook Post Generator - Facebook Account Connections Management
 */

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/App.php';

use Classes\Auth;
use Classes\Database;
use Classes\App;
use Classes\Security;

Auth::requireRole(['admin', 'editor']);

App::loadSettings();
$db = Database::getInstance();
$csrf_token = Security::generateToken();
$msg = '';
$err = '';

// Handle Connections actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::validateToken($_POST['csrf_token'] ?? '')) {
        die("Security Error: CSRF token mismatch.");
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'connect') {
        $page_id = trim($_POST['page_id'] ?? '');
        $page_name = trim($_POST['page_name'] ?? '');
        $access_token = trim($_POST['access_token'] ?? '');

        if (empty($page_id) || empty($page_name) || empty($access_token)) {
            $err = "All input fields are required to link a Facebook Page.";
        } else {
            try {
                $stmt = $db->prepare("INSERT INTO facebook_accounts (page_id, page_name, access_token, is_active) VALUES (?, ?, ?, 1)
                    ON CONFLICT(page_id) DO UPDATE SET page_name = excluded.page_name, access_token = excluded.access_token");
                try {
                    $stmt->execute([$page_id, $page_name, $access_token]);
                } catch (\Exception $ex) {
                    // MySQL fallback
                    $stmtMySQL = $db->prepare("INSERT INTO facebook_accounts (page_id, page_name, access_token, is_active) VALUES (?, ?, ?, 1)
                        ON DUPLICATE KEY UPDATE page_name = ?, access_token = ?");
                    $stmtMySQL->execute([$page_id, $page_name, $access_token, $page_name, $access_token]);
                }

                $stmtLog = $db->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'Link Facebook Page', ?)");
                $stmtLog->execute([$_SESSION['user_id'], "Linked page connection: {$page_name} (ID: {$page_id})"]);
                $msg = "Facebook Page linked successfully!";
            } catch (\Exception $e) {
                $err = "Database connection error: " . $e->getMessage();
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM facebook_accounts WHERE id = ?");
        $stmt->execute([$id]);

        $stmtLog = $db->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'Delete Facebook Page', ?)");
        $stmtLog->execute([$_SESSION['user_id'], "Unlinked page connection ID: {$id}"]);
        $msg = "Facebook page link unlinked successfully.";
    }
}

// Fetch linked pages list
$stmtPages = $db->query("SELECT * FROM facebook_accounts ORDER BY id DESC");
$pages = $stmtPages->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facebook Pages - AI Post Generator</title>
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
                <h1 class="text-3xl font-extrabold tracking-tight">Facebook Pages</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Connect, monitor, and configure Facebook Graph API access tokens for publishing</p>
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

        <?php if ($err): ?>
            <div class="mb-6 p-4 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800 text-red-600 dark:text-red-400 rounded-2xl text-sm font-semibold flex items-center gap-2">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span><?php echo $err; ?></span>
            </div>
        <?php endif; ?>

        <section class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Connect Form Panel -->
            <div class="lg:col-span-5">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm space-y-4">
                    <h3 class="text-lg font-bold flex items-center gap-2"><i class="bi bi-plug text-primary"></i>Connect New Page</h3>
                    <p class="text-xs text-slate-400">Add page identification keys and persistent page access tokens from Meta developer portal.</p>

                    <form method="POST" action="facebook.php" class="space-y-4">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="action" value="connect">

                        <div>
                            <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Facebook Page ID</label>
                            <input type="text" name="page_id" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm focus:ring-2 focus:ring-primary" placeholder="e.g. 10293847561029" required>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Facebook Page Name</label>
                            <input type="text" name="page_name" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm focus:ring-2 focus:ring-primary" placeholder="e.g. My Marketing Channel" required>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5 font-sans">Persistent Page Access Token</label>
                            <textarea name="access_token" rows="3" class="w-full px-4 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs focus:ring-2 focus:ring-primary" placeholder="EAABw..." required></textarea>
                        </div>

                        <button type="submit" class="w-full py-3 bg-[#1877F2] text-white font-bold rounded-xl hover:bg-[#166fe5] transition-all text-sm shadow-md flex items-center justify-center gap-1.5">
                            <i class="bi bi-facebook"></i> Connect Page Account
                        </button>
                    </form>
                </div>
            </div>

            <!-- Linked pages catalog -->
            <div class="lg:col-span-7">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm min-h-[400px]">
                    <h3 class="text-lg font-bold mb-4 flex items-center gap-2"><i class="bi bi-facebook text-[#1877F2]"></i>Linked Facebook Channels</h3>

                    <div class="divide-y divide-slate-100 dark:divide-slate-850">
                        <?php if (empty($pages)): ?>
                            <div class="text-center py-12 text-slate-400">
                                <i class="bi bi-wifi-off text-3xl mb-2 block"></i>
                                <span class="text-sm">No linked page channels registered yet. Feel free to connect simulated or live page tokens.</span>
                            </div>
                        <?php else: ?>
                            <?php foreach ($pages as $page): ?>
                                <div class="py-4 flex justify-between items-center gap-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-full bg-blue-100 dark:bg-blue-950/50 flex items-center justify-center text-[#1877F2]">
                                            <i class="bi bi-facebook text-lg"></i>
                                        </div>
                                        <div>
                                            <h4 class="font-bold text-sm"><?php echo htmlspecialchars($page['page_name']); ?></h4>
                                            <span class="text-[10px] text-slate-400 font-mono">Page ID: <?php echo htmlspecialchars($page['page_id']); ?></span>
                                        </div>
                                    </div>

                                    <form method="POST" action="facebook.php" onsubmit="return confirm('Disconnect and remove this Page connection?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $page['id']; ?>">
                                        <button type="submit" class="p-2 bg-red-50 dark:bg-red-950/20 text-red-600 rounded-lg hover:bg-red-100 dark:hover:bg-red-950/50 transition-all" title="Unlink Channel">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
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
