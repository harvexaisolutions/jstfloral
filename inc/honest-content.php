<?php
/**
 * Website text that only says what the shop actually offers.
 *
 * Earlier versions of the theme shipped sample marketing text (freshness guarantee,
 * same-day delivery, locally grown, card payments…). This runs once and replaces that
 * sample text wherever the owner never changed it, removes it from the announcement
 * bar, the About page and the flower-care tab, and hides the Delivery areas and
 * Flower care pages (Pages → publish them again to bring them back).
 *
 * @package Fleuriste
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Old sample texts: "section.field" => text.
 *
 * @return array
 */
function fleuriste_old_sample_text() {
	return array(
		'hero.eyebrow' => 'Hand-tied every morning',
		'hero.title' => 'Fresh flowers, hand-tied and',
		'hero.title_em' => 'delivered today',
		'hero.text' => 'Seasonal bouquets, hand-tied fresh every morning. Order by 2pm for same-day delivery across the island.',
		'hero.point1' => 'Same-day delivery',
		'hero.point2' => 'Locally grown stems',
		'hero.point3' => 'Freshness guaranteed',
		'features.f1_title' => 'Same-day delivery',
		'features.f1_text' => 'Order before 2pm for delivery the same day across the city.',
		'features.f2_title' => 'Freshness guarantee',
		'features.f2_text' => 'Every bouquet is guaranteed to stay fresh for at least 7 days.',
		'features.f4_title' => 'Secure payment',
		'features.f4_text' => 'Pay safely with all major cards, Apple Pay and Google Pay.',
		'bestsellers.eyebrow' => 'Loved this week',
		'bestsellers.title' => 'Bestsellers of the week',
		'bestsellers.text' => 'Our most-loved arrangements this week, hand-tied fresh and ready for delivery today.',
		'about.stamp_big' => '7',
		'about.stamp_text' => 'day freshness guarantee',
		'about.title' => 'Every bouquet starts with the',
		'about.title_em' => 'freshest blooms',
		'about.text' => 'We source directly from local growers and trusted flower farms, condition every stem by hand and arrange each order on the morning it is delivered. If your flowers don\'t last 7 days, we\'ll replace them.',
		'about.b1' => 'Sourced from local growers and trusted farms',
		'about.b2' => 'Every stem conditioned and arranged by hand',
		'about.b3' => 'Wrapped in recyclable paper and ribbon',
		'new-arrivals.title' => 'Fresh from the studio',
		'new-arrivals.text' => 'Customer favourites and new seasonal arrangements, from classic red roses to long-lasting plants.',
		'flower-club.eyebrow' => 'Join our flower club',
		'flower-club.title' => 'Get 15% off your first bouquet',
		'flower-club.text' => 'Create a free account to save your addresses, track orders and hear first about seasonal flowers and offers.',
		'flower-club.button_label' => 'Join the club',
		'product.trust1' => 'Order before 2pm for same-day delivery',
		'product.trust2' => 'Hand-tied the morning it is delivered',
		'product.trust3' => '7-day freshness guarantee',
		'product.p1_title' => 'Secure payments',
		'product.p1_text' => 'Pay safely with all major cards, Apple Pay and Google Pay.',
		'product.p2_title' => 'Same-day delivery',
		'product.p2_text' => 'Order before 2pm for delivery the same day across the city.',
		'product.p3_title' => 'Freshness guarantee',
		'product.p3_text' => 'Every bouquet is guaranteed to stay fresh for at least 7 days.',
		'product.p4_title' => 'Free card message',
		'product.p4_text' => 'Add a personal message to every bouquet, or send it anonymously.',
		'footer.about' => 'Seasonal bouquets, hand-tied fresh every morning and delivered across the island.',
		'footer.help' => 'Delivery Areas | /delivery/
Flower Care | /flower-care/
My Account | /my-account/
Contact Us | /contact/',
		'footer.copyright' => '© {year} {name}. Fresh flowers, made by hand.',
		'footer.tagline' => 'Secure payment · Same-day delivery · Freshness guaranteed',
	);
}

add_action(
	'init',
	function () {
		if ( get_option( 'fleuriste_honest_v1' ) ) {
			return;
		}
		update_option( 'fleuriste_honest_v1', time(), false );

		// 1. Website sections: saved values still equal to the old sample text go back to the new default.
		$site = get_option( 'fleuriste_site', null );
		if ( is_array( $site ) && isset( $site['v'] ) && is_array( $site['v'] ) ) {
			foreach ( fleuriste_old_sample_text() as $key => $old ) {
				if ( isset( $site['v'][ $key ] ) && trim( (string) $site['v'][ $key ] ) === trim( $old ) ) {
					unset( $site['v'][ $key ] );
				}
			}
			if ( isset( $site['v']['footer.help'] ) ) {
				$lines = preg_split( '/\r\n|\r|\n/', (string) $site['v']['footer.help'] );
				$lines = array_filter(
					$lines,
					function ( $l ) {
						return ! preg_match( '#/(delivery|flower-care)/?\s*$#i', trim( $l ) );
					}
				);
				$site['v']['footer.help'] = implode( "\n", $lines );
			}
			update_option( 'fleuriste_site', $site );
		}

		// 2. Announcement bar: remove the sample messages.
		if ( defined( 'FLEURISTE_ANN_OPTION' ) ) {
			$ann = get_option( FLEURISTE_ANN_OPTION, null );
			if ( is_array( $ann ) && ! empty( $ann['messages'] ) && is_array( $ann['messages'] ) ) {
				$old = array( 'Order by 2pm for same-day delivery', 'Order now for delivery tomorrow', '7-day freshness guarantee on every bouquet' );
				$ann['messages'] = array_values(
					array_filter(
						$ann['messages'],
						function ( $m ) use ( $old ) {
							return ! isset( $m['text'] ) || ! in_array( trim( wp_strip_all_tags( (string) $m['text'] ) ), $old, true );
						}
					)
				);
				if ( ! $ann['messages'] && function_exists( 'fleuriste_ann_defaults' ) ) {
					$ann['messages'] = fleuriste_ann_defaults()['messages'];
				}
				update_option( FLEURISTE_ANN_OPTION, $ann );
			}
		}

		// 3. Flower-care tab: the sample text mentioned flower food we may not include.
		$care = (string) get_option( 'fleuriste_fo_care', '' );
		if ( false !== strpos( $care, 'flower food provided' ) ) {
			update_option( 'fleuriste_fo_care', '' );
		}

		// 4. About page: replace the sample story if it was never edited.
		foreach ( array( 'about', 'about-us' ) as $slug ) {
			$page = get_page_by_path( $slug );
			if ( $page && false !== strpos( $page->post_content, 'is a family flower shop' ) && function_exists( 'fleuriste_about_page_markup' ) ) {
				wp_update_post(
					wp_slash(
						array(
							'ID'           => $page->ID,
							'post_content' => fleuriste_about_page_markup(),
						)
					)
				);
			}
		}

		// 5. Hide the Delivery areas and Flower care pages for now.
		foreach ( array( 'delivery', 'flower-care' ) as $slug ) {
			$page = get_page_by_path( $slug );
			if ( $page && 'publish' === $page->post_status ) {
				wp_update_post(
					array(
						'ID'          => $page->ID,
						'post_status' => 'draft',
					)
				);
			}
		}
	},
	40
);
