<?php
/**
 * SMCstylus DB Utils – scheduled cron jobs page.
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
 * Class CronJobs
 *
 * Renders the Cron Jobs page and processes deletions
 *
 * @package SMCStylus\DBUtils\Admin\Pages
 */
class CronJobs {

	/**
	 * Enqueues assets for the CronJobs page only
	 *
	 * @return void
	 */
	public static function enqueue_assets() {
		Plugin::wp_error_log( 'Enqueue assets called', 'CronJobs' );
	}

	/**
	 * Renders the Cron Jobs page
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! \SMCStylus\DBUtils\Plugin::can_manage() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'smcstylus-db-utils' ) );
		}

		$message = '';

		// Handle deletion.
		// A submit button without a value sends an empty string, so only its presence counts.
		if ( isset( $_POST['smcstylus_cron_action'] ) ) {
			check_admin_referer( 'smcstylus_db_utils_cronjobs' );

			$selected = isset( $_POST['cron_hooks'] ) ? array_map( 'sanitize_text_field', array_map( 'wp_unslash', (array) $_POST['cron_hooks'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Sanitized by the callbacks or compared with a constant.

			if ( ! empty( $selected ) ) {
				foreach ( $selected as $hook ) {
					$events = _get_cron_array();
					if ( ! empty( $events ) ) {
						foreach ( $events as $timestamp => $cron ) {
							if ( isset( $cron[ $hook ] ) ) {
								foreach ( $cron[ $hook ] as $sig => $data ) {
									wp_unschedule_event( $timestamp, $hook, $data['args'] );
								}
							}
						}
					}
				}
				/* translators: %d: number of cron hooks. */
				$message = sprintf( __( 'Removed %d selected cron hook(s).', 'smcstylus-db-utils' ), count( $selected ) );
			} else {
				$message = __( 'No cron hooks selected.', 'smcstylus-db-utils' );
			}
		}

		// Get all scheduled events.
		$cron      = _get_cron_array();
		$all_hooks = array();

		if ( ! empty( $cron ) ) {
			foreach ( $cron as $timestamp => $cron_hooks ) {
				foreach ( $cron_hooks as $hook => $events ) {
					$all_hooks[ $hook ][] = date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
				}
			}
		}

		?>
		<div class="wrap smcstylus-db-utils-admin">
			<h1 class="wp-heading-inline">
				<?php esc_html_e( 'SMCstylus DB Utils - Cron Jobs', 'smcstylus-db-utils' ); ?>
			</h1>
			<hr class="wp-header-end">

			<?php if ( ! empty( $message ) ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php echo wp_kses_post( $message ); ?></p>
				</div>
			<?php endif; ?>

			<div class="container mt-4">
				<div class="card-smc">
					<div class="card-header bg-primary text-white">
						<?php esc_html_e( 'Scheduled Cron Events', 'smcstylus-db-utils' ); ?>
					</div>
					<div class="card-body">
						<p><?php esc_html_e( 'These are the scheduled cron hooks currently registered on your site.', 'smcstylus-db-utils' ); ?></p>

						<?php if ( ! empty( $all_hooks ) ) : ?>
							<form method="post">
								<?php wp_nonce_field( 'smcstylus_db_utils_cronjobs' ); ?>

								<div class="table-responsive">
									<table class="table table-striped table-bordered">
										<thead class="table-light">
											<tr>
												<th scope="col"><?php esc_html_e( 'Select', 'smcstylus-db-utils' ); ?></th>
												<th scope="col"><?php esc_html_e( 'Hook Name', 'smcstylus-db-utils' ); ?></th>
												<th scope="col"><?php esc_html_e( 'Next Runs', 'smcstylus-db-utils' ); ?></th>
											</tr>
										</thead>
										<tbody>
											<?php foreach ( $all_hooks as $hook => $times ) : ?>
												<tr>
													<td>
														<input type="checkbox" name="cron_hooks[]" value="<?php echo esc_attr( $hook ); ?>">
													</td>
													<td><?php echo esc_html( $hook ); ?></td>
													<td>
														<?php echo esc_html( implode( ', ', $times ) ); ?>
													</td>
												</tr>
											<?php endforeach; ?>
										</tbody>
									</table>
								</div>

								<button type="submit" name="smcstylus_cron_action" value="1" class="btn btn-danger">
									<?php esc_html_e( 'Remove Selected Cron Jobs', 'smcstylus-db-utils' ); ?>
								</button>
							</form>
						<?php else : ?>
							<p class="text-muted"><?php esc_html_e( 'No cron events found.', 'smcstylus-db-utils' ); ?></p>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
