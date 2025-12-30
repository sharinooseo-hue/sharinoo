<?php
/**
 * Currency Selector Frontend UI
 *
 * Displays currency selector on product pages
 *
 * @package WC_Multi_Currency
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Currency Selector Class
 */
class WC_MC_Currency_Selector {

	/**
	 * Single instance of the class
	 *
	 * @var WC_MC_Currency_Selector
	 */
	private static $instance = null;

	/**
	 * Get single instance
	 *
	 * @return WC_MC_Currency_Selector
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
		// Add currency selector to product page (before price) - only if auto display is enabled
		if ( $this->is_auto_display_enabled() ) {
			add_action( 'woocommerce_single_product_summary', array( $this, 'display_currency_selector' ), 9 );
		}

		// Register shortcode
		add_shortcode( 'wc_mc_currency_selector', array( $this, 'shortcode_currency_selector' ) );

		// Hide price and variations until currency is selected (BLOCKING)
		add_filter( 'woocommerce_get_price_html', array( $this, 'conditionally_hide_price' ), 5, 2 );
		add_action( 'woocommerce_before_single_product_summary', array( $this, 'hide_product_content_until_currency' ), 5 );

		// Filter variations based on selected currency
		add_filter( 'woocommerce_variation_is_active', array( $this, 'filter_variations_by_currency' ), 10, 2 );

		// CRITICAL: Handle WooCommerce variation data for currency
		add_filter( 'woocommerce_available_variation', array( $this, 'filter_available_variation' ), 10, 3 );
		add_filter( 'woocommerce_get_variation_prices_hash', array( $this, 'add_currency_to_prices_hash' ), 10, 3 );

		// Enqueue scripts and styles
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );

		// AJAX handler for currency switch and variation reset
		add_action( 'wp_ajax_wc_mc_switch_currency', array( $this, 'ajax_switch_currency' ) );
		add_action( 'wp_ajax_nopriv_wc_mc_switch_currency', array( $this, 'ajax_switch_currency' ) );

		// AJAX handler for cart check
		add_action( 'wp_ajax_wc_mc_check_cart', array( $this, 'ajax_check_cart' ) );
		add_action( 'wp_ajax_nopriv_wc_mc_check_cart', array( $this, 'ajax_check_cart' ) );

		// AJAX handler for getting product price
		add_action( 'wp_ajax_wc_mc_get_product_price', array( $this, 'ajax_get_product_price' ) );
		add_action( 'wp_ajax_nopriv_wc_mc_get_product_price', array( $this, 'ajax_get_product_price' ) );

		// Validate currency selection before add to cart
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_currency_selection' ), 10, 3 );
	}

	/**
	 * Check if auto display is enabled
	 *
	 * @return bool
	 */
	private function is_auto_display_enabled() {
		if ( ! class_exists( 'WC_MC_Settings' ) ) {
			return true; // Default: enabled
		}
		return WC_MC_Settings::instance()->is_auto_display_enabled();
	}

