<?php

declare(strict_types=1);

$categoryThumbs = [
    'am-thanh-tai-nghe' => '/assets/images/products/headphones-anc.jpg',
    'laptop-may-tinh' => '/assets/images/products/laptop-air.jpg',
    'dong-ho-thong-minh' => '/assets/images/products/smartwatch-s2.jpg',
    'phu-kien-cong-nghe' => '/assets/images/products/keyboard-75.jpg',
    'nha-thong-minh' => '/assets/images/products/desk-lamp.jpg',
];
$banner = $heroBanner ?? null;
$bannerEyebrow = $banner['eyebrow'] ?? 'Flagship Collection 2026 • Chính hãng 100%';
$bannerTitle = $banner['title'] ?? 'Thiết kế tối giản. Trải nghiệm công nghệ đỉnh cao.';
$bannerSubtitle = $banner['subtitle'] ?? 'Tuyển chọn tai nghe chống ồn, laptop OLED siêu nhẹ, đồng hồ Titanium và phụ kiện cao cấp — giao nhanh toàn quốc, hỗ trợ mã ưu đãi và thanh toán VietQR tức thì.';
$bannerCtaLabel = $banner['cta_label'] ?? 'Khám phá cửa hàng';
$bannerCtaUrl = $banner['cta_url'] ?? '/products';
$bannerSecLabel = $banner['secondary_label'] ?? 'Săn ưu đãi hôm nay';
$bannerSecUrl = $banner['secondary_url'] ?? '/products?on_sale=1&sort=discount';
$bannerImg = $banner['image_url'] ?? '/assets/images/products/headphones-anc.jpg';
$bannerBadge = $banner['badge_text'] ?? 'BEST SELLER • ANC 45dB';
$bannerHiTitle = $banner['highlight_title'] ?? 'Tai nghe Aura ANC Pro';
$bannerHiPrice = $banner['highlight_price'] ?? '4.290.000 ₫';
$bannerHiUrl = $banner['highlight_url'] ?? '/products/tai-nghe-aura-anc-pro';
?>
<section class="hero-banner">
    <div>
        <span class="hero-eyebrow"><?= e($bannerEyebrow) ?></span>
        <h1 class="hero-title"><?= e($bannerTitle) ?></h1>
        <p class="hero-subtitle"><?= e($bannerSubtitle) ?></p>
        <div class="hero-actions">
            <a href="<?= e($bannerCtaUrl) ?>" class="btn btn-accent btn-lg"><?= e($bannerCtaLabel) ?></a>
            <?php if (!empty($bannerSecLabel) && !empty($bannerSecUrl)): ?>
                <a href="<?= e($bannerSecUrl) ?>" class="btn btn-lg hero-btn-ghost"><?= e($bannerSecLabel) ?></a>
            <?php endif; ?>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:18px;margin-top:1.75rem;font-size:var(--text-xs);color:#cbd5e1;font-weight:600">
            <span>★ 4.9/5 từ 2.400+ khách hàng</span>
            <span>✓ Bảo hành điện tử 24 tháng</span>
            <span>✓ Miễn phí giao nội thành</span>
        </div>
    </div>

    <div class="hero-showcase">
        <a href="<?= e($bannerHiUrl) ?>" class="hero-product-card">
            <img src="<?= e($bannerImg) ?>" alt="<?= e($bannerHiTitle) ?>" width="380" height="380"
                 style="border-radius:var(--radius-md);aspect-ratio:1/1;object-fit:cover">
            <div class="hero-product-caption">
                <div>
                    <div style="font-size:0.7rem;color:#93c5fd;font-weight:700;letter-spacing:0.06em"><?= e($bannerBadge) ?></div>
                    <div style="font-weight:800;color:#ffffff;font-size:var(--text-base)"><?= e($bannerHiTitle) ?></div>
                </div>
                <span class="badge" style="background:#2563eb;color:#fff;font-size:var(--text-xs)"><?= e($bannerHiPrice) ?></span>
            </div>
        </a>
    </div>
</section>

