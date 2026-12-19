/**
 * Aura Store — Core Fetch API, Formatting & Helper Utilities (Pure ES6+)
 */

export function getCsrfToken() {
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.getAttribute('content') || '' : '';
}

export function formatVnd(amount) {
  return new Intl.NumberFormat('vi-VN').format(Math.round(Number(amount || 0))) + ' ₫';
}

export function escapeHtml(value) {
  const div = document.createElement('div');
  div.textContent = String(value ?? '');
  return div.innerHTML;
}

export function setButtonLoading(button, isLoading, loadingLabel = 'Đang xử lý...') {
  if (!button) return;
  if (isLoading) {
    if (!button.dataset.originalHtml) {
      button.dataset.originalHtml = button.innerHTML;
    }
    button.disabled = true;
    button.classList.add('is-loading');
    button.innerHTML = `<span class="btn-spinner" aria-hidden="true"></span><span>${escapeHtml(loadingLabel)}</span>`;
  } else {
    button.disabled = false;
    button.classList.remove('is-loading');
    if (button.dataset.originalHtml) {
      button.innerHTML = button.dataset.originalHtml;
      delete button.dataset.originalHtml;
    }
  }
}

export async function apiRequest(url, options = {}) {
  const method = (options.method || 'GET').toUpperCase();
  const headers = {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    ...(options.headers || {}),
  };

  let body = options.body;
  if (method !== 'GET' && method !== 'HEAD') {
    headers['X-CSRF-TOKEN'] = getCsrfToken();
    if (body && typeof body === 'object' && !(body instanceof FormData)) {
      headers['Content-Type'] = 'application/json';
      body = JSON.stringify(body);
    }
  }

  const response = await fetch(url, {
    method,
    headers,
    body,
    credentials: 'same-origin',
  });

  const data = await response.json().catch(() => ({
    success: false,
    message: 'Phản hồi từ máy chủ không hợp lệ.',
  }));

  if (!response.ok || data.success === false) {
    const err = new Error(data.message || 'Đã có lỗi xảy ra.');
    err.errors = data.errors || {};
    throw err;
  }

  return data;
}

export function apiGet(url, options = {}) {
  return apiRequest(url, { ...options, method: 'GET' });
}

export function apiPost(url, body = {}, options = {}) {
  return apiRequest(url, { ...options, method: 'POST', body });
}
