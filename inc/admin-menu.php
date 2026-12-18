<?php
/**
 * Admin menu, organised by job:
 *
 *  Orders & Deliveries – daily work: board, new order, all orders, customers,
 *                        stock, drivers, reports.
 *  Products            – WooCommerce's products menu (unchanged).
 *  Shop settings       – set up once: company & invoices, product options,
 *                        delivery fees, payments, WhatsApp, announcement bar,
 *                        invoice printing, all WooCommerce settings, and the
 *                        rest of WooCommerce's own menu (home, status, extensions).
 *
 * Page addresses don't change; only where they appear in the menu.
 *
 * @package Fleuriste
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Address of the WooCommerce orders list (new or classic order storage).
 *
 * @return string
 */
function fleuriste_orders_list_slug() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
		return 'admin.php?page=wc-orders';
	}
	return 'edit.php?post_type=shop_order';
}

/**
 * Links in "Shop settings" that open WooCommerce / plugin pages: slug => [label, capability, match].
 *
 * @return array
 */
function fleuriste_settings_links() {
	$links = array(
		'admin.php?page=wc-settings&tab=products&section=fleuriste' => array( __( 'Product options', 'fleuriste' ), 'manage_woocommerce', array( 'page' => 'wc-settings', 'tab' => 'products', 'section' => 'fleuriste' ) ),
		'admin.php?page=wc-settings&tab=checkout'                   => array( __( 'Payment methods', 'fleuriste' ), 'manage_woocommerce', array( 'page' => 'wc-settings', 'tab' => 'checkout' ) ),
	);
	return $links;
}

