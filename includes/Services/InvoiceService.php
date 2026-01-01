<?php
/**
 * Invoice Service for managing invoices
 *
 * @package InvoicenowWordpressPlugin
 * @since 0.1.0
 */

namespace InvoicenowWordpressPlugin\Services;

use InvoicenowWordpressPlugin\Client\FastAPIClient;
use InvoicenowWordpressPlugin\Admin\Settings;

/**
 * Invoice Service class.
 *
 * @since 0.1.0
 */
class InvoiceService {

	/**
	 * API Client instance.
	 *
	 * @var FastAPIClient
	 */
	private $api_client;

	/**
	 * Constructor.
	 *
	 * @since 0.1.0
	 */
	public function __construct() {
		$this->api_client = $this->init_api_client();
	}

	/**
	 * Initialize API client with settings.
	 *
	 * Only requires API key. API URL is set based on environment.
	 * Tenant ID is managed automatically.
	 *
	 * @since 0.1.0
	 *
	 * @return FastAPIClient|null
	 */
	private function init_api_client() {
		// Only API key is required from user
		$api_key = Settings::get_setting( 'api_key' );

		if ( empty( $api_key ) ) {
			return null;
		}

		// Get API URL from settings (which respects environment-based defaults)
		$api_url = Settings::get_setting( 'api_url' );

		// If not set in settings, use environment-aware default
		if ( empty( $api_url ) ) {
			$api_url = Settings::get_default_api_url();
		}

		// Tenant ID will be retrieved from API response
		$tenant_id = Settings::get_setting( 'tenant_id' );

		return new FastAPIClient( $api_url, $api_key, $tenant_id );
	}

	/**
	 * Check if API is configured.
	 *
	 * Only requires API key to be set.
	 * API URL uses default automatically.
	 *
	 * @since 0.1.0
	 *
	 * @return bool
	 */
	public function is_configured() {
		return null !== $this->api_client && ! empty( Settings::get_setting( 'api_key' ) );
	}

	/**
	 * Get all invoices.
	 *
	 * @since 0.1.0
	 *
	 * @param array $params Query parameters.
	 *
	 * @return array|null Invoices data or null on error.
	 */
	public function get_invoices( $params = array() ) {
		if ( ! $this->is_configured() ) {
			return null;
		}

		$result = $this->api_client->get_invoices( $params );

		if ( is_wp_error( $result ) ) {
			error_log( 'Invoice Now API Error: ' . $result->get_error_message() );
			return null;
		}

		return $result;
	}

	/**
	 * Get a specific invoice.
	 *
	 * @since 0.1.0
	 *
	 * @param string $invoice_id Invoice ID.
	 *
	 * @return array|null Invoice data or null on error.
	 */
	public function get_invoice( $invoice_id ) {
		if ( ! $this->is_configured() ) {
			return null;
		}

		$result = $this->api_client->get_invoice( $invoice_id );

		if ( is_wp_error( $result ) ) {
			error_log( 'Invoice Now API Error: ' . $result->get_error_message() );
			return null;
		}

		return $result;
	}

	/**
	 * Create invoice from WooCommerce order.
	 *
	 * @since 0.1.0
	 *
	 * @param \WC_Order $wc_order WooCommerce order object.
	 *
	 * @return array|null Created invoice data or null on error.
	 */
	public function create_invoice_from_order( $wc_order ) {
		if ( ! $this->is_configured() ) {
			return null;
		}

		// Get or create customer
		$customer = $this->get_or_create_customer_from_order( $wc_order );

		if ( null === $customer || isset( $customer['id'] ) === false ) {
			error_log( 'Failed to create/get customer for order #' . $wc_order->get_id() );
			return null;
		}

		// Prepare invoice data
		$invoice_data = array(
			'customer_id'    => $customer['id'],
			'invoice_number' => 'WC-' . $wc_order->get_id(),
			'currency'       => $wc_order->get_currency(),
			'due_date'       => gmdate( 'Y-m-d', strtotime( '+30 days' ) ),
			'items'          => $this->prepare_invoice_items( $wc_order ),
			'tax'            => (float) $wc_order->get_total_tax(),
			'subtotal'       => (float) $wc_order->get_subtotal(),
			'total'          => (float) $wc_order->get_total(),
			'status'         => $this->map_order_status_to_invoice_status( $wc_order->get_status() ),
			'notes'          => 'Created from WooCommerce order #' . $wc_order->get_id(),
			'metadata'       => array(
				'woocommerce_order_id'    => $wc_order->get_id(),
				'woocommerce_order_key'   => $wc_order->get_order_key(),
			),
		);

		$result = $this->api_client->create_invoice( $invoice_data );

		if ( is_wp_error( $result ) ) {
			error_log( 'Failed to create invoice: ' . $result->get_error_message() );
			return null;
		}

		// Store invoice-order relationship
		update_post_meta( $wc_order->get_id(), '_invoicenow_invoice_id', $result['id'] ?? null );

		return $result;
	}

