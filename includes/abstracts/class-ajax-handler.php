<?php
/**
 * Ajax_Handler — base for admin-ajax.php action handlers.
 *
 * @package Visifib\Door_Configurator
 */

namespace Visifib\Door_Configurator\Abstracts;

use Visifib\Door_Configurator\Traits\Ajax_Response;

\defined( 'ABSPATH' ) || exit;

/**
 * Base class for AJAX handlers: registers both privileged and unprivileged
 * hooks for a single action, verifies the nonce for every request, then
 * delegates to handle().
 *
 * Subclasses only need to override:
 *  - the two constants (ACTION, NONCE) via action() / nonce() accessors
 *  - handle(): the business logic, using respond_success()/respond_error()
 *    from the Ajax_Response trait.
 */
abstract class Ajax_Handler extends Module {

	use Ajax_Response;

	/**
	 * Attach both privileged and unprivileged hooks for the action.
	 */
	public function register() {
		$action = $this->action();
		$this->on_action( 'wp_ajax_' . $action, 'dispatch' );
		$this->on_action( 'wp_ajax_nopriv_' . $action, 'dispatch' );
	}

	/**
	 * Nonce-gated entry point invoked by WordPress.
	 */
	public function dispatch() {
		\check_ajax_referer( $this->nonce(), 'nonce' );
		$this->handle();
	}

	/**
	 * Action name (e.g. "visifib_send_quote").
	 *
	 * @return string
	 */
	abstract protected function action();

	/**
	 * Nonce action name (typically the same string as action()).
	 *
	 * @return string
	 */
	abstract protected function nonce();

	/**
	 * Business logic. Must terminate via respond_success() / respond_error().
	 *
	 * @return void
	 */
	abstract protected function handle();
}
