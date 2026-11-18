<?php
/**
 * SMCstylus DB Utils – AJAX handlers for orphaned postmeta and usermeta.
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
 * Class OrphanedAjax
 *
 * Handles AJAX endpoints for the Orphaned page. "Orphaned" means a meta row whose post/user no longer
 * exists. The clean handler never trusts IDs from the client: it re-detects the rows on the server.
 *
 * @package SMCStylus\DBUtils\Admin\Pages
 */
class OrphanedAjax {

	/** Rows deleted per query. */
	const BATCH = 1000;

	/**
	 * Registers AJAX handlers
	 */
	public static function register_hooks() {
		add_action( 'wp_ajax_smcstylus_fetch_orphaned', array( __CLASS__, 'fetch_orphaned' ) );
		add_action( 'wp_ajax_smcstylus_clean_orphaned', array( __CLASS__, 'clean_orphaned' ) );
	}

	/**
	 * Counts orphaned rows of one type.
	 *
	 * @param string $type 'postmeta' or 'usermeta'.
	 * @return int
	 */
	public static function count( $type ) {
		global $wpdb;

		list($from) = Orphaned::orphan_query( $type );

		return (int) $wpdb->get_var( "SELECT COUNT(*) $from" );
	}

	/**
	 * Sample of orphaned rows (value cut to 200 characters).
	 *
	 * @param string $type 'postmeta' or 'usermeta'.
	 * @return array[]
	 */
	protected static function sample( $type ) {
		global $wpdb;

		list($from, $id) = Orphaned::orphan_query( $type );

		return (array) $wpdb->get_results(
			"SELECT m.$id AS id, m.meta_key, LEFT(m.meta_value, 200) AS meta_value $from ORDER BY m.$id LIMIT 100",
			ARRAY_A
		);
	}

	/**
	 * Deletes orphaned rows of one type in batches, inside a time budget.
	 *
	 * @param string $type   'postmeta' or 'usermeta'.
	 * @param int    $budget Seconds.
	 * @param array  $errors Collected database errors (by reference).
	 * @return int Deleted rows.
	 */
	public static function delete_orphans( $type, $budget, array &$errors ) {
		global $wpdb;

		list($from, $id) = Orphaned::orphan_query( $type );
		$table           = 'postmeta' === $type ? $wpdb->postmeta : $wpdb->usermeta;
		$deadline        = microtime( true ) + $budget;
		$deleted         = 0;

		do {
			$ids = array_map( 'intval', (array) $wpdb->get_col( "SELECT m.$id $from LIMIT " . self::BATCH ) );
			if ( ! $ids ) {
				break;
			}

			// Re-check the orphan condition in the DELETE itself (multi-table form has no LIMIT, the id list bounds it).
			$in  = implode( ',', $ids );
			$res = $wpdb->query( "DELETE m $from AND m.$id IN ($in)" );
			if ( false === $res ) {
				$errors[] = '' !== $wpdb->last_error ? $wpdb->last_error : sprintf( 'Failed deleting %s rows.', $type );
				break;
			}
			if ( 0 === $res ) {
				break;
			}
			$deleted += $res;
		} while ( microtime( true ) < $deadline );

		return $deleted;
	}

	/**
	 * AJAX: Fetch orphaned entries
	 *
	 * @return void
	 */
	public static function fetch_orphaned() {
		Plugin::authorize_ajax( 'smcstylus_db_utils_orphaned' );

		wp_send_json_success(
			array(
				'count_postmeta' => self::count( 'postmeta' ),
				'count_usermeta' => self::count( 'usermeta' ),
				'list_postmeta'  => self::sample( 'postmeta' ),
				'list_usermeta'  => self::sample( 'usermeta' ),
			)
		);
	}

	/**
	 * AJAX: Clean orphaned entries
	 *
	 * @return void
	 */
	public static function clean_orphaned() {
		Plugin::authorize_ajax( 'smcstylus_db_utils_orphaned' );

		$errors                       = array();
		$report                       = array(
			'deleted_postmeta' => self::delete_orphans( 'postmeta', Maintenance::BUDGET / 2, $errors ),
			'deleted_usermeta' => self::delete_orphans( 'usermeta', Maintenance::BUDGET / 2, $errors ),
		);
		$report['remaining_postmeta'] = self::count( 'postmeta' );
		$report['remaining_usermeta'] = self::count( 'usermeta' );
		$report['errors']             = $errors;

		Maintenance::log(
			'Orphaned cleanup',
			sprintf( 'postmeta: %d, usermeta: %d deleted', $report['deleted_postmeta'], $report['deleted_usermeta'] )
		);

		wp_send_json_success( $report );
	}
}
