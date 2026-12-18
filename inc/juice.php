<?php
/**
 * Payment option "Juice (send to mobile)": the customer sends the money from the
 * MCB Juice app to the shop's mobile number.
 *
 * Turned on and off, and set up (number, name on the account, wording), with the
 * other payment options in Shop settings → Payment methods. The order waits as
 * "Awaiting payment" until the shop marks it as paid on the Orders & Deliveries board.
 *
 * The customer sees the amount, number and reference (the order number) at checkout,
 * on the order confirmation page, in My Account and in the order email, with a
 * WhatsApp button to send the payment screenshot.
 *
 * @package Fleuriste
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FLEURISTE_JUICE = 'fleuriste_juice';

if ( class_exists( 'WC_Payment_Gateway' ) ) {
	/**
	 * Juice (send to mobile).
	 */
	class Fleuriste_Juice_Gateway extends WC_Payment_Gateway {

		/**
		 * Set up.
		 */
		public function __construct() {
			$this->id                 = FLEURISTE_JUICE;
			$this->icon               = '';
			$this->has_fields         = false;
			$this->method_title       = __( 'Juice (send to mobile)', 'fleuriste' );
			$this->method_description = __( 'The customer sends the payment from the Juice app to your mobile number. The order waits as "Awaiting payment" until you mark it as paid on the Orders & Deliveries board.', 'fleuriste' );
			$this->supports           = array( 'products' );
			$this->init_form_fields();
			$this->init_settings();
			$this->title       = $this->get_option( 'title' );
			$this->description = $this->get_option( 'description' );
		}

		/**
		 * Settings.
		 */
		public function init_form_fields() {
			$this->form_fields = array(
				'enabled'     => array(
					'title'   => __( 'Turn on', 'fleuriste' ),
					'type'    => 'checkbox',
					'label'   => __( 'Offer Juice (send to mobile) at checkout', 'fleuriste' ),
					'default' => 'no',
				),
				'number'      => array(
					'title'       => __( 'Juice mobile number', 'fleuriste' ),
					'type'        => 'text',
					'description' => __( 'The number customers send the money to, e.g. 5712 3456.', 'fleuriste' ),
					'default'     => '',
				),
				'name'        => array(
					'title'       => __( 'Name on the Juice account', 'fleuriste' ),
					'type'        => 'text',
					'description' => __( 'Shown so customers can check they are paying the right person.', 'fleuriste' ),
					'default'     => '',
				),
				'title'       => array(
					'title'   => __( 'Name at checkout', 'fleuriste' ),
					'type'    => 'text',
					'default' => __( 'Juice (send to mobile)', 'fleuriste' ),
				),
				'description' => array(
					'title'   => __( 'Intro text at checkout', 'fleuriste' ),
					'type'    => 'textarea',
					'default' => __( 'Pay now from your Juice app, then enter the sender\'s name and the Juice transaction reference below.', 'fleuriste' ),
				),
			);
		}

		/**
		 * Classic checkout: the instructions and the two boxes.
		 */
		public function payment_fields() {
			echo fleuriste_juice_instructions_html( WC()->cart ? (float) WC()->cart->get_total( 'edit' ) : 0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
			echo '<p class="form-row form-row-wide"><label for="fl_juice_sender">' . esc_html__( 'Name of the sender (as on Juice)', 'fleuriste' ) . ' <abbr class="required">*</abbr></label><input type="text" class="input-text" id="fl_juice_sender" name="fl_juice_sender" autocomplete="name"></p>';
			echo '<p class="form-row form-row-wide"><label for="fl_juice_txn">' . esc_html__( 'Juice transaction reference', 'fleuriste' ) . ' <abbr class="required">*</abbr></label><input type="text" class="input-text" id="fl_juice_txn" name="fl_juice_txn"></p>';
		}

		/**
		 * The customer must fill in both boxes.
		 *
		 * @return bool
		 */
		public function validate_fields() {
			$d = fleuriste_juice_posted();
			if ( '' === $d['sender'] ) {
				wc_add_notice( __( 'Juice: please enter the name of the person who sent the payment.', 'fleuriste' ), 'error' );
				return false;
			}
			if ( '' === $d['txn'] ) {
				wc_add_notice( __( 'Juice: please enter the transaction reference from your Juice receipt.', 'fleuriste' ), 'error' );
				return false;
			}
			return true;
		}

		/**
		 * Place the order: it waits until the shop has checked the payment.
		 *
		 * @param int $order_id Order ID.
		 * @return array
		 */
		public function process_payment( $order_id ) {
			$order = wc_get_order( $order_id );
			$d     = fleuriste_juice_posted();
			if ( '' === $d['sender'] || '' === $d['txn'] ) {
				return array(
					'result'  => 'failure',
					'message' => __( 'Please enter the sender\'s name and the Juice transaction reference.', 'fleuriste' ),
				);
			}
			$order->update_meta_data( '_fleuriste_juice_sender', $d['sender'] );
			$order->update_meta_data( '_fleuriste_juice_txn', $d['txn'] );
			$order->update_meta_data( '_fleuriste_juice_code', fleuriste_juice_code() );
			$order->save();
			if ( $order->get_total() > 0 ) {
				/* translators: 1: sender, 2: Juice transaction reference */
				$order->update_status( 'on-hold', sprintf( __( 'Juice payment to check – sent by %1$s, Juice reference %2$s.', 'fleuriste' ), $d['sender'], $d['txn'] ) );
			} else {
				$order->payment_complete();
			}
			wc_maybe_reduce_stock_levels( $order_id );
			fleuriste_juice_code( true ); // The next order gets a new reference.
			if ( WC()->cart ) {
				WC()->cart->empty_cart();
			}
			return array(
				'result'   => 'success',
				'redirect' => $this->get_return_url( $order ),
			);
		}
	}
}

