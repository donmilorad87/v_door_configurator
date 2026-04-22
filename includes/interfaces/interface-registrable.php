<?php
/**
 * Contract for objects that attach themselves to WordPress hooks.
 *
 * @package Visifib\Door_Configurator
 */

namespace Visifib\Door_Configurator\Interfaces;

\defined( 'ABSPATH' ) || exit;

/**
 * A Registrable wires itself to the runtime at a single, explicit moment.
 *
 * Preferred over registering hooks in constructors — enables deferred
 * registration, conditional wiring (e.g. only admin-side modules on admin
 * requests), and makes unit testing possible without touching global state.
 */
interface Registrable {

	/**
	 * Attach WordPress hooks. Must be idempotent-safe on re-call.
	 *
	 * @return void
	 */
	public function register();
}
