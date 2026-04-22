<?php
/**
 * Value_Translator — translates user-selected enum values (e.g. "Left Swing",
 * "Mahogany", "Bright White") between the English master copy that React
 * ships and French. Loads its mapping from a JSON sidecar so copy can be
 * updated without touching PHP.
 *
 * @package Visifib\Door_Configurator
 */

namespace Visifib\Door_Configurator\Services;

\defined( 'ABSPATH' ) || exit;

/**
 * Small helper that maps English configurator values to other-language
 * equivalents. Silent pass-through when no mapping exists, so it's safe to
 * call on every value regardless of whether it needs translation.
 */
class Value_Translator {

	/**
	 * Parsed JSON map, keyed by 2-letter language code.
	 *
	 * @var array<string, array<string, string>>|null
	 */
	protected $map = null;

	/**
	 * Absolute path to the JSON translation file.
	 *
	 * @var string
	 */
	protected $json_path;

	/**
	 * Constructor.
	 *
	 * @param string $json_path Absolute filesystem path to value-translations.json.
	 */
	public function __construct( $json_path ) {
		$this->json_path = (string) $json_path;
	}

	/**
	 * Translate a single value into the target locale's language. Returns
	 * the original value when no translation exists, when the value is
	 * empty, or when the locale isn't mapped.
	 *
	 * @param string $value  English source value (e.g. "Left Swing").
	 * @param string $locale WP locale (e.g. 'fr_CA'). Only the leading two
	 *                       letters matter — 'fr_CA' and 'fr_FR' share the
	 *                       same French map.
	 * @return string
	 */
	public function translate( $value, $locale ) {
		$value = (string) $value;
		if ( '' === $value ) {
			return $value;
		}

		$lang = \strtolower( \substr( (string) $locale, 0, 2 ) );
		if ( '' === $lang ) {
			return $value;
		}

		$this->load();

		if ( ! isset( $this->map[ $lang ] ) || ! \is_array( $this->map[ $lang ] ) ) {
			return $value;
		}

		return isset( $this->map[ $lang ][ $value ] ) ? (string) $this->map[ $lang ][ $value ] : $value;
	}

	/**
	 * Lazy-load the JSON file the first time it's needed. Cached on this
	 * instance so successive translate() calls are free.
	 */
	protected function load() {
		if ( null !== $this->map ) {
			return;
		}

		$this->map = [];
		if ( ! \is_readable( $this->json_path ) ) {
			return;
		}

		$raw     = \file_get_contents( $this->json_path ); // phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData
		$decoded = $raw ? \json_decode( $raw, true ) : null;
		if ( \is_array( $decoded ) ) {
			unset( $decoded['_notes'] );
			$this->map = $decoded;
		}
	}
}
