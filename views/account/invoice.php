<?php

declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hóa đơn #<?= e((int) $order['id']) ?> — Aura Store</title>
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; color: #0f172a; background: #f8fafc; margin: 0; padding: 24px; }
        .invoice-sheet { max-width: 780px; margin: 0 auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 36px; }
        .inv-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; padding-bottom: 20px; border-bottom: 2px solid #0f172a; margin-bottom: 24px; }
        .inv-table { width: 100%; border-collapse: collapse; margin: 20px 0; font-size: 14px; }
        .inv-table th, .inv-table td { padding: 10px 12px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        .inv-table th { background: #f1f5f9; font-weight: 700; }
        .inv-totals { max-width: 320px; margin-left: auto; font-size: 14px; }
        .inv-row { display: flex; justify-content: space-between; padding: 6px 0; }
        .inv-grand { border-top: 2px solid #0f172a; margin-top: 8px; padding-top: 10px; font-size: 18px; font-weight: 800; }
        .print-actions { max-width: 780px; margin: 0 auto 16px; display: flex; justify-content: flex-end; gap: 10px; }
        .btn { padding: 10px 18px; border-radius: 8px; border: 1px solid #cbd5e1; background: #fff; font-weight: 600; cursor: pointer; text-decoration: none; color: #0f172a; font-size: 14px; }
        .btn-primary { background: #2563eb; border-color: #2563eb; color: #fff; }
        @media print { body { background: #fff; padding: 0; } .print-actions { display: none; } .invoice-sheet { border: none; padding: 0; } }
    </style>
</head>
<body>
    <div class="print-actions">
        <a href="javascript:window.close()" class="btn">Đóng</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">In / Lưu PDF</button>
    </div>

    <div class="invoice-sheet">
        <div class="inv-head">
            <div>
                <h1 style="margin:0 0 6px;font-size:24px">AURA STORE VIETNAM</h1>
                <div style="font-size:13px;color:#475569">123 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh</div>
                <div style="font-size:13px;color:#475569">Hotline: 1900 8868 • support@aurastore.vn</div>
            </div>
            <div style="text-align:right">
                <div style="font-size:20px;font-weight:800">HÓA ĐƠN BÁN HÀNG</div>
                <div style="font-size:14px;color:#475569;margin-top:4px">Mã đơn: <strong>#<?= e((int) $order['id']) ?></strong></div>
                <div style="font-size:13px;color:#475569">Ngày lập: <?= e(date('d/m/Y H:i', strtotime((string) $order['created_at']))) ?></div>
                <div style="font-size:13px;color:#2563eb;font-weight:700;margin-top:4px"><?= e(order_status_label((string) $order['status'])) ?></div>
            </div>
        </div>

        <div style="font-size:14px;line-height:1.7;margin-bottom:20px">
            <div><strong>Khách hàng:</strong> <?= e($order['customer_name']) ?> — <?= e($order['customer_phone']) ?></div>
            <div><strong>Địa chỉ giao hàng:</strong> <?= e($order['shipping_address']) ?> (<?= e(shipping_region_label((string) ($order['shipping_region'] ?? 'inner_city'))) ?>)</div>
            <div><strong>Phương thức thanh toán:</strong> <?= e(payment_method_label((string) $order['payment_method'])) ?></div>
        </div>

        <table class="inv-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Sản phẩm</th>
                    <th>Đơn giá</th>
                    <th>SL</th>
                    <th style="text-align:right">Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $idx => $item): ?>
                    <tr>
                        <td><?= e($idx + 1) ?></td>
                        <td>
                            <strong><?= e($item['product_name']) ?></strong>
                            <?php if (!empty($item['variant_label'])): ?>
                                <div style="font-size:12px;color:#475569"><?= e($item['variant_label']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= e(format_vnd($item['unit_price'])) ?></td>
                        <td><?= e((int) $item['quantity']) ?></td>
                        <td style="text-align:right"><strong><?= e(format_vnd((float) $item['unit_price'] * (int) $item['quantity'])) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="inv-totals">
            <div class="inv-row"><span>Tạm tính</span><span><?= e(format_vnd($order['subtotal_amount'] ?: $order['total_amount'])) ?></span></div>
            <div class="inv-row"><span>Phí vận chuyển</span><span><?= (float) ($order['shipping_fee'] ?? 0) > 0 ? e(format_vnd($order['shipping_fee'])) : 'Miễn phí' ?></span></div>
            <?php if ((float) ($order['discount_amount'] ?? 0) > 0): ?>
                <div class="inv-row"><span>Mã giảm giá (<?= e($order['coupon_code']) ?>)</span><span>-<?= e(format_vnd($order['discount_amount'])) ?></span></div>
            <?php endif; ?>
            <?php if ((float) ($order['points_discount'] ?? 0) > 0): ?>
                <div class="inv-row"><span>Điểm thưởng (<?= e((int) $order['points_used']) ?> điểm)</span><span>-<?= e(format_vnd($order['points_discount'])) ?></span></div>
            <?php endif; ?>
            <div class="inv-row inv-grand"><span>Tổng thanh toán</span><span><?= e(format_vnd($order['total_amount'])) ?></span></div>
        </div>

        <p style="margin-top:36px;text-align:center;font-size:12px;color:#64748b">
            Cảm ơn quý khách đã tin tưởng mua sắm tại Aura Store! Sản phẩm được bảo hành điện tử 24 tháng theo mã đơn hàng này.
        </p>
    </div>
</body>
</html>
