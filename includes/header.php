<?php
/**
 * Global Header Template Included
 */
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/App.php';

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
    <title><?php echo htmlspecialchars(App::getSetting('site_name', 'Courses BD')); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
    <style>
        :root {
            --primary: <?php echo htmlspecialchars(App::getSetting('primary_color', '#2563EB')); ?>;
            --secondary: <?php echo htmlspecialchars(App::getSetting('secondary_color', '#14B8A6')); ?>;
            --accent: <?php echo htmlspecialchars(App::getSetting('accent_color', '#F59E0B')); ?>;
        }
        <?php echo App::getSetting('custom_css', ''); ?>
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light glass-nav sticky-top py-3 mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold text-primary" href="/index.php">
            <i class="bi bi-mortarboard-fill me-2"></i><?php echo htmlspecialchars(App::getSetting('site_name', 'Courses BD')); ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#coursesBdNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="coursesBdNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="/index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="/category.php?slug=programming">Programming</a></li>
                <li class="nav-item"><a class="nav-link" href="/category.php?slug=web-development">Web Dev</a></li>
                <li class="nav-item"><a class="nav-link" href="/pdfs.php">PDF Library</a></li>
                <li class="nav-item"><a class="nav-link" href="/quiz.php">Quiz bank</a></li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary btn-sm rounded-circle px-2" id="themeToggleBtn">
                    <i class="bi bi-moon"></i>
                </button>
                <?php if ($current_user): ?>
                    <a href="/dashboard.php" class="btn btn-sm btn-outline-primary"><i class="bi bi-person-circle me-1"></i>Dashboard</a>
                    <?php if (in_array($current_user['role'], ['admin', 'editor', 'teacher'])): ?>
                        <a href="/admin/index.php" class="btn btn-sm btn-primary"><i class="bi bi-shield-lock me-1"></i>Admin</a>
                    <?php endif; ?>
                    <a href="/auth.php?action=logout" class="btn btn-sm btn-outline-danger">Logout</a>
                <?php else: ?>
                    <a href="/auth.php?action=login" class="btn btn-sm btn-outline-primary">Sign In</a>
                    <a href="/auth.php?action=register" class="btn btn-sm btn-primary">Join Free</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
