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

		if ( $this->is_local_pickup( $order ) ) {
			return;
		}

		if ( ! $order->needs_shipping() ) {
			return;
		}

		Plugin::create_shipment( $order_id, $order );
	}

	/**
	 * Check whether the order is to be picked up locally rather than shipped.
	 *
	 * @param \WC_Order $order Order.
	 * @return bool
	 */
	protected function is_local_pickup( $order ) {
		$pickup_method_ids = array( 'local_pickup', 'pickup_location' );

		foreach ( $order->get_shipping_methods() as $shipping_method ) {
			if ( in_array( $shipping_method->get_method_id(), $pickup_method_ids, true ) ) {
				return true;
			}
		}

		return false;
	}
}
