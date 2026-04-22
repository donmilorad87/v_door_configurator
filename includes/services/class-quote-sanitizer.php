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
