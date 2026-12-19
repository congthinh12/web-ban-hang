import { apiRequest, escapeHtml, formatVnd } from './api.js?v=3';

const apiGet = (url, options = {}) => apiRequest(url, { ...options, method: 'GET' });
const apiPost = (url, body = {}, options = {}) => apiRequest(url, { ...options, method: 'POST', body });

// 1. Notification Bell Dropdown
const notifBtn = document.getElementById('notif-bell-btn');
const notifDropdown = document.getElementById('notif-dropdown');
const notifList = document.getElementById('notif-list');
const notifBadge = document.querySelector('[data-notif-count]');
const notifMarkAll = document.getElementById('notif-mark-all');

if (notifBtn && notifDropdown && notifList) {
  let loaded = false;

  const loadNotifications = async () => {
    notifList.innerHTML = '<div style="padding:1rem;text-align:center;font-size:var(--text-xs);color:var(--text-muted)">Đang tải thông báo...</div>';
    try {
      const data = await apiGet('/api/notifications');
      loaded = true;
      if (notifBadge) {
        notifBadge.textContent = String(data.unread_count ?? 0);
        notifBadge.style.display = (data.unread_count ?? 0) > 0 ? 'inline-flex' : 'none';
      }
      const items = data.items || [];
      if (items.length === 0) {
        notifList.innerHTML = '<div style="padding:1.25rem;text-align:center;font-size:var(--text-xs);color:var(--text-muted)">Chưa có thông báo nào.</div>';
        return;
      }
      notifList.innerHTML = items.map((n) => `
        <a href="${escapeHtml(n.link_url || '/account/orders')}" class="notif-item ${n.is_read ? '' : 'is-unread'}">
          <div class="notif-item-title">${escapeHtml(n.title)}</div>
          <div class="notif-item-msg">${escapeHtml(n.message)}</div>
          <div class="notif-item-time">${escapeHtml(n.created_at)}</div>
        </a>
      `).join('');
    } catch {
      notifList.innerHTML = '<div style="padding:1rem;text-align:center;font-size:var(--text-xs);color:var(--danger)">Không thể tải thông báo.</div>';
    }
  };

  notifBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    const open = notifDropdown.classList.toggle('is-open');
    notifBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open && !loaded) {
      loadNotifications();
    }
  });

  notifMarkAll?.addEventListener('click', async (e) => {
    e.preventDefault();
    try {
      await apiPost('/api/notifications/read-all', {});
      if (notifBadge) {
        notifBadge.textContent = '0';
        notifBadge.style.display = 'none';
      }
      notifList.querySelectorAll('.notif-item.is-unread').forEach((el) => el.classList.remove('is-unread'));
    } catch {
      // ignore
    }
  });

  document.addEventListener('click', (e) => {
    if (!notifDropdown.contains(e.target) && !notifBtn.contains(e.target)) {
      notifDropdown.classList.remove('is-open');
      notifBtn.setAttribute('aria-expanded', 'false');
    }
  });
}

// 2. Product Q&A AJAX Submission
const qaForm = document.getElementById('qa-form');
const qaList = document.getElementById('qa-list');

if (qaForm && qaList) {
  qaForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const productId = qaForm.getAttribute('data-product-id');
    const fd = new FormData(qaForm);
    const submitBtn = qaForm.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.disabled = true;

    try {
      const data = await apiPost(`/api/products/${productId}/questions`, {
        author_name: fd.get('author_name') || '',
        question: fd.get('question') || '',
      });
      const q = data.question;
      document.getElementById('qa-empty-msg')?.remove();

      const article = document.createElement('article');
      article.className = 'review-item';
      article.innerHTML = `
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:4px">
          <strong>${escapeHtml(q.author_name)}</strong>
          <span style="font-size:var(--text-xs);color:var(--text-muted)">${escapeHtml(q.created_at)}</span>
        </div>
        <p style="font-size:var(--text-sm);color:var(--text-primary);margin-bottom:0">${escapeHtml(q.question)}</p>
        <div style="margin-top:6px;font-size:var(--text-xs);color:var(--text-muted);font-style:italic">Đang chờ chuyên viên tư vấn phản hồi...</div>
      `;
      qaList.prepend(article);

      const countEl = document.querySelector('[data-qa-count]');
      if (countEl) {
        countEl.textContent = String((parseInt(countEl.textContent || '0', 10) || 0) + 1);
      }

      qaForm.querySelector('textarea[name="question"]').value = '';
      if (window.showToast) {
        window.showToast(data.message || 'Đã gửi câu hỏi thành công!', 'success');
      }
    } catch (err) {
      if (window.showToast) {
        window.showToast(err.message || 'Không thể gửi câu hỏi.', 'error');
      }
    } finally {
      if (submitBtn) submitBtn.disabled = false;
    }
  });
}

