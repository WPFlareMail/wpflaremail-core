<?php
if ( ! defined( 'WPINC' ) ) {
	die;
}
?>
<div class="wrap wpflaremail-admin">
	<style>
		.wpflaremail-admin h1, .wpflaremail-admin h2 { color: #1e1b4b; font-weight: 600; margin-bottom: 20px; }
		.wpflaremail-admin .form-table th { font-weight: 600; color: #334155; }
		.wpflaremail-admin input.regular-text { border-color: #cbd5e1; }
		.wpflaremail-admin input.regular-text:focus { border-color: #4f46e5; box-shadow: 0 0 0 1px #4f46e5; }
		.wpflaremail-admin .button-primary { 
			background: linear-gradient(135deg, #4f46e5 0%, #6d28d9 100%) !important; 
			border: none !important; 
			box-shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.2) !important; 
			text-shadow: none !important; 
			color: white !important;
		}
		.wpflaremail-admin .button-primary:hover { 
			background: linear-gradient(135deg, #4338ca 0%, #5b21b6 100%) !important; 
			transform: translateY(-1px);
		}
		.wpflaremail-admin hr { border: 0; border-bottom: 1px solid #e2e8f0; margin: 30px 0; }
	</style>
	<h1><?php esc_html_e( 'WP FlareMail Settings', 'wpflaremail' ); ?></h1>
	
	<form method="post" action="options.php">
		<?php
		settings_fields( 'wpflaremail_option_group' );
		do_settings_sections( 'wpflaremail-settings' );
		submit_button( __( 'Save API Credentials', 'wpflaremail' ), 'primary' );
		?>
	</form>

	<hr/>
	<hr/>
	<h2><?php esc_html_e( 'Test Email Configuration', 'wpflaremail' ); ?></h2>
	<p><?php esc_html_e( 'Use the form below to send a test email. It will use the currently saved credentials.', 'wpflaremail' ); ?></p>
	<table class="form-table">
		<tr>
			<th scope="row"><label for="cf_test_email"><?php esc_html_e( 'Recipient Email', 'wpflaremail' ); ?></label></th>
			<td>
				<input type="email" id="cf_test_email" class="regular-text" placeholder="<?php esc_attr_e( 'you@example.com', 'wpflaremail' ); ?>" />
				<button type="button" class="button button-secondary" id="cf_send_test_btn"><?php esc_html_e( 'Send Test Email', 'wpflaremail' ); ?></button>
				<span id="cf_test_spinner" class="spinner"></span>
				<p class="description" id="cf_test_response" style="margin-top: 10px; font-weight: bold;"></p>
			</td>
		</tr>
	</table>

	<script type="text/javascript">
	jQuery(document).ready(function($) {
		$('#cf_send_test_btn').on('click', function() {
			var email = $('#cf_test_email').val();
			if (!email) {
				alert('<?php echo esc_js( __( 'Please enter an email address.', 'wpflaremail' ) ); ?>');
				return;
			}

			var $btn = $(this);
			var $spinner = $('#cf_test_spinner');
			var $response = $('#cf_test_response');

			$btn.prop('disabled', true);
			$spinner.addClass('is-active');
			$response.text('');

			$.post(ajaxurl, {
				action: 'cf_test_email',
				security: '<?php echo wp_create_nonce("wpflaremail-test"); ?>',
				email: email
			}, function(res) {
				$btn.prop('disabled', false);
				$spinner.removeClass('is-active');
				
				if (res.success) {
					$response.css('color', 'green').text(res.data);
				} else {
					$response.css('color', 'red').text(res.data);
				}
			}).fail(function() {
				$btn.prop('disabled', false);
				$spinner.removeClass('is-active');
				$response.css('color', 'red').text('<?php echo esc_js( __( 'An unexpected server error occurred.', 'wpflaremail' ) ); ?>');
			});
		});
	});
	</script>
</div>
