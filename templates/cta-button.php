<?php
/**
 * Shortcode output — locale-aware CTA button that scrolls to the configurator.
 *
 * The anchor's href is the locale-specific slug (#configurator for English,
 * #configurateur for French) so a user who shares the URL or uses the back
 * button sees the same slug in the address bar regardless of JS.
 *
 * @package Visifib\Door_Configurator
 */

defined( 'ABSPATH' ) || exit;

$visifib_dc_slug = ( 0 === strpos( get_locale(), 'fr' ) ) ? 'configurateur' : 'configurator';
?>
<div class="visifib-dc-cta elementor-jet-button jet-elements">
	<div class="jet-button__container">
		<a class="jet-button__instance jet-button__instance--icon-right hover-effect-2" href="#<?php echo esc_attr( $visifib_dc_slug ); ?>">
			<div class="jet-button__plane jet-button__plane-normal"></div>
			<div class="jet-button__plane jet-button__plane-hover"></div>
			<div class="jet-button__state jet-button__state-normal">
				<span class="jet-button__icon jet-elements-icon">
					<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
						<path d="M14.4301 5.92993L20.5001 11.9999L14.4301 18.0699" stroke="currentColor" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>
						<path d="M3.5 12H20.33" stroke="currentColor" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>
					</svg>
				</span>
				<span class="jet-button__label"><?php echo esc_html__( 'Go to Configurator', 'visifib-door-configurator' ); ?></span>
			</div>
			<div class="jet-button__state jet-button__state-hover">
				<span class="jet-button__label"><?php echo esc_html__( 'Go', 'visifib-door-configurator' ); ?></span>
			</div>
		</a>
	</div>
</div>
