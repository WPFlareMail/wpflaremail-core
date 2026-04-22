<?php
/**
 * Mailer intercept logic for WPFlareMail.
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

		$from_email = ! empty( $options['from_email'] ) ? $options['from_email'] : '';
		$from_name  = ! empty( $options['from_name'] ) ? $options['from_name'] : '';

		$cc = array();
		$bcc = array();
		$reply_to = '';

		if ( ! empty( $headers ) ) {
			if ( ! is_array( $headers ) ) {
				$headers = explode( "\n", str_replace( "\r\n", "\n", $headers ) );
			}
			foreach ( $headers as $header ) {
				if ( strpos( $header, ':' ) === false ) {
					continue;
				}
				list( $name, $content ) = explode( ':', trim( $header ), 2 );
				$name    = trim( $name );
				$content = trim( $content );

				switch ( strtolower( $name ) ) {
					case 'cc':
						$cc = array_merge( $cc, explode( ',', $content ) );
						break;
					case 'bcc':
						$bcc = array_merge( $bcc, explode( ',', $content ) );
						break;
					case 'reply-to':
						$reply_to = $content;
						break;
					case 'from':
						if ( empty( $from_email ) ) {
							if ( preg_match( '/(.*)<(.+)>/', $content, $matches ) ) {
								$from_name  = empty( $from_name ) ? trim( $matches[1], ' "\'' ) : $from_name;
								$from_email = trim( $matches[2] );
							} else {
								$from_email = trim( $content );
							}
						}
						break;
				}
			}
		}

		// Fallback to defaults if neither settings nor headers provided a sender.
		if ( empty( $from_email ) ) {
			$from_email = 'wordpress@' . trim( $domain );
		}
		if ( empty( $from_name ) ) {
			$from_name = get_bloginfo( 'name' );
		}

		$cf_attachments = array();
		if ( ! empty( $attachments ) ) {
			if ( ! is_array( $attachments ) ) {
				$attachments = array( $attachments );
			}
			foreach ( $attachments as $attachment ) {
				if ( file_exists( $attachment ) ) {
					$content = file_get_contents( $attachment );
					if ( $content !== false ) {
						$filetype = wp_check_filetype( $attachment );
						$mime     = ! empty( $filetype['type'] ) ? $filetype['type'] : 'application/octet-stream';
						$cf_attachments[] = array(
							'content'     => base64_encode( $content ),
							'filename'    => wp_basename( $attachment ),
							'type'        => $mime,
							'disposition' => 'attachment',
						);
					}
				}
			}
		}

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
				'address' => $from_email,
				'name'  => $from_name,
			),
			'subject'          => $subject,
			'html' => $is_html ? $message : '',
			'text' => ! $is_html ? $message : wp_strip_all_tags( $message ),
		);

		foreach ( $to as $recipient ) {
			if ( preg_match( '/<(.+)>/', $recipient, $matches ) ) {
				$payload['to'][] = trim( $matches[1] );
			} else {
				$payload['to'][] = trim( $recipient );
			}
		}

		if ( ! empty( $cc ) ) {
			$payload['cc'] = array();
			foreach ( $cc as $recipient ) {
				if ( preg_match( '/<(.+)>/', $recipient, $matches ) ) {
					$payload['cc'][] = trim( $matches[1] );
				} else {
					$payload['cc'][] = trim( $recipient );
				}
			}
		}

		if ( ! empty( $bcc ) ) {
			$payload['bcc'] = array();
			foreach ( $bcc as $recipient ) {
				if ( preg_match( '/<(.+)>/', $recipient, $matches ) ) {
					$payload['bcc'][] = trim( $matches[1] );
				} else {
					$payload['bcc'][] = trim( $recipient );
				}
			}
		}

		if ( ! empty( $reply_to ) ) {
			if ( preg_match( '/<(.+)>/', $reply_to, $matches ) ) {
				$payload['reply_to'] = trim( $matches[1] );
			} else {
				$payload['reply_to'] = trim( $reply_to );
			}
		}

		if ( ! empty( $cf_attachments ) ) {
			$payload['attachments'] = $cf_attachments;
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
		
		file_put_contents(__DIR__ . '/cf_api_payload.txt', wp_json_encode( $payload ));

		$response = wp_remote_post( $endpoint, $args );

		$is_error    = is_wp_error( $response );

		if ( $is_error ) {
			WP_FlareMail_Logger::insert_log( implode( ',', $to ), $subject, 'failed', '', $response->get_error_message() );
			return false; // Stop WP Mail.
		}

		$status_code   = wp_remote_retrieve_response_code( $response );
		$response_body = wp_remote_retrieve_body( $response );
		
		file_put_contents(__DIR__ . '/cf_api_dump.txt', $response_body);

		$data = json_decode( $response_body, true );

		if ( $status_code >= 200 && $status_code < 300 && isset( $data['success'] ) && true === $data['success'] ) {
			// Cloudflare Email Sending API doesn't return a message ID in the standard JSON, so we leave it blank.
			WP_FlareMail_Logger::insert_log( implode( ',', $to ), $subject, 'sent', '', '' );
			return true; // Stop WP Mail and return true to caller.
		} else {
			// Account for all documented API errors (extract array of messages if multiple exist).
			$error_message = 'Unknown API Error';
			if ( isset( $data['errors'] ) && is_array( $data['errors'] ) ) {
				$msg_parts = array();
				foreach ( $data['errors'] as $err ) {
					if ( isset( $err['message'] ) ) {
						$msg_parts[] = $err['message'] . ( isset( $err['code'] ) ? ' (' . $err['code'] . ')' : '' );
					}
				}
				if ( ! empty( $msg_parts ) ) {
					$error_message = implode( ' | ', $msg_parts );
				}
			} elseif ( isset( $data['message'] ) ) {
				$error_message = $data['message'];
			}
			
			WP_FlareMail_Logger::insert_log( implode( ',', $to ), $subject, 'failed', '', $error_message );
			return false; // Stop WP Mail and return false to caller.
		}
	}
}
