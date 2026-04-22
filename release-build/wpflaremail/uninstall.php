<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package WP_FlareMail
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
	$wpdb->query( "DROP TABLE IF EXISTS " . $table_name ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

	// Delete plugin options
	delete_option( 'wpflaremail_settings_options' );
	delete_option( 'wpflaremail_do_activation_redirect' );
	delete_option( 'wpflaremail_subscribed_email' );
}

if ( is_multisite() ) {
	global $wpdb;

	// Delete network option
	delete_site_option( 'wpflaremail_network_options' );

	$blog_ids = $wpdb->get_col( "SELECT blog_id FROM {$wpdb->blogs}" );
	$original_blog_id = get_current_blog_id();

	foreach ( $blog_ids as $blog_id ) {
		switch_to_blog( $blog_id );
		wpflaremail_uninstall_site_data( $wpdb->prefix );
	}

	switch_to_blog( $original_blog_id );
} else {
	global $wpdb;
	wpflaremail_uninstall_site_data( $wpdb->prefix );
}
