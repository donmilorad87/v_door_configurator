<?php
/**
 * Ajax_Response — shared success/error JSON responders.
 *
 * @package Visifib\Door_Configurator
 */

namespace Visifib\Door_Configurator\Traits;

\defined( 'ABSPATH' ) || exit;

/**
 * Standardizes JSON output across every AJAX handler.
 *
 * Methods terminate the request — they return `never` semantically.
 */
trait Ajax_Response {

	/**
	 * Respond with `{ success: true, data: ... }` and terminate.
	 *
	 * @param array|string $payload Data to return to the client.
	 * @return void
	 */
	protected function respond_success( $payload = [] ) {
		\wp_send_json_success( $payload );
	}

	/**
	 * Respond with `{ success: false, data: { message } }` and terminate.
	 *
	 * @param string $message   Human-readable error, already translated.
	 * @param int    $http_code HTTP status code (defaults to 400).
	 * @return void
	 */
	protected function respond_error( $message, $http_code = 400 ) {
		\wp_send_json_error( [ 'message' => (string) $message ], (int) $http_code );
	}
}
