<?php
/**
 * Product Fields Admin UI
 *
 * Adds multi-currency price fields to product edit screen
 *
 * @package WC_Multi_Currency
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Product Fields Class
 */
class WC_MC_Product_Fields {

	/**
	 * Single instance of the class
	 *
	 * @var WC_MC_Product_Fields
	 */
	private static $instance = null;

	/**
	 * Get single instance
	 *
	 * @return WC_MC_Product_Fields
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
		// Debug: Verify admin class is loaded
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'WC_MC_Product_Fields: Admin class loaded' );
		}

		// Enqueue admin styles
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_styles' ) );

		// Simple product fields - MUST use woocommerce_product_options_pricing
		add_action( 'woocommerce_product_options_pricing', array( $this, 'add_simple_product_fields' ), 20 );

		// Variation fields - MUST use woocommerce_product_after_variable_attributes
		add_action( 'woocommerce_product_after_variable_attributes', array( $this, 'add_variation_fields' ), 20, 3 );

		// Save simple product data - MUST use woocommerce_admin_process_product_object
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_simple_product_fields' ), 20 );

		// Save variation data - MUST use woocommerce_save_product_variation
		add_action( 'woocommerce_save_product_variation', array( $this, 'save_variation_fields' ), 20, 2 );

		// Add validation
		add_action( 'admin_footer', array( $this, 'output_validation_script' ) );
	}

	/**
	 * Enqueue admin styles
	 */
	public function enqueue_admin_styles() {
		$screen = get_current_screen();
		if ( ! $screen || 'product' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_style(
			'wc-mc-admin',
			WC_MC_PLUGIN_URL . 'admin/assets/css/admin.css',
			array(),
			WC_MC_VERSION
		);
	}

	/**
	 * Add fields to simple product edit screen
	 */
	public function add_simple_product_fields() {
		global $post;

		// Debug
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'WC_MC_Product_Fields: render_simple_fields called' );
		}

		$product = wc_get_product( $post->ID );

		if ( ! $product || $product->is_type( 'variable' ) ) {
			return;
		}

		// Get current values
		$regular_usd = $product->get_meta( '_regular_price_usd' );
		$sale_usd    = $product->get_meta( '_sale_price_usd' );
		$regular_cad = $product->get_meta( '_regular_price_cad' );
		$sale_cad    = $product->get_meta( '_sale_price_cad' );

		?>
		<div class="options_group wc-mc-pricing-fields">
			<?php
			// USD Section
			?>
			<div class="wc-mc-currency-section">
				<h4 class="wc-mc-section-title"><?php esc_html_e( 'USD Pricing', 'wc-multi-currency' ); ?></h4>
				<?php
				woocommerce_wp_text_input(
					array(
						'id'                => '_regular_price_usd',
						'label'             => __( 'Regular Price', 'wc-multi-currency' ) . ' <span class="wc-mc-currency-badge">USD</span>',
						'value'             => $regular_usd,
						'type'              => 'number',
						'custom_attributes' => array(
							'step' => '0.01',
							'min'  => '0',
							'placeholder' => '0.00',
						),
						'data_type'         => 'price',
						'wrapper_class'     => 'form-row form-row-first',
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'                => '_sale_price_usd',
						'label'             => __( 'Sale Price', 'wc-multi-currency' ) . ' <span class="wc-mc-currency-badge">USD</span>',
						'value'             => $sale_usd,
						'type'              => 'number',
						'custom_attributes' => array(
							'step' => '0.01',
							'min'  => '0',
							'placeholder' => '0.00',
						),
						'data_type'         => 'price',
						'wrapper_class'     => 'form-row form-row-last',
					)
				);
				?>
			</div>