<section class="trust-bar" aria-label="Cam kết dịch vụ">
    <div class="trust-item">
        <div class="trust-icon" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="1" y="3" width="15" height="13"></rect>
                <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                <circle cx="5.5" cy="18.5" r="2.5"></circle>
                <circle cx="18.5" cy="18.5" r="2.5"></circle>
            </svg>
        </div>
        <div>
            <div class="trust-title">Miễn phí vận chuyển</div>
            <p class="trust-desc">Đơn nội thành từ 2 triệu đồng</p>
        </div>
    </div>

    <div class="trust-item">
        <div class="trust-icon" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                <polyline points="9 12 11 14 15 10"></polyline>
            </svg>
        </div>
        <div>
            <div class="trust-title">Bảo hành chính hãng</div>
            <p class="trust-desc">100% sản phẩm nguyên seal</p>
        </div>
    </div>

    <div class="trust-item">
        <div class="trust-icon" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="1 4 1 10 7 10"></polyline>
                <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
            </svg>
        </div>
        <div>
            <div class="trust-title">Đổi trả 30 ngày</div>
            <p class="trust-desc">Lỗi 1 đổi 1 nhanh chóng</p>
        </div>
    </div>

    <div class="trust-item">
        <div class="trust-icon" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 18v-6a9 9 0 0 1 18 0v6"></path>
                <path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path>
            </svg>
        </div>
        <div>
            <div class="trust-title">Hỗ trợ 24/7</div>
            <p class="trust-desc">Tư vấn kỹ thuật chuyên sâu</p>
        </div>
    </div>
</section>

<!-- Full-Bleed Photographic Categories -->
<section class="section-block" aria-labelledby="categories-heading">
    <div class="section-header">
        <div>
            <span class="section-eyebrow">Danh mục nổi bật</span>
            <h2 id="categories-heading" class="section-title">Khám phá theo không gian</h2>
            <p class="section-desc">Hệ sinh thái công nghệ đồng bộ cho làm việc, giải trí và chăm sóc sức khỏe.</p>
        </div>
        <a href="/products" class="btn btn-outline btn-sm">Xem tất cả →</a>
    </div>

    <div class="category-grid">
        <?php foreach ($categories as $category): ?>
            <?php $thumb = $categoryThumbs[$category['slug']] ?? '/assets/images/products/laptop-air.jpg'; ?>
            <a href="/products?category=<?= e($category['slug']) ?>" class="category-card">
                <div class="category-visual">
                    <img src="<?= e($thumb) ?>" alt="<?= e($category['name']) ?>" loading="lazy" width="400" height="500">
                </div>
                <div class="category-info">
                    <div class="category-name"><?= e($category['name']) ?></div>
                    <div class="category-meta-line">
                        <span class="category-count"><?= e((int) $category['product_count']) ?> sản phẩm</span>
                        <span class="category-arrow" aria-hidden="true">→</span>
                    </div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- Flash Sale with Live Countdown Timer (Real DB Campaign) -->
<?php
$hasFlashCampaign = !empty($activeFlashSale) && !empty($activeFlashSale['items']);
$flashEndsIso = $hasFlashCampaign ? date('c', strtotime((string) $activeFlashSale['ends_at'])) : '';
$flashTitle = $hasFlashCampaign ? (string) $activeFlashSale['name'] : 'Giá tốt nhất trong tuần';
$flashList = $hasFlashCampaign ? $activeFlashSale['items'] : $discountedProducts;
?>
<?php if (!empty($flashList)): ?>
<section class="section-block" aria-labelledby="deals-heading" <?= $flashEndsIso !== '' ? 'data-flash-ends-at="' . e($flashEndsIso) . '"' : '' ?>>
    <div class="flash-sale-header">
        <div>
            <span class="section-eyebrow" style="color:var(--danger)">Ưu đãi có hạn • Flash Sale</span>
            <h2 id="deals-heading" class="section-title" style="margin-bottom:0"><?= e($flashTitle) ?></h2>
        </div>
        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
            <div style="display:flex;align-items:center;gap:8px;font-size:var(--text-xs);font-weight:700;color:var(--text-secondary)">
                <span>Kết thúc sau</span>
                <div class="countdown-group" aria-label="Đếm ngược ưu đãi">
                    <span id="flash-countdown-h" class="countdown-box">06</span>
                    <span class="countdown-sep">:</span>
                    <span id="flash-countdown-m" class="countdown-box">45</span>
                    <span class="countdown-sep">:</span>
                    <span id="flash-countdown-s" class="countdown-box">00</span>
                </div>
            </div>
            <a href="/products?on_sale=1&sort=discount" class="btn btn-outline btn-sm">Xem tất cả →</a>
        </div>
    </div>

    <div class="product-grid">
        <?php $showDealProgress = true; ?>
        <?php foreach ($flashList as $product): ?>
            <?php
            if ($hasFlashCampaign && isset($product['sale_price'])) {
                $product['discount_price'] = $product['sale_price'];
            }
            require __DIR__ . '/../partials/product_card.php';
            ?>
        <?php endforeach; ?>
        <?php $showDealProgress = false; ?>
    </div>
