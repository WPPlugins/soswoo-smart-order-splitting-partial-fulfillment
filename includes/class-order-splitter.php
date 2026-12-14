<?php
/**
 * Manual order-splitting engine for full and partial line-item quantities.
 *
 * @package SosWoo\SmartOrderSplitting
 */

namespace SosWoo\SmartOrderSplitting;

use WC_Order;
use WC_Order_Item_Product;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Splits selected quantities of line items from a parent order into a new child order.
 */
class Order_Splitter {

	/**
	 * Order relations helper.
	 *
	 * @var Order_Relations
	 */
	private $relations;

	/**
	 * Order status helper.
	 *
	 * @var Order_Status
	 */
	private $status;

	/**
	 * Constructor.
	 *
	 * @param Order_Relations $relations Order relations service.
	 * @param Order_Status    $status    Order status service.
	 */
	public function __construct( Order_Relations $relations, Order_Status $status ) {
		$this->relations = $relations;
		$this->status    = $status;
	}

	/**
	 * Split selected quantities of line items from a parent order into a new child order.
	 *
	 * Expected $items_to_split format:
	 * [ (int) $order_item_id => (int|float) $split_qty, ... ]
	 *
	 * @param WC_Order $parent_order    Source parent order.
	 * @param array    $items_to_split  Map of order item ID => quantity to move to the child order.
	 * @param string   $child_status    Optional child order status slug.
	 * @return WC_Order|WP_Error Created child order on success, or WP_Error on failure.
	 */
	public function split_order_items( WC_Order $parent_order, array $items_to_split, $child_status = '' ) {
		if ( ! $parent_order->get_id() ) {
			return new WP_Error(
				'soswoo_sos_invalid_parent',
				__( 'Invalid source order.', 'soswoo-smart-order-splitting-partial-fulfillment' )
			);
		}

		$normalized_requests = $this->sanitize_split_requests( $parent_order, $items_to_split );
		if ( is_wp_error( $normalized_requests ) ) {
			return $normalized_requests;
		}

		$target_status = $this->status->resolve_child_status( $parent_order, $child_status );

		$child_order = wc_create_order(
			array(
				'customer_id' => $parent_order->get_customer_id(),
				'status'      => $target_status,
			)
		);

		if ( is_wp_error( $child_order ) || ! ( $child_order instanceof WC_Order ) ) {
			return new WP_Error(
				'soswoo_sos_create_failed',
				__( 'Could not create child order.', 'soswoo-smart-order-splitting-partial-fulfillment' )
			);
		}

		$this->copy_order_context( $parent_order, $child_order );

		$summary                = array();
		$parent_items_modified  = false;
		$parent_items_removed   = false;
		$decimals               = wc_get_price_decimals();

		foreach ( $normalized_requests as $item_id => $split_qty ) {
			/** @var WC_Order_Item_Product|false $parent_item */
			$parent_item = $parent_order->get_item( $item_id, false );
			if ( ! ( $parent_item instanceof WC_Order_Item_Product ) ) {
				continue;
			}

			$orig_qty = (float) $parent_item->get_quantity();
			if ( $orig_qty <= 0 ) {
				continue;
			}

			$is_full_split = abs( $orig_qty - $split_qty ) < 0.0001;
			$ratio         = $is_full_split ? 1.0 : ( $split_qty / $orig_qty );

			$orig_subtotal = (float) $parent_item->get_subtotal();
			$orig_total    = (float) $parent_item->get_total();
			$orig_taxes    = $parent_item->get_taxes();

			$child_subtotal = $is_full_split ? $orig_subtotal : round( $orig_subtotal * $ratio, $decimals );
			$child_total    = $is_full_split ? $orig_total : round( $orig_total * $ratio, $decimals );

			$child_tax_data = $this->allocate_tax_array( $orig_taxes, $ratio, $is_full_split, $decimals );

			$child_item = new WC_Order_Item_Product();
			$child_item->set_props(
				array(
					'name'         => $parent_item->get_name(),
					'product_id'   => $parent_item->get_product_id(),
					'variation_id' => $parent_item->get_variation_id(),
					'quantity'     => $split_qty,
					'subtotal'     => wc_format_decimal( $child_subtotal, $decimals ),
					'total'        => wc_format_decimal( $child_total, $decimals ),
					'taxes'        => $child_tax_data['child_taxes'],
					'tax_class'    => $parent_item->get_tax_class(),
				)
			);

			$this->copy_item_meta( $parent_item, $child_item );
			$child_order->add_item( $child_item );

			$summary[] = sprintf(
				/* translators: 1: product name, 2: split quantity */
				__( '%1$s × %2$s', 'soswoo-smart-order-splitting-partial-fulfillment' ),
				$parent_item->get_name(),
				$this->format_quantity( $split_qty )
			);

			if ( $is_full_split ) {
				$parent_order->remove_item( $item_id );
				$parent_items_removed = true;
			} else {
				$remaining_qty      = max( 0.0, $orig_qty - $split_qty );
				$remaining_subtotal = max( 0.0, $orig_subtotal - $child_subtotal );
				$remaining_total    = max( 0.0, $orig_total - $child_total );

				$parent_item->set_quantity( $remaining_qty );
				$parent_item->set_subtotal( wc_format_decimal( $remaining_subtotal, $decimals ) );
				$parent_item->set_total( wc_format_decimal( $remaining_total, $decimals ) );
				$parent_item->set_taxes( $child_tax_data['parent_taxes'] );
				$parent_item->save();

				$parent_items_modified = true;
			}
		}

		if ( empty( $summary ) ) {
			$child_order->delete( true );

			return new WP_Error(
				'soswoo_sos_no_items_moved',
				__( 'No valid line items were moved to the child order.', 'soswoo-smart-order-splitting-partial-fulfillment' )
			);
		}

		$child_order->calculate_totals( true );
		$child_order->save();

		if ( $parent_items_modified || $parent_items_removed ) {
			$parent_order->calculate_totals( true );
			$parent_order->save();
		}

		$this->relations->link_orders( $parent_order, $child_order );
		$this->status->add_split_notes( $parent_order, $child_order, $summary );

		return $child_order;
	}