add_filter(
	'woocommerce_payment_gateways',
	function ( $gateways ) {
		if ( class_exists( 'Fleuriste_Juice_Gateway' ) ) {
			$gateways[] = 'Fleuriste_Juice_Gateway';
		}
		return $gateways;
	}
);

/**
 * Juice settings.
 *
 * @return array number, name.
 */
function fleuriste_juice() {
	$s = get_option( 'woocommerce_' . FLEURISTE_JUICE . '_settings', array() );
	$s = is_array( $s ) ? $s : array();
	return array(
		'number' => trim( (string) ( isset( $s['number'] ) ? $s['number'] : '' ) ),
		'name'   => trim( (string) ( isset( $s['name'] ) ? $s['name'] : '' ) ),
	);
}

/**
 * The payment reference the customer writes in the Juice payment description:
 * JST- and a short running number (JST-1001, JST-1002 …). One per checkout, kept
 * in the cart session until the order is placed.
 *
 * @param bool $renew Start a new one (after an order).
 * @return string
 */
function fleuriste_juice_code( $renew = false ) {
	$session = ( function_exists( 'WC' ) && WC()->session ) ? WC()->session : null;
	if ( $renew ) {
		if ( $session ) {
			$session->set( 'fleuriste_juice_code', null );
		}
		return '';
	}
	$code = $session ? (string) $session->get( 'fleuriste_juice_code', '' ) : '';
	if ( '' === $code ) {
		$next = max( 1000, (int) get_option( 'fleuriste_juice_counter', 1000 ) ) + 1;
		update_option( 'fleuriste_juice_counter', $next, false );
		$code = 'JST-' . $next;
		if ( $session ) {
			$session->set( 'fleuriste_juice_code', $code );
		}
	}
	return $code;
}

/**
 * Sender name and Juice transaction reference sent with the order.
 *
 * @return array sender, txn.
 */