	/**
	 * Shortcode handler for currency selector
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function shortcode_currency_selector( $atts = array() ) {
		// Start output buffering
		ob_start();
		$this->display_currency_selector();
		return ob_get_clean();
	}

	/**
	 * Display currency selector on product page
	 */
	public function display_currency_selector() {
		global $product;

		if ( ! $product ) {
			return;
		}

		// Always show currency selector for all products
		// This ensures users can always select currency
		$currencies = WC_MC_Currency_Context::instance()->get_supported_currencies();
		$is_variable = $product->is_type( 'variable' );

		$active_currency = WC_MC_Helpers::get_active_currency();
		$context         = WC_MC_Currency_Context::instance();

		// Get available currencies with prices
		$available_currencies = array();
		
		// For variable products, get price range from variations (optimized)
		if ( $is_variable ) {
			$variations = $product->get_children(); // Cache variations array
			foreach ( $currencies as $currency ) {
				$min_price = null;
				$max_price = null;
				
				foreach ( $variations as $variation_id ) {
					$variation = wc_get_product( $variation_id );
					if ( ! $variation || ! WC_MC_Helpers::product_has_currency_prices( $variation, $currency ) ) {
						continue;
					}
					
					$regular = WC_MC_Helpers::get_product_price_for_currency( $variation, $currency, 'regular' );
					if ( empty( $regular ) ) {
						continue;
					}
					
					$sale = WC_MC_Helpers::get_product_price_for_currency( $variation, $currency, 'sale' );
					$regular_float = (float) $regular;
					$sale_float = ! empty( $sale ) ? (float) $sale : $regular_float;
					$price_float = ( $sale_float < $regular_float ) ? $sale_float : $regular_float;
					
					if ( $min_price === null || $price_float < $min_price ) {
						$min_price = $price_float;
					}
					if ( $max_price === null || $price_float > $max_price ) {
						$max_price = $price_float;
					}
				}
				
				$display_price = '';
				if ( $min_price !== null ) {
					$display_price = ( $min_price === $max_price ) ? (string) $min_price : $min_price . ' - ' . $max_price;
				}
				
				$available_currencies[ $currency ] = array(
					'name'         => $currency_info[ $currency ]['name'],
					'symbol'       => $currency_info[ $currency ]['symbol'],
					'regular'      => $min_price !== null ? (string) $min_price : '',
					'sale'         => '',
					'display_price' => $display_price,
				);
			}
		} else {
			// For simple products - Always show all currencies (optimized)
			foreach ( $currencies as $currency ) {
				$regular_price = WC_MC_Helpers::get_product_price_for_currency( $product, $currency, 'regular' );
				$sale_price    = WC_MC_Helpers::get_product_price_for_currency( $product, $currency, 'sale' );
				$display_price = '';
				
				// Calculate display price if regular price exists (optimized)
				if ( ! empty( $regular_price ) ) {
					$regular_float = (float) $regular_price;
					$sale_float = ! empty( $sale_price ) ? (float) $sale_price : $regular_float;
					$display_price = ( $sale_float < $regular_float ) ? $sale_price : $regular_price;
				}
				
				$available_currencies[ $currency ] = array(
					'name'         => $currency_info[ $currency ]['name'],
					'symbol'       => $currency_info[ $currency ]['symbol'],
					'regular'      => $regular_price,
					'sale'         => $sale_price,
					'display_price' => $display_price,
				);
			}
		}
		
		// CRITICAL: Ensure we always have at least the supported currencies
		// Even if no prices are set, show currency options
		if ( empty( $available_currencies ) ) {
			foreach ( $currencies as $currency ) {
				$available_currencies[ $currency ] = array(
					'name'         => $context->get_currency_name( $currency ),
					'symbol'       => $context->get_currency_symbol( $currency ),
					'regular'      => '',
					'sale'         => '',
					'display_price' => '',
				);
			}
		}

		// Get active currency price for top display (optimized)
		$active_price_display = '';
		if ( $active_currency && ! empty( $available_currencies[ $active_currency ]['display_price'] ) ) {
			$active_data = $available_currencies[ $active_currency ];
			$active_price_display = $active_data['symbol'] . number_format( (float) $active_data['display_price'], 2 );
		}
		?>
		<div class="wc-mc-currency-selector-wrapper">
			<!-- Active Price Display at Top -->
			<?php if ( $active_currency && $active_price_display ) : ?>
				<div class="wc-mc-active-price" role="status" aria-live="polite">
					<span class="wc-mc-active-price-value"><?php echo esc_html( $active_price_display ); ?></span>
					<span class="wc-mc-active-price-currency"><?php echo esc_html( $active_currency ); ?></span>
				</div>
			<?php endif; ?>
			
			<!-- Currency Selection Label -->
			<div class="wc-mc-currency-label">
				<span class="wc-mc-label-text"><?php esc_html_e( 'Select Currency Type', 'wc-multi-currency' ); ?></span>
				<span class="wc-mc-label-hint"><?php esc_html_e( 'Choose your preferred currency to view available options', 'wc-multi-currency' ); ?></span>
			</div>
			
			<!-- Currency Cards Container -->
			<div class="wc-mc-currency-container" role="radiogroup" aria-label="<?php esc_attr_e( 'Currency selection', 'wc-multi-currency' ); ?>" style="display: flex !important; flex-direction: row !important; flex-wrap: nowrap !important; gap: 12px !important; width: 100% !important;">
				<?php foreach ( $available_currencies as $currency_code => $currency_data ) : ?>
					<?php
					$has_price = ! empty( $currency_data['display_price'] );
					$price_display = $has_price 
						? $currency_data['symbol'] . number_format( (float) $currency_data['display_price'], 2 )
						: __( 'Set price in admin', 'wc-multi-currency' );
					$is_active = $active_currency === $currency_code;
					$box_classes = array( 'wc-mc-currency-box' );
					if ( $is_active ) {
						$box_classes[] = 'wc-mc-currency-active';
					}
					if ( ! $has_price ) {
						$box_classes[] = 'wc-mc-no-price';
					}
					?>
					<div 
						class="<?php echo esc_attr( implode( ' ', $box_classes ) ); ?>" 
						data-currency="<?php echo esc_attr( $currency_code ); ?>"
						data-price="<?php echo esc_attr( $price_display ); ?>"
						data-symbol="<?php echo esc_attr( $currency_data['symbol'] ); ?>"
						data-has-price="<?php echo $has_price ? '1' : '0'; ?>"
						role="button"
						aria-checked="<?php echo $is_active ? 'true' : 'false'; ?>"
						aria-label="<?php printf( esc_attr__( 'Select %s currency, price: %s', 'wc-multi-currency' ), esc_attr( $currency_code ), esc_attr( $price_display ) ); ?>"
						tabindex="<?php echo $is_active ? '0' : '-1'; ?>"
					>
						<div class="wc-mc-box-content">
							<?php if ( $is_active ) : ?>
								<span class="wc-mc-check-icon" aria-hidden="true">✓</span>
							<?php endif; ?>
							<div class="wc-mc-box-currency-code"><?php echo esc_html( $currency_code ); ?></div>
							<div class="wc-mc-box-price"><?php echo esc_html( $price_display ); ?></div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<!-- Hidden select for form submission -->
			<select id="wc-mc-currency-select" name="wc_mc_currency" required class="wc-mc-hidden-select">
				<option value=""><?php esc_html_e( '-- Select Currency --', 'wc-multi-currency' ); ?></option>
				<?php foreach ( $available_currencies as $currency_code => $currency_data ) : ?>
					<option value="<?php echo esc_attr( $currency_code ); ?>" <?php selected( $active_currency, $currency_code ); ?>>
						<?php echo esc_html( $currency_code ); ?>
					</option>
				<?php endforeach; ?>
			</select>

			<div class="wc-mc-currency-message" role="alert" aria-live="polite">
				<span class="wc-mc-message-text"></span>
			</div>
		</div>

		<script type="text/javascript">
			var wcMcProductData = {
				productId: <?php echo absint( $product->get_id() ); ?>,
				isVariable: <?php echo $is_variable ? 'true' : 'false'; ?>,
				activeCurrency: <?php echo wp_json_encode( $active_currency ); ?>,
				availableCurrencies: <?php echo wp_json_encode( array_keys( $available_currencies ) ); ?>,
				currencyPrices: <?php echo wp_json_encode( $available_currencies ); ?>
			};
		</script>
		<?php
	}

