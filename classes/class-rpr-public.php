<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly.

/**
 * The public-facing functionality of the plugin.
 *
 * @link       https://wpspins.com/
 * @since      1.0.0
 *
 * @package    Wpspins
 * @subpackage Wpspins/classes
 */

/**
 * The public-facing functionality of the plugin.
 */
class wpx_clz_RPR_Public {

	/**
	 * Initialize the checkout validation hooks.
	 *
	 * @return void
	 */
	public function __construct() {
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'wpspins_restrict_classic_checkout' ), 10, 2 );
		add_action( 'woocommerce_store_api_checkout_update_order_meta', array( $this, 'wpspins_restrict_store_api_checkout' ) );
	}

	/**
	 * Restrict the classic shortcode checkout.
	 *
	 * @param array    $data   Submitted checkout data.
	 * @param WP_Error $errors Checkout validation errors.
	 * @return void
	 */
	public function wpspins_restrict_classic_checkout( $data, $errors ) {
		$billing_address = $this->get_address_from_array( $data, 'billing' );
		$shipping_address = $this->get_address_from_array( $data, 'shipping' );
		$error_message = $this->get_restriction_error( $billing_address, $shipping_address );

		if ( $error_message ) {
			$errors->add( 'wpspins_rpr_restricted_location', $error_message );
		}
	}

	/**
	 * Restrict the Checkout block and Store API checkout.
	 *
	 * @param WC_Order $order Checkout draft order.
	 * @throws Automattic\WooCommerce\StoreApi\Exceptions\RouteException When an address is restricted.
	 * @return void
	 */
	public function wpspins_restrict_store_api_checkout( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$billing_address = $this->get_address_from_order( $order, 'billing' );
		$shipping_address = $this->get_address_from_order( $order, 'shipping' );
		$error_message = $this->get_restriction_error( $billing_address, $shipping_address );

		if ( $error_message ) {
			throw new Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
				'wpspins_rpr_restricted_location',
				esc_html( $error_message ),
				400
			);
		}
	}

	/**
	 * Build an address from submitted classic checkout data.
	 *
	 * @param array  $data Checkout data.
	 * @param string $type Address type, billing or shipping.
	 * @return array
	 */
	private function get_address_from_array( $data, $type ) {
		return array(
			'country'  => isset( $data[ $type . '_country' ] ) ? wc_clean( $data[ $type . '_country' ] ) : '',
			'state'    => isset( $data[ $type . '_state' ] ) ? wc_clean( $data[ $type . '_state' ] ) : '',
			'postcode' => isset( $data[ $type . '_postcode' ] ) ? wc_clean( $data[ $type . '_postcode' ] ) : '',
		);
	}

	/**
	 * Build an address from an order.
	 *
	 * @param WC_Order $order Order object.
	 * @param string   $type  Address type, billing or shipping.
	 * @return array
	 */
	private function get_address_from_order( $order, $type ) {
		return array(
			'country'  => wc_clean( $order->{ 'get_' . $type . '_country' }() ),
			'state'    => wc_clean( $order->{ 'get_' . $type . '_state' }() ),
			'postcode' => wc_clean( $order->{ 'get_' . $type . '_postcode' }() ),
		);
	}

	/**
	 * Get the restriction error for a pair of checkout addresses.
	 *
	 * @param array $billing_address  Billing address.
	 * @param array $shipping_address Shipping address.
	 * @return string
	 */
	private function get_restriction_error( $billing_address, $shipping_address ) {
		$restriction_type = get_option( WPX_CLZ_PLUGIN_NAME . '_restrict_based_on', 'shipping' );

		if ( in_array( $restriction_type, array( 'billing', 'both' ), true ) && $this->is_address_restricted( $billing_address ) ) {
			return $this->format_error_message( $billing_address );
		}

		if ( in_array( $restriction_type, array( 'shipping', 'both' ), true ) && $this->is_address_restricted( $shipping_address ) ) {
			return $this->format_error_message( $shipping_address );
		}

		return '';
	}

	/**
	 * Determine whether an address matches a restricted ZIP code or region.
	 *
	 * @param array $address Address data.
	 * @return bool
	 */
	private function is_address_restricted( $address ) {
		$restricted_zipcodes = array_filter(
			array_map( 'trim', explode( ',', (string) get_option( WPX_CLZ_PLUGIN_NAME . '_restricted_zipcodes', '' ) ) )
		);
		$restricted_regions = (array) get_option( WPX_CLZ_PLUGIN_NAME . '_zone_regions', array() );
		$country = strtoupper( $address['country'] );
		$state = strtoupper( $address['state'] );
		$postcode = trim( $address['postcode'] );

		if ( '' !== $postcode && in_array( $postcode, $restricted_zipcodes, true ) ) {
			return true;
		}

		if ( in_array( 'country:' . $country, $restricted_regions, true ) ) {
			return true;
		}

		if ( in_array( 'state:' . $country . ':' . $state, $restricted_regions, true ) ) {
			return true;
		}

		foreach ( WC()->countries->get_continents() as $continent_code => $continent ) {
			if (
				in_array( $country, $continent['countries'], true ) &&
				in_array( 'continent:' . $continent_code, $restricted_regions, true )
			) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Replace message placeholders using the address that caused the error.
	 *
	 * @param array $address Restricted address.
	 * @return string
	 */
	private function format_error_message( $address ) {
		$message = get_option( WPX_CLZ_PLUGIN_NAME . '_error', '' );

		if ( empty( $message ) ) {
			$message = __( 'We are sorry for the inconvenience, we are unable to ship to this address!', 'region-or-zip-code-restriction' );
		}

		return strtr(
			$message,
			array(
				'{state}'   => $address['state'],
				'{country}' => $address['country'],
				'{zipcode}' => $address['postcode'],
			)
		);
	}
}

new wpx_clz_RPR_Public();
