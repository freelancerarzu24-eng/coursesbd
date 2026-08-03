<?php
/**
 * Auth controller/view - AI Facebook Post Generator
 */

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Security.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/App.php';

use Classes\Auth;
use Classes\Security;
use Classes\App;

Security::startSession();
App::loadSettings();

$action = $_GET['action'] ?? 'login';
$error = '';
$success = '';

if ($action === 'logout') {
    Auth::logout();
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF
    if (!Security::validateToken($_POST['csrf_token'] ?? '')) {
        $error = "CSRF Token mismatch or expired.";
    } else {
        if ($action === 'login') {
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $remember = isset($_POST['remember']);

            if (empty($email) || empty($password)) {
                $error = "Please fill in all credentials.";
            } else {
                $user = Auth::login($email, $password, $remember);
                if ($user) {
                    header("Location: admin/index.php");
                    exit;
                } else {
                    $error = "Invalid email or password. Please try again.";
                }
            }
        } elseif ($action === 'register') {
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? 'editor';

            if (empty($username) || empty($email) || empty($password)) {
                $error = "All fields are required.";
            } elseif (strlen($username) < 4) {
                $error = "Username must be at least 4 characters.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Invalid email address.";
            } elseif (strlen($password) < 6) {
                $error = "Password must be at least 6 characters.";
            } else {
                $created = Auth::register($username, $email, $password, $role);
                if ($created) {
                    $success = "Registration successful! You can now log in.";
                    $action = 'login';
                } else {
                    $error = "Username or Email already registered.";
                }
            }
        } elseif ($action === 'forgot') {
            $email = trim($_POST['email'] ?? '');
            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Please provide a valid email address.";
            } else {
                // Simulate password reset (OTP code generation)
                $db = \Classes\Database::getInstance();
                $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                if ($user) {
                    $otp = rand(100000, 999999);
                    $expiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));
                    $stmtUpdate = $db->prepare("UPDATE users SET otp_code = ?, otp_expiry = ? WHERE id = ?");
                    $stmtUpdate->execute([$otp, $expiry, $user['id']]);
                    $_SESSION['reset_email'] = $email;
                    $success = "An OTP code has been generated. Code: " . $otp . " (For demo purpose)";
                    $action = 'reset';
                } else {
                    $error = "No user found with that email address.";
                }
            }
        } elseif ($action === 'reset') {
            $otp = trim($_POST['otp'] ?? '');
            $new_password = $_POST['new_password'] ?? '';
            $email = $_SESSION['reset_email'] ?? '';

            if (empty($otp) || empty($new_password)) {
                $error = "Please complete all fields.";
            } else {
                $db = \Classes\Database::getInstance();
                $stmt = $db->prepare("SELECT id, otp_expiry FROM users WHERE email = ? AND otp_code = ?");
                $stmt->execute([$email, $otp]);
                $user = $stmt->fetch();
                if ($user) {
                    if (strtotime($user['otp_expiry']) < time()) {
                        $error = "OTP code has expired.";
                    } else {
                        $newHash = password_hash($new_password, PASSWORD_BCRYPT);
                        $stmtUpdate = $db->prepare("UPDATE users SET password = ?, otp_code = NULL, otp_expiry = NULL WHERE id = ?");
                        $stmtUpdate->execute([$newHash, $user['id']]);
                        $success = "Password reset successful! Please log in.";
                        unset($_SESSION['reset_email']);
                        $action = 'login';
                    }
                } else {
                    $error = "Invalid OTP code.";
                }
            }
        }
    }
}

$csrf_token = Security::generateToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Authentication Portal</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary: <?php echo htmlspecialchars(App::getSetting('primary_color', '#2563EB')); ?>;
            --secondary: <?php echo htmlspecialchars(App::getSetting('secondary_color', '#14B8A6')); ?>;
        }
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
        .btn-primary {
            background-color: var(--primary);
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
        <div class="col-md-6 col-lg-5">
            <div class="card glass-card p-4 p-md-5 shadow-sm border">
                <div class="text-center mb-4">
                    <h2 class="fw-bold text-primary"><i class="bi bi-shield-lock-fill me-2"></i>Operator Portal</h2>
                    <p class="text-muted small"><?php echo htmlspecialchars(App::getSetting('site_name', 'AI Facebook Post Generator')); ?></p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger small py-2"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success small py-2"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <?php if ($action === 'login'): ?>
                    <form method="POST" action="auth.php?action=login">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Email Address</label>
                            <input type="email" name="email" class="form-control" placeholder="yourname@gmail.com" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Password</label>
                            <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                        </div>
                        <div class="mb-3 d-flex justify-content-between align-items-center">
                            <div class="form-check">
                                <input type="checkbox" name="remember" class="form-check-input" id="rememberMe">
                                <label class="form-check-label small text-muted" for="rememberMe">Remember me</label>
                            </div>
                            <a href="auth.php?action=forgot" class="small text-decoration-none">Forgot Password?</a>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">Sign In</button>
                    </form>
                    <hr class="my-4">
                    <p class="text-center small text-muted mb-0">Don't have an account? <a href="auth.php?action=register" class="fw-semibold">Sign Up Free</a></p>

                <?php elseif ($action === 'register'): ?>
                    <form method="POST" action="auth.php?action=register">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Username</label>
                            <input type="text" name="username" class="form-control" placeholder="e.g. rahim_bd" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Email Address</label>
                            <input type="email" name="email" class="form-control" placeholder="rahim@gmail.com" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Password</label>
                            <input type="password" name="password" class="form-control" placeholder="Min 6 characters" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Role Profile</label>
                            <select name="role" class="form-select">
                                <option value="editor">Editor (Workspace access)</option>
                                <option value="admin">Administrator</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">Register Now</button>
                    </form>
                    <hr class="my-4">
                    <p class="text-center small text-muted mb-0">Already registered? <a href="auth.php?action=login" class="fw-semibold">Sign In</a></p>

                <?php elseif ($action === 'forgot'): ?>
                    <form method="POST" action="auth.php?action=forgot">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Verify Registered Email</label>
                            <input type="email" name="email" class="form-control" placeholder="yourname@gmail.com" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">Send OTP Code</button>
                    </form>
                    <p class="text-center small mt-4 mb-0"><a href="auth.php?action=login" class="fw-semibold">Back to Login</a></p>

                <?php elseif ($action === 'reset'): ?>
                    <form method="POST" action="auth.php?action=reset">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">6-Digit OTP Code</label>
                            <input type="text" name="otp" class="form-control" placeholder="123456" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">New Safe Password</label>
                            <input type="password" name="new_password" class="form-control" placeholder="••••••••" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">Save & Reset Password</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap 5 Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
