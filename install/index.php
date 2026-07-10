<?php
/**
 * Install Wizard for Courses BD
 * Step 1: Server Check
 * Step 2: Database Setup
 * Step 3: Site Information
 * Step 4: Admin Account
 * Step 5: Finish Installation
 */

session_start();

$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$errors = [];
$success = false;

// Helpers
function checkExtension($name) {
    return extension_loaded($name);
}

function checkWritable($path) {
    $fullPath = dirname(__DIR__) . '/' . $path;
    return is_writable($fullPath);
}

// Handle steps submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step === 1) {
        // Server Check validation - if PHP version and PDO is checked
        if (version_compare(PHP_VERSION, '8.0.0', '<')) {
            $errors[] = "PHP Version must be at least 8.0.0. Current: " . PHP_VERSION;
        }
        if (!checkExtension('pdo')) {
            $errors[] = "PDO PHP Extension is required.";
        }
        if (empty($errors)) {
            header("Location: index.php?step=2");
            exit;
        }
    } elseif ($step === 2) {
        // Database Setup
        $db_type = $_POST['db_type'] ?? 'sqlite';
        $_SESSION['install_db'] = [
            'db_type' => $db_type,
            'db_host' => $_POST['db_host'] ?? '127.0.0.1',
            'db_port' => $_POST['db_port'] ?? '3306',
            'db_name' => $_POST['db_name'] ?? 'courses_bd',
            'db_user' => $_POST['db_user'] ?? '',
            'db_pass' => $_POST['db_pass'] ?? '',
            'db_file' => $_POST['db_file'] ?? 'storage/courses_bd.sqlite'
        ];

        // Test Connection
        try {
            if ($db_type === 'sqlite') {
                $dbFile = dirname(__DIR__) . '/' . $_SESSION['install_db']['db_file'];
                $dir = dirname($dbFile);
                if (!file_exists($dir)) {
                    mkdir($dir, 0777, true);
                }
                $conn = new PDO("sqlite:" . $dbFile);
            } else {
                $dsn = "mysql:host=" . $_SESSION['install_db']['db_host'] . ";port=" . $_SESSION['install_db']['db_port'] . ";charset=utf8mb4";
                $conn = new PDO($dsn, $_SESSION['install_db']['db_user'], $_SESSION['install_db']['db_pass']);
                $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                // Create database if not exists
                $dbNameSecure = preg_replace('/[^a-zA-Z0-9_]/', '', $_SESSION['install_db']['db_name']);
                $conn->exec("CREATE DATABASE IF NOT EXISTS `$dbNameSecure` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            }
            header("Location: index.php?step=3");
            exit;
        } catch (PDOException $e) {
            $errors[] = "Database connection failed: " . $e->getMessage();
        }
    } elseif ($step === 3) {
        // Site Information
        $_SESSION['install_site'] = [
            'site_name' => $_POST['site_name'] ?? 'Courses BD',
            'site_url' => $_POST['site_url'] ?? 'http://localhost:8000',
            'timezone' => $_POST['timezone'] ?? 'Asia/Dhaka',
            'language' => $_POST['language'] ?? 'en'
        ];
        header("Location: index.php?step=4");
        exit;
    } elseif ($step === 4) {
        // Admin Account
        $admin_user = trim($_POST['admin_user'] ?? '');
        $admin_email = trim($_POST['admin_email'] ?? '');
        $admin_pass = $_POST['admin_pass'] ?? '';

        if (strlen($admin_user) < 4) {
            $errors[] = "Admin username must be at least 4 characters.";
        }
        if (!filter_var($admin_email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please provide a valid email address.";
        }
        if (strlen($admin_pass) < 6) {
            $errors[] = "Password must be at least 6 characters.";
        }

        if (empty($errors)) {
            $_SESSION['install_admin'] = [
                'username' => $admin_user,
                'email' => $admin_email,
                'password' => password_hash($admin_pass, PASSWORD_BCRYPT)
            ];
            header("Location: index.php?step=5");
            exit;
        }
    } elseif ($step === 5) {
        // Finish Installation
        $dbConf = $_SESSION['install_db'] ?? [];
        $siteConf = $_SESSION['install_site'] ?? [];
        $adminConf = $_SESSION['install_admin'] ?? [];

        if (empty($dbConf) || empty($siteConf) || empty($adminConf)) {
            $errors[] = "Session lost. Please restart the installation process.";
        } else {
            try {
                // 1. Save config.php
                $configPath = dirname(__DIR__) . '/config/config.php';
                $configContent = "<?php\nreturn [\n";
                foreach ($dbConf as $k => $v) {
                    $configContent .= "    '{$k}' => '" . addslashes($v) . "',\n";
                }
                foreach ($siteConf as $k => $v) {
                    $configContent .= "    '{$k}' => '" . addslashes($v) . "',\n";
                }
                $configContent .= "];\n";

                if (file_put_contents($configPath, $configContent) === false) {
                    throw new Exception("Unable to write config/config.php file. Check permissions.");
                }

                // 2. Initialize Database and run sql
                if ($dbConf['db_type'] === 'sqlite') {
                    $dbFile = dirname(__DIR__) . '/' . $dbConf['db_file'];
                    $conn = new PDO("sqlite:" . $dbFile);
                } else {
                    $dsn = "mysql:host={$dbConf['db_host']};port={$dbConf['db_port']};dbname={$dbConf['db_name']};charset=utf8mb4";
                    $conn = new PDO($dsn, $dbConf['db_user'], $dbConf['db_pass']);
                }
                $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                // Read and parse sql script
                $sqlFile = dirname(__DIR__) . '/database/database.sql';
                if (!file_exists($sqlFile)) {
                    throw new Exception("database.sql schema file not found.");
                }
                $sqlContent = file_get_contents($sqlFile);

                // Split SQLite or MySQL instructions.
                // Replace AUTOINCREMENT with AUTO_INCREMENT and backticks etc if MySQL.
                if ($dbConf['db_type'] === 'mysql') {
                    $sqlContent = str_replace('INTEGER PRIMARY KEY AUTOINCREMENT', 'INT AUTO_INCREMENT PRIMARY KEY', $sqlContent);
                    $sqlContent = str_replace('AUTOINCREMENT', 'AUTO_INCREMENT', $sqlContent);
                }

                // Split by query delimiter and execute individually
                $queries = explode(';', $sqlContent);
                foreach ($queries as $query) {
                    $query = trim($query);
                    if (!empty($query)) {
                        $conn->exec($query);
                    }
                }

                // 3. Seed Admin account
                $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, is_verified) VALUES (?, ?, ?, 'admin', 1)");
                $stmt->execute([
                    $adminConf['username'],
                    $adminConf['email'],
                    $adminConf['password']
                ]);

                // Create default homepage category & test post
                $stmtCat = $conn->prepare("INSERT INTO categories (name, slug, icon, description, is_featured, sort_order) VALUES (?, ?, ?, ?, ?, ?)");
                $stmtCat->execute(['Web Development', 'web-development', 'bi bi-laptop', 'Interactive web learning materials', 1, 1]);
                $catId = $conn->lastInsertId();

                $stmtPost = $conn->prepare("INSERT INTO posts (title, slug, content, excerpt, author_id, category_id, post_type, is_featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmtPost->execute([
                    'Getting Started with PHP 8.3 & OOP',
                    'getting-started-php-83-oop',
                    '<p>Welcome to Courses BD platform. This is your first dynamic suggestion booklet crafted with secure PDO prepared statements, fully optimized design, and robust code structures.</p>',
                    'Learn core OOP concepts and structure of premium educational suggestions.',
                    1,
                    $catId,
                    'post',
                    1
                ]);

                // Seed exam routines
                $stmtPost->execute([
                    'HSC Board Exam Routine 2026',
                    'hsc-board-exam-routine-2026',
                    '<p>Official education board routine for the upcoming Higher Secondary Certificate (HSC) examinations in Bangladesh.</p>',
                    'Download official board exam schedule and prepare accordingly.',
                    1,
                    $catId,
                    'routine',
                    1
                ]);

                $success = true;
                // Clear session install data
                unset($_SESSION['install_db']);
                unset($_SESSION['install_site']);
                unset($_SESSION['install_admin']);
            } catch (Exception $e) {
                $errors[] = "Installation Failed: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courses BD - Professional Installation Wizard</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.18);
        }
        .step-icon {
            font-size: 1.5rem;
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background-color: #2563EB;
            color: #fff;
        }
        .btn-primary {
            background-color: #2563EB;
            border: none;
            border-radius: 12px;
            padding: 10px 24px;
        }
        .btn-primary:hover {
            background-color: #1d4ed8;
        }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-md-10">
            <div class="text-center mb-4">
                <h1 class="fw-bold text-primary"><i class="bi bi-mortarboard-fill me-2"></i>Courses BD</h1>
                <p class="text-muted">High-Performance Educational Platform Installer Wizard</p>
            </div>

            <div class="card glass-card p-4 p-md-5">
                <!-- Navigation Stepper indicator -->
                <div class="d-flex justify-content-between mb-4 pb-3 border-bottom">
                    <div class="text-center">
                        <div class="step-icon mx-auto <?php echo $step === 1 ? 'bg-primary' : 'bg-secondary bg-opacity-50'; ?>">1</div>
                        <span class="small d-none d-md-inline">Requirements</span>
                    </div>
                    <div class="text-center">
                        <div class="step-icon mx-auto <?php echo $step === 2 ? 'bg-primary' : 'bg-secondary bg-opacity-50'; ?>">2</div>
                        <span class="small d-none d-md-inline">Database</span>
                    </div>
                    <div class="text-center">
                        <div class="step-icon mx-auto <?php echo $step === 3 ? 'bg-primary' : 'bg-secondary bg-opacity-50'; ?>">3</div>
                        <span class="small d-none d-md-inline">Site Info</span>
                    </div>
                    <div class="text-center">
                        <div class="step-icon mx-auto <?php echo $step === 4 ? 'bg-primary' : 'bg-secondary bg-opacity-50'; ?>">4</div>
                        <span class="small d-none d-md-inline">Admin Setup</span>
                    </div>
                    <div class="text-center">
                        <div class="step-icon mx-auto <?php echo $step === 5 ? 'bg-primary' : 'bg-secondary bg-opacity-50'; ?>">5</div>
                        <span class="small d-none d-md-inline">Finish</span>
                    </div>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <h5 class="fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i>Attention Required</h5>
                        <ul class="mb-0">
                            <?php foreach ($errors as $err): ?>
                                <li><?php echo htmlspecialchars($err); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <?php if ($step === 1): ?>
                    <!-- Step 1: Server Check -->
                    <h3 class="fw-bold text-dark mb-4">Step 1: Environment Readiness</h3>
                    <div class="list-group mb-4">
                        <div class="list-group-item d-flex justify-content-between align-items-center bg-transparent py-3">
                            <div>
                                <h6 class="fw-semibold mb-0">PHP 8.0+ Compatible</h6>
                                <p class="small text-muted mb-0">Required for advanced OOP and functional performance</p>
                            </div>
                            <?php if (version_compare(PHP_VERSION, '8.0.0', '>=')): ?>
                                <span class="badge bg-success py-2 px-3"><i class="bi bi-check-circle me-1"></i><?php echo PHP_VERSION; ?></span>
                            <?php else: ?>
                                <span class="badge bg-danger py-2 px-3"><i class="bi bi-x-circle me-1"></i><?php echo PHP_VERSION; ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center bg-transparent py-3">
                            <div>
                                <h6 class="fw-semibold mb-0">PDO Database Extension</h6>
                                <p class="small text-muted mb-0">Required for injection-free secure queries</p>
                            </div>
                            <?php if (checkExtension('pdo')): ?>
                                <span class="badge bg-success py-2 px-3"><i class="bi bi-check-circle me-1"></i>Installed</span>
                            <?php else: ?>
                                <span class="badge bg-danger py-2 px-3"><i class="bi bi-x-circle me-1"></i>Missing</span>
                            <?php endif; ?>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center bg-transparent py-3">
                            <div>
                                <h6 class="fw-semibold mb-0">GD Graphics Library</h6>
                                <p class="small text-muted mb-0">Required for logo resizing and media handling</p>
                            </div>
                            <?php if (checkExtension('gd')): ?>
                                <span class="badge bg-success py-2 px-3"><i class="bi bi-check-circle me-1"></i>Installed</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark py-2 px-3"><i class="bi bi-exclamation-circle me-1"></i>Optional</span>
                            <?php endif; ?>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center bg-transparent py-3">
                            <div>
                                <h6 class="fw-semibold mb-0">Uploads Directory Writable</h6>
                                <p class="small text-muted mb-0">Required to store lecture sheets, PDF lists, and profiles</p>
                            </div>
                            <?php if (checkWritable('uploads')): ?>
                                <span class="badge bg-success py-2 px-3"><i class="bi bi-check-circle me-1"></i>Writable</span>
                            <?php else: ?>
                                <span class="badge bg-danger py-2 px-3"><i class="bi bi-x-circle me-1"></i>Locked</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <form method="POST" action="index.php?step=1">
                        <div class="text-end">
                            <button type="submit" class="btn btn-primary">Proceed to Database <i class="bi bi-arrow-right ms-1"></i></button>
                        </div>
                    </form>

                <?php elseif ($step === 2): ?>
                    <!-- Step 2: Database Setup -->
                    <h3 class="fw-bold text-dark mb-3">Step 2: Database Parameters</h3>
                    <p class="text-muted small">Choose between local rapid-testing SQLite database, or production-grade MySQL database clusters.</p>

                    <form method="POST" action="index.php?step=2">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Database Type</label>
                            <select name="db_type" id="dbTypeSelect" class="form-select" onchange="toggleDbFields()">
                                <option value="sqlite">SQLite Database (Self-Contained File - Sandbox Ready)</option>
                                <option value="mysql">MySQL 8+ Enterprise Database (Recommended for Live Deployments)</option>
                            </select>
                        </div>

                        <!-- SQLite specific field -->
                        <div id="sqliteField" class="mb-3">
                            <label class="form-label fw-semibold">SQLite Database Path</label>
                            <input type="text" name="db_file" class="form-control" value="storage/courses_bd.sqlite">
                            <p class="form-text small">Ensure parent directory is writeable by your webserver process.</p>
                        </div>

                        <!-- MySQL fields -->
                        <div id="mysqlFields" style="display:none;">
                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label class="form-label fw-semibold">Database Host</label>
                                    <input type="text" name="db_host" class="form-control" value="127.0.0.1">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-semibold">Port</label>
                                    <input type="text" name="db_port" class="form-control" value="3306">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Database Name</label>
                                <input type="text" name="db_name" class="form-control" value="courses_bd">
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Database User</label>
                                    <input type="text" name="db_user" class="form-control" value="root">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Database Password</label>
                                    <input type="password" name="db_pass" class="form-control">
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between mt-4">
                            <a href="index.php?step=1" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back</a>
                            <button type="submit" class="btn btn-primary">Validate & Proceed <i class="bi bi-arrow-right ms-1"></i></button>
                        </div>
                    </form>
                    <script>
                        function toggleDbFields() {
                            const dbType = document.getElementById('dbTypeSelect').value;
                            document.getElementById('sqliteField').style.display = dbType === 'sqlite' ? 'block' : 'none';
                            document.getElementById('mysqlFields').style.display = dbType === 'mysql' ? 'block' : 'none';
                        }
                    </script>

                <?php elseif ($step === 3): ?>
                    <!-- Step 3: Site Information -->
                    <h3 class="fw-bold text-dark mb-4">Step 3: Platform Information</h3>
                    <form method="POST" action="index.php?step=3">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Site Title Name</label>
                            <input type="text" name="site_name" class="form-control" value="Courses BD" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Site Base URL</label>
                            <input type="url" name="site_url" class="form-control" value="http://localhost:8000" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Timezone</label>
                                <select name="timezone" class="form-select">
                                    <option value="Asia/Dhaka">Asia/Dhaka (GMT+6)</option>
                                    <option value="UTC">UTC (Universal Time)</option>
                                    <option value="America/New_York">America/New_York</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Primary Language</label>
                                <select name="language" class="form-select">
                                    <option value="en">English (US)</option>
                                    <option value="bn">Bengali (BD)</option>
                                </select>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between mt-4">
                            <a href="index.php?step=2" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back</a>
                            <button type="submit" class="btn btn-primary">Save Info & Continue <i class="bi bi-arrow-right ms-1"></i></button>
                        </div>
                    </form>

                <?php elseif ($step === 4): ?>
                    <!-- Step 4: Admin Account -->
                    <h3 class="fw-bold text-dark mb-4">Step 4: Administrator Account</h3>
                    <form method="POST" action="index.php?step=4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Admin Username</label>
                            <input type="text" name="admin_user" class="form-control" placeholder="e.g. admin" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Admin Email Address</label>
                            <input type="email" name="admin_email" class="form-control" placeholder="admin@coursesbd.com" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Secure Password</label>
                            <input type="password" name="admin_pass" class="form-control" placeholder="Min. 6 characters" required>
                        </div>

                        <div class="d-flex justify-content-between mt-4">
                            <a href="index.php?step=3" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back</a>
                            <button type="submit" class="btn btn-primary">Finalize Account <i class="bi bi-arrow-right ms-1"></i></button>
                        </div>
                    </form>

                <?php elseif ($step === 5): ?>
                    <!-- Step 5: Finish Installation -->
                    <h3 class="fw-bold text-dark mb-4">Step 5: Write Configurations & Run Migrations</h3>
                    <?php if ($success): ?>
                        <div class="text-center py-4">
                            <div class="text-success display-1 mb-3"><i class="bi bi-check-circle-fill"></i></div>
                            <h4 class="fw-bold text-success mb-2">Congratulations! Setup Successful</h4>
                            <p class="text-muted">Courses BD platform database tables populated, admin seeded, and `config/config.php` generated correctly.</p>
                            <div class="alert alert-warning mt-4 small">
                                <i class="bi bi-shield-lock-fill me-2"></i><strong>Security Note:</strong> Please delete the <code>install/</code> folder before deploying to a live web server.
                            </div>
                            <div class="mt-4 gap-3 d-flex justify-content-center">
                                <a href="../index.php" class="btn btn-success"><i class="bi bi-house-door-fill me-1"></i> Visit Homepage</a>
                                <a href="../auth.php" class="btn btn-primary"><i class="bi bi-shield-fill-check me-1"></i> Go to login</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">Review details and click the deploy button to auto generate files and tables.</p>
                        <form method="POST" action="index.php?step=5">
                            <div class="d-flex justify-content-between mt-4">
                                <a href="index.php?step=4" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back</a>
                                <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-cloud-arrow-up-fill me-1"></i> Deploy & Migrate Database</button>
                            </div>
                        </form>
                    <?php endif; ?>

                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap 5 Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
