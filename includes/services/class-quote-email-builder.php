<?php
/**
 * Quote_Email_Builder — composes the HTML email body for a quote submission.
 *
 * @package Visifib\Door_Configurator
 */

namespace Visifib\Door_Configurator\Services;

\defined( 'ABSPATH' ) || exit;

/**
 * Builds a polished transactional email using a warm cream-and-ink palette
 * inspired by the Visifib brand logos: light-cream outer field, ivory
 * container, warm beige accents (#b9b8a8), near-black type / footer band
 * (#191919). Email-safe — all layout via nested tables, styles inline, no
 * flexbox/grid, MSO-friendly, 640 px container.
 *
 * Both row LABELS (via WP i18n) and the submitted VALUES (via
 * Value_Translator + JSON map) are translated into the render locale so
 * French recipients see a fully French email.
 */
class Quote_Email_Builder {

	const OUTER_BG    = '#f1f2f4';
	const CARD_BG     = '#ffffff';
	const DIVIDER     = '#e3e5e8';
	const INK         = '#111215';
	const INK_MUTED   = '#3d4046';
	const SECONDARY   = '#6a6e74';
	const ACCENT      = '#9b9fa6';
	const ALT_ROW     = '#f8f9fa';

	const LOGO_DARK   = 'https://www.visifib.ca/wp-content/uploads/2026/04/download.jpeg';
	const LOGO_WHITE  = 'https://www.visifib.ca/wp-content/uploads/2025/08/Visifib-logosb.svg';

	/**
	 * Value translator (English enum → French enum).
	 *
	 * @var Value_Translator|null
	 */
	protected $value_translator;

	/**
	 * Constructor.
	 *
	 * @param Value_Translator|null $value_translator Optional — when null,
	 *                                                values render in their
	 *                                                original English form.
	 */
	public function __construct( Value_Translator $value_translator = null ) {
		$this->value_translator = $value_translator;
	}

	/**
	 * Build the HTML email body.
	 *
	 * @param array       $data     Sanitized payload.
	 * @param string|null $locale   Optional WP locale (e.g. 'fr_CA', 'en_US').
	 *                              Drives BOTH label translations (via the
	 *                              .mo file swap) and value translations
	 *                              (via Value_Translator).
	 * @param string      $audience 'customer' (default) or 'admin'. Changes
	 *                              the greeting copy — admin gets an action
	 *                              prompt, customer gets a thank-you.
	 * @return string Fully composed HTML document.
	 */
	public function build( array $data, $locale = null, $audience = 'customer' ) {
		$swapped = false;
		if ( $locale ) {
			$mo = \WP_PLUGIN_DIR . '/visifib-door-configurator/languages/visifib-door-configurator-' . $locale . '.mo';
			\unload_textdomain( 'visifib-door-configurator' );
			if ( \is_readable( $mo ) ) {
				\load_textdomain( 'visifib-door-configurator', $mo );
			}
			$swapped = true;
		}

		// TranslatePress hooks the `gettext` filter at request start and
		// re-translates every __() result into the active frontend locale.
		// That's fine on the public site, but here it would clobber our
		// per-email locale swap (English customer → still gets French body
		// because TP translates after our .mo lookup). We temporarily clear
		// the gettext filter stack so our .mo wins cleanly, and restore it
		// afterwards.
		$saved_filters = $this->suspend_gettext_filters();

		try {
			$html = $this->render_html( $data, (string) $locale, (string) $audience );
			$html = $this->strip_trp_markers( $html );
		} finally {
			$this->resume_gettext_filters( $saved_filters );
			if ( $swapped ) {
				\unload_textdomain( 'visifib-door-configurator' );
				\load_plugin_textdomain(
					'visifib-door-configurator',
					false,
					\dirname( \VISIFIB_DC_BASENAME ) . '/languages'
				);
			}
		}

		return $html;
	}

	/**
	 * Detach the gettext-family filter hooks so third-party translators
	 * (notably TranslatePress) can't re-translate our per-locale output.
	 * Returns the saved filter hooks for restoration.
	 *
	 * @return array<string, \WP_Hook|null>
	 */
	protected function suspend_gettext_filters() {
		global $wp_filter;
		$hooks  = [ 'gettext', 'ngettext', 'gettext_with_context', 'ngettext_with_context' ];
		$saved  = [];
		foreach ( $hooks as $hook ) {
			$saved[ $hook ] = isset( $wp_filter[ $hook ] ) ? $wp_filter[ $hook ] : null;
			if ( isset( $wp_filter[ $hook ] ) ) {
				unset( $wp_filter[ $hook ] );
			}
		}
		return $saved;
	}

