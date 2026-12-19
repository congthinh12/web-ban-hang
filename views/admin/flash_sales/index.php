<?php

declare(strict_types=1);
?>
<div class="section-header">
    <div>
        <h1 class="section-title">Quản lý Flash Sale theo khung giờ</h1>
        <p class="section-desc">Tạo chiến dịch ưu đãi giờ vàng với đồng hồ đếm ngược thực tế và giới hạn số lượng từng sản phẩm.</p>
    </div>
</div>

<section class="card" style="margin-bottom:1.5rem">
    <h2 style="font-size:var(--text-base);margin-bottom:1rem">+ Tạo chiến dịch Flash Sale mới</h2>
    <form action="/admin/flash-sales" method="post" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:0.85rem;align-items:end">
        <?= csrf_field() ?>
        <div class="form-group" style="margin-bottom:0">
            <label class="form-label">Tên chiến dịch *</label>
            <input type="text" name="name" class="form-control" placeholder="VD: Flash Sale Cuối Tuần" required>
        </div>
        <div class="form-group" style="margin-bottom:0">
            <label class="form-label">Bắt đầu *</label>
            <input type="datetime-local" name="starts_at" class="form-control" value="<?= e(date('Y-m-d\TH:i')) ?>" required>
        </div>
        <div class="form-group" style="margin-bottom:0">
            <label class="form-label">Kết thúc *</label>
            <input type="datetime-local" name="ends_at" class="form-control" value="<?= e(date('Y-m-d\TH:i', strtotime('+24 hours'))) ?>" required>
        </div>
        <button type="submit" class="btn btn-accent">Tạo chiến dịch</button>
    </form>
</section>

<?php if (empty($campaigns)): ?>
    <section class="card"><p style="text-align:center;color:var(--text-muted);margin-bottom:0">Chưa có chiến dịch Flash Sale nào.</p></section>
<?php else: ?>
    <div style="display:grid;gap:1.5rem">
        <?php foreach ($campaigns as $c): ?>
            <?php
            $nowTs = time();
            $startTs = strtotime((string) $c['starts_at']);
            $endTs = strtotime((string) $c['ends_at']);
            $isRunning = (int) $c['is_active'] === 1 && $startTs <= $nowTs && $endTs > $nowTs;
            ?>
            <section class="card">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:1rem">
                    <div>
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                            <h2 style="font-size:var(--text-lg);margin-bottom:0"><?= e($c['name']) ?></h2>
                            <span class="badge <?= $isRunning ? 'badge-success' : ((int) $c['is_active'] === 1 ? 'badge-warning' : 'badge-danger') ?>">
                                <?= $isRunning ? 'Đang diễn ra' : ((int) $c['is_active'] === 1 ? 'Chờ / Đã kết thúc' : 'Đã tắt') ?>
                            </span>
                        </div>
                        <div style="font-size:var(--text-xs);color:var(--text-muted);margin-top:4px">
                            Khung giờ: <strong><?= e(date('d/m/Y H:i', $startTs)) ?></strong> → <strong><?= e(date('d/m/Y H:i', $endTs)) ?></strong>
                        </div>
                    </div>
                    <div style="display:flex;gap:8px">
                        <form action="/admin/flash-sales/<?= e((int) $c['id']) ?>/toggle" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline btn-sm"><?= (int) $c['is_active'] === 1 ? 'Tạm tắt' : 'Kích hoạt' ?></button>
                        </form>
                        <form action="/admin/flash-sales/<?= e((int) $c['id']) ?>/delete" method="post" data-confirm="Xóa chiến dịch Flash Sale này?">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                        </form>
                    </div>
                </div>

                <!-- Add Product to Flash Sale -->
                <form action="/admin/flash-sales/<?= e((int) $c['id']) ?>/items" method="post"
                      style="display:grid;grid-template-columns:2fr 1fr 1fr auto;gap:8px;margin-bottom:1rem;padding:0.85rem;background:var(--bg-subtle);border-radius:var(--radius-sm)">
                    <?= csrf_field() ?>
                    <select name="product_id" class="form-control" required>
                        <option value="">-- Chọn sản phẩm thêm vào Flash Sale --</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= e((int) $p['id']) ?>"><?= e($p['name']) ?> (Gốc: <?= e(format_vnd((float) $p['price'])) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <input type="number" name="sale_price" class="form-control" placeholder="Giá Flash Sale (₫)" min="10000" step="10000" required>
                    <input type="number" name="stock_limit" class="form-control" placeholder="Suất giới hạn" value="20" min="1" required>
                    <button type="submit" class="btn btn-primary btn-sm">+ Thêm SP</button>
                </form>

                <div class="table-wrap" style="box-shadow:none">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Sản phẩm</th>
                                <th>Giá gốc</th>
                                <th>Giá Flash Sale</th>
                                <th>Đã bán / Giới hạn</th>
                                <th>Gỡ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($c['items'])): ?>
                                <tr><td colspan="5" style="text-align:center">Chưa có sản phẩm trong chiến dịch này.</td></tr>
                            <?php else: ?>
                                <?php foreach ($c['items'] as $item): ?>
                                    <tr>
                                        <td><strong><?= e($item['product_name']) ?></strong></td>
                                        <td><?= e(format_vnd((float) $item['original_price'])) ?></td>
                                        <td style="color:var(--danger);font-weight:700"><?= e(format_vnd((float) $item['sale_price'])) ?></td>
                                        <td><?= e((int) $item['sold_count']) ?> / <?= e((int) $item['stock_limit']) ?></td>
                                        <td>
                                            <form action="/admin/flash-sales/items/<?= e((int) $item['id']) ?>/delete" method="post">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline btn-sm">Gỡ</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
