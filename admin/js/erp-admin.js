/**
 * Indo School ERP — Admin JavaScript
 * Core UI interactions, AJAX, and helpers.
 */

/* global iserpData, jQuery, Chart, flatpickr */

(function ($) {
  'use strict';

  // ── Namespace ──────────────────────────────────────────────
  window.ISERP = window.ISERP || {};

  const ISERP = window.ISERP;
  const ajaxUrl = iserpData.ajaxUrl;
  const nonce   = iserpData.nonce;

  // ── Sidebar Toggle ─────────────────────────────────────────
  ISERP.initSidebar = function () {
    const app    = document.getElementById('iserp-app');
    const toggle = document.getElementById('sidebar-toggle');
    const sidebar = document.getElementById('iserp-sidebar');

    if (!toggle || !app) return;

    toggle.addEventListener('click', function () {
      if (window.innerWidth <= 768) {
        sidebar.classList.toggle('mobile-open');
      } else {
        app.classList.toggle('sidebar-collapsed');
        localStorage.setItem('iserp_sidebar_collapsed', app.classList.contains('sidebar-collapsed') ? '1' : '0');
      }
    });

    // Restore sidebar state.
    if (localStorage.getItem('iserp_sidebar_collapsed') === '1' && window.innerWidth > 768) {
      app.classList.add('sidebar-collapsed');
    }

    // Mobile overlay click to close.
    document.addEventListener('click', function (e) {
      if (window.innerWidth <= 768 && sidebar && sidebar.classList.contains('mobile-open')) {
        if (!sidebar.contains(e.target) && e.target !== toggle && !toggle.contains(e.target)) {
          sidebar.classList.remove('mobile-open');
        }
      }
    });
  };

  // ── Dropdown Menus ────────────────────────────────────────
  ISERP.initDropdowns = function () {
    // User menu.
    const userBtn  = document.getElementById('user-menu-btn');
    const userDrop = document.getElementById('user-dropdown');
    const notifBtn = document.getElementById('notif-btn');
    const notifDrop = document.getElementById('notif-dropdown');

    function closeAll () {
      userDrop && userDrop.classList.remove('open');
      notifDrop && notifDrop.classList.remove('open');
    }

    userBtn && userBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      notifDrop && notifDrop.classList.remove('open');
      userDrop && userDrop.classList.toggle('open');
    });

    notifBtn && notifBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      userDrop && userDrop.classList.remove('open');
      notifDrop && notifDrop.classList.toggle('open');
      ISERP.loadNotifications();
    });

    document.addEventListener('click', closeAll);
  };

  // ── Load Dashboard Notifications ──────────────────────────
  ISERP.loadNotifications = function () {
    $.post(ajaxUrl, { action: 'iserp_get_notifications', nonce }, function (res) {
      if (res.success && res.data) {
        const list  = document.getElementById('notif-list');
        const badge = document.getElementById('notif-badge');
        const items = res.data.notifications || [];

        badge.textContent = items.length;
        badge.style.display = items.length ? 'flex' : 'none';

        if (!items.length) {
          list.innerHTML = '<p class="notif-empty">No new notifications</p>';
          return;
        }

        list.innerHTML = items.map(n => `
          <div class="notif-item" style="padding:10px 16px;border-bottom:1px solid var(--border-color);font-size:12.5px;">
            <strong>${escHtml(n.title)}</strong>
            <div style="color:var(--text-muted);margin-top:2px;">${escHtml(n.message)}</div>
          </div>
        `).join('');
      }
    });
  };

  // ── Toast Notifications ───────────────────────────────────
  ISERP.toast = function (message, type = 'info', duration = 4000) {
    let container = document.getElementById('iserp-toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'iserp-toast-container';
      document.body.appendChild(container);
    }

    const icons = { success: '✅', error: '❌', warning: '⚠️', info: 'ℹ️' };

    const toast = document.createElement('div');
    toast.className = `iserp-toast toast-${type}`;
    toast.innerHTML = `<span>${icons[type] || icons.info}</span><span>${escHtml(message)}</span>`;
    container.appendChild(toast);

    setTimeout(function () {
      toast.style.opacity = '0';
      toast.style.transform = 'translateX(100%)';
      toast.style.transition = 'all .3s ease';
      setTimeout(() => toast.remove(), 300);
    }, duration);
  };

  // ── AJAX Helper ───────────────────────────────────────────
  ISERP.ajax = function (action, data = {}, onSuccess, onError) {
    data.action = action;
    data.nonce  = nonce;

    return $.ajax({
      url:    ajaxUrl,
      method: 'POST',
      data,
      success: function (res) {
        if (res.success) {
          onSuccess && onSuccess(res.data);
        } else {
          const msg = res.data?.message || 'An error occurred.';
          ISERP.toast(msg, 'error');
          onError && onError(msg);
        }
      },
      error: function (xhr) {
        const msg = 'Server error: ' + xhr.status;
        ISERP.toast(msg, 'error');
        onError && onError(msg);
      },
    });
  };

  // ── Form AJAX Submission ──────────────────────────────────
  ISERP.initForms = function () {
    $(document).on('submit', '.iserp-ajax-form', function (e) {
      e.preventDefault();

      const form   = $(this);
      const action = form.data('action');
      const btn    = form.find('[type="submit"]');
      const origText = btn.html();

      btn.prop('disabled', true).html('<span class="iserp-spinner"></span> Saving…');

      const formData = new FormData(this);
      formData.append('action', action);
      formData.append('nonce', nonce);

      $.ajax({
        url:         ajaxUrl,
        method:      'POST',
        data:        formData,
        processData: false,
        contentType: false,
        success: function (res) {
          btn.prop('disabled', false).html(origText);
          if (res.success) {
            ISERP.toast(res.data?.message || 'Saved successfully!', 'success');
            if (res.data?.redirect) {
              setTimeout(() => { window.location.href = res.data.redirect; }, 1000);
            }
            if (res.data?.reload) {
              setTimeout(() => location.reload(), 800);
            }
          } else {
            ISERP.toast(res.data?.message || 'Error saving. Please try again.', 'error');
          }
        },
        error: function () {
          btn.prop('disabled', false).html(origText);
          ISERP.toast('Server error. Please try again.', 'error');
        },
      });
    });
  };

  // ── Delete Confirmation ───────────────────────────────────
  ISERP.initDeleteButtons = function () {
    $(document).on('click', '.iserp-delete-btn', function (e) {
      e.preventDefault();

      const btn    = $(this);
      const action = btn.data('action');
      const id     = btn.data('id');
      const label  = btn.data('label') || 'this record';

      if (!confirm(`Are you sure you want to delete ${label}? This cannot be undone.`)) return;

      btn.prop('disabled', true).html('Deleting…');

      ISERP.ajax(action, { id }, function () {
        ISERP.toast('Deleted successfully.', 'success');
        const row = btn.closest('tr');
        if (row.length) {
          row.fadeOut(300, () => row.remove());
        } else {
          location.reload();
        }
      });
    });
  };

  // ── Select2 Init ──────────────────────────────────────────
  ISERP.initSelect2 = function () {
    if (typeof $.fn.select2 === 'undefined') return;

    $('.iserp-select2').select2({
      width: '100%',
      dropdownAutoWidth: true,
      theme: 'default',
    });
  };

  // ── Flatpickr Date Pickers ────────────────────────────────
  ISERP.initDatePickers = function () {
    if (typeof flatpickr === 'undefined') return;

    document.querySelectorAll('.iserp-datepicker').forEach(el => {
      flatpickr(el, {
        dateFormat: 'Y-m-d',
        allowInput: true,
      });
    });

    document.querySelectorAll('.iserp-datepicker-display').forEach(el => {
      flatpickr(el, {
        dateFormat: 'd/m/Y',
        allowInput: true,
      });
    });

    document.querySelectorAll('.iserp-monthpicker').forEach(el => {
      flatpickr(el, {
        dateFormat: 'Y-m',
        plugins: [],
        allowInput: true,
      });
    });
  };

  // ── Tab Routing ───────────────────────────────────────────
  ISERP.initTabs = function () {
    // Tabs that are anchors with ?tab= param are handled server-side.
    // Client-side tabs (data-tab) handled here.
    $(document).on('click', '[data-tab-target]', function (e) {
      e.preventDefault();
      const target = $(this).data('tab-target');

      $(this).closest('.iserp-tabs').find('.iserp-tab').removeClass('active');
      $(this).addClass('active');

      $('.iserp-tab-panel').removeClass('active').hide();
      $('#' + target).addClass('active').show();
    });
  };

  // ── Inline Edit ───────────────────────────────────────────
  ISERP.initInlineEdit = function () {
    $(document).on('click', '.inline-edit-trigger', function () {
      const field = $(this).data('field');
      const val   = $(this).data('val');
      const id    = $(this).data('id');

      $(this).replaceWith(
        `<input class="form-control inline-edit-input" style="display:inline;width:auto" 
                data-field="${escHtml(field)}" data-id="${escHtml(id)}" 
                value="${escHtml(val)}" />`
      );
    });

    $(document).on('blur', '.inline-edit-input', function () {
      const field = $(this).data('field');
      const id    = $(this).data('id');
      const val   = $(this).val();

      ISERP.ajax('iserp_inline_edit', { field, id, value: val }, function () {
        ISERP.toast('Updated!', 'success');
      });
    });
  };

  // ── Photo Upload Preview ──────────────────────────────────
  ISERP.initPhotoUpload = function () {
    $(document).on('change', '#student_photo, #teacher_photo', function () {
      const file = this.files[0];
      if (!file) return;

      if (!file.type.match(/^image\//)) {
        ISERP.toast('Please select a valid image file.', 'error');
        this.value = '';
        return;
      }

      const reader = new FileReader();
      reader.onload = function (e) {
        $('#photo-preview').attr('src', e.target.result).show();
      };
      reader.readAsDataURL(file);
    });
  };

  // ── Dependency: Section on Class Change ──────────────────
  ISERP.initClassSectionChain = function () {
    $(document).on('change', '.iserp-class-select', function () {
      const classId     = $(this).val();
      const sectionSel  = $(this).data('section-target') || '.iserp-section-select';
      const $sec        = $(sectionSel);

      if (!classId) { $sec.html('<option value="">— Select Section —</option>'); return; }

      $sec.html('<option>Loading…</option>');

      ISERP.ajax('iserp_get_sections', { class_id: classId }, function (data) {
        let opts = '<option value="">— All Sections —</option>';
        (data.sections || []).forEach(s => {
          opts += `<option value="${s.id}">${escHtml(s.name)}</option>`;
        });
        $sec.html(opts);

        if (typeof $.fn.select2 !== 'undefined' && $sec.hasClass('iserp-select2')) {
          $sec.trigger('change');
        }
      });
    });
  };

  // ── Search with Debounce ──────────────────────────────────
  ISERP.initLiveSearch = function () {
    let debounce;
    $(document).on('keyup', '.iserp-live-search', function () {
      const input  = $(this);
      const target = input.data('target') || '#iserp-search-results';
      const action = input.data('action');

      clearTimeout(debounce);
      debounce = setTimeout(function () {
        const q = input.val();
        if (q.length < 2) { $(target).html(''); return; }

        ISERP.ajax(action, { q }, function (data) {
          $(target).html(data.html || '');
        });
      }, 300);
    });
  };

  // ── Confirmation Modal ────────────────────────────────────
  ISERP.confirm = function (message, onConfirm) {
    const overlay = $(`
      <div class="iserp-modal-overlay" id="iserp-confirm-overlay">
        <div class="iserp-modal" style="max-width:420px">
          <div class="iserp-modal-header"><h3>⚠️ Confirm</h3></div>
          <div class="iserp-modal-body"><p style="margin:0">${escHtml(message)}</p></div>
          <div class="iserp-modal-footer">
            <button class="iserp-btn btn-secondary" id="confirm-cancel">Cancel</button>
            <button class="iserp-btn btn-danger" id="confirm-ok">Confirm</button>
          </div>
        </div>
      </div>
    `);

    $('body').append(overlay);

    overlay.find('#confirm-ok').on('click', function () {
      overlay.remove();
      onConfirm();
    });

    overlay.find('#confirm-cancel').on('click', function () { overlay.remove(); });
    overlay.on('click', function (e) { if ($(e.target).is(overlay)) overlay.remove(); });
  };

  // ── Print ─────────────────────────────────────────────────
  ISERP.printEl = function (selector) {
    const content = $(selector).html();
    const win = window.open('', '_blank', 'width=800,height=600');
    win.document.write(`
      <!DOCTYPE html><html><head>
      <link rel="stylesheet" href="${iserpData.pluginUrl || ''}admin/css/erp-admin.css">
      <style>body{padding:20px} .no-print{display:none}</style>
      </head><body>${content}</body></html>
    `);
    win.document.close();
    win.focus();
    win.print();
    win.close();
  };

  // ── Escape HTML ───────────────────────────────────────────
  function escHtml (str) {
    const div = document.createElement('div');
    div.appendChild(document.createTextNode(String(str)));
    return div.innerHTML;
  }

  window.iserpEscHtml = escHtml;

  // ── Init on DOM Ready ─────────────────────────────────────
  $(function () {
    ISERP.initSidebar();
    ISERP.initDropdowns();
    ISERP.initForms();
    ISERP.initDeleteButtons();
    ISERP.initSelect2();
    ISERP.initDatePickers();
    ISERP.initTabs();
    ISERP.initInlineEdit();
    ISERP.initPhotoUpload();
    ISERP.initClassSectionChain();
    ISERP.initLiveSearch();

    // Close dropdowns on Escape key.
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        document.querySelectorAll('.user-dropdown, .iserp-notif-dropdown')
          .forEach(el => el.classList.remove('open'));
        document.querySelectorAll('#iserp-confirm-overlay').forEach(el => el.remove());
      }
    });
  });

}(jQuery));
