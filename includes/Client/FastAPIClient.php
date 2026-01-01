<?php
/**
 * FastAPI Client for Invoice Now Backend
 *
 * @package InvoicenowWordpressPlugin
 * @since 0.1.0
 */

namespace InvoicenowWordpressPlugin\Client;

/**
 * FastAPI Client class for communicating with Invoice Now backend.
 *
 * @since 0.1.0
 */
class FastAPIClient {

	/**
	 * API base URL.
	 *
	 * @var string
	 */
	private $api_url;

	/**
	 * API key.
	 *
	 * @var string
	 */
	private $api_key;

	/**
	 * Tenant ID.
	 *
	 * @var string
	 */
	private $tenant_id;

	/**
	 * Constructor.
	 *
	 * @since 0.1.0
	 *
	 * @param string $api_url   The API base URL. Respects environment-based configuration
	 *                          (production: https://api.invoicenow.com, development: http://127.0.0.1:8082).
	 *                          If empty, uses https://api.invoicenow.com as fallback.
	 * @param string $api_key   The API key (required).
	 * @param string $tenant_id The tenant ID. If empty, will be retrieved from API.
	 */
	public function __construct( $api_url, $api_key, $tenant_id = '' ) {
		// Use provided API URL or default if empty
		// The URL should be environment-aware from Settings::get_default_api_url()
		$this->api_url   = ! empty( $api_url ) ? rtrim( $api_url, '/' ) : 'https://api.invoicenow.com';
		$this->api_key   = $api_key;
		$this->tenant_id = $tenant_id;
	}

	/**
	 * Get headers for API requests.
	 *
	  * @return array
	 */
	private function get_headers() {
		return array(
			'Content-Type'  => 'application/json',
			'Authorization' => 'Bearer ' . $this->api_key,
		);
	}

	/**
	 * Make a GET request to the API.
	 *
	 * @since 0.1.0
	 *
	 * @param string $endpoint The API endpoint.
	 * @param array  $params   Query parameters.
	 *
	 * @return array|WP_Error Response data or WP_Error.
	 */
	public function get( $endpoint, $params = array() ) {
		$url = $this->build_url( $endpoint, $params );

		$response = wp_remote_get(
			$url,
			array(
				'headers' => $this->get_headers(),
				'timeout' => 30,
			)
		);

		return $this->handle_response( $response );
	}

	/**
	 * Make a POST request to the API.
	 *
	 * @since 0.1.0
	 *
	 * @param string $endpoint The API endpoint.
	 * @param array  $data     Request body data.
	 *
	 * @return array|WP_Error Response data or WP_Error.
	 */
	public function post( $endpoint, $data = array() ) {
		$url = $this->build_url( $endpoint );

		$response = wp_remote_post(
			$url,
			array(
				'headers' => $this->get_headers(),
				'body'    => wp_json_encode( $data ),
				'timeout' => 30,
			)
		);

		return $this->handle_response( $response );
	}

	/**
	 * Make a PUT request to the API.
	 *
	 * @since 0.1.0
	 *
	 * @param string $endpoint The API endpoint.
	 * @param array  $data     Request body data.
	 *
	 * @return array|WP_Error Response data or WP_Error.
	 */
	public function put( $endpoint, $data = array() ) {
		$url = $this->build_url( $endpoint );

		$response = wp_remote_request(
			$url,
			array(
				'method'  => 'PUT',
				'headers' => $this->get_headers(),
				'body'    => wp_json_encode( $data ),
				'timeout' => 30,
			)
		);

		return $this->handle_response( $response );
	}

	/**
	 * Build API URL with query parameters.
	 *
	 * @since 0.1.0
	 *
	 * @param string $endpoint The API endpoint.
	 * @param array  $params   Query parameters.
	 *
	 * @return string Full API URL.
	 */
	private function build_url( $endpoint, $params = array() ) {
		$url = $this->api_url . '/api/v1' . $endpoint;

		if ( ! empty( $params ) ) {
			$url .= '?' . http_build_query( $params );
		}

		return $url;
	}

	/**
	 * Handle API response.
	 *
	 * @since 0.1.0
	 *
	 * @param array|WP_Error $response The HTTP response.
	 *
	 * @return array|WP_Error Response data or WP_Error.
	 */
	private function handle_response( $response ) {
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$body        = wp_remote_retrieve_body( $response );
		$data        = json_decode( $body, true );

		if ( $status_code >= 200 && $status_code < 300 ) {
			return $data ?? array();
		}

		$error_message = isset( $data['detail'] ) ? $data['detail'] : 'API Error';

		return new \WP_Error(
			'invoicenow_api_error',
			sprintf( 'Invoice Now API Error (%d): %s', $status_code, $error_message )
		);
	}

	/**
	 * Create a new invoice.
	 *
	 * @since 0.1.0
	 *
	 * @param array $invoice_data Invoice data.
	 *
	 * @return array|WP_Error Invoice data or error.
	 */
	public function create_invoice( $invoice_data ) {
		return $this->post( '/invoices', $invoice_data );
	}

	/**
	 * Get invoices.
	 *
	 * @since 0.1.0
	 *
	 * @param array $params Query parameters (skip, limit, status, etc).
	 *
	 * @return array|WP_Error Invoices data or error.
	 */
	public function get_invoices( $params = array() ) {
		return $this->get( '/invoices', $params );
	}

	/**
	 * Get a specific invoice.
	 *
	 * @since 0.1.0
	 *
	 * @param string $invoice_id Invoice ID.
	 *
	 * @return array|WP_Error Invoice data or error.
	 */
	public function get_invoice( $invoice_id ) {
		return $this->get( '/invoices/' . $invoice_id );
	}

	/**
	 * Update an invoice.
	 *
	 * @since 0.1.0
	 *
	 * @param string $invoice_id   Invoice ID.
	 * @param array  $invoice_data Updated invoice data.
	 *
	 * @return array|WP_Error Updated invoice data or error.
	 */
	public function update_invoice( $invoice_id, $invoice_data ) {
		return $this->put( '/invoices/' . $invoice_id, $invoice_data );
	}

	/**
	 * Create or get a customer.
	 *
	 * @since 0.1.0
	 *
	 * @param array $customer_data Customer data.
	 *
	 * @return array|WP_Error Customer data or error.
	 */
	public function create_customer( $customer_data ) {
		return $this->post( '/customers', $customer_data );
	}

	/**
	 * Get customers.
	 *
	 * @since 0.1.0
	 *
	 * @param array $params Query parameters.
	 *
	 * @return array|WP_Error Customers data or error.
	 */
	public function get_customers( $params = array() ) {
		return $this->get( '/customers', $params );
	}

	/**
	 * Test the API connection.
	 *
	 * @since 0.1.0
	 *
	 * @return bool True if connection is valid, false otherwise.
	 */
	public function test_connection() {
		$response = $this->get( '/invoices', array( 'skip' => 0, 'limit' => 1 ) );
		return ! is_wp_error( $response );
	}
}
