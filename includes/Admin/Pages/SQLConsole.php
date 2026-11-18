<?php
/**
 * SMCstylus DB Utils – SQL Console page.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   GPL-2.0-or-later, see the LICENSE file
 * @link      https://github.com/smcstylus/wp-plugin-db-utils
 * @package   SMCStylusDBUtils
 */

namespace SMCStylus\DBUtils\Admin\Pages;

use SMCStylus\DBUtils\Maintenance;
use SMCStylus\DBUtils\Plugin; // ← unified safe logger

defined( 'ABSPATH' ) || exit;

/**
 * Class SQLConsole
 *
 * Renders the SQL Console page and processes queries
 *
 * @package SMCStylus\DBUtils\Admin\Pages
 */
class SQLConsole {

	/**
	 * Enqueues assets for the SQLConsole page only
	 *
	 * @return void
	 */
	public static function enqueue_assets() {
		Plugin::wp_error_log( 'Enqueue assets called', 'SQLConsole' );
	}

	/**
	 * Maximum number of result rows shown.
	 */
	const MAX_ROWS = 500;

	/**
	 * Validates a query for the read-only console.
	 *
	 * Exactly one statement, first keyword SELECT/SHOW/DESCRIBE/DESC/EXPLAIN, no comments (except leading ones,
	 * which are stripped), no file/lock/delay constructs.
	 *
	 * @param string $query Raw query.
	 * @return array ['query' => normalised query or '', 'error' => message or '']
	 */
	public static function validate( $query ) {
		$q = trim( (string) $query );

		// Strip leading whitespace and comments.
		while ( preg_match( '/\A(?:\s+|--[ \t][^\n]*(?:\n|\z)|#[^\n]*(?:\n|\z)|\/\*[\s\S]*?\*\/)/', $q, $m ) && '' !== $m[0] ) {
			$q = substr( $q, strlen( $m[0] ) );
		}

		// One optional trailing semicolon, nothing else may contain one.
		$q = rtrim( $q );
		if ( ';' === substr( $q, -1 ) ) {
			$q = rtrim( substr( $q, 0, -1 ) );
		}

		if ( '' === $q ) {
			return array(
				'query' => '',
				'error' => __( 'No query provided.', 'smcstylus-db-utils' ),
			);
		}

		if ( false !== strpos( $q, ';' ) ) {
			return array(
				'query' => '',
				'error' => __( 'Only one statement is allowed, without a semicolon inside it.', 'smcstylus-db-utils' ),
			);
		}

		// Comments inside the statement can hide keywords from the checks below, so they are refused (this also covers /*! */).
		if ( false !== strpos( $q, '/*' ) || false !== strpos( $q, '#' ) || false !== strpos( $q, '--' ) ) {
			return array(
				'query' => '',
				'error' => __( 'Comments are only allowed before the statement.', 'smcstylus-db-utils' ),
			);
		}

		if ( ! preg_match( '/\A(SELECT|SHOW|DESCRIBE|DESC|EXPLAIN)\b/i', $q ) ) {
			return array(
				'query' => '',
				'error' => __( 'Only SELECT, SHOW, DESCRIBE, and EXPLAIN statements are allowed for security reasons.', 'smcstylus-db-utils' ),
			);
		}

		$forbidden = '/\bINTO\s+(OUTFILE|DUMPFILE|@)|\bINTO\s*@|\bLOAD_FILE\s*\(|\bSLEEP\s*\(|\bBENCHMARK\s*\('
			. '|\bFOR\s+(UPDATE|SHARE)\b|\bLOCK\s+IN\s+SHARE\s+MODE\b|\bANALYZE\b/i';
		if ( preg_match( $forbidden, $q ) ) {
			return array(
				'query' => '',
				'error' => __( 'This query uses a construct that is not allowed in the read-only console.', 'smcstylus-db-utils' ),
			);
		}

		return array(
			'query' => $q,
			'error' => '',
		);
	}

	/**
	 * Runs a validated query and reads at most MAX_ROWS + 1 rows (unbuffered, so memory stays bounded).
	 *
	 * @param string $query Validated query.
	 * @return array ['rows' => array[], 'error' => string]
	 */
	protected static function run( $query ) {
		global $wpdb;

		$dbh = $wpdb->dbh;
		if ( ! ( $dbh instanceof \mysqli ) ) {
			if ( $wpdb->query( 'START TRANSACTION READ ONLY' ) === false ) {
				return array(
					'rows'  => array(),
					'error' => __( 'This database server cannot run read-only transactions, so the console is disabled.', 'smcstylus-db-utils' ),
				);
			}
			$rows  = $wpdb->get_results( $query, ARRAY_A );
			$error = (string) $wpdb->last_error;
			$wpdb->query( 'ROLLBACK' );
			return array(
				'rows'  => array_slice( (array) $rows, 0, self::MAX_ROWS + 1 ),
				'error' => $error,
			);
		}

		// The server itself refuses writes inside a READ ONLY transaction, whatever the validator missed.
		if ( $dbh->query( 'START TRANSACTION READ ONLY' ) === false ) {
			return array(
				'rows'  => array(),
				'error' => __( 'This database server cannot run read-only transactions, so the console is disabled.', 'smcstylus-db-utils' ),
			);
		}

		$rows = array();
		try {
			$result = $dbh->query( $query, MYSQLI_USE_RESULT );
			if ( false === $result ) {
				$error = $dbh->error;
				$dbh->query( 'ROLLBACK' );
				return array(
					'rows'  => array(),
					'error' => $error,
				);
			}

			if ( $result instanceof \mysqli_result ) {
				$row_count = 0;
				while ( $row_count <= self::MAX_ROWS ) {
					$row = $result->fetch_assoc();
					if ( null === $row ) {
						break;
					}
					$rows[] = $row;
					++$row_count;
				}
				$result->free();
			}
		} catch ( \Throwable $e ) {
			$dbh->query( 'ROLLBACK' );
			return array(
				'rows'  => array(),
				'error' => $e->getMessage(),
			);
		}

		$dbh->query( 'ROLLBACK' );

		return array(
			'rows'  => $rows,
			'error' => '',
		);
	}

