<?php

declare(strict_types=1);

$items = $ordersData['items'];
$page = $ordersData['page'];
$totalPages = $ordersData['total_pages'];
$statuses = ['', 'pending', 'confirmed', 'shipping', 'completed', 'cancelled'];
$exportUrl = '/admin/orders/export' . ($currentStatus !== '' ? '?status=' . urlencode($currentStatus) : '');
?>
<div class="section-header">
    <div>
        <h1 class="section-title">Quản lý đơn hàng</h1>
        <p class="section-desc">Tổng cộng <?= e($ordersData['total']) ?> đơn hàng phù hợp bộ lọc.</p>
    </div>
    <a href="<?= e($exportUrl) ?>" class="btn btn-accent btn-sm">Xuất báo cáo CSV</a>
</div>

<div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:1.25rem">
    <?php foreach ($statuses as $st): ?>
        <?php $label = $st === '' ? 'Tất cả' : order_status_label($st); ?>
        <a href="/admin/orders<?= $st !== '' ? '?status=' . urlencode($st) : '' ?>"
           class="btn btn-sm <?= $currentStatus === $st ? 'btn-primary' : 'btn-outline' ?>">
            <?= e($label) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Mã đơn</th>
                <th>Khách hàng</th>
                <th>Khu vực</th>
                <th>SL</th>
                <th>Tổng tiền</th>
                <th>Thanh toán</th>
                <th>Trạng thái</th>
                <th>Ngày đặt</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php if ($items === []): ?>
                <tr><td colspan="9" style="text-align:center">Không có đơn hàng nào.</td></tr>
            <?php else: ?>
                <?php foreach ($items as $order): ?>
                    <tr>
                        <td><strong>#<?= e((int) $order['id']) ?></strong></td>
                        <td>
                            <div style="font-weight:600"><?= e($order['customer_name']) ?></div>
                            <div style="font-size:var(--text-xs);color:var(--text-muted)"><?= e($order['customer_phone']) ?></div>
                        </td>
                        <td><?= e(shipping_region_label((string) ($order['shipping_region'] ?? 'inner_city'))) ?></td>
                        <td><?= e((int) $order['item_count']) ?></td>
                        <td>
                            <strong><?= e(format_vnd($order['total_amount'])) ?></strong>
                            <?php if (!empty($order['coupon_code'])): ?>
                                <div style="font-size:var(--text-xs);color:var(--success)">Mã: <?= e($order['coupon_code']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= e(payment_method_label((string) $order['payment_method'])) ?></td>
                        <td><span class="badge badge-<?= e($order['status']) ?>"><?= e(order_status_label((string) $order['status'])) ?></span></td>
                        <td><?= e(date('d/m/Y H:i', strtotime((string) $order['created_at']))) ?></td>
                        <td><a href="/admin/orders/<?= e((int) $order['id']) ?>" class="btn btn-outline btn-sm">Xử lý</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($totalPages > 1): ?>
    <nav class="pagination" aria-label="Phân trang đơn hàng">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="/admin/orders?page=<?= e($i) ?><?= $currentStatus !== '' ? '&status=' . urlencode($currentStatus) : '' ?>"
               class="page-link <?= $i === $page ? 'active' : '' ?>"><?= e($i) ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
