<?php
/**
 * Hook_Registrar — thin helpers around add_action / add_filter / add_shortcode.
 *
 * @package Visifib\Door_Configurator
 */

namespace Visifib\Door_Configurator\Traits;

\defined( 'ABSPATH' ) || exit;

/**
 * Shared wrapper for attaching class methods to WordPress hooks.
 *
 * Used by every Registrable so the boilerplate of `[ $this, 'method' ]` is
 * written once and all call sites read identically.
 */
trait Hook_Registrar {

	/**
	 * Attach an action to a method on this instance.
	 *
	 * @param string $hook          WordPress hook name.
	 * @param string $method        Method on $this to call.
	 * @param int    $priority      Hook priority.
	 * @param int    $accepted_args Number of args the handler accepts.
	 */
	protected function on_action( $hook, $method, $priority = 10, $accepted_args = 1 ) {
		\add_action( $hook, [ $this, $method ], $priority, $accepted_args );
	}

	/**
	 * Attach a filter to a method on this instance.
	 *
	 * @param string $hook          WordPress hook name.
	 * @param string $method        Method on $this to call.
	 * @param int    $priority      Hook priority.
	 * @param int    $accepted_args Number of args the handler accepts.
	 */
	protected function on_filter( $hook, $method, $priority = 10, $accepted_args = 1 ) {
		\add_filter( $hook, [ $this, $method ], $priority, $accepted_args );
	}

	/**
	 * Register a shortcode bound to a method on this instance.
	 *
	 * @param string $tag    Shortcode tag.
	 * @param string $method Method on $this to call.
	 */
	protected function on_shortcode( $tag, $method ) {
		\add_shortcode( $tag, [ $this, $method ] );
	}
}
