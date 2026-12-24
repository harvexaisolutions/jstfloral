<?php
/**
 * December 2026 product update: new products from the shop's photos and reviewed prices
 * for existing ones. Runs once per site from Products → "Add new products", in small steps,
 * so it works the same on Local, the test site and the live site.
 *
 * Existing products are matched by their web address (slug) and only their price changes.
 * A new product whose web address already exists is not added twice; its price is set.
 *
 * @package Fleuriste
 */

defined( 'ABSPATH' ) || exit;

const FLEURISTE_NP_OPTION = 'fleuriste_products_2026_12';

/**
 * The update.
 *
 * @return array{prices: array<string,int>, products: array<int,array>}
 */
function fleuriste_np_data() {
	return array(
		'prices'   => array(
		'classic-red-roses' => 2500,
		'pastel-posy-arrangement' => 500,
		'heart-of-love-arrangement' => 5000,
		'coral-tower-arrangement' => 850,
		'pink-green-standing-arrangement' => 950,
		'white-garden-arrangement' => 800,
		'personalised-letter-roses' => 10000,
		'initial-heart-roses' => 3500,
		'queen-of-roses' => 4000,
		'grand-red-rose-bouquet' => 5000,
		'birthday-number-roses' => 5000,
		'ultimate-red-rose-bouquet' => 6500,
		'red-rose-dome' => 3000,
		'sunny-lily-bouquet' => 1450,
		'rose-noir' => 1800,
		'pink-gerbera-lily-bouquet' => 1200,
		'pastel-dream-bouquet' => 1400,
		'blushing-lily-bouquet' => 1000,
		'white-rose-eucalyptus' => 1000,
		'rustic-red-bouquet' => 1500,
		'peach-blossom-bouquet' => 1000,
		'pink-cream-rose-bouquet' => 1450,
		'grand-lily-rose' => 1800,
		'ivory-rose-posy' => 500,
		),
		// Existing products that get a new, different photo added to their gallery.
		'gallery'  => array(
			'rose-noir'            => 'rose-noir-2',
			'pastel-dream-bouquet' => 'pastel-dream-bouquet-2',
		),
		'products' => array(
		array( 'slug' => 'pink-gerbera-garden-basket', 'name' => 'Pink Gerbera Garden Basket', 'cat' => 'basket-bags', 'price' => 1000, 'desc' => 'Pink and white gerberas, roses and gypsophila arranged in a woven basket.' ),
		array( 'slug' => 'bird-of-paradise-chocolate-tower', 'name' => 'Bird of Paradise & Chocolate Tower', 'cat' => 'standing-bouquet', 'price' => 2000, 'desc' => 'A tall arrangement of red and orange roses with a bird of paradise and chocolates.' ),
		array( 'slug' => 'festive-red-white-table-arrangement', 'name' => 'Festive Red & White Table Arrangement', 'cat' => 'standing-bouquet', 'price' => 750, 'desc' => 'A small table arrangement of red carnations and white flowers with festive decorations.' ),
		array( 'slug' => 'peach-rose-gift-bag', 'name' => 'Peach Rose Gift Bag', 'cat' => 'boxes', 'price' => 800, 'desc' => 'Peach and pink roses with green chrysanthemums and eucalyptus in a gift bag with a bow.' ),
		array( 'slug' => 'cream-rose-thistle-gift-box', 'name' => 'Cream Rose & Thistle Gift Box', 'cat' => 'boxes', 'price' => 800, 'desc' => 'Cream and blush roses with blue thistle and white chrysanthemums in a gift box with a bow.' ),
		array( 'slug' => 'petite-red-roses-in-black', 'name' => 'Petite Red Roses in Black', 'cat' => 'hand-bouquet', 'price' => 700, 'desc' => 'Red roses and gypsophila wrapped in black paper.' ),
		array( 'slug' => 'red-rose-heart-black-gold', 'name' => 'Red Rose Heart in Black & Gold', 'cat' => 'hand-bouquet', 'price' => 1100, 'desc' => 'Red roses arranged in a heart, wrapped in black and gold.' ),
		array( 'slug' => 'lily-red-rose-bouquet', 'name' => 'Lily & Red Rose Bouquet', 'cat' => 'hand-bouquet', 'price' => 1200, 'desc' => 'White lilies and red roses with gypsophila in red and white wrapping.' ),
		array( 'slug' => 'blush-rose-cloud-bouquet', 'name' => 'Blush Rose Cloud Bouquet', 'cat' => 'hand-bouquet', 'price' => 1300, 'desc' => 'Soft pink roses in layered blush wrapping with a ribbon.' ),
		array( 'slug' => 'white-spray-rose-bouquet', 'name' => 'White Spray Rose Bouquet', 'cat' => 'hand-bouquet', 'price' => 2300, 'desc' => 'White spray roses, lilies and gypsophila in white wrapping.' ),
		array( 'slug' => 'grand-birthday-bouquet', 'name' => 'Grand Birthday Bouquet', 'cat' => 'hand-bouquet', 'price' => 2800, 'desc' => 'A large bouquet of lilies, roses and carnations with a Happy Birthday topper.' ),
		array( 'slug' => 'little-pink-posy', 'name' => 'Little Pink Posy', 'cat' => 'hand-bouquet', 'price' => 450, 'desc' => 'Pink roses with pink gypsophila in a small posy.' ),
		array( 'slug' => 'petite-rose-posy', 'name' => 'Petite Rose Posy', 'cat' => 'hand-bouquet', 'price' => 700, 'desc' => 'Small posies of roses, carnations and gypsophila, shown in several colours. The price is per bouquet.' ),
		array( 'slug' => 'grand-peach-rose-lily-bouquet', 'name' => 'Grand Peach Rose & Lily Bouquet', 'cat' => 'hand-bouquet', 'price' => 3000, 'desc' => 'A large bouquet of peach roses and lilies in peach wrapping.' ),
		array( 'slug' => 'red-rose-heart-bouquet', 'name' => 'Red Rose Heart Bouquet', 'cat' => 'hand-bouquet', 'price' => 2500, 'desc' => 'Red roses arranged in a heart, in red wrapping with gold detail.' ),
		array( 'slug' => 'red-roses-black-wrap', 'name' => 'Red Roses in Black Wrap', 'cat' => 'hand-bouquet', 'price' => 1200, 'desc' => 'Red roses with gypsophila in black and white wrapping.' ),
		array( 'slug' => 'red-rose-gerbera-burst', 'name' => 'Red Rose & Gerbera Burst', 'cat' => 'hand-bouquet', 'price' => 1500, 'desc' => 'Red roses surrounded by colourful gerberas and gypsophila.' ),
		array( 'slug' => 'red-rose-statement-bouquet', 'name' => 'Red Rose Statement Bouquet', 'cat' => 'hand-bouquet', 'price' => 1500, 'desc' => 'Red roses in black and white wrapping with a raffia tie.' ),
		array( 'slug' => 'pastel-rose-garden-bouquet', 'name' => 'Pastel Rose Garden Bouquet', 'cat' => 'hand-bouquet', 'price' => 2000, 'desc' => 'Pink, peach and cream roses in pastel wrapping.' ),
		array( 'slug' => 'sunset-rose-dome', 'name' => 'Sunset Rose Dome', 'cat' => 'hand-bouquet', 'price' => 3000, 'desc' => 'Orange, pink, cream and red roses in a round bouquet edged with gypsophila.' ),
		array( 'slug' => 'grand-red-roses-in-white', 'name' => 'Grand Red Roses in White', 'cat' => 'hand-bouquet', 'price' => 3000, 'desc' => 'A full bouquet of red roses in white wrapping with a red ribbon.' ),
		array( 'slug' => 'cream-rose-gypsophila-posy', 'name' => 'Cream Rose & Gypsophila Posy', 'cat' => 'hand-bouquet', 'price' => 500, 'desc' => 'Cream roses with plenty of gypsophila in lace wrapping.' ),
		array( 'slug' => 'red-roses-scarlet-wrap', 'name' => 'Red Roses in Scarlet Wrap', 'cat' => 'hand-bouquet', 'price' => 700, 'desc' => 'Red roses and gypsophila in red and gold wrapping.' ),
		array( 'slug' => 'pink-pastel-mix-posy', 'name' => 'Pink Pastel Mix Posy', 'cat' => 'hand-bouquet', 'price' => 750, 'desc' => 'Pink and red roses with an orange gerbera and gypsophila in pink wrapping.' ),
		array( 'slug' => 'pink-yellow-rose-bouquet', 'name' => 'Pink & Yellow Rose Bouquet', 'cat' => 'hand-bouquet', 'price' => 800, 'desc' => 'Pink and yellow roses with gypsophila in pink wrapping.' ),
		),
	);
}

