<?php
/**
 * Settings_Page — SMTP configuration via the WordPress Settings API.
 *
 * @package Visifib\Door_Configurator
 */

namespace Visifib\Door_Configurator\Admin;

use Visifib\Door_Configurator\Abstracts\Module;
use Visifib\Door_Configurator\Services\Settings_Repository;

\defined( 'ABSPATH' ) || exit;

/**
 * Admin settings under Settings → Door Configurator.
 *
 * Kept as a Module (not final) so a site-specific subclass can override
 * render() / add_field() to restyle the form.
 */
class Settings_Page extends Module {

	const OPTION_GROUP = 'visifib_door_configurator';
	const PAGE_SLUG    = 'visifib-door-configurator';
	const SECTION_ID   = 'visifib_door_configurator_smtp';

	/**
	 * Settings repository.
	 *
	 * @var Settings_Repository
	 */
	protected $settings;

	/**
	 * Constructor.
	 *
	 * @param string              $plugin_path Plugin absolute path.
	 * @param string              $plugin_url  Plugin URL.
	 * @param string              $version     Plugin version.
	 * @param Settings_Repository $settings    Settings repository.
	 */
	public function __construct( $plugin_path, $plugin_url, $version, Settings_Repository $settings ) {
		parent::__construct( $plugin_path, $plugin_url, $version );
		$this->settings = $settings;
	}

	/**
	 * Register hooks.
	 */
	public function register() {
		$this->on_action( 'admin_menu', 'register_menu' );
		$this->on_action( 'admin_init', 'register_settings' );
		$this->on_action( 'admin_notices', 'maybe_warn_unconfigured' );
	}

	/**
	 * Add the submenu under "Settings".
	 */
	public function register_menu() {
		\add_options_page(
			\__( 'Door Configurator', 'visifib-door-configurator' ),
			\__( 'Door Configurator', 'visifib-door-configurator' ),
			'manage_options',
			self::PAGE_SLUG,
			[ $this, 'render' ]
		);
	}

	/**
	 * Register settings, section, and fields.
	 */
	public function register_settings() {
		\register_setting(
			self::OPTION_GROUP,
			Settings_Repository::OPTION_NAME,
			[
				'type'              => 'array',
				'sanitize_callback' => [ $this, 'sanitize' ],
				'default'           => $this->settings->defaults(),
			]
		);

		\add_settings_section(
			self::SECTION_ID,
			\__( 'SMTP & Email', 'visifib-door-configurator' ),
			[ $this, 'render_section_intro' ],
			self::PAGE_SLUG
		);

		$this->add_field( 'host', \__( 'SMTP Host', 'visifib-door-configurator' ), 'text' );
		$this->add_field( 'port', \__( 'SMTP Port', 'visifib-door-configurator' ), 'number' );
		$this->add_field( 'encryption', \__( 'Encryption', 'visifib-door-configurator' ), 'select' );
		$this->add_field( 'auth', \__( 'SMTP Authentication', 'visifib-door-configurator' ), 'checkbox' );
		$this->add_field( 'username', \__( 'SMTP Username', 'visifib-door-configurator' ), 'text' );
		$this->add_field( 'password', \__( 'SMTP Password', 'visifib-door-configurator' ), 'password' );
		$this->add_field( 'from_email', \__( 'From Email', 'visifib-door-configurator' ), 'email' );
		$this->add_field( 'from_name', \__( 'From Name', 'visifib-door-configurator' ), 'text' );
		$this->add_field( 'admin_from_email', \__( 'Admin From Email', 'visifib-door-configurator' ), 'email' );
		$this->add_field( 'admin_from_name', \__( 'Admin From Name', 'visifib-door-configurator' ), 'text' );
		// NOTE: Recipient Email is supplied per-request from the frontend via
		// wp_localize_script → window.visifibDoorConfigurator.recipient_email,
		// so we intentionally don't register it as a Settings API field.
	}

	/**
	 * Helper to register a settings field.
	 *
	 * @param string $key   Field key.
	 * @param string $label Field label.
	 * @param string $type  Field type.
	 */
	protected function add_field( $key, $label, $type ) {
		\add_settings_field(
			'visifib_door_configurator_' . $key,
			$label,
			[ $this, 'render_field' ],
			self::PAGE_SLUG,
			self::SECTION_ID,
			[
				'key'   => $key,
				'type'  => $type,
				'label' => $label,
			]
		);
	}

	/**
	 * Section intro text.
	 */
	public function render_section_intro() {
		echo '<p>' . \esc_html__(
			'SMTP credentials used by the quote-submission AJAX handler. Leave the password field blank to keep the previously saved value.',
			'visifib-door-configurator'
		) . '</p>';
	}

