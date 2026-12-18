<?php
/**
 * Juice (send to mobile) in the Checkout block.
 *
 * @package Fleuriste
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Checkout block integration.
 */
final class Fleuriste_Juice_Blocks extends AbstractPaymentMethodType {

	/**
	 * Payment method name.
	 *
	 * @var string
	 */
	protected $name = FLEURISTE_JUICE;

	/**
	 * Load settings.
	 */
	public function initialize() {
		$this->settings = get_option( 'woocommerce_' . FLEURISTE_JUICE . '_settings', array() );
	}

	/**
	 * Offered?
	 *
	 * @return bool
	 */
	public function is_active() {
		return 'yes' === $this->get_setting( 'enabled' );
	}

	/**
	 * Script that adds the option to the checkout.
	 *
	 * @return string[]
	 */
	public function get_payment_method_script_handles() {
		$handle = 'fleuriste-juice-blocks';
		if ( ! wp_script_is( $handle, 'registered' ) ) {
			wp_register_script( $handle, '', array( 'wc-blocks-registry', 'wc-settings', 'wc-price-format', 'wp-data', 'wp-element', 'wp-html-entities' ), FLEURISTE_VERSION, true );
			wp_add_inline_script( $handle, '(function(){
var W=window.wc||{},r=W.wcBlocksRegistry,s=W.wcSettings;if(!r||!s)return;
var el=window.wp.element,e=el.createElement,useState=el.useState,useEffect=el.useEffect;
var dec=window.wp.htmlEntities?window.wp.htmlEntities.decodeEntities:function(x){return x;};
var d=s.getPaymentMethodData("fleuriste_juice",{})||{},T=d.text||{};
function money(props){var b=props.billing||{},c=b.currency||{},v=(b.cartTotal&&b.cartTotal.value)||0,n=(parseInt(v,10)||0)/Math.pow(10,c.minorUnit||0);var fmt=(W.priceFormat&&W.priceFormat.formatPrice)?W.priceFormat.formatPrice(v,c):null;return fmt||((c.prefix||"")+n.toLocaleString()+(c.suffix||""));}
function Content(props){
 var a=useState(""),sender=a[0],setSender=a[1],b=useState(""),txn=b[0],setTxn=b[1],c=useState(false),tried=c[0],setTried=c[1];
 var reg=props.eventRegistration||{},rt=(props.emitResponse&&props.emitResponse.responseTypes)||{SUCCESS:"success",ERROR:"error"};
 useEffect(function(){ if(!reg.onPaymentSetup)return; return reg.onPaymentSetup(function(){
   if(!sender.trim()||!txn.trim()){setTried(true);var f=document.getElementById(!sender.trim()?"fl-juice-sender":"fl-juice-txn");if(f){f.focus();f.scrollIntoView({block:"center"});}return{type:rt.ERROR,message:!sender.trim()?T.needSender:T.needTxn,messageContext:"wc/checkout/payments"};}
   return{type:rt.SUCCESS,meta:{paymentMethodData:{fl_juice_sender:sender.trim(),fl_juice_txn:txn.trim()}}};
 });},[sender,txn,reg.onPaymentSetup]);
 function field(id,label,val,set,msg){var bad=tried&&!val.trim();return e("div",{className:"wc-block-components-text-input fl-juice-field"+(val?" is-active":"")+(bad?" has-error":"")},
   e("input",{type:"text",id:id,value:val,"aria-label":label,"aria-required":"true",onChange:function(ev){set(ev.target.value);}}),
   e("label",{htmlFor:id},label),bad?e("div",{className:"wc-block-components-validation-error",role:"alert"},e("p",null,msg)):null);}
 return e("div",{className:"fl-juice-pay"},
   d.description?e("p",null,dec(d.description)):null,
   e("ol",null,
     e("li",null,T.step1+" ",e("strong",null,money(props)),T.to+" ",e("strong",{className:"fl-juice__number"},d.number||"—"),d.name?" ("+d.name+")":""),
     e("li",null,T.step2+" ",e("strong",{className:"fl-juice__code"},d.code)),
     e("li",null,T.step3)),
   field("fl-juice-sender",T.sender,sender,setSender,T.needSender),
   field("fl-juice-txn",T.txn,txn,setTxn,T.needTxn),
   e("p",{className:"fl-juice-help"},T.txnHelp));
}
r.registerPaymentMethod({name:"fleuriste_juice",label:e("span",null,dec(d.title||"Juice")),ariaLabel:dec(d.title||"Juice"),content:e(Content),edit:e(Content),canMakePayment:function(){return true;},supports:{features:d.supports||["products"]}});
})();' );
		}
		return array( $handle );
	}

	/**
	 * Data for the script.
	 *
	 * @return array
	 */
	public function get_payment_method_data() {
		$j       = fleuriste_juice();
		$gateway = WC()->payment_gateways()->payment_gateways()[ FLEURISTE_JUICE ] ?? null;
		return array(
			'title'       => $gateway ? $gateway->get_title() : $this->get_setting( 'title' ),
			'description' => $gateway ? $gateway->get_option( 'description' ) : $this->get_setting( 'description' ),
			'number'      => $j['number'],
			'name'        => $j['name'],
			'code'        => fleuriste_juice_code(),
			'supports'    => array( 'products' ),
			'text'        => array(
				'step1'     => __( 'In the Juice app, choose "Send to mobile" and send', 'fleuriste' ),
				'to'        => ' ' . __( 'to', 'fleuriste' ),
				'step2'     => __( 'In the payment description, write:', 'fleuriste' ),
				'step3'     => __( 'Then fill in the two boxes below and place your order.', 'fleuriste' ),
				'sender'    => __( 'Name of the sender (as on Juice)', 'fleuriste' ),
				'txn'       => __( 'Juice transaction reference', 'fleuriste' ),
				'txnHelp'   => __( 'Shown on your Juice receipt after the payment.', 'fleuriste' ),
				'needSender' => __( 'Please enter the name of the person who sent the Juice payment.', 'fleuriste' ),
				'needTxn'   => __( 'Please enter the transaction reference from your Juice receipt.', 'fleuriste' ),
			),
		);
	}
}
