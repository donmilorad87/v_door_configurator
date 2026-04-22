<?php
/**
 * Plugin — boilerplate orchestrator. Instantiates modules + services,
 * wires dependencies, and runs the loader.
 *
 * @package Visifib\Door_Configurator
 */

namespace Visifib\Door_Configurator;

use Visifib\Door_Configurator\Admin\Settings_Page;
use Visifib\Door_Configurator\Ajax\Send_Quote_Handler;
use Visifib\Door_Configurator\Controllers\Shortcode_Controller;
use Visifib\Door_Configurator\Services\Phpmailer_Mailer;
use Visifib\Door_Configurator\Services\Quote_Email_Builder;
use Visifib\Door_Configurator\Services\Quote_Sanitizer;
use Visifib\Door_Configurator\Services\Settings_Repository;
use Visifib\Door_Configurator\Services\Value_Translator;
use Visifib\Door_Configurator\Services\Vite_Manifest_Reader;

\defined( 'ABSPATH' ) || exit;

/**
 * Central bootstrap. Not a singleton pattern on purpose — constructor
 * takes explicit dependencies so tests can drive it with fakes.
 */
class Plugin {

	const VERSION    = '1.0.0';
	const TEXTDOMAIN = 'visifib-door-configurator';

	/**
	 * Absolute path to the plugin directory (trailing slash).
	 *
	 * @var string
	 */
	protected $plugin_path;

	/**
	 * Plugin URL (trailing slash).
	 *
	 * @var string
	 */
	protected $plugin_url;

	/**
	 * Plugin basename (e.g. "visifib-door-configurator/visifib-door-configurator.php").
	 *
	 * @var string
	 */
	protected $plugin_basename;

	/**
	 * Hook loader.
	 *
	 * @var Loader
	 */
	protected $loader;

	/**
	 * Constructor.
	 *
	 * @param string $plugin_path     Absolute plugin directory.
	 * @param string $plugin_url      Plugin URL.
	 * @param string $plugin_basename plugin_basename( __FILE__ ).
	 */
	public function __construct( $plugin_path, $plugin_url, $plugin_basename ) {
		$this->plugin_path     = (string) $plugin_path;
		$this->plugin_url      = (string) $plugin_url;
		$this->plugin_basename = (string) $plugin_basename;
		$this->loader          = new Loader();
	}

	/**
	 * Wire up every module + service and kick off hook registration.
	 *
	 * @return void
	 */
	public function run() {
		$this->register_i18n();
		$this->register_public_modules();
		if ( \is_admin() ) {
			$this->register_admin_modules();
		}
		$this->loader->run();
	}

	/**
	 * Queue i18n so translations load on init.
	 */
	protected function register_i18n() {
		$this->loader->add( new I18n( $this->plugin_basename, self::TEXTDOMAIN ) );
	}

	/**
	 * Queue modules that run on every request.
	 */
	protected function register_public_modules() {
		$shortcode = new Shortcode_Controller(
			$this->plugin_path,
			$this->plugin_url,
			self::VERSION,
			new Vite_Manifest_Reader()
		);

		$settings_repo    = new Settings_Repository();
		$sanitizer        = new Quote_Sanitizer();
		$value_translator = new Value_Translator( $this->plugin_path . 'includes/data/value-translations.json' );
		$email_builder    = new Quote_Email_Builder( $value_translator );
		$mailer_factory   = function () use ( $settings_repo ) {
			return new Phpmailer_Mailer( $this->plugin_path, $settings_repo );
		};

		$send_quote = new Send_Quote_Handler(
			$this->plugin_path,
			$this->plugin_url,
			self::VERSION,
			$sanitizer,
			$email_builder,
			$settings_repo,
			$mailer_factory
		);

		$this->loader->add( $shortcode );
		$this->loader->add( $send_quote );
	}

	/**
	 * Queue admin-only modules.
	 */
	protected function register_admin_modules() {
		$this->loader->add(
			new Settings_Page(
				$this->plugin_path,
				$this->plugin_url,
				self::VERSION,
				new Settings_Repository()
			)
		);
	}
}
