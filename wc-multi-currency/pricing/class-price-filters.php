<?php
/**
 * Price Filters
 *
 * Overrides WooCommerce pricing to use multi-currency prices
 *
 * @package WC_Multi_Currency
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Price Filters Class
 */
class WC_MC_Price_Filters {

	/**
	 * Single instance of the class
	 *
	 * @var WC_MC_Price_Filters
	 */
	private static $instance = null;

	/**
	 * Get single instance
	 *
	 * @return WC_MC_Price_Filters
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
		// Override product prices
		add_filter( 'woocommerce_product_get_price', array( $this, 'get_price' ), 10, 2 );
		add_filter( 'woocommerce_product_get_regular_price', array( $this, 'get_regular_price' ), 10, 2 );
		add_filter( 'woocommerce_product_get_sale_price', array( $this, 'get_sale_price' ), 10, 2 );

		// Variation prices
		add_filter( 'woocommerce_product_variation_get_price', array( $this, 'get_price' ), 10, 2 );
		add_filter( 'woocommerce_product_variation_get_regular_price', array( $this, 'get_regular_price' ), 10, 2 );
		add_filter( 'woocommerce_product_variation_get_sale_price', array( $this, 'get_sale_price' ), 10, 2 );

		// Price HTML display
		add_filter( 'woocommerce_get_price_html', array( $this, 'get_price_html' ), 10, 2 );

		// Cart item prices
		add_filter( 'woocommerce_cart_item_price', array( $this, 'cart_item_price' ), 10, 3 );
		add_filter( 'woocommerce_cart_item_subtotal', array( $this, 'cart_item_subtotal' ), 10, 3 );

		// Order item prices (for display)
		add_filter( 'woocommerce_order_item_get_formatted_meta_data', array( $this, 'order_item_meta' ), 10, 2 );
	}

	/**
	 * Get active price for product
	 *
	 * @param mixed      $price Price value
	 * @param WC_Product $product Product object
	 * @return float|string
	 */
	public function get_price( $price, $product ) {
		// Only override if product has currency prices
		$currency = WC_MC_Helpers::get_active_currency();
		if ( ! WC_MC_Helpers::product_has_currency_prices( $product, $currency ) ) {
			return $price;
		}

		$active_price = WC_MC_Helpers::get_active_price( $product );
		return $active_price !== '' ? $active_price : $price;
	}

	/**
	 * Get regular price for product
	 *
	 * @param mixed      $price Price value
	 * @param WC_Product $product Product object
	 * @return float|string
	 */
	public function get_regular_price( $price, $product ) {
		$currency = WC_MC_Helpers::get_active_currency();
		if ( ! WC_MC_Helpers::product_has_currency_prices( $product, $currency ) ) {
			return $price;
		}

		$regular = WC_MC_Helpers::get_product_price_for_currency( $product, $currency, 'regular' );
		return $regular !== '' ? $regular : $price;
	}

	/**
	 * Get sale price for product
	 *
	 * @param mixed      $price Price value
	 * @param WC_Product $product Product object
	 * @return float|string
	 */
	public function get_sale_price( $price, $product ) {
		$currency = WC_MC_Helpers::get_active_currency();
		if ( ! WC_MC_Helpers::product_has_currency_prices( $product, $currency ) ) {
			return $price;
		}

		$sale = WC_MC_Helpers::get_product_price_for_currency( $product, $currency, 'sale' );
		$regular = WC_MC_Helpers::get_product_price_for_currency( $product, $currency, 'regular' );

		// Only return sale if it's valid (less than regular)
		if ( $sale !== '' && $regular !== '' && (float) $sale < (float) $regular ) {
			return $sale;
		}

		return '';
	}

	/**
	 * Get price HTML
	 *
	 * @param string     $price_html Price HTML
	 * @param WC_Product $product Product object
	 * @return string
	 */
	public function get_price_html( $price_html, $product ) {
		$currency = WC_MC_Helpers::get_active_currency();

		// Only override if product has currency prices
		if ( ! WC_MC_Helpers::product_has_currency_prices( $product, $currency ) ) {
			return $price_html;
		}

		$regular = WC_MC_Helpers::get_product_price_for_currency( $product, $currency, 'regular' );
		$sale    = WC_MC_Helpers::get_product_price_for_currency( $product, $currency, 'sale' );

		if ( $regular === '' ) {
			return $price_html;
		}

		$context = WC_MC_Currency_Context::instance();
		$symbol  = $context->get_currency_symbol( $currency );

		// Get currency symbol
		$context = WC_MC_Currency_Context::instance();
		$symbol  = $context->get_currency_symbol( $currency );
		
		// Format prices manually to have control over HTML structure
		$regular_formatted = $symbol . number_format( (float) $regular, 2, '.', ',' );
		$sale_formatted    = '';
		$has_sale = $sale !== '' && (float) $sale < (float) $regular;
		
		if ( $has_sale ) {
			$sale_formatted = $symbol . number_format( (float) $sale, 2, '.', ',' );
		}

		// Build HTML with currency code (like "$90.00 USD")
		if ( $has_sale ) {
			$price_html = '<span class="wc-mc-price-main"><del aria-hidden="true">' . esc_html( $regular_formatted ) . '</del> <ins>' . esc_html( $sale_formatted ) . '</ins></span> <span class="wc-mc-price-currency">' . esc_html( $currency ) . '</span>';
		} else {
			$price_html = '<span class="wc-mc-price-main">' . esc_html( $regular_formatted ) . '</span> <span class="wc-mc-price-currency">' . esc_html( $currency ) . '</span>';
		}

		return $price_html;
	}

	/**
	 * Format cart item price
	 *
	 * @param string $price Price HTML
	 * @param array  $cart_item Cart item
	 * @param string $cart_item_key Cart item key
	 * @return string
	 */
	public function cart_item_price( $price, $cart_item, $cart_item_key ) {
		$product = $cart_item['data'];
		$currency = WC_MC_Helpers::get_active_currency();

		if ( ! WC_MC_Helpers::product_has_currency_prices( $product, $currency ) ) {
			return $price;
		}

		$item_price = $product->get_price();
		return wc_price( $item_price, array( 'currency' => $currency ) );
	}

	/**
	 * Format cart item subtotal
	 *
	 * @param string $subtotal Subtotal HTML
	 * @param array  $cart_item Cart item
	 * @param string $cart_item_key Cart item key
	 * @return string
	 */
	public function cart_item_subtotal( $subtotal, $cart_item, $cart_item_key ) {
		$product = $cart_item['data'];
		$currency = WC_MC_Helpers::get_active_currency();

		if ( ! WC_MC_Helpers::product_has_currency_prices( $product, $currency ) ) {
			return $subtotal;
		}

		$item_price = $product->get_price();
		$quantity   = $cart_item['quantity'];
		$total      = $item_price * $quantity;

		return wc_price( $total, array( 'currency' => $currency ) );
	}

	/**
	 * Add currency meta to order items
	 *
	 * @param array      $formatted_meta Formatted meta data
	 * @param WC_Order_Item $order_item Order item
	 * @return array
	 */
	public function order_item_meta( $formatted_meta, $order_item ) {
		// Currency is stored in order meta, not item meta
		return $formatted_meta;
	}
}