	/**
	 * Enqueue scripts and styles
	 */
	public function enqueue_scripts() {
		// Only on product pages
		if ( ! is_product() ) {
			return;
		}

		$suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

		// Enqueue styles
		wp_enqueue_style(
			'wc-mc-frontend',
			WC_MC_PLUGIN_URL . 'frontend/assets/css/frontend.css',
			array(),
			WC_MC_VERSION
		);

		// Enqueue scripts
		wp_enqueue_script(
			'wc-mc-frontend',
			WC_MC_PLUGIN_URL . 'frontend/assets/js/frontend.js',
			array( 'jquery' ),
			WC_MC_VERSION,
			true
		);

		// Localize script
		wp_localize_script(
			'wc-mc-frontend',
			'wcMcData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'wc-mc-switch-currency' ),
				'i18n'    => array(
					'currencySelected'      => __( 'Currency selected:', 'wc-multi-currency' ),
					'currencyChangeWarning' => __( 'You can only purchase with one currency type. To change currency, please empty your cart first.', 'wc-multi-currency' ),
					'error'                 => __( 'An error occurred. Please try again.', 'wc-multi-currency' ),
				),
			)
		);
	}

	/**
	 * AJAX handler for currency switch
	 */
	public function ajax_switch_currency() {
		check_ajax_referer( 'wc-mc-switch-currency', 'nonce' );

		$currency = isset( $_POST['currency'] ) ? sanitize_text_field( wp_unslash( $_POST['currency'] ) ) : '';

		if ( ! $currency || ! in_array( $currency, WC_MC_Currency_Context::instance()->get_supported_currencies(), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid currency.', 'wc-multi-currency' ) ) );
		}

		$old_currency = WC_MC_Helpers::get_active_currency();

		// Check if cart needs to be cleared
		$cart_has_items = WC()->cart && ! WC()->cart->is_empty();
		$should_clear_cart = apply_filters( 'wc_mc_clear_cart_on_currency_switch', true, $old_currency, $currency );

		if ( $cart_has_items && $should_clear_cart && $old_currency !== $currency ) {
			WC()->cart->empty_cart();
		}

		// Set new currency in session
		WC_MC_Currency_Context::instance()->set_active_currency( $currency );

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
	 * AJAX handler to check cart status
	 */
	public function ajax_check_cart() {
		check_ajax_referer( 'wc-mc-switch-currency', 'nonce' );

		$has_items = WC()->cart && ! WC()->cart->is_empty();

		wp_send_json_success(
			array(
				'has_items' => $has_items,
			)
		);
	}

	/**
	 * AJAX handler to get product price HTML
	 */
	public function ajax_get_product_price() {
		check_ajax_referer( 'wc-mc-switch-currency', 'nonce' );

		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$currency   = isset( $_POST['currency'] ) ? sanitize_text_field( wp_unslash( $_POST['currency'] ) ) : '';

		if ( ! $product_id || ! $currency ) {
			wp_send_json_error( array( 'message' => __( 'Invalid parameters.', 'wc-multi-currency' ) ) );
		}

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			wp_send_json_error( array( 'message' => __( 'Product not found.', 'wc-multi-currency' ) ) );
		}

		// Temporarily set currency
		$old_currency = WC_MC_Helpers::get_active_currency();
		WC_MC_Currency_Context::instance()->set_active_currency( $currency );

		// Get price HTML
		$price_html = $product->get_price_html();

		// Restore currency
		WC_MC_Currency_Context::instance()->set_active_currency( $old_currency );

		wp_send_json_success(
			array(
				'price_html' => $price_html,
			)
		);
	}

	/**
	 * Validate currency selection before add to cart
	 *
	 * @param bool $passed Validation result
	 * @param int  $product_id Product ID
	 * @param int  $quantity Quantity
	 * @return bool
	 */
	public function validate_currency_selection( $passed, $product_id, $quantity ) {
		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			return $passed;
		}

		// Check if product has multi-currency prices
		$currencies = WC_MC_Currency_Context::instance()->get_supported_currencies();
		$has_prices = false;

		foreach ( $currencies as $currency ) {
			if ( WC_MC_Helpers::product_has_currency_prices( $product, $currency ) ) {
				$has_prices = true;
				break;
			}
		}

		if ( ! $has_prices ) {
			return $passed; // Product doesn't use multi-currency
		}

		// Check if currency is selected
		$active_currency = WC_MC_Helpers::get_active_currency();

		if ( ! $active_currency || ! in_array( $active_currency, $currencies, true ) ) {
			wc_add_notice(
				__( 'Please select a currency before adding this product to cart.', 'wc-multi-currency' ),
				'error'
			);
			return false;
		}

		// Check if product has price for selected currency
		if ( ! WC_MC_Helpers::product_has_currency_prices( $product, $active_currency ) ) {
			wc_add_notice(
				sprintf(
					/* translators: %s: Currency code */
					__( 'This product is not available in %s. Please select a different currency.', 'wc-multi-currency' ),
					$active_currency
				),
				'error'
			);
			return false;
		}

		return $passed;
	}

	/**
	 * Conditionally hide price until currency is selected
	 *
	 * @param string     $price_html Price HTML
	 * @param WC_Product $product Product object
	 * @return string
	 */
	public function conditionally_hide_price( $price_html, $product ) {
		if ( ! is_product() ) {
			return $price_html;
		}

		$is_variable = $product->is_type( 'variable' );
		
		// For simple products, always require currency selection
		// For variable products, check if variations have prices
		if ( ! $is_variable ) {
			$has_multi_currency = true;
		} else {
			$currencies = WC_MC_Currency_Context::instance()->get_supported_currencies();
			$has_multi_currency = false;
			foreach ( $currencies as $currency ) {
				if ( WC_MC_Helpers::product_has_currency_prices( $product, $currency ) ) {
					$has_multi_currency = true;
					break;
				}
			}
		}

		if ( ! $has_multi_currency ) {
			return $price_html;
		}

		$active_currency = WC_MC_Helpers::get_active_currency();
		if ( ! $active_currency ) {
			return '<span class="wc-mc-price-placeholder wc-mc-hidden"></span>';
		}

		return $price_html;
	}

	/**
	 * Hide product content until currency is selected (BLOCKING)
	 */
	public function hide_product_content_until_currency() {
		global $product;

		if ( ! $product ) {
			return;
		}

		// Always apply blocking for variable products or products that might use multi-currency
		// This ensures currency selection is required
		$is_variable = $product->is_type( 'variable' );
		
		// For variable products, always check (variations might have prices)
		// For simple products, ALWAYS show currency selector (even if no prices set)
		// This allows users to select currency for simple products
		$currencies = WC_MC_Currency_Context::instance()->get_supported_currencies();
		$has_multi_currency = true; // Always true - show currency selector for all products
		
		// Note: We always show currency selector for simple products
		// even if prices are not set, so users can select their preferred currency

		$active_currency = WC_MC_Helpers::get_active_currency();

		// BLOCKING: Hide everything until currency is selected
		if ( ! $active_currency ) {
			?>
			<style id="wc-mc-blocking-styles">
				/* Hide price */
				.woocommerce div.product p.price,
				.woocommerce div.product span.price {
					display: none !important;
				}
				
				/* Hide variations form */
				form.variations_form {
					display: none !important;
					pointer-events: none !important;
				}
				
				/* Hide variation price display */
				.woocommerce-variation,
				.woocommerce-variation-price,
				.woocommerce-variation-description {
					display: none !important;
				}
				
				/* Disable Add to Cart */
				button.single_add_to_cart_button,
				button[name="add-to-cart"] {
					display: none !important;
					pointer-events: none !important;
					opacity: 0 !important;
				}
				
				/* Hide quantity selector */
				.quantity {
					display: none !important;
				}
			</style>
			<?php
		}
	}

	/**
	 * Filter variations based on selected currency
	 *
	 * @param bool       $is_active Whether variation is active
	 * @param WC_Product $variation Variation product
	 * @return bool
	 */
	public function filter_variations_by_currency( $is_active, $variation ) {
		$active_currency = WC_MC_Helpers::get_active_currency();

		if ( ! $active_currency ) {
			return false; // Hide all variations if no currency selected
		}

		// Check if variation has price for selected currency
		if ( ! WC_MC_Helpers::product_has_currency_prices( $variation, $active_currency ) ) {
			return false;
		}

		return $is_active;
	}

	/**
	 * Filter available variation data (CRITICAL for WooCommerce JS)
	 *
	 * @param array      $variation_data Variation data
	 * @param WC_Product $product Variable product
	 * @param WC_Product $variation Variation product
	 * @return array
	 */
	public function filter_available_variation( $variation_data, $product, $variation ) {
		$active_currency = WC_MC_Helpers::get_active_currency();

		// If no currency selected, return empty/invalid variation
		if ( ! $active_currency ) {
			$variation_data['is_purchasable'] = false;
			$variation_data['price_html']     = '';
			$variation_data['availability_html'] = '<p class="stock out-of-stock">' . esc_html__( 'Please select a currency first', 'wc-multi-currency' ) . '</p>';
			return $variation_data;
		}

		// Check if variation has price for selected currency
		if ( ! WC_MC_Helpers::product_has_currency_prices( $variation, $active_currency ) ) {
			// Variation not available for this currency - mark as unavailable
			$variation_data['is_purchasable'] = false;
			$variation_data['price_html']     = '';
			$variation_data['availability_html'] = '<p class="stock out-of-stock">' . esc_html__( 'Not available in selected currency', 'wc-multi-currency' ) . '</p>';
			// Keep variation_id for WooCommerce JS
			if ( ! isset( $variation_data['variation_id'] ) ) {
				$variation_data['variation_id'] = $variation->get_id();
			}
			return $variation_data;
		}

		// CRITICAL: Ensure price_html is populated with correct currency price (optimized)
		$regular = WC_MC_Helpers::get_product_price_for_currency( $variation, $active_currency, 'regular' );
		$sale    = WC_MC_Helpers::get_product_price_for_currency( $variation, $active_currency, 'sale' );

		if ( empty( $regular ) ) {
			$variation_data['is_purchasable'] = false;
			$variation_data['price_html']     = '';
			if ( ! isset( $variation_data['variation_id'] ) ) {
				$variation_data['variation_id'] = $variation->get_id();
			}
			return $variation_data;
		}

		// Build price HTML with correct currency (optimized)
		$context = WC_MC_Currency_Context::instance();
		$symbol  = $context->get_currency_symbol( $active_currency );
		$regular_float = (float) $regular;
		$sale_float = ! empty( $sale ) ? (float) $sale : 0;
		$has_sale = ! empty( $sale ) && $sale_float < $regular_float;
		
		$regular_formatted = $symbol . number_format( $regular_float, 2, '.', ',' );
		$display_price = $has_sale ? $sale_float : $regular_float;

		// Build price HTML
		if ( $has_sale ) {
			$sale_formatted = $symbol . number_format( $sale_float, 2, '.', ',' );
			$variation_data['price_html'] = '<span class="wc-mc-price-main"><del aria-hidden="true">' . esc_html( $regular_formatted ) . '</del> <ins>' . esc_html( $sale_formatted ) . '</ins></span> <span class="wc-mc-price-currency">' . esc_html( $active_currency ) . '</span>';
		} else {
			$variation_data['price_html'] = '<span class="wc-mc-price-main">' . esc_html( $regular_formatted ) . '</span> <span class="wc-mc-price-currency">' . esc_html( $active_currency ) . '</span>';
		}

		// Update price for JS calculations
		$variation_data['display_price'] = $display_price;
		$variation_data['price'] = $display_price;
		$variation_data['is_purchasable'] = true;

		return $variation_data;
	}

	/**
	 * Add currency to variation prices hash (prevent caching across currencies)
	 *
	 * @param string     $hash Prices hash
	 * @param WC_Product $product Product
	 * @param bool       $for_display For display
	 * @return string
	 */
	public function add_currency_to_prices_hash( $hash, $product, $for_display ) {
		$active_currency = WC_MC_Helpers::get_active_currency();
		if ( $active_currency ) {
			$hash[] = 'wc_mc_' . $active_currency;
		}
		return $hash;
	}
}
