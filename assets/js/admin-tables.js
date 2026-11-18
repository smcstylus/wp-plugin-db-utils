/**
 * SMCstylus DB Utils – Tables page script.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   GPL-2.0-or-later, see the LICENSE file
 * @link      https://github.com/smcstylus/wp-plugin-db-utils
 */

jQuery(document).ready(function($) {
  /**
   * Show a message alert
   */
  function escapeHtml(text) {
    return $('<div>').text(text === null || text === undefined ? '' : String(text)).html();
  }

  function showMessage(message, type = 'success') {
    const alertClass = {
      success: 'alert-success',
      error: 'alert-danger',
      info: 'alert-info',
      warning: 'alert-warning'
    }[type] || 'alert-info';

    const $alert = $(`
      <div class="alert ${alertClass} alert-dismissible fade show mt-3" role="alert">
        ${escapeHtml(message)}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    `);

    $('.smcstylus-db-utils-admin .card-body').first().prepend($alert);
  }

  /**
   * Show/hide spinner on a button
   */
  function setLoading($btn, loading) {
    if (loading) {
      $btn.prop('disabled', true);
      $btn.data('original-html', $btn.html());
      $btn.html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Please wait...');
    } else {
      $btn.prop('disabled', false);
      $btn.html($btn.data('original-html'));
    }
  }

  /**
   * Handle Optimize / Repair button click
   */
  $('.smcstylus-db-utils-admin').on('click', '.smc-optimize-btn, .smc-repair-btn', function(e) {
    e.preventDefault();

    const $btn = $(this);
    const table = $btn.data('table');
    const action = $btn.hasClass('smc-optimize-btn') ? 'smcstylus_optimize_table' : 'smcstylus_repair_table';

    if (!table) {
      showMessage('Invalid table selected.', 'error');
      return;
    }

    setLoading($btn, true);

    $.post(SMCStylusTables.ajaxUrl, {
      action,
      nonce: SMCStylusTables.nonce,
      table
    })
    .done(function(resp) {
      if (resp.success) {
        showMessage(resp.data.message, 'success');
        refreshTableRow(table);
      } else {
        showMessage(resp.data.message || SMCStylusTables.texts.error, 'error');
      }
    })
    .fail(function() {
      showMessage(SMCStylusTables.texts.error, 'error');
    })
    .always(function() {
      setLoading($btn, false);
    });
  });

  /**
   * Refresh a single table row from DB
   */
function refreshTableRow(table) {
  $.post(SMCStylusTables.ajaxUrl, {
    action: 'smcstylus_refresh_table_status',
    nonce: SMCStylusTables.nonce,
    table
  })
  .done(function(resp) {
    if (resp.success) {
      const data = resp.data;

      // Escape table name for CSS selectors
      const safeId = CSS.escape(data.table);

      // Overhead cell
      $(`#overhead-${safeId}`).text(data.overhead);

      // Optimize button
      const $optBtn = $(`#optimize-${safeId}`);
      if (data.overheadRaw === 0) {
        $optBtn.hide();
      } else {
        $optBtn.show();
      }
    }
  });
}

});