function fleuriste_juice_posted() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- checkout nonce checked by WooCommerce.
	return array(
		'sender' => isset( $_POST['fl_juice_sender'] ) ? sanitize_text_field( wp_unslash( $_POST['fl_juice_sender'] ) ) : '',
		'txn'    => isset( $_POST['fl_juice_txn'] ) ? sanitize_text_field( wp_unslash( $_POST['fl_juice_txn'] ) ) : '',
	);
	// phpcs:enable
}

/**
 * Checkout instructions: amount, number, our reference (classic checkout).
 *
 * @param float $total Amount.
 * @return string HTML.
 */
function fleuriste_juice_instructions_html( $total ) {
	$j    = fleuriste_juice();
	$html = '<div class="fl-juice-pay">';
	$desc = (string) WC()->payment_gateways()->payment_gateways()[ FLEURISTE_JUICE ]->get_option( 'description' );
	if ( '' !== trim( $desc ) ) {
		$html .= '<p>' . esc_html( $desc ) . '</p>';
	}
	/* translators: %s: amount */
	$html .= '<ol><li>' . sprintf( esc_html__( 'In the Juice app, choose "Send to mobile" and send %s to:', 'fleuriste' ), '<strong>' . wp_kses_post( wc_price( $total ) ) . '</strong>' );
	$html .= ' <strong class="fl-juice__number">' . esc_html( $j['number'] ) . '</strong>' . ( $j['name'] ? ' (' . esc_html( $j['name'] ) . ')' : '' ) . '</li>';
	$html .= '<li>' . esc_html__( 'In the payment description, write:', 'fleuriste' ) . ' <strong class="fl-juice__code">' . esc_html( fleuriste_juice_code() ) . '</strong></li>';
	$html .= '<li>' . esc_html__( 'Fill in the boxes below and place your order.', 'fleuriste' ) . '</li></ol>';
	return $html . '</div>';
}

/**
 * Show the "please pay" box for this order? Paid by Juice and not paid yet.
 *
 * @param WC_Order|false $order Order.
 * @return bool
 */
function fleuriste_juice_for_order( $order ) {
	return $order instanceof WC_Order && FLEURISTE_JUICE === $order->get_payment_method() && $order->has_status( array( 'on-hold', 'pending' ) );
}

/**
 * WhatsApp link to send the payment screenshot, or ''.
 *
 * @param WC_Order $order Order.
 * @return string
 */
function fleuriste_juice_whatsapp( $order ) {
	$base = function_exists( 'fleuriste_company_whatsapp_url' ) ? fleuriste_company_whatsapp_url() : '';
	if ( ! $base ) {
		return '';
	}
	/* translators: %s: order number */
	$text = sprintf( __( 'Hello, I have paid order #%s by Juice. Here is the screenshot:', 'fleuriste' ), $order->get_order_number() );
	return $base . '?text=' . rawurlencode( $text );
}

/**
 * The Juice box shown after the order (confirmation page, My Account, email).
 *
 * @param WC_Order $order Order.
 * @param bool     $email For an email (inline styles).
 * @return string HTML.
 */
