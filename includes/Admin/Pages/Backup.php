<?php
/**
 * SMCstylus DB Utils – Backup page and streaming SQL export.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   GPL-2.0-or-later, see the LICENSE file
 * @link      https://github.com/smcstylus/wp-plugin-db-utils
 * @package   SMCStylusDBUtils
 */

namespace SMCStylus\DBUtils\Admin\Pages;

use SMCStylus\DBUtils\Maintenance;

defined( 'ABSPATH' ) || exit;

/**
 * Class Backup
 *
 * Renders the Backup page and streams a SQL dump of this site's tables to the browser.
 * Nothing is written to disk: rows are read in batches and sent straight to the download.
 *
 * @package SMCStylus\DBUtils\Admin\Pages
 */
class Backup {

	/** Rows read per query. */
	const ROWS_PER_BATCH = 500;

	/** Maximum size of one INSERT statement in bytes (keeps it under a typical max_allowed_packet). */
	const MAX_STATEMENT = 1000000;

	/**
	 * Enqueues assets for the Backup page (none needed).
	 *
	 * @return void
	 */
	public static function enqueue_assets() {
	}

	/**
	 * Renders the Backup page
	 *
	 * @global wpdb $wpdb
	 * @return void
	 */
	public static function render() {
		if ( ! \SMCStylus\DBUtils\Plugin::can_manage() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'smcstylus-db-utils' ) );
		}

		global $wpdb;

		$tables = Maintenance::plugin_tables();
		$status = array();
		foreach ( (array) $wpdb->get_results( 'SHOW TABLE STATUS', ARRAY_A ) as $row ) {
			$status[ $row['Name'] ] = $row;
		}

		$total   = 0;
		$has_zip = function_exists( 'deflate_init' );
		?>
		<div class="wrap smcstylus-db-utils-admin">
			<h1 class="wp-heading-inline">
				<?php esc_html_e( 'SMCstylus DB Utils - Backup', 'smcstylus-db-utils' ); ?>
			</h1>
			<hr class="wp-header-end">

			<div class="container mt-4">
				<div class="card-smc mb-4">
					<div class="card-header bg-primary text-white">
						<?php esc_html_e( 'Download a database backup', 'smcstylus-db-utils' ); ?>
					</div>
					<div class="card-body">
						<p>
							<?php esc_html_e( 'Exports every table of this site (names starting with the table prefix) as one SQL file. The file is streamed to your browser; nothing is stored on the server.', 'smcstylus-db-utils' ); ?>
						</p>
						<div class="alert alert-warning">
							<?php esc_html_e( 'The backup contains all site data, including user accounts, e-mail addresses and password hashes. Keep it private.', 'smcstylus-db-utils' ); ?>
						</div>

						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="smcstylus_backup_download">
							<?php wp_nonce_field( 'smcstylus_db_utils_backup' ); ?>

							<?php if ( $has_zip ) : ?>
								<div class="form-check mb-3">
									<input class="form-check-input" type="checkbox" name="gzip" id="smcstylus-backup-gzip" value="1" checked>
									<label class="form-check-label" for="smcstylus-backup-gzip">
										<?php esc_html_e( 'Compress with gzip (.sql.gz)', 'smcstylus-db-utils' ); ?>
									</label>
								</div>
							<?php endif; ?>

							<button type="submit" class="btn btn-success">
								<?php esc_html_e( 'Download backup', 'smcstylus-db-utils' ); ?>
							</button>
						</form>
					</div>
				</div>

				<div class="card-smc mb-4">
					<div class="card-header bg-light text-dark">
						<?php esc_html_e( 'Tables that will be exported', 'smcstylus-db-utils' ); ?>
					</div>
					<div class="card-body">
						<div class="table-responsive">
							<table class="table table-striped table-bordered align-middle">
								<thead class="table-light">
									<tr>
										<th scope="col"><?php esc_html_e( 'Table Name', 'smcstylus-db-utils' ); ?></th>
										<th scope="col"><?php esc_html_e( 'Rows', 'smcstylus-db-utils' ); ?></th>
										<th scope="col"><?php esc_html_e( 'Size', 'smcstylus-db-utils' ); ?></th>
									</tr>
								</thead>
								<tbody>
								<?php
								foreach ( $tables as $table ) :
									$size   = isset( $status[ $table ] ) ? (int) $status[ $table ]['Data_length'] + (int) $status[ $table ]['Index_length'] : 0;
									$total += $size;
									?>
									<tr>
										<td><?php echo esc_html( $table ); ?></td>
										<td><?php echo esc_html( isset( $status[ $table ] ) ? number_format_i18n( (int) $status[ $table ]['Rows'] ) : '-' ); ?></td>
										<td><?php echo esc_html( size_format( $size, 2 ) ); ?></td>
									</tr>
								<?php endforeach; ?>
								</tbody>
								<tfoot>
									<tr>
										<th scope="row">
										<?php
											/* translators: %d: number of tables. */
											echo esc_html( sprintf( _n( '%d table', '%d tables', count( $tables ), 'smcstylus-db-utils' ), count( $tables ) ) );
										?>
										</th>
										<td></td>
										<th><?php echo esc_html( size_format( $total, 2 ) ); ?></th>
									</tr>
								</tfoot>
							</table>
						</div>
						<p class="text-muted mb-0">
							<?php esc_html_e( 'Row counts of InnoDB tables are estimates.', 'smcstylus-db-utils' ); ?>
						</p>
					</div>
				</div>

				<div class="card-smc">
					<div class="card-header bg-light text-dark">
						<?php esc_html_e( 'Restoring', 'smcstylus-db-utils' ); ?>
					</div>
					<div class="card-body">
						<p>
							<?php esc_html_e( 'There is no restore button on purpose. Restore the file with the command line or phpMyAdmin:', 'smcstylus-db-utils' ); ?>
						</p>
						<pre class="mb-2"><code>mysql -u USER -p DATABASE &lt; backup.sql
