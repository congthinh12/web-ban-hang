<?php

declare(strict_types=1);
?>
<div class="section-header">
    <div>
        <span class="section-eyebrow">Bộ sưu tập của bạn</span>
        <h1 class="section-title">Sản phẩm yêu thích</h1>
        <p class="section-desc">Lưu lại những thiết bị bạn quan tâm để dễ dàng so sánh và đặt mua.</p>
    </div>
    <a href="/products" class="btn btn-outline btn-sm">Khám phá thêm →</a>
</div>

<?php if (empty($products)): ?>
    <div class="card" style="text-align:center;padding:3.5rem 1.5rem">
        <h2 style="margin-bottom:0.5rem">Danh sách yêu thích đang trống</h2>
        <p style="color:var(--text-secondary);margin-bottom:1.5rem">
            Nhấn vào biểu tượng trái tim trên bất kỳ sản phẩm nào để lưu lại tại đây.
        </p>
        <a href="/products" class="btn btn-accent">Khám phá sản phẩm ngay</a>
    </div>
<?php else: ?>
    <div id="wishlist-grid" class="product-grid">
        <?php foreach ($products as $product): ?>
            <?php require __DIR__ . '/../partials/product_card.php'; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
