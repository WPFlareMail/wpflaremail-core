<?php
/**
 * Plugin Name: Flarepipe Email for Cloudflare
 * Plugin URI: https://flarepipe.com/email
 * Description: Intercepts wp_mail() and routes WordPress transactional email through Cloudflare's Email API. Fast, native, and no separate mail service.
 * Version: 1.2.0
 * Author: Six Foot 3
 * Author URI: https://sixfoot3.com
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: flarepipe-email
 *
 * @package Flarepipe_Email
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Define plugin constants.
define( 'FLAREPIPE_EMAIL_VERSION', '1.2.0' );
define( 'FLAREPIPE_EMAIL_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FLAREPIPE_EMAIL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// One-time migration of data stored under the plugin's pre-rename option keys,
// table names and scheduled events.
require_once FLAREPIPE_EMAIL_PLUGIN_DIR . 'includes/flarepipe-email-migrate.php';

/**
 * The code that runs during plugin activation.
 */
function flarepipe_email_activate() {
	require_once FLAREPIPE_EMAIL_PLUGIN_DIR . 'includes/class-flarepipe-email-logger.php';
	// Rename the legacy log table before creating one, so an install upgrading from
	// a pre-rename version keeps its rows instead of getting a fresh empty table.
	flarepipe_email_migrate();
	Flarepipe_Email_Logger::create_log_table();
	add_option( 'flarepipe_email_do_activation_redirect', true );
}
register_activation_hook( __FILE__, 'flarepipe_email_activate' );

/**
 * Redirects the user to the settings page after activation.
 */
function flarepipe_email_redirect() {
	if ( get_option( 'flarepipe_email_do_activation_redirect', false ) ) {
		delete_option( 'flarepipe_email_do_activation_redirect' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check to skip the redirect during bulk activation.
		if ( ! isset( $_GET['activate-multi'] ) && is_admin() ) {
			wp_safe_redirect( admin_url( 'admin.php?page=flarepipe-email-settings' ) );
			exit;
		}
	}
}
add_action( 'admin_init', 'flarepipe_email_redirect' );

/**
 * Initialize the plugin classes.
 */
function flarepipe_email_run() {
	// Updates don't fire the activation hook, so migrate here too.
	flarepipe_email_migrate();

	require_once FLAREPIPE_EMAIL_PLUGIN_DIR . 'includes/class-flarepipe-email-logger.php';
	require_once FLAREPIPE_EMAIL_PLUGIN_DIR . 'includes/class-flarepipe-email-mailer.php';
	require_once FLAREPIPE_EMAIL_PLUGIN_DIR . 'includes/flarepipe-email-security.php';

	require_once FLAREPIPE_EMAIL_PLUGIN_DIR . 'includes/class-flarepipe-email-settings.php';
	new Flarepipe_Email_Settings();

	global $flarepipe_email_mailer;
	$flarepipe_email_mailer = new Flarepipe_Email_Mailer();
	$flarepipe_email_mailer->init();
}
add_action( 'plugins_loaded', 'flarepipe_email_run' );
