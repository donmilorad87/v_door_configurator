<?php
/**
 * Mail transport contract. Implementations send a single HTML email.
 *
 * @package Visifib\Door_Configurator
 */

namespace Visifib\Door_Configurator\Interfaces;

\defined( 'ABSPATH' ) || exit;

/**
 * Contract for email transports. Abstracts PHPMailer so the AJAX handler
 * can be unit-tested with a fake mailer. Follows Dependency Inversion:
 * higher-level code (handler) depends on this interface, not on PHPMailer.
 */
interface Mailer {

	/**
	 * Send one HTML email.
	 *
	 * @param string      $to_email       Destination recipient.
	 * @param string      $subject        Subject line.
	 * @param string      $html_body      Full HTML body.
	 * @param string      $reply_to_email Reply-To email.
	 * @param string      $reply_to_name  Reply-To display name.
	 * @param string|null $from_email     Optional From email override. Null → use default from settings.
	 * @param string|null $from_name      Optional From display name override. Null → use default.
	 *
	 * @throws \Exception When the transport cannot deliver.
	 *
	 * @return void
	 */
	public function send( $to_email, $subject, $html_body, $reply_to_email, $reply_to_name, $from_email = null, $from_name = null );
}
