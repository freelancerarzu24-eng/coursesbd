<?php
/**
 * AI Facebook Post Generator - Landing Homepage portal
 */

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Security.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/App.php';

use Classes\Auth;
use Classes\App;

App::loadSettings();
$current_user = Auth::getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(App::getSetting('site_name', 'AI Facebook Post Generator')); ?> - Home</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary: <?php echo htmlspecialchars(App::getSetting('primary_color', '#2563EB')); ?>;
            --secondary: <?php echo htmlspecialchars(App::getSetting('secondary_color', '#14B8A6')); ?>;
            --accent: <?php echo htmlspecialchars(App::getSetting('accent_color', '#F59E0B')); ?>;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            color: #333;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            border-radius: 16px;
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.18);
        }

        .btn-primary {
            background-color: var(--primary);
            border: none;
            border-radius: 12px;
            padding: 12px 28px;
            font-weight: 600;
        }

        .btn-primary:hover {
            background-color: #1d4ed8;
        }

        .text-primary {
            color: var(--primary) !important;
        }

        .text-secondary {
            color: var(--secondary) !important;
        }

        footer {
            margin-top: auto;
            text-align: center;
            padding: 20px;
            font-size: 13px;
            color: #666;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light bg-transparent py-4">
    <div class="container">
        <span class="navbar-brand fw-bold text-primary fs-3">
            <i class="bi bi-robot me-2"></i><?php echo htmlspecialchars(App::getSetting('site_name', 'AI Facebook Post Generator')); ?>
        </span>
        <div class="ms-auto">
            <?php if ($current_user): ?>
                <a href="/admin/index.php" class="btn btn-outline-primary fw-semibold rounded-pill px-4"><i class="bi bi-shield-lock me-1"></i> Go to Dashboard</a>
            <?php else: ?>
                <a href="/auth.php?action=login" class="btn btn-primary fw-semibold rounded-pill px-4">Sign In</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container py-5">
    <div class="row align-items-center justify-content-center">
        <div class="col-lg-7 text-center">
            <div class="card glass-card p-4 p-md-5">
                <div class="display-5 fw-extrabold text-primary mb-3">AI Social Copywriting Engine</div>
                <p class="lead text-muted mb-4">Paste any article URL, select your specific brand voice style, and automatically fetch webpage metadata to generate conversion-optimized, natural Facebook posts instantly!</p>

                <div class="row g-3 justify-content-center mb-4">
                    <div class="col-md-4">
                        <div class="p-3 bg-white bg-opacity-50 rounded-3">
                            <i class="bi bi-shuffle text-primary fs-3 mb-2"></i>
                            <h6 class="fw-bold">Dual Language</h6>
                            <p class="small text-muted mb-0">English & Bangla</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 bg-white bg-opacity-50 rounded-3">
                            <i class="bi bi-chat-heart text-secondary fs-3 mb-2"></i>
                            <h6 class="fw-bold">Emoji Styles</h6>
                            <p class="small text-muted mb-0">Rich, Moderate, None</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 bg-white bg-opacity-50 rounded-3">
                            <i class="bi bi-facebook text-info fs-3 mb-2"></i>
                            <h6 class="fw-bold">Meta Integration</h6>
                            <p class="small text-muted mb-0">Graph API publishing</p>
                        </div>
                    </div>
                </div>

                <div class="d-grid gap-3 d-sm-flex justify-content-sm-center">
                    <?php if ($current_user): ?>
                        <a href="/admin/generate.php" class="btn btn-primary btn-lg"><i class="bi bi-magic me-1"></i> Generate Post Now</a>
                    <?php else: ?>
                        <a href="/auth.php?action=login" class="btn btn-primary btn-lg px-5">Get Started Free</a>
                        <a href="/auth.php?action=register" class="btn btn-outline-secondary btn-lg px-5 fw-semibold">Register Operator</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<footer>
    <div>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars(App::getSetting('site_name', 'AI Facebook Post Generator')); ?>. All Rights Reserved.</div>
</footer>

<!-- Bootstrap 5 Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
