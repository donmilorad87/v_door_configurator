<?php
/**
 * Module — shared base for self-registering plugin modules.
 *
 * @package Visifib\Door_Configurator
 */

namespace Visifib\Door_Configurator\Abstracts;

use Visifib\Door_Configurator\Interfaces\Registrable;
use Visifib\Door_Configurator\Traits\Hook_Registrar;

\defined( 'ABSPATH' ) || exit;

/**
 * Base class for every plugin module. Subclasses implement register() to
 * wire their hooks; the Plugin loader then calls it on each module.
 *
 * Intentionally NOT final — modules may be extended by consumers that want
 * to swap behavior (e.g. a child class of Shortcode_Controller that serves
 * a different template).
 */
abstract class Module implements Registrable {

	use Hook_Registrar;

	/**
	 * Plugin base directory with trailing slash.
	 *
	 * @var string
	 */
	protected $plugin_path;

	/**
	 * Plugin base URL with trailing slash.
	 *
	 * @var string
	 */
	protected $plugin_url;

	/**
	 * Plugin version, used as asset cache-buster.
	 *
	 * @var string
	 */
	protected $version;

	/**
	 * Receive plugin paths/version.
	 *
	 * @param string $plugin_path Absolute plugin directory (trailing slash).
	 * @param string $plugin_url  Plugin URL (trailing slash).
	 * @param string $version     Plugin version string.
	 */
	public function __construct( $plugin_path, $plugin_url, $version ) {
		$this->plugin_path = (string) $plugin_path;
		$this->plugin_url  = (string) $plugin_url;
		$this->version     = (string) $version;
	}

	/**
	 * Attach WordPress hooks. Implemented by subclasses.
	 *
	 * @return void
	 */
	abstract public function register();
}
