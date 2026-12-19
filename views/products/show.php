<?php

declare(strict_types=1);

$price = (float) $product['price'];
$discountPrice = $product['discount_price'] !== null ? (float) $product['discount_price'] : null;
$hasDiscount = $discountPrice !== null && $discountPrice < $price;
$baseEffective = $hasDiscount ? $discountPrice : $price;
$discountPercent = $hasDiscount ? (int) round((($price - $discountPrice) / $price) * 100) : 0;
$stock = (int) $product['stock_quantity'];
$productId = (int) $product['id'];
$imgUrl = (string) ($product['image_url'] ?: '/assets/images/products/placeholder.svg');
$isWishlisted = is_array($wishlistIds ?? null) && in_array($productId, $wishlistIds, true);
$avgRating = (float) ($reviewSummary['average'] ?? 0.0);
$reviewCount = (int) ($reviewSummary['count'] ?? 0);
$breakdown = $reviewSummary['breakdown'] ?? [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$user = current_user();

$defaultVariant = !empty($variants) ? $variants[0] : null;
$activeVariantId = $defaultVariant !== null ? (int) $defaultVariant['id'] : 0;
$activeEffectivePrice = $defaultVariant !== null
    ? max(0.0, $baseEffective + (float) $defaultVariant['price_delta'])
    : $baseEffective;
$activeStock = $defaultVariant !== null
    ? min($stock, (int) $defaultVariant['stock_quantity'])
    : $stock;
$activeSku = $defaultVariant !== null
    ? (string) $defaultVariant['sku']
    : 'AURA-' . str_pad((string) $productId, 4, '0', STR_PAD_LEFT);
?>
<nav aria-label="Breadcrumb" style="font-size:var(--text-sm);color:var(--text-muted);margin-bottom:1.25rem">
    <a href="/">Trang chủ</a> /
    <a href="/products?category=<?= e($product['category_slug']) ?>"><?= e($product['category_name']) ?></a> /
    <span style="color:var(--text-primary);font-weight:600"><?= e($product['name']) ?></span>
</nav>

<article class="product-detail-shell" id="product-detail-hero">
    <div>
        <div class="gallery-main" style="cursor:zoom-in" data-open-lightbox title="Nhấn để phóng to ảnh">
            <img id="detail-main-img" src="<?= e($imgUrl) ?>" alt="<?= e($product['name']) ?>" width="560" height="560">
        </div>
        <div class="gallery-thumbs" role="group" aria-label="Thư viện ảnh sản phẩm">
            <button type="button" class="gallery-thumb-btn is-active" data-gallery-thumb data-gallery-src="<?= e($imgUrl) ?>" data-gallery-filter="none" data-gallery-transform="scale(1)" aria-label="Ảnh chính">
                <img src="<?= e($imgUrl) ?>" alt="Ảnh chính">
            </button>
            <?php if (!empty($galleryImages)): ?>
                <?php foreach (array_slice($galleryImages, 0, 3) as $gImg): ?>
                    <button type="button" class="gallery-thumb-btn" data-gallery-thumb data-gallery-src="<?= e($gImg['image_url']) ?>" data-gallery-filter="none" data-gallery-transform="scale(1)" aria-label="<?= e($gImg['alt_text'] ?: 'Ảnh phụ') ?>">
                        <img src="<?= e($gImg['image_url']) ?>" alt="<?= e($gImg['alt_text'] ?: 'Ảnh phụ') ?>">
                    </button>
                <?php endforeach; ?>
            <?php else: ?>
                <button type="button" class="gallery-thumb-btn" data-gallery-thumb data-gallery-src="<?= e($imgUrl) ?>" data-gallery-filter="contrast(1.06) saturate(1.1)" data-gallery-transform="scale(1.16)" aria-label="Cận cảnh chi tiết">
                    <img src="<?= e($imgUrl) ?>" alt="Cận cảnh chi tiết" style="transform:scale(1.16)">
                </button>
                <button type="button" class="gallery-thumb-btn" data-gallery-thumb data-gallery-src="<?= e($imgUrl) ?>" data-gallery-filter="brightness(0.96)" data-gallery-transform="scale(1.04) scaleX(-1)" aria-label="Góc nghiêng đối xứng">
                    <img src="<?= e($imgUrl) ?>" alt="Góc nghiêng đối xứng" style="transform:scaleX(-1)">
                </button>
                <button type="button" class="gallery-thumb-btn" data-gallery-thumb data-gallery-src="<?= e($imgUrl) ?>" data-gallery-filter="saturate(0.85) contrast(1.1)" data-gallery-transform="scale(1.08)" aria-label="Ánh sáng studio">
                    <img src="<?= e($imgUrl) ?>" alt="Ánh sáng studio" style="filter:saturate(0.85) contrast(1.1)">
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:1.1rem">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px">
            <span class="badge badge-confirmed"><?= e($product['category_name']) ?></span>
            <span id="detail-live-stock" class="stock-pill <?= $activeStock > 0 ? 'stock-pill--in' : 'stock-pill--out' ?>">
                <?= $activeStock > 0 ? '● Còn hàng (' . e($activeStock) . ')' : '● Tạm hết hàng' ?>
            </span>
        </div>

        <h1 style="font-size:var(--text-3xl);margin-bottom:0"><?= e($product['name']) ?></h1>

        <div style="display:flex;align-items:center;gap:10px;font-size:var(--text-sm);color:var(--text-secondary);flex-wrap:wrap">
            <?= render_stars($avgRating) ?>
            <strong><?= e(number_format($avgRating, 1)) ?></strong>
            <span>(<span data-review-count><?= e($reviewCount) ?></span> đánh giá)</span>
            <span style="color:var(--text-muted)">• SKU: <strong id="detail-live-sku"><?= e($activeSku) ?></strong></span>
        </div>

        <div class="product-price-row" style="padding-top:0">
            <span id="detail-live-price" class="price-current" style="font-size:2rem"><?= e(format_vnd($activeEffectivePrice)) ?></span>
            <?php if ($hasDiscount): ?>
                <span class="price-old" style="font-size:var(--text-base)"><?= e(format_vnd($price)) ?></span>
                <span class="product-badge product-badge--sale">Tiết kiệm <?= e($discountPercent) ?>%</span>
            <?php endif; ?>
        </div>

        <p style="color:var(--text-secondary);line-height:1.7;margin-bottom:0">
            <?= nl2br(e($product['description'] ?? '')) ?>
        </p>

        <?php if (!empty($variants)): ?>
            <div>
                <div style="font-size:var(--text-xs);font-weight:700;color:var(--text-muted);margin-bottom:8px;text-transform:uppercase;letter-spacing:0.05em">
                    Phiên bản: <strong id="selected-finish-label" style="color:var(--text-primary)">
                        <?= e($defaultVariant['color_name'] . ' • ' . $defaultVariant['option_label']) ?>
                    </strong>
                </div>
                <div class="swatch-row" style="flex-wrap:wrap" role="radiogroup" aria-label="Chọn phiên bản sản phẩm">
                    <?php foreach ($variants as $idx => $v): ?>
                        <?php
                        $vPrice = max(0.0, $baseEffective + (float) $v['price_delta']);
                        $vStock = min($stock, (int) $v['stock_quantity']);
                        $vLabel = $v['color_name'] . ' • ' . $v['option_label'];
                        ?>
                        <button
                            type="button"
                            class="swatch-btn <?= $idx === 0 ? 'is-active' : '' ?>"
                            data-swatch-label="<?= e($vLabel) ?>"
                            data-variant-id="<?= e((int) $v['id']) ?>"
                            data-variant-price="<?= e($vPrice) ?>"
                            data-variant-stock="<?= e($vStock) ?>"
                            data-variant-sku="<?= e($v['sku']) ?>"
                        >
                            <span class="swatch-dot" style="background:<?= e($v['color_hex']) ?>"></span>
                            <span><?= e($vLabel) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($stock > 0): ?>
            <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;padding-top:8px">
                <div class="qty-control qty-control--lg">
                    <button type="button" id="detail-qty-dec" class="qty-btn" aria-label="Giảm số lượng">−</button>
                    <input id="detail-qty" type="number" class="qty-input" value="1" min="1" max="<?= e(max(1, $activeStock)) ?>" aria-label="Số lượng mua">
                    <button type="button" id="detail-qty-inc" class="qty-btn" aria-label="Tăng số lượng">+</button>
                </div>

                <button
                    type="button"
                    id="detail-add-cart-btn"
                    class="btn btn-accent btn-lg"
                    style="flex:1;min-width:200px"
                    data-add-cart="<?= e($productId) ?>"
                    data-variant-id="<?= e($activeVariantId) ?>"
                    data-qty-target="#detail-qty"
                    <?= $activeStock <= 0 ? 'disabled' : '' ?>
                >
                    Thêm vào giỏ hàng
                </button>

                <button type="button" class="icon-btn <?= $isWishlisted ? 'is-active' : '' ?>" style="height:50px;width:50px"
                        data-wishlist-toggle="<?= e($productId) ?>" aria-label="Lưu vào yêu thích" aria-pressed="<?= $isWishlisted ? 'true' : 'false' ?>">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="<?= $isWishlisted ? 'var(--danger)' : 'none' ?>"
                         stroke="<?= $isWishlisted ? 'var(--danger)' : 'currentColor' ?>" stroke-width="2" aria-hidden="true">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                    </svg>
                </button>

                <button type="button" class="icon-btn" style="height:50px;width:50px"
                        data-compare-toggle="<?= e($productId) ?>" data-compare-name="<?= e($product['name']) ?>"
                        data-compare-image="<?= e($imgUrl) ?>" aria-label="So sánh sản phẩm" title="So sánh">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line>
                    </svg>
                </button>
            </div>
        <?php endif; ?>

        <div style="margin-top:auto;padding-top:1rem;border-top:1px solid var(--border-subtle);display:grid;gap:6px;font-size:var(--text-xs);color:var(--text-secondary)">
            <div>✓ Bảo hành chính hãng 24 tháng — 1 đổi 1 trong 30 ngày</div>
            <div>✓ Tích điểm thành viên tự động (1 điểm / 100.000₫, đổi giảm giá đơn sau)</div>
            <div>✓ Hỗ trợ thanh toán chuyển khoản VietQR tự động &amp; COD toàn quốc</div>
        </div>
    </div>
</article>

<!-- Frequently Bought Together / Combo Box -->
<?php if (!empty($comboProducts) && $stock > 0): ?>
<section class="combo-box" aria-labelledby="combo-heading">
    <div style="margin-bottom:1rem">
        <span class="section-eyebrow">Combo mua kèm tiện lợi</span>
        <h2 id="combo-heading" style="font-size:var(--text-xl);margin-bottom:0">Thường được mua cùng nhau</h2>
    </div>
    <div class="combo-items-grid">
        <div class="combo-product-list">
            <label class="combo-card" style="cursor:pointer">
                <input type="checkbox" checked disabled data-combo-checkbox data-product-id="<?= e($productId) ?>" data-variant-id="<?= e($activeVariantId) ?>" data-price="<?= e($activeEffectivePrice) ?>">
                <img src="<?= e($imgUrl) ?>" alt="<?= e($product['name']) ?>">
                <div style="min-width:0">
                    <div style="font-size:var(--text-xs);font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($product['name']) ?></div>
                    <div style="font-size:var(--text-xs);color:var(--accent);font-weight:800"><?= e(format_vnd($activeEffectivePrice)) ?></div>
                </div>
            </label>

            <?php foreach ($comboProducts as $cp): ?>
                <?php $cpPrice = $cp['discount_price'] !== null ? (float) $cp['discount_price'] : (float) $cp['price']; ?>
                <span style="font-weight:800;color:var(--text-muted)">+</span>
                <label class="combo-card" style="cursor:pointer">
                    <input type="checkbox" checked data-combo-checkbox data-product-id="<?= e((int) $cp['id']) ?>" data-price="<?= e($cpPrice) ?>">
                    <img src="<?= e($cp['image_url'] ?: '/assets/images/products/placeholder.svg') ?>" alt="<?= e($cp['name']) ?>">
                    <div style="min-width:0">
                        <a href="/products/<?= e($cp['slug']) ?>" style="font-size:var(--text-xs);font-weight:700;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($cp['name']) ?></a>
                        <div style="font-size:var(--text-xs);color:var(--accent);font-weight:800"><?= e(format_vnd($cpPrice)) ?></div>
                    </div>
                </label>
            <?php endforeach; ?>
        </div>

        <div style="padding:1rem;border-radius:var(--radius-md);background:var(--bg-surface-subtle);text-align:center">
            <div style="font-size:var(--text-xs);color:var(--text-muted)">Tổng trọn bộ đã chọn</div>
            <div id="combo-live-total" style="font-family:var(--font-heading);font-size:var(--text-2xl);font-weight:800;margin:4px 0"></div>
            <div id="combo-live-save" style="font-size:0.72rem;color:var(--success);font-weight:600;margin-bottom:12px"></div>
            <button type="button" class="btn btn-primary btn-sm btn-block" data-add-combo>
                + Thêm trọn bộ vào giỏ
            </button>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Product Information & Reviews Tabs -->
<section class="card section-block" data-tabs-root>
    <div class="tabs-nav" role="tablist">
        <button type="button" class="tab-btn is-active" role="tab" aria-selected="true" data-tab-target="tab-desc">Mô tả chi tiết</button>
        <button type="button" class="tab-btn" role="tab" aria-selected="false" data-tab-target="tab-specs">Thông số kỹ thuật</button>
        <button type="button" class="tab-btn" role="tab" aria-selected="false" data-tab-target="tab-reviews">
            Đánh giá khách hàng (<span data-review-count><?= e($reviewCount) ?></span>)
        </button>
        <button type="button" class="tab-btn" role="tab" aria-selected="false" data-tab-target="tab-qa">
            Hỏi &amp; Đáp (<span data-qa-count><?= e(count($questions ?? [])) ?></span>)
        </button>
    </div>

    <div id="tab-desc" class="tab-panel is-active" data-tab-panel role="tabpanel">
        <p style="color:var(--text-secondary);line-height:1.8;max-width:75ch">
            <?= nl2br(e($product['description'] ?? '')) ?>
        </p>
        <p style="color:var(--text-secondary);line-height:1.8;max-width:75ch;margin-bottom:0">
            Mỗi sản phẩm tại Aura Store đều đi kèm hộp nguyên seal, đầy đủ phụ kiện tiêu chuẩn và tem bảo hành điện tử chính hãng 24 tháng.
        </p>
    </div>

    <div id="tab-specs" class="tab-panel" data-tab-panel role="tabpanel">
        <table class="spec-table">
            <tbody>
                <tr><th>Tên sản phẩm</th><td><?= e($product['name']) ?></td></tr>
                <tr><th>Danh mục</th><td><?= e($product['category_name']) ?></td></tr>
                <tr><th>Mã SKU mặc định</th><td><?= e($activeSku) ?></td></tr>
                <tr><th>Tồn kho khả dụng</th><td><?= $stock > 0 ? e($stock) . ' sản phẩm sẵn sàng giao' : 'Tạm hết hàng' ?></td></tr>
                <tr><th>Bảo hành</th><td>24 tháng chính hãng — 1 đổi 1 trong 30 ngày</td></tr>
            </tbody>
        </table>
    </div>

    <div id="tab-reviews" class="tab-panel" data-tab-panel role="tabpanel">
        <div class="reviews-layout">
            <div class="rating-summary-box">
                <div style="display:flex;align-items:baseline;gap:10px;margin-bottom:6px">
                    <span id="review-avg-score" class="rating-big-score"><?= e(number_format($avgRating, 1)) ?></span>
                    <span style="color:var(--text-muted);font-size:var(--text-sm)">/ 5.0</span>
                </div>
                <div style="margin-bottom:12px"><?= render_stars($avgRating) ?></div>
                <div style="font-size:var(--text-xs);color:var(--text-muted);margin-bottom:12px">
                    Dựa trên <strong data-review-count><?= e($reviewCount) ?></strong> đánh giá đã xác thực
                </div>
                <div id="review-breakdown-bars">
                    <?php $totalBase = max(1, $reviewCount); ?>
                    <?php foreach ([5, 4, 3, 2, 1] as $star): ?>
                        <?php $cnt = (int) ($breakdown[$star] ?? 0); $pct = (int) round(($cnt / $totalBase) * 100); ?>
                        <div class="rating-bar-row">
                            <span><?= e($star) ?> ★</span>
                            <div class="rating-bar-track"><div class="rating-bar-fill" style="width:<?= e($pct) ?>%"></div></div>
                            <span style="text-align:right"><?= e($cnt) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div>
                <form id="review-form" data-product-id="<?= e($productId) ?>" style="margin-bottom:2rem;padding-bottom:1.5rem;border-bottom:1px solid var(--border-subtle)">
                    <h3 style="font-size:var(--text-lg);margin-bottom:0.75rem">Viết đánh giá của bạn</h3>
                    <input type="hidden" name="rating" value="5">

                    <div class="form-group">
                        <span class="form-label">Mức độ hài lòng</span>
                        <div class="star-picker" role="radiogroup" aria-label="Chọn số sao">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <button type="button" class="star-pick-btn is-selected" data-star-value="<?= e($s) ?>" aria-label="<?= e($s) ?> sao">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                                    </svg>
                                </button>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <?php if ($user === null): ?>
                        <div class="form-group">
                            <label for="review-author" class="form-label">Tên của bạn *</label>
                            <input id="review-author" type="text" name="author_name" class="form-control" required placeholder="Nhập họ và tên">
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="author_name" value="<?= e($user['full_name']) ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="review-comment" class="form-label">Nhận xét chi tiết *</label>
                        <textarea id="review-comment" name="comment" class="form-control" required minlength="5" placeholder="Chia sẻ trải nghiệm thực tế của bạn..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm">Gửi đánh giá</button>
                </form>

                <div id="reviews-list">
                    <?php if (empty($reviews)): ?>
                        <p style="color:var(--text-muted)">Chưa có đánh giá nào. Hãy là người đầu tiên nhận xét sản phẩm này!</p>
                    <?php else: ?>
                        <?php foreach ($reviews as $review): ?>
                            <article class="review-item">
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:4px">
                                    <strong><?= e($review['author_name']) ?></strong>
                                    <span style="font-size:var(--text-xs);color:var(--text-muted)">
                                        <?= e(date('d/m/Y H:i', strtotime((string) $review['created_at']))) ?>
                                    </span>
                                </div>
                                <div style="margin-bottom:6px"><?= render_stars((float) $review['rating']) ?></div>
                                <p style="font-size:var(--text-sm);color:var(--text-secondary);margin-bottom:0">
                                    <?= nl2br(e($review['comment'])) ?>
                                </p>
                                <?php if (!empty($review['admin_reply'])): ?>
                                    <div class="admin-reply-box">
                                        <div style="font-weight:700;color:var(--accent);margin-bottom:3px">Phản hồi từ Aura Store</div>
                                        <div style="color:var(--text-primary)"><?= nl2br(e($review['admin_reply'])) ?></div>
                                    </div>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div id="tab-qa" class="tab-panel" data-tab-panel role="tabpanel">
        <div style="display:grid;gap:1.5rem">
            <form id="qa-form" data-product-id="<?= e($productId) ?>" style="padding:1.25rem;border-radius:var(--radius-md);background:var(--bg-surface-subtle);border:1px solid var(--border-subtle)">
                <h3 style="font-size:var(--text-base);margin-bottom:0.75rem">Đặt câu hỏi về sản phẩm này</h3>
                <div style="display:grid;gap:0.75rem">
                    <?php if ($user === null): ?>
                        <input type="text" name="author_name" class="form-control" placeholder="Tên của bạn *" required>
                    <?php else: ?>
                        <input type="hidden" name="author_name" value="<?= e($user['full_name']) ?>">
                    <?php endif; ?>
                    <textarea name="question" rows="2" class="form-control" placeholder="Bạn thắc mắc về tính năng, bảo hành, phụ kiện đi kèm...?" required minlength="8"></textarea>
                    <div>
                        <button type="submit" class="btn btn-primary btn-sm">Gửi câu hỏi</button>
                    </div>
                </div>
            </form>

            <div id="qa-list" style="display:grid;gap:1rem">
                <?php if (empty($questions)): ?>
                    <p id="qa-empty-msg" style="color:var(--text-muted);font-size:var(--text-sm)">Chưa có câu hỏi nào. Hãy đặt câu hỏi đầu tiên cho Aura Store!</p>
                <?php else: ?>
                    <?php foreach ($questions as $q): ?>
                        <article class="review-item">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:4px">
                                <strong><?= e($q['author_name']) ?></strong>
                                <span style="font-size:var(--text-xs);color:var(--text-muted)">
                                    <?= e(date('d/m/Y H:i', strtotime((string) $q['created_at']))) ?>
                                </span>
                            </div>
                            <p style="font-size:var(--text-sm);color:var(--text-primary);margin-bottom:0"><?= nl2br(e($q['question'])) ?></p>
                            <?php if (!empty($q['answer'])): ?>
                                <div class="admin-reply-box">
                                    <div style="font-weight:700;color:var(--accent);margin-bottom:3px"><?= e($q['answered_by'] ?: 'Aura Store CSKH') ?></div>
                                    <div style="color:var(--text-primary)"><?= nl2br(e($q['answer'])) ?></div>
                                </div>
                            <?php else: ?>
                                <div style="margin-top:6px;font-size:var(--text-xs);color:var(--text-muted);font-style:italic">Đang chờ chuyên viên tư vấn phản hồi...</div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Recently Viewed Products (rendered via JS localStorage) -->
<section id="recently-viewed-section" class="section-block" style="display:none" aria-labelledby="recently-viewed-heading">
    <div class="section-header">
        <div>
            <span class="section-eyebrow">Lịch sử duyệt</span>
            <h2 id="recently-viewed-heading" class="section-title">Sản phẩm bạn vừa xem</h2>
        </div>
    </div>
    <div id="recently-viewed-grid" class="product-grid"></div>
</section>

<?php if (!empty($relatedProducts)): ?>
<section class="section-block" aria-labelledby="related-heading">
    <div class="section-header">
        <div>
            <span class="section-eyebrow">Gợi ý thêm</span>
            <h2 id="related-heading" class="section-title">Sản phẩm tương tự</h2>
        </div>
    </div>
    <div class="product-grid">
        <?php foreach ($relatedProducts as $product): ?>
            <?php require __DIR__ . '/../partials/product_card.php'; ?>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<div id="detail-lightbox" class="lightbox-modal" aria-hidden="true" role="dialog" aria-label="Phóng to ảnh sản phẩm">
    <img id="lightbox-img" src="<?= e($imgUrl) ?>" alt="<?= e($product['name']) ?>">
</div>

<?php if ($stock > 0): ?>
<div id="sticky-buy-bar" class="sticky-buy-bar" aria-hidden="true">
    <div class="container" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
        <div style="display:flex;align-items:center;gap:12px;min-width:0">
            <img src="<?= e($imgUrl) ?>" alt="<?= e($product['name']) ?>" width="44" height="44" style="border-radius:var(--radius-sm);object-fit:cover">
            <div style="min-width:0">
                <div style="font-weight:700;font-size:var(--text-sm);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($product['name']) ?></div>
                <div style="font-size:var(--text-sm);font-weight:800;color:var(--accent)"><?= e(format_vnd($activeEffectivePrice)) ?></div>
            </div>
        </div>
        <button type="button" id="sticky-add-cart-btn" class="btn btn-accent btn-sm"
                data-add-cart="<?= e($productId) ?>" data-variant-id="<?= e($activeVariantId) ?>">
            + Thêm vào giỏ hàng
        </button>
    </div>
</div>
<?php endif; ?>

<script id="current-product-meta" type="application/json"><?= json_encode([
    'id' => $productId,
    'name' => $product['name'],
    'slug' => $product['slug'],
    'category_name' => $product['category_name'],
    'image_url' => $imgUrl,
    'price' => $price,
    'discount_price' => $discountPrice,
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
