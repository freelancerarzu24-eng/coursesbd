<?php
/**
 * Modern High-End Admin Dashboard utilizing Tailwind CSS and dynamic dark-light capabilities
 */

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';

use Classes\Auth;

Auth::requireRole(['admin', 'editor', 'teacher']);

$user = Auth::getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courses BD - High-End Management Center</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <script>
        // Tailwind Config with custom branding parameters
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
    <!-- Navigation Sidebar -->
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <!-- Main Workspace -->
    <main class="flex-1 p-6 md:p-8 overflow-y-auto">
        <!-- Top Workspace Bar -->
        <header class="flex flex-col md:flex-row justify-between items-start md:items-center pb-6 mb-8 border-b border-slate-200 dark:border-slate-800">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight">System Workspace</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Operational Metrics Control & Suggestion Indexes</p>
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
                        <p class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Verified Students</p>
                        <h3 class="text-2xl font-bold mt-2">12,482</h3>
                    </div>
                    <span class="p-3 bg-blue-50 dark:bg-blue-950/30 text-blue-600 rounded-xl"><i class="bi bi-people-fill text-xl"></i></span>
                </div>
                <div class="flex items-center gap-2 mt-4 text-xs text-emerald-600 font-medium">
                    <i class="bi bi-arrow-up-right"></i>
                    <span>+12.4% registration rate</span>
                </div>
            </div>

            <!-- Metric Card 2 -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm hover:shadow-md transition-all">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Booklet Articles</p>
                        <h3 class="text-2xl font-bold mt-2">3,490</h3>
                    </div>
                    <span class="p-3 bg-teal-50 dark:bg-teal-950/30 text-teal-600 rounded-xl"><i class="bi bi-file-text-fill text-xl"></i></span>
                </div>
                <div class="flex items-center gap-2 mt-4 text-xs text-emerald-600 font-medium">
                    <i class="bi bi-arrow-up-right"></i>
                    <span>+24 topics this week</span>
                </div>
            </div>

            <!-- Metric Card 3 -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm hover:shadow-md transition-all">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">MCQ Timed Quizzes</p>
                        <h3 class="text-2xl font-bold mt-2">1,208</h3>
                    </div>
                    <span class="p-3 bg-amber-50 dark:bg-amber-950/30 text-amber-600 rounded-xl"><i class="bi bi-check-square-fill text-xl"></i></span>
                </div>
                <div class="flex items-center gap-2 mt-4 text-xs text-amber-600 font-medium">
                    <i class="bi bi-dash-circle"></i>
                    <span>Stable exam boards</span>
                </div>
            </div>

            <!-- Metric Card 4 -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm hover:shadow-md transition-all">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Platform Disk Usage</p>
                        <h3 class="text-2xl font-bold mt-2">34.2 GB</h3>
                    </div>
                    <span class="p-3 bg-rose-50 dark:bg-rose-950/30 text-rose-600 rounded-xl"><i class="bi bi-hdd-network-fill text-xl"></i></span>
                </div>
                <div class="flex items-center gap-2 mt-4 text-xs text-slate-500 font-medium">
                    <i class="bi bi-clock-history"></i>
                    <span>Daily automatic compression</span>
                </div>
            </div>
        </section>

        <!-- System Status & Activity Widgets -->
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Analytics Chart Frame -->
            <div class="lg:col-span-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm">
                <h4 class="text-lg font-bold mb-1">Ebook Library Downloads Analysis</h4>
                <p class="text-xs text-slate-400 mb-6">Realtime visitor stats synchronizations</p>
                <div class="h-64 flex items-center justify-content-center bg-slate-50 dark:bg-slate-950/50 rounded-xl border border-dashed border-slate-200 dark:border-slate-850">
                    <div class="text-center">
                        <i class="bi bi-graph-up text-3xl text-slate-400"></i>
                        <p class="text-sm text-slate-500 mt-2">Dynamic visual data plots logging live...</p>
                    </div>
                </div>
            </div>

            <!-- System Node Health -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm">
                <h4 class="text-lg font-bold mb-1">System Health</h4>
                <p class="text-xs text-slate-400 mb-6">Core system services metrics</p>
                <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                    <li class="py-3 flex justify-between items-center">
                        <span class="text-sm font-medium">Database Node</span>
                        <span class="text-xs font-semibold px-2.5 py-1 bg-emerald-100 dark:bg-emerald-950/30 text-emerald-600 rounded-full">ACTIVE</span>
                    </li>
                    <li class="py-3 flex justify-between items-center">
                        <span class="text-sm font-medium">Object Caching</span>
                        <span class="text-xs font-semibold px-2.5 py-1 bg-emerald-100 dark:bg-emerald-950/30 text-emerald-600 rounded-full">ACTIVE</span>
                    </li>
                    <li class="py-3 flex justify-between items-center">
                        <span class="text-sm font-medium">SSL Handshakes</span>
                        <span class="text-xs font-semibold px-2.5 py-1 bg-blue-100 dark:bg-blue-950/30 text-blue-600 rounded-full">SECURE</span>
                    </li>
                    <li class="py-3 flex justify-between items-center">
                        <span class="text-sm font-medium">Admin Authorization</span>
                        <span class="text-xs font-semibold px-2.5 py-1 bg-blue-100 dark:bg-blue-950/30 text-blue-600 rounded-full">ENFORCED</span>
                    </li>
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

    // Load saved preferences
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
