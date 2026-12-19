import { apiRequest, escapeHtml, formatVnd, setButtonLoading } from './api.js';
import { showToast } from './ui.js';

const drawer = document.getElementById('cart-drawer');
const backdrop = document.getElementById('global-backdrop');
const drawerBody = document.getElementById('cart-drawer-body');
const drawerFooter = document.getElementById('cart-drawer-footer');
const freeshipHost = document.getElementById('cart-drawer-freeship');

function bounceBadges(selector, count) {
  document.querySelectorAll(selector).forEach((el) => {
    el.textContent = String(count ?? 0);
    el.classList.remove('badge-bounce');
    void el.offsetWidth;
    el.classList.add('badge-bounce');
  });
}

export function openCartDrawer() {
  if (!drawer) return;
  drawer.classList.add('is-open');
  drawer.setAttribute('aria-hidden', 'false');
  backdrop?.classList.add('is-open');
  document.body.classList.add('no-scroll');
}

export function closeCartDrawer() {
  if (!drawer) return;
  drawer.classList.remove('is-open');
  drawer.setAttribute('aria-hidden', 'true');
  if (!document.getElementById('mobile-drawer')?.classList.contains('is-open')) {
    backdrop?.classList.remove('is-open');
    document.body.classList.remove('no-scroll');
  }
}

function renderFreeshipBar(cart) {
  if (!freeshipHost) return;
  const threshold = Number(cart.free_shipping_threshold || 2000000);
  const subtotal = Number(cart.subtotal || 0);

  if (subtotal <= 0) {
    freeshipHost.innerHTML = '';
    return;
  }

  const remaining = Math.max(0, threshold - subtotal);
  const pct = Math.min(100, Math.round((subtotal / threshold) * 100));
  const reached = remaining === 0;

  freeshipHost.innerHTML = `
    <div class="freeship-box ${reached ? 'is-reached' : ''}">
      <div>
        ${
          reached
            ? '<span style="color:var(--success)">✓ Chúc mừng! Đơn hàng của bạn đã đạt <strong>Miễn phí vận chuyển</strong> nội thành.</span>'
            : `Mua thêm <strong style="color:var(--accent)">${formatVnd(remaining)}</strong> để được <strong>Miễn phí vận chuyển</strong> nội thành!`
        }
      </div>
      <div class="freeship-track">
        <div class="freeship-fill" style="width:${pct}%"></div>
      </div>
    </div>
  `;
}

