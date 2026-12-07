<?php

/**
 * Plugin Name:      B-east for WooCommerce
 * Plugin URI:       https://app.b-east.nl/login
 * Description:      Integrate B-east shipping method with WooCommerce.
 * Version:          0.10.0
 * Author:           B-east Netherlands B.V.
 * License:          GPLv2 or later
 * License URI:      https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:      b-east
 * Domain Path:      /languages
 * Requires Plugins: woocommerce
 * WC requires at least: 9.9
 *
 * @package         beast
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ), true ) ) {
	require_once plugin_dir_path( __FILE__ ) . '/vendor/autoload.php';

	function b_east() {
		\Beast\WooCommerce\Plugin::load();
	}
	add_action( 'plugins_loaded', 'b_east' );
}
