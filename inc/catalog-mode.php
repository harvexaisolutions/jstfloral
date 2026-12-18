<?php
/**
 * View-only shop: while online ordering is closed, customers can browse products and
 * prices but cannot add to cart or check out. Staff can still take orders with
 * "+ New order" (phone, WhatsApp, walk-in).
 *
 * Setting: Shop settings → Online ordering.
 *
 * @package Fleuriste
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FLEURISTE_ORDERING_OPTION = 'fleuriste_ordering';

/**
 * Settings with defaults (ordering closed until switched on).
 *
 * @return array
 */
function fleuriste_ordering_settings() {
	$s = get_option( FLEURISTE_ORDERING_OPTION, array() );
	return wp_parse_args(
		is_array( $s ) ? $s : array(),
		array(
			'open'       => 0,
			'message'    => __( 'Online ordering is opening soon. To order this bouquet now, call us or send us a WhatsApp message.', 'fleuriste' ),
			'prices'     => 1,
			'price_text' => __( 'Contact us for the price', 'fleuriste' ),
		)
	);
}

/**
 * Are prices hidden from customers right now? (Only while ordering is closed.)
 *
 * @return bool
 */
function fleuriste_prices_hidden() {
	return fleuriste_view_only() && ! fleuriste_ordering_settings()['prices'];
}

/**
 * The Contact page link (falls back to WhatsApp, then the home page).
 *
 * @return string
 */
function fleuriste_contact_url() {
	foreach ( array( 'contact', 'contact-us' ) as $slug ) {
		$page = get_page_by_path( $slug );
		if ( $page && 'publish' === $page->post_status ) {
			return get_permalink( $page );
		}
	}
	$c = function_exists( 'fleuriste_contact_info' ) ? fleuriste_contact_info() : array();
	if ( ! empty( $c['whatsapp'] ) ) {
		return 'https://wa.me/' . ( strlen( $c['whatsapp'] ) <= 8 ? '230' . $c['whatsapp'] : $c['whatsapp'] );
	}
	return home_url( '/' );
}

/**
 * Is this request for the cart or checkout page (not the order confirmation or pay page)?
 *
 * @return bool
 */
function fleuriste_is_cart_or_checkout() {
	if ( is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'order-pay' ) ) {
		return false;
	}
	if ( is_cart() || is_checkout() ) {
		return true;
	}
	$id = (int) get_queried_object_id();
	if ( $id && in_array( $id, array( (int) wc_get_page_id( 'cart' ), (int) wc_get_page_id( 'checkout' ) ), true ) ) {
		return true;
	}
	$post = get_post( $id );
	return $post && 'page' === $post->post_type && ( has_block( 'woocommerce/checkout', $post ) || has_block( 'woocommerce/cart', $post ) );
}

/**
 * Is the shop view-only for customers right now?
 *
 * @return bool
 */
function fleuriste_view_only() {
	if ( is_admin() ) {
		return false; // Staff pages (phone orders, board) keep working.
	}
	return ! fleuriste_ordering_settings()['open'];
}

// Nothing can be bought on the website (also blocks adding to cart through the Store API).
add_filter(
	'woocommerce_is_purchasable',
	function ( $purchasable ) {
		return fleuriste_view_only() ? false : $purchasable;
	},
	99
);
add_filter(
	'woocommerce_variation_is_purchasable',
	function ( $purchasable ) {
		return fleuriste_view_only() ? false : $purchasable;
	},
	99
);

// Product page: the order box is replaced by the message and contact buttons.
add_action(
	'wp',
	function () {
		if ( ! fleuriste_view_only() ) {
			return;
		}
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
		add_action( 'woocommerce_single_product_summary', 'fleuriste_view_only_box', 30 );
	}
);

/**
 * Message and contact buttons on the product page.
 */
function fleuriste_view_only_box() {
	$s       = fleuriste_ordering_settings();
	$contact = function_exists( 'fleuriste_contact_info' ) ? fleuriste_contact_info() : array();
	$product = wc_get_product( get_the_ID() );
	$buttons = '';
	if ( ! empty( $contact['whatsapp'] ) ) {
		$wa   = strlen( $contact['whatsapp'] ) <= 8 ? '230' . $contact['whatsapp'] : $contact['whatsapp'];
		/* translators: %s: product name */
		$text = $product ? sprintf( __( 'Hello, I would like to order: %s', 'fleuriste' ), $product->get_name() . ' – ' . get_permalink( $product->get_id() ) ) : '';
		$buttons .= '<a class="wp-element-button fl-vo__btn" href="' . esc_url( 'https://wa.me/' . $wa . ( $text ? '?text=' . rawurlencode( $text ) : '' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Order on WhatsApp', 'fleuriste' ) . '</a>';
	}
	if ( ! empty( $contact['phone'] ) ) {
		$buttons .= '<a class="wp-element-button fl-vo__btn is-outline" href="' . esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $contact['phone'] ) ) . '">' . esc_html__( 'Call', 'fleuriste' ) . ' ' . esc_html( $contact['phone'] ) . '</a>';
	}
	echo '<div class="fl-vo">';
	if ( '' !== trim( $s['message'] ) ) {
		echo '<p class="fl-vo__msg">' . esc_html( $s['message'] ) . '</p>';
	}
	if ( $buttons ) {
		echo '<div class="fl-vo__btns">' . $buttons . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above with esc_*.
	}
	echo '</div>';
}

