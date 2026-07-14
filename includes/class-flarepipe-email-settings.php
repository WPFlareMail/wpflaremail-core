<?php

/**
 * Settings page handling for Flarepipe Email.
 *
 * @package Flarepipe_Email
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class Flarepipe_Email_Settings
 */
class Flarepipe_Email_Settings {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_page_access_denied', array( $this, 'redirect_legacy_admin_slugs' ) );
		add_action( 'admin_menu', array( $this, 'add_plugin_page' ), 10 );
		add_action( 'admin_init', array( $this, 'page_init' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
		add_action( 'admin_post_wpflaremail_export_logs', array( $this, 'export_logs_csv' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );
	}

	/**
	 * Redirects the pre-rename admin page slugs to their flarepipe-email-* names.
	 *
	 * The Settings and Email Logs pages moved from wpflaremail-settings /
	 * wpflaremail-logs to flarepipe-email-settings / flarepipe-email-logs. This
	 * keeps existing bookmarks and any older Flarepipe Email Pro (which deep-links
	 * the legacy slugs) working by 302-ing them to the new pages, preserving any
	 * extra query args such as &migration=true.
	 *
	 * @return void
	 */
	public function redirect_legacy_admin_slugs() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only slug check that only issues a same-site redirect.
		if ( empty( $_GET['page'] ) ) {
			return;
		}

		$map = array(
			'wpflaremail-settings' => 'flarepipe-email-settings',
			'wpflaremail-logs'     => 'flarepipe-email-logs',
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = sanitize_text_field( wp_unslash( $_GET['page'] ) );
		if ( ! isset( $map[ $page ] ) ) {
			return;
		}

		$args = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		foreach ( wp_unslash( $_GET ) as $key => $value ) {
			if ( is_scalar( $value ) ) {
				$args[ sanitize_key( $key ) ] = sanitize_text_field( $value );
			}
		}
		$args['page'] = $map[ $page ];

		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	public function register_dashboard_widget() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		wp_add_dashboard_widget(
			'wpflaremail_recent_emails',
			esc_html__( 'Flarepipe Email: Recent Emails', 'flarepipe-email' ),
			array( $this, 'render_dashboard_widget' )
		);
	}

	public function render_dashboard_widget() {
		global $wpdb;
		$table_name = Flarepipe_Email_Logger::get_table_name();
		$logs = $wpdb->get_results( "SELECT time_sent, recipient, subject, status FROM `$table_name` ORDER BY id DESC LIMIT 5", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- reading the plugin's own custom log table; name is $wpdb->prefix based.

		if ( empty( $logs ) ) {
			echo '<p>' . esc_html__( 'No emails logged yet. Once WordPress sends its first email through Cloudflare, it will show up here.', 'flarepipe-email' ) . '</p>';
			echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=flarepipe-email-settings' ) ) . '">' . esc_html__( 'Configure Flarepipe Email', 'flarepipe-email' ) . '</a></p>';
			return;
		}

		echo '<table style="width:100%;border-collapse:collapse;font-size:13px;">';
		echo '<thead><tr>';
		echo '<th style="text-align:left;padding:4px 8px 4px 0;border-bottom:1px solid #e2e8f0;">' . esc_html__( 'Recipient', 'flarepipe-email' ) . '</th>';
		echo '<th style="text-align:left;padding:4px 8px;border-bottom:1px solid #e2e8f0;">' . esc_html__( 'Sent', 'flarepipe-email' ) . '</th>';
		echo '<th style="text-align:right;padding:4px 0 4px 8px;border-bottom:1px solid #e2e8f0;">' . esc_html__( 'Status', 'flarepipe-email' ) . '</th>';
		echo '</tr></thead><tbody>';
		foreach ( $logs as $log ) {
			$is_sent = ( 'sent' === $log['status'] );
			$badge_color = $is_sent ? '#15803d' : '#b91c1c';
			$badge_bg = $is_sent ? '#f0fdf4' : '#fef2f2';
			echo '<tr>';
			echo '<td style="padding:6px 8px 6px 0;border-bottom:1px solid #f1f5f9;" title="' . esc_attr( $log['subject'] ) . '">' . esc_html( $log['recipient'] ) . '</td>';
			echo '<td style="padding:6px 8px;border-bottom:1px solid #f1f5f9;color:#64748b;">' . esc_html( mysql2date( 'M j, H:i', $log['time_sent'] ) ) . '</td>';
			echo '<td style="padding:6px 0 6px 8px;border-bottom:1px solid #f1f5f9;text-align:right;"><span style="background:' . esc_attr( $badge_bg ) . ';color:' . esc_attr( $badge_color ) . ';font-weight:600;font-size:11px;padding:2px 8px;border-radius:9999px;">' . esc_html( ucfirst( $log['status'] ) ) . '</span></td>';
			echo '</tr>';
		}
		echo '</tbody></table>';
		echo '<p style="margin-bottom:0;"><a href="' . esc_url( admin_url( 'admin.php?page=flarepipe-email-logs' ) ) . '">' . esc_html__( 'View all email logs', 'flarepipe-email' ) . ' &rarr;</a></p>';
	}

	public function register_rest_routes() {
		$namespace = 'wpflaremail/v1';

		register_rest_route( $namespace, '/test-email', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'rest_test_email' ),
			'permission_callback' => function() { return current_user_can( 'manage_options' ); }
		) );

		register_rest_route( $namespace, '/save-settings', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'rest_save_settings' ),
			'permission_callback' => function() { return current_user_can( 'manage_options' ); }
		) );

