<?php
/**
 * Shortcodes for displaying invoices
 *
 * @package InvoicenowWordpressPlugin
 * @since 0.1.0
 */

namespace InvoicenowWordpressPlugin\Frontend;

use InvoicenowWordpressPlugin\Services\InvoiceService;

/**
 * Shortcodes class for frontend functionality.
 *
 * @since 0.1.0
 */
class Shortcodes {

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

		// Register shortcodes
		add_shortcode( 'invoicenow_invoice', array( $this, 'render_invoice' ) );
		add_shortcode( 'invoicenow_order_invoice', array( $this, 'render_order_invoice' ) );
		add_shortcode( 'invoicenow_invoices_list', array( $this, 'render_invoices_list' ) );
	}

	/**
	 * Display a specific invoice by ID.
	 *
	 * @since 0.1.0
	 *
	 * @param array $atts Shortcode attributes.
	 *
	 * @return string HTML output.
	 */
	public function render_invoice( $atts ) {
		$atts = shortcode_atts(
			array(
				'id' => '',
			),
			$atts,
			'invoicenow_invoice'
		);

		if ( empty( $atts['id'] ) ) {
			return '<p class="invoicenow-error">' . esc_html__( 'Invoice ID is required.', 'invoicenow-wordpress-plugin' ) . '</p>';
		}

		if ( ! $this->invoice_service->is_configured() ) {
			return '<p class="invoicenow-error">' . esc_html__( 'Invoice Now is not configured.', 'invoicenow-wordpress-plugin' ) . '</p>';
		}

		$invoice = $this->invoice_service->get_invoice( $atts['id'] );

		if ( null === $invoice ) {
			return '<p class="invoicenow-error">' . esc_html__( 'Invoice not found.', 'invoicenow-wordpress-plugin' ) . '</p>';
		}

		return $this->render_invoice_html( $invoice );
	}

	/**
	 * Display invoice for WooCommerce order.
	 *
	 * @since 0.1.0
	 *
	 * @param array $atts Shortcode attributes.
	 *
	 * @return string HTML output.
	 */
	public function render_order_invoice( $atts ) {
		$atts = shortcode_atts(
			array(
				'order_id' => '',
			),
			$atts,
			'invoicenow_order_invoice'
		);

		// If no order ID, try to get from current user's orders
		if ( empty( $atts['order_id'] ) ) {
			if ( ! is_user_logged_in() ) {
				return '<p class="invoicenow-error">' . esc_html__( 'Please log in to view your invoices.', 'invoicenow-wordpress-plugin' ) . '</p>';
			}

			// Try to get order ID from query parameter
			$atts['order_id'] = isset( $_GET['order_id'] ) ? intval( $_GET['order_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		if ( empty( $atts['order_id'] ) ) {
			return '<p class="invoicenow-error">' . esc_html__( 'Order ID is required.', 'invoicenow-wordpress-plugin' ) . '</p>';
		}

		$order = wc_get_order( intval( $atts['order_id'] ) );

		if ( ! $order ) {
			return '<p class="invoicenow-error">' . esc_html__( 'Order not found.', 'invoicenow-wordpress-plugin' ) . '</p>';
		}

		// Check permissions
		if ( is_user_logged_in() ) {
			$current_user = wp_get_current_user();
			if ( intval( $order->get_customer_id() ) !== intval( $current_user->ID ) && ! current_user_can( 'edit_shop_orders' ) ) {
				return '<p class="invoicenow-error">' . esc_html__( 'You do not have permission to view this invoice.', 'invoicenow-wordpress-plugin' ) . '</p>';
			}
		}

		// Get invoice ID from order meta
		$invoice_id = get_post_meta( $order->get_id(), '_invoicenow_invoice_id', true );

		if ( empty( $invoice_id ) ) {
			return '<p class="invoicenow-info">' . esc_html__( 'No invoice available for this order yet.', 'invoicenow-wordpress-plugin' ) . '</p>';
		}

		$invoice = $this->invoice_service->get_invoice( $invoice_id );

		if ( null === $invoice ) {
			return '<p class="invoicenow-error">' . esc_html__( 'Invoice not found.', 'invoicenow-wordpress-plugin' ) . '</p>';
		}

		return $this->render_invoice_html( $invoice );
	}

	/**
	 * Display list of invoices for current user.
	 *
	 * @since 0.1.0
	 *
	 * @param array $atts Shortcode attributes.
	 *
	 * @return string HTML output.
	 */
	public function render_invoices_list( $atts ) {
		$atts = shortcode_atts(
			array(
				'limit'  => 10,
				'status' => '',
			),
			$atts,
			'invoicenow_invoices_list'
		);

		if ( ! is_user_logged_in() ) {
			return '<p class="invoicenow-error">' . esc_html__( 'Please log in to view your invoices.', 'invoicenow-wordpress-plugin' ) . '</p>';
		}

		if ( ! $this->invoice_service->is_configured() ) {
			return '<p class="invoicenow-error">' . esc_html__( 'Invoice Now is not configured.', 'invoicenow-wordpress-plugin' ) . '</p>';
		}

		$params = array(
			'skip'  => 0,
			'limit' => intval( $atts['limit'] ),
		);

		if ( ! empty( $atts['status'] ) ) {
			$params['status'] = sanitize_text_field( $atts['status'] );
		}

		$response = $this->invoice_service->get_invoices( $params );

		if ( null === $response || ! isset( $response['items'] ) ) {
			return '<p class="invoicenow-error">' . esc_html__( 'Unable to load invoices.', 'invoicenow-wordpress-plugin' ) . '</p>';
		}

		$invoices = $response['items'];

		if ( empty( $invoices ) ) {
			return '<p class="invoicenow-info">' . esc_html__( 'No invoices found.', 'invoicenow-wordpress-plugin' ) . '</p>';
		}

		return $this->render_invoices_table( $invoices );
	}

	/**
	 * Render invoice HTML.
	 *
	 * @since 0.1.0
	 *
	 * @param array $invoice Invoice data.
	 *
	 * @return string HTML output.
	 */
	private function render_invoice_html( $invoice ) {
		ob_start();
		?>
		<div class="invoicenow-invoice">
			<div class="invoicenow-invoice-header">
				<h2><?php esc_html_e( 'Invoice', 'invoicenow-wordpress-plugin' ); ?></h2>
				<div class="invoicenow-invoice-number">
					#<?php echo esc_html( $invoice['invoice_number'] ?? 'N/A' ); ?>
				</div>
			</div>

			<div class="invoicenow-invoice-details">
				<div class="invoicenow-invoice-section">
					<h3><?php esc_html_e( 'Customer', 'invoicenow-wordpress-plugin' ); ?></h3>
					<p>
						<?php echo esc_html( $invoice['customer']['name'] ?? 'N/A' ); ?><br>
						<?php echo esc_html( $invoice['customer']['email'] ?? '' ); ?><br>
						<?php echo esc_html( $invoice['customer']['phone'] ?? '' ); ?>
					</p>
				</div>

				<div class="invoicenow-invoice-section">
					<h3><?php esc_html_e( 'Invoice Details', 'invoicenow-wordpress-plugin' ); ?></h3>
					<p>
						<strong><?php esc_html_e( 'Date:', 'invoicenow-wordpress-plugin' ); ?></strong>
						<?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $invoice['created_at'] ?? 'now' ) ) ); ?><br>
						<strong><?php esc_html_e( 'Due Date:', 'invoicenow-wordpress-plugin' ); ?></strong>
						<?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $invoice['due_date'] ?? 'now' ) ) ); ?><br>
						<strong><?php esc_html_e( 'Status:', 'invoicenow-wordpress-plugin' ); ?></strong>
						<span class="invoicenow-badge invoicenow-badge-<?php echo esc_attr( strtolower( $invoice['status'] ?? 'DRAFT' ) ); ?>">
							<?php echo esc_html( $invoice['status'] ?? 'DRAFT' ); ?>
						</span>
					</p>
				</div>
			</div>

			<?php if ( ! empty( $invoice['items'] ) ) : ?>
				<div class="invoicenow-invoice-items">
					<h3><?php esc_html_e( 'Items', 'invoicenow-wordpress-plugin' ); ?></h3>
					<table class="invoicenow-items-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Description', 'invoicenow-wordpress-plugin' ); ?></th>
								<th><?php esc_html_e( 'Quantity', 'invoicenow-wordpress-plugin' ); ?></th>
								<th><?php esc_html_e( 'Unit Price', 'invoicenow-wordpress-plugin' ); ?></th>
								<th><?php esc_html_e( 'Amount', 'invoicenow-wordpress-plugin' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $invoice['items'] as $item ) : ?>
								<tr>
									<td><?php echo esc_html( $item['description'] ?? '' ); ?></td>
									<td><?php echo esc_html( $item['quantity'] ?? 0 ); ?></td>
									<td><?php echo esc_html( wc_price( $item['unit_price'] ?? 0 ) ); ?></td>
									<td><?php echo esc_html( wc_price( $item['amount'] ?? 0 ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>

			<div class="invoicenow-invoice-totals">
				<div class="invoicenow-total-row">
					<span><?php esc_html_e( 'Subtotal:', 'invoicenow-wordpress-plugin' ); ?></span>
					<strong><?php echo esc_html( wc_price( $invoice['subtotal'] ?? 0 ) ); ?></strong>
				</div>
				<?php if ( ! empty( $invoice['tax'] ) ) : ?>
					<div class="invoicenow-total-row">
						<span><?php esc_html_e( 'Tax:', 'invoicenow-wordpress-plugin' ); ?></span>
						<strong><?php echo esc_html( wc_price( $invoice['tax'] ?? 0 ) ); ?></strong>
					</div>
				<?php endif; ?>
				<div class="invoicenow-total-row invoicenow-total-final">
					<span><?php esc_html_e( 'Total:', 'invoicenow-wordpress-plugin' ); ?></span>
					<strong><?php echo esc_html( wc_price( $invoice['total'] ?? 0 ) ); ?></strong>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render invoices table.
	 *
	 * @since 0.1.0
	 *
	 * @param array $invoices List of invoices.
	 *
	 * @return string HTML output.
	 */
	private function render_invoices_table( $invoices ) {
		ob_start();
		?>
		<div class="invoicenow-invoices-list">
			<table class="invoicenow-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Invoice #', 'invoicenow-wordpress-plugin' ); ?></th>
						<th><?php esc_html_e( 'Date', 'invoicenow-wordpress-plugin' ); ?></th>
						<th><?php esc_html_e( 'Due Date', 'invoicenow-wordpress-plugin' ); ?></th>
						<th><?php esc_html_e( 'Amount', 'invoicenow-wordpress-plugin' ); ?></th>
						<th><?php esc_html_e( 'Status', 'invoicenow-wordpress-plugin' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'invoicenow-wordpress-plugin' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $invoices as $invoice ) : ?>
						<tr>
							<td><?php echo esc_html( $invoice['invoice_number'] ?? 'N/A' ); ?></td>
							<td><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $invoice['created_at'] ?? 'now' ) ) ); ?></td>
							<td><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $invoice['due_date'] ?? 'now' ) ) ); ?></td>
							<td><?php echo esc_html( wc_price( $invoice['total'] ?? 0 ) ); ?></td>
							<td>
								<span class="invoicenow-badge invoicenow-badge-<?php echo esc_attr( strtolower( $invoice['status'] ?? 'DRAFT' ) ); ?>">
									<?php echo esc_html( $invoice['status'] ?? 'DRAFT' ); ?>
								</span>
							</td>
							<td>
								<a href="?invoice_id=<?php echo esc_attr( $invoice['id'] ?? '' ); ?>" class="button button-small">
									<?php esc_html_e( 'View', 'invoicenow-wordpress-plugin' ); ?>
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
		return ob_get_clean();
	}
}
