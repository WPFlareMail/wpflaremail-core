<?php

/**
 * Settings page handling for WPFlareMail.
 *
 * @package WP_FlareMail
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class WP_FlareMail_Settings
 */
class WP_FlareMail_Settings {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_plugin_page' ), 10 );
		add_action( 'admin_init', array( $this, 'page_init' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
		add_action( 'admin_post_wpflaremail_export_logs', array( $this, 'export_logs_csv' ) );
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

		register_rest_route( $namespace, '/subscribe', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'rest_subscribe' ),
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
		$opts['account_id'] = sanitize_text_field( $request->get_param('account_id') );
		
		$posted_token = sanitize_text_field( $request->get_param('api_token') );
		if ( '***************' !== $posted_token && '' !== $posted_token ) {
			$opts['api_token'] = wpflaremail_encrypt( $posted_token );
		}
		
		update_option( 'wpflaremail_settings_options', $opts );
		return rest_ensure_response( array( 'success' => true ) );
	}

	public function rest_subscribe( WP_REST_Request $request ) {
		$email = sanitize_email( $request->get_param('email') );
		update_option( 'wpflaremail_subscribed_email', $email );
		return rest_ensure_response( array( 'success' => true ) );
	}

	public function export_logs_csv() {
		check_admin_referer( 'wpflaremail_export_logs' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Permission denied.' );
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 'wpflaremail_logs';
		$logs = $wpdb->get_results( "SELECT * FROM $table_name ORDER BY id DESC", ARRAY_A );

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=wpflaremail_logs_' . gmdate( 'Y-m-d' ) . '.csv' );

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
		$menu_title = esc_html__( 'WPFlareMail', 'wpflaremail' );
		if ( class_exists( 'WP_FlareMail_License_Manager' ) && (new WP_FlareMail_License_Manager())->is_valid() ) {
			$menu_title .= ' <span style="background:#fb9002;color:#fff;font-size:9px;padding:2px 4px;border-radius:3px;vertical-align:middle;margin-left:4px;font-weight:600;">PRO</span>';
		}

		add_menu_page(
			esc_html__( 'WPFlareMail Settings', 'wpflaremail' ), 
			$menu_title, 
			'manage_options', 
			'wpflaremail-settings', 
			array( $this, 'create_admin_page' ),
			'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxNjMuMjkgMTY2LjE1IiBmaWxsPSJibGFjayI+PHBhdGggZD0iTTgwLjc2LDkyLjRzNTAuMjEtNTkuMzksNTEuMDUtNjAuMjMuOTItMS43OS4zNS0yLjM3LTEuNTktLjc2LTIuNjUuMDgtNjYuMzMsNTIuMDUtNjYuMzMsNTIuMDVsLTU4LjU1LTEyLjk4cy00LjAzLS42NS00LjU4LTQuMjQsMy4zNS01LjIyLDMuMzUtNS4yMkw5My4zMywyNC40OCwxNTYuMTguMjFzMi42OC0uOTEsNS4zMSwxLjA4LDEuNTksNi4wMiwxLjU5LDYuMDJsLTQwLjAzLDE0MC42NHMtLjk1LDQuNjUtNC41LDQuNjUtNS42Mi0zLjMzLTUuNjItMy4zM2wtMzIuMTctNTYuODZaIi8+PHBhdGggZD0iTTQ5LjY1LDE0NC41MmMtMTEuMDcsMTAuMTktMjQuMSwxNi44OC0zOS42MiwyMS42My40My0xNy41Nyw4LjAxLTMzLDE3Ljg0LTQ3LjM1LTYuMzQuOTctMTEuMTIsMi41LTE3LjM5LDQuNTYsNi43OS0yMi4wNSwyNS45My0zNS45OSw0Ny41NS0yOC4xOCw1LjI1LDEuOSwxMC42MSw0LjU3LDEzLjc1LDkuNDgsMTIuNzQsMTkuOTYsMy40Miw0NC40OS0xOC43LDU0LjI5bC45Ny0xNy4xOWMtMS4zLjE5LTIuNzMsMS4yMy00LjM5LDIuNzZaIi8+PC9zdmc+',
			85
		);

		$options = get_option( 'wpflaremail_settings_options' );
		if ( empty( $options['api_token'] ) || empty( $options['domain'] ) ) {
			// Rename the default top-level duplicate submenu
			add_submenu_page(
				'wpflaremail-settings',
				esc_html__( 'Onboarding', 'wpflaremail' ),
				esc_html__( 'Onboarding', 'wpflaremail' ),
				'manage_options',
				'wpflaremail-settings',
				array( $this, 'create_admin_page' )
			);
			return; // Stop rendering the rest of the submenus
		}

		add_submenu_page(
			'wpflaremail-settings',
			esc_html__( 'Settings', 'wpflaremail' ),
			esc_html__( 'Settings', 'wpflaremail' ),
			'manage_options',
			'wpflaremail-settings',
			array( $this, 'create_admin_page' )
		);

		add_submenu_page(
			'wpflaremail-settings',
			esc_html__( 'Email Logs', 'wpflaremail' ),
			esc_html__( 'Email Logs', 'wpflaremail' ),
			'manage_options',
			'wpflaremail-logs',
			array( $this, 'create_logs_page' )
		);

	}

	public function create_admin_page() {
		$options = get_option( 'wpflaremail_settings_options' );
		if ( empty( $options['api_token'] ) && empty( $options['domain'] ) ) {
			require_once WPFLAREMAIL_PLUGIN_DIR . 'admin/views/onboarding.php';
		} else {
			require_once WPFLAREMAIL_PLUGIN_DIR . 'admin/views/settings.php';
		}
	}

	public function create_logs_page() {
		require_once WPFLAREMAIL_PLUGIN_DIR . 'admin/views/logs.php';
	}

	public function page_init() {
		register_setting(
			'wpflaremail_option_group',
			'wpflaremail_settings_options',
			array( $this, 'sanitize_options' )
		);

		add_settings_section(
			'wpflaremail_setting_section',
			esc_html__( 'API Configuration', 'wpflaremail' ),
			array( $this, 'section_info' ),
			'wpflaremail-settings'
		);

		add_settings_field(
			'api_token',
			esc_html__( 'Cloudflare API Token', 'wpflaremail' ),
			array( $this, 'api_token_callback' ),
			'wpflaremail-settings',
			'wpflaremail_setting_section'
		);

		add_settings_field(
			'account_id',
			esc_html__( 'Cloudflare Account ID', 'wpflaremail' ),
			array( $this, 'account_id_callback' ),
			'wpflaremail-settings',
			'wpflaremail_setting_section'
		);

		add_settings_field(
			'domain',
			esc_html__( 'Domain Name', 'wpflaremail' ),
			array( $this, 'domain_callback' ),
			'wpflaremail-settings',
			'wpflaremail_setting_section'
		);

		add_settings_field(
			'enable_local_logging',
			esc_html__( 'Enable Local Logging', 'wpflaremail' ),
			array( $this, 'local_logging_callback' ),
			'wpflaremail-settings',
			'wpflaremail_setting_section'
		);

		add_settings_field(
			'from_email',
			esc_html__( 'Force From Email', 'wpflaremail' ),
			array( $this, 'from_email_callback' ),
			'wpflaremail-settings',
			'wpflaremail_setting_section'
		);

		add_settings_field(
			'from_name',
			esc_html__( 'Force From Name', 'wpflaremail' ),
			array( $this, 'from_name_callback' ),
			'wpflaremail-settings',
			'wpflaremail_setting_section'
		);
	}

	public function section_info() {
		echo '<p style="color: #475569; font-size: 14px;">' . esc_html__( 'Enter your WPFlareMail settings below. Ensure your Cloudflare API Token has permissions to send email for the chosen zone.', 'wpflaremail' ) . '</p>';
	}

	public function sanitize_options( $input ) {
		$sanitized = get_option( 'wpflaremail_settings_options', array() );
		
		if ( isset( $input['api_token'] ) ) {
			$posted_token = sanitize_text_field( $input['api_token'] );
			if ( '***************' !== $posted_token && '' !== $posted_token ) {
				$sanitized['api_token'] = wpflaremail_encrypt( $posted_token );
			}
		}
		if ( isset( $input['account_id'] ) ) {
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
		if ( defined( 'WPFLAREMAIL_API_TOKEN' ) && WPFLAREMAIL_API_TOKEN ) {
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

		echo '<p class="description">Need an API Token? <a href="https://wpflaremail.com/docs/api-token" target="_blank" style="color:#025483;text-decoration:none;font-weight:600;">Follow the quick setup guide</a>.</p>';
	}

	public function account_id_callback() {
		$options = get_option( 'wpflaremail_settings_options' );
		printf(
			'<input type="text" id="account_id" name="wpflaremail_settings_options[account_id]" value="%s" class="regular-text" style="border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);" />',
			isset( $options['account_id'] ) ? esc_attr( $options['account_id']) : ''
		);
        echo '<p class="description">Where is my Account ID? <a href="https://wpflaremail.com/docs/account-id" target="_blank" style="color:#025483;text-decoration:none;font-weight:600;">Find it here</a>.</p>';
	}

	public function domain_callback() {
		$options = get_option( 'wpflaremail_settings_options' );
		printf(
			'<input type="text" id="domain" name="wpflaremail_settings_options[domain]" value="%s" class="regular-text" style="border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);" />',
			isset( $options['domain'] ) ? esc_attr( $options['domain'] ) : ''
		);
		echo '<p class="description"><a href="https://wpflaremail.com/docs/email-routing" target="_blank" style="color: #64748b; text-decoration: none;">Need to configure Cloudflare Email Routing first?</a></p>';
	}

	public function local_logging_callback() {
		$options = get_option( 'wpflaremail_settings_options' );
		$is_enabled = ! isset( $options['enable_local_logging'] ) || '1' === $options['enable_local_logging']; // Default true
		printf(
			'<label for="enable_local_logging"><input type="checkbox" id="enable_local_logging" name="wpflaremail_settings_options[enable_local_logging]" value="1" %s /> Store the last 100 emails in the local WordPress database.</label>',
			checked( $is_enabled, true, false )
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
			return new WP_REST_Response( array( 'success' => false, 'data' => __( 'Invalid email address.', 'wpflaremail' ) ), 200 );
		}

		if ( $is_html ) {
			add_filter( 'wp_mail_content_type', function() { return 'text/html'; } );
			$message = '<h1>It Works!</h1><p>This is a <strong>HTML test email</strong> sent securely via WPFlareMail & Cloudflare Email Services.</p>';
		} else {
			$message = __( 'This is a plaintext test email sent securely via WPFlareMail & Cloudflare Email Services.', 'wpflaremail' );
		}

		// Use wp_mail to trigger our hook
		$result = wp_mail( 
			$email, 
			__( 'Test Email from WPFlareMail', 'wpflaremail' ), 
			$message 
		);

		if ( $result ) {
			return new WP_REST_Response( array( 'success' => true, 'data' => __( 'Test email sent successfully! Check your logs to verify.', 'wpflaremail' ) ), 200 );
		} else {
			return new WP_REST_Response( array( 'success' => false, 'data' => __( 'Failed to send test email. Check your logs for details.', 'wpflaremail' ) ), 200 );
		}
	}
}
