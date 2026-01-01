<?php
/**
 * Plugin Name: Invoice Now for WooCommerce
 * Plugin URI: https://invoicenow.com
 * Description: Seamless WooCommerce integration for Invoice Now invoicing platform. Automatically create and sync invoices from WooCommerce orders.
 * Version: 0.1.0
 * Author: Invoice Now
 * Author URI: https://invoicenow.com
 * Developer: Invoice Now
 * Developer URI: https://invoicenow.com
 * Text Domain: invoicenow-wordpress-plugin
 * Domain Path: /languages
 *
 * WC requires at least: 3.0
 * WC tested up to: 8.3
 *
 * License: GNU General Public License v3.0
 * License URI: http://www.gnu.org/licenses/gpl-3.0.html
 *
 * @package InvoicenowWordpressPlugin
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'INVOICENOW_WORDPRESS_PLUGIN_MAIN_PLUGIN_FILE' ) ) {
	define( 'INVOICENOW_WORDPRESS_PLUGIN_MAIN_PLUGIN_FILE', __FILE__ );
}

require_once plugin_dir_path( __FILE__ ) . '/vendor/autoload_packages.php';

use InvoicenowWordpressPlugin\Admin\Setup;

// phpcs:disable WordPress.Files.FileName

/**
 * WooCommerce fallback notice.
 *
 * @since 0.1.0
 */
function invoicenow_wordpress_plugin_missing_wc_notice() {
	/* translators: %s WC download URL link. */
	echo '<div class="error"><p><strong>' . sprintf( esc_html__( 'Invoicenow Wordpress Plugin requires WooCommerce to be installed and active. You can download %s here.', 'invoicenow_wordpress_plugin' ), '<a href="https://woocommerce.com/" target="_blank">WooCommerce</a>' ) . '</strong></p></div>';
}

register_activation_hook( __FILE__, 'invoicenow_wordpress_plugin_activate' );
register_deactivation_hook( __FILE__, 'invoicenow_wordpress_plugin_deactivate' );
register_uninstall_hook( __FILE__, 'invoicenow_wordpress_plugin_uninstall' );

/**
 * Activation hook.
 *
 * Check if WooCommerce is active at plugin activation time.
 * If not, deactivate the plugin and show an error message.
 *
 * @since 0.1.0
 */
function invoicenow_wordpress_plugin_activate() {
	// Check if WooCommerce is active using the proper way
	if ( ! is_plugin_active( 'woocommerce/woocommerce.php' ) ) {
		// Deactivate this plugin
		deactivate_plugins( plugin_basename( __FILE__ ) );

		// Show error and die
		wp_die(
			'<strong>Invoice Now WordPress Plugin requires WooCommerce to be installed and active.</strong><br>' .
			'Please install and activate WooCommerce before activating this plugin.<br>' .
			'You can download WooCommerce from <a href="https://woocommerce.com/" target="_blank">woocommerce.com</a>',
			'Plugin Activation Error',
			array( 'back_link' => true )
		);
	}
}

/**
 * Deactivation hook.
 *
 * Cleanup tasks when the plugin is deactivated.
 * Note: Plugin data is preserved so users can reactivate without losing settings.
 *
 * @since 0.1.0
 */
function invoicenow_wordpress_plugin_deactivate() {
	// Remove scheduled actions (if any are added in the future)
	// as_unschedule_all_actions( 'invoicenow_scheduled_action' );

	// Clear connection status transient
	delete_transient( 'invoicenow_connection_status' );

	// Additional cleanup can be added here as needed
	// Note: Plugin settings are preserved in wp_options for reactivation
}

/**
 * Uninstall hook.
 *
 * Complete cleanup when the plugin is uninstalled.
 * This removes all plugin data from the database.
 *
 * @since 0.1.0
 */
function invoicenow_wordpress_plugin_uninstall() {
	// Check if this is being called by WordPress
	if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
		return;
	}

	// Remove plugin settings from wp_options
	delete_option( 'invoicenow_api_settings' );

	// Remove all invoice-order relationships from postmeta
	// This preserves the orders but removes the invoice links
	$args = array(
		'post_type'      => 'shop_order',
		'posts_per_page' => -1,
		'meta_key'       => '_invoicenow_invoice_id',
		'fields'         => 'ids',
	);

	$orders = get_posts( $args );

	if ( ! empty( $orders ) ) {
		foreach ( $orders as $order_id ) {
			delete_post_meta( $order_id, '_invoicenow_invoice_id' );
		}
	}

	// Remove transients
	delete_transient( 'invoicenow_connection_status' );

	// Additional cleanup can be added here as needed
	// Note: WooCommerce orders are preserved, only Invoice Now links are removed
}

if ( ! class_exists( 'InvoicenowWordpressPlugin' ) ) :
	/**
	 * The InvoicenowWordpressPlugin class.
	 */
	class InvoicenowWordpressPlugin {
		/**
		 * This class instance.
		 *
		 * @var \InvoicenowWordpressPlugin single instance of this class.
		 */
		private static $instance;

		/**
		 * Constructor.
		 */
		public function __construct() {
			if ( is_admin() ) {
				new Setup();
			}
		}

		/**
		 * Cloning is forbidden.
		 */
		public function __clone() {
			wc_doing_it_wrong( __FUNCTION__, __( 'Cloning is forbidden.', 'invoicenow_wordpress_plugin' ), $this->version );
		}

		/**
		 * Unserializing instances of this class is forbidden.
		 */
		public function __wakeup() {
			wc_doing_it_wrong( __FUNCTION__, __( 'Unserializing instances of this class is forbidden.', 'invoicenow_wordpress_plugin' ), $this->version );
		}

		/**
		 * Gets the main instance.
		 *
		 * Ensures only one instance can be loaded.
		 *
		 * @return \invoicenow_wordpress_plugin
		 */
		public static function instance() {

			if ( null === self::$instance ) {
				self::$instance = new self();
			}

			return self::$instance;
		}
	}
endif;

add_action( 'plugins_loaded', 'invoicenow_wordpress_plugin_init', 10 );

/**
 * Initialize the plugin.
 *
 * Loads text domain and shows admin notice if WooCommerce is not active.
 * The actual plugin functionality is initialized via the woocommerce_loaded hook.
 *
 * @since 0.1.0
 */
function invoicenow_wordpress_plugin_init() {
	// Load plugin text domain for translations
	load_plugin_textdomain(
		'invoicenow_wordpress_plugin',
		false,
		plugin_basename( dirname( __FILE__ ) ) . '/languages'
	);

	// Check if WooCommerce is active
	// If WooCommerce is not active, show admin notice
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'invoicenow_wordpress_plugin_missing_wc_notice' );
		return;
	}

	// Initialize plugin instance
	// The actual plugin components are initialized on woocommerce_loaded hook
	// in the Setup class to ensure WooCommerce is fully loaded
	InvoicenowWordpressPlugin::instance();
}

add_action( 'woocommerce_loaded', 'invoicenow_wordpress_plugin_woocommerce_loaded' );

/**
 * Hook into woocommerce_loaded for plugin functionality.
 *
 * This is the official WooCommerce way to ensure WooCommerce is fully loaded
 * before initializing plugin functionality.
 *
 * @since 0.1.0
 */
function invoicenow_wordpress_plugin_woocommerce_loaded() {
	// Plugin components are initialized here via the Setup class
	// No additional initialization needed here
}
