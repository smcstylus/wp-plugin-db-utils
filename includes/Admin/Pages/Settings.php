<?php
/**
 * SMCstylus DB Utils – Settings page and scheduled maintenance options.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   GPL-2.0-or-later, see the LICENSE file
 * @link      https://github.com/smcstylus/wp-plugin-db-utils
 * @package   SMCStylusDBUtils
 */

namespace SMCStylus\DBUtils\Admin\Pages;

use SMCStylus\DBUtils\Plugin; // ← unified safe logger

defined( 'ABSPATH' ) || exit;

/**
 * Class Settings
 *
 * Renders the Settings page and handles saving options
 *
 * @package SMCStylus\DBUtils\Admin\Pages
 */
class Settings {

	/**
	 * Option name in wp_options table
	 *
	 * @var string
	 */
	protected static $option_name = 'smcstylus_db_utils_settings';

	/**
	 * Enqueues assets for the Settings page only
	 *
	 * @return void
	 */
	public static function enqueue_assets() {
		Plugin::wp_error_log( 'Enqueue assets called', 'Settings' );
	}

	/**
	 * Renders the Settings page
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! \SMCStylus\DBUtils\Plugin::can_manage() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'smcstylus-db-utils' ) );
		}

		$message = '';
		$error   = '';

		// Handle form submission.
		// A submit button without a value sends an empty string, so only its presence counts.
		if ( isset( $_POST['smcstylus_settings_action'] ) ) {
			check_admin_referer( 'smcstylus_db_utils_settings' );

			$result  = self::save( wp_unslash( $_POST ) );
			$message = $result['message'];
			$error   = $result['error'];
		}

		$settings = self::get_settings();

		?>

		<div class="wrap smcstylus-db-utils-admin">
			<h1 class="wp-heading-inline">
				<?php esc_html_e( 'SMCstylus DB Utils - Settings', 'smcstylus-db-utils' ); ?>
			</h1>
			<hr class="wp-header-end">

			<?php if ( ! empty( $message ) ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php echo esc_html( $message ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $error ) ) : ?>
				<div class="notice notice-error is-dismissible">
					<p><?php echo esc_html( $error ); ?></p>
				</div>
			<?php endif; ?>

			<div class="container mt-4">

				<!-- General Schedule Settings -->
				<div class="card mb-4">
					<div class="card-header bg-primary text-white">
						<?php esc_html_e( 'General Scheduling Settings', 'smcstylus-db-utils' ); ?>
					</div>
					<div class="card-body">
						<form method="post">
							<?php wp_nonce_field( 'smcstylus_db_utils_settings' ); ?>

							<div class="form-check mb-3">
								<input class="form-check-input" type="checkbox" name="schedule_enabled" id="schedule_enabled" value="yes" <?php checked( 'yes', $settings['schedule_enabled'] ); ?>>
								<label class="form-check-label" for="schedule_enabled">
									<?php esc_html_e( 'Enable automatic maintenance tasks', 'smcstylus-db-utils' ); ?>
								</label>
							</div>

							<div class="mb-3">
								<label for="schedule_frequency" class="form-label">
									<?php esc_html_e( 'Schedule Frequency', 'smcstylus-db-utils' ); ?>
								</label>
								<select class="form-select" id="schedule_frequency" name="schedule_frequency">
									<option value="daily" <?php selected( $settings['schedule_frequency'], 'daily' ); ?>>
										<?php esc_html_e( 'Daily', 'smcstylus-db-utils' ); ?>
									</option>
									<option value="weekly" <?php selected( $settings['schedule_frequency'], 'weekly' ); ?>>
										<?php esc_html_e( 'Weekly', 'smcstylus-db-utils' ); ?>
									</option>
									<option value="monthly" <?php selected( $settings['schedule_frequency'], 'monthly' ); ?>>
										<?php esc_html_e( 'Monthly', 'smcstylus-db-utils' ); ?>
									</option>
								</select>
							</div>

							<div class="mb-3">
								<label for="schedule_hour" class="form-label">
									<?php esc_html_e( 'Time of Day (HH:MM)', 'smcstylus-db-utils' ); ?>
								</label>
								<input type="time" class="form-control" id="schedule_hour" name="schedule_hour" value="<?php echo esc_attr( $settings['schedule_hour'] ); ?>">
								<div class="form-text">
									<?php esc_html_e( 'Time of day (site time zone) of the first run; later runs repeat at the chosen frequency. Orphaned data is never cleaned automatically.', 'smcstylus-db-utils' ); ?>
								</div>
							</div>

							<!-- Tasks Selection -->
							<div class="mb-3">
								<label class="form-label"><?php esc_html_e( 'Tasks to Run Automatically', 'smcstylus-db-utils' ); ?></label>

								<div class="form-check">
									<input class="form-check-input" type="checkbox" name="tasks[expired_transients]" id="task_expired_transients" value="yes" <?php checked( 'yes', $settings['tasks']['expired_transients'] ); ?>>
									<label class="form-check-label" for="task_expired_transients">
										<?php esc_html_e( 'Remove Expired Transients', 'smcstylus-db-utils' ); ?>
									</label>
								</div>

								<div class="form-check">
									<input class="form-check-input" type="checkbox" name="tasks[revisions]" id="task_revisions" value="yes" <?php checked( 'yes', $settings['tasks']['revisions'] ); ?>>
									<label class="form-check-label" for="task_revisions">
										<?php esc_html_e( 'Clean Post Revisions', 'smcstylus-db-utils' ); ?>
									</label>
								</div>

								<div class="form-check">
									<input class="form-check-input" type="checkbox" name="tasks[trashed_posts]" id="task_trashed_posts" value="yes" <?php checked( 'yes', $settings['tasks']['trashed_posts'] ); ?>>
									<label class="form-check-label" for="task_trashed_posts">
										<?php esc_html_e( 'Clean Trashed Posts', 'smcstylus-db-utils' ); ?>
									</label>
								</div>

								<div class="form-check">
									<input class="form-check-input" type="checkbox" name="tasks[optimize_database]" id="task_optimize_database" value="yes" <?php checked( 'yes', $settings['tasks']['optimize_database'] ); ?>>
									<label class="form-check-label" for="task_optimize_database">
										<?php esc_html_e( 'Optimize Database Tables', 'smcstylus-db-utils' ); ?>
									</label>
								</div>
							</div>

							<button type="submit" name="smcstylus_settings_action" value="1" class="btn btn-success">
								<?php esc_html_e( 'Save Settings', 'smcstylus-db-utils' ); ?>
							</button>
						</form>
					</div>
				</div>

				<!-- Plugin Info Card -->
				<div class="card">
					<div class="card-header bg-light  text-dark">
						<?php esc_html_e( 'Plugin Information', 'smcstylus-db-utils' ); ?>
					</div>
					<div class="card-body">
						<p>
							<strong>SMCstylus DB Utils</strong> -
							<?php
							/* translators: %s: plugin version. */
							echo esc_html( sprintf( __( 'Version %s', 'smcstylus-db-utils' ), SMCSTYLUS_DB_UTILS_VERSION ) );
							?>
						</p>
						<p><?php esc_html_e( 'This plugin helps you clean, optimize and maintain your WordPress database with ease.', 'smcstylus-db-utils' ); ?></p>
						<a href="https://smcstylus.com" target="_blank" rel="noopener" class="btn btn-primary">
							<?php esc_html_e( 'Visit Author Page', 'smcstylus-db-utils' ); ?>
						</a>
					</div>
				</div>

