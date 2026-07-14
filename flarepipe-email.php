<?php
/**
 * Plugin Name: Flarepipe Email for Cloudflare
 * Plugin URI: https://flarepipe.com/email
 * Description: Intercepts wp_mail() and routes WordPress transactional email through Cloudflare's Email API. The lightweight, SMTP-free alternative to SMTP plugins.
 * Version: 1.1.1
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
define( 'FLAREPIPE_EMAIL_VERSION', '1.1.1' );
define( 'FLAREPIPE_EMAIL_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FLAREPIPE_EMAIL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Legacy constant aliases: keep an older Flarepipe Email Pro (shipped as WPFlareMail Pro)
// resolving while customers update both plugins. Only define if not already set.
if ( ! defined( 'WPFLAREMAIL_VERSION' ) ) {
	define( 'WPFLAREMAIL_VERSION', FLAREPIPE_EMAIL_VERSION );
}
if ( ! defined( 'WPFLAREMAIL_PLUGIN_DIR' ) ) {
	define( 'WPFLAREMAIL_PLUGIN_DIR', FLAREPIPE_EMAIL_PLUGIN_DIR );
}
if ( ! defined( 'WPFLAREMAIL_PLUGIN_URL' ) ) {
	define( 'WPFLAREMAIL_PLUGIN_URL', FLAREPIPE_EMAIL_PLUGIN_URL );
}

// Backward-compatibility layer: option migration, class aliases, and function/filter shims.
require_once FLAREPIPE_EMAIL_PLUGIN_DIR . 'includes/flarepipe-email-compat.php';

/**
 * The code that runs during plugin activation.
 */
function flarepipe_email_activate() {
	require_once FLAREPIPE_EMAIL_PLUGIN_DIR . 'includes/class-flarepipe-email-logger.php';
	Flarepipe_Email_Logger::create_log_table();
	flarepipe_email_migrate_options();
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
			// Admin page slug stays wpflaremail-settings: Pro deep-links it and registers submenus under it.
			wp_safe_redirect( admin_url( 'admin.php?page=wpflaremail-settings' ) );
			exit;
		}
	}
}
add_action( 'admin_init', 'flarepipe_email_redirect' );

/**
 * Initialize the plugin classes.
 */
function flarepipe_email_run() {
	// Updates don't fire the activation hook, so migrate legacy option keys here too.
	flarepipe_email_migrate_options();

	require_once FLAREPIPE_EMAIL_PLUGIN_DIR . 'includes/class-flarepipe-email-logger.php';
	require_once FLAREPIPE_EMAIL_PLUGIN_DIR . 'includes/class-flarepipe-email-mailer.php';
	require_once FLAREPIPE_EMAIL_PLUGIN_DIR . 'includes/flarepipe-email-security.php';

	require_once FLAREPIPE_EMAIL_PLUGIN_DIR . 'includes/class-flarepipe-email-settings.php';
	new Flarepipe_Email_Settings();

	global $flarepipe_email_mailer;
	$flarepipe_email_mailer = new Flarepipe_Email_Mailer();
	$flarepipe_email_mailer->init();

	// Legacy global alias for an older Pro that reads $wpflaremail_mailer.
	$GLOBALS['wpflaremail_mailer'] = $flarepipe_email_mailer;
}
add_action( 'plugins_loaded', 'flarepipe_email_run' );