	/**
	 * Validate and normalize requested item IDs and split quantities against the parent order.
	 *
	 * @param WC_Order $parent_order   Source parent order.
	 * @param array    $items_to_split Raw map of item_id => qty.
	 * @return array|WP_Error Normalized [ item_id => float_qty ] or WP_Error.
	 */
	private function sanitize_split_requests( WC_Order $parent_order, array $items_to_split ) {
		if ( empty( $items_to_split ) ) {
			return new WP_Error(
				'soswoo_sos_empty_selection',
				__( 'Please select at least one item and quantity to split.', 'soswoo-smart-order-splitting-partial-fulfillment' )
			);
		}

		$normalized = array();

		foreach ( $items_to_split as $raw_item_id => $raw_qty ) {
			$item_id = absint( $raw_item_id );
			$qty     = (float) wc_stock_amount( wp_unslash( $raw_qty ) );

			if ( $item_id <= 0 || $qty <= 0 ) {
				continue;
			}

			$item = $parent_order->get_item( $item_id, false );
			if ( ! ( $item instanceof WC_Order_Item_Product ) ) {
				return new WP_Error(
					'soswoo_sos_invalid_item',
					sprintf(
						/* translators: %d: order item ID */
						__( 'Order item #%d does not belong to this order.', 'soswoo-smart-order-splitting-partial-fulfillment' ),
						$item_id
					)
				);
			}

			$max_qty = (float) $item->get_quantity();
			if ( $qty - $max_qty > 0.0001 ) {
				return new WP_Error(
					'soswoo_sos_exceeds_qty',
					sprintf(
						/* translators: 1: product name, 2: requested quantity, 3: available quantity */
						__( 'Cannot split %2$s of "%1$s"; only %3$s available.', 'soswoo-smart-order-splitting-partial-fulfillment' ),
						$item->get_name(),
						$this->format_quantity( $qty ),
						$this->format_quantity( $max_qty )
					)
				);
			}

			$normalized[ $item_id ] = $qty;
		}

		if ( empty( $normalized ) ) {
			return new WP_Error(
				'soswoo_sos_no_valid_qty',
				__( 'Enter a quantity greater than zero for at least one item.', 'soswoo-smart-order-splitting-partial-fulfillment' )
			);
		}

		return $normalized;
	}

