<?php
if ( ! defined( 'WPINC' ) ) {
	die;
}
?>
<?php
$current_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : 'wpflaremail-settings';
?>
<div class="wrap wpflaremail-admin">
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
			width: 36px;
			height: 36px;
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
		.wpf-accordion {
			border: 1px solid #e2e8f0;
			border-radius: 8px;
			margin-bottom: 16px;
			background: #ffffff;
			overflow: hidden;
		}
		.wpf-accordion summary {
			background: #f8fafc;
			padding: 16px 20px;
			font-weight: 600;
			font-size: 15px;
			color: #0f172a;
			cursor: pointer;
			list-style: none;
			display: flex;
			align-items: center;
			justify-content: space-between;
			transition: background 0.15s ease;
		}
		.wpf-accordion summary:hover {
			background: #f1f5f9;
		}
		.wpf-accordion summary::-webkit-details-marker {
			display: none;
		}
		.wpf-accordion summary::after {
			content: "+";
			font-size: 20px;
			line-height: 1;
			color: #64748b;
		}
		.wpf-accordion[open] summary::after {
			content: "−";
		}
		.wpf-accordion[open] summary {
			border-bottom: 1px solid #e2e8f0;
			background: #ffffff;
		}
		.wpf-accordion-content {
			padding: 24px 20px;
		}
		.wpf-accordion-content h3 {
			margin-top: 24px;
			margin-bottom: 12px;
			font-size: 15px;
			color: #025483;
		}
		.wpf-accordion-content h3:first-child {
			margin-top: 0;
		}
		.wpf-accordion-content ol, .wpf-accordion-content ul {
			margin-bottom: 20px;
			padding-left: 20px;
		}
		.wpf-accordion-content li {
			margin-bottom: 8px;
		}
		.wpf-accordion-content p {
			margin-bottom: 16px;
		}
	</style>

	<div class="wpf-admin-wrap">
		<div class="wpf-header">
			<div class="wpf-brand">
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 163.29 166.15">
					<path fill="#025483" d="M80.76,92.4s50.21-59.39,51.05-60.23.92-1.79.35-2.37-1.59-.76-2.65.08-66.33,52.05-66.33,52.05l-58.55-12.98s-4.03-.65-4.58-4.24,3.35-5.22,3.35-5.22L93.33,24.48,156.18.21s2.68-.91,5.31,1.08,1.59,6.02,1.59,6.02l-40.03,140.64s-.95,4.65-4.5,4.65-5.62-3.33-5.62-3.33l-32.17-56.86Z"/>
					<path fill="#fb9002" d="M49.65,144.52c-11.07,10.19-24.1,16.88-39.62,21.63.43-17.57,8.01-33,17.84-47.35-6.34.97-11.12,2.5-17.39,4.56,6.79-22.05,25.93-35.99,47.55-28.18,5.25,1.9,10.61,4.57,13.75,9.48,12.74,19.96,3.42,44.49-18.7,54.29l.97-17.19c-1.3.19-2.73,1.23-4.39,2.76Z"/>
				</svg>
				<h1>WP FlairMail<?php if ( class_exists( 'WP_FlareMail_License_Manager' ) && (new WP_FlareMail_License_Manager())->is_valid() ) { echo '<span style="background:#fb9002;color:#fff;font-size:10px;padding:2px 6px;border-radius:4px;vertical-align:middle;margin-left:8px;position:relative;top:-2px;font-weight:bold;">PRO</span>'; } ?></h1>
			</div>

			<nav class="wpf-tabs">
				<a href="?page=wpflaremail-settings" class="wpf-tab <?php echo $current_page === 'wpflaremail-settings' ? 'active' : ''; ?>">Settings</a>
				<a href="?page=wpflaremail-logs" class="wpf-tab <?php echo $current_page === 'wpflaremail-logs' ? 'active' : ''; ?>">Email Logs</a>
				<a href="?page=wpflaremail-documentation" class="wpf-tab <?php echo $current_page === 'wpflaremail-documentation' ? 'active' : ''; ?>">Documentation</a>
				<?php if ( class_exists( 'WP_FlareMail_Pro_Analytics' ) ) : ?>
				<a href="?page=wpflaremail-pro-dashboard" class="wpf-tab <?php echo $current_page === 'wpflaremail-pro-dashboard' ? 'active' : ''; ?>">Deliverability</a>
				<a href="?page=wpflaremail-pro-routing" class="wpf-tab <?php echo $current_page === 'wpflaremail-pro-routing' ? 'active' : ''; ?>">Routing Rules</a>
				<?php endif; ?>
			</nav>
		</div>

		<div class="wpf-layout">
			<div class="wpf-content">
				<div class="wpf-card" style="line-height: 1.6; padding: 0; background: transparent; border: none; box-shadow: none;">
					<h2 style="margin-top: 0; font-size: 18px; font-weight: 600; color: #0f172a; margin-bottom: 8px; border:none; padding-bottom:0;">Configuration Guide</h2>
					<p style="margin-bottom: 24px; color: #475569;">Click on each section below to find instructions for retrieving your configuration details.</p>

					<details class="wpf-accordion" id="doc-domain">
						<summary>Sender Domain</summary>
						<div class="wpf-accordion-content">
							<p>Your sender domain is the root domain verified and registered in Cloudflare Email Service that you want to send emails from.</p>
							<p><strong>Example:</strong> If your web address is <code>https://www.example.com</code>, your sender domain is usually <code>example.com</code>.</p>
							<p style="font-weight: 600; margin-top:20px;">Need to configure Email Service first?</p>
							<ol>
								<li>Log in to <a href="https://dash.cloudflare.com" target="_blank">Cloudflare</a>.</li>
								<li>Go to <strong>Build</strong> &gt; <strong>Compute</strong> &gt; <strong>Email Service</strong> &gt; <strong>Email Sending</strong> and click <strong>Onboard Domain</strong> in the upper right.</li>
								<li>Choose "Zone" (your domain). Leave "subdomain" blank unless you want to send your emails from a subdomain (not likely). Then click <strong>Done</strong>.</li>
							</ol>
						</div>
					</details>

					<details class="wpf-accordion" id="doc-account_id">
						<summary>Cloudflare Account ID</summary>
						<div class="wpf-accordion-content">
							<p>The Account ID securely links your API request to your Cloudflare account.</p>
							<ol>
								<li>Log in to your <a href="https://dash.cloudflare.com" target="_blank">Cloudflare Dashboard</a>.</li>
								<li>Select your domain from the list.</li>
								<li>On the main domain overview page, scroll down and look at the right sidebar.</li>
								<li>Under the <strong>API</strong> section, you will find your <strong>Account ID</strong>.</li>
								<li>Click to copy this 32-character string and paste it into the plugin settings.</li>
							</ol>
						</div>
					</details>

					<details class="wpf-accordion" id="doc-api_token">
						<summary>Cloudflare API Token</summary>
						<div class="wpf-accordion-content">
							<p>To securely route your emails through Cloudflare, WP Flare Mail requires an API Token restricted to your specific domain rules.</p>
							
							<h3>1. Access API Tokens</h3>
							<ol>
								<li>Log in to your <a href="https://dash.cloudflare.com" target="_blank">Cloudflare Dashboard</a>.</li>
								<li>Click the <strong>Profile</strong> icon in the top right corner and select <strong>My Profile</strong>.</li>
								<li>In the left sidebar, click <strong>API Tokens</strong>.</li>
							</ol>

							<h3>2. Create a Custom Token</h3>
							<ol>
								<li>Click the blue <strong>Create Token</strong> button.</li>
								<li>Scroll down and click <strong>Get started</strong> next to <strong>Create Custom Token</strong>.</li>
								<li>Give the token a clear name, such as <code>WPFlareMail Plugin</code>.</li>
							</ol>

							<h3>3. Configure Permissions</h3>
							<p style="margin-bottom: 8px;">Under the Permissions section, configure exactly one row as follows:</p>
							<ul style="list-style-type:disc;">
								<li>First dropdown: <strong>Account</strong></li>
								<li>Second dropdown: <strong>Email Sending</strong></li>
								<li>Third dropdown: <strong>Edit</strong></li>
							</ul>

							<h3>4. Account Resources</h3>
							<p style="margin-bottom: 8px;">Since standard email endpoints operate per-account, you typically configure this as:</p>
							<ul style="list-style-type:disc;">
								<li>First dropdown: <strong>Include</strong></li>
								<li>Second dropdown: <strong>All accounts</strong> (Or specify the specific account)</li>
							</ul>

							<h3>5. Finalize</h3>
							<ol style="margin-bottom: 0;">
								<li>Click <strong>Continue to summary</strong> at the bottom.</li>
								<li>Review the permissions and click <strong>Create Token</strong>.</li>
								<li>Copy the generated API token (it will only be shown once) and paste it into the Settings tab.</li>
							</ol>
						</div>
					</details>
				</div>
			</div>
			
			<aside class="wpf-sidebar">
				<div class="wpf-widget">
					<h3>Helpful Links</h3>
					<ul class="wpf-link-list">
						<li><a href="https://dash.cloudflare.com" target="_blank">Cloudflare Dashboard</a></li>
						<li><a href="https://developers.cloudflare.com/email-service/" target="_blank">Email Service Docs</a></li>
					</ul>
				</div>
				<?php if ( ! class_exists( 'WP_FlareMail_Pro_Analytics' ) ) : ?>
				<div class="wpf-widget wpf-widget-pro">
					<h3>Upgrade to Pro</h3>
					<p>Unlock Analytics, WooCommerce Injection, and Advanced Routing Rules.</p>
					<a href="https://wpflaremail.com/pro" target="_blank" class="wpf-btn-upgrade">Get WP Flare Mail Pro</a>
				</div>
				<?php endif; ?>
			</aside>
		</div>
	</div>
</div>

<script>
// Auto-open accordion if hash is in URL
document.addEventListener('DOMContentLoaded', function() {
    var hash = window.location.hash;
    if (hash) {
        var el = document.querySelector(hash);
        if (el && el.tagName === 'DETAILS') {
            el.open = true;
            setTimeout(function() {
                el.scrollIntoView({behavior: 'smooth', block: 'start'});
            }, 100);
        }
    }
});
</script>
