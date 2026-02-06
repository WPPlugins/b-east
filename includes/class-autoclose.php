<?php
/**
 * B-east Auto Close
 *
 * Auto close orders when a B-east label is generated.
 *
 * @package Beast\WooCommerce
 */

namespace Beast\WooCommerce;

/**
 * AutoClose class.
 */
class AutoClose {
	/**
	 * Hook into WordPress.
	 */
	public function __construct() {
		add_action( 'beast_label_generated', array( $this, 'beast_label_generated' ) );
	}

	/**
	 * Order payment completed - send order to B-east if applicable.
	 *
	 * @param \WC_Order|int $order Order ID or instance.
	 */
	public function beast_label_generated( $order ) {
		if ( '1' !== get_option( 'beast_close_orders' ) ) {
			return;
		}

		$order = $order instanceof \WC_Order ? $order : wc_get_order( $order );

		if ( $order ) {
			$order->update_status(
				\Automattic\WooCommerce\Enums\OrderStatus::COMPLETED,
				__( 'Order shipped with B-east.', 'b-east' )
			);
		}
	}
}
