<?php
/**
 * Student / Teacher Profile User Dashboard
 */

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Security.php';
require_once __DIR__ . '/classes/Auth.php';

use Classes\Auth;
use Classes\Database;

if (!Auth::isLoggedIn()) {
    header("Location: /auth.php?action=login");
    exit;
}

$user = Auth::getCurrentUser();
$error = '';
$success = '';

if (isset($_POST['delete_account'])) {
    try {
        $db = Database::getInstance();
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user['id']]);
        Auth::logout();
        header("Location: /index.php?account_deleted=1");
        exit;
    } catch (\Exception $e) {
        $error = 'Failed to delete account: ' . $e->getMessage();
    }
}

$results = [];
$digital_purchases = [];
try {
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT r.*, q.title as quiz_title FROM quiz_results r JOIN quizzes q ON r.quiz_id = q.id WHERE r.user_id = ? ORDER BY r.created_at DESC");
    $stmt->execute([$user['id']]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmtDigital = $db->prepare("
        SELECT o.order_number, o.created_at as order_date, p.title as product_title, od.download_token
        FROM orders o
        JOIN order_downloads od ON o.id = od.order_id
        JOIN products p ON od.product_id = p.id
        WHERE o.user_id = ? AND o.payment_status = 'paid'
        ORDER BY o.created_at DESC
    ");
    $stmtDigital->execute([$user['id']]);
    $digital_purchases = $stmtDigital->fetchAll(PDO::FETCH_ASSOC);
} catch (\Exception $e) {}

include __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <div class="row g-4">
        <!-- Profile Side Card -->
        <div class="col-md-4">
            <div class="card glass-card p-4 shadow-sm border text-center">
                <div class="mb-3">
                    <i class="bi bi-person-circle text-primary" style="font-size: 5rem;"></i>
                </div>
                <h4 class="fw-bold mb-1"><?php echo htmlspecialchars($user['username']); ?></h4>
                <p class="text-muted small mb-3"><?php echo htmlspecialchars($user['email']); ?></p>
                <div class="badge bg-primary text-uppercase mb-4"><?php echo htmlspecialchars($user['role']); ?> Dashboard</div>

                <hr class="mb-4">

                <form method="POST" onsubmit="return confirm('Are you completely sure you want to permanently delete your account? All quiz certs will be deleted.');">
                    <button type="submit" name="delete_account" value="1" class="btn btn-sm btn-outline-danger w-100">Delete Account Permanently</button>
                </form>
            </div>
        </div>

        <!-- Performance / Certificates Grid -->
        <div class="col-md-8">
            <div class="card glass-card p-4 shadow-sm border mb-4">
                <h5 class="fw-bold text-primary mb-3"><i class="bi bi-box-seam me-2"></i>My Digital Products & Downloads</h5>

                <div class="table-responsive">
                    <table class="table table-hover align-middle small">
                        <thead>
                            <tr>
                                <th>Product Name</th>
                                <th>Order Ref</th>
                                <th>Purchase Date</th>
                                <th>Download File</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($digital_purchases)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">No digital products purchased yet. <a href="/digital-products.php">Shop Now</a>!</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($digital_purchases as $dp): ?>
                                    <tr>
                                        <td class="fw-bold"><?php echo htmlspecialchars($dp['product_title']); ?></td>
                                        <td><code class="text-primary font-monospace">#<?php echo htmlspecialchars($dp['order_number']); ?></code></td>
                                        <td><?php echo date('M j, Y', strtotime($dp['order_date'])); ?></td>
                                        <td>
                                            <?php if (!empty($dp['download_token'])): ?>
                                                <a href="/download.php?token=<?php echo htmlspecialchars($dp['download_token']); ?>" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="bi bi-download me-1"></i>Download</a>
                                            <?php else: ?>
                                                <span class="text-muted">Unavailable</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card glass-card p-4 shadow-sm border mb-4">
                <h5 class="fw-bold text-primary mb-3"><i class="bi bi-clock-history me-2"></i>My Recent Mock Exam Attempts</h5>

                <div class="table-responsive">
                    <table class="table table-hover align-middle small">
                        <thead>
                            <tr>
                                <th>Exam Name</th>
                                <th>Score Obtained</th>
                                <th>Wrong Answers</th>
                                <th>Certificate Reference</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($results)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">No examinations attempted yet. Go to the <a href="/quiz.php">Quiz Center</a> to start!</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($results as $res): ?>
                                    <tr>
                                        <td class="fw-bold"><?php echo htmlspecialchars($res['quiz_title']); ?></td>
                                        <td><code class="text-success font-monospace"><?php echo htmlspecialchars($res['score']); ?></code></td>
                                        <td><code><?php echo (int)$res['wrong_answers']; ?></code></td>
                                        <td>
                                            <?php if (!empty($res['certificate_code'])): ?>
                                                <span class="badge bg-info text-dark font-monospace"><?php echo htmlspecialchars($res['certificate_code']); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