	/**
	 * Restore the filter hooks cleared by suspend_gettext_filters().
	 *
	 * @param array<string, \WP_Hook|null> $saved Previously saved hooks.
	 */
	protected function resume_gettext_filters( array $saved ) {
		global $wp_filter;
		foreach ( $saved as $hook => $obj ) {
			if ( $obj instanceof \WP_Hook ) {
				$wp_filter[ $hook ] = $obj;
			}
		}
	}

	/**
	 * Render the full email document. Assumes the desired locale is already
	 * active for label translation.
	 *
	 * @param array  $data     Sanitized payload.
	 * @param string $locale   WP locale used for value translation.
	 * @param string $audience 'customer' or 'admin' — picks the greeting copy.
	 * @return string
	 */
	protected function render_html( array $data, $locale, $audience = 'customer' ) {
		$sections_html = $this->render_sections( $this->sections_for_data( $data, $locale ) );

		if ( 'admin' === $audience ) {
			$greeting_title = \__( 'A new order has arrived', 'visifib-door-configurator' );
			$greeting_body  = \__( 'The configuration below was just submitted — review the details and follow up with the customer.', 'visifib-door-configurator' );
		} else {
			$greeting_title = \__( 'You have completed the order', 'visifib-door-configurator' );
			$greeting_body  = \__( 'Thank you for your purchase. Our team will be in touch shortly to confirm the details below.', 'visifib-door-configurator' );
		}

		$details_kicker = \__( 'Order summary', 'visifib-door-configurator' );
		$details_head   = \__( 'Order details:', 'visifib-door-configurator' );

		$footer_contact = 'Daniel';
		$footer_phone   = '450-803-2657';
		$footer_addr    = '24 Arpin, Lanoraie, Quebec, Canada, J0K 1E0';
		$footer_email   = 'info@visifib.ca';

		\ob_start();
		?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<title><?php echo \esc_html( $details_head ); ?></title>
</head>
<body style="margin:0;padding:0;background:<?php echo \esc_attr( self::OUTER_BG ); ?>;-webkit-font-smoothing:antialiased;">

	<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:<?php echo \esc_attr( self::OUTER_BG ); ?>;">
		<tr>
			<td align="center" style="padding:32px 16px;">

				<!--[if mso]>
				<table role="presentation" width="720" cellpadding="0" cellspacing="0" border="0"><tr><td>
				<![endif]-->
				<table role="presentation" width="720" cellpadding="0" cellspacing="0" border="0" style="width:720px;max-width:720px;background:<?php echo \esc_attr( self::CARD_BG ); ?>;border-radius:8px;box-shadow:0 4px 18px rgba(25,25,25,0.08);overflow:hidden;">

					<tr>
						<td align="center" style="padding:48px 40px 28px;">
							<img src="<?php echo \esc_url( self::LOGO_DARK ); ?>" alt="Visifib" width="170"
								style="display:block;border:0;max-width:170px;height:auto;" />
						</td>
					</tr>

					<?php echo $this->rule_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

					<tr>
						<td style="padding:36px 40px 20px;">
							<h1 style="margin:0 0 12px;font-family:Georgia,'Times New Roman',serif;font-size:26px;color:<?php echo \esc_attr( self::INK ); ?>;font-weight:400;letter-spacing:-0.3px;line-height:1.2;">
								<?php echo \esc_html( $greeting_title ); ?>
							</h1>
							<p style="margin:0;font-family:Helvetica,Arial,sans-serif;font-size:15px;color:<?php echo \esc_attr( self::SECONDARY ); ?>;line-height:1.7;">
								<?php echo \esc_html( $greeting_body ); ?>
							</p>
						</td>
					</tr>

					<?php echo $this->rule_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

					<tr>
						<td style="padding:36px 40px 20px;">
							<div style="font-family:Helvetica,Arial,sans-serif;font-size:11px;color:<?php echo \esc_attr( self::ACCENT ); ?>;font-weight:700;letter-spacing:2.5px;text-transform:uppercase;">
								<?php echo \esc_html( $details_kicker ); ?>
							</div>
							<h2 style="margin:8px 0 0;font-family:Georgia,'Times New Roman',serif;font-size:22px;color:<?php echo \esc_attr( self::INK ); ?>;font-weight:400;letter-spacing:-0.2px;">
								<?php echo \esc_html( $details_head ); ?>
							</h2>
						</td>
					</tr>

					<tr>
						<td style="padding:0 40px 32px;">
							<?php echo $sections_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside render_sections(). ?>
						</td>
					</tr>

					<?php echo $this->rule_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

					<tr>
						<td align="center" style="padding:44px 40px 48px;background:<?php echo \esc_attr( self::INK ); ?>;">
							<img src="<?php echo \esc_url( self::LOGO_WHITE ); ?>" alt="Visifib" width="130"
								style="display:block;margin:0 auto 22px;border:0;max-width:130px;height:auto;" />

							<p style="margin:0 0 6px;font-family:Georgia,'Times New Roman',serif;font-size:13px;color:<?php echo \esc_attr( self::ACCENT ); ?>;font-style:italic;letter-spacing:0.5px;">
								Visifib
							</p>
							<p style="margin:0;font-family:Helvetica,Arial,sans-serif;font-size:13px;color:#cfcfcf;line-height:1.9;">
								<?php echo \esc_html( $footer_addr ); ?><br />
								<span style="color:#ffffff;"><?php echo \esc_html( $footer_contact ); ?></span><br />
								<a href="tel:<?php echo \esc_attr( \preg_replace( '/\D+/', '', $footer_phone ) ); ?>"
									style="color:#cfcfcf;text-decoration:none;"><?php echo \esc_html( $footer_phone ); ?></a><br />
								<a href="mailto:<?php echo \esc_attr( $footer_email ); ?>"
									style="color:#cfcfcf;text-decoration:none;"><?php echo \esc_html( $footer_email ); ?></a>
							</p>
						</td>
					</tr>

				</table>
				<!--[if mso]></td></tr></table><![endif]-->
			</td>
		</tr>
	</table>
</body>
</html>
		<?php
		return (string) \ob_get_clean();
	}

