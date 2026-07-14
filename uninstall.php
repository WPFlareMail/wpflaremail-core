<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package Flarepipe_Email
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Clean up a single site's data.
 *
 * @param string $prefix The table prefix for the database.
 */
function wpflaremail_uninstall_site_data( $prefix ) {
	global $wpdb;

	// Drop the log table
	$table_name = $prefix . 'wpflaremail_logs';
	$wpdb->query( "DROP TABLE IF EXISTS " . $table_name ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, PluginCheck.Security.DirectDB.UnescapedDBParameter -- removing the plugin's own custom table on uninstall; name is $wpdb->prefix based.

	// Delete plugin options. Shared/legacy keys keep their wpflaremail_ names (see
	// flarepipe-email-compat.php); the activation-redirect flag was migrated to the
	// flarepipe_email_ prefix, so remove both.
	delete_option( 'wpflaremail_settings_options' );
	delete_option( 'flarepipe_email_do_activation_redirect' );
	delete_option( 'wpflaremail_do_activation_redirect' );
	delete_option( 'wpflaremail_subscribed_email' );
	delete_option( 'wpflaremail_encryption_fallback_key' );
}

if ( is_multisite() ) {
	global $wpdb;

	// Delete network option
	delete_site_option( 'wpflaremail_network_options' );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-time enumeration of sites during uninstall.
	$wpflaremail_blog_ids = $wpdb->get_col( "SELECT blog_id FROM {$wpdb->blogs}" );
	$wpflaremail_original_blog_id = get_current_blog_id();

	foreach ( $wpflaremail_blog_ids as $wpflaremail_blog_id ) {
		switch_to_blog( $wpflaremail_blog_id );
		wpflaremail_uninstall_site_data( $wpdb->prefix );
	}

	switch_to_blog( $wpflaremail_original_blog_id );
} else {
	global $wpdb;
	wpflaremail_uninstall_site_data( $wpdb->prefix );
}
