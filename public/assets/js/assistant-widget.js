import { apiRequest, escapeHtml } from './api.js?v=3';
import { showToast } from './ui.js';

const apiGet = (url, options = {}) => apiRequest(url, { ...options, method: 'GET' });
const apiPost = (url, body = {}, options = {}) => apiRequest(url, { ...options, method: 'POST', body });

const toggleBtn = document.getElementById('assistant-toggle-btn');
const panel = document.getElementById('assistant-panel');
const closeBtn = document.getElementById('assistant-close-btn');
const resetBtn = document.getElementById('assistant-reset-btn');
const expandBtn = document.getElementById('assistant-expand-btn');
const messagesEl = document.getElementById('assistant-messages');
const form = document.getElementById('assistant-form');
const input = document.getElementById('assistant-input');
const chipsEl = document.getElementById('assistant-chips');

const tabButtons = document.querySelectorAll('[data-assistant-tab]');
const chatPane = document.getElementById('assistant-pane-chat');
const finderPane = document.getElementById('assistant-pane-finder');
const finderForm = document.getElementById('assistant-finder-form');
const finderCategorySelect = document.getElementById('assistant-finder-category');

const STORAGE_KEY = 'aura_assistant_history_v2';

function getCurrentProductSlug() {
  const match = window.location.pathname.match(/^\/products\/([^/]+)$/);
  return match ? decodeURIComponent(match[1]) : '';
}

