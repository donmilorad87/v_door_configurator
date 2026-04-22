<?php
/**
 * Plugin Name:       Visifib Door Configurator
 * Plugin URI:        https://visifib.ca/
 * Description:       React-based door configurator with a shortcode, AJAX-backed quote submission, SMTP settings, and full translations (en_US, fr_FR).
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Visifib
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       visifib-door-configurator
 * Domain Path:       /languages
 *
 * @package Visifib\Door_Configurator
 */

\defined( 'ABSPATH' ) || exit;

/**
 * Main entry — deliberately minimal. All logic lives in includes/class-plugin.php.
 * This file's only jobs are:
 *   1. Declare the constants the rest of the codebase reads.
 *   2. Register the autoloader.
 *   3. Register activation / deactivation handlers.
 *   4. Kick off the boilerplate loader on plugins_loaded.
 */

define( 'VISIFIB_DC_VERSION', '1.0.0' );
define( 'VISIFIB_DC_FILE', __FILE__ );
define( 'VISIFIB_DC_PATH', \plugin_dir_path( __FILE__ ) );
define( 'VISIFIB_DC_URL', \plugin_dir_url( __FILE__ ) );
define( 'VISIFIB_DC_BASENAME', \plugin_basename( __FILE__ ) );

/**
 * PSR-4-ish autoloader for Visifib\Door_Configurator\* using WordPress
 * file-naming conventions (lowercase, hyphen-separated, prefixed with the
 * kind: class- / interface- / trait-).
 *
 * Example mappings:
 *   Visifib\Door_Configurator\Plugin                               -> includes/class-plugin.php
 *   Visifib\Door_Configurator\Controllers\Shortcode_Controller     -> includes/controllers/class-shortcode-controller.php
 *   Visifib\Door_Configurator\Interfaces\Registrable               -> includes/interfaces/interface-registrable.php
 *   Visifib\Door_Configurator\Traits\Hook_Registrar                -> includes/traits/trait-hook-registrar.php
 *   Visifib\Door_Configurator\Abstracts\Module                     -> includes/abstracts/class-module.php
 */
\spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'Visifib\\Door_Configurator\\';
		if ( 0 !== \strpos( $class_name, $prefix ) ) {
			return;
		}

		$relative   = \substr( $class_name, \strlen( $prefix ) );
		$parts      = \explode( '\\', $relative );
		$short_name = \array_pop( $parts );

		$dir_segments = \array_map(
			static function ( $segment ) {
				return \strtolower( \str_replace( '_', '-', $segment ) );
			},
			$parts
		);

		$first = $dir_segments[0] ?? '';
		$file_prefix = 'class-';
		if ( 'interfaces' === $first ) {
			$file_prefix = 'interface-';
		} elseif ( 'traits' === $first ) {
			$file_prefix = 'trait-';
		}

		$file     = $file_prefix . \strtolower( \str_replace( '_', '-', $short_name ) ) . '.php';
		$dir_part = empty( $dir_segments ) ? '' : \implode( '/', $dir_segments ) . '/';
		$path     = VISIFIB_DC_PATH . 'includes/' . $dir_part . $file;

		if ( \is_readable( $path ) ) {
			require_once $path;
		}
	}
);

\register_activation_hook( __FILE__, [ \Visifib\Door_Configurator\Activator::class, 'activate' ] );
\register_deactivation_hook( __FILE__, [ \Visifib\Door_Configurator\Deactivator::class, 'deactivate' ] );

\add_action(
	'plugins_loaded',
	static function () {
		( new \Visifib\Door_Configurator\Plugin(
			VISIFIB_DC_PATH,
			VISIFIB_DC_URL,
			VISIFIB_DC_BASENAME
		) )->run();
	},
	20
);
