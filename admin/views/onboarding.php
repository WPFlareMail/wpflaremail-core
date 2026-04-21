<?php
if ( ! defined( 'WPINC' ) ) {
	die;
}
$admin_email = get_option('admin_email');
$site_domain = wp_parse_url( home_url(), PHP_URL_HOST );
if ( strpos( $site_domain, 'www.' ) === 0 ) {
	$site_domain = substr( $site_domain, 4 );
}
?>
<div class="wrap wpflaremail-admin wpflaremail-onboarding" style="display:flex; gap: 30px; margin-top:20px;">
	<style>
		.wpflaremail-onboarding { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif; background: #f8f9ff; padding: 20px; border-radius: 12px; }
		.wpflaremail-col-main { flex: 1; background: #ffffff; padding: 40px; border-radius: 12px; box-shadow: 0px 4px 20px rgba(11, 28, 48, 0.04), 0px 12px 40px rgba(11, 28, 48, 0.08); border: none; }
		.wpflaremail-col-side { width: 320px; }
		.wpflaremail-col-side .widget { background: #eff4ff; padding: 25px; border-radius: 12px; border: none; margin-bottom: 20px; }
		.wpflaremail-col-side h3 { margin-top: 0; color: #1e293b; font-size: 16px; margin-bottom: 15px;}
		.wpflaremail-col-side ul { margin: 0; padding-left: 15px; }
		.wpflaremail-col-side li { margin-bottom: 10px; color: #475569; }
		.wpflaremail-col-side a { color: #005891; text-decoration: none; font-weight: 500; }
		.wpflaremail-col-side a:hover { text-decoration: underline; }
		
		.wpflaremail-step { display: none; }
		.wpflaremail-step.active { display: block; animation: fadeIn 0.4s ease; }
		@keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
		
		.wt-input { width: 100%; padding: 12px 14px; background: #ffffff; border: 1px solid rgba(193, 199, 210, 0.5); border-radius: 6px; box-sizing: border-box; font-size: 14px; margin-top: 6px; transition: all 0.2s; }
		.wt-input:focus { border-color: #005891; outline: none; box-shadow: 0 0 0 4px rgba(0, 88, 145, 0.15); }
		.wt-label { font-weight: 600; color: #334155; display: block; margin-top: 20px; }
		
		.wt-btn-primary { background: linear-gradient(135deg, #005891 0%, #2271b1 100%); color: white; border: none; padding: 12px 24px; border-radius: 6px; font-weight: 600; cursor: pointer; display: inline-block; margin-top: 25px; text-decoration: none; transition: transform 0.2s;}
		.wt-btn-primary:hover { transform: translateY(-1px); box-shadow: 0 4px 6px -1px rgba(0, 88, 145, 0.2); }
		.wt-btn-subscribe { background: #fd9000; color: white; border: none; padding: 12px 24px; border-radius: 6px; font-weight: 600; cursor: pointer; display: inline-block; margin-top: 25px; transition: transform 0.2s;}
		.wt-btn-subscribe:hover { transform: translateY(-1px); box-shadow: 0 4px 6px -1px rgba(253, 144, 0, 0.3); }
		.wt-btn-secondary { background: transparent; color: #64748b; border: 1px solid rgba(193, 199, 210, 0.5); padding: 12px 24px; border-radius: 6px; font-weight: 600; cursor: pointer; display: inline-block; margin-top: 25px; margin-left: 10px; text-decoration: none;}
		.wt-btn-secondary:hover { background: #f1f5f9; }
		
		.wt-progress { display: flex; margin-bottom: 30px; gap: 10px; }
		.wt-dot { width: 12px; height: 12px; border-radius: 50%; background: #e5eeff; }
		.wt-dot.active { background: #005891; }
	</style>

	<div class="wpflaremail-col-main">
		<div class="wt-progress">
			<div class="wt-dot active" id="dot-1"></div>
			<div class="wt-dot" id="dot-2"></div>
		</div>

		<!-- STEP 1: CREDENTIALS -->
		<div id="step-1" class="wpflaremail-step active">
			<div style="display: flex; align-items: center; margin-bottom: 20px; gap: 15px;">
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 163.29 166.15" style="width: 48px; height: 48px; flex-shrink: 0;">
					<path fill="#025483" d="M80.76,92.4s50.21-59.39,51.05-60.23.92-1.79.35-2.37-1.59-.76-2.65.08-66.33,52.05-66.33,52.05l-58.55-12.98s-4.03-.65-4.58-4.24,3.35-5.22,3.35-5.22L93.33,24.48,156.18.21s2.68-.91,5.31,1.08,1.59,6.02,1.59,6.02l-40.03,140.64s-.95,4.65-4.5,4.65-5.62-3.33-5.62-3.33l-32.17-56.86Z"/>
					<path fill="#fb9002" d="M49.65,144.52c-11.07,10.19-24.1,16.88-39.62,21.63.43-17.57,8.01-33,17.84-47.35-6.34.97-11.12,2.5-17.39,4.56,6.79-22.05,25.93-35.99,47.55-28.18,5.25,1.9,10.61,4.57,13.75,9.48,12.74,19.96,3.42,44.49-18.7,54.29l.97-17.19c-1.3.19-2.73,1.23-4.39,2.76Z"/>
				</svg>
				<h1 style="margin:0; font-size: 28px; color: #005891; font-weight: 700; letter-spacing: -0.02em;">Welcome to WPFlareMail.</h1>
			</div>
			<p style="color: #64748b; font-size: 15px; margin-bottom:30px;">Let's get your Cloudflare Email Service linked securely so you can bypass unreliable servers.</p>
			
			<label class="wt-label">Sender Domain</label>
			<input type="text" id="ob_domain" class="wt-input" value="<?php echo esc_attr( $site_domain ); ?>" placeholder="example.com" />
			<p class="description">The domain configured in Cloudflare Email Service.</p>

			<label class="wt-label">Cloudflare Account ID</label>
			<input type="text" id="ob_account" class="wt-input" placeholder="023e105f4ecef8ad9ca31a8372d0c353" />
			<p class="description">Your 32-character account identifier.</p>

			<label class="wt-label">Cloudflare API Token</label>
			<input type="text" id="ob_token" class="wt-input" placeholder="vGox_bXYZ..." />
			<p class="description">Needs 'Account > Email Sending' Edit permissions.</p>

			<button id="btn_save_creds" class="wt-btn-primary">Save Credentials & Continue &rarr;</button>
			<span id="creds_spinner" class="spinner" style="float:none; margin-top:30px;"></span>
			<p id="creds_error" style="color:red; display:none;"></p>
		</div>

		<!-- STEP 2: SUBSCRIBE -->
		<div id="step-2" class="wpflaremail-step">
			<h1 style="margin:0 0 10px 0; font-size: 24px;">Credentials Locked In! 🔒</h1>
			<p style="color: #64748b; font-size: 15px; margin-bottom:30px;">Before you send your first test email, would you like to receive important security updates and product announcements from the WPFlareMail team?</p>
			
			<label class="wt-label">Your Email</label>
			<input type="email" id="ob_email" class="wt-input" value="<?php echo esc_attr( $admin_email ); ?>" />
			
			<div>
				<button id="btn_subscribe" class="wt-btn-subscribe">Subscribe & Finish</button>
				<button id="btn_skip" class="wt-btn-secondary">Skip</button>
				<span id="sub_spinner" class="spinner" style="float:none; margin-top:30px;"></span>
			</div>
		</div>

	</div>

	<!-- RIGHT SIDEBAR -->
	<div class="wpflaremail-col-side">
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
				<li><a href="https://wpflaremail.com/docs" target="_blank">WPFlareMail Documentation</a></li>
				<li><a href="https://wpflaremail.com/support" target="_blank">Get Support</a></li>
			</ul>
		</div>
	</div>

</div>

<script>
	var wpfRestUrl = '<?php echo esc_url_raw( rest_url( "wpflaremail/v1" ) ); ?>';
	var wpfRestNonce = '<?php echo wp_create_nonce( "wp_rest" ); ?>';
</script>
<script type="text/javascript">
jQuery(document).ready(function($) {
	var $btn = $('#btn_save_creds');
	var $nav1 = $('#dot-1');
	var $nav2 = $('#dot-2');

	$('#btn_save_creds').click(function() {
		var domain = $('#ob_domain').val();
		var accountId = $('#wpf_account_id').val();
		var apiToken = $('#wpf_api_token').val();

		if (!domain || !accountId || !apiToken) {
			alert('Please fill out all API Configuration fields.');
			return;
		}

		$btn.prop('disabled', true).text('Saving...');
		$.ajax({
			url: wpfRestUrl + '/save-settings',
			method: 'POST',
			beforeSend: function ( xhr ) {
				xhr.setRequestHeader( 'X-WP-Nonce', wpfRestNonce );
			},
			data: {
				domain: domain,
				account_id: accountId,
				api_token: apiToken
			},
			success: function(resp) {
				if (resp && resp.success) {
					$btn.text('Saved!');
					setTimeout(function() {
						$('#step-1').removeClass('active').hide();
						$('#step-2').addClass('active').show();
						$nav1.removeClass('active');
						$nav2.addClass('active');
					}, 1000);
				} else {
					alert('Failed to save configuration.');
					$btn.prop('disabled', false).text('Save Credentials & Continue →');
				}
			},
			error: function() {
				alert('Connection error.');
				$btn.prop('disabled', false).text('Save Credentials & Continue →');
			}
		});
	});

	function finishOnboarding() {
		window.location.href = '<?php echo admin_url("admin.php?page=wpflaremail-settings"); ?>';
	}

	$('#btn_skip').click(function() {
		finishOnboarding();
	});

	$('#btn_subscribe').click(function() {
		var email = $('#subscribe_email').val();
		var $subBtn = $('#btn_subscribe');
		if (!email) {
			alert('Please enter an email address.');
			return;
		}

		$subBtn.prop('disabled', true).text('Subscribing...');
		$.ajax({
			url: wpfRestUrl + '/subscribe',
			method: 'POST',
			beforeSend: function ( xhr ) {
				xhr.setRequestHeader( 'X-WP-Nonce', wpfRestNonce );
			},
			data: { email: email },
			success: function() {
				finishOnboarding();
			},
			error: function() {
				finishOnboarding();
			}
		});
	});
});
</script>
