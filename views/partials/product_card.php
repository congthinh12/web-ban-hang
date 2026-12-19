<?php

declare(strict_types=1);

/** @var array<string, mixed> $product */
/** @var array<int, int>|null $wishlistIds */
/** @var bool|null $showDealProgress */
$price = (float) $product['price'];
$discountPrice = $product['discount_price'] !== null ? (float) $product['discount_price'] : null;
$hasDiscount = $discountPrice !== null && $discountPrice < $price;
$discountPercent = $hasDiscount ? (int) round((($price - $discountPrice) / $price) * 100) : 0;
$stock = (int) ($product['stock_quantity'] ?? 0);
$inStock = $stock > 0;
$productId = (int) $product['id'];
$isWishlisted = is_array($wishlistIds ?? null) && in_array($productId, $wishlistIds, true);
$avgRating = (float) ($product['avg_rating'] ?? 0.0);
$reviewCount = (int) ($product['review_count'] ?? 0);
$catSlug = (string) ($product['category_slug'] ?? '');
?>
<article class="product-card" data-product-category="<?= e($catSlug) ?>">
    <div class="product-media">
        <a href="/products/<?= e($product['slug']) ?>" class="product-thumb-link">
            <img
                src="<?= e($product['image_url'] ?: '/assets/images/products/placeholder.svg') ?>"
                alt="<?= e($product['name']) ?>"
                class="product-thumb"
                loading="lazy"
                width="480"
                height="480"
            >
        </a>

        <div class="product-badges">
            <?php if ($hasDiscount): ?>
                <span class="product-badge product-badge--sale">-<?= e($discountPercent) ?>%</span>
            <?php else: ?>
                <span class="product-badge product-badge--new">Mới</span>
            <?php endif; ?>
        </div>

        <button
            type="button"
            class="wishlist-btn <?= $isWishlisted ? 'is-active' : '' ?>"
            data-wishlist-toggle="<?= e($productId) ?>"
            aria-label="Thêm vào yêu thích"
            aria-pressed="<?= $isWishlisted ? 'true' : 'false' ?>"
        >
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
            </svg>
        </button>

        <button
            type="button"
            class="compare-btn"
            data-compare-toggle="<?= e($productId) ?>"
            data-compare-name="<?= e($product['name']) ?>"
            data-compare-image="<?= e($product['image_url'] ?: '/assets/images/products/placeholder.svg') ?>"
            aria-label="So sánh <?= e($product['name']) ?>"
            title="So sánh sản phẩm"
        >
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <line x1="18" y1="20" x2="18" y2="10"></line>
                <line x1="12" y1="20" x2="12" y2="4"></line>
                <line x1="6" y1="20" x2="6" y2="14"></line>
            </svg>
        </button>

        <div class="quick-add-wrap">
            <button
                type="button"
                class="quick-view-btn"
                data-quick-view="<?= e($product['slug']) ?>"
                aria-label="Xem nhanh <?= e($product['name']) ?>"
                title="Xem nhanh"
            >
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                </svg>
            </button>

            <?php if ($inStock): ?>
                <button type="button" class="btn btn-accent btn-sm btn-block" data-add-cart="<?= e($productId) ?>">
                    + Thêm vào giỏ
                </button>
            <?php else: ?>
                <button type="button" class="btn btn-outline btn-sm btn-block" disabled>
                    Tạm hết hàng
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="product-body">
        <div class="product-meta-row">
            <span class="product-category"><?= e($product['category_name'] ?? '') ?></span>
            <?php if ($reviewCount > 0): ?>
                <span class="rating-inline">
                    <?= render_stars($avgRating) ?>
                    <span>(<?= e($reviewCount) ?>)</span>
                </span>
            <?php endif; ?>
        </div>

        <h3 class="product-title">
            <a href="/products/<?= e($product['slug']) ?>"><?= e($product['name']) ?></a>
        </h3>

        <p class="product-excerpt"><?= e(mb_strimwidth((string) ($product['description'] ?? ''), 0, 120, '...')) ?></p>

        <div class="product-price-row">
            <span class="price-current"><?= e(format_vnd($hasDiscount ? $discountPrice : $price)) ?></span>
            <?php if ($hasDiscount): ?>
                <span class="price-old"><?= e(format_vnd($price)) ?></span>
            <?php endif; ?>
        </div>

        <?php if (!empty($showDealProgress) && $inStock): ?>
            <?php $soldPct = min(92, max(45, 100 - $stock)); ?>
            <div class="deal-stock-bar">
                <div class="deal-stock-meta">
                    <span>Đang bán chạy</span>
                    <span>Còn <?= e($stock) ?> suất</span>
                </div>
                <div class="deal-stock-track">
                    <div class="deal-stock-fill" style="width: <?= e($soldPct) ?>%"></div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</article>
