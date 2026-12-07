<?php
/**
 * Main Plugin Class.
 *
 * @package Beast\WooCommerce
 */

namespace Beast\WooCommerce;

use WC_Order;

/**
 * Plugin Class.
 */
class Plugin {

	const META_NUM_COLLI = '_beast_num_colli';

	const META_PRODUCT_ID = '_beast_product_id';

	/**
	 * Undocumented variable
	 *
	 * @var self
	 */
	private static $instance;

	/**
	 * Undocumented variable
	 *
	 * @var string
	 */
	public static $version = '0.10.0';

	/**
	 * Get singleton instance of plugin.
	 *
	 * @return self
	 */
	public static function get_instance() {
		if ( ! isset( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Load the plugin.
	 *
	 * @return void
	 */
	public static function load() {
		static::conf();

		new AutoClose();
		new Autosync();
		new CreateShipment();
		new Menu();
		new MetaBox();
		new OrderList();
		new PostNL();
		new Settings();
		new Translations();
	}

	/**
	 * Set a default value for B-east's base URL if not already configured in `wp-config.php`.
	 *
	 * @return void
	 */
	protected static function conf() {
		if ( ! defined( 'BEAST_BASE_URL' ) ) {
			define( 'BEAST_BASE_URL', 'https://app.b-east.nl' );
			define( 'BEAST_API_BASE_URL', 'https://app.b-east.nl/api' );
		}
	}

	/**
	 * Undocumented function
	 *
	 * @param int      $order_id The order ID.
	 * @param WC_Order $order The Order.
	 * @return void
	 */
	public static function create_shipment( $order_id, $order ) {
		$request_label = '1' === get_option( 'beast_requestlabel' );

		$body = array(
			'first_name'       => $order->get_shipping_first_name(),
			'last_name'        => $order->get_shipping_last_name(),
			'company'          => $order->get_shipping_company(),
			'address1'         => $order->get_shipping_address_1(),
			'address2'         => $order->get_shipping_address_2(),
			'postal_code'      => $order->get_shipping_postcode(),
			'city'             => $order->get_shipping_city(),
			'region'           => $order->get_shipping_state(),
			'country'          => strtolower( $order->get_shipping_country() ),
			'email_address'    => $order->get_billing_email(),
			'phone_number'     => $order->get_billing_phone(),
			'reference'        => str_replace( ':order', $order->get_order_number(), get_option( 'beast_referencetemplate' ) ),
			'collo'            => $order->get_meta( self::META_NUM_COLLI ) ? $order->get_meta( self::META_NUM_COLLI ) : 1,
			'source'           => 'woocommerce',
			'source_reference' => $order->get_id(),
			'product_id'       => $order->get_meta( self::META_PRODUCT_ID ),
			'request_label'    => $request_label,
		);

		$items = self::shipment_items( $order );
		if ( ! empty( $items ) ) {
			$body['items'] = $items;
		}

		/**
		 * Filter the shipment sent to B-east.
		 *
		 * @param array    $body  The shipment as sent to B-east.
		 * @param WC_Order $order The order.
		 */
		$body = apply_filters( 'beast_shipment', $body, $order );

		$url      = BEAST_API_BASE_URL . '/shipments';
		$headers  = array(
			'Authorization' => 'Bearer ' . get_option( 'beast_apikey' ),
			'Accept'        => 'application/json',
			'Content-Type'  => 'application/json',
		);
		$body     = wp_json_encode( $body );
		$response = wp_remote_post( $url, compact( 'headers', 'body' ) );

		$beast_shipment = json_decode( wp_remote_retrieve_body( $response ) );

		$order->update_meta_data( 'b-east', $beast_shipment );
		$order->save();

		// If the shipment has no barcode something went wrong.
		if ( ! isset( $beast_shipment->barcode ) ) {
			return;
		}

		do_action( 'beast_label_generated', $order );

		// If we don't store labels we're done here.
		if ( ! $request_label ) {
			return;
		}

		self::download_label( $order );
	}

	/**
	 * Build the shipment's `items` from the order's line items.
	 *
	 * Virtual products and fully refunded lines are left out, as they aren't
	 * in the parcel.
	 *
	 * @param WC_Order $order The Order.
	 * @return array[]
	 */
	protected static function shipment_items( WC_Order $order ) {
		$items = array();

		foreach ( $order->get_items() as $item ) {
			$quantity = $item->get_quantity() + $order->get_qty_refunded_for_item( $item->get_id() );

			if ( $quantity < 1 ) {
				continue;
			}

			$product = $item->get_product();

			if ( $product && $product->is_virtual() ) {
				continue;
			}

			$title = wp_strip_all_tags( $item->get_name() );
			if ( '' === $title && $product ) {
				$title = wp_strip_all_tags( $product->get_name() );
			}

			$shipment_item = array(
				'title'    => mb_substr( $title, 0, 255 ),
				'quantity' => $quantity,
			);

			$sku = $product ? $product->get_sku() : '';
			if ( '' !== $sku ) {
				$shipment_item['sku'] = mb_substr( $sku, 0, 255 );
			}

			// B-east expects the value of a single piece in euros, excluding tax.
			if ( 'EUR' === $order->get_currency() ) {
				$shipment_item['value'] = max( 0, round( (float) $order->get_item_total( $item, false, false ), 2 ) );
			}

			/**
			 * Filter a single item sent to B-east. Return a falsy value to leave it out.
			 *
			 * @param array                  $shipment_item The item as sent to B-east.
			 * @param \WC_Order_Item_Product $item          The order line item.
			 * @param WC_Order               $order         The order.
			 */
			$shipment_item = apply_filters( 'beast_shipment_item', $shipment_item, $item, $order );

			if ( $shipment_item ) {
				$items[] = $shipment_item;
			}
		}

		return $items;
	}

	/**
	 * Load fresh shipment information from B-east and store it on the order.
	 *
	 * @param WC_Order $order The Order.
	 * @return bool Whether the shipment information was updated.
	 */
	public static function refresh_shipment( WC_Order $order ) {
		$beast_shipment = $order->get_meta( 'b-east' );

		if ( ! isset( $beast_shipment->id ) ) {
			return false;
		}

		$url      = BEAST_API_BASE_URL . '/shipments/' . $beast_shipment->id;
		$headers  = array(
			'Authorization' => 'Bearer ' . get_option( 'beast_apikey' ),
			'Accept'        => 'application/json',
		);
		$response = wp_remote_get( $url, compact( 'headers' ) );

		if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return false;
		}

		$fresh_shipment = json_decode( wp_remote_retrieve_body( $response ) );

		if ( ! isset( $fresh_shipment->barcode ) ) {
			return false;
		}

		$order->update_meta_data( 'b-east', $fresh_shipment );
		$order->save();

		// Fetch the label as well if we store labels and don't have this one yet.
		if ( '1' === get_option( 'beast_requestlabel' ) && ! self::label_exists_for_order( $order ) ) {
			self::download_label( $order );
		}

		return true;
	}

	/**
	 * Download the order's label from B-east into the uploads directory.
	 *
	 * @param WC_Order $order The Order.
	 * @return void
	 */
	protected static function download_label( WC_Order $order ) {
		global $wp_filesystem;

		$beast_shipment = $order->get_meta( 'b-east' );

		if ( ! isset( $beast_shipment->id ) ) {
			return;
		}

		$url      = BEAST_API_BASE_URL . '/shipments/' . $beast_shipment->id . '/label';
		$headers  = array(
			'Authorization' => 'Bearer ' . get_option( 'beast_apikey' ),
			'Accept'        => 'application/json',
		);
		$response = wp_remote_get( $url, compact( 'headers' ) );

		$upload_dir = wp_upload_dir();

		if ( empty( $upload_dir['basedir'] ) ) {
			return;
		}

		$dirname = $upload_dir['basedir'] . '/b-east';
		if ( ! file_exists( $dirname ) ) {
			wp_mkdir_p( $dirname );
		}

		$filename = self::label_filename_for_order( $order );

		WP_Filesystem();
		$wp_filesystem->put_contents( $dirname . '/' . $filename, wp_remote_retrieve_body( $response ) );
	}

	/**
	 * Check whether the order's label is stored in the uploads directory.
	 *
	 * @param WC_Order $order The Order.
	 * @return bool
	 */
	public static function label_exists_for_order( WC_Order $order ) {
		$filename = self::label_filename_for_order( $order );

		if ( '' === $filename ) {
			return false;
		}

		return file_exists( wp_get_upload_dir()['basedir'] . '/b-east/' . $filename );
	}

	/**
	 * Get the label URL for the order.
	 *
	 * @param  WC_Order $order The Order.
	 * @return string
	 */
	public static function label_filename_for_order( WC_Order $order ) {
		if ( false === is_object( $order->get_meta( 'b-east' ) ) ) {
			return '';
		}

		return 'beast-' . $order->get_id() . '-' . $order->get_meta( 'b-east' )->barcode . '.pdf';
	}

	/**
	 * Undocumented function
	 *
	 * @return array
	 */
	public static function get_account_info() {
		$transient = 'beast_account_info-' . static::$version;

		$team = get_transient( $transient );
		if ( ! $team ) {
			$headers = array(
				'Authorization' => 'Bearer ' . get_option( 'beast_apikey' ),
				'Accept'        => 'application/json',
			);

			$url           = BEAST_API_BASE_URL . '/me';
			$response      = wp_remote_get( $url, compact( 'headers' ) );
			$response_code = wp_remote_retrieve_response_code( $response );
			$team          = json_decode( wp_remote_retrieve_body( $response ), true );

			if ( 200 !== $response_code ) {
				return false;
			}

			$url               = BEAST_API_BASE_URL . '/products';
			$response          = wp_remote_get( $url, compact( 'headers' ) );
			$team['catalogue'] = array_reduce(
				json_decode( wp_remote_retrieve_body( $response ), true ),
				function ( $carry, $item ) {
					if ( isset( $carry[ $item['origin_country'] ][ $item['destination_country'] ] ) ) {
						array_push( $carry[ $item['origin_country'] ][ $item['destination_country'] ], $item );
					} else {
						$carry[ $item['origin_country'] ][ $item['destination_country'] ] = array( $item );
					}

					return $carry;
				},
				array()
			);

			set_transient( $transient, $team, 12 * HOUR_IN_SECONDS );
		}

		return $team;
	}

	/**
	 * Convert a ISO country code to the country's full name in the users locale.
	 *
	 * @param string $country_code The ISO country code to get the name for.
	 * @return string The name of the country in the user's locale.
	 */
	public static function country_code_to_country_name( $country_code ) {
		$country_code = strtoupper( $country_code );

		if ( false === extension_loaded( 'intl' ) ) {
			return $country_code;
		}

		return \Locale::getDisplayRegion( '-' . $country_code, determine_locale() );
	}
}
