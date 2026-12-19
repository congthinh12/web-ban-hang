<?php

declare(strict_types=1);

$totalUsers = count($customers);
$activeUsers = count(array_filter($customers, static fn(array $c): bool => (int) ($c['is_active'] ?? 1) === 1));
$totalPoints = array_sum(array_map(static fn(array $c): int => (int) ($c['loyalty_points'] ?? 0), $customers));
?>
<div class="section-header">
    <div>
        <h1 class="section-title">Quản lý khách hàng</h1>
        <p class="section-desc">Theo dõi lịch sử chi tiêu, điểm thưởng Aura Points, phân quyền và trạng thái tài khoản thành viên.</p>
    </div>
    <form action="/admin/customers" method="get" style="display:flex;gap:8px">
        <input type="search" name="q" class="form-control" placeholder="Tìm tên, email, SĐT..." value="<?= e($search) ?>" style="min-width:240px">
        <button type="submit" class="btn btn-primary btn-sm">Tìm</button>
    </form>
</div>

<div class="kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr));margin-bottom:1.5rem">
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Tổng tài khoản</div>
            <div class="kpi-value"><?= e($totalUsers) ?></div>
        </div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Đang hoạt động</div>
            <div class="kpi-value" style="color:var(--success)"><?= e($activeUsers) ?></div>
        </div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Tổng Aura Points lưu hành</div>
            <div class="kpi-value" style="color:var(--accent)"><?= e(number_format($totalPoints)) ?></div>
        </div>
    </div>
</div>

<section class="card">
    <div class="table-wrap" style="box-shadow:none">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Khách hàng</th>
                    <th>Vai trò</th>
                    <th>Đơn hàng &amp; Chi tiêu</th>
                    <th>Điểm thưởng</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customers)): ?>
                    <tr><td colspan="7" style="text-align:center">Không tìm thấy tài khoản nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($customers as $c): ?>
                        <?php $isActive = (int) ($c['is_active'] ?? 1) === 1; ?>
                        <tr>
                            <td>#<?= e((int) $c['id']) ?></td>
                            <td>
                                <div style="font-weight:700"><?= e($c['full_name']) ?></div>
                                <div style="font-size:var(--text-xs);color:var(--text-muted)"><?= e($c['email']) ?></div>
                                <?php if (!empty($c['phone'])): ?>
                                    <div style="font-size:var(--text-xs);color:var(--text-secondary)"><?= e($c['phone']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form action="/admin/customers/<?= e((int) $c['id']) ?>/role" method="post" style="display:flex;gap:6px;align-items:center">
                                    <?= csrf_field() ?>
                                    <select name="role" class="form-control" style="padding:4px 8px;font-size:var(--text-xs);width:auto">
                                        <option value="customer" <?= $c['role'] === 'customer' ? 'selected' : '' ?>>Khách hàng</option>
                                        <option value="admin" <?= $c['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                    </select>
                                    <button type="submit" class="btn btn-outline btn-sm">Lưu</button>
                                </form>
                            </td>
                            <td>
                                <div style="font-weight:700"><?= e(format_vnd((float) $c['total_spent'])) ?></div>
                                <div style="font-size:var(--text-xs);color:var(--text-muted)"><?= e((int) $c['order_count']) ?> đơn hàng</div>
                            </td>
                            <td>
                                <div style="font-weight:700;color:var(--accent);margin-bottom:4px"><?= e(number_format((int) $c['loyalty_points'])) ?> điểm</div>
                                <form action="/admin/customers/<?= e((int) $c['id']) ?>/points" method="post" style="display:flex;gap:4px;align-items:center">
                                    <?= csrf_field() ?>
                                    <input type="number" name="points_delta" class="form-control" placeholder="+/- điểm" style="width:86px;padding:4px 6px;font-size:var(--text-xs)" required>
                                    <button type="submit" class="btn btn-outline btn-sm">Cập nhật</button>
                                </form>
                            </td>
                            <td>
                                <span class="badge <?= $isActive ? 'badge-success' : 'badge-danger' ?>">
                                    <?= $isActive ? 'Hoạt động' : 'Đã khóa' ?>
                                </span>
                            </td>
                            <td>
                                <form action="/admin/customers/<?= e((int) $c['id']) ?>/toggle-active" method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn <?= $isActive ? 'btn-danger' : 'btn-primary' ?> btn-sm">
                                        <?= $isActive ? 'Khóa TK' : 'Mở khóa' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
