import { apiRequest, formatVnd, setButtonLoading } from './api.js';
import { showToast } from './ui.js';

/**
 * Pure HTML5 Canvas Responsive HiDPI Revenue Chart (7-day & 6-month switcher)
 * + Admin Product Create/Edit Modal Controller
 */
function initRevenueChart() {
  const canvas = document.getElementById('revenue-chart-canvas');
  const tooltip = document.getElementById('revenue-chart-tooltip');
  const dataEl = document.getElementById('revenue-chart-data');
  if (!canvas || !dataEl) return;

  let datasets;
  try {
    datasets = JSON.parse(dataEl.textContent || '{}');
  } catch {
    return;
  }

  let activeKey = '7d';
  let bars = [];
  let hoveredIdx = -1;

  const getThemeColors = () => {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    return {
      grid: isDark ? 'rgba(255,255,255,0.08)' : 'rgba(15,23,42,0.07)',
      text: isDark ? '#94a3b8' : '#64748b',
      barTop: isDark ? '#60a5fa' : '#2563eb',
      barBottom: isDark ? 'rgba(59,130,246,0.22)' : 'rgba(37,99,235,0.16)',
      barHover: isDark ? '#93c5fd' : '#1d4ed8',
      line: isDark ? '#34d399' : '#059669',
    };
  };

  const formatShortVnd = (val) => {
    if (val >= 1_000_000) return (val / 1_000_000).toFixed(1).replace(/\.0$/, '') + 'tr';
    if (val >= 1_000) return Math.round(val / 1_000) + 'k';
    return String(Math.round(val));
  };

  const draw = () => {
    const series = datasets[activeKey] || [];
    const rect = canvas.parentElement.getBoundingClientRect();
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    const width = Math.max(300, rect.width);
    const height = Math.max(240, rect.height);

    canvas.width = Math.round(width * dpr);
    canvas.height = Math.round(height * dpr);

    const ctx = canvas.getContext('2d');
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, width, height);

    const colors = getThemeColors();
    const pad = { top: 20, right: 16, bottom: 36, left: 54 };
    const plotW = width - pad.left - pad.right;
    const plotH = height - pad.top - pad.bottom;

    const maxVal = Math.max(1000000, ...series.map((d) => Number(d.revenue || 0)));
    const niceMax = Math.ceil(maxVal / 1000000) * 1000000;

    // Horizontal gridlines & Y labels
    ctx.font = '600 11px Inter, sans-serif';
    ctx.textAlign = 'right';
    ctx.textBaseline = 'middle';

    const steps = 4;
    for (let i = 0; i <= steps; i++) {
      const y = pad.top + (plotH * i) / steps;
      const val = niceMax - (niceMax * i) / steps;

      ctx.strokeStyle = colors.grid;
      ctx.lineWidth = 1;
      ctx.beginPath();
      ctx.moveTo(pad.left, y);
      ctx.lineTo(width - pad.right, y);
      ctx.stroke();

      ctx.fillStyle = colors.text;
      ctx.fillText(formatShortVnd(val), pad.left - 8, y);
    }

    if (series.length === 0) return;

    const slotW = plotW / series.length;
    const barW = Math.min(44, slotW * 0.56);
    bars = [];

    series.forEach((point, idx) => {
      const rev = Number(point.revenue || 0);
      const barH = Math.max(rev > 0 ? 4 : 0, (rev / niceMax) * plotH);
      const x = pad.left + idx * slotW + (slotW - barW) / 2;
      const y = pad.top + plotH - barH;

      bars.push({ x, y, w: barW, h: barH, centerX: x + barW / 2, point });

      const grad = ctx.createLinearGradient(0, y, 0, pad.top + plotH);
      grad.addColorStop(0, idx === hoveredIdx ? colors.barHover : colors.barTop);
      grad.addColorStop(1, colors.barBottom);

      ctx.fillStyle = grad;
      const r = Math.min(8, barW / 2, barH);
      ctx.beginPath();
      ctx.moveTo(x, pad.top + plotH);
      ctx.lineTo(x, y + r);
      ctx.quadraticCurveTo(x, y, x + r, y);
      ctx.lineTo(x + barW - r, y);
      ctx.quadraticCurveTo(x + barW, y, x + barW, y + r);
      ctx.lineTo(x + barW, pad.top + plotH);
      ctx.closePath();
      ctx.fill();

      // X axis label
      ctx.fillStyle = colors.text;
      ctx.textAlign = 'center';
      ctx.textBaseline = 'top';
      ctx.fillText(point.label, x + barW / 2, pad.top + plotH + 10);
    });
  };

  canvas.addEventListener('mousemove', (e) => {
    const rect = canvas.getBoundingClientRect();
    const mx = e.clientX - rect.left;
    const found = bars.findIndex((b) => mx >= b.x - 8 && mx <= b.x + b.w + 8);
    if (found !== hoveredIdx) {
      hoveredIdx = found;
      draw();
    }
    if (tooltip) {
      if (found >= 0) {
        const b = bars[found];
        tooltip.innerHTML = `<div>${b.point.label}</div><div>${formatVnd(b.point.revenue)} (${b.point.orders} đơn)</div>`;
        tooltip.style.left = `${Math.min(Math.max(b.centerX, 65), rect.width - 65)}px`;
        tooltip.style.top = `${Math.max(b.y - 8, 36)}px`;
        tooltip.classList.add('is-visible');
      } else {
        tooltip.classList.remove('is-visible');
      }
    }
  });

  canvas.addEventListener('mouseleave', () => {
    hoveredIdx = -1;
    tooltip?.classList.remove('is-visible');
    draw();
  });

  document.querySelectorAll('[data-chart-range]').forEach((btn) => {
    btn.addEventListener('click', () => {
      activeKey = btn.dataset.chartRange;
      document.querySelectorAll('[data-chart-range]').forEach((b) => {
        b.classList.toggle('is-active', b === btn);
      });
      hoveredIdx = -1;
      draw();
    });
  });

  window.addEventListener('resize', draw);
  window.addEventListener('aura:theme-change', draw);
  draw();
}