if (toggleBtn && panel && messagesEl && form && input) {
  let initialized = false;
  let bootstrapLoaded = false;
  let bootstrapData = null;
  let history = [];
  let finderState = {
    budget: 'all',
    sort: 'discount',
  };

  function saveHistory() {
    try {
      sessionStorage.setItem(STORAGE_KEY, JSON.stringify(history.slice(-24)));
    } catch {
      // Ignore storage quota errors
    }
  }

  function formatBotText(text) {
    return escapeHtml(text).replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
  }

  function scrollBottom() {
    messagesEl.scrollTop = messagesEl.scrollHeight;
  }

  function switchTab(tabName) {
    tabButtons.forEach((btn) => {
      const active = btn.dataset.assistantTab === tabName;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });

    if (chatPane && finderPane) {
      const isChat = tabName === 'chat';
      chatPane.classList.toggle('is-active', isChat);
      chatPane.hidden = !isChat;
      finderPane.classList.toggle('is-active', !isChat);
      finderPane.hidden = isChat;
    }

    if (tabName === 'chat') {
      scrollBottom();
      setTimeout(() => input.focus(), 60);
    }
  }

  tabButtons.forEach((btn) => {
    btn.addEventListener('click', () => switchTab(btn.dataset.assistantTab || 'chat'));
  });

  function renderChips(suggestions) {
    if (!chipsEl) return;
    chipsEl.innerHTML = '';
    const list = Array.isArray(suggestions) ? suggestions : [];
    chipsEl.style.display = list.length > 0 ? 'flex' : 'none';

    list.forEach((label) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'assistant-chip';
      btn.textContent = label;
      btn.addEventListener('click', () => sendMessage(label));
      chipsEl.appendChild(btn);
    });
  }

  function appendUserMessage(text, persist = true) {
    const div = document.createElement('div');
    div.className = 'assistant-msg assistant-msg--user';
    div.textContent = text;
    messagesEl.appendChild(div);
    if (persist) {
      history.push({ role: 'user', text });
      saveHistory();
    }
    scrollBottom();
  }

  function createProductCard(item) {
    const card = document.createElement('div');
    card.className = 'assistant-product-card';

    const discountBadge = Number(item.discount_percent || 0) > 0
      ? `<span class="assistant-discount-tag">-${Number(item.discount_percent)}%</span>`
      : '';
    const oldPriceHtml = item.original_price_formatted
      ? `<span class="assistant-product-old">${escapeHtml(item.original_price_formatted)}</span>`
      : '';
    const addBtnHtml = Number(item.stock_quantity ?? 1) > 0
      ? `<button type="button" class="assistant-add-btn" data-add-cart="${Number(item.id)}">+ Thêm giỏ</button>`
      : `<span style="font-size:0.68rem;color:var(--danger);font-weight:700">Hết hàng</span>`;

    card.innerHTML = `
      <a href="${escapeHtml(item.url)}" class="assistant-product-thumb">
        <img src="${escapeHtml(item.image_url)}" alt="${escapeHtml(item.name)}" loading="lazy">
        ${discountBadge}
      </a>
      <div class="assistant-product-info">
        <a href="${escapeHtml(item.url)}" class="assistant-product-name">${escapeHtml(item.name)}</a>
        <div class="assistant-product-prices">
          <span class="assistant-product-price">${escapeHtml(item.price_formatted)}</span>
          ${oldPriceHtml}
        </div>
        <div class="assistant-product-actions">
          ${addBtnHtml}
          <a href="${escapeHtml(item.url)}" class="assistant-view-link">Xem chi tiết →</a>
        </div>
      </div>
    `;
    return card;
  }

  function createCouponCard(coupon) {
    const card = document.createElement('div');
    card.className = 'assistant-coupon-card';
    card.innerHTML = `
      <div>
        <div class="assistant-coupon-code">${escapeHtml(coupon.code)} • ${escapeHtml(coupon.value_label)}</div>
        <div class="assistant-coupon-meta">${escapeHtml(coupon.condition || coupon.description || '')}</div>
      </div>
      <button type="button" class="assistant-copy-btn" data-copy-code="${escapeHtml(coupon.code)}">Sao chép</button>
    `;
    const copyBtn = card.querySelector('[data-copy-code]');
    copyBtn?.addEventListener('click', async () => {
      const code = copyBtn.getAttribute('data-copy-code') || '';
      try {
        await navigator.clipboard.writeText(code);
        copyBtn.textContent = 'Đã chép ✓';
        copyBtn.classList.add('is-copied');
        showToast(`Đã sao chép mã ${code}!`, 'success');
        setTimeout(() => {
          copyBtn.textContent = 'Sao chép';
          copyBtn.classList.remove('is-copied');
        }, 2000);
      } catch {
        showToast(`Mã ưu đãi của bạn: ${code}`, 'info');
      }
    });
    return card;
  }

  function appendBotMessage(payload, persist = true) {
    const {
      text = '',
      products = [],
      coupons = [],
      actions = [],
      suggestions = [],
    } = typeof payload === 'string' ? { text: payload } : payload;

    const wrap = document.createElement('div');
    wrap.className = 'assistant-msg assistant-msg--bot';

    const p = document.createElement('div');
    p.style.whiteSpace = 'pre-line';
    p.innerHTML = formatBotText(text);
    wrap.appendChild(p);

    if (Array.isArray(coupons) && coupons.length > 0) {
      const couponList = document.createElement('div');
      couponList.className = 'assistant-coupons';
      coupons.forEach((c) => couponList.appendChild(createCouponCard(c)));
      wrap.appendChild(couponList);
    }

    if (Array.isArray(products) && products.length > 0) {
      const list = document.createElement('div');
      list.className = 'assistant-products';
      products.forEach((item) => list.appendChild(createProductCard(item)));
      wrap.appendChild(list);
    }

    if (Array.isArray(actions) && actions.length > 0) {
      const actWrap = document.createElement('div');
      actWrap.className = 'assistant-actions';
      actions.forEach((act) => {
        const a = document.createElement('a');
        a.href = act.url || '#';
        a.className = 'assistant-action-link';
        a.textContent = `${act.label || 'Xem thêm'} ↗`;
        actWrap.appendChild(a);
      });
      wrap.appendChild(actWrap);
    }

    messagesEl.appendChild(wrap);
    renderChips(suggestions);

    if (persist) {
      history.push({ role: 'bot', text, products, coupons, actions, suggestions });
      saveHistory();
    }
    scrollBottom();
  }

  function createTypingIndicator() {
    const typing = document.createElement('div');
    typing.className = 'assistant-msg assistant-msg--bot';
    typing.innerHTML = '<div class="assistant-typing" aria-label="Đang tìm gợi ý"><span></span><span></span><span></span></div>';
    messagesEl.appendChild(typing);
    scrollBottom();
    return typing;
  }

  function renderWelcome() {
    const userName = bootstrapData?.user_name;
    const greeting = userName ? `Xin chào **${userName}**! ` : 'Xin chào! ';
    const currentSlug = getCurrentProductSlug();

    const chips = currentSlug
      ? ['Sản phẩm này còn hàng không?', 'Flash Sale hôm nay', 'Mã giảm giá', 'Chính sách bảo hành']
      : ['Flash Sale hôm nay', 'Tai nghe dưới 5 triệu', 'Tư vấn góc làm việc', 'Mã giảm giá'];

    appendBotMessage(
      {
        text: `${greeting}Mình là **Aura Advisor**. Bạn có thể hỏi tự nhiên (VD: "tai nghe dưới 5 triệu", "từ 1 đến 3 triệu", "mã giảm giá", "kiểm tra đơn hàng") hoặc chuyển sang tab **Chọn theo nhu cầu** để lọc nhanh nhé!`,
        suggestions: chips,
      },
      true
    );
  }

  function loadHistory() {
    try {
      const raw = sessionStorage.getItem(STORAGE_KEY);
      if (!raw) return false;
      const parsed = JSON.parse(raw);
      if (!Array.isArray(parsed) || parsed.length === 0) return false;
      history = parsed;
      messagesEl.innerHTML = '';
      parsed.forEach((entry) => {
        if (entry.role === 'user') {
          appendUserMessage(entry.text, false);
        } else {
          appendBotMessage(entry, false);
        }
      });
      return true;
    } catch {
      return false;
    }
  }

  async function loadBootstrap() {
    if (bootstrapLoaded) return;
    bootstrapLoaded = true;
    try {
      const data = await apiGet('/api/assistant/bootstrap');
      bootstrapData = data;
      if (finderCategorySelect && Array.isArray(data.categories)) {
        finderCategorySelect.innerHTML = '<option value="0">Tất cả danh mục</option>';
        data.categories.forEach((cat) => {
          const opt = document.createElement('option');
          opt.value = String(cat.id);
          opt.textContent = `${cat.name} (${cat.product_count} sản phẩm)`;
          finderCategorySelect.appendChild(opt);
        });
      }
    } catch {
      // Keep default options silently
    }
  }

  const openPanel = () => {
    panel.classList.add('is-open');
    panel.setAttribute('aria-hidden', 'false');
    toggleBtn.setAttribute('aria-expanded', 'true');

    if (!initialized) {
      initialized = true;
      if (!loadHistory()) {
        renderWelcome();
      }
    }

    if (!bootstrapLoaded) {
      loadBootstrap();
    }

    setTimeout(() => input.focus(), 100);
  };

  const closePanel = () => {
    panel.classList.remove('is-open');
    panel.setAttribute('aria-hidden', 'true');
    toggleBtn.setAttribute('aria-expanded', 'false');
  };

  toggleBtn.addEventListener('click', () => {
    if (panel.classList.contains('is-open')) {
      closePanel();
    } else {
      openPanel();
    }
  });

  closeBtn?.addEventListener('click', closePanel);

  expandBtn?.addEventListener('click', () => {
    const expanded = panel.classList.toggle('is-expanded');
    expandBtn.textContent = expanded ? '⤡' : '⤢';
    expandBtn.setAttribute('aria-label', expanded ? 'Thu nhỏ khung chat' : 'Phóng to khung chat');
  });

  resetBtn?.addEventListener('click', () => {
    history = [];
    sessionStorage.removeItem(STORAGE_KEY);
    messagesEl.innerHTML = '';
    switchTab('chat');
    renderWelcome();
    showToast('Đã làm mới cuộc trò chuyện tư vấn.', 'info');
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && panel.classList.contains('is-open')) {
      closePanel();
    }
  });

  async function sendMessage(text) {
    const clean = text.trim();
    if (!clean) return;

    switchTab('chat');
    appendUserMessage(clean);
    input.value = '';

    const typing = createTypingIndicator();

    try {
      const data = await apiPost('/api/assistant/recommend', {
        mode: 'chat',
        message: clean,
        current_product_slug: getCurrentProductSlug(),
      });
      typing.remove();
      appendBotMessage({
        text: data.reply || 'Mình đã xử lý yêu cầu của bạn.',
        products: data.products || [],
        coupons: data.coupons || [],
        actions: data.actions || [],
        suggestions: data.suggestions || [],
      });
    } catch {
      typing.remove();
      appendBotMessage({
        text: 'Xin lỗi, kết nối tạm thời gián đoạn. Bạn vui lòng thử lại sau giây lát nhé!',
        suggestions: ['Flash Sale hôm nay', 'Mã giảm giá', 'Chính sách bảo hành'],
      });
    }
  }

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    sendMessage(input.value);
  });

  // Quick Finder pill selections
  panel.querySelectorAll('[data-finder-group]').forEach((groupEl) => {
    const groupKey = groupEl.getAttribute('data-finder-group');
    groupEl.querySelectorAll('.assistant-option-pill').forEach((pill) => {
      pill.addEventListener('click', () => {
        groupEl.querySelectorAll('.assistant-option-pill').forEach((p) => p.classList.remove('is-selected'));
        pill.classList.add('is-selected');
        if (groupKey) {
          finderState[groupKey] = pill.getAttribute('data-value') || '';
        }
      });
    });
  });

  // Quick shortcuts inside Finder tab
  panel.querySelectorAll('[data-quick-ask]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const q = btn.getAttribute('data-quick-ask') || '';
      if (q) sendMessage(q);
    });
  });

  // Submit Quick Finder form
  finderForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const categoryId = Number(finderCategorySelect?.value || 0);
    const categoryText = finderCategorySelect?.selectedOptions?.[0]?.textContent?.replace(/\s*\(\d+.*\)$/, '') || 'Tất cả danh mục';
    const budgetLabel = panel.querySelector('[data-finder-group="budget"] .is-selected')?.textContent?.trim() || 'Tất cả';
    const sortLabel = panel.querySelector('[data-finder-group="sort"] .is-selected')?.textContent?.trim() || 'Ưu đãi tốt nhất';

    switchTab('chat');
    appendUserMessage(`Tìm nhanh: ${categoryText} • Ngân sách: ${budgetLabel} • ${sortLabel}`);

    const typing = createTypingIndicator();
    try {
      const data = await apiPost('/api/assistant/recommend', {
        mode: 'finder',
        category_id: categoryId,
        budget: finderState.budget,
        sort: finderState.sort,
      });
      typing.remove();
      appendBotMessage({
        text: data.reply || 'Đây là các sản phẩm phù hợp nhất:',
        products: data.products || [],
        coupons: data.coupons || [],
        actions: data.actions || [],
        suggestions: data.suggestions || [],
      });
    } catch {
      typing.remove();
      appendBotMessage({
        text: 'Không thể lọc sản phẩm lúc này. Bạn thử lại sau nhé!',
      });
    }
  });
}