function renderCartDrawer(cart) {
  if (!drawerBody || !drawerFooter) return;
  renderFreeshipBar(cart);

  if (!cart.items || cart.items.length === 0) {
    drawerBody.innerHTML = `
      <div style="text-align:center;padding:3rem 1rem;color:var(--text-secondary)">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin:0 auto 1rem;opacity:0.5">
          <circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle>
          <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
        </svg>
        <p style="font-weight:700;color:var(--text-primary);margin-bottom:0.35rem">Giỏ hàng đang trống</p>
        <p style="font-size:var(--text-sm);margin-bottom:1.25rem">Khám phá các thiết bị công nghệ chính hãng ngay.</p>
        <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap">
          <a href="/products?on_sale=1&sort=discount" class="btn btn-accent btn-sm">Săn ưu đãi</a>
          <a href="/products" class="btn btn-outline btn-sm">Tất cả sản phẩm</a>
        </div>
      </div>
    `;
    drawerFooter.innerHTML = '';
    return;
  }

  drawerBody.innerHTML = cart.items
    .map(
      (item) => `
      <div class="drawer-item" data-cart-row="${escapeHtml(item.cart_key)}">
        <img src="${escapeHtml(item.image_url)}" alt="${escapeHtml(item.name)}" class="drawer-item-img">
        <div>
          <div class="drawer-item-top">
            <a href="/products/${escapeHtml(item.slug)}" class="drawer-item-name">${escapeHtml(item.name)}</a>
            <button type="button" class="btn btn-ghost btn-sm" style="min-height:28px;padding:0 6px"
                    data-remove-item="${escapeHtml(item.cart_key)}" aria-label="Xóa sản phẩm">✕</button>
          </div>
          ${
            item.variant_label
              ? `<div style="font-size:0.72rem;color:var(--accent);font-weight:600;margin-top:2px">${escapeHtml(item.variant_label)}</div>`
              : ''
          }
          <div style="font-size:var(--text-xs);color:var(--text-muted);margin-top:2px">${formatVnd(item.unit_price)}</div>
          <div class="drawer-item-actions">
            <div class="qty-control">
              <button type="button" class="qty-btn" data-qty-dec="${escapeHtml(item.cart_key)}" aria-label="Giảm số lượng">−</button>
              <input type="number" class="qty-input" value="${item.quantity}" min="1" max="${item.stock_quantity}"
                     data-qty-input="${escapeHtml(item.cart_key)}" aria-label="Số lượng">
              <button type="button" class="qty-btn" data-qty-inc="${escapeHtml(item.cart_key)}" aria-label="Tăng số lượng">+</button>
            </div>
            <strong style="font-size:var(--text-sm)">${formatVnd(item.line_total)}</strong>
          </div>
        </div>
      </div>
    `
    )
    .join('');

  const discount = Number(cart.coupon?.discount_amount || 0);
  const finalEstimate = Math.max(0, Number(cart.subtotal || 0) - discount);

  drawerFooter.innerHTML = `
    <div class="summary-row">
      <span>Tạm tính (${cart.total_quantity} sản phẩm)</span>
      <strong>${formatVnd(cart.subtotal)}</strong>
    </div>
    ${
      discount > 0
        ? `<div class="summary-row" style="color:var(--success)">
            <span>Mã ${escapeHtml(cart.coupon.code)}</span>
            <strong>-${formatVnd(discount)}</strong>
          </div>`
        : ''
    }
    <div class="summary-row summary-total" style="margin-top:8px;padding-top:10px">
      <span>Ước tính</span>
      <span>${formatVnd(finalEstimate)}</span>
    </div>
    <div style="display:grid;gap:8px;margin-top:14px">
      <a href="/checkout" class="btn btn-accent btn-block">Thanh toán ngay</a>
      <a href="/cart" class="btn btn-outline btn-block btn-sm">Xem chi tiết giỏ hàng</a>
    </div>
  `;
}