	/**
	 * Horizontal rule row — wrapped in 40 px horizontal padding to align
	 * with the card's inner padding.
	 *
	 * @return string
	 */
	protected function rule_html() {
		return '<tr><td style="padding:0 40px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td style="border-top:1px solid ' . \esc_attr( self::DIVIDER ) . ';font-size:0;line-height:0;height:1px;">&nbsp;</td></tr></table></td></tr>';
	}

	/**
	 * Render the data sections as a sequence of small-caps section headers
	 * and striped 2-column tables. The label column carries a right border
	 * so the two sides are visually separated by a vertical line. Rows may
	 * include an optional third element containing an image URL — when set,
	 * a 48×48 thumbnail is shown next to the value (inline table so MSO
	 * doesn't break the side-by-side layout).
	 *
	 * @param array<string, array<int, array{0:string,1:string,2?:string}>> $sections Prepared section map.
	 * @return string
	 */
	protected function render_sections( array $sections ) {
		$out = '';
		foreach ( $sections as $title => $rows ) {
			if ( empty( $rows ) ) {
				continue;
			}
			$out .= '<h3 style="margin:28px 0 10px;font-family:Helvetica,Arial,sans-serif;font-size:11px;color:' . \esc_attr( self::ACCENT ) . ';font-weight:700;letter-spacing:2.5px;text-transform:uppercase;">' . \esc_html( $title ) . '</h3>';
			$out .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid ' . \esc_attr( self::DIVIDER ) . ';border-collapse:collapse;">';
			$i    = 0;
			foreach ( $rows as $row ) {
				$bg    = ( 0 === $i % 2 ) ? self::CARD_BG : self::ALT_ROW;
				$label = isset( $row[0] ) ? (string) $row[0] : '';
				$value = isset( $row[1] ) ? (string) $row[1] : '';
				$image = isset( $row[2] ) ? (string) $row[2] : '';
				// Rows carrying a thumbnail center both cells vertically —
				// the email-safe equivalent of `display:flex; align-items:
				// center`. Rows without an image keep the top-aligned
				// typographic look (labels can wrap onto multiple lines).
				$v_align = '' !== $image ? 'middle' : 'top';
				$out  .= '<tr style="background:' . \esc_attr( $bg ) . ';">';
				$out  .= '<td style="padding:14px 18px;font-family:Helvetica,Arial,sans-serif;font-size:13px;color:' . \esc_attr( self::SECONDARY ) . ';width:44%;vertical-align:' . \esc_attr( $v_align ) . ';border-right:1px solid ' . \esc_attr( self::DIVIDER ) . ';border-bottom:1px solid ' . \esc_attr( self::DIVIDER ) . ';">' . \esc_html( $label ) . '</td>';
				$out  .= '<td style="padding:14px 18px;font-family:Georgia,\'Times New Roman\',serif;font-size:15px;color:' . \esc_attr( self::INK ) . ';vertical-align:' . \esc_attr( $v_align ) . ';border-bottom:1px solid ' . \esc_attr( self::DIVIDER ) . ';">';
				$out  .= $this->value_cell_html( $value, $image );
				$out  .= '</td>';
				$out  .= '</tr>';
				++$i;
			}
			$out .= '</table>';
		}
		return $out;
	}

