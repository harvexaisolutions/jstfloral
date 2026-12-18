<?php
/**
 * Customer emails: pickup orders say "Pickup", not shipping or delivery,
 * and the shop's email address is never offered as a contact.
 *
 * @package Fleuriste
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether an order is collected from the shop.
 *
 * @param mixed $order Order.
 * @return bool
 */
function fleuriste_email_is_pickup( $order ) {
	return $order instanceof WC_Order && function_exists( 'fleuriste_order_is_pickup' ) && fleuriste_order_is_pickup( $order );
}

// Order totals (emails, order received page, My Account): "Pickup:" or "Delivery:" instead of "Shipping:".
add_filter(
	'woocommerce_get_order_item_totals',
	function ( $rows, $order ) {
		if ( ! isset( $rows['shipping'] ) || ! $order instanceof WC_Order ) {
			return $rows;
		}
		if ( fleuriste_email_is_pickup( $order ) ) {
			$rows['shipping']['label'] = __( 'Pickup:', 'fleuriste' );
			$lines                     = array();
			foreach ( $order->get_items( 'shipping' ) as $ship ) {
				$lines[] = esc_html( $ship->get_name() );
				$details = trim( (string) $ship->get_meta( 'pickup_details' ) );
				if ( '' !== $details ) {
					$lines[] = '<small>' . esc_html( $details ) . '</small>';
				}
			}
			if ( (float) $order->get_shipping_total() > 0 ) {
				$lines[] = wc_price( $order->get_shipping_total(), array( 'currency' => $order->get_currency() ) );
			}
			if ( $lines ) {
				$rows['shipping']['value'] = implode( '<br>', array_unique( $lines ) );
				$rows['shipping']['meta']  = ''; // Newer WooCommerce emails repeat the method name here.
			}
		} else {
			$rows['shipping']['label'] = __( 'Delivery:', 'fleuriste' );
		}
		return $rows;
	},
	20,
	2
);

// "Send anonymously" is about who the flowers are from when we deliver: not shown for pickup.
add_filter(
	'woocommerce_filter_fields_for_order_confirmation',
	function ( $show, $field, $fields, $context ) {
		if ( $show && isset( $field['id'] ) && 'fleuriste/send-anonymously' === $field['id'] && ! empty( $context['order'] ) && fleuriste_email_is_pickup( $context['order'] ) ) {
			return false;
		}
		return $show;
	},
	10,
	4
);

/*
 * "Order complete" email: WooCommerce says "is on its way!" for every order. A completed
 * pickup order has been collected, a completed delivery order has been delivered.
 * Only replaces WooCommerce's default wording, not text set in the email settings.
 */
add_filter(
	'woocommerce_email_subject_customer_completed_order',
	function ( $subject, $order, $email = null ) {
		if ( ! $order instanceof WC_Order || ( $email && ! in_array( trim( (string) $email->get_option( 'subject' ) ), array( '', $email->get_default_subject() ), true ) ) ) {
			return $subject;
		}
		$shop = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		return fleuriste_email_is_pickup( $order )
			/* translators: 1: shop name, 2: order number */
			? sprintf( __( 'Your %1$s order #%2$s has been collected', 'fleuriste' ), $shop, $order->get_order_number() )
			/* translators: 1: shop name, 2: order number */
			: sprintf( __( 'Your %1$s order #%2$s has been delivered', 'fleuriste' ), $shop, $order->get_order_number() );
	},
	20,
	3
);
add_filter(
	'woocommerce_email_heading_customer_completed_order',
	function ( $heading, $order, $email = null ) {
		if ( ! $order instanceof WC_Order || ( $email && ! in_array( trim( (string) $email->get_option( 'heading' ) ), array( '', $email->get_default_heading() ), true ) ) ) {
			return $heading;
		}
		return fleuriste_email_is_pickup( $order )
			? __( 'Thank you for collecting your order', 'fleuriste' )
			: __( 'Your flowers have been delivered', 'fleuriste' );
	},
	20,
	3
);

/**
 * "If you need any help…" line pointing to the phone (and WhatsApp) instead of an email address.
 *
 * @return string
 */
function fleuriste_email_help_line() {
	$info  = function_exists( 'fleuriste_contact_info' ) ? fleuriste_contact_info() : array();
	$phone = trim( (string) ( $info['phone'] ?? '' ) );
	$wa    = (string) ( $info['whatsapp'] ?? '' );
	$digit = preg_replace( '/\D+/', '', $phone );
	if ( '' === $phone ) {
		return '';
	}
	if ( '' === $wa || ( '' !== $digit && substr( $wa, -strlen( $digit ) ) === $digit ) ) {
		/* translators: %s: shop phone number */
		return sprintf( __( 'If you need any help with your order, call or WhatsApp us on %s.', 'fleuriste' ), $phone );
	}
	/* translators: 1: shop phone number, 2: WhatsApp number */
	return sprintf( __( 'If you need any help with your order, call us on %1$s or WhatsApp us on +%2$s.', 'fleuriste' ), $phone, $wa );
}

/*
 * WooCommerce ends customer emails with "please contact us at {shop email}", which shows the
 * no-reply address. Point customers to the phone instead (or drop the sentence if no phone is set).
 */
add_action(
	'woocommerce_email',
	function ( $mailer ) {
		foreach ( $mailer->get_emails() as $email ) {
			add_filter(
				'woocommerce_email_additional_content_' . $email->id,
				function ( $content ) {
					return preg_replace_callback(
						'/(?:If you need any help with your order, )?please contact us at\s+\S+@\S+?\.(?=\s|$|<)/i',
						function () {
							return fleuriste_email_help_line();
						},
						(string) $content
					);
				},
				20
			);
		}
	}
);