	/**
	 * Copy customer, address, currency, and payment metadata from parent to child order.
	 *
	 * @param WC_Order $parent_order Parent order.
	 * @param WC_Order $child_order  Child order.
	 * @return void
	 */
	private function copy_order_context( WC_Order $parent_order, WC_Order $child_order ) {
		$child_order->set_currency( $parent_order->get_currency() );
		$child_order->set_prices_include_tax( $parent_order->get_prices_include_tax() );
		$child_order->set_customer_id( $parent_order->get_customer_id() );
		$child_order->set_customer_ip_address( $parent_order->get_customer_ip_address() );
		$child_order->set_customer_user_agent( $parent_order->get_customer_user_agent() );
		$child_order->set_created_via( 'soswoo-smart-order-splitting-partial-fulfillment' );

		$address_fields = array(
			'first_name',
			'last_name',
			'company',
			'address_1',
			'address_2',
			'city',
			'state',
			'postcode',
			'country',
		);

		foreach ( $address_fields as $field ) {
			$billing_getter  = 'get_billing_' . $field;
			$billing_setter  = 'set_billing_' . $field;
			$shipping_getter = 'get_shipping_' . $field;
			$shipping_setter = 'set_shipping_' . $field;

			if ( is_callable( array( $parent_order, $billing_getter ) ) && is_callable( array( $child_order, $billing_setter ) ) ) {
				$child_order->$billing_setter( $parent_order->$billing_getter() );
			}

			if ( is_callable( array( $parent_order, $shipping_getter ) ) && is_callable( array( $child_order, $shipping_setter ) ) ) {
				$child_order->$shipping_setter( $parent_order->$shipping_getter() );
			}
		}

		if ( $parent_order->get_billing_email() ) {
			$child_order->set_billing_email( $parent_order->get_billing_email() );
		}

		if ( $parent_order->get_billing_phone() ) {
			$child_order->set_billing_phone( $parent_order->get_billing_phone() );
		}

		if ( method_exists( $parent_order, 'get_shipping_phone' ) && method_exists( $child_order, 'set_shipping_phone' ) ) {
			$child_order->set_shipping_phone( $parent_order->get_shipping_phone() );
		}

		if ( $parent_order->get_payment_method() ) {
			$child_order->set_payment_method( $parent_order->get_payment_method() );
			$child_order->set_payment_method_title( $parent_order->get_payment_method_title() );
		}
	}

	/**
	 * Allocate item taxes proportionally between child and parent items without drift.
	 *
	 * @param array $orig_taxes     Original item tax array ('total' and 'subtotal').
	 * @param float $ratio          Split proportion (0.0 to 1.0).
	 * @param bool  $is_full_split  Whether the full quantity is moved.
	 * @param int   $decimals       Price decimal precision.
	 * @return array{child_taxes: array, parent_taxes: array}
	 */
	private function allocate_tax_array( array $orig_taxes, $ratio, $is_full_split, $decimals ) {
		$child_taxes  = array(
			'total'    => array(),
			'subtotal' => array(),
		);
		$parent_taxes = array(
			'total'    => array(),
			'subtotal' => array(),
		);

		foreach ( array( 'total', 'subtotal' ) as $bucket ) {
			if ( empty( $orig_taxes[ $bucket ] ) || ! is_array( $orig_taxes[ $bucket ] ) ) {
				continue;
			}

			foreach ( $orig_taxes[ $bucket ] as $rate_id => $amount ) {
				$orig_amount = (float) $amount;

				if ( $is_full_split ) {
					$child_amount  = $orig_amount;
					$parent_amount = 0.0;
				} else {
					$child_amount  = round( $orig_amount * $ratio, $decimals );
					$parent_amount = max( 0.0, $orig_amount - $child_amount );
				}

				$child_taxes[ $bucket ][ $rate_id ]  = wc_format_decimal( $child_amount, $decimals );
				$parent_taxes[ $bucket ][ $rate_id ] = wc_format_decimal( $parent_amount, $decimals );
			}
		}

		return array(
			'child_taxes'  => $child_taxes,
			'parent_taxes' => $parent_taxes,
		);
	}

	/**
	 * Copy custom/variation item metadata from parent item to child item.
	 *
	 * @param WC_Order_Item_Product $parent_item Source item.
	 * @param WC_Order_Item_Product $child_item  Target item.
	 * @return void
	 */
	private function copy_item_meta( WC_Order_Item_Product $parent_item, WC_Order_Item_Product $child_item ) {
		foreach ( $parent_item->get_meta_data() as $meta ) {
			$data = $meta->get_data();
			if ( isset( $data['key'], $data['value'] ) ) {
				$child_item->add_meta_data( $data['key'], $data['value'], false );
			}
		}
	}

	/**
	 * Format item quantity cleanly without trailing zeroes.
	 *
	 * @param float $qty Quantity value.
	 * @return string
	 */
	private function format_quantity( $qty ) {
		$formatted = wc_stock_amount( $qty );

		return (string) $formatted;
	}
}