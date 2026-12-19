<?php

declare(strict_types=1);

$user = current_user();
$cartCount = (int) ($sharedCartCount ?? 0);
$wishlistCount = (int) ($sharedWishlistCount ?? 0);
$unreadNotifCount = (int) ($sharedUnreadNotifCount ?? 0);
$successFlash = flash('success');
$errorFlash = flash('error');
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
?>
<!DOCTYPE html>
<html lang="vi" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle ?? 'Aura Store') ?></title>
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
    <link rel="stylesheet" href="/assets/css/layout.css">
    <link rel="stylesheet" href="/assets/css/components.css?v=3">
    <link rel="stylesheet" href="/assets/css/pages.css">
</head>
<body>
    <div class="promo-topbar">
        <div class="container promo-topbar-inner">
            <div class="promo-highlight">
                <span class="promo-pill">VOUCHER</span>
                <span>Nhập mã <strong>AURA10</strong> giảm ngay 10% (tối đa 500.000₫) • Miễn phí giao hàng nội thành đơn từ 2 triệu</span>
            </div>
            <div class="promo-links">
                <a href="/track-order">Tra cứu đơn hàng</a>
                <a href="/wishlist">Yêu thích</a>
                <?php if (is_admin()): ?>
                    <a href="/admin">Trang quản trị</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <header class="site-header">
        <div class="container header-inner">
            <a href="/" class="brand-logo">
                <span class="brand-mark" aria-hidden="true">A</span>
                <span>Aura Store</span>
            </a>

            <nav class="nav-links" aria-label="Điều hướng chính">
                <a href="/" class="nav-link <?= $currentPath === '/' ? 'active' : '' ?>">Trang chủ</a>
                <a href="/products" class="nav-link <?= str_starts_with($currentPath, '/products') ? 'active' : '' ?>">Cửa hàng</a>
                <a href="/blog" class="nav-link <?= str_starts_with($currentPath, '/blog') ? 'active' : '' ?>">Blog</a>
                <a href="/warranty" class="nav-link <?= str_starts_with($currentPath, '/warranty') ? 'active' : '' ?>">Bảo hành</a>
                <a href="/track-order" class="nav-link <?= $currentPath === '/track-order' ? 'active' : '' ?>">Tra cứu đơn</a>
                <?php if ($user !== null): ?>
                    <a href="/account/orders" class="nav-link <?= str_starts_with($currentPath, '/account/orders') ? 'active' : '' ?>">Đơn của tôi</a>
                <?php endif; ?>
                <?php if (is_admin()): ?>
                    <a href="/admin" class="nav-link">Quản trị</a>
                <?php endif; ?>
            </nav>

            <form action="/products" method="get" class="header-search" role="search">
                <div class="search-input-wrap">
                    <label for="header-search-input" class="sr-only">Tìm kiếm sản phẩm</label>
                    <input
                        id="header-search-input"
                        type="search"
                        name="q"
                        class="search-input"
                        placeholder="Tìm tai nghe, laptop, đồng hồ..."
                        autocomplete="off"
                        value="<?= e($_GET['q'] ?? '') ?>"
                    >
                    <button type="submit" class="search-submit" aria-label="Tìm kiếm">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                    </button>
                </div>
                <div id="live-search-dropdown" class="live-search-dropdown" role="listbox" aria-label="Gợi ý tìm kiếm"></div>
            </form>

            <div class="header-actions">
                <button type="button" class="icon-btn" data-theme-toggle aria-label="Chuyển chế độ sáng/tối" aria-pressed="false">
                    <svg data-icon-moon width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                    </svg>
                    <svg data-icon-sun style="display:none" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="5"></circle>
                        <line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line>
                        <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                        <line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line>
                        <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                    </svg>
                </button>

                <?php if ($user !== null): ?>
                <div class="notif-wrap">
                    <button type="button" id="notif-bell-btn" class="icon-btn" aria-label="Thông báo" aria-expanded="false">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                        </svg>
                        <span class="count-badge" data-notif-count style="<?= $unreadNotifCount > 0 ? '' : 'display:none' ?>"><?= e($unreadNotifCount) ?></span>
                    </button>
                    <div id="notif-dropdown" class="notif-dropdown" role="region" aria-label="Danh sách thông báo">
                        <div class="notif-dropdown-header">
                            <span>Thông báo</span>
                            <button type="button" id="notif-mark-all" class="btn btn-ghost btn-sm" style="padding:2px 6px;font-size:0.72rem">Đánh dấu đã đọc</button>
                        </div>
                        <div id="notif-list" class="notif-list"></div>
                    </div>
                </div>
                <?php endif; ?>

                <a href="/wishlist" class="icon-btn header-wishlist-btn" aria-label="Danh sách yêu thích">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                    </svg>
                    <span class="count-badge count-badge--subtle" data-wishlist-count><?= e($wishlistCount) ?></span>
                </a>

                <button type="button" class="icon-btn" data-open-cart-drawer aria-label="Mở giỏ hàng">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="9" cy="21" r="1"></circle>
                        <circle cx="20" cy="21" r="1"></circle>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                    </svg>
                    <span class="count-badge" data-cart-count><?= e($cartCount) ?></span>
                </button>

                <div class="header-auth-desktop">
                    <?php if ($user === null): ?>
                        <a href="/login" class="btn btn-outline btn-sm">Đăng nhập</a>
                        <a href="/register" class="btn btn-primary btn-sm">Đăng ký</a>
                    <?php else: ?>
                        <form action="/logout" method="post" style="display:inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline btn-sm">Đăng xuất</button>
                        </form>
                    <?php endif; ?>
                </div>

                <button
                    type="button"
                    id="mobile-menu-toggle"
                    class="icon-btn mobile-menu-btn"
                    aria-label="Mở menu điều hướng"
                    aria-expanded="false"
                    aria-controls="mobile-drawer"
                >
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <!-- Shared Backdrop for Mobile Drawer & Slide-over Cart Drawer -->
    <div id="global-backdrop" class="drawer-backdrop"></div>

    <!-- Off-Canvas Mobile Menu Drawer -->
    <aside id="mobile-drawer" class="mobile-drawer" aria-label="Menu di động">
        <div class="mobile-drawer-header">
            <a href="/" class="brand-logo">
                <span class="brand-mark" aria-hidden="true">A</span>
                <span>Aura Store</span>
            </a>
            <button type="button" class="icon-btn" data-close-mobile-menu aria-label="Đóng menu">✕</button>
        </div>

        <form action="/products" method="get" class="search-input-wrap">
            <input type="search" name="q" class="search-input" placeholder="Tìm kiếm sản phẩm..." value="<?= e($_GET['q'] ?? '') ?>">
        </form>

        <nav class="mobile-drawer-links">
            <a href="/" class="mobile-drawer-link <?= $currentPath === '/' ? 'active' : '' ?>">Trang chủ</a>
            <a href="/products" class="mobile-drawer-link <?= str_starts_with($currentPath, '/products') ? 'active' : '' ?>">Cửa hàng sản phẩm</a>
            <a href="/blog" class="mobile-drawer-link <?= str_starts_with($currentPath, '/blog') ? 'active' : '' ?>">Blog công nghệ</a>
            <a href="/warranty" class="mobile-drawer-link <?= str_starts_with($currentPath, '/warranty') ? 'active' : '' ?>">Bảo hành điện tử</a>
            <a href="/compare" class="mobile-drawer-link <?= $currentPath === '/compare' ? 'active' : '' ?>">So sánh sản phẩm</a>
            <a href="/wishlist" class="mobile-drawer-link <?= $currentPath === '/wishlist' ? 'active' : '' ?>">Yêu thích</a>
            <a href="/cart" class="mobile-drawer-link <?= $currentPath === '/cart' ? 'active' : '' ?>">Giỏ hàng</a>
            <a href="/track-order" class="mobile-drawer-link <?= $currentPath === '/track-order' ? 'active' : '' ?>">Tra cứu đơn hàng</a>
            <?php if ($user !== null): ?>
                <a href="/account/profile" class="mobile-drawer-link <?= str_starts_with($currentPath, '/account/profile') ? 'active' : '' ?>">Tài khoản của tôi</a>
                <a href="/account/orders" class="mobile-drawer-link <?= str_starts_with($currentPath, '/account/orders') ? 'active' : '' ?>">Lịch sử đơn hàng</a>
            <?php endif; ?>
            <?php if (is_admin()): ?>
                <a href="/admin" class="mobile-drawer-link">Trang quản trị Admin</a>
            <?php endif; ?>
        </nav>

        <div style="margin-top:auto;display:grid;gap:8px">
            <?php if ($user === null): ?>
                <a href="/login" class="btn btn-outline btn-block">Đăng nhập</a>
                <a href="/register" class="btn btn-primary btn-block">Đăng ký tài khoản</a>
            <?php else: ?>
                <form action="/logout" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline btn-block">Đăng xuất (<?= e($user['full_name']) ?>)</button>
                </form>
            <?php endif; ?>
        </div>
    </aside>

    <!-- Slide-Over Cart Drawer -->
    <aside id="cart-drawer" class="cart-drawer" aria-label="Giỏ hàng nhanh" aria-hidden="true">
        <div class="cart-drawer-header">
            <div style="display:flex;align-items:center;gap:8px">
                <h2 style="font-size:var(--text-lg);margin-bottom:0">Giỏ hàng</h2>
                <span class="count-badge" data-cart-count><?= e($cartCount) ?></span>
            </div>
            <button type="button" class="icon-btn" data-close-cart-drawer aria-label="Đóng giỏ hàng">✕</button>
        </div>
        <div id="cart-drawer-freeship"></div>
        <div id="cart-drawer-body" class="cart-drawer-body"></div>
        <div id="cart-drawer-footer" class="cart-drawer-footer"></div>
    </aside>

    <main class="main-content">
        <div class="container">
            <?php if (is_string($successFlash) && $successFlash !== ''): ?>
                <div class="alert alert-success" role="status"><?= e($successFlash) ?></div>
            <?php endif; ?>
            <?php if (is_string($errorFlash) && $errorFlash !== ''): ?>
                <div class="alert alert-error" role="alert"><?= e($errorFlash) ?></div>
            <?php endif; ?>

            <?= $content ?>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <div class="brand-logo" style="margin-bottom:0.75rem">
                        <span class="brand-mark" aria-hidden="true">A</span>
                        <span>Aura Store</span>
                    </div>
                    <p style="max-width:36ch;margin-bottom:0">
                        Hệ thống bán lẻ thiết bị công nghệ tối giản, chính hãng với trải nghiệm mua sắm tốc độ, bảo mật và thanh toán VietQR thông minh.
                    </p>
                </div>
                <div>
                    <h3 class="footer-heading">Mua sắm</h3>
                    <ul class="footer-list">
                        <li><a href="/products">Tất cả sản phẩm</a></li>
                        <li><a href="/products?on_sale=1&sort=discount">Ưu đãi giảm giá</a></li>
                        <li><a href="/wishlist">Sản phẩm yêu thích</a></li>
                        <li><a href="/cart">Giỏ hàng của bạn</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="footer-heading">Hỗ trợ</h3>
                    <ul class="footer-list">
                        <li><a href="/track-order">Tra cứu đơn hàng</a></li>
                        <?php if ($user === null): ?>
                            <li><a href="/login">Đăng nhập</a></li>
                            <li><a href="/register">Đăng ký thành viên</a></li>
                        <?php else: ?>
                            <li><a href="/account/orders">Lịch sử đơn hàng</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div>
                    <h3 class="footer-heading">Mã ưu đãi hiện có</h3>
                    <ul class="footer-list" style="font-size:var(--text-xs)">
                        <li><strong>AURA10</strong> — Giảm 10% (tối đa 500k)</li>
                        <li><strong>GIAM200K</strong> — Giảm 200k đơn từ 2tr</li>
                        <li><strong>WELCOME50</strong> — Giảm ngay 50k</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <span>© <?= e(date('Y')) ?> Aura Store. Thiết kế &amp; phát triển theo chuẩn kiến trúc phân tầng PHP PDO.</span>
                <span>Hotline: 1900 8868 • Hỗ trợ 24/7</span>
            </div>
        </div>
    </footer>

    <!-- Global Quick View Modal -->
    <div id="quick-view-modal" class="modal-overlay" aria-hidden="true" role="dialog" aria-labelledby="qv-title">
        <div class="modal-dialog" style="max-width:740px">
            <div class="modal-header">
                <h2 id="qv-title" style="font-size:var(--text-lg);margin-bottom:0">Xem nhanh sản phẩm</h2>
                <button type="button" class="icon-btn" data-close-quick-view aria-label="Đóng xem nhanh">✕</button>
            </div>
            <div id="quick-view-body"></div>
        </div>
    </div>

    <!-- Scroll To Top Floating Button -->
    <button type="button" id="scroll-top-btn" class="scroll-top-btn" aria-label="Cuộn lên đầu trang">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <polyline points="18 15 12 9 6 15"></polyline>
        </svg>
    </button>

    <!-- Floating Compare Tray -->
    <div id="compare-tray" class="compare-tray" role="region" aria-label="Thanh so sánh sản phẩm">
        <div id="compare-tray-items" class="compare-tray-items"></div>
        <div style="display:flex;align-items:center;gap:8px">
            <button type="button" class="btn btn-ghost btn-sm" data-compare-clear>Xóa</button>
            <a id="compare-tray-go" href="/compare" class="btn btn-accent btn-sm">So sánh ngay →</a>
        </div>
    </div>

    <!-- Custom Confirm Modal (replaces native browser confirm) -->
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

    <!-- Mobile Native-like Bottom Navigation Bar -->
    <nav class="mobile-bottom-nav" aria-label="Điều hướng nhanh di động">
        <a href="/" class="bottom-nav-item <?= $currentPath === '/' ? 'active' : '' ?>">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
            <span>Trang chủ</span>
        </a>
        <a href="/products" class="bottom-nav-item <?= str_starts_with($currentPath, '/products') ? 'active' : '' ?>">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
            <span>Cửa hàng</span>
        </a>
        <a href="/compare" class="bottom-nav-item <?= $currentPath === '/compare' ? 'active' : '' ?>" data-open-compare-page>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
            <span class="bottom-nav-badge" data-compare-count>0</span>
            <span>So sánh</span>
        </a>
        <button type="button" class="bottom-nav-item" data-open-cart-drawer>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
            <span class="bottom-nav-badge" data-cart-count><?= e($cartCount) ?></span>
            <span>Giỏ hàng</span>
        </button>
        <a href="<?= $user !== null ? '/account/profile' : '/login' ?>" class="bottom-nav-item <?= str_starts_with($currentPath, '/account') ? 'active' : '' ?>">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
            <span>Tài khoản</span>
        </a>
    </nav>

    <!-- Floating Aura Advisor Chat Widget -->
    <button type="button" id="assistant-toggle-btn" class="assistant-fab" aria-expanded="false" aria-controls="assistant-panel">
        <span class="assistant-fab-dot" aria-hidden="true"></span>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
        </svg>
        <span>Tư vấn nhanh</span>
    </button>

    <section id="assistant-panel" class="assistant-panel" aria-hidden="true" role="dialog" aria-label="Trợ lý tư vấn sản phẩm Aura Advisor">
        <header class="assistant-header">
            <div class="assistant-brand">
                <div class="assistant-avatar" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path d="M12 2L2 7l10 5 10-5-10-5z"></path>
                        <path d="M2 17l10 5 10-5"></path>
                        <path d="M2 12l10 5 10-5"></path>
                    </svg>
                </div>
                <div>
                    <div class="assistant-title">Aura Advisor</div>
                    <div class="assistant-status"><span class="assistant-online-dot" aria-hidden="true"></span> Trực tuyến • Tư vấn &amp; gợi ý 24/7</div>
                </div>
            </div>
            <div class="assistant-header-actions">
                <button type="button" id="assistant-expand-btn" class="assistant-icon-btn" title="Phóng to / Thu nhỏ" aria-label="Phóng to khung chat">⤢</button>
                <button type="button" id="assistant-reset-btn" class="assistant-icon-btn" title="Làm mới cuộc trò chuyện" aria-label="Làm mới cuộc trò chuyện">↻</button>
                <button type="button" id="assistant-close-btn" class="assistant-icon-btn" title="Đóng khung chat" aria-label="Đóng khung chat">✕</button>
            </div>
        </header>

        <div class="assistant-tabs" role="tablist" aria-label="Chế độ tư vấn nhanh">
            <button type="button" class="assistant-tab is-active" role="tab" aria-selected="true" data-assistant-tab="chat">
                Chat tư vấn
            </button>
            <button type="button" class="assistant-tab" role="tab" aria-selected="false" data-assistant-tab="finder">
                Chọn theo nhu cầu
            </button>
        </div>

        <div id="assistant-pane-chat" class="assistant-pane is-active" role="tabpanel">
            <div id="assistant-messages" class="assistant-messages" aria-live="polite"></div>
            <div id="assistant-chips" class="assistant-chips"></div>
            <form id="assistant-form" class="assistant-form">
                <input id="assistant-input" type="text" class="form-control" placeholder="VD: tai nghe dưới 5tr, mã giảm giá..." autocomplete="off">
                <button type="submit" class="btn btn-primary btn-sm assistant-send-btn">Gửi</button>
            </form>
        </div>

        <div id="assistant-pane-finder" class="assistant-pane" role="tabpanel" hidden>
            <form id="assistant-finder-form" class="assistant-finder">
                <div class="assistant-finder-group">
                    <label class="assistant-finder-label" for="assistant-finder-category">1. Bạn đang quan tâm nhóm sản phẩm nào?</label>
                    <select id="assistant-finder-category" name="category_id" class="form-control">
                        <option value="0">Tất cả danh mục</option>
                    </select>
                </div>

                <div class="assistant-finder-group">
                    <span class="assistant-finder-label">2. Ngân sách dự kiến</span>
                    <div class="assistant-option-grid" data-finder-group="budget">
                        <button type="button" class="assistant-option-pill is-selected" data-value="all">Tất cả</button>
                        <button type="button" class="assistant-option-pill" data-value="under_1m">Dưới 1tr</button>
                        <button type="button" class="assistant-option-pill" data-value="1m_3m">1 - 3 triệu</button>
                        <button type="button" class="assistant-option-pill" data-value="3m_7m">3 - 7 triệu</button>
                        <button type="button" class="assistant-option-pill" data-value="7m_15m">7 - 15 triệu</button>
                        <button type="button" class="assistant-option-pill" data-value="over_15m">Trên 15tr</button>
                    </div>
                </div>

                <div class="assistant-finder-group">
                    <span class="assistant-finder-label">3. Ưu tiên gợi ý</span>
                    <div class="assistant-option-grid assistant-option-grid--2" data-finder-group="sort">
                        <button type="button" class="assistant-option-pill is-selected" data-value="discount">Ưu đãi tốt nhất</button>
                        <button type="button" class="assistant-option-pill" data-value="newest">Mới ra mắt</button>
                        <button type="button" class="assistant-option-pill" data-value="price_asc">Giá thấp → cao</button>
                        <button type="button" class="assistant-option-pill" data-value="price_desc">Cao cấp nhất</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-accent btn-block">Gợi ý sản phẩm phù hợp</button>

                <div class="assistant-shortcuts">
                    <div class="assistant-finder-label">Truy cập nhanh</div>
                    <div class="assistant-shortcut-grid">
                        <button type="button" class="assistant-shortcut-btn" data-quick-ask="Flash Sale hôm nay">⚡ Flash Sale</button>
                        <button type="button" class="assistant-shortcut-btn" data-quick-ask="Mã giảm giá hôm nay">🎟️ Mã giảm giá</button>
                        <button type="button" class="assistant-shortcut-btn" data-quick-ask="Kiểm tra đơn hàng">📦 Đơn hàng</button>
                        <button type="button" class="assistant-shortcut-btn" data-quick-ask="Chính sách bảo hành">🛡️ Bảo hành</button>
                    </div>
                </div>
            </form>
        </div>
    </section>

    <script type="module" src="/assets/js/ui.js"></script>
    <script type="module" src="/assets/js/cart-drawer.js"></script>
    <script type="module" src="/assets/js/live-search.js"></script>
    <script type="module" src="/assets/js/compare.js"></script>
    <script type="module" src="/assets/js/growth-features.js?v=3"></script>
    <script type="module" src="/assets/js/assistant-widget.js?v=3"></script>
</body>
</html>
