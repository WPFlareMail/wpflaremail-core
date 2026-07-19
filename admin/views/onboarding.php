<?php
if ( ! defined( 'WPINC' ) ) {
	die;
}
$flarepipe_email_site_domain = wp_parse_url( home_url(), PHP_URL_HOST );
if ( strpos( $flarepipe_email_site_domain, 'www.' ) === 0 ) {
	$flarepipe_email_site_domain = substr( $flarepipe_email_site_domain, 4 );
}
?>
<div class="wrap flarepipe-email-admin flarepipe-email-onboarding" style="display:flex; gap: 30px; margin-top:20px;">
	<style>
		.flarepipe-email-onboarding { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif; background: #f8f9ff; padding: 20px; border-radius: 12px; }
		.flarepipe-email-col-main { flex: 1; background: #ffffff; padding: 40px; border-radius: 12px; box-shadow: 0px 4px 20px rgba(11, 28, 48, 0.04), 0px 12px 40px rgba(11, 28, 48, 0.08); border: none; }
		.flarepipe-email-col-side { width: 320px; }
		.flarepipe-email-col-side .widget { background: #eff4ff; padding: 25px; border-radius: 12px; border: none; margin-bottom: 20px; }
		.flarepipe-email-col-side h3 { margin-top: 0; color: #1e293b; font-size: 16px; margin-bottom: 15px;}
		.flarepipe-email-col-side ul { margin: 0; padding-left: 15px; }
		.flarepipe-email-col-side li { margin-bottom: 10px; color: #475569; }
		.flarepipe-email-col-side a { color: #005891; text-decoration: none; font-weight: 500; }
		.flarepipe-email-col-side a:hover { text-decoration: underline; }
		
		.flarepipe-email-step { display: none; }
		.flarepipe-email-step.active { display: block; animation: fadeIn 0.4s ease; }
		@keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
		
		.wt-input { width: 100%; padding: 12px 14px; background: #ffffff; border: 1px solid rgba(193, 199, 210, 0.5); border-radius: 6px; box-sizing: border-box; font-size: 14px; margin-top: 6px; transition: all 0.2s; }
		.wt-input:focus { border-color: #005891; outline: none; box-shadow: 0 0 0 4px rgba(0, 88, 145, 0.15); }
		.wt-label { font-weight: 600; color: #334155; display: block; margin-top: 20px; }
		
		.wt-btn-primary { background: linear-gradient(135deg, #005891 0%, #2271b1 100%); color: white; border: none; padding: 12px 24px; border-radius: 6px; font-weight: 600; cursor: pointer; display: inline-block; margin-top: 25px; text-decoration: none; transition: transform 0.2s;}
		.wt-btn-primary:hover { transform: translateY(-1px); box-shadow: 0 4px 6px -1px rgba(0, 88, 145, 0.2); }
	</style>

	<div class="flarepipe-email-col-main">
		<!-- STEP 1: CREDENTIALS -->
		<div id="step-1" class="flarepipe-email-step active">
			<div style="display: flex; align-items: center; margin-bottom: 20px; gap: 15px;">
				<h1 style="margin:0; font-size: 28px; color: #005891; font-weight: 700; letter-spacing: -0.02em; display: flex; align-items: center; gap: 10px;">
					Welcome to 
					<img src="<?php echo esc_url( FLAREPIPE_EMAIL_PLUGIN_URL . 'admin/assets/wordmark.svg?ver=' . FLAREPIPE_EMAIL_VERSION ); ?>" style="height: 48px; width: auto; flex-shrink: 0; transform: translateY(4px);" alt="Flarepipe" />
					<span style="transform: translateY(4px);">Email</span>
				</h1>
			</div>
			<p style="color: #64748b; font-size: 15px; margin-bottom:30px;">Let's get your Cloudflare Email Service linked securely so you can bypass unreliable servers.</p>
			
			<label class="wt-label">Sender Domain</label>
			<input type="text" id="ob_domain" class="wt-input" value="<?php echo esc_attr( $flarepipe_email_site_domain ); ?>" placeholder="example.com" />
			<p class="description">The domain configured in Cloudflare Email Service.</p>

			<label class="wt-label">Cloudflare Account ID</label>
			<input type="text" id="ob_account" class="wt-input" placeholder="023e105f4ecef8ad9ca31a8372d0c353" />
			<p class="description">Your 32-character account identifier.</p>

			<label class="wt-label">Cloudflare API Token</label>
			<input type="text" id="ob_token" class="wt-input" placeholder="vGox_bXYZ..." />
			<p class="description">Needs 'Account > Email Sending' Edit permissions.</p>

			<button id="btn_save_creds" class="wt-btn-primary">Save Credentials & Finish &rarr;</button>
			<span id="creds_spinner" class="spinner" style="float:none; margin-top:30px;"></span>
			<p id="creds_error" style="color:red; display:none;"></p>
		</div>

	</div>

	<!-- RIGHT SIDEBAR -->
	<div class="flarepipe-email-col-side">
		<div class="widget">
			<h3>Need help finding things?</h3>
			<ul>
				<li>
					<a href="https://dash.cloudflare.com/profile/api-tokens" target="_blank">Get your API Token</a>
					<br/><small style="color:#94a3b8">Create a custom token with Account > Email Sending > Edit. <a href="https://developers.cloudflare.com/fundamentals/api/get-started/create-token/" target="_blank" style="text-decoration: underline; color: #64748b; font-size: 11px;">Read Docs</a></small>
				</li>
				<li style="margin-top:15px">
					<a href="https://dash.cloudflare.com/?to=/:account/:zone" target="_blank">Find your Account ID</a>
					<br/><small style="color:#94a3b8">Scroll down on your domain dashboard sidebar to locate it. <a href="https://developers.cloudflare.com/fundamentals/setup/find-account-and-zone-ids/" target="_blank" style="text-decoration: underline; color: #64748b; font-size: 11px;">Read Docs</a></small>
				</li>
				<li style="margin-top:15px">
					<a href="https://developers.cloudflare.com/email-service/" target="_blank">Configuring Sender Domain</a>
					<br/><small style="color:#94a3b8">Review Cloudflare's official guide on configuring your domain for Email Service.</small>
				</li>
			</ul>
		</div>
		<div class="widget">
			<h3>Resources</h3>
			<ul>
				<li><a href="https://flarepipe.com/email/docs" target="_blank">Flarepipe Email Documentation</a></li>
				<li><a href="https://flarepipe.com/support" target="_blank">Get Support</a></li>
			</ul>
		</div>
	</div>

</div>

<script>
	var flarepipeRestUrl = <?php echo wp_json_encode( untrailingslashit( rest_url( 'flarepipe-email/v1' ) ) ); ?>;
	var flarepipeRestNonce = '<?php echo esc_js( wp_create_nonce( "wp_rest" ) ); ?>';
</script>
<script type="text/javascript">
jQuery(document).ready(function($) {
	var $btn = $('#btn_save_creds');

	$('#btn_save_creds').click(function() {
		var domain = $('#ob_domain').val();
		var accountId = $('#ob_account').val();
		var apiToken = $('#ob_token').val();

		if (!domain || !accountId || !apiToken) {
			alert('Please fill out all API Configuration fields.');
			return;
		}

		$btn.prop('disabled', true).text('Saving...');
		$.ajax({
			url: flarepipeRestUrl + '/save-settings',
			method: 'POST',
			beforeSend: function ( xhr ) {
				xhr.setRequestHeader( 'X-WP-Nonce', flarepipeRestNonce );
			},
			data: {
				domain: domain,
				account_id: accountId,
				api_token: apiToken
			},
			success: function(resp) {
				if (resp && resp.success) {
					$btn.text('Saved!');
					setTimeout(finishOnboarding, 800);
				} else {
					alert('Failed to save configuration.');
					$btn.prop('disabled', false).text('Save Credentials & Finish →');
				}
			},
			error: function() {
				alert('Connection error.');
				$btn.prop('disabled', false).text('Save Credentials & Finish →');
			}
		});
	});

	function finishOnboarding() {
		window.location.href = <?php echo wp_json_encode( admin_url( 'admin.php?page=flarepipe-email-settings' ) ); ?>;
	}
});
</script>
