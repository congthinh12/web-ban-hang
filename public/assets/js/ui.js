import { apiRequest, escapeHtml, formatVnd, setButtonLoading } from './api.js';

/**
 * Toast Notifications (replaces native alert)
 */
export function showToast(message, type = 'success') {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    container.className = 'toast-container';
    container.setAttribute('aria-live', 'polite');
    document.body.appendChild(container);
  }

  const toast = document.createElement('div');
  toast.className = `toast toast--${type}`;
  toast.innerHTML = `<span class="toast-dot" aria-hidden="true"></span><span>${escapeHtml(message)}</span>`;
  container.appendChild(toast);

  requestAnimationFrame(() => toast.classList.add('show'));

  setTimeout(() => {
    toast.classList.remove('show');
    setTimeout(() => toast.remove(), 260);
  }, 3400);
}

/**
 * Light / Dark Theme Toggle persisted in localStorage
 */
function initThemeToggle() {
  const buttons = document.querySelectorAll('[data-theme-toggle]');
  const syncIcons = (theme) => {
    buttons.forEach((btn) => {
      btn.setAttribute('aria-pressed', String(theme === 'dark'));
      const sun = btn.querySelector('[data-icon-sun]');
      const moon = btn.querySelector('[data-icon-moon]');
      if (sun && moon) {
        sun.style.display = theme === 'dark' ? 'block' : 'none';
        moon.style.display = theme === 'dark' ? 'none' : 'block';
      }
    });
  };

  const current = document.documentElement.getAttribute('data-theme') || 'light';
  syncIcons(current);

  buttons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', next);
      localStorage.setItem('aura-theme', next);
      syncIcons(next);
      window.dispatchEvent(new CustomEvent('aura:theme-change', { detail: { theme: next } }));
    });
  });
}

/**
 * Sticky Header Scroll State & Off-Canvas Mobile Drawer
 */
function initHeaderAndMobileDrawer() {
  const header = document.querySelector('.site-header');
  if (header) {
    const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  const toggleBtn = document.getElementById('mobile-menu-toggle');
  const drawer = document.getElementById('mobile-drawer');
  const backdrop = document.getElementById('global-backdrop');
  const closeBtns = document.querySelectorAll('[data-close-mobile-menu]');

  const closeMobile = () => {
    if (!drawer) return;
    drawer.classList.remove('is-open');
    toggleBtn?.setAttribute('aria-expanded', 'false');
    if (!document.getElementById('cart-drawer')?.classList.contains('is-open')) {
      backdrop?.classList.remove('is-open');
      document.body.classList.remove('no-scroll');
    }
  };

  toggleBtn?.addEventListener('click', () => {
    if (!drawer) return;
    const opening = !drawer.classList.contains('is-open');
    drawer.classList.toggle('is-open', opening);
    toggleBtn.setAttribute('aria-expanded', String(opening));
    backdrop?.classList.toggle('is-open', opening);
    document.body.classList.toggle('no-scroll', opening);
  });

  closeBtns.forEach((b) => b.addEventListener('click', closeMobile));
  backdrop?.addEventListener('click', closeMobile);

  // Admin off-canvas mobile sidebar drawer
  const adminToggle = document.getElementById('admin-menu-toggle');
  const adminSidebar = document.getElementById('admin-sidebar');
  const adminBackdrop = document.getElementById('admin-backdrop');
  const adminCloseBtns = document.querySelectorAll('[data-close-admin-menu]');

  const closeAdminMenu = () => {
    if (!adminSidebar) return;
    adminSidebar.classList.remove('is-open');
    adminToggle?.setAttribute('aria-expanded', 'false');
    adminBackdrop?.classList.remove('is-open');
    document.body.classList.remove('no-scroll');
  };

  adminToggle?.addEventListener('click', () => {
    if (!adminSidebar) return;
    const opening = !adminSidebar.classList.contains('is-open');
    adminSidebar.classList.toggle('is-open', opening);
    adminToggle.setAttribute('aria-expanded', String(opening));
    adminBackdrop?.classList.toggle('is-open', opening);
    document.body.classList.toggle('no-scroll', opening);
  });

  adminCloseBtns.forEach((b) => b.addEventListener('click', closeAdminMenu));
  adminBackdrop?.addEventListener('click', closeAdminMenu);

  // Shop mobile filter panel toggle
  const filterToggle = document.getElementById('mobile-filter-toggle');
  const filterPanel = document.getElementById('shop-filter-panel');
  filterToggle?.addEventListener('click', () => {
    if (!filterPanel) return;
    const opening = !filterPanel.classList.contains('is-open');
    filterPanel.classList.toggle('is-open', opening);
    filterToggle.setAttribute('aria-expanded', String(opening));
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeMobile();
      closeAdminMenu();
    }
  });
}

