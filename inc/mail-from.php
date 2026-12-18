<?php
/**
 * Every email the website sends comes from one address (Shop settings → Shop details →
 * "Send emails from", noreply@jstfloral.mu by default), with the shop's name.
 * No Reply-To pointing at the shop: customers contact the shop by phone or WhatsApp.
 *
 * @package Fleuriste
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The sending address.
 *
 * @return string
 */
function fleuriste_mail_from() {
	$c    = function_exists( 'fleuriste_company' ) ? fleuriste_company() : array();
	$from = isset( $c['email_from'] ) ? trim( (string) $c['email_from'] ) : '';
	return is_email( $from ) ? $from : 'noreply@jstfloral.mu';
}

/**
 * Where replies should go (the shop's contact email), or ''.
 *
 * @return string
 */
function fleuriste_mail_reply_to() {
	$c  = function_exists( 'fleuriste_company' ) ? fleuriste_company() : array();
	$to = isset( $c['email'] ) ? trim( (string) $c['email'] ) : '';
	return ( is_email( $to ) && strtolower( $to ) !== strtolower( fleuriste_mail_from() ) ) ? $to : '';
}

/**
 * Shop name for the "From" line.
 *
 * @return string
 */
function fleuriste_mail_from_name() {
	return wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
}

// WordPress emails (accounts, password resets, the theme's own messages).
add_filter( 'wp_mail_from', 'fleuriste_mail_from', 99 );
add_filter( 'wp_mail_from_name', 'fleuriste_mail_from_name', 99 );

// WooCommerce emails (order confirmations, status updates, invoices).
add_filter( 'woocommerce_email_from_address', 'fleuriste_mail_from', 99 );
add_filter( 'woocommerce_email_from_name', 'fleuriste_mail_from_name', 99 );

// Customers are not invited to reply by email: no Reply-To is added (WooCommerce's own stays as it is).

// Once: the shop's private email is contact@jstfloral.mu.
add_action(
	'init',
	function () {
		if ( get_option( 'fleuriste_contact_email_v1' ) ) {
			return;
		}
		update_option( 'fleuriste_contact_email_v1', time(), false );
		$c = get_option( 'fleuriste_company', array() );
		$c = is_array( $c ) ? $c : array();
		$c['email'] = 'contact@jstfloral.mu';
		update_option( 'fleuriste_company', $c, false );
	},
	40
);
