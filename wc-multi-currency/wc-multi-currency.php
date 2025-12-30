<?php
/**
 * Plugin Name: Sharinoo - WooCommerce Multi-Currency
 * Plugin URI: https://sharinoo.ir
 * Description: Production-ready multi-currency support for WooCommerce with independent prices per currency (USD & CAD)
 * Version: 1.0.0
 * Author: milad . jamshidi
 * Author URI: https://sharinoo.ir
 * Text Domain: wc-multi-currency
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 *
 * @package WC_Multi_Currency
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants
define( 'WC_MC_VERSION', '1.0.0' );
define( 'WC_MC_PLUGIN_FILE', __FILE__ );
define( 'WC_MC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WC_MC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Main plugin class
 */
class WC_Multi_Currency {

	/**
	 * Single instance of the class
	 *
	 * @var WC_Multi_Currency
	 */
	private static $instance = null;

	/**
	 * Get single instance
	 *
	 * @return WC_Multi_Currency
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
	 * Initialize plugin
	 */
	private function init() {
		// Check if WooCommerce is active
		add_action( 'plugins_loaded', array( $this, 'check_woocommerce' ), 10 );
	}

	/**
	 * Check if WooCommerce is active
	 */
	public function check_woocommerce() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
			return;
		}

		// Load plugin modules
		$this->load_modules();
	}

	/**
	 * Show notice if WooCommerce is missing
	 */
	public function woocommerce_missing_notice() {
		?>
		<div class="error">
			<p><?php esc_html_e( 'WooCommerce Multi-Currency requires WooCommerce to be installed and active.', 'wc-multi-currency' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Load plugin modules
	 */
	private function load_modules() {
		// Core (always loaded)
		require_once WC_MC_PLUGIN_DIR . 'core/class-currency-context.php';
		require_once WC_MC_PLUGIN_DIR . 'core/class-helpers.php';

		// Admin (only in admin)
		if ( is_admin() ) {
			require_once WC_MC_PLUGIN_DIR . 'admin/class-product-fields.php';
			require_once WC_MC_PLUGIN_DIR . 'admin/class-settings.php';
			WC_MC_Product_Fields::instance();
			WC_MC_Settings::instance();
		}

		// Pricing
		require_once WC_MC_PLUGIN_DIR . 'pricing/class-price-filters.php';
		require_once WC_MC_PLUGIN_DIR . 'pricing/class-cart-recalculation.php';

		// Frontend
		require_once WC_MC_PLUGIN_DIR . 'frontend/class-currency-selector.php';
		require_once WC_MC_PLUGIN_DIR . 'frontend/class-price-rendering.php';

		// Cart
		require_once WC_MC_PLUGIN_DIR . 'cart/class-cart-enforcement.php';

		// Checkout
		require_once WC_MC_PLUGIN_DIR . 'checkout/class-checkout-display.php';

		// SEO
		require_once WC_MC_PLUGIN_DIR . 'seo/class-schema-filters.php';

		// Initialize modules
		WC_MC_Currency_Context::instance();
		WC_MC_Price_Filters::instance();
		WC_MC_Cart_Recalculation::instance();
		WC_MC_Currency_Selector::instance();
		WC_MC_Price_Rendering::instance();
		WC_MC_Cart_Enforcement::instance();
		WC_MC_Checkout_Display::instance();
		WC_MC_Schema_Filters::instance();
	}
}

/**
 * Main plugin instance
 *
 * @return WC_Multi_Currency
 */
function wc_multi_currency() {
	return WC_Multi_Currency::instance();
}

// Initialize plugin
wc_multi_currency();

