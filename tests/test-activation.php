<?php
/**
 * Class Test_Activation
 *
 * @package Wpflaremail
 */

class Test_Activation extends WP_UnitTestCase {

	/**
	 * Test that the custom database table is created on activation.
	 */
	public function test_custom_table_created() {
		global $wpdb;
		$table_name = $wpdb->prefix . 'wpflaremail_logs';
		
		// The bootstrap script manually loads the plugin, but register_activation_hook isn't fired.
		// We manually trigger the activation routine to simulate a clean install.
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		
		// Call the plugin activation function.
		activate_wpflaremail();

		$table_exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) );

		$this->assertEquals( $table_name, $table_exists );
	}
}
