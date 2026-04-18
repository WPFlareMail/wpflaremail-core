<?php
/**
 * Plugin Name: WPFlairMail
 * Plugin URI: https://github.com/
 * Description: Intercepts wp_mail() and routes transactional emails through REST APIs.
 * Version: 1.0.0
 * Author: FlareMail
 * Author URI: https://wpflairmail.com
 * License: GPL-2.0+
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Define plugin constants
define( 'WPFLAREMAIL_VERSION', '1.0.0' );
define( 'WPFLAREMAIL_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPFLAREMAIL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * The code that runs during plugin activation.
 */
function activate_wpflaremail() {
	require_once WPFLAREMAIL_PLUGIN_DIR . 'includes/class-logger.php';
	WP_FlareMail_Logger::create_log_table();
	add_option( 'wpflaremail_do_activation_redirect', true );
}
register_activation_hook( __FILE__, 'activate_wpflaremail' );

function wpflaremail_redirect() {
	if ( get_option( 'wpflaremail_do_activation_redirect', false ) ) {
		delete_option( 'wpflaremail_do_activation_redirect' );
		if ( ! isset( $_GET['activate-multi'] ) && is_admin() ) {
			wp_safe_redirect( admin_url( 'admin.php?page=wpflaremail-settings' ) );
			exit;
		}
	}
}
add_action( 'admin_init', 'wpflaremail_redirect' );

/**
 * Initialize the plugin classes.
 */
function run_wpflaremail() {
	require_once WPFLAREMAIL_PLUGIN_DIR . 'includes/class-logger.php';
	require_once WPFLAREMAIL_PLUGIN_DIR . 'includes/class-mailer.php';
	require_once WPFLAREMAIL_PLUGIN_DIR . 'includes/wpflaremail-security.php';
	
	if ( is_admin() ) {
		require_once WPFLAREMAIL_PLUGIN_DIR . 'includes/class-settings.php';
		new WP_FlareMail_Settings();
	}

	global $wpflaremail_mailer;
	$wpflaremail_mailer = new WP_FlareMail_Mailer();
	$wpflaremail_mailer->init();
}
add_action( 'plugins_loaded', 'run_wpflaremail' );
