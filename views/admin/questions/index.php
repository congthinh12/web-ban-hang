<?php

declare(strict_types=1);
?>
<div class="section-header">
    <div>
        <h1 class="section-title">Quản lý Hỏi &amp; Đáp (Q&amp;A)</h1>
        <p class="section-desc">Trả lời trực tiếp các câu hỏi thắc mắc của khách hàng trên từng trang sản phẩm.</p>
    </div>
</div>

<section class="card">
    <div class="table-wrap" style="box-shadow:none">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Khách hàng &amp; Câu hỏi</th>
                    <th>Phản hồi từ Aura Store</th>
                    <th>Hiển thị</th>
                    <th>Xóa</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($questions)): ?>
                    <tr><td colspan="5" style="text-align:center">Chưa có câu hỏi nào từ khách hàng.</td></tr>
                <?php else: ?>
                    <?php foreach ($questions as $q): ?>
                        <?php $isVisible = (int) $q['is_visible'] === 1; ?>
                        <tr>
                            <td style="min-width:160px">
                                <a href="/products/<?= e($q['product_slug']) ?>" target="_blank" style="font-weight:700">
                                    <?= e($q['product_name']) ?> ↗
                                </a>
                            </td>
                            <td style="max-width:300px">
                                <div style="font-weight:700;font-size:var(--text-sm)"><?= e($q['author_name']) ?></div>
                                <div style="font-size:var(--text-xs);color:var(--text-muted);margin-bottom:4px">
                                    <?= e(date('d/m/Y H:i', strtotime((string) $q['created_at']))) ?>
                                </div>
                                <div style="font-size:var(--text-sm)"><?= e($q['question']) ?></div>
                            </td>
                            <td style="min-width:280px">
                                <?php if (!empty($q['answer'])): ?>
                                    <span class="badge badge-success" style="margin-bottom:6px">Đã trả lời</span>
                                <?php else: ?>
                                    <span class="badge badge-warning" style="margin-bottom:6px">Chờ trả lời</span>
                                <?php endif; ?>
                                <form action="/admin/questions/<?= e((int) $q['id']) ?>/reply" method="post" style="display:grid;gap:6px">
                                    <?= csrf_field() ?>
                                    <textarea name="answer" rows="2" class="form-control" style="font-size:var(--text-xs)" placeholder="Nhập câu trả lời tư vấn..." required><?= e($q['answer'] ?? '') ?></textarea>
                                    <div>
                                        <button type="submit" class="btn btn-primary btn-sm">Gửi phản hồi</button>
                                    </div>
                                </form>
                            </td>
                            <td>
                                <form action="/admin/questions/<?= e((int) $q['id']) ?>/toggle" method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline btn-sm">
                                        <?= $isVisible ? 'Đang hiện' : 'Đang ẩn' ?>
                                    </button>
                                </form>
                            </td>
                            <td>
                                <form action="/admin/questions/<?= e((int) $q['id']) ?>/delete" method="post" data-confirm="Xóa câu hỏi này?">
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