function renderCartPage(cart) {
  const container = document.getElementById('cart-page-container');
  if (!container) return;

  if (!cart.items || cart.items.length === 0) {
    container.innerHTML = `
      <div class="card" style="text-align:center;padding:3.5rem 1.5rem">
        <h2 style="margin-bottom:0.5rem">Giỏ hàng của bạn đang trống</h2>
        <p style="color:var(--text-secondary);margin-bottom:1.5rem">Hãy khám phá các sản phẩm công nghệ mới nhất tại Aura Store.</p>
        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
          <a href="/products?on_sale=1&sort=discount" class="btn btn-accent">Xem sản phẩm giảm giá</a>
          <a href="/products" class="btn btn-outline">Tất cả sản phẩm</a>
        </div>
      </div>
    `;
    return;
  }

  const rowsHtml = cart.items
    .map(
      (item) => `
      <tr data-cart-row="${escapeHtml(item.cart_key)}">
        <td>
          <div style="display:flex;align-items:center;gap:0.75rem">
            <img src="${escapeHtml(item.image_url)}" alt="${escapeHtml(item.name)}" width="64" height="64"
                 style="border-radius:var(--radius-sm);object-fit:cover;background:var(--bg-surface-subtle)">
            <div>
              <a href="/products/${escapeHtml(item.slug)}" style="font-weight:700">${escapeHtml(item.name)}</a>
              ${item.variant_label ? `<div style="font-size:var(--text-xs);color:var(--accent);font-weight:600">${escapeHtml(item.variant_label)}</div>` : ''}
              <div style="font-size:var(--text-xs);color:var(--text-muted)">Còn ${item.stock_quantity} sản phẩm</div>
            </div>
          </div>
        </td>
        <td>${formatVnd(item.unit_price)}</td>
        <td>
          <div class="qty-control">
            <button type="button" class="qty-btn" data-qty-dec="${escapeHtml(item.cart_key)}" aria-label="Giảm số lượng">−</button>
            <input type="number" class="qty-input" value="${item.quantity}" min="1" max="${item.stock_quantity}"
                   data-qty-input="${escapeHtml(item.cart_key)}" aria-label="Số lượng">
            <button type="button" class="qty-btn" data-qty-inc="${escapeHtml(item.cart_key)}" aria-label="Tăng số lượng">+</button>
          </div>
        </td>
        <td><strong>${formatVnd(item.line_total)}</strong></td>
        <td><button type="button" class="btn btn-outline btn-sm" data-remove-item="${escapeHtml(item.cart_key)}">Xóa</button></td>
      </tr>
    `
    )
    .join('');

  const discount = Number(cart.coupon?.discount_amount || 0);
  const couponCode = cart.coupon?.code || '';
  const estimated = Math.max(0, Number(cart.subtotal || 0) - discount);

  container.innerHTML = `
    <div class="checkout-layout">
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr><th>Sản phẩm</th><th>Đơn giá</th><th>Số lượng</th><th>Thành tiền</th><th></th></tr>
          </thead>
          <tbody>${rowsHtml}</tbody>
        </table>
      </div>
      <aside class="card sticky-summary" data-coupon-box>
        <h2 style="font-size:var(--text-lg);margin-bottom:1rem">Tóm tắt đơn hàng</h2>
        <div class="form-group">
          <label class="form-label" for="cart-coupon-input">Mã giảm giá</label>
          <div class="coupon-row">
            <input id="cart-coupon-input" type="text" class="form-control" data-coupon-input placeholder="Nhập mã (VD: AURA10)" value="${escapeHtml(couponCode)}">
            <button type="button" class="btn btn-primary btn-sm" data-apply-coupon>Áp dụng</button>
          </div>
        </div>
        <div class="summary-row"><span>Tạm tính (${cart.total_quantity} SP)</span><strong>${formatVnd(cart.subtotal)}</strong></div>
        ${
          discount > 0
            ? `<div class="summary-row" style="color:var(--success)">
                <span>Giảm giá (${escapeHtml(couponCode)}) <button type="button" class="btn btn-ghost btn-sm" style="min-height:24px;padding:0 6px" data-remove-coupon>Gỡ</button></span>
                <strong>-${formatVnd(discount)}</strong>
              </div>`
            : ''
        }
        <div class="summary-row summary-total"><span>Tạm tính thanh toán</span><span>${formatVnd(estimated)}</span></div>
        <div style="margin-top:1.25rem;display:grid;gap:0.65rem">
          <a href="/checkout" class="btn btn-accent btn-block">Tiến hành thanh toán</a>
          <a href="/products" class="btn btn-outline btn-block">Tiếp tục mua sắm</a>
        </div>
      </aside>
    </div>
  `;
}

