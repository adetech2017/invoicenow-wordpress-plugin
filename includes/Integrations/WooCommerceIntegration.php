<?php
/**
 * WooCommerce Integration
 *
 * @package InvoicenowWordpressPlugin
 * @since 0.1.0
 */

namespace InvoicenowWordpressPlugin\Integrations;

use InvoicenowWordpressPlugin\Services\InvoiceService;
use InvoicenowWordpressPlugin\Admin\Settings;

/**
 * WooCommerce Integration class.
 *
 * @since 0.1.0
 */
class WooCommerceIntegration {

	/**
	 * Invoice Service instance.
	 *
	 * @var InvoiceService
	 */
	private $invoice_service;

	/**
	 * Constructor.
	 *
	 * @since 0.1.0
	 */
	public function __construct() {
		$this->invoice_service = new InvoiceService();

		// Hook into WooCommerce order creation
		add_action( 'woocommerce_order_status_changed', array( $this, 'on_order_status_changed' ), 10, 3 );
		add_action( 'woocommerce_checkout_order_created', array( $this, 'on_order_created' ), 10, 1 );

		// Admin order actions
		add_action( 'admin_init', array( $this, 'register_order_actions' ) );
	}

	/**
	 * Handle order creation.
	 *
	 * @since 0.1.0
	 *
	 * @param \WC_Order $order WooCommerce order object.
	 */
	public function on_order_created( $order ) {
		if ( ! $this->should_sync_order( $order ) ) {
			return;
		}

		// Check if invoice was already created
		$invoice_id = get_post_meta( $order->get_id(), '_invoicenow_invoice_id', true );
		if ( ! empty( $invoice_id ) ) {
			return;
		}

		// Create invoice
		$invoice = $this->invoice_service->create_invoice_from_order( $order );

		if ( $invoice && isset( $invoice['id'] ) ) {
			// Add order note
			$order->add_order_note(
				sprintf(
					/* translators: %s Invoice ID */
					__( 'Invoice created in Invoice Now: %s', 'invoicenow-wordpress-plugin' ),
					esc_html( $invoice['id'] )
				)
			);
			$order->save();
		}
	}

	/**
	 * Handle order status changes.
	 *
	 * @since 0.1.0
	 *
	 * @param int    $order_id Order ID.
	 * @param string $old_status Old order status.
	 * @param string $new_status New order status.
	 */
	public function on_order_status_changed( $order_id, $old_status, $new_status ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return;
		}

		// Get invoice ID from order meta
		$invoice_id = get_post_meta( $order_id, '_invoicenow_invoice_id', true );

		if ( empty( $invoice_id ) ) {
			return;
		}

		// Map status and update invoice
		$status_map = array(
			'processing' => 'SENT',
			'completed'  => 'PAID',
			'cancelled'  => 'CANCELLED',
			'refunded'   => 'CANCELLED',
		);

		if ( isset( $status_map[ $new_status ] ) ) {
			$this->invoice_service->update_invoice_status( $invoice_id, $status_map[ $new_status ] );
		}
	}

	/**
	 * Check if order should be synced.
	 *
	 * @since 0.1.0
	 *
	 * @param \WC_Order $order WooCommerce order object.
	 *
	 * @return bool
	 */
	private function should_sync_order( $order ) {
		// Check if sync is enabled
		if ( ! Settings::is_enabled( 'enable_woocommerce_sync' ) ) {
			return false;
		}

		// Check if API is configured
		if ( ! $this->invoice_service->is_configured() ) {
			return false;
		}

		// Don't sync guest orders without email
		if ( empty( $order->get_billing_email() ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Register admin order actions.
	 *
	 * @since 0.1.0
	 */
	public function register_order_actions() {
		if ( ! is_admin() || ! class_exists( 'WC_Order' ) ) {
			return;
		}

		// Check for manual invoice creation action
		if ( isset( $_GET['invoicenow_create_invoice'] ) && isset( $_GET['order_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$this->handle_manual_invoice_creation();
		}
	}

	/**
	 * Handle manual invoice creation from admin.
	 *
	 * @since 0.1.0
	 */
	private function handle_manual_invoice_creation() {
		check_admin_referer( 'invoicenow_create_invoice_nonce' );

		$order_id = intval( $_GET['order_id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$order    = wc_get_order( $order_id );

		if ( ! $order || ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}

		// Check if invoice already exists
		$invoice_id = get_post_meta( $order_id, '_invoicenow_invoice_id', true );
		if ( ! empty( $invoice_id ) ) {
			wp_safe_remote_post(
				add_query_arg(
					array(
						'page'    => 'wc-orders',
						'action'  => 'edit',
						'id'      => $order_id,
						'message' => 'invoice_already_exists',
					),
					admin_url( 'admin.php' )
				)
			);
			return;
		}

		// Create invoice
		$invoice = $this->invoice_service->create_invoice_from_order( $order );

		if ( $invoice && isset( $invoice['id'] ) ) {
			$order->add_order_note(
				sprintf(
					/* translators: %s Invoice ID */
					__( 'Invoice created in Invoice Now: %s', 'invoicenow-wordpress-plugin' ),
					esc_html( $invoice['id'] )
				)
			);
			$order->save();

			wp_safe_remote_post(
				add_query_arg(
					array(
						'page'    => 'wc-orders',
						'action'  => 'edit',
						'id'      => $order_id,
						'message' => 'invoice_created',
					),
					admin_url( 'admin.php' )
				)
			);
		}
	}

	/**
	 * Get invoice for order.
	 *
	 * @since 0.1.0
	 *
	 * @param int $order_id Order ID.
	 *
	 * @return array|null Invoice data or null.
	 */
	public function get_order_invoice( $order_id ) {
		$invoice_id = get_post_meta( $order_id, '_invoicenow_invoice_id', true );

		if ( empty( $invoice_id ) ) {
			return null;
		}

		return $this->invoice_service->get_invoice( $invoice_id );
	}
}
