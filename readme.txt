=== WPFlareMail ===
Contributors: TM3909
Tags: email, cloudflare, smtp, mailer, transactional
Requires at least: 5.6
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Replace the native, unreliable wp_mail() function with the lightning-fast Cloudflare Email Routing API. 

== Description ==

Stop using slow, unreliable SMTP plugins and save money on third-party transactional email providers. **WPFlareMail** seamlessly intercepts all outbound WordPress emails (password resets, WooCommerce receipts, form submissions) and routes them through the native Cloudflare Email API.

### Why use Cloudflare for Email?
If your domain is already using Cloudflare for DNS, you already have access to their highly-reputable, enterprise-grade email sending infrastructure for a fraction of the cost of SendGrid or Mailgun. 

This plugin makes it possible to connect WordPress directly to Cloudflare's `/email/routing/send` endpoint.

### Third-Party Services
This plugin relies on the **Cloudflare Email Service API** to function. When an email is sent via WordPress, the plugin processes the email and transmits the recipient address, sender address, subject line, and the body content payload securely over HTTPS directly to Cloudflare's servers (`api.cloudflare.com/client/v4/accounts/{account_id}/email/sending/send`).
No data is sent to our servers. By using this plugin, you agree to [Cloudflare's Terms of Service](https://www.cloudflare.com/website-terms/) and [Cloudflare's Privacy Policy](https://www.cloudflare.com/privacypolicy/).

### Features
* **Zero Overhead:** No heavy, bloated libraries. The plugin hooks directly into `pre_wp_mail` for instantaneous delivery.
* **Email Logging:** A beautiful, native WordPress interface safely logs all sent emails and any Cloudflare API connectivity errors without bloating your main options tables.
* **Test Utility:** Quickly test your Cloudflare API tokens directly from the settings page.
* **100% Native:** Uses Core WordPress HTTP APIs to ensure maximum compatibility and speed.

== Installation ==

1. Upload the entire `wpflaremail` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Navigate to **Settings > Cloudflare Email**.
4. Enter your Cloudflare API Token, Zone ID, and Sending Domain.
5. Send a Test Email to verify the connection is active. 

*(Note: Ensure your Cloudflare API Token has the "Zone.Email Routing Rules" permissions enabled).*

== Frequently Asked Questions ==

= Does Cloudflare Email support bulk newsletters? =
Cloudflare's native API is currently built for **transactional emails** (password resets, notifications, receipts). Large scale bulk-sending may be subject to your Cloudflare account's daily thresholds.

= Where do I find my Zone ID? =
Your Zone ID is located on the right-hand sidebar of your Cloudflare Dashboard when you select your domain.

= Does this bypass other SMTP plugins? =
Yes. WPFlareMail intercepts the email early in the pipeline via `pre_wp_mail`. If you have another SMTP plugin active, you should disable it to prevent conflicts.

== Screenshots ==

1. The clean, native Cloudflare Email settings screen.
2. The detailed transactional email log table.

== Changelog ==

= 1.0.1 =
* Fixed setup wizard rejecting valid credentials with "Please fill out all API Configuration fields" due to mismatched form field identifiers.

= 1.0.0 =
* Initial public release.
* Implemented core `wp_remote_post` integration with Cloudflare `/email/routing/send`.
* Added database table logging and Test Email functionalities.
