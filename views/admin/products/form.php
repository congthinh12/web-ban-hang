<?php

declare(strict_types=1);

$isEdit = $product !== null;
$actionUrl = $isEdit ? '/admin/products/' . (int) $product['id'] . '/update' : '/admin/products';

$nameVal = old('name', (string) ($product['name'] ?? ''));
$categoryVal = (int) old('category_id', (string) ($product['category_id'] ?? ''));
$priceVal = old('price', (string) ($product['price'] ?? ''));
$discountVal = old('discount_price', (string) ($product['discount_price'] ?? ''));
$stockVal = old('stock_quantity', (string) ($product['stock_quantity'] ?? '0'));
$imageVal = old('image_url', (string) ($product['image_url'] ?? '/assets/images/products/placeholder.svg'));
$statusVal = old('status', (string) ($product['status'] ?? 'active'));
$descVal = old('description', (string) ($product['description'] ?? ''));
?>
<div class="section-header">
    <div>
        <h1 class="section-title"><?= $isEdit ? 'Chỉnh sửa sản phẩm' : 'Thêm sản phẩm mới' ?></h1>
        <p class="section-desc">Điền đầy đủ thông tin sản phẩm và tồn kho.</p>
    </div>
    <a href="/admin/products" class="btn btn-outline btn-sm">← Quay lại</a>
</div>

<form action="<?= e($actionUrl) ?>" method="post" enctype="multipart/form-data" class="card" style="max-width: 760px;">
    <?= csrf_field() ?>

    <div class="form-row form-row--2">
        <div class="form-group">
            <label for="prod-name" class="form-label">Tên sản phẩm *</label>
            <input id="prod-name" type="text" name="name" class="form-control" required value="<?= e($nameVal) ?>">
            <?php if (!empty($errors['name'])): ?>
                <div class="form-error"><?= e($errors['name']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="prod-category" class="form-label">Danh mục *</label>
            <select id="prod-category" name="category_id" class="form-control" required>
                <option value="">-- Chọn danh mục --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e((int) $cat['id']) ?>" <?= $categoryVal === (int) $cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($errors['category_id'])): ?>
                <div class="form-error"><?= e($errors['category_id']) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-row form-row--2">
        <div class="form-group">
            <label for="prod-price" class="form-label">Giá gốc (VNĐ) *</label>
            <input id="prod-price" type="number" name="price" class="form-control" min="1000" step="1000" required value="<?= e($priceVal) ?>">
            <?php if (!empty($errors['price'])): ?>
                <div class="form-error"><?= e($errors['price']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="prod-discount" class="form-label">Giá khuyến mãi (VNĐ)</label>
            <input id="prod-discount" type="number" name="discount_price" class="form-control" min="1000" step="1000" value="<?= e($discountVal) ?>">
            <?php if (!empty($errors['discount_price'])): ?>
                <div class="form-error"><?= e($errors['discount_price']) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-row form-row--2">
        <div class="form-group">
            <label for="prod-stock" class="form-label">Số lượng tồn kho *</label>
            <input id="prod-stock" type="number" name="stock_quantity" class="form-control" min="0" required value="<?= e($stockVal) ?>">
            <?php if (!empty($errors['stock_quantity'])): ?>
                <div class="form-error"><?= e($errors['stock_quantity']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="prod-status" class="form-label">Trạng thái</label>
            <select id="prod-status" name="status" class="form-control">
                <option value="active" <?= $statusVal === 'active' ? 'selected' : '' ?>>Đang bán</option>
                <option value="inactive" <?= $statusVal === 'inactive' ? 'selected' : '' ?>>Ngừng bán</option>
            </select>
        </div>
    </div>

    <div class="form-row form-row--2">
        <div class="form-group">
            <label class="form-label">Tải lên ảnh đại diện</label>
            <div class="upload-dropzone" data-upload-dropzone>
                <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" style="display:none">
                <div style="font-size:var(--text-xs);font-weight:700" data-upload-filename>Kéo thả hoặc nhấn chọn ảnh chính</div>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Tải thêm ảnh phụ (Gallery)</label>
            <div class="upload-dropzone" data-upload-dropzone>
                <input type="file" name="gallery_files[]" accept="image/jpeg,image/png,image/webp" multiple style="display:none">
                <div style="font-size:var(--text-xs);font-weight:700" data-upload-filename>Chọn nhiều ảnh gallery</div>
            </div>
        </div>
    </div>

    <div class="form-group">
        <label for="prod-image" class="form-label">Hoặc đường dẫn hình ảnh (URL)</label>
        <input id="prod-image" type="text" name="image_url" class="form-control" value="<?= e($imageVal) ?>">
    </div>

    <div class="form-group">
        <label for="prod-desc" class="form-label">Mô tả sản phẩm</label>
        <textarea id="prod-desc" name="description" class="form-control" rows="4"><?= e($descVal) ?></textarea>
    </div>

    <div style="display: flex; gap: 0.75rem;">
        <button type="submit" class="btn btn-accent"><?= $isEdit ? 'Lưu thay đổi' : 'Tạo sản phẩm' ?></button>
        <a href="/admin/products" class="btn btn-outline">Hủy</a>
    </div>
</form>