// 3. Recently Viewed Products (localStorage)
const RECENT_KEY = 'aura_recently_viewed';
const metaScript = document.getElementById('current-product-meta');
let currentProductId = null;

if (metaScript) {
  try {
    const meta = JSON.parse(metaScript.textContent || '{}');
    if (meta && meta.id) {
      currentProductId = Number(meta.id);
      const existing = JSON.parse(localStorage.getItem(RECENT_KEY) || '[]');
      const filtered = Array.isArray(existing) ? existing.filter((p) => Number(p.id) !== currentProductId) : [];
      filtered.unshift(meta);
      localStorage.setItem(RECENT_KEY, JSON.stringify(filtered.slice(0, 8)));
    }
  } catch {
    // ignore invalid storage
  }
}

const recentSection = document.getElementById('recently-viewed-section');
const recentGrid = document.getElementById('recently-viewed-grid');

if (recentSection && recentGrid) {
  try {
    const saved = JSON.parse(localStorage.getItem(RECENT_KEY) || '[]');
    const items = Array.isArray(saved)
      ? saved.filter((p) => Number(p.id) !== currentProductId).slice(0, 4)
      : [];

    if (items.length > 0) {
      recentSection.style.display = 'block';
      recentGrid.innerHTML = items.map((p) => {
        const eff = p.discount_price !== null && p.discount_price !== undefined ? Number(p.discount_price) : Number(p.price);
        return `
          <article class="product-card">
            <a href="/products/${escapeHtml(p.slug)}" class="product-card-media">
              <img src="${escapeHtml(p.image_url || '/assets/images/products/placeholder.svg')}" alt="${escapeHtml(p.name)}" loading="lazy">
            </a>
            <div class="product-card-body">
              <div class="product-card-cat">${escapeHtml(p.category_name || 'Công nghệ')}</div>
              <h3 class="product-card-title">
                <a href="/products/${escapeHtml(p.slug)}">${escapeHtml(p.name)}</a>
              </h3>
              <div class="product-card-price-row">
                <span class="price-current">${escapeHtml(formatVnd(eff))}</span>
              </div>
              <div class="product-card-actions">
                <button type="button" class="btn btn-primary btn-sm btn-block" data-add-cart="${Number(p.id)}">+ Thêm vào giỏ</button>
              </div>
            </div>
          </article>
        `;
      }).join('');
    }
  } catch {
    // ignore
  }
}

// 4. Real-Time Flash Sale Countdown synced with DB campaign ends_at
const flashSection = document.querySelector('[data-flash-ends-at]');
if (flashSection) {
  const endsAtMs = Date.parse(flashSection.getAttribute('data-flash-ends-at') || '');
  const hEl = document.getElementById('flash-countdown-h');
  const mEl = document.getElementById('flash-countdown-m');
  const sEl = document.getElementById('flash-countdown-s');

  if (!Number.isNaN(endsAtMs) && hEl && mEl && sEl) {
    const tick = () => {
      const diff = Math.max(0, Math.floor((endsAtMs - Date.now()) / 1000));
      const h = Math.floor(diff / 3600);
      const m = Math.floor((diff % 3600) / 60);
      const s = diff % 60;
      hEl.textContent = String(h).padStart(2, '0');
      mEl.textContent = String(m).padStart(2, '0');
      sEl.textContent = String(s).padStart(2, '0');
    };
    tick();
    setInterval(tick, 1000);
  }
}
