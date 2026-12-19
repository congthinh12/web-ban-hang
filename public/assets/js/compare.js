import { escapeHtml } from './api.js';
import { showToast } from './ui.js';

const COMPARE_KEY = 'aura-compare-items';
const MAX_COMPARE = 3;

function loadCompare() {
  try {
    const raw = JSON.parse(localStorage.getItem(COMPARE_KEY) || '[]');
    return Array.isArray(raw) ? raw.slice(0, MAX_COMPARE) : [];
  } catch {
    return [];
  }
}

function saveCompare(items) {
  localStorage.setItem(COMPARE_KEY, JSON.stringify(items.slice(0, MAX_COMPARE)));
}

export function syncCompareUI() {
  const items = loadCompare();
  const idSet = new Set(items.map((x) => Number(x.id)));

  document.querySelectorAll('[data-compare-toggle]').forEach((btn) => {
    const active = idSet.has(Number(btn.dataset.compareToggle));
    btn.classList.toggle('is-active', active);
    btn.setAttribute('aria-pressed', String(active));
  });

  document.querySelectorAll('[data-compare-count]').forEach((el) => {
    el.textContent = String(items.length);
  });

  const tray = document.getElementById('compare-tray');
  const trayList = document.getElementById('compare-tray-items');
  const trayLink = document.getElementById('compare-tray-go');
  if (!tray || !trayList || !trayLink) return;

  if (items.length === 0) {
    tray.classList.remove('is-open');
    return;
  }

  trayList.innerHTML = items
    .map(
      (item) => `
      <span class="compare-tray-chip">
        <img src="${escapeHtml(item.image)}" alt="${escapeHtml(item.name)}">
        <span>${escapeHtml(item.name.length > 22 ? item.name.slice(0, 22) + '…' : item.name)}</span>
        <button type="button" data-compare-remove="${item.id}" style="border:none;background:none;color:var(--text-muted);padding:0 2px" aria-label="Bỏ so sánh">✕</button>
      </span>
    `
    )
    .join('');

  const idsParam = items.map((x) => x.id).join(',');
  trayLink.href = `/compare?ids=${encodeURIComponent(idsParam)}`;
  tray.classList.add('is-open');
}

document.addEventListener('click', (e) => {
  const toggleBtn = e.target.closest('[data-compare-toggle]');
  if (toggleBtn) {
    e.preventDefault();
    const id = Number(toggleBtn.dataset.compareToggle);
    const name = toggleBtn.dataset.compareName || `Sản phẩm #${id}`;
    const image = toggleBtn.dataset.compareImage || '/assets/images/products/placeholder.svg';

    let items = loadCompare();
    const exists = items.some((x) => Number(x.id) === id);

    if (exists) {
      items = items.filter((x) => Number(x.id) !== id);
      saveCompare(items);
      showToast(`Đã bỏ "${name}" khỏi danh sách so sánh.`, 'warning');
    } else {
      if (items.length >= MAX_COMPARE) {
        showToast(`Chỉ có thể so sánh tối đa ${MAX_COMPARE} sản phẩm cùng lúc.`, 'warning');
        return;
      }
      items.push({ id, name, image });
      saveCompare(items);
      showToast(`Đã thêm "${name}" vào thanh so sánh (${items.length}/${MAX_COMPARE}).`, 'success');
    }
    syncCompareUI();
    return;
  }

  const removeBtn = e.target.closest('[data-compare-remove]');
  if (removeBtn) {
    const id = Number(removeBtn.dataset.compareRemove);
    const items = loadCompare().filter((x) => Number(x.id) !== id);
    saveCompare(items);
    syncCompareUI();
    return;
  }

  if (e.target.closest('[data-compare-clear]')) {
    saveCompare([]);
    syncCompareUI();
    showToast('Đã xóa danh sách so sánh.', 'warning');
    return;
  }

  const navCompare = e.target.closest('[data-open-compare-page]');
  if (navCompare) {
    e.preventDefault();
    const items = loadCompare();
    const idsParam = items.map((x) => x.id).join(',');
    window.location.href = idsParam ? `/compare?ids=${encodeURIComponent(idsParam)}` : '/compare';
  }
});

document.addEventListener('DOMContentLoaded', syncCompareUI);
window.addEventListener('aura:catalog-rendered', syncCompareUI);
