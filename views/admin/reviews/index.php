<?php

declare(strict_types=1);
?>
<div class="section-header">
    <div>
        <h1 class="section-title">Quản trị đánh giá sản phẩm</h1>
        <p class="section-desc">Kiểm duyệt nội dung và gửi phản hồi chính thức từ Aura Store tới khách hàng.</p>
    </div>
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Sản phẩm</th>
                <th>Khách hàng &amp; Đánh giá</th>
                <th>Trạng thái</th>
                <th>Phản hồi của Aura Store</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($reviews)): ?>
                <tr><td colspan="5" style="text-align:center">Chưa có đánh giá nào.</td></tr>
            <?php else: ?>
                <?php foreach ($reviews as $rev): ?>
                    <tr>
                        <td>
                            <a href="/products/<?= e($rev['product_slug']) ?>" style="font-weight:700"><?= e($rev['product_name']) ?></a>
                            <div style="font-size:var(--text-xs);color:var(--text-muted)"><?= e(date('d/m/Y H:i', strtotime((string) $rev['created_at']))) ?></div>
                        </td>
                        <td style="max-width:300px">
                            <div style="font-weight:700"><?= e($rev['author_name']) ?> • <?= render_stars((float) $rev['rating']) ?></div>
                            <p style="font-size:var(--text-xs);color:var(--text-secondary);margin:4px 0 0"><?= e($rev['comment']) ?></p>
                        </td>
                        <td>
                            <span class="badge <?= (int) ($rev['is_approved'] ?? 1) === 1 ? 'badge-active' : 'badge-inactive' ?>">
                                <?= (int) ($rev['is_approved'] ?? 1) === 1 ? 'Hiển thị' : 'Đang ẩn' ?>
                            </span>
                        </td>
                        <td style="min-width:260px">
                            <form action="/admin/reviews/<?= e((int) $rev['id']) ?>/reply" method="post" style="display:flex;gap:6px">
                                <?= csrf_field() ?>
                                <input type="text" name="admin_reply" class="form-control" style="min-height:36px;font-size:var(--text-xs)"
                                       placeholder="Nhập phản hồi chính thức..." value="<?= e($rev['admin_reply'] ?? '') ?>" required>
                                <button type="submit" class="btn btn-accent btn-sm">Gửi</button>
                            </form>
                        </td>
                        <td>
                            <div style="display:flex;gap:6px">
                                <form action="/admin/reviews/<?= e((int) $rev['id']) ?>/toggle" method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline btn-sm"><?= (int) ($rev['is_approved'] ?? 1) === 1 ? 'Ẩn' : 'Duyệt' ?></button>
                                </form>
                                <form action="/admin/reviews/<?= e((int) $rev['id']) ?>/delete" method="post"
                                      data-confirm="Xóa vĩnh viễn đánh giá này?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