</section>
<?php endif; ?>

<!-- Bento Lifestyle Showcase -->
<section class="bento-promo-grid" aria-label="Bộ sưu tập nổi bật">
    <article class="bento-card">
        <img src="/assets/images/products/bento-workspace.jpg" alt="Góc làm việc tối giản chuẩn 4K" class="bento-card-bg" loading="lazy">
        <div class="bento-content">
            <span class="promo-pill" style="margin-bottom:10px">WORKSPACE PRO</span>
            <h2 style="color:#ffffff;font-size:var(--text-2xl);margin-bottom:8px">Nâng tầm góc làm việc chuẩn 4K</h2>
            <p style="color:#cbd5e1;font-size:var(--text-sm);margin-bottom:1rem">
                Kết hợp AuraBook Air 14, màn hình 4K USB-C, bàn phím cơ AuraKey 75 và chuột Ergo cho hiệu suất đỉnh cao.
            </p>
            <a href="/products?category=laptop-may-tinh" class="btn btn-accent btn-sm">Khám phá Setup →</a>
        </div>
    </article>

    <article class="bento-card">
        <img src="/assets/images/products/earbuds-pro.jpg" alt="Âm thanh Hi-Fi không dây" class="bento-card-bg" loading="lazy">
        <div class="bento-content">
            <span class="promo-pill" style="background:#059669;margin-bottom:10px">HI-FI AUDIO</span>
            <h2 style="color:#ffffff;font-size:var(--text-2xl);margin-bottom:8px">Chìm đắm không gian tĩnh lặng</h2>
            <p style="color:#cbd5e1;font-size:var(--text-sm);margin-bottom:1rem">
                Chống ồn chủ động ANC thế hệ mới, pin bền bỉ cả tuần.
            </p>
            <a href="/products?category=am-thanh-tai-nghe" class="btn btn-outline btn-sm hero-btn-ghost">Nghe thử ngay →</a>
        </div>
    </article>
</section>

<!-- 1-Click Voucher Claim Strip -->
<section class="section-block" aria-labelledby="voucher-heading">
    <div class="section-header" style="margin-bottom:var(--space-4)">
        <div>
            <span class="section-eyebrow">Mã giảm giá độc quyền</span>
            <h2 id="voucher-heading" class="section-title">Lưu mã ưu đãi thanh toán</h2>
        </div>
    </div>
    <div class="voucher-banner">
        <div class="voucher-card">
            <div>
                <div class="voucher-code-tag">AURA10</div>
                <div style="font-size:var(--text-xs);color:var(--text-secondary)">Giảm 10% tối đa 500k cho đơn từ 1 triệu</div>
            </div>
            <button type="button" class="btn btn-outline btn-sm" data-copy-text="AURA10">Sao chép</button>
        </div>
        <div class="voucher-card">
            <div>
                <div class="voucher-code-tag">GIAM200K</div>
                <div style="font-size:var(--text-xs);color:var(--text-secondary)">Giảm thẳng 200.000₫ cho đơn từ 2 triệu</div>
            </div>
            <button type="button" class="btn btn-outline btn-sm" data-copy-text="GIAM200K">Sao chép</button>
        </div>
        <div class="voucher-card">
            <div>
                <div class="voucher-code-tag">WELCOME50</div>
                <div style="font-size:var(--text-xs);color:var(--text-secondary)">Giảm ngay 50.000₫ mọi đơn hàng mới</div>
            </div>
            <button type="button" class="btn btn-outline btn-sm" data-copy-text="WELCOME50">Sao chép</button>
        </div>
    </div>
