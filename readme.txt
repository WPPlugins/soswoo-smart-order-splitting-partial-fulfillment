=== SosWoo Smart Order Splitting & Partial Fulfillment ===
Contributors: sudeshdinkar
Tags: woocommerce, order splitting, partial fulfillment, hpos, orders
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
WC requires at least: 9.0
WC tested up to: 9.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manually split WooCommerce orders and partial line-item quantities into linked child orders with HPOS support.

== Description ==

SosWoo Smart Order Splitting & Partial Fulfillment makes it easier to manage partial order fulfillment in your WooCommerce store.

The free version lets store administrators split full or partial quantities of product line items from an existing WooCommerce order into a new linked child order, directly from the order edit screen. This is useful when only some products or quantities from an order are ready to be dispatched.

**Free version features:**

* Manual order splitting from the WooCommerce order edit screen.
* Split all quantities of selected line items into a new child order.
* Split a custom quantity of an individual line item while keeping the remaining quantity in the original order.
* Proportional recalculation of item subtotals, taxes, and totals.
* Parent–child order relationship tracking with convenient links to related orders.
* Order notes documenting order-splitting activities.
* Child order status selection during manual splitting, including the default (inherit) option and available WooCommerce order statuses.
* HPOS compatibility using WooCommerce order APIs.
* Compatibility declaration for WooCommerce Cart and Checkout Blocks.

The free version is designed for administrators who need straightforward manual order splitting and partial quantity fulfillment.

= Need automated order splitting and advanced fulfillment features? Upgrade to Pro. =

