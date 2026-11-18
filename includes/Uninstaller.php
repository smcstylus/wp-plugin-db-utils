<?php
/**
 * SMCstylus DB Utils – uninstall cleanup: tables, options and cron event.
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
 * Class Uninstaller
 *
 * Handles full plugin uninstall cleanup
 *
 * @package SMCStylus\DBUtils
 */
class Uninstaller {

	/**
	 * Uninstall hook: deletes the plugin options, the log table and the scheduled event, on every site of a network.
	 *
	 * No capability check: WordPress only runs this when a user with the right to delete plugins removes it, and
	 * WP-CLI and cron have no logged-in user at all.
	 *
	 * @return void
	 */
	public static function uninstall() {
		if ( is_multisite() ) {
			foreach ( get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			) as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::clean_current_site();
				restore_current_blog();
			}

			return;
		}

		self::clean_current_site();
	}

	/**
	 * Removes what the plugin keeps for the current site.
	 *
	 * @global wpdb $wpdb
	 * @return void
	 */
	protected static function clean_current_site() {
		global $wpdb;

		$tables = array(
			$wpdb->prefix . 'smcstylus_db_utils_schedules', // No longer created; dropped if an old install has it.
			$wpdb->prefix . 'smcstylus_db_utils_logs',
		);

		foreach ( $tables as $table ) {
			$wpdb->query( 'DROP TABLE IF EXISTS `' . str_replace( '`', '``', $table ) . '`' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- Own table, name built from the prefix.
		}

		wp_clear_scheduled_hook( 'smcstylus_db_utils_cron_event' );

		delete_option( 'smcstylus_db_utils_settings' );
		delete_option( 'smcstylus_db_utils_db_version' );
	}
}
