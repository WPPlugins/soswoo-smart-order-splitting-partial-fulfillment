<?php
/**
 * Order status and audit note helper for split orders.
 *
 * @package SosWoo\SmartOrderSplitting
 */

namespace SosWoo\SmartOrderSplitting;

use WC_Order;

defined( 'ABSPATH' ) || exit;

/**
 * Manages default child order statuses and split audit order notes.
 */
class Order_Status {

	/**
	 * Option key for default child order status.
	 */
	const OPTION_DEFAULT_CHILD_STATUS = 'soswoo_sos_default_child_status';

	/**
	 * Resolve the target status for a newly created child order.
	 *
	 * @param WC_Order $parent_order Parent order object.
	 * @param string   $override     Optional explicit status slug (without 'wc-' prefix).
	 * @return string Normalized WooCommerce status slug (without 'wc-' prefix).
	 */
	public function resolve_child_status( WC_Order $parent_order, $override = '' ) {
		if ( is_string( $override ) && '' !== $override ) {
			$normalized = $this->normalize_status( $override );
			if ( $this->is_valid_order_status( $normalized ) ) {
				return $normalized;
			}
		}

		$configured = get_option( self::OPTION_DEFAULT_CHILD_STATUS, 'inherit' );

		if ( 'inherit' === $configured || '' === $configured ) {
			return $this->normalize_status( $parent_order->get_status() );
		}

		$normalized = $this->normalize_status( $configured );

		return $this->is_valid_order_status( $normalized )
			? $normalized
			: $this->normalize_status( $parent_order->get_status() );
	}

	/**
	 * Record audit order notes on both parent and child orders after a split.
	 *
	 * @param WC_Order $parent_order Parent order object.
	 * @param WC_Order $child_order  Child order object.
	 * @param array    $summary      List of split item summary strings (e.g., "Product Name x 2").
	 * @return void
	 */
	public function add_split_notes( WC_Order $parent_order, WC_Order $child_order, array $summary = array() ) {
		$current_user = wp_get_current_user();
		$actor        = ( $current_user && $current_user->exists() )
			? $current_user->display_name
			: __( 'System', 'soswoo-smart-order-splitting-partial-fulfillment' );

		$items_text = ! empty( $summary ) ? ' (' . implode( ', ', $summary ) . ')' : '';

		$parent_note = sprintf(
			/* translators: 1: child order number, 2: admin display name, 3: formatted split items summary. */
			__( 'Order split by %2$s: created child order #%1$s%3$s.', 'soswoo-smart-order-splitting-partial-fulfillment' ),
			$child_order->get_order_number(),
			$actor,
			$items_text
		);

		$child_note = sprintf(
			/* translators: 1: parent order number, 2: admin display name, 3: formatted split items summary. */
			__( 'Split from parent order #%1$s by %2$s%3$s.', 'soswoo-smart-order-splitting-partial-fulfillment' ),
			$parent_order->get_order_number(),
			$actor,
			$items_text
		);

		$parent_order->add_order_note( $parent_note );
		$child_order->add_order_note( $child_note );
	}

	/**
	 * Strip 'wc-' prefix from a status slug if present.
	 *
	 * @param string $status Raw status slug.
	 * @return string
	 */
	public function normalize_status( $status ) {
		$status = sanitize_key( (string) $status );

		if ( 0 === strpos( $status, 'wc-' ) ) {
			$status = substr( $status, 3 );
		}

		return $status;
	}

	/**
	 * Verify whether a status slug is registered in WooCommerce.
	 *
	 * @param string $status Normalized status slug (without 'wc-' prefix).
	 * @return bool
	 */
	public function is_valid_order_status( $status ) {
		$statuses = wc_get_order_statuses();

		return isset( $statuses[ 'wc-' . $status ] );
	}
}