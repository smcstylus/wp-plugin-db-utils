<?php
/**
 * SMCstylus DB Utils – Orphaned Data page.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   GPL-2.0-or-later, see the LICENSE file
 * @link      https://github.com/smcstylus/wp-plugin-db-utils
 * @package   SMCStylusDBUtils
 */

namespace SMCStylus\DBUtils\Admin\Pages;

use SMCStylus\DBUtils\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Orphaned
 *
 * Renders the Orphaned Data page and enqueues assets
 *
 * @package SMCStylus\DBUtils\Admin\Pages
 */
class Orphaned {

	/**
	 * Enqueues only for the Orphaned page (hooked via load-$hook)
	 *
	 * @return void
	 */
	public static function enqueue_assets() {
		Plugin::wp_error_log( 'enqueue_assets() called', 'Orphaned' );

		// Orphaned-specific JS.
		wp_enqueue_script(
			'smcstylus-db-utils-orphaned',
			SMCSTYLUS_DB_UTILS_URL . 'assets/js/admin-orphaned.js',
			array( 'jquery' ),
			SMCSTYLUS_DB_UTILS_VERSION,
			true
		);

		wp_localize_script(
			'smcstylus-db-utils-orphaned',
			'SMCStylusOrphaned',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'smcstylus_db_utils_orphaned' ),
				'texts'   => array(
					'loading' => __( 'Loading orphaned data...', 'smcstylus-db-utils' ),
					'error'   => __( 'AJAX request failed. Please try again.', 'smcstylus-db-utils' ),
					/* translators: 1: number of postmeta rows, 2: number of usermeta rows */
					'confirm' => __( 'Permanently delete %1$s orphaned postmeta and %2$s orphaned usermeta rows? Take a backup first. This cannot be undone.', 'smcstylus-db-utils' ),
				),
			)
		);

		Plugin::wp_error_log( 'Localized SMCStylusOrphaned JS object injected', 'Orphaned' );
	}


	/**
	 * Protected meta keys: prefixes, suffixes and exact keys that are never treated as orphaned,
	 * because other plugins or WordPress itself keep them on purpose.
	 *
	 * @return string[][] ['prefix' => [...], 'suffix' => [...], 'exact' => [...]]
	 */
	protected static function protected_keys() {
		return array(
			'prefix' => array(
				'_wc_',
				'_wpml_',
				'_wp_page_template',
				'_edit_lock',
				'_edit_last',
				'_thumbnail_id',
				'_menu_item_',
				'_yoast_',
				'_elementor_',
				'_wp_old_slug',
			),
			// User capabilities / roles / levels (key = <prefix>capabilities, <prefix>user_level, ...).
			'suffix' => array( 'capabilities', 'user_level', '_user_settings', 'user-settings' ),
			'exact'  => array( 'session_tokens' ),
		);
	}

	/**
	 * SQL condition excluding protected meta keys. Built only from the constants above (no user input).
	 *
	 * @param string $column The table column to compare, e.g. "pm.meta_key".
	 * @return string SQL condition string
	 */
	public static function exclude_protected( $column ) {
		global $wpdb;

		if ( empty( $column ) ) {
			return '1=0'; // fail-safe: protect everything.
		}

		$keys       = self::protected_keys();
		$conditions = array();

		foreach ( $keys['prefix'] as $prefix ) {
			$conditions[] = "{$column} NOT LIKE '" . $wpdb->esc_like( $prefix ) . "%'";
		}
		foreach ( $keys['suffix'] as $suffix ) {
			$conditions[] = "{$column} NOT LIKE '%" . $wpdb->esc_like( $suffix ) . "'";
		}
		foreach ( $keys['exact'] as $exact ) {
			$conditions[] = "{$column} <> '{$exact}'";
		}

		return implode( ' AND ', $conditions );
	}

	/**
	 * FROM/WHERE part that finds meta rows whose parent row is gone.
	 *
	 * @param string $type 'postmeta' or 'usermeta'.
	 * @return string[] [from-where SQL, meta id column]
	 */
	public static function orphan_query( $type ) {
		global $wpdb;

		if ( 'postmeta' === $type ) {
			return array(
				"FROM {$wpdb->postmeta} m LEFT JOIN {$wpdb->posts} p ON p.ID = m.post_id
                 WHERE p.ID IS NULL AND " . self::exclude_protected( 'm.meta_key' ),
				'meta_id',
			);
		}

		return array(
			"FROM {$wpdb->usermeta} m LEFT JOIN {$wpdb->users} p ON p.ID = m.user_id
             WHERE p.ID IS NULL AND " . self::exclude_protected( 'm.meta_key' ),
			'umeta_id',
		);
	}


	/**
	 * Renders the Orphaned Data page
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! \SMCStylus\DBUtils\Plugin::can_manage() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'smcstylus-db-utils' ) );
		}

		?>
		<div class="wrap smcstylus-db-utils-admin">
			<h1 class="wp-heading-inline">
				<?php esc_html_e( 'SMCstylus DB Utils - Orphaned Data', 'smcstylus-db-utils' ); ?>
			</h1>
			<hr class="wp-header-end">

			<!-- Messages container -->
			<div id="smcstylus-orphaned-messages"></div>

			<div class="container mt-4" id="smcstylus-orphaned-container">
				<div class="text-center">
					<div class="spinner-border text-primary" role="status">
						<span class="visually-hidden"><?php esc_html_e( 'Loading...', 'smcstylus-db-utils' ); ?></span>
					</div>
					<p class="mt-2"><?php esc_html_e( 'Loading orphaned data...', 'smcstylus-db-utils' ); ?></p>
				</div>
			</div>
		</div>
		<?php
	}
}
