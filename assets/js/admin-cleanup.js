/**
 * SMCstylus DB Utils – Cleanup page script.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   GPL-2.0-or-later, see the LICENSE file
 * @link      https://github.com/smcstylus/wp-plugin-db-utils
 */

jQuery(document).ready(function($) {
  // Select elements
  const form = $('#smcstylus-cleanup-form');
  const messageBox = $('#smcstylus-cleanup-message');
  const submitBtn = form.find('button[type="submit"]');
  const spinner = submitBtn.find('.spinner-border');

  /**
   * Show Bootstrap alert
   * @param {string} type - success | warning | danger
   * @param {string} text - message text
   */
  function escapeHtml(text) {
    return $('<div>').text(text === null || text === undefined ? '' : String(text)).html();
  }

  function showMessage(type, text) {
    messageBox.html(`<div class="alert alert-${type} alert-dismissible fade show" role="alert">
      ${escapeHtml(text)}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>`);
  }

  /**
   * Update label counts
   * @param {object} counts - key=>value map of updated counts
   */
  function updateCounts(counts) {
    ['revisions', 'trash', 'drafts', 'spam'].forEach(function(key) {
      $('#' + key).next('label').text(SMCStylusCleanup.labels[key].replace('%d', Number(counts[key])));
    });
  }

  /**
   * Handle form submit
   */
  form.on('submit', function(e) {
    e.preventDefault();
    messageBox.html('');

    // Collect selected checkboxes
    const selected = form.find('input[name="cleanup_tasks[]"]:checked').map(function() {
      return $(this).val();
    }).get();

    if (selected.length === 0) {
      showMessage('warning', SMCStylusCleanup.noSelection);
      return;
    }

    // Deleting trashed posts or drafts is permanent: ask first and tell the server it was confirmed.
    const destructive = selected.indexOf('trash') !== -1 || selected.indexOf('drafts') !== -1;
    if (destructive && !window.confirm(SMCStylusCleanup.confirmDestructive)) {
      return;
    }

    // Disable button, show spinner
    submitBtn.prop('disabled', true);
    spinner.removeClass('d-none');

    // Perform AJAX request
    $.ajax({
      type: 'POST',
      url: SMCStylusCleanup.ajaxUrl,
      dataType: 'json',
      data: {
        action: 'smcstylus_db_utils_cleanup',
        nonce: SMCStylusCleanup.nonce,
        cleanup_tasks: selected,
        confirm_destructive: destructive ? 1 : 0
      }
    })
    .done(function(response) {
      if (response.success) {
        let html = '';

        if (response.data.messages.length) {
          response.data.messages.forEach(function(msg) {
            html += `<div class="alert alert-success alert-dismissible fade show" role="alert">
              ${escapeHtml(msg)}
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>`;
          });
        }

        if (response.data.errors.length) {
          response.data.errors.forEach(function(err) {
            html += `<div class="alert alert-warning alert-dismissible fade show" role="alert">
              ${escapeHtml(err)}
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>`;
          });
        }

        messageBox.html(html);

        // Update live counts in labels
        updateCounts(response.data.counts);
      } else {
        showMessage('danger', response.data.message || SMCStylusCleanup.genericError);
      }
    })
    .fail(function() {
      showMessage('danger', SMCStylusCleanup.genericError);
    })
    .always(function() {
      submitBtn.prop('disabled', false);
      spinner.addClass('d-none');
    });
  });
});
