<?php
/**
 * AI Facebook Post Generator - Custom Sidebar Menu
 */
?>
<aside class="w-64 bg-slate-900 text-white min-h-screen flex flex-col transition-all duration-300 shadow-lg border-r border-slate-800">
    <div class="p-5 flex items-center gap-3 border-b border-slate-800">
        <div class="bg-primary/20 text-primary p-2.5 rounded-xl">
            <i class="bi bi-robot fs-4"></i>
        </div>
        <div>
            <h5 class="font-bold text-white tracking-wider text-sm mb-0">AI Post Generator</h5>
            <span class="font-mono text-slate-500" style="font-size: 0.7rem;">ADMIN DASHBOARD</span>
        </div>
    </div>

    <div class="flex-1 px-4 py-4 overflow-y-auto">
        <ul class="space-y-1">
            <li>
                <a href="/admin/index.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white transition-all text-sm">
                    <i class="bi bi-speedometer2 text-lg"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="/admin/generate.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white transition-all text-sm">
                    <i class="bi bi-magic text-lg"></i>
                    <span>Generate Post</span>
                </a>
            </li>
            <li>
                <a href="/admin/history.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white transition-all text-sm">
                    <i class="bi bi-journal-text text-lg"></i>
                    <span>History Logs</span>
                </a>
            </li>
            <li>
                <a href="/admin/prompts.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white transition-all text-sm">
                    <i class="bi bi-pencil-square text-lg"></i>
                    <span>Prompt Manager</span>
                </a>
            </li>
            <li>
                <a href="/admin/facebook.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white transition-all text-sm">
                    <i class="bi bi-facebook text-lg"></i>
                    <span>Facebook Accounts</span>
                </a>
            </li>
            <li>
                <a href="/admin/users.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white transition-all text-sm">
                    <i class="bi bi-people text-lg"></i>
                    <span>User Accounts</span>
                </a>
            </li>
            <li>
                <a href="/admin/api_settings.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white transition-all text-sm">
                    <i class="bi bi-key text-lg"></i>
                    <span>API Settings</span>
                </a>
            </li>
            <li>
                <a href="/admin/settings.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white transition-all text-sm">
                    <i class="bi bi-sliders text-lg"></i>
                    <span>Website Settings</span>
                </a>
            </li>
            <li>
                <a href="/admin/logs.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white transition-all text-sm">
                    <i class="bi bi-activity text-lg"></i>
                    <span>System Logs</span>
                </a>
            </li>
            <li>
                <a href="/admin/backups.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white transition-all text-sm">
                    <i class="bi bi-database-fill-up text-lg"></i>
                    <span>Backups</span>
                </a>
            </li>
            <li class="border-t border-slate-800 mt-5 pt-4">
                <a href="/auth.php?action=logout" class="flex items-center gap-3 px-4 py-3 rounded-xl text-red-400 hover:bg-red-950/30 transition-all text-sm">
                    <i class="bi bi-box-arrow-right text-lg"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </div>
</aside>
