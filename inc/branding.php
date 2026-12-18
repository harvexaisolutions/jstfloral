<?php
/**
 * Logo: when a logo is set (Appearance → Editor → Site logo, or Customizer → Site
 * Identity), it replaces the shop name in the header and footer.
 *
 * A logo can have a bottom line that is only shown in the footer (e.g. "Since 2014"):
 * the image's custom field _fleuriste_logo_crop is the share of the height kept in
 * the header (e.g. 0.934).
 *
 * @package Fleuriste
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'render_block_core/site-title',
	function ( $html, $block ) {
		$logo_id = (int) get_theme_mod( 'custom_logo' );
		$class   = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';
		// Every shop-name block shows the logo: our header and footer (class fl-logo) and
		// WooCommerce's own checkout header (a plain site title).
		$checkout = false === strpos( $class, 'fl-logo' );
		if ( ! $logo_id || ! wp_attachment_is_image( $logo_id ) ) {
			return $html;
		}
		// The header (and checkout) can use a simpler logo; the footer keeps the full one.
		$footer = ! $checkout && isset( $block['attrs']['level'] ) && 0 === (int) $block['attrs']['level'];
		$header = function_exists( 'fleuriste_company' ) ? (int) fleuriste_company()['header_logo_id'] : 0;
		$simple = false;
		if ( ! $footer && $header && wp_attachment_is_image( $header ) ) {
			$logo_id = $header;
			$simple  = true;
		}
		$name = get_bloginfo( 'name' );
		$img  = wp_get_attachment_image(
			$logo_id,
			'medium',
			false,
			array(
				'class'    => 'fl-logo__img',
				'alt'      => $name,
				'loading'  => 'eager',
				'decoding' => 'async',
			)
		);
		$crop = $simple ? 1 : (float) get_post_meta( $logo_id, '_fleuriste_logo_crop', true );
		$crop = ( $crop > 0.5 && $crop < 1 ) ? $crop : 1;
		return sprintf(
			'<div class="wp-block-site-title fl-logo fl-logo--image%5$s" style="--fl-logo-crop:%4$s"><a href="%1$s" rel="home" aria-label="%2$s">%3$s</a></div>',
			esc_url( home_url( '/' ) ),
			esc_attr( $name ),
			$img, // Built by WordPress.
			esc_attr( (string) $crop ),
			$checkout ? ' fl-logo--checkout' : ''
		);
	},
	10,
	2
);

// The JST Floral logo: hide its "Since 2014" line in the header (kept in the footer).
add_action(
	'admin_init',
	function () {
		$logo_id = (int) get_theme_mod( 'custom_logo' );
		if ( $logo_id && '' === get_post_meta( $logo_id, '_fleuriste_logo_crop', true ) && 0 === strpos( basename( (string) get_attached_file( $logo_id ) ), 'jst-flowers-logo' ) ) {
			update_post_meta( $logo_id, '_fleuriste_logo_crop', '0.934' );
		}
	}
);

// Once: the shop is called "JST Floral" (it was set up as "JST Flowers").
add_action(
	'init',
	function () {
		if ( get_option( 'fleuriste_name_floral_v1' ) ) {
			return;
		}
		update_option( 'fleuriste_name_floral_v1', time() );
		foreach ( array( 'blogname', 'woocommerce_email_from_name' ) as $opt ) {
			$value = (string) get_option( $opt );
			if ( false !== stripos( $value, 'JST Flowers' ) ) {
				update_option( $opt, str_ireplace( 'JST Flowers', 'JST Floral', $value ) );
			}
		}
		$company = get_option( 'fleuriste_company' );
		if ( is_array( $company ) ) {
			foreach ( $company as $k => $v ) {
				if ( is_string( $v ) && false !== stripos( $v, 'JST Flowers' ) ) {
					$company[ $k ] = str_ireplace( 'JST Flowers', 'JST Floral', $v );
				}
			}
			update_option( 'fleuriste_company', $company );
		}
		if ( function_exists( 'fleuriste_dl_sync' ) ) {
			add_action( 'wp_loaded', 'fleuriste_dl_sync' ); // Pickup location name follows the shop name.
		}
	},
	20
);

/**
 * The full logo (the one in the footer, e.g. with "Since 2014"), for emails and the
 * Track your order page. Empty when no logo is set.
 *
 * @param string $size Image size.
 * @return string
 */
function fleuriste_footer_logo_url( $size = 'medium_large' ) {
	$id = (int) get_theme_mod( 'custom_logo' );
	if ( ! $id || ! wp_attachment_is_image( $id ) ) {
		return '';
	}
	$url = wp_get_attachment_image_url( $id, $size );
	return $url ? $url : (string) wp_get_attachment_url( $id );
}

// WooCommerce emails: the header image is always the footer logo.
add_filter(
	'pre_option_woocommerce_email_header_image',
	function ( $value ) {
		$url = fleuriste_footer_logo_url();
		return $url ? $url : $value;
	}
);
