<?php
/**
 * Admin Settings Page for Invoice Now Plugin
 *
 * @package InvoicenowWordpressPlugin
 * @since 0.1.0
 */

namespace InvoicenowWordpressPlugin\Admin;

/**
 * Settings class for managing plugin configuration.
 *
 * @since 0.1.0
 */
class Settings {

	/**
	 * Settings page slug.
	 *
	 * @var string
	 */
	private $settings_page = 'invoicenow_settings';

	/**
	 * Option name for API settings.
	 *
	 * @var string
	 */
	private $options_key = 'invoicenow_api_settings';

	/**
	 * Default Invoice Now API URL for production.
	 *
	 * This is the main API endpoint. The plugin knows where to connect by default.
	 *
	 * @var string
	 */
	const DEFAULT_API_URL = 'https://api.invoicenow.com';

	/**
	 * Development API URL.
	 *
	 * Used when WP_DEBUG is enabled or development environment detected.
	 *
	 * @var string
	 */
	const DEV_API_URL = 'http://127.0.0.1:8082';

	/**
	 * Constructor.
	 *
	 * @since 0.1.0
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_settings_page' ), 20 );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_settings_scripts' ) );
	}

	/**
	 * Check if we're in development mode.
	 *
	 * Checks WP_DEBUG constant or can be overridden with INVOICENOW_DEV_MODE.
	 *
	 * @since 0.1.0
	 *
	 * @return bool True if in development mode.
	 */
	public static function is_development_mode() {
		// Check if explicitly set
		if ( defined( 'INVOICENOW_DEV_MODE' ) ) {
			return INVOICENOW_DEV_MODE;
		}

		// Default to WP_DEBUG
		return defined( 'WP_DEBUG' ) && WP_DEBUG;
	}

	/**
	 * Get the default API URL based on environment.
	 *
	 * In production: https://api.invoicenow.com
	 * In development: http://127.0.0.1:8082
	 *
	 * Can be overridden with INVOICENOW_API_URL constant.
	 *
	 * @since 0.1.0
	 *
	 * @return string The API URL to use.
	 */
	public static function get_default_api_url() {
		// Allow explicit override via constant
		if ( defined( 'INVOICENOW_API_URL' ) ) {
			return INVOICENOW_API_URL;
		}

		// Use development URL if in development mode
		if ( self::is_development_mode() ) {
			return self::DEV_API_URL;
		}

		// Default to production
		return self::DEFAULT_API_URL;
	}