	/**
	 * Render a single settings field.
	 *
	 * @param array $args Field args.
	 */
	public function render_field( $args ) {
		$settings = $this->settings->all();
		$key      = (string) $args['key'];
		$type     = (string) $args['type'];
		$value    = isset( $settings[ $key ] ) ? $settings[ $key ] : '';
		$name     = Settings_Repository::OPTION_NAME . '[' . $key . ']';
		$id       = 'visifib_door_configurator_' . $key;

		switch ( $type ) {
			case 'checkbox':
				\printf(
					'<input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s />',
					\esc_attr( $id ),
					\esc_attr( $name ),
					\checked( (bool) $value, true, false )
				);
				break;

			case 'select':
				$options = [
					'tls'  => \__( 'STARTTLS (port 587)', 'visifib-door-configurator' ),
					'ssl'  => \__( 'SSL/TLS (port 465)', 'visifib-door-configurator' ),
					'none' => \__( 'None (not recommended)', 'visifib-door-configurator' ),
				];
				\printf( '<select id="%1$s" name="%2$s">', \esc_attr( $id ), \esc_attr( $name ) );
				foreach ( $options as $opt_val => $opt_label ) {
					\printf(
						'<option value="%1$s" %3$s>%2$s</option>',
						\esc_attr( $opt_val ),
						\esc_html( $opt_label ),
						\selected( $value, $opt_val, false )
					);
				}
				echo '</select>';
				break;

			case 'password':
				\printf(
					'<input type="password" id="%1$s" name="%2$s" value="" autocomplete="new-password" class="regular-text" placeholder="%3$s" />',
					\esc_attr( $id ),
					\esc_attr( $name ),
					\esc_attr( $value ? \__( '(saved — leave blank to keep)', 'visifib-door-configurator' ) : '' )
				);
				break;

			case 'number':
				\printf(
					'<input type="number" id="%1$s" name="%2$s" value="%3$s" min="1" max="65535" class="small-text" />',
					\esc_attr( $id ),
					\esc_attr( $name ),
					\esc_attr( $value )
				);
				break;

			case 'email':
				\printf(
					'<input type="email" id="%1$s" name="%2$s" value="%3$s" class="regular-text" />',
					\esc_attr( $id ),
					\esc_attr( $name ),
					\esc_attr( $value )
				);
				break;

			case 'text':
			default:
				\printf(
					'<input type="text" id="%1$s" name="%2$s" value="%3$s" class="regular-text" />',
					\esc_attr( $id ),
					\esc_attr( $name ),
					\esc_attr( $value )
				);
				break;
		}
	}

	/**
	 * Render the settings page.
	 */
	public function render() {
		if ( ! \current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo \esc_html__( 'Visifib Door Configurator', 'visifib-door-configurator' ); ?></h1>
			<form method="post" action="options.php">
				<?php
				\settings_fields( self::OPTION_GROUP );
				\do_settings_sections( self::PAGE_SLUG );
				\submit_button();
				?>
			</form>
			<h2><?php echo \esc_html__( 'Shortcode', 'visifib-door-configurator' ); ?></h2>
			<p><code>[visifib_door_configurator]</code></p>
		</div>
		<?php
	}

	/**
	 * Sanitize the option array. Keeps the previous password when the input is blank.
	 *
	 * @param mixed $input Submitted value.
	 * @return array
	 */
	public function sanitize( $input ) {
		$previous = $this->settings->all();
		if ( ! \is_array( $input ) ) {
			return $previous;
		}

		$out = $previous;

		$out['host'] = isset( $input['host'] ) ? \sanitize_text_field( $input['host'] ) : '';

		$port        = isset( $input['port'] ) ? (int) $input['port'] : 587;
		$out['port'] = ( $port < 1 || $port > 65535 ) ? 587 : $port;

		$encryption        = isset( $input['encryption'] ) ? (string) $input['encryption'] : 'tls';
		$out['encryption'] = \in_array( $encryption, [ 'tls', 'ssl', 'none' ], true ) ? $encryption : 'tls';

		$out['auth'] = ! empty( $input['auth'] );

		$out['username'] = isset( $input['username'] ) ? \sanitize_text_field( $input['username'] ) : '';

		// Keep existing password unless a new non-empty value is provided.
		if ( isset( $input['password'] ) && '' !== $input['password'] ) {
			$out['password'] = (string) $input['password'];
		}

		$from_email = isset( $input['from_email'] ) ? \sanitize_email( $input['from_email'] ) : '';
		if ( '' !== $from_email && ! \is_email( $from_email ) ) {
			\add_settings_error(
				Settings_Repository::OPTION_NAME,
				'invalid_from_email',
				\__( 'From Email is invalid; previous value kept.', 'visifib-door-configurator' )
			);
		} else {
			$out['from_email'] = $from_email;
		}

		$out['from_name'] = isset( $input['from_name'] ) ? \sanitize_text_field( $input['from_name'] ) : '';

		$admin_from_email = isset( $input['admin_from_email'] ) ? \sanitize_email( $input['admin_from_email'] ) : '';
		if ( '' !== $admin_from_email && ! \is_email( $admin_from_email ) ) {
			\add_settings_error(
				Settings_Repository::OPTION_NAME,
				'invalid_admin_from_email',
				\__( 'Admin From Email is invalid; previous value kept.', 'visifib-door-configurator' )
			);
		} else {
			$out['admin_from_email'] = $admin_from_email;
		}

		$out['admin_from_name'] = isset( $input['admin_from_name'] ) ? \sanitize_text_field( $input['admin_from_name'] ) : '';

		return $out;
	}

	/**
	 * Warn admins when the SMTP settings aren't configured.
	 */
	public function maybe_warn_unconfigured() {
		if ( ! \current_user_can( 'manage_options' ) || $this->settings->is_configured() ) {
			return;
		}
		$url = \esc_url( \admin_url( 'options-general.php?page=' . self::PAGE_SLUG ) );
		\printf(
			'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
			\esc_html__(
				'Visifib Door Configurator: SMTP settings are not configured — quote submissions will fail until they are set.',
				'visifib-door-configurator'
			),
			$url,
			\esc_html__( 'Configure now', 'visifib-door-configurator' )
		);
	}
}
