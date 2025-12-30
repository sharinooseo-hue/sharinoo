<?php
/**
 * Currency Context Management
 *
 * Handles active currency detection, session management, and currency switching
 *
 * @package WC_Multi_Currency
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Currency Context Class
 */
class WC_MC_Currency_Context {

	/**
	 * Single instance of the class
	 *
	 * @var WC_MC_Currency_Context
	 */
	private static $instance = null;

	/**
	 * Supported currencies
	 *
	 * @var array
	 */
	private $supported_currencies = array( 'USD', 'CAD' );

	/**
	 * Default currency
	 *
	 * @var string
	 */
	private $default_currency = 'USD';

	/**
	 * Get single instance
	 *
	 * @return WC_MC_Currency_Context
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
		// Handle currency switching via AJAX
		add_action( 'wp_ajax_wc_mc_switch_currency', array( $this, 'ajax_switch_currency' ) );
		add_action( 'wp_ajax_nopriv_wc_mc_switch_currency', array( $this, 'ajax_switch_currency' ) );

		// Initialize session currency on cart/checkout
		add_action( 'woocommerce_init', array( $this, 'init_session_currency' ) );
	}

	/**
	 * Get supported currencies
	 *
	 * @return array
	 */
	public function get_supported_currencies() {
		return apply_filters( 'wc_mc_supported_currencies', $this->supported_currencies );
	}

	/**
	 * Get default currency
	 *
	 * @return string
	 */
	public function get_default_currency() {
		return apply_filters( 'wc_mc_default_currency', $this->default_currency );
	}

	/**
	 * Get active currency from session
	 *
	 * @return string Currency code (USD or CAD)
	 */
	public function get_active_currency() {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return $this->get_default_currency();
		}

		$currency = WC()->session->get( 'wc_mc_active_currency' );

		// Validate currency
		if ( ! $currency || ! in_array( $currency, $this->get_supported_currencies(), true ) ) {
			$currency = $this->get_default_currency();
			$this->set_active_currency( $currency );
		}

		return $currency;
	}

	/**
	 * Set active currency in session
	 *
	 * @param string $currency Currency code
	 * @return bool Success
	 */
	public function set_active_currency( $currency ) {
		if ( ! in_array( $currency, $this->get_supported_currencies(), true ) ) {
			return false;
		}

		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set( 'wc_mc_active_currency', $currency );
			return true;
		}

		return false;
	}

	/**
	 * Initialize session currency
	 */
	public function init_session_currency() {
		if ( ! WC()->session ) {
			return;
		}

		// If currency not set, use default
		if ( ! WC()->session->get( 'wc_mc_active_currency' ) ) {
			$this->set_active_currency( $this->get_default_currency() );
		}
	}

	/**
	 * AJAX handler for currency switching
	 */
	public function ajax_switch_currency() {
		check_ajax_referer( 'wc-mc-switch-currency', 'nonce' );

		$currency = isset( $_POST['currency'] ) ? sanitize_text_field( wp_unslash( $_POST['currency'] ) ) : '';

		if ( ! in_array( $currency, $this->get_supported_currencies(), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid currency.', 'wc-multi-currency' ) ) );
		}

		$old_currency = $this->get_active_currency();

		// Check if cart needs to be cleared
		$cart_has_items = WC()->cart && ! WC()->cart->is_empty();
		$should_clear_cart = apply_filters( 'wc_mc_clear_cart_on_currency_switch', true, $old_currency, $currency );

		if ( $cart_has_items && $should_clear_cart && $old_currency !== $currency ) {
			WC()->cart->empty_cart();
		}

		// Set new currency
		$this->set_active_currency( $currency );

		// Recalculate cart if it has items
		if ( $cart_has_items && ! $should_clear_cart ) {
			WC()->cart->calculate_totals();
		}

		wp_send_json_success(
			array(
				'currency'      => $currency,
				'cart_cleared'  => $cart_has_items && $should_clear_cart && $old_currency !== $currency,
				'message'       => __( 'Currency switched successfully.', 'wc-multi-currency' ),
			)
		);
	}

	/**
	 * Check if currency is valid
	 *
	 * @param string $currency Currency code
	 * @return bool
	 */
	public function is_valid_currency( $currency ) {
		return in_array( $currency, $this->get_supported_currencies(), true );
	}

	/**
	 * Get currency symbol
	 *
	 * @param string $currency Currency code
	 * @return string
	 */
	public function get_currency_symbol( $currency ) {
		$symbols = array(
			'USD' => '$',
			'CAD' => 'C$',
		);

		return isset( $symbols[ $currency ] ) ? $symbols[ $currency ] : $currency;
	}

	/**
	 * Get currency name
	 *
	 * @param string $currency Currency code
	 * @return string
	 */
	public function get_currency_name( $currency ) {
		$names = array(
			'USD' => __( 'US Dollar', 'wc-multi-currency' ),
			'CAD' => __( 'Canadian Dollar', 'wc-multi-currency' ),
		);

		return isset( $names[ $currency ] ) ? $names[ $currency ] : $currency;
	}
}