/**
 * Product Detail Multi-Angle Gallery, Quantity Stepper, Tabs & AJAX Reviews
 */
function initProductDetailInteractions() {
  // Multi-angle thumbnail gallery switcher
  const mainImg = document.getElementById('detail-main-img');
  const thumbBtns = document.querySelectorAll('[data-gallery-thumb]');
  if (mainImg && thumbBtns.length > 0) {
    thumbBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const src = btn.dataset.gallerySrc;
        const filter = btn.dataset.galleryFilter || 'none';
        const transform = btn.dataset.galleryTransform || 'scale(1)';

        thumbBtns.forEach((b) => b.classList.remove('is-active'));
        btn.classList.add('is-active');

        mainImg.style.opacity = '0.35';
        setTimeout(() => {
          if (src) mainImg.src = src;
          mainImg.style.filter = filter;
          mainImg.style.transform = transform;
          mainImg.style.opacity = '1';
        }, 120);
      });
    });
  }

  // Detail Qty Stepper
  const detailQty = document.getElementById('detail-qty');
  document.getElementById('detail-qty-dec')?.addEventListener('click', () => {
    if (!detailQty) return;
    detailQty.value = String(Math.max(1, Number(detailQty.value || 1) - 1));
  });
  document.getElementById('detail-qty-inc')?.addEventListener('click', () => {
    if (!detailQty) return;
    const max = Number(detailQty.getAttribute('max') || 999);
    detailQty.value = String(Math.min(max, Number(detailQty.value || 1) + 1));
  });

  // Tabs
  const tabBtns = document.querySelectorAll('[data-tab-target]');
  tabBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.dataset.tabTarget;
      const group = btn.closest('[data-tabs-root]') || document;
      group.querySelectorAll('[data-tab-target]').forEach((b) => {
        b.classList.toggle('is-active', b === btn);
        b.setAttribute('aria-selected', String(b === btn));
      });
      group.querySelectorAll('[data-tab-panel]').forEach((panel) => {
        panel.classList.toggle('is-active', panel.id === targetId);
      });
    });
  });

  // Star Rating Picker & Review Form Submission
  const reviewForm = document.getElementById('review-form');
  if (reviewForm) {
    const ratingInput = reviewForm.querySelector('input[name="rating"]');
    const starBtns = reviewForm.querySelectorAll('[data-star-value]');

    const paintStars = (val) => {
      starBtns.forEach((b) => {
        b.classList.toggle('is-selected', Number(b.dataset.starValue) <= val);
      });
    };

    paintStars(Number(ratingInput?.value || 5));

    starBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const val = Number(btn.dataset.starValue);
        if (ratingInput) ratingInput.value = String(val);
        paintStars(val);
      });
    });

    reviewForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const productId = reviewForm.dataset.productId;
      const submitBtn = reviewForm.querySelector('button[type="submit"]');
      const payload = {
        author_name: reviewForm.querySelector('[name="author_name"]')?.value || '',
        rating: Number(ratingInput?.value || 5),
        comment: reviewForm.querySelector('[name="comment"]')?.value || '',
      };

      setButtonLoading(submitBtn, true, 'Đang gửi...');
      try {
        const res = await apiRequest(`/api/products/${productId}/reviews`, {
          method: 'POST',
          body: payload,
        });
        showToast(res.message, 'success');
        renderReviewsSection(res.reviews, res.summary);
        reviewForm.querySelector('[name="comment"]').value = '';
      } catch (err) {
        showToast(err.message, 'error');
      } finally {
        setButtonLoading(submitBtn, false);
      }
    });
  }
}

