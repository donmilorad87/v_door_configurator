<?php
/**
 * Deactivator — one-time work when the plugin is deactivated.
 *
 * @package Visifib\Door_Configurator
 */

namespace Visifib\Door_Configurator;

\defined( 'ABSPATH' ) || exit;

/**
 * Currently a no-op — kept as a WPPB-style extension point.
 *
 * Intentionally present so future site-specific subclasses can override
 * deactivate() to clear transients, schedule cleanups, etc., without
 * forking the boilerplate.
 */
class Deactivator {

	/**
	 * Fired by register_deactivation_hook().
	 *
	 * @return void
	 */
	public static function deactivate() {
		// Nothing to clean on deactivate — settings persist until uninstall.
	}
}
