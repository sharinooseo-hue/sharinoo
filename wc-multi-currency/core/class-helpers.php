<?php
/**
 * Helper Functions
 *
 * Utility functions for the plugin
 *
 * @package WC_Multi_Currency
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helper Functions Class
 */
class WC_MC_Helpers {

	/**
	 * Get currency context instance
	 *
	 * @return WC_MC_Currency_Context
	 */
	public static function get_currency_context() {
		return WC_MC_Currency_Context::instance();
	}

	/**
	 * Get active currency
	 *
	 * @return string
	 */
	public static function get_active_currency() {
		return self::get_currency_context()->get_active_currency();
	}

	/**
	 * Get price meta key for currency
	 *
	 * @param string $type Price type (regular|sale)
	 * @param string $currency Currency code
	 * @return string Meta key
	 */
	public static function get_price_meta_key( $type, $currency ) {
		$currency = strtolower( $currency );
		return "_{$type}_price_{$currency}";
	}

	/**
	 * Get product price for currency
	 *
	 * @param WC_Product|int $product Product object or ID
	 * @param string         $currency Currency code
	 * @param string         $type Price type (regular|sale)
	 * @return float|string Price or empty string
	 */
	public static function get_product_price_for_currency( $product, $currency, $type = 'regular' ) {
		if ( ! is_a( $product, 'WC_Product' ) ) {
			$product = wc_get_product( $product );
		}

		if ( ! $product ) {
			return '';
		}

		$meta_key = self::get_price_meta_key( $type, $currency );
		$price    = $product->get_meta( $meta_key );

		return $price !== '' ? (float) $price : '';
	}

	/**
	 * Get active price for product
	 *
	 * @param WC_Product|int $product Product object or ID
	 * @return float|string Active price or empty string
	 */
	public static function get_active_price( $product ) {
		if ( ! is_a( $product, 'WC_Product' ) ) {
			$product = wc_get_product( $product );
		}

		if ( ! $product ) {
			return '';
		}

		$currency = self::get_active_currency();
		$sale     = self::get_product_price_for_currency( $product, $currency, 'sale' );
		$regular  = self::get_product_price_for_currency( $product, $currency, 'regular' );

		// If sale price exists and is valid, use it
		if ( $sale !== '' && $sale < $regular ) {
			return $sale;
		}

		return $regular !== '' ? $regular : '';
	}

	/**
	 * Format price with currency
	 *
	 * @param float  $price Price
	 * @param string $currency Currency code
	 * @return string Formatted price
	 */
	public static function format_price( $price, $currency = null ) {
		if ( null === $currency ) {
			$currency = self::get_active_currency();
		}

		$context = self::get_currency_context();
		$symbol  = $context->get_currency_symbol( $currency );

		return $symbol . number_format( (float) $price, 2, '.', ',' );
	}

	/**
	 * Check if product has prices for currency
	 *
	 * @param WC_Product|int $product Product object or ID
	 * @param string         $currency Currency code
	 * @return bool
	 */
	public static function product_has_currency_prices( $product, $currency ) {
		if ( ! is_a( $product, 'WC_Product' ) ) {
			$product = wc_get_product( $product );
		}

		if ( ! $product ) {
			return false;
		}

		$regular = self::get_product_price_for_currency( $product, $currency, 'regular' );
		return $regular !== '';
	}

	/**
	 * Validate price value
	 *
	 * @param mixed $price Price value
	 * @return bool
	 */
	public static function is_valid_price( $price ) {
		if ( $price === '' || $price === null ) {
			return true; // Empty is valid (optional field)
		}

		return is_numeric( $price ) && (float) $price >= 0;
	}

	/**
	 * Sanitize price value
	 *
	 * @param mixed $price Price value
	 * @return string|float Sanitized price
	 */
	public static function sanitize_price( $price ) {
		if ( $price === '' || $price === null ) {
			return '';
		}

		return (float) $price;
	}
}



