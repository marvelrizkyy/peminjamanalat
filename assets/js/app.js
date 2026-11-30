/**
 * Core UI behaviors:
 * - Dark mode 2-state toggle synced with <meta name="color-scheme"> and localStorage
 * - Collapsible desktop sidebar & native <dialog> mobile navigation drawer
 * - Native <dialog> light-dismiss fallback & clean close state
 * - Accessible popover="manual" toast stack
 * - Non-intrusive form validation (blur + input clear + submit focus routing)
 * - Password visibility toggles
 */
(function () {
  'use strict';

  /* ========================================================================
     1. THEME / DARK MODE TOGGLE (Default Retro Cream Light, optional Dark Terminal)
     ======================================================================== */
  const metaColorScheme = document.querySelector('meta[name="color-scheme"]');
  const themeButtons = document.querySelectorAll('[data-theme-toggle]');

  function getRenderedScheme() {
    let stored = null;
    try {
      stored = localStorage.getItem('color-scheme');
    } catch (e) {}
    return stored === 'dark' ? 'dark' : 'light';
  }

  function syncThemeUI() {
    const rendered = getRenderedScheme();
    themeButtons.forEach((btn) => {
      const nextLabel = rendered === 'dark' ? 'Kembali ke tema Retro Cream' : 'Aktifkan mode Terminal Gelap';
      btn.setAttribute('aria-label', nextLabel);
      btn.setAttribute('title', nextLabel);
    });
    document.dispatchEvent(new CustomEvent('theme:changed', { detail: { scheme: rendered } }));
  }

  themeButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const current = getRenderedScheme();
      const target = current === 'dark' ? 'light' : 'dark';

      try {
        if (target === 'dark') {
          localStorage.setItem('color-scheme', 'dark');
        } else {
          localStorage.removeItem('color-scheme');
        }
      } catch (e) {}

      if (metaColorScheme) {
        metaColorScheme.content = target;
      }
      syncThemeUI();
    });
  });

  window.addEventListener('storage', (e) => {
    if (e.key === 'color-scheme' && metaColorScheme) {
      metaColorScheme.content = e.newValue === 'dark' ? 'dark' : 'light';
      syncThemeUI();
    }
  });
  syncThemeUI();

  /* ========================================================================
     2. SIDEBAR COLLAPSE (DESKTOP) & NAVIGATION DRAWER (MOBILE <dialog>)
     ======================================================================== */
  const appShell = document.getElementById('app-shell');
  const collapseBtn = document.getElementById('sidebar-collapse-btn');

  if (appShell && collapseBtn) {
    try {
      if (localStorage.getItem('sidebar-collapsed') === '1') {
        appShell.classList.add('is-collapsed');
        collapseBtn.setAttribute('aria-expanded', 'false');
      }
    } catch (e) {}

    collapseBtn.addEventListener('click', () => {
      const collapsed = appShell.classList.toggle('is-collapsed');
      collapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
      try {
        localStorage.setItem('sidebar-collapsed', collapsed ? '1' : '0');
      } catch (e) {}
    });
  }

  const mobileDrawer = document.getElementById('mobile-drawer');
  const drawerOpenBtn = document.getElementById('drawer-open-btn');
  const drawerCloseBtn = document.getElementById('drawer-close-btn');

  if (mobileDrawer && drawerOpenBtn) {
    const panel = mobileDrawer.querySelector('.mobile-drawer-panel');
    drawerOpenBtn.addEventListener('click', () => {
      mobileDrawer.showModal();
      drawerOpenBtn.setAttribute('aria-expanded', 'true');
    });

    const closeDrawer = () => {
      if (mobileDrawer.open) {
        mobileDrawer.close();
        drawerOpenBtn.setAttribute('aria-expanded', 'false');
      }
    };

    if (drawerCloseBtn) {
      drawerCloseBtn.addEventListener('click', closeDrawer);
    }

    mobileDrawer.addEventListener('click', (e) => {
      if (panel && !panel.contains(e.target)) {
        closeDrawer();
      }
    });

    mobileDrawer.addEventListener('close', () => {
      drawerOpenBtn.setAttribute('aria-expanded', 'false');
    });
  }

  /* ========================================================================
     3. DIALOG MANAGEMENT & LIGHT-DISMISS FALLBACK
     ======================================================================== */
  function initDialogs() {
    const dialogs = document.querySelectorAll('dialog.app-modal');
    const supportsClosedBy = 'closedBy' in HTMLDialogElement.prototype;

    dialogs.forEach((dialog) => {
      dialog.addEventListener('close', () => {
        dialog.returnValue = '';
      });

      if (!supportsClosedBy && dialog.getAttribute('closedby') === 'any') {
        const outside = (e) => {
          const r = dialog.getBoundingClientRect();
          return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        let pressedOutside = false;
        dialog.addEventListener('pointerdown', (e) => {
          pressedOutside = outside(e);
        });
        dialog.addEventListener('pointerup', (e) => {
          if (pressedOutside && outside(e)) {
            dialog.close();
          }
        });
      }
    });

    // Fallback untuk button [command="show-modal"] / [command="close"] pada browser tanpa Invoker Commands
    if (!('commandForElement' in HTMLButtonElement.prototype)) {
      document.addEventListener('click', (e) => {
        const btn = e.target.closest('button[command][commandfor]');
        if (!btn) return;
        const target = document.getElementById(btn.getAttribute('commandfor'));
        if (!target || target.tagName !== 'DIALOG') return;
        const cmd = btn.getAttribute('command');
        if (cmd === 'show-modal' && !target.open) target.showModal();
        if (cmd === 'close' && target.open) target.close();
      });
    }

    // Standard close buttons via data-dialog-close
    document.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-dialog-close]');
      if (!btn) return;
      const dlg = btn.closest('dialog');
      if (dlg && dlg.open) {
        dlg.close();
      }
    });
  }

  initDialogs();

  /* ========================================================================
     4. ACCESSIBLE TOAST NOTIFICATIONS (popover="manual")
     ======================================================================== */
  const toastRegion = document.getElementById('toast-region');
  const toastSr = document.getElementById('toast-sr');
  const supportsPopover = Object.hasOwn(HTMLElement.prototype, 'popover');

  function showToast(type, message, durationMs = 5200) {
    if (!toastRegion) return;

    const toast = document.createElement('div');
    toast.className = `toast-item toast-${type || 'info'}`;
    if (supportsPopover) {
      toast.setAttribute('popover', 'manual');
    }

    const iconWrap = document.createElement('span');
    iconWrap.className = 'toast-icon';
    iconWrap.setAttribute('aria-hidden', 'true');
    iconWrap.innerHTML =
      type === 'success'
        ? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#2EAD79" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>'
        : type === 'error'
          ? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#E05B5B" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>'
          : '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#087F78" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>';

    const body = document.createElement('div');
    body.className = 'toast-body';
    body.textContent = message;

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'toast-close';
    closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
    closeBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';

    toast.append(iconWrap, body, closeBtn);
    toastRegion.appendChild(toast);

    const dismiss = () => {
      if (supportsPopover && toast.matches(':popover-open')) {
        try { toast.hidePopover(); } catch (e) {}
      }
      toast.remove();
    };

    closeBtn.addEventListener('click', dismiss);

    if (supportsPopover) {
      try { toast.showPopover(); } catch (e) {}
    }

    if (toastSr) {
      toastSr.textContent = message;
    }

    let timer = null;
    const startTimer = () => {
      if (durationMs > 0) {
        timer = window.setTimeout(dismiss, durationMs);
      }
    };
    const pauseTimer = () => {
      if (timer) {
        clearTimeout(timer);
        timer = null;
      }
    };

    toast.addEventListener('mouseenter', pauseTimer);
    toast.addEventListener('mouseleave', startTimer);
    toast.addEventListener('focusin', pauseTimer);
    toast.addEventListener('focusout', startTimer);
    startTimer();
  }

  // Render server-side flash messages embedded in JSON script tag
  const flashScript = document.getElementById('initial-flashes');
  if (flashScript) {
    try {
      const items = JSON.parse(flashScript.textContent || '[]');
      items.forEach((f) => showToast(f.type, f.message));
    } catch (e) {}
  }

  /* ========================================================================
     5. PASSWORD TOGGLE & FORM VALIDATION & DOUBLE-SUBMIT GUARD
     ======================================================================== */
  document.addEventListener('click', (e) => {
    const toggleBtn = e.target.closest('[data-toggle-password]');
    if (!toggleBtn) return;
    const input = document.getElementById(toggleBtn.getAttribute('data-toggle-password'));
    if (!input) return;
    const isVisible = input.type === 'text';
    input.type = isVisible ? 'password' : 'text';
    toggleBtn.setAttribute('aria-pressed', isVisible ? 'false' : 'true');
    toggleBtn.setAttribute('aria-label', isVisible ? 'Tampilkan password' : 'Sembunyikan password');
  });

  document.querySelectorAll('form[data-validate]').forEach((form) => {
    const controls = form.querySelectorAll('input, select, textarea');

    controls.forEach((ctrl) => {
      ctrl.addEventListener('blur', () => {
        if (ctrl.value !== '' || ctrl.dataset.touched === '1') {
          const valid = ctrl.checkValidity();
          ctrl.setAttribute('aria-invalid', valid ? 'false' : 'true');
        }
      });

      ctrl.addEventListener('input', () => {
        ctrl.dataset.touched = '1';
        ctrl.setAttribute('aria-invalid', 'false');
      });
    });

    form.addEventListener('submit', (e) => {
      if (!form.checkValidity()) {
        e.preventDefault();
        const firstInvalid = form.querySelector(':invalid');
        controls.forEach((ctrl) => {
          if (!ctrl.checkValidity()) {
            ctrl.setAttribute('aria-invalid', 'true');
          }
        });
        if (firstInvalid) {
          firstInvalid.focus();
          firstInvalid.reportValidity();
        }
        return;
      }
      const submitBtn = form.querySelector('button[type="submit"]:not([formnovalidate])');
      if (submitBtn) {
        submitBtn.classList.add('is-loading');
      }
    });
  });

  /* ========================================================================
     6. CONFIRM MODAL HELPER (reusable untuk hapus / aksi konfirmasi)
     ======================================================================== */
  const confirmModal = document.getElementById('global-confirm-modal');
  if (confirmModal) {
    const titleEl = document.getElementById('confirm-modal-title');
    const msgEl = document.getElementById('confirm-modal-message');
    const formEl = document.getElementById('confirm-modal-form');
    const actionBtn = document.getElementById('confirm-modal-submit');
    const payloadContainer = document.getElementById('confirm-modal-payload');

    document.addEventListener('click', (e) => {
      const trigger = e.target.closest('[data-confirm-action]');
      if (!trigger) return;

      titleEl.textContent = trigger.getAttribute('data-confirm-title') || 'Konfirmasi Tindakan';
      msgEl.textContent = trigger.getAttribute('data-confirm-message') || 'Apakah Anda yakin ingin melanjutkan?';
      formEl.setAttribute('action', trigger.getAttribute('data-confirm-action') || '');

      const variant = trigger.getAttribute('data-confirm-variant') || 'danger';
      actionBtn.className = `btn btn-${variant}`;
      actionBtn.textContent = trigger.getAttribute('data-confirm-label') || 'Ya, Lanjutkan';

      payloadContainer.innerHTML = '';
      const rawPayload = trigger.getAttribute('data-confirm-fields');
      if (rawPayload) {
        try {
          const obj = JSON.parse(rawPayload);
          Object.entries(obj).forEach(([k, v]) => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = k;
            inp.value = String(v);
            payloadContainer.appendChild(inp);
          });
        } catch (err) {}
      }

      confirmModal.showModal();
    });
  }

  /* ========================================================================
     7. POPOVER MENU POLYFILL FALLBACK (jika browser tidak mendukung popover)
     ======================================================================== */
  if (!supportsPopover) {
    document.addEventListener('click', (e) => {
      const trigger = e.target.closest('[popovertarget]');
      if (trigger) {
        const target = document.getElementById(trigger.getAttribute('popovertarget'));
        if (target) {
          target.classList.toggle(':popover-open');
        }
        return;
      }
      document.querySelectorAll('[popover].\\:popover-open').forEach((el) => {
        if (!el.contains(e.target)) el.classList.remove(':popover-open');
      });
    });
  }

  window.SimpatiUI = {
    showToast,
    getRenderedScheme,
    escapeHtml(str) {
      const div = document.createElement('div');
      div.textContent = str == null ? '' : String(str);
      return div.innerHTML;
    },
  };

  /* ========================================================================
     8. FILTER LIST CEPAT PADA KARTU DASHBOARD
     ======================================================================== */
  document.querySelectorAll('[data-list-filter]').forEach((input) => {
    const targetSel = input.getAttribute('data-list-filter');
    const listEl = targetSel ? document.querySelector(targetSel) : null;
    if (!listEl) return;
    input.addEventListener('input', () => {
      const term = input.value.trim().toLowerCase();
      listEl.querySelectorAll('[data-filter-text]').forEach((item) => {
        const haystack = (item.getAttribute('data-filter-text') || '').toLowerCase();
        item.hidden = term !== '' && !haystack.includes(term);
      });
    });
  });
})();
