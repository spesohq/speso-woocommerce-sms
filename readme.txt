=== Speso SMS for WooCommerce ===
Contributors: speso
Tags: sms, woocommerce, notifications, otp, bulk sms, ghana
Requires at least: 6.0
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Send automated SMS notifications to customers via Speso for order updates, registration, bulk SMS, OTP mobile login, and credit management.

== Description ==

Speso SMS for WooCommerce integrates your WooCommerce store with the Speso SMS platform to send automated, real-time notifications to your customers in Ghana and beyond.

**Features:**

= Dashboard =
* Real-time SMS statistics
* Credit balance overview
* Recent SMS activity log
* 14-day visual usage chart

= Bulk SMS =
* Select multiple customer recipients
* Message character counter (160 char / SMS count)
* Placeholder support
* Custom phone numbers input
* Send history tracking

= Credit Management =
* Live balance display
* Usage history log
* Low balance email alerts
* Month-to-date credit usage

= Order Notifications =
* SMS on: Processing, Completed, Refunded, Pending, On Hold, Cancelled
* Fully customizable message templates with placeholders
* Order notes on each SMS send/fail

= Registration =
* Welcome SMS on new customer sign-up

= Mobile OTP Login =
* Allow customers to log in with mobile number + SMS OTP code
* Integrates with WooCommerce My Account page

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`
2. Activate through the 'Plugins' menu
3. Navigate to **Speso SMS** in the admin menu
4. Go to **Settings** and enter your API key from https://business.speso.co/developers
5. Configure your sender ID, triggers, and templates

== Frequently Asked Questions ==

= Where do I get my API key? =
Log in to https://business.speso.co and go to Developers > API Keys.

= What phone number format is supported? =
The plugin auto-formats Ghana numbers (0XXXXXXXXX → +233XXXXXXXXX) and passes international numbers as-is.

= Can I send bulk SMS to specific customers? =
Yes! The Bulk SMS tab lets you search and select customers or paste custom phone numbers.

= What placeholders are available in templates? =
{customer_name}, {first_name}, {last_name}, {order_id}, {order_total}, {order_status}, {site_name}, {billing_phone}, {payment_method}

== Changelog ==

= 1.0.0 =
* Initial release

== Upgrade Notice ==

= 1.0.0 =
First release.
