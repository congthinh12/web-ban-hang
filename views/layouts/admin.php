<?php

declare(strict_types=1);

$user = current_user();
$successFlash = flash('success');
$errorFlash = flash('error');
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/admin', PHP_URL_PATH) ?: '/admin';
?>
<!DOCTYPE html>
<html lang="vi" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle ?? 'Admin — Aura Store') ?></title>
    <script>
      (function () {
        var saved = localStorage.getItem('aura-theme');
        if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
          document.documentElement.setAttribute('data-theme', 'dark');
        }
      })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/variables.css">
    <link rel="stylesheet" href="/assets/css/base.css">
    <link rel="stylesheet" href="/assets/css/components.css">
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
    <div id="admin-backdrop" class="drawer-backdrop"></div>
    <div class="admin-shell">
        <aside id="admin-sidebar" class="admin-sidebar" aria-label="Menu quản trị">
            <div class="admin-sidebar-top">
                <a href="/admin" class="admin-brand">
                    <span class="brand-mark" aria-hidden="true">A</span>
                    <span>Aura Admin</span>
                </a>
                <button type="button" class="icon-btn admin-sidebar-close" data-close-admin-menu aria-label="Đóng menu quản trị">✕</button>
            </div>

            <div class="admin-user-chip">
                <div style="font-weight:700;color:#ffffff"><?= e($user['full_name'] ?? 'Admin') ?></div>
                <div style="opacity:0.75"><?= e($user['email'] ?? '') ?></div>
            </div>

            <nav class="admin-nav" aria-label="Điều hướng quản trị">
                <a href="/admin" class="admin-nav-link <?= $currentPath === '/admin' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="9"></rect><rect x="14" y="3" width="7" height="5"></rect>
                        <rect x="14" y="12" width="7" height="9"></rect><rect x="3" y="16" width="7" height="5"></rect>
                    </svg>
                    <span>Tổng quan &amp; Báo cáo</span>
                </a>
                <a href="/admin/products" class="admin-nav-link <?= str_starts_with($currentPath, '/admin/products') ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                        <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line>
                    </svg>
                    <span>Quản lý sản phẩm</span>
                </a>
                <a href="/admin/categories" class="admin-nav-link <?= str_starts_with($currentPath, '/admin/categories') ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
                    </svg>
                    <span>Quản lý danh mục</span>
                </a>
                <a href="/admin/orders" class="admin-nav-link <?= str_starts_with($currentPath, '/admin/orders') ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                        <line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path>
                    </svg>
                    <span>Quản lý đơn hàng</span>
                </a>
                <a href="/admin/coupons" class="admin-nav-link <?= str_starts_with($currentPath, '/admin/coupons') ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                        <line x1="7" y1="7" x2="7.01" y2="7"></line>
                    </svg>
                    <span>Mã giảm giá</span>
                </a>
                <a href="/admin/reviews" class="admin-nav-link <?= str_starts_with($currentPath, '/admin/reviews') ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                    </svg>
                    <span>Quản lý đánh giá</span>
                </a>
                <a href="/admin/customers" class="admin-nav-link <?= str_starts_with($currentPath, '/admin/customers') ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                    </svg>
                    <span>Khách hàng</span>
                </a>
                <a href="/admin/warranties" class="admin-nav-link <?= str_starts_with($currentPath, '/admin/warranties') ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    </svg>
                    <span>Bảo hành điện tử</span>
                </a>
                <a href="/admin/questions" class="admin-nav-link <?= str_starts_with($currentPath, '/admin/questions') ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                    <span>Hỏi &amp; Đáp (Q&amp;A)</span>
                </a>
                <a href="/admin/flash-sales" class="admin-nav-link <?= str_starts_with($currentPath, '/admin/flash-sales') ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                    </svg>
                    <span>Flash Sale</span>
                </a>
                <a href="/admin/banners" class="admin-nav-link <?= str_starts_with($currentPath, '/admin/banners') ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                        <circle cx="8.5" cy="8.5" r="1.5"></circle>
                        <polyline points="21 15 16 10 5 21"></polyline>
                    </svg>
                    <span>Banner trang chủ</span>
                </a>
                <a href="/admin/blog" class="admin-nav-link <?= str_starts_with($currentPath, '/admin/blog') ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                    </svg>
                    <span>Blog công nghệ</span>
                </a>
                <a href="/" class="admin-nav-link">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                        <polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line>
                    </svg>
                    <span>Xem cửa hàng</span>
                </a>
            </nav>

            <form action="/logout" method="post" style="margin-top:auto">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline btn-sm btn-block"
                        style="background:rgba(255,255,255,0.08);color:#fff;border-color:rgba(255,255,255,0.16)">
                    Đăng xuất
                </button>
            </form>
        </aside>

        <div class="admin-workspace">
            <header class="admin-topbar">
                <div style="display:flex;align-items:center;gap:10px;min-width:0">
                    <button
                        type="button"
                        id="admin-menu-toggle"
                        class="icon-btn admin-menu-btn"
                        aria-label="Mở menu quản trị"
                        aria-expanded="false"
                        aria-controls="admin-sidebar"
                    >
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <line x1="3" y1="12" x2="21" y2="12"></line>
                            <line x1="3" y1="18" x2="21" y2="18"></line>
                        </svg>
                    </button>
                    <div class="admin-topbar-title">
                        Aura Store Management Console
                    </div>
                </div>
                <div style="display:flex;align-items:center;gap:10px">
                    <button type="button" class="icon-btn" data-theme-toggle aria-label="Chuyển chế độ sáng/tối" aria-pressed="false">
                        <svg data-icon-moon width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                        </svg>
                        <svg data-icon-sun style="display:none" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="12" cy="12" r="5"></circle>
                            <line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line>
                            <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                            <line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line>
                        </svg>
                    </button>
                    <a href="/admin/orders/export" class="btn btn-outline btn-sm">Xuất CSV đơn hàng</a>
                </div>
            </header>

            <main class="admin-main">
                <?php if (is_string($successFlash) && $successFlash !== ''): ?>
                    <div class="alert alert-success" role="status"><?= e($successFlash) ?></div>
                <?php endif; ?>
                <?php if (is_string($errorFlash) && $errorFlash !== ''): ?>
                    <div class="alert alert-error" role="alert"><?= e($errorFlash) ?></div>
                <?php endif; ?>

                <?= $content ?>
            </main>
        </div>
    </div>

    <!-- Custom Confirm Modal -->
    <div id="custom-confirm-modal" class="modal-overlay" aria-hidden="true" role="dialog" aria-labelledby="custom-confirm-title">
        <div class="modal-dialog" style="max-width:420px">
            <div class="modal-header" style="margin-bottom:0.75rem">
                <h2 id="custom-confirm-title" style="font-size:var(--text-lg);margin-bottom:0">Xác nhận thao tác</h2>
                <button type="button" class="icon-btn" data-close-confirm aria-label="Đóng">✕</button>
            </div>
            <p id="custom-confirm-message" style="color:var(--text-secondary);font-size:var(--text-sm);margin-bottom:1.5rem"></p>
            <div style="display:flex;justify-content:flex-end;gap:8px">
                <button type="button" class="btn btn-outline btn-sm" data-close-confirm>Hủy bỏ</button>
                <button type="button" id="custom-confirm-ok" class="btn btn-danger btn-sm">Xác nhận</button>
            </div>
        </div>
    </div>

    <script type="module" src="/assets/js/ui.js"></script>
    <script type="module" src="/assets/js/admin-chart.js"></script>
</body>
</html>
