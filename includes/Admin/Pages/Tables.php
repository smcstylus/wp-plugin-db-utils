<?php
/**
 * SMCstylus DB Utils – Optimize / Repair Database Tables page.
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
 * Class Tables
 *
 * Renders the Tables page and processes optimization/repair
 *
 * @package SMCStylus\DBUtils\Admin\Pages
 */
class Tables {

	/**
	 * Enqueues assets for the Tables page only
	 *
	 * @return void
	 */
	public static function enqueue_assets() {
		Plugin::wp_error_log( 'Enqueue assets called', 'Tables' );

		// Tables-specific JS.
		wp_enqueue_script(
			'smcstylus-db-utils-tables',
			SMCSTYLUS_DB_UTILS_URL . 'assets/js/admin-tables.js',
			array( 'jquery' ),
			SMCSTYLUS_DB_UTILS_VERSION,
			true
		);

		wp_localize_script(
			'smcstylus-db-utils-tables',
			'SMCStylusTables',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'smcstylus_db_utils_tables' ),
				'texts'   => array(
					'loading' => __( 'Processing... Please wait.', 'smcstylus-db-utils' ),
					'error'   => __( 'AJAX request failed. Please try again.', 'smcstylus-db-utils' ),
				),
			)
		);
	}

	/**
	 * Renders the Tables page
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! \SMCStylus\DBUtils\Plugin::can_manage() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'smcstylus-db-utils' ) );
		}

		global $wpdb;
		$message = '';

		// Handle bulk form submission (non-AJAX).
		// A submit button without a value sends an empty string, so only its presence counts.
		if ( isset( $_POST['smcstylus_tables_action'] ) ) {
			check_admin_referer( 'smcstylus_db_utils_tables' );

			$selected = isset( $_POST['tables'] ) ? (array) wp_unslash( $_POST['tables'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Every name is checked against this site's tables by resolve_table().
			$action   = isset( $_POST['action_type'] ) ? sanitize_text_field( wp_unslash( $_POST['action_type'] ) ) : '';

			if ( ! empty( $selected ) && in_array( $action, array( 'optimize', 'repair' ), true ) ) {
				$done = 0;
				foreach ( $selected as $name ) {
					// Only exact members of this site's tables are ever put into SQL.
					$table = is_string( $name ) ? Maintenance::resolve_table( $name ) : null;
					if ( null !== $table && Maintenance::run_table_action( $table, $action ) ) {
						++$done;
					}
				}
				/* translators: 1: action (optimize or repair), 2: number of tables. */
				$message = sprintf( __( 'Action "%1$s" completed on %2$d table(s).', 'smcstylus-db-utils' ), esc_html( $action ), $done );
			} else {
				$message = __( 'No tables selected or invalid action.', 'smcstylus-db-utils' );
			}
		}

		// Get current tables status.
		$site_tables = Maintenance::plugin_tables();
		$tables      = array_values(
			array_filter(
				(array) $wpdb->get_results( 'SHOW TABLE STATUS', ARRAY_A ),
				static function ( $row ) use ( $site_tables ) {
					return in_array( $row['Name'], $site_tables, true );
				}
			)
		);
		?>

		<div class="wrap smcstylus-db-utils-admin">
			<h1 class="wp-heading-inline">
				<?php esc_html_e( 'SMCstylus DB Utils - Tables', 'smcstylus-db-utils' ); ?>
			</h1>
			<hr class="wp-header-end">

			<?php if ( ! empty( $message ) ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php echo wp_kses_post( $message ); ?></p>
				</div>
			<?php endif; ?>

			<!-- AJAX message area -->
			<div id="smcstylus-tables-message"></div>

			<div class="container mt-4">
				<div class="card-smc">
					<div class="card-header bg-primary text-white">
						<?php esc_html_e( 'Optimize / Repair Database Tables', 'smcstylus-db-utils' ); ?>
					</div>
					<div class="card-body">
						<p><?php esc_html_e( 'Below you can see all the tables of this site (names starting with the table prefix), their engines, sizes, and overhead. Use Optimize to reclaim wasted space or Repair for MyISAM tables if corrupted.', 'smcstylus-db-utils' ); ?></p>

						<form method="post" id="smcstylus-tables-form">
							<?php wp_nonce_field( 'smcstylus_db_utils_tables' ); ?>

							<div class="table-responsive">
								<table class="table table-striped table-bordered align-middle">
									<thead class="table-light">
										<tr>
											<th scope="col"><?php esc_html_e( 'Select', 'smcstylus-db-utils' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Table Name', 'smcstylus-db-utils' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Engine', 'smcstylus-db-utils' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Rows', 'smcstylus-db-utils' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Size', 'smcstylus-db-utils' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Overhead', 'smcstylus-db-utils' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Actions', 'smcstylus-db-utils' ); ?></th>
										</tr>
									</thead>
									<tbody>
									<?php
									foreach ( $tables as $table ) :
										$table_name   = $table['Name'];
										$engine       = $table['Engine'];
										$rows         = $table['Rows'];
										$size         = size_format( $table['Data_length'] + $table['Index_length'], 2 );
										$overhead_raw = (int) $table['Data_free'];
										$overhead     = size_format( $overhead_raw, 2 );

										// Check if repair is needed.
										$needs_repair = ( 'MyISAM' === $table['Engine'] && ! empty( $table['Comment'] ) );
										?>
										<tr>
										<td>
											<input type="checkbox" class="form-check-input" name="tables[]" value="<?php echo esc_attr( $table_name ); ?>">
										</td>
										<td><?php echo esc_html( $table_name ); ?></td>
										<td><?php echo esc_html( $engine ); ?></td>
										<td><?php echo esc_html( $rows ); ?></td>
										<td><?php echo esc_html( $size ); ?></td>
										<td id="overhead-<?php echo esc_attr( $table_name ); ?>"><?php echo esc_html( $overhead ); ?></td>
										<td class="smc-tables-actions">
											<?php if ( $overhead_raw > 0 ) : ?>
											<button
												type="button"
												id="optimize-<?php echo esc_attr( $table_name ); ?>"
												class="btn btn-warning btn-sm smc-optimize-btn"
												data-table="<?php echo esc_attr( $table_name ); ?>">
												<?php esc_html_e( 'Optimize', 'smcstylus-db-utils' ); ?>
											</button>
											<?php endif; ?>
									
											<?php if ( $needs_repair ) : ?>
											<button
												type="button"
												class="btn btn-danger btn-sm smc-repair-btn"
												data-table="<?php echo esc_attr( $table_name ); ?>"
												title="<?php echo esc_attr( $table['Comment'] ); ?>">
												<?php esc_html_e( 'Repair', 'smcstylus-db-utils' ); ?>
											</button>
											<?php endif; ?>
										</td>
										</tr>
									<?php endforeach; ?>
									</tbody>


								</table>
							</div>

							<div class="mt-3">
								<label for="action_type" class="form-label"><?php esc_html_e( 'Select Action', 'smcstylus-db-utils' ); ?></label>
								<select name="action_type" id="action_type" class="form-select" required>
									<option value=""><?php esc_html_e( 'Choose...', 'smcstylus-db-utils' ); ?></option>
									<option value="optimize"><?php esc_html_e( 'Optimize', 'smcstylus-db-utils' ); ?></option>
									<option value="repair"><?php esc_html_e( 'Repair', 'smcstylus-db-utils' ); ?></option>
								</select>
							</div>

							<button type="submit" name="smcstylus_tables_action" value="1" class="btn btn-success mt-3">
								<?php esc_html_e( 'Run Action', 'smcstylus-db-utils' ); ?>
							</button>
						</form>

						<p class="text-muted mt-3">
							<?php esc_html_e( 'Optimize reclaims wasted space (overhead). Repair fixes corrupted MyISAM tables. InnoDB tables usually do not need repair but can be optimized.', 'smcstylus-db-utils' ); ?>
						</p>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
