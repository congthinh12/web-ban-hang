<?php

declare(strict_types=1);
?>
<div class="card" style="max-width:740px;margin-inline:auto;text-align:center;padding:2.5rem 2rem">
    <div style="width:60px;height:60px;margin:0 auto 1rem;border-radius:999px;background:var(--success-soft);color:var(--success);display:grid;place-items:center">
        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
            <polyline points="20 6 9 17 4 12"></polyline>
        </svg>
    </div>

    <h1 style="font-size:var(--text-3xl);margin-bottom:0.5rem">Đặt hàng thành công!</h1>
    <?php if ($orderId > 0): ?>
        <p style="color:var(--text-secondary);margin-bottom:1rem">
            Mã đơn hàng của bạn là <strong style="color:var(--text-primary)">#<?= e($orderId) ?></strong>.
            Bạn có thể tra cứu tiến độ giao hàng bất cứ lúc nào bằng mã đơn và số điện thoại.
        </p>
    <?php endif; ?>

    <?php if (!empty($vietqr)): ?>
        <div class="vietqr-box">
            <div class="vietqr-img-wrap">
                <img src="<?= e($vietqr['qr_url']) ?>" alt="Mã VietQR thanh toán đơn #<?= e($orderId) ?>" width="180" height="180" style="margin:0 auto">
                <div style="font-size:0.7rem;color:#475569;margin-top:6px;font-weight:700">QUÉT BẰNG APP NGÂN HÀNG</div>
            </div>
            <div style="font-size:var(--text-sm)">
                <h2 style="font-size:var(--text-lg);margin-bottom:0.5rem">Thanh toán chuyển khoản VietQR</h2>
                <p style="margin-bottom:0.4rem"><strong>Ngân hàng:</strong> <?= e($vietqr['bank_name']) ?></p>
                <p style="margin-bottom:0.4rem">
                    <strong>Số tài khoản:</strong> <?= e($vietqr['account_no']) ?>
                    <button type="button" class="btn btn-outline btn-sm" style="min-height:26px;padding:0 8px;margin-left:6px" data-copy-text="<?= e($vietqr['account_no']) ?>">Sao chép</button>
                </p>
                <p style="margin-bottom:0.4rem"><strong>Chủ tài khoản:</strong> <?= e($vietqr['account_name']) ?></p>
                <p style="margin-bottom:0.4rem"><strong>Số tiền chính xác:</strong> <strong style="color:var(--accent)"><?= e(format_vnd($vietqr['amount'])) ?></strong></p>
                <p style="margin-bottom:0">
                    <strong>Nội dung chuyển khoản:</strong> <code><?= e($vietqr['transfer_content']) ?></code>
                    <button type="button" class="btn btn-outline btn-sm" style="min-height:26px;padding:0 8px;margin-left:6px" data-copy-text="<?= e($vietqr['transfer_content']) ?>">Sao chép</button>
                </p>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($order)): ?>
        <div style="text-align:left;margin-top:1.5rem;padding-top:1.25rem;border-top:1px solid var(--border-subtle);font-size:var(--text-sm)">
            <div class="summary-row"><span>Người nhận</span><strong><?= e($order['customer_name']) ?> — <?= e($order['customer_phone']) ?></strong></div>
            <div class="summary-row"><span>Khu vực giao hàng</span><span><?= e(shipping_region_label((string) ($order['shipping_region'] ?? 'inner_city'))) ?></span></div>
            <div class="summary-row"><span>Phí vận chuyển</span><span><?= (float) ($order['shipping_fee'] ?? 0) > 0 ? e(format_vnd($order['shipping_fee'])) : 'Miễn phí' ?></span></div>
            <?php if ((float) ($order['discount_amount'] ?? 0) > 0): ?>
                <div class="summary-row" style="color:var(--success)"><span>Mã giảm giá (<?= e($order['coupon_code']) ?>)</span><strong>-<?= e(format_vnd($order['discount_amount'])) ?></strong></div>
            <?php endif; ?>
            <div class="summary-row summary-total"><span>Tổng thanh toán</span><span style="color:var(--accent)"><?= e(format_vnd($order['total_amount'])) ?></span></div>
        </div>
    <?php endif; ?>

    <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:10px;margin-top:1.75rem">
        <?php if (!empty($order)): ?>
            <a href="/track-order?order_id=<?= e((int) $order['id']) ?>&phone=<?= e(urlencode((string) $order['customer_phone'])) ?>" class="btn btn-accent">
                Theo dõi đơn hàng
            </a>
        <?php endif; ?>
        <?php if (current_user() !== null): ?>
            <a href="/account/orders" class="btn btn-primary">Lịch sử đơn hàng</a>
        <?php endif; ?>
        <a href="/products" class="btn btn-outline">Tiếp tục mua sắm</a>
    </div>
</div>