/**
 * Progress: 'prices' => bool, 'done' => slugs, 'finished' => bool.
 *
 * @return array
 */
function fleuriste_np_state() {
	$s = get_option( FLEURISTE_NP_OPTION, array() );
	return wp_parse_args( is_array( $s ) ? $s : array(), array( 'prices' => false, 'done' => array(), 'finished' => false, 'log' => array() ) );
}

/**
 * Product with this web address, any status.
 *
 * @param string $slug Slug.
 * @return WC_Product|null
 */
function fleuriste_np_find( $slug ) {
	$ids = get_posts(
		array(
			'post_type'      => 'product',
			'name'           => $slug,
			'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	return $ids ? wc_get_product( $ids[0] ) : null;
}

/**
 * Set a simple product's price (regular price, no sale).
 *
 * @param WC_Product $product Product.
 * @param int        $price   Price.
 */
function fleuriste_np_set_price( $product, $price ) {
	$product->set_regular_price( (string) $price );
	$product->set_sale_price( '' );
	$product->set_date_on_sale_from( null );
	$product->set_date_on_sale_to( null );
	$product->save();
}

/**
 * Category term ID by slug, created if missing.
 *
 * @param string $slug Slug.
 * @return int
 */
function fleuriste_np_cat( $slug ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	if ( $term ) {
		return (int) $term->term_id;
	}
	$names = array(
		'hand-bouquet'     => 'Hand Bouquet',
		'basket-bags'      => 'Basket & Bags',
		'boxes'            => 'Boxes',
		'standing-bouquet' => 'Standing Bouquet',
		'funeral'          => 'Funeral',
	);
	$made = wp_insert_term( $names[ $slug ] ?? ucwords( str_replace( '-', ' ', $slug ) ), 'product_cat', array( 'slug' => $slug ) );
	return is_wp_error( $made ) ? 0 : (int) $made['term_id'];
}

/**
 * Put one of the theme's new photos into the media library.
 *
 * @param string $file   File name without .jpg.
 * @param string $title  Title and alt text.
 * @param int    $parent Product ID.
 * @return int Attachment ID, 0 on failure.
 */
function fleuriste_np_photo( $file, $title, $parent = 0 ) {
	$path = get_theme_file_path( 'assets/new-products/' . $file . '.jpg' );
	if ( ! file_exists( $path ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = wp_tempnam( $file . '.jpg' );
	copy( $path, $tmp );
	$img = media_handle_sideload( array( 'name' => $file . '.jpg', 'tmp_name' => $tmp ), $parent, $title );
	if ( is_wp_error( $img ) ) {
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		return 0;
	}
	update_post_meta( $img, '_wp_attachment_image_alt', $title );
	return (int) $img;
}

/**
 * Add one product with its photo.
 *
 * @param array $p Product data.
 * @return string Log line.
 */
function fleuriste_np_add( $p ) {
	$existing = fleuriste_np_find( $p['slug'] );
	if ( $existing ) {
		fleuriste_np_set_price( $existing, $p['price'] );
		return sprintf( '%s: already there, price set to %s', $p['name'], $p['price'] );
	}
	$img = fleuriste_np_photo( $p['slug'], $p['name'] );
	$product = new WC_Product_Simple();
	$product->set_name( $p['name'] );
	$product->set_slug( $p['slug'] );
	$product->set_status( 'publish' );
	$product->set_regular_price( (string) $p['price'] );
	$product->set_description( '<p>' . esc_html( $p['desc'] ) . '</p>' );
	$product->set_short_description( '<p>' . esc_html( $p['desc'] ) . '</p>' );
	$cat = fleuriste_np_cat( $p['cat'] );
	if ( $cat ) {
		$product->set_category_ids( array( $cat ) );
	}
	if ( $img ) {
		$product->set_image_id( $img );
	}
	$id = $product->save();
	if ( $img ) {
		wp_update_post( array( 'ID' => $img, 'post_parent' => $id ) );
	}
	return sprintf( '%s: added%s', $p['name'], $img ? '' : ' (photo missing)' );
}

/**
 * One step: all price updates first, then two new products.
 *
 * @return array State.
 */
function fleuriste_np_step() {
	$data  = fleuriste_np_data();
	$state = fleuriste_np_state();
	if ( ! $state['prices'] ) {
		$n = 0;
		foreach ( $data['prices'] as $slug => $price ) {
			$product = fleuriste_np_find( $slug );
			if ( $product ) {
				fleuriste_np_set_price( $product, $price );
				++$n;
			} else {
				$state['log'][] = sprintf( 'Not found on this site: %s (price %s not set)', $slug, $price );
			}
		}
		$state['log'][] = sprintf( 'Prices updated for %d existing products', $n );
		foreach ( $data['gallery'] as $slug => $file ) {
			$product = fleuriste_np_find( $slug );
			if ( ! $product ) {
				continue;
			}
			$gallery = $product->get_gallery_image_ids();
			foreach ( $gallery as $gid ) {
				if ( false !== strpos( (string) get_attached_file( $gid ), $file ) ) {
					continue 2; // Added before.
				}
			}
			$img = fleuriste_np_photo( $file, $product->get_name(), $product->get_id() );
			if ( $img ) {
				$gallery[] = $img;
				$product->set_gallery_image_ids( $gallery );
				$product->save();
				$state['log'][] = sprintf( '%s: new photo added', $product->get_name() );
			}
		}
		$state['prices'] = true;
		update_option( FLEURISTE_NP_OPTION, $state, false );
		return $state;
	}
	$count = 0;
	foreach ( $data['products'] as $p ) {
		if ( in_array( $p['slug'], $state['done'], true ) ) {
			continue;
		}
		if ( $count >= 2 ) {
			break;
		}
		$state['log'][]  = fleuriste_np_add( $p );
		$state['done'][] = $p['slug'];
		update_option( FLEURISTE_NP_OPTION, $state, false );
		++$count;
	}
	if ( count( $state['done'] ) >= count( $data['products'] ) ) {
		$state['finished'] = true;
		update_option( FLEURISTE_NP_OPTION, $state, false );
		fleuriste_np_mark_reviewed();
	}
	return $state;
}

/**
 * The prices in this update were reviewed on 24 Dec 2026: mark them so the Price list
 * shows them as reviewed rather than TO-REVIEW.
 */
function fleuriste_np_mark_reviewed() {
	if ( ! function_exists( 'fleuriste_price_mark_reviewed' ) || get_option( 'fleuriste_np_reviewed_v1' ) ) {
		return;
	}
	$data  = fleuriste_np_data();
	$slugs = array_merge( array_keys( $data['prices'] ), wp_list_pluck( $data['products'], 'slug' ) );
	foreach ( $slugs as $slug ) {
		$product = fleuriste_np_find( $slug );
		if ( $product && ! get_post_meta( $product->get_id(), FLEURISTE_PRICE_REVIEWED, true ) ) {
			fleuriste_price_mark_reviewed( $product->get_id(), '2026-12-24' );
		}
	}
	update_option( 'fleuriste_np_reviewed_v1', 1, false );
}

// Sites where the update had already been run before the Price list existed.
add_action(
	'admin_init',
	function () {
		if ( fleuriste_np_state()['finished'] ) {
			fleuriste_np_mark_reviewed();
		}
	}
);

add_action(
	'wp_ajax_fleuriste_np_step',
	function () {
		check_ajax_referer( 'fleuriste_np', 'nonce' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( 'Not allowed', 403 );
		}
		@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		$state = fleuriste_np_step();
		$total = count( fleuriste_np_data()['products'] );
		wp_send_json_success(
			array(
				'finished' => $state['finished'],
				'done'     => count( $state['done'] ),
				'total'    => $total,
				'log'      => $state['log'],
			)
		);
	}
);

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=product', __( 'Add new products', 'fleuriste' ), __( 'Add new products', 'fleuriste' ), 'manage_woocommerce', 'fleuriste-new-products', 'fleuriste_np_page' );
	},
	99
);

add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_woocommerce' ) || fleuriste_np_state()['finished'] ) {
			return;
		}
		$screen = get_current_screen();
		if ( $screen && in_array( $screen->id, array( 'product_page_fleuriste-new-products', 'product_page_fleuriste-price-list' ), true ) ) {
			return;
		}
		$d = fleuriste_np_data();
		printf(
			'<div class="notice notice-info"><p>%s <a class="button button-primary" href="%s">%s</a></p></div>',
			esc_html( sprintf( __( 'Product update ready: %1$d new products with photos, and reviewed prices (and %3$d new photos) for %2$d existing products.', 'fleuriste' ), count( $d['products'] ), count( $d['prices'] ), count( $d['gallery'] ) ) ),
			esc_url( admin_url( 'edit.php?post_type=product&page=fleuriste-new-products' ) ),
			esc_html__( 'Review and add', 'fleuriste' )
		);
	}
);

