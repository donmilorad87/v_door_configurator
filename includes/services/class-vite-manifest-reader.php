<?php
/**
 * Vite_Manifest_Reader — loads and caches a Vite-generated manifest.json.
 *
 * @package Visifib\Door_Configurator
 */

namespace Visifib\Door_Configurator\Services;

\defined( 'ABSPATH' ) || exit;

/**
 * Reads a Vite manifest.json. Instance-level cache keyed by path; the
 * service is instantiated once via the Plugin container, so a page can
 * include the shortcode multiple times without re-reading the file.
 */
class Vite_Manifest_Reader {

	/**
	 * In-process cache keyed by absolute path.
	 *
	 * @var array<string, array|null>
	 */
	protected $cache = [];

	/**
	 * Read and decode a Vite manifest.
	 *
	 * @param string $absolute_path Absolute filesystem path to manifest.json.
	 * @return array|null Decoded manifest, or null when unavailable/invalid.
	 */
	public function read( $absolute_path ) {
		if ( \array_key_exists( $absolute_path, $this->cache ) ) {
			return $this->cache[ $absolute_path ];
		}

		if ( ! \is_readable( $absolute_path ) ) {
			$this->debug_log( 'Manifest missing: ' . $absolute_path );
			$this->cache[ $absolute_path ] = null;
			return null;
		}

		$raw     = \file_get_contents( $absolute_path ); // phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData
		$decoded = $raw ? \json_decode( $raw, true ) : null;

		if ( ! \is_array( $decoded ) ) {
			$this->debug_log( 'Manifest decode failed: ' . $absolute_path );
			$this->cache[ $absolute_path ] = null;
			return null;
		}

		$this->cache[ $absolute_path ] = $decoded;
		return $decoded;
	}

	/**
	 * Log a message when WP_DEBUG is enabled.
	 *
	 * @param string $message Message to log.
	 */
	protected function debug_log( $message ) {
		if ( \defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			\error_log( '[visifib-door-configurator] ' . $message );
		}
	}
}
