<?php
/**
 * SMCstylus DB Utils – dashboard page.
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
 * Class Dashboard
 *
 * Renders the main dashboard page
 *
 * @package SMCStylus\DBUtils\Admin\Pages
 */
class Dashboard {

	/**
	 * Renders the Dashboard page
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! \SMCStylus\DBUtils\Plugin::can_manage() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'smcstylus-db-utils' ) );
		}

		global $wpdb;

		// This site's tables only (the same list as the Tables and Backup pages), not every table of the database.
		$site_tables = array_flip( Maintenance::plugin_tables() );
		$total_size  = 0;
		$table_count = 0;

		foreach ( (array) $wpdb->get_results( 'SHOW TABLE STATUS', ARRAY_A ) as $table ) {
			if ( ! isset( $site_tables[ $table['Name'] ] ) ) {
				continue;
			}

			$total_size += (int) $table['Data_length'] + (int) $table['Index_length'];
			++$table_count;
		}

		?>
	<div class="wrap smcstylus-db-utils-admin">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'SMCstylus DB Utils – Dashboard', 'smcstylus-db-utils' ); ?></h1>
	<hr class="wp-header-end">

	<div class="container-fluid mt-4">

	<!-- Important Notifications -->
	<div class="card border-warning mb-4 shadow-sm">
		<div class="card-body d-flex justify-content-between align-items-center">
		<div>
			<h5 class="text-warning mb-1">
			⚠️ <?php esc_html_e( 'PLUGIN NOTICE', 'smcstylus-db-utils' ); ?>
			</h5>
			<p class="mb-0">
			<?php esc_html_e( 'You are using SMCstylus DB Utils version', 'smcstylus-db-utils' ); ?>
			<strong><?php echo esc_html( SMCSTYLUS_DB_UTILS_VERSION ); ?></strong>.
			<?php esc_html_e( 'Check for updates to get the latest improvements and security fixes.', 'smcstylus-db-utils' ); ?>
			</p>
		</div>
		<a href="https://www.smcstylus.com" target="_blank" rel="noopener" class="btn btn-warning">
			<?php esc_html_e( 'Check Updates', 'smcstylus-db-utils' ); ?>
		</a>
		</div>
	</div>

	<div class="row">

		<!-- Database Status -->
		<div class="col-lg-4 mb-4">
		<div class="card shadow-sm h-100">
			<div class="card-header bg-primary text-white">
			<?php esc_html_e( 'Database Status', 'smcstylus-db-utils' ); ?>
			</div>
			<div class="card-body">
			<p class="mb-2">
				<strong><?php esc_html_e( 'Total Tables:', 'smcstylus-db-utils' ); ?></strong>
				<?php echo esc_html( $table_count ); ?>
			</p>
			<p class="mb-3">
				<strong><?php esc_html_e( 'Total Size:', 'smcstylus-db-utils' ); ?></strong>
				<?php echo esc_html( size_format( $total_size ) ); ?>
			</p>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=smcstylus-db-utils-tables' ) ); ?>" class="btn btn-outline-primary w-100">
				<?php esc_html_e( 'View Tables', 'smcstylus-db-utils' ); ?>
			</a>
			</div>
		</div>
		</div>

		<!-- Quick Maintenance -->
		<div class="col-lg-4 mb-4">
		<div class="card shadow-sm h-100">
			<div class="card-header bg-success text-white">
			<?php esc_html_e( 'Quick Maintenance', 'smcstylus-db-utils' ); ?>
			</div>
			<div class="card-body">
			<p><?php esc_html_e( 'Perform quick maintenance tasks on your database:', 'smcstylus-db-utils' ); ?></p>
			<div class="d-grid gap-2">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=smcstylus-db-utils-cleanup' ) ); ?>" class="btn btn-success">
				✅ <?php esc_html_e( 'Cleanup', 'smcstylus-db-utils' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=smcstylus-db-utils-tables' ) ); ?>" class="btn btn-primary">
				🛠️ <?php esc_html_e( 'Optimize/Repair Tables', 'smcstylus-db-utils' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=smcstylus-db-utils-backup' ) ); ?>" class="btn btn-warning">
				💾 <?php esc_html_e( 'Backup Database', 'smcstylus-db-utils' ); ?>
				</a>
			</div>
			</div>
		</div>
		</div>

		<!-- Scheduled Tasks -->
		<div class="col-lg-4 mb-4">
		<div class="card shadow-sm h-100">
			<div class="card-header bg-info text-white">
			<?php esc_html_e( 'Scheduled Tasks', 'smcstylus-db-utils' ); ?>
			</div>
			<div class="card-body">
			<p class="mb-3">
				<?php esc_html_e( 'Manage and review your automated maintenance schedules.', 'smcstylus-db-utils' ); ?>
			</p>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=smcstylus-db-utils-settings' ) ); ?>" class="btn btn-info w-100">
				⚙️ <?php esc_html_e( 'Go to Settings', 'smcstylus-db-utils' ); ?>
			</a>
			</div>
		</div>
		</div>
	</div>

	<!-- About & Links -->
	<div class="card border-secondary mb-4 shadow-sm">
		<div class="card-header bg-secondary text-white">
		<?php esc_html_e( 'About this Plugin', 'smcstylus-db-utils' ); ?>
		</div>
		<div class="card-body">
		<p>
			<?php esc_html_e( 'SMCstylus DB Utils helps you maintain, clean, and optimize your WordPress database. Remove orphaned data, manage transients, repair and optimize tables, schedule regular maintenance, and back up your database.', 'smcstylus-db-utils' ); ?>
		</p>
		<div class="d-flex justify-content-between align-items-center">
			<span>
			<strong><?php esc_html_e( 'Author:', 'smcstylus-db-utils' ); ?></strong>
			<a href="https://www.smcstylus.com" target="_blank" rel="noopener">
				SMCstylus
			</a>
			</span>
			<a href="https://www.smcstylus.com/docs" target="_blank" rel="noopener" class="btn btn-outline-secondary">
			<?php esc_html_e( 'View Documentation', 'smcstylus-db-utils' ); ?>
			</a>
		</div>
		</div>
	</div>
	</div>
</div>

		<?php
	}
}
