<?php
/**
 * Uninstall routine for SosWoo Smart Order Splitting & Partial Fulfillment.
 *
 * Removes plugin settings and user notice transients cleanly without deleting
 * customer orders or order audit metadata.
 *
 * @package SosWoo\SmartOrderSplitting
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'soswoo_sos_default_child_status' );

global $wpdb;

if ( isset( $wpdb ) && $wpdb instanceof wpdb ) {
	$soswoo_sos_like_pattern = $wpdb->esc_like( '_transient_soswoo_sos_notice_' ) . '%';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Wildcard cleanup of per-user notice transients during uninstall.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
			$soswoo_sos_like_pattern
		)
	);

	$soswoo_sos_timeout_pattern = $wpdb->esc_like( '_transient_timeout_soswoo_sos_notice_' ) . '%';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Wildcard cleanup of per-user notice transient timeouts during uninstall.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
			$soswoo_sos_timeout_pattern
		)
	);
}