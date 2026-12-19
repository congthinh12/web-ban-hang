<?php

declare(strict_types=1);

$items = $catalog['items'];
$page = $catalog['page'];
$totalPages = $catalog['total_pages'];
?>
<div class="section-header">
    <div>
        <h1 class="section-title">Quản lý sản phẩm</h1>
        <p class="section-desc">Tổng cộng <?= e($catalog['total']) ?> sản phẩm • Chỉnh nhanh tồn kho &amp; giá KM trực tiếp trên bảng.</p>
    </div>
    <button type="button" class="btn btn-accent btn-sm" data-open-create-product>+ Thêm sản phẩm mới</button>
</div>

<form action="/admin/products" method="get" style="display:flex;gap:8px;margin-bottom:1.25rem;max-width:440px">
    <input type="search" name="q" class="form-control" placeholder="Tìm theo tên sản phẩm..." value="<?= e($search) ?>">
    <button type="submit" class="btn btn-primary btn-sm">Tìm kiếm</button>
</form>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Sản phẩm</th>
                <th>Danh mục</th>
                <th>Giá gốc</th>
                <th>Giá KM (Inline)</th>
                <th>Tồn kho (Inline)</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($items === []): ?>
                <tr><td colspan="8" style="text-align:center">Không có sản phẩm nào.</td></tr>
            <?php else: ?>
                <?php foreach ($items as $product): ?>
                    <?php
                    $productPayload = json_encode([
                        'id' => (int) $product['id'],
                        'name' => $product['name'],
                        'category_id' => (int) $product['category_id'],
                        'price' => $product['price'],
                        'discount_price' => $product['discount_price'],
                        'stock_quantity' => (int) $product['stock_quantity'],
                        'status' => $product['status'],
                        'image_url' => $product['image_url'],
                        'description' => $product['description'],
                    ], JSON_UNESCAPED_UNICODE);
                    ?>
                    <tr>
                        <td><strong>#<?= e((int) $product['id']) ?></strong></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:12px">
                                <img src="<?= e($product['image_url'] ?: '/assets/images/products/placeholder.svg') ?>"
                                     alt="<?= e($product['name']) ?>" width="48" height="48"
                                     style="border-radius:var(--radius-sm);object-fit:cover;background:var(--bg-surface-subtle)">
                                <div>
                                    <div style="font-weight:700"><?= e($product['name']) ?></div>
                                    <div style="font-size:var(--text-xs);color:var(--text-muted)">/products/<?= e($product['slug']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= e($product['category_name']) ?></td>
                        <td><strong><?= e(format_vnd($product['price'])) ?></strong></td>
                        <td>
                            <input type="number" class="inline-edit-input inline-edit-input--price" data-inline-discount
                                   placeholder="Không giảm" min="0" step="10000"
                                   value="<?= e($product['discount_price'] !== null ? (int) $product['discount_price'] : '') ?>"
                                   aria-label="Giá khuyến mãi">
                        </td>
                        <td>
                            <div style="display:flex;align-items:center;gap:6px">
                                <input type="number" class="inline-edit-input" data-inline-stock min="0"
                                       value="<?= e((int) $product['stock_quantity']) ?>" aria-label="Tồn kho">
                                <button type="button" class="btn btn-outline btn-sm" style="min-height:34px;padding:0 10px"
                                        data-inline-save="<?= e((int) $product['id']) ?>">Lưu</button>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-<?= e($product['status']) ?>">
                                <?= $product['status'] === 'active' ? 'Đang bán' : 'Ngừng bán' ?>
                            </span>
                        </td>
                        <td>
                            <div style="display:flex;gap:6px">
                                <a href="/admin/products/<?= e((int) $product['id']) ?>/edit"
                                   class="btn btn-outline btn-sm"
                                   data-open-edit-product
                                   data-product="<?= e($productPayload) ?>">Sửa</a>
                                <form action="/admin/products/<?= e((int) $product['id']) ?>/delete" method="post"
                                      data-confirm="Bạn có chắc muốn xóa sản phẩm &quot;<?= e($product['name']) ?>&quot;?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($totalPages > 1): ?>
    <nav class="pagination" aria-label="Phân trang sản phẩm">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="/admin/products?page=<?= e($i) ?><?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"
               class="page-link <?= $i === $page ? 'active' : '' ?>"><?= e($i) ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>

<!-- Quick Create / Edit Product Modal with Direct Drag-Drop Image Upload -->
<div id="admin-product-modal" class="modal-overlay" aria-hidden="true" role="dialog" aria-labelledby="admin-modal-title">
    <div class="modal-dialog">
        <div class="modal-header">
            <h2 id="admin-modal-title" style="font-size:var(--text-xl);margin-bottom:0">Thêm sản phẩm mới</h2>
            <button type="button" class="icon-btn" data-close-modal aria-label="Đóng hộp thoại">✕</button>
        </div>

        <form id="admin-product-modal-form" action="/admin/products" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="form-row form-row--2">
                <div class="form-group">
                    <label for="modal-name" class="form-label">Tên sản phẩm *</label>
                    <input id="modal-name" type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="modal-category" class="form-label">Danh mục *</label>
                    <select id="modal-category" name="category_id" class="form-control" required>
                        <option value="">-- Chọn danh mục --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e((int) $cat['id']) ?>"><?= e($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row form-row--2">
                <div class="form-group">
                    <label for="modal-price" class="form-label">Giá gốc (VNĐ) *</label>
                    <input id="modal-price" type="number" name="price" class="form-control" min="1000" step="1000" required>
                </div>
                <div class="form-group">
                    <label for="modal-discount" class="form-label">Giá khuyến mãi (VNĐ)</label>
                    <input id="modal-discount" type="number" name="discount_price" class="form-control" min="1000" step="1000">
                </div>
            </div>

            <div class="form-row form-row--2">
                <div class="form-group">
                    <label for="modal-stock" class="form-label">Tồn kho *</label>
                    <input id="modal-stock" type="number" name="stock_quantity" class="form-control" min="0" value="10" required>
                </div>
                <div class="form-group">
                    <label for="modal-status" class="form-label">Trạng thái</label>
                    <select id="modal-status" name="status" class="form-control">
                        <option value="active">Đang bán</option>
                        <option value="inactive">Ngừng bán</option>
                    </select>
                </div>
            </div>

            <div class="form-row form-row--2">
                <div class="form-group">
                    <label class="form-label">Tải lên ảnh đại diện (JPG/PNG/WebP)</label>
                    <div class="upload-dropzone" data-upload-dropzone>
                        <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" style="display:none">
                        <div style="font-size:var(--text-xs);font-weight:700" data-upload-filename>Kéo thả hoặc nhấn chọn ảnh chính</div>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Thư viện nhiều ảnh phụ</label>
                    <div class="upload-dropzone" data-upload-dropzone>
                        <input type="file" name="gallery_files[]" accept="image/jpeg,image/png,image/webp" multiple style="display:none">
                        <div style="font-size:var(--text-xs);font-weight:700" data-upload-filename>Chọn nhiều ảnh gallery</div>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="modal-image" class="form-label">Hoặc đường dẫn ảnh (URL)</label>
                <input id="modal-image" type="text" name="image_url" class="form-control" value="/assets/images/products/placeholder.svg">
            </div>

            <div class="form-group">
                <label for="modal-desc" class="form-label">Mô tả sản phẩm</label>
                <textarea id="modal-desc" name="description" class="form-control" rows="3"></textarea>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:1rem">
                <button type="button" class="btn btn-outline" data-close-modal>Hủy</button>
                <button type="submit" id="admin-modal-submit" class="btn btn-accent">Lưu sản phẩm</button>
            </div>
        </form>
    </div>
</div>
