<?php

declare(strict_types=1);

$user = current_user();
$statusMap = [
    'active' => ['Đang hiệu lực', 'badge-success'],
    'claim_pending' => ['Đang tiếp nhận bảo hành', 'badge-warning'],
    'repaired' => ['Đã hoàn tất sửa chữa', 'badge-info'],
    'expired' => ['Hết hạn bảo hành', 'badge-danger'],
];
?>
<div class="section-header" style="margin-bottom:1.75rem">
    <div>
        <span class="section-eyebrow">Aura Care • Bảo hành chính hãng 24 tháng</span>
        <h1 class="section-title">Tra cứu &amp; Kích hoạt Bảo hành điện tử</h1>
        <p class="section-desc">Kiểm tra thời hạn bảo hành bằng số Serial hoặc Số điện thoại, kích hoạt nhanh thiết bị mới hoặc gửi yêu cầu bảo hành 1 đổi 1.</p>
    </div>
</div>

<!-- Lookup Card -->
<section class="card" style="margin-bottom:1.75rem">
    <form action="/warranty" method="get" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
        <div style="flex:1;min-width:240px">
            <label for="warranty-q" class="sr-only">Nhập số Serial hoặc Số điện thoại</label>
            <input id="warranty-q" type="search" name="q" class="form-control"
                   placeholder="Nhập số Serial (VD: AURA-2026-ANC01) hoặc SĐT (VD: 0901234567)..."
                   value="<?= e($query) ?>" required>
        </div>
        <button type="submit" class="btn btn-primary">Tra cứu ngay</button>
        <?php if ($query !== ''): ?>
            <a href="/warranty" class="btn btn-outline">Xóa tìm kiếm</a>
        <?php endif; ?>
    </form>

    <?php if ($query !== ''): ?>
        <div style="margin-top:1.5rem">
            <?php if (empty($results)): ?>
                <div class="alert alert-error" style="margin-bottom:0">
                    Không tìm thấy hồ sơ bảo hành nào khớp với "<strong><?= e($query) ?></strong>". Bạn có thể kích hoạt bảo hành mới ở biểu mẫu bên dưới.
                </div>
            <?php else: ?>
                <div style="display:grid;gap:1rem">
                    <?php foreach ($results as $item): ?>
                        <?php
                        $isExpired = (string) $item['expires_at'] < date('Y-m-d');
                        $stKey = $isExpired ? 'expired' : (string) $item['status'];
                        [$stLabel, $stClass] = $statusMap[$stKey] ?? ['Đang hiệu lực', 'badge-success'];
                        ?>
                        <article class="card" style="background:var(--bg-subtle);padding:1.25rem">
                            <div style="display:flex;gap:1rem;align-items:flex-start;flex-wrap:wrap;justify-content:space-between">
                                <div style="display:flex;gap:1rem;align-items:center">
                                    <img src="<?= e($item['product_image'] ?: '/assets/images/products/placeholder.svg') ?>"
                                         alt="<?= e($item['product_name']) ?>"
                                         style="width:68px;height:68px;border-radius:var(--radius-md);object-fit:cover;border:1px solid var(--border-color)">
                                    <div>
                                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:4px">
                                            <span style="font-family:monospace;font-weight:800;font-size:var(--text-base)"><?= e($item['serial_code']) ?></span>
                                            <span class="badge <?= e($stClass) ?>"><?= e($stLabel) ?></span>
                                        </div>
                                        <a href="/products/<?= e($item['product_slug']) ?>" style="font-weight:700;color:var(--text-primary)"><?= e($item['product_name']) ?></a>
                                        <div style="font-size:var(--text-xs);color:var(--text-secondary);margin-top:4px">
                                            Khách hàng: <strong><?= e($item['customer_name']) ?></strong> • SĐT: <?= e($item['customer_phone']) ?>
                                            <?php if (!empty($item['order_id'])): ?> • Mã đơn #<?= e((int) $item['order_id']) ?><?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div style="text-align:right;font-size:var(--text-xs);color:var(--text-secondary)">
                                    <div>Kích hoạt: <strong><?= e(date('d/m/Y', strtotime((string) $item['activated_at']))) ?></strong></div>
                                    <div>Hết hạn: <strong style="color:<?= $isExpired ? 'var(--danger)' : 'var(--success)' ?>"><?= e(date('d/m/Y', strtotime((string) $item['expires_at']))) ?></strong> (<?= e((int) $item['warranty_months']) ?> tháng)</div>
                                </div>
                            </div>

                            <?php if (!empty($item['claim_note'])): ?>
                                <div style="margin-top:0.85rem;padding:0.75rem;border-radius:var(--radius-sm);background:var(--bg-surface);border:1px solid var(--border-color);font-size:var(--text-xs)">
                                    <strong>Ghi chú bảo hành:</strong> <?= e($item['claim_note']) ?>
                                </div>
                            <?php endif; ?>

                            <?php if (!$isExpired && $item['status'] !== 'claim_pending'): ?>
                                <details style="margin-top:0.9rem">
                                    <summary style="cursor:pointer;font-size:var(--text-xs);font-weight:700;color:var(--accent)">Gửi yêu cầu bảo hành / đổi mới cho thiết bị này →</summary>
                                    <form action="/warranty/claim" method="post" style="margin-top:0.75rem;display:grid;gap:0.75rem">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="serial_code" value="<?= e($item['serial_code']) ?>">
                                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:0.75rem">
                                            <input type="text" name="customer_phone" class="form-control" placeholder="Xác nhận số điện thoại đăng ký" required>
                                            <input type="text" name="claim_note" class="form-control" placeholder="Mô tả tình trạng thiết bị cần bảo hành..." required>
                                        </div>
                                        <div>
                                            <button type="submit" class="btn btn-accent btn-sm">Gửi yêu cầu bảo hành</button>
                                        </div>
                                    </form>
                                </details>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Activate New Warranty Form -->
<section class="card">
    <h2 style="font-size:var(--text-lg);margin-bottom:0.35rem">Kích hoạt bảo hành thiết bị mới</h2>
    <p style="font-size:var(--text-sm);color:var(--text-secondary);margin-bottom:1.25rem">
        Nhập mã Serial in trên thân máy/hộp sản phẩm để kích hoạt gói bảo hành điện tử chính hãng 24 tháng.
    </p>
    <form action="/warranty/activate" method="post" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="w-serial" class="form-label">Số Serial *</label>
            <input id="w-serial" type="text" name="serial_code" class="form-control" placeholder="VD: AURA-2026-XYZ99" required>
        </div>
        <div class="form-group">
            <label for="w-product" class="form-label">Sản phẩm *</label>
            <select id="w-product" name="product_id" class="form-control" required>
                <option value="">-- Chọn sản phẩm --</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= e((int) $p['id']) ?>"><?= e($p['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="w-name" class="form-label">Họ tên khách hàng *</label>
            <input id="w-name" type="text" name="customer_name" class="form-control" value="<?= e($user['full_name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="w-phone" class="form-label">Số điện thoại *</label>
            <input id="w-phone" type="text" name="customer_phone" class="form-control" value="<?= e($user['phone'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="w-order" class="form-label">Mã đơn hàng (không bắt buộc)</label>
            <input id="w-order" type="text" name="order_id" class="form-control" placeholder="VD: 1">
        </div>
        <div style="display:flex;align-items:flex-end">
            <button type="submit" class="btn btn-primary btn-block">Kích hoạt bảo hành</button>
        </div>
    </form>
</section>
