<?php
/**
 * Security and token handling for Flarepipe Email.
 *
 * Note: the shared DB option keys (wpflaremail_settings_options,
 * wpflaremail_network_options, wpflaremail_encryption_fallback_key) intentionally
 * keep their original names so the free and Pro plugins stay in sync across a
 * version skew and stored tokens keep decrypting. See flarepipe-email-compat.php.
 *
 * @package Flarepipe_Email
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

if ( ! function_exists( 'flarepipe_email_get_encryption_key' ) ) {
	/**
	 * Retrieves the encryption key derived from wp-config.php salts.
	 *
	 * @return string Hashed encryption key.
	 */
	function flarepipe_email_get_encryption_key() {
		$key = '';
		if ( defined( 'AUTH_KEY' ) && defined( 'SECURE_AUTH_KEY' ) && '' !== AUTH_KEY ) {
			$key = AUTH_KEY . SECURE_AUTH_KEY;
		} else {
			$key = get_option( 'wpflaremail_encryption_fallback_key' );
			if ( empty( $key ) ) {
				$key = bin2hex( openssl_random_pseudo_bytes( 32 ) );
				update_option( 'wpflaremail_encryption_fallback_key', $key );
			}
		}
		// Hash the key to ensure it's a 32-byte string for aes-256-cbc.
		return hash( 'sha256', $key, true );
	}
}

