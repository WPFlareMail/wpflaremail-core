<?php

/**
 * Settings page handling for WP Flare Mail.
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
		add_action( 'wp_ajax_cf_test_email', array( $this, 'ajax_test_email' ) );
		add_action( 'wp_ajax_wpflaremail_save_settings', array( $this, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_wpflaremail_subscribe', array( $this, 'ajax_subscribe' ) );
	}

	public function ajax_save_settings() {
		check_ajax_referer( 'wpflaremail-test', 'security' ); // Reusing generic nonce
		if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();
		
		$opts = get_option( 'wpflaremail_settings_options', array() );
		$opts['domain'] = sanitize_text_field( $_POST['domain'] );
		$opts['account_id'] = sanitize_text_field( $_POST['account_id'] );
		
		$posted_token = sanitize_text_field( $_POST['api_token'] );
		if ( '***************' !== $posted_token && '' !== $posted_token ) {
			$opts['api_token'] = wpflaremail_encrypt( $posted_token );
		}
		
		update_option( 'wpflaremail_settings_options', $opts );
		wp_send_json_success();
	}

	public function ajax_subscribe() {
		check_ajax_referer( 'wpflaremail-test', 'security' );
		if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();
		
		$email = sanitize_email( $_POST['email'] );
		update_option( 'wpflaremail_subscribed_email', $email );
		wp_send_json_success();
	}

	public function add_plugin_page() {
		$menu_title = esc_html__( 'WP Flare Mail', 'wpflaremail' );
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

		add_submenu_page(
			'wpflaremail-settings',
			esc_html__( 'Documentation', 'wpflaremail' ),
			esc_html__( 'Documentation', 'wpflaremail' ),
			'manage_options',
			'wpflaremail-documentation',
			array( $this, 'create_documentation_page' )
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

	public function create_documentation_page() {
		require_once WPFLAREMAIL_PLUGIN_DIR . 'admin/views/documentation.php';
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
			esc_html__( 'Sending Domain', 'wpflaremail' ),
			array( $this, 'domain_callback' ),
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
		echo '<p style="color: #475569; font-size: 14px;">' . esc_html__( 'Enter your WP Flare Mail settings below. Ensure your Cloudflare API Token has permissions to send email for the chosen zone.', 'wpflaremail' ) . '</p>';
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
			$sanitized['account_id'] = sanitize_text_field( $input['account_id'] );
		}
		if ( isset( $input['domain'] ) ) {
			$sanitized['domain'] = sanitize_text_field( $input['domain'] );
		}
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
			echo '<input type="password" id="api_token" value="" class="regular-text" style="background-color: #f1f5f9; border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);" disabled placeholder="Configured securely in wp-config.php" />';
			echo '<p class="description">Your API Token is currently managed securely via your <code>wp-config.php</code> file.</p>';
			return;
		}

		$options = get_option( 'wpflaremail_settings_options' );
		$display_val = ! empty( $options['api_token'] ) ? '***************' : '';

		printf(
			'<input type="password" id="api_token" name="wpflaremail_settings_options[api_token]" value="%s" class="regular-text" style="border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);" />',
			esc_attr( $display_val )
		);
        echo '<p class="description">Need an API Token? <a href="?page=wpflaremail-documentation#doc-api_token" style="color:#025483;text-decoration:none;font-weight:600;">Follow the quick setup guide</a>.</p>';
	}

	public function account_id_callback() {
		$options = get_option( 'wpflaremail_settings_options' );
		printf(
			'<input type="text" id="account_id" name="wpflaremail_settings_options[account_id]" value="%s" class="regular-text" style="border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);" />',
			isset( $options['account_id'] ) ? esc_attr( $options['account_id']) : ''
		);
        echo '<p class="description">Where is my Account ID? <a href="?page=wpflaremail-documentation#doc-account_id" style="color:#025483;text-decoration:none;font-weight:600;">Find it here</a>.</p>';
	}

	public function domain_callback() {
		$options = get_option( 'wpflaremail_settings_options' );
		printf(
			'<input type="text" id="domain" name="wpflaremail_settings_options[domain]" value="%s" class="regular-text" style="border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);" />',
			isset( $options['domain'] ) ? esc_attr( $options['domain']) : ''
		);
        echo '<p class="description">Need to configure Cloudflare Email Routing first? <a href="?page=wpflaremail-documentation#doc-domain" style="color:#025483;text-decoration:none;font-weight:600;">Read the guide</a>.</p>';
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

	public function ajax_test_email() {
		check_ajax_referer( 'wpflaremail-test', 'security' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'wpflaremail' ) );
		}

		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		if ( ! is_email( $email ) ) {
			wp_send_json_error( __( 'Invalid email address.', 'wpflaremail' ) );
		}

		// Use wp_mail to trigger our hook
		$result = wp_mail( 
			$email, 
			__( 'Test Email from WP Flare Mail', 'wpflaremail' ), 
			__( 'This is a test email sent via WP Flare Mail REST API.', 'wpflaremail' ) 
		);

		if ( $result ) {
			wp_send_json_success( __( 'Test email sent successfully! Check your logs to verify.', 'wpflaremail' ) );
		} else {
			wp_send_json_error( __( 'Failed to send test email. Check your logs for details.', 'wpflaremail' ) );
		}
	}
}
