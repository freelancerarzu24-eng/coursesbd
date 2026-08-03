<?php
/**
 * AI Facebook Post Generator - Database backup restoration page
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
$err = '';

$backupDir = dirname(__DIR__) . '/storage/';
if (!file_exists($backupDir)) {
    mkdir($backupDir, 0777, true);
}

// Handle backup creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::validateToken($_POST['csrf_token'] ?? '')) {
        die("Security Error: CSRF Token mismatch.");
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $backupFile = $backupDir . 'backup_' . date('Ymd_His') . '.sqlite';
        $dbFile = dirname(__DIR__) . '/storage/generator.sqlite';
        if (file_exists($dbFile)) {
            if (copy($dbFile, $backupFile)) {
                $stmtLog = $db->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'Create Backup', 'Created database backup checkpoint file')");
                $stmtLog->execute([$_SESSION['user_id']]);
                $msg = "Database checkpoint backup file created successfully: " . basename($backupFile);
            } else {
                $err = "Unable to write copy of database backup file.";
            }
        } else {
            $err = "Primary SQLite database not found for backup.";
        }
    } elseif ($action === 'delete') {
        $file = trim($_POST['file'] ?? '');
        $safeFile = basename($file);
        $fullPath = $backupDir . $safeFile;

        if (file_exists($fullPath) && str_starts_with($safeFile, 'backup_') && str_ends_with($safeFile, '.sqlite')) {
            unlink($fullPath);
            $msg = "Backup file deleted successfully.";
        } else {
            $err = "Invalid backup file name specified.";
        }
    }
}

// Fetch all backups files
$backups = [];
$files = glob($backupDir . 'backup_*.sqlite');
if ($files) {
    foreach ($files as $f) {
        $backups[] = [
            'name' => basename($f),
            'size' => round(filesize($f) / 1024, 2) . ' KB',
            'date' => date('Y-m-d H:i:s', filemtime($f))
        ];
    }
}
usort($backups, function($a, $b) {
    return strcmp($b['date'], $a['date']);
});
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Backups - AI Post Generator</title>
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
                <h1 class="text-3xl font-extrabold tracking-tight">Database Backups</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Create checkpoint backups, download database schema and manage disaster recovery indexes</p>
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

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm space-y-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-slate-100 dark:border-slate-850 pb-4">
                <div>
                    <h3 class="font-bold text-base flex items-center gap-2"><i class="bi bi-cloud-arrow-down-fill text-primary"></i>Snapshot Backups Control</h3>
                    <p class="text-xs text-slate-400">Backups are stored securely in local <code>storage/</code> folder checkpoints.</p>
                </div>
                <form method="POST" action="backups.php">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="action" value="create">
                    <button type="submit" class="px-5 py-2.5 bg-primary text-white text-xs font-bold rounded-xl hover:bg-blue-700 transition-all shadow-md shadow-blue-500/15 flex items-center gap-1.5">
                        <i class="bi bi-database-add"></i> Create New Backup Point
                    </button>
                </form>
            </div>

            <!-- List of stored backups -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-150 dark:border-slate-800 text-slate-400 font-semibold uppercase">
                            <th class="py-3 px-1">File Name</th>
                            <th class="py-3 px-1">Check Point Date</th>
                            <th class="py-3 px-1">File Size</th>
                            <th class="py-3 px-1 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-850">
                        <?php if (empty($backups)): ?>
                            <tr>
                                <td colspan="4" class="py-6 text-center text-slate-400">No backup snapshots registered. Feel free to create database snapshot.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($backups as $b): ?>
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-950/50 transition-colors">
                                    <td class="py-3 px-1 font-semibold text-slate-800 dark:text-slate-100"><?php echo htmlspecialchars($b['name']); ?></td>
                                    <td class="py-3 px-1 text-slate-500"><?php echo htmlspecialchars($b['date']); ?></td>
                                    <td class="py-3 px-1 font-mono"><?php echo htmlspecialchars($b['size']); ?></td>
                                    <td class="py-3 px-1 text-right flex justify-end gap-2">
                                        <a href="/storage/<?php echo urlencode($b['name']); ?>" download class="p-1.5 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 rounded-lg hover:bg-slate-200" title="Download">
                                            <i class="bi bi-download"></i>
                                        </a>

                                        <form method="POST" action="backups.php" onsubmit="return confirm('Permanently delete this backup checkpoint file?');">
                                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="file" value="<?php echo htmlspecialchars($b['name']); ?>">
                                            <button type="submit" class="p-1.5 bg-red-50 dark:bg-red-950/20 text-red-600 rounded-lg hover:bg-red-100 dark:hover:bg-red-950/50" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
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
