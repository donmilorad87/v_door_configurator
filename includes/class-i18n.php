<?php
/**
 * I18n — binds the textdomain to /languages on plugins_loaded.
 *
 * @package Visifib\Door_Configurator
 */

namespace Visifib\Door_Configurator;

use Visifib\Door_Configurator\Interfaces\Registrable;
use Visifib\Door_Configurator\Traits\Hook_Registrar;

\defined( 'ABSPATH' ) || exit;

/**
 * Loads .mo files for the plugin. WordPress resolves the current locale
 * via get_locale() and falls back to en_US when no translation is found.
 */
class I18n implements Registrable {

	use Hook_Registrar;

	/**
	 * Plugin basename — the relative path from wp-content/plugins.
	 *
	 * @var string
	 */
	protected $plugin_basename;

	/**
	 * Textdomain slug.
	 *
	 * @var string
	 */
	protected $textdomain;

	/**
	 * Constructor.
	 *
	 * @param string $plugin_basename Result of plugin_basename( __FILE__ ) from the main file.
	 * @param string $textdomain      Textdomain slug.
	 */
	public function __construct( $plugin_basename, $textdomain ) {
		$this->plugin_basename = (string) $plugin_basename;
		$this->textdomain      = (string) $textdomain;
	}

	/**
	 * Hook in at init (core-recommended; avoids the early-translation notice).
	 */
	public function register() {
		$this->on_action( 'init', 'load_textdomain' );
	}

	/**
	 * Load the textdomain from the /languages folder.
	 */
	public function load_textdomain() {
		\load_plugin_textdomain(
			$this->textdomain,
			false,
			\dirname( $this->plugin_basename ) . '/languages'
		);
	}
}
