<?php

declare(strict_types=1);

$chartJson = json_encode([
    '7d' => $stats['revenue_7d'] ?? [],
    '6m' => $stats['revenue_6m'] ?? [],
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
?>
<div class="section-header">
    <div>
        <h1 class="section-title">Tổng quan kinh doanh</h1>
        <p class="section-desc">Theo dõi doanh thu, hiệu suất sản phẩm và trạng thái xử lý đơn hàng.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="/admin/orders/export" class="btn btn-outline btn-sm">Xuất báo cáo CSV</a>
        <a href="/admin/products/create" class="btn btn-accent btn-sm">+ Thêm sản phẩm</a>
    </div>
</div>

<!-- 4 KPI Cards -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Tổng doanh thu</div>
            <div class="kpi-value"><?= e(format_vnd($stats['total_revenue'])) ?></div>
            <div class="kpi-sub">Không tính đơn đã hủy</div>
        </div>
        <div class="kpi-icon kpi-icon--blue" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="12" y1="1" x2="12" y2="23"></line>
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
            </svg>
        </div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">Đơn hàng</div>
            <div class="kpi-value"><?= e($stats['total_orders']) ?></div>
            <div class="kpi-sub" style="color:var(--warning)"><?= e($stats['pending_orders']) ?> đơn chờ xác nhận</div>
        </div>
        <div class="kpi-icon kpi-icon--amber" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                <line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path>
            </svg>
        </div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">Sản phẩm</div>
            <div class="kpi-value"><?= e($stats['total_products']) ?></div>
            <div class="kpi-sub"><?= e($stats['low_stock_products']) ?> sản phẩm sắp hết kho</div>
        </div>
        <div class="kpi-icon kpi-icon--green" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
            </svg>
        </div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">Khách hàng</div>
            <div class="kpi-value"><?= e($stats['total_customers']) ?></div>
            <div class="kpi-sub">Tài khoản thành viên đăng ký</div>
        </div>
        <div class="kpi-icon kpi-icon--sky" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
        </div>
    </div>
</div>

<!-- Revenue Canvas Chart + Top Selling Products -->
<div class="analytics-grid">
    <section class="card chart-card" aria-labelledby="revenue-chart-heading">
        <div class="chart-header">
            <div>
                <h2 id="revenue-chart-heading" style="font-size:var(--text-lg);margin-bottom:2px">Biểu đồ doanh thu</h2>
                <p style="font-size:var(--text-xs);color:var(--text-muted);margin-bottom:0">Di chuột lên từng cột để xem chi tiết số đơn và doanh thu</p>
            </div>
            <div class="chart-toggle-group" role="group" aria-label="Chu kỳ biểu đồ">
                <button type="button" class="chart-toggle-btn is-active" data-chart-range="7d">7 ngày qua</button>
                <button type="button" class="chart-toggle-btn" data-chart-range="6m">6 tháng qua</button>
            </div>
        </div>

        <div class="chart-canvas-wrap">
            <canvas id="revenue-chart-canvas" aria-label="Biểu đồ cột doanh thu"></canvas>
            <div id="revenue-chart-tooltip" class="chart-tooltip"></div>
        </div>
        <script id="revenue-chart-data" type="application/json"><?= $chartJson ?></script>
    </section>

    <section class="card" aria-labelledby="top-products-heading">
        <h2 id="top-products-heading" style="font-size:var(--text-lg);margin-bottom:1rem">Top sản phẩm bán chạy</h2>
        <?php if (empty($stats['top_products'])): ?>
            <p style="font-size:var(--text-sm);color:var(--text-muted)">Chưa có dữ liệu bán hàng.</p>
        <?php else: ?>
            <div class="top-product-list">
                <?php foreach ($stats['top_products'] as $idx => $tp): ?>
                    <div class="top-product-row">
                        <span class="top-product-rank"><?= e($idx + 1) ?></span>
                        <img src="<?= e($tp['image_url'] ?: '/assets/images/products/placeholder.svg') ?>" alt="<?= e($tp['name']) ?>" class="top-product-thumb">
                        <div class="top-product-info">
                            <div class="top-product-name"><?= e($tp['name']) ?></div>
                            <div class="top-product-sub">Đã bán <?= e((int) $tp['total_sold']) ?> • Tồn <?= e((int) $tp['stock_quantity']) ?></div>
                        </div>
                        <div class="top-product-rev"><?= e(format_vnd($tp['total_revenue'])) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<!-- Recent Orders -->
<section class="card" aria-labelledby="recent-orders-heading">
    <div class="section-header" style="margin-bottom:1rem">
        <h2 id="recent-orders-heading" style="font-size:var(--text-lg);margin-bottom:0">Đơn hàng gần đây</h2>
        <a href="/admin/orders" class="btn btn-outline btn-sm">Quản lý tất cả →</a>
    </div>

    <div class="table-wrap" style="box-shadow:none">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Khách hàng</th>
                    <th>Tổng tiền</th>
                    <th>Thanh toán</th>
                    <th>Trạng thái</th>
                    <th>Ngày đặt</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($stats['recent_orders'])): ?>
                    <tr><td colspan="7" style="text-align:center">Chưa có đơn hàng nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($stats['recent_orders'] as $order): ?>
                        <tr>
                            <td><strong>#<?= e((int) $order['id']) ?></strong></td>
                            <td>
                                <div style="font-weight:600"><?= e($order['customer_name']) ?></div>
                                <div style="font-size:var(--text-xs);color:var(--text-muted)"><?= e($order['customer_phone'] ?? '') ?></div>
                            </td>
                            <td><strong><?= e(format_vnd($order['total_amount'])) ?></strong></td>
                            <td><?= e(payment_method_label((string) $order['payment_method'])) ?></td>
                            <td><span class="badge badge-<?= e($order['status']) ?>"><?= e(order_status_label((string) $order['status'])) ?></span></td>
                            <td><?= e(date('d/m/Y H:i', strtotime((string) $order['created_at']))) ?></td>
                            <td><a href="/admin/orders/<?= e((int) $order['id']) ?>" class="btn btn-outline btn-sm">Chi tiết</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
