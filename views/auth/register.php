<?php

declare(strict_types=1);
?>
<div class="card auth-card">
    <h1 class="section-title" style="margin-bottom: 0.25rem;">Tạo tài khoản</h1>
    <p class="section-desc" style="margin-bottom: 1.5rem;">Tham gia Aura Store để lưu lịch sử mua sắm của bạn.</p>

    <form action="/register" method="post">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="reg-name" class="form-label">Họ và tên *</label>
            <input id="reg-name" type="text" name="full_name" class="form-control" required value="<?= e(old('full_name')) ?>">
            <?php if (!empty($errors['full_name'])): ?>
                <div class="form-error"><?= e($errors['full_name']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="reg-email" class="form-label">Email *</label>
            <input id="reg-email" type="email" name="email" class="form-control" required autocomplete="email" value="<?= e(old('email')) ?>">
            <?php if (!empty($errors['email'])): ?>
                <div class="form-error"><?= e($errors['email']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-row form-row--2">
            <div class="form-group">
                <label for="reg-phone" class="form-label">Số điện thoại</label>
                <input id="reg-phone" type="tel" name="phone" class="form-control" value="<?= e(old('phone')) ?>">
            </div>
            <div class="form-group">
                <label for="reg-address" class="form-label">Địa chỉ</label>
                <input id="reg-address" type="text" name="address" class="form-control" value="<?= e(old('address')) ?>">
            </div>
        </div>

        <div class="form-row form-row--2">
            <div class="form-group">
                <label for="reg-password" class="form-label">Mật khẩu *</label>
                <input id="reg-password" type="password" name="password" class="form-control" required minlength="6" autocomplete="new-password">
                <?php if (!empty($errors['password'])): ?>
                    <div class="form-error"><?= e($errors['password']) ?></div>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="reg-password-confirm" class="form-label">Xác nhận mật khẩu *</label>
                <input id="reg-password-confirm" type="password" name="password_confirmation" class="form-control" required minlength="6" autocomplete="new-password">
                <?php if (!empty($errors['password_confirmation'])): ?>
                    <div class="form-error"><?= e($errors['password_confirmation']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Đăng ký</button>
    </form>

    <p style="margin-top: 1.25rem; margin-bottom: 0; text-align: center; font-size: var(--text-sm); color: var(--text-secondary);">
        Đã có tài khoản? <a href="/login" style="color: var(--accent); font-weight: 600;">Đăng nhập</a>
    </p>
</div>
