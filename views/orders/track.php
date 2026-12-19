<?php

declare(strict_types=1);

$steps = [
    'pending' => ['index' => 1, 'label' => 'Chờ xác nhận'],
    'confirmed' => ['index' => 2, 'label' => 'Đã xác nhận'],
    'shipping' => ['index' => 3, 'label' => 'Đang giao hàng'],
    'completed' => ['index' => 4, 'label' => 'Hoàn thành'],
];
?>
<div class="section-header">
    <div>
        <span class="section-eyebrow">Hỗ trợ khách hàng</span>
        <h1 class="section-title">Tra cứu đơn hàng</h1>
        <p class="section-desc">Nhập mã đơn hàng và số điện thoại đặt hàng để xem tiến trình giao nhận theo thời gian thực.</p>
    </div>
</div>

<div class="card" style="max-width:720px;margin-bottom:var(--space-6)">
    <form action="/track-order" method="get" class="form-row form-row--2" style="align-items:end">
        <div class="form-group" style="margin-bottom:0">
            <label for="track-order-id" class="form-label">Mã đơn hàng *</label>
            <input id="track-order-id" type="text" name="order_id" class="form-control" required placeholder="VD: 1 hoặc #7" value="<?= e($orderIdInput) ?>">
        </div>
        <div class="form-group" style="margin-bottom:0">
            <label for="track-phone" class="form-label">Số điện thoại nhận hàng *</label>
            <input id="track-phone" type="tel" name="phone" class="form-control" required placeholder="VD: 0912345678" value="<?= e($phoneInput) ?>">
        </div>
        <div style="grid-column:1 / -1">
            <button type="submit" class="btn btn-accent">Tra cứu ngay</button>
        </div>
    </form>
</div>

<?php if (is_string($error) && $error !== ''): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($result !== null): ?>
    <?php
    $order = $result['order'];
    $items = $result['items'];
    $vietqr = $result['vietqr'];
    $currentStatus = (string) $order['status'];
    $currentIdx = $steps[$currentStatus]['index'] ?? 0;
    ?>
    <div class="card section-block">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px">
            <div>
                <h2 style="font-size:var(--text-xl);margin-bottom:4px">Đơn hàng #<?= e((int) $order['id']) ?></h2>
                <div style="font-size:var(--text-xs);color:var(--text-muted)">
                    Đặt lúc <?= e(date('d/m/Y H:i', strtotime((string) $order['created_at']))) ?> • <?= e(shipping_region_label((string) ($order['shipping_region'] ?? 'inner_city'))) ?>
                </div>
            </div>
            <span class="badge badge-<?= e($currentStatus) ?>"><?= e(order_status_label($currentStatus)) ?></span>
        </div>

        <?php if ($currentStatus !== 'cancelled'): ?>
            <div class="tracking-stepper" aria-label="Tiến độ giao hàng">
                <?php foreach ($steps as $stKey => $stInfo): ?>
                    <?php
                    $cls = $stInfo['index'] < $currentIdx ? 'is-done' : ($stInfo['index'] === $currentIdx ? 'is-current' : '');
                    ?>
                    <div class="track-step <?= e($cls) ?>"><?= e($stInfo['label']) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="checkout-layout" style="margin-top:var(--space-6)">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Sản phẩm</th><th>Đơn giá</th><th>SL</th><th>Thành tiền</th></tr>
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

            <div class="card" style="box-shadow:none">
                <h3 style="font-size:var(--text-base);margin-bottom:0.75rem">Chi tiết thanh toán</h3>
                <p style="font-size:var(--text-sm);margin-bottom:0.4rem"><strong>Người nhận:</strong> <?= e($order['customer_name']) ?></p>
                <p style="font-size:var(--text-sm);margin-bottom:0.4rem"><strong>Địa chỉ:</strong> <?= e($order['shipping_address']) ?></p>
                <p style="font-size:var(--text-sm);margin-bottom:1rem"><strong>Phương thức:</strong> <?= e(payment_method_label((string) $order['payment_method'])) ?></p>

                <div class="summary-row"><span>Tạm tính</span><span><?= e(format_vnd($order['subtotal_amount'] ?: $order['total_amount'])) ?></span></div>
                <div class="summary-row"><span>Phí vận chuyển</span><span><?= (float) ($order['shipping_fee'] ?? 0) > 0 ? e(format_vnd($order['shipping_fee'])) : 'Miễn phí' ?></span></div>
                <?php if ((float) ($order['discount_amount'] ?? 0) > 0): ?>
                    <div class="summary-row" style="color:var(--success)">
                        <span>Mã giảm giá (<?= e($order['coupon_code']) ?>)</span>
                        <strong>-<?= e(format_vnd($order['discount_amount'])) ?></strong>
                    </div>
                <?php endif; ?>
                <div class="summary-row summary-total"><span>Tổng cộng</span><span><?= e(format_vnd($order['total_amount'])) ?></span></div>
            </div>
        </div>

        <?php if ($vietqr !== null && in_array($currentStatus, ['pending', 'confirmed'], true)): ?>
            <div class="vietqr-box">
                <div class="vietqr-img-wrap">
                    <img src="<?= e($vietqr['qr_url']) ?>" alt="Mã VietQR chuyển khoản đơn #<?= e((int) $order['id']) ?>" width="180" height="180" style="margin:0 auto">
                </div>
                <div style="font-size:var(--text-sm)">
                    <h3 style="font-size:var(--text-base);margin-bottom:0.5rem">Quét mã VietQR để thanh toán nhanh</h3>
                    <p style="margin-bottom:0.35rem"><strong>Ngân hàng:</strong> <?= e($vietqr['bank_name']) ?></p>
                    <p style="margin-bottom:0.35rem"><strong>Số tài khoản:</strong> <?= e($vietqr['account_no']) ?> <button type="button" class="btn btn-outline btn-sm" style="min-height:26px;padding:0 8px;margin-left:6px" data-copy-text="<?= e($vietqr['account_no']) ?>">Sao chép</button></p>
                    <p style="margin-bottom:0.35rem"><strong>Chủ tài khoản:</strong> <?= e($vietqr['account_name']) ?></p>
                    <p style="margin-bottom:0.35rem"><strong>Số tiền:</strong> <strong style="color:var(--accent)"><?= e(format_vnd($vietqr['amount'])) ?></strong></p>
                    <p style="margin-bottom:0"><strong>Nội dung CK:</strong> <code><?= e($vietqr['transfer_content']) ?></code> <button type="button" class="btn btn-outline btn-sm" style="min-height:26px;padding:0 8px;margin-left:6px" data-copy-text="<?= e($vietqr['transfer_content']) ?>">Sao chép</button></p>
                </div>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
