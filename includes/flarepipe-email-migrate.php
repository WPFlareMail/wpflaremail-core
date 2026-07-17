<?php
/**
 * One-time migration of data stored under the plugin's pre-rename names.
 *
 * Everything the plugin declares is now prefixed flarepipe_email_ / Flarepipe_Email_.
 * Installs that ran an earlier version still hold their data under the old
 * wpflaremail_ names, so the values are moved across once, in place.
 *
 * The encryption fallback key is copied rather than regenerated: it is the key
 * material stored Cloudflare API tokens were encrypted with, so a fresh key
 * would make every stored token undecryptable.
 *
 * @package Flarepipe_Email
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Site options that moved to the flarepipe_email_ prefix, old name => new name.
 *
 * @return array<string, string>
 */
function flarepipe_email_migrated_options() {
	return array(
		'wpflaremail_settings_options'         => 'flarepipe_email_settings_options',
		'wpflaremail_license_status'           => 'flarepipe_email_license_status',
		'wpflaremail_license_tier'             => 'flarepipe_email_license_tier',
		'wpflaremail_pro_routing_rules'        => 'flarepipe_email_pro_routing_rules',
		'wpflaremail_subscribed_email'         => 'flarepipe_email_subscribed_email',
		'wpflaremail_encryption_fallback_key'  => 'flarepipe_email_encryption_fallback_key',
		'wpflaremail_do_activation_redirect'   => 'flarepipe_email_do_activation_redirect',
	);
}

/**
 * Network options that moved to the flarepipe_email_ prefix, old name => new name.
 *
 * @return array<string, string>
 */
function flarepipe_email_migrated_site_options() {
	return array(
		'wpflaremail_network_options'  => 'flarepipe_email_network_options',
		'wpflaremail_network_settings' => 'flarepipe_email_network_settings',
	);
}

/**
 * Custom tables that moved to the flarepipe_email_ prefix, old suffix => new suffix.
 *
 * The queue and suppression tables belong to Pro but are renamed here so a single
 * pass covers the whole install regardless of which plugin loads first.
 *
 * @return array<string, string>
 */
function flarepipe_email_migrated_tables() {
	return array(
		'wpflaremail_logs'        => 'flarepipe_email_logs',
		'wpflaremail_queue'       => 'flarepipe_email_queue',
		'wpflaremail_suppression' => 'flarepipe_email_suppression',
	);
}

/**
 * Scheduled events that were renamed. Their replacements are re-registered by the
 * code that owns them; the old entries are only unscheduled so they do not linger
 * in the cron array firing a hook nothing listens to.
 *
 * @return string[]
 */
function flarepipe_email_migrated_cron_hooks() {
	return array( 'wpflaremail_archive_logs', 'wpflaremail_retry_worker' );
}

/**
 * Move this site's data onto the renamed options, tables and cron hooks.
 *
 * Idempotent and safe to call on every load: it short-circuits on a version
 * marker, only copies a legacy value when the new key is absent, and only
 * renames a table when the old one exists and the new one does not.
 *
 * @return void
 */
function flarepipe_email_migrate() {
	if ( get_option( 'flarepipe_email_rename_migrated' ) ) {
		return;
	}

	global $wpdb;

	foreach ( flarepipe_email_migrated_options() as $old_key => $new_key ) {
		$legacy = get_option( $old_key, null );
		if ( null === $legacy ) {
			continue;
		}
		if ( false === get_option( $new_key, false ) ) {
			update_option( $new_key, $legacy );
		}
		delete_option( $old_key );
	}

	if ( is_multisite() ) {
		foreach ( flarepipe_email_migrated_site_options() as $old_key => $new_key ) {
			$legacy = get_site_option( $old_key, null );
			if ( null === $legacy ) {
				continue;
			}
			if ( false === get_site_option( $new_key, false ) ) {
				update_site_option( $new_key, $legacy );
			}
			delete_site_option( $old_key );
		}
	}

	foreach ( flarepipe_email_migrated_tables() as $old_suffix => $new_suffix ) {
		$old_table = $wpdb->prefix . $old_suffix;
		$new_table = $wpdb->prefix . $new_suffix;

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- checking for the plugin's own custom table; names are $wpdb->prefix based.
		$old_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $old_table ) ) === $old_table;
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- as above.
		$new_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $new_table ) ) === $new_table;

		if ( $old_exists && ! $new_exists ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, PluginCheck.Security.DirectDB.UnescapedDBParameter -- renaming the plugin's own custom table; names are $wpdb->prefix based, not user input.
			$wpdb->query( "RENAME TABLE `$old_table` TO `$new_table`" );
		}
	}

	foreach ( flarepipe_email_migrated_cron_hooks() as $hook ) {
		wp_clear_scheduled_hook( $hook );
	}

	update_option( 'flarepipe_email_rename_migrated', FLAREPIPE_EMAIL_VERSION );
}
