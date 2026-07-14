<?php
if ( ! defined( 'WPINC' ) ) {
	die;
}
?>
<?php
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only menu page slug used for tab highlighting.
$wpflaremail_current_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : 'flarepipe-email-settings';
?>
<div class="wrap wpflaremail-admin">
	<?php settings_errors(); ?>
	<style>
		.wpf-admin-wrap {
			font-family: system-ui, -apple-system, sans-serif;
			width: 100%;
			margin-top: 20px;
			color: #0f172a;
		}
		.wpf-header {
			display: flex;
			flex-direction: column;
			align-items: flex-start;
			gap: 16px;
			margin-bottom: 24px;
		}
		.wpf-brand {
			display: flex;
			align-items: center;
			gap: 12px;
		}
		.wpf-brand h1 {
			margin: 0;
			color: #025483;
			font-size: 24px;
			font-weight: 700;
			letter-spacing: -0.02em;
			line-height: 1;
		}
		.wpf-brand svg {
			flex-shrink: 0;
		}
		.wpf-tabs {
			display: inline-flex;
			background: #f1f5f9;
			padding: 4px;
			border-radius: 8px;
			gap: 4px;
		}
		.wpf-tab {
			padding: 8px 16px;
			color: #475569;
			font-weight: 500;
			font-size: 14px;
			text-decoration: none;
			border-radius: 6px;
			transition: all 0.15s ease;
		}
		.wpf-tab:hover {
			color: #1e293b;
			background: rgba(255,255,255,0.5);
		}
		.wpf-tab.active {
			background: #ffffff;
			color: #025483;
			font-weight: 600;
			box-shadow: 0 1px 3px rgba(0,0,0,0.05), 0 1px 2px rgba(0,0,0,0.1);
		}
		.wpf-layout {
			display: flex;
			gap: 32px;
			align-items: flex-start;
		}
		.wpf-content {
			flex: 1;
			min-width: 0;
		}
		.wpf-card {
			background: #ffffff;
			border: 1px solid #e2e8f0;
			border-radius: 12px;
			box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.02), 0 2px 4px -2px rgb(0 0 0 / 0.02);
			padding: 32px;
			margin-bottom: 24px;
		}
		.wpf-card h2 {
			margin-top: 0;
			font-size: 18px;
			font-weight: 600;
			color: #0f172a;
			margin-bottom: 20px;
			border-bottom: 1px solid #f1f5f9;
			padding-bottom: 16px;
		}
		.wpf-card p {
			color: #475569;
			font-size: 14px;
			margin-top: 0;
		}
		.wpf-sidebar {
			width: 300px;
			flex-shrink: 0;
			display: flex;
			flex-direction: column;
			gap: 20px;
		}
		.wpf-widget {
			background: #f8fafc;
			border: 1px solid #e2e8f0;
			border-radius: 12px;
			padding: 24px;
		}
		.wpf-widget h3 {
			margin-top: 0;
			font-size: 13px;
			text-transform: uppercase;
			letter-spacing: 0.05em;
			color: #64748b;
			font-weight: 700;
			margin-bottom: 16px;
		}
		.wpf-link-list {
			list-style: none;
			padding: 0;
			margin: 0;
		}
		.wpf-link-list li { margin-bottom: 12px; }
		.wpf-link-list li:last-child { margin-bottom: 0; }
		.wpf-link-list a {
			display: flex;
			align-items: center;
			color: #025483;
			font-weight: 500;
			text-decoration: none;
			font-size: 14px;
			gap: 8px;
		}
		.wpf-link-list a:hover {
			color: #013e63;
			text-decoration: underline;
		}
		.wpf-widget-pro {
			background: linear-gradient(135deg, #025483 0%, #2271b1 100%);
			color: white;
			border: none;
		}
		.wpf-widget-pro h3 {
			color: rgba(255,255,255,0.9);
		}
		.wpf-widget-pro p {
			font-size: 14px;
			color: rgba(255,255,255,0.9);
			line-height: 1.5;
			margin-bottom: 20px;
		}
		.wpf-btn-upgrade {
			display: block;
			text-align: center;
			background: #fb9002;
			color: white;
			border: none;
			padding: 10px 16px;
			border-radius: 6px;
			font-weight: 600;
			font-size: 14px;
			text-decoration: none;
			transition: transform 0.15s ease;
		}
		.wpf-btn-upgrade:hover {
			transform: translateY(-1px);
			color: white;
			text-decoration: none;
		}
		.wpf-card table.form-table th {
			font-weight: 500;
			color: #334155;
			padding-top: 0;
			padding-bottom: 0;
			vertical-align: middle;
		}
		.wpf-card input.regular-text {
			border: 1px solid #cbd5e1;
			border-radius: 6px;
			padding: 6px 12px;
			box-shadow: none;
			width: 100%;
			max-width: 400px;
		}
		.wpf-card input.regular-text:focus {
			border-color: #025483;
			box-shadow: 0 0 0 3px rgba(2, 84, 131, 0.15);
			outline: none;
		}
		.wpflaremail-admin .button-primary {
			background: #025483 !important;
			border: none !important;
			color: white !important;
			border-radius: 6px !important;
			padding: 4px 16px !important;
			box-shadow: 0 1px 2px rgba(0,0,0,0.1) !important;
			text-shadow: none !important;
			font-weight: 500;
		}
		.wpflaremail-admin .button-primary:hover {
			background: #013e63 !important;
			transform: translateY(-1px);
		}
		.wpflaremail-admin .button-secondary {
			background: #f1f5f9 !important;
			border: 1px solid #cbd5e1 !important;
			color: #0f172a !important;
			border-radius: 6px !important;
			font-weight: 500 !important;
		}
		.wpflaremail-admin .button-secondary:hover {
			background: #e2e8f0 !important;
			border-color: #94a3b8 !important;
		}
	</style>

	<div class="wpf-admin-wrap">
		<div class="wpf-header">
			<div class="wpf-brand">
				<h1 style="display:flex; align-items:center; margin:0;">
					<img src="<?php echo esc_url( WPFLAREMAIL_PLUGIN_URL . 'admin/assets/wordmark.svg?ver=' . FLAREPIPE_EMAIL_VERSION ); ?>" style="height: 36px; width: auto;" alt="Flarepipe" />
					<span style="margin-left:8px; color:#025483; font-weight:700; font-size:26px; line-height:1; letter-spacing:-0.02em;">Email</span>
					<?php if ( class_exists( 'WP_FlareMail_License_Manager' ) && (new WP_FlareMail_License_Manager())->is_valid() ) { echo '<span style="background:#fb9002;color:#fff;font-size:10px;padding:2px 6px;border-radius:4px;vertical-align:middle;margin-left:8px;position:relative;top:-2px;font-weight:bold;">PRO</span>'; } ?>
				</h1>
			</div>

			<nav class="wpf-tabs">
				<a href="?page=flarepipe-email-settings" class="wpf-tab <?php echo $wpflaremail_current_page === 'flarepipe-email-settings' ? 'active' : ''; ?>">Settings</a>
				<a href="?page=flarepipe-email-logs" class="wpf-tab <?php echo $wpflaremail_current_page === 'flarepipe-email-logs' ? 'active' : ''; ?>">Email Logs</a>
				<?php if ( class_exists( 'WP_FlareMail_Pro_Analytics' ) ) : ?>
				<a href="?page=wpflaremail-pro-dashboard" class="wpf-tab <?php echo $wpflaremail_current_page === 'wpflaremail-pro-dashboard' ? 'active' : ''; ?>">Deliverability</a>
				<a href="?page=wpflaremail-pro-routing" class="wpf-tab <?php echo $wpflaremail_current_page === 'wpflaremail-pro-routing' ? 'active' : ''; ?>">Routing Rules</a>
				<?php endif; ?>
			</nav>
		</div>

		<div class="wpf-layout">
			<div class="wpf-content">
				<div class="wpf-card">
					<form method="post" action="options.php">
						<?php
						settings_fields( 'wpflaremail_option_group' );
						do_settings_sections( 'flarepipe-email-settings' );
						submit_button( __( 'Save API Credentials', 'flarepipe-email' ), 'primary' );
						?>
					</form>
				</div>


				<?php if ( class_exists( 'WP_FlareMail_License_Manager' ) ) : ?>
				<div class="wpf-card">
					<h2><?php esc_html_e( 'Pro License', 'flarepipe-email' ); ?></h2>
					<form id="wpf-license-form">
						<?php do_settings_sections( 'wpflaremail-license-settings' ); ?>
						<?php
							$wpflaremail_license_manager = new WP_FlareMail_License_Manager();
							$wpflaremail_license_active = $wpflaremail_license_manager->is_valid();
						?>
						<div style="margin-top:20px; display:flex; gap:12px; align-items:center;">
							<?php if ( $wpflaremail_license_active ) : ?>
								<button type="button" id="wpf_revoke_license" class="button button-secondary" style="color:#d63638; border-color:#d63638;"><?php esc_html_e( 'Revoke License', 'flarepipe-email' ); ?></button>
							<?php else : ?>
								<button type="button" id="wpf_activate_license" class="button button-primary" style="background:#10b981 !important;"><?php esc_html_e( 'Save & Activate', 'flarepipe-email' ); ?></button>
							<?php endif; ?>
							<span id="wpf_license_spinner" class="spinner"></span>
							<span id="wpf_license_response" style="font-size:14px;font-weight:600;"></span>
						</div>
					</form>
				</div>
				<?php endif; ?>

<script>
	var wpfRestUrl = <?php echo wp_json_encode( untrailingslashit( rest_url( 'wpflaremail/v1' ) ) ); ?>;
	var wpfRestNonce = '<?php echo esc_js( wp_create_nonce( "wp_rest" ) ); ?>';
</script>
<script type="text/javascript">
				jQuery(document).ready(function($) {
					$('#wpf_unlock_token_btn').on('click', function() {
						$('#wpf_api_token_locked_wrap').hide();
						$('#wpf_api_token_unlocked_wrap').css('display', 'flex');
					});

					$('#wpf_cancel_token_btn').on('click', function() {
						$('#wpf_api_token_unlocked_wrap').hide();
						$('#wpf_api_token_locked_wrap').css('display', 'flex');
						$('#api_token').val('');
					});

					$('#cf_send_test_btn').on('click', function() {
						var email = $('#cf_test_email').val();
						var is_html = $('#cf_test_format').is(':checked') ? 1 : 0;
						if (!email) {
							alert('<?php echo esc_js( __( 'Please enter an email address.', 'flarepipe-email' ) ); ?>');
							return;
						}

						var $btn = $(this);
						var $spinner = $('#cf_test_spinner');
						var $response = $('#cf_test_response');

						$btn.prop('disabled', true);
						$spinner.addClass('is-active');
						$response.text('');
						$.ajax({
							url: wpfRestUrl + '/test-email',
							method: 'POST',
							beforeSend: function ( xhr ) {
								xhr.setRequestHeader( 'X-WP-Nonce', wpfRestNonce );
							},
							data: { email: email, is_html: is_html },
							success: function(res) {
								$btn.prop('disabled', false);
								$spinner.removeClass('is-active');
								if (res && res.success) {
									$response.css('color', '#10b981').text(res.data);
								} else {
									var errMsg = (res && res.data) ? (typeof res.data === 'string' ? res.data : (res.message || 'Error occurred.')) : (res && res.message ? res.message : 'Unknown Error');
									$response.css('color', '#ef4444').text(errMsg);
								}
							},
							error: function(xhr) {
								$btn.prop('disabled', false);
								$spinner.removeClass('is-active');
								var msg = 'Connection error.';
								if (xhr.responseJSON && xhr.responseJSON.message) {
									msg = xhr.responseJSON.message;
								}
								$response.css('color', '#ef4444').text(msg);
							}
						});
					});

					$('#wpf_activate_license').on('click', function(e) {
						e.preventDefault();
						var key = $('#license_key').val();
						var $btn = $(this);
						var $spinner = $('#wpf_license_spinner');
						var $response = $('#wpf_license_response');

						$btn.prop('disabled', true);
						$spinner.addClass('is-active');
						$response.text('');
						$.ajax({
							url: wpfRestUrl + '/activate-license',
							method: 'POST',
							beforeSend: function ( xhr ) {
								xhr.setRequestHeader( 'X-WP-Nonce', wpfRestNonce );
							},
							data: { license_key: key },
							success: function(resp) {
								$btn.prop('disabled', false);
								$spinner.removeClass('is-active');
								if (resp && resp.success) {
									$response.css('color', '#10b981').text(resp.data);
									setTimeout(function(){ window.location.href = window.location.href; }, 800);
								} else {
									$response.css('color', '#ef4444').text(resp.data || 'Failed to activate license.');
								}
							},
							error: function() {
								$btn.prop('disabled', false);
								$spinner.removeClass('is-active');
								$response.css('color', '#ef4444').text('Connection error.');
							}
						});
					});

					$('#wpf_revoke_license').on('click', function(e) {
						e.preventDefault();
						var $btn = $(this);
						var $spinner = $('#wpf_license_spinner');
						var $response = $('#wpf_license_response');

						$btn.prop('disabled', true);
						$spinner.addClass('is-active');
						$.ajax({
							url: wpfRestUrl + '/revoke-license',
							method: 'POST',
							beforeSend: function ( xhr ) {
								xhr.setRequestHeader( 'X-WP-Nonce', wpfRestNonce );
							},
							data: {},
							success: function(resp) {
								$spinner.removeClass('is-active');
								if (resp && resp.success) {
									window.location.href = window.location.href;
								} else {
									$btn.prop('disabled', false);
									$response.css('color', '#ef4444').text(resp.data || 'Failed to revoke license.');
								}
							},
							error: function() {
								$btn.prop('disabled', false);
								$spinner.removeClass('is-active');
								$response.css('color', '#ef4444').text('An unexpected server error occurred.');
							}
						});
					});
					
					$('#wpf-license-form').on('submit', function(e) {
						e.preventDefault();
					});
				});
				</script>
			</div>
			
			<aside class="wpf-sidebar">
				<div class="wpf-widget">
					<h3><?php esc_html_e( 'Test Email', 'flarepipe-email' ); ?></h3>
					<p style="font-size: 13px; color: #475569; margin-bottom: 12px;"><?php esc_html_e( 'Send a quick test string to verify your Cloudflare API credentials are valid.', 'flarepipe-email' ); ?></p>
					<div style="display:flex; flex-direction:column; gap:8px;">
						<input type="email" id="cf_test_email" class="regular-text" value="<?php echo esc_attr( get_option('admin_email') ); ?>" style="width:100%;" />
						<label style="font-size:13px; color:#475569; display:flex; align-items:center; gap:6px;">
							<input type="checkbox" id="cf_test_format" value="1" />
							<?php esc_html_e( 'Send as HTML (Default is Plaintext)', 'flarepipe-email' ); ?>
						</label>
						<button type="button" class="button button-secondary" id="cf_send_test_btn" style="width:100%; justify-content:center;"><?php esc_html_e( 'Send Test Email', 'flarepipe-email' ); ?></button>
					</div>
					<div style="margin-top: 10px; display:flex; align-items:center;">
						<span id="cf_test_spinner" class="spinner" style="float:none; margin:0 8px 0 0;"></span>
						<p class="description" id="cf_test_response" style="margin:0; font-weight: bold; font-size: 13px; line-height: 1.2;"></p>
					</div>
				</div>

				<div class="wpf-widget">
					<h3>Helpful Links</h3>
					<ul class="wpf-link-list">
						<li><a href="https://flarepipe.com/email/docs/installation" target="_blank">Getting Started & Setup <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-left: 4px; opacity: 0.6;"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg></a></li>
						<li><a href="https://flarepipe.com/email/docs/cloudflare-setup" target="_blank">Creating API Tokens <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-left: 4px; opacity: 0.6;"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg></a></li>
						<li><a href="https://flarepipe.com/email/docs/troubleshooting" target="_blank">Troubleshooting Guide <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-left: 4px; opacity: 0.6;"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg></a></li>
						<li><a href="https://dash.cloudflare.com" target="_blank">Cloudflare Dashboard <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-left: 4px; opacity: 0.6;"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg></a></li>
					</ul>
				</div>
				<?php if ( ! class_exists( 'WP_FlareMail_Pro_Analytics' ) ) : ?>
				<div class="wpf-widget wpf-widget-pro">
					<h3>Upgrade to Pro</h3>
					<p>Unlock Analytics, WooCommerce Injection, and Advanced Routing Rules.</p>
					<a href="https://flarepipe.com/email/pricing" target="_blank" class="wpf-btn-upgrade">Get Flarepipe Email Pro</a>
				</div>
				<?php endif; ?>
			</aside>
		</div>
	</div>
</div>
