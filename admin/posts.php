<?php
/**
 * Admin Panel - Post suggestions management using modern Tailwind CSS
 */

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';

use Classes\Auth;
use Classes\Security;
use Classes\Database;

session_start();

// Enforce admin permission
Auth::requireRole(['admin', 'editor']);

$db = Database::getInstance();
$error = '';
$success = '';

$action = $_GET['action'] ?? 'list';
$edit_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle Delete Action
if ($action === 'delete' && $edit_id > 0) {
    if (!Security::validateCsrf($_GET['csrf_token'] ?? '')) {
        $error = "CSRF Token mismatch or expired.";
    } else {
        try {
            $stmt = $db->prepare("DELETE FROM posts WHERE id = ?");
            $stmt->execute([$edit_id]);
            $success = "Post successfully deleted.";
            header("Location: posts.php?success=" . urlencode($success));
            exit;
        } catch (\Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Handle Form Submission (Add/Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::validateCsrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF Token mismatch or expired.";
    } else {
        $title = trim($_POST['title'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $excerpt = trim($_POST['excerpt'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0);
        $post_type = $_POST['post_type'] ?? 'post';
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;
        $is_premium = isset($_POST['is_premium']) ? 1 : 0;
        $tags = trim($_POST['tags'] ?? '');
        $reading_time = (int)($_POST['reading_time'] ?? 5);

        if (empty($title) || empty($slug) || empty($content)) {
            $error = "Title, Slug, and Content cannot be empty.";
        } else {
            try {
                if ($edit_id > 0) {
                    // Update
                    $stmt = $db->prepare("UPDATE posts SET title = ?, slug = ?, content = ?, excerpt = ?, category_id = ?, post_type = ?, is_featured = ?, is_premium = ?, tags = ?, reading_time = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $stmt->execute([$title, $slug, $content, $excerpt, $category_id, $post_type, $is_featured, $is_premium, $tags, $reading_time, $edit_id]);
                    $success = "Booklet updated successfully.";
                } else {
                    // Create
                    $stmt = $db->prepare("INSERT INTO posts (title, slug, content, excerpt, author_id, category_id, post_type, is_featured, is_premium, tags, reading_time) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$title, $slug, $content, $excerpt, $_SESSION['user_id'], $category_id, $post_type, $is_featured, $is_premium, $tags, $reading_time]);
                    $success = "Booklet suggestion added successfully.";
                }
                header("Location: posts.php?success=" . urlencode($success));
                exit;
            } catch (\Exception $e) {
                $error = "Error: " . $e->getMessage();
            }
        }
    }
}

// Get post data if in edit mode
$post_data = null;
if ($action === 'edit' && $edit_id > 0) {
    $stmt = $db->prepare("SELECT * FROM posts WHERE id = ?");
    $stmt->execute([$edit_id]);
    $post_data = $stmt->fetch();
}

// Fetch all categories for selection
$categories = $db->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();

// Fetch posts list
$posts = $db->query("SELECT p.*, c.name AS category_name, u.username AS author_name FROM posts p LEFT JOIN categories c ON p.category_id = c.id LEFT JOIN users u ON p.author_id = u.id ORDER BY p.id DESC")->fetchAll();

$csrf_token = Security::csrfToken();
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courses BD Admin - Manage Suggestion Booklets</title>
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
        <!-- Success/Error Notifications -->
        <?php if (isset($_GET['success'])): ?>
            <div class="mb-6 p-4 bg-emerald-100 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-400 rounded-xl border border-emerald-200 dark:border-emerald-900 flex justify-between items-center">
                <span><?php echo htmlspecialchars($_GET['success']); ?></span>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="mb-6 p-4 bg-rose-100 dark:bg-rose-950/30 text-rose-700 dark:text-rose-400 rounded-xl border border-rose-200 dark:border-rose-900">
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($action === 'list'): ?>
            <!-- Manage Posts List -->
            <header class="flex flex-col md:flex-row justify-between items-start md:items-center pb-6 mb-8 border-b border-slate-200 dark:border-slate-800">
                <div>
                    <h1 class="text-3xl font-extrabold tracking-tight">Suggestion Booklets</h1>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Create, publish and revise chapter-wise exam suggestions</p>
                </div>
                <a href="posts.php?action=add" class="mt-4 md:mt-0 px-5 py-2.5 bg-primary text-white text-sm font-semibold rounded-xl hover:bg-blue-700 transition-all shadow-md">
                    <i class="bi bi-plus-circle me-2"></i>Add New Post
                </a>
            </header>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-950 text-slate-400 text-xs font-semibold uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                                <th class="p-4">ID</th>
                                <th class="p-4">Title / Slug</th>
                                <th class="p-4">Category</th>
                                <th class="p-4">Type</th>
                                <th class="p-4">Author</th>
                                <th class="p-4">Reading Time</th>
                                <th class="p-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <?php if (empty($posts)): ?>
                                <tr>
                                    <td colspan="7" class="p-8 text-center text-slate-400 dark:text-slate-500">No suggestion booklets published yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($posts as $pst): ?>
                                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-950/20 transition-colors">
                                        <td class="p-4 text-sm font-medium"><?php echo $pst['id']; ?></td>
                                        <td class="p-4">
                                            <div class="font-bold text-slate-800 dark:text-slate-100"><?php echo htmlspecialchars($pst['title']); ?></div>
                                            <div class="text-xs text-slate-400 dark:text-slate-500 font-mono mt-0.5">/post.php?slug=<?php echo htmlspecialchars($pst['slug']); ?></div>
                                        </td>
                                        <td class="p-4">
                                            <span class="px-2.5 py-1 text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 rounded-full">
                                                <?php echo htmlspecialchars($pst['category_name'] ?? 'General'); ?>
                                            </span>
                                        </td>
                                        <td class="p-4">
                                            <span class="px-2.5 py-1 text-xs font-semibold bg-blue-50 dark:bg-blue-950/30 text-blue-600 dark:text-blue-400 rounded-full capitalize">
                                                <?php echo htmlspecialchars($pst['post_type']); ?>
                                            </span>
                                        </td>
                                        <td class="p-4 text-sm"><?php echo htmlspecialchars($pst['author_name'] ?? 'Admin'); ?></td>
                                        <td class="p-4 text-sm text-slate-500 dark:text-slate-400"><?php echo (int)$pst['reading_time']; ?> mins</td>
                                        <td class="p-4 text-right">
                                            <div class="inline-flex gap-2">
                                                <a href="posts.php?action=edit&id=<?php echo $pst['id']; ?>" class="p-2 bg-slate-100 dark:bg-slate-800 hover:bg-primary hover:text-white dark:hover:bg-primary text-slate-600 dark:text-slate-300 rounded-lg transition-colors">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>
                                                <a href="posts.php?action=delete&id=<?php echo $pst['id']; ?>&csrf_token=<?php echo $csrf_token; ?>" class="p-2 bg-slate-100 dark:bg-slate-800 hover:bg-rose-600 hover:text-white dark:hover:bg-rose-600 text-slate-600 dark:text-slate-300 rounded-lg transition-colors" onclick="return confirm('Are you sure you want to delete this booklet suggestion?');">
                                                    <i class="bi bi-trash3-fill"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php else: ?>
            <!-- Add or Edit Post -->
            <header class="pb-6 mb-8 border-b border-slate-200 dark:border-slate-800">
                <h1 class="text-3xl font-extrabold tracking-tight"><?php echo $action === 'edit' ? 'Edit Suggestion Booklet' : 'Add New Suggestion Booklet'; ?></h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Design rich learning resources using HTML5 markup editor</p>
            </header>

            <form method="POST" action="posts.php?action=<?php echo $action; ?>&id=<?php echo $edit_id; ?>" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm space-y-4">
                        <div>
                            <label class="block text-sm font-semibold mb-2 text-slate-600 dark:text-slate-400">Booklet Title</label>
                            <input type="text" name="title" id="postTitle" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all text-slate-800 dark:text-slate-100" value="<?php echo htmlspecialchars($post_data['title'] ?? ''); ?>" required oninput="generateSlug()">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2 text-slate-600 dark:text-slate-400">Url Slug Editor</label>
                            <input type="text" name="slug" id="postSlug" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all text-slate-800 dark:text-slate-100" value="<?php echo htmlspecialchars($post_data['slug'] ?? ''); ?>" required>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2 text-slate-600 dark:text-slate-400">Short Excerpt Summary</label>
                            <textarea name="excerpt" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all text-slate-800 dark:text-slate-100" rows="2"><?php echo htmlspecialchars($post_data['excerpt'] ?? ''); ?></textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2 text-slate-600 dark:text-slate-400">Content Text Editor (HTML Allowed)</label>
                            <textarea name="content" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all font-mono text-sm text-slate-800 dark:text-slate-100" rows="12" required><?php echo htmlspecialchars($post_data['content'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm space-y-4">
                        <h3 class="text-sm font-bold uppercase tracking-wider text-slate-400 mb-3"><i class="bi bi-tags-fill me-2"></i>Publishing Settings</h3>

                        <div>
                            <label class="block text-sm font-semibold mb-2 text-slate-600 dark:text-slate-400">Target Category</label>
                            <select name="category_id" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl text-slate-800 dark:text-slate-100">
                                <option value="0">Uncategorized</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo ((int)($post_data['category_id'] ?? 0) === (int)$cat['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold mb-2 text-slate-600 dark:text-slate-400">Content Format Type</label>
                            <select name="post_type" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl text-slate-800 dark:text-slate-100">
                                <option value="post" <?php echo ($post_data['post_type'] ?? '') === 'post' ? 'selected' : ''; ?>>Suggestion Booklet</option>
                                <option value="routine" <?php echo ($post_data['post_type'] ?? '') === 'routine' ? 'selected' : ''; ?>>Exam Routine</option>
                                <option value="scholarship" <?php echo ($post_data['post_type'] ?? '') === 'scholarship' ? 'selected' : ''; ?>>Scholarship Info</option>
                                <option value="circular" <?php echo ($post_data['post_type'] ?? '') === 'circular' ? 'selected' : ''; ?>>Job Circular</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold mb-2 text-slate-600 dark:text-slate-400">Estimate Reading Time (mins)</label>
                            <input type="number" name="reading_time" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl text-slate-800 dark:text-slate-100" value="<?php echo htmlspecialchars($post_data['reading_time'] ?? '5'); ?>" min="1">
                        </div>

                        <div>
                            <label class="block text-sm font-semibold mb-2 text-slate-600 dark:text-slate-400">Tags (Comma separated)</label>
                            <input type="text" name="tags" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl text-slate-800 dark:text-slate-100" value="<?php echo htmlspecialchars($post_data['tags'] ?? ''); ?>" placeholder="HSC, Prep, Physics">
                        </div>

                        <div class="flex items-center justify-between p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl">
                            <label class="text-sm font-semibold text-slate-600 dark:text-slate-400" for="isFeaturedSwitch">Featured Content</label>
                            <input type="checkbox" name="is_featured" class="w-5 h-5 accent-primary" id="isFeaturedSwitch" <?php echo !empty($post_data['is_featured']) ? 'checked' : ''; ?>>
                        </div>

                        <div class="flex items-center justify-between p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-xl">
                            <label class="text-sm font-semibold text-amber-500" for="isPremiumSwitch"><i class="bi bi-star-fill me-1"></i>Premium Restricted</label>
                            <input type="checkbox" name="is_premium" class="w-5 h-5 accent-amber-500" id="isPremiumSwitch" <?php echo !empty($post_data['is_premium']) ? 'checked' : ''; ?>>
                        </div>
                    </div>

                    <button type="submit" class="w-full py-3 bg-primary text-white font-bold rounded-xl hover:bg-blue-700 shadow-md transition-colors">
                        <i class="bi bi-cloud-arrow-up-fill me-2"></i>Publish Suggestion
                    </button>
                    <a href="posts.php" class="block w-full py-3 text-center bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 font-bold rounded-xl transition-colors">
                        Cancel
                    </a>
                </div>
            </form>
            <script>
                function generateSlug() {
                    const title = document.getElementById('postTitle').value;
                    const slug = title.toLowerCase()
                        .replace(/[^a-z0-9\s-]/g, '')
                        .replace(/\s+/g, '-')
                        .replace(/-+/g, '-');
                    document.getElementById('postSlug').value = slug;
                }
            </script>
        <?php endif; ?>
    </main>
</div>

</body>
</html>
