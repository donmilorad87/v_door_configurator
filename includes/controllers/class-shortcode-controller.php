<?php
/**
 * Shortcode_Controller — registers [visifib_door_configurator] and enqueues
 * its Vite-hashed JS/CSS only when the shortcode renders.
 *
 * @package Visifib\Door_Configurator
 */

namespace Visifib\Door_Configurator\Controllers;

use Visifib\Door_Configurator\Abstracts\Module;
use Visifib\Door_Configurator\Services\Vite_Manifest_Reader;

\defined( 'ABSPATH' ) || exit;

/**
 * Public-facing shortcode. Asset enqueueing happens inside render() so
 * pages without the shortcode never pay the JS/CSS cost.
 */
class Shortcode_Controller extends Module {

	const SHORTCODE     = 'visifib_door_configurator';
	const SCRIPT_HANDLE = 'visifib-door-configurator';
	const TOGGLE_HANDLE = 'visifib-door-configurator-toggle';
	const CTA_HANDLE    = 'visifib-door-configurator-cta';

	/**
	 * Manifest reader service.
	 *
	 * @var Vite_Manifest_Reader
	 */
	protected $manifest_reader;

	/**
	 * Guard against duplicate shortcode output on the same request.
	 *
	 * @var bool
	 */
	protected $rendered = false;

	/**
	 * Constructor.
	 *
	 * @param string               $plugin_path      Plugin absolute path.
	 * @param string               $plugin_url       Plugin URL.
	 * @param string               $version          Plugin version.
	 * @param Vite_Manifest_Reader $manifest_reader  Manifest reader service.
	 */
	public function __construct( $plugin_path, $plugin_url, $version, Vite_Manifest_Reader $manifest_reader ) {
		parent::__construct( $plugin_path, $plugin_url, $version );
		$this->manifest_reader = $manifest_reader;
	}

	/**
	 * Register hooks.
	 */
	public function register() {
		$this->on_shortcode( self::SHORTCODE, 'render' );
		$this->on_filter( 'script_loader_tag', 'rewrite_module_tag', 10, 3 );
	}

	/**
	 * Shortcode callback. Emits only the CTA button at the shortcode's
	 * position; the React mount points are deferred to `get_footer` so
	 * they land immediately before the theme's <footer class="site-footer">.
	 *
	 * @param array|string $attributes Shortcode attributes (unused).
	 * @return string
	 */
	public function render( $attributes = [] ) {
		unset( $attributes );

		if ( $this->rendered ) {
			return '';
		}
		$this->rendered = true;

		$this->enqueue_assets();
		\add_action( 'get_footer', [ $this, 'render_react_roots' ] );

		\ob_start();
		include $this->plugin_path . 'templates/cta-button.php';
		return (string) \ob_get_clean();
	}

	/**
	 * Print the React root + page-data div, wired on `get_footer`.
	 * Fires once per request.
	 */
	public function render_react_roots() {
		include $this->plugin_path . 'templates/react-roots.php';
	}

	/**
	 * Rewrite the React bundle's <script> tag to type="module".
	 *
	 * @param string $tag    Rendered script tag.
	 * @param string $handle Script handle.
	 * @param string $src    Script src URL.
	 * @return string
	 */
	public function rewrite_module_tag( $tag, $handle, $src ) {
		if ( self::SCRIPT_HANDLE !== $handle ) {
			return $tag;
		}
		return '<script type="module" src="' . \esc_url( $src ) . '" id="' . \esc_attr( $handle ) . '-js"></script>' . "\n";
	}

	/**
	 * Resolve Vite manifest and enqueue hashed bundles + localize data.
	 */
	protected function enqueue_assets() {
		$build_path    = $this->plugin_path . 'assets/build/';
		$build_url     = $this->plugin_url . 'assets/build/';
		$manifest_path = $build_path . '.vite/manifest.json';
		$manifest      = $this->manifest_reader->read( $manifest_path );

		if ( ! $manifest || empty( $manifest['index.html'] ) ) {
			return;
		}

		$entry = $manifest['index.html'];

		if ( ! empty( $entry['css'] ) && \is_array( $entry['css'] ) ) {
			foreach ( $entry['css'] as $css_file ) {
				\wp_enqueue_style(
					self::SCRIPT_HANDLE . '-' . \sanitize_key( \basename( $css_file ) ),
					$build_url . \ltrim( $css_file, '/' ),
					[],
					$this->version
				);
			}
		}

		if ( ! empty( $entry['file'] ) ) {
			\wp_enqueue_script(
				self::SCRIPT_HANDLE,
				$build_url . \ltrim( $entry['file'], '/' ),
				[],
				$this->version,
				true
			);

			$locale   = \get_locale();
			$url_slug = ( 0 === \strpos( $locale, 'fr' ) ) ? 'configurateur' : 'configurator';

			// Recipient email is passed per-request from the frontend so admins
			// don't have to maintain it in plugin settings. Defaults to the WP
			// admin email; site owners can override via the filter below.
			$recipient_email = (string) \apply_filters(
				'visifib_door_configurator_recipient_email',
				\get_option( 'admin_email', '' )
			);

			\wp_localize_script(
				self::SCRIPT_HANDLE,
				'visifibDoorConfigurator',
				[
					'ajax_url'        => \admin_url( 'admin-ajax.php' ),
					'nonce'           => \wp_create_nonce( 'visifib_send_quote' ),
					'action'          => 'visifib_send_quote',
					'base_url'        => \untrailingslashit( $build_url ),
					'url_slug'        => $url_slug,
					'recipient_email' => $recipient_email,
				]
			);
		}

		\wp_enqueue_script(
			self::TOGGLE_HANDLE,
			$this->plugin_url . 'assets/inline-toggle.js',
			[],                                    // No jQuery — pure vanilla JS.
			$this->version,
			true
		);

		\wp_enqueue_style(
			self::CTA_HANDLE,
			$this->plugin_url . 'assets/cta-button.css',
			[],
			$this->version
		);
	}
}
