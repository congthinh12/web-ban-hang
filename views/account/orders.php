<?php

declare(strict_types=1);
?>
<div class="section-header">
    <div>
        <h1 class="section-title">Lịch sử đơn hàng</h1>
        <p class="section-desc">
            Xin chào <?= e($user['full_name'] ?? '') ?> • Điểm thành viên hiện có: <strong style="color:var(--accent)"><?= e((int) ($loyaltyPoints ?? 0)) ?> điểm</strong>
        </p>
    </div>
    <div style="display:flex;gap:8px">
        <a href="/account/profile" class="btn btn-outline btn-sm">Hồ sơ &amp; Địa chỉ</a>
        <a href="/products" class="btn btn-accent btn-sm">Tiếp tục mua sắm</a>
    </div>
</div>

<?php if (empty($orders)): ?>
    <div class="card" style="text-align: center; padding: 3rem 1.5rem;">
        <h2 style="margin-bottom: 0.5rem;">Bạn chưa có đơn hàng nào</h2>
        <p style="color: var(--text-secondary); margin-bottom: 1.5rem;">
            Đặt hàng ngay để trải nghiệm sản phẩm chính hãng từ Aura Store.
        </p>
        <a href="/products" class="btn btn-primary">Khám phá sản phẩm</a>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Ngày đặt</th>
                    <th>Số sản phẩm</th>
                    <th>Tổng tiền</th>
                    <th>Thanh toán</th>
                    <th>Trạng thái</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><strong>#<?= e((int) $order['id']) ?></strong></td>
                        <td><?= e(date('d/m/Y H:i', strtotime((string) $order['created_at']))) ?></td>
                        <td><?= e((int) $order['item_count']) ?></td>
                        <td><strong><?= e(format_vnd($order['total_amount'])) ?></strong></td>
                        <td><?= e(payment_method_label((string) $order['payment_method'])) ?></td>
                        <td>
                            <span class="badge badge-<?= e($order['status']) ?>">
                                <?= e(order_status_label((string) $order['status'])) ?>
                            </span>
                        </td>
                        <td>
                            <a href="/account/orders/<?= e((int) $order['id']) ?>" class="btn btn-outline btn-sm">Chi tiết</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
