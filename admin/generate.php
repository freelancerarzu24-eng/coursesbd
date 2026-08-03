<?php
/**
 * AI Facebook Post Generator - Main Post Generator & Bulk Generate Workspace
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

// Retrieve linked Facebook pages for direct publication integrations
$stmtPages = $db->query("SELECT * FROM facebook_accounts WHERE is_active = 1");
$fbAccounts = $stmtPages->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate AI Facebook Post - AI Post Generator</title>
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
                <h1 class="text-3xl font-extrabold tracking-tight">Generate Post</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Transform any web article into compelling viral social captions</p>
            </div>

            <div class="flex items-center gap-3 mt-4 md:mt-0">
                <button id="themeToggle" class="p-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors shadow-sm">
                    <i id="themeIcon" class="bi bi-moon-stars-fill text-slate-600 dark:text-slate-300"></i>
                </button>
            </div>
        </header>

        <section class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Left Workspace Input Form Panel (Cols 5) -->
            <div class="lg:col-span-5 space-y-6">
                <!-- Extraction Frame -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm">
                    <h3 class="text-lg font-bold mb-4 flex items-center gap-2"><i class="bi bi-link-45deg text-primary"></i>1. Paste Article URL</h3>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Target Article URL</label>
                            <div class="flex gap-2">
                                <input type="url" id="articleUrl" class="flex-1 px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 focus:outline-none focus:ring-2 focus:ring-primary text-sm" placeholder="https://example.com/blog-article">
                                <button id="btnFetch" class="px-4 bg-primary text-white font-semibold rounded-xl hover:bg-blue-700 transition-all text-sm flex items-center justify-center gap-2">
                                    <span id="spinnerFetch" class="hidden animate-spin inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full"></span>
                                    <span>Fetch</span>
                                </button>
                            </div>
                        </div>

                        <!-- Bulk Generation Section -->
                        <div class="border-t border-slate-150 dark:border-slate-850 pt-4 mt-4">
                            <h4 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Or Bulk Generate (Enter multiple URLs, one per line)</h4>
                            <textarea id="bulkUrls" rows="3" class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 focus:outline-none focus:ring-2 focus:ring-primary text-sm" placeholder="https://example1.com&#10;https://example2.com"></textarea>
                            <button id="btnBulkGenerate" class="w-full mt-2 py-2.5 bg-slate-800 text-white dark:bg-slate-700 font-semibold rounded-xl hover:bg-slate-750 transition-all text-sm flex items-center justify-center gap-2">
                                <span id="spinnerBulk" class="hidden animate-spin inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full"></span>
                                <span>Bulk Process All</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Webpage Metadata Preview Form -->
                <div id="metadataForm" class="hidden bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm space-y-4">
                    <h3 class="text-lg font-bold flex items-center gap-2"><i class="bi bi-file-earmark-richtext text-primary"></i>2. Review Metadata</h3>

                    <div>
                        <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Article Title</label>
                        <input type="text" id="metaTitle" class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 focus:outline-none focus:ring-2 focus:ring-primary text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Description Summary</label>
                        <textarea id="metaDesc" rows="3" class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 focus:outline-none focus:ring-2 focus:ring-primary text-sm"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Main Content Extract</label>
                        <textarea id="metaContent" rows="4" class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 focus:outline-none focus:ring-2 focus:ring-primary text-xs"></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Detected Language</label>
                            <select id="metaLang" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 focus:outline-none text-sm">
                                <option value="en">English</option>
                                <option value="bn">Bangla</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Writing Style Mode</label>
                            <select id="postStyle" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 focus:outline-none text-sm">
                                <option value="Professional">Professional</option>
                                <option value="News">News</option>
                                <option value="Casual">Casual</option>
                                <option value="Marketing">Marketing</option>
                                <option value="Promotional">Promotional</option>
                                <option value="Viral Style">Viral Style</option>
                            </select>
                        </div>
                    </div>

                    <!-- Hidden/Featured Image Section -->
                    <div class="border-t border-slate-100 dark:border-slate-800 pt-4">
                        <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Featured Image URL</label>
                        <input type="text" id="metaImg" class="w-full px-4 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs mb-2" placeholder="Image link...">
                        <div id="imagePreviewContainer" class="hidden">
                            <img id="imgPreview" class="w-full h-32 object-cover rounded-xl border border-slate-200 dark:border-slate-800" src="">
                        </div>
                    </div>

                    <button id="btnGenerate" class="w-full py-3.5 bg-primary text-white font-bold rounded-xl hover:bg-blue-700 transition-all text-sm shadow-lg shadow-blue-500/20 flex items-center justify-center gap-2">
                        <span id="spinnerGenerate" class="hidden animate-spin inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full"></span>
                        <i class="bi bi-cpu"></i>
                        <span>Generate AI Post Options</span>
                    </button>
                </div>
            </div>

            <!-- Right Workspace Outputs Preview Panel (Cols 7) -->
            <div class="lg:col-span-7">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm min-h-[400px] flex flex-col">
                    <h3 class="text-lg font-bold mb-4 flex items-center gap-2"><i class="bi bi-facebook text-[#1877F2]"></i>3. Generated Facebook Workspace Output</h3>

                    <!-- Welcome Initial state screen placeholder -->
                    <div id="workspacePlaceholder" class="flex-1 flex flex-col items-center justify-center text-center p-8">
                        <div class="w-16 h-16 bg-blue-50 dark:bg-blue-950/25 rounded-full flex items-center justify-center text-primary mb-4">
                            <i class="bi bi-rocket-takeoff text-2xl"></i>
                        </div>
                        <h4 class="font-bold text-base mb-1">Your Creative Board is Empty</h4>
                        <p class="text-sm text-slate-400 max-w-sm">Fetch any target article URL or fill in description points, choose your AI style, and hit generate to spin natural creative post variants instantly!</p>
                    </div>

                    <!-- Post Generator Workspace Board -->
                    <div id="workspaceBoard" class="hidden flex-1 flex flex-col space-y-6">
                        <!-- Custom Image Action Bar -->
                        <div class="bg-slate-50 dark:bg-slate-950/50 p-4 rounded-xl border border-slate-200 dark:border-slate-850 flex flex-col sm:flex-row items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <img id="featuredImgThumb" class="w-12 h-12 rounded object-cover border" src="" onerror="this.src='/assets/img/placeholder.png';">
                                <div>
                                    <h5 class="text-xs font-bold">Featured Cover Image</h5>
                                    <p class="text-[10px] text-slate-400">Can replace with custom uploads</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 w-full sm:w-auto">
                                <button id="btnReplaceImage" class="flex-1 sm:flex-none px-3 py-1.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-semibold rounded-lg hover:bg-slate-100 transition-all">Replace Image Link</button>
                                <label class="flex-1 sm:flex-none text-center cursor-pointer px-3 py-1.5 bg-primary/10 text-primary text-xs font-semibold rounded-lg hover:bg-primary/20 transition-all">
                                    Upload Custom
                                    <input type="file" id="customUploadImg" class="hidden" accept="image/*">
                                </label>
                            </div>
                        </div>

                        <!-- Post Version Tabs (Short, Medium, Long) -->
                        <div>
                            <div class="flex border-b border-slate-200 dark:border-slate-800 mb-4">
                                <button onclick="switchTab('short')" id="tabBtn_short" class="flex-1 py-2.5 text-sm font-semibold border-b-2 border-primary text-primary focus:outline-none">Short Version</button>
                                <button onclick="switchTab('medium')" id="tabBtn_medium" class="flex-1 py-2.5 text-sm font-semibold text-slate-400 hover:text-slate-200 focus:outline-none">Medium Version</button>
                                <button onclick="switchTab('long')" id="tabBtn_long" class="flex-1 py-2.5 text-sm font-semibold text-slate-400 hover:text-slate-200 focus:outline-none">Long Version</button>
                            </div>

                            <!-- Interactive Editor Text Box -->
                            <div class="space-y-4">
                                <div>
                                    <div class="flex justify-between items-center mb-1">
                                        <label class="block text-xs font-bold text-slate-400 uppercase">Facebook Caption</label>
                                        <span class="text-xs text-slate-400"><span id="charCount">0</span> characters</span>
                                    </div>
                                    <textarea id="captionBox" rows="6" class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 focus:outline-none focus:ring-2 focus:ring-primary text-sm"></textarea>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-400 uppercase mb-1">Hashtags</label>
                                        <textarea id="hashtagsBox" rows="2" class="w-full px-4 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 focus:outline-none text-xs"></textarea>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-400 uppercase mb-1">Call To Action (CTA)</label>
                                        <textarea id="ctaBox" rows="2" class="w-full px-4 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 focus:outline-none text-xs"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Post Actions / Export & Publication Panel -->
                        <div class="border-t border-slate-200 dark:border-slate-800 pt-4 space-y-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <button id="btnCopy" class="px-4 py-2 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-xs font-bold rounded-lg flex items-center gap-1.5 transition-all">
                                    <i class="bi bi-clipboard"></i> Copy Caption
                                </button>
                                <button id="btnDownloadTxt" class="px-4 py-2 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-xs font-bold rounded-lg flex items-center gap-1.5 transition-all">
                                    <i class="bi bi-file-earmark-arrow-down"></i> Download TXT
                                </button>
                            </div>

                            <!-- Direct Publish / Scheduling Integrations Form -->
                            <div class="bg-slate-50 dark:bg-slate-950/50 p-4 rounded-xl border border-slate-200 dark:border-slate-850 space-y-3">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400">Publish direct on Facebook</h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Choose Page</label>
                                        <select id="fbPageSelect" class="w-full px-3 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs">
                                            <option value="0">Publish as Simulated Page (Simulated mode)</option>
                                            <?php foreach ($fbAccounts as $acc): ?>
                                                <option value="<?php echo $acc['id']; ?>"><?php echo htmlspecialchars($acc['page_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Schedule Post (Leave empty for instant)</label>
                                        <input type="datetime-local" id="scheduleTime" class="w-full px-3 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs">
                                    </div>
                                </div>
                                <button id="btnFacebookAction" class="w-full py-2 bg-[#1877F2] text-white text-xs font-bold rounded-lg hover:bg-[#166fe5] transition-all flex items-center justify-center gap-1.5">
                                    <i class="bi bi-facebook"></i> Publish / Schedule direct to Facebook
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>

<!-- Scripts -->
<script>
    // Config properties
    const csrfToken = "<?php echo $csrf_token; ?>";
    let activePostId = null;
    let versions = { short: '', medium: '', long: '' };

    // Fetch Webpage Metadata
    const btnFetch = document.getElementById('btnFetch');
    const articleUrlInput = document.getElementById('articleUrl');
    const spinnerFetch = document.getElementById('spinnerFetch');
    const metadataForm = document.getElementById('metadataForm');

    btnFetch.addEventListener('click', async () => {
        const url = articleUrlInput.value.trim();
        if (!url) {
            alert('Please paste a valid article URL first.');
            return;
        }

        btnFetch.disabled = true;
        spinnerFetch.classList.remove('hidden');

        try {
            const res = await fetch('/api/extract.php', {
                method: 'POST',
                headers: { 'Content-Type:': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ url, csrf_token: csrfToken })
            });
            const data = await res.json();
            if (data.success) {
                document.getElementById('metaTitle').value = data.title;
                document.getElementById('metaDesc').value = data.description;
                document.getElementById('metaContent').value = data.content;
                document.getElementById('metaLang').value = data.language;
                document.getElementById('metaImg').value = data.featured_image;

                if (data.featured_image) {
                    document.getElementById('imgPreview').src = data.featured_image;
                    document.getElementById('imagePreviewContainer').classList.remove('hidden');
                } else {
                    document.getElementById('imagePreviewContainer').classList.add('hidden');
                }

                metadataForm.classList.remove('hidden');
            } else {
                alert('Metadata Extraction Error: ' + data.error);
            }
        } catch (err) {
            alert('Network Connection Exception: ' + err.message);
        } finally {
            btnFetch.disabled = false;
            spinnerFetch.classList.add('hidden');
        }
    });

    // Bulk Generate Processing Action
    const btnBulkGenerate = document.getElementById('btnBulkGenerate');
    const spinnerBulk = document.getElementById('spinnerBulk');
    btnBulkGenerate.addEventListener('click', async () => {
        const urlsText = document.getElementById('bulkUrls').value.trim();
        if (!urlsText) {
            alert('Please add at least one article URL inside bulk area.');
            return;
        }

        const urls = urlsText.split('\n').map(u => u.trim()).filter(u => u.length > 0);
        btnBulkGenerate.disabled = true;
        spinnerBulk.classList.remove('hidden');

        let successCount = 0;
        for (let i = 0; i < urls.length; i++) {
            try {
                // Fetch
                let fRes = await fetch('/api/extract.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({ url: urls[i], csrf_token: csrfToken })
                });
                let fData = await fRes.json();
                if (fData.success) {
                    // Generate with mock or real provider active
                    let gRes = await fetch('/api/generate.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: new URLSearchParams({
                            csrf_token: csrfToken,
                            article_url: urls[i],
                            title: fData.title,
                            description: fData.description,
                            featured_image: fData.featured_image,
                            content: fData.content,
                            language: fData.language,
                            style: 'Marketing'
                        })
                    });
                    let gData = await gRes.json();
                    if (gData.success) {
                        successCount++;
                    }
                }
            } catch (ex) {}
        }

        alert(`Bulk complete! Successfully processed and saved ${successCount} out of ${urls.length} posts into history log logs.`);
        window.location.href = '/admin/history.php';
    });

    // Generate Single AI post options
    const btnGenerate = document.getElementById('btnGenerate');
    const spinnerGenerate = document.getElementById('spinnerGenerate');
    const workspacePlaceholder = document.getElementById('workspacePlaceholder');
    const workspaceBoard = document.getElementById('workspaceBoard');

    btnGenerate.addEventListener('click', async () => {
        btnGenerate.disabled = true;
        spinnerGenerate.classList.remove('hidden');

        try {
            const res = await fetch('/api/generate.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    csrf_token: csrfToken,
                    article_url: articleUrlInput.value.trim(),
                    title: document.getElementById('metaTitle').value.trim(),
                    description: document.getElementById('metaDesc').value.trim(),
                    featured_image: document.getElementById('metaImg').value.trim(),
                    content: document.getElementById('metaContent').value.trim(),
                    language: document.getElementById('metaLang').value,
                    style: document.getElementById('postStyle').value
                })
            });
            const data = await res.json();
            if (data.success) {
                activePostId = data.post_id;
                versions.short = data.data.short_version;
                versions.medium = data.data.medium_version;
                versions.long = data.data.long_version;

                document.getElementById('hashtagsBox').value = data.data.hashtags;
                document.getElementById('ctaBox').value = data.data.cta;

                const fImg = document.getElementById('metaImg').value.trim();
                document.getElementById('featuredImgThumb').src = fImg || '/assets/img/placeholder.png';

                // Initial Tab: Short
                switchTab('short');

                workspacePlaceholder.classList.add('hidden');
                workspaceBoard.classList.remove('hidden');
                workspaceBoard.scrollIntoView({ behavior: 'smooth' });
            } else {
                alert('Generation Failed: ' + data.error);
            }
        } catch (err) {
            alert('Error generating post: ' + err.message);
        } finally {
            btnGenerate.disabled = false;
            spinnerGenerate.classList.add('hidden');
        }
    });

    // Version tab switcher
    function switchTab(size) {
        // Track edited content back to versions array before changing
        const activeTabBtn = document.querySelector('[id^="tabBtn_"].text-primary');
        if (activeTabBtn) {
            const currentActiveSize = activeTabBtn.id.replace('tabBtn_', '');
            versions[currentActiveSize] = document.getElementById('captionBox').value;
        }

        // Apply visual button active tags
        ['short', 'medium', 'long'].forEach(s => {
            const btn = document.getElementById('tabBtn_' + s);
            if (s === size) {
                btn.className = "flex-1 py-2.5 text-sm font-semibold border-b-2 border-primary text-primary focus:outline-none";
            } else {
                btn.className = "flex-1 py-2.5 text-sm font-semibold text-slate-400 hover:text-slate-200 focus:outline-none";
            }
        });

        // Load targeted caption text in box
        const targetBox = document.getElementById('captionBox');
        targetBox.value = versions[size] || '';
        updateCharCounter();
    }

    // Replace featured image
    document.getElementById('btnReplaceImage').addEventListener('click', () => {
        const newUrl = prompt("Enter replacement image URL:", document.getElementById('metaImg').value);
        if (newUrl !== null) {
            document.getElementById('metaImg').value = newUrl;
            document.getElementById('featuredImgThumb').src = newUrl || '/assets/img/placeholder.png';
            if (newUrl) {
                document.getElementById('imgPreview').src = newUrl;
                document.getElementById('imagePreviewContainer').classList.remove('hidden');
            }
        }
    });

    // Custom upload local image preview handler
    document.getElementById('customUploadImg').addEventListener('change', function() {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('featuredImgThumb').src = e.target.result;
                document.getElementById('metaImg').value = e.target.result; // Data URL fallback
            }
            reader.readAsDataURL(this.files[0]);
        }
    });

    // Copy to Clipboard
    const btnCopy = document.getElementById('btnCopy');
    btnCopy.addEventListener('click', () => {
        const cap = document.getElementById('captionBox').value;
        const cta = document.getElementById('ctaBox').value;
        const hash = document.getElementById('hashtagsBox').value;
        const full = `${cap}\n\n${cta}\n\n${hash}`;

        navigator.clipboard.writeText(full).then(() => {
            alert('Full post caption output copied to clipboard!');
        });
    });

    // Download as Text File
    document.getElementById('btnDownloadTxt').addEventListener('click', () => {
        const cap = document.getElementById('captionBox').value;
        const cta = document.getElementById('ctaBox').value;
        const hash = document.getElementById('hashtagsBox').value;
        const full = `${cap}\n\n${cta}\n\n${hash}`;

        const blob = new Blob([full], { type: "text/plain;charset=utf-8" });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = "ai-facebook-post.txt";
        a.click();
    });

    // Character Counter
    const captionBox = document.getElementById('captionBox');
    captionBox.addEventListener('input', updateCharCounter);
    function updateCharCounter() {
        document.getElementById('charCount').textContent = captionBox.value.length;
    }

    // Direct publish and Scheduling execution
    const btnFacebookAction = document.getElementById('btnFacebookAction');
    btnFacebookAction.addEventListener('click', async () => {
        const caption = captionBox.value.trim();
        const hashtags = document.getElementById('hashtagsBox').value.trim();
        const cta = document.getElementById('ctaBox').value.trim();
        const scheduleTime = document.getElementById('scheduleTime').value;
        const accountId = document.getElementById('fbPageSelect').value;

        if (!caption) {
            alert('Cannot publish empty caption.');
            return;
        }

        btnFacebookAction.disabled = true;

        try {
            const actionType = scheduleTime ? 'schedule' : 'publish';
            const res = await fetch('/api/publish.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    csrf_token: csrfToken,
                    action: actionType,
                    post_id: activePostId,
                    caption: caption,
                    hashtags: hashtags,
                    cta: cta,
                    source_url: articleUrlInput.value.trim(),
                    image_url: document.getElementById('metaImg').value,
                    account_id: accountId,
                    schedule_time: scheduleTime
                })
            });
            const data = await res.json();
            if (data.success) {
                alert(data.message);
                if (actionType === 'publish') {
                    window.location.href = '/admin/history.php';
                }
            } else {
                alert('Facebook Error: ' + data.error);
            }
        } catch (err) {
            alert('Error publishing post: ' + err.message);
        } finally {
            btnFacebookAction.disabled = false;
        }
    });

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
