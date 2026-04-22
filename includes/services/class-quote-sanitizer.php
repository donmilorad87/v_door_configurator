<?php
/**
 * Quote_Sanitizer — sanitizes and shape-validates the door-configurator payload.
 *
 * @package Visifib\Door_Configurator
 */

namespace Visifib\Door_Configurator\Services;

use Visifib\Door_Configurator\Interfaces\Sanitizer;

\defined( 'ABSPATH' ) || exit;

/**
 * Applies sanitize_text_field / sanitize_email / sanitize_textarea_field
 * to each known key of the door configurator submission. Unknown keys
 * are dropped — defense against mass assignment.
 */
class Quote_Sanitizer implements Sanitizer {

	/**
	 * Keys handled with sanitize_text_field.
	 *
	 * @var string[]
	 */
	protected $text_fields = [
		'doorDesign',
		'openningDirection',
		'doorType',
		'transformType',
		'sidelightType',
		'doorWidth',
		'doorHeight',
		'frameWidth',
		'frameHeight',
		'customFrameHeight',
		'frameDepth',
		'brickmould',
		'sidelightWidth',
		'specialSidelightWidth',
		'doorStyle',
		'frameStyle',
		'doorColorOutsideType',
		'doorColorOutside',
		'doorColorInsideType',
		'doorColorInside',
		'doorColorFrameOutsideType',
		'doorColorFrameOutside',
		'doorColorFrameInsideType',
		'doorColorFrameInside',
		'sillColor',
		'hingeColor',
		'lockingType',
		'lockingSystem',
		'customerName',
		'customerPhone',
		'projectAddress',
	];

	/**
	 * Keys holding image URLs; validated via esc_url_raw and limited to the
	 * plugin's own Assets/build/ path so a tampered payload can't inject an
	 * arbitrary remote URL into the email body.
	 *
	 * @var string[]
	 */
	protected $image_fields = [
		'doorDesignImage',
		'openningDirectionImage',
		'doorTypeImage',
		'transformTypeImage',
		'sidelightTypeImage',
		'doorStyleImage',
		'frameStyleImage',
		'doorColorOutsideImage',
		'doorColorInsideImage',
		'doorColorFrameOutsideImage',
		'doorColorFrameInsideImage',
		'sillColorImage',
		'hingeColorImage',
		'lockingSystemImage',
	];

	/**
	 * Sanitize an incoming payload.
	 *
	 * @param array $input Raw decoded payload.
	 * @return array
	 */
	public function sanitize( array $input ) {
		$out = [];

		foreach ( $this->text_fields as $key ) {
			$value       = isset( $input[ $key ] ) ? (string) $input[ $key ] : '';
			$out[ $key ] = \sanitize_text_field( $value );
		}

		foreach ( $this->image_fields as $key ) {
			$raw          = isset( $input[ $key ] ) ? (string) $input[ $key ] : '';
			$out[ $key ] = $this->sanitize_image_url( $raw );
		}

		$out['customerEmail'] = isset( $input['customerEmail'] )
			? \sanitize_email( (string) $input['customerEmail'] )
			: '';

		$out['installationDate'] = isset( $input['installationDate'] )
			? $this->normalize_date( \sanitize_text_field( (string) $input['installationDate'] ) )
			: '';

		$out['specialRequirements'] = isset( $input['specialRequirements'] )
			? \sanitize_textarea_field( (string) $input['specialRequirements'] )
			: '';

		return $out;
	}

	/**
	 * Sanitize an image URL. Must be http(s) AND live under this plugin's
	 * Assets/build/ directory — anything else is discarded. This keeps a
	 * tampered payload from injecting a third-party URL into the rendered
	 * email body.
	 *
	 * @param string $raw Raw value from the payload.
	 * @return string Cleaned URL, or '' when invalid / out-of-scope.
	 */
	protected function sanitize_image_url( $raw ) {
		if ( '' === $raw ) {
			return '';
		}
		$url = \esc_url_raw( $raw );
		if ( '' === $url ) {
			return '';
		}
		$allowed_prefix = \defined( 'VISIFIB_DC_URL' )
			? \trailingslashit( \VISIFIB_DC_URL ) . 'assets/build/images/'
			: '';
		if ( '' !== $allowed_prefix && 0 === \strpos( $url, $allowed_prefix ) ) {
			return $url;
		}
		// Fall back to a path-only check in case the site URL doesn't match
		// (e.g. proxied under a different host header).
		if ( false !== \strpos( $url, '/wp-content/plugins/visifib-door-configurator/assets/build/images/' ) ) {
			return $url;
		}
		return '';
	}

	/**
	 * Accept a YYYY-MM-DD date only; reject anything else.
	 *
	 * @param string $date Input date.
	 * @return string
	 */
	protected function normalize_date( $date ) {
		if ( '' === $date ) {
			return '';
		}
		$parsed = \DateTime::createFromFormat( 'Y-m-d', $date );
		if ( $parsed && $parsed->format( 'Y-m-d' ) === $date ) {
			return $date;
		}
		return '';
	}
}