	/**
	 * Render the contents of a value cell. When an image URL is supplied,
	 * the thumbnail is placed left of the text inside a two-column inner
	 * table so MSO / legacy Outlook respects the alignment. The image is
	 * sized by max-height only (72 px) with width:auto — door-configurator
	 * assets are portrait, so the natural aspect ratio is preserved and
	 * the thumbnail shows the full image instead of a cropped square.
	 *
	 * @param string $value Translated value text.
	 * @param string $image Optional image URL.
	 * @return string
	 */
	protected function value_cell_html( $value, $image ) {
		if ( '' === $image ) {
			return \esc_html( $value );
		}
		return '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;"><tr>'
			. '<td style="padding:0 14px 0 0;vertical-align:middle;">'
			. '<img src="' . \esc_url( $image ) . '" alt="" height="72" '
			. 'style="display:block;height:72px;width:auto;max-height:72px;border:1px solid ' . \esc_attr( self::DIVIDER )
			. ';border-radius:4px;" />'
			. '</td>'
			. '<td style="vertical-align:middle;font-family:Georgia,\'Times New Roman\',serif;font-size:15px;color:'
			. \esc_attr( self::INK ) . ';">' . \esc_html( $value ) . '</td>'
			. '</tr></table>';
	}

	/**
	 * Compose the section list tailored to the current submission. Returns
	 * [section_title => [ [label, TRANSLATED_VALUE], ... ]] ready for
	 * render_sections().
	 *
	 * @param array  $data   Sanitized payload.
	 * @param string $locale WP locale for value translation.
	 * @return array<string, array<int, array{0:string,1:string}>>
	 */
	protected function sections_for_data( array $data, $locale ) {
		$has_sidelight     = \in_array(
			isset( $data['sidelightType'] ) ? (string) $data['sidelightType'] : '',
			[ 'Left', 'Right', 'Both' ],
			true
		);
		$special_sidelight = $has_sidelight && 'Special Width' === ( isset( $data['sidelightWidth'] ) ? (string) $data['sidelightWidth'] : '' );
		$has_custom_frame  = isset( $data['customFrameHeight'] ) && '' !== (string) $data['customFrameHeight'];

		// Dimensions section — width group, height group, then frame depth
		// + brickmould. No images — all text-only.
		$dimension = [];

		$dimension[] = [ \__( 'Door Width', 'visifib-door-configurator' ), $this->v( $data, 'doorWidth', $locale ) ];
		if ( $has_sidelight ) {
			$dimension[] = [ \__( 'Sidelight Width', 'visifib-door-configurator' ), $this->v( $data, 'sidelightWidth', $locale ) ];
			if ( $special_sidelight ) {
				$dimension[] = [ \__( 'Number of inches', 'visifib-door-configurator' ), $this->v( $data, 'specialSidelightWidth', $locale ) ];
			}
		}
		$dimension[] = [ \__( 'Frame Width', 'visifib-door-configurator' ), $this->v( $data, 'frameWidth', $locale ) ];

		$dimension[] = [ \__( 'Door Height', 'visifib-door-configurator' ), $this->v( $data, 'doorHeight', $locale ) ];
		if ( $has_custom_frame ) {
			$dimension[] = [ \__( 'Custom Frame Height', 'visifib-door-configurator' ), $this->v( $data, 'customFrameHeight', $locale, false ) ];
		}
		$dimension[] = [ \__( 'Frame Height', 'visifib-door-configurator' ), $this->v( $data, 'frameHeight', $locale ) ];

		$dimension[] = [ \__( 'Frame Depth', 'visifib-door-configurator' ), $this->v( $data, 'frameDepth', $locale ) ];
		$dimension[] = [ \__( 'Brickmould', 'visifib-door-configurator' ), $this->v( $data, 'brickmould', $locale ) ];

		$color = [];
		$color[] = [ \__( 'Door Color Outside Type', 'visifib-door-configurator' ), $this->v( $data, 'doorColorOutsideType', $locale ) ];
		if ( $this->has_actual_color( $data, 'doorColorOutsideType' ) ) {
			$color[] = $this->row_with_image( $data, \__( 'Door Color Outside', 'visifib-door-configurator' ), 'doorColorOutside', $locale );
		}
		$color[] = [ \__( 'Door Color Inside Type', 'visifib-door-configurator' ), $this->v( $data, 'doorColorInsideType', $locale ) ];
		if ( $this->has_actual_color( $data, 'doorColorInsideType' ) ) {
			$color[] = $this->row_with_image( $data, \__( 'Door Color Inside', 'visifib-door-configurator' ), 'doorColorInside', $locale );
		}
		$color[] = [ \__( 'Door Color Frame Outside Type', 'visifib-door-configurator' ), $this->v( $data, 'doorColorFrameOutsideType', $locale ) ];
		if ( $this->has_actual_color( $data, 'doorColorFrameOutsideType' ) ) {
			$color[] = $this->row_with_image( $data, \__( 'Door Color Frame Outside', 'visifib-door-configurator' ), 'doorColorFrameOutside', $locale );
		}
		$color[] = [ \__( 'Door Color Frame Inside Type', 'visifib-door-configurator' ), $this->v( $data, 'doorColorFrameInsideType', $locale ) ];
		if ( $this->has_actual_color( $data, 'doorColorFrameInsideType' ) ) {
			$color[] = $this->row_with_image( $data, \__( 'Door Color Frame Inside', 'visifib-door-configurator' ), 'doorColorFrameInside', $locale );
		}
		$color[] = $this->row_with_image( $data, \__( 'Sill Color', 'visifib-door-configurator' ), 'sillColor', $locale );
		$color[] = $this->row_with_image( $data, \__( 'Hinge Color', 'visifib-door-configurator' ), 'hingeColor', $locale );

		return [
			\__( 'Customer Data', 'visifib-door-configurator' ) => [
				[ \__( 'Name', 'visifib-door-configurator' ), $this->v( $data, 'customerName', $locale, false ) ],
				[ \__( 'Email Address', 'visifib-door-configurator' ), $this->v( $data, 'customerEmail', $locale, false ) ],
				[ \__( 'Phone Number', 'visifib-door-configurator' ), $this->v( $data, 'customerPhone', $locale, false ) ],
				[ \__( 'Project Address', 'visifib-door-configurator' ), $this->v( $data, 'projectAddress', $locale, false ) ],
				[ \__( 'Preferred Installation Date', 'visifib-door-configurator' ), $this->format_date( $this->v( $data, 'installationDate', $locale, false ), $locale ) ],
				[ \__( 'Special Requirements', 'visifib-door-configurator' ), $this->v( $data, 'specialRequirements', $locale, false ) ],
			],
			\__( 'Door Design', 'visifib-door-configurator' ) => [
				$this->row_with_image( $data, \__( 'Door Design', 'visifib-door-configurator' ), 'doorDesign', $locale ),
			],
			\__( 'Door System', 'visifib-door-configurator' ) => [
				$this->row_with_image( $data, \__( 'Opening Direction', 'visifib-door-configurator' ), 'openningDirection', $locale ),
				$this->row_with_image( $data, \__( 'Door Type', 'visifib-door-configurator' ), 'doorType', $locale ),
				$this->row_with_image( $data, \__( 'Transform Type', 'visifib-door-configurator' ), 'transformType', $locale ),
				$this->row_with_image( $data, \__( 'Sidelight Type', 'visifib-door-configurator' ), 'sidelightType', $locale ),
			],
			\__( 'Dimensions', 'visifib-door-configurator' ) => $dimension,
			\__( 'Styles', 'visifib-door-configurator' )    => [
				$this->row_with_image( $data, \__( 'Door Style', 'visifib-door-configurator' ), 'doorStyle', $locale ),
				$this->row_with_image( $data, \__( 'Frame Style', 'visifib-door-configurator' ), 'frameStyle', $locale ),
			],
			\__( 'Color', 'visifib-door-configurator' )     => $color,
			\__( 'Hardware', 'visifib-door-configurator' )  => [
				[ \__( 'Lock Type', 'visifib-door-configurator' ), $this->v( $data, 'lockingType', $locale ) ],
				$this->row_with_image( $data, \__( 'Locking System', 'visifib-door-configurator' ), 'lockingSystem', $locale ),
			],
		];
	}

