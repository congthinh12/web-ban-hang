<?php

declare(strict_types=1);
?>
<div class="section-header">
    <div>
        <h1 class="section-title">Quản lý Blog / Tin tức công nghệ</h1>
        <p class="section-desc">Xuất bản bài đánh giá sản phẩm, hướng dẫn sử dụng và gắn sản phẩm liên quan để tăng tỷ lệ chuyển đổi.</p>
    </div>
    <a href="/blog" class="btn btn-outline btn-sm" target="_blank">Xem Aura Journal ↗</a>
</div>

<section class="card" style="margin-bottom:1.5rem">
    <h2 style="font-size:var(--text-base);margin-bottom:1rem">+ Viết bài mới</h2>
    <form action="/admin/blog" method="post" style="display:grid;gap:0.85rem">
        <?= csrf_field() ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:0.85rem">
            <input type="text" name="title" class="form-control" placeholder="Tiêu đề bài viết *" required>
            <select name="category_label" class="form-control">
                <option value="Đánh giá">Đánh giá</option>
                <option value="Thủ thuật">Thủ thuật</option>
                <option value="Tin công nghệ">Tin công nghệ</option>
            </select>
            <input type="text" name="author_name" class="form-control" placeholder="Tác giả" value="Ban biên tập Aura">
            <input type="text" name="cover_image" class="form-control" placeholder="URL ảnh bìa" value="/assets/images/products/bento-workspace.jpg">
            <select name="related_product_id" class="form-control">
                <option value="">-- Gắn sản phẩm liên quan (tuỳ chọn) --</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= e((int) $p['id']) ?>"><?= e($p['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <input type="text" name="excerpt" class="form-control" placeholder="Đoạn tóm tắt ngắn hiển thị ở danh sách bài viết *" required>
        <textarea name="content" rows="5" class="form-control" placeholder="Nội dung chi tiết bài viết *" required></textarea>
        <div>
            <button type="submit" class="btn btn-accent">Xuất bản bài viết</button>
        </div>
    </form>
</section>

<section class="card">
    <div class="table-wrap" style="box-shadow:none">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Bài viết</th>
                    <th>Chuyên mục</th>
                    <th>Lượt xem</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($posts)): ?>
                    <tr><td colspan="5" style="text-align:center">Chưa có bài viết nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($posts as $p): ?>
                        <?php $pub = (int) $p['is_published'] === 1; ?>
                        <tr>
                            <td>
                                <a href="/blog/<?= e($p['slug']) ?>" target="_blank" style="font-weight:700"><?= e($p['title']) ?> ↗</a>
                                <div style="font-size:var(--text-xs);color:var(--text-muted)">
                                    <?= e($p['author_name']) ?> • <?= e(date('d/m/Y', strtotime((string) $p['published_at']))) ?>
                                </div>
                            </td>
                            <td><span class="badge badge-info"><?= e($p['category_label']) ?></span></td>
                            <td><?= e((int) $p['views_count']) ?></td>
                            <td>
                                <span class="badge <?= $pub ? 'badge-success' : 'badge-warning' ?>">
                                    <?= $pub ? 'Đã xuất bản' : 'Bản nháp' ?>
                                </span>
                            </td>
                            <td style="display:flex;gap:6px">
                                <form action="/admin/blog/<?= e((int) $p['id']) ?>/toggle" method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline btn-sm"><?= $pub ? 'Ẩn' : 'Đăng' ?></button>
                                </form>
                                <form action="/admin/blog/<?= e((int) $p['id']) ?>/delete" method="post" data-confirm="Xóa bài viết này?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
