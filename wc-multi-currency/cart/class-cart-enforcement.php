<?php
/**
 * Cart Enforcement
 *
 * Ensures cart maintains single currency
 *
 * @package WC_Multi_Currency
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cart Enforcement Class
 */
class WC_MC_Cart_Enforcement {

	/**
	 * Single instance of the class
	 *
	 * @var WC_MC_Cart_Enforcement
	 */
	private static $instance = null;

	/**
	 * Get single instance
	 *
	 * @return WC_MC_Cart_Enforcement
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
		// Display currency info on cart page
		add_action( 'woocommerce_before_cart_table', array( $this, 'display_cart_currency' ), 5 );

		// Display currency on cart totals
		add_action( 'woocommerce_cart_totals_before_order_total', array( $this, 'display_cart_currency_info' ) );

		// Append currency label to cart item prices
		add_filter( 'woocommerce_cart_item_price', array( $this, 'append_currency_to_item_price' ), 20, 3 );
		add_filter( 'woocommerce_cart_item_subtotal', array( $this, 'append_currency_to_item_subtotal' ), 20, 3 );

		// Validate cart currency before checkout
		add_action( 'woocommerce_checkout_process', array( $this, 'validate_cart_currency' ) );

		// Add currency notice if mismatch
		add_action( 'woocommerce_before_cart', array( $this, 'maybe_show_currency_notice' ) );
	}

	/**
	 * Display active currency on cart page
	 */
	public function display_cart_currency() {
		if ( ! WC()->cart || WC()->cart->is_empty() ) {
			return;
		}

		$currency = WC_MC_Helpers::get_active_currency();
		$context  = WC_MC_Currency_Context::instance();

		?>
		<div class="wc-mc-cart-currency-notice">
			<div class="wc-mc-notice-title">
				<?php esc_html_e( 'Order currency:', 'wc-multi-currency' ); ?>
				<span class="wc-mc-currency-value">
					<?php echo esc_html( $currency . ' / ' . $context->get_currency_name( $currency ) ); ?>
				</span>
			</div>
			<p class="wc-mc-notice-description">
				<?php esc_html_e( 'All items in your cart are priced in this currency.', 'wc-multi-currency' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Display currency info in cart totals
	 */
	public function display_cart_currency_info() {
		$currency = WC_MC_Helpers::get_active_currency();
		$context  = WC_MC_Currency_Context::instance();

		?>
		<tr class="wc-mc-currency-info-row">
			<th><?php esc_html_e( 'Currency', 'wc-multi-currency' ); ?></th>
			<td class="wc-mc-currency-value">
				<strong><?php echo esc_html( $currency . ' - ' . $context->get_currency_name( $currency ) ); ?></strong>
			</td>
		</tr>
		<?php
	}

	/**
	 * Validate cart currency before checkout
	 */
	public function validate_cart_currency() {
		if ( ! WC()->cart || WC()->cart->is_empty() ) {
			return;
		}

		$active_currency = WC_MC_Helpers::get_active_currency();
		$mismatch_items  = array();

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$item_currency = isset( $cart_item['wc_mc_currency'] ) ? $cart_item['wc_mc_currency'] : '';

			if ( $item_currency !== $active_currency ) {
				$product = $cart_item['data'];
				$mismatch_items[] = $product->get_name();
			}
		}

		if ( ! empty( $mismatch_items ) ) {
			wc_add_notice(
				sprintf(
					/* translators: %s: List of product names */
					__( 'Some items in your cart have a different currency. Please review your cart. Items: %s', 'wc-multi-currency' ),
					implode( ', ', $mismatch_items )
				),
				'error'
			);
		}
	}

	/**
	 * Show currency notice if needed
	 */
	public function maybe_show_currency_notice() {
		if ( ! WC()->cart || WC()->cart->is_empty() ) {
			return;
		}

		$active_currency = WC_MC_Helpers::get_active_currency();
		$has_mismatch    = false;

		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$item_currency = isset( $cart_item['wc_mc_currency'] ) ? $cart_item['wc_mc_currency'] : '';

			if ( $item_currency !== $active_currency ) {
				$has_mismatch = true;
				break;
			}
		}

		if ( $has_mismatch ) {
			wc_print_notice(
				__( 'Your cart contains items with different currencies. Please review your cart or switch currency.', 'wc-multi-currency' ),
				'notice'
			);
		}
	}

	/**
	 * Append currency label to cart item price
	 *
	 * @param string $price Price HTML
	 * @param array  $cart_item Cart item
	 * @param string $cart_item_key Cart item key
	 * @return string
	 */
	public function append_currency_to_item_price( $price, $cart_item, $cart_item_key ) {
		$currency = WC_MC_Helpers::get_active_currency();
		if ( ! $currency ) {
			return $price;
		}

		// Check if currency label already exists
		if ( strpos( $price, 'wc-mc-currency-label' ) !== false ) {
			return $price;
		}

		// Append currency label (currency code in parentheses)
		return $price . ' <span class="wc-mc-currency-label">(' . esc_html( $currency ) . ')</span>';
	}

	/**
	 * Append currency label to cart item subtotal
	 *
	 * @param string $subtotal Subtotal HTML
	 * @param array  $cart_item Cart item
	 * @param string $cart_item_key Cart item key
	 * @return string
	 */
	public function append_currency_to_item_subtotal( $subtotal, $cart_item, $cart_item_key ) {
		$currency = WC_MC_Helpers::get_active_currency();
		if ( ! $currency ) {
			return $subtotal;
		}

		// Check if currency label already exists
		if ( strpos( $subtotal, 'wc-mc-currency-label' ) !== false ) {
			return $subtotal;
		}

		// Append currency label (currency code in parentheses)
		return $subtotal . ' <span class="wc-mc-currency-label">(' . esc_html( $currency ) . ')</span>';
	}
}

