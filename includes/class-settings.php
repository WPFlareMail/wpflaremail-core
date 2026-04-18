<?php
// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

class WP_FlareMail_Settings {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_plugin_page' ) );
		add_action( 'admin_init', array( $this, 'page_init' ) );
		add_action( 'wp_ajax_cf_test_email', array( $this, 'ajax_test_email' ) );
	}

	public function add_plugin_page() {
		add_menu_page(
			esc_html__( 'WPFlareMail Settings', 'wpflaremail' ), 
			esc_html__( 'WPFlareMail', 'wpflaremail' ), 
			'manage_options', 
			'wpflaremail-settings', 
			array( $this, 'create_admin_page' ),
			'dashicons-email-alt',
			85
		);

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
		require_once WPFLAREMAIL_PLUGIN_DIR . 'admin/views/settings.php';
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
			'zone_id',
			esc_html__( 'Cloudflare Zone ID', 'wpflaremail' ),
			array( $this, 'zone_id_callback' ),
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
	}

	public function section_info() {
		echo '<p style="color: #475569; font-size: 14px;">' . esc_html__( 'Enter your WPFlairMail settings below. Ensure your Cloudflare API Token has permissions to send email for the chosen zone.', 'wpflaremail' ) . '</p>';
	}

	public function sanitize_options( $input ) {
		$sanitized = array();
		if ( isset( $input['api_token'] ) ) {
			$sanitized['api_token'] = sanitize_text_field( $input['api_token'] );
		}
		if ( isset( $input['zone_id'] ) ) {
			$sanitized['zone_id'] = sanitize_text_field( $input['zone_id'] );
		}
		if ( isset( $input['domain'] ) ) {
			$sanitized['domain'] = sanitize_text_field( $input['domain'] );
		}
		return $sanitized;
	}

	public function api_token_callback() {
		$options = get_option( 'wpflaremail_settings_options' );
		printf(
			'<input type="password" id="api_token" name="wpflaremail_settings_options[api_token]" value="%s" class="regular-text" style="border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);" />',
			isset( $options['api_token'] ) ? esc_attr( $options['api_token']) : ''
		);
	}

	public function zone_id_callback() {
		$options = get_option( 'wpflaremail_settings_options' );
		printf(
			'<input type="text" id="zone_id" name="wpflaremail_settings_options[zone_id]" value="%s" class="regular-text" style="border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);" />',
			isset( $options['zone_id'] ) ? esc_attr( $options['zone_id']) : ''
		);
	}

	public function domain_callback() {
		$options = get_option( 'wpflaremail_settings_options' );
		printf(
			'<input type="text" id="domain" name="wpflaremail_settings_options[domain]" value="%s" class="regular-text" style="border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);" />',
			isset( $options['domain'] ) ? esc_attr( $options['domain']) : ''
		);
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
			__( 'Test Email from WP FlareMail', 'wpflaremail' ), 
			__( 'This is a test email sent via WPFlairMail REST API.', 'wpflaremail' ) 
		);

		if ( $result ) {
			wp_send_json_success( __( 'Test email sent successfully! Check your logs to verify.', 'wpflaremail' ) );
		} else {
			wp_send_json_error( __( 'Failed to send test email. Check your logs for details.', 'wpflaremail' ) );
		}
	}
}
