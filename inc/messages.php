<?php
/**
 * Contact form messages are saved on the website (Orders & Deliveries → Messages),
 * so none are lost when an email doesn't arrive. Each message also records whether
 * its email notification was sent.
 *
 * @package Fleuriste
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FLEURISTE_MSG = 'fl_message';

add_action(
	'init',
	function () {
		register_post_type(
			FLEURISTE_MSG,
			array(
				'label'               => __( 'Messages', 'fleuriste' ),
				'public'              => false,
				'show_ui'             => false,
				'exclude_from_search' => true,
				'supports'            => array( 'title', 'editor' ),
			)
		);
	}
);

/**
 * Save a contact form message.
 *
 * @param array $m name, email, phone, message, page.
 * @return int Post ID (0 on failure).
 */
function fleuriste_message_save( $m ) {
	$id = wp_insert_post(
		array(
			'post_type'    => FLEURISTE_MSG,
			'post_status'  => 'private',
			'post_title'   => $m['name'],
			'post_content' => $m['message'],
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return 0;
	}
	update_post_meta( $id, '_email', $m['email'] );
	update_post_meta( $id, '_phone', $m['phone'] );
	update_post_meta( $id, '_unread', 1 );
	return (int) $id;
}

/**
 * Number of unread messages.
 *
 * @return int
 */
function fleuriste_messages_unread() {
	$q = new WP_Query(
		array(
			'post_type'      => FLEURISTE_MSG,
			'post_status'    => 'private',
			'meta_key'       => '_unread', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'fields'         => 'ids',
			'posts_per_page' => 99,
			'no_found_rows'  => true,
		)
	);
	return count( $q->posts );
}

add_action(
	'admin_menu',
	function () {
		$any = get_posts( array( 'post_type' => FLEURISTE_MSG, 'post_status' => 'private', 'posts_per_page' => 1, 'fields' => 'ids' ) );
		if ( ! $any ) {
			return; // The contact form is gone; the page only matters while old messages exist.
		}
		$n     = fleuriste_messages_unread();
		$label = __( 'Messages', 'fleuriste' ) . ( $n ? ' <span class="awaiting-mod">' . (int) $n . '</span>' : '' );
		add_submenu_page( 'fleuriste-deliveries', __( 'Messages', 'fleuriste' ), $label, 'edit_shop_orders', 'fleuriste-messages', 'fleuriste_messages_page', 5 );
	},
	40
);

// Delete a message.
add_action(
	'admin_post_fleuriste_message_delete',
	function () {
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'fleuriste' ) );
		}
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		check_admin_referer( 'fleuriste_message_delete_' . $id );
		if ( $id && FLEURISTE_MSG === get_post_type( $id ) ) {
			wp_delete_post( $id, true );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=fleuriste-messages&deleted=1' ) );
		exit;
	}
);

/**
 * Messages page.
 */
function fleuriste_messages_page() {
	$msgs = get_posts(
		array(
			'post_type'      => FLEURISTE_MSG,
			'post_status'    => 'private',
			'posts_per_page' => 200,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	?>
	<div class="wrap fl-msgs">
		<h1><?php esc_html_e( 'Messages', 'fleuriste' ); ?></h1>
		<p class="description"><?php esc_html_e( 'Everything sent with the form on the Contact page. Messages are kept here even if the email notification didn\'t arrive.', 'fleuriste' ); ?></p>
		<?php if ( ! empty( $_GET['deleted'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Message deleted.', 'fleuriste' ); ?></p></div>
		<?php endif; ?>
		<?php if ( ! $msgs ) : ?>
			<p><?php esc_html_e( 'No messages yet.', 'fleuriste' ); ?></p>
		<?php endif; ?>
		<?php
		foreach ( $msgs as $m ) :
			$email  = (string) get_post_meta( $m->ID, '_email', true );
			$phone  = (string) get_post_meta( $m->ID, '_phone', true );
			$unread = (bool) get_post_meta( $m->ID, '_unread', true );
			$mail   = (string) get_post_meta( $m->ID, '_mail', true );
			$digits = preg_replace( '/\D+/', '', $phone );
			$wa     = $digits ? 'https://wa.me/' . ( strlen( $digits ) <= 8 ? '230' . $digits : $digits ) : '';
			?>
			<div class="fl-msg<?php echo $unread ? ' is-new' : ''; ?>">
				<div class="fl-msg__head">
					<strong><?php echo esc_html( $m->post_title ); ?></strong>
					<?php if ( $unread ) : ?><span class="fl-msg__new"><?php esc_html_e( 'New', 'fleuriste' ); ?></span><?php endif; ?>
					<span class="fl-msg__date"><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $m->post_date_gmt . ' UTC' ) ) ); ?></span>
				</div>
				<div class="fl-msg__contact">
					<?php if ( $email ) : ?><a href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php echo esc_html( $email ); ?></a><?php endif; ?>
					<?php if ( $phone ) : ?> · <a href="<?php echo esc_url( 'tel:' . $digits ); ?>"><?php echo esc_html( $phone ); ?></a> · <a href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
				</div>
				<div class="fl-msg__body"><?php echo wp_kses_post( wpautop( esc_html( $m->post_content ) ) ); ?></div>
				<div class="fl-msg__foot">
					<span class="fl-msg__mail"><?php echo 'failed' === $mail ? esc_html__( 'Email notification could not be sent', 'fleuriste' ) : ( 'sent' === $mail ? esc_html__( 'Email notification sent', 'fleuriste' ) : '' ); ?></span>
					<a class="fl-msg__del" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=fleuriste_message_delete&id=' . $m->ID ), 'fleuriste_message_delete_' . $m->ID ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this message?', 'fleuriste' ) ); ?>');"><?php esc_html_e( 'Delete', 'fleuriste' ); ?></a>
				</div>
			</div>
			<?php
			if ( $unread ) {
				delete_post_meta( $m->ID, '_unread' ); // Seen now; the "New" label shows this one time.
			}
		endforeach;
		?>
	</div>
	<style>
		.fl-msgs{max-width:880px}
		.fl-msg{background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:14px 18px;margin:0 0 12px}
		.fl-msg.is-new{border-color:#9E4F63;box-shadow:0 0 0 1px #9E4F63}
		.fl-msg__head{display:flex;gap:10px;align-items:center;font-size:15px}
		.fl-msg__new{background:#9E4F63;color:#fff;border-radius:99px;padding:1px 8px;font-size:11px}
		.fl-msg__date{margin-left:auto;color:#646970;font-size:12px}
		.fl-msg__contact{margin:4px 0 8px;font-size:13px}
		.fl-msg__body p{margin:0 0 .6em;font-size:14px}
		.fl-msg__foot{display:flex;justify-content:space-between;font-size:12px;color:#646970}
		.fl-msg__del{color:#b32d2e}
	</style>
	<?php
}
