<?php
/**
 * AI Facebook Post Generator - Modern Admin Dashboard
 */

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/App.php';

use Classes\Auth;
use Classes\Database;
use Classes\App;

Auth::requireRole(['admin', 'editor']);

App::loadSettings();
$user = Auth::getCurrentUser();
$db = Database::getInstance();

// Retrieve stats dynamically
$totalPostsCount = $db->query("SELECT COUNT(*) FROM generated_posts")->fetchColumn();
$todayPostsCount = $db->query("SELECT COUNT(*) FROM generated_posts WHERE DATE(created_at) = DATE('now', 'localtime') OR DATE(created_at) = CURDATE()")->fetchColumn();
$totalUsersCount = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$apiCallsCount = App::getSetting('total_api_calls', '0');
$providerActive = App::getSetting('ai_provider', 'mock');

// Retrieve recent activity log list
$stmtLogs = $db->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 5");
$recentLogs = $stmtLogs->fetchAll(PDO::FETCH_ASSOC);

// Retrieve system status details
$sqliteVersion = $db->query("SELECT sqlite_version()")->fetchColumn();
$systemStatus = [
    'Database' => 'Connected (SQLite ' . $sqliteVersion . ')',
    'AI Provider' => strtoupper($providerActive),
    'OS Environment' => PHP_OS,
    'PHP Version' => PHP_VERSION,
];
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - AI Facebook Post Generator</title>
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
                <h1 class="text-3xl font-extrabold tracking-tight">System Workspace</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">AI Facebook Post Generator Dashboard</p>
            </div>

            <div class="flex items-center gap-3 mt-4 md:mt-0">
                <!-- Theme Toggle Button -->
                <button id="themeToggle" class="p-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors shadow-sm">
                    <i id="themeIcon" class="bi bi-moon-stars-fill text-slate-600 dark:text-slate-300"></i>
                </button>
                <a href="/index.php" target="_blank" class="px-5 py-2.5 bg-primary text-white text-sm font-semibold rounded-xl hover:bg-blue-700 transition-all shadow-md shadow-blue-500/10">
                    <i class="bi bi-eye me-2"></i>Live Website
                </a>
            </div>
        </header>

        <!-- Stats Metric Row -->
        <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Metric Card 1 -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm hover:shadow-md transition-all">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Total Posts Generated</p>
                        <h3 class="text-3xl font-bold mt-2 text-primary dark:text-blue-400"><?php echo $totalPostsCount; ?></h3>
                    </div>
                    <span class="p-3 bg-blue-50 dark:bg-blue-950/30 text-blue-600 rounded-xl"><i class="bi bi-robot text-xl"></i></span>
                </div>
                <div class="flex items-center gap-2 mt-4 text-xs text-slate-500 font-medium">
                    <i class="bi bi-bar-chart-fill"></i>
                    <span>Aggregated post history database</span>
                </div>
            </div>

            <!-- Metric Card 2 -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm hover:shadow-md transition-all">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Today's Posts</p>
                        <h3 class="text-3xl font-bold mt-2 text-secondary dark:text-teal-400"><?php echo $todayPostsCount; ?></h3>
                    </div>
                    <span class="p-3 bg-teal-50 dark:bg-teal-950/30 text-teal-600 rounded-xl"><i class="bi bi-calendar-check-fill text-xl"></i></span>
                </div>
                <div class="flex items-center gap-2 mt-4 text-xs text-emerald-600 font-medium">
                    <i class="bi bi-arrow-up-right"></i>
                    <span>Active generation day</span>
                </div>
            </div>

            <!-- Metric Card 3 -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm hover:shadow-md transition-all">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Total Users</p>
                        <h3 class="text-3xl font-bold mt-2 text-accent dark:text-amber-400"><?php echo $totalUsersCount; ?></h3>
                    </div>
                    <span class="p-3 bg-amber-50 dark:bg-amber-950/30 text-accent rounded-xl"><i class="bi bi-people-fill text-xl"></i></span>
                </div>
                <div class="flex items-center gap-2 mt-4 text-xs text-amber-600 font-medium">
                    <i class="bi bi-shield-fill-check"></i>
                    <span>Configured login operators</span>
                </div>
            </div>

            <!-- Metric Card 4 -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm hover:shadow-md transition-all">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">API Usage Calls</p>
                        <h3 class="text-3xl font-bold mt-2 text-rose-600 dark:text-rose-400"><?php echo $apiCallsCount; ?></h3>
                    </div>
                    <span class="p-3 bg-rose-50 dark:bg-rose-950/30 text-rose-600 rounded-xl"><i class="bi bi-cpu-fill text-xl"></i></span>
                </div>
                <div class="flex items-center gap-2 mt-4 text-xs text-slate-500 font-medium">
                    <i class="bi bi-hdd-network"></i>
                    <span>Provider model: <?php echo strtoupper($providerActive); ?></span>
                </div>
            </div>
        </section>

        <!-- System Status & Activity Widgets -->
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Analytics Overview Panel -->
            <div class="lg:col-span-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm">
                <h4 class="text-lg font-bold mb-1">Recent Activity Logs</h4>
                <p class="text-xs text-slate-400 mb-6 font-medium">Global operational audit logs and generated post pipelines</p>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-slate-100 dark:border-slate-800 text-slate-400 font-semibold">
                                <th class="py-3 px-1">Action</th>
                                <th class="py-3 px-1">Details</th>
                                <th class="py-3 px-1">Timestamp</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-850">
                            <?php if (empty($recentLogs)): ?>
                                <tr>
                                    <td colspan="3" class="py-4 text-center text-slate-500 font-medium">No activity history logs registered.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentLogs as $log): ?>
                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-950/50 transition-colors">
                                        <td class="py-3.5 px-1 font-semibold text-primary dark:text-blue-400"><?php echo htmlspecialchars($log['action']); ?></td>
                                        <td class="py-3.5 px-1 text-slate-600 dark:text-slate-300"><?php echo htmlspecialchars($log['details']); ?></td>
                                        <td class="py-3.5 px-1 text-slate-400 text-xs"><?php echo htmlspecialchars($log['created_at']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- System Node Health -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm">
                <h4 class="text-lg font-bold mb-1">System Health</h4>
                <p class="text-xs text-slate-400 mb-6">Core system operational stats</p>
                <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                    <?php foreach ($systemStatus as $key => $value): ?>
                        <li class="py-3.5 flex justify-between items-center text-sm">
                            <span class="font-medium text-slate-500"><?php echo $key; ?></span>
                            <span class="font-semibold px-3 py-1 bg-emerald-100 dark:bg-emerald-950/30 text-emerald-600 rounded-xl text-xs uppercase"><?php echo $value; ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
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
