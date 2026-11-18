<?php
/**
 * SMCstylus DB Utils – deactivation tasks.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   GPL-2.0-or-later, see the LICENSE file
 * @link      https://github.com/smcstylus/wp-plugin-db-utils
 * @package   SMCStylusDBUtils
 */

namespace SMCStylus\DBUtils;

defined( 'ABSPATH' ) || exit;

/**
 * Class Deactivator
 *
 * Handles plugin deactivation tasks
 *
 * @package SMCStylus\DBUtils
 */
class Deactivator {

	/**
	 * Deactivation hook
	 *
	 * @return void
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'smcstylus_db_utils_cron_event' );
	}
}
