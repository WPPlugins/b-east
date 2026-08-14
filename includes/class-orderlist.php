<?php
/**
 * Hook into WooCommerce's order list
 *
 * @package Beast\WooCommerce
 */

namespace Beast\WooCommerce;

use setasign\Fpdi\Fpdi;

/**
 * Order list class.
 */
class OrderList {

	const COLUMN_NAME = 'b-east';

	/**
	 * Add hooks.
	 */
	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'admin_footer', array( $this, 'add_options_modal_to_footer' ) );
		add_action( 'admin_notices', array( $this, 'show_refresh_notice' ) );

		if ( Utils::hpos_is_enabled() ) {
			add_filter( 'manage_woocommerce_page_wc-orders_columns', array( $this, 'add_beast_column' ) );
			add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( $this, 'fill_beast_column' ), 10, 2 );
			add_filter( 'bulk_actions-woocommerce_page_wc-orders', array( $this, 'add_bulk_actions' ) );
			add_filter( 'handle_bulk_actions-woocommerce_page_wc-orders', array( $this, 'handle_bulk_action' ), 10, 3 );
		} else {
			add_filter( 'manage_edit-shop_order_columns', array( $this, 'add_beast_column' ) );
			add_action( 'manage_shop_order_posts_custom_column', array( $this, 'fill_beast_column' ), 10, 2 );
			add_filter( 'bulk_actions-edit-shop_order', array( $this, 'add_bulk_actions' ) );
			add_filter( 'handle_bulk_actions-edit-shop_order', array( $this, 'handle_bulk_action' ), 10, 3 );
		}
	}

	/**
	 * Undocumented function
	 *
	 * @return void
	 */
	public function enqueue_scripts() {
		if ( ! Utils::current_screen_is_orders() ) {
			return;
		}

		add_thickbox();

		wp_enqueue_script(
			'beast_order-list',
			plugin_dir_url( __DIR__ ) . 'assets/js/order-list.js',
			array( 'thickbox' ),
			Plugin::$version,
			array( 'in_footer' => true )
		);

		wp_localize_script(
			'beast_order-list',
			'beast_order_list',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'beast_order_list' ),
			)
		);
	}

	/**
	 * Add a B-east column to the order list.
	 *
	 * @param string[] $columns Columns array.
	 * @return string[]
	 */
	public function add_beast_column( $columns ) {
		$src = plugin_dir_url( __DIR__ ) . 'assets/img/logo.png';

		$columns[ static::COLUMN_NAME ] = '<img src="' . esc_url( $src ) . '" height="20" alt="B-east">';

		return $columns;
	}

	/**
	 * Fill the B-east colum in the order list.
	 *
	 * @param string        $column_name       Name of the column.
	 * @param int|\WC_Order $order_or_order_id The order.
	 * @return void
	 */
	public function fill_beast_column( $column_name, $order_or_order_id ) {
		if ( static::COLUMN_NAME !== $column_name ) {
			return;
		}

		$account = Plugin::get_account_info();

		$order = $order_or_order_id instanceof \WC_Order ? $order_or_order_id : wc_get_order( $order_or_order_id );

		$beast_shipment = $order->get_meta( 'b-east' );

		$product_id = (int) $order->get_meta( Plugin::META_PRODUCT_ID );

		if ( '' !== $product_id && isset( $account['catalogue'][ wc_get_base_location()['country'] ][ $order->get_shipping_country() ] ) ) {
			foreach ( $account['catalogue'][ wc_get_base_location()['country'] ][ $order->get_shipping_country() ] as $product ) {
				if ( $product['id'] === $product_id ) {
					echo '<p style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="' . esc_attr( $product['name'] ) . '">';
					echo esc_html( $product['name'] );
					echo '</p>';
				}
			}
		}

		if ( isset( $beast_shipment->barcode ) ) {
			echo '<p style="display: flex; align-items:center; gap: .5rem">';

			$label_path = '/b-east/' . Plugin::label_filename_for_order( $order );
			$wp_upload  = wp_get_upload_dir();
			$beast_url  = BEAST_BASE_URL . '/shipments/' . $beast_shipment->id;

			if ( isset( $beast_shipment->carrier_barcode ) ) {
				echo esc_html( $beast_shipment->carrier_barcode );
			} else {
				echo esc_html( $beast_shipment->barcode );
			}

			if ( file_exists( $wp_upload['basedir'] . $label_path ) ) {
				echo '<a target="_blank" href="' . esc_url( $wp_upload['baseurl'] . $label_path ) . '">';
				echo '<span class="dashicons dashicons-printer help-tip" data-tooltip title="' . esc_attr__( 'Print label', 'b-east' ) . '"></span>';
				echo '</a>';
			}

			echo '<a target="_blank" href="' . esc_url( $beast_url ) . '">';
			echo '<span class="dashicons dashicons-external help-tip" data-tooltip title="' . esc_attr__( 'Open shipment in B-east', 'b-east' ) . '"></span>';
			echo '</a>';

			echo '</p>';
		} elseif ( isset( $beast_shipment->errors ) ) {
			$errors = (array) $beast_shipment->errors;
			$errors = array_merge( ...array_values( $errors ) );

			echo '<span class="dashicons dashicons-warning help-tip" data-tooltip title="' . esc_attr( join( "\n", $errors ) ) . '"></span>';
		}
	}

	/**
	 * Add B-east bulk action.
	 *
	 * @param array $actions Actions array.
	 * @return array
	 */
	public function add_bulk_actions( $actions ) {
		$actions['beast_options'] = '[B-east] ' . __( 'Select product', 'b-east' );
		$actions['to_beast']      = '[B-east] ' . __( 'Request label', 'b-east' );
		$actions['beast_print']   = '[B-east] ' . __( 'Print labels', 'b-east' );
		$actions['beast_refresh'] = '[B-east] ' . __( 'Refresh shipment info', 'b-east' );

		return $actions;
	}

	/**
	 * Handle B-east bulk action.
	 *
	 * @param string $sendback The redirect URL.
	 * @param string $doaction The action being taken.
	 * @param array  $items The items to take the action on. Accepts an array of IDs of posts, comments, terms, links, plugins, attachments, or users.
	 * @return string The redirect URL.
	 */
	public function handle_bulk_action( $sendback, $doaction, $items ) {
		if ( 'to_beast' === $doaction ) {
			foreach ( $items as $order_id ) {
				$order = wc_get_order( $order_id );

				Plugin::create_shipment( $order->get_id(), $order );
			}
		} elseif ( 'beast_options' === $doaction ) {
			$num_colli = isset( $_REQUEST['beast_num_colli'] ) ? (int) $_REQUEST['beast_num_colli'] : null;

			foreach ( $items as $order_id ) {
				$order = wc_get_order( $order_id );

				if ( $num_colli ) {
					$order->update_meta_data( Plugin::META_NUM_COLLI, $num_colli );
					$order->save();
				}

				if ( isset( $_REQUEST['beast_product_id'][ $order->get_shipping_country() ] ) ) {
					$product_id = (int) $_REQUEST['beast_product_id'][ $order->get_shipping_country() ];

					if ( $product_id ) {
						$order->update_meta_data( Plugin::META_PRODUCT_ID, $product_id );
						$order->save();
					}
				}
			}
		} elseif ( 'beast_print' === $doaction ) {
			$label_paths = array_map(
				function ( $order_id ) {
					$order = wc_get_order( $order_id );

					if ( false === is_object( $order->get_meta( 'b-east' ) ) ) {
						Plugin::create_shipment( $order_id, $order );
					}

					return Plugin::label_filename_for_order( $order );
				},
				$items
			);

			$fpdi       = new Fpdi();
			$upload_dir = wp_upload_dir()['basedir'] . '/b-east';

			foreach ( $label_paths as $label_path ) {
				$page_count = $fpdi->setSourceFile( $upload_dir . DIRECTORY_SEPARATOR . $label_path );
				for ( $page_no = 1; $page_no <= $page_count; $page_no++ ) {
					$page_id = $fpdi->importPage( $page_no );
					$sizing  = $fpdi->getTemplatesize( $page_id );
					$fpdi->AddPage( $sizing['orientation'], $sizing );
					$fpdi->useImportedPage( $page_id );
				}
			}

			$fpdi->Output();

			exit;
		} elseif ( 'beast_refresh' === $doaction ) {
			$refreshed = 0;

			foreach ( $items as $order_id ) {
				$order = wc_get_order( $order_id );

				if ( $order && Plugin::refresh_shipment( $order ) ) {
					++$refreshed;
				}
			}

			$sendback = add_query_arg(
				array(
					'beast_refreshed' => $refreshed,
					'beast_selected'  => count( $items ),
				),
				$sendback
			);
		}

		return $sendback;
	}

	/**
	 * Report the result of the 'Refresh shipment info' bulk action.
	 *
	 * @return void
	 */
	public function show_refresh_notice() {
		if ( ! Utils::current_screen_is_orders() || ! isset( $_REQUEST['beast_refreshed'] ) ) {
			return;
		}

		$refreshed = (int) $_REQUEST['beast_refreshed'];
		$selected  = isset( $_REQUEST['beast_selected'] ) ? (int) $_REQUEST['beast_selected'] : $refreshed;
		$skipped   = max( 0, $selected - $refreshed );

		$message = sprintf(
			/* translators: %d: number of orders. */
			_n( 'Loaded fresh shipment information for %d order.', 'Loaded fresh shipment information for %d orders.', $refreshed, 'b-east' ),
			$refreshed
		);

		if ( $skipped ) {
			$message .= ' ' . sprintf(
				/* translators: %d: number of orders. */
				_n( '%d order has no shipment in B-east yet.', '%d orders have no shipment in B-east yet.', $skipped, 'b-east' ),
				$skipped
			);
		}

		printf(
			'<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
			$skipped ? 'warning' : 'success',
			esc_html( $message )
		);
	}

	/**
	 * Prepare the modal contenst for the 'Set options' bulk action.
	 */
	public function add_options_modal_to_footer() {
		if ( ! Utils::current_screen_is_orders() ) {
			return;
		}

		$account       = Plugin::get_account_info();
		$base_location = wc_get_base_location()['country'];

		if ( empty( $account['catalogue'][ $base_location ] ) ) {
			return;
		}
		?>
		<div id="beast-options-modal" style="display:none">
			<form>
				<table>
					<tr>
						<th scope="row">
							<label for="num-colli"><?php esc_html_e( 'Number of parcels', 'b-east' ); ?></label>
						</th>
						<td>
							<input name="beast_num_colli" id="num-colli" type="text" inputmode="numeric" pattern="\d*" value="1" style="width:100%" />
						</td>
					</tr>
					<tr>
						<td colspan="2">
							<hr>
						</td>
					</tr>
					<?php foreach ( $account['catalogue'][ $base_location ] as $country => $products ) : ?>
						<tr>
							<th scope="row">
								<label for="product-<?php echo esc_attr( $country ); ?>">
									<?php echo esc_html( Plugin::country_code_to_country_name( $country ) ); ?>
								</label>
							</th>
							<td>
								<select name="beast_product_id[<?php echo esc_attr( $country ); ?>]" id="product-<?php echo esc_attr( $country ); ?>" style="width:100%">
									<?php foreach ( $products as $product ) : ?>
										<option value="<?php echo esc_attr( $product['id'] ); ?>"><?php echo esc_html( $product['name'] ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
					<?php endforeach; ?>
					<tr>
						<td colspan="2">
							<hr>
						</td>
					</tr>
					<tr>
						<td></td>
						<td>
							<button class="button primary" type="submit"><?php echo esc_html__( 'Submit' ); ?></button>
						</td>
					</tr>
				</table>
			</form>
		</div>
		<?php
	}
}