	/**
	 * Register the settings page.
	 *
	 * @since 0.1.0
	 */
	public function register_settings_page() {
		add_submenu_page(
			'woocommerce',
			__( 'Invoice Now Settings', 'invoicenow-wordpress-plugin' ),
			__( 'Invoice Now Settings', 'invoicenow-wordpress-plugin' ),
			'manage_woocommerce',
			$this->settings_page,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register settings fields.
	 *
	 * @since 0.1.0
	 */
	public function register_settings() {
		register_setting(
			'invoicenow_settings_group',
			$this->options_key,
			array(
				'type'              => 'object',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'show_in_rest'      => false,
			)
		);

		add_settings_section(
			'invoicenow_api_section',
			__( 'API Configuration', 'invoicenow-wordpress-plugin' ),
			array( $this, 'render_section_description' ),
			$this->settings_page
		);

		// Only API Key is required - API URL and Tenant ID are managed by Invoice Now
		add_settings_field(
			'invoicenow_api_key',
			__( 'API Key', 'invoicenow-wordpress-plugin' ),
			array( $this, 'render_field' ),
			$this->settings_page,
			'invoicenow_api_section',
			array(
				'label_for' => 'invoicenow_api_key',
				'field'     => 'api_key',
				'type'      => 'password',
				'help'      => __( 'Your Invoice Now API key from Settings → Developer → API Keys', 'invoicenow-wordpress-plugin' ),
			)
		);

		// Show API URL field only in development mode
		if ( self::is_development_mode() ) {
			add_settings_field(
				'invoicenow_api_url',
				__( 'API URL (Development)', 'invoicenow-wordpress-plugin' ),
				array( $this, 'render_field' ),
				$this->settings_page,
				'invoicenow_api_section',
				array(
					'label_for' => 'invoicenow_api_url',
					'field'     => 'api_url',
					'type'      => 'url',
					'help'      => __( 'Custom API URL for development. Leave blank to use default.', 'invoicenow-wordpress-plugin' ),
				)
			);
		}

		add_settings_field(
			'invoicenow_enable_sync',
			__( 'Enable WooCommerce Sync', 'invoicenow-wordpress-plugin' ),
			array( $this, 'render_checkbox_field' ),
			$this->settings_page,
			'invoicenow_api_section',
			array(
				'label_for' => 'invoicenow_enable_sync',
				'field'     => 'enable_woocommerce_sync',
			)
		);
	}

	/**
	 * Render section description.
	 *
	 * @since 0.1.0
	 */
	public function render_section_description() {
		echo '<p>' . esc_html__( 'Connect to your Invoice Now account by providing your API key. The plugin will automatically connect to the Invoice Now API.', 'invoicenow-wordpress-plugin' ) . '</p>';
		echo '<p style="color: #666; font-size: 0.9em;">';
		echo esc_html__( 'API URL: ', 'invoicenow-wordpress-plugin' ) . '<code>' . esc_html( self::get_default_api_url() ) . '</code>';
		if ( self::is_development_mode() ) {
			echo ' <span style="color: #ff9900;">(Development Mode)</span>';
		}
		echo '</p>';
	}

	/**
	 * Render a settings field.
	 *
	 * @since 0.1.0
	 *
	 * @param array $args Field arguments.
	 */
	public function render_field( $args ) {
		$settings = $this->get_settings();
		$value    = isset( $settings[ $args['field'] ] ) ? $settings[ $args['field'] ] : '';
		$type     = isset( $args['type'] ) ? $args['type'] : 'text';
		?>
		<input
			type="<?php echo esc_attr( $type ); ?>"
			id="<?php echo esc_attr( $args['label_for'] ); ?>"
			name="<?php echo esc_attr( $this->options_key . '[' . $args['field'] . ']' ); ?>"
			value="<?php echo esc_attr( $value ); ?>"
			class="regular-text"
		/>
		<?php if ( isset( $args['help'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['help'] ); ?></p>
		<?php endif;
	}

	/**
	 * Render a checkbox field.
	 *
	 * @since 0.1.0
	 *
	 * @param array $args Field arguments.
	 */
	public function render_checkbox_field( $args ) {
		$settings = $this->get_settings();
		$value    = isset( $settings[ $args['field'] ] ) ? $settings[ $args['field'] ] : 0;
		?>
		<input
			type="checkbox"
			id="<?php echo esc_attr( $args['label_for'] ); ?>"
			name="<?php echo esc_attr( $this->options_key . '[' . $args['field'] . ']' ); ?>"
			value="1"
			<?php checked( $value, 1 ); ?>
		/>
		<label for="<?php echo esc_attr( $args['label_for'] ); ?>">
			<?php esc_html_e( 'Automatically create invoices when WooCommerce orders are placed', 'invoicenow-wordpress-plugin' ); ?>
		</label>
		<?php
	}

	/**
	 * Enqueue scripts and styles for settings page.
	 *
	 * @since 0.1.0
	 *
	 * @param string $hook The current page.
	 */
	public function enqueue_settings_scripts( $hook ) {
		if ( 'woocommerce_page_' . $this->settings_page !== $hook ) {
			return;
		}

		wp_enqueue_style( 'invoicenow-settings', plugins_url( 'assets/css/settings.css', INVOICENOW_WORDPRESS_PLUGIN_MAIN_PLUGIN_FILE ) );
	}

	/**
	 * Render the settings page.
	 *
	 * @since 0.1.0
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'invoicenow-wordpress-plugin' ) );
		}
		?>
		<div class="wrap invoicenow-settings-wrap">
			<h1><?php esc_html_e( 'Invoice Now Settings', 'invoicenow-wordpress-plugin' ); ?></h1>

			<?php settings_errors(); ?>

			<?php $this->render_test_connection_status(); ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'invoicenow_settings_group' ); ?>
				<?php do_settings_sections( $this->settings_page ); ?>
				<?php submit_button(); ?>
			</form>

			<div class="invoicenow-settings-actions">
				<button id="invoicenow-test-connection" class="button button-secondary">
					<?php esc_html_e( 'Test Connection', 'invoicenow-wordpress-plugin' ); ?>
				</button>
			</div>
		</div>
		<?php
	}

	/**
	 * Render test connection status.
	 *
	 * @since 0.1.0
	 */
	private function render_test_connection_status() {
		$status = get_transient( 'invoicenow_connection_status' );

		if ( $status ) {
			$class   = 'success' === $status['type'] ? 'notice-success' : 'notice-error';
			$message = $status['message'];
			?>
			<div class="notice <?php echo esc_attr( $class ); ?> is-dismissible">
				<p><?php echo esc_html( $message ); ?></p>
			</div>
			<?php
			delete_transient( 'invoicenow_connection_status' );
		}
	}

	/**
	 * Sanitize settings input.
	 *
	 * Only the API key is required from user input.
	 * API URL is set based on environment.
	 * Tenant ID is managed internally.
	 *
	 * @since 0.1.0
	 *
	 * @param array $input Raw input data.
	 *
	 * @return array Sanitized settings.
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		// Only API Key is required input
		if ( isset( $input['api_key'] ) ) {
			$sanitized['api_key'] = sanitize_text_field( $input['api_key'] );
		}

		// Set API URL based on environment
		// In development mode, allow custom API URL input
		if ( self::is_development_mode() && isset( $input['api_url'] ) && ! empty( $input['api_url'] ) ) {
			$sanitized['api_url'] = sanitize_url( $input['api_url'] );
		} else {
			// Use environment-appropriate default
			$sanitized['api_url'] = self::get_default_api_url();
		}

		// Tenant ID will be retrieved from API during authentication
		// For now, set to empty (will be populated on first successful API call)
		$sanitized['tenant_id'] = '';

		// WooCommerce sync toggle
		$sanitized['enable_woocommerce_sync'] = isset( $input['enable_woocommerce_sync'] ) ? 1 : 0;

		return $sanitized;
	}

	/**
	 * Get all settings.
	 *
	 * @since 0.1.0
	 *
	 * @return array Settings array.
	 */
	public static function get_settings() {
		return get_option( 'invoicenow_api_settings', array() );
	}

	/**
	 * Get a specific setting.
	 *
	 * @since 0.1.0
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Default value.
	 *
	 * @return mixed Setting value.
	 */
	public static function get_setting( $key, $default = '' ) {
		$settings = self::get_settings();
		return isset( $settings[ $key ] ) ? $settings[ $key ] : $default;
	}

	/**
	 * Check if a setting is enabled.
	 *
	 * @since 0.1.0
	 *
	 * @param string $key Setting key.
	 *
	 * @return bool True if enabled, false otherwise.
	 */
	public static function is_enabled( $key ) {
		return 1 === intval( self::get_setting( $key, 0 ) );
	}
}
