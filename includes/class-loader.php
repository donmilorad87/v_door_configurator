<?php
/**
 * Loader — collects Registrable modules and runs their register() in one pass.
 *
 * @package Visifib\Door_Configurator
 */

namespace Visifib\Door_Configurator;

use Visifib\Door_Configurator\Interfaces\Registrable;

\defined( 'ABSPATH' ) || exit;

/**
 * Thin registry of Registrable modules.
 *
 * Kept simple: push modules via add(), then call run() at plugins_loaded.
 * Intentionally not final so sites can swap in a Loader that decorates
 * register() calls (e.g. profiling, sandboxing).
 */
class Loader {

	/**
	 * Modules queued to register.
	 *
	 * @var Registrable[]
	 */
	protected $modules = [];

	/**
	 * Queue a module for registration.
	 *
	 * @param Registrable $module Module to add.
	 * @return self
	 */
	public function add( Registrable $module ) {
		$this->modules[] = $module;
		return $this;
	}

	/**
	 * Run register() on every queued module.
	 *
	 * @return void
	 */
	public function run() {
		foreach ( $this->modules as $module ) {
			$module->register();
		}
	}
}
