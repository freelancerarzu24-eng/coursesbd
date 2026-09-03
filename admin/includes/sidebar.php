<?php
/**
 * Modern High-End Admin Sidebar with Tailwind CSS
 */
?>
<!-- Navigation Sidebar -->
<aside class="w-64 bg-slate-900 text-white min-h-screen d-flex flex-column transition-all duration-300 shadow-lg border-end border-dark">
    <div class="p-4 d-flex align-items-center gap-3 border-bottom border-secondary border-opacity-20">
        <div class="bg-primary bg-opacity-10 text-primary p-2 rounded-3">
            <i class="bi bi-mortarboard-fill fs-4"></i>
        </div>
        <div>
            <h5 class="fw-bold mb-0 text-white" style="letter-spacing: 0.5px;">Courses BD</h5>
            <span class="small text-muted font-monospace" style="font-size: 0.75rem;">ADMIN PANEL</span>
        </div>
    </div>

    <div class="flex-grow-1 px-3 py-3 overflow-y-auto">
        <ul class="nav flex-column gap-1">
            <li class="nav-item">
                <a href="/admin/index.php" class="nav-link d-flex align-items-center gap-3 px-3 py-2.5 rounded-3 text-gray-300 hover-bg-slate-800 transition-colors text-decoration-none">
                    <i class="bi bi-speedometer2 fs-5"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="/admin/posts.php" class="nav-link d-flex align-items-center gap-3 px-3 py-2.5 rounded-3 text-gray-300 hover-bg-slate-800 transition-colors text-decoration-none">
                    <i class="bi bi-file-earmark-text fs-5"></i>
                    <span>Manage Posts</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="/admin/categories.php" class="nav-link d-flex align-items-center gap-3 px-3 py-2.5 rounded-3 text-gray-300 hover-bg-slate-800 transition-colors text-decoration-none">
                    <i class="bi bi-tags fs-5"></i>
                    <span>Categories</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="/admin/quizzes.php" class="nav-link d-flex align-items-center gap-3 px-3 py-2.5 rounded-3 text-dark-emphasis text-white px-3 py-2 rounded">
                    <i class="bi bi-check-square fs-5"></i>
                    <span class="ms-2">Quizzes</span>
                </a>
        </li>
        <li class="nav-item">
            <a href="/admin/pdfs.php" class="nav-link d-flex align-items-center gap-3 px-3 py-2.5 rounded-3 text-gray-300 hover-bg-slate-800 transition-colors text-decoration-none">
                <i class="bi bi-file-earmark-pdf fs-5"></i>
                <span>PDF Library</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="/admin/ads.php" class="nav-link d-flex align-items-center gap-3 text-dark px-3 py-2 rounded">
                <i class="bi bi-megaphone fs-5"></i>
                <span>Ads Management</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="/admin/settings.php" class="nav-link text-dark px-3 py-2 rounded d-flex align-items-center gap-2">
                <i class="bi bi-gear fs-5"></i>
                <span>Theme Settings</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="/admin/media.php" class="nav-link text-dark px-3 py-2 rounded d-flex align-items-center gap-2">
                <i class="bi bi-images fs-5"></i>
                <span>Media Library</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="/admin/backups.php" class="nav-link text-dark px-3 py-2 rounded d-flex align-items-center gap-2">
                <i class="bi bi-cloud-arrow-up-fill fs-5"></i>
                <span>Backups</span>
            </a>
        </li>
        <li class="nav-item border-top border-secondary border-opacity-20 mt-4 pt-3">
            <span class="px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Digital Products</span>
        </li>
        <li class="nav-item">
            <a href="/admin/products.php" class="nav-link d-flex align-items-center gap-3 px-3 py-2.5 rounded-3 text-gray-300 hover-bg-slate-800 transition-colors text-decoration-none">
                <i class="bi bi-bag-fill fs-5"></i>
                <span>Products</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="/admin/product-categories.php" class="nav-link d-flex align-items-center gap-3 px-3 py-2.5 rounded-3 text-gray-300 hover-bg-slate-800 transition-colors text-decoration-none">
                <i class="bi bi-tags-fill fs-5"></i>
                <span>Product Categories</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="/admin/product-orders.php" class="nav-link d-flex align-items-center gap-3 px-3 py-2.5 rounded-3 text-gray-300 hover-bg-slate-800 transition-colors text-decoration-none">
                <i class="bi bi-cart-fill fs-5"></i>
                <span>Orders</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="/admin/product-reviews.php" class="nav-link d-flex align-items-center gap-3 px-3 py-2.5 rounded-3 text-gray-300 hover-bg-slate-800 transition-colors text-decoration-none">
                <i class="bi bi-star-fill fs-5"></i>
                <span>Reviews</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="/admin/coupons.php" class="nav-link d-flex align-items-center gap-3 px-3 py-2.5 rounded-3 text-gray-300 hover-bg-slate-800 transition-colors text-decoration-none">
                <i class="bi bi-ticket-detailed-fill fs-5"></i>
                <span>Coupons</span>
            </a>
        </li>
        <li class="nav-item border-top border-secondary border-opacity-20 mt-4 pt-3">
            <a href="/auth.php?action=logout" class="nav-link d-flex align-items-center gap-3 px-3 py-2.5 rounded-3 text-danger hover-bg-red-950 hover-bg-opacity-20 transition-colors text-decoration-none">
                <i class="bi bi-box-arrow-right fs-5"></i>
                <span>Logout</span>
            </a>
        </li>
    </ul>
</div>
</aside>
