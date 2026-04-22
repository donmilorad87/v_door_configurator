<?php
/**
 * Configurator mount points — printed via `get_footer` so they land
 * immediately before the theme's <footer class="site-footer">.
 *
 * The wrapper's id matches the locale-specific slug
 * (configurator / configurateur) so native anchor jumping works even
 * without JS.
 *
 * @package Visifib\Door_Configurator
 */

defined( 'ABSPATH' ) || exit;

$visifib_dc_slug  = ( 0 === strpos( get_locale(), 'fr' ) ) ? 'configurateur' : 'configurator';
$visifib_dc_title = get_the_title();
$visifib_dc_image = '';
$visifib_dc_thumb = (int) get_post_thumbnail_id();
if ( $visifib_dc_thumb > 0 ) {
	$visifib_dc_image = (string) wp_get_attachment_url( $visifib_dc_thumb );
}
?>
<dialog id="visifib-dc-loading" class="visifib-dc-loading" aria-label="<?php echo esc_attr__( 'Loading configurator', 'visifib-door-configurator' ); ?>">
	<span class="loader-configurator"></span>
</dialog>

<div id="<?php echo esc_attr( $visifib_dc_slug ); ?>" class="visifib-dc-configurator" hidden>
	<button type="button" class="visifib-dc-close" aria-label="<?php echo esc_attr__( 'Close configurator', 'visifib-door-configurator' ); ?>">
		<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
			<path d="M6 6L18 18M6 18L18 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
		</svg>
	</button>
	<div id="react-root"></div>
	<div id="react-configurator-data"
		data-title="<?php echo esc_attr( $visifib_dc_title ); ?>"
		data-picture="<?php echo esc_url( $visifib_dc_image ); ?>"></div>
</div>
