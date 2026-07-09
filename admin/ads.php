<?php
/**
 * Admin Panel - Manage Advertisements
 */

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/SecurityHelper.php';
require_once __DIR__ . '/../classes/Auth.php';

use Classes\Auth;
use Classes\Database;
use Classes\Security;
use Classes\SecurityHelper;

Auth::requireRole(['admin']);
SecurityHelper::checkAdminCsrf();

$user = Auth::getCurrentUser();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $slot_type = $_POST['slot_type'] ?? 'sidebar';
    $ad_code = trim($_POST['ad_code'] ?? '');
    $image_url = trim($_POST['image_url'] ?? '');
    $destination_url = trim($_POST['destination_url'] ?? '');

    if (empty($name)) {
        $error = 'Advertisement Name is required.';
    } else {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("INSERT INTO advertisements (name, slot_type, ad_code, image_url, destination_url, is_enabled) VALUES (?, ?, ?, ?, ?, 1)");
            $stmt->execute([$name, $slot_type, $ad_code, $image_url, $destination_url]);
            $success = 'Ad Slot configuration added successfully!';
        } catch (\Exception $e) {
            $error = 'Error occurred: ' . $e->getMessage();
        }
    }
}

try {
    $db = Database::getInstance();
    $stmt = $db->query("SELECT * FROM advertisements ORDER BY id DESC");
    $ads = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\Exception $e) {
    $ads = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Advertisements - Courses BD</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <main class="col-md-9 col-lg-10 px-md-4 py-4">
            <h1 class="h3 fw-bold mb-3">Manage Google AdSense & Direct Ads</h1>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-5 mb-4">
                    <div class="card p-4 shadow-sm border-0">
                        <h5 class="fw-bold mb-3">Add Custom Advertisement Slot</h5>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo Security::csrfToken(); ?>">
                            <div class="mb-3">
                                <label class="form-label">Ad Campaign / Name</label>
                                <input type="text" name="name" class="form-control" placeholder="e.g. Google Header Banner" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Slot Type</label>
                                <select name="slot_type" class="form-select">
                                    <option value="header">Header Ads</option>
                                    <option value="footer">Footer Ads</option>
                                    <option value="sidebar">Sidebar Ads</option>
                                    <option value="popup">Popup Ads</option>
                                    <option value="article">Article Ads</option>
                                    <option value="sticky">Sticky Ads</option>
                                    <option value="amp">AMP Ads</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">HTML Script/AdSense Code</label>
                                <textarea name="ad_code" class="form-control" rows="4" placeholder="<script>...</script>"></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Direct Banner Image URL (Optional)</label>
                                <input type="text" name="image_url" class="form-control">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Destination Link URL (Optional)</label>
                                <input type="text" name="destination_url" class="form-control">
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Schedule Ad Slot</button>
                        </form>
                    </div>
                </div>

                <div class="col-md-7">
                    <div class="card p-4 shadow-sm border-0">
                        <h5 class="fw-bold mb-3">Configured Ad Slots</h5>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Placement Slot</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($ads)): ?>
                                        <tr>
                                            <td colspan="3" class="text-center text-muted small py-4">No active scheduled ads setup.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($ads as $ad): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($ad['name']); ?></td>
                                                <td><code class="text-primary"><?php echo htmlspecialchars($ad['slot_type']); ?></code></td>
                                                <td><?php echo $ad['is_enabled'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Disabled</span>'; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

</body>
</html>