			</div>
		</div>
		<?php
	}

	/**
	 * Settings with defaults filled in (option absent or partial).
	 *
	 * @return array
	 */
	public static function get_settings() {
		$defaults = array(
			'schedule_enabled'   => 'no',
			'schedule_frequency' => 'daily',
			'schedule_hour'      => '02:00',
			'tasks'              => array(
				'expired_transients' => 'yes',
				'revisions'          => 'yes',
				'trashed_posts'      => 'yes',
				'optimize_database'  => 'yes',
			),
		);

		$saved = get_option( self::$option_name, array() );
		$saved = is_array( $saved ) ? $saved : array();

		$settings          = array_merge( $defaults, $saved );
		$settings['tasks'] = array_merge( $defaults['tasks'], isset( $saved['tasks'] ) && is_array( $saved['tasks'] ) ? $saved['tasks'] : array() );

		return $settings;
	}

	/**
	 * Validates and saves the posted settings, then (re)schedules the cron event.
	 *
	 * @param array $post Unslashed form data.
	 * @return string[] ['message' => ..., 'error' => ...]
	 */
	public static function save( array $post ) {
		$settings = self::get_settings();

		$settings['schedule_enabled']   = ( isset( $post['schedule_enabled'] ) && 'yes' === $post['schedule_enabled'] ) ? 'yes' : 'no';
		$settings['schedule_frequency'] = ( isset( $post['schedule_frequency'] ) && in_array( $post['schedule_frequency'], array( 'daily', 'weekly', 'monthly' ), true ) )
			? $post['schedule_frequency']
			: 'daily';

		// Validate the time of day: hours 00 to 23, minutes 00 to 59.
		$hour                      = isset( $post['schedule_hour'] ) ? (string) $post['schedule_hour'] : '';
		$settings['schedule_hour'] = preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $hour ) ? $hour : '02:00';

		// Validate tasks.
		foreach ( array( 'expired_transients', 'revisions', 'trashed_posts', 'optimize_database' ) as $task ) {
			$settings['tasks'][ $task ] = ( isset( $post['tasks'][ $task ] ) && 'yes' === $post['tasks'][ $task ] ) ? 'yes' : 'no';
		}

		update_option( self::$option_name, $settings );

		$scheduled = self::reschedule( $settings );
		if ( true !== $scheduled ) {
			return array(
				'message' => '',
				'error'   => sprintf(
					/* translators: %s: reason reported by WordPress */
					__( 'Settings were saved, but the maintenance task could not be scheduled: %s', 'smcstylus-db-utils' ),
					$scheduled
				),
			);
		}

		return array(
			'message' => __( 'Settings saved successfully.', 'smcstylus-db-utils' ),
			'error'   => '',
		);
	}

	/**
	 * Clears the cron event and, when enabled, schedules the first run at the next occurrence of the
	 * chosen hour in the site time zone.
	 *
	 * @param array $settings Settings as saved.
	 * @return true|string True on success, an error text otherwise.
	 */
	public static function reschedule( array $settings ) {
		wp_clear_scheduled_hook( 'smcstylus_db_utils_cron_event' );

		if ( 'yes' !== $settings['schedule_enabled'] ) {
			return true;
		}

		$interval = array(
			'weekly'  => 'weekly',
			'monthly' => 'smcstylus_monthly',
		)[ $settings['schedule_frequency'] ] ?? 'daily';

		list($h, $m) = array_map( 'intval', explode( ':', $settings['schedule_hour'] ) );
		$now         = new \DateTimeImmutable( 'now', wp_timezone() );
		$next        = $now->setTime( $h, $m, 0 );
		if ( $next <= $now ) {
			$next = $next->modify( '+1 day' );
		}

		// ponytail: later runs repeat at a fixed interval from the first run (a DST change shifts them by an hour).
		$result = wp_schedule_event( $next->getTimestamp(), $interval, 'smcstylus_db_utils_cron_event', array(), true );

		if ( is_wp_error( $result ) ) {
			return $result->get_error_message();
		}

		return $result ? true : __( 'unknown error', 'smcstylus-db-utils' );
	}
}
