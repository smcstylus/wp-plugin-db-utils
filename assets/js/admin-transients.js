/**
 * SMCstylus DB Utils – Transients page script.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   GPL-2.0-or-later, see the LICENSE file
 * @link      https://github.com/smcstylus/wp-plugin-db-utils
 */

jQuery(function($) {
  'use strict';

  const container = $('.smcstylus-db-utils-admin');
  const messages = $('#smcstylus-transients-messages');

  let expiredOffset = 0;
  let activeOffset = 0;

  // Helpers
  function showLoading(el) {
    el.html('<div class="text-center"><div class="spinner-border"></div><p class="mt-2">Loading...</p></div>');
  }

  function escapeHtml(text) {
    return $('<div>').text(text === null || text === undefined ? '' : String(text)).html();
  }

  function showAlert(type, text) {
    messages.html(`
      <div class="alert alert-${type} alert-dismissible fade show" role="alert">
        ${escapeHtml(text)}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    `);
  }

  // Load expired
  function loadExpired() {
    showLoading($('#smcstylus-expired-list'));

    $.post(SMCStylusTransients.ajaxUrl, {
      action: 'smcstylus_get_expired_transients',
      nonce: SMCStylusTransients.nonce,
      offset: expiredOffset
    })
    .done(res => {
      if (res.success) {
        renderExpired(res.data.items);
        expiredOffset += 50;
      } else {
        showAlert('danger', res.data.message);
      }
    })
    .fail(() => showAlert('danger', SMCStylusTransients.texts.error));
  }

  function renderExpired(items) {
    const list = $('#smcstylus-expired-list');
    if (expiredOffset === 0) list.empty();
    if (!items.length) {
      list.append('<p class="text-muted">No more expired transients.</p>');
      return;
    }
    items.forEach(item => list.append(`<div class="border-bottom py-1">${escapeHtml(item.option_name)}</div>`));
  }

  // Load active
  function loadActive() {
    showLoading($('#smcstylus-active-list'));

    $.post(SMCStylusTransients.ajaxUrl, {
      action: 'smcstylus_get_active_transients',
      nonce: SMCStylusTransients.nonce,
      offset: activeOffset
    })
    .done(res => {
      if (res.success) {
        renderActive(res.data.items);
        activeOffset += 50;
      } else {
        showAlert('danger', res.data.message);
      }
    })
    .fail(() => showAlert('danger', SMCStylusTransients.texts.error));
  }

  function renderActive(items) {
    const list = $('#smcstylus-active-list');
    if (activeOffset === 0) list.empty();
    if (!items.length) {
      list.append('<p class="text-muted">No more active transients.</p>');
      return;
    }
    items.forEach(item => list.append(`
      <div class="form-check">
        <input class="form-check-input" type="checkbox" value="${escapeHtml(item.option_id)}" id="transient-${escapeHtml(item.option_id)}">
        <label class="form-check-label" for="transient-${escapeHtml(item.option_id)}">${escapeHtml(item.option_name)}</label>
      </div>
    `));
  }

  // Remove expired
  $('#smcstylus-remove-expired').on('click', function() {
    if (!confirm(SMCStylusTransients.texts.confirmExpired)) return;

    $.post(SMCStylusTransients.ajaxUrl, {
      action: 'smcstylus_remove_expired',
      nonce: SMCStylusTransients.nonce
    })
    .done(res => {
      if (res.success) {
        showAlert('success', res.data.message);
        expiredOffset = 0;
        loadExpired();
      } else {
        showAlert('danger', res.data.message);
      }
    })
    .fail(() => showAlert('danger', SMCStylusTransients.texts.error));
  });

  // Remove active
  $('#smcstylus-remove-active').on('click', function() {
    const ids = [];
    $('#smcstylus-active-list input:checked').each(function() {
      ids.push($(this).val());
    });

    if (!ids.length) {
      showAlert('warning', 'No items selected.');
      return;
    }

    if (!confirm(SMCStylusTransients.texts.confirmActive)) return;

    $.post(SMCStylusTransients.ajaxUrl, {
      action: 'smcstylus_remove_active',
      nonce: SMCStylusTransients.nonce,
      ids
    })
    .done(res => {
      if (res.success) {
        showAlert('success', res.data.message);
        activeOffset = 0;
        loadActive();
      } else {
        showAlert('danger', res.data.message);
      }
    })
    .fail(() => showAlert('danger', SMCStylusTransients.texts.error));
  });

  // Remove all
  $('#smcstylus-remove-all').on('click', function() {
    if (!confirm(SMCStylusTransients.texts.confirmAll)) return;

    $.post(SMCStylusTransients.ajaxUrl, {
      action: 'smcstylus_remove_all',
      nonce: SMCStylusTransients.nonce
    })
    .done(res => {
      if (res.success) {
        showAlert('success', res.data.message);
        expiredOffset = 0;
        activeOffset = 0;
        loadExpired();
        loadActive();
      } else {
        showAlert('danger', res.data.message);
      }
    })
    .fail(() => showAlert('danger', SMCStylusTransients.texts.error));
  });

  // Load More buttons
  $('#smcstylus-load-more-expired').on('click', loadExpired);
  $('#smcstylus-load-more-active').on('click', loadActive);

  // Initial loads
  loadExpired();
  loadActive();
});
