<?php
/**
 * VAT on/off (Shop settings → Shop details → Legal details).
 *
 * Not every shop is VAT-registered. The switch sets WooCommerce's tax options, so
 * nobody has to find them in WooCommerce's own settings:
 *
 * - On:  prices include VAT; one "VAT" rate for every order; the VAT amount is shown
 *        separately in the basket, at checkout, in emails and on invoices, and the
 *        VAT number is printed on invoices and receipts.
 * - Off: taxes are switched off, so nothing about tax or VAT is shown anywhere.
 *
 * @package Fleuriste
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bring WooCommerce's tax settings in line with the VAT switch.
 */
function fleuriste_vat_sync() {
	if ( ! class_exists( 'WC_Tax' ) || ! function_exists( 'fleuriste_company' ) ) {
		return;
	}
	$c  = fleuriste_company();
	$on = 'yes' === $c['vat_on'];
	update_option( 'woocommerce_calc_taxes', $on ? 'yes' : 'no' );
	if ( $on ) {
		update_option( 'woocommerce_prices_include_tax', 'yes' );   // Shelf prices already include VAT.
		update_option( 'woocommerce_tax_based_on', 'base' );        // Same VAT whatever the address.
		update_option( 'woocommerce_tax_display_shop', 'incl' );
		update_option( 'woocommerce_tax_display_cart', 'incl' );
		update_option( 'woocommerce_tax_total_display', 'itemized' ); // A separate "VAT" line.
		update_option( 'woocommerce_price_display_suffix', '' );

		$data = array(
			'tax_rate_country'  => '',
			'tax_rate_state'    => '',
			'tax_rate'          => wc_format_decimal( (float) $c['vat_rate'], 4 ),
			'tax_rate_name'     => __( 'VAT', 'fleuriste' ),
			'tax_rate_priority' => 1,
			'tax_rate_compound' => 0,
			'tax_rate_shipping' => 0, // Delivery fees are charged as they are.
			'tax_rate_order'    => 0,
			'tax_rate_class'    => '',
		);
		$id = (int) get_option( 'fleuriste_vat_rate_id' );
		if ( ! $id || ! WC_Tax::_get_tax_rate( $id ) ) {
			global $wpdb;
			// Re-use a standard rate called VAT if the shop already has one.
			$id = (int) $wpdb->get_var( "SELECT tax_rate_id FROM {$wpdb->prefix}woocommerce_tax_rates WHERE tax_rate_class = '' AND LOWER(tax_rate_name) = 'vat' ORDER BY tax_rate_id LIMIT 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		if ( $id ) {
			WC_Tax::_update_tax_rate( $id, $data );
		} else {
			$id = (int) WC_Tax::_insert_tax_rate( $data );
		}
		update_option( 'fleuriste_vat_rate_id', $id, false );
	}
	if ( function_exists( 'wc_delete_product_transients' ) ) {
		wc_delete_product_transients();
	}
}
