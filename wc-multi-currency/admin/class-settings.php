<?php
/**
 * Plugin Settings
 *
 * @package WC_Multi_Currency
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings class
 */
class WC_MC_Settings {

	/**
	 * Single instance
	 *
	 * @var WC_MC_Settings
	 */
	private static $instance = null;

	/**
	 * Option name
	 *
	 * @var string
	 */
	private $option_name = 'wc_mc_settings';

	/**
	 * Get instance
	 *
	 * @return WC_MC_Settings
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
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
	}

	/**
	 * Add settings page
	 */
	public function add_settings_page() {
		add_submenu_page(
			'woocommerce',
			__( 'Multi-Currency Settings', 'wc-multi-currency' ),
			__( 'Multi-Currency', 'wc-multi-currency' ),
			'manage_woocommerce',
			'wc-multi-currency',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register settings
	 */
	public function register_settings() {
		register_setting(
			'wc_mc_settings_group',
			$this->option_name,
			array( $this, 'sanitize_settings' )
		);

		add_settings_section(
			'wc_mc_display_section',
			__( 'Display Settings', 'wc-multi-currency' ),
			array( $this, 'render_section_description' ),
			'wc-multi-currency'
		);

		add_settings_field(
			'auto_display_selector',
			__( 'Auto Display Currency Selector', 'wc-multi-currency' ),
			array( $this, 'render_auto_display_field' ),
			'wc-multi-currency',
			'wc_mc_display_section'
		);

		add_settings_field(
			'shortcode_info',
			__( 'Shortcode', 'wc-multi-currency' ),
			array( $this, 'render_shortcode_info' ),
			'wc-multi-currency',
			'wc_mc_display_section'
		);
	}

	/**
	 * Sanitize settings
	 *
	 * @param array $input Input data.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		if ( isset( $input['auto_display_selector'] ) ) {
			$sanitized['auto_display_selector'] = 'yes' === $input['auto_display_selector'] ? 'yes' : 'no';
		} else {
			$sanitized['auto_display_selector'] = 'yes'; // Default
		}

		return $sanitized;
	}

	/**
	 * Render section description
	 */
	public function render_section_description() {
		echo '<p>' . esc_html__( 'Configure how the currency selector is displayed on your site.', 'wc-multi-currency' ) . '</p>';
	}

	/**
	 * Render auto display field
	 */
	public function render_auto_display_field() {
		$settings = $this->get_settings();
		$value    = isset( $settings['auto_display_selector'] ) ? $settings['auto_display_selector'] : 'yes';
		?>
		<label>
			<input 
				type="checkbox" 
				name="<?php echo esc_attr( $this->option_name ); ?>[auto_display_selector]" 
				value="yes" 
				<?php checked( $value, 'yes' ); ?>
			>
			<?php esc_html_e( 'Automatically display currency selector on product pages', 'wc-multi-currency' ); ?>
		</label>
		<p class="description">
			<?php esc_html_e( 'If disabled, you can use the shortcode [wc_mc_currency_selector] to display the selector manually.', 'wc-multi-currency' ); ?>
		</p>
		<?php
	}

	/**
	 * Render shortcode info
	 */
	public function render_shortcode_info() {
		?>
		<div class="wc-mc-shortcode-info">
			<p>
				<strong><?php esc_html_e( 'Shortcode:', 'wc-multi-currency' ); ?></strong>
				<code>[wc_mc_currency_selector]</code>
			</p>
			<p class="description">
				<?php esc_html_e( 'Use this shortcode to display the currency selector anywhere on your site. You can add it to product pages, widgets, or any page/post content.', 'wc-multi-currency' ); ?>
			</p>
			<p>
				<strong><?php esc_html_e( 'Example:', 'wc-multi-currency' ); ?></strong>
				<code>[wc_mc_currency_selector]</code>
			</p>
		</div>
		<?php
	}

	/**
	 * Render settings page
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		// Show save message
		if ( isset( $_GET['settings-updated'] ) ) {
			add_settings_error(
				'wc_mc_messages',
				'wc_mc_message',
				__( 'Settings saved successfully!', 'wc-multi-currency' ),
				'success'
			);
		}

		settings_errors( 'wc_mc_messages' );
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			
			<div class="wc-mc-settings-container">
				<form action="options.php" method="post">
					<?php
					settings_fields( 'wc_mc_settings_group' );
					do_settings_sections( 'wc-multi-currency' );
					submit_button( __( 'Save Settings', 'wc-multi-currency' ) );
					?>
				</form>
			</div>

			<div class="wc-mc-settings-info">
				<h2><?php esc_html_e( 'Plugin Information', 'wc-multi-currency' ); ?></h2>
				<p>
					<strong><?php esc_html_e( 'Author:', 'wc-multi-currency' ); ?></strong> 
					milad . jamshidi
				</p>
				<p>
					<strong><?php esc_html_e( 'Website:', 'wc-multi-currency' ); ?></strong> 
					<a href="https://sharinoo.ir" target="_blank">sharinoo.ir</a>
				</p>
				<p>
					<strong><?php esc_html_e( 'Version:', 'wc-multi-currency' ); ?></strong> 
					<?php echo esc_html( WC_MC_VERSION ); ?>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Enqueue admin scripts
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_scripts( $hook ) {
		if ( 'woocommerce_page_wc-multi-currency' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'wc-mc-admin-settings',
			WC_MC_PLUGIN_URL . 'admin/assets/css/settings.css',
			array(),
			WC_MC_VERSION
		);
	}

	/**
	 * Get settings
	 *
	 * @return array
	 */
	public function get_settings() {
		$defaults = array(
			'auto_display_selector' => 'yes',
		);

		$settings = get_option( $this->option_name, $defaults );
		return wp_parse_args( $settings, $defaults );
	}

	/**
	 * Check if auto display is enabled
	 *
	 * @return bool
	 */
	public function is_auto_display_enabled() {
		$settings = $this->get_settings();
		return 'yes' === $settings['auto_display_selector'];
	}
}


