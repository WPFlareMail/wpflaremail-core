<?php
/**
 * Mailer intercept logic for WP Flare Mail.
 *
 * @package WP_FlareMail
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class WP_FlareMail_Mailer
 */
class WP_FlareMail_Mailer {

	/**
	 * Initialize the mailer hooks.
	 */
	public function init() {
		add_filter( 'pre_wp_mail', array( $this, 'intercept_wp_mail' ), 10, 2 );
	}

	/**
	 * Intercept the native wp_mail function.
	 *
	 * @param null|bool $null The pre_wp_mail filter short-circuit value.
	 * @param array     $atts The email attributes (to, subject, message, headers, attachments).
	 * @return bool|null True if sent, false if failed, null to bypass.
	 */
	public function intercept_wp_mail( $null, $atts ) {
		$options   = get_option( 'wpflaremail_settings_options' );
		$api_token = wpflaremail_get_api_token();
		$domain    = isset( $options['domain'] ) ? $options['domain'] : '';
		$account_id   = isset( $options['account_id'] ) ? $options['account_id'] : '';

		if ( empty( $api_token ) || empty( $domain ) || empty( $account_id ) ) {
			// Fallback to native wp_mail if not configured.
			return $null;
		}

		$to          = isset( $atts['to'] ) ? $atts['to'] : '';
		$subject     = isset( $atts['subject'] ) ? $atts['subject'] : '';
		$message     = isset( $atts['message'] ) ? $atts['message'] : '';
		$headers     = isset( $atts['headers'] ) ? $atts['headers'] : '';
		$attachments = isset( $atts['attachments'] ) ? $atts['attachments'] : array();

		// Convert $to to array if it's a string.
		if ( ! is_array( $to ) ) {
			$to = explode( ',', $to );
		}

		// Check if content appears to be HTML.
		$is_html = ( false !== strpos( $message, '<' ) && false !== strpos( $message, '>' ) );

		// Append free branding if Pro is not active.
		if ( ! class_exists( 'WP_FlareMail_Pro_Mailer' ) ) {
			$branding = '<br><br><hr style="border:0;border-top:1px solid #eaeaea;margin:24px 0 16px;"><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr><td style="font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;font-size:12px;line-height:1.5;color:#6b7280;text-align:center;">Delivered securely at the edge by <a href="https://wpflaremail.com" style="color:#025483;text-decoration:none;font-weight:600;">WPFlareMail</a></td></tr></table>';

			if ( $is_html ) {
				if ( false !== stripos( $message, '</body>' ) ) {
					$message = str_ireplace( '</body>', $branding . '</body>', $message );
				} else {
					$message .= $branding;
				}
			} else {
				$message .= "\n\n---\nDelivered securely at the edge by WPFlareMail (https://wpflaremail.com)\n";
			}
		}

		$endpoint = 'https://api.cloudflare.com/client/v4/accounts/' . trim( $account_id ) . '/email/sending/send';

		$payload = array(
			'to' => array(),
			'from' => array(
				'address' => 'wordpress@' . trim( $domain ),
				'name'  => get_bloginfo( 'name' ),
			),
			'subject'          => $subject,
			'html' => $is_html ? $message : '',
			'text' => ! $is_html ? $message : wp_strip_all_tags( $message ),
		);

		foreach ( $to as $recipient ) {
			$payload['to'][] = trim( $recipient );
		}

		$args = array(
			'body'        => wp_json_encode( $payload ),
			'headers'     => array(
				'Authorization' => 'Bearer ' . trim( $api_token ),
				'Content-Type'  => 'application/json',
			),
			'timeout'     => 15,
			'redirection' => 5,
			'blocking'    => true,
			'httpversion' => '1.0',
			'sslverify'   => true,
			'data_format' => 'body',
		);

		$response = wp_remote_post( $endpoint, $args );

		$is_error    = is_wp_error( $response );

		if ( $is_error ) {
			WP_FlareMail_Logger::insert_log( implode( ',', $to ), $subject, 'failed', '', $response->get_error_message() );
			return false; // Stop WP Mail.
		}

		$status_code   = wp_remote_retrieve_response_code( $response );
		$response_body = wp_remote_retrieve_body( $response );

		$data = json_decode( $response_body, true );

		if ( $status_code >= 200 && $status_code < 300 && isset( $data['success'] ) && true === $data['success'] ) {
			$cf_id = isset( $data['result']['id'] ) ? $data['result']['id'] : '';
			WP_FlareMail_Logger::insert_log( implode( ',', $to ), $subject, 'sent', $cf_id, '' );
			return true; // Stop WP Mail and return true to caller.
		} else {
			$error_message = isset( $data['errors'][0]['message'] ) ? $data['errors'][0]['message'] : 'Unknown API Error';
			WP_FlareMail_Logger::insert_log( implode( ',', $to ), $subject, 'failed', '', $error_message );
			return false; // Stop WP Mail and return false to caller.
		}
	}
}
