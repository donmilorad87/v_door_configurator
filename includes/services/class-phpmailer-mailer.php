<?php
/**
 * Phpmailer_Mailer — Mailer implementation backed by the vendored PHPMailer.
 *
 * @package Visifib\Door_Configurator
 */

namespace Visifib\Door_Configurator\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailer_Exception;
use Visifib\Door_Configurator\Interfaces\Mailer;

\defined( 'ABSPATH' ) || exit;

/**
 * Reads SMTP config from the Settings_Repository and sends a single HTML
 * message via the vendored PHPMailer in /lib/phpmailer.
 *
 * Load is lazy — PHPMailer's source is only required when send() is called
 * so that activation + admin pages don't pay the parse cost.
 */
class Phpmailer_Mailer implements Mailer {

	/**
	 * Plugin base path (trailing slash).
	 *
	 * @var string
	 */
	protected $plugin_path;

	/**
	 * Source of SMTP configuration.
	 *
	 * @var Settings_Repository
	 */
	protected $settings;

	/**
	 * Constructor.
	 *
	 * @param string              $plugin_path Plugin absolute path (trailing slash).
	 * @param Settings_Repository $settings    Settings repository.
	 */
	public function __construct( $plugin_path, Settings_Repository $settings ) {
		$this->plugin_path = (string) $plugin_path;
		$this->settings    = $settings;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string      $to_email       Recipient address.
	 * @param string      $subject        Subject line.
	 * @param string      $html_body      HTML body.
	 * @param string      $reply_to_email Reply-To email.
	 * @param string      $reply_to_name  Reply-To name.
	 * @param string|null $from_email     Optional From email override.
	 * @param string|null $from_name      Optional From display name override.
	 *
	 * @throws PHPMailer_Exception On transport or config errors.
	 * @return void
	 */
	public function send( $to_email, $subject, $html_body, $reply_to_email, $reply_to_name, $from_email = null, $from_name = null ) {
		$this->require_phpmailer();

		$config = $this->settings->all();

		$mail = new PHPMailer( true );
		$mail->isSMTP();
		$mail->SMTPDebug = 0;
		$mail->Host      = (string) $config['host'];
		$mail->Port      = (int) $config['port'];

		switch ( $config['encryption'] ) {
			case 'ssl':
				$mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
				break;
			case 'none':
				$mail->SMTPSecure  = '';
				$mail->SMTPAutoTLS = false;
				break;
			case 'tls':
			default:
				$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
				break;
		}

		$mail->SMTPAuth = ! empty( $config['auth'] );
		if ( $mail->SMTPAuth ) {
			$mail->Username = (string) $config['username'];
			$mail->Password = (string) $config['password'];
		}

		$resolved_from_email = ( null !== $from_email && '' !== (string) $from_email )
			? (string) $from_email
			: (string) $config['from_email'];
		$resolved_from_name  = ( null !== $from_name && '' !== (string) $from_name )
			? (string) $from_name
			: (string) $config['from_name'];
		$mail->setFrom( $resolved_from_email, $resolved_from_name );
		$mail->addAddress( (string) $to_email );
		if ( ! empty( $reply_to_email ) ) {
			$mail->addReplyTo( (string) $reply_to_email, (string) $reply_to_name );
		}

		$mail->isHTML( true );
		$mail->CharSet = 'UTF-8';
		$mail->Subject = (string) $subject;
		$mail->Body    = (string) $html_body;
		$mail->AltBody = \wp_strip_all_tags( (string) $html_body );

		$mail->send();
	}

	/**
	 * Lazy-load PHPMailer classes from /includes/lib/phpmailer.
	 */
	protected function require_phpmailer() {
		if ( \class_exists( PHPMailer::class, false ) ) {
			return;
		}
		require_once $this->plugin_path . 'includes/lib/phpmailer/Exception.php';
		require_once $this->plugin_path . 'includes/lib/phpmailer/PHPMailer.php';
		require_once $this->plugin_path . 'includes/lib/phpmailer/SMTP.php';
	}
}
