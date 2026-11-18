<?php
/**
 * SMCstylus DB Utils – shared maintenance routines used by the AJAX handlers and the scheduled task.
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
 * Class Maintenance
 *
 * Every destructive routine lives here so the manual cleanup and the cron run exactly the same code.
 * Posts and comments are removed through the WordPress API (never raw DELETE), in batches, inside a
 * time budget. Each routine returns [deleted, remaining] so the UI can say "run again".
 *
 * @package SMCStylus\DBUtils
 */
class Maintenance {

	/** Posts/comments removed per batch. */
	const BATCH = 100;

	/** Default time budget in seconds for one call. */
	const BUDGET = 20;

	/** Post types that use the "draft" status internally and must never be treated as user drafts. */
	const DRAFT_EXCLUDED_TYPES = array( 'revision', 'nav_menu_item', 'customize_changeset', 'oembed_cache' );

	/**
	 * Expired transients (value + timeout rows), regular and site transients.
	 *
	 * @param int $budget Seconds.
	 * @return int[] [deleted transients, still expired]
	 */
	public static function delete_expired_transients( $budget = self::BUDGET ) {
		global $wpdb;

		$deadline = microtime( true ) + $budget;
		$deleted  = 0;

		foreach ( array( '_transient_', '_site_transient_' ) as $prefix ) {
			$timeout_prefix = $prefix . 'timeout_';
			$like           = $wpdb->esc_like( $timeout_prefix ) . '%';
			$cut            = strlen( $timeout_prefix );

			do {
				$names = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT option_name FROM {$wpdb->options}
                     WHERE option_name LIKE %s AND CAST(option_value AS UNSIGNED) < %d
                     ORDER BY option_id LIMIT 500",
						$like,
						time()
					)
				);

				if ( ! $names ) {
					break;
				}

				$all = array();
				foreach ( $names as $name ) {
					$all[] = $name;
					$all[] = $prefix . substr( $name, $cut );
				}
				$deleted += self::delete_options_by_name( $all, count( $names ) );
			} while ( microtime( true ) < $deadline );
		}

		return array( $deleted, self::count_transients()['expired'] );
	}

	/**
	 * Deletes option rows by exact name and returns the number of timeout rows counted as "transients".
	 *
	 * @param string[] $names Option names.
	 * @param int      $count Value returned on success.
	 * @return int
	 */
	protected static function delete_options_by_name( array $names, $count ) {
		global $wpdb;

		$names = array_values( array_unique( $names ) );
		$in    = implode( ',', array_fill( 0, count( $names ), '%s' ) );
		$res   = $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name IN ($in)", $names ) ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- The placeholders are generated from the length of the list.

		self::forget_options( $names );

		return false === $res ? 0 : (int) $count;
	}

	/**
	 * Drops the object-cache copies of option rows that were deleted with raw SQL, so get_option() does not keep
	 * returning a transient that no longer exists. Without names, the whole options group is flushed when the cache supports it.
	 *
	 * @param string[] $names Deleted option names (empty: unknown names).
	 * @return void
	 */
	public static function forget_options( array $names = array() ) {
		if ( ! $names ) {
			if ( function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_group' ) ) {
				wp_cache_flush_group( 'options' );
			}

			return;
		}

		foreach ( $names as $name ) {
			wp_cache_delete( $name, 'options' );
		}

		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( 'notoptions', 'options' );
	}

	/**
	 * Transient counters: value rows and expired ones (regular + site transients).
	 *
	 * @return int[] ['total' => n, 'expired' => n]
	 */
	public static function count_transients() {
		global $wpdb;

		$total   = 0;
		$expired = 0;

		foreach ( array( '_transient_', '_site_transient_' ) as $prefix ) {
			$like         = $wpdb->esc_like( $prefix ) . '%';
			$timeout_like = $wpdb->esc_like( $prefix . 'timeout_' ) . '%';

			$total += (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name NOT LIKE %s",
					$like,
					$timeout_like
				)
			);

			$expired += (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->options}
                 WHERE option_name LIKE %s AND CAST(option_value AS UNSIGNED) < %d",
					$timeout_like,
					time()
				)
			);
		}

		return array(
			'total'   => $total,
			'expired' => $expired,
		);
	}

	/**
	 * Post revisions.
	 *
	 * @param int $budget Seconds.
	 * @return int[] [deleted, remaining]
	 */
	public static function delete_revisions( $budget = self::BUDGET ) {
		global $wpdb;

		return self::delete_posts(
			"post_type = 'revision'",
			static function ( $id ) {
				return (bool) wp_delete_post_revision( $id );
			},
			$budget
		);
	}

	/**
	 * Trashed posts (any post type). Attachments go through wp_delete_post, which removes their files.
	 *
	 * @param int $budget Seconds.
	 * @return int[] [deleted, remaining]
	 */
	public static function delete_trashed_posts( $budget = self::BUDGET ) {
		return self::delete_posts(
			"post_status = 'trash'",
			static function ( $id ) {
				return (bool) wp_delete_post( $id, true );
			},
			$budget
		);
	}

	/**
	 * Drafts (post_status = draft), excluding internal types that reuse the status.
	 *
	 * @param int $budget Seconds.
	 * @return int[] [deleted, remaining]
	 */
	public static function delete_drafts( $budget = self::BUDGET ) {
		return self::delete_posts(
			self::draft_where(),
			static function ( $id ) {
				return (bool) wp_delete_post( $id, true );
			},
			$budget
		);
	}

	/**
	 * WHERE fragment (no user input) matching real drafts.
	 *
	 * @return string
	 */
	protected static function draft_where() {
		$types = "'" . implode( "','", self::DRAFT_EXCLUDED_TYPES ) . "'";

		return "post_status = 'draft' AND post_type NOT IN ($types)";
	}

	/**
	 * Batch loop over posts matching a static WHERE fragment, keyset-paged by ID so a post that
	 * refuses to be deleted can never make the loop spin.
	 *
	 * @param string   $where   Static SQL condition.
	 * @param callable $deleter Receives the post ID, returns true when deleted.
	 * @param int      $budget  Seconds.
	 * @return int[] [deleted, remaining]
	 */
	protected static function delete_posts( $where, callable $deleter, $budget ) {
		global $wpdb;

		$deadline = microtime( true ) + $budget;
		$deleted  = 0;
		$last_id  = 0;

		do {
			$ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT ID FROM {$wpdb->posts} WHERE $where AND ID > %d ORDER BY ID LIMIT %d",
					$last_id,
					self::BATCH
				)
			);

			if ( ! $ids ) {
				break;
			}

			foreach ( $ids as $id ) {
				$last_id = (int) $id;
				if ( $deleter( $last_id ) ) {
					++$deleted;
				}
			}
		} while ( microtime( true ) < $deadline );

		return array( $deleted, (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE $where" ) );
	}

	/**
	 * Spam comments, through wp_delete_comment (comment meta and counters stay consistent).
	 *
	 * @param int $budget Seconds.
	 * @return int[] [deleted, remaining]
	 */
	public static function delete_spam_comments( $budget = self::BUDGET ) {
		global $wpdb;

		$deadline = microtime( true ) + $budget;
		$deleted  = 0;
		$last_id  = 0;

		do {
			$ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT comment_ID FROM {$wpdb->comments}
                 WHERE comment_approved = 'spam' AND comment_ID > %d ORDER BY comment_ID LIMIT %d",
					$last_id,
					self::BATCH
				)
			);

			if ( ! $ids ) {
				break;
			}

			foreach ( $ids as $id ) {
				$last_id = (int) $id;
				if ( wp_delete_comment( $last_id, true ) ) {
					++$deleted;
				}
			}
		} while ( microtime( true ) < $deadline );

		$remaining = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved = 'spam'" );

		return array( $deleted, $remaining );
	}

	/**
	 * Counters shown on the Cleanup page.
	 *
	 * @return int[]
	 */
	public static function cleanup_counts() {
		global $wpdb;

		return array(
			'revisions' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'revision'" ),
			'trash'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = 'trash'" ),
			'drafts'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE " . self::draft_where() ),
			'spam'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved = 'spam'" ),
		);
	}

	/**
	 * Base tables of this site: exact members of SHOW FULL TABLES that start with the base prefix.
	 * Views and tables of other applications in the same database are never included.
	 *
	 * @return string[]
	 */
	public static function plugin_tables() {
		global $wpdb;

		$tables = $wpdb->get_col( "SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'" );
		$prefix = $wpdb->base_prefix;

		return array_values(
			array_filter(
				(array) $tables,
				static function ( $table ) use ( $prefix ) {
					return 0 === strpos( $table, $prefix );
				}
			)
		);
	}

	/**
	 * Returns the table name only when it is an exact member of plugin_tables(), otherwise null.
	 *
	 * @param string $name Table name.
	 * @return string|null
	 */
	public static function resolve_table( $name ) {
		return in_array( $name, self::plugin_tables(), true ) ? $name : null;
	}

	/**
	 * Runs OPTIMIZE or REPAIR on one validated table.
	 *
	 * @param string $table  Name already validated with resolve_table().
	 * @param string $action 'optimize' or 'repair'.
	 * @return bool
	 */
	public static function run_table_action( $table, $action ) {
		global $wpdb;

		$verb = 'repair' === $action ? 'REPAIR' : 'OPTIMIZE';

		return $wpdb->query( "$verb TABLE `" . str_replace( '`', '``', $table ) . '`' ) !== false;
	}

	/**
	 * Optimizes the site's tables.
	 *
	 * @param int $budget Seconds.
	 * @return int[] [optimized, remaining]
	 */
	public static function optimize_tables( $budget = self::BUDGET ) {
		$deadline  = microtime( true ) + $budget;
		$optimized = 0;
		$tables    = self::plugin_tables();

		foreach ( $tables as $i => $table ) {
			if ( $optimized > 0 && microtime( true ) >= $deadline ) {
				return array( $optimized, count( $tables ) - $i );
			}
			if ( self::run_table_action( $table, 'optimize' ) ) {
				++$optimized;
			}
		}

		return array( $optimized, 0 );
	}

	/**
	 * Writes one row into the plugin log table.
	 *
	 * @param string $action Log action name.
	 * @param string $details Log details.
	 * @return void
	 */
	public static function log( $action, $details ) {
		global $wpdb;

		$suppress = $wpdb->suppress_errors( true );
		$wpdb->insert(
			$wpdb->prefix . 'smcstylus_db_utils_logs',
			array(
				'action'     => $action,
				'details'    => $details,
				'created_at' => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s' )
		);
		$wpdb->suppress_errors( $suppress );
	}
}
