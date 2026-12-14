<?php
/**
 * Plugin Name:       SosWoo Smart Order Splitting & Partial Fulfillment
 * Plugin URI:        https://soswoo.com/
 * Description:       Manually split WooCommerce orders and partial line-item quantities into linked child orders with full HPOS compatibility.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * WC requires at least: 9.0
 * WC tested up to:   9.4
 * Author:            Suresh Dindorkar
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       soswoo-smart-order-splitting-partial-fulfillment
 */

defined( 'ABSPATH' ) || exit;

define( 'SOSWOO_SOS_VERSION', '1.0.0' );
define( 'SOSWOO_SOS_FILE', __FILE__ );
define( 'SOSWOO_SOS_PATH', plugin_dir_path( __FILE__ ) );
define( 'SOSWOO_SOS_URL', plugin_dir_url( __FILE__ ) );
define( 'SOSWOO_SOS_MIN_PHP', '7.4' );
define( 'SOSWOO_SOS_MIN_WP', '6.0' );
define( 'SOSWOO_SOS_MIN_WC', '9.0' );

/**
 * Check minimum PHP, WordPress, and WooCommerce requirements.
 *
 * @return bool
 */
function soswoo_sos_has_requirements() {
	global $wp_version;

	if ( version_compare( PHP_VERSION, SOSWOO_SOS_MIN_PHP, '<' ) ) {
		return false;
	}

	if ( ! isset( $wp_version ) || version_compare( $wp_version, SOSWOO_SOS_MIN_WP, '<' ) ) {
		return false;
	}

	if ( ! class_exists( 'WooCommerce' ) || ! defined( 'WC_VERSION' ) ) {
		return false;
	}

	if ( version_compare( WC_VERSION, SOSWOO_SOS_MIN_WC, '<' ) ) {
		return false;
	}

	return true;
}

/**
 * Render an admin notice when environment requirements are not met.
 *
 * @return void
 */
function soswoo_sos_requirements_notice() {
	// Show this activation/requirements notice on the Plugins screen only.
	// Avoid displaying plugin-specific notices throughout the admin dashboard.
	if ( ! function_exists( 'get_current_screen' ) ) {
		return;
	}

	$current_screen = get_current_screen();
	if ( ! $current_screen || 'plugins' !== $current_screen->id ) {
		return;
	}

	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	echo '<div class="notice notice-error"><p>';
	echo esc_html__(
		'SosWoo Smart Order Splitting & Partial Fulfillment requires PHP 7.4+, WordPress 6.0+, and WooCommerce 9.0+ to be active.',
		'soswoo-smart-order-splitting-partial-fulfillment'
	);
	echo '</p></div>';
}

/**
 * Declare compatibility with WooCommerce HPOS and Cart/Checkout Blocks.
 *
 * @return void
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( ! class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			return;
		}

		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'custom_order_tables',
			SOSWOO_SOS_FILE,
			true
		);

		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'cart_checkout_blocks',
			SOSWOO_SOS_FILE,
			true
		);
	}
);

/**
 * Autoload plugin classes under SosWoo\SmartOrderSplitting.
 *
 * @param string $class_name Fully qualified class name.
 * @return void
 */
spl_autoload_register(
	function ( $class_name ) {
		$prefix = 'SosWoo\\SmartOrderSplitting\\';

		if ( strncmp( $prefix, $class_name, strlen( $prefix ) ) !== 0 ) {
			return;
		}

		$relative_class = substr( $class_name, strlen( $prefix ) );
		$parts          = explode( '\\', $relative_class );
		$class_file     = 'class-' . strtolower( str_replace( '_', '-', array_pop( $parts ) ) ) . '.php';
		$sub_path       = '';

		if ( ! empty( $parts ) ) {
			$sub_path = strtolower( implode( '/', array_map( static function ( $part ) {
				return str_replace( '_', '-', $part );
			}, $parts ) ) ) . '/';
		}

		$file = SOSWOO_SOS_PATH . 'includes/' . $sub_path . $class_file;

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

/**
 * Boot the plugin once plugins are loaded.
 *
 * @return void
 */
function soswoo_sos_init() {
	if ( ! soswoo_sos_has_requirements() ) {
		add_action( 'admin_notices', 'soswoo_sos_requirements_notice' );
		return;
	}

	\SosWoo\SmartOrderSplitting\Plugin::instance();
}
add_action( 'plugins_loaded', 'soswoo_sos_init', 20 );