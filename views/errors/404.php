<?php

declare(strict_types=1);
?>
<div class="card" style="max-width: 520px; margin-inline: auto; text-align: center; padding: 3rem 1.5rem;">
    <h1 style="font-size: var(--text-3xl); margin-bottom: 0.5rem;">404</h1>
    <p style="color: var(--text-secondary); margin-bottom: 1.5rem;">
        <?= e($message ?? 'Trang bạn tìm kiếm không tồn tại.') ?>
    </p>
    <a href="/" class="btn btn-primary">Về trang chủ</a>
</div>
