<?php
/**
 * SMCstylus DB Utils – activation: creates the log table.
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
 * Class Activator
 *
 * Handles plugin activation tasks
 *
 * @package SMCStylus\DBUtils
 */
class Activator {

	/**
	 * Activation hook: creates the log table. Nothing is scheduled until the schedule is enabled in Settings.
	 *
	 * @return void
	 */
	public static function activate() {
		self::create_tables();
		update_option( 'smcstylus_db_utils_db_version', SMCSTYLUS_DB_UTILS_VERSION );
	}

	/**
	 * Re-runs the table creation once after a plugin update (existing installs get the fixed table).
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'smcstylus_db_utils_db_version' ) !== SMCSTYLUS_DB_UTILS_VERSION ) {
			self::create_tables();
			update_option( 'smcstylus_db_utils_db_version', SMCSTYLUS_DB_UTILS_VERSION );
		}
	}

	/**
	 * Creates the log table.
	 *
	 * @global wpdb $wpdb
	 * @return void
	 */
	public static function create_tables() {
		global $wpdb;

		$logs_table = $wpdb->prefix . 'smcstylus_db_utils_logs';

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// dbDelta rules: no IF NOT EXISTS, two spaces after PRIMARY KEY, one statement per call.
		dbDelta(
			"CREATE TABLE {$logs_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            action varchar(191) NOT NULL,
            details longtext NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) {$wpdb->get_charset_collate()};"
		);
	}
}
