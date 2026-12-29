# Speso SMS for WooCommerce

Send your customers SMS updates about their orders through [Speso](https://business.speso.co).

## What it does

- **Order updates:** texts the customer when their order status changes.
- **Welcome message:** texts new customers when they create an account.
- **Bulk SMS:** sends one message to many customers, now or later.
- **Login by SMS:** lets customers log in with a code sent to their phone.
- **Balance:** shows your SMS balance and emails you when it is low.

## What you need

- WordPress 6.0 or newer, with WooCommerce 6.0 or newer
- PHP 7.4 or newer
- A Speso business account with approved KYC and an SMS balance
- A sender ID approved by Speso. This is the name customers see on the SMS.

## Install

1. Download the zip file from the [latest release](https://github.com/spesohq/speso-woocommerce-sms/releases/latest). Do not unzip it.
2. In WordPress, go to **Plugins > Add New > Upload Plugin**.
3. Choose the zip file, install it and activate it.
4. Open **Speso SMS > Settings**.
5. Paste your live API key. You can find it on the **Developer** page in Speso.
6. Enter your approved sender ID and save.
7. Click **Test Connection**.

Then place a small order with your own phone number and check that you get the SMS.

## Messages

Choose which order updates to send, and edit each message, in **Speso SMS > Settings**. You can use these in your messages:

| Write this | The customer sees |
|---|---|
| `{customer_name}` | Their full name |
| `{first_name}`, `{last_name}` | Their first or last name |
| `{order_id}` | The order number |
| `{order_total}` | The total, such as GHS 500.00 |
| `{order_status}` | The order status |
| `{payment_method}` | How they paid |
| `{billing_phone}` | Their phone number |
| `{site_name}` | Your shop's name |

The welcome message can only use the name fields and `{site_name}`. Bulk SMS can only use `{site_name}`, because everyone gets the same message.

## Bulk SMS

Open **Speso SMS > Bulk SMS**, choose customers or paste phone numbers, write your message and send it.

To send it later, turn on **Schedule for Later**. WordPress sends scheduled messages when someone visits your site, so a quiet site may send them a little late.

## Login by SMS

Turn on **Mobile OTP Login** in the settings. Customers will see it on the My Account page.

- The phone number must be saved on one customer account only.
- Staff accounts, such as administrators and shop managers, must use their password.
- A customer can ask for one code a minute, and up to five an hour.

## Fix common problems

| Problem | What to do |
|---|---|
| No SMS is sent | Click **Test Connection**, then check your SMS balance and that Speso approved your sender ID. |
| An order SMS failed | Open the order and read its notes. They show Speso's reason. |
| A customer gets no login code | Check that their phone number is on their account, and on no other account. |
| A scheduled SMS is late | Go to **WooCommerce > Status > Scheduled Actions** and look for `speso_sms_send_scheduled`. |

## Update the plugin

1. Back up your site.
2. Deactivate and delete the old plugin. Your settings and SMS history are kept.
3. Install the new zip file and activate it.
4. Click **Test Connection** in the settings, then place a small order to test it.

**If you use a version older than 1.1.1, update now.** Older versions have security problems.

## Help

- [Speso dashboard](https://business.speso.co)
- [Speso API guide](https://docs.speso.co)
