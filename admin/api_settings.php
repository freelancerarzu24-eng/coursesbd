<?php
/**
 * AI Facebook Post Generator - AI API Providers Configurations Page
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

    $provider = trim($_POST['ai_provider'] ?? 'mock');
    $openai_key = trim($_POST['openai_api_key'] ?? '');
    $gemini_key = trim($_POST['gemini_api_key'] ?? '');
    $openrouter_key = trim($_POST['openrouter_api_key'] ?? '');

    $openai_model = trim($_POST['openai_model'] ?? 'gpt-4o-mini');
    $gemini_model = trim($_POST['gemini_model'] ?? 'gemini-1.5-flash');
    $openrouter_model = trim($_POST['openrouter_model'] ?? 'meta-llama/llama-3-8b-instruct:free');

    App::updateSetting('ai_provider', $provider);
    App::updateSetting('openai_api_key', $openai_key);
    App::updateSetting('gemini_api_key', $gemini_key);
    App::updateSetting('openrouter_api_key', $openrouter_key);

    App::updateSetting('openai_model', $openai_model);
    App::updateSetting('gemini_model', $gemini_model);
    App::updateSetting('openrouter_model', $openrouter_model);

    $stmtLog = $db->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'Update API Settings', ?)");
    $stmtLog->execute([$_SESSION['user_id'], "Switched active AI provider to: {$provider}"]);
    $msg = "AI API settings and provider configuration saved successfully!";
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI API Settings - AI Post Generator</title>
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
                <h1 class="text-3xl font-extrabold tracking-tight">API Settings</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Configure artificial intelligence providers, credential keys and LLM active models</p>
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

        <form method="POST" action="api_settings.php" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm space-y-6 max-w-4xl">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase mb-2">Active AI Generation Engine</label>
                <select name="ai_provider" class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm font-semibold">
                    <option value="mock" <?php echo App::getSetting('ai_provider', 'mock') === 'mock' ? 'selected' : ''; ?>>Mock Simulator fallback (API-Key Free Sandbox Mode)</option>
                    <option value="openai" <?php echo App::getSetting('ai_provider', 'mock') === 'openai' ? 'selected' : ''; ?>>OpenAI API (GPT-4o / GPT-4o-mini)</option>
                    <option value="gemini" <?php echo App::getSetting('ai_provider', 'mock') === 'gemini' ? 'selected' : ''; ?>>Google Gemini API (Gemini-1.5-flash / Gemini-1.5-pro)</option>
                    <option value="openrouter" <?php echo App::getSetting('ai_provider', 'mock') === 'openrouter' ? 'selected' : ''; ?>>OpenRouter API (Access Llama, Mistral, Anthropic)</option>
                </select>
                <p class="text-[10px] text-slate-400 mt-1.5">When sandbox keys are empty, fallback mock generates fully authentic Bangla & English captions without making real HTTP charges.</p>
            </div>

            <!-- Provider Parameters Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 border-t border-slate-100 dark:border-slate-850 pt-6">
                <!-- OpenAI -->
                <div class="space-y-3 p-4 bg-slate-50 dark:bg-slate-950/40 rounded-xl border">
                    <h3 class="font-bold text-sm text-primary flex items-center gap-2"><i class="bi bi-circle"></i> OpenAI Integration</h3>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">API Private Key</label>
                        <input type="password" name="openai_api_key" value="<?php echo htmlspecialchars(App::getSetting('openai_api_key', '')); ?>" class="w-full px-3 py-2 rounded-lg bg-white dark:bg-slate-900 border text-xs" placeholder="sk-proj-...">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Active Model</label>
                        <input type="text" name="openai_model" value="<?php echo htmlspecialchars(App::getSetting('openai_model', 'gpt-4o-mini')); ?>" class="w-full px-3 py-2 rounded-lg bg-white dark:bg-slate-900 border text-xs">
                    </div>
                </div>

                <!-- Google Gemini -->
                <div class="space-y-3 p-4 bg-slate-50 dark:bg-slate-950/40 rounded-xl border">
                    <h3 class="font-bold text-sm text-[#14B8A6] flex items-center gap-2"><i class="bi bi-gem"></i> Google Gemini Integration</h3>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">API Private Key</label>
                        <input type="password" name="gemini_api_key" value="<?php echo htmlspecialchars(App::getSetting('gemini_api_key', '')); ?>" class="w-full px-3 py-2 rounded-lg bg-white dark:bg-slate-900 border text-xs" placeholder="AIzaSy...">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Active Model</label>
                        <input type="text" name="gemini_model" value="<?php echo htmlspecialchars(App::getSetting('gemini_model', 'gemini-1.5-flash')); ?>" class="w-full px-3 py-2 rounded-lg bg-white dark:bg-slate-900 border text-xs">
                    </div>
                </div>

                <!-- OpenRouter -->
                <div class="space-y-3 p-4 bg-slate-50 dark:bg-slate-950/40 rounded-xl border">
                    <h3 class="font-bold text-sm text-[#F59E0B] flex items-center gap-2"><i class="bi bi-router"></i> OpenRouter Integration</h3>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">API Private Key</label>
                        <input type="password" name="openrouter_api_key" value="<?php echo htmlspecialchars(App::getSetting('openrouter_api_key', '')); ?>" class="w-full px-3 py-2 rounded-lg bg-white dark:bg-slate-900 border text-xs" placeholder="sk-or-v1-...">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Active Model</label>
                        <input type="text" name="openrouter_model" value="<?php echo htmlspecialchars(App::getSetting('openrouter_model', 'meta-llama/llama-3-8b-instruct:free')); ?>" class="w-full px-3 py-2 rounded-lg bg-white dark:bg-slate-900 border text-xs">
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-4 border-t border-slate-100 dark:border-slate-850">
                <button type="submit" class="px-6 py-2.5 bg-primary text-white text-sm font-semibold rounded-xl hover:bg-blue-700 transition-all shadow-md shadow-blue-500/10">
                    Save AI Settings & Models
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
