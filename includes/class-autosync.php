<?php
/**
 * B-east Autosync
 *
 * Auto sync orders to B-east.
 *
 * @package Beast\WooCommerce
 */

namespace Beast\WooCommerce;

/**
 * Autosync class.
 */
class Autosync {
	/**
	 * Hook into WordPress.
	 */
	public function __construct() {
		add_action( 'woocommerce_payment_complete', array( $this, 'woocommerce_payment_complete' ) );
	}

	/**
	 * Order payment completed - send order to B-east if applicable.
	 *
	 * @param int $order_id Order ID.
	 */
	public function woocommerce_payment_complete( $order_id ) {
		if ( '1' !== get_option( 'beast_autosync' ) ) {
			return;
		}

		$order = wc_get_order( $order_id );

		Plugin::create_shipment( $order_id, $order );
	}
}
