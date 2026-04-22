<?php
/**
 * Send_Quote_Handler — handles wp_ajax[_nopriv]_visifib_send_quote.
 *
 * @package Visifib\Door_Configurator
 */

namespace Visifib\Door_Configurator\Ajax;

use Visifib\Door_Configurator\Abstracts\Ajax_Handler;
use Visifib\Door_Configurator\Interfaces\Sanitizer;
use Visifib\Door_Configurator\Services\Quote_Email_Builder;
use Visifib\Door_Configurator\Services\Settings_Repository;

\defined( 'ABSPATH' ) || exit;

/**
 * Receives a door-configurator submission, validates it, and dispatches the
 * quote email via an injected Mailer. Responds with standard WP_Send_JSON
 * envelopes: `{ success:true }` or `{ success:false, data:{ message } }`.
 *
 * Mailer is injected via a factory closure so it can be lazy-constructed
 * only when the handler actually needs to send (keeps happy-path validation
 * free of the PHPMailer include).
 */
class Send_Quote_Handler extends Ajax_Handler {

	const ACTION = 'visifib_send_quote';

	/**
	 * Payload sanitizer.
	 *
	 * @var Sanitizer
	 */
	protected $sanitizer;

	/**
	 * HTML email body builder.
	 *
	 * @var Quote_Email_Builder
	 */
	protected $email_builder;

	/**
	 * Settings repository (used to short-circuit when SMTP isn't configured).
	 *
	 * @var Settings_Repository
	 */
	protected $settings;

	/**
	 * Factory that returns a Mailer. Invoked lazily.
	 *
	 * @var callable
	 */
	protected $mailer_factory;

