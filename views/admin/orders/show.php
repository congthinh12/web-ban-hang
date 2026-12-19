<?php

declare(strict_types=1);

$statuses = ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'];
?>
<div class="section-header">
    <div>
        <h1 class="section-title">Chi tiết đơn hàng #<?= e((int) $order['id']) ?></h1>
        <p class="section-desc">Đặt lúc <?= e(date('d/m/Y H:i', strtotime((string) $order['created_at']))) ?></p>
    </div>
    <div style="display:flex;gap:8px">
        <a href="/account/orders/<?= e((int) $order['id']) ?>/invoice" target="_blank" rel="noopener" class="btn btn-outline btn-sm">In hóa đơn</a>
        <a href="/admin/orders" class="btn btn-outline btn-sm">← Quay lại danh sách</a>
    </div>
</div>

<div class="checkout-layout">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Đơn giá</th>
                    <th>Số lượng</th>
                    <th>Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><strong><?= e($item['product_name']) ?></strong></td>
                        <td><?= e(format_vnd($item['unit_price'])) ?></td>
                        <td><?= e((int) $item['quantity']) ?></td>
                        <td><strong><?= e(format_vnd((float) $item['unit_price'] * (int) $item['quantity'])) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <aside class="card sticky-summary">
        <h2 style="font-size:var(--text-lg);margin-bottom:1rem">Thông tin &amp; Xử lý</h2>
        <p style="font-size:var(--text-sm);margin-bottom:0.4rem"><strong>Khách hàng:</strong> <?= e($order['customer_name']) ?></p>
        <p style="font-size:var(--text-sm);margin-bottom:0.4rem"><strong>Điện thoại:</strong> <?= e($order['customer_phone']) ?></p>
        <p style="font-size:var(--text-sm);margin-bottom:0.4rem"><strong>Địa chỉ:</strong> <?= e($order['shipping_address']) ?></p>
        <p style="font-size:var(--text-sm);margin-bottom:0.4rem"><strong>Khu vực:</strong> <?= e(shipping_region_label((string) ($order['shipping_region'] ?? 'inner_city'))) ?></p>
        <p style="font-size:var(--text-sm);margin-bottom:1rem"><strong>Thanh toán:</strong> <?= e(payment_method_label((string) $order['payment_method'])) ?></p>

        <div class="summary-row"><span>Tạm tính</span><span><?= e(format_vnd($order['subtotal_amount'] ?: $order['total_amount'])) ?></span></div>
        <div class="summary-row"><span>Phí vận chuyển</span><span><?= (float) ($order['shipping_fee'] ?? 0) > 0 ? e(format_vnd($order['shipping_fee'])) : 'Miễn phí' ?></span></div>
        <?php if ((float) ($order['discount_amount'] ?? 0) > 0): ?>
            <div class="summary-row" style="color:var(--success)"><span>Mã <?= e($order['coupon_code']) ?></span><strong>-<?= e(format_vnd($order['discount_amount'])) ?></strong></div>
        <?php endif; ?>
        <div class="summary-row summary-total" style="margin-bottom:1.25rem">
            <span>Tổng thanh toán</span>
            <span style="color:var(--accent)"><?= e(format_vnd($order['total_amount'])) ?></span>
        </div>

        <form action="/admin/orders/<?= e((int) $order['id']) ?>/status" method="post">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="order-status" class="form-label">Cập nhật trạng thái</label>
                <select id="order-status" name="status" class="form-control" <?= $order['status'] === 'cancelled' ? 'disabled' : '' ?>>
                    <?php foreach ($statuses as $st): ?>
                        <option value="<?= e($st) ?>" <?= $order['status'] === $st ? 'selected' : '' ?>>
                            <?= e(order_status_label($st)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($order['status'] !== 'cancelled'): ?>
                <button type="submit" class="btn btn-accent btn-block">Lưu trạng thái</button>
            <?php else: ?>
                <p style="font-size:var(--text-xs);color:var(--danger);margin-bottom:0">
                    Đơn hàng đã hủy và đã hoàn lại số lượng tồn kho.
                </p>
            <?php endif; ?>
        </form>
    </aside>
</div>
