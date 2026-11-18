/**
 * SMCstylus DB Utils – shared admin script.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   GPL-2.0-or-later, see the LICENSE file
 * @link      https://github.com/smcstylus/wp-plugin-db-utils
 */

(function($){
  'use strict';

  $(document).ready(function(){
    // Dismissible notices
    $('.notice.is-dismissible').on('click', '.notice-dismiss', function(){
      $(this).closest('.notice').fadeOut();
    });
  });
})(jQuery);
