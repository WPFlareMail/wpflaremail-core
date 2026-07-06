<?php
/**
 * Plugin Name: WPFlareMail
 * Plugin URI: https://wpflaremail.com
 * Description: Intercepts wp_mail() and routes transactional emails through REST APIs.
 * Version: 1.1.0
 * Author: Six Foot 3
 * Author URI: https://sixfoot3.com
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wpflaremail
 *
 * @package WP_FlareMail
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Define plugin constants
define( 'WPFLAREMAIL_VERSION', '1.1.0' );
define( 'WPFLAREMAIL_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPFLAREMAIL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * The code that runs during plugin activation.
 */
function wpflaremail_activate() {
	require_once WPFLAREMAIL_PLUGIN_DIR . 'includes/class-wp-flaremail-logger.php';
	WP_FlareMail_Logger::create_log_table();
	add_option( 'wpflaremail_do_activation_redirect', true );
}
register_activation_hook( __FILE__, 'wpflaremail_activate' );

/**
 * Redirects the user to the settings page after activation.
 */
function wpflaremail_redirect() {
	if ( get_option( 'wpflaremail_do_activation_redirect', false ) ) {
		delete_option( 'wpflaremail_do_activation_redirect' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check to skip the redirect during bulk activation.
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
function wpflaremail_run() {
	require_once WPFLAREMAIL_PLUGIN_DIR . 'includes/class-wp-flaremail-logger.php';
	require_once WPFLAREMAIL_PLUGIN_DIR . 'includes/class-wp-flaremail-mailer.php';
	require_once WPFLAREMAIL_PLUGIN_DIR . 'includes/wpflaremail-security.php';

	require_once WPFLAREMAIL_PLUGIN_DIR . 'includes/class-wp-flaremail-settings.php';
	new WP_FlareMail_Settings();

	global $wpflaremail_mailer;
	$wpflaremail_mailer = new WP_FlareMail_Mailer();
	$wpflaremail_mailer->init();
}
add_action( 'plugins_loaded', 'wpflaremail_run' );
