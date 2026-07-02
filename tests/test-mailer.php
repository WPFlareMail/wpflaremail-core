<?php
/**
 * Class Test_Mailer
 *
 * @package Wpflaremail
 */

class Test_Mailer extends WP_UnitTestCase {

	/**
	 * Setup before each test.
	 */
	public function setUp(): void {
		parent::setUp();
		
		// Ensure the log table exists.
		activate_wpflaremail();

		// Set dummy API settings for testing.
		update_option( 'wpflaremail_settings_options', array(
			'api_token'  => 'test-token-123',
			'domain'     => 'test.com',
			'account_id' => 'test-account-123',
		) );
	}

	/**
	 * Mock the HTTP request to Cloudflare.
	 */
	public function mock_cloudflare_http_success( $preempt, $parsed_args, $url ) {
		if ( strpos( $url, 'api.cloudflare.com' ) !== false ) {
			return array(
				'response' => array( 'code' => 200, 'message' => 'OK' ),
				'body'     => json_encode( array(
					'success' => true,
					'result'  => array( 'id' => 'cf-msg-id-123' )
				) ),
			);
		}
		return $preempt;
	}

	/**
	 * Mock the HTTP request to Cloudflare to simulate a failure.
	 */
	public function mock_cloudflare_http_failure( $preempt, $parsed_args, $url ) {
		if ( strpos( $url, 'api.cloudflare.com' ) !== false ) {
			return array(
				'response' => array( 'code' => 401, 'message' => 'Unauthorized' ),
				'body'     => json_encode( array(
					'success' => false,
					'errors'  => array( array( 'message' => 'Invalid API token.' ) )
				) ),
			);
		}
		return $preempt;
	}

	/**
	 * Test that wp_mail intercepts the email and logs a success.
	 */
	public function test_wp_mail_intercept_success() {
		add_filter( 'pre_http_request', array( $this, 'mock_cloudflare_http_success' ), 10, 3 );

		$result = wp_mail( 'recipient@example.com', 'Test Subject', 'Test Message' );
		
		remove_filter( 'pre_http_request', array( $this, 'mock_cloudflare_http_success' ) );

		$this->assertTrue( $result, 'wp_mail should return true on success.' );

		// Check the database log.
		global $wpdb;
		$table_name = $wpdb->prefix . 'wpflaremail_logs';
		$log_entry = $wpdb->get_row( "SELECT * FROM $table_name ORDER BY id DESC LIMIT 1" );

		$this->assertNotNull( $log_entry, 'Log entry should be created.' );
		$this->assertEquals( 'recipient@example.com', $log_entry->recipient );
		$this->assertEquals( 'sent', $log_entry->status );
		$this->assertEquals( '', $log_entry->cf_message_id );
	}

	/**
	 * Test that wp_mail intercepts the email and logs a failure correctly.
	 */
	public function test_wp_mail_intercept_failure() {
		add_filter( 'pre_http_request', array( $this, 'mock_cloudflare_http_failure' ), 10, 3 );

		$result = wp_mail( 'recipient@example.com', 'Test Subject', 'Test Message' );
		
		remove_filter( 'pre_http_request', array( $this, 'mock_cloudflare_http_failure' ) );

		$this->assertFalse( $result, 'wp_mail should return false on failure.' );

		// Check the database log.
		global $wpdb;
		$table_name = $wpdb->prefix . 'wpflaremail_logs';
		$log_entry = $wpdb->get_row( "SELECT * FROM $table_name ORDER BY id DESC LIMIT 1" );

		$this->assertNotNull( $log_entry, 'Log entry should be created.' );
		$this->assertEquals( 'recipient@example.com', $log_entry->recipient );
		$this->assertEquals( 'failed', $log_entry->status );
		$this->assertStringContainsString( 'Invalid API token', $log_entry->error_message );
	}
}