// Product grids: "View" instead of "Add to cart" / "Read more".
add_filter(
	'woocommerce_loop_add_to_cart_link',
	function ( $html, $product ) {
		if ( ! fleuriste_view_only() || ! $product ) {
			return $html;
		}
		return '<a href="' . esc_url( $product->get_permalink() ) . '" class="button fl-vo__view" aria-label="' . esc_attr( $product->get_name() ) . '">' . esc_html__( 'View', 'fleuriste' ) . '</a>';
	},
	99,
	2
);

// No cart icon in the header. The block is skipped before it runs, so its basket
// panel (printed at the bottom of the page) is not added either.
add_filter(
	'pre_render_block',
	function ( $pre, $block ) {
		if ( null === $pre && isset( $block['blockName'] ) && 'woocommerce/mini-cart' === $block['blockName'] && fleuriste_view_only() ) {
			return '';
		}
		return $pre;
	},
	10,
	2
);

// Cart and checkout pages go to the shop (order confirmation and pay-for-order links still work).
add_action(
	'template_redirect',
	function () {
		if ( ! fleuriste_view_only() || ! function_exists( 'is_cart' ) || ! fleuriste_is_cart_or_checkout() ) {
			return;
		}
		nocache_headers();
		wp_safe_redirect( wc_get_page_permalink( 'shop' ), 302 );
		exit;
	},
	1
);

// Belt and braces (e.g. a cached page or a checkout placed on another page): no cart or checkout form.
$fleuriste_closed_box = function ( $html ) {
	if ( ! fleuriste_view_only() ) {
		return $html;
	}
	return '<div class="fl-vo"><p class="fl-vo__msg">' . esc_html__( 'Online ordering is closed at the moment. Please call or WhatsApp us to order.', 'fleuriste' ) . '</p><p><a class="wp-element-button" href="' . esc_url( fleuriste_contact_url() ) . '">' . esc_html__( 'Contact us', 'fleuriste' ) . '</a></p></div>';
};
add_filter( 'render_block_woocommerce/checkout', $fleuriste_closed_box );
add_filter( 'render_block_woocommerce/cart', $fleuriste_closed_box );
add_filter(
	'pre_do_shortcode_tag',
	function ( $out, $tag ) use ( $fleuriste_closed_box ) {
		return in_array( $tag, array( 'woocommerce_checkout', 'woocommerce_cart' ), true ) && fleuriste_view_only() ? $fleuriste_closed_box( '' ) : $out;
	},
	10,
	2
);

// Prices hidden: "Contact us for the price" instead.
add_filter(
	'woocommerce_get_price_html',
	function ( $html ) {
		if ( ! fleuriste_prices_hidden() ) {
			return $html;
		}
		$text = trim( fleuriste_ordering_settings()['price_text'] );
		$text = '' !== $text ? $text : __( 'Contact us for the price', 'fleuriste' );
		// A link on the product page; plain text in product grids (the whole card is already a link).
		if ( doing_action( 'woocommerce_single_product_summary' ) ) {
			return '<a class="fl-vo__price" href="' . esc_url( fleuriste_contact_url() ) . '">' . esc_html( $text ) . '</a>';
		}
		return '<span class="fl-vo__price">' . esc_html( $text ) . '</span>';
	},
	99
);
add_filter(
	'woocommerce_structured_data_product',
	function ( $markup ) {
		if ( fleuriste_prices_hidden() ) {
			unset( $markup['offers'] );
		}
		return $markup;
	},
	99
);
add_filter(
	'woocommerce_catalog_orderby',
	function ( $options ) {
		if ( fleuriste_prices_hidden() ) {
			unset( $options['price'], $options['price-desc'] );
		}
		return $options;
	},
	99
);
add_filter(
	'woocommerce_sale_flash',
	function ( $html ) {
		return fleuriste_prices_hidden() ? '' : $html;
	},
	99
);

