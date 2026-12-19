<?php

declare(strict_types=1);

$defaultAddr = !empty($savedAddresses) ? $savedAddresses[0] : null;
$defaultName = old('customer_name', (string) ($defaultAddr['recipient_name'] ?? ($user['full_name'] ?? '')));
$defaultPhone = old('customer_phone', (string) ($defaultAddr['phone'] ?? ($user['phone'] ?? '')));
$defaultAddress = old('shipping_address', (string) ($defaultAddr['address'] ?? ($user['address'] ?? '')));
$defaultPayment = old('payment_method', 'cod');
$discountAmount = (float) ($appliedCoupon['discount_amount'] ?? 0.0);
?>
<div class="checkout-steps" aria-label="Các bước thanh toán">
    <div class="checkout-step is-done">
        <span class="checkout-step-num"><span>✓</span></span>
        <span>1. Giỏ hàng</span>
    </div>
    <div class="checkout-step is-active">
        <span class="checkout-step-num"><span>2</span></span>
        <span>2. Giao hàng &amp; Thanh toán</span>
    </div>
    <div class="checkout-step">
        <span class="checkout-step-num"><span>3</span></span>
        <span>3. Hoàn tất đơn</span>
    </div>
</div>

<div class="checkout-layout">
    <form action="/checkout" method="post" class="card">
        <?= csrf_field() ?>
        <input type="hidden" id="checkout-coupon-hidden" name="coupon_code" value="<?= e($appliedCoupon['code'] ?? '') ?>">

        <h1 style="font-size:var(--text-xl);margin-bottom:1.25rem">1. Thông tin người nhận</h1>

        <?php if (!empty($savedAddresses)): ?>
            <div style="font-size:var(--text-xs);font-weight:700;color:var(--text-muted);margin-bottom:8px;text-transform:uppercase">
                Chọn nhanh từ Sổ địa chỉ đã lưu
            </div>
            <div class="address-pill-grid">
                <?php foreach ($savedAddresses as $idx => $addr): ?>
                    <button
                        type="button"
                        class="address-pill-card <?= $idx === 0 ? 'is-selected' : '' ?>"
                        data-pick-address
                        data-label="<?= e($addr['label']) ?>"
                        data-name="<?= e($addr['recipient_name']) ?>"
                        data-phone="<?= e($addr['phone']) ?>"
                        data-address="<?= e($addr['address']) ?>"
                        data-region="<?= e($addr['region']) ?>"
                    >
                        <div style="font-weight:700;font-size:var(--text-xs);color:var(--accent);margin-bottom:2px">
                            <?= e($addr['label']) ?> <?= (int) $addr['is_default'] === 1 ? '• Mặc định' : '' ?>
                        </div>
                        <div style="font-weight:700;font-size:var(--text-sm)"><?= e($addr['recipient_name']) ?> — <?= e($addr['phone']) ?></div>
                        <div style="font-size:var(--text-xs);color:var(--text-secondary)"><?= e($addr['address']) ?></div>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="form-row form-row--2">
            <div class="form-group">
                <label for="customer_name" class="form-label">Họ và tên *</label>
                <input id="customer_name" type="text" name="customer_name" class="form-control" data-validate="name" required value="<?= e($defaultName) ?>">
                <?php if (!empty($errors['customer_name'])): ?>
                    <div class="form-error"><?= e($errors['customer_name']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="customer_phone" class="form-label">Số điện thoại *</label>
                <input id="customer_phone" type="tel" name="customer_phone" class="form-control" data-validate="phone" required value="<?= e($defaultPhone) ?>">
                <?php if (!empty($errors['customer_phone'])): ?>
                    <div class="form-error"><?= e($errors['customer_phone']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="shipping_address" class="form-label">Địa chỉ giao hàng chi tiết *</label>
            <textarea id="shipping_address" name="shipping_address" class="form-control" data-validate="address" required
                      placeholder="Số nhà, tên đường, phường/xã, quận/huyện, tỉnh/thành phố"><?= e($defaultAddress) ?></textarea>
            <?php if (!empty($errors['shipping_address'])): ?>
                <div class="form-error"><?= e($errors['shipping_address']) ?></div>
            <?php endif; ?>
        </div>

        <h2 style="font-size:var(--text-lg);margin:1.75rem 0 1rem">2. Khu vực vận chuyển</h2>
        <div class="radio-card-group form-group">
            <?php foreach ($regions as $code => $region): ?>
                <label class="radio-card">
                    <input type="radio" name="shipping_region" value="<?= e($code) ?>" <?= $selectedRegion === $code ? 'checked' : '' ?>>
                    <div style="flex:1">
                        <div style="display:flex;justify-content:space-between;gap:8px;font-weight:700;font-size:var(--text-sm)">
                            <span><?= e($region['label']) ?></span>
                            <span style="color:var(--accent)"><?= e(format_vnd($region['base_fee'])) ?></span>
                        </div>
                        <div style="font-size:var(--text-xs);color:var(--text-muted);margin-top:2px">
                            Dự kiến: <?= e($region['eta']) ?> • Miễn phí đơn từ <?= e(format_vnd($region['free_threshold'])) ?>
                        </div>
                    </div>
                </label>
            <?php endforeach; ?>
        </div>

        <?php if ($usablePoints > 0): ?>
            <div style="padding:14px 16px;border-radius:var(--radius-md);background:var(--success-soft);border:1px solid rgba(5,150,105,0.25);margin-bottom:1.5rem">
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:var(--text-sm);font-weight:700;color:var(--success)">
                    <input id="use-loyalty-points" type="checkbox" name="use_loyalty_points" value="1"
                           data-points-vnd="<?= e($usablePointsVnd) ?>" style="width:18px;height:18px;accent-color:var(--success)">
                    <span>Dùng <?= e($usablePoints) ?> điểm thành viên (đang có <?= e($loyaltyPoints) ?> điểm) — Giảm ngay <?= e(format_vnd($usablePointsVnd)) ?></span>
                </label>
            </div>
        <?php endif; ?>

        <h2 style="font-size:var(--text-lg);margin:1.5rem 0 1rem">3. Phương thức thanh toán</h2>
        <div class="radio-card-group form-group">
            <label class="radio-card">
                <input type="radio" name="payment_method" value="cod" <?= $defaultPayment === 'cod' ? 'checked' : '' ?>>
                <div>
                    <div style="font-weight:700;font-size:var(--text-sm)">Thanh toán khi nhận hàng (COD)</div>
                    <div style="font-size:var(--text-xs);color:var(--text-muted)">Kiểm tra hàng nguyên seal trước khi thanh toán.</div>
                </div>
            </label>

            <label class="radio-card">
                <input type="radio" name="payment_method" value="bank_transfer" <?= $defaultPayment === 'bank_transfer' ? 'checked' : '' ?>>
                <div>
                    <div style="font-weight:700;font-size:var(--text-sm)">Chuyển khoản ngân hàng — Mã QR VietQR tự động</div>
                    <div style="font-size:var(--text-xs);color:var(--text-muted)">Sinh mã VietQR khớp chính xác số tiền &amp; mã đơn hàng.</div>
                </div>
            </label>

            <label class="radio-card">
                <input type="radio" name="payment_method" value="e_wallet" <?= $defaultPayment === 'e_wallet' ? 'checked' : '' ?>>
                <div>
                    <div style="font-weight:700;font-size:var(--text-sm)">Ví điện tử (MoMo / ZaloPay)</div>
                    <div style="font-size:var(--text-xs);color:var(--text-muted)">Thanh toán không tiền mặt nhanh chóng.</div>
                </div>
            </label>
        </div>

        <button type="submit" class="btn btn-accent btn-lg btn-block" style="margin-top:0.75rem">
            Xác nhận đặt hàng
        </button>
    </form>

    <aside class="card sticky-summary" data-coupon-box>
        <h2 style="font-size:var(--text-lg);margin-bottom:1rem">Tóm tắt đơn hàng (<?= e((int) $cart['total_quantity']) ?> SP)</h2>

        <div style="display:grid;gap:12px;margin-bottom:1.25rem;padding-bottom:1rem;border-bottom:1px solid var(--border-subtle)">
            <?php foreach ($cart['items'] as $item): ?>
                <div style="display:flex;align-items:center;gap:10px;font-size:var(--text-sm)">
                    <img src="<?= e($item['image_url']) ?>" alt="<?= e($item['name']) ?>" width="48" height="48"
                         style="border-radius:var(--radius-sm);object-fit:cover;background:var(--bg-surface-subtle);flex-shrink:0">
                    <div style="flex:1;min-width:0">
                        <div style="font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($item['name']) ?></div>
                        <?php if (!empty($item['variant_label'])): ?>
                            <div style="font-size:0.7rem;color:var(--accent);font-weight:600"><?= e($item['variant_label']) ?></div>
                        <?php endif; ?>
                        <div style="font-size:var(--text-xs);color:var(--text-muted)">SL: <?= e((int) $item['quantity']) ?></div>
                    </div>
                    <strong style="white-space:nowrap"><?= e(format_vnd($item['line_total'])) ?></strong>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="form-group">
            <label for="checkout-coupon-input" class="form-label">Mã giảm giá (Voucher)</label>
            <div class="coupon-row">
                <input id="checkout-coupon-input" type="text" class="form-control" data-coupon-input
                       placeholder="Nhập mã ưu đãi..." value="<?= e($appliedCoupon['code'] ?? '') ?>">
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

        <div class="summary-row"><span>Tạm tính</span><strong id="checkout-subtotal"><?= e(format_vnd($cart['subtotal'])) ?></strong></div>

        <div id="checkout-discount-row" class="summary-row" style="color:var(--success);display:<?= $discountAmount > 0 ? 'flex' : 'none' ?>">
            <span>
                Mã giảm giá (<strong id="checkout-discount-code"><?= e($appliedCoupon['code'] ?? '') ?></strong>)
                <button type="button" class="btn btn-ghost btn-sm" style="min-height:24px;padding:0 6px" data-remove-coupon>Gỡ</button>
            </span>
            <strong id="checkout-discount-val">-<?= e(format_vnd($discountAmount)) ?></strong>
        </div>

        <?php if ($usablePoints > 0): ?>
            <div id="checkout-points-row" class="summary-row" style="color:var(--success);display:none">
                <span>Đổi <?= e($usablePoints) ?> điểm thành viên</span>
                <strong>-<?= e(format_vnd($usablePointsVnd)) ?></strong>
            </div>
        <?php endif; ?>

        <div class="summary-row">
            <span>
                Phí vận chuyển
                <div id="checkout-shipping-eta" style="font-size:0.72rem;color:var(--text-muted)"><?= e($shippingQuote['eta']) ?></div>
            </span>
            <strong id="checkout-shipping-fee"><?= $shippingQuote['is_free'] ? 'Miễn phí' : e(format_vnd($shippingQuote['fee'])) ?></strong>
        </div>

        <div class="summary-row summary-total">
            <span>Tổng thanh toán</span>
            <span id="checkout-grand-total" style="color:var(--accent)"><?= e(format_vnd($grandTotal)) ?></span>
        </div>
    </aside>
</div>