		register_rest_route( $namespace, '/search-logs', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'rest_search_logs' ),
			'permission_callback' => function() { return current_user_can( 'manage_options' ); }
		) );
	}


	public function rest_save_settings( WP_REST_Request $request ) {
		$opts = get_option( 'wpflaremail_settings_options', array() );
		$opts['domain'] = sanitize_text_field( $request->get_param('domain') );

		// Credentials managed via wp-config.php constants are never written to the database.
		$account_id_from_constant = ( defined( 'FLAREPIPE_CF_ACCOUNT_ID' ) && FLAREPIPE_CF_ACCOUNT_ID )
			|| ( defined( 'WPFLAREMAIL_CF_ACCOUNT_ID' ) && WPFLAREMAIL_CF_ACCOUNT_ID );
		if ( ! $account_id_from_constant ) {
			$opts['account_id'] = sanitize_text_field( $request->get_param('account_id') );
		}

		if ( ! flarepipe_email_get_token_constant() ) {
			$posted_token = sanitize_text_field( $request->get_param('api_token') );
			if ( '***************' !== $posted_token && '' !== $posted_token ) {
				$opts['api_token'] = flarepipe_email_encrypt( $posted_token );
			}
		}

		update_option( 'wpflaremail_settings_options', $opts );
		return rest_ensure_response( array( 'success' => true ) );
	}

	public function export_logs_csv() {
		check_admin_referer( 'wpflaremail_export_logs' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'flarepipe-email' ) );
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 'wpflaremail_logs';
		$logs = $wpdb->get_results( "SELECT * FROM $table_name ORDER BY id DESC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- exporting the plugin's own custom log table; name is $wpdb->prefix based.

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=wpflaremail_logs_' . gmdate( 'Y-m-d' ) . '.csv' );

		// Streaming a CSV download to php://output, not writing to the filesystem, so WP_Filesystem does not apply.
		// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fopen, WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		$output = fopen( 'php://output', 'w' );
		// Write headers
		fputcsv( $output, array( 'ID', 'Time Sent', 'Recipient', 'Subject', 'Status', 'Message ID', 'Error Message' ) );

		if ( ! empty( $logs ) ) {
			foreach ( $logs as $log ) {
				fputcsv( $output, array(
					$log['id'],
					$log['time_sent'],
					$log['recipient'],
					$log['subject'],
					$log['status'],
					$log['cf_message_id'],
					$log['error_message'],
				) );
			}
		}
		fclose( $output );
		// phpcs:enable
		exit;
	}

	public function rest_search_logs( WP_REST_Request $request ) {
		$_REQUEST['s'] = $request->get_param('s');
		if ( $request->get_param('view') ) {
			$_REQUEST['view'] = $request->get_param('view');
		}
		$_REQUEST['action'] = 'wpflaremail_search_logs';
		require_once plugin_dir_path( __FILE__ ) . '../admin/views/logs.php';
		exit;
	}

	public function add_plugin_page() {
		$menu_title = esc_html__( 'Flarepipe Email', 'flarepipe-email' );
		if ( class_exists( 'WP_FlareMail_License_Manager' ) && (new WP_FlareMail_License_Manager())->is_valid() ) {
			$menu_title .= ' <span style="background:#fb9002;color:#fff;font-size:9px;padding:2px 4px;border-radius:3px;vertical-align:middle;margin-left:4px;font-weight:600;">PRO</span>';
		}

		add_menu_page(
			esc_html__( 'Flarepipe Email Settings', 'flarepipe-email' ), 
			$menu_title, 
			'manage_options', 
			'flarepipe-email-settings', 
			array( $this, 'create_admin_page' ),
			'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxNjMuMjkgMTY2LjE1IiBmaWxsPSJibGFjayI+PHBhdGggZD0iTTgwLjc2LDkyLjRzNTAuMjEtNTkuMzksNTEuMDUtNjAuMjMuOTItMS43OS4zNS0yLjM3LTEuNTktLjc2LTIuNjUuMDgtNjYuMzMsNTIuMDUtNjYuMzMsNTIuMDVsLTU4LjU1LTEyLjk4cy00LjAzLS42NS00LjU4LTQuMjQsMy4zNS01LjIyLDMuMzUtNS4yMkw5My4zMywyNC40OCwxNTYuMTguMjFzMi42OC0uOTEsNS4zMSwxLjA4LDEuNTksNi4wMiwxLjU5LDYuMDJsLTQwLjAzLDE0MC42NHMtLjk1LDQuNjUtNC41LDQuNjUtNS42Mi0zLjMzLTUuNjItMy4zM2wtMzIuMTctNTYuODZaIi8+PHBhdGggZD0iTTQ5LjY1LDE0NC41MmMtMTEuMDcsMTAuMTktMjQuMSwxNi44OC0zOS42MiwyMS42My40My0xNy41Nyw4LjAxLTMzLDE3Ljg0LTQ3LjM1LTYuMzQuOTctMTEuMTIsMi41LTE3LjM5LDQuNTYsNi43OS0yMi4wNSwyNS45My0zNS45OSw0Ny41NS0yOC4xOCw1LjI1LDEuOSwxMC42MSw0LjU3LDEzLjc1LDkuNDgsMTIuNzQsMTkuOTYsMy40Miw0NC40OS0xOC43LDU0LjI5bC45Ny0xNy4xOWMtMS4zLjE5LTIuNzMsMS4yMy00LjM5LDIuNzZaIi8+PC9zdmc+',
			85
		);

		$options = get_option( 'wpflaremail_settings_options' );
		$has_token = ! empty( $options['api_token'] ) || flarepipe_email_get_token_constant();
		if ( ! $has_token || empty( $options['domain'] ) ) {
			// Rename the default top-level duplicate submenu
			add_submenu_page(
				'flarepipe-email-settings',
				esc_html__( 'Onboarding', 'flarepipe-email' ),
				esc_html__( 'Onboarding', 'flarepipe-email' ),
				'manage_options',
				'flarepipe-email-settings',
				array( $this, 'create_admin_page' )
			);
			return; // Stop rendering the rest of the submenus
		}

		add_submenu_page(
			'flarepipe-email-settings',
			esc_html__( 'Settings', 'flarepipe-email' ),
			esc_html__( 'Settings', 'flarepipe-email' ),
			'manage_options',
			'flarepipe-email-settings',
			array( $this, 'create_admin_page' )
		);

		add_submenu_page(
			'flarepipe-email-settings',
			esc_html__( 'Email Logs', 'flarepipe-email' ),
			esc_html__( 'Email Logs', 'flarepipe-email' ),
			'manage_options',
			'flarepipe-email-logs',
			array( $this, 'create_logs_page' )
		);

	}

	public function create_admin_page() {
		$options = get_option( 'wpflaremail_settings_options' );
		if ( empty( $options['api_token'] ) && ! flarepipe_email_get_token_constant() && empty( $options['domain'] ) ) {
			require_once FLAREPIPE_EMAIL_PLUGIN_DIR . 'admin/views/onboarding.php';
		} else {
			require_once FLAREPIPE_EMAIL_PLUGIN_DIR . 'admin/views/settings.php';
		}
	}

	public function create_logs_page() {
		require_once FLAREPIPE_EMAIL_PLUGIN_DIR . 'admin/views/logs.php';
	}

	public function page_init() {
		register_setting(
			'wpflaremail_option_group',
			'wpflaremail_settings_options',
			array( $this, 'sanitize_options' )
		);

		add_settings_section(
			'wpflaremail_setting_section',
			esc_html__( 'API Configuration', 'flarepipe-email' ),
			array( $this, 'section_info' ),
			'flarepipe-email-settings'
		);

		add_settings_field(
			'api_token',
			esc_html__( 'Cloudflare API Token', 'flarepipe-email' ),
			array( $this, 'api_token_callback' ),
			'flarepipe-email-settings',
			'wpflaremail_setting_section'
		);

		add_settings_field(
			'account_id',
			esc_html__( 'Cloudflare Account ID', 'flarepipe-email' ),
			array( $this, 'account_id_callback' ),
			'flarepipe-email-settings',
			'wpflaremail_setting_section'
		);

		add_settings_field(
			'domain',
			esc_html__( 'Domain Name', 'flarepipe-email' ),
			array( $this, 'domain_callback' ),
			'flarepipe-email-settings',
			'wpflaremail_setting_section'
		);

		add_settings_field(
			'enable_local_logging',
			esc_html__( 'Enable Local Logging', 'flarepipe-email' ),
			array( $this, 'local_logging_callback' ),
			'flarepipe-email-settings',
			'wpflaremail_setting_section'
		);

		add_settings_field(
			'from_email',
			esc_html__( 'Force From Email', 'flarepipe-email' ),
			array( $this, 'from_email_callback' ),
			'flarepipe-email-settings',
			'wpflaremail_setting_section'
		);

		add_settings_field(
			'from_name',
			esc_html__( 'Force From Name', 'flarepipe-email' ),
			array( $this, 'from_name_callback' ),
			'flarepipe-email-settings',
			'wpflaremail_setting_section'
		);
	}

	public function section_info() {
		echo '<p style="color: #475569; font-size: 14px;">' . esc_html__( 'Enter your Flarepipe Email settings below. Ensure your Cloudflare API Token has permissions to send email for the chosen zone.', 'flarepipe-email' ) . '</p>';
	}

	public function sanitize_options( $input ) {
		$sanitized = get_option( 'wpflaremail_settings_options', array() );
		
		if ( isset( $input['api_token'] ) && ! flarepipe_email_get_token_constant() ) {
			$posted_token = sanitize_text_field( $input['api_token'] );
			if ( '***************' !== $posted_token && '' !== $posted_token ) {
				$sanitized['api_token'] = flarepipe_email_encrypt( $posted_token );
			}
		}
		if ( isset( $input['account_id'] ) && ! ( defined( 'WPFLAREMAIL_CF_ACCOUNT_ID' ) && WPFLAREMAIL_CF_ACCOUNT_ID ) ) {
			$sanitized['account_id'] = sanitize_text_field( wp_unslash( $input['account_id'] ) );
		}
		if ( isset( $input['domain'] ) ) {
			$sanitized['domain'] = sanitize_text_field( $input['domain'] );
		}

		$sanitized['enable_local_logging'] = isset( $input['enable_local_logging'] ) ? '1' : '0';

		if ( isset( $input['from_email'] ) ) {
			$sanitized['from_email'] = sanitize_email( $input['from_email'] );
		}
		if ( isset( $input['from_name'] ) ) {
			$sanitized['from_name'] = sanitize_text_field( $input['from_name'] );
		}
		return apply_filters( 'wpflaremail_sanitize_options', $sanitized, $input );
	}

	public function api_token_callback() {
		if ( flarepipe_email_get_token_constant() ) {
			echo '<input type="password" id="api_token_display" value="" class="regular-text" style="background-color: #f1f5f9; border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);" disabled placeholder="Configured securely in wp-config.php" />';
			echo '<p class="description">Your API Token is currently managed securely via your <code>wp-config.php</code> file.</p>';
			return;
		}

		$options = get_option( 'wpflaremail_settings_options' );
		$has_token = ! empty( $options['api_token'] );

		if ( $has_token ) {
			echo '<div id="wpf_api_token_locked_wrap" style="display:flex; gap:10px; align-items:center;">';
			echo '<input type="text" id="api_token_display" value="ENCRYPTED" class="regular-text" style="background-color:#f8fafc; border-radius:6px; border:1px solid #cbd5e1; color:#64748b; font-weight:600; cursor:not-allowed;" disabled />';
			echo '<button type="button" id="wpf_unlock_token_btn" class="button button-secondary" style="display:inline-flex; align-items:center; gap:6px;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg> Update Token</button>';
			echo '</div>';
			echo '<div id="wpf_api_token_unlocked_wrap" style="display:none; align-items:center; gap:10px;">';
			echo '<input type="password" id="api_token" name="wpflaremail_settings_options[api_token]" value="" class="regular-text" style="border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);" placeholder="Paste new API Token..." />';
			echo '<button type="button" id="wpf_cancel_token_btn" class="button button-link" style="color:#d63638; text-decoration:none;">Cancel</button>';
			echo '</div>';
		} else {
			echo '<input type="password" id="api_token" name="wpflaremail_settings_options[api_token]" value="" class="regular-text" style="border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);" />';
		}

		echo '<p class="description">Need an API Token? <a href="https://flarepipe.com/email/docs/cloudflare-setup" target="_blank" style="color:#025483;text-decoration:none;font-weight:600;">Follow the quick setup guide</a>.</p>';
	}

	public function account_id_callback() {
		if ( defined( 'WPFLAREMAIL_CF_ACCOUNT_ID' ) && WPFLAREMAIL_CF_ACCOUNT_ID ) {
			echo '<input type="text" id="account_id_display" value="" class="regular-text" style="background-color: #f1f5f9; border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);" disabled placeholder="Configured securely in wp-config.php" />';
			echo '<p class="description">Your Account ID is currently managed securely via your <code>wp-config.php</code> file.</p>';
			return;
		}

		$options = get_option( 'wpflaremail_settings_options' );
		printf(
			'<input type="text" id="account_id" name="wpflaremail_settings_options[account_id]" value="%s" class="regular-text" style="border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);" />',
			isset( $options['account_id'] ) ? esc_attr( $options['account_id']) : ''
		);
        echo '<p class="description">Where is my Account ID? <a href="https://flarepipe.com/email/docs/cloudflare-setup" target="_blank" style="color:#025483;text-decoration:none;font-weight:600;">Find it here</a>.</p>';
	}

	public function domain_callback() {
		$options = get_option( 'wpflaremail_settings_options' );
		printf(
			'<input type="text" id="domain" name="wpflaremail_settings_options[domain]" value="%s" class="regular-text" style="border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);" />',
			isset( $options['domain'] ) ? esc_attr( $options['domain'] ) : ''
		);
		echo '<p class="description"><a href="https://flarepipe.com/email/docs/cloudflare-setup" target="_blank" style="color: #64748b; text-decoration: none;">Need to configure Cloudflare Email Routing first?</a></p>';
	}

	public function local_logging_callback() {
		$options = get_option( 'wpflaremail_settings_options' );
		$is_enabled = ! isset( $options['enable_local_logging'] ) || '1' === $options['enable_local_logging']; // Default true
		$retention = Flarepipe_Email_Logger::get_retention_limit();
		$label     = $retention > 0
			/* translators: %d: number of log entries kept. */
			? sprintf( __( 'Store the most recent %d emails in the local WordPress database.', 'flarepipe-email' ), $retention )
			: __( 'Store sent emails in the local WordPress database.', 'flarepipe-email' );
		printf(
			'<label for="enable_local_logging"><input type="checkbox" id="enable_local_logging" name="wpflaremail_settings_options[enable_local_logging]" value="1" %s /> %s</label>',
			checked( $is_enabled, true, false ),
			esc_html( $label )
		);
		echo '<p class="description">Recommended. Disable this only if you exclusively want to rely on Cloudflare GraphQL for logs.</p>';
	}

	public function from_email_callback() {
		$options = get_option( 'wpflaremail_settings_options' );
		printf(
			'<input type="email" id="from_email" name="wpflaremail_settings_options[from_email]" value="%s" placeholder="e.g. notifications@yourdomain.com" class="regular-text" style="border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);" />',
			isset( $options['from_email'] ) ? esc_attr( $options['from_email']) : ''
		);
		echo '<p class="description">Optional. Overwrites the native WordPress default sending address with a specific global sender.</p>';
	}

	public function from_name_callback() {
		$options = get_option( 'wpflaremail_settings_options' );
		printf(
			'<input type="text" id="from_name" name="wpflaremail_settings_options[from_name]" value="%s" placeholder="e.g. ' . esc_attr( get_bloginfo( 'name' ) ) . '" class="regular-text" style="border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);" />',
			isset( $options['from_name'] ) ? esc_attr( $options['from_name']) : ''
		);
		echo '<p class="description">Optional. The sender name to display across all outbound emails.</p>';
	}

	public function rest_test_email( WP_REST_Request $request ) {
		$email = $request->get_param('email') ? sanitize_email( wp_unslash( $request->get_param('email') ) ) : '';
		$is_html = $request->get_param('is_html') ? absint( $request->get_param('is_html') ) : 0;
		
		if ( ! is_email( $email ) ) {
			return new WP_REST_Response( array( 'success' => false, 'data' => __( 'Invalid email address.', 'flarepipe-email' ) ), 200 );
		}

		if ( $is_html ) {
			add_filter( 'wp_mail_content_type', function() { return 'text/html'; } );
			$message = '<h1>It Works!</h1><p>This is a <strong>HTML test email</strong> sent securely via Flarepipe Email & Cloudflare Email Services.</p>';
		} else {
			$message = __( 'This is a plaintext test email sent securely via Flarepipe Email & Cloudflare Email Services.', 'flarepipe-email' );
		}

		// Use wp_mail to trigger our hook
		$result = wp_mail( 
			$email, 
			__( 'Test Email from Flarepipe Email', 'flarepipe-email' ), 
			$message 
		);

		if ( $result ) {
			return new WP_REST_Response( array( 'success' => true, 'data' => __( 'Test email sent successfully! Check your logs to verify.', 'flarepipe-email' ) ), 200 );
		} else {
			return new WP_REST_Response( array( 'success' => false, 'data' => __( 'Failed to send test email. Check your logs for details.', 'flarepipe-email' ) ), 200 );
		}
	}
}

// Legacy class alias for an older Flarepipe Email Pro (WPFlareMail Pro).
class_alias( 'Flarepipe_Email_Settings', 'WP_FlareMail_Settings' );
