<?php
/**
 * Sanitization contract.
 *
 * @package Visifib\Door_Configurator
 */

namespace Visifib\Door_Configurator\Interfaces;

\defined( 'ABSPATH' ) || exit;

/**
 * Contract for input sanitizers. One method, one responsibility.
 */
interface Sanitizer {

	/**
	 * Coerce and sanitize an input array. Unknown keys should be dropped.
	 *
	 * @param array $input Raw untrusted input.
	 * @return array
	 */
	public function sanitize( array $input );
}
