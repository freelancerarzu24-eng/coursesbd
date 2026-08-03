<?php
/**
 * AI Facebook Post Generator - Website System Configurations Page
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

// Handle configurations update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::validateToken($_POST['csrf_token'] ?? '')) {
        die("Security Error: CSRF Token mismatch.");
    }

    App::updateSetting('site_name', trim($_POST['site_name'] ?? 'AI Facebook Post Generator'));
    App::updateSetting('site_url', trim($_POST['site_url'] ?? 'http://localhost:8000'));
    App::updateSetting('timezone', trim($_POST['timezone'] ?? 'Asia/Dhaka'));
    App::updateSetting('language', trim($_POST['language'] ?? 'en'));

    App::updateSetting('primary_color', trim($_POST['primary_color'] ?? '#2563EB'));
    App::updateSetting('secondary_color', trim($_POST['secondary_color'] ?? '#14B8A6'));
    App::updateSetting('accent_color', trim($_POST['accent_color'] ?? '#F59E0B'));

    App::updateSetting('smtp_host', trim($_POST['smtp_host'] ?? ''));
    App::updateSetting('smtp_port', trim($_POST['smtp_port'] ?? '587'));
    App::updateSetting('smtp_user', trim($_POST['smtp_user'] ?? ''));
    App::updateSetting('smtp_pass', trim($_POST['smtp_pass'] ?? ''));
    App::updateSetting('smtp_secure', trim($_POST['smtp_secure'] ?? 'tls'));

    $stmtLog = $db->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'Update Settings', ?)");
    $stmtLog->execute([$_SESSION['user_id'], "Updated global website & SMTP configurations"]);
    $msg = "Global System configurations saved successfully!";
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Global Settings - AI Post Generator</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: '<?php echo htmlspecialchars(App::getSetting('primary_color', '#2563EB')); ?>',
                        secondary: '<?php echo htmlspecialchars(App::getSetting('secondary_color', '#14B8A6')); ?>',
                        accent: '<?php echo htmlspecialchars(App::getSetting('accent_color', '#F59E0B')); ?>',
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
                <h1 class="text-3xl font-extrabold tracking-tight">Website Settings</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Configure global platform options, themes, colors, and SMTP routing logs</p>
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

        <form method="POST" action="settings.php" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm space-y-6 max-w-4xl">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

            <!-- Section 1: General Info -->
            <div class="space-y-4">
                <h3 class="text-base font-bold text-primary dark:text-blue-400 border-b pb-2"><i class="bi bi-info-circle me-1"></i> General Identity Options</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Website Name</label>
                        <input type="text" name="site_name" value="<?php echo htmlspecialchars(App::getSetting('site_name', 'AI Facebook Post Generator')); ?>" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border text-sm" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Site Base URL</label>
                        <input type="url" name="site_url" value="<?php echo htmlspecialchars(App::getSetting('site_url', 'http://localhost:8000')); ?>" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border text-sm" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Default Timezone</label>
                        <select name="timezone" class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border text-sm">
                            <option value="Asia/Dhaka" <?php echo App::getSetting('timezone') === 'Asia/Dhaka' ? 'selected' : ''; ?>>Asia/Dhaka (Bangladesh Standard Time GMT+6)</option>
                            <option value="UTC" <?php echo App::getSetting('timezone') === 'UTC' ? 'selected' : ''; ?>>UTC</option>
                            <option value="America/New_York" <?php echo App::getSetting('timezone') === 'America/New_York' ? 'selected' : ''; ?>>America/New_York</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">System Language</label>
                        <select name="language" class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border text-sm">
                            <option value="en" <?php echo App::getSetting('language') === 'en' ? 'selected' : ''; ?>>English</option>
                            <option value="bn" <?php echo App::getSetting('language') === 'bn' ? 'selected' : ''; ?>>Bangla</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Section 2: Branding Colors -->
            <div class="space-y-4 pt-4 border-t border-slate-100 dark:border-slate-850">
                <h3 class="text-base font-bold text-secondary dark:text-teal-400 border-b pb-2"><i class="bi bi-palette me-1"></i> Custom Branding Colors</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Primary Branding Color</label>
                        <input type="color" name="primary_color" value="<?php echo htmlspecialchars(App::getSetting('primary_color', '#2563EB')); ?>" class="w-full h-10 rounded-xl bg-slate-50 border cursor-pointer">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Secondary Branding Color</label>
                        <input type="color" name="secondary_color" value="<?php echo htmlspecialchars(App::getSetting('secondary_color', '#14B8A6')); ?>" class="w-full h-10 rounded-xl bg-slate-50 border cursor-pointer">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Accent Branding Color</label>
                        <input type="color" name="accent_color" value="<?php echo htmlspecialchars(App::getSetting('accent_color', '#F59E0B')); ?>" class="w-full h-10 rounded-xl bg-slate-50 border cursor-pointer">
                    </div>
                </div>
            </div>

            <!-- Section 3: SMTP Settings -->
            <div class="space-y-4 pt-4 border-t border-slate-100 dark:border-slate-850">
                <h3 class="text-base font-bold text-accent dark:text-amber-400 border-b pb-2"><i class="bi bi-envelope me-1"></i> SMTP Server Mail Configurations</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">SMTP Server Host</label>
                        <input type="text" name="smtp_host" value="<?php echo htmlspecialchars(App::getSetting('smtp_host', '')); ?>" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border text-sm" placeholder="smtp.mailtrap.io">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Server Port</label>
                        <input type="text" name="smtp_port" value="<?php echo htmlspecialchars(App::getSetting('smtp_port', '587')); ?>" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border text-sm" placeholder="587">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">User name</label>
                        <input type="text" name="smtp_user" value="<?php echo htmlspecialchars(App::getSetting('smtp_user', '')); ?>" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border text-sm" placeholder="e.g. key_address">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Private Password</label>
                        <input type="password" name="smtp_pass" value="<?php echo htmlspecialchars(App::getSetting('smtp_pass', '')); ?>" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border text-sm" placeholder="••••••••">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Mail Security</label>
                        <select name="smtp_secure" class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border text-sm">
                            <option value="tls" <?php echo App::getSetting('smtp_secure') === 'tls' ? 'selected' : ''; ?>>TLS / STARTTLS encryption (Enforced)</option>
                            <option value="ssl" <?php echo App::getSetting('smtp_secure') === 'ssl' ? 'selected' : ''; ?>>SSL encryption</option>
                            <option value="none" <?php echo App::getSetting('smtp_secure') === 'none' ? 'selected' : ''; ?>>Unencrypted (None)</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-4 border-t border-slate-100 dark:border-slate-850">
                <button type="submit" class="px-6 py-2.5 bg-primary text-white text-sm font-semibold rounded-xl hover:bg-blue-700 transition-all shadow-md">
                    Save Global System Parameters
                </button>
            </div>
        </form>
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
