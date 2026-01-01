<?php

namespace InvoicenowWordpressPlugin\Admin;

use InvoicenowWordpressPlugin\Integrations\WooCommerceIntegration;
use InvoicenowWordpressPlugin\Frontend\Shortcodes;

/**
 * InvoicenowWordpressPlugin Setup Class
 */
class Setup {
	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		// Hook into woocommerce_loaded to ensure WooCommerce is fully loaded
		// This is the official WooCommerce way to check if WooCommerce is active
		add_action( 'woocommerce_loaded', array( $this, 'on_woocommerce_loaded' ) );

		// Hook into woocommerce_init for user-dependent functionality
		// At this point, WordPress has initialized current user data
		add_action( 'woocommerce_init', array( $this, 'on_woocommerce_init' ) );

		// Register frontend styles (no WooCommerce dependency needed)
		add_action( 'wp_enqueue_scripts', array( $this, 'register_frontend_scripts' ) );

		// Handle plugin deactivation cleanup
		add_action( 'deactivated_plugin', array( $this, 'on_plugin_deactivated' ) );
	}

	/**
	 * Initialize plugin on woocommerce_loaded hook.
	 *
	 * This hook fires when WooCommerce and all plugins are fully loaded.
	 * WordPress has NOT yet initialized current user data at this stage.
	 *
	 * @since 1.0.0
	 */
	public function on_woocommerce_loaded() {
		// Initialize settings page
		new Settings();

		// Initialize WooCommerce integration
		new WooCommerceIntegration();

		// Initialize frontend shortcodes
		new Shortcodes();

		// Register admin scripts and styles
		add_action( 'admin_enqueue_scripts', array( $this, 'register_scripts' ) );

		// Register admin menu page
		add_action( 'admin_menu', array( $this, 'register_page' ) );
	}

	/**
	 * Initialize user-dependent functionality on woocommerce_init hook.
	 *
	 * This hook fires after WooCommerce initialization in the context of WordPress init action.
	 * At this point, current user data HAS been initialized.
	 *
	 * Use this hook for user-specific functionality like permissions, customer data, etc.
	 *
	 * @since 1.0.0
	 */
	public function on_woocommerce_init() {
		// Check WooCommerce version compatibility
		// Plugin requires WooCommerce 3.0 or higher (declared in plugin header)
		if ( ! function_exists( 'wc' ) ) {
			return;
		}

		$wc_version = wc()->version;

		// Only continue if WooCommerce version meets minimum requirement (3.0.0)
		if ( version_compare( $wc_version, '3.0.0', '<' ) ) {
			// Show admin notice if WooCommerce version is too old
			add_action( 'admin_notices', array( $this, 'woocommerce_version_notice' ) );
			return;
		}

		// Add user-dependent functionality here
		// Example: Check current user permissions
		// Example: Load user-specific data
	}

	/**
	 * Show admin notice for incompatible WooCommerce version.
	 *
	 * @since 1.0.0
	 */
	public function woocommerce_version_notice() {
		if ( function_exists( 'wc' ) ) {
			$current_version = wc()->version;
		} else {
			$current_version = 'unknown';
		}

		?>
		<div class="notice notice-error is-dismissible">
			<p>
				<strong><?php esc_html_e( 'Invoice Now for WooCommerce:', 'invoicenow-wordpress-plugin' ); ?></strong>
				<?php
					echo wp_kses_post(
						sprintf(
							/* translators: %1$s Current WooCommerce version, %2$s Required WooCommerce version */
							__( 'This plugin requires WooCommerce 3.0 or higher. You have WooCommerce %1$s installed. Please update WooCommerce to use this plugin.', 'invoicenow-wordpress-plugin' ),
							esc_html( $current_version ),
							'3.0.0'
						)
					);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Load all necessary dependencies.
	 *
	 * @since 1.0.0
	 */
	public function register_scripts() {
		if ( ! method_exists( 'Automattic\WooCommerce\Admin\PageController', 'is_admin_or_embed_page' ) ||
		! \Automattic\WooCommerce\Admin\PageController::is_admin_or_embed_page()
		) {
			return;
		}

		$script_path       = '/build/index.js';
		$script_asset_path = dirname( INVOICENOW_WORDPRESS_PLUGIN_MAIN_PLUGIN_FILE ) . '/build/index.asset.php';
		$script_asset      = file_exists( $script_asset_path )
		? require $script_asset_path
		: array(
			'dependencies' => array(),
			'version'      => filemtime( dirname( INVOICENOW_WORDPRESS_PLUGIN_MAIN_PLUGIN_FILE ) . $script_path ),
		);
		$script_url        = plugins_url( $script_path, INVOICENOW_WORDPRESS_PLUGIN_MAIN_PLUGIN_FILE );

		wp_register_script(
			'invoicenow-wordpress-plugin',
			$script_url,
			$script_asset['dependencies'],
			$script_asset['version'],
			true
		);

		wp_register_style(
			'invoicenow-wordpress-plugin',
			plugins_url( '/build/index.css', INVOICENOW_WORDPRESS_PLUGIN_MAIN_PLUGIN_FILE ),
			// Add any dependencies styles may have, such as wp-components.
			array(),
			filemtime( dirname( INVOICENOW_WORDPRESS_PLUGIN_MAIN_PLUGIN_FILE ) . '/build/index.css' )
		);

		wp_enqueue_script( 'invoicenow-wordpress-plugin' );
		wp_enqueue_style( 'invoicenow-wordpress-plugin' );
	}

	/**
	 * Register frontend scripts and styles.
	 *
	 * @since 1.0.0
	 */
	public function register_frontend_scripts() {
		wp_register_style(
			'invoicenow-frontend',
			plugins_url( '/assets/css/frontend.css', INVOICENOW_WORDPRESS_PLUGIN_MAIN_PLUGIN_FILE ),
			array(),
			filemtime( dirname( INVOICENOW_WORDPRESS_PLUGIN_MAIN_PLUGIN_FILE ) . '/assets/css/frontend.css' )
		);

		wp_enqueue_style( 'invoicenow-frontend' );
	}

	/**
	 * Register page in wc-admin.
	 *
	 * @since 1.0.0
	 */
	public function register_page() {

		if ( ! function_exists( 'wc_admin_register_page' ) ) {
			return;
		}

		wc_admin_register_page(
			array(
				'id'     => 'invoicenow_wordpress_plugin-example-page',
				'title'  => __( 'Invoicenow Wordpress Plugin', 'invoicenow_wordpress_plugin' ),
				'parent' => 'woocommerce',
				'path'   => '/invoicenow-wordpress-plugin',
			)
		);
	}

	/**
	 * Handle plugin deactivation.
	 *
	 * Called when any plugin is deactivated.
	 * Performs cleanup if this plugin is the one being deactivated.
	 *
	 * @since 0.1.0
	 *
	 * @param string $plugin_file The plugin file being deactivated.
	 */
	public function on_plugin_deactivated( $plugin_file ) {
		// Check if this is our plugin being deactivated
		$this_plugin = plugin_basename( INVOICENOW_WORDPRESS_PLUGIN_MAIN_PLUGIN_FILE );

		if ( $plugin_file !== $this_plugin ) {
			return; // Different plugin, ignore
		}

		// Plugin-specific cleanup can be added here
		// Currently handled by invoicenow_wordpress_plugin_deactivate() function
		// This method provides a class-based approach if needed
	}
}
