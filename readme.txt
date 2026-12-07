=== B-east for WooCommerce ===
Contributors: zachtwaarcas
Tags: woocommerce, shipping
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.0
Stable tag: 0.10.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

B-east for WooCommerce is a WordPress plugin to add the B-east shipping option to your WooCommerce shop.

== Description ==

With this extension, you can send your WooCommerce shop orders directly to B-east. Your shipping labels will be available in WooCommerce's back end!

== Installation ==

= Manual installation =
1. Download the plugin
2. Go to WordPress admin and go to Plugins > Add New Plugin
3. Select Upload Plugin
4. Choose the zip file
5. Activate the plugin!

= Setting up the plugin =
1. Go to WooCommerce > B-east
2. Enter your B-east API key

== Frequently Asked Questions ==

= How do I get a B-east API key? =

Contact B-east customer support at info@b-east.nl.

== 3rd Party Services ==

Our plugin connects to third-party services. We use WooCommerce order data to create a shipping label via B-east's API. More information can be found at https://app.b-east.nl/privacy-policy.

== Changelog ==

= 0.10 =
* Add compatibility for third-party plugins with distinct house numbers.

= 0.9 =
* Also send the order items to B-east.

= 0.8 =
* Check whether the order contains items that need shipping before auto-syncing.

= 0.7 =
* Added a bulk action to fetch fresh shipment data from B-east.

= 0.6 =
* Update the B-east corporate identity.
* Skip autosync for local pickup worders.
* Printing labels in bulk now opens in a new tab.
* Send logical order numbers to B-east instead of internal order IDs.

= 0.5 =
* Added a feature to print labels in bulk from the order list.
* Product selection has been fixed.

= 0.4 =
* Added the ability to automatically set an order to 'completed' when it receives a label from B-east.

= 0.3 =
* Added the ability to change the reference which is sent to B-east.
* Added the ability to automatically send orders to B-east.
* Added the ability to send orders to B-east without immediately requesting labels.

= 0.2 =
* Option to choose shipping product.

= 0.1 =
* Initial release.
