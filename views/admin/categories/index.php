<?php

declare(strict_types=1);
?>
<div class="section-header">
    <div>
        <h1 class="section-title">Quản lý danh mục</h1>
        <p class="section-desc">Tạo mới, chỉnh sửa và sắp xếp các nhóm sản phẩm của Aura Store.</p>
    </div>
</div>

<div class="checkout-layout">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên danh mục &amp; Slug</th>
                    <th>Sản phẩm</th>
                    <th>Cập nhật nhanh</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td><strong>#<?= e((int) $cat['id']) ?></strong></td>
                        <td>
                            <div style="font-weight:700"><?= e($cat['name']) ?></div>
                            <div style="font-size:var(--text-xs);color:var(--text-muted)">/products?category=<?= e($cat['slug']) ?></div>
                        </td>
                        <td><span class="badge badge-confirmed"><?= e((int) $cat['product_count']) ?> SP</span></td>
                        <td>
                            <form action="/admin/categories/<?= e((int) $cat['id']) ?>/update" method="post" style="display:flex;gap:6px;flex-wrap:wrap">
                                <?= csrf_field() ?>
                                <input type="text" name="name" class="form-control" style="min-height:36px;width:160px" value="<?= e($cat['name']) ?>" required>
                                <input type="hidden" name="description" value="<?= e($cat['description'] ?? '') ?>">
                                <button type="submit" class="btn btn-outline btn-sm">Lưu</button>
                            </form>
                        </td>
                        <td>
                            <form action="/admin/categories/<?= e((int) $cat['id']) ?>/delete" method="post"
                                  data-confirm="Bạn có chắc muốn xóa danh mục &quot;<?= e($cat['name']) ?>&quot;?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <aside class="card sticky-summary">
        <h2 style="font-size:var(--text-lg);margin-bottom:1rem">+ Thêm danh mục mới</h2>
        <form action="/admin/categories" method="post">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="cat-name" class="form-label">Tên danh mục *</label>
                <input id="cat-name" type="text" name="name" class="form-control" required placeholder="VD: Bàn ghế công thái học">
            </div>
            <div class="form-group">
                <label for="cat-desc" class="form-label">Mô tả ngắn</label>
                <textarea id="cat-desc" name="description" class="form-control" rows="3" placeholder="Mô tả danh mục..."></textarea>
            </div>
            <button type="submit" class="btn btn-accent btn-block">Tạo danh mục</button>
        </form>
    </aside>
</div>
