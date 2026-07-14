<?php
/**
 * Log handling for Flarepipe Email.
 *
 * The custom log table name (wpflaremail_logs) intentionally keeps its original
 * name: it holds existing log rows and is shared with the Pro plugin's log views.
 *
 * @package Flarepipe_Email
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class Flarepipe_Email_Logger
 */
class Flarepipe_Email_Logger {

	/**
	 * Get the log table name.
	 *
	 * @return string The table name.
	 */
	public static function get_table_name() {
		global $wpdb;
		return $wpdb->prefix . 'wpflaremail_logs';
	}

	/**
	 * Create the log table on activation.
	 */
	public static function create_log_table() {
		global $wpdb;

		$table_name      = self::get_table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE $table_name (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			time_sent datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
			recipient varchar(255) NOT NULL,
			subject text NOT NULL,
			status varchar(50) NOT NULL,
			cf_message_id varchar(100) DEFAULT '' NOT NULL,
			error_message text,
			PRIMARY KEY  (id)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Insert a new log entry.
	 *
	 * @param string $recipient     The recipient email address.
	 * @param string $subject       The email subject.
	 * @param string $status        The status of the email ('sent' or 'failed').
	 * @param string $cf_message_id The Cloudflare message ID (optional).
	 * @param string $error_message The error message (optional).
	 */
	public static function insert_log( $recipient, $subject, $status, $cf_message_id = '', $error_message = '' ) {
		$options = get_option( 'wpflaremail_settings_options', array() );
		if ( isset( $options['enable_local_logging'] ) && '0' === $options['enable_local_logging'] ) {
			return; // Local DB caching deliberately disabled by user.
		}

		global $wpdb;
		$table_name = self::get_table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- writing to the plugin's own custom log table.
		$wpdb->insert(
			$table_name,
			array(
				'time_sent'     => current_time( 'mysql' ),
				'recipient'     => $recipient,
				'subject'       => $subject,
				'status'        => $status,
				'cf_message_id' => $cf_message_id,
				'error_message' => $error_message,
			),
			array(
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
			)
		);

		// Prune old entries so the log table does not grow unbounded.
		self::cleanup_logs();
	}

	/**
	 * Returns the number of log entries to retain.
	 *
	 * Filter `flarepipe_email_log_retention_limit` to change it; return 0 or a
	 * negative number to disable pruning entirely. The legacy
	 * `wpflaremail_log_retention_limit` filter is still applied for compatibility.
	 *
	 * @return int
	 */
	public static function get_retention_limit() {
		// Fire the legacy filter first, then the current one, so both are honored.
		$limit = apply_filters( 'wpflaremail_log_retention_limit', 100 );
		return (int) apply_filters( 'flarepipe_email_log_retention_limit', $limit );
	}

	/**
	 * Clean up old logs.
	 */
	private static function cleanup_logs() {
		global $wpdb;
		$table_name = self::get_table_name();

		$retention = self::get_retention_limit();
		if ( $retention < 1 ) {
			return; // Pruning disabled via the wpflaremail_log_retention_limit filter.
		}

		$count = $wpdb->get_var( "SELECT COUNT(*) FROM $table_name" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- counting rows in the plugin's own custom table; name is $wpdb->prefix based.
		if ( $count > $retention ) {
			$limit = $count - $retention;
			// Delete oldest entries.
			$wpdb->query( $wpdb->prepare( "DELETE FROM $table_name ORDER BY id ASC LIMIT %d", $limit ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- pruning the plugin's own custom table.
		}
	}
}

// Legacy class alias so an older Flarepipe Email Pro (WPFlareMail Pro) keeps resolving.
class_alias( 'Flarepipe_Email_Logger', 'WP_FlareMail_Logger' );
