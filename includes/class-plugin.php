<?php
/**
 * Core plugin container and service initializer.
 *
 * @package SosWoo\SmartOrderSplitting
 */

namespace SosWoo\SmartOrderSplitting;

defined( 'ABSPATH' ) || exit;

/**
 * Main Plugin class.
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Order relations service.
	 *
	 * @var Order_Relations|null
	 */
	private $relations = null;

	/**
	 * Order status service.
	 *
	 * @var Order_Status|null
	 */
	private $status = null;

	/**
	 * Order splitter service.
	 *
	 * @var Order_Splitter|null
	 */
	private $splitter = null;

	/**
	 * Retrieve singleton instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {
		$this->init_hooks();
	}

	/**
	 * Register WordPress and WooCommerce hooks.
	 *
	 * @return void
	 */
	private function init_hooks() {
		add_action( 'woocommerce_init', array( $this, 'init_services' ) );
	}

	/**
	 * Instantiate core services and admin components.
	 *
	 * @return void
	 */
	public function init_services() {
		if ( null !== $this->relations ) {
			return;
		}

		$this->relations = new Order_Relations();
		$this->status    = new Order_Status();
		$this->splitter  = new Order_Splitter( $this->relations, $this->status );

		if ( is_admin() ) {
			new Admin\Admin_Metabox( $this->relations, $this->splitter );
			new Admin\Admin_Columns( $this->relations );
			new Admin\Admin_Settings();
		}
	}

	/**
	 * Get the order relations helper.
	 *
	 * @return Order_Relations|null
	 */
	public function relations() {
		return $this->relations;
	}

	/**
	 * Get the order status helper.
	 *
	 * @return Order_Status|null
	 */
	public function status() {
		return $this->status;
	}

	/**
	 * Get the order splitter engine.
	 *
	 * @return Order_Splitter|null
	 */
	public function splitter() {
		return $this->splitter;
	}
}