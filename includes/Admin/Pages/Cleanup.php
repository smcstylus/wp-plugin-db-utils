<?php
/**
 * SMCstylus DB Utils – Cleanup page and its AJAX handler.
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
 * Class Cleanup
 *
 * Handles the Cleanup page rendering and AJAX processing
 *
 * @package SMCStylus\DBUtils\Admin\Pages
 */
class Cleanup {

	/**
	 * Registers the AJAX handler.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'wp_ajax_smcstylus_db_utils_cleanup', array( __CLASS__, 'ajax_handler' ) );
	}

	/**
	 * Enqueues assets for the Cleanup page only
	 *
	 * @return void
	 */
	public static function enqueue_assets() {
		Plugin::wp_error_log( 'Enqueue assets called (Cleanup)', 'Cleanup' );

		wp_enqueue_script(
			'smcstylus-db-utils-cleanup',
			SMCSTYLUS_DB_UTILS_URL . 'assets/js/admin-cleanup.js',
			array( 'jquery' ),
			SMCSTYLUS_DB_UTILS_VERSION,
			true
		);

		wp_localize_script(
			'smcstylus-db-utils-cleanup',
			'SMCStylusCleanup',
			array(
				'ajaxUrl'            => admin_url( 'admin-ajax.php' ),
				'nonce'              => wp_create_nonce( 'smcstylus_db_utils_cleanup' ),
				'noSelection'        => __( 'Please select at least one cleanup task.', 'smcstylus-db-utils' ),
				'genericError'       => __( 'AJAX request failed. Please try again.', 'smcstylus-db-utils' ),
				'confirmDestructive' => __( 'Trashed posts and drafts will be permanently deleted. This cannot be undone. Continue?', 'smcstylus-db-utils' ),
				'labels'             => array(
					/* translators: %d: number of items. */
					'revisions' => __( 'Post Revisions (%d)', 'smcstylus-db-utils' ),
					/* translators: %d: number of items. */
					'trash'     => __( 'Trashed Posts (%d)', 'smcstylus-db-utils' ),
					/* translators: %d: number of items. */
					'drafts'    => __( 'Drafts (%d)', 'smcstylus-db-utils' ),
					/* translators: %d: number of items. */
					'spam'      => __( 'Spam Comments (%d)', 'smcstylus-db-utils' ),
				),
			)
		);
	}

