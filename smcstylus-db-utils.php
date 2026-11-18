<?php
/**
 * Plugin Name:       SMCstylus DB Utils
 * Plugin URI:        https://github.com/smcstylus/wp-plugin-db-utils
 * Description:       Database maintenance for WordPress: clean revisions, trashed posts, spam, transients and orphaned data, optimize and repair tables, schedule the cleanup, download a SQL backup, review cron jobs and run read-only SQL queries. Supports MyISAM and InnoDB; compatible with WooCommerce and WPML.
 * Version:           1.2.1
 * Requires at least: 6.0
 * Tested up to:      7.1
 * Requires PHP:      7.3
 * Author:            Mihai Calin Simion
 * Author URI:        https://smcstylus.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       smcstylus-db-utils
 * Domain Path:       /languages
 *
 * SMCstylus DB Utils – plugin entry point.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   GPL-2.0-or-later, see the LICENSE file
 * @link      https://github.com/smcstylus/wp-plugin-db-utils
 * @package   SMCStylusDBUtils
 */

defined( 'ABSPATH' ) || exit; // Security: Block direct access.

// Check PHP version.
if ( version_compare( PHP_VERSION, '7.3', '<' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>';
			esc_html_e( 'SMCstylus DB Utils requires PHP 7.3 or higher.', 'smcstylus-db-utils' );
			echo '</p></div>';
		}
	);
	return;
}

// Autoloader.
require_once plugin_dir_path( __FILE__ ) . 'includes/Autoloader.php';
SMCStylus\DBUtils\Autoloader::register();

// Define constants.
define( 'SMCSTYLUS_DB_UTILS_PATH', plugin_dir_path( __FILE__ ) );
define( 'SMCSTYLUS_DB_UTILS_URL', plugin_dir_url( __FILE__ ) );
define( 'SMCSTYLUS_DB_UTILS_VERSION', '1.2.1' );
define( 'SMCSTYLUS_DB_UTILS_TEXTDOMAIN', 'smcstylus-db-utils' );

// Activation & deactivation hooks.
register_activation_hook( __FILE__, array( 'SMCStylus\DBUtils\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'SMCStylus\DBUtils\Deactivator', 'deactivate' ) );
register_uninstall_hook( __FILE__, 'SMCStylus\DBUtils\Uninstaller::uninstall' );

// Plugin bootstrap.
add_action(
	'plugins_loaded',
	function () {
		SMCStylus\DBUtils\Plugin::init();
	}
);
