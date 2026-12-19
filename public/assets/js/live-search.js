import { apiRequest, escapeHtml, formatVnd } from './api.js';

const HISTORY_KEY = 'aura-search-history';
const TRENDING = ['Tai nghe ANC', 'Laptop OLED', 'Đồng hồ Titanium', 'Bàn phím cơ', 'Sạc nhanh GaN', 'Đèn bàn'];

function getHistory() {
  try {
    const arr = JSON.parse(localStorage.getItem(HISTORY_KEY) || '[]');
    return Array.isArray(arr) ? arr.slice(0, 5) : [];
  } catch {
    return [];
  }
}

function saveHistory(term) {
  const clean = term.trim();
  if (clean.length < 2) return;
  const list = getHistory().filter((x) => x.toLowerCase() !== clean.toLowerCase());
  list.unshift(clean);
  localStorage.setItem(HISTORY_KEY, JSON.stringify(list.slice(0, 5)));
}

document.addEventListener('DOMContentLoaded', () => {
  const input = document.getElementById('header-search-input');
  const dropdown = document.getElementById('live-search-dropdown');
  const form = input?.closest('form');
  if (!input || !dropdown) return;

  let timer = null;
  let lastQuery = '';

  const closeDropdown = () => dropdown.classList.remove('is-open');

  const renderSuggestions = () => {
    const history = getHistory();
    const historyHtml = history.length
      ? `
        <div class="search-section-label" style="display:flex;justify-content:space-between;align-items:center">
          <span>Tìm kiếm gần đây</span>
          <button type="button" data-clear-search-history style="border:none;background:none;color:var(--text-muted);font-size:0.7rem;cursor:pointer">Xóa</button>
        </div>
        <div class="search-pills-wrap">
          ${history.map((h) => `<button type="button" class="search-pill" data-pick-search="${escapeHtml(h)}">${escapeHtml(h)}</button>`).join('')}
        </div>
      `
      : '';

    const trendingHtml = `
      <div class="search-section-label">Từ khóa xu hướng</div>
      <div class="search-pills-wrap">
        ${TRENDING.map((t) => `<button type="button" class="search-pill" data-pick-search="${escapeHtml(t)}">${escapeHtml(t)}</button>`).join('')}
      </div>
    `;

    dropdown.innerHTML = historyHtml + trendingHtml;
    dropdown.classList.add('is-open');
  };

  const renderSkeleton = () => {
    dropdown.innerHTML = Array.from({ length: 3 })
      .map(
        () => `
        <div class="live-search-item">
          <div class="skeleton" style="width:44px;height:44px;flex-shrink:0"></div>
          <div style="flex:1;display:grid;gap:6px">
            <div class="skeleton" style="height:13px;width:72%"></div>
            <div class="skeleton" style="height:11px;width:40%"></div>
          </div>
        </div>
      `
      )
      .join('');
    dropdown.classList.add('is-open');
  };

  const renderResults = (query, items) => {
    if (!items || items.length === 0) {
      dropdown.innerHTML = `
        <div style="padding:14px;text-align:center;font-size:var(--text-sm);color:var(--text-muted)">
          Không tìm thấy sản phẩm cho "<strong>${escapeHtml(query)}</strong>"
        </div>
      `;
      dropdown.classList.add('is-open');
      return;
    }

    const itemsHtml = items
      .map((p) => {
        const currentPrice = p.discount_price !== null ? p.discount_price : p.price;
        return `
          <a href="/products/${escapeHtml(p.slug)}" class="live-search-item" data-save-search-term="${escapeHtml(query)}">
            <img src="${escapeHtml(p.image_url || '/assets/images/products/placeholder.svg')}" alt="${escapeHtml(p.name)}" class="live-search-thumb">
            <div class="live-search-meta">
              <div class="live-search-name">${escapeHtml(p.name)}</div>
              <div style="display:flex;align-items:center;gap:8px;margin-top:2px">
                <span class="live-search-price">${formatVnd(currentPrice)}</span>
                <span style="font-size:0.72rem;color:var(--text-muted)">${escapeHtml(p.category_name)}</span>
              </div>
            </div>
          </a>
        `;
      })
      .join('');

    dropdown.innerHTML = `
      ${itemsHtml}
      <div style="border-top:1px solid var(--border-subtle);margin-top:4px;padding-top:6px;text-align:center">
        <a href="/products?q=${encodeURIComponent(query)}" data-save-search-term="${escapeHtml(query)}"
           style="font-size:var(--text-xs);font-weight:700;color:var(--accent)">
          Xem tất cả kết quả cho "${escapeHtml(query)}" →
        </a>
      </div>
    `;
    dropdown.classList.add('is-open');
  };

  const triggerQuery = (q) => {
    clearTimeout(timer);
    if (q.length < 1) {
      lastQuery = '';
      renderSuggestions();
      return;
    }
    if (q === lastQuery && dropdown.classList.contains('is-open')) return;
    renderSkeleton();

    timer = setTimeout(async () => {
      lastQuery = q;
      try {
        const res = await apiRequest(`/api/products/search?q=${encodeURIComponent(q)}`);
        if (input.value.trim() === q) {
          renderResults(q, res.items);
        }
      } catch {
        closeDropdown();
      }
    }, 200);
  };

  input.addEventListener('focus', () => {
    const q = input.value.trim();
    if (q.length === 0) renderSuggestions();
    else triggerQuery(q);
  });

  input.addEventListener('input', () => triggerQuery(input.value.trim()));

  form?.addEventListener('submit', () => saveHistory(input.value));

  dropdown.addEventListener('click', (e) => {
    const pill = e.target.closest('[data-pick-search]');
    if (pill) {
      const term = pill.dataset.pickSearch || '';
      input.value = term;
      saveHistory(term);
      triggerQuery(term);
      input.focus();
      return;
    }

    if (e.target.closest('[data-clear-search-history]')) {
      localStorage.removeItem(HISTORY_KEY);
      renderSuggestions();
      return;
    }

    const link = e.target.closest('[data-save-search-term]');
    if (link) {
      saveHistory(link.dataset.saveSearchTerm || '');
    }
  });

  document.addEventListener('click', (e) => {
    if (!e.target.closest('.header-search')) closeDropdown();
  });

  input.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeDropdown();
      input.blur();
    }
  });
});
