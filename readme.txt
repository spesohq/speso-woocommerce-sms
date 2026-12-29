=== Speso SMS for WooCommerce ===
Contributors: speso
Tags: sms, woocommerce, notifications, otp, bulk sms, ghana
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPLv2 or later

Send automated SMS notifications to customers via Speso for order updates, registration, bulk SMS, OTP mobile login, and credit management.

== Description ==

Send your customers SMS updates about their orders through Speso.

* Order updates when an order's status changes
* A welcome message for new customers
* Bulk SMS, sent now or later
* Login with a code sent to the customer's phone
* Your SMS balance, with an email when it is low

You need a Speso business account, an SMS balance and an approved sender ID.

== Installation ==

1. Go to Plugins > Add New > Upload Plugin, choose the zip file, install it and activate it.
2. Open Speso SMS > Settings.
3. Paste your live API key from the Developer page in Speso.
4. Enter your approved sender ID and save.
5. Click Test Connection.

== Frequently Asked Questions ==

= What phone numbers work? =
Ghana numbers such as 0241234567, or international numbers that start with +.

= Can staff log in by SMS? =
No. Administrators, shop managers and other staff must use their password.

== Changelog ==

= 1.1.1 =
* Security: fake orders can no longer text links to strangers through the customer name.
* Security: one phone number gets at most 6 automatic texts an hour. Order changes made by shop staff are not limited.

= 1.1.0 =
* Security: staff accounts can no longer log in with an SMS code.
* Security: login codes are only sent to customers with an account, and are limited to one a minute and five an hour.
* Security: the API key is only sent to Speso, over a secure connection.
* Fixed: scheduled bulk SMS were sent straight away.
* Fixed: customers who saved their number as 024... could not log in by SMS.
* Fixed: order totals are now plain text, such as GHS 500.00.
* Fixed: bulk SMS sent {customer_name} and {site_name} without filling them in.
* Fixed: customers picked in an earlier search were left out of bulk SMS.
* Changed: Speso's reason is shown when an SMS fails, and costs are shown in GHS.
* Removed: unused files and a chart script loaded from another website.

= 1.0.0 =
* First release.