gunzip -c backup.sql.gz | mysql -u USER -p DATABASE</code></pre>
						<p class="mb-0">
							<?php
							printf(
								/* translators: %s: database table prefix */
								esc_html__( 'Table prefix of this site: %s. The file drops and recreates these tables, so restore it into the same database or into an empty one.', 'smcstylus-db-utils' ),
								'<code>' . esc_html( $wpdb->base_prefix ) . '</code>'
							);
							?>
						</p>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Handler for admin-post.php: authorizes and streams the dump.
	 *
	 * @return void
	 */
	public static function handle_download() {
		if ( ! \SMCStylus\DBUtils\Plugin::can_manage() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'smcstylus-db-utils' ), 403 );
		}

		check_admin_referer( 'smcstylus_db_utils_backup' );

		$gzip = ! empty( $_POST['gzip'] ) && function_exists( 'deflate_init' );

		self::stream_dump( Maintenance::plugin_tables(), $gzip );
		exit;
	}

	/**
	 * Sends the headers and streams the dump to the browser.
	 *
	 * @param string[] $tables Table names (re-validated against this site's tables).
	 * @param bool     $gzip   Compress with gzip.
	 * @return void
	 */
	public static function stream_dump( array $tables, $gzip ) {
		$gzip = $gzip && function_exists( 'deflate_init' );

		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$host = trim( preg_replace( '/[^a-z0-9.-]+/i', '-', $host ), '-.' );
		$name = ( '' !== $host ? $host : 'site' ) . '-db-backup-' . wp_date( 'Y-m-d-His' ) . ( $gzip ? '.sql.gz' : '.sql' );

		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 0 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Not allowed on some hosts.
		}
		ignore_user_abort( true );

		while ( ob_get_level() ) {
			ob_end_clean();
		}

		nocache_headers();
		header( 'Content-Type: ' . ( $gzip ? 'application/gzip' : 'application/sql' ) );
		header( 'Content-Disposition: attachment; filename="' . $name . '"' );
		header( 'X-Accel-Buffering: no' );

		self::dump(
			$tables,
			$gzip,
			static function ( $chunk ) {
				echo $chunk; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A SQL dump, not HTML.
				flush();
			}
		);
	}

	/**
	 * Writes the whole dump to a sink, chunk by chunk, and logs it.
	 *
	 * @param string[] $tables Table names (re-validated against this site's tables).
	 * @param bool     $gzip   Compress with gzip.
	 * @param callable $sink   Receives each chunk of output.
	 * @return int Bytes passed to the sink.
	 */
	public static function dump( array $tables, $gzip, callable $sink ) {
		global $wpdb;

		$tables  = array_values( array_intersect( Maintenance::plugin_tables(), $tables ) );
		$deflate = $gzip ? deflate_init( ZLIB_ENCODING_GZIP ) : null;
		$buffer  = '';
		$sent    = 0;

		$emit = static function ( $data, $last_chunk = false ) use ( &$buffer, &$sent, $sink, $deflate ) {
			$buffer .= $data;
			if ( ! $last_chunk && strlen( $buffer ) < 65536 ) {
				return;
			}
			$out    = $deflate ? deflate_add( $deflate, $buffer, $last_chunk ? ZLIB_FINISH : ZLIB_NO_FLUSH ) : $buffer;
			$buffer = '';
			if ( '' !== $out ) {
				$sent += strlen( $out );
				$sink( $out );
			}
		};

		$charset = in_array( $wpdb->charset, array( '', 'utf8', 'utf8mb3', 'utf8mb4' ), true ) ? 'utf8mb4' : $wpdb->charset;

		$emit(
			sprintf(
				"-- SMCstylus DB Utils %s SQL dump\n-- WordPress %s, database server %s\n-- Table prefix: %s\n-- Date: %s UTC\n\n",
				SMCSTYLUS_DB_UTILS_VERSION,
				get_bloginfo( 'version' ),
				$wpdb->db_version(),
				$wpdb->base_prefix,
				gmdate( 'Y-m-d H:i:s' )
			)
		);
		$emit( "SET NAMES {$charset};\nSET FOREIGN_KEY_CHECKS=0;\nSET UNIQUE_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n" );

		// One consistent view across InnoDB tables (MyISAM tables are not covered by it).
		$wpdb->query( 'START TRANSACTION WITH CONSISTENT SNAPSHOT' );

		foreach ( $tables as $table ) {
			self::dump_table( $table, $emit );
		}

		$wpdb->query( 'COMMIT' );

		$emit( "SET FOREIGN_KEY_CHECKS=1;\nSET UNIQUE_CHECKS=1;\n", true );

		Maintenance::log( 'Backup', sprintf( '%d tables, %d bytes%s', count( $tables ), $sent, $gzip ? ' (gzip)' : '' ) );

		return $sent;
	}

	/**
	 * Dumps one table: structure, then rows as multi-row INSERT statements.
	 *
	 * @param string   $table Table name.
	 * @param callable $emit Callback that receives each piece of output.
	 * @return void
	 */
	protected static function dump_table( $table, callable $emit ) {
		global $wpdb;

		$quoted = '`' . str_replace( '`', '``', $table ) . '`';
		$create = $wpdb->get_row( "SHOW CREATE TABLE $quoted", ARRAY_N );
		if ( empty( $create[1] ) ) {
			$emit( "-- Skipped $quoted: SHOW CREATE TABLE failed\n\n" );
			return;
		}

		$emit( "--\n-- Table $quoted\n--\n\nDROP TABLE IF EXISTS $quoted;\n{$create[1]};\n\n" );

		$columns = array();   // Column name to kind: bin (binary or blob), bit (BIT) or str.
		$pk      = array();
		foreach ( (array) $wpdb->get_results( "SHOW COLUMNS FROM $quoted", ARRAY_A ) as $col ) {
			if ( false !== stripos( $col['Extra'], 'GENERATED' ) ) {
				continue; // generated columns cannot be inserted into.
			}
			$columns[ $col['Field'] ] = preg_match( '/binary|blob/i', $col['Type'] ) ? 'bin' : ( preg_match( '/^bit/i', $col['Type'] ) ? 'bit' : 'str' );
			if ( 'PRI' === $col['Key'] ) {
				$pk[] = $col;
			}
		}
		if ( ! $columns ) {
			return;
		}

		// Keyset pagination needs a single-column integer primary key; otherwise LIMIT/OFFSET.
		// ponytail: OFFSET on a table without such a key can skip/duplicate rows if it changes during the export.
		$key = ( 1 === count( $pk ) && preg_match( '/int/i', $pk[0]['Type'] ) ) ? $pk[0]['Field'] : null;

		$names  = array_keys( $columns );
		$fields = implode(
			',',
			array_map(
				static function ( $c ) {
					return '`' . str_replace( '`', '``', $c ) . '`';
				},
				$names
			)
		);
		// BIT columns come back as raw bytes or as a number depending on the driver: always read them as a number.
		$select  = implode(
			',',
			array_map(
				static function ( $c ) use ( $columns ) {
					$q = '`' . str_replace( '`', '``', $c ) . '`';
					return 'bit' === $columns[ $c ] ? "$q+0" : $q;
				},
				$names
			)
		);
		$key_pos = null !== $key ? array_search( $key, $names, true ) : false;
		$insert  = "INSERT INTO $quoted ($fields) VALUES\n";
		$last    = null;
		$offset  = 0;

		do {
			$sql = "SELECT $select FROM $quoted";
			if ( null !== $key ) {
				$qk   = '`' . str_replace( '`', '``', $key ) . '`';
				$sql .= ( null !== $last ? " WHERE $qk > $last" : '' ) . " ORDER BY $qk LIMIT " . self::ROWS_PER_BATCH;
			} else {
				$sql .= ' LIMIT ' . self::ROWS_PER_BATCH . " OFFSET $offset";
			}

			$rows = $wpdb->get_results( $sql, ARRAY_N );
			if ( ! $rows ) {
				break;
			}

			$statement = '';
			foreach ( $rows as $row ) {
				$values = array();
				foreach ( array_values( $columns ) as $i => $kind ) {
					$values[] = self::literal( $row[ $i ], $kind );
				}
				$tuple = '(' . implode( ',', $values ) . ')';

				if ( '' !== $statement && strlen( $statement ) + strlen( $tuple ) > self::MAX_STATEMENT ) {
					$emit( $statement . ";\n" );
					$statement = '';
				}
				$statement .= ( '' === $statement ? $insert : ",\n" ) . $tuple;
			}
			$emit( $statement . ";\n" );

			if ( null !== $key ) {
				$last = $rows[ count( $rows ) - 1 ][ $key_pos ];
				if ( ! preg_match( '/^-?\d+$/', (string) $last ) ) {
					break; // cannot continue safely.
				}
			}
			$offset += count( $rows );
			$count   = count( $rows );
			unset( $rows );
		} while ( self::ROWS_PER_BATCH === $count );

		$wpdb->flush();
		$emit( "\n" );
	}

	/**
	 * SQL literal for one value: NULL, 0x hex for binary columns, a plain number for BIT columns,
	 * otherwise a quoted escaped string.
	 * wpdb::_real_escape() hides every "%" behind a placeholder, which must be removed again here.
	 *
	 * @param string|null $value Value read from the database.
	 * @param string      $kind  'bin', 'bit' or 'str'.
	 * @return string
	 */
	protected static function literal( $value, $kind ) {
		global $wpdb;

		if ( null === $value ) {
			return 'NULL';
		}
		if ( 'bin' === $kind ) {
			return '' === $value ? "''" : '0x' . bin2hex( $value );
		}
		if ( 'bit' === $kind ) {
			return ctype_digit( (string) $value ) ? (string) $value : 'NULL';
		}

		return "'" . $wpdb->remove_placeholder_escape( $wpdb->_real_escape( $value ) ) . "'";
	}
}