	/**
	 * Build a row tuple that carries the translated value and (when present)
	 * the URL of the companion image uploaded from the configurator. The
	 * image key is conventionally the value key + 'Image' — that mirrors
	 * the React `*Image` formData slots and the sanitizer's image-field
	 * whitelist.
	 *
	 * @param array  $data     Sanitized payload.
	 * @param string $label    Translated row label.
	 * @param string $value_key Value payload key.
	 * @param string $locale   WP locale for value translation.
	 * @return array{0:string,1:string,2:string}
	 */
	protected function row_with_image( array $data, $label, $value_key, $locale ) {
		$image_key = $value_key . 'Image';
		$image     = isset( $data[ $image_key ] ) ? (string) $data[ $image_key ] : '';
		return [
			$label,
			$this->v( $data, $value_key, $locale ),
			$image,
		];
	}

	/**
	 * Look up a payload value as a string and, by default, route it through
	 * the value translator. Pass $translate=false for free-text user input
	 * (name, phone, etc.) that must never be mapped.
	 *
	 * @param array  $data      Sanitized payload.
	 * @param string $key       Data key.
	 * @param string $locale    WP locale for translation.
	 * @param bool   $translate Whether to apply the value translator.
	 * @return string
	 */
	protected function v( array $data, $key, $locale, $translate = true ) {
		$raw = isset( $data[ $key ] ) ? (string) $data[ $key ] : '';
		if ( ! $translate || '' === $raw || null === $this->value_translator ) {
			return $raw;
		}
		return $this->value_translator->translate( $raw, $locale );
	}

