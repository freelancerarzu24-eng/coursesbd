<?php
/**
 * AI Facebook Post Generator - Operator & User Accounts Configuration Page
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

// Handle operator updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::validateToken($_POST['csrf_token'] ?? '')) {
        die("Security Error: CSRF token mismatch.");
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $role = trim($_POST['role'] ?? 'editor');

        if (empty($username) || empty($email) || empty($password)) {
            $err = "All fields are required to register a new operator account.";
        } else {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            try {
                $stmt = $db->prepare("INSERT INTO users (username, email, password, role, is_verified) VALUES (?, ?, ?, ?, 1)");
                $stmt->execute([$username, $email, $hashed, $role]);

                $stmtLog = $db->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'Create User', ?)");
                $stmtLog->execute([$_SESSION['user_id'], "Registered user {$username} with role {$role}"]);
                $msg = "Operator account registered successfully!";
            } catch (\Exception $ex) {
                $err = "Username or Email already registered.";
            }
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $role = trim($_POST['role'] ?? 'editor');
        $password = trim($_POST['password'] ?? '');

        if ($id === (int)$_SESSION['user_id'] && $role !== 'admin') {
            $err = "You cannot revoke your own admin rights.";
        } else {
            if (!empty($password)) {
                $hashed = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $db->prepare("UPDATE users SET role = ?, password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                $stmt->execute([$role, $hashed, $id]);
            } else {
                $stmt = $db->prepare("UPDATE users SET role = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                $stmt->execute([$role, $id]);
            }

            $stmtLog = $db->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'Edit User', ?)");
            $stmtLog->execute([$_SESSION['user_id'], "Updated operator credentials/role for user ID: {$id}"]);
            $msg = "Operator account adjusted correctly.";
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$_SESSION['user_id']) {
            $err = "You cannot delete your own active operator session.";
        } else {
            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);

            $stmtLog = $db->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'Delete User', ?)");
            $stmtLog->execute([$_SESSION['user_id'], "Deleted operator ID: {$id}"]);
            $msg = "Operator removed from database records.";
        }
    }
}

// Fetch all registered users
$stmtUsers = $db->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Management - AI Post Generator</title>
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
                <h1 class="text-3xl font-extrabold tracking-tight">Operators & Users</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Manage system operators and role scopes (Admin, Editor)</p>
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
            <!-- Add User Panel -->
            <div class="lg:col-span-4">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm space-y-4">
                    <h3 class="text-lg font-bold flex items-center gap-2"><i class="bi bi-person-plus text-primary"></i>Register Operator</h3>

                    <form method="POST" action="users.php" class="space-y-4">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="action" value="create">

                        <div>
                            <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Username Identifier</label>
                            <input type="text" name="username" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm focus:ring-2 focus:ring-primary" placeholder="e.g. jules_admin" required>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Email Address</label>
                            <input type="email" name="email" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm focus:ring-2 focus:ring-primary" placeholder="jules@example.com" required>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Safe Password</label>
                            <input type="password" name="password" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm focus:ring-2 focus:ring-primary" placeholder="Min. 6 characters" required>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Assigned Role</label>
                            <select name="role" class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm">
                                <option value="admin">Admin (All system scopes)</option>
                                <option value="editor" selected>Editor (Content generator access)</option>
                            </select>
                        </div>

                        <button type="submit" class="w-full py-3 bg-primary text-white font-bold rounded-xl hover:bg-blue-700 transition-all text-sm shadow-md flex items-center justify-center gap-1.5">
                            <i class="bi bi-shield-fill-check"></i> Register Account
                        </button>
                    </form>
                </div>
            </div>

            <!-- Stored Users Catalog -->
            <div class="lg:col-span-8">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm min-h-[400px]">
                    <h3 class="text-lg font-bold mb-4 flex items-center gap-2"><i class="bi bi-people text-secondary"></i>Registered Administrators & Editors</h3>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="border-b border-slate-150 dark:border-slate-800 text-slate-400 font-semibold">
                                    <th class="py-3">User</th>
                                    <th class="py-3">Email</th>
                                    <th class="py-3">Role</th>
                                    <th class="py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-850">
                                <?php foreach ($users as $u): ?>
                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-950/50 transition-colors">
                                        <td class="py-3.5 font-bold text-slate-800 dark:text-slate-100"><?php echo htmlspecialchars($u['username']); ?></td>
                                        <td class="py-3.5 text-slate-500"><?php echo htmlspecialchars($u['email']); ?></td>
                                        <td class="py-3.5">
                                            <span class="px-2.5 py-1 text-[10px] font-bold rounded-lg uppercase <?php echo $u['role'] === 'admin' ? 'bg-blue-100 text-blue-600 dark:bg-blue-950/40' : 'bg-teal-100 text-teal-600 dark:bg-teal-950/40'; ?>">
                                                <?php echo $u['role']; ?>
                                            </span>
                                        </td>
                                        <td class="py-3.5 text-right flex justify-end gap-2">
                                            <button onclick='openEditModal(<?php echo json_encode($u); ?>)' class="p-1.5 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-600 dark:text-slate-300 rounded-lg transition-all" title="Adjust User">
                                                <i class="bi bi-pencil"></i>
                                            </button>

                                            <form method="POST" action="users.php" onsubmit="return confirm('Permanently delete this operator account?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                                <button type="submit" class="p-1.5 bg-red-50 dark:bg-red-950/20 text-red-600 hover:bg-red-100 dark:hover:bg-red-950/50 rounded-lg transition-all" title="Delete Operator">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>

<!-- Inline Edit User Overlay Modal -->
<div id="editModal" class="hidden fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 w-full max-w-md rounded-2xl shadow-xl overflow-hidden animate-in fade-in duration-200">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center bg-slate-50 dark:bg-slate-950/50">
            <h3 class="font-bold text-lg"><i class="bi bi-pencil-square me-2 text-primary"></i>Adjust Operator</h3>
            <button onclick="closeEditModal()" class="text-slate-400 hover:text-slate-100"><i class="bi bi-x-lg"></i></button>
        </div>

        <form method="POST" action="users.php" class="p-6 space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editUserId">

            <div>
                <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">User Name</label>
                <input type="text" id="editUsername" class="w-full px-4 py-2 bg-slate-100 dark:bg-slate-800 text-slate-500 rounded-xl text-sm" readonly>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Operator Role</label>
                <select name="role" id="editRole" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm">
                    <option value="admin">Admin (All system scopes)</option>
                    <option value="editor">Editor (Content generator access)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Change Password (Leave blank to keep current)</label>
                <input type="password" name="password" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm focus:ring-2 focus:ring-primary" placeholder="••••••••">
            </div>

            <div class="flex justify-end gap-2 border-t border-slate-200 dark:border-slate-800 pt-4">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-xs font-bold rounded-xl transition-all">Cancel</button>
                <button type="submit" class="px-5 py-2 bg-primary text-white text-xs font-bold rounded-xl hover:bg-blue-700 transition-all shadow-md">Apply Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditModal(user) {
        document.getElementById('editUserId').value = user.id;
        document.getElementById('editUsername').value = user.username;
        document.getElementById('editRole').value = user.role;
        document.getElementById('editModal').classList.remove('hidden');
    }

    function closeEditModal() {
        document.getElementById('editModal').classList.add('hidden');
    }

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
