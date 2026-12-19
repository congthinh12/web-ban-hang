import { apiRequest, escapeHtml, formatVnd } from './api.js';
import { showToast } from './ui.js';

document.addEventListener('DOMContentLoaded', () => {
  const filterForm = document.getElementById('shop-filter-form');
  const resultsRegion = document.getElementById('shop-results-region');
  const totalCountEl = document.getElementById('shop-total-count');
  const chipsContainer = document.getElementById('active-filter-chips');
  const gridViewBtn = document.getElementById('view-grid-btn');
  const listViewBtn = document.getElementById('view-list-btn');

  // Dual Range Slider elements
  const minSlider = document.getElementById('price-range-min');
  const maxSlider = document.getElementById('price-range-max');
  const rangeFill = document.getElementById('dual-range-fill');
  const minInput = filterForm?.querySelector('input[name="min_price"]');
  const maxInput = filterForm?.querySelector('input[name="max_price"]');

  if (!filterForm || !resultsRegion) return;

  let viewMode = localStorage.getItem('aura-shop-view') || 'grid';
  let debounceTimer = null;

  const applyViewMode = () => {
    const grid = resultsRegion.querySelector('.product-grid');
    if (grid) grid.classList.toggle('is-list-view', viewMode === 'list');
    gridViewBtn?.classList.toggle('is-active', viewMode === 'grid');
    listViewBtn?.classList.toggle('is-active', viewMode === 'list');
  };

  applyViewMode();

  gridViewBtn?.addEventListener('click', () => {
    viewMode = 'grid';
    localStorage.setItem('aura-shop-view', 'grid');
    applyViewMode();
  });

  listViewBtn?.addEventListener('click', () => {
    viewMode = 'list';
    localStorage.setItem('aura-shop-view', 'list');
    applyViewMode();
  });

  // Dual-Thumb Price Slider Sync
  const syncSliderVisual = () => {
    if (!minSlider || !maxSlider || !rangeFill) return;
    const minVal = Number(minSlider.value);
    const maxVal = Number(maxSlider.value);
    const maxBound = Number(minSlider.max || 30000000);
    const leftPct = (minVal / maxBound) * 100;
    const rightPct = 100 - (maxVal / maxBound) * 100;
    rangeFill.style.left = `${leftPct}%`;
    rangeFill.style.right = `${rightPct}%`;
  };

  if (minSlider && maxSlider) {
    syncSliderVisual();
    minSlider.addEventListener('input', () => {
      if (Number(minSlider.value) > Number(maxSlider.value) - 500000) {
        minSlider.value = String(Math.max(0, Number(maxSlider.value) - 500000));
      }
      if (minInput) minInput.value = Number(minSlider.value) > 0 ? minSlider.value : '';
      syncSliderVisual();
    });
    maxSlider.addEventListener('input', () => {
      if (Number(maxSlider.value) < Number(minSlider.value) + 500000) {
        maxSlider.value = String(Math.min(Number(maxSlider.max), Number(minSlider.value) + 500000));
      }
      if (maxInput) maxInput.value = Number(maxSlider.value) < Number(maxSlider.max) ? maxSlider.value : '';
      syncSliderVisual();
    });
    minSlider.addEventListener('change', () => fetchCatalog(1));
    maxSlider.addEventListener('change', () => fetchCatalog(1));
  }

  // Active Filter Chips renderer
  const renderActiveChips = () => {
    if (!chipsContainer) return;
    const chips = [];
    const qVal = filterForm.querySelector('input[name="q"]')?.value?.trim() || '';
    const catSel = filterForm.querySelector('select[name="category"]');
    const minVal = minInput?.value?.trim() || '';
    const maxVal = maxInput?.value?.trim() || '';
    const inStock = filterForm.querySelector('input[name="in_stock"]')?.checked;
    const onSale = filterForm.querySelector('input[name="on_sale"]')?.checked;

    if (qVal) chips.push({ key: 'q', label: `Từ khóa: "${qVal}"` });
    if (catSel && catSel.value) {
      const catText = catSel.options[catSel.selectedIndex]?.text.replace(/\s*\(\d+\)$/, '') || catSel.value;
      chips.push({ key: 'category', label: `Danh mục: ${catText}` });
    }
    if (minVal) chips.push({ key: 'min_price', label: `Giá từ ${formatVnd(minVal)}` });
    if (maxVal) chips.push({ key: 'max_price', label: `Giá đến ${formatVnd(maxVal)}` });
    if (inStock) chips.push({ key: 'in_stock', label: 'Chỉ còn hàng' });
    if (onSale) chips.push({ key: 'on_sale', label: 'Đang khuyến mãi' });

    if (chips.length === 0) {
      chipsContainer.innerHTML = '';
      return;
    }

    chipsContainer.innerHTML =
      chips
        .map(
          (c) => `
          <span class="filter-chip">
            <span>${escapeHtml(c.label)}</span>
            <button type="button" data-remove-chip="${c.key}" style="border:none;background:none;color:inherit;padding:0 2px;font-weight:800" aria-label="Bỏ lọc">✕</button>
          </span>
        `
        )
        .join('') +
      `<button type="button" class="btn btn-ghost btn-sm" style="min-height:28px;padding:0 8px" data-reset-shop-filters>Xóa tất cả</button>`;
  };

  renderActiveChips();

  const renderSkeletons = () => {
    const cards = Array.from({ length: 6 })
      .map(
        () => `
        <div class="product-card" aria-hidden="true">
          <div class="product-media skeleton"></div>
          <div class="product-body">
            <div class="skeleton" style="height:12px;width:45%"></div>
            <div class="skeleton" style="height:18px;width:90%"></div>
            <div class="skeleton" style="height:18px;width:55%;margin-top:8px"></div>
          </div>
        </div>
      `
      )
      .join('');
    resultsRegion.innerHTML = `<div class="product-grid product-grid--3 ${viewMode === 'list' ? 'is-list-view' : ''}">${cards}</div>`;
  };

  const renderStars = (rating) => {
    const rounded = Math.round(Number(rating || 0));
    let html = '<span class="stars-row">';
    for (let i = 1; i <= 5; i++) {
      html += `<svg class="star-icon ${i <= rounded ? 'star--filled' : 'star--empty'}" width="13" height="13" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>`;
    }
    return html + '</span>';
  };

  const renderCatalog = (catalog, wishlistIds) => {
    const wishSet = new Set((wishlistIds || []).map(Number));
    if (totalCountEl) totalCountEl.textContent = String(catalog.total || 0);

    if (!catalog.items || catalog.items.length === 0) {
      resultsRegion.innerHTML = `
        <div class="card" style="text-align:center;padding:3.5rem 1.5rem">
          <h2 style="margin-bottom:0.5rem">Không tìm thấy sản phẩm phù hợp</h2>
          <p style="color:var(--text-secondary);margin-bottom:1.5rem">
            Hãy thử điều chỉnh bộ lọc hoặc xóa từ khóa tìm kiếm để xem thêm sản phẩm.
          </p>
          <button type="button" class="btn btn-primary" data-reset-shop-filters>Đặt lại bộ lọc</button>
        </div>
      `;
      return;
    }

    const cardsHtml = catalog.items
      .map((p) => {
        const price = Number(p.price);
        const discount = p.discount_price !== null ? Number(p.discount_price) : null;
        const hasDiscount = discount !== null && discount < price;
        const discountPct = hasDiscount ? Math.round(((price - discount) / price) * 100) : 0;
        const inStock = Number(p.stock_quantity || 0) > 0;
        const isWished = wishSet.has(Number(p.id));
        const rating = Number(p.avg_rating || 0);
        const reviewCount = Number(p.review_count || 0);
        const imgUrl = p.image_url || '/assets/images/products/placeholder.svg';

        return `
          <article class="product-card">
            <div class="product-media">
              <a href="/products/${escapeHtml(p.slug)}" class="product-thumb-link">
                <img src="${escapeHtml(imgUrl)}" alt="${escapeHtml(p.name)}" class="product-thumb" loading="lazy" width="480" height="480">
              </a>
              <div class="product-badges">
                ${hasDiscount ? `<span class="product-badge product-badge--sale">-${discountPct}%</span>` : '<span class="product-badge product-badge--new">Mới</span>'}
              </div>
              <button type="button" class="wishlist-btn ${isWished ? 'is-active' : ''}"
                      data-wishlist-toggle="${p.id}" aria-label="Yêu thích" aria-pressed="${isWished}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                </svg>
              </button>
              <button type="button" class="compare-btn" data-compare-toggle="${p.id}" data-compare-name="${escapeHtml(p.name)}"
                      data-compare-image="${escapeHtml(imgUrl)}" aria-label="So sánh sản phẩm" title="So sánh">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line>
                </svg>
              </button>
              <div class="quick-add-wrap">
                <button type="button" class="quick-view-btn" data-quick-view="${escapeHtml(p.slug)}" aria-label="Xem nhanh">
                  <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>
                  </svg>
                </button>
                ${
                  inStock
                    ? `<button type="button" class="btn btn-accent btn-sm btn-block" data-add-cart="${p.id}">+ Thêm vào giỏ</button>`
                    : `<button type="button" class="btn btn-outline btn-sm btn-block" disabled>Tạm hết hàng</button>`
                }
              </div>
            </div>
            <div class="product-body">
              <div class="product-meta-row">
                <span class="product-category">${escapeHtml(p.category_name || '')}</span>
                ${reviewCount > 0 ? `<span class="rating-inline">${renderStars(rating)} (${reviewCount})</span>` : ''}
              </div>
              <h3 class="product-title"><a href="/products/${escapeHtml(p.slug)}">${escapeHtml(p.name)}</a></h3>
              <p class="product-excerpt">${escapeHtml(p.description || '')}</p>
              <div class="product-price-row">
                <span class="price-current">${formatVnd(hasDiscount ? discount : price)}</span>
                ${hasDiscount ? `<span class="price-old">${formatVnd(price)}</span>` : ''}
              </div>
            </div>
          </article>
        `;
      })
      .join('');

    let paginationHtml = '';
    if (catalog.total_pages > 1) {
      const pageButtons = [];
      if (catalog.page > 1) pageButtons.push(`<button type="button" class="page-link" data-shop-page="${catalog.page - 1}">←</button>`);
      for (let i = 1; i <= catalog.total_pages; i++) {
        pageButtons.push(`<button type="button" class="page-link ${i === catalog.page ? 'active' : ''}" data-shop-page="${i}">${i}</button>`);
      }
      if (catalog.page < catalog.total_pages) pageButtons.push(`<button type="button" class="page-link" data-shop-page="${catalog.page + 1}">→</button>`);
      paginationHtml = `<nav class="pagination" aria-label="Phân trang">${pageButtons.join('')}</nav>`;
    }

    resultsRegion.innerHTML = `<div class="product-grid product-grid--3 ${viewMode === 'list' ? 'is-list-view' : ''}">${cardsHtml}</div>${paginationHtml}`;
    window.dispatchEvent(new CustomEvent('aura:catalog-rendered'));
  };

  const buildQueryParams = (page = 1) => {
    const fd = new FormData(filterForm);
    const params = new URLSearchParams();
    for (const [k, v] of fd.entries()) {
      const str = String(v).trim();
      if (str !== '' && str !== '0') params.set(k, str);
    }
    const toolbarSort = document.getElementById('toolbar-sort');
    if (toolbarSort && toolbarSort.value) params.set('sort', toolbarSort.value);
    if (page > 1) params.set('page', String(page));
    return params;
  };

  const fetchCatalog = async (page = 1, scrollTop = false) => {
    renderActiveChips();
    const params = buildQueryParams(page);
    const qs = params.toString();
    const url = '/products' + (qs ? '?' + qs : '');
    window.history.pushState({}, '', url);
    renderSkeletons();

    try {
      const res = await apiRequest(url);
      renderCatalog(res.data, res.wishlist_ids);
      if (scrollTop) resultsRegion.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } catch (err) {
      showToast(err.message, 'error');
    }
  };

  filterForm.addEventListener('submit', (e) => {
    e.preventDefault();
    fetchCatalog(1);
  });

  filterForm.addEventListener('change', (e) => {
    if (e.target.type === 'search' || e.target.type === 'number' || e.target.type === 'range') return;
    fetchCatalog(1);
  });

  filterForm.querySelectorAll('input[type="search"], input[type="number"]').forEach((input) => {
    input.addEventListener('input', () => {
      if (minSlider && minInput) minSlider.value = minInput.value || '0';
      if (maxSlider && maxInput) maxSlider.value = maxInput.value || maxSlider.max;
      syncSliderVisual();
      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(() => fetchCatalog(1), 350);
    });
  });

  document.getElementById('toolbar-sort')?.addEventListener('change', () => fetchCatalog(1));

  document.addEventListener('click', (e) => {
    const pageBtn = e.target.closest('[data-shop-page]');
    if (pageBtn) {
      e.preventDefault();
      fetchCatalog(Number(pageBtn.dataset.shopPage), true);
      return;
    }

    const rmChip = e.target.closest('[data-remove-chip]');
    if (rmChip) {
      const key = rmChip.dataset.removeChip;
      const el = filterForm.querySelector(`[name="${key}"]`);
      if (el) {
        if (el.type === 'checkbox') el.checked = false;
        else el.value = '';
      }
      if (key === 'min_price' && minSlider) minSlider.value = '0';
      if (key === 'max_price' && maxSlider) maxSlider.value = maxSlider.max;
      syncSliderVisual();
      fetchCatalog(1);
      return;
    }

    if (e.target.closest('[data-reset-shop-filters]')) {
      e.preventDefault();
      filterForm.reset();
      filterForm.querySelectorAll('input[type="checkbox"]').forEach((cb) => (cb.checked = false));
      if (minSlider) minSlider.value = '0';
      if (maxSlider) maxSlider.value = maxSlider.max;
      syncSliderVisual();
      const sortEl = document.getElementById('toolbar-sort');
      if (sortEl) sortEl.value = 'newest';
      fetchCatalog(1);
    }
  });
});
