<?php
/**
 * SMCstylus DB Utils – admin page router.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   GPL-2.0-or-later, see the LICENSE file
 * @link      https://github.com/smcstylus/wp-plugin-db-utils
 * @package   SMCStylusDBUtils
 */

namespace SMCStylus\DBUtils\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Menu
 *
 * Handles admin menu routing
 *
 * @package SMCStylus\DBUtils\Admin
 */
class Menu {

	/**
	 * Dispatch admin page rendering
	 *
	 * @return void
	 */
	public static function dispatch() {
		if ( ! \SMCStylus\DBUtils\Plugin::can_manage() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'smcstylus-db-utils' ) );
		}

		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the page to show.

		switch ( $page ) {
			case 'smcstylus-db-utils':
				Pages\Dashboard::render();
				break;
			case 'smcstylus-db-utils-cleanup':
				Pages\Cleanup::render();
				break;
			case 'smcstylus-db-utils-tables':
				Pages\Tables::render();
				break;
			case 'smcstylus-db-utils-orphaned':
				Pages\Orphaned::render();
				break;
			case 'smcstylus-db-utils-transients':
				Pages\Transients::render();
				break;
			case 'smcstylus-db-utils-cronjobs':
				Pages\CronJobs::render();
				break;
			case 'smcstylus-db-utils-sqlconsole':
				Pages\SQLConsole::render();
				break;
			case 'smcstylus-db-utils-backup':
				Pages\Backup::render();
				break;
			case 'smcstylus-db-utils-settings':
				Pages\Settings::render();
				break;
			default:
				Pages\Dashboard::render();
				break;
		}
	}
}