// Store API: no checkout while closed (in case a cart page was left open).
add_filter(
	'rest_pre_dispatch',
	function ( $result, $server, $request ) {
		if ( null === $result && fleuriste_view_only() && 'POST' === $request->get_method() && preg_match( '#^/wc/store(/v\d+)?/checkout#', $request->get_route() ) ) {
			return new WP_Error( 'fleuriste_ordering_closed', __( 'Online ordering is closed at the moment. Please call or WhatsApp us to order.', 'fleuriste' ), array( 'status' => 403 ) );
		}
		return $result;
	},
	10,
	3
);

/* -------------------------------------------------------------------------
 * Settings page: Shop settings → Online ordering
 * ---------------------------------------------------------------------- */

add_action(
	'admin_post_fleuriste_ordering',
	function () {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'fleuriste' ) );
		}
		check_admin_referer( 'fleuriste_ordering' );
		update_option(
			FLEURISTE_ORDERING_OPTION,
			array(
				'open'       => empty( $_POST['open'] ) ? 0 : 1,
				'message'    => isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '',
				'prices'     => empty( $_POST['prices'] ) ? 0 : 1,
				'price_text' => isset( $_POST['price_text'] ) ? sanitize_text_field( wp_unslash( $_POST['price_text'] ) ) : '',
			),
			true
		);
		wp_safe_redirect( admin_url( 'admin.php?page=fleuriste-ordering&saved=1' ) );
		exit;
	}
);

/**
 * Settings page.
 */
function fleuriste_ordering_page() {
	$s = fleuriste_ordering_settings();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Online ordering', 'fleuriste' ); ?></h1>
		<?php if ( ! empty( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved.', 'fleuriste' ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="fleuriste_ordering">
			<?php wp_nonce_field( 'fleuriste_ordering' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><?php esc_html_e( 'Ordering', 'fleuriste' ); ?></th>
					<td>
						<label><input type="checkbox" name="open" value="1" <?php checked( $s['open'] ); ?>> <?php esc_html_e( 'Customers can order on the website (add to cart and check out)', 'fleuriste' ); ?></label>
						<p class="description"><?php esc_html_e( 'When this is off, the website is view only: customers see the products and prices, but there is no cart and no checkout. You can still take orders with "+ New order".', 'fleuriste' ); ?></p>
					</td></tr>
				<tr><th scope="row"><label for="fl-ord-msg"><?php esc_html_e( 'Message on product pages', 'fleuriste' ); ?></label></th>
					<td>
						<textarea id="fl-ord-msg" name="message" rows="3" class="large-text"><?php echo esc_textarea( $s['message'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Shown instead of "Add to cart" while ordering is off, with buttons to WhatsApp or call you (numbers from Shop details).', 'fleuriste' ); ?></p>
					</td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Prices', 'fleuriste' ); ?></th>
					<td>
						<label><input type="checkbox" name="prices" value="1" <?php checked( $s['prices'] ); ?>> <?php esc_html_e( 'Show prices while ordering is off', 'fleuriste' ); ?></label>
						<p class="description"><?php esc_html_e( 'Untick to hide every price on the website. Prices always show once ordering is on.', 'fleuriste' ); ?></p>
					</td></tr>
				<tr><th scope="row"><label for="fl-ord-ptext"><?php esc_html_e( 'Text instead of the price', 'fleuriste' ); ?></label></th>
					<td>
						<input id="fl-ord-ptext" type="text" name="price_text" value="<?php echo esc_attr( $s['price_text'] ); ?>" class="regular-text">
						<p class="description"><?php esc_html_e( 'Used when prices are hidden. It links to your Contact page.', 'fleuriste' ); ?></p>
					</td></tr>
			</table>
			<?php submit_button( __( 'Save', 'fleuriste' ) ); ?>
		</form>
	</div>
	<?php
}

// Reminder in the admin while the shop is view only.
add_action(
	'admin_notices',
	function () {
		if ( fleuriste_ordering_settings()['open'] || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$screen = get_current_screen();
		$id     = $screen ? (string) $screen->id : '';
		// Only on the main screens, not on every admin page.
		if ( 'dashboard' !== $id && 'edit-product' !== $id && false === strpos( $id, 'fleuriste-deliveries' ) && false === strpos( $id, 'fleuriste-start' ) ) {
			return;
		}
		echo '<div class="notice notice-info"><p>' . wp_kses_post(
			sprintf(
				/* translators: %s: link */
				__( 'The website is <strong>view only</strong>: customers cannot add to cart or check out. %s', 'fleuriste' ),
				'<a href="' . esc_url( admin_url( 'admin.php?page=fleuriste-ordering' ) ) . '">' . esc_html__( 'Open online ordering', 'fleuriste' ) . '</a>'
			)
		) . '</p></div>';
	}
);
