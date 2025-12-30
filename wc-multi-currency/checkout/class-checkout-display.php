<?php
/**
 * Checkout Display
 *
 * Displays currency information on checkout and saves to order
 *
 * @package WC_Multi_Currency
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checkout Display Class
 */
class WC_MC_Checkout_Display {

	/**
	 * Single instance of the class
	 *
	 * @var WC_MC_Checkout_Display
	 */
	private static $instance = null;

	/**
	 * Get single instance
	 *
	 * @return WC_MC_Checkout_Display
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 */
	private function __construct() {
		$this->init();
	}

	/**
	 * Initialize hooks
	 */
	private function init() {
		// Display currency on checkout (at the top, before everything)
		add_action( 'woocommerce_before_checkout_form', array( $this, 'display_checkout_currency' ), 5 );

		// Also display in order review section
		add_action( 'woocommerce_checkout_before_order_review_heading', array( $this, 'display_checkout_currency_compact' ) );

		// Ensure order total shows currency
		add_filter( 'woocommerce_cart_total', array( $this, 'append_currency_to_total' ), 10, 1 );

		// Save currency to order
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save_order_currency' ), 10, 2 );

		// Display currency in order details
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'display_order_currency' ) );

		// Display currency in admin order
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'display_admin_order_currency' ) );
	}

	/**
	 * Display currency on checkout page (prominent, at top)
	 */
	public function display_checkout_currency() {
		$currency = WC_MC_Helpers::get_active_currency();
		$context  = WC_MC_Currency_Context::instance();

		if ( ! $currency ) {
			return;
		}

		?>
		<div class="wc-mc-checkout-currency-notice">
			<div class="wc-mc-notice-title">
				<?php esc_html_e( 'Payment Currency:', 'wc-multi-currency' ); ?>
				<span class="wc-mc-currency-value">
					<?php echo esc_html( $currency . ' / ' . $context->get_currency_name( $currency ) ); ?>
				</span>
			</div>
			<p class="wc-mc-notice-description">
				<?php esc_html_e( 'Your order total will be charged in this currency.', 'wc-multi-currency' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Display compact currency info in order review
	 */
	public function display_checkout_currency_compact() {
		$currency = WC_MC_Helpers::get_active_currency();
		if ( ! $currency ) {
			return;
		}

		$context = WC_MC_Currency_Context::instance();

		?>
		<div class="wc-mc-checkout-currency-compact">
			<strong><?php esc_html_e( 'Payment Currency:', 'wc-multi-currency' ); ?></strong>
			<span class="wc-mc-currency-value">
				<?php echo esc_html( $currency . ' - ' . $context->get_currency_name( $currency ) ); ?>
			</span>
		</div>
		<?php
	}

	/**
	 * Append currency to order total
	 *
	 * @param string $total Total HTML
	 * @return string
	 */
	public function append_currency_to_total( $total ) {
		if ( ! is_checkout() ) {
			return $total;
		}

		$currency = WC_MC_Helpers::get_active_currency();
		if ( ! $currency ) {
			return $total;
		}

		// Currency is already in the price via wc_price, but ensure it's visible
		return $total;
	}

	/**
	 * Save currency to order
	 *
	 * @param WC_Order $order Order object
	 * @param array    $data Checkout data
	 */
	public function save_order_currency( $order, $data ) {
		$currency = WC_MC_Helpers::get_active_currency();
		$order->update_meta_data( '_wc_mc_order_currency', $currency );
		$order->save();
	}

	/**
	 * Display currency in order details
	 *
	 * @param WC_Order $order Order object
	 */
	public function display_order_currency( $order ) {
		$currency = $order->get_meta( '_wc_mc_order_currency' );

		if ( ! $currency ) {
			return;
		}

		$context = WC_MC_Currency_Context::instance();

		?>
		<section class="wc-mc-order-currency">
			<h2><?php esc_html_e( 'Order Currency', 'wc-multi-currency' ); ?></h2>
			<p>
				<strong><?php esc_html_e( 'Currency:', 'wc-multi-currency' ); ?></strong>
				<span class="wc-mc-currency-value">
					<?php echo esc_html( $currency . ' - ' . $context->get_currency_name( $currency ) ); ?>
				</span>
			</p>
		</section>
		<?php
	}

	/**
	 * Display currency in admin order
	 *
	 * @param WC_Order $order Order object
	 */
	public function display_admin_order_currency( $order ) {
		$currency = $order->get_meta( '_wc_mc_order_currency' );

		if ( ! $currency ) {
			return;
		}

		$context = WC_MC_Currency_Context::instance();

		?>
		<div class="wc-mc-order-currency-meta">
			<p class="form-field">
				<label><?php esc_html_e( 'Order Currency:', 'wc-multi-currency' ); ?></label>
				<strong class="wc-mc-currency-value">
					<?php echo esc_html( $currency . ' - ' . $context->get_currency_name( $currency ) ); ?>
				</strong>
			</p>
		</div>
		<?php
	}
}