function renderStarsSvg(rating) {
  const rounded = Math.round(Number(rating || 0));
  let html = '<span class="stars-row">';
  for (let i = 1; i <= 5; i++) {
    html += `<svg class="star-icon ${i <= rounded ? 'star--filled' : 'star--empty'}" width="14" height="14" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>`;
  }
  return html + '</span>';
}

function renderReviewsSection(reviews, summary) {
  const listEl = document.getElementById('reviews-list');
  const avgEl = document.getElementById('review-avg-score');
  const countEls = document.querySelectorAll('[data-review-count]');
  const barsEl = document.getElementById('review-breakdown-bars');

  if (avgEl) avgEl.textContent = Number(summary.average || 0).toFixed(1);
  countEls.forEach((el) => {
    el.textContent = String(summary.count || 0);
  });

  if (barsEl && summary.breakdown) {
    const total = Math.max(1, Number(summary.count || 0));
    barsEl.innerHTML = [5, 4, 3, 2, 1]
      .map((star) => {
        const cnt = Number(summary.breakdown[star] || 0);
        const pct = Math.round((cnt / total) * 100);
        return `
          <div class="rating-bar-row">
            <span>${star} ★</span>
            <div class="rating-bar-track"><div class="rating-bar-fill" style="width:${pct}%"></div></div>
            <span style="text-align:right">${cnt}</span>
          </div>
        `;
      })
      .join('');
  }

  if (listEl) {
    if (!reviews || reviews.length === 0) {
      listEl.innerHTML = '<p style="color:var(--text-muted)">Chưa có đánh giá nào cho sản phẩm này.</p>';
      return;
    }
    listEl.innerHTML = reviews
      .map(
        (r) => `
        <article class="review-item">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:4px">
            <strong>${escapeHtml(r.author_name)}</strong>
            <span style="font-size:var(--text-xs);color:var(--text-muted)">${escapeHtml(r.created_at)}</span>
          </div>
          <div style="margin-bottom:6px">${renderStarsSvg(r.rating)}</div>
          <p style="font-size:var(--text-sm);color:var(--text-secondary);margin-bottom:0">${escapeHtml(r.comment)}</p>
        </article>
      `
      )
      .join('');
  }
}

/**
 * Checkout Live Shipping Fee, Coupon Apply/Remove & Copy-to-Clipboard
 */