			<?php
			// CAD Section
			?>
			<div class="wc-mc-currency-section">
				<h4 class="wc-mc-section-title"><?php esc_html_e( 'CAD Pricing', 'wc-multi-currency' ); ?></h4>
				<?php
				woocommerce_wp_text_input(
					array(
						'id'                => '_regular_price_cad',
						'label'             => __( 'Regular Price', 'wc-multi-currency' ) . ' <span class="wc-mc-currency-badge">CAD</span>',
						'value'             => $regular_cad,
						'type'              => 'number',
						'custom_attributes' => array(
							'step' => '0.01',
							'min'  => '0',
							'placeholder' => '0.00',
						),
						'data_type'         => 'price',
						'wrapper_class'     => 'form-row form-row-first',
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'                => '_sale_price_cad',
						'label'             => __( 'Sale Price', 'wc-multi-currency' ) . ' <span class="wc-mc-currency-badge">CAD</span>',
						'value'             => $sale_cad,
						'type'              => 'number',
						'custom_attributes' => array(
							'step' => '0.01',
							'min'  => '0',
							'placeholder' => '0.00',
						),
						'data_type'         => 'price',
						'wrapper_class'     => 'form-row form-row-last',
					)
				);
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Add fields to variation edit screen
	 *
	 * @param int     $loop Variation loop index
	 * @param array   $variation_data Variation data
	 * @param WP_Post $variation Variation post object
	 */
	public function add_variation_fields( $loop, $variation_data, $variation ) {
		// Debug
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'WC_MC_Product_Fields: render_variation_fields called for loop ' . $loop );
		}

		$variation_id = $variation->ID;

		// Get current values
		$regular_usd = get_post_meta( $variation_id, '_regular_price_usd', true );
		$sale_usd    = get_post_meta( $variation_id, '_sale_price_usd', true );
		$regular_cad = get_post_meta( $variation_id, '_regular_price_cad', true );
		$sale_cad    = get_post_meta( $variation_id, '_sale_price_cad', true );

		?>
		<div class="wc-mc-variation-pricing-fields">
			<?php
			// USD Section
			?>
			<div class="wc-mc-currency-section">
				<h4 class="wc-mc-section-title"><?php esc_html_e( 'USD Pricing', 'wc-multi-currency' ); ?></h4>
				<?php
				woocommerce_wp_text_input(
					array(
						'id'                => '_regular_price_usd_' . $loop,
						'name'              => '_regular_price_usd[' . $loop . ']',
						'value'             => $regular_usd,
						'label'             => __( 'Regular Price', 'wc-multi-currency' ) . ' <span class="wc-mc-currency-badge">USD</span>',
						'type'              => 'number',
						'custom_attributes' => array(
							'step' => '0.01',
							'min'  => '0',
							'placeholder' => '0.00',
						),
						'wrapper_class'     => 'form-row form-row-first',
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'                => '_sale_price_usd_' . $loop,
						'name'              => '_sale_price_usd[' . $loop . ']',
						'value'             => $sale_usd,
						'label'             => __( 'Sale Price', 'wc-multi-currency' ) . ' <span class="wc-mc-currency-badge">USD</span>',
						'type'              => 'number',
						'custom_attributes' => array(
							'step' => '0.01',
							'min'  => '0',
							'placeholder' => '0.00',
						),
						'wrapper_class'     => 'form-row form-row-last',
					)
				);
				?>
			</div>

			<?php
			// CAD Section
			?>
			<div class="wc-mc-currency-section">
				<h4 class="wc-mc-section-title"><?php esc_html_e( 'CAD Pricing', 'wc-multi-currency' ); ?></h4>
				<?php
				woocommerce_wp_text_input(
					array(
						'id'                => '_regular_price_cad_' . $loop,
						'name'              => '_regular_price_cad[' . $loop . ']',
						'value'             => $regular_cad,
						'label'             => __( 'Regular Price', 'wc-multi-currency' ) . ' <span class="wc-mc-currency-badge">CAD</span>',
						'type'              => 'number',
						'custom_attributes' => array(
							'step' => '0.01',
							'min'  => '0',
						),
						'wrapper_class'     => 'form-row form-row-first',
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'                => '_sale_price_cad_' . $loop,
						'name'              => '_sale_price_cad[' . $loop . ']',
						'value'             => $sale_cad,
						'label'             => __( 'Sale Price (CAD)', 'wc-multi-currency' ),
						'type'              => 'number',
						'custom_attributes' => array(
							'step' => '0.01',
							'min'  => '0',
						),
						'wrapper_class'     => 'form-row form-row-last',
					)
				);
				?>
			</div>
			?>
		</div>
		<?php
	}

	/**
	 * Save simple product fields
	 *
	 * @param WC_Product $product Product object
	 */
	public function save_simple_product_fields( $product ) {
		// Only for simple products
		if ( ! $product || $product->is_type( 'variable' ) ) {
			return;
		}

		// Save all 4 fields
		$fields = array( '_regular_price_usd', '_sale_price_usd', '_regular_price_cad', '_sale_price_cad' );

		foreach ( $fields as $key ) {
			$val = isset( $_POST[ $key ] ) ? wc_clean( wp_unslash( $_POST[ $key ] ) ) : '';
			$val = ( $val === '' ) ? '' : (string) wc_format_decimal( $val );
			$product->update_meta_data( $key, $val );
		}

		// Validate sale < regular for USD
		$regular_usd = $product->get_meta( '_regular_price_usd' );
		$sale_usd    = $product->get_meta( '_sale_price_usd' );
		if ( $sale_usd !== '' && $regular_usd !== '' && (float) $sale_usd >= (float) $regular_usd ) {
			$product->update_meta_data( '_sale_price_usd', '' );
		}

		// Validate sale < regular for CAD
		$regular_cad = $product->get_meta( '_regular_price_cad' );
		$sale_cad    = $product->get_meta( '_sale_price_cad' );
		if ( $sale_cad !== '' && $regular_cad !== '' && (float) $sale_cad >= (float) $regular_cad ) {
			$product->update_meta_data( '_sale_price_cad', '' );
		}
	}

	/**
	 * Save variation fields
	 *
	 * @param int $variation_id Variation ID
	 * @param int $loop Loop index
	 */
	public function save_variation_fields( $variation_id, $loop ) {
		// Save all 4 fields using array format [loop]
		$fields = array( '_regular_price_usd', '_sale_price_usd', '_regular_price_cad', '_sale_price_cad' );

		foreach ( $fields as $key ) {
			$val = isset( $_POST[ $key ][ $loop ] ) ? wc_clean( wp_unslash( $_POST[ $key ][ $loop ] ) ) : '';
			$val = ( $val === '' ) ? '' : (string) wc_format_decimal( $val );
			update_post_meta( $variation_id, $key, $val );
		}

		// Validate sale < regular for USD
		$regular_usd = get_post_meta( $variation_id, '_regular_price_usd', true );
		$sale_usd    = get_post_meta( $variation_id, '_sale_price_usd', true );
		if ( $sale_usd !== '' && $regular_usd !== '' && (float) $sale_usd >= (float) $regular_usd ) {
			update_post_meta( $variation_id, '_sale_price_usd', '' );
		}

		// Validate sale < regular for CAD
		$regular_cad = get_post_meta( $variation_id, '_regular_price_cad', true );
		$sale_cad    = get_post_meta( $variation_id, '_sale_price_cad', true );
		if ( $sale_cad !== '' && $regular_cad !== '' && (float) $sale_cad >= (float) $regular_cad ) {
			update_post_meta( $variation_id, '_sale_price_cad', '' );
		}
	}

	/**
	 * Output validation script
	 */
	public function output_validation_script() {
		$screen = get_current_screen();
		if ( ! $screen || 'product' !== $screen->post_type ) {
			return;
		}
		?>
		<script type="text/javascript">
		jQuery(document).ready(function($) {
			// Validate price fields on blur
			$('.wc-mc-pricing-fields input[type="number"], .wc-mc-variation-pricing-fields input[type="number"]').on('blur', function() {
				var $field = $(this);
				var value = $field.val();
				var $currencyGroup = $field.closest('.wc-mc-currency-group');
				var currency = $currencyGroup.data('currency');
				var isSale = $field.attr('id').indexOf('sale') !== -1 || $field.attr('name').indexOf('sale') !== -1;

				// Validate numeric
				if (value !== '' && (isNaN(value) || parseFloat(value) < 0)) {
					alert('<?php echo esc_js( __( 'Please enter a valid price (numeric, >= 0).', 'wc-multi-currency' ) ); ?>');
					$field.focus();
					return;
				}

				// Validate sale < regular
				if (isSale && value !== '') {
					var fieldName = $field.attr('name');
					var regularName = fieldName.replace('sale', 'regular');
					var $regularField = $('input[name="' + regularName + '"]');
					var regularValue = $regularField.val();

					if (regularValue !== '' && parseFloat(value) >= parseFloat(regularValue)) {
						alert('<?php echo esc_js( __( 'Sale price must be less than regular price.', 'wc-multi-currency' ) ); ?>');
						$field.focus();
						$field.addClass('wc-mc-field-error');
						return;
					} else {
						$field.removeClass('wc-mc-field-error').addClass('wc-mc-field-success');
					}
				}
			});

			// Real-time validation for sale price
			$('.wc-mc-pricing-fields input[type="number"][name*="sale"], .wc-mc-variation-pricing-fields input[type="number"][name*="sale"]').on('input', function() {
				var $field = $(this);
				var value = $field.val();
				var fieldName = $field.attr('name');
				var regularName = fieldName.replace('sale', 'regular');
				var $regularField = $('input[name="' + regularName + '"]');
				var regularValue = $regularField.val();

				$field.removeClass('wc-mc-field-error wc-mc-field-success');
				
				if (value !== '' && regularValue !== '' && parseFloat(value) >= parseFloat(regularValue)) {
					$field.addClass('wc-mc-field-error');
				} else if (value !== '' && regularValue !== '' && parseFloat(value) < parseFloat(regularValue)) {
					$field.addClass('wc-mc-field-success');
				}
			});
		});
		</script>
		<?php
	}
}

