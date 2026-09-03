<?php
/**
 * Frontend: Order Success Confirmation
 */

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Security.php';
require_once __DIR__ . '/classes/Auth.php';

use Classes\Auth;
use Classes\Database;

Auth::startSession();
if (!Auth::isLoggedIn()) {
    header("Location: /auth.php?action=login");
    exit();
}

$order_number = $_GET['order'] ?? '';
$db = Database::getInstance();
$user = Auth::getCurrentUser();

$stmt = $db->prepare("SELECT * FROM orders WHERE order_number = ? AND user_id = ?");
$stmt->execute([$order_number, $user['id']]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header("Location: /digital-products.php");
    exit();
}

$stmtItems = $db->prepare("SELECT oi.*, od.download_token FROM order_items oi LEFT JOIN order_downloads od ON oi.order_id = od.order_id AND oi.product_id = od.product_id WHERE oi.order_id = ?");
$stmtItems->execute([$order['id']]);
$items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5 text-center">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card glass-card shadow-sm border-0 p-5 rounded-4">
                <div class="mb-4 text-success">
                    <i class="bi bi-check-circle-fill" style="font-size: 5rem;"></i>
                </div>
                <h1 class="fw-bold mb-3">Thank you for your order!</h1>
                <p class="lead text-muted mb-4">Order <span class="fw-bold text-dark">#<?php echo htmlspecialchars($order['order_number']); ?></span> has been successfully processed.</p>

                <div class="bg-light p-4 rounded-3 text-start mb-4 border">
                    <h5 class="fw-bold mb-3 border-bottom pb-2">Your Digital Downloads</h5>
                    <ul class="list-group list-group-flush bg-transparent">
                        <?php foreach ($items as $item): ?>
                            <li class="list-group-item bg-transparent px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($item['product_name']); ?></h6>
                                </div>
                                <?php if ($item['download_token']): ?>
                                    <a href="/download.php?token=<?php echo htmlspecialchars($item['download_token']); ?>" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm">
                                        <i class="bi bi-download me-1"></i> Download File
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted small">No file attached</span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="d-flex justify-content-center gap-3">
                    <a href="/dashboard.php" class="btn btn-outline-primary py-2 px-4 rounded-pill">Go to Dashboard</a>
                    <a href="/digital-products.php" class="btn btn-primary py-2 px-4 rounded-pill shadow-sm">Continue Shopping</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
