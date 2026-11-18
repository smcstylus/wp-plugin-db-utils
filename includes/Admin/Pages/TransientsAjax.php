<?php
/**
 * SMCstylus DB Utils – AJAX handlers for transients.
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
 * Class TransientsAjax
 *
 * Handles AJAX for transients management
 *
 * @package SMCStylus\DBUtils\Admin\Pages
 */
class TransientsAjax {

	/**
	 * Registers AJAX handlers
	 */
	public static function register_hooks() {
		add_action( 'wp_ajax_smcstylus_get_expired_transients', array( __CLASS__, 'get_expired_transients' ) );
		add_action( 'wp_ajax_smcstylus_get_active_transients', array( __CLASS__, 'get_active_transients' ) );
		add_action( 'wp_ajax_smcstylus_remove_expired', array( __CLASS__, 'remove_expired' ) );
		add_action( 'wp_ajax_smcstylus_remove_active', array( __CLASS__, 'remove_active' ) );
		add_action( 'wp_ajax_smcstylus_remove_all', array( __CLASS__, 'remove_all' ) );
	}

	/**
	 * Capability + nonce check (403 JSON on failure).
	 */
	protected static function authorize() {
		Plugin::authorize_ajax( 'smcstylus_db_utils_transients' );
	}

	/**
	 * SQL condition matching the timeout rows of regular and site transients (static patterns).
	 *
	 * @return string
	 */
	protected static function timeout_where() {
		global $wpdb;

		// prepare() escapes the literal % of the patterns, so the fragment is safe inside another prepare().
		return $wpdb->prepare(
			'(option_name LIKE %s OR option_name LIKE %s)',
			$wpdb->esc_like( '_transient_timeout_' ) . '%',
			$wpdb->esc_like( '_site_transient_timeout_' ) . '%'
		);
	}

	/**
	 * SQL condition matching transient value rows (not the timeout rows).
	 *
	 * @return string
	 */
	protected static function value_where() {
		global $wpdb;

		return $wpdb->prepare(
			'(option_name LIKE %s OR option_name LIKE %s) AND option_name NOT LIKE %s AND option_name NOT LIKE %s',
			$wpdb->esc_like( '_transient_' ) . '%',
			$wpdb->esc_like( '_site_transient_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_' ) . '%',
			$wpdb->esc_like( '_site_transient_timeout_' ) . '%'
		);
	}

	/**
	 * Get expired transients (paged)
	 */
	public static function get_expired_transients() {
		self::authorize();

		global $wpdb;
		$offset = max( 0, absint( $_POST['offset'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- authorize_ajax() verified the nonce.
		$limit  = 50;

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options}
                 WHERE " . self::timeout_where() . ' AND CAST(option_value AS UNSIGNED) < %d
                 ORDER BY option_name ASC
                 LIMIT %d OFFSET %d',
				time(),
				$limit,
				$offset
			),
			ARRAY_A
		);

		wp_send_json_success( array( 'items' => $results ) );
	}

	/**
	 * Get active transients (paged)
	 */
	public static function get_active_transients() {
		self::authorize();

		global $wpdb;
		$offset = max( 0, absint( $_POST['offset'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- authorize_ajax() verified the nonce.
		$limit  = 50;

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT option_id, option_name FROM {$wpdb->options}
                 WHERE " . self::value_where() . '
                 ORDER BY option_name ASC
                 LIMIT %d OFFSET %d',
				$limit,
				$offset
			),
			ARRAY_A
		);

		wp_send_json_success( array( 'items' => $results ) );
	}

	/**
	 * Remove all expired
	 */
	public static function remove_expired() {
		self::authorize();

		list($deleted, $remaining) = Maintenance::delete_expired_transients();

		if ( $remaining > 0 ) {
			$message = sprintf(
				/* translators: 1: deleted count, 2: remaining count */
				__( 'Deleted %1$d expired transients, %2$d remaining. Run it again to continue.', 'smcstylus-db-utils' ),
				$deleted,
				$remaining
			);
		} else {
			/* translators: %d: number of transients deleted. */
			$message = sprintf( __( 'Deleted %d expired transients.', 'smcstylus-db-utils' ), $deleted );
		}

		wp_send_json_success( array( 'message' => $message ) );
	}

	/**
	 * Remove selected active transients. Only rows that really are transient values can be removed,
	 * whatever ids the client sends; the matching timeout row goes with them.
	 */
	public static function remove_active() {
		self::authorize();

		global $wpdb;
		$ids = isset( $_POST['ids'] ) && is_array( $_POST['ids'] ) ? array_filter( array_map( 'absint', $_POST['ids'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- authorize_ajax() verified the nonce.

		if ( ! $ids ) {
			wp_send_json_error( array( 'message' => __( 'No items selected.', 'smcstylus-db-utils' ) ) );
		}

		$in    = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$names = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_id IN ($in) AND " . self::value_where(), // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- The placeholders are generated from the length of the list.
				array_values( $ids )
			)
		);

		$count = 0;
		if ( $names ) {
			$all = array();
			foreach ( $names as $name ) {
				$all[] = $name;
				// _transient_foo -> _transient_timeout_foo ; _site_transient_foo -> _site_transient_timeout_foo
				$all[] = preg_replace( '/^(_site_transient_|_transient_)/', '$1timeout_', $name );
			}
			$all   = array_values( array_unique( $all ) );
			$in    = implode( ',', array_fill( 0, count( $all ), '%s' ) );
			$count = count( $names );
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name IN ($in)", $all ) ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- The placeholders are generated from the length of the list.
			Maintenance::forget_options( $all );
		}

		/* translators: %d: number of transients deleted. */
		wp_send_json_success( array( 'message' => sprintf( __( 'Deleted %d active transients.', 'smcstylus-db-utils' ), $count ) ) );
	}

	/**
	 * Remove all transients (regular and site, value and timeout rows)
	 */
	public static function remove_all() {
		self::authorize();

		global $wpdb;
		$count = (int) $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_' ) . '%',
				$wpdb->esc_like( '_site_transient_' ) . '%'
			)
		);

		Maintenance::forget_options();

		/* translators: %d: number of transients deleted. */
		wp_send_json_success( array( 'message' => sprintf( __( 'Deleted %d transients.', 'smcstylus-db-utils' ), $count ) ) );
	}
}