	/**
	 * Constructor.
	 *
	 * @param string              $plugin_path    Plugin absolute path.
	 * @param string              $plugin_url     Plugin URL.
	 * @param string              $version        Plugin version.
	 * @param Sanitizer           $sanitizer      Payload sanitizer.
	 * @param Quote_Email_Builder $email_builder  Email body builder.
	 * @param Settings_Repository $settings       Settings repository.
	 * @param callable            $mailer_factory Closure returning a Mailer.
	 */
	public function __construct(
		$plugin_path,
		$plugin_url,
		$version,
		Sanitizer $sanitizer,
		Quote_Email_Builder $email_builder,
		Settings_Repository $settings,
		callable $mailer_factory
	) {
		parent::__construct( $plugin_path, $plugin_url, $version );
		$this->sanitizer      = $sanitizer;
		$this->email_builder  = $email_builder;
		$this->settings       = $settings;
		$this->mailer_factory = $mailer_factory;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return string
	 */
	protected function action() {
		return self::ACTION;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return string
	 */
	protected function nonce() {
		return self::ACTION;
	}

	/**
	 * Business logic. Terminates the request via respond_success/error.
	 */
	protected function handle() {
		$payload = $this->read_payload();
		if ( null === $payload ) {
			$this->respond_error( \__( 'Invalid payload.', 'visifib-door-configurator' ), 400 );
			return;
		}

		$sanitized = $this->sanitizer->sanitize( $payload );

		if ( ! \is_email( $sanitized['customerEmail'] ) ) {
			$this->respond_error( \__( 'Invalid email address.', 'visifib-door-configurator' ), 400 );
			return;
		}

		$sidelight_error = $this->validate_sidelight_fields( $sanitized );
		if ( null !== $sidelight_error ) {
			$this->respond_error( $sidelight_error, 400 );
			return;
		}

		if ( ! $this->settings->is_configured() ) {
			$this->respond_error(
				\__( 'SMTP is not configured. Please contact the site administrator.', 'visifib-door-configurator' ),
				500
			);
			return;
		}

		$recipient = $this->resolve_recipient( $payload );
		if ( '' === $recipient ) {
			$this->respond_error(
				\__( 'Recipient email is missing or invalid.', 'visifib-door-configurator' ),
				400
			);
			return;
		}

		$admin_locale    = 'fr_CA';
		$customer_locale = $this->customer_locale( $payload );
		$factory         = $this->mailer_factory;

		try {
			// 1) Admin notification — always French, regardless of customer
			//    locale. Hard-error on failure; the shop needs this email.
			$admin_body    = $this->email_builder->build( $sanitized, $admin_locale, 'admin' );
			// Pass the raw msgid — localized_string() does the translation in
			// the admin locale. Wrapping in __() here would translate in the
			// current request locale, which isn't what we want.
			$admin_subject = $this->localized_string(
				$admin_locale,
				'New Order Received - %s',
				$sanitized['customerName']
			);
			// Per-request From override for the admin notification — lets
			// the shop brand the admin copy as "Visifib Website Order"
			// from configurator@visifib.ca regardless of what the SMTP
			// "From Email" / "From Name" are set to for customer emails.
			$settings         = $this->settings->all();
			$admin_from_email = isset( $settings['admin_from_email'] ) && '' !== $settings['admin_from_email']
				? (string) $settings['admin_from_email']
				: null;
			$admin_from_name  = isset( $settings['admin_from_name'] ) && '' !== $settings['admin_from_name']
				? (string) $settings['admin_from_name']
				: null;

			/** @var \Visifib\Door_Configurator\Interfaces\Mailer $admin_mailer */
			$admin_mailer = $factory();
			$admin_mailer->send(
				$recipient,
				$admin_subject,
				$admin_body,
				$sanitized['customerEmail'],
				$sanitized['customerName'],
				$admin_from_email,
				$admin_from_name
			);
		} catch ( \Exception $e ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			\error_log( '[visifib-door-configurator] Admin mailer error: ' . $e->getMessage() );
			$this->respond_error(
				\__( 'Failed to send email. Please try again later.', 'visifib-door-configurator' ),
				500
			);
			return;
		}

		// 2) Customer confirmation — in the customer's language.
		//    Best-effort: log but don't fail the request if delivery errors.
		try {
			$customer_body    = $this->email_builder->build( $sanitized, $customer_locale, 'customer' );
			$customer_subject = $this->localized_string(
				$customer_locale,
				'Order confirmation'
			);
			/** @var \Visifib\Door_Configurator\Interfaces\Mailer $customer_mailer */
			$customer_mailer = $factory();
			$customer_mailer->send(
				$sanitized['customerEmail'],
				$customer_subject,
				$customer_body,
				$recipient,
				''
			);
		} catch ( \Exception $e ) {
			if ( \defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				\error_log( '[visifib-door-configurator] Customer confirmation mailer error: ' . $e->getMessage() );
			}
		}

		$this->respond_success( [ 'message' => \__( 'Quote sent.', 'visifib-door-configurator' ) ] );
	}

	/**
	 * Decode the JSON payload. Accepts both $_POST['payload'] (admin-ajax
	 * form-encoded, preferred) and the raw JSON body (legacy clients).
	 *
	 * @return array|null
	 */
	protected function read_payload() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce already verified by Ajax_Handler::dispatch().
		$raw = isset( $_POST['payload'] ) ? \wp_unslash( $_POST['payload'] ) : '';

		if ( '' === $raw ) {
			// phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData
			$raw = (string) \file_get_contents( 'php://input' );
		}

		if ( '' === $raw ) {
			return null;
		}

		$decoded = \json_decode( $raw, true );
		if ( \JSON_ERROR_NONE !== \json_last_error() || ! \is_array( $decoded ) ) {
			return null;
		}

		return $decoded;
	}

	/**
	 * Map the raw HTML `lang` tag sent by the frontend to a WP locale.
	 * Falls back to English when the tag is missing or unrecognized.
	 *
	 * @param array $payload Raw payload.
	 * @return string WP locale (e.g. 'fr_CA', 'en_US').
	 */
	protected function customer_locale( array $payload ) {
		$raw  = isset( $payload['lang'] ) ? \strtolower( (string) $payload['lang'] ) : '';
		$norm = \str_replace( '_', '-', $raw );

		if ( 0 === \strpos( $norm, 'fr-ca' ) ) {
			return 'fr_CA';
		}
		if ( 0 === \strpos( $norm, 'fr' ) ) {
			return 'fr_FR';
		}
		return 'en_US';
	}

	/**
	 * Resolve a translated string in the given locale, then optional sprintf
	 * substitution. Loads the .mo file for `$locale` directly by path, so the
	 * result is independent of `get_locale()` and the WP i18n cache — back-
	 * to-back calls in different locales within the same request work.
	 *
	 * @param string $locale  WP locale (e.g. 'fr_CA', 'en_US').
	 * @param string $msgid   Translatable msgid.
	 * @param string ...$args sprintf arguments.
	 * @return string
	 */
	protected function localized_string( $locale, $msgid, ...$args ) {
		$mo_path = \WP_PLUGIN_DIR . '/visifib-door-configurator/languages/visifib-door-configurator-' . $locale . '.mo';

		\unload_textdomain( 'visifib-door-configurator' );
		if ( \is_readable( $mo_path ) ) {
			\load_textdomain( 'visifib-door-configurator', $mo_path );
		}

		// Suspend TranslatePress-style gettext filters for a moment so our
		// per-locale .mo is the sole authority on this one string. Without
		// this, an English customer would receive a subject in whatever
		// locale the frontend request was in (usually French on visifib.ca).
		global $wp_filter;
		$gettext_hooks = [ 'gettext', 'ngettext', 'gettext_with_context', 'ngettext_with_context' ];
		$saved_hooks   = [];
		foreach ( $gettext_hooks as $h ) {
			$saved_hooks[ $h ] = isset( $wp_filter[ $h ] ) ? $wp_filter[ $h ] : null;
			if ( isset( $wp_filter[ $h ] ) ) {
				unset( $wp_filter[ $h ] );
			}
		}

		// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
		$translated = \__( $msgid, 'visifib-door-configurator' );

		foreach ( $saved_hooks as $h => $obj ) {
			if ( $obj instanceof \WP_Hook ) {
				$wp_filter[ $h ] = $obj;
			}
		}

		if ( false !== \strpos( $translated, '#!trpst#' ) ) {
			$translated = \preg_replace( '/#!trpst#.*?#!trpen#/s', '', $translated );
		}
		$out = empty( $args ) ? $translated : \vsprintf( $translated, $args );

		// Restore: reload the site-locale .mo so the rest of the request
		// sees the correct translations again.
		\unload_textdomain( 'visifib-door-configurator' );
		\load_plugin_textdomain(
			'visifib-door-configurator',
			false,
			\dirname( \VISIFIB_DC_BASENAME ) . '/languages'
		);

		return $out;
	}

	/**
	 * Resolve the recipient address. React ships it via
	 * `window.visifibDoorConfigurator.recipient_email` (seeded server-side
	 * from `get_option('admin_email')` + the
	 * `visifib_door_configurator_recipient_email` filter), so the frontend
	 * conceptually "passes" it on every submission.
	 *
	 * Accepts the raw payload (not the sanitized map) because recipient_email
	 * is a transport field, not part of the quote data we email about.
	 *
	 * @param array $payload Raw decoded payload.
	 * @return string Valid email address, or '' when unavailable.
	 */
	protected function resolve_recipient( array $payload ) {
		$candidate = isset( $payload['recipient_email'] ) ? (string) $payload['recipient_email'] : '';
		$candidate = \sanitize_email( $candidate );
		if ( '' !== $candidate && \is_email( $candidate ) ) {
			return $candidate;
		}

		// Fallback: WP admin email. Keeps submissions succeeding even if the
		// frontend skips the field.
		$fallback = \sanitize_email( (string) \get_option( 'admin_email', '' ) );
		return ( '' !== $fallback && \is_email( $fallback ) ) ? $fallback : '';
	}

	/**
	 * Server-side mirror of the React `validateStep(3)` sidelight rules.
	 * If the customer picked a sidelight type (Left / Right / Both) they
	 * must also supply a sidelight width, and for "Special Width" the
	 * inches value must be an integer in the 16 – 30 range.
	 *
	 * @param array $data Sanitized payload.
	 * @return string|null Human-readable error (localized) or null when valid.
	 */
	protected function validate_sidelight_fields( array $data ) {
		$type = isset( $data['sidelightType'] ) ? (string) $data['sidelightType'] : '';
		if ( ! \in_array( $type, [ 'Left', 'Right', 'Both' ], true ) ) {
			return null; // No sidelight — nothing to check.
		}

		$width = isset( $data['sidelightWidth'] ) ? (string) $data['sidelightWidth'] : '';
		$allowed_widths = [ '12"', '14"', 'Special Width' ];
		if ( ! \in_array( $width, $allowed_widths, true ) ) {
			return \__( 'Sidelight Width is required when a sidelight is selected.', 'visifib-door-configurator' );
		}

		if ( 'Special Width' !== $width ) {
			return null; // 12" or 14" picked — no further check.
		}

		$raw_special = isset( $data['specialSidelightWidth'] ) ? (string) $data['specialSidelightWidth'] : '';
		if ( '' === $raw_special || ! \ctype_digit( $raw_special ) ) {
			return \__( 'Special Sidelight Width is required (enter a whole number from 16 to 30).', 'visifib-door-configurator' );
		}

		$special = (int) $raw_special;
		if ( $special < 16 || $special > 30 ) {
			return \__( 'Special Sidelight Width must be between 16 and 30 inches.', 'visifib-door-configurator' );
		}

		return null;
	}
}
