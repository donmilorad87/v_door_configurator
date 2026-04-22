<?php
/**
 * Activator — one-time work when the plugin is activated.
 *
 * @package Visifib\Door_Configurator
 */

namespace Visifib\Door_Configurator;

\defined( 'ABSPATH' ) || exit;

/**
 * Seeds a sane default for the settings option so the admin notice can tell
 * whether the administrator has ever opened the page.
 */
class Activator {

	/**
	 * WordPress option key used to store SMTP settings.
	 *
	 * @var string
	 */
	const OPTION = 'visifib_door_configurator_settings';

	/**
	 * Fired by register_activation_hook().
	 *
	 * @return void
	 */
	public static function activate() {
		$defaults = [
			'host'             => '',
			'port'             => 587,
			'encryption'       => 'tls',
			'auth'             => true,
			'username'         => '',
			'password'         => '',
			'from_email'       => '',
			'from_name'        => 'Door Configurator',
			'to_email'         => '',
			'admin_from_email' => 'configurator@visifib.ca',
			'admin_from_name'  => 'Visifib Website Order',
		];

		$existing = \get_option( self::OPTION, null );
		if ( null === $existing ) {
			\add_option( self::OPTION, $defaults );
			return;
		}

		// Existing install: back-fill any keys the admin hasn't yet set,
		// without clobbering values they've already configured.
		if ( \is_array( $existing ) ) {
			$merged = \array_merge( $defaults, $existing );
			if ( ! isset( $existing['admin_from_email'] ) ) {
				$merged['admin_from_email'] = $defaults['admin_from_email'];
			}
			if ( ! isset( $existing['admin_from_name'] ) ) {
				$merged['admin_from_name'] = $defaults['admin_from_name'];
			}
			if ( $merged !== $existing ) {
				\update_option( self::OPTION, $merged );
			}
		}
	}
}