	/**
	 * True when the given color-type key holds an actual palette choice
	 * (i.e. it's set and is neither empty nor "Unfinished").
	 *
	 * @param array  $data Sanitized payload.
	 * @param string $key  Type key (e.g. `doorColorOutsideType`).
	 * @return bool
	 */
	protected function has_actual_color( array $data, $key ) {
		$value = isset( $data[ $key ] ) ? (string) $data[ $key ] : '';
		return '' !== $value && 'Unfinished' !== $value;
	}

	/**
	 * Remove TranslatePress editor markers that leak into the rendered HTML
	 * when __() runs outside a frontend page render (e.g. in admin-ajax).
	 * TP wraps every translation with `#!trpst#…#!trpen#` opening/closing
	 * placeholders; they're supposed to be stripped by TP's output filter,
	 * which doesn't run for AJAX responses — so we strip them ourselves.
	 *
	 * @param string $html Rendered HTML.
	 * @return string
	 */
	protected function strip_trp_markers( $html ) {
		if ( '' === $html || false === \strpos( $html, '#!trpst#' ) ) {
			return $html;
		}
		return \preg_replace( '/#!trpst#.*?#!trpen#/s', '', $html );
	}

	/**
	 * Localize a YYYY-MM-DD installation date via PHP intl. Falls back to
	 * the original string when either the input isn't a valid date or the
	 * `intl` extension is unavailable.
	 *
	 * @param string $iso_date YYYY-MM-DD string as sent by React.
	 * @param string $locale   WP locale ('fr_CA', 'en_US', ...).
	 * @return string
	 */
	protected function format_date( $iso_date, $locale ) {
		$iso_date = (string) $iso_date;
		if ( '' === $iso_date ) {
			return $iso_date;
		}

		$ts = \strtotime( $iso_date );
		if ( false === $ts ) {
			return $iso_date;
		}

		if ( \class_exists( '\\IntlDateFormatter' ) ) {
			$intl_locale = $locale ? $locale : 'en_US';
			$formatter   = new \IntlDateFormatter(
				$intl_locale,
				\IntlDateFormatter::LONG,
				\IntlDateFormatter::NONE
			);
			$formatted   = $formatter->format( $ts );
			if ( false !== $formatted && '' !== $formatted ) {
				return (string) $formatted;
			}
		}

		// Fallback when the intl extension is missing.
		return \gmdate( 'F j, Y', $ts );
	}
}
