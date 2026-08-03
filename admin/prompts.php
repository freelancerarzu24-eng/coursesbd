<?php
/**
 * AI Facebook Post Generator - Prompt Manager configuration page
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

// Handle changes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::validateToken($_POST['csrf_token'] ?? '')) {
        die("Security Error: CSRF token mismatch.");
    }

    $id = (int)($_POST['id'] ?? 0);
    $system_prompt = trim($_POST['system_prompt'] ?? '');
    $default_cta = trim($_POST['default_cta'] ?? '');
    $default_hashtags = trim($_POST['default_hashtags'] ?? '');
    $emoji_style = trim($_POST['emoji_style'] ?? 'rich');

    if ($id > 0 && !empty($system_prompt)) {
        $stmtUpdate = $db->prepare("UPDATE prompt_templates SET
            system_prompt = ?,
            default_cta = ?,
            default_hashtags = ?,
            emoji_style = ?,
            updated_at = CURRENT_TIMESTAMP
            WHERE id = ?");
        $stmtUpdate->execute([$system_prompt, $default_cta, $default_hashtags, $emoji_style, $id]);

        $stmtLog = $db->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'Update Prompt', ?)");
        $stmtLog->execute([$_SESSION['user_id'], "Updated configuration prompt guidelines for template ID: {$id}"]);
        $msg = "Prompt Template settings saved successfully!";
    }
}

// Fetch all style templates
$stmt = $db->query("SELECT * FROM prompt_templates ORDER BY id ASC");
$templates = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prompt Manager - AI Post Generator</title>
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
                <h1 class="text-3xl font-extrabold tracking-tight">Prompt Manager</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Configure systemic instructions, hashtag bundles, CTA prompts and style guidelines</p>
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

        <!-- List Prompt Configurations Grid -->
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <?php foreach ($templates as $template): ?>
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm space-y-4">
                    <div class="flex justify-between items-center border-b border-slate-100 dark:border-slate-850 pb-3">
                        <h3 class="font-extrabold text-base text-primary dark:text-blue-400 flex items-center gap-2">
                            <i class="bi bi-cpu"></i> Style: <?php echo htmlspecialchars($template['style']); ?>
                        </h3>
                        <span class="text-[10px] text-slate-400 font-mono">Last Update: <?php echo htmlspecialchars($template['updated_at']); ?></span>
                    </div>

                    <form method="POST" action="prompts.php" class="space-y-4">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="id" value="<?php echo $template['id']; ?>">

                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase mb-1.5">AI System Guidelines / Prompt</label>
                            <textarea name="system_prompt" rows="4" class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs font-medium focus:ring-2 focus:ring-primary" required><?php echo htmlspecialchars($template['system_prompt']); ?></textarea>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-400 uppercase mb-1.5">Default CTA Phrase</label>
                                <input type="text" name="default_cta" value="<?php echo htmlspecialchars($template['default_cta']); ?>" class="w-full px-4 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs font-medium">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-400 uppercase mb-1.5 font-sans">Default Hashtags Bundle</label>
                                <input type="text" name="default_hashtags" value="<?php echo htmlspecialchars($template['default_hashtags']); ?>" class="w-full px-4 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs font-medium">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase mb-1.5">Emoji Frequency Mode</label>
                            <select name="emoji_style" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs font-semibold">
                                <option value="rich" <?php echo $template['emoji_style'] === 'rich' ? 'selected' : ''; ?>>Rich / Creative Emojis (Many Emojis)</option>
                                <option value="moderate" <?php echo $template['emoji_style'] === 'moderate' ? 'selected' : ''; ?>>Moderate Emojis</option>
                                <option value="minimal" <?php echo $template['emoji_style'] === 'minimal' ? 'selected' : ''; ?>>Minimalist Emojis (Few Emojis)</option>
                                <option value="none" <?php echo $template['emoji_style'] === 'none' ? 'selected' : ''; ?>>No Emojis (Plain Text Formal)</option>
                            </select>
                        </div>

                        <div class="flex justify-end pt-2 border-t border-slate-100 dark:border-slate-850">
                            <button type="submit" class="px-5 py-2 bg-slate-800 dark:bg-slate-700 hover:bg-slate-750 text-white text-xs font-bold rounded-xl transition-all shadow-sm">
                                Save Guidelines
                            </button>
                        </div>
                    </form>
                </div>
            <?php endforeach; ?>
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