</section>

<!-- New Arrivals with Instant Category Filter Pills -->
<section class="section-block" aria-labelledby="new-arrivals-heading">
    <div class="section-header">
        <div>
            <span class="section-eyebrow">Vừa ra mắt</span>
            <h2 id="new-arrivals-heading" class="section-title">Sản phẩm nổi bật</h2>
            <p class="section-desc">Lọc nhanh theo danh mục ngay tại đây hoặc di chuột để xem nhanh sản phẩm.</p>
        </div>
        <a href="/products" class="btn btn-outline btn-sm">Tất cả sản phẩm →</a>
    </div>

    <div class="home-filter-pills" role="tablist" aria-label="Lọc nhanh sản phẩm">
        <button type="button" class="filter-pill-btn is-active" data-home-filter="all">Tất cả</button>
        <?php foreach ($categories as $cat): ?>
            <button type="button" class="filter-pill-btn" data-home-filter="<?= e($cat['slug']) ?>">
                <?= e($cat['name']) ?>
            </button>
        <?php endforeach; ?>
    </div>

    <div id="home-featured-grid" class="product-grid">
        <?php foreach ($newProducts as $product): ?>
            <?php require __DIR__ . '/../partials/product_card.php'; ?>
        <?php endforeach; ?>
    </div>
</section>

<!-- Latest Tech Blog / Aura Journal -->
<?php if (!empty($latestPosts)): ?>
<section class="section-block" aria-labelledby="journal-heading">
    <div class="section-header">
        <div>
            <span class="section-eyebrow">Aura Journal • Tin tức &amp; Đánh giá</span>
            <h2 id="journal-heading" class="section-title">Góc công nghệ mới nhất</h2>
        </div>
        <a href="/blog" class="btn btn-outline btn-sm">Xem tất cả bài viết →</a>
    </div>
    <div class="blog-grid">
        <?php foreach ($latestPosts as $post): ?>
            <article class="card blog-card">
                <a href="/blog/<?= e($post['slug']) ?>" class="blog-card-thumb">
                    <img src="<?= e($post['cover_image']) ?>" alt="<?= e($post['title']) ?>" loading="lazy">
                    <span class="badge badge-info blog-card-cat"><?= e($post['category_label']) ?></span>
                </a>
                <div class="blog-card-body">
                    <div style="font-size:var(--text-xs);color:var(--text-muted);margin-bottom:6px">
                        <?= e(date('d/m/Y', strtotime((string) $post['published_at']))) ?> • <?= e((int) $post['views_count']) ?> lượt xem
                    </div>
                    <h3 class="blog-card-title" style="font-size:var(--text-base)">
                        <a href="/blog/<?= e($post['slug']) ?>"><?= e($post['title']) ?></a>
                    </h3>
                    <p class="blog-card-excerpt"><?= e($post['excerpt']) ?></p>
                    <div style="margin-top:auto;padding-top:0.5rem">
                        <a href="/blog/<?= e($post['slug']) ?>" style="font-size:var(--text-xs);font-weight:700;color:var(--accent)">Đọc chi tiết →</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Recently Viewed Products Strip (Populated automatically via localStorage) -->
<section id="recently-viewed-section" class="section-block" style="display:none" aria-labelledby="recent-heading">
    <div class="section-header">
        <div>
            <span class="section-eyebrow">Dành riêng cho bạn</span>
            <h2 id="recent-heading" class="section-title">Sản phẩm bạn vừa xem</h2>
        </div>
    </div>
    <div id="recently-viewed-grid" class="product-grid"></div>
</section>
