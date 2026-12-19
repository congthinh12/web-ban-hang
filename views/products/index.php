<?php

declare(strict_types=1);

$items = $catalog['items'];
$filters = $catalog['filters'];
$categories = $catalog['categories'];
$page = $catalog['page'];
$totalPages = $catalog['total_pages'];
?>
<div class="section-header">
    <div>
        <span class="section-eyebrow">Danh mục cửa hàng</span>
        <h1 class="section-title">Tất cả sản phẩm</h1>
        <p class="section-desc">Lọc đa tiêu chí tức thì, không cần tải lại trang.</p>
    </div>
</div>

<div class="mobile-filter-bar">
    <button
        type="button"
        id="mobile-filter-toggle"
        class="btn btn-outline btn-sm btn-block"
        aria-expanded="false"
        aria-controls="shop-filter-panel"
    >
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
        </svg>
        <span>Bộ lọc sản phẩm</span>
    </button>
</div>

<div class="catalog-layout">
    <aside id="shop-filter-panel" class="filter-panel" aria-label="Bộ lọc đa tiêu chí">
        <form id="shop-filter-form" action="/products" method="get">
            <div class="filter-group">
                <label for="filter-q" class="form-label">Từ khóa tìm kiếm</label>
                <input
                    id="filter-q"
                    type="search"
                    name="q"
                    class="form-control"
                    placeholder="Tên sản phẩm..."
                    value="<?= e($filters['q']) ?>"
                >
            </div>

            <div class="filter-group">
                <label for="filter-category" class="form-label">Danh mục</label>
                <select id="filter-category" name="category" class="form-control">
                    <option value="">Tất cả danh mục</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat['slug']) ?>" <?= $filters['category'] === $cat['slug'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?> (<?= e((int) $cat['product_count']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <span class="form-label">Khoảng giá (VNĐ)</span>
                <div class="dual-range-wrap" aria-label="Thanh trượt khoảng giá">
                    <div class="dual-range-track">
                        <div id="dual-range-fill" class="dual-range-fill" style="left:0%;right:0%"></div>
                    </div>
                    <input id="price-range-min" type="range" class="dual-range-input" min="0" max="30000000" step="500000"
                           value="<?= e($filters['min_price'] !== '' ? $filters['min_price'] : '0') ?>" aria-label="Trượt giá tối thiểu">
                    <input id="price-range-max" type="range" class="dual-range-input" min="0" max="30000000" step="500000"
                           value="<?= e($filters['max_price'] !== '' ? $filters['max_price'] : '30000000') ?>" aria-label="Trượt giá tối đa">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
                    <input
                        type="number"
                        name="min_price"
                        class="form-control"
                        placeholder="Từ 0₫"
                        min="0"
                        step="50000"
                        value="<?= e($filters['min_price']) ?>"
                        aria-label="Giá tối thiểu"
                    >
                    <input
                        type="number"
                        name="max_price"
                        class="form-control"
                        placeholder="Đến 30tr"
                        min="0"
                        step="50000"
                        value="<?= e($filters['max_price']) ?>"
                        aria-label="Giá tối đa"
                    >
                </div>
            </div>

            <div class="filter-group">
                <span class="form-label">Trạng thái sản phẩm</span>
                <label class="filter-check">
                    <input type="checkbox" name="in_stock" value="1" <?= !empty($filters['in_stock']) ? 'checked' : '' ?>>
                    <span>Chỉ hiển thị còn hàng</span>
                </label>
                <label class="filter-check">
                    <input type="checkbox" name="on_sale" value="1" <?= !empty($filters['on_sale']) ? 'checked' : '' ?>>
                    <span>Đang có khuyến mãi</span>
                </label>
            </div>

            <div style="display:grid;gap:8px">
                <button type="submit" class="btn btn-accent btn-block">Lọc sản phẩm</button>
                <button type="button" class="btn btn-outline btn-block btn-sm" data-reset-shop-filters>Đặt lại bộ lọc</button>
            </div>
        </form>
    </aside>

    <section aria-label="Kết quả sản phẩm">
        <div class="catalog-toolbar">
            <div style="font-size:var(--text-sm);color:var(--text-secondary)">
                Tìm thấy <strong id="shop-total-count" style="color:var(--text-primary)"><?= e($catalog['total']) ?></strong> sản phẩm
            </div>

            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                <label for="toolbar-sort" class="sr-only">Sắp xếp theo</label>
                <select id="toolbar-sort" class="form-control" style="width:auto;min-height:38px;padding-block:6px">
                    <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                    <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Giá thấp → cao</option>
                    <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Giá cao → thấp</option>
                    <option value="discount" <?= $filters['sort'] === 'discount' ? 'selected' : '' ?>>Giảm giá nhiều nhất</option>
                </select>

                <div class="view-switcher" role="group" aria-label="Chế độ hiển thị">
                    <button type="button" id="view-grid-btn" class="view-btn is-active" aria-label="Dạng lưới">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect>
                            <rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect>
                        </svg>
                    </button>
                    <button type="button" id="view-list-btn" class="view-btn" aria-label="Dạng danh sách">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line>
                            <line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line>
                            <line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <div id="active-filter-chips" class="active-filter-chips"></div>

        <div id="shop-results-region">
            <?php if ($items === []): ?>
                <div class="card" style="text-align:center;padding:3.5rem 1.5rem">
                    <h2 style="margin-bottom:0.5rem">Không tìm thấy sản phẩm phù hợp</h2>
                    <p style="color:var(--text-secondary);margin-bottom:1.5rem">
                        Thử thay đổi bộ lọc hoặc đặt lại để xem toàn bộ danh mục.
                    </p>
                    <button type="button" class="btn btn-primary" data-reset-shop-filters>Đặt lại bộ lọc</button>
                </div>
            <?php else: ?>
                <div class="product-grid product-grid--3">
                    <?php foreach ($items as $product): ?>
                        <?php require __DIR__ . '/../partials/product_card.php'; ?>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="pagination" aria-label="Phân trang">
                        <?php if ($page > 1): ?>
                            <button type="button" class="page-link" data-shop-page="<?= e($page - 1) ?>" aria-label="Trang trước">←</button>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <button type="button" class="page-link <?= $i === $page ? 'active' : '' ?>" data-shop-page="<?= e($i) ?>">
                                <?= e($i) ?>
                            </button>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <button type="button" class="page-link" data-shop-page="<?= e($page + 1) ?>" aria-label="Trang sau">→</button>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>
</div>

<script type="module" src="/assets/js/shop.js"></script>
