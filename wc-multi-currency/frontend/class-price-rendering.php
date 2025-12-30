<?php
/**
 * Price Rendering
 *
 * Handles price display on frontend
 *
 * @package WC_Multi_Currency
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Price Rendering Class
 */
class WC_MC_Price_Rendering {

	/**
	 * Single instance of the class
	 *
	 * @var WC_MC_Price_Rendering
	 */
	private static $instance = null;

	/**
	 * Get single instance
	 *
	 * @return WC_MC_Price_Rendering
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
		// Ensure prices are displayed with correct currency
		add_filter( 'woocommerce_currency', array( $this, 'filter_currency' ), 10, 1 );
		add_filter( 'woocommerce_currency_symbol', array( $this, 'filter_currency_symbol' ), 10, 2 );
		add_filter( 'woocommerce_price_format', array( $this, 'filter_price_format' ), 10, 2 );
	}

	/**
	 * Filter WooCommerce currency
	 *
	 * @param string $currency Currency code
	 * @return string
	 */
	public function filter_currency( $currency ) {
		// Only override on frontend
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $currency;
		}

		$active_currency = WC_MC_Helpers::get_active_currency();
		return $active_currency;
	}

	/**
	 * Filter currency symbol
	 *
	 * @param string $currency_symbol Currency symbol
	 * @param string $currency Currency code
	 * @return string
	 */
	public function filter_currency_symbol( $currency_symbol, $currency ) {
		$active_currency = WC_MC_Helpers::get_active_currency();
		$context         = WC_MC_Currency_Context::instance();

		// Only override if we're in a multi-currency context
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $currency_symbol;
		}

		// Use active currency symbol
		return $context->get_currency_symbol( $active_currency );
	}

	/**
	 * Filter price format
	 *
	 * @param string $format Price format
	 * @param string $currency Currency code
	 * @return string
	 */
	public function filter_price_format( $format, $currency ) {
		$active_currency = WC_MC_Helpers::get_active_currency();

		// Ensure format uses active currency
		$context = WC_MC_Currency_Context::instance();
		$symbol  = $context->get_currency_symbol( $active_currency );

		// Both USD and CAD use left position
		return '%1$s%2$s';
	}
}

