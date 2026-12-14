<?php
/**
 * Minimal settings screen for the Free plugin under WooCommerce > Settings > Orders.
 *
 * @package SosWoo\SmartOrderSplitting\Admin
 */

namespace SosWoo\SmartOrderSplitting\Admin;

use SosWoo\SmartOrderSplitting\Order_Status;

defined( 'ABSPATH' ) || exit;

/**
 * Registers basic settings for default child order status.
 */
class Admin_Settings {

	/**
	 * Settings section slug inside WooCommerce > Settings > Orders.
	 */
	const SECTION_ID = 'soswoo_smart_order_splitting';

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->init_hooks();
	}

	/**
	 * Register WooCommerce settings section and fields.
	 *
	 * @return void
	 */
	private function init_hooks() {
		add_filter( 'woocommerce_get_sections_orders', array( $this, 'add_section' ) );
		add_filter( 'woocommerce_get_settings_orders', array( $this, 'get_settings' ), 10, 2 );
	}

	/**
	 * Add custom section under WooCommerce > Settings > Orders.
	 *
	 * @param array $sections Existing sections.
	 * @return array
	 */
	public function add_section( $sections ) {
		if ( ! is_array( $sections ) ) {
			return $sections;
		}

		$sections[ self::SECTION_ID ] = __( 'Smart Order Split', 'soswoo-smart-order-splitting-partial-fulfillment' );

		return $sections;
	}

	/**
	 * Define settings fields for the Smart Order Split section.
	 *
	 * @param array  $settings        Existing settings array.
	 * @param string $current_section Active section slug.
	 * @return array
	 */
	public function get_settings( $settings, $current_section ) {
		if ( self::SECTION_ID !== $current_section ) {
			return $settings;
		}

		$status_options = array(
			'inherit' => __( 'Same as parent order', 'soswoo-smart-order-splitting-partial-fulfillment' ),
		);

		foreach ( wc_get_order_statuses() as $slug => $label ) {
			$clean_slug                    = 0 === strpos( $slug, 'wc-' ) ? substr( $slug, 3 ) : $slug;
			$status_options[ $clean_slug ] = $label;
		}

		return array(
			array(
				'title' => __( 'Smart Order Splitting Settings', 'soswoo-smart-order-splitting-partial-fulfillment' ),
				'type'  => 'title',
				'desc'  => __( 'Configure default behavior for manually split child orders.', 'soswoo-smart-order-splitting-partial-fulfillment' ),
				'id'    => 'soswoo_sos_general_options',
			),
			array(
				'title'    => __( 'Default Child Order Status', 'soswoo-smart-order-splitting-partial-fulfillment' ),
				'desc'     => __( 'Status assigned to newly created child orders unless overridden during a split.', 'soswoo-smart-order-splitting-partial-fulfillment' ),
				'id'       => Order_Status::OPTION_DEFAULT_CHILD_STATUS,
				'default'  => 'inherit',
				'type'     => 'select',
				'class'    => 'wc-enhanced-select',
				'options'  => $status_options,
				'desc_tip' => true,
			),
			array(
				'type' => 'sectionend',
				'id'   => 'soswoo_sos_general_options',
			),
		);
	}
}