<?php

declare(strict_types=1);

$statusMap = [
    'active' => ['Đang hiệu lực', 'badge-success'],
    'claim_pending' => ['Chờ xử lý bảo hành', 'badge-warning'],
    'repaired' => ['Đã sửa / Đổi mới', 'badge-info'],
    'expired' => ['Hết hạn', 'badge-danger'],
];
?>
<div class="section-header">
    <div>
        <h1 class="section-title">Quản lý bảo hành điện tử</h1>
        <p class="section-desc">Cấp mã bảo hành điện tử theo Serial và xử lý các yêu cầu bảo hành Aura Care từ khách hàng.</p>
    </div>
    <a href="/warranty" class="btn btn-outline btn-sm" target="_blank">Mở trang tra cứu ↗</a>
</div>

<section class="card" style="margin-bottom:1.5rem">
    <h2 style="font-size:var(--text-base);margin-bottom:1rem">+ Cấp hồ sơ bảo hành mới</h2>
    <form action="/admin/warranties" method="post" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:0.85rem">
        <?= csrf_field() ?>
        <input type="text" name="serial_code" class="form-control" placeholder="Số Serial (VD: AURA-2026-009)" required>
        <select name="product_id" class="form-control" required>
            <option value="">-- Chọn sản phẩm --</option>
            <?php foreach ($products as $p): ?>
                <option value="<?= e((int) $p['id']) ?>"><?= e($p['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="customer_name" class="form-control" placeholder="Tên khách hàng" required>
        <input type="text" name="customer_phone" class="form-control" placeholder="Số điện thoại" required>
        <input type="number" name="warranty_months" class="form-control" value="24" min="3" max="60" placeholder="Số tháng BH">
        <button type="submit" class="btn btn-accent">Tạo bảo hành</button>
    </form>
</section>

<section class="card">
    <div class="table-wrap" style="box-shadow:none">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Serial</th>
                    <th>Sản phẩm</th>
                    <th>Khách hàng</th>
                    <th>Thời hạn</th>
                    <th>Trạng thái &amp; Ghi chú</th>
                    <th>Xóa</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($warranties)): ?>
                    <tr><td colspan="6" style="text-align:center">Chưa có hồ sơ bảo hành nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($warranties as $w): ?>
                        <?php [$stLabel, $stClass] = $statusMap[$w['status']] ?? ['Đang hiệu lực', 'badge-success']; ?>
                        <tr>
                            <td><strong style="font-family:monospace"><?= e($w['serial_code']) ?></strong></td>
                            <td><?= e($w['product_name']) ?></td>
                            <td>
                                <div style="font-weight:600"><?= e($w['customer_name']) ?></div>
                                <div style="font-size:var(--text-xs);color:var(--text-muted)"><?= e($w['customer_phone']) ?></div>
                            </td>
                            <td style="font-size:var(--text-xs)">
                                <div>Từ: <?= e(date('d/m/Y', strtotime((string) $w['activated_at']))) ?></div>
                                <div>Đến: <strong><?= e(date('d/m/Y', strtotime((string) $w['expires_at']))) ?></strong></div>
                            </td>
                            <td>
                                <span class="badge <?= e($stClass) ?>" style="margin-bottom:6px"><?= e($stLabel) ?></span>
                                <form action="/admin/warranties/<?= e((int) $w['id']) ?>/status" method="post" style="display:grid;gap:6px;min-width:220px">
                                    <?= csrf_field() ?>
                                    <select name="status" class="form-control" style="padding:4px 8px;font-size:var(--text-xs)">
                                        <option value="active" <?= $w['status'] === 'active' ? 'selected' : '' ?>>Đang hiệu lực</option>
                                        <option value="claim_pending" <?= $w['status'] === 'claim_pending' ? 'selected' : '' ?>>Chờ xử lý bảo hành</option>
                                        <option value="repaired" <?= $w['status'] === 'repaired' ? 'selected' : '' ?>>Đã hoàn tất sửa / đổi mới</option>
                                        <option value="expired" <?= $w['status'] === 'expired' ? 'selected' : '' ?>>Hết hạn</option>
                                    </select>
                                    <input type="text" name="claim_note" class="form-control" style="padding:4px 8px;font-size:var(--text-xs)"
                                           placeholder="Ghi chú kỹ thuật..." value="<?= e($w['claim_note'] ?? '') ?>">
                                    <button type="submit" class="btn btn-outline btn-sm">Cập nhật</button>
                                </form>
                            </td>
                            <td>
                                <form action="/admin/warranties/<?= e((int) $w['id']) ?>/delete" method="post" data-confirm="Xóa hồ sơ bảo hành này?">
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
