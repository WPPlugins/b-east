<?php
/**
 * Hook into WordPress' settings API.
 *
 * @package Beast\WooCommerce
 */

namespace Beast\WooCommerce;

/**
 * Settings class
 */
class Settings {
	/**
	 * Add hooks.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'admin_init' ) );
	}

	/**
	 * Register settigns and fields.
	 *
	 * @return void
	 */
	public function admin_init() {
		register_setting( 'b-east', 'beast_apikey', array( 'sanitize_callback' => array( $this, 'sanitize_apikey' ) ) );
		register_setting( 'b-east', 'beast_referencetemplate', array( 'default' => 'WooCommerce order #:order' ) );
		register_setting( 'b-east', 'beast_requestlabel', array( 'default' => '1' ) );
		register_setting( 'b-east', 'beast_autosync' );
		register_setting( 'b-east', 'beast_close_orders' );

		add_settings_section(
			'b-east',
			__( 'B-east', 'b-east' ),
			array( $this, 'settings_section_callback' ),
			'b-east'
		);

		add_settings_field(
			'beast_apikey',
			__( 'API key', 'b-east' ),
			array( $this, 'apikey_callback' ),
			'b-east',
			'b-east',
			array( 'label_for' => 'beast_apikey' )
		);

		add_settings_field(
			'beast_referencetemplate',
			__( 'Reference template', 'b-east' ),
			array( $this, 'referencetemplate_callback' ),
			'b-east',
			'b-east',
			array( 'label_for' => 'beast_referencetemplate' )
		);

		add_settings_field(
			'beast_requestlabel',
			__( 'Request label', 'b-east' ),
			array( $this, 'requestlabel_callback' ),
			'b-east',
			'b-east'
		);

		add_settings_field(
			'beast_autosync',
			__( 'Autosync', 'b-east' ),
			array( $this, 'autosync_callback' ),
			'b-east',
			'b-east'
		);

		add_settings_field(
			'beast_close_orders',
			__( 'Close orders', 'b-east' ),
			array( $this, 'close_orders_callback' ),
			'b-east',
			'b-east'
		);

		add_action( 'updated_option', array( $this, 'invalidate_transient' ) );
	}

	/**
	 * Settings section callback.
	 *
	 * @return void
	 */
	public function settings_section_callback() {}

	/**
	 * API key field callback.
	 *
	 * @return void
	 */
	public function apikey_callback() {
		?>
		<input type="text" class="regular-text" name="beast_apikey" id="beast_apikey" value="<?php form_option( 'beast_apikey' ); ?>">
		<?php
	}

	/**
	 * Reference template field callback.
	 *
	 * @return void
	 */
	public function referencetemplate_callback() {
		?>
		<input type="text" class="regular-text" name="beast_referencetemplate" id="beast_referencetemplate" value="<?php form_option( 'beast_referencetemplate' ); ?>">
		<p class="description"><?php esc_html_e( 'This template is used as an order reference in B-east. Use ":order" as a placeholder for the order number.', 'b-east' ); ?></p>
		<?php
	}

	/**
	 * Request label field callback.
	 *
	 * @return void
	 */
	public function requestlabel_callback() {
		?>
		<label for="beast_requestlabel">
			<input name="beast_requestlabel" type="checkbox" id="beast_requestlabel" value="1" <?php checked( '1', get_option( 'beast_requestlabel' ) ); ?> />
			<?php esc_html_e( 'Directly request a label', 'b-east' ); ?>
			<p class="description"><?php esc_html_e( 'When an order is sent to B-east, directly request a label. The order immediately gets a barcode from the carrier, but cannot be modified anymore.', 'b-east' ); ?></p>
		</label>
		<?php
	}

	/**
	 * Autosync field callback.
	 *
	 * @return void
	 */
	public function autosync_callback() {
		?>
		<label for="beast_autosync">
			<input name="beast_autosync" type="checkbox" id="beast_autosync" value="1" <?php checked( '1', get_option( 'beast_autosync' ) ); ?> />
			<?php esc_html_e( 'Automatically synchronize new orders', 'b-east' ); ?>
			<p class="description"><?php esc_html_e( 'Automatically send an order to B-east when it is paid.', 'b-east' ); ?></p>
		</label>
		<?php
	}

	/**
	 * Autosync field callback.
	 *
	 * @return void
	 */
	public function close_orders_callback() {
		?>
		<label for="beast_close_orders">
			<input name="beast_close_orders" type="checkbox" id="beast_close_orders" value="1" <?php checked( '1', get_option( 'beast_close_orders' ) ); ?> />
			<?php esc_html_e( 'Close orders when a label is generated', 'b-east' ); ?>
		</label>
		<?php
	}

	/**
	 * API key field sanitizer.
	 *
	 * @param string $apikey API key to sanitize.
	 * @return string
	 */
	public function sanitize_apikey( $apikey ) {
		$headers = array(
			'Authorization' => 'Bearer ' . $apikey,
			'Accept'        => 'application/json',
		);

		$url           = BEAST_API_BASE_URL . '/me';
		$response      = wp_remote_get( $url, compact( 'headers' ) );
		$response_code = wp_remote_retrieve_response_code( $response );

		if ( 401 === $response_code ) {
			add_settings_error( 'beast_apikey', 'invalid', __( 'Invalid API key', 'b-east' ) );
		}

		return $apikey;
	}

	/**
	 * Remove account info transient on API key change.
	 *
	 * @param string $option Name of the updated option.
	 * @return void
	 */
	public function invalidate_transient( $option ) {
		if ( 'beast_apikey' === $option ) {
			delete_transient( 'beast_account_info-' . Plugin::$version );
		}
	}
}
