<?php
/**
 * Products → Price list: every product with its category, price, link and review status
 * (like the shared spreadsheet), with quick price editing.
 *
 * A price counts as reviewed once it has been saved here (or set by the December 2026
 * product update). Unreviewed prices show as TO-REVIEW.
 *
 * @package Fleuriste
 */

defined( 'ABSPATH' ) || exit;

const FLEURISTE_PRICE_REVIEWED = '_fleuriste_price_reviewed';

/**
 * Mark a product's price as reviewed.
 *
 * @param int    $id   Product ID.
 * @param string $date Date (Y-m-d), today by default.
 */
function fleuriste_price_mark_reviewed( $id, $date = '' ) {
	update_post_meta( $id, FLEURISTE_PRICE_REVIEWED, $date ? $date : wp_date( 'Y-m-d' ) );
}

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=product', __( 'Price list', 'fleuriste' ), __( 'Price list', 'fleuriste' ), 'edit_products', 'fleuriste-price-list', 'fleuriste_price_list_page', 1 );
	},
	20
);

add_action(
	'admin_post_fleuriste_price_list',
	function () {
		if ( ! current_user_can( 'edit_products' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'fleuriste' ) );
		}
		check_admin_referer( 'fleuriste_price_list' );
		$prices   = isset( $_POST['price'] ) && is_array( $_POST['price'] ) ? wp_unslash( $_POST['price'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$old      = isset( $_POST['old'] ) && is_array( $_POST['old'] ) ? wp_unslash( $_POST['old'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$confirm  = isset( $_POST['confirm'] ) && is_array( $_POST['confirm'] ) ? array_map( 'absint', wp_unslash( $_POST['confirm'] ) ) : array();
		$changed  = 0;
		$reviewed = 0;
		$bad      = array();
		foreach ( $prices as $id => $value ) {
			$id      = absint( $id );
			$value   = trim( str_replace( array( ',', ' ', 'Rs', 'rs' ), '', (string) $value ) );
			$product = $id ? wc_get_product( $id ) : null;
			if ( ! $product || ! $product->is_type( 'simple' ) || ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			$before = (string) ( $old[ $id ] ?? '' );
			if ( '' !== $value && $value !== $before ) {
				if ( ! is_numeric( $value ) || (float) $value < 0 ) {
					$bad[] = $product->get_name();
					continue;
				}
				$product->set_regular_price( wc_format_decimal( $value ) );
				$product->set_sale_price( '' );
				$product->set_date_on_sale_from( null );
				$product->set_date_on_sale_to( null );
				$product->save();
				fleuriste_price_mark_reviewed( $id );
				++$changed;
			} elseif ( in_array( $id, $confirm, true ) && '' !== $before ) {
				fleuriste_price_mark_reviewed( $id );
				++$reviewed;
			}
		}
		$args = array(
			'post_type' => 'product',
			'page'      => 'fleuriste-price-list',
			'changed'   => $changed,
			'reviewed'  => $reviewed,
		);
		if ( $bad ) {
			$args['bad'] = rawurlencode( implode( ', ', array_slice( $bad, 0, 5 ) ) );
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'edit.php' ) ) );
		exit;
	}
);

/**
 * The page.
 */
function fleuriste_price_list_page() {
	$ids = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => array( 'publish', 'private', 'draft', 'pending' ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	$rows = array();
	$cats = array();
	foreach ( $ids as $id ) {
		$p = wc_get_product( $id );
		if ( ! $p ) {
			continue;
		}
		$terms = get_the_terms( $id, 'product_cat' );
		$cat   = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : '';
		if ( $cat ) {
			$cats[ $cat ] = true;
		}
		$rows[] = array(
			'p'        => $p,
			'cat'      => $cat,
			'reviewed' => (string) get_post_meta( $id, FLEURISTE_PRICE_REVIEWED, true ),
		);
	}
	$order = array( 'Hand Bouquet', 'Basket & Bags', 'Boxes', 'Standing Bouquet', 'Funeral' );
	usort(
		$rows,
		function ( $a, $b ) use ( $order ) {
			$ia = array_search( wp_specialchars_decode( $a['cat'] ), $order, true );
			$ib = array_search( wp_specialchars_decode( $b['cat'] ), $order, true );
			$ia = false === $ia ? 99 : $ia;
			$ib = false === $ib ? 99 : $ib;
			return $ia === $ib ? strcasecmp( $a['p']->get_name(), $b['p']->get_name() ) : $ia - $ib;
		}
	);
	$todo = count( array_filter( $rows, fn( $r ) => '' === $r['reviewed'] ) );
	?>
	<div class="wrap fl-pl">
		<h1><?php esc_html_e( 'Price list', 'fleuriste' ); ?></h1>
		<?php
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['changed'] ) ) {
			printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html( sprintf( __( 'Saved: %1$d price(s) changed, %2$d confirmed as correct.', 'fleuriste' ), absint( $_GET['changed'] ), absint( $_GET['reviewed'] ?? 0 ) ) ) );
		}
		if ( ! empty( $_GET['bad'] ) ) {
			printf( '<div class="notice notice-error"><p>%s %s</p></div>', esc_html__( 'Not a valid price, not saved:', 'fleuriste' ), esc_html( rawurldecode( sanitize_text_field( wp_unslash( $_GET['bad'] ) ) ) ) );
		}
		// phpcs:enable
		?>
		<?php if ( function_exists( 'fleuriste_np_state' ) && ! fleuriste_np_state()['finished'] ) : ?>
			<div class="notice notice-warning inline"><p><strong><?php esc_html_e( 'The prices reviewed on 24 Dec 2026 have not been applied on this site yet', 'fleuriste' ); ?></strong> — <?php esc_html_e( 'so they still show TO-REVIEW here. Run the product update first; those 49 prices will then show as reviewed and only the older ones stay TO-REVIEW.', 'fleuriste' ); ?>
			<a class="button button-primary" href="<?php echo esc_url( admin_url( 'edit.php?post_type=product&page=fleuriste-new-products' ) ); ?>"><?php esc_html_e( 'Run the product update', 'fleuriste' ); ?></a></p></div>
		<?php endif; ?>
		<p><?php echo esc_html( sprintf( __( '%1$d products · %2$d prices still TO-REVIEW (not reviewed).', 'fleuriste' ), count( $rows ), $todo ) ); ?>
		<?php esc_html_e( 'Type a new price and press Save. Tick "Correct" to confirm a price without changing it.', 'fleuriste' ); ?></p>
		<p class="fl-pl__filters">
			<input type="search" id="fl-pl-q" placeholder="<?php esc_attr_e( 'Search products…', 'fleuriste' ); ?>">
			<select id="fl-pl-cat"><option value=""><?php esc_html_e( 'All categories', 'fleuriste' ); ?></option>
				<?php foreach ( array_keys( $cats ) as $c ) : ?>
					<option><?php echo esc_html( wp_specialchars_decode( $c ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<select id="fl-pl-st">
				<option value=""><?php esc_html_e( 'All prices', 'fleuriste' ); ?></option>
				<option value="todo"><?php esc_html_e( 'TO-REVIEW only', 'fleuriste' ); ?></option>
				<option value="ok"><?php esc_html_e( 'Reviewed only', 'fleuriste' ); ?></option>
			</select>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="fleuriste_price_list">
			<?php wp_nonce_field( 'fleuriste_price_list' ); ?>
			<table class="widefat striped fl-pl__table">
				<thead><tr>
					<th style="width:52px"></th>
					<th><?php esc_html_e( 'Product name', 'fleuriste' ); ?></th>
					<th><?php esc_html_e( 'Category', 'fleuriste' ); ?></th>
					<th style="width:150px"><?php esc_html_e( 'Price (Rs)', 'fleuriste' ); ?></th>
					<th><?php esc_html_e( 'Price status', 'fleuriste' ); ?></th>
					<th style="width:70px"><?php esc_html_e( 'Correct', 'fleuriste' ); ?></th>
					<th><?php esc_html_e( 'Link', 'fleuriste' ); ?></th>
				</tr></thead>
				<tbody>
				<?php
				foreach ( $rows as $r ) :
					$p      = $r['p'];
					$id     = $p->get_id();
					$simple = $p->is_type( 'simple' );
					$price  = (string) $p->get_regular_price();
					$ok     = '' !== $r['reviewed'];
					$name   = $p->get_name();
					?>
					<tr data-name="<?php echo esc_attr( strtolower( $name ) ); ?>" data-cat="<?php echo esc_attr( wp_specialchars_decode( $r['cat'] ) ); ?>" data-st="<?php echo $ok ? 'ok' : 'todo'; ?>">
						<td><?php echo $p->get_image( array( 44, 44 ), array( 'style' => 'width:44px;height:44px;object-fit:cover;border-radius:4px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
						<td><a href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>" target="_blank" rel="noopener"><strong><?php echo esc_html( $name ); ?></strong></a><?php echo 'publish' !== $p->get_status() ? ' <em>(' . esc_html( get_post_status_object( $p->get_status() )->label ) . ')</em>' : ''; ?></td>
						<td><?php echo esc_html( wp_specialchars_decode( $r['cat'] ) ); ?></td>
						<td>
							<?php if ( $simple ) : ?>
								<input type="hidden" name="old[<?php echo esc_attr( $id ); ?>]" value="<?php echo esc_attr( $price ); ?>">
								<input type="text" inputmode="decimal" class="fl-pl__price" name="price[<?php echo esc_attr( $id ); ?>]" value="<?php echo esc_attr( $price ); ?>" placeholder="TO-REVIEW" style="width:110px" aria-label="<?php echo esc_attr( sprintf( __( 'Price of %s', 'fleuriste' ), $name ) ); ?>">
							<?php else : ?>
								<a href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Edit (has options)', 'fleuriste' ); ?></a>
							<?php endif; ?>
						</td>
						<td class="fl-pl__st">
							<?php if ( $ok ) : ?>
								<span class="fl-pl__ok"><?php echo esc_html( sprintf( __( 'Reviewed %s', 'fleuriste' ), wp_date( 'j M Y', strtotime( $r['reviewed'] ) ) ) ); ?></span>
							<?php else : ?>
								<span class="fl-pl__todo">TO-REVIEW</span>
							<?php endif; ?>
						</td>
						<td><?php if ( $simple && ! $ok && '' !== $price ) : ?><label><input type="checkbox" name="confirm[]" value="<?php echo esc_attr( $id ); ?>"> <?php esc_html_e( 'Yes', 'fleuriste' ); ?></label><?php endif; ?></td>
						<td><a href="<?php echo esc_url( get_permalink( $id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View', 'fleuriste' ); ?></a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p id="fl-pl-empty" style="display:none;padding:16px;background:#fff;border:1px solid #c3c4c7;border-top:0;margin:0"></p>
			<div class="fl-pl__bar"><span id="fl-pl-count"></span> <button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save', 'fleuriste' ); ?></button></div>
		</form>
	</div>
	<style>
		.fl-pl__filters input,.fl-pl__filters select{margin-right:6px;min-height:32px}
		.fl-pl__table td{vertical-align:middle}
		.fl-pl__todo{display:inline-block;padding:2px 8px;border-radius:3px;background:#fff2cc;color:#9c5700;font-weight:600}
		.fl-pl__ok{color:#2e7d32}
		.fl-pl__price.is-changed{border-color:#2271b1;box-shadow:0 0 0 1px #2271b1;background:#f0f6fc}
		.fl-pl__bar{position:sticky;bottom:0;background:#f0f0f1;padding:12px 0;display:flex;gap:12px;align-items:center;justify-content:flex-end;border-top:1px solid #dcdcde;margin-top:8px}
		@media (max-width:782px){.fl-pl__table th:nth-child(3),.fl-pl__table td:nth-child(3),.fl-pl__table th:nth-child(7),.fl-pl__table td:nth-child(7){display:none}}
	</style>
	<script>
	(function () {
		var q = document.getElementById('fl-pl-q'), c = document.getElementById('fl-pl-cat'), s = document.getElementById('fl-pl-st');
		var rows = [].slice.call(document.querySelectorAll('.fl-pl__table tbody tr')), count = document.getElementById('fl-pl-count');
		function filter() {
			var t = q.value.trim().toLowerCase(), shown = 0;
			rows.forEach(function (r) {
				var show = (!t || r.dataset.name.indexOf(t) > -1) && (!c.value || r.dataset.cat === c.value) && (!s.value || r.dataset.st === s.value);
				r.style.display = show ? '' : 'none';
				if (show) shown++;
			});
			var e = document.getElementById('fl-pl-empty');
			e.style.display = shown ? 'none' : '';
			e.textContent = s.value === 'ok' && !document.querySelector('tr[data-st="ok"]')
				? <?php echo wp_json_encode( __( 'No price is marked as reviewed on this site yet. Prices become reviewed when the product update has run (Products → Add new products), or when you save a price or tick "Correct" here.', 'fleuriste' ) ); ?>
				: <?php echo wp_json_encode( __( 'No products match this search or filter.', 'fleuriste' ) ); ?>;
		}
		function changed() {
			var n = 0;
			document.querySelectorAll('.fl-pl__price').forEach(function (i) {
				var old = i.previousElementSibling.value, d = i.value.trim() !== '' && i.value.trim() !== old;
				i.classList.toggle('is-changed', d); if (d) n++;
			});
			var k = document.querySelectorAll('input[name="confirm[]"]:checked').length;
			count.textContent = (n || k) ? (n + ' price(s) changed' + (k ? ', ' + k + ' confirmed' : '') + ' — not saved yet') : '';
			window.onbeforeunload = (n || k) ? function () { return true; } : null;
		}
		[q, c, s].forEach(function (e) { e.addEventListener('input', filter); });
		document.querySelector('.fl-pl form').addEventListener('input', changed);
		document.querySelector('.fl-pl form').addEventListener('submit', function () { window.onbeforeunload = null; });
	})();
	</script>
	<?php
}