/**
 * The admin page.
 */
function fleuriste_np_page() {
	$d     = fleuriste_np_data();
	$state = fleuriste_np_state();
	echo '<div class="wrap"><h1>' . esc_html__( 'Add new products', 'fleuriste' ) . '</h1>';
	if ( $state['finished'] ) {
		echo '<p><strong>' . esc_html__( 'Done. The products have been added.', 'fleuriste' ) . '</strong></p>';
	} else {
		echo '<p>' . esc_html__( 'This adds the products below with their photos, and sets the reviewed prices of the existing products listed. Nothing else is changed. It takes a minute or two; keep this page open until it says done.', 'fleuriste' ) . '</p>';
		echo '<p><button type="button" class="button button-primary" id="fl-np-go">' . esc_html__( 'Add them now', 'fleuriste' ) . '</button> <span id="fl-np-status"></span></p>';
	}
	echo '<pre id="fl-np-log" style="background:#fff;padding:10px;max-height:300px;overflow:auto">' . esc_html( implode( "\n", $state['log'] ) ) . '</pre>';
	echo '<h2>' . esc_html( sprintf( __( 'New products (%d)', 'fleuriste' ), count( $d['products'] ) ) ) . '</h2><table class="widefat striped"><tbody>';
	foreach ( $d['products'] as $p ) {
		$src = get_theme_file_uri( 'assets/new-products/' . $p['slug'] . '.jpg' );
		printf( '<tr><td style="width:70px"><img src="%s" style="width:60px;height:60px;object-fit:cover" alt=""></td><td><strong>%s</strong><br>%s</td><td>%s</td><td>Rs %s</td></tr>', esc_url( $src ), esc_html( $p['name'] ), esc_html( $p['desc'] ), esc_html( $p['cat'] ), esc_html( number_format( $p['price'] ) ) );
	}
	echo '</tbody></table><h2>' . esc_html( sprintf( __( 'Reviewed prices for existing products (%d)', 'fleuriste' ), count( $d['prices'] ) ) ) . '</h2><table class="widefat striped"><tbody>';
	foreach ( $d['prices'] as $slug => $price ) {
		$p = fleuriste_np_find( $slug );
		$extra = isset( $d['gallery'][ $slug ] ) ? '<img src="' . esc_url( get_theme_file_uri( 'assets/new-products/' . $d['gallery'][ $slug ] . '.jpg' ) ) . '" style="width:40px;height:40px;object-fit:cover;vertical-align:middle" alt=""> ' . esc_html__( '+ new photo', 'fleuriste' ) : '';
		printf( '<tr><td>%s</td><td>%s</td><td>Rs %s</td><td>%s</td></tr>', esc_html( $p ? $p->get_name() : $slug . ' (not on this site)' ), esc_html( $p ? wp_strip_all_tags( wc_price( $p->get_regular_price() ) ) . ' now' : '' ), esc_html( number_format( $price ) ), $extra ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '</tbody></table></div>';
	if ( ! $state['finished'] ) {
		?>
		<script>
		document.getElementById('fl-np-go').addEventListener('click', function () {
			var btn = this, st = document.getElementById('fl-np-status'), log = document.getElementById('fl-np-log');
			btn.disabled = true;
			function step() {
				var f = new FormData(); f.append('action', 'fleuriste_np_step'); f.append('nonce', <?php echo wp_json_encode( wp_create_nonce( 'fleuriste_np' ) ); ?>);
				fetch(ajaxurl, { method: 'POST', body: f, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
					if (!r.success) { st.textContent = 'Stopped: ' + (r.data || 'error') + '. Reload the page and press the button again to continue.'; return; }
					log.textContent = r.data.log.join('\n'); log.scrollTop = log.scrollHeight;
					st.textContent = r.data.done + ' of ' + r.data.total + ' new products';
					if (r.data.finished) { st.textContent = 'Done. ' + r.data.total + ' products added and prices updated.'; } else { step(); }
				}).catch(function () { st.textContent = 'Connection problem. Reload the page and press the button again to continue where it stopped.'; });
			}
			step();
		});
		</script>
		<?php
	}
}
