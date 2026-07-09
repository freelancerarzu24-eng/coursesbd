<?php
/**
 * Admin Panel - Theme and Global Configurations with Logo and Image Upload management
 */

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/SecurityHelper.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/App.php';

use Classes\Auth;
use Classes\App;
use Classes\Security;
use Classes\SecurityHelper;

Auth::requireRole(['admin']);
SecurityHelper::checkAdminCsrf();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $keys = [
        'site_name', 'site_url', 'primary_color', 'secondary_color',
        'accent_color', 'maintenance_mode', 'coming_soon_mode',
        'custom_css', 'custom_js', 'google_fonts', 'container_width',
        'smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_secure'
    ];

    try {
        foreach ($keys as $key) {
            if (isset($_POST[$key])) {
                App::updateSetting($key, $_POST[$key]);
            }
        }

        $logo_slots = ['header_logo', 'footer_logo', 'favicon', 'dark_logo', 'light_logo'];
        foreach ($logo_slots as $slot) {
            if (isset($_FILES[$slot]) && $_FILES[$slot]['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES[$slot];
                $name = basename($file['name']);
                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                $allowed = ['png', 'jpg', 'jpeg', 'ico', 'webp'];

                if (in_array($ext, $allowed)) {
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($file['tmp_name']);
                    $allowed_mimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/x-icon', 'image/vnd.microsoft.icon'];

                    if (in_array($mime, $allowed_mimes)) {
                        $filename = $slot . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
                        $dest = dirname(__DIR__) . '/uploads/logo/' . $filename;
                        if (move_uploaded_file($file['tmp_name'], $dest)) {
                            App::updateSetting($slot, 'uploads/logo/' . $filename);
                        }
                    } else {
                        $error .= "Security Mismatch: invalid signature for " . htmlspecialchars($slot) . ". ";
                    }
                } else {
                    $error .= "Invalid file extension format for " . htmlspecialchars($slot) . ". ";
                }
            }
        }

        if (empty($error)) {
            $success = 'Configurations, Logo uploads, and SMTP preferences updated and synchronized successfully!';
        }
    } catch (\Exception $e) {
        $error = 'Error occurred saving settings: ' . $e->getMessage();
    }
}

App::loadSettings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Global Configurations - Courses BD</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <main class="col-md-9 col-lg-10 px-md-4 py-4">
            <h1 class="h3 fw-bold mb-3">Global Settings & Logo Management</h1>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo Security::csrfToken(); ?>">

                <div class="card p-4 shadow-sm border-0 mb-4">
                    <h5 class="fw-bold text-primary mb-3">1. General Website Configurations</h5>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Site Name</label>
                            <input type="text" name="site_name" class="form-control" value="<?php echo htmlspecialchars(App::getSetting('site_name', 'Courses BD')); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Site URL</label>
                            <input type="text" name="site_url" class="form-control" value="<?php echo htmlspecialchars(App::getSetting('site_url', 'http://localhost:8000')); ?>">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Primary Color (#2563EB)</label>
                            <input type="color" name="primary_color" class="form-control form-control-color w-100" value="<?php echo htmlspecialchars(App::getSetting('primary_color', '#2563EB')); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Secondary Color (#14B8A6)</label>
                            <input type="color" name="secondary_color" class="form-control form-control-color w-100" value="<?php echo htmlspecialchars(App::getSetting('secondary_color', '#14B8A6')); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Accent Color (#F59E0B)</label>
                            <input type="color" name="accent_color" class="form-control form-control-color w-100" value="<?php echo htmlspecialchars(App::getSetting('accent_color', '#F59E0B')); ?>">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Typography / Font</label>
                            <input type="text" name="google_fonts" class="form-control" value="<?php echo htmlspecialchars(App::getSetting('google_fonts', 'Poppins')); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Container Width (px)</label>
                            <input type="text" name="container_width" class="form-control" value="<?php echo htmlspecialchars(App::getSetting('container_width', '1200px')); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Maintenance Mode</label>
                            <select name="maintenance_mode" class="form-select">
                                <option value="0" <?php echo App::getSetting('maintenance_mode') === '0' ? 'selected' : ''; ?>>Disabled</option>
                                <option value="1" <?php echo App::getSetting('maintenance_mode') === '1' ? 'selected' : ''; ?>>Enabled</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="card p-4 shadow-sm border-0 mb-4">
                    <h5 class="fw-bold text-primary mb-3">2. Logo, Favicon & Apple Icon Uploads</h5>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label small">Header Logo (Light Scheme)</label>
                            <input type="file" name="header_logo" class="form-control form-control-sm">
                            <?php if (App::getSetting('header_logo')): ?>
                                <img src="/<?php echo htmlspecialchars(App::getSetting('header_logo')); ?>" class="img-thumbnail mt-2" style="max-height: 50px;">
                            <?php endif; ?>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label small">Footer Logo (Dark Scheme)</label>
                            <input type="file" name="footer_logo" class="form-control form-control-sm">
                            <?php if (App::getSetting('footer_logo')): ?>
                                <img src="/<?php echo htmlspecialchars(App::getSetting('footer_logo')); ?>" class="img-thumbnail mt-2" style="max-height: 50px;">
                            <?php endif; ?>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label small">Favicon (16x16 / 32x32)</label>
                            <input type="file" name="favicon" class="form-control form-control-sm">
                            <?php if (App::getSetting('favicon')): ?>
                                <img src="/<?php echo htmlspecialchars(App::getSetting('favicon')); ?>" class="img-thumbnail mt-2" style="max-height: 30px;">
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="card p-4 shadow-sm border-0 mb-4">
                    <h5 class="fw-bold text-primary mb-3">3. High Performance SMTP Configuration</h5>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label small">SMTP Server Host</label>
                            <input type="text" name="smtp_host" class="form-control" value="<?php echo htmlspecialchars(App::getSetting('smtp_host')); ?>" placeholder="mail.yourdomain.com">
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="form-label small">Port</label>
                            <input type="text" name="smtp_port" class="form-control" value="<?php echo htmlspecialchars(App::getSetting('smtp_port', '587')); ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label small">Encryption protocol</label>
                            <select name="smtp_secure" class="form-select">
                                <option value="tls" <?php echo App::getSetting('smtp_secure') === 'tls' ? 'selected' : ''; ?>>TLS / STARTTLS</option>
                                <option value="ssl" <?php echo App::getSetting('smtp_secure') === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label small">SMTP Account User</label>
                            <input type="text" name="smtp_user" class="form-control" value="<?php echo htmlspecialchars(App::getSetting('smtp_user')); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label small">SMTP Access Password</label>
                            <input type="password" name="smtp_pass" class="form-control" value="<?php echo htmlspecialchars(App::getSetting('smtp_pass')); ?>">
                        </div>
                    </div>
                </div>

                <div class="card p-4 shadow-sm border-0 mb-4">
                    <h5 class="fw-bold text-primary mb-3">4. Custom Injection Stylesheets & Code Scripts</h5>
                    <div class="mb-3">
                        <label class="form-label">Custom Header CSS Styling</label>
                        <textarea name="custom_css" class="form-control" rows="4"><?php echo htmlspecialchars(App::getSetting('custom_css')); ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Custom Footer JS Integration scripts</label>
                        <textarea name="custom_js" class="form-control" rows="4"><?php echo htmlspecialchars(App::getSetting('custom_js')); ?></textarea>
                    </div>
                </div>

                <div class="mb-5">
                    <button type="submit" class="btn btn-primary px-5 py-2">Save All Synchronized Preferences</button>
                </div>
            </form>
        </main>
    </div>
</div>

</body>
</html>
