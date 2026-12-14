<?php
/**
 * Admin order metabox for manual full and partial order splitting.
 *
 * @package SosWoo\SmartOrderSplitting\Admin
 */

namespace SosWoo\SmartOrderSplitting\Admin;

use SosWoo\SmartOrderSplitting\Order_Relations;
use SosWoo\SmartOrderSplitting\Order_Splitter;
use WC_Order;
use WC_Order_Item_Product;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Renders and processes the "Smart Order Split" metabox on the order edit screen.
 */
class Admin_Metabox {

	/**
	 * Nonce action for manual split submission.
	 */
	const NONCE_ACTION = 'soswoo_sos_manual_split_action';

	/**
	 * Nonce field name.
	 */
	const NONCE_NAME = 'soswoo_sos_manual_split_nonce';

	/**
	 * Transient prefix for per-user admin notices across redirects.
	 */
	const NOTICE_TRANSIENT_PREFIX = 'soswoo_sos_notice_';

	/**
	 * Order relations helper.
	 *
	 * @var Order_Relations
	 */
	private $relations;

	/**
	 * Order splitter service.
	 *
	 * @var Order_Splitter
	 */
	private $splitter;

	/**
	 * Constructor.
	 *
	 * @param Order_Relations $relations Order relations service.
	 * @param Order_Splitter  $splitter  Order splitter service.
	 */
	public function __construct( Order_Relations $relations, Order_Splitter $splitter ) {
		$this->relations = $relations;
		$this->splitter  = $splitter;

		$this->init_hooks();
	}

	/**
	 * Register admin hooks for HPOS and legacy post order screens.
	 *
	 * @return void
	 */
	private function init_hooks() {
		add_action( 'add_meta_boxes', array( $this, 'register_metabox' ), 20 );
		add_action( 'woocommerce_process_shop_order_meta', array( $this, 'handle_split_submission' ), 35, 2 );
		add_action( 'admin_notices', array( $this, 'render_notices' ) );
	}

	/**
	 * Register the Smart Order Split metabox on WooCommerce order edit screens.
	 *
	 * @return void
	 */
	public function register_metabox() {
		$screen_id = function_exists( 'wc_get_page_screen_id' )
			? wc_get_page_screen_id( 'shop-order' )
			: 'shop_order';

		$screens = array_unique( array_filter( array( 'shop_order', $screen_id ) ) );

		foreach ( $screens as $screen ) {
			add_meta_box(
				'soswoo_sos_order_split',
				__( 'Smart Order Split', 'soswoo-smart-order-splitting-partial-fulfillment' ),
				array( $this, 'render_metabox' ),
				$screen,
				'normal',
				'default'
			);
		}
	}

