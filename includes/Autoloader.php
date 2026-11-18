<?php
/**
 * SMCstylus DB Utils – PSR-4 style autoloader for the plugin namespace.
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
 * Class Autoloader
 *
 * PSR-4-ish autoloader for the plugin.
 * Maps the namespace SMCStylus\DBUtils to the includes/ folder.
 *
 * @package SMCStylus\DBUtils
 */
class Autoloader {

	/**
	 * Base namespace prefix
	 *
	 * @var string
	 */
	protected static $prefix = 'SMCStylus\\DBUtils\\';

	/**
	 * Base directory for the namespace
	 *
	 * @var string
	 */
	protected static $base_dir;

	/**
	 * Register the autoloader
	 *
	 * @return void
	 */
	public static function register() {
		self::$base_dir = trailingslashit( __DIR__ );
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * The actual autoloader function
	 *
	 * @param string $class_name Fully qualified class name.
	 * @return void
	 */
	public static function autoload( $class_name ) {
		// Only handle classes in our namespace.
		if ( 0 !== strpos( $class_name, self::$prefix ) ) {
			return;
		}

		// Remove the namespace prefix.
		$relative_class = substr( $class_name, strlen( self::$prefix ) );

		// Replace namespace separators with directory separators.
		$relative_path = str_replace( '\\', DIRECTORY_SEPARATOR, $relative_class );

		// Build the full path to the class file.
		$file = self::$base_dir . $relative_path . '.php';

		if ( file_exists( $file ) ) {
			require $file;
		}
	}
}