function initCheckoutInteractions() {
  const regionRadios = document.querySelectorAll('input[name="shipping_region"]');
  const subtotalEl = document.getElementById('checkout-subtotal');
  const shippingFeeEl = document.getElementById('checkout-shipping-fee');
  const shippingEtaEl = document.getElementById('checkout-shipping-eta');
  const discountRow = document.getElementById('checkout-discount-row');
  const discountValEl = document.getElementById('checkout-discount-val');
  const discountCodeEl = document.getElementById('checkout-discount-code');
  const totalEl = document.getElementById('checkout-grand-total');
  const couponHiddenInput = document.getElementById('checkout-coupon-hidden');

  const updateCheckoutTotals = (data) => {
    if (subtotalEl && data.subtotal !== undefined) subtotalEl.textContent = formatVnd(data.subtotal);
    if (shippingFeeEl && data.shipping) {
      shippingFeeEl.textContent = data.shipping.is_free ? 'Miễn phí' : formatVnd(data.shipping.fee);
    }
    if (shippingEtaEl && data.shipping) {
      shippingEtaEl.textContent = data.shipping.eta;
    }
    const discountAmt = Number(data.coupon?.discount_amount || 0);
    if (discountRow && discountValEl) {
      discountRow.style.display = discountAmt > 0 ? 'flex' : 'none';
      discountValEl.textContent = '-' + formatVnd(discountAmt);
    }
    if (discountCodeEl) {
      discountCodeEl.textContent = data.coupon?.code || '';
    }
    if (couponHiddenInput) {
      couponHiddenInput.value = data.coupon?.code || '';
    }
    if (totalEl && data.total !== undefined) {
      totalEl.textContent = formatVnd(data.total);
    }
  };

  const getSelectedRegion = () =>
    document.querySelector('input[name="shipping_region"]:checked')?.value || 'inner_city';

  regionRadios.forEach((radio) => {
    radio.addEventListener('change', async () => {
      try {
        const res = await apiRequest(`/api/shipping/quote?region=${encodeURIComponent(radio.value)}`);
        updateCheckoutTotals(res);
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  });

  // Coupon Apply/Remove shared across Checkout & Cart pages
  document.addEventListener('click', async (e) => {
    const chip = e.target.closest('[data-coupon-chip]');
    if (chip) {
      const input = document.querySelector('[data-coupon-input]');
      if (input) {
        input.value = chip.dataset.couponChip;
        input.focus();
      }
      return;
    }

    const applyBtn = e.target.closest('[data-apply-coupon]');
    if (applyBtn) {
      const wrap = applyBtn.closest('[data-coupon-box]') || document;
      const input = wrap.querySelector('[data-coupon-input]');
      const code = input?.value?.trim() || '';
      if (!code) {
        showToast('Vui lòng nhập mã giảm giá.', 'warning');
        return;
      }

      setButtonLoading(applyBtn, true, 'Áp dụng...');
      try {
        const res = await apiRequest('/api/coupon/apply', {
          method: 'POST',
          body: { code, shipping_region: getSelectedRegion() },
        });
        showToast(res.message, 'success');
        updateCheckoutTotals(res);
        window.dispatchEvent(new CustomEvent('aura:coupon-updated', { detail: res }));
      } catch (err) {
        showToast(err.message, 'error');
      } finally {
        setButtonLoading(applyBtn, false);
      }
      return;
    }

    const removeBtn = e.target.closest('[data-remove-coupon]');
    if (removeBtn) {
      try {
        const res = await apiRequest('/api/coupon/remove', {
          method: 'POST',
          body: { shipping_region: getSelectedRegion() },
        });
        showToast(res.message, 'warning');
        updateCheckoutTotals(res);
        window.dispatchEvent(new CustomEvent('aura:coupon-updated', { detail: res }));
      } catch (err) {
        showToast(err.message, 'error');
      }
    }

    const copyBtn = e.target.closest('[data-copy-text]');
    if (copyBtn) {
      const text = copyBtn.dataset.copyText || '';
      try {
        await navigator.clipboard.writeText(text);
        showToast(`Đã sao chép: ${text}`, 'success');
      } catch {
        showToast('Không thể tự động sao chép, vui lòng chọn thủ công.', 'warning');
      }
    }
  });
}

/**
 * Quick View Modal (fetches /api/products/{slug})
 */
function initQuickView() {
  const modal = document.getElementById('quick-view-modal');
  const body = document.getElementById('quick-view-body');
  if (!modal || !body) return;

  const closeModal = () => {
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('no-scroll');
  };

  document.addEventListener('click', async (e) => {
    if (e.target.closest('[data-close-quick-view]') || e.target === modal) {
      closeModal();
      return;
    }

    const qvBtn = e.target.closest('[data-quick-view]');
    if (!qvBtn) return;

    e.preventDefault();
    const slug = qvBtn.dataset.quickView;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('no-scroll');

    body.innerHTML = `
      <div class="quick-view-grid">
        <div class="quick-view-img-wrap skeleton"></div>
        <div style="display:grid;gap:12px">
          <div class="skeleton" style="height:20px;width:45%"></div>
          <div class="skeleton" style="height:28px;width:90%"></div>
          <div class="skeleton" style="height:24px;width:50%"></div>
          <div class="skeleton" style="height:72px;width:100%"></div>
          <div class="skeleton" style="height:44px;width:100%"></div>
        </div>
      </div>
    `;

    try {
      const res = await apiRequest(`/api/products/${encodeURIComponent(slug)}`);
      const p = res.product;
      const price = Number(p.price);
      const discount = p.discount_price !== null ? Number(p.discount_price) : null;
      const hasDiscount = discount !== null && discount < price;
      const stock = Number(p.stock_quantity || 0);

      body.innerHTML = `
        <div class="quick-view-grid">
          <div class="quick-view-img-wrap">
            <img src="${escapeHtml(p.image_url)}" alt="${escapeHtml(p.name)}">
          </div>
          <div style="display:flex;flex-direction:column;gap:12px">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
              <span class="badge badge-confirmed">${escapeHtml(p.category_name)}</span>
              <span class="stock-pill ${stock > 0 ? 'stock-pill--in' : 'stock-pill--out'}">
                ${stock > 0 ? `● Còn ${stock} SP` : '● Hết hàng'}
              </span>
            </div>
            <h3 style="font-size:var(--text-xl);margin-bottom:0">${escapeHtml(p.name)}</h3>
            <div style="display:flex;align-items:center;gap:8px;font-size:var(--text-xs);color:var(--text-muted)">
              ${renderStarsSvg(p.avg_rating || 5)}
              <span>(${Number(p.review_count || 0)} đánh giá)</span>
            </div>
            <div class="product-price-row" style="padding-top:0">
              <span class="price-current" style="font-size:var(--text-2xl)">${formatVnd(hasDiscount ? discount : price)}</span>
              ${hasDiscount ? `<span class="price-old">${formatVnd(price)}</span>` : ''}
            </div>
            <p style="font-size:var(--text-sm);color:var(--text-secondary);line-height:1.6;margin-bottom:0">
              ${escapeHtml(p.description || '')}
            </p>
            <div style="display:flex;gap:10px;margin-top:6px">
              ${
                stock > 0
                  ? `<button type="button" class="btn btn-accent" style="flex:1" data-add-cart="${p.id}" data-close-quick-view>+ Thêm vào giỏ hàng</button>`
                  : `<button type="button" class="btn btn-outline" style="flex:1" disabled>Tạm hết hàng</button>`
              }
              <a href="/products/${escapeHtml(p.slug)}" class="btn btn-outline">Chi tiết →</a>
            </div>
          </div>
        </div>
      `;
    } catch (err) {
      showToast(err.message, 'error');
      closeModal();
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal.classList.contains('is-open')) closeModal();
  });
}

/**
 * Flash Sale Live Countdown Timer + Homepage Filter Pills + Recently Viewed + Scroll Top
 */
function initStorefrontDelighters() {
  // 1. Live Countdown Timer
  const hEl = document.getElementById('flash-countdown-h');
  const mEl = document.getElementById('flash-countdown-m');
  const sEl = document.getElementById('flash-countdown-s');
  if (hEl && mEl && sEl) {
    const updateClock = () => {
      const now = new Date();
      const end = new Date(now);
      end.setHours(23, 59, 59, 999);
      const diff = Math.max(0, Math.floor((end - now) / 1000));
      const hh = String(Math.floor(diff / 3600)).padStart(2, '0');
      const mm = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
      const ss = String(diff % 60).padStart(2, '0');
      hEl.textContent = hh;
      mEl.textContent = mm;
      sEl.textContent = ss;
    };
    updateClock();
    setInterval(updateClock, 1000);
  }

  // 2. Homepage Category Filter Pills
  const homePills = document.querySelectorAll('[data-home-filter]');
  const homeGrid = document.getElementById('home-featured-grid');
  if (homePills.length > 0 && homeGrid) {
    homePills.forEach((pill) => {
      pill.addEventListener('click', () => {
        const target = pill.dataset.homeFilter;
        homePills.forEach((p) => p.classList.toggle('is-active', p === pill));
        homeGrid.querySelectorAll('.product-card').forEach((card) => {
          const match = target === 'all' || card.dataset.productCategory === target;
          card.style.display = match ? '' : 'none';
        });
      });
    });
  }

  // 3. Record Recently Viewed on Product Detail
  const currentMetaEl = document.getElementById('current-product-meta');
  if (currentMetaEl) {
    try {
      const item = JSON.parse(currentMetaEl.textContent || '{}');
      if (item.id) {
        const list = JSON.parse(localStorage.getItem('aura-recently-viewed') || '[]')
          .filter((x) => Number(x.id) !== Number(item.id));
        list.unshift(item);
        localStorage.setItem('aura-recently-viewed', JSON.stringify(list.slice(0, 4)));
      }
    } catch {
      // Ignore storage quota errors
    }
  }

  // 4. Render Recently Viewed Strip on Homepage
  const recentSection = document.getElementById('recently-viewed-section');
  const recentGrid = document.getElementById('recently-viewed-grid');
  if (recentSection && recentGrid) {
    try {
      const items = JSON.parse(localStorage.getItem('aura-recently-viewed') || '[]');
      if (Array.isArray(items) && items.length > 0) {
        recentSection.style.display = 'block';
        recentGrid.innerHTML = items
          .map((p) => {
            const hasDisc = p.discount_price !== null && Number(p.discount_price) < Number(p.price);
            return `
              <article class="product-card">
                <div class="product-media">
                  <a href="/products/${escapeHtml(p.slug)}" class="product-thumb-link">
                    <img src="${escapeHtml(p.image_url)}" alt="${escapeHtml(p.name)}" class="product-thumb" loading="lazy">
                  </a>
                  <div class="quick-add-wrap">
                    <button type="button" class="quick-view-btn" data-quick-view="${escapeHtml(p.slug)}" aria-label="Xem nhanh">
                      <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    </button>
                    <button type="button" class="btn btn-accent btn-sm btn-block" data-add-cart="${p.id}">+ Thêm vào giỏ</button>
                  </div>
                </div>
                <div class="product-body">
                  <span class="product-category">${escapeHtml(p.category_name || '')}</span>
                  <h3 class="product-title"><a href="/products/${escapeHtml(p.slug)}">${escapeHtml(p.name)}</a></h3>
                  <div class="product-price-row">
                    <span class="price-current">${formatVnd(hasDisc ? p.discount_price : p.price)}</span>
                    ${hasDisc ? `<span class="price-old">${formatVnd(p.price)}</span>` : ''}
                  </div>
                </div>
              </article>
            `;
          })
          .join('');
      }
    } catch {
      // Ignore malformed JSON
    }
  }

  // 5. Product Detail Lightbox, Real DB Variants, Combo Calculator & Sticky Buy Bar
  const lightbox = document.getElementById('detail-lightbox');
  const lightboxImg = document.getElementById('lightbox-img');
  const mainImg = document.getElementById('detail-main-img');
  document.querySelector('[data-open-lightbox]')?.addEventListener('click', () => {
    if (!lightbox || !lightboxImg || !mainImg) return;
    lightboxImg.src = mainImg.src;
    lightboxImg.style.filter = mainImg.style.filter;
    lightbox.classList.add('is-open');
    lightbox.setAttribute('aria-hidden', 'false');
  });
  lightbox?.addEventListener('click', () => {
    lightbox.classList.remove('is-open');
    lightbox.setAttribute('aria-hidden', 'true');
  });

  // Real Product Variant Swatches
  const swatchLabel = document.getElementById('selected-finish-label');
  const detailPriceEl = document.getElementById('detail-live-price');
  const detailSkuEl = document.getElementById('detail-live-sku');
  const detailStockEl = document.getElementById('detail-live-stock');
  const detailQtyInput = document.getElementById('detail-qty');
  const detailAddBtn = document.getElementById('detail-add-cart-btn');
  const stickyAddBtn = document.getElementById('sticky-add-cart-btn');

  document.querySelectorAll('[data-swatch-label]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-swatch-label]').forEach((b) => b.classList.remove('is-active'));
      btn.classList.add('is-active');
      if (swatchLabel) swatchLabel.textContent = btn.dataset.swatchLabel || '';
      if (mainImg && btn.dataset.swatchFilter) mainImg.style.filter = btn.dataset.swatchFilter;

      if (btn.dataset.variantId) {
        const vid = btn.dataset.variantId;
        const vPrice = Number(btn.dataset.variantPrice || 0);
        const vStock = Number(btn.dataset.variantStock || 0);
        const vSku = btn.dataset.variantSku || '';

        if (detailPriceEl && vPrice > 0) detailPriceEl.textContent = formatVnd(vPrice);
        if (detailSkuEl && vSku) detailSkuEl.textContent = vSku;
        if (detailStockEl) {
          detailStockEl.textContent = vStock > 0 ? `● Còn hàng (${vStock})` : '● Tạm hết hàng';
          detailStockEl.className = `stock-pill ${vStock > 0 ? 'stock-pill--in' : 'stock-pill--out'}`;
        }
        if (detailQtyInput && vStock > 0) {
          detailQtyInput.max = String(vStock);
          if (Number(detailQtyInput.value) > vStock) detailQtyInput.value = String(vStock);
        }
        if (detailAddBtn) {
          detailAddBtn.dataset.variantId = vid;
          detailAddBtn.disabled = vStock <= 0;
        }
        if (stickyAddBtn) stickyAddBtn.dataset.variantId = vid;
      }
    });
  });

  // Combo Box Live Price Calculation
  const comboTotalEl = document.getElementById('combo-live-total');
  const comboSaveEl = document.getElementById('combo-live-save');
  const recalcCombo = () => {
    if (!comboTotalEl) return;
    let sum = 0;
    let count = 0;
    document.querySelectorAll('[data-combo-checkbox]:checked').forEach((cb) => {
      sum += Number(cb.dataset.price || 0);
      count++;
    });
    const save = count >= 2 ? Math.round(sum * 0.05) : 0;
    comboTotalEl.textContent = formatVnd(sum);
    if (comboSaveEl) {
      comboSaveEl.textContent = save > 0 ? `Gợi ý dùng mã AURA10 tiết kiệm thêm đến ${formatVnd(save * 2)}` : 'Chọn từ 2 sản phẩm để mua kèm tiện lợi';
    }
  };
  document.querySelectorAll('[data-combo-checkbox]').forEach((cb) => cb.addEventListener('change', recalcCombo));
  recalcCombo();

  // Checkout Saved Address Quick Picker + Loyalty Points Toggle + Inline onblur Validation
  document.querySelectorAll('[data-pick-address]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-pick-address]').forEach((b) => b.classList.remove('is-selected'));
      btn.classList.add('is-selected');
      const nameIn = document.getElementById('customer_name');
      const phoneIn = document.getElementById('customer_phone');
      const addrIn = document.getElementById('shipping_address');
      if (nameIn) nameIn.value = btn.dataset.name || '';
      if (phoneIn) phoneIn.value = btn.dataset.phone || '';
      if (addrIn) addrIn.value = btn.dataset.address || '';
      const regRadio = document.querySelector(`input[name="shipping_region"][value="${btn.dataset.region}"]`);
      if (regRadio) {
        regRadio.checked = true;
        regRadio.dispatchEvent(new Event('change'));
      }
      showToast(`Đã điền địa chỉ "${btn.dataset.label}".`, 'success');
    });
  });

  const pointsCheckbox = document.getElementById('use-loyalty-points');
  const pointsDiscountRow = document.getElementById('checkout-points-row');
  const checkoutTotalEl = document.getElementById('checkout-grand-total');
  if (pointsCheckbox && checkoutTotalEl) {
    pointsCheckbox.addEventListener('change', () => {
      const ptsVnd = Number(pointsCheckbox.dataset.pointsVnd || 0);
      if (pointsDiscountRow) pointsDiscountRow.style.display = pointsCheckbox.checked ? 'flex' : 'none';
      const currentNum = Number((checkoutTotalEl.textContent || '').replace(/\D/g, '')) || 0;
      const nextTotal = pointsCheckbox.checked ? Math.max(0, currentNum - ptsVnd) : currentNum + ptsVnd;
      checkoutTotalEl.textContent = formatVnd(nextTotal);
    });
  }

  document.querySelectorAll('[data-validate]').forEach((field) => {
    field.addEventListener('blur', () => {
      const rule = field.dataset.validate;
      const val = field.value.trim();
      let ok = val.length >= 2;
      if (rule === 'phone') ok = /^[0-9+\s.-]{8,20}$/.test(val);
      if (rule === 'address') ok = val.length >= 5;
      field.classList.toggle('is-invalid', !ok);
      field.classList.toggle('is-valid', ok);
    });
  });

  // Custom Confirm Modal replacing native browser confirm()
  const confirmModal = document.getElementById('custom-confirm-modal');
  const confirmMsgEl = document.getElementById('custom-confirm-message');
  const confirmOkBtn = document.getElementById('custom-confirm-ok');
  let pendingForm = null;

  const closeConfirm = () => {
    if (!confirmModal) return;
    confirmModal.classList.remove('is-open');
    confirmModal.setAttribute('aria-hidden', 'true');
    pendingForm = null;
  };

  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === '1') return;
    if (!confirmModal || !confirmMsgEl) return;

    e.preventDefault();
    pendingForm = form;
    confirmMsgEl.textContent = form.dataset.confirm;
    confirmModal.classList.add('is-open');
    confirmModal.setAttribute('aria-hidden', 'false');
  });

  confirmOkBtn?.addEventListener('click', () => {
    if (!pendingForm) return;
    const f = pendingForm;
    f.dataset.confirmed = '1';
    closeConfirm();
    f.submit();
  });

  document.addEventListener('click', (e) => {
    if (e.target.closest('[data-close-confirm]') || e.target === confirmModal) closeConfirm();
  });

  const stickyBar = document.getElementById('sticky-buy-bar');
  const detailHero = document.getElementById('product-detail-hero');
  if (stickyBar && detailHero && 'IntersectionObserver' in window) {
    const obs = new IntersectionObserver(
      ([entry]) => {
        const show = !entry.isIntersecting;
        stickyBar.classList.toggle('is-visible', show);
        stickyBar.setAttribute('aria-hidden', String(!show));
      },
      { threshold: 0.1 }
    );
    obs.observe(detailHero);
  }

  // 6. Scroll To Top FAB
  const scrollBtn = document.getElementById('scroll-top-btn');
  if (scrollBtn) {
    const toggleScrollBtn = () => scrollBtn.classList.toggle('is-visible', window.scrollY > 420);
    window.addEventListener('scroll', toggleScrollBtn, { passive: true });
    scrollBtn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    toggleScrollBtn();
  }
}

document.addEventListener('DOMContentLoaded', () => {
  initThemeToggle();
  initHeaderAndMobileDrawer();
  initProductDetailInteractions();
  initCheckoutInteractions();
  initQuickView();
  initStorefrontDelighters();
});
