<?php
/**
 * SMCstylus DB Utils – AJAX handlers for table optimize and repair.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   GPL-2.0-or-later, see the LICENSE file
 * @link      https://github.com/smcstylus/wp-plugin-db-utils
 * @package   SMCStylusDBUtils
 */

namespace SMCStylus\DBUtils\Admin\Pages;

use SMCStylus\DBUtils\Maintenance;
use SMCStylus\DBUtils\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class TablesAjax
 *
 * Handles AJAX operations for the Tables page
 *
 * @package SMCStylus\DBUtils\Admin\Pages
 */
class TablesAjax {

	/**
	 * Registers AJAX handlers
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'wp_ajax_smcstylus_optimize_table', array( __CLASS__, 'optimize_table' ) );
		add_action( 'wp_ajax_smcstylus_repair_table', array( __CLASS__, 'repair_table' ) );
		add_action( 'wp_ajax_smcstylus_refresh_table_status', array( __CLASS__, 'refresh_table_status' ) );
	}

	/**
	 * Shared entry: capability + nonce, then the table must be an exact member of this site's tables.
	 * Ends the request with a JSON error when anything is wrong.
	 *
	 * @return string Validated table name.
	 */
	protected static function table_from_request() {
		Plugin::authorize_ajax( 'smcstylus_db_utils_tables' );

		$name = isset( $_POST['table'] ) ? sanitize_text_field( wp_unslash( $_POST['table'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- authorize_ajax() verified the nonce.
		if ( '' === $name ) {
			wp_send_json_error( array( 'message' => __( 'Missing table parameter.', 'smcstylus-db-utils' ) ) );
		}

		$table = Maintenance::resolve_table( $name );
		if ( null === $table ) {
			wp_send_json_error( array( 'message' => __( 'Unknown table.', 'smcstylus-db-utils' ) ), 400 );
		}

		return $table;
	}

	/**
	 * Runs optimize/repair for the request's table and answers in JSON.
	 *
	 * @param string $action 'optimize' or 'repair'.
	 */
	protected static function run( $action ) {
		$table = self::table_from_request();

		if ( ! Maintenance::run_table_action( $table, $action ) ) {
			wp_send_json_error(
				array(
					'message' => 'repair' === $action
						? __( 'Database error during REPAIR.', 'smcstylus-db-utils' )
						: __( 'Database error during OPTIMIZE.', 'smcstylus-db-utils' ),
				)
			);
		}

		wp_send_json_success(
			array(
				/* translators: 1: action (optimize or repair), 2: table name. */
				'message' => sprintf( __( 'Action "%1$s" completed on table "%2$s".', 'smcstylus-db-utils' ), $action, $table ),
			)
		);
	}

	/**
	 * Handles optimizing a table
	 */
	public static function optimize_table() {
		self::run( 'optimize' );
	}

	/**
	 * Handles repairing a table
	 */
	public static function repair_table() {
		self::run( 'repair' );
	}

	/**
	 * Handles refreshing a table's status
	 */
	public static function refresh_table_status() {
		global $wpdb;

		$table  = self::table_from_request();
		$result = $wpdb->get_row( $wpdb->prepare( 'SHOW TABLE STATUS WHERE Name = %s', $table ), ARRAY_A );

		if ( ! $result ) {
			wp_send_json_error( array( 'message' => __( 'Table not found.', 'smcstylus-db-utils' ) ) );
		}

		wp_send_json_success(
			array(
				'table'       => $result['Name'],
				'engine'      => $result['Engine'],
				'rows'        => $result['Rows'],
				'size'        => size_format( $result['Data_length'] + $result['Index_length'], 2 ),
				'overhead'    => size_format( $result['Data_free'], 2 ),
				'overheadRaw' => (int) $result['Data_free'],
			)
		);
	}
}