add_action(
	'admin_menu',
	function () {
		global $menu;

		// 1. "Deliveries" becomes "Orders & Deliveries".
		foreach ( (array) $menu as $i => $item ) {
			if ( isset( $item[2] ) && 'fleuriste-deliveries' === $item[2] ) {
				$menu[ $i ][0] = str_replace( __( 'Deliveries', 'fleuriste' ), __( 'Orders & Deliveries', 'fleuriste' ), $item[0] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			}
		}
		// Links to WooCommerce's own lists, next to the board.
		add_submenu_page( 'fleuriste-deliveries', __( 'All orders', 'fleuriste' ), __( 'All orders', 'fleuriste' ), 'edit_shop_orders', fleuriste_orders_list_slug(), '', 2 );
		add_submenu_page( 'fleuriste-deliveries', __( 'Customers', 'fleuriste' ), __( 'Customers', 'fleuriste' ), 'view_woocommerce_reports', 'admin.php?page=wc-admin&path=/customers', '', 3 );

		// 2. "Shop settings": move the set-up pages here.
		remove_submenu_page( 'fleuriste-deliveries', 'fleuriste-company' );
		remove_submenu_page( 'fleuriste-deliveries', 'fleuriste-whatsapp' );
		remove_submenu_page( 'themes.php', 'fleuriste-announcement' );

		add_menu_page( __( 'Shop settings', 'fleuriste' ), __( 'Shop settings', 'fleuriste' ), 'manage_woocommerce', 'fleuriste-company', 'fleuriste_company_page', 'dashicons-store', '55.6' );
		add_submenu_page( 'fleuriste-company', __( 'Shop details', 'fleuriste' ), __( 'Shop details', 'fleuriste' ), 'manage_woocommerce', 'fleuriste-company', 'fleuriste_company_page' );
		if ( function_exists( 'fleuriste_ordering_page' ) ) {
			add_submenu_page( 'fleuriste-company', __( 'Online ordering', 'fleuriste' ), __( 'Online ordering', 'fleuriste' ), 'manage_woocommerce', 'fleuriste-ordering', 'fleuriste_ordering_page' );
		}
		foreach ( fleuriste_settings_links() as $slug => $link ) {
			add_submenu_page( 'fleuriste-company', $link[0], $link[0], $link[1], $slug );
		}
		if ( function_exists( 'fleuriste_wa_page' ) ) {
			add_submenu_page( 'fleuriste-company', __( 'WhatsApp alerts', 'fleuriste' ), __( 'WhatsApp alerts', 'fleuriste' ), 'manage_woocommerce', 'fleuriste-whatsapp', 'fleuriste_wa_page' );
		}
		if ( function_exists( 'fleuriste_ann_page' ) ) {
			add_submenu_page( 'fleuriste-company', __( 'Announcement bar', 'fleuriste' ), __( 'Announcement bar', 'fleuriste' ), 'edit_theme_options', 'fleuriste-announcement', 'fleuriste_ann_page' );
		}
		if ( function_exists( 'fleuriste_wcdn_active' ) && fleuriste_wcdn_active() ) {
			add_submenu_page( 'fleuriste-company', __( 'Invoice printing', 'fleuriste' ), __( 'Invoice printing', 'fleuriste' ), 'manage_woocommerce', 'admin.php?page=wcdn_page' );
		}
		add_submenu_page( 'fleuriste-company', __( 'All WooCommerce settings', 'fleuriste' ), __( 'All WooCommerce settings', 'fleuriste' ), 'manage_woocommerce', 'admin.php?page=wc-settings' );
	},
	99
);

// WooCommerce's own "Payments" menu duplicates Shop settings → Payment methods.
add_action(
	'admin_menu',
	function () {
		remove_menu_page( 'admin.php?page=wc-settings&tab=checkout&from=PAYMENTS_MENU_ITEM' );
	},
	9999
);

/**
 * WooCommerce's own menu is folded into Shop settings: its pages appear at the end
 * of Shop settings (orders, customers and settings are already elsewhere) and the
 * separate "WooCommerce" menu is removed. Page addresses don't change.
 *
 * @param array|null $set Links to remember (internal).
 * @return array url => true
 */
function fleuriste_wc_merged( $set = null ) {
	static $urls = array();
	if ( null !== $set ) {
		$urls = $set;
	}
	return $urls;
}

add_action(
	'admin_menu',
	function () {
		global $submenu;
		if ( empty( $submenu['woocommerce'] ) || empty( $submenu['fleuriste-company'] ) ) {
			return;
		}
		$skip  = array( 'wc-settings', 'wc-orders', 'edit.php?post_type=shop_order', 'wc-admin&path=/customers', 'coupons-moved' );
		// WooCommerce lists Extensions twice (old and new page): keep the new one.
		foreach ( $submenu['woocommerce'] as $item ) {
			if ( 'wc-admin&path=/extensions' === $item[2] ) {
				$skip[] = 'wc-addons';
			}
		}
		$names = array(
			'wc-admin'   => __( 'WooCommerce home', 'fleuriste' ),
			'wc-status'  => __( 'WooCommerce status', 'fleuriste' ),
			'wc-reports' => __( 'WooCommerce reports', 'fleuriste' ),
			'wc-addons'  => __( 'Extensions', 'fleuriste' ),
		);
		$have = array();
		foreach ( $submenu['fleuriste-company'] as $item ) {
			$have[ $item[2] ] = true;
		}
		$urls = array();
		foreach ( $submenu['woocommerce'] as $item ) {
			$slug = (string) $item[2];
			if ( in_array( $slug, $skip, true ) ) {
				continue;
			}
			$url = false !== strpos( $slug, '.php' ) ? $slug : 'admin.php?page=' . $slug;
			if ( isset( $have[ $url ] ) ) {
				continue;
			}
			$label = isset( $names[ $slug ] ) ? $names[ $slug ] : $item[0];
			$submenu['fleuriste-company'][] = array( $label, $item[1], $url, isset( $item[3] ) ? $item[3] : wp_strip_all_tags( $label ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			$urls[ $url ] = true;
		}
		fleuriste_wc_merged( $urls );
		remove_menu_page( 'woocommerce' );
	},
	10000
);

// Main menu order: Start here, Dashboard, Orders & Deliveries, Products, Shop settings, then the rest.
add_filter( 'custom_menu_order', '__return_true', 99 );
add_filter(
	'menu_order',
	function () {
		return array(
			'fleuriste-start',
			'index.php',
			'separator1',
			'fleuriste-deliveries',
			'edit.php?post_type=product',
			'fleuriste-company',
			'separator-woocommerce',
			'wc-admin&path=/analytics/overview',
			'woocommerce-marketing',
		);
	},
	99
);

/**
 * Keep the right menu open when a linked WooCommerce page is shown.
 *
 * @return array|null [ parent, submenu ] or null.
 */
function fleuriste_menu_current() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$get = array_map(
		function ( $v ) {
			return is_string( $v ) ? sanitize_text_field( wp_unslash( $v ) ) : '';
		},
		$_GET
	);
	// phpcs:enable
	foreach ( fleuriste_settings_links() as $slug => $link ) {
		$match = true;
		foreach ( $link[2] as $k => $v ) {
			if ( ! isset( $get[ $k ] ) || $get[ $k ] !== $v ) {
				$match = false;
			}
		}
		// The shipping and payments tabs also match their sub-pages; the products tab only the florist section.
		if ( $match ) {
			return array( 'fleuriste-company', $slug );
		}
	}
	if ( isset( $get['page'] ) && 'wcdn_page' === $get['page'] ) {
		return array( 'fleuriste-company', 'admin.php?page=wcdn_page' );
	}
	if ( isset( $get['page'] ) && 'wc-admin' === $get['page'] && isset( $get['path'] ) && '/customers' === $get['path'] ) {
		return array( 'fleuriste-deliveries', 'admin.php?page=wc-admin&path=/customers' );
	}
	// Pages from WooCommerce's own menu, now under Shop settings.
	if ( isset( $get['page'] ) ) {
		if ( 'wc-settings' === $get['page'] ) {
			return array( 'fleuriste-company', 'admin.php?page=wc-settings' );
		}
		$merged = fleuriste_wc_merged();
		$url    = 'admin.php?page=' . $get['page'];
		if ( isset( $get['path'] ) && isset( $merged[ $url . '&path=' . $get['path'] ] ) ) {
			return array( 'fleuriste-company', $url . '&path=' . $get['path'] );
		}
		if ( isset( $merged[ $url ] ) && ( 'wc-admin' !== $get['page'] || empty( $get['path'] ) || '/' === $get['path'] ) ) {
			return array( 'fleuriste-company', $url );
		}
	}
	return null;
}

add_filter(
	'parent_file',
	function ( $parent ) {
		$cur = fleuriste_menu_current();
		return $cur ? $cur[0] : $parent;
	},
	99
);
add_filter(
	'submenu_file',
	function ( $submenu_file ) {
		$cur = fleuriste_menu_current();
		return $cur ? $cur[1] : $submenu_file;
	},
	99
);

// WordPress recalculates the open menu for plugin pages (WooCommerce settings and
// its React pages) after the filters above, so move the highlight in the browser too.
add_action(
	'admin_footer',
	function () {
		$cur = fleuriste_menu_current();
		if ( ! $cur ) {
			return;
		}
		?>
		<script>
		( function () {
		var apply = function () {
			var to = document.getElementById( <?php echo wp_json_encode( 'toplevel_page_' . $cur[0] ); ?> );
			if ( ! to ) { return; }
			document.querySelectorAll( '#adminmenu li.wp-has-current-submenu, #adminmenu li.current' ).forEach( function ( li ) {
				if ( li === to || ! li.classList.contains( 'menu-top' ) ) { return; }
				li.classList.remove( 'wp-has-current-submenu', 'wp-menu-open', 'current' );
				li.classList.add( 'wp-not-current-submenu' );
				var a = li.querySelector( 'a.menu-top' );
				if ( a ) { a.classList.remove( 'wp-has-current-submenu', 'current' ); a.classList.add( 'wp-not-current-submenu' ); }
				li.querySelectorAll( '.wp-submenu li.current, .wp-submenu a.current' ).forEach( function ( el ) { el.classList.remove( 'current' ); } );
			} );
			to.classList.remove( 'wp-not-current-submenu' );
			to.classList.add( 'wp-has-current-submenu', 'wp-menu-open' );
			var top = to.querySelector( 'a.menu-top' );
			if ( top ) { top.classList.remove( 'wp-not-current-submenu' ); top.classList.add( 'wp-has-current-submenu' ); }
			var slug = <?php echo wp_json_encode( $cur[1] ); ?>;
			to.querySelectorAll( '.wp-submenu a' ).forEach( function ( a ) {
				var href = a.getAttribute( 'href' ) || '';
				if ( href === slug || href.slice( -slug.length ) === slug ) { a.classList.add( 'current' ); a.parentNode.classList.add( 'current' ); }
			} );
		};
		apply();
		// WooCommerce's own pages (Home, Customers) redraw the menu after loading.
		setTimeout( apply, 800 ); setTimeout( apply, 2500 );
		} )();
		</script>
		<?php
	}
);

// A short line at the top of "Product options" so it's clear where it lives.
add_action(
	'woocommerce_settings_tabs_products',
	function () {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['section'] ) && 'fleuriste' === $_GET['section'] ) {
			echo '<p class="description" style="margin:12px 0 0">' . esc_html__( 'Bouquet sizes, vases, extras, delivery times, add-ons and "Frequently bought together". Also in Shop settings → Product options.', 'fleuriste' ) . '</p>';
		}
	},
	5
);