function fleuriste_juice_box( $order, $email = false ) {
	$j      = fleuriste_juice();
	$st     = function ( $css ) use ( $email ) {
		return $email ? ' style="' . $css . '"' : '';
	};
	$sender = (string) $order->get_meta( '_fleuriste_juice_sender' );
	$txn    = (string) $order->get_meta( '_fleuriste_juice_txn' );
	$code   = (string) $order->get_meta( '_fleuriste_juice_code' );
	$rows   = array(
		array( __( 'Amount', 'fleuriste' ), wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ),
		array( __( 'Sent to', 'fleuriste' ), esc_html( $j['number'] . ( $j['name'] ? ' (' . $j['name'] . ')' : '' ) ) ),
		array( __( 'Payment description', 'fleuriste' ), '<strong>' . esc_html( $code ? $code : '#' . $order->get_order_number() ) . '</strong>' ),
		array( __( 'Sender', 'fleuriste' ), esc_html( $sender ) ),
		array( __( 'Juice transaction reference', 'fleuriste' ), esc_html( $txn ) ),
	);
	$html  = '<section class="fl-juice"' . $st( 'border:2px solid #9e4f63;border-radius:12px;padding:16px 20px;margin:0 0 24px;background:#fbf4f5' ) . '>';
	$html .= '<h2 class="fl-juice__title"' . $st( 'margin:0 0 6px;font-size:20px' ) . '>' . esc_html__( 'Juice payment – being checked', 'fleuriste' ) . '</h2>';
	$html .= '<p class="fl-juice__intro"' . $st( 'margin:0 0 12px' ) . '>' . esc_html__( 'Thank you. We\'re checking your Juice payment and will confirm by message once it\'s received – then we start preparing your flowers.', 'fleuriste' ) . '</p>';
	$html .= '<table class="fl-juice__table"' . $st( 'border-collapse:collapse;margin:0 0 12px' ) . '>';
	foreach ( $rows as $r ) {
		if ( '' === trim( wp_strip_all_tags( $r[1] ) ) ) {
			continue;
		}
		$html .= '<tr><th scope="row"' . $st( 'text-align:left;padding:4px 16px 4px 0;font-weight:normal;color:#6b5b5e;vertical-align:top' ) . '>' . esc_html( $r[0] ) . '</th><td' . $st( 'padding:4px 0' ) . '>' . $r[1] . '</td></tr>'; // Escaped above.
	}
	$html .= '</table>';
	$wa    = fleuriste_juice_whatsapp( $order );
	if ( $wa ) {
		$html .= '<p class="fl-juice__wa"' . $st( 'margin:0' ) . '>' . esc_html__( 'Speed things up – send us the payment screenshot:', 'fleuriste' ) . ' <a class="fl-juice__btn" href="' . esc_url( $wa ) . '" target="_blank" rel="noopener"' . $st( 'color:#9e4f63;font-weight:bold' ) . '>' . esc_html__( 'Send on WhatsApp', 'fleuriste' ) . '</a></p>';
	}
	return $html . '</section>';
}

/**
 * Juice details for the shop (order screen, board).
 *
 * @param WC_Order $order Order.
 * @return array|null sender, txn, code.
 */
function fleuriste_juice_details( $order ) {
	if ( ! $order instanceof WC_Order || FLEURISTE_JUICE !== $order->get_payment_method() ) {
		return null;
	}
	return array(
		'sender' => (string) $order->get_meta( '_fleuriste_juice_sender' ),
		'txn'    => (string) $order->get_meta( '_fleuriste_juice_txn' ),
		'code'   => (string) $order->get_meta( '_fleuriste_juice_code' ),
	);
}

// Order screen in the admin: what to look for in the Juice account.
add_action(
	'woocommerce_admin_order_data_after_billing_address',
	function ( $order ) {
		$d = fleuriste_juice_details( $order );
		if ( ! $d ) {
			return;
		}
		echo '<div class="fl-juice-admin" style="margin-top:12px;padding:10px 12px;background:#fbf4f5;border-left:4px solid #9e4f63"><p style="margin:0 0 4px"><strong>' . esc_html__( 'Juice payment', 'fleuriste' ) . '</strong>' . ( $order->is_paid() ? ' – ' . esc_html__( 'confirmed', 'fleuriste' ) : ' – ' . esc_html__( 'to check', 'fleuriste' ) ) . '</p>';
		echo '<p style="margin:0">' . esc_html__( 'Sender', 'fleuriste' ) . ': <strong>' . esc_html( $d['sender'] ) . '</strong><br>' . esc_html__( 'Juice reference', 'fleuriste' ) . ': <strong>' . esc_html( $d['txn'] ) . '</strong><br>' . esc_html__( 'Description', 'fleuriste' ) . ': <strong>' . esc_html( $d['code'] ) . '</strong></p></div>';
	}
);

