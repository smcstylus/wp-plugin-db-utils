<?php
/**
 * SMCstylus DB Utils – Transients page.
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
 * Class Transients
 *
 * Renders the Transients page and assets
 *
 * @package SMCStylus\DBUtils\Admin\Pages
 */
class Transients {

	/**
	 * Enqueues assets for the Transients page only
	 *
	 * @return void
	 */
	public static function enqueue_assets() {
		Plugin::wp_error_log( 'Enqueue assets called', 'Transients' );

		// Transients-specific JS.
		wp_enqueue_script(
			'smcstylus-db-utils-transients',
			SMCSTYLUS_DB_UTILS_URL . 'assets/js/admin-transients.js',
			array( 'jquery' ),
			SMCSTYLUS_DB_UTILS_VERSION,
			true
		);

		wp_localize_script(
			'smcstylus-db-utils-transients',
			'SMCStylusTransients',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'smcstylus_db_utils_transients' ),
				'texts'   => array(
					'loading'        => __( 'Processing... Please wait.', 'smcstylus-db-utils' ),
					'error'          => __( 'AJAX request failed. Please try again.', 'smcstylus-db-utils' ),
					'confirmExpired' => __( 'Delete all expired transients?', 'smcstylus-db-utils' ),
					'confirmActive'  => __( 'Delete selected active transients?', 'smcstylus-db-utils' ),
					'confirmAll'     => __( 'Delete ALL transients?', 'smcstylus-db-utils' ),
				),
			)
		);
	}

	/**
	 * Renders the Transients page
	 *
	 * @global wpdb $wpdb
	 * @return void
	 */
	public static function render() {
		if ( ! \SMCStylus\DBUtils\Plugin::can_manage() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'smcstylus-db-utils' ) );
		}

		// Count summary for header.
		$counts           = Maintenance::count_transients();
		$total_transients = $counts['total'];
		$expired_count    = $counts['expired'];
		?>
		<div class="wrap smcstylus-db-utils-admin">
			<h1 class="wp-heading-inline">
				<?php esc_html_e( 'SMCstylus DB Utils - Transients', 'smcstylus-db-utils' ); ?>
			</h1>
			<hr class="wp-header-end">

			<div id="smcstylus-transients-messages"></div>

			<div class="container mt-4">
				<div class="card">
					<div class="card-header bg-primary text-white">
						<?php esc_html_e( 'Manage Transients', 'smcstylus-db-utils' ); ?>
					</div>
					<div class="card-body">
						<p class="text-muted">
							<?php esc_html_e( 'Transients are cached options stored in the database. Removing expired transients is safe. Removing all will force regeneration of cache data.', 'smcstylus-db-utils' ); ?>
						</p>
						<p>
							<?php
							printf(
								/* translators: 1: number of transients, 2: number of expired transients. */
								esc_html__( 'Total transients in database: %1$d (Expired: %2$d)', 'smcstylus-db-utils' ),
								intval( $total_transients ),
								intval( $expired_count )
							);
							?>
						</p>

						<ul class="nav nav-tabs" id="transientsTabs">
							<li class="nav-item">
								<button class="nav-link active" id="expired-tab" data-bs-toggle="tab" data-bs-target="#expired-panel">
									<?php esc_html_e( 'Expired Only', 'smcstylus-db-utils' ); ?>
								</button>
							</li>
							<li class="nav-item">
								<button class="nav-link" id="active-tab" data-bs-toggle="tab" data-bs-target="#active-panel">
									<?php esc_html_e( 'Active Transients', 'smcstylus-db-utils' ); ?>
								</button>
							</li>
							<li class="nav-item">
								<button class="nav-link" id="all-tab" data-bs-toggle="tab" data-bs-target="#all-panel">
									<?php esc_html_e( 'Remove All', 'smcstylus-db-utils' ); ?>
								</button>
							</li>
						</ul>

						<div class="tab-content mt-3">

							<!-- Expired Only -->
							<div class="tab-pane fade show active" id="expired-panel">
								<h5 class="mb-3"><?php esc_html_e( 'Remove Expired Transients', 'smcstylus-db-utils' ); ?></h5>
								<div id="smcstylus-expired-list"></div>
								<button type="button" id="smcstylus-load-more-expired" class="btn btn-secondary mt-2">
									<?php esc_html_e( 'Load More', 'smcstylus-db-utils' ); ?>
								</button>
								<button type="button" id="smcstylus-remove-expired" class="btn btn-danger mt-2">
									<?php esc_html_e( 'Remove Expired', 'smcstylus-db-utils' ); ?>
								</button>
							</div>

							<!-- Active Transients -->
							<div class="tab-pane fade" id="active-panel">
								<h5 class="mb-3"><?php esc_html_e( 'Remove Active Transients', 'smcstylus-db-utils' ); ?></h5>
								<div id="smcstylus-active-list"></div>
								<button type="button" id="smcstylus-load-more-active" class="btn btn-secondary mt-2">
									<?php esc_html_e( 'Load More', 'smcstylus-db-utils' ); ?>
								</button>
								<button type="button" id="smcstylus-remove-active" class="btn btn-danger mt-2">
									<?php esc_html_e( 'Remove Selected Active', 'smcstylus-db-utils' ); ?>
								</button>
							</div>

							<!-- All Transients -->
							<div class="tab-pane fade" id="all-panel">
								<h5 class="mb-3"><?php esc_html_e( 'Remove All Transients', 'smcstylus-db-utils' ); ?></h5>
								<button type="button" id="smcstylus-remove-all" class="btn btn-danger">
									<?php esc_html_e( 'Remove All Transients', 'smcstylus-db-utils' ); ?>
								</button>
							</div>

						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
