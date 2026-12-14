<?php
/**
 * Parent-child order relationship manager (HPOS-safe).
 *
 * @package SosWoo\SmartOrderSplitting
 */

namespace SosWoo\SmartOrderSplitting;

use WC_Order;

defined( 'ABSPATH' ) || exit;

/**
 * Handles parent/child order linking and lookups via WooCommerce CRUD APIs.
 */
class Order_Relations {

	/**
	 * Meta key storing the parent order ID on a child order.
	 */
	const META_PARENT_ORDER_ID = '_soswoo_parent_order_id';

	/**
	 * Meta key storing an array of child order IDs on a parent order.
	 */
	const META_CHILD_ORDER_IDS = '_soswoo_child_order_ids';

	/**
	 * Meta key flagging an order as a split parent.
	 */
	const META_IS_SPLIT_PARENT = '_soswoo_is_split_parent';

	/**
	 * Meta key storing the immediate source order ID on a child order.
	 */
	const META_SPLIT_SOURCE_ID = '_soswoo_split_source_order_id';

	/**
	 * Link a newly created child order to its parent order.
	 *
	 * @param WC_Order $parent_order Parent/source order object.
	 * @param WC_Order $child_order  Child order object.
	 * @return void
	 */
	public function link_orders( WC_Order $parent_order, WC_Order $child_order ) {
		$parent_id = $parent_order->get_id();
		$child_id  = $child_order->get_id();

		if ( ! $parent_id || ! $child_id ) {
			return;
		}

		$child_order->update_meta_data( self::META_PARENT_ORDER_ID, $parent_id );
		$child_order->update_meta_data( self::META_SPLIT_SOURCE_ID, $parent_id );
		$child_order->save();

		$child_ids = $this->get_child_order_ids( $parent_order );
		if ( ! in_array( $child_id, $child_ids, true ) ) {
			$child_ids[] = $child_id;
		}

		$parent_order->update_meta_data( self::META_IS_SPLIT_PARENT, 'yes' );
		$parent_order->update_meta_data( self::META_CHILD_ORDER_IDS, array_values( array_map( 'absint', $child_ids ) ) );
		$parent_order->save();
	}

	/**
	 * Check whether an order is a split parent.
	 *
	 * @param WC_Order $order Order object.
	 * @return bool
	 */
	public function is_split_parent( WC_Order $order ) {
		if ( 'yes' === $order->get_meta( self::META_IS_SPLIT_PARENT, true ) ) {
			return true;
		}

		return ! empty( $this->get_child_order_ids( $order ) );
	}

	/**
	 * Check whether an order is a split child.
	 *
	 * @param WC_Order $order Order object.
	 * @return bool
	 */
	public function is_split_child( WC_Order $order ) {
		return $this->get_parent_order_id( $order ) > 0;
	}

	/**
	 * Get the parent order ID for a child order.
	 *
	 * @param WC_Order $order Child order object.
	 * @return int Parent order ID or 0 if none.
	 */
	public function get_parent_order_id( WC_Order $order ) {
		return absint( $order->get_meta( self::META_PARENT_ORDER_ID, true ) );
	}

	/**
	 * Retrieve the parent WC_Order instance for a child order.
	 *
	 * @param WC_Order $order Child order object.
	 * @return WC_Order|null
	 */
	public function get_parent_order( WC_Order $order ) {
		$parent_id = $this->get_parent_order_id( $order );
		if ( ! $parent_id ) {
			return null;
		}

		$parent_order = wc_get_order( $parent_id );

		return ( $parent_order instanceof WC_Order ) ? $parent_order : null;
	}

	/**
	 * Get child order IDs linked to a parent order.
	 *
	 * @param WC_Order $parent_order Parent order object.
	 * @return int[]
	 */
	public function get_child_order_ids( WC_Order $parent_order ) {
		$stored_ids = $parent_order->get_meta( self::META_CHILD_ORDER_IDS, true );
		$child_ids  = is_array( $stored_ids ) ? array_filter( array_map( 'absint', $stored_ids ) ) : array();

		if ( ! empty( $child_ids ) ) {
			return array_values( array_unique( $child_ids ) );
		}

		// Fallback HPOS-safe query if meta array is empty or missing.
		$queried_ids = wc_get_orders(
			array(
				'limit'      => -1,
				'return'     => 'ids',
				'meta_key'   => self::META_PARENT_ORDER_ID, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value' => (string) $parent_order->get_id(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'orderby'    => 'ID',
				'order'      => 'ASC',
			)
		);

		return is_array( $queried_ids ) ? array_values( array_map( 'absint', $queried_ids ) ) : array();
	}

	/**
	 * Retrieve valid child WC_Order objects for a parent order.
	 *
	 * @param WC_Order $parent_order Parent order object.
	 * @return WC_Order[]
	 */
	public function get_child_orders( WC_Order $parent_order ) {
		$child_ids = $this->get_child_order_ids( $parent_order );
		$children  = array();

		foreach ( $child_ids as $child_id ) {
			$child_order = wc_get_order( $child_id );
			if ( $child_order instanceof WC_Order ) {
				$children[] = $child_order;
			}
		}

		return $children;
	}
}