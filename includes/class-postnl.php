<?php
/**
 * Compatibility with PostNL for WooCommerce.
 *
 * @package Beast\WooCommerce
 */

namespace Beast\WooCommerce;

use WC_Order;

/**
 * When PostNL's "Use PostNL address-field" setting (`reorder_nl_address`) is
 * enabled, Dutch addresses are entered with separate fields: `address_1` only
 * holds the street and the house number is stored in separate order meta.
 * B-east expects the house number in the first address line, so we put it back.
 */
class PostNL {

	/**
	 * Order meta in which PostNL stores the shipping house number, for both the
	 * classic and the block checkout.
	 *
	 * In the block checkout PostNL copies it there from its checkout block's
	 * extension data, so it stays empty when that block isn't on the page.
	 */
	const META_HOUSE_NUMBER = '_shipping_house_number';

	/**
	 * Order meta in which WooCommerce itself stores PostNL's `postnl/house_number`
	 * additional checkout field in the block checkout.
	 */
	const META_BLOCKS_HOUSE_NUMBER = '_wc_shipping/postnl/house_number';

	/**
	 * Hook into the shipment request.
	 */
	public function __construct() {
		add_filter( 'beast_shipment', array( $this, 'add_house_number' ), 10, 2 );
	}

	/**
	 * Append PostNL's separate house number to the first address line.
	 *
	 * The order meta is only filled when the order was placed with PostNL's
	 * address fields, so orders keep working after that setting is switched
	 * off or PostNL is deactivated.
	 *
	 * PostNL only splits Dutch addresses. For other countries its field is
	 * hidden but not cleared, so a stale value may still be saved on the order.
	 *
	 * @param array    $shipment The shipment as sent to B-east.
	 * @param WC_Order $order    The order.
	 * @return array
	 */
	public function add_house_number( $shipment, $order ) {
		if ( 'NL' !== strtoupper( (string) $order->get_shipping_country() ) ) {
			return $shipment;
		}

		$house_number = trim( (string) $order->get_meta( self::META_HOUSE_NUMBER ) );

		if ( '' === $house_number ) {
			$house_number = trim( (string) $order->get_meta( self::META_BLOCKS_HOUSE_NUMBER ) );
		}

		if ( '' === $house_number ) {
			return $shipment;
		}

		$shipment['address1'] = trim( $shipment['address1'] . ' ' . $house_number );

		return $shipment;
	}
}
