<?php

declare(strict_types=1);
?>
<nav aria-label="Breadcrumb" style="font-size:var(--text-xs);color:var(--text-muted);margin-bottom:1.25rem">
    <a href="/">Trang chủ</a> / <a href="/blog">Aura Journal</a> / <span><?= e($post['title']) ?></span>
</nav>

<div class="blog-detail-layout">
    <article class="card" style="padding:clamp(1.25rem,3vw,2.25rem)">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:0.85rem">
            <span class="badge badge-info"><?= e($post['category_label']) ?></span>
            <span style="font-size:var(--text-xs);color:var(--text-muted)">
                <?= e(date('d/m/Y H:i', strtotime((string) $post['published_at']))) ?> • <?= e($post['author_name']) ?> • <?= e((int) $post['views_count']) ?> lượt xem
            </span>
        </div>

        <h1 style="font-size:clamp(1.5rem,3vw,2.25rem);line-height:1.25;margin-bottom:1rem"><?= e($post['title']) ?></h1>
        <p style="font-size:var(--text-base);color:var(--text-secondary);font-weight:500;margin-bottom:1.5rem"><?= e($post['excerpt']) ?></p>

        <img src="<?= e($post['cover_image']) ?>" alt="<?= e($post['title']) ?>"
             style="width:100%;max-height:440px;object-fit:cover;border-radius:var(--radius-md);margin-bottom:1.75rem">

        <div style="font-size:var(--text-base);line-height:1.85;color:var(--text-primary);white-space:pre-line">
            <?= e($post['content']) ?>
        </div>
    </article>

    <aside style="display:grid;gap:1.25rem;align-content:start">
        <?php if (!empty($post['rp_id'])): ?>
            <?php $rpPrice = $post['rp_discount_price'] !== null ? (float) $post['rp_discount_price'] : (float) $post['rp_price']; ?>
            <div class="card">
                <div class="section-eyebrow" style="margin-bottom:0.5rem">Sản phẩm nhắc đến trong bài</div>
                <a href="/products/<?= e($post['rp_slug']) ?>" style="display:block;margin-bottom:0.75rem">
                    <img src="<?= e($post['rp_image_url'] ?: '/assets/images/products/placeholder.svg') ?>"
                         alt="<?= e($post['rp_name']) ?>"
                         style="width:100%;aspect-ratio:1/1;object-fit:cover;border-radius:var(--radius-md)">
                </a>
                <a href="/products/<?= e($post['rp_slug']) ?>" style="font-weight:700;font-size:var(--text-base);display:block;margin-bottom:4px">
                    <?= e($post['rp_name']) ?>
                </a>
                <div style="font-weight:800;color:var(--accent);font-size:var(--text-lg);margin-bottom:1rem">
                    <?= e(format_vnd($rpPrice)) ?>
                </div>
                <div style="display:grid;gap:8px">
                    <button type="button" class="btn btn-accent btn-sm btn-block" data-add-cart="<?= e((int) $post['rp_id']) ?>">
                        + Thêm vào giỏ hàng
                    </button>
                    <a href="/products/<?= e($post['rp_slug']) ?>" class="btn btn-outline btn-sm btn-block">Xem chi tiết</a>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($recentPosts)): ?>
            <div class="card">
                <h2 style="font-size:var(--text-base);margin-bottom:1rem">Bài viết mới khác</h2>
                <div style="display:grid;gap:0.85rem">
                    <?php foreach ($recentPosts as $rp): ?>
                        <a href="/blog/<?= e($rp['slug']) ?>" style="display:flex;gap:10px;align-items:center">
                            <img src="<?= e($rp['cover_image']) ?>" alt="<?= e($rp['title']) ?>"
                                 style="width:56px;height:56px;border-radius:var(--radius-sm);object-fit:cover;flex-shrink:0">
                            <div style="min-width:0">
                                <div style="font-size:var(--text-xs);font-weight:700;line-height:1.35;color:var(--text-primary)"><?= e($rp['title']) ?></div>
                                <div style="font-size:0.7rem;color:var(--text-muted);margin-top:2px"><?= e(date('d/m/Y', strtotime((string) $rp['published_at']))) ?></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </aside>
</div>
