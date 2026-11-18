/**
 * SMCstylus DB Utils – Orphaned Data page script.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   GPL-2.0-or-later, see the LICENSE file
 * @link      https://github.com/smcstylus/wp-plugin-db-utils
 */

(function($){
  'use strict';

  const container = $('#smcstylus-orphaned-container');
  const messages = $('#smcstylus-orphaned-messages');

  /**
   * Helper: show loading spinner
   */
  function showLoading() {
    container.html(`
      <div class="text-center">
        <div class="spinner-border text-primary" role="status">
          <span class="visually-hidden">Loading...</span>
        </div>
        <p class="mt-2">Loading orphaned data...</p>
      </div>
    `);
  }

  /**
   * Helper: show alert
   */
  function showAlert(type, lines) {
    // Every line is server or user data: escaped here, only the <br> separators are markup.
    const html = [].concat(lines).map(escapeHtml).join('<br>');
    messages.html(`
      <div class="alert alert-${type} alert-dismissible fade show" role="alert">
        ${html}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    `);
  }

  /**
   * Render fetched data
   */
  function renderData(data) {
    let html = `
      <div class="card-smc mb-4">
        <div class="card-header bg-primary text-white">
          Remove Orphaned Meta Data
        </div>
        <div class="card-body">
          <p>Orphaned meta data occurs when posts or users are deleted but their meta remains in the database. This tool removes those unused records. Take a backup first: deleted rows cannot be restored.</p>

          <ul class="list-group mb-3">
            <li class="list-group-item">
              <a data-bs-toggle="collapse" href="#postmetaDetails" role="button">
                Detected ${Number(data.count_postmeta)} orphaned postmeta entries (click to view)
              </a>
              <div class="collapse mt-2" id="postmetaDetails">
                ${renderTable(data.list_postmeta)}
              </div>
            </li>
            <li class="list-group-item">
              <a data-bs-toggle="collapse" href="#usermetaDetails" role="button">
                Detected ${Number(data.count_usermeta)} orphaned usermeta entries (click to view)
              </a>
              <div class="collapse mt-2" id="usermetaDetails">
                ${renderTable(data.list_usermeta)}
              </div>
            </li>
          </ul>

          <button type="button" id="smcstylus-clean-button" class="btn btn-danger"
                  data-postmeta="${Number(data.count_postmeta)}" data-usermeta="${Number(data.count_usermeta)}">
            Clean Orphaned Data
          </button>

          <p class="text-muted mt-3">
            Note: WooCommerce, WPML, Elementor, Yoast, and other protected meta keys will not be removed.
          </p>
        </div>
      </div>
    `;

    container.html(html);
  }

  /**
   * Render table of entries
   */
  function renderTable(list) {
    if (!list || list.length === 0) {
      return `<p class="text-muted">No entries found.</p>`;
    }

    let rows = list.map(item => `
      <tr>
        <td>${escapeHtml(item.id)}</td>
        <td>${escapeHtml(item.meta_key)}</td>
        <td>${escapeHtml(shorten(item.meta_value))}</td>
      </tr>
    `).join('');

    return `
      <div class="table-responsive">
        <table class="table table-striped table-bordered">
          <thead class="table-light">
            <tr>
              <th>ID</th>
              <th>Meta Key</th>
              <th>Meta Value</th>
            </tr>
          </thead>
          <tbody>
            ${rows}
          </tbody>
        </table>
      </div>
    `;
  }

  function shorten(val) {
    if (!val) return '';
    val = String(val);
    return val.length > 200 ? val.substring(0,197) + '...' : val;
  }

  function escapeHtml(text) {
    return $('<div>').text(text === null || text === undefined ? '' : String(text)).html();
  }

  /**
   * AJAX: fetch orphaned data
   */
  function fetchOrphaned() {
    showLoading();

    $.post(SMCStylusOrphaned.ajaxUrl, {
      action: 'smcstylus_fetch_orphaned',
      nonce: SMCStylusOrphaned.nonce
    })
    .done(function(resp){
      if (resp.success) {
        renderData(resp.data);
      } else {
        showAlert('danger', resp.data && resp.data.message ? resp.data.message : 'Error fetching data.');
      }
    })
    .fail(function(){
      showAlert('danger', 'AJAX request failed. Check console.');
    });
  }

  /**
   * AJAX: clean orphaned data
   */
  function cleanOrphaned() {
    showAlert('info', 'Cleaning orphaned data, please wait...');

    $.post(SMCStylusOrphaned.ajaxUrl, {
      action: 'smcstylus_clean_orphaned',
      nonce: SMCStylusOrphaned.nonce
    })
    .done(function(resp){
      if (resp.success) {
        let report = resp.data;
        let lines = [
          'Clean completed.',
          'Postmeta deleted: ' + Number(report.deleted_postmeta),
          'Usermeta deleted: ' + Number(report.deleted_usermeta)
        ];
        const left = Number(report.remaining_postmeta) + Number(report.remaining_usermeta);
        if (left > 0) {
          lines.push(left + ' orphaned rows remaining, run the cleaner again to continue.');
        }
        if (report.errors && report.errors.length) {
          lines.push('Errors:');
          lines = lines.concat(report.errors);
        }
        showAlert(report.errors && report.errors.length ? 'warning' : 'success', lines);
        fetchOrphaned();
      } else {
        showAlert('danger', resp.data && resp.data.message ? resp.data.message : 'Error during cleanup.');
      }
    })
    .fail(function(){
      showAlert('danger', 'AJAX request failed. Check console.');
    });
  }

  $(document).ready(function(){
    fetchOrphaned();

    $(document).on('click', '#smcstylus-clean-button', function(e){
      e.preventDefault();
      const $btn = $(this);
      const text = SMCStylusOrphaned.texts.confirm
        .replace('%1$s', Number($btn.data('postmeta')))
        .replace('%2$s', Number($btn.data('usermeta')));
      if (!window.confirm(text)) return;
      cleanOrphaned();
    });
  });

})(jQuery);
