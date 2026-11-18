<?php
/**
 * SMCstylus DB Utils – main bootstrap: hooks, scheduled tasks, admin menu and assets.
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
 * Class Plugin
 *
 * Main plugin bootstrap
 *
 * @package SMCStylus\DBUtils
 */
class Plugin {

	/**
	 * Initializes the plugin
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'load_textdomain' ) );
		add_action( 'admin_menu', array( __CLASS__, 'register_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_action( 'smcstylus_db_utils_cron_event', array( __CLASS__, 'run_scheduled_tasks' ) );
		add_filter( 'cron_schedules', array( __CLASS__, 'add_cron_schedules' ) );
		add_action( 'admin_init', array( Activator::class, 'maybe_upgrade' ) );
		add_action( 'admin_post_smcstylus_backup_download', array( Admin\Pages\Backup::class, 'handle_download' ) );

		// Register AJAX handlers.
		add_action( 'init', array( __CLASS__, 'register_ajax_handlers' ) );
	}

	/**
	 * Safe unified logger used across the plugin.
	 *
	 * Logs only when WP_DEBUG is enabled.
	 * Supports strings, arrays, objects, and WP_Error instances.
	 *
	 * @param mixed  $message The content to be logged.
	 * @param string $prefix  Optional prefix (default "SMCStylus").
	 * @return void
	 */
	public static function wp_error_log( $message, string $prefix = 'SMCStylus' ) {
		if ( ! defined( 'WP_DEBUG' ) || WP_DEBUG !== true ) {
			return;
		}

		if ( $message instanceof \WP_Error ) {
			$message = 'WP_Error: ' . $message->get_error_message();
		}

		if ( is_array( $message ) || is_object( $message ) ) {
			$message = print_r( $message, true ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r -- Debug log, only when WP_DEBUG is on.
		}

		error_log( "[$prefix] $message" ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug log, only when WP_DEBUG is on.
	}

	/**
	 * Loads plugin textdomain for translations
	 *
	 * @return void
	 */
	public static function load_textdomain() {
		load_plugin_textdomain(
			'smcstylus-db-utils',
			false,
			dirname( plugin_basename( SMCSTYLUS_DB_UTILS_PATH . 'smcstylus-db-utils.php' ) ) . '/languages/'
		);
	}

	/**
	 * Registers AJAX handlers
	 *
	 * @return void
	 */
	public static function register_ajax_handlers() {
		\SMCStylus\DBUtils\Admin\Pages\OrphanedAjax::register_hooks();
		\SMCStylus\DBUtils\Admin\Pages\TablesAjax::register_hooks();
		\SMCStylus\DBUtils\Admin\Pages\TransientsAjax::register_hooks();
		\SMCStylus\DBUtils\Admin\Pages\Cleanup::register_hooks();
	}

	/**
	 * Whether the current user may use the plugin: an administrator, and on a multisite network only a super admin
	 * (the plugin works on the whole database, so a single site's administrator must not reach other sites' data).
	 *
	 * @return bool
	 */
	public static function can_manage() {
		return current_user_can( 'manage_options' ) && ( ! is_multisite() || is_super_admin() );
	}

	/**
	 * Checks capability and nonce for an AJAX request; ends the request with a 403 JSON error otherwise.
	 *
	 * @param string $nonce_action Nonce action, sent by the page script as POST/GET "nonce".
	 * @return void
	 */
	public static function authorize_ajax( $nonce_action ) {
		if ( ! self::can_manage() ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'smcstylus-db-utils' ) ), 403 );
		}

		if ( ! check_ajax_referer( $nonce_action, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid security token.', 'smcstylus-db-utils' ) ), 403 );
		}
	}

	/**
	 * Adds the monthly interval (WordPress has no built-in one).
	 *
	 * @param array $schedules Registered cron schedules.
	 * @return array
	 */
	public static function add_cron_schedules( $schedules ) {
		$schedules['smcstylus_monthly'] = array(
			'interval' => 30 * DAY_IN_SECONDS,
			'display'  => __( 'Once every 30 days', 'smcstylus-db-utils' ),
		);

		return $schedules;
	}