if ( ! function_exists( 'flarepipe_email_encrypt' ) ) {
	/**
	 * Encrypts a plaintext string using AES-256-CBC.
	 *
	 * @param string $plaintext The plaintext token to encrypt.
	 * @return string The encrypted token.
	 */
	function flarepipe_email_encrypt( $plaintext ) {
		if ( empty( $plaintext ) ) {
			return '';
		}

		$method = 'aes-256-cbc';
		$key    = flarepipe_email_get_encryption_key();
		$ivlen  = openssl_cipher_iv_length( $method );
		$iv     = openssl_random_pseudo_bytes( $ivlen );

		$ciphertext = openssl_encrypt( $plaintext, $method, $key, OPENSSL_RAW_DATA, $iv );

		if ( false === $ciphertext ) {
			return $plaintext; // Fallback if openssl fails.
		}

		return 'cfcrypt:' . base64_encode( $iv . $ciphertext ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}
}

if ( ! function_exists( 'flarepipe_email_decrypt' ) ) {
	/**
	 * Decrypts a ciphertext string created by flarepipe_email_encrypt.
	 *
	 * @param string $encrypted The encrypted payload.
	 * @return string The decrypted token.
	 */
	function flarepipe_email_decrypt( $encrypted ) {
		if ( empty( $encrypted ) ) {
			return '';
		}

		if ( 0 !== strpos( $encrypted, 'cfcrypt:' ) ) {
			return $encrypted; // Not encrypted with our method, return raw.
		}

		$payload = base64_decode( substr( $encrypted, 8 ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( ! $payload ) {
			return '';
		}

		$method = 'aes-256-cbc';
		$key    = flarepipe_email_get_encryption_key();
		$ivlen  = openssl_cipher_iv_length( $method );

		$iv         = substr( $payload, 0, $ivlen );
		$ciphertext = substr( $payload, $ivlen );

		if ( strlen( $iv ) < $ivlen ) {
			return ''; // Invalid payload.
		}

		$plaintext = openssl_decrypt( $ciphertext, $method, $key, OPENSSL_RAW_DATA, $iv );
		return ( false !== $plaintext ) ? $plaintext : '';
	}
}

if ( ! function_exists( 'flarepipe_email_get_token_constant' ) ) {
	/**
	 * Returns the API token defined in wp-config.php, or '' when none is set.
	 *
	 * FLAREPIPE_CF_API_TOKEN is the documented name. The legacy WPFLAREMAIL_CF_API_TOKEN
	 * and WPFLAREMAIL_API_TOKEN constants are still honored so existing wp-config.php
	 * setups keep working after the rename.
	 *
	 * @return string
	 */
	function flarepipe_email_get_token_constant() {
		if ( defined( 'FLAREPIPE_CF_API_TOKEN' ) && FLAREPIPE_CF_API_TOKEN ) {
			return FLAREPIPE_CF_API_TOKEN;
		}
		if ( defined( 'WPFLAREMAIL_CF_API_TOKEN' ) && WPFLAREMAIL_CF_API_TOKEN ) {
			return WPFLAREMAIL_CF_API_TOKEN;
		}
		if ( defined( 'WPFLAREMAIL_API_TOKEN' ) && WPFLAREMAIL_API_TOKEN ) {
			return WPFLAREMAIL_API_TOKEN;
		}
		return '';
	}
}

if ( ! function_exists( 'flarepipe_email_get_account_id' ) ) {
	/**
	 * Retrieves the Cloudflare Account ID, prioritizing the wp-config constant.
	 *
	 * FLAREPIPE_CF_ACCOUNT_ID is the documented name; the legacy
	 * WPFLAREMAIL_CF_ACCOUNT_ID constant is still honored.
	 *
	 * @return string
	 */
	function flarepipe_email_get_account_id() {
		if ( defined( 'FLAREPIPE_CF_ACCOUNT_ID' ) && FLAREPIPE_CF_ACCOUNT_ID ) {
			return FLAREPIPE_CF_ACCOUNT_ID;
		}
		if ( defined( 'WPFLAREMAIL_CF_ACCOUNT_ID' ) && WPFLAREMAIL_CF_ACCOUNT_ID ) {
			return WPFLAREMAIL_CF_ACCOUNT_ID;
		}
		$options = get_option( 'wpflaremail_settings_options', array() );
		return isset( $options['account_id'] ) ? $options['account_id'] : '';
	}
}

if ( ! function_exists( 'flarepipe_email_get_api_token' ) ) {
	/**
	 * Retrieves the Cloudflare API token, prioritizing the wp-config constant.
	 * Decrypts the database token if necessary, and automatically upgrades legacy plaintext tokens.
	 *
	 * @return string Cleartext API Token.
	 */
	function flarepipe_email_get_api_token() {
		// Priority 1: wp-config.php constant.
		$constant_token = flarepipe_email_get_token_constant();
		if ( $constant_token ) {
			return $constant_token;
		}

		// Priority 2: Database option.
		$options = get_option( 'wpflaremail_settings_options', array() );
		$token   = isset( $options['api_token'] ) ? $options['api_token'] : '';

		// Priority 3: Network option (multisite fallback).
		if ( empty( $token ) && is_multisite() ) {
			$network_options = get_site_option( 'wpflaremail_network_options', array() );
			$token           = isset( $network_options['api_token'] ) ? $network_options['api_token'] : '';

			if ( empty( $token ) ) {
				return '';
			}

			// Backward compatibility: If the token is not encrypted, let's encrypt it on the fly and save it.
			if ( 0 !== strpos( $token, 'cfcrypt:' ) ) {
				$encrypted_token = flarepipe_email_encrypt( $token );

				// Only save it if encryption succeeded and gave us a different string.
				if ( $encrypted_token && $token !== $encrypted_token ) {
					$network_options['api_token'] = $encrypted_token;
					update_site_option( 'wpflaremail_network_options', $network_options );
				}
				return $token; // return the plain token this time.
			}
			return flarepipe_email_decrypt( $token );
		}

		if ( empty( $token ) ) {
			return '';
		}

		// Backward compatibility: If the token is not encrypted, let's encrypt it on the fly and save it.
		if ( 0 !== strpos( $token, 'cfcrypt:' ) ) {
			$encrypted_token = flarepipe_email_encrypt( $token );

			// Only save it if encryption succeeded and gave us a different string.
			if ( $encrypted_token && $token !== $encrypted_token ) {
				$options['api_token'] = $encrypted_token;
				update_option( 'wpflaremail_settings_options', $options );
			}
			return $token; // return the plain token this time.
		}

		// Return decrypted token.
		return flarepipe_email_decrypt( $token );
	}
}

/*
 * Legacy function-name wrappers. A still-installed old Pro (shipped as WPFlareMail
 * Pro) calls the wpflaremail_* helpers directly; these keep it working until it is
 * updated. Guarded so they never collide if Pro defines its own copies first.
 */
if ( ! function_exists( 'wpflaremail_get_encryption_key' ) ) {
	function wpflaremail_get_encryption_key() {
		return flarepipe_email_get_encryption_key();
	}
}
if ( ! function_exists( 'wpflaremail_encrypt' ) ) {
	function wpflaremail_encrypt( $plaintext ) {
		return flarepipe_email_encrypt( $plaintext );
	}
}
if ( ! function_exists( 'wpflaremail_decrypt' ) ) {
	function wpflaremail_decrypt( $encrypted ) {
		return flarepipe_email_decrypt( $encrypted );
	}
}
if ( ! function_exists( 'wpflaremail_get_token_constant' ) ) {
	function wpflaremail_get_token_constant() {
		return flarepipe_email_get_token_constant();
	}
}
if ( ! function_exists( 'wpflaremail_get_account_id' ) ) {
	function wpflaremail_get_account_id() {
		return flarepipe_email_get_account_id();
	}
}
if ( ! function_exists( 'wpflaremail_get_api_token' ) ) {
	function wpflaremail_get_api_token() {
		return flarepipe_email_get_api_token();
	}
}