// Order confirmation page.
add_action(
	'woocommerce_thankyou_' . FLEURISTE_JUICE,
	function ( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( fleuriste_juice_for_order( $order ) ) {
			echo fleuriste_juice_box( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
		}
	}
);

// My Account → view order, while unpaid.
add_action(
	'woocommerce_view_order',
	function ( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( fleuriste_juice_for_order( $order ) ) {
			echo fleuriste_juice_box( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
		}
	},
	5
);

// Customer emails while the payment is being checked (the "order on hold" email goes out straight away).
add_action(
	'woocommerce_email_before_order_table',
	function ( $order, $sent_to_admin, $plain_text ) {
		if ( $sent_to_admin || ! fleuriste_juice_for_order( $order ) ) {
			return;
		}
		if ( ! $plain_text ) {
			echo fleuriste_juice_box( $order, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
			return;
		}
		echo "\n" . esc_html__( 'JUICE PAYMENT – BEING CHECKED', 'fleuriste' ) . "\n";
		echo esc_html__( 'Amount', 'fleuriste' ) . ': ' . esc_html( wp_strip_all_tags( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ) ) . "\n";
		echo esc_html__( 'Sender', 'fleuriste' ) . ': ' . esc_html( (string) $order->get_meta( '_fleuriste_juice_sender' ) ) . "\n";
		echo esc_html__( 'Juice transaction reference', 'fleuriste' ) . ': ' . esc_html( (string) $order->get_meta( '_fleuriste_juice_txn' ) ) . "\n";
		echo esc_html__( 'We will confirm by message once the payment is received.', 'fleuriste' ) . "\n\n";
	},
	5,
	3
);

// Checkout block: make the option available there.
add_action(
	'woocommerce_blocks_payment_method_type_registration',
	function ( $registry ) {
		if ( ! class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
			return;
		}
		require_once __DIR__ . '/juice-blocks.php';
		$registry->register( new Fleuriste_Juice_Blocks() );
	}
);

// Once: Juice is the only payment option for now (cash on delivery off).
add_action(
	'init',
	function () {
		if ( get_option( 'fleuriste_juice_v1' ) || ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		update_option( 'fleuriste_juice_v1', time() );
		$key = 'woocommerce_' . FLEURISTE_JUICE . '_settings';
		$s   = get_option( $key, array() );
		$s   = is_array( $s ) ? $s : array();
		if ( ! isset( $s['enabled'] ) ) {
			$s['enabled'] = 'yes';
			update_option( $key, $s );
		}
		$cod = get_option( 'woocommerce_cod_settings', array() );
		if ( is_array( $cod ) && isset( $cod['enabled'] ) && 'yes' === $cod['enabled'] ) {
			$cod['enabled'] = 'no';
			update_option( 'woocommerce_cod_settings', $cod );
		}
	},
	20
);

// Reminder in the admin until the Juice number is filled in.
add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$s = get_option( 'woocommerce_' . FLEURISTE_JUICE . '_settings', array() );
		if ( ! is_array( $s ) || 'yes' !== ( isset( $s['enabled'] ) ? $s['enabled'] : '' ) || '' !== fleuriste_juice()['number'] ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
			esc_html__( 'Juice payments:', 'fleuriste' ),
			esc_html__( 'add the mobile number customers should send the money to.', 'fleuriste' ),
			esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=' . FLEURISTE_JUICE ) ),
			esc_html__( 'Set it up', 'fleuriste' )
		);
	}
);

// Find an order by its Juice reference (JST-1001) in the admin order search.
add_filter(
	'woocommerce_shop_order_search_fields',
	function ( $fields ) {
		$fields[] = '_fleuriste_juice_code';
		$fields[] = '_fleuriste_juice_txn';
		return $fields;
	}
);
