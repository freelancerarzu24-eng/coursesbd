<?php
/**
 * AI Facebook Post Generator - History Logs (Search, Filter, Export, Delete, Edit, Duplicate)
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

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::validateToken($_POST['csrf_token'] ?? '')) {
        die("Security Error: CSRF TokenMismatch.");
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM generated_posts WHERE id = ?");
        $stmt->execute([$id]);

        $stmtLog = $db->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'Delete Post', ?)");
        $stmtLog->execute([$_SESSION['user_id'], "Deleted post record ID: {$id}"]);
        header("Location: history.php?msg=deleted");
        exit;
    } elseif ($action === 'duplicate') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $db->prepare("SELECT * FROM generated_posts WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $post = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($post) {
            $stmtInsert = $db->prepare("INSERT INTO generated_posts (
                article_url, title, description, featured_image, language, style,
                caption_short, caption_medium, caption_long, hashtags, cta, is_draft
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");

            $stmtInsert->execute([
                $post['article_url'],
                $post['title'] . " (Duplicate)",
                $post['description'],
                $post['featured_image'],
                $post['language'],
                $post['style'],
                $post['caption_short'],
                $post['caption_medium'],
                $post['caption_long'],
                $post['hashtags'],
                $post['cta']
            ]);

            $stmtLog = $db->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'Duplicate Post', ?)");
            $stmtLog->execute([$_SESSION['user_id'], "Duplicated post ID: {$id}"]);
            header("Location: history.php?msg=duplicated");
            exit;
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $cap_short = trim($_POST['caption_short'] ?? '');
        $cap_medium = trim($_POST['caption_medium'] ?? '');
        $cap_long = trim($_POST['caption_long'] ?? '');
        $hashtags = trim($_POST['hashtags'] ?? '');
        $cta = trim($_POST['cta'] ?? '');

        $stmtUpdate = $db->prepare("UPDATE generated_posts SET
            title = ?,
            caption_short = ?,
            caption_medium = ?,
            caption_long = ?,
            hashtags = ?,
            cta = ?,
            updated_at = CURRENT_TIMESTAMP
            WHERE id = ?");
        $stmtUpdate->execute([$title, $cap_short, $cap_medium, $cap_long, $hashtags, $cta, $id]);

        $stmtLog = $db->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'Edit Post', ?)");
        $stmtLog->execute([$_SESSION['user_id'], "Edited post content for ID: {$id}"]);
        header("Location: history.php?msg=updated");
        exit;
    }
}

// Search and Filter logic parameters
$search = trim($_GET['search'] ?? '');
$filterStyle = trim($_GET['style'] ?? '');
$filterLang = trim($_GET['language'] ?? '');
$filterStatus = trim($_GET['status'] ?? ''); // draft, published, scheduled

$sql = "SELECT p.*, f.page_name FROM generated_posts p LEFT JOIN facebook_accounts f ON p.facebook_account_id = f.id WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (p.title LIKE ? OR p.caption_short LIKE ? OR p.caption_medium LIKE ? OR p.caption_long LIKE ? OR p.article_url LIKE ?)";
    $searchWildcard = "%{$search}%";
    $params[] = $searchWildcard;
    $params[] = $searchWildcard;
    $params[] = $searchWildcard;
    $params[] = $searchWildcard;
    $params[] = $searchWildcard;
}

if ($filterStyle !== '') {
    $sql .= " AND p.style = ?";
    $params[] = $filterStyle;
}

if ($filterLang !== '') {
    $sql .= " AND p.language = ?";
    $params[] = $filterLang;
}

if ($filterStatus === 'draft') {
    $sql .= " AND p.is_draft = 1";
} elseif ($filterStatus === 'published') {
    $sql .= " AND p.published_at IS NOT NULL";
} elseif ($filterStatus === 'scheduled') {
    $sql .= " AND p.scheduled_at IS NOT NULL AND p.published_at IS NULL";
}

$sql .= " ORDER BY p.created_at DESC";
$stmtPosts = $db->prepare($sql);
$stmtPosts->execute($params);
$posts = $stmtPosts->fetchAll(PDO::FETCH_ASSOC);

// Handle file exports directly via GET triggers (TXT, CSV, PDF)
if (isset($_GET['export'])) {
    $format = $_GET['export'];
    if ($format === 'csv') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="posts_history.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['ID', 'Title', 'URL', 'Style', 'Language', 'Caption Short', 'Caption Medium', 'Caption Long', 'Hashtags', 'CTA', 'Created At']);
        foreach ($posts as $post) {
            fputcsv($output, [
                $post['id'], $post['title'], $post['article_url'], $post['style'], $post['language'],
                $post['caption_short'], $post['caption_medium'], $post['caption_long'], $post['hashtags'], $post['cta'], $post['created_at']
            ]);
        }
        fclose($output);
        exit;
    } elseif ($format === 'txt') {
        header('Content-Type: text/plain');
        header('Content-Disposition: attachment; filename="posts_history.txt"');
        foreach ($posts as $post) {
            echo "=========================================\n";
            echo "TITLE: " . $post['title'] . "\n";
            echo "URL: " . $post['article_url'] . "\n";
            echo "STYLE: " . $post['style'] . " | LANG: " . $post['language'] . "\n";
            echo "-----------------------------------------\n";
            echo "SHORT:\n" . $post['caption_short'] . "\n\n";
            echo "MEDIUM:\n" . $post['caption_medium'] . "\n\n";
            echo "LONG:\n" . $post['caption_long'] . "\n\n";
            echo "HASHTAGS:\n" . $post['hashtags'] . "\n\n";
            echo "CTA:\n" . $post['cta'] . "\n";
            echo "=========================================\n\n";
        }
        exit;
    } elseif ($format === 'pdf') {
        // PDF Export - HTML styled print wrapper view
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>Export PDF - Posts History</title>
            <style>
                body { font-family: sans-serif; font-size: 13px; line-height: 1.5; color: #333; margin: 40px; }
                h1 { text-align: center; color: #2563EB; margin-bottom: 30px; }
                .post { border-bottom: 2px solid #ddd; padding-bottom: 20px; margin-bottom: 25px; page-break-inside: avoid; }
                .post-title { font-size: 16px; font-weight: bold; color: #111; margin-bottom: 4px; }
                .meta { font-size: 11px; color: #666; margin-bottom: 15px; }
                .section { margin-bottom: 10px; }
                .label { font-weight: bold; color: #444; }
                @media print {
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="no-print" style="text-align: right; margin-bottom: 20px;">
                <button onclick="window.print()" style="padding: 8px 16px; background: #2563EB; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">Print / Save as PDF</button>
            </div>
            <h1>AI Facebook Post Generator - History Records Report</h1>
            <?php foreach ($posts as $post): ?>
                <div class="post">
                    <div class="post-title"><?php echo htmlspecialchars($post['title']); ?></div>
                    <div class="meta">URL: <?php echo htmlspecialchars($post['article_url']); ?> | Style: <?php echo htmlspecialchars($post['style']); ?> | Language: <?php echo htmlspecialchars($post['language']); ?></div>

                    <div class="section"><span class="label">Caption (Medium):</span><br><?php echo nl2br(htmlspecialchars($post['caption_medium'])); ?></div>
                    <div class="section"><span class="label">Hashtags:</span> <?php echo htmlspecialchars($post['hashtags']); ?></div>
                    <div class="section"><span class="label">CTA:</span> <?php echo htmlspecialchars($post['cta']); ?></div>
                </div>
            <?php endforeach; ?>
        </body>
        </html>
        <?php
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post Generation History - AI Post Generator</title>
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
                <h1 class="text-3xl font-extrabold tracking-tight">History Logs</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Audit, modify, and publish previously compiled creative captions</p>
            </div>

            <div class="flex items-center gap-3 mt-4 md:mt-0">
                <button id="themeToggle" class="p-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors shadow-sm">
                    <i id="themeIcon" class="bi bi-moon-stars-fill text-slate-600 dark:text-slate-300"></i>
                </button>
            </div>
        </header>

        <!-- Search & Filter Controls Panel -->
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm mb-8">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-4 lg:grid-cols-5 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Search term</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 focus:outline-none focus:ring-2 focus:ring-primary text-sm" placeholder="Title, url or content keyword...">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Style</label>
                    <select name="style" class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 focus:outline-none text-sm">
                        <option value="">All Styles</option>
                        <option value="Professional" <?php echo $filterStyle === 'Professional' ? 'selected' : ''; ?>>Professional</option>
                        <option value="News" <?php echo $filterStyle === 'News' ? 'selected' : ''; ?>>News</option>
                        <option value="Casual" <?php echo $filterStyle === 'Casual' ? 'selected' : ''; ?>>Casual</option>
                        <option value="Marketing" <?php echo $filterStyle === 'Marketing' ? 'selected' : ''; ?>>Marketing</option>
                        <option value="Promotional" <?php echo $filterStyle === 'Promotional' ? 'selected' : ''; ?>>Promotional</option>
                        <option value="Viral Style" <?php echo $filterStyle === 'Viral Style' ? 'selected' : ''; ?>>Viral Style</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Language</label>
                    <select name="language" class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 focus:outline-none text-sm">
                        <option value="">All Languages</option>
                        <option value="en" <?php echo $filterLang === 'en' ? 'selected' : ''; ?>>English</option>
                        <option value="bn" <?php echo $filterLang === 'bn' ? 'selected' : ''; ?>>Bangla</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Status</label>
                    <select name="status" class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 focus:outline-none text-sm">
                        <option value="">All Statuses</option>
                        <option value="draft" <?php echo $filterStatus === 'draft' ? 'selected' : ''; ?>>Draft</option>
                        <option value="published" <?php echo $filterStatus === 'published' ? 'selected' : ''; ?>>Published</option>
                        <option value="scheduled" <?php echo $filterStatus === 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 py-2.5 bg-primary text-white text-sm font-semibold rounded-xl hover:bg-blue-700 transition-all flex items-center justify-center gap-1.5 shadow-sm">
                        <i class="bi bi-filter"></i> Filter
                    </button>
                    <a href="history.php" class="p-2.5 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 rounded-xl transition-all" title="Clear Filters">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </section>

        <!-- Export & Options bar -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
            <h3 class="font-bold text-lg">Stored Post History (<?php echo count($posts); ?> entries)</h3>
            <div class="flex flex-wrap items-center gap-2">
                <a href="?export=txt&search=<?php echo urlencode($search); ?>&style=<?php echo urlencode($filterStyle); ?>&language=<?php echo urlencode($filterLang); ?>&status=<?php echo urlencode($filterStatus); ?>" class="px-4 py-2 bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-xs font-semibold hover:bg-slate-200 transition-all">
                    <i class="bi bi-filetype-txt text-blue-500 mr-1"></i> Export TXT
                </a>
                <a href="?export=csv&search=<?php echo urlencode($search); ?>&style=<?php echo urlencode($filterStyle); ?>&language=<?php echo urlencode($filterLang); ?>&status=<?php echo urlencode($filterStatus); ?>" class="px-4 py-2 bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-xs font-semibold hover:bg-slate-200 transition-all">
                    <i class="bi bi-file-earmark-spreadsheet text-emerald-500 mr-1"></i> Export CSV
                </a>
                <a href="?export=pdf&search=<?php echo urlencode($search); ?>&style=<?php echo urlencode($filterStyle); ?>&language=<?php echo urlencode($filterLang); ?>&status=<?php echo urlencode($filterStatus); ?>" target="_blank" class="px-4 py-2 bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-xs font-semibold hover:bg-slate-200 transition-all">
                    <i class="bi bi-file-earmark-pdf text-red-500 mr-1"></i> Export PDF Report
                </a>
            </div>
        </div>

        <!-- History Posts List Loop -->
        <section class="space-y-6">
            <?php if (empty($posts)): ?>
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-12 rounded-2xl shadow-sm text-center">
                    <i class="bi bi-journal-x text-slate-400 text-4xl mb-3 block"></i>
                    <h4 class="font-bold text-lg mb-1">No Post Stored History</h4>
                    <p class="text-sm text-slate-500">Could not find any generated posts matching active filter filters.</p>
                </div>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm hover:shadow-md transition-all space-y-4">
                        <!-- Post Header -->
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-slate-100 dark:border-slate-850 pb-4">
                            <div>
                                <h4 class="font-bold text-base text-primary dark:text-blue-400"><?php echo htmlspecialchars($post['title']); ?></h4>
                                <a href="<?php echo htmlspecialchars($post['article_url']); ?>" target="_blank" class="text-xs text-slate-400 hover:underline flex items-center gap-1 mt-0.5">
                                    <i class="bi bi-box-arrow-up-right"></i> <?php echo htmlspecialchars($post['article_url']); ?>
                                </a>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-1 bg-slate-100 dark:bg-slate-800 text-[10px] font-bold uppercase rounded-lg">Style: <?php echo htmlspecialchars($post['style']); ?></span>
                                <span class="px-2.5 py-1 bg-slate-100 dark:bg-slate-800 text-[10px] font-bold uppercase rounded-lg">Lang: <?php echo htmlspecialchars($post['language']); ?></span>

                                <?php if ($post['published_at']): ?>
                                    <span class="px-2.5 py-1 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 rounded-lg text-[10px] font-bold uppercase"><i class="bi bi-check-circle-fill mr-1"></i>Published</span>
                                <?php elseif ($post['scheduled_at']): ?>
                                    <span class="px-2.5 py-1 bg-amber-50 dark:bg-amber-950/40 text-amber-600 rounded-lg text-[10px] font-bold uppercase"><i class="bi bi-clock-history mr-1"></i>Scheduled (<?php echo htmlspecialchars($post['scheduled_at']); ?>)</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 bg-blue-50 dark:bg-blue-950/40 text-blue-600 rounded-lg text-[10px] font-bold uppercase"><i class="bi bi-pencil mr-1"></i>Draft</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Content sections -->
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                            <!-- Left media preview -->
                            <div class="lg:col-span-3">
                                <?php if ($post['featured_image']): ?>
                                    <img class="w-full h-32 object-cover rounded-xl border border-slate-200 dark:border-slate-800" src="<?php echo htmlspecialchars($post['featured_image']); ?>" onerror="this.src='/assets/img/placeholder.png';">
                                <?php else: ?>
                                    <div class="w-full h-32 bg-slate-50 dark:bg-slate-950 border border-dashed rounded-xl flex items-center justify-center text-xs text-slate-500">
                                        No Image Registered
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Right Caption preview & details -->
                            <div class="lg:col-span-9 space-y-3 text-sm">
                                <div class="bg-slate-50 dark:bg-slate-950/50 p-4 rounded-xl border border-slate-200 dark:border-slate-850">
                                    <span class="text-[10px] font-bold text-slate-400 block mb-1 uppercase">Post Caption Preview</span>
                                    <p class="text-slate-600 dark:text-slate-300 font-medium whitespace-pre-line"><?php echo htmlspecialchars($post['caption_medium'] ?: $post['caption_short']); ?></p>
                                    <div class="mt-3 text-xs text-slate-400 font-mono">
                                        <strong>Hashtags:</strong> <?php echo htmlspecialchars($post['hashtags']); ?><br>
                                        <strong>CTA:</strong> <?php echo htmlspecialchars($post['cta']); ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Action Triggers (Duplicate, Edit inline, Delete) -->
                        <div class="flex justify-end gap-2 border-t border-slate-100 dark:border-slate-850 pt-4">
                            <!-- Duplicate form trigger -->
                            <form method="POST" action="history.php" onsubmit="return confirm('Duplicate this post in draft logs?');">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                <input type="hidden" name="action" value="duplicate">
                                <input type="hidden" name="id" value="<?php echo $post['id']; ?>">
                                <button type="submit" class="px-3 py-1.5 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-xs font-bold rounded-lg flex items-center gap-1"><i class="bi bi-files"></i> Duplicate</button>
                            </form>

                            <!-- Edit inline trigger -->
                            <button onclick='openEditModal(<?php echo json_encode($post); ?>)' class="px-3 py-1.5 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-xs font-bold rounded-lg flex items-center gap-1"><i class="bi bi-pencil-square"></i> Edit Post</button>

                            <!-- Delete form trigger -->
                            <form method="POST" action="history.php" onsubmit="return confirm('Are you sure you want to permanently delete this generated post?');">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $post['id']; ?>">
                                <button type="submit" class="px-3 py-1.5 bg-red-100 dark:bg-red-950/20 text-red-600 hover:bg-red-200 rounded-lg text-xs font-bold flex items-center gap-1"><i class="bi bi-trash"></i> Delete</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>
</div>

<!-- Simple Edit Modal (Pure Tailwind/JS Overlay style) -->
<div id="editModal" class="hidden fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 w-full max-w-2xl rounded-2xl shadow-xl overflow-hidden animate-in fade-in duration-200">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center bg-slate-50 dark:bg-slate-950/50">
            <h3 class="font-bold text-lg"><i class="bi bi-pencil-square me-2 text-primary"></i>Modify Post Content</h3>
            <button onclick="closeEditModal()" class="text-slate-400 hover:text-slate-100"><i class="bi bi-x-lg"></i></button>
        </div>

        <form method="POST" action="history.php" class="p-6 space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editPostId">

            <div>
                <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Post Title Reference</label>
                <input type="text" name="title" id="editTitle" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm focus:ring-2 focus:ring-primary" required>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Caption (Short)</label>
                <textarea name="caption_short" id="editCaptionShort" rows="2" class="w-full px-4 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs focus:ring-2 focus:ring-primary"></textarea>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Caption (Medium)</label>
                <textarea name="caption_medium" id="editCaptionMedium" rows="4" class="w-full px-4 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs focus:ring-2 focus:ring-primary"></textarea>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Caption (Long)</label>
                <textarea name="caption_long" id="editCaptionLong" rows="4" class="w-full px-4 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs focus:ring-2 focus:ring-primary"></textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Hashtags</label>
                    <textarea name="hashtags" id="editHashtags" rows="2" class="w-full px-4 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs focus:ring-2 focus:ring-primary"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">CTA</label>
                    <textarea name="cta" id="editCta" rows="2" class="w-full px-4 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs focus:ring-2 focus:ring-primary"></textarea>
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t border-slate-200 dark:border-slate-800 pt-4">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-xs font-bold rounded-xl transition-all">Cancel</button>
                <button type="submit" class="px-5 py-2 bg-primary text-white text-xs font-bold rounded-xl hover:bg-blue-700 transition-all shadow-md shadow-blue-500/10">Save & Apply Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditModal(post) {
        document.getElementById('editPostId').value = post.id;
        document.getElementById('editTitle').value = post.title;
        document.getElementById('editCaptionShort').value = post.caption_short || '';
        document.getElementById('editCaptionMedium').value = post.caption_medium || '';
        document.getElementById('editCaptionLong').value = post.caption_long || '';
        document.getElementById('editHashtags').value = post.hashtags || '';
        document.getElementById('editCta').value = post.cta || '';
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