	/**
	 * Renders the Cleanup admin page
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! \SMCStylus\DBUtils\Plugin::can_manage() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'smcstylus-db-utils' ) );
		}

		$counts = Maintenance::cleanup_counts();
		?>

		<div class="wrap smcstylus-db-utils-admin">
			<h1 class="wp-heading-inline">
				<?php esc_html_e( 'SMCstylus DB Utils - Cleanup', 'smcstylus-db-utils' ); ?>
			</h1>
			<hr class="wp-header-end">

			<div id="smcstylus-cleanup-message"></div>

			<div class="container mt-4">
				<div class="card-smc">
					<div class="card-header bg-primary text-white">
						<?php esc_html_e( 'Clean Up Your Database', 'smcstylus-db-utils' ); ?>
					</div>

					<div class="card-body">
						<p><?php esc_html_e( 'Select the items you want to clean up from your database.', 'smcstylus-db-utils' ); ?></p>

						<form id="smcstylus-cleanup-form">
							<?php wp_nonce_field( 'smcstylus_db_utils_cleanup', 'smcstylus_cleanup_nonce' ); ?>

							<?php
							// Render checkbox helper.
							$checkboxes = array(
								/* translators: %d: number of items. */
								'revisions' => __( 'Post Revisions (%d)', 'smcstylus-db-utils' ),
								/* translators: %d: number of items. */
								'trash'     => __( 'Trashed Posts (%d)', 'smcstylus-db-utils' ),
								/* translators: %d: number of items. */
								'drafts'    => __( 'Drafts (%d)', 'smcstylus-db-utils' ),
								/* translators: %d: number of items. */
								'spam'      => __( 'Spam Comments (%d)', 'smcstylus-db-utils' ),
							);

							foreach ( $checkboxes as $key => $label ) :
								?>
								<div class="form-check d-flex align-items-center mb-2">
									<input class="form-check-input me-2" type="checkbox"
											name="cleanup_tasks[]" value="<?php echo esc_attr( $key ); ?>"
											id="<?php echo esc_attr( $key ); ?>">

									<label class="form-check-label mb-0" for="<?php echo esc_attr( $key ); ?>">
										<?php echo esc_html( sprintf( $label, $counts[ $key ] ) ); ?>
									</label>
								</div>
							<?php endforeach; ?>

							<button type="submit" class="btn btn-success mt-3">
								<span class="spinner-border spinner-border-sm me-2 d-none" role="status" aria-hidden="true"></span>
								<?php esc_html_e( 'Run Cleanup', 'smcstylus-db-utils' ); ?>
							</button>
						</form>

						<p class="text-muted mt-3">
							<?php esc_html_e( 'Cleaning unnecessary data can improve performance. Trashed posts and drafts are deleted permanently and you will be asked to confirm. Take a backup first.', 'smcstylus-db-utils' ); ?>
						</p>
					</div>
				</div>
			</div>
		</div>

		<?php
	}

	/**
	 * Task key => [Maintenance method, needs explicit confirmation].
	 *
	 * @var array
	 */
	protected static $tasks = array(
		'revisions' => array( 'delete_revisions', false ),
		'trash'     => array( 'delete_trashed_posts', true ),
		'drafts'    => array( 'delete_drafts', true ),
		'spam'      => array( 'delete_spam_comments', false ),
	);

	/**
	 * Handles AJAX cleanup requests
	 *
	 * @return void (JSON)
	 */
	public static function ajax_handler() {
		Plugin::authorize_ajax( 'smcstylus_db_utils_cleanup' );

		$tasks     = isset( $_POST['cleanup_tasks'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['cleanup_tasks'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- authorize_ajax() verified the nonce.
		$confirmed = isset( $_POST['confirm_destructive'] ) && '1' === wp_unslash( $_POST['confirm_destructive'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by the callbacks or compared with a constant.
		$messages  = array();
		$errors    = array();

		if ( empty( $tasks ) ) {
			wp_send_json_error( array( 'message' => __( 'No cleanup tasks selected.', 'smcstylus-db-utils' ) ) );
		}

		foreach ( array_unique( $tasks ) as $task ) {
			if ( ! isset( self::$tasks[ $task ] ) ) {
				$errors[] = __( 'Unknown cleanup task.', 'smcstylus-db-utils' );
				continue;
			}

			list($method, $destructive) = self::$tasks[ $task ];

			if ( $destructive && ! $confirmed ) {
				$errors[] = __( 'Confirmation is required to delete trashed posts or drafts.', 'smcstylus-db-utils' );
				continue;
			}

			list($deleted, $remaining) = Maintenance::$method();
			$messages[]                = self::message( $task, $deleted, $remaining );
		}

		wp_send_json_success(
			array(
				'messages' => $messages,
				'errors'   => $errors,
				'counts'   => Maintenance::cleanup_counts(),
			)
		);
	}

	/**
	 * Result sentence for one task.
	 *
	 * @param string $task Cleanup task key.
	 * @param int    $deleted Number of items deleted.
	 * @param int    $remaining Number of items left.
	 * @return string
	 */
	protected static function message( $task, $deleted, $remaining ) {
		$done = array(
			/* translators: %d: number of items deleted. */
			'revisions' => __( 'Deleted %d revisions.', 'smcstylus-db-utils' ),
			/* translators: %d: number of items deleted. */
			'trash'     => __( 'Deleted %d trashed posts.', 'smcstylus-db-utils' ),
			/* translators: %d: number of items deleted. */
			'drafts'    => __( 'Deleted %d drafts.', 'smcstylus-db-utils' ),
			/* translators: %d: number of items deleted. */
			'spam'      => __( 'Deleted %d spam comments.', 'smcstylus-db-utils' ),
		)[ $task ];

		$text = sprintf( $done, $deleted );

		if ( $remaining > 0 ) {
			/* translators: %d: number of items that are still left */
			$text .= ' ' . sprintf( __( '%d remaining, run the cleanup again to continue.', 'smcstylus-db-utils' ), $remaining );
		}

		return $text;
	}
}
