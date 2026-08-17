=== PHPVibe Payment Email Instructions ===
Contributors: phpvibe
Tags: woocommerce, email, payment instructions, bank transfer, payment gateways
Requires at least: 5.8
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show clear payment instructions in WooCommerce order emails using the details already saved in each payment gateway.

== Description ==

PHPVibe Payment Email Instructions is a small free WooCommerce utility that adds a clean payment instructions box to customer order emails.

Instead of copying bank details or payment notes into another plugin, it reads customer-facing information directly from WooCommerce payment gateway settings.

For Direct bank transfer / BACS, it can also show the bank account table saved in WooCommerce, including account name, bank name, account details, IBAN, and BIC / Swift.

The plugin also adds an optional "Manage your order" button under the instructions box so customers can quickly return to their order page.

== Features ==

* Pulls Direct bank transfer / BACS instructions from WooCommerce settings.
* Pulls BACS account details from WooCommerce account details.
* Reads common customer-facing gateway fields such as instructions, email_instructions, payment_instructions, customer_instructions, receipt_instructions, and customer_message.
* Optional extra note per gateway, useful for third-party gateways that store instructions in custom fields.
* Optional "Manage your order" button linking customers directly to their order page.
* Uses the WooCommerce email base color for the button by default.
* Choose which customer order emails should include the instructions.
* Position control: before order summary, after order summary, or before customer details.
* Option to remove WooCommerce's default BACS email output to prevent duplicate bank details.
* Plain text email support.
* Lightweight admin screen with gateway detection status.
* No tracking, no external service, no customer data sent anywhere.
* HPOS compatible.

== Installation ==

1. Upload the plugin ZIP from Plugins > Add New > Upload Plugin.
2. Activate the plugin.
3. Go to WooCommerce > Payment Email Instructions.
4. Keep the defaults or select the emails and position you prefer.
5. Make sure your payment gateway instructions are filled in under WooCommerce > Settings > Payments.

== Frequently Asked Questions ==

= Does this replace WooCommerce bank transfer settings? =

No. It uses the existing WooCommerce Direct bank transfer settings and account table.

= Will bank details appear twice? =

By default, the plugin hides WooCommerce's default BACS email output and replaces it with the cleaner plugin box. You can disable this option in settings.

= Does it work with third-party gateways? =

It works automatically when the gateway stores customer-facing instructions in common setting fields. If a third-party gateway stores instructions differently, use the optional extra note field for that gateway.

= Does the Manage your order button work for guest orders? =

Yes. Logged-in customers receive the My Account order URL. Guest orders receive the WooCommerce order received URL with the order key.

= Does this plugin send data outside my website? =

No. It has no tracking, no API calls, and no external service dependency.

== Changelog ==

= 1.0.3 =
* Polished free-plugin admin screen.
* Added quick status cards for enabled state, detected gateways, BACS accounts, and selected emails.
* Added direct admin links to WooCommerce payment, bank transfer, and email settings.
* Added gateway detection badges.
* Added lightweight email preview.
* Added option to use WooCommerce email base color for the Manage your order button.
* Added plugin translation loading and Domain Path header.
* Improved readme, licensing metadata, and free-plugin presentation.

= 1.0.2 =
* Added optional Manage your order button under the payment instructions box.
* Added editable button text.
* Added plain-text email order link.

= 1.0.1 =
* Added BACS account table rendering.
* Added generic gateway instruction detection.
* Added selected email controls.
* Added HPOS compatibility declaration.

= 1.0.0 =
* Initial release.
