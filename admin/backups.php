<?php
/**
 * Admin Panel - Backup & Restore Manager utilizing Tailwind CSS
 */

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';

use Classes\Auth;
use Classes\Security;
use Classes\Database;

session_start();

// Admin access required
Auth::requireRole(['admin']);

$db = Database::getInstance();
$error = '';
$success = '';

$backupDir = dirname(__DIR__) . '/storage/';
$dbFile = dirname(__DIR__) . '/storage/courses_bd.sqlite';

$action = $_GET['action'] ?? 'list';

if ($action === 'create') {
    if (!Security::validateCsrf($_GET['csrf_token'] ?? '')) {
        $error = "CSRF Token mismatch.";
    } else {
        try {
            $backupFile = $backupDir . 'backup_' . date('Y-m-d_H-i-s') . '.sqlite';
            if (copy($dbFile, $backupFile)) {
                $success = "Database backup created successfully: " . basename($backupFile);
            } else {
                $error = "Failed to copy database file.";
            }
        } catch (\Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
        header("Location: backups.php?success=" . urlencode($success) . "&error=" . urlencode($error));
        exit;
    }
}

if ($action === 'delete') {
    $file = $_GET['file'] ?? '';
    if (!Security::validateCsrf($_GET['csrf_token'] ?? '')) {
        $error = "CSRF Token mismatch.";
    } elseif (empty($file) || strpos($file, '..') !== false || strpos($file, 'backup_') !== 0) {
        $error = "Invalid backup file selected.";
    } else {
        $fullPath = $backupDir . $file;
        if (file_exists($fullPath)) {
            unlink($fullPath);
            $success = "Backup file deleted successfully.";
        } else {
            $error = "Backup file does not exist.";
        }
        header("Location: backups.php?success=" . urlencode($success) . "&error=" . urlencode($error));
        exit;
    }
}

// Find all backup files
$backups = [];
if (is_dir($backupDir)) {
    $files = scandir($backupDir);
    foreach ($files as $file) {
        if (strpos($file, 'backup_') === 0 && str_ends_with($file, '.sqlite')) {
            $filePath = $backupDir . $file;
            $backups[] = [
                'filename' => $file,
                'size' => round(filesize($filePath) / 1024, 2) . ' KB',
                'date' => date('Y-m-d H:i:s', filemtime($filePath))
            ];
        }
    }
}

// Sort backups descending
usort($backups, function($a, $b) {
    return strcmp($b['date'], $a['date']);
});

$csrf_token = Security::csrfToken();
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courses BD Admin - Database Backups</title>
    <!-- Tailwind CSS CDN -->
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
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 min-h-screen transition-colors duration-300">

<div class="flex min-h-screen">
    <!-- Navigation Sidebar -->
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <!-- Main Workspace -->
    <main class="flex-1 p-6 md:p-8 overflow-y-auto">
        <?php if (isset($_GET['success']) && !empty($_GET['success'])): ?>
            <div class="mb-6 p-4 bg-emerald-100 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-400 rounded-xl border border-emerald-200 dark:border-emerald-900 flex justify-between items-center">
                <span><?php echo htmlspecialchars($_GET['success']); ?></span>
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['error']) && !empty($_GET['error'])): ?>
            <div class="mb-6 p-4 bg-rose-100 dark:bg-rose-950/30 text-rose-700 dark:text-rose-400 rounded-xl border border-rose-200 dark:border-rose-900">
                <span><?php echo htmlspecialchars($_GET['error']); ?></span>
            </div>
        <?php endif; ?>

        <header class="flex flex-col md:flex-row justify-between items-start md:items-center pb-6 mb-8 border-b border-slate-200 dark:border-slate-800">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight">Database Backups</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Create, download, and delete database copy archives</p>
            </div>
            <a href="backups.php?action=create&csrf_token=<?php echo $csrf_token; ?>" class="mt-4 md:mt-0 px-5 py-2.5 bg-primary text-white text-sm font-semibold rounded-xl hover:bg-blue-700 transition-all shadow-md">
                <i class="bi bi-cloud-arrow-down-fill me-2"></i>Create New Backup
            </a>
        </header>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="p-6 border-b border-slate-100 dark:border-slate-800">
                <h3 class="text-lg font-bold text-slate-700 dark:text-slate-200">Backup Archives</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-950 text-slate-400 text-xs font-semibold uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                            <th class="p-4">Backup Filename</th>
                            <th class="p-4">Size</th>
                            <th class="p-4">Date Created</th>
                            <th class="p-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php if (empty($backups)): ?>
                            <tr>
                                <td colspan="4" class="p-8 text-center text-slate-400 dark:text-slate-500">No database backup files found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($backups as $bk): ?>
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-950/20 transition-colors">
                                    <td class="p-4 text-sm font-semibold text-slate-800 dark:text-slate-100">
                                        <i class="bi bi-database me-2 text-primary"></i><?php echo htmlspecialchars($bk['filename']); ?>
                                    </td>
                                    <td class="p-4 text-sm text-slate-500 dark:text-slate-400"><?php echo htmlspecialchars($bk['size']); ?></td>
                                    <td class="p-4 text-sm text-slate-500 dark:text-slate-400"><?php echo htmlspecialchars($bk['date']); ?></td>
                                    <td class="p-4 text-right">
                                        <a href="backups.php?action=delete&file=<?php echo urlencode($bk['filename']); ?>&csrf_token=<?php echo $csrf_token; ?>" class="px-3 py-1.5 bg-rose-50 dark:bg-rose-950/20 text-rose-600 hover:bg-rose-600 hover:text-white rounded-lg transition-all text-xs font-semibold" onclick="return confirm('Are you sure you want to delete this backup archive?');">
                                            <i class="bi bi-trash-fill me-1"></i>Delete
                                        </a>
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