	/**
	 * Render metabox content for both HPOS (WC_Order) and legacy posts (WP_Post).
	 *
	 * @param WC_Order|WP_Post $post_or_order Order object or post object.
	 * @return void
	 */
	public function render_metabox( $post_or_order ) {
		$order = $this->resolve_order( $post_or_order );
		if ( ! ( $order instanceof WC_Order ) ) {
			echo '<p>' . esc_html__( 'Save the order first before splitting items.', 'soswoo-smart-order-splitting-partial-fulfillment' ) . '</p>';
			return;
		}

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$this->render_relationships( $order );

		$items = $order->get_items( 'line_item' );
		if ( empty( $items ) ) {
			echo '<p>' . esc_html__( 'No product line items available to split in this order.', 'soswoo-smart-order-splitting-partial-fulfillment' ) . '</p>';
			return;
		}

		$statuses = wc_get_order_statuses();
		?>
		<div class="soswoo-sos-metabox">
			<p class="description">
				<?php esc_html_e( 'Select items and enter a quantity up to the available amount to split into a new child order.', 'soswoo-smart-order-splitting-partial-fulfillment' ); ?>
			</p>

			<table class="widefat striped soswoo-sos-split-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Item', 'soswoo-smart-order-splitting-partial-fulfillment' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Available Qty', 'soswoo-smart-order-splitting-partial-fulfillment' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Split Qty', 'soswoo-smart-order-splitting-partial-fulfillment' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $items as $item_id => $item ) : ?>
						<?php
						if ( ! ( $item instanceof WC_Order_Item_Product ) ) {
							continue;
						}
						$avail_qty = (float) $item->get_quantity();
						if ( $avail_qty <= 0 ) {
							continue;
						}
						$step = $this->get_quantity_step( $avail_qty );
						?>
						<tr>
							<td>
								<strong><?php echo esc_html( $item->get_name() ); ?></strong>
								<?php
								$sku     = '';
								$product = $item->get_product();
								if ( $product && method_exists( $product, 'get_sku' ) ) {
									$sku = (string) $product->get_sku();
								}
								if ( '' !== $sku ) :
									?>
									<br><span class="description"><?php printf( /* translators: %s: product SKU */ esc_html__( 'SKU: %s', 'soswoo-smart-order-splitting-partial-fulfillment' ), esc_html( $sku ) ); ?></span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( (string) wc_stock_amount( $avail_qty ) ); ?></td>
							<td>
								<input
									type="number"
									class="small-text soswoo-sos-split-qty"
									name="soswoo_sos_split_qty[<?php echo esc_attr( (string) $item_id ); ?>]"
									min="0"
									max="<?php echo esc_attr( (string) wc_stock_amount( $avail_qty ) ); ?>"
									step="<?php echo esc_attr( $step ); ?>"
									placeholder="0"
								/>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<p class="soswoo-sos-child-status-row">
				<label for="soswoo_sos_child_order_status">
					<strong><?php esc_html_e( 'Child Order Status:', 'soswoo-smart-order-splitting-partial-fulfillment' ); ?></strong>
				</label>
				<select id="soswoo_sos_child_order_status" name="soswoo_sos_child_order_status">
					<option value=""><?php esc_html_e( 'Default (Plugin Setting / Inherit)', 'soswoo-smart-order-splitting-partial-fulfillment' ); ?></option>
					<?php foreach ( $statuses as $slug => $label ) : ?>
						<?php $clean_slug = 0 === strpos( $slug, 'wc-' ) ? substr( $slug, 3 ) : $slug; ?>
						<option value="<?php echo esc_attr( $clean_slug ); ?>">
							<?php echo esc_html( $label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</p>

			<p class="soswoo-sos-actions">
				<button
					type="submit"
					class="button button-secondary"
					name="soswoo_sos_do_split"
					value="1"
				>
					<?php esc_html_e( 'Split Selected Items into Child Order', 'soswoo-smart-order-splitting-partial-fulfillment' ); ?>
				</button>
			</p>
		</div>
		<?php
	}

	/**
	 * Display linked parent or child orders inside the metabox when present.
	 *
	 * @param WC_Order $order Current order.
	 * @return void
	 */
	private function render_relationships( WC_Order $order ) {
		$parent_order = $this->relations->get_parent_order( $order );
		$child_orders = $this->relations->get_child_orders( $order );

		if ( ! $parent_order && empty( $child_orders ) ) {
			return;
		}

		echo '<div class="soswoo-sos-relations">';

		if ( $parent_order instanceof WC_Order ) {
			$edit_url = $parent_order->get_edit_order_url();
			echo '<p><strong>' . esc_html__( 'Parent Order:', 'soswoo-smart-order-splitting-partial-fulfillment' ) . '</strong> ';
			if ( $edit_url ) {
				echo '<a href="' . esc_url( $edit_url ) . '">#' . esc_html( $parent_order->get_order_number() ) . '</a>';
			} else {
				echo '#' . esc_html( $parent_order->get_order_number() );
			}
			echo ' (' . esc_html( wc_get_order_status_name( $parent_order->get_status() ) ) . ')</p>';
		}

		if ( ! empty( $child_orders ) ) {
			echo '<p><strong>' . esc_html__( 'Child Orders:', 'soswoo-smart-order-splitting-partial-fulfillment' ) . '</strong> ';
			$links = array();
			foreach ( $child_orders as $child ) {
				$url   = $child->get_edit_order_url();
				$label = '#' . $child->get_order_number() . ' (' . wc_get_order_status_name( $child->get_status() ) . ')';
				if ( $url ) {
					$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
				} else {
					$links[] = esc_html( $label );
				}
			}
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Individual links and labels are escaped above.
			echo implode( ', ', $links ) . '</p>';
		}

		echo '</div>';
	}

	/**
	 * Process manual order split submission when the split button is clicked.
	 *
	 * @param int           $order_id Order ID being saved.
	 * @param WC_Order|null $order    Order object passed by WooCommerce hook.
	 * @return void
	 */
	public function handle_split_submission( $order_id, $order = null ) {
		if ( empty( $_POST['soswoo_sos_do_split'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return;
		}

		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_shop_orders' ) && ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		$target_order = ( $order instanceof WC_Order ) ? $order : wc_get_order( absint( $order_id ) );
		if ( ! ( $target_order instanceof WC_Order ) ) {
			return;
		}

		$raw_quantities = array();
		if ( isset( $_POST['soswoo_sos_split_qty'] ) && is_array( $_POST['soswoo_sos_split_qty'] ) ) {
			$posted_quantities = array_map( 'sanitize_text_field', wp_unslash( $_POST['soswoo_sos_split_qty'] ) );
			foreach ( $posted_quantities as $item_id => $qty ) {
				$clean_id = absint( $item_id );
				if ( $clean_id > 0 ) {
					$raw_quantities[ $clean_id ] = $qty;
				}
			}
		}

		$child_status = '';
		if ( isset( $_POST['soswoo_sos_child_order_status'] ) ) {
			$child_status = sanitize_key( wp_unslash( (string) $_POST['soswoo_sos_child_order_status'] ) );
		}

		$result = $this->splitter->split_order_items( $target_order, $raw_quantities, $child_status );

		if ( is_wp_error( $result ) ) {
			$this->store_notice( 'error', $result->get_error_message() );
			return;
		}

		$message = sprintf(
			/* translators: %s: created child order number */
			__( 'Created split child order #%s.', 'soswoo-smart-order-splitting-partial-fulfillment' ),
			$result->get_order_number()
		);

		$edit_url = $result->get_edit_order_url();
		if ( $edit_url ) {
			$message .= ' <a href="' . esc_url( $edit_url ) . '">' . esc_html__( 'View Child Order', 'soswoo-smart-order-splitting-partial-fulfillment' ) . '</a>';
		}

		$this->store_notice( 'success', $message );
	}

	/**
	 * Display stored admin notices once for the current user.
	 *
	 * @return void
	 */
	public function render_notices() {
		// Split-result notices belong only on WooCommerce order screens, not
		// across the WordPress dashboard or unrelated administration pages.
		if ( ! function_exists( 'get_current_screen' ) ) {
			return;
		}

		$current_screen = get_current_screen();
		if ( ! $current_screen ) {
			return;
		}

		$order_screen_ids = array( 'shop_order', 'edit-shop_order' );
		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$order_screen_ids[] = wc_get_page_screen_id( 'shop-order' );
		}

		if ( ! in_array( $current_screen->id, array_unique( $order_screen_ids ), true ) ) {
			return;
		}

		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			return;
		}

		$key     = self::NOTICE_TRANSIENT_PREFIX . $user_id;
		$notices = get_transient( $key );
		if ( ! is_array( $notices ) || empty( $notices ) ) {
			return;
		}

		delete_transient( $key );

		foreach ( $notices as $notice ) {
			if ( empty( $notice['message'] ) ) {
				continue;
			}
			$type = ( isset( $notice['type'] ) && 'error' === $notice['type'] ) ? 'notice-error' : 'notice-success';
			echo '<div class="notice ' . esc_attr( $type ) . ' is-dismissible"><p>' . wp_kses(
				$notice['message'],
				array(
					'a'      => array(
						'href' => array(),
					),
					'strong' => array(),
				)
			) . '</p></div>';
		}
	}

	/**
	 * Save a transient notice for the current admin user.
	 *
	 * @param string $type    Notice type ('success' or 'error').
	 * @param string $message Notice HTML/text message.
	 * @return void
	 */
	private function store_notice( $type, $message ) {
		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			return;
		}

		$key     = self::NOTICE_TRANSIENT_PREFIX . $user_id;
		$notices = get_transient( $key );
		if ( ! is_array( $notices ) ) {
			$notices = array();
		}

		$notices[] = array(
			'type'    => $type,
			'message' => $message,
		);

		set_transient( $key, $notices, 60 );
	}

	/**
	 * Resolve a WC_Order from either a WC_Order or WP_Post instance.
	 *
	 * @param WC_Order|WP_Post|mixed $post_or_order Input object.
	 * @return WC_Order|null
	 */
	private function resolve_order( $post_or_order ) {
		if ( $post_or_order instanceof WC_Order ) {
			return $post_or_order;
		}

		if ( $post_or_order instanceof WP_Post ) {
			$order = wc_get_order( $post_or_order->ID );
			return ( $order instanceof WC_Order ) ? $order : null;
		}

		return null;
	}

	/**
	 * Determine input step for whole vs. fractional quantities.
	 *
	 * @param float $qty Item quantity.
	 * @return string
	 */
	private function get_quantity_step( $qty ) {
		return ( floor( $qty ) === $qty ) ? '1' : 'any';
	}
}