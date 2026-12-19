<?php

declare(strict_types=1);

$categories = ['', 'Đánh giá', 'Thủ thuật', 'Tin công nghệ'];
?>
<div class="section-header" style="margin-bottom:1.5rem">
    <div>
        <span class="section-eyebrow">Aura Journal • Công nghệ &amp; Phong cách sống</span>
        <h1 class="section-title">Tin tức &amp; Đánh giá chuyên sâu</h1>
        <p class="section-desc">Trải nghiệm thực tế sản phẩm, mẹo tối ưu góc làm việc tối giản và cập nhật công nghệ mới nhất.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <?php foreach ($categories as $cat): ?>
            <?php $isActive = $activeCategory === $cat; ?>
            <a href="<?= $cat === '' ? '/blog' : '/blog?category=' . urlencode($cat) ?>"
               class="btn <?= $isActive ? 'btn-primary' : 'btn-outline' ?> btn-sm">
                <?= $cat === '' ? 'Tất cả' : e($cat) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<?php if (empty($posts)): ?>
    <section class="card" style="text-align:center;padding:3rem 1.5rem">
        <p style="color:var(--text-muted);margin-bottom:1rem">Chưa có bài viết nào trong chuyên mục này.</p>
        <a href="/blog" class="btn btn-primary btn-sm">Xem tất cả bài viết</a>
    </section>
<?php else: ?>
    <div class="blog-grid">
        <?php foreach ($posts as $post): ?>
            <article class="card blog-card">
                <a href="/blog/<?= e($post['slug']) ?>" class="blog-card-thumb">
                    <img src="<?= e($post['cover_image']) ?>" alt="<?= e($post['title']) ?>" loading="lazy">
                    <span class="badge badge-info blog-card-cat"><?= e($post['category_label']) ?></span>
                </a>
                <div class="blog-card-body">
                    <div style="font-size:var(--text-xs);color:var(--text-muted);margin-bottom:6px">
                        <?= e(date('d/m/Y', strtotime((string) $post['published_at']))) ?> • <?= e((int) $post['views_count']) ?> lượt xem
                    </div>
                    <h2 class="blog-card-title">
                        <a href="/blog/<?= e($post['slug']) ?>"><?= e($post['title']) ?></a>
                    </h2>
                    <p class="blog-card-excerpt"><?= e($post['excerpt']) ?></p>
                    <div style="margin-top:auto;display:flex;justify-content:space-between;align-items:center;padding-top:0.75rem;border-top:1px solid var(--border-subtle)">
                        <span style="font-size:var(--text-xs);font-weight:600;color:var(--text-secondary)"><?= e($post['author_name']) ?></span>
                        <a href="/blog/<?= e($post['slug']) ?>" style="font-size:var(--text-xs);font-weight:700;color:var(--accent)">Đọc tiếp →</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