	/**
	 * Get or create customer from WooCommerce order.
	 *
	 * @since 0.1.0
	 *
	 * @param \WC_Order $wc_order WooCommerce order object.
	 *
	 * @return array|null Customer data or null on error.
	 */
	private function get_or_create_customer_from_order( $wc_order ) {
		$billing_email = $wc_order->get_billing_email();

		// Check if customer already exists
		$customers_response = $this->api_client->get_customers(
			array(
				'skip'  => 0,
				'limit' => 100,
			)
		);

		if ( ! is_wp_error( $customers_response ) && is_array( $customers_response ) ) {
			$items = isset( $customers_response['items'] ) ? $customers_response['items'] : array();

			foreach ( $items as $customer ) {
				if ( isset( $customer['email'] ) && $customer['email'] === $billing_email ) {
					return $customer;
				}
			}
		}

		// Create new customer
		$customer_data = array(
			'name'        => $wc_order->get_billing_first_name() . ' ' . $wc_order->get_billing_last_name(),
			'email'       => $billing_email,
			'phone'       => $wc_order->get_billing_phone(),
			'address'     => $wc_order->get_billing_address_1(),
			'city'        => $wc_order->get_billing_city(),
			'state'       => $wc_order->get_billing_state(),
			'postal_code' => $wc_order->get_billing_postcode(),
			'country'     => $wc_order->get_billing_country(),
		);

		$result = $this->api_client->create_customer( $customer_data );

		if ( is_wp_error( $result ) ) {
			error_log( 'Failed to create customer: ' . $result->get_error_message() );
			return null;
		}

		return $result;
	}

	/**
	 * Prepare invoice items from WooCommerce order.
	 *
	 * @since 0.1.0
	 *
	 * @param \WC_Order $wc_order WooCommerce order object.
	 *
	 * @return array Invoice items.
	 */
	private function prepare_invoice_items( $wc_order ) {
		$items = array();

		foreach ( $wc_order->get_items() as $item ) {
			$items[] = array(
				'description' => $item->get_name(),
				'quantity'    => $item->get_quantity(),
				'unit_price'  => (float) $item->get_total() / $item->get_quantity(),
				'amount'      => (float) $item->get_total(),
			);
		}

		return $items;
	}

	/**
	 * Map WooCommerce order status to Invoice Now status.
	 *
	 * @since 0.1.0
	 *
	 * @param string $wc_status WooCommerce order status.
	 *
	 * @return string Invoice status.
	 */
	private function map_order_status_to_invoice_status( $wc_status ) {
		$status_map = array(
			'pending'    => 'DRAFT',
			'processing' => 'SENT',
			'on-hold'    => 'DRAFT',
			'completed'  => 'PAID',
			'cancelled'  => 'CANCELLED',
			'refunded'   => 'CANCELLED',
		);

		return $status_map[ $wc_status ] ?? 'DRAFT';
	}

	/**
	 * Update invoice status.
	 *
	 * @since 0.1.0
	 *
	 * @param string $invoice_id Invoice ID.
	 * @param string $status     New status.
	 *
	 * @return array|null Updated invoice or null on error.
	 */
	public function update_invoice_status( $invoice_id, $status ) {
		if ( ! $this->is_configured() ) {
			return null;
		}

		$result = $this->api_client->update_invoice(
			$invoice_id,
			array( 'status' => $status )
		);

		if ( is_wp_error( $result ) ) {
			error_log( 'Failed to update invoice status: ' . $result->get_error_message() );
			return null;
		}

		return $result;
	}
}
