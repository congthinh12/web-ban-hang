<?php

declare(strict_types=1);

$coupon = $cart['coupon'] ?? ['code' => null, 'discount_amount' => 0.0];
$discount = (float) ($coupon['discount_amount'] ?? 0.0);
$estimatedTotal = max(0.0, (float) ($cart['subtotal'] ?? 0.0) - $discount);
?>
<div class="section-header">
    <div>
        <span class="section-eyebrow">Đơn hàng của bạn</span>
        <h1 class="section-title">Giỏ hàng</h1>
        <p class="section-desc">Điều chỉnh số lượng, áp dụng mã giảm giá và tiến hành thanh toán.</p>
    </div>
</div>

<div id="cart-page-container">
    <?php if (empty($cart['items'])): ?>
        <div class="card" style="text-align:center;padding:3.5rem 1.5rem">
            <h2 style="margin-bottom:0.5rem">Giỏ hàng của bạn đang trống</h2>
            <p style="color:var(--text-secondary);margin-bottom:1.5rem">
                Hãy khám phá các sản phẩm công nghệ mới nhất tại Aura Store.
            </p>
            <a href="/products" class="btn btn-accent">Tiếp tục mua sắm</a>
        </div>
    <?php else: ?>
        <div class="checkout-layout">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Sản phẩm</th>
                            <th>Đơn giá</th>
                            <th>Số lượng</th>
                            <th>Thành tiền</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart['items'] as $item): ?>
                            <tr data-cart-row="<?= e((int) $item['product_id']) ?>">
                                <td>
                                    <div style="display:flex;align-items:center;gap:0.75rem">
                                        <img src="<?= e($item['image_url']) ?>" alt="<?= e($item['name']) ?>" width="64" height="48"
                                             style="border-radius:var(--radius-sm);object-fit:cover;background:var(--bg-surface-subtle)">
                                        <div>
                                            <a href="/products/<?= e($item['slug']) ?>" style="font-weight:700"><?= e($item['name']) ?></a>
                                            <div style="font-size:var(--text-xs);color:var(--text-muted)">Còn <?= e((int) $item['stock_quantity']) ?> sản phẩm</div>
                                        </div>
                                    </div>
                                </td>
                                <td><?= e(format_vnd($item['unit_price'])) ?></td>
                                <td>
                                    <div class="qty-control">
                                        <button type="button" class="qty-btn" data-qty-dec="<?= e((int) $item['product_id']) ?>" aria-label="Giảm số lượng">−</button>
                                        <input type="number" class="qty-input" value="<?= e((int) $item['quantity']) ?>" min="1"
                                               max="<?= e((int) $item['stock_quantity']) ?>" data-qty-input="<?= e((int) $item['product_id']) ?>" aria-label="Số lượng">
                                        <button type="button" class="qty-btn" data-qty-inc="<?= e((int) $item['product_id']) ?>" aria-label="Tăng số lượng">+</button>
                                    </div>
                                </td>
                                <td><strong><?= e(format_vnd($item['line_total'])) ?></strong></td>
                                <td>
                                    <button type="button" class="btn btn-outline btn-sm" data-remove-item="<?= e((int) $item['product_id']) ?>">Xóa</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <aside class="card sticky-summary" data-coupon-box>
                <h2 style="font-size:var(--text-lg);margin-bottom:1rem">Tóm tắt đơn hàng</h2>

                <div class="form-group">
                    <label for="cart-coupon-input" class="form-label">Mã giảm giá (Voucher)</label>
                    <div class="coupon-row">
                        <input id="cart-coupon-input" type="text" class="form-control" data-coupon-input
                               placeholder="Nhập mã (VD: AURA10)" value="<?= e($coupon['code'] ?? '') ?>">
                        <button type="button" class="btn btn-primary btn-sm" data-apply-coupon>Áp dụng</button>
                    </div>
                    <?php if (!empty($activeCoupons)): ?>
                        <div class="coupon-chips">
                            <?php foreach ($activeCoupons as $c): ?>
                                <button type="button" class="coupon-chip" data-coupon-chip="<?= e($c['code']) ?>" title="<?= e($c['description']) ?>">
                                    <?= e($c['code']) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="summary-row">
                    <span>Tạm tính (<?= e((int) $cart['total_quantity']) ?> sản phẩm)</span>
                    <strong><?= e(format_vnd($cart['subtotal'])) ?></strong>
                </div>

                <?php if ($discount > 0): ?>
                    <div class="summary-row" style="color:var(--success)">
                        <span>
                            Giảm giá (<?= e($coupon['code']) ?>)
                            <button type="button" class="btn btn-ghost btn-sm" style="min-height:24px;padding:0 6px" data-remove-coupon>Gỡ</button>
                        </span>
                        <strong>-<?= e(format_vnd($discount)) ?></strong>
                    </div>
                <?php endif; ?>

                <div class="summary-row summary-total">
                    <span>Tạm tính thanh toán</span>
                    <span><?= e(format_vnd($estimatedTotal)) ?></span>
                </div>

                <div style="margin-top:1.25rem;display:grid;gap:0.65rem">
                    <a href="/checkout" class="btn btn-accent btn-block">Tiến hành thanh toán</a>
                    <a href="/products" class="btn btn-outline btn-block">Tiếp tục mua sắm</a>
                </div>
            </aside>
        </div>
    <?php endif; ?>
</div>
