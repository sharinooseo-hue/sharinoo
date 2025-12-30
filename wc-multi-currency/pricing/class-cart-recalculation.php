<?php
/**
 * Cart Recalculation
 *
 * Handles cart recalculation when currency changes
 *
 * @package WC_Multi_Currency
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cart Recalculation Class
 */
class WC_MC_Cart_Recalculation {

	/**
	 * Single instance of the class
	 *
	 * @var WC_MC_Cart_Recalculation
	 */
	private static $instance = null;

	/**
	 * Get single instance
	 *
	 * @return WC_MC_Cart_Recalculation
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
		// Recalculate cart when currency changes
		add_action( 'woocommerce_cart_loaded_from_session', array( $this, 'maybe_recalculate_cart' ), 20 );

		// Store currency in cart item data
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_cart_item_currency' ), 10, 3 );

		// Validate cart item currency matches active currency
		add_filter( 'woocommerce_get_cart_item_from_session', array( $this, 'validate_cart_item_currency' ), 10, 3 );
	}

	/**
	 * Maybe recalculate cart when currency changes
	 */
	public function maybe_recalculate_cart() {
		if ( ! WC()->cart || WC()->cart->is_empty() ) {
			return;
		}

		$active_currency = WC_MC_Helpers::get_active_currency();

		// Check if any cart item has different currency
		$needs_recalculation = false;
		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$item_currency = isset( $cart_item['wc_mc_currency'] ) ? $cart_item['wc_mc_currency'] : '';

			if ( $item_currency !== $active_currency ) {
				$needs_recalculation = true;
				break;
			}
		}

		if ( $needs_recalculation ) {
			// Update currency for all items
			foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
				WC()->cart->cart_contents[ $cart_item_key ]['wc_mc_currency'] = $active_currency;
			}

			// Recalculate totals
			WC()->cart->calculate_totals();
		}
	}

	/**
	 * Add currency to cart item data
	 *
	 * @param array $cart_item_data Cart item data
	 * @param int   $product_id Product ID
	 * @param int   $variation_id Variation ID
	 * @return array
	 */
	public function add_cart_item_currency( $cart_item_data, $product_id, $variation_id ) {
		$currency = WC_MC_Helpers::get_active_currency();
		$cart_item_data['wc_mc_currency'] = $currency;
		return $cart_item_data;
	}

	/**
	 * Validate cart item currency matches active currency
	 *
	 * @param array $cart_item Cart item
	 * @param array $values Cart item values
	 * @param string $cart_item_key Cart item key
	 * @return array
	 */
	public function validate_cart_item_currency( $cart_item, $values, $cart_item_key ) {
		$active_currency = WC_MC_Helpers::get_active_currency();
		$item_currency   = isset( $values['wc_mc_currency'] ) ? $values['wc_mc_currency'] : '';

		// If currency doesn't match, update it
		if ( $item_currency !== $active_currency ) {
			$cart_item['wc_mc_currency'] = $active_currency;
		}

		return $cart_item;
	}
}