	/**
	 * Renders the SQL Console page
	 *
	 * @global wpdb $wpdb
	 * @return void
	 */
	public static function render() {
		if ( ! \SMCStylus\DBUtils\Plugin::can_manage() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'smcstylus-db-utils' ) );
		}

		$message = '';
		$results = array();
		$ran     = false;
		$query   = '';

		// Handle query.
		// A submit button without a value sends an empty string, so only its presence counts.
		if ( isset( $_POST['smcstylus_sql_action'] ) ) {
			check_admin_referer( 'smcstylus_db_utils_sqlconsole' );

			$query = isset( $_POST['sql_query'] ) ? wp_unslash( $_POST['sql_query'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- SQL text, checked by validate() and shown escaped.
			$check = self::validate( $query );

			if ( '' !== $check['error'] ) {
				$message = $check['error'];
			} else {
				$run = self::run( $check['query'] );

				if ( '' !== $run['error'] ) {
					$message = $run['error'];
				} else {
					$ran     = true;
					$results = $run['rows'];
					$message = __( 'Query executed successfully.', 'smcstylus-db-utils' );

					if ( count( $results ) > self::MAX_ROWS ) {
						$results = array_slice( $results, 0, self::MAX_ROWS );
						$message = sprintf(
							/* translators: %d: maximum number of rows */
							__( 'Query executed successfully. Only the first %d rows are shown.', 'smcstylus-db-utils' ),
							self::MAX_ROWS
						);
					}

					Maintenance::log( 'SQLConsole', $check['query'] );
				}
			}
		}

		?>
		<div class="wrap smcstylus-db-utils-admin">
			<h1 class="wp-heading-inline">
				<?php esc_html_e( 'SMCstylus DB Utils - SQL Console', 'smcstylus-db-utils' ); ?>
			</h1>
			<hr class="wp-header-end">

			<?php if ( ! empty( $message ) ) : ?>
				<div class="notice notice-info is-dismissible">
					<p><?php echo esc_html( $message ); ?></p>
				</div>
			<?php endif; ?>

			<div class="container mt-4">
				<div class="card">
					<div class="card-header bg-primary text-white">
						<?php esc_html_e( 'Execute Custom SQL Queries', 'smcstylus-db-utils' ); ?>
					</div>
					<div class="card-body">
						<p><?php esc_html_e( 'You can run read-only queries here: one statement, only SELECT, SHOW, DESCRIBE, and EXPLAIN, at most 500 rows are shown.', 'smcstylus-db-utils' ); ?></p>

						<form method="post" class="mb-4">
							<?php wp_nonce_field( 'smcstylus_db_utils_sqlconsole' ); ?>
							<div class="mb-3">
								<label for="sql_query" class="form-label"><?php esc_html_e( 'SQL Query', 'smcstylus-db-utils' ); ?></label>
								<textarea class="form-control" id="sql_query" name="sql_query" rows="5" required><?php echo esc_textarea( $query ); ?></textarea>
							</div>
							<button type="submit" name="smcstylus_sql_action" value="1" class="btn btn-success">
								<?php esc_html_e( 'Run Query', 'smcstylus-db-utils' ); ?>
							</button>
						</form>

						<?php if ( ! empty( $results ) ) : ?>
							<div class="table-responsive">
								<table class="table table-striped table-bordered">
									<thead class="table-light">
										<tr>
											<?php foreach ( array_keys( $results[0] ) as $col ) : ?>
												<th><?php echo esc_html( $col ); ?></th>
											<?php endforeach; ?>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( $results as $row ) : ?>
											<tr>
												<?php foreach ( $row as $cell ) : ?>
													<td><?php echo esc_html( null === $cell ? 'NULL' : (string) $cell ); ?></td>
												<?php endforeach; ?>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						<?php elseif ( $ran && empty( $results ) ) : ?>
							<div class="alert alert-warning">
								<?php esc_html_e( 'Query ran successfully but returned no results.', 'smcstylus-db-utils' ); ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