	/**
	 * Runs the scheduled maintenance tasks that are switched on in Settings ("tasks" keys are the source of truth).
	 *
	 * @return void
	 */
	public static function run_scheduled_tasks() {
		$settings = Admin\Pages\Settings::get_settings();

		if ( 'yes' !== $settings['schedule_enabled'] ) {
			self::wp_error_log( 'Schedule is disabled. Exiting.' );
			return;
		}

		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Not allowed on some hosts.
		}

		// Task key, then the label and a callable that returns the deleted and the remaining count.
		$budget = 60;
		$jobs   = array(
			'expired_transients' => array(
				'expired transients',
				static function () use ( $budget ) {
										return Maintenance::delete_expired_transients( $budget ); },
			),
			'revisions'          => array(
				'revisions',
				static function () use ( $budget ) {
									return Maintenance::delete_revisions( $budget ); },
			),
			'trashed_posts'      => array(
				'trashed posts',
				static function () use ( $budget ) {
									return Maintenance::delete_trashed_posts( $budget ); },
			),
			'optimize_database'  => array(
				'tables optimized',
				static function () use ( $budget ) {
									return Maintenance::optimize_tables( $budget ); },
			),
		);

		$summary = array();
		foreach ( $jobs as $key => $job ) {
			if ( ( $settings['tasks'][ $key ] ?? 'no' ) !== 'yes' ) {
				continue;
			}
			list($done, $remaining) = $job[1]();
			$summary[]              = sprintf( '%s: %d, remaining: %d', $job[0], $done, $remaining );
		}

