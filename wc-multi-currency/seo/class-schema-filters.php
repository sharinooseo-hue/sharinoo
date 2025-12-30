<?php
/**
 * SEO Schema Filters
 *
 * Ensures correct schema markup for multi-currency products
 *
 * @package WC_Multi_Currency
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Schema Filters Class
 */
class WC_MC_Schema_Filters {

	/**
	 * Single instance of the class
	 *
	 * @var WC_MC_Schema_Filters
	 */
	private static $instance = null;

	/**
	 * Get single instance
	 *
	 * @return WC_MC_Schema_Filters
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
		// Filter WooCommerce structured data
		add_filter( 'woocommerce_structured_data_product', array( $this, 'filter_product_schema' ), 10, 2 );

		// Ensure canonical URLs don't include currency parameters
		add_filter( 'wpseo_canonical', array( $this, 'filter_canonical_url' ) );
		add_filter( 'rank_math/frontend/canonical', array( $this, 'filter_canonical_url' ) );

		// Prevent currency from being indexed
		add_action( 'wp_head', array( $this, 'prevent_currency_indexing' ), 1 );
	}

	/**
	 * Filter product schema to use active currency
	 *
	 * @param array      $markup Schema markup
	 * @param WC_Product $product Product object
	 * @return array
	 */
	public function filter_product_schema( $markup, $product ) {
		$currency = WC_MC_Helpers::get_active_currency();

		// Only modify if product has currency prices
		if ( ! WC_MC_Helpers::product_has_currency_prices( $product, $currency ) ) {
			return $markup;
		}

		// Get prices for active currency
		$regular = WC_MC_Helpers::get_product_price_for_currency( $product, $currency, 'regular' );
		$sale    = WC_MC_Helpers::get_product_price_for_currency( $product, $currency, 'sale' );

		// Determine active price
		$price = $regular;
		if ( $sale !== '' && (float) $sale < (float) $regular ) {
			$price = $sale;
		}

		if ( $price === '' ) {
			return $markup;
		}

		// Update offer with active currency price
		if ( isset( $markup['offers'] ) && is_array( $markup['offers'] ) ) {
			// Ensure only one offer (active currency)
			$markup['offers'] = array(
				array(
					'@type'         => 'Offer',
					'price'         => (string) $price,
					'priceCurrency' => $currency,
					'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
					'url'           => get_permalink( $product->get_id() ),
				),
			);
		} else {
			// Add offer if not present
			$markup['offers'] = array(
				array(
					'@type'         => 'Offer',
					'price'         => (string) $price,
					'priceCurrency' => $currency,
					'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
					'url'           => get_permalink( $product->get_id() ),
				),
			);
		}

		return $markup;
	}

	/**
	 * Filter canonical URL to remove currency parameters
	 *
	 * @param string $canonical Canonical URL
	 * @return string
	 */
	public function filter_canonical_url( $canonical ) {
		if ( ! $canonical ) {
			return $canonical;
		}

		// Remove any currency-related query parameters
		$parsed = wp_parse_url( $canonical );
		if ( isset( $parsed['query'] ) ) {
			parse_str( $parsed['query'], $query_params );

			// Remove currency parameters
			unset( $query_params['currency'] );
			unset( $query_params['wc_mc_currency'] );

			// Rebuild URL
			$parsed['query'] = ! empty( $query_params ) ? http_build_query( $query_params ) : '';
			$canonical      = $this->build_url( $parsed );
		}

		return $canonical;
	}

	/**
	 * Build URL from parsed components
	 *
	 * @param array $parsed Parsed URL components
	 * @return string
	 */
	private function build_url( $parsed ) {
		$scheme   = isset( $parsed['scheme'] ) ? $parsed['scheme'] . '://' : '';
		$host     = isset( $parsed['host'] ) ? $parsed['host'] : '';
		$port     = isset( $parsed['port'] ) ? ':' . $parsed['port'] : '';
		$user     = isset( $parsed['user'] ) ? $parsed['user'] : '';
		$pass     = isset( $parsed['pass'] ) ? ':' . $parsed['pass'] : '';
		$pass     = ( $user || $pass ) ? "$pass@" : '';
		$path     = isset( $parsed['path'] ) ? $parsed['path'] : '';
		$query    = isset( $parsed['query'] ) && $parsed['query'] ? '?' . $parsed['query'] : '';
		$fragment = isset( $parsed['fragment'] ) ? '#' . $parsed['fragment'] : '';

		return "$scheme$user$pass$host$port$path$query$fragment";
	}

	/**
	 * Prevent currency parameters from being indexed
	 */
	public function prevent_currency_indexing() {
		// Only add noindex if URL contains currency parameters
		// Base product URLs should be indexed normally
		if ( isset( $_GET['currency'] ) || isset( $_GET['wc_mc_currency'] ) ) {
			// If currency is in URL, prevent indexing to avoid duplicate content
			echo '<meta name="robots" content="noindex, nofollow" />' . "\n";
		}
	}
}

