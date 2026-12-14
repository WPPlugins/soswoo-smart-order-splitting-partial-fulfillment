<?php
/**
 * Admin Orders list table columns for split parent/child badges.
 *
 * @package SosWoo\SmartOrderSplitting\Admin
 */

namespace SosWoo\SmartOrderSplitting\Admin;

use SosWoo\SmartOrderSplitting\Order_Relations;
use WC_Order;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Adds a "Split Info" column to WooCommerce Orders lists (HPOS and legacy CPT).
 */
class Admin_Columns {

	/**
	 * Order relations helper.
	 *
	 * @var Order_Relations
	 */
	private $relations;

	/**
	 * Constructor.
	 *
	 * @param Order_Relations $relations Order relations service.
	 */
	public function __construct( Order_Relations $relations ) {
		$this->relations = $relations;
		$this->init_hooks();
	}

	/**
	 * Register the explicit WooCommerce hooks for both order list implementations.
	 *
	 * The HPOS list table and legacy posts list table use different hook names.
	 * Do not construct these hook names from wc_get_page_screen_id(), because the
	 * legacy column hooks use the special manage_edit-shop_order_columns name.
	 * Registering both sets is safe: only the active list table applies its hooks.
	 *
	 * @return void
	 */
	private function init_hooks() {
		// HPOS Orders list table.
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( $this, 'add_column' ), 20 );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( $this, 'render_hpos_column' ), 20, 2 );

		// Legacy shop_order posts list table.
		add_filter( 'manage_edit-shop_order_columns', array( $this, 'add_column' ), 20 );
		add_action( 'manage_shop_order_posts_custom_column', array( $this, 'render_legacy_column' ), 20, 2 );
	}

	/**
	 * Insert the split relation column into the orders table columns.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function add_column( $columns ) {
		if ( ! is_array( $columns ) || isset( $columns['soswoo_sos_split'] ) ) {
			return $columns;
		}

		$new_columns = array();
		$inserted    = false;

		foreach ( $columns as $key => $label ) {
			$new_columns[ $key ] = $label;

			if ( 'order_status' === $key && ! $inserted ) {
				$new_columns['soswoo_sos_split'] = __( 'Split Info', 'soswoo-smart-order-splitting-partial-fulfillment' );
				$inserted                        = true;
			}
		}

		if ( ! $inserted ) {
			$new_columns['soswoo_sos_split'] = __( 'Split Info', 'soswoo-smart-order-splitting-partial-fulfillment' );
		}

		return $new_columns;
	}

	/**
	 * Render column content on the HPOS orders list screen.
	 *
	 * HPOS passes a WC_Order object as the second argument.
	 *
	 * @param string   $column_name Column slug.
	 * @param WC_Order $order       Current order instance.
	 * @return void
	 */
	public function render_hpos_column( $column_name, $order ) {
		if ( 'soswoo_sos_split' !== $column_name ) {
			return;
		}

		if ( $order instanceof WC_Order ) {
			$this->output_relation_summary( $order );
			return;
		}

		echo '&mdash;';
	}

	/**
	 * Render column content on the legacy post-based shop_order list screen.
	 *
	 * The legacy hook normally supplies a post ID as its second argument. The
	 * global order object is used as a fallback for WooCommerce versions that
	 * invoke the custom-column action with only the column name.
	 *
	 * @param string   $column_name Column slug.
	 * @param int|WP_Post $post_id  Order post ID or post object.
	 * @return void
	 */
	public function render_legacy_column( $column_name, $post_id = 0 ) {
		if ( 'soswoo_sos_split' !== $column_name ) {
			return;
		}

		global $the_order;

		if ( $the_order instanceof WC_Order ) {
			$this->output_relation_summary( $the_order );
			return;
		}

		if ( $post_id instanceof WP_Post ) {
			$post_id = $post_id->ID;
		}

		$order = wc_get_order( absint( $post_id ) );
		if ( $order instanceof WC_Order ) {
			$this->output_relation_summary( $order );
			return;
		}

		echo '&mdash;';
	}

	/**
	 * Output parent or child order links for a given order.
	 *
	 * @param WC_Order $order Order instance.
	 * @return void
	 */
	private function output_relation_summary( WC_Order $order ) {
		$parent_order = $this->relations->get_parent_order( $order );
		$child_ids    = $this->relations->get_child_order_ids( $order );

		if ( $parent_order instanceof WC_Order ) {
			$url = $parent_order->get_edit_order_url();
			echo '<span class="soswoo-sos-badge soswoo-sos-badge--child">' . esc_html__( 'Child', 'soswoo-smart-order-splitting-partial-fulfillment' ) . '</span> ';
			echo '<small>' . esc_html__( 'Parent:', 'soswoo-smart-order-splitting-partial-fulfillment' ) . ' ';
			if ( $url ) {
				echo '<a href="' . esc_url( $url ) . '">#' . esc_html( $parent_order->get_order_number() ) . '</a>';
			} else {
				echo '#' . esc_html( $parent_order->get_order_number() );
			}
			echo '</small>';
			return;
		}

		if ( ! empty( $child_ids ) ) {
			echo '<span class="soswoo-sos-badge soswoo-sos-badge--parent">' . esc_html__( 'Parent', 'soswoo-smart-order-splitting-partial-fulfillment' ) . '</span> ';
			echo '<small>' . esc_html(
				sprintf(
					/* translators: %d: number of child orders */
					_n( '%d child', '%d children', count( $child_ids ), 'soswoo-smart-order-splitting-partial-fulfillment' ),
					count( $child_ids )
				)
			) . '</small>';
			return;
		}

		echo '&mdash;';
	}
}
