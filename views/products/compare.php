<?php

declare(strict_types=1);

$lowestPrice = null;
$highestRating = 0.0;
foreach ($items as $it) {
    $effective = $it['discount_price'] !== null ? (float) $it['discount_price'] : (float) $it['price'];
    if ($lowestPrice === null || $effective < $lowestPrice) {
        $lowestPrice = $effective;
    }
    if ((float) ($it['avg_rating'] ?? 0) > $highestRating) {
        $highestRating = (float) $it['avg_rating'];
    }
}
?>
<div class="section-header">
    <div>
        <span class="section-eyebrow">Đối chiếu trực quan</span>
        <h1 class="section-title">So sánh sản phẩm</h1>
        <p class="section-desc">Đặt cạnh nhau tối đa 3 sản phẩm để chọn ra thiết bị phù hợp nhất.</p>
    </div>
    <div style="display:flex;gap:8px">
        <button type="button" class="btn btn-outline btn-sm" data-compare-clear onclick="window.location.href='/compare'">Xóa danh sách</button>
        <a href="/products" class="btn btn-accent btn-sm">+ Thêm sản phẩm</a>
    </div>
</div>

<?php if (empty($items)): ?>
    <div class="card" style="text-align:center;padding:3.5rem 1.5rem">
        <h2 style="margin-bottom:0.5rem">Chưa có sản phẩm nào để so sánh</h2>
        <p style="color:var(--text-secondary);margin-bottom:1.5rem">
            Nhấn biểu tượng cột biểu đồ trên bất kỳ thẻ sản phẩm nào (tối đa 3 sản phẩm) để bắt đầu so sánh.
        </p>
        <a href="/products" class="btn btn-accent">Khám phá cửa hàng</a>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:180px">Tiêu chí</th>
                    <?php foreach ($items as $p): ?>
                        <th style="text-transform:none;font-size:var(--text-sm);color:var(--text-primary)">
                            <div style="display:grid;gap:10px;justify-items:start">
                                <img src="<?= e($p['image_url'] ?: '/assets/images/products/placeholder.svg') ?>" alt="<?= e($p['name']) ?>"
                                     width="140" height="140" style="border-radius:var(--radius-md);object-fit:cover;background:#161f30">
                                <a href="/products/<?= e($p['slug']) ?>" style="font-weight:800"><?= e($p['name']) ?></a>
                            </div>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <th>Giá bán hiện tại</th>
                    <?php foreach ($items as $p): ?>
                        <?php $eff = $p['discount_price'] !== null ? (float) $p['discount_price'] : (float) $p['price']; ?>
                        <td class="<?= $eff === $lowestPrice ? 'compare-best' : '' ?>">
                            <?= e(format_vnd($eff)) ?>
                            <?php if ($eff === $lowestPrice && count($items) > 1): ?>
                                <span class="badge badge-completed" style="margin-left:6px">Giá tốt nhất</span>
                            <?php endif; ?>
                            <?php if ($p['discount_price'] !== null): ?>
                                <div style="font-size:var(--text-xs);color:var(--text-muted);text-decoration:line-through;font-weight:400">
                                    <?= e(format_vnd($p['price'])) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <th>Danh mục</th>
                    <?php foreach ($items as $p): ?>
                        <td><span class="badge badge-confirmed"><?= e($p['category_name']) ?></span></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <th>Đánh giá khách hàng</th>
                    <?php foreach ($items as $p): ?>
                        <?php $rat = (float) ($p['avg_rating'] ?? 0); ?>
                        <td class="<?= ($rat > 0 && $rat === $highestRating && count($items) > 1) ? 'compare-best' : '' ?>">
                            <?= render_stars($rat) ?>
                            <span style="margin-left:4px"><?= e(number_format($rat, 1)) ?> (<?= e((int) ($p['review_count'] ?? 0)) ?>)</span>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <th>Tình trạng kho</th>
                    <?php foreach ($items as $p): ?>
                        <td>
                            <?php if ((int) $p['stock_quantity'] > 0): ?>
                                <span class="stock-pill stock-pill--in">● Còn <?= e((int) $p['stock_quantity']) ?> SP</span>
                            <?php else: ?>
                                <span class="stock-pill stock-pill--out">● Hết hàng</span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <th>Phiên bản / Tùy chọn</th>
                    <?php foreach ($items as $p): ?>
                        <td style="font-size:var(--text-xs)">
                            <?php if (!empty($p['variants'])): ?>
                                <?= e(implode(' | ', array_map(static fn(array $v): string => $v['color_name'] . ' (' . $v['option_label'] . ')', $p['variants']))) ?>
                            <?php else: ?>
                                Phiên bản tiêu chuẩn
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <th>Mô tả nổi bật</th>
                    <?php foreach ($items as $p): ?>
                        <td style="font-size:var(--text-xs);color:var(--text-secondary);line-height:1.6"><?= e($p['description'] ?? '') ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <th>Thao tác</th>
                    <?php foreach ($items as $p): ?>
                        <td>
                            <?php if ((int) $p['stock_quantity'] > 0): ?>
                                <button type="button" class="btn btn-accent btn-sm" data-add-cart="<?= e((int) $p['id']) ?>">+ Thêm vào giỏ</button>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            </tbody>
        </table>
    </div>
<?php endif; ?>
