<?php

declare(strict_types=1);
?>
<div class="card auth-card">
    <h1 class="section-title" style="margin-bottom: 0.25rem;">Đăng nhập</h1>
    <p class="section-desc" style="margin-bottom: 1.5rem;">Đăng nhập để theo dõi đơn hàng và thanh toán nhanh hơn.</p>

    <form action="/login" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="redirect" value="<?= e($redirect ?? '/') ?>">

        <div class="form-group">
            <label for="login-email" class="form-label">Email</label>
            <input
                id="login-email"
                type="email"
                name="email"
                class="form-control"
                required
                autocomplete="email"
                value="<?= e(old('email')) ?>"
            >
            <?php if (!empty($errors['email'])): ?>
                <div class="form-error"><?= e($errors['email']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="login-password" class="form-label">Mật khẩu</label>
            <input
                id="login-password"
                type="password"
                name="password"
                class="form-control"
                required
                autocomplete="current-password"
            >
        </div>

        <button type="submit" class="btn btn-primary btn-block">Đăng nhập</button>
    </form>

    <p style="margin-top: 1.25rem; margin-bottom: 0; text-align: center; font-size: var(--text-sm); color: var(--text-secondary);">
        Chưa có tài khoản? <a href="/register" style="color: var(--accent); font-weight: 600;">Đăng ký ngay</a>
    </p>
</div>
