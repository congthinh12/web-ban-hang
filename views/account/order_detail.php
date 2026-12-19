<?php

declare(strict_types=1);
?>
<div class="section-header">
    <div>
        <span class="section-eyebrow">Chi tiết đơn hàng</span>
        <h1 class="section-title">Đơn hàng #<?= e((int) $order['id']) ?></h1>
        <p class="section-desc">Đặt lúc <?= e(date('d/m/Y H:i', strtotime((string) $order['created_at']))) ?></p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="/account/orders/<?= e((int) $order['id']) ?>/invoice" target="_blank" rel="noopener" class="btn btn-outline btn-sm">
            In / Tải hóa đơn
        </a>
        <?php if ((string) $order['status'] === 'pending'): ?>
            <form action="/account/orders/<?= e((int) $order['id']) ?>/cancel" method="post"
                  data-confirm="Bạn có chắc chắn muốn hủy đơn hàng #<?= e((int) $order['id']) ?>? Tồn kho và điểm thưởng đã dùng sẽ được hoàn lại ngay.">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-danger btn-sm">Hủy đơn hàng</button>
            </form>
        <?php endif; ?>
        <a href="/account/orders" class="btn btn-outline btn-sm">← Quay lại</a>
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
                        <td>
                            <a href="/products/<?= e($item['product_slug']) ?>" style="font-weight:700"><?= e($item['product_name']) ?></a>
                            <?php if (!empty($item['variant_label'])): ?>
                                <div style="font-size:var(--text-xs);color:var(--accent)"><?= e($item['variant_label']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= e(format_vnd($item['unit_price'])) ?></td>
                        <td><?= e((int) $item['quantity']) ?></td>
                        <td><strong><?= e(format_vnd((float) $item['unit_price'] * (int) $item['quantity'])) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <aside class="card sticky-summary">
        <h2 style="font-size:var(--text-lg);margin-bottom:1rem">Thông tin giao hàng</h2>
        <p style="font-size:var(--text-sm);margin-bottom:0.4rem"><strong>Người nhận:</strong> <?= e($order['customer_name']) ?></p>
        <p style="font-size:var(--text-sm);margin-bottom:0.4rem"><strong>Điện thoại:</strong> <?= e($order['customer_phone']) ?></p>
        <p style="font-size:var(--text-sm);margin-bottom:0.4rem"><strong>Địa chỉ:</strong> <?= e($order['shipping_address']) ?></p>
        <p style="font-size:var(--text-sm);margin-bottom:0.4rem"><strong>Khu vực:</strong> <?= e(shipping_region_label((string) ($order['shipping_region'] ?? 'inner_city'))) ?></p>
        <p style="font-size:var(--text-sm);margin-bottom:1rem"><strong>Thanh toán:</strong> <?= e(payment_method_label((string) $order['payment_method'])) ?></p>

        <div class="summary-row"><span>Trạng thái</span><span class="badge badge-<?= e($order['status']) ?>"><?= e(order_status_label((string) $order['status'])) ?></span></div>
        <div class="summary-row"><span>Tạm tính</span><span><?= e(format_vnd($order['subtotal_amount'] ?: $order['total_amount'])) ?></span></div>
        <div class="summary-row"><span>Phí vận chuyển</span><span><?= (float) ($order['shipping_fee'] ?? 0) > 0 ? e(format_vnd($order['shipping_fee'])) : 'Miễn phí' ?></span></div>
        <?php if ((float) ($order['discount_amount'] ?? 0) > 0): ?>
            <div class="summary-row" style="color:var(--success)"><span>Mã <?= e($order['coupon_code']) ?></span><strong>-<?= e(format_vnd($order['discount_amount'])) ?></strong></div>
        <?php endif; ?>
        <?php if ((float) ($order['points_discount'] ?? 0) > 0): ?>
            <div class="summary-row" style="color:var(--success)"><span>Đổi <?= e((int) $order['points_used']) ?> điểm</span><strong>-<?= e(format_vnd($order['points_discount'])) ?></strong></div>
        <?php endif; ?>
        <div class="summary-row summary-total"><span>Tổng cộng</span><span style="color:var(--accent)"><?= e(format_vnd($order['total_amount'])) ?></span></div>
        <?php if ((int) ($order['points_earned'] ?? 0) > 0): ?>
            <div style="margin-top:8px;font-size:var(--text-xs);color:var(--success);font-weight:700">
                ✓ Đã cộng +<?= e((int) $order['points_earned']) ?> điểm thưởng thành viên
            </div>
        <?php endif; ?>
    </aside>
</div>

<?php if (!empty($vietqr) && in_array((string) $order['status'], ['pending', 'confirmed'], true)): ?>
    <div class="vietqr-box" style="margin-top:var(--space-6)">
        <div class="vietqr-img-wrap">
            <img src="<?= e($vietqr['qr_url']) ?>" alt="Mã VietQR chuyển khoản đơn #<?= e((int) $order['id']) ?>" width="180" height="180" style="margin:0 auto">
        </div>
        <div style="font-size:var(--text-sm)">
            <h3 style="font-size:var(--text-base);margin-bottom:0.5rem">Thanh toán nhanh bằng VietQR</h3>
            <p style="margin-bottom:0.35rem"><strong>Ngân hàng:</strong> <?= e($vietqr['bank_name']) ?> — STK: <strong><?= e($vietqr['account_no']) ?></strong></p>
            <p style="margin-bottom:0.35rem"><strong>Số tiền:</strong> <strong style="color:var(--accent)"><?= e(format_vnd($vietqr['amount'])) ?></strong></p>
            <p style="margin-bottom:0"><strong>Nội dung CK:</strong> <code><?= e($vietqr['transfer_content']) ?></code> <button type="button" class="btn btn-outline btn-sm" style="min-height:26px;padding:0 8px;margin-left:6px" data-copy-text="<?= e($vietqr['transfer_content']) ?>">Sao chép</button></p>
        </div>
    </div>
<?php endif; ?>
