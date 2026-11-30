<?php
/**
 * Uninstall: removes data only when the store owner opted in.
 *
 * @package Sim0_Hazard_Labels
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( 'yes' !== get_option( 'sim0hzl_remove_data', 'no' ) ) {
	return;
}

global $wpdb;

// Product hazard labels saved by this plugin. Data of the full Hazard Labels (CLP) extension uses other keys and is not touched.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time cleanup on uninstall.
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_sim0hzl_' ) . '%' ) );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time cleanup on uninstall.
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'sim0hzl_' ) . '%' ) );

wp_cache_flush();

// Per-user dismissal of the setup notice.
delete_metadata( 'user', 0, 'sim0hzl_dismissed_setup', '', true );
