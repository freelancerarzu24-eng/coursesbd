<?php
/**
 * Frontend: Checkout System for Digital Products
 */

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Security.php';
require_once __DIR__ . '/classes/Auth.php';

use Classes\Auth;
use Classes\Database;
use Classes\Security;

Auth::startSession();
if (!Auth::isLoggedIn()) {
    header("Location: /auth.php?action=login&redirect=" . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

$db = Database::getInstance();
$user = Auth::getCurrentUser();

$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
$stmt = $db->prepare("SELECT * FROM products WHERE id = ? AND status = 'published'");
$stmt->execute([$product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    header("Location: /digital-products.php");
    exit();
}

$price = $product['sale_price'] && $product['sale_price'] < $product['price'] ? $product['sale_price'] : $product['price'];
$discount = 0;
$coupon_code = '';

// Handle coupon
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_coupon'])) {
    if (!isset($_POST['csrf_token']) || !Security::validateCsrf($_POST['csrf_token'])) {
        die("CSRF token validation failed.");
    }

    $code = strtoupper(trim(Security::sanitize($_POST['coupon_code'])));
    $stmtC = $db->prepare("SELECT * FROM coupons WHERE code = ? AND status = 'active' AND (usage_limit IS NULL OR usage_count < usage_limit) AND (start_date IS NULL OR start_date <= CURRENT_TIMESTAMP) AND (expiry_date IS NULL OR expiry_date >= CURRENT_TIMESTAMP)");
    $stmtC->execute([$code]);
    $coupon = $stmtC->fetch(PDO::FETCH_ASSOC);

    if ($coupon && ($coupon['minimum_order'] === null || $price >= $coupon['minimum_order'])) {
        $coupon_code = $coupon['code'];
        if ($coupon['discount_type'] === 'percentage') {
            $discount = ($price * $coupon['discount_amount']) / 100;
        } else {
            $discount = $coupon['discount_amount'];
        }
        if ($coupon['maximum_discount'] && $discount > $coupon['maximum_discount']) {
            $discount = $coupon['maximum_discount'];
        }
        if ($discount > $price) $discount = $price;
        $_SESSION['checkout_coupon'] = ['code' => $coupon_code, 'discount' => $discount];
    } else {
        $error = "Invalid or expired coupon.";
    }
}

if (isset($_SESSION['checkout_coupon'])) {
    $coupon_code = $_SESSION['checkout_coupon']['code'];
    $discount = $_SESSION['checkout_coupon']['discount'];
}
$total = max(0, $price - $discount);

// Handle Mock Payment Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_payment'])) {
    if (!isset($_POST['csrf_token']) || !Security::validateCsrf($_POST['csrf_token'])) {
        die("CSRF token validation failed.");
    }

    $billing_name = Security::sanitize($_POST['billing_name']);
    $billing_email = Security::sanitize($_POST['billing_email']);
    $order_number = 'ORD-' . strtoupper(uniqid());

    try {
        $db->beginTransaction();

        $stmtOrder = $db->prepare("INSERT INTO orders (user_id, order_number, subtotal, discount, total, payment_status, order_status, billing_info) VALUES (?, ?, ?, ?, ?, 'paid', 'completed', ?)");
        $billing_info = json_encode(['name' => $billing_name, 'email' => $billing_email]);
        $stmtOrder->execute([$user['id'], $order_number, $price, $discount, $total, $billing_info]);
        $order_id = $db->lastInsertId();

        $stmtItem = $db->prepare("INSERT INTO order_items (order_id, product_id, product_name, price, quantity) VALUES (?, ?, ?, ?, 1)");
        $stmtItem->execute([$order_id, $product['id'], $product['title'], $price]);

        if ($coupon_code) {
            $db->prepare("UPDATE coupons SET usage_count = usage_count + 1 WHERE code = ?")->execute([$coupon_code]);
        }

        // Generate download token
        $token = bin2hex(random_bytes(32));
        $expires = $product['download_expiry'] ? date('Y-m-d H:i:s', strtotime("+{$product['download_expiry']} days")) : null;
        $db->prepare("INSERT INTO order_downloads (order_id, product_id, user_id, download_token, expires_at) VALUES (?, ?, ?, ?, ?)")->execute([$order_id, $product['id'], $user['id'], $token, $expires]);

        $db->commit();
        unset($_SESSION['checkout_coupon']);
        header("Location: /order-success.php?order=" . $order_number);
        exit();
    } catch (\Exception $e) {
        $db->rollBack();
        $error = "Payment failed: " . $e->getMessage();
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="fw-bold text-primary">Checkout</h1>
            <p class="text-muted">Complete your secure payment to get instant access.</p>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger rounded-3 shadow-sm"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="row g-5">
        <div class="col-lg-7">
            <div class="card glass-card shadow-sm border-0 mb-4 p-4">
                <h4 class="fw-bold mb-4">Billing Information</h4>
                <form action="" method="POST" id="checkoutForm">
                    <input type="hidden" name="csrf_token" value="<?php echo Security::generateToken(); ?>">
                    <input type="hidden" name="process_payment" value="1">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label fw-semibold">Full Name</label>
                            <input type="text" name="billing_name" class="form-control bg-light" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-semibold">Email Address</label>
                            <input type="email" name="billing_email" class="form-control bg-light" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                    </div>

                    <hr class="my-4">
                    <h4 class="fw-bold mb-4">Payment Method</h4>
                    <div class="alert alert-info rounded-3">
                        <i class="bi bi-info-circle-fill me-2"></i> This is a mock payment gateway. No real charges will be made.
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-3 rounded-pill fw-bold fs-5 shadow-sm mt-3">
                        Pay $<?php echo number_format($total, 2); ?> Now
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card bg-light shadow-sm border-0 p-4 rounded-4 sticky-top" style="top: 100px;">
                <h4 class="fw-bold mb-4">Order Summary</h4>

                <div class="d-flex gap-3 mb-4 pb-4 border-bottom">
                    <?php if ($product['featured_image']): ?>
                        <img src="<?php echo htmlspecialchars($product['featured_image']); ?>" class="rounded-3 object-fit-cover" width="80" height="80">
                    <?php else: ?>
                        <div class="bg-white rounded-3 d-flex align-items-center justify-content-center text-muted" style="width:80px;height:80px;"><i class="bi bi-image fs-3"></i></div>
                    <?php endif; ?>
                    <div>
                        <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($product['title']); ?></h6>
                        <span class="text-primary fw-bold">$<?php echo number_format($price, 2); ?></span>
                    </div>
                </div>

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Subtotal</span>
                    <span class="fw-semibold">$<?php echo number_format($price, 2); ?></span>
                </div>

                <?php if ($discount > 0): ?>
                    <div class="d-flex justify-content-between mb-3 text-success">
                        <span>Discount <?php if($coupon_code) echo "(Code: $coupon_code)"; ?></span>
                        <span class="fw-semibold">-$<?php echo number_format($discount, 2); ?></span>
                    </div>
                <?php endif; ?>

                <div class="d-flex justify-content-between mb-4 pt-3 border-top">
                    <span class="fs-5 fw-bold text-dark">Total</span>
                    <span class="fs-4 fw-bold text-primary">$<?php echo number_format($total, 2); ?></span>
                </div>

                <form action="" method="POST" class="mt-4 pt-4 border-top">
                    <input type="hidden" name="csrf_token" value="<?php echo Security::generateToken(); ?>">
                    <label class="form-label fw-semibold">Have a coupon?</label>
                    <div class="input-group">
                        <input type="hidden" name="apply_coupon" value="1">
                        <input type="text" name="coupon_code" class="form-control" placeholder="Enter code" value="<?php echo htmlspecialchars($coupon_code); ?>">
                        <button class="btn btn-outline-primary" type="submit">Apply</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