		if ( $summary ) {
			Maintenance::log( 'Scheduled', implode( '; ', $summary ) );
		}
	}

	/**
	 * Registers admin menu and submenus
	 *
	 * @return void
	 */
	public static function register_admin_menu() {

		if ( ! self::can_manage() ) {
			return;
		}

		// MAIN PAGE.
		add_menu_page(
			__( 'SMCstylus DB Utils', 'smcstylus-db-utils' ),
			__( 'SMC DB Utils', 'smcstylus-db-utils' ),
			'manage_options',
			'smcstylus-db-utils',
			array( Admin\Pages\Dashboard::class, 'render' ),
			'dashicons-database',
			65
		);

		// CLEANUP.
		$cleanup_hook = add_submenu_page(
			'smcstylus-db-utils',
			__( 'Cleanup', 'smcstylus-db-utils' ),
			__( 'Cleanup', 'smcstylus-db-utils' ),
			'manage_options',
			'smcstylus-db-utils-cleanup',
			array( Admin\Pages\Cleanup::class, 'render' )
		);
		add_action( "load-$cleanup_hook", array( Admin\Pages\Cleanup::class, 'enqueue_assets' ) );

		// TABLES.
		$tables_hook = add_submenu_page(
			'smcstylus-db-utils',
			__( 'Optimize / Repair Database Tables', 'smcstylus-db-utils' ),
			__( 'Optimize/Repair DB', 'smcstylus-db-utils' ),
			'manage_options',
			'smcstylus-db-utils-tables',
			array( Admin\Pages\Tables::class, 'render' )
		);
		add_action( "load-$tables_hook", array( Admin\Pages\Tables::class, 'enqueue_assets' ) );

		// ORPHANED.
		$orphaned_hook = add_submenu_page(
			'smcstylus-db-utils',
			__( 'Orphaned Data', 'smcstylus-db-utils' ),
			__( 'Orphaned Data', 'smcstylus-db-utils' ),
			'manage_options',
			'smcstylus-db-utils-orphaned',
			array( Admin\Pages\Orphaned::class, 'render' )
		);
		add_action( "load-$orphaned_hook", array( Admin\Pages\Orphaned::class, 'enqueue_assets' ) );

		// TRANSIENTS.
		$transients_hook = add_submenu_page(
			'smcstylus-db-utils',
			__( 'Transients', 'smcstylus-db-utils' ),
			__( 'Transients', 'smcstylus-db-utils' ),
			'manage_options',
			'smcstylus-db-utils-transients',
			array( Admin\Pages\Transients::class, 'render' )
		);
		add_action( "load-$transients_hook", array( Admin\Pages\Transients::class, 'enqueue_assets' ) );

		// CRONJOBS.
		$cronjobs_hook = add_submenu_page(
			'smcstylus-db-utils',
			__( 'Scheduled Cron Jobs', 'smcstylus-db-utils' ),
			__( 'Scheduled Cron Jobs', 'smcstylus-db-utils' ),
			'manage_options',
			'smcstylus-db-utils-cronjobs',
			array( Admin\Pages\CronJobs::class, 'render' )
		);
		add_action( "load-$cronjobs_hook", array( Admin\Pages\CronJobs::class, 'enqueue_assets' ) );

		// SQL CONSOLE.
		$sql_hook = add_submenu_page(
			'smcstylus-db-utils',
			__( 'SQL Console', 'smcstylus-db-utils' ),
			__( 'SQL Console', 'smcstylus-db-utils' ),
			'manage_options',
			'smcstylus-db-utils-sqlconsole',
			array( Admin\Pages\SQLConsole::class, 'render' )
		);
		add_action( "load-$sql_hook", array( Admin\Pages\SQLConsole::class, 'enqueue_assets' ) );

		// BACKUP.
		$backup_hook = add_submenu_page(
			'smcstylus-db-utils',
			__( 'Backup', 'smcstylus-db-utils' ),
			__( 'Backup', 'smcstylus-db-utils' ),
			'manage_options',
			'smcstylus-db-utils-backup',
			array( Admin\Pages\Backup::class, 'render' )
		);
		add_action( "load-$backup_hook", array( Admin\Pages\Backup::class, 'enqueue_assets' ) );

		// SETTINGS.
		$settings_hook = add_submenu_page(
			'smcstylus-db-utils',
			__( 'Settings', 'smcstylus-db-utils' ),
			__( 'Settings', 'smcstylus-db-utils' ),
			'manage_options',
			'smcstylus-db-utils-settings',
			array( Admin\Pages\Settings::class, 'render' )
		);
		add_action( "load-$settings_hook", array( Admin\Pages\Settings::class, 'enqueue_assets' ) );
	}

	/**
	 * Enqueues admin CSS/JS
	 *
	 * @return void
	 */
	public static function enqueue_admin_assets() {

		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only decides which assets to load.

		if ( '' === $page || false === strpos( $page, 'smcstylus-db-utils' ) ) {
			return;
		}

		wp_enqueue_style(
			'smcstylus-db-utils-bootstrap',
			SMCSTYLUS_DB_UTILS_URL . 'assets/css/bootstrap.min.css',
			array(),
			'5.0.2'
		);

		wp_enqueue_script(
			'smcstylus-db-utils-bootstrap',
			SMCSTYLUS_DB_UTILS_URL . 'assets/js/bootstrap.bundle.min.js',
			array( 'jquery' ),
			'5.0.2',
			true
		);

		wp_enqueue_style(
			'smcstylus-db-utils-admin',
			SMCSTYLUS_DB_UTILS_URL . 'assets/css/admin.css',
			array(),
			SMCSTYLUS_DB_UTILS_VERSION
		);

		wp_enqueue_script(
			'smcstylus-db-utils-admin',
			SMCSTYLUS_DB_UTILS_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			SMCSTYLUS_DB_UTILS_VERSION,
			true
		);

		wp_localize_script(
			'smcstylus-db-utils-admin',
			'SMCStylusDBUtils',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'smcstylus_db_utils_nonce' ),
			)
		);
	}
}
