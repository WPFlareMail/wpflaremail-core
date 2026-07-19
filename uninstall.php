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
function flarepipe_email_uninstall_site_data( $prefix ) {
	global $wpdb;

	// Drop the log table
	$table_name = $prefix . 'flarepipe_email_logs';
	$wpdb->query( "DROP TABLE IF EXISTS " . $table_name ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, PluginCheck.Security.DirectDB.UnescapedDBParameter -- removing the plugin's own custom table on uninstall; name is $wpdb->prefix based.

	// Delete plugin options.
	delete_option( 'flarepipe_email_settings_options' );
	delete_option( 'flarepipe_email_do_activation_redirect' );
	delete_option( 'flarepipe_email_subscribed_email' );
	delete_option( 'flarepipe_email_encryption_fallback_key' );
	delete_option( 'flarepipe_email_rename_migrated' );
}

if ( is_multisite() ) {
	global $wpdb;

	// Delete network option
	delete_site_option( 'flarepipe_email_network_options' );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-time enumeration of sites during uninstall.
	$flarepipe_email_blog_ids = $wpdb->get_col( "SELECT blog_id FROM {$wpdb->blogs}" );
	$flarepipe_email_original_blog_id = get_current_blog_id();

	foreach ( $flarepipe_email_blog_ids as $flarepipe_email_blog_id ) {
		switch_to_blog( $flarepipe_email_blog_id );
		flarepipe_email_uninstall_site_data( $wpdb->prefix );
	}

	switch_to_blog( $flarepipe_email_original_blog_id );
} else {
	global $wpdb;
	flarepipe_email_uninstall_site_data( $wpdb->prefix );
}
