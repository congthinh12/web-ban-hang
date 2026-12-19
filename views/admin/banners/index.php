<?php

declare(strict_types=1);
?>
<div class="section-header">
    <div>
        <h1 class="section-title">Quản lý Banner trang chủ</h1>
        <p class="section-desc">Tùy chỉnh nội dung Hero Banner, nút kêu gọi hành động và sản phẩm tiêu điểm hiển thị đầu trang chủ.</p>
    </div>
    <a href="/" class="btn btn-outline btn-sm" target="_blank">Xem trang chủ ↗</a>
</div>

<section class="card" style="margin-bottom:1.5rem">
    <h2 style="font-size:var(--text-base);margin-bottom:1rem">+ Tạo Banner trang chủ mới</h2>
    <form action="/admin/banners" method="post" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:0.85rem">
        <?= csrf_field() ?>
        <input type="text" name="eyebrow" class="form-control" placeholder="Nhãn nhỏ (VD: Flagship 2026)" required>
        <input type="text" name="title" class="form-control" placeholder="Tiêu đề chính *" required>
        <input type="text" name="subtitle" class="form-control" placeholder="Mô tả ngắn *" required>
        <input type="text" name="cta_label" class="form-control" placeholder="Nút chính (VD: Khám phá ngay)" value="Khám phá ngay">
        <input type="text" name="cta_url" class="form-control" placeholder="Đường dẫn nút chính" value="/products">
        <input type="text" name="secondary_label" class="form-control" placeholder="Nút phụ (VD: Săn ưu đãi)">
        <input type="text" name="secondary_url" class="form-control" placeholder="Đường dẫn nút phụ" value="/products?on_sale=1">
        <input type="text" name="image_url" class="form-control" placeholder="URL ảnh sản phẩm nổi bật" value="/assets/images/products/laptop-air.jpg">
        <input type="text" name="badge_text" class="form-control" placeholder="Badge ảnh (VD: NEW ARRIVAL)">
        <input type="text" name="highlight_title" class="form-control" placeholder="Tên sản phẩm nổi bật">
        <input type="text" name="highlight_price" class="form-control" placeholder="Giá hiển thị (VD: 19.990.000 ₫)">
        <input type="number" name="sort_order" class="form-control" placeholder="Thứ tự ưu tiên" value="0" min="0">
        <div style="display:flex;align-items:center">
            <button type="submit" class="btn btn-accent btn-block">Thêm Banner</button>
        </div>
    </form>
</section>

<section class="card">
    <div class="table-wrap" style="box-shadow:none">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Ảnh</th>
                    <th>Nội dung Banner</th>
                    <th>Thứ tự</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($banners)): ?>
                    <tr><td colspan="5" style="text-align:center">Chưa có banner nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($banners as $b): ?>
                        <?php $active = (int) $b['is_active'] === 1; ?>
                        <tr>
                            <td>
                                <img src="<?= e($b['image_url']) ?>" alt="<?= e($b['title']) ?>"
                                     style="width:64px;height:64px;border-radius:var(--radius-sm);object-fit:cover">
                            </td>
                            <td>
                                <div style="font-size:var(--text-xs);color:var(--accent);font-weight:700"><?= e($b['eyebrow']) ?></div>
                                <div style="font-weight:700"><?= e($b['title']) ?></div>
                                <div style="font-size:var(--text-xs);color:var(--text-muted);max-width:420px"><?= e($b['subtitle']) ?></div>
                            </td>
                            <td><?= e((int) $b['sort_order']) ?></td>
                            <td>
                                <span class="badge <?= $active ? 'badge-success' : 'badge-danger' ?>">
                                    <?= $active ? 'Đang bật' : 'Đang ẩn' ?>
                                </span>
                            </td>
                            <td style="display:flex;gap:6px">
                                <form action="/admin/banners/<?= e((int) $b['id']) ?>/toggle" method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline btn-sm"><?= $active ? 'Ẩn' : 'Bật' ?></button>
                                </form>
                                <form action="/admin/banners/<?= e((int) $b['id']) ?>/delete" method="post" data-confirm="Xóa banner này?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
