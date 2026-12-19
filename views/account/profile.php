<?php

declare(strict_types=1);
?>
<div class="section-header">
    <div>
        <span class="section-eyebrow">Trung tâm tài khoản</span>
        <h1 class="section-title">Hồ sơ &amp; Sổ địa chỉ</h1>
        <p class="section-desc">Quản lý thông tin cá nhân, bảo mật mật khẩu, điểm thưởng và địa chỉ giao hàng.</p>
    </div>
    <a href="/account/orders" class="btn btn-outline btn-sm">Lịch sử đơn hàng →</a>
</div>

<div class="card section-block" style="background:linear-gradient(135deg, rgba(37,99,235,0.12), rgba(5,150,105,0.1));border-color:var(--accent-border)">
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px">
        <div>
            <div style="font-size:var(--text-xs);font-weight:700;text-transform:uppercase;color:var(--accent)">Aura Loyalty Member</div>
            <h2 style="font-size:var(--text-2xl);margin-bottom:4px"><?= e((int) ($profileUser['loyalty_points'] ?? 0)) ?> điểm tích lũy</h2>
            <p style="font-size:var(--text-xs);color:var(--text-secondary);margin-bottom:0">
                1 điểm = 1.000₫ giảm trực tiếp khi thanh toán (tối đa 20% giá trị đơn hàng). Nhận thêm 1 điểm cho mỗi 100.000₫ đơn hàng hoàn thành.
            </p>
        </div>
        <a href="/products" class="btn btn-accent btn-sm">Mua sắm dùng điểm</a>
    </div>
</div>

<div class="form-row form-row--2 section-block">
    <form action="/account/profile" method="post" class="card">
        <?= csrf_field() ?>
        <h2 style="font-size:var(--text-lg);margin-bottom:1rem">Thông tin cá nhân</h2>
        <div class="form-group">
            <label for="prof-name" class="form-label">Họ và tên *</label>
            <input id="prof-name" type="text" name="full_name" class="form-control" required value="<?= e($profileUser['full_name']) ?>">
        </div>
        <div class="form-group">
            <label for="prof-email" class="form-label">Email</label>
            <input id="prof-email" type="email" class="form-control" disabled value="<?= e($profileUser['email']) ?>">
        </div>
        <div class="form-group">
            <label for="prof-phone" class="form-label">Số điện thoại</label>
            <input id="prof-phone" type="tel" name="phone" class="form-control" value="<?= e($profileUser['phone'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label for="prof-address" class="form-label">Địa chỉ mặc định</label>
            <input id="prof-address" type="text" name="address" class="form-control" value="<?= e($profileUser['address'] ?? '') ?>">
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Lưu thông tin</button>
    </form>

    <form action="/account/password" method="post" class="card">
        <?= csrf_field() ?>
        <h2 style="font-size:var(--text-lg);margin-bottom:1rem">Đổi mật khẩu</h2>
        <div class="form-group">
            <label for="pw-cur" class="form-label">Mật khẩu hiện tại *</label>
            <input id="pw-cur" type="password" name="current_password" class="form-control" required>
        </div>
        <div class="form-group">
            <label for="pw-new" class="form-label">Mật khẩu mới *</label>
            <input id="pw-new" type="password" name="new_password" class="form-control" required minlength="6">
        </div>
        <div class="form-group">
            <label for="pw-conf" class="form-label">Xác nhận mật khẩu mới *</label>
            <input id="pw-conf" type="password" name="new_password_confirmation" class="form-control" required minlength="6">
        </div>
        <button type="submit" class="btn btn-outline btn-sm">Cập nhật mật khẩu</button>
    </form>
</div>

<section class="card">
    <h2 style="font-size:var(--text-lg);margin-bottom:1rem">Sổ địa chỉ giao hàng</h2>

    <?php if (!empty($addresses)): ?>
        <div class="address-pill-grid" style="margin-bottom:1.5rem">
            <?php foreach ($addresses as $addr): ?>
                <div class="address-pill-card <?= (int) $addr['is_default'] === 1 ? 'is-selected' : '' ?>">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px">
                        <strong style="color:var(--accent);font-size:var(--text-xs)"><?= e($addr['label']) ?></strong>
                        <?php if ((int) $addr['is_default'] === 1): ?>
                            <span class="badge badge-completed">Mặc định</span>
                        <?php endif; ?>
                    </div>
                    <div style="font-weight:700;font-size:var(--text-sm)"><?= e($addr['recipient_name']) ?> — <?= e($addr['phone']) ?></div>
                    <div style="font-size:var(--text-xs);color:var(--text-secondary);margin:4px 0 10px">
                        <?= e($addr['address']) ?> (<?= e(shipping_region_label((string) $addr['region'])) ?>)
                    </div>
                    <div style="display:flex;gap:8px">
                        <?php if ((int) $addr['is_default'] !== 1): ?>
                            <form action="/account/addresses/<?= e((int) $addr['id']) ?>/default" method="post">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline btn-sm">Đặt mặc định</button>
                            </form>
                        <?php endif; ?>
                        <form action="/account/addresses/<?= e((int) $addr['id']) ?>/delete" method="post" data-confirm="Bạn muốn xóa địa chỉ này khỏi sổ địa chỉ?">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form action="/account/addresses" method="post" style="padding-top:1.25rem;border-top:1px solid var(--border-subtle)">
        <?= csrf_field() ?>
        <h3 style="font-size:var(--text-base);margin-bottom:0.75rem">+ Thêm địa chỉ mới</h3>
        <div class="form-row form-row--2">
            <div class="form-group">
                <label class="form-label" for="addr-label">Nhãn (Nhà riêng / Công ty)</label>
                <input id="addr-label" type="text" name="label" class="form-control" value="Nhà riêng" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="addr-region">Khu vực giao hàng</label>
                <select id="addr-region" name="region" class="form-control">
                    <?php foreach ($regions as $code => $r): ?>
                        <option value="<?= e($code) ?>"><?= e($r['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row form-row--2">
            <div class="form-group">
                <label class="form-label" for="addr-name">Tên người nhận *</label>
                <input id="addr-name" type="text" name="recipient_name" class="form-control" required value="<?= e($profileUser['full_name']) ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="addr-phone">Số điện thoại *</label>
                <input id="addr-phone" type="tel" name="phone" class="form-control" required value="<?= e($profileUser['phone'] ?? '') ?>">
            </div>
        </div>
        <div class="form-group">
            <label class="form-label" for="addr-detail">Địa chỉ chi tiết *</label>
            <input id="addr-detail" type="text" name="address" class="form-control" required placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/TP">
        </div>
        <label class="filter-check" style="margin-bottom:1rem">
            <input type="checkbox" name="is_default" value="1">
            <span>Đặt làm địa chỉ giao hàng mặc định</span>
        </label>
        <button type="submit" class="btn btn-accent btn-sm">Lưu địa chỉ</button>
    </form>
</section>
