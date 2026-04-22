<?php
/**
 * Settings_Repository — single point of truth for reading/writing SMTP settings.
 *
 * @package Visifib\Door_Configurator
 */

namespace Visifib\Door_Configurator\Services;

\defined( 'ABSPATH' ) || exit;

/**
 * Encapsulates get_option() / update_option() behind a small API, so the
 * rest of the plugin doesn't sprinkle WordPress option reads everywhere.
 * Also normalizes the shape returned by get_option() against defaults().
 */
class Settings_Repository {

	const OPTION_NAME = 'visifib_door_configurator_settings';

	/**
	 * Read settings, merging with defaults so keys always exist.
	 *
	 * @return array
	 */
	public function all() {
		$stored = \get_option( self::OPTION_NAME, [] );
		if ( ! \is_array( $stored ) ) {
			$stored = [];
		}
		return \array_merge( $this->defaults(), $stored );
	}

	/**
	 * Overwrite settings.
	 *
	 * @param array $new_values Merged values to persist.
	 * @return bool True if the option was updated.
	 */
	public function save( array $new_values ) {
		return (bool) \update_option( self::OPTION_NAME, $new_values );
	}

	/**
	 * True when the minimum required fields are populated. Recipient email is
	 * supplied per-request from the frontend, so it's not part of the check.
	 *
	 * @return bool
	 */
	public function is_configured() {
		$settings = $this->all();
		return ! empty( $settings['host'] )
			&& ! empty( $settings['from_email'] );
	}

	/**
	 * Default option shape.
	 *
	 * @return array
	 */
	public function defaults() {
		return [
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
	}
}