**[Upgrade to SosWoo Smart Order Splitting & Partial Fulfillment Pro](https://soswoo.com/woocommerce-plugin/woocommerce-order-splitting-partial-fulfillment/)**

The Pro version is a standalone plugin and does not require the free version to be installed or activated. It includes the free version's manual splitting capabilities along with advanced order-splitting, shipping allocation, order-status, and shipment communication features.

**Key Features of SosWoo Smart Order Splitting & Partial Fulfillment Pro**

= 1. Automated WooCommerce Order Splitting =

Automatically divide newly placed WooCommerce orders into separate child orders based on predefined splitting rules immediately after checkout.

Enable one or more of the following rules:

* **Stock Status-Based Splitting:** Automatically separate products with different stock statuses, such as In Stock and On Backorder, allowing available products to be dispatched without waiting for backordered items.
* **Product Category-Based Splitting:** Separate products belonging to different product categories into individual child orders.
* **Shipping Class-Based Splitting:** Divide orders according to the shipping classes assigned to products, making it easier to manage products requiring different shipping arrangements.

Activate these rules individually or combine multiple rules according to your store's fulfillment requirements.

Automatic splitting rules are evaluated once per order after checkout, helping prevent accidental duplicate splitting when administrators subsequently update orders.

= 2. Manual Order Splitting & Partial Quantity Fulfillment =

Not every fulfillment situation can be handled through automatic rules. Sometimes, you need to dispatch only selected products or a specific quantity from an existing order.

SosWoo Smart Order Splitting Pro allows administrators to split orders manually directly from the WooCommerce order edit screen.

Available options include:

* **Split All:** Move the complete quantity of a selected line item into a new child order.
* **Custom Quantity Splitting:** Specify the exact quantity of an individual product to be moved into a child order.
* **Flexible Partial Fulfillment:** Split an order whenever required, even when automatic splitting rules are disabled.

For example, if a customer orders 10 units of a product and only 6 units are currently available, you can create a child order containing 6 units while retaining the remaining 4 units in the original order.

This provides greater flexibility when managing partial stock availability, staggered dispatches, and multiple shipment schedules.

= 3. Flexible Shipping Cost Allocation =

Shipping charges can become complicated when a single customer order is divided into multiple shipments.

The Pro plugin provides four shipping allocation methods for newly generated child orders:

* **Proportional by Item Subtotal Value:** Allocate shipping charges proportionally according to the subtotal value of the items in each child order.
* **Proportional by Item Quantity:** Distribute shipping charges according to the number of product units in each child order.
* **Flat Fee per Split Child Order:** Apply a predefined flat shipping fee to each newly created child order.
* **No Extra Split Shipping:** Do not add additional shipping charges to the child orders.

Choose the method that best suits your fulfillment requirements and take greater control over shipping cost allocation when orders are split.

= 4. Configurable Child Order Statuses =

Maintain better control over the order processing workflow by configuring the default status of newly generated child orders.

Available options include:

* Assign a default WooCommerce order status to newly created child orders, such as Processing or On Hold.
* Inherit the parent order's status for newly generated child orders.
* Override the order status individually when performing manual order splitting.

This flexibility allows store administrators to manage different fulfillment stages according to their operational requirements.

= 5. Individual Shipment Tracking for Parent and Child Orders =

Keep track of every shipment independently with the built-in Shipment Tracking functionality.

Each parent order and child order has its own Shipment Tracking section where administrators can enter:

* Carrier Name
* Tracking Number
* Tracking URL

Once a new tracking number is saved, the plugin records an order note and automatically sends a Shipment Tracking Update email to the customer's billing email address, provided the corresponding WooCommerce email notification is enabled.

Customers can receive separate tracking information for different shipments without having to contact your support team for updates.

= 6. Automated Customer Split Order Notifications =

Customer communication is important whenever an order is divided into multiple shipments.

The Pro plugin includes a dedicated **Split Order Notification** email that automatically informs customers when their original order has been divided into separate shipments.

Together with individual shipment tracking notifications, this helps customers understand that their purchase is being fulfilled through multiple orders.

Both notification types can be managed through the standard WooCommerce email settings.

= 7. Parent–Child Order Linking & Easy Administration =

Managing multiple shipments becomes easier when all related orders are properly connected.

Whenever an order is split, the plugin maintains the relationship between the original parent order and its newly generated child orders.

Administrators can:

* View parent and child order relationships directly in the WooCommerce Orders list.
* Access linked orders through the Smart Order Split Pro metabox on the order edit screen.
* Navigate between related orders using convenient one-click links.
* Review automatically generated order notes documenting splitting activities.

This organized order structure makes it easier to identify which products belong to each shipment and manage the fulfillment process efficiently.

= 8. Simple Settings & Standalone Plugin Architecture =

The Pro plugin provides a unified administration interface through:

* **Smart Order Split Pro → Settings**
* **Smart Order Split Pro → License / Updates**

Configure automatic splitting rules, shipping allocation methods, and default child order statuses from a single settings screen.

The Pro plugin is completely standalone. You do not need to install or activate a separate free version to use its features.

It is built with a clean PSR-4 architecture and is designed to work without modifying WooCommerce core tables.

= 9. HPOS & WooCommerce Cart and Checkout Blocks Compatibility =

Built for modern WooCommerce stores, SosWoo Smart Order Splitting & Partial Fulfillment Pro declares compatibility with:

* **WooCommerce High-Performance Order Storage (HPOS):** Supports WooCommerce's modern order storage architecture.
* **WooCommerce Cart & Checkout Blocks:** Declares compatibility with block-based cart and checkout experiences.

The plugin is designed to integrate with the existing WooCommerce order management environment.

= Upgrade to SosWoo Smart Order Splitting & Partial Fulfillment Pro =

Take control of complex order fulfillment with automated order splitting, flexible shipping cost allocation, configurable child order statuses, individual shipment tracking, and customer email notifications.

[Upgrade to the Pro Version on soswoo.com](https://soswoo.com/woocommerce-plugin/woocommerce-order-splitting-partial-fulfillment/)

== Screenshots ==

1. The Smart Order Split metabox on the WooCommerce order edit screen, showing the available item quantity, split quantity field, child order status selector, and split action.
2. The Smart Order Split metabox displaying the linked child order under the parent order after a successful split.
3. The WooCommerce Orders list showing the Split Info column, identifying parent and child orders.

== Installation ==

1. Upload the `soswoo-smart-order-splitting-partial-fulfillment` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Open any WooCommerce order and use the **Smart Order Split** metabox to split full or partial item quantities.

== Frequently Asked Questions ==

= How can I upgrade to the premium plugin? =

Visit the [SosWoo Smart Order Splitting & Partial Fulfillment Pro page](https://soswoo.com/woocommerce-plugin/woocommerce-order-splitting-partial-fulfillment/) on soswoo.com to review the Pro version and purchase an appropriate license.

= Do I need the free version installed to use the Pro version? =

No. The Pro version is a standalone plugin. You do not need to install or activate the free version alongside it.

= What additional features are included in the Pro version? =

The Pro version includes automated order splitting based on stock status, product categories, and shipping classes; manual full and partial quantity splitting; four shipping cost allocation methods; configurable child order statuses; individual shipment tracking; customer split order notifications; and parent–child order management features.

= Can I split a partial quantity of a line item? =

Yes. Enter a quantity up to the available item quantity in the **Smart Order Split** metabox to move that quantity into a child order while keeping the remaining quantity in the parent order.

= Can I split an entire line item into a child order? =

Yes. Enter the complete available quantity of the selected line item. The selected quantity will be moved into a new child order.

= Does this plugin support WooCommerce HPOS? =

Yes. The plugin uses WooCommerce CRUD APIs and `wc_get_orders()` and declares compatibility with High-Performance Order Storage (`custom_order_tables`).

= Is the plugin compatible with WooCommerce Cart and Checkout Blocks? =

The plugin declares compatibility with WooCommerce Cart and Checkout Blocks.

= Can I choose the status of a newly created child order? =

The free version lets you select the child order status directly in the **Smart Order Split** metabox when manually splitting an order. You can use the default (inherit) option or select an available WooCommerce order status. The Pro version also provides configurable child order status behavior for its advanced order-splitting workflows.

= Will splitting an order change the remaining quantity in the original order? =

Yes. When you split a partial quantity, the selected quantity is moved to the new child order and the remaining quantity stays in the original parent order. Item subtotals, taxes, and totals are recalculated proportionally.

= Where can I find the related parent and child orders? =

The plugin displays links to related parent and child orders in the **Smart Order Split** metabox on the WooCommerce order edit screen. The Pro version also provides parent–child order information in the WooCommerce Orders list.

= Where can I get support or learn more about the Pro version? =

Visit [soswoo.com](https://soswoo.com/) for plugin information, product details, and upgrade options.

== Changelog ==

= 1.0.0 =
* Initial release.
* Added manual full and partial order splitting.
* Added proportional item subtotal, tax, and total recalculation.
* Added parent–child order relationship tracking and order notes.
* Added configurable default child order status.
* Declared compatibility with WooCommerce HPOS and Cart/Checkout Blocks.

== Upgrade Notice ==

= 1.0.0 =
Initial release of SosWoo Smart Order Splitting & Partial Fulfillment.
