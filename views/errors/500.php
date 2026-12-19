<?php

declare(strict_types=1);
?>
<div class="card" style="max-width: 520px; margin-inline: auto; text-align: center; padding: 3rem 1.5rem;">
    <h1 style="font-size: var(--text-3xl); margin-bottom: 0.5rem;">500</h1>
    <p style="color: var(--text-secondary); margin-bottom: 1.5rem;">
        <?= e($message ?? 'Đã xảy ra lỗi hệ thống. Vui lòng thử lại sau.') ?>
    </p>
    <a href="/" class="btn btn-primary">Về trang chủ</a>
</div>
