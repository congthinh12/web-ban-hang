<?php

declare(strict_types=1);
?>
<div class="section-header">
    <div>
        <h1 class="section-title">Quản lý mã giảm giá (Voucher)</h1>
        <p class="section-desc">Tạo chiến dịch ưu đãi, bật/tắt nhanh và theo dõi lượt sử dụng thực tế.</p>
    </div>
</div>

<div class="checkout-layout">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Mã Code</th>
                    <th>Mức giảm</th>
                    <th>Đơn tối thiểu</th>
                    <th>Lượt dùng</th>
                    <th>Hạn dùng</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($coupons as $c): ?>
                    <tr>
                        <td>
                            <strong style="color:var(--accent)"><?= e($c['code']) ?></strong>
                            <div style="font-size:var(--text-xs);color:var(--text-muted)"><?= e($c['description'] ?? '') ?></div>
                        </td>
                        <td>
                            <strong>
                                <?= $c['type'] === 'percent' ? e((float) $c['value']) . '%' : e(format_vnd($c['value'])) ?>
                            </strong>
                            <?php if ($c['max_discount_amount'] !== null): ?>
                                <div style="font-size:var(--text-xs);color:var(--text-muted)">Tối đa <?= e(format_vnd($c['max_discount_amount'])) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= e(format_vnd($c['min_order_amount'])) ?></td>
                        <td><?= e((int) $c['used_count']) ?> / <?= $c['usage_limit'] !== null ? e((int) $c['usage_limit']) : '∞' ?></td>
                        <td style="font-size:var(--text-xs)">
                            <?= $c['expires_at'] !== null ? e(date('d/m/Y', strtotime((string) $c['expires_at']))) : 'Không giới hạn' ?>
                        </td>
                        <td>
                            <span class="badge <?= (int) $c['is_active'] === 1 ? 'badge-active' : 'badge-inactive' ?>">
                                <?= (int) $c['is_active'] === 1 ? 'Đang chạy' : 'Tạm tắt' ?>
                            </span>
                        </td>
                        <td>
                            <div style="display:flex;gap:6px">
                                <form action="/admin/coupons/<?= e((int) $c['id']) ?>/toggle" method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline btn-sm"><?= (int) $c['is_active'] === 1 ? 'Tắt' : 'Bật' ?></button>
                                </form>
                                <form action="/admin/coupons/<?= e((int) $c['id']) ?>/delete" method="post"
                                      data-confirm="Xóa vĩnh viễn mã giảm giá <?= e($c['code']) ?>?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <aside class="card sticky-summary">
        <h2 style="font-size:var(--text-lg);margin-bottom:1rem">+ Tạo mã giảm giá mới</h2>
        <form action="/admin/coupons" method="post">
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label" for="cp-code">Mã Voucher *</label>
                <input id="cp-code" type="text" name="code" class="form-control" required placeholder="VD: SUMMER15" style="text-transform:uppercase">
            </div>
            <div class="form-group">
                <label class="form-label" for="cp-desc">Mô tả hiển thị</label>
                <input id="cp-desc" type="text" name="description" class="form-control" placeholder="Giảm 15% mừng lễ...">
            </div>
            <div class="form-row form-row--2">
                <div class="form-group">
                    <label class="form-label" for="cp-type">Loại giảm</label>
                    <select id="cp-type" name="type" class="form-control">
                        <option value="percent">Theo phần trăm (%)</option>
                        <option value="fixed">Trừ thẳng (VNĐ)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="cp-val">Giá trị *</label>
                    <input id="cp-val" type="number" name="value" class="form-control" min="1" required placeholder="15 hoặc 100000">
                </div>
            </div>
            <div class="form-row form-row--2">
                <div class="form-group">
                    <label class="form-label" for="cp-min">Đơn tối thiểu</label>
                    <input id="cp-min" type="number" name="min_order_amount" class="form-control" min="0" value="0">
                </div>
                <div class="form-group">
                    <label class="form-label" for="cp-max">Giảm tối đa</label>
                    <input id="cp-max" type="number" name="max_discount_amount" class="form-control" min="0" placeholder="Bỏ trống = ∞">
                </div>
            </div>
            <div class="form-row form-row--2">
                <div class="form-group">
                    <label class="form-label" for="cp-limit">Giới hạn lượt</label>
                    <input id="cp-limit" type="number" name="usage_limit" class="form-control" min="1" placeholder="100">
                </div>
                <div class="form-group">
                    <label class="form-label" for="cp-exp">Ngày hết hạn</label>
                    <input id="cp-exp" type="date" name="expires_at" class="form-control">
                </div>
            </div>
            <button type="submit" class="btn btn-accent btn-block">Tạo mã giảm giá</button>
        </form>
    </aside>
</div>