/**
 * Admin Product Quick Create / Edit Modal
 */
function initAdminProductModal() {
  const modal = document.getElementById('admin-product-modal');
  const form = document.getElementById('admin-product-modal-form');
  const titleEl = document.getElementById('admin-modal-title');
  const submitBtn = document.getElementById('admin-modal-submit');
  if (!modal || !form) return;

  const openModal = () => {
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('no-scroll');
  };

  const closeModal = () => {
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('no-scroll');
  };

  document.addEventListener('click', (e) => {
    if (e.target.closest('[data-open-create-product]')) {
      e.preventDefault();
      form.action = '/admin/products';
      form.reset();
      form.querySelector('[name="image_url"]').value = '/assets/images/products/placeholder.svg';
      form.querySelector('[name="status"]').value = 'active';
      if (titleEl) titleEl.textContent = 'Thêm sản phẩm mới';
      if (submitBtn) submitBtn.textContent = 'Tạo sản phẩm';
      openModal();
      return;
    }

    const editBtn = e.target.closest('[data-open-edit-product]');
    if (editBtn) {
      e.preventDefault();
      try {
        const p = JSON.parse(editBtn.dataset.product || '{}');
        form.action = `/admin/products/${p.id}/update`;
        form.querySelector('[name="name"]').value = p.name || '';
        form.querySelector('[name="category_id"]').value = String(p.category_id || '');
        form.querySelector('[name="price"]').value = String(p.price || '');
        form.querySelector('[name="discount_price"]').value = p.discount_price !== null ? String(p.discount_price) : '';
        form.querySelector('[name="stock_quantity"]').value = String(p.stock_quantity ?? 0);
        form.querySelector('[name="status"]').value = p.status || 'active';
        form.querySelector('[name="image_url"]').value = p.image_url || '';
        form.querySelector('[name="description"]').value = p.description || '';
        if (titleEl) titleEl.textContent = `Chỉnh sửa #${p.id}`;
        if (submitBtn) submitBtn.textContent = 'Lưu thay đổi';
        openModal();
      } catch {
        // Fallback to full edit page link
        window.location.href = editBtn.getAttribute('href') || '/admin/products';
      }
      return;
    }

    if (e.target.closest('[data-close-modal]') || e.target === modal) {
      closeModal();
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal.classList.contains('is-open')) {
      closeModal();
    }
  });
}

/**
 * Admin Inline Stock & Discount Price Quick Save + Drag-Drop Image Upload Preview
 */
function initAdminInlineAndUpload() {
  document.addEventListener('click', async (e) => {
    const saveBtn = e.target.closest('[data-inline-save]');
    if (!saveBtn) return;

    const id = saveBtn.dataset.inlineSave;
    const row = saveBtn.closest('tr');
    const stock = Number(row?.querySelector('[data-inline-stock]')?.value ?? 0);
    const discount = row?.querySelector('[data-inline-discount]')?.value?.trim() ?? '';

    setButtonLoading(saveBtn, true, 'Lưu...');
    try {
      const res = await apiRequest(`/api/admin/products/${id}/quick-update`, {
        method: 'POST',
        body: { stock_quantity: stock, discount_price: discount },
      });
      showToast(res.message, 'success');
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      setButtonLoading(saveBtn, false);
    }
  });

  document.querySelectorAll('[data-upload-dropzone]').forEach((zone) => {
    const input = zone.querySelector('input[type="file"]');
    const label = zone.querySelector('[data-upload-filename]');
    if (!input) return;

    zone.addEventListener('click', () => input.click());
    input.addEventListener('change', () => {
      if (label && input.files?.length) {
        label.textContent =
          input.files.length === 1 ? `Đã chọn: ${input.files[0].name}` : `Đã chọn ${input.files.length} ảnh`;
      }
    });
    zone.addEventListener('dragover', (ev) => {
      ev.preventDefault();
      zone.classList.add('is-dragover');
    });
    zone.addEventListener('dragleave', () => zone.classList.remove('is-dragover'));
    zone.addEventListener('drop', (ev) => {
      ev.preventDefault();
      zone.classList.remove('is-dragover');
      if (ev.dataTransfer?.files?.length) {
        input.files = ev.dataTransfer.files;
        input.dispatchEvent(new Event('change'));
      }
    });
  });
}

document.addEventListener('DOMContentLoaded', () => {
  initRevenueChart();
  initAdminProductModal();
  initAdminInlineAndUpload();
});