async function fetchAndRenderCart() {
  try {
    const res = await apiRequest('/api/cart');
    bounceBadges('[data-cart-count]', res.cart.total_quantity);
    renderCartDrawer(res.cart);
    renderCartPage(res.cart);
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function handleAddToCart(button) {
  const productId = Number(button.dataset.addCart);
  if (!productId) return;

  const variantId = Number(button.dataset.variantId || 0);
  const qtySource = button.dataset.qtyTarget ? document.querySelector(button.dataset.qtyTarget) : null;
  const quantity = qtySource ? Math.max(1, Number(qtySource.value || 1)) : 1;

  setButtonLoading(button, true, 'Đang thêm...');
  try {
    const res = await apiRequest('/api/cart/add', {
      method: 'POST',
      body: { product_id: productId, variant_id: variantId, quantity },
    });
    bounceBadges('[data-cart-count]', res.cart.total_quantity);
    renderCartDrawer(res.cart);
    renderCartPage(res.cart);
    openCartDrawer();
    showToast(res.message || 'Đã thêm vào giỏ hàng.', 'success');
  } catch (err) {
    showToast(err.message, 'error');
  } finally {
    setButtonLoading(button, false);
  }
}

async function handleAddCombo(button) {
  const checks = document.querySelectorAll('[data-combo-checkbox]:checked');
  const items = Array.from(checks).map((cb) => ({
    product_id: Number(cb.dataset.productId),
    variant_id: Number(cb.dataset.variantId || 0),
  }));
  if (items.length === 0) {
    showToast('Vui lòng chọn ít nhất 1 sản phẩm trong combo.', 'warning');
    return;
  }

  setButtonLoading(button, true, 'Đang thêm combo...');
  try {
    const res = await apiRequest('/api/cart/add-bundle', {
      method: 'POST',
      body: { items },
    });
    bounceBadges('[data-cart-count]', res.cart.total_quantity);
    renderCartDrawer(res.cart);
    openCartDrawer();
    showToast(res.message, 'success');
  } catch (err) {
    showToast(err.message, 'error');
  } finally {
    setButtonLoading(button, false);
  }
}

async function handleUpdateCart(cartKey, quantity) {
  try {
    const res = await apiRequest('/api/cart/update', {
      method: 'POST',
      body: { cart_key: cartKey, quantity },
    });
    bounceBadges('[data-cart-count]', res.cart.total_quantity);
    renderCartDrawer(res.cart);
    renderCartPage(res.cart);
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function handleRemoveCart(cartKey) {
  try {
    const res = await apiRequest('/api/cart/remove', {
      method: 'POST',
      body: { cart_key: cartKey },
    });
    bounceBadges('[data-cart-count]', res.cart.total_quantity);
    renderCartDrawer(res.cart);
    renderCartPage(res.cart);
    showToast(res.message || 'Đã xóa khỏi giỏ hàng.', 'warning');
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function handleToggleWishlist(button) {
  const productId = Number(button.dataset.wishlistToggle);
  if (!productId) return;

  try {
    const res = await apiRequest('/api/wishlist/toggle', {
      method: 'POST',
      body: { product_id: productId },
    });
    document.querySelectorAll(`[data-wishlist-toggle="${productId}"]`).forEach((btn) => {
      btn.classList.toggle('is-active', Boolean(res.wishlisted));
      btn.setAttribute('aria-pressed', String(Boolean(res.wishlisted)));
    });
    bounceBadges('[data-wishlist-count]', res.count);
    showToast(res.message, res.wishlisted ? 'success' : 'warning');

    if (!res.wishlisted && document.getElementById('wishlist-grid')) {
      const card = button.closest('.product-card');
      if (card) {
        card.style.opacity = '0';
        card.style.transform = 'scale(0.95)';
        setTimeout(() => {
          card.remove();
          if (document.querySelectorAll('#wishlist-grid .product-card').length === 0) {
            window.location.reload();
          }
        }, 200);
      }
    }
  } catch (err) {
    showToast(err.message, 'error');
  }
}

document.addEventListener('click', (event) => {
  const openTrigger = event.target.closest('[data-open-cart-drawer]');
  if (openTrigger) {
    event.preventDefault();
    openCartDrawer();
    fetchAndRenderCart();
    return;
  }

  if (event.target.closest('[data-close-cart-drawer]')) {
    closeCartDrawer();
    return;
  }

  const addBtn = event.target.closest('[data-add-cart]');
  if (addBtn) {
    handleAddToCart(addBtn);
    return;
  }

  const comboBtn = event.target.closest('[data-add-combo]');
  if (comboBtn) {
    handleAddCombo(comboBtn);
    return;
  }

  const wishBtn = event.target.closest('[data-wishlist-toggle]');
  if (wishBtn) {
    event.preventDefault();
    handleToggleWishlist(wishBtn);
    return;
  }

  const decBtn = event.target.closest('[data-qty-dec]');
  if (decBtn) {
    const key = String(decBtn.dataset.qtyDec);
    const wrap = decBtn.closest('.qty-control');
    const input = wrap?.querySelector('.qty-input');
    if (input) handleUpdateCart(key, Math.max(0, Number(input.value || 1) - 1));
    return;
  }

  const incBtn = event.target.closest('[data-qty-inc]');
  if (incBtn) {
    const key = String(incBtn.dataset.qtyInc);
    const wrap = incBtn.closest('.qty-control');
    const input = wrap?.querySelector('.qty-input');
    if (input) handleUpdateCart(key, Number(input.value || 1) + 1);
    return;
  }

  const removeBtn = event.target.closest('[data-remove-item]');
  if (removeBtn) {
    handleRemoveCart(String(removeBtn.dataset.removeItem));
  }
});

document.addEventListener('change', (event) => {
  const input = event.target.closest('[data-qty-input]');
  if (input) {
    const key = String(input.dataset.qtyInput);
    handleUpdateCart(key, Math.max(0, Number(input.value || 1)));
  }
});

backdrop?.addEventListener('click', closeCartDrawer);
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') closeCartDrawer();
});

window.addEventListener('aura:coupon-updated', () => {
  if (document.getElementById('cart-page-container') || drawer?.classList.contains('is-open')) {
    fetchAndRenderCart();
  }
});
