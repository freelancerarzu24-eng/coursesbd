<?php
/**
 * Admin Panel Entry / Dashboard with high performance operational metrics
 */

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';

use Classes\Auth;

Auth::requireRole(['admin', 'editor', 'teacher']);

$user = Auth::getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courses BD - Professional Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary: #2563EB;
            --secondary: #14B8A6;
            --accent: #F59E0B;
        }
        body {
            background-color: #f8fafc;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        .dashboard-card {
            border-radius: 12px;
            border: 1px solid rgba(0, 0, 0, 0.05);
            background: white;
            box-shadow: 0 4px 6px rgba(0,0,0,0.02);
            transition: transform 0.2s;
        }
        .dashboard-card:hover {
            transform: translateY(-2px);
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar Navigation -->
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <!-- Main Workspace -->
        <main class="col-md-9 col-lg-10 px-md-4 py-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
                <div>
                    <h1 class="h2">Welcome, <?php echo htmlspecialchars($user['username'] ?? 'User'); ?>!</h1>
                    <p class="text-muted small">System Operations Center - Courses BD</p>
                </div>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="/index.php" class="btn btn-sm btn-outline-primary me-2"><i class="bi bi-eye me-1"></i>View Website</a>
                </div>
            </div>

            <!-- Operational Metrics -->
            <div class="row mb-4">
                <div class="col-sm-6 col-xl-3 mb-3">
                    <div class="card dashboard-card p-3">
                        <div class="d-flex align-items-center">
                            <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-3 me-3">
                                <i class="bi bi-people fs-4"></i>
                            </div>
                            <div>
                                <div class="text-muted small text-uppercase">Total Users</div>
                                <h3 class="fw-bold mb-0">12,482</h3>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3 mb-3">
                    <div class="card dashboard-card p-3">
                        <div class="d-flex align-items-center">
                            <div class="bg-success bg-opacity-10 text-success p-3 rounded-3 me-3">
                                <i class="bi bi-file-text fs-4"></i>
                            </div>
                            <div>
                                <div class="text-muted small text-uppercase">Total Articles</div>
                                <h3 class="fw-bold mb-0">3,490</h3>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3 mb-3">
                    <div class="card dashboard-card p-3">
                        <div class="d-flex align-items-center">
                            <div class="bg-info bg-opacity-10 text-info p-3 rounded-3 me-3">
                                <i class="bi bi-check-square fs-4"></i>
                            </div>
                            <div>
                                <div class="text-muted small text-uppercase">Total Quizzes</div>
                                <h3 class="fw-bold mb-0">1,208</h3>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3 mb-3">
                    <div class="card dashboard-card p-3">
                        <div class="d-flex align-items-center">
                            <div class="bg-warning bg-opacity-10 text-warning p-3 rounded-3 me-3">
                                <i class="bi bi-hdd-network fs-4"></i>
                            </div>
                            <div>
                                <div class="text-muted small text-uppercase">Disk usage</div>
                                <h3 class="fw-bold mb-0">34.2 GB</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

</body>
</html>
