/**
 * Ruu Arts Admin Panel Interactive Engine
 */

document.addEventListener('DOMContentLoaded', () => {
  // 1. Mobile Sidebar Toggle
  const hamburger = document.getElementById('adminHamburger');
  const sidebar = document.getElementById('adminSidebar');

  if (hamburger && sidebar) {
    hamburger.addEventListener('click', () => {
      sidebar.classList.toggle('open');
    });

    // Close when clicking outside on mobile
    document.addEventListener('click', (e) => {
      if (window.innerWidth <= 900 && sidebar.classList.contains('open')) {
        if (!sidebar.contains(e.target) && !hamburger.contains(e.target)) {
          sidebar.classList.remove('open');
        }
      }
    });
  }

  // 2. Escape key closes any active modal
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      const activeModal = document.querySelector('.modal-backdrop.active');
      if (activeModal) {
        activeModal.classList.remove('active');
        document.body.style.overflow = '';
      }
    }
  });
});

/**
 * Shows an elegant toast notification using safe DOM text nodes (XSS-safe)
 * @param {string} message
 * @param {'success'|'error'|'info'} type
 */
function showToast(message, type = 'info') {
  const container = document.getElementById('toastContainer');
  if (!container) return;

  const toast = document.createElement('div');
  const safeType = ['success', 'error', 'info'].includes(type) ? type : 'info';
  toast.className = `toast toast--${safeType}`;

  const icon = safeType === 'success'
    ? '✓'
    : (safeType === 'error' ? '✕' : 'ℹ');

  const iconEl = document.createElement('span');
  iconEl.style.fontWeight = '700';
  iconEl.style.color = 'var(--clr-gold)';
  iconEl.textContent = icon;

  const msgEl = document.createElement('span');
  msgEl.textContent = String(message ?? '');

  toast.appendChild(iconEl);
  toast.appendChild(msgEl);
  container.appendChild(toast);

  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transform = 'translateY(10px)';
    toast.style.transition = 'all 0.3s ease';
    setTimeout(() => toast.remove(), 300);
  }, 4000);
}

/**
 * Opens a modal window by ID
 */
function openModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
  }
}

/**
 * Closes a modal window by ID
 */
function closeModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.remove('active');
    document.body.style.overflow = '';
  }
}

/**
 * Helper to perform authenticated API calls with CSRF token.
 * Supports both:
 *   apiRequest(url, 'POST', payload)
 *   apiRequest(url, payloadObject)  // defaults to POST
 */
async function apiRequest(url, methodOrData = 'GET', maybeData = null) {
  let method = 'GET';
  let data = maybeData;

  if (typeof methodOrData === 'string') {
    method = methodOrData.toUpperCase();
  } else if (methodOrData && typeof methodOrData === 'object') {
    method = 'POST';
    data = methodOrData;
  }

  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

  const headers = {
    'X-CSRF-Token': csrfToken
  };

  const options = {
    method,
    headers,
    credentials: 'same-origin'
  };

  if (data) {
    if (data instanceof FormData) {
      data.append('csrf_token', csrfToken);
      options.body = data;
    } else {
      headers['Content-Type'] = 'application/json';
      const payload = Object.assign({}, data, { csrf_token: csrfToken });
      options.body = JSON.stringify(payload);
    }
  }

  try {
    const res = await fetch(url, options);
    if (res.status === 401) {
      showToast('Session expired. Redirecting to sign in...', 'error');
      setTimeout(() => {
        window.location.href = 'login.php?error=session_expired';
      }, 900);
      return { success: false, error: 'Unauthorized or session expired.' };
    }
    const json = await res.json();
    return json;
  } catch (err) {
    console.error('API Request failed:', err);
    return { success: false, error: 'Network communication failure.' };
  }
}
