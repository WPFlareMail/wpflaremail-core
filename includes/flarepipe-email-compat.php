<?php
/**
 * Backward-compatibility layer for the WPFlareMail -> Flarepipe Email rename.
 *
 * The plugin's public identifiers (classes, functions, hooks, constants, text
 * domain, REST namespace) were renamed from wpflaremail_* / WP_FlareMail_* to
 * flarepipe_email_* / Flarepipe_Email_*. This file, plus class_alias() calls at
 * the end of each renamed class file and old-name function wrappers in
 * flarepipe-email-security.php, keeps an older Flarepipe Email Pro (shipped as
 * "WPFlareMail Pro") working until customers update both plugins.
 *
 * DELIBERATELY NOT RENAMED: the shared DB option keys
 *   wpflaremail_settings_options, wpflaremail_network_options,
 *   wpflaremail_network_settings, wpflaremail_license_status,
 *   wpflaremail_license_tier, wpflaremail_pro_routing_rules,
 *   wpflaremail_subscribed_email, wpflaremail_encryption_fallback_key.
 * These are read AND written by both the free and Pro plugins, which are
 * versioned independently. Renaming them would make a new free plugin and a
 * still-installed old Pro read different keys and silently diverge on live
 * settings, and changing the encryption-key option would break decryption of
 * every stored Cloudflare token. The keys are invisible DB internals and are
 * not a WordPress.org concern, so they intentionally keep their names.
 *
 * @package Flarepipe_Email
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

if ( ! function_exists( 'flarepipe_email_migrate_options' ) ) {
	/**
	 * Migrate the renamed free-only, plugin-private options on upgrade/activation.
	 *
	 * Only options that are exclusively owned by the free plugin and safe to move
	 * are migrated here. Shared/safety-critical option keys are intentionally left
	 * under their original wpflaremail_* names (see the file header).
	 *
	 * Idempotent: safe to call on every load.
	 *
	 * @return void
	 */
	function flarepipe_email_migrate_options() {
		// Ephemeral post-activation redirect flag.
		$legacy_redirect = get_option( 'wpflaremail_do_activation_redirect', null );
		if ( null !== $legacy_redirect && false === get_option( 'flarepipe_email_do_activation_redirect', false ) ) {
			update_option( 'flarepipe_email_do_activation_redirect', $legacy_redirect );
			delete_option( 'wpflaremail_do_activation_redirect' );
		}
	}
}
