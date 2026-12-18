<?php
// ---------- Christmas dice (part of the Christmas look; build-christmas.py appends this to fika-christmas.php) ----------
// Owner, 16 Dec 2026: every order placed on the website while Christmas is on gets one roll of two dice. If they add
// up to 6 (1+5, 2+4, 3+3, 4+2, 5+1: 5 throws in 36, about 1 order in 7), the candy in that order is free, up to $30;
// the delivery is still paid.
// - Only while the Christmas look is switched ON for everyone (option fika_xm_on). With the private preview link the
//   notes about it show (home page, shop pages, bag, checkout), and the home page plays a made-up order with
//   &fika_dice_demo=1 (any throw), =win or =lose: a preview places nothing and changes nothing.
// - The throw is made by the server when the order is placed (random_int, before payment and before any email): saved
//   on the order first and never made again, so it cannot be replayed or steered. Orders made in WP admin get none.
// - Straight after the order, the customer throws the dice on the home page: two 3D dice on a felt tray land on the
//   server's numbers (fika-christmas-dice.js). For these orders it replaces the usual "Order confirmed" popup
//   (fika-order-confirmed.php), with the same details and the same Meta Purchase event.
// - A win is a fee line with a minus amount, "Christmas dice (2 + 4 = 6)": the candy's price after codes and rewards,
//   up to $30 (gift cards in the same order are not candy: they stay paid). The order total, the cash RT collects,
//   Meta, the books and the dashboard follow it. If the order is changed later in WP admin ("Recalculate"), the line
//   follows the candy left in it; deleting the line takes the prize away.
// - Every throw leaves an order note. A winner's order email has one line about it above the order table.
// - GET /wp-json/fika/v1/dice-email?result=win (shop admins): the order email of a made-up winning order (made, never
//   sent or saved), to show the owner; &xmas=1 in the Christmas look.

if ( ! defined( 'FIKA_DICE_CAP' ) ) {
	define( 'FIKA_DICE_CAP', 30 ); // the most a win takes off the candy, in dollars
}
if ( ! defined( 'FIKA_DICE_SUM' ) ) {
	define( 'FIKA_DICE_SUM', 6 ); // the total that wins
}

if ( ! function_exists( 'fika_dice_live' ) ) {
	function fika_dice_live() {
		return (bool) get_option( 'fika_xm_on' );
	}
	// lines that pay the delivery, not the candy (gift cards and the gift card buyer's code, fika-christmas-giftcards.php)
	function fika_dice_delivery_fee( $name ) {
		return (bool) preg_match( '/^(Free delivery \(code |Gift card .+ \(delivery\)$)/', (string) $name );
	}
	// what the customer pays for candy: products other than gift cards, after codes and rewards, with any other fee
	// lines (a Black Friday discount); never below 0
	function fika_dice_candy( $order ) {
		$sum = 0.0;
		foreach ( $order->get_items() as $item ) {
			if ( function_exists( 'fika_gc_is_item' ) && fika_gc_is_item( $item ) ) {
				continue;
			}
			$sum += (float) $item->get_total() + (float) $item->get_total_tax();
		}
		foreach ( $order->get_fees() as $fee ) {
			if ( $fee->get_meta( '_fika_dice_fee' ) || fika_dice_delivery_fee( $fee->get_name() ) ) {
				continue;
			}
			$sum += (float) $fee->get_total() + (float) $fee->get_total_tax();
		}
		return max( 0.0, round( $sum, 2 ) );
	}
	// the prize line on an order, if it has one
	function fika_dice_fee( $order ) {
		foreach ( $order->get_fees() as $fee ) {
			if ( $fee->get_meta( '_fika_dice_fee' ) ) {
				return $fee;
			}
		}
		return null;
	}
	function fika_dice_money( $n, $order = null ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( $n, array( 'currency' => $order ? $order->get_currency() : get_woocommerce_currency() ) ) ), ENT_QUOTES, 'UTF-8' );
	}
	// "$30" in sentences (whole dollars without cents)
	function fika_dice_cap_text() {
		$cap = (float) FIKA_DICE_CAP;
		return floor( $cap ) === $cap ? '$' . (int) $cap : fika_dice_money( $cap );
	}
	// the prize line on a winning order: the candy's price, up to the cap
	function fika_dice_add_fee( $order, $a, $b ) {
		$off = round( min( (float) FIKA_DICE_CAP, fika_dice_candy( $order ) ), 2 );
		$fee = new WC_Order_Item_Fee();
		$fee->set_name( sprintf( 'Christmas dice (%1$d + %2$d = %3$d)', $a, $b, $a + $b ) );
		$fee->set_amount( -$off );
		$fee->set_total( -$off );
		$fee->set_tax_status( 'none' );
		$fee->add_meta_data( '_fika_dice_fee', 1, true );
		$order->add_item( $fee );
		$order->calculate_totals( false );
		return $off;
	}
	// the throw: once per order, when it is placed
	function fika_dice_roll( $order ) {
		if ( ! $order instanceof WC_Order || 'shop_order' !== $order->get_type() ) {
			return;
		}
		$done = $order->get_meta( '_fika_dice' );
		if ( is_array( $done ) ) {
			// thrown already: the same order placed again (a second try at paying). No new throw; a win keeps its prize
			// line, which the checkout drops when it rebuilds the order's lines from the bag
			if ( ! empty( $done['win'] ) && ! fika_dice_fee( $order ) && fika_dice_candy( $order ) > 0 ) {
				$off = fika_dice_add_fee( $order, (int) $done['a'], (int) $done['b'] );
				$order->add_order_note( sprintf( 'Christmas dice: the order was placed again; its win (%1$s off the candy) is still on it.', fika_dice_money( $off, $order ) ) );
			}
			return;
		}
		if ( ! fika_dice_live() ) {
			return;
		}
		$candy = fika_dice_candy( $order );
		if ( $candy <= 0 ) {
			return; // nothing to make free (a bag of gift cards only, or candy paid in full by a gift card)
		}
		$a   = random_int( 1, 6 );
		$b   = random_int( 1, 6 );
		$win = FIKA_DICE_SUM === $a + $b;
		$off = $win ? round( min( (float) FIKA_DICE_CAP, $candy ), 2 ) : 0.0;
		// saved before anything else: an order is thrown once, whatever happens next
		$order->update_meta_data( '_fika_dice', array( 'a' => $a, 'b' => $b, 'win' => $win, 'off' => $off, 'at' => time() ) );
		$order->save();
		if ( ! $win ) {
			$order->add_order_note( sprintf( 'Christmas dice: %1$d + %2$d = %3$d, not a win.', $a, $b, $a + $b ) );
			return;
		}
		fika_dice_add_fee( $order, $a, $b );
		$order->add_order_note( sprintf( 'Christmas dice: %1$d + %2$d = %3$d, a win: %4$s off the candy. The order total is now %5$s.', $a, $b, $a + $b, fika_dice_money( $off, $order ), fika_dice_money( $order->get_total(), $order ) ) );
	}
}
// before payment and before the order emails (other snippets' hooks on these run later, at 10 and 20)
add_action( 'woocommerce_store_api_checkout_order_processed', 'fika_dice_roll', 5 );
add_action( 'woocommerce_checkout_order_processed', function ( $order_id, $data = null, $order = null ) {
	fika_dice_roll( $order instanceof WC_Order ? $order : wc_get_order( $order_id ) );
}, 5, 3 );

// the prize follows the candy when the order is changed later (WP admin: products added or taken out, "Recalculate")
add_action( 'woocommerce_order_before_calculate_totals', function ( $and_taxes, $order ) {
	if ( ! $order instanceof WC_Order ) {
		return;
	}
	$fee = fika_dice_fee( $order );
	if ( ! $fee ) {
		return;
	}
	$off = round( min( (float) FIKA_DICE_CAP, fika_dice_candy( $order ) ), 2 );
	if ( abs( (float) $fee->get_total() + $off ) >= 0.005 ) {
		$fee->set_amount( -$off );
		$fee->set_total( -$off );
	}
}, 20, 2 );

// ---------- the throw on the home page, straight after the order ----------
if ( ! function_exists( 'fika_dice_reveal' ) ) {
	// the order in the "Order confirmed" link (fika-order-confirmed.php): its key matches, placed in the last 24 hours
	function fika_dice_link_order() {
		if ( empty( $_GET['fika_order'] ) || empty( $_GET['key'] ) || ! is_string( $_GET['key'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return false;
		}
		$order = wc_get_order( absint( wp_unslash( $_GET['fika_order'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$key   = wc_clean( wp_unslash( $_GET['key'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $order instanceof WC_Order || '' === $key || ! hash_equals( (string) $order->get_order_key(), (string) $key ) ) {
			return false;
		}
		$made = $order->get_date_created();
		return $made && $made->getTimestamp() > time() - DAY_IN_SECONDS ? $order : false;
	}
	// a preview: only with the Christmas preview link; '' when not one
	function fika_dice_demo() {
		if ( empty( $_GET['fika_dice_demo'] ) || ! function_exists( 'fika_xm_preview_key' ) || ! fika_xm_preview_key() ) { // phpcs:ignore WordPress.Security.NonceVerification
			return '';
		}
		$m = sanitize_key( wp_unslash( $_GET['fika_dice_demo'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		return in_array( $m, array( 'win', 'lose' ), true ) ? $m : 'roll';
	}
	// what the popup needs, or null when there is nothing to throw on this page
	function fika_dice_reveal() {
		static $r = false;
		if ( false !== $r ) {
			return $r;
		}
		$r = null;
		if ( is_admin() || ! function_exists( 'is_front_page' ) || ! is_front_page() ) {
			return $r;
		}
		$base = array( 'sum' => FIKA_DICE_SUM, 'cap' => fika_dice_cap_text(), 'capn' => (float) FIKA_DICE_CAP );
		$demo = fika_dice_demo();
		if ( $demo ) {
			// a made-up order: 800 g of candy ($22.40) delivered inside Beirut ($5)
			$r = $base + array( 'demo' => $demo, 'id' => 0, 'number' => '1234', 'first' => 'Lea', 'weight' => '800 g', 'days' => '1–2 business days',
				'email' => 'lea@example.com', 'account' => '', 'cod' => true, 'candy' => 22.4, 'delivn' => 5.0, 'value' => 0, 'cur' => 'USD', 'a' => 0, 'b' => 0 );
			return $r;
		}
		$order = fika_dice_link_order();
		$d     = $order ? $order->get_meta( '_fika_dice' ) : null;
		if ( ! is_array( $d ) || empty( $d['a'] ) || empty( $d['b'] ) ) {
			return $r;
		}
		$fee = fika_dice_fee( $order );
		$win = FIKA_DICE_SUM === (int) $d['a'] + (int) $d['b'];
		if ( $win && ! $fee ) {
			return $r; // the prize was taken off the order since: the usual popup
		}
		$off   = $fee ? -(float) $fee->get_total() : 0.0;
		$total = (float) $order->get_total();
		$first = $order->get_shipping_first_name() ? $order->get_shipping_first_name() : $order->get_billing_first_name();
		$state = $order->get_shipping_state() ? $order->get_shipping_state() : $order->get_billing_state();
		$grams = 0;
		foreach ( $order->get_items() as $item ) {
			if ( function_exists( 'fika_gc_is_item' ) && fika_gc_is_item( $item ) ) {
				continue;
			}
			$pid    = $item->get_product_id();
			$grams += $item->get_meta( '_fika_taste' ) ? 50 : $item->get_quantity() * ( has_term( 'ready-mix', 'product_cat', $pid ) ? 500 : 100 );
		}
		$r = $base + array(
			'demo'    => '',
			'id'      => $order->get_id(),
			'number'  => $order->get_order_number(),
			'first'   => $first,
			'weight'  => $grams >= 1000 ? rtrim( rtrim( number_format( $grams / 1000, 1, '.', '' ), '0' ), '.' ) . ' kg' : $grams . ' g',
			'days'    => 'BA' === $state ? '1–2 business days' : '2–3 business days',
			'email'   => $order->get_billing_email(),
			'account' => is_user_logged_in() ? wc_get_account_endpoint_url( 'orders' ) : '',
			'cod'     => 'cod' === $order->get_payment_method(),
			'value'   => $total,
			'cur'     => $order->get_currency(),
			'a'       => (int) $d['a'],
			'b'       => (int) $d['b'],
			'off'     => round( $off, 2 ),
			'total'   => round( $total, 2 ),
			'before'  => round( $total + $off, 2 ),
			'left'    => round( max( 0, fika_dice_candy( $order ) - $off ), 2 ),
		);
		return $r;
	}
}
// the page with the throw is never cached (it holds the customer's order)
add_action( 'template_redirect', function () {
	if ( fika_dice_reveal() ) {
		do_action( 'litespeed_control_set_nocache', 'fika christmas dice' );
		nocache_headers();
	}
}, 5 );
// before the usual "Order confirmed" popup (priority 60), which it replaces for this order
add_action( 'wp_footer', function () {
	$r = fika_dice_reveal();
	if ( ! $r ) {
		return;
	}
	echo "<style id=\"fika-dice-css\">\n" . <<<'FIKA_DICE_CSS'
%DICE_CSS%
FIKA_DICE_CSS
	. "\n</style>\n<script id=\"fika-dice-js\">\nwindow.FIKA_DICE_ROLL = " . wp_json_encode( $r, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ";\n" . <<<'FIKA_DICE_JS'
%DICE_JS%
FIKA_DICE_JS
	. "\n</script>\n";
}, 59 );
// the notes before ordering (in the Christmas script) read the prize from here
add_action( 'wp_footer', function () {
	if ( function_exists( 'fika_xm_on' ) && fika_xm_on() ) {
		echo '<script>window.FIKA_DICE = ' . wp_json_encode( array( 'sum' => FIKA_DICE_SUM, 'cap' => fika_dice_cap_text() ) ) . ";</script>\n";
	}
}, 97 );

// ---------- the order emails: one line about the roll, above the order table (a win, or "next order rolls again") ----------
add_action( 'woocommerce_email_before_order_table', function ( $order, $sent_to_admin = false, $plain_text = false, $email = null ) {
	if ( $sent_to_admin || ! $order instanceof WC_Order || ! is_object( $email ) || empty( $email->id )
		|| ! in_array( $email->id, array( 'customer_processing_order', 'customer_on_hold_order', 'customer_invoice' ), true ) ) {
		return;
	}
	$d   = $order->get_meta( '_fika_dice' );
	$fee = fika_dice_fee( $order );
	if ( ! is_array( $d ) || ( ! $fee && ! empty( $d['win'] ) ) ) {
		return;
	}
	$head = sprintf( 'You rolled %1$d + %2$d = %3$d on the Christmas dice.', $d['a'], $d['b'], (int) $d['a'] + (int) $d['b'] );
	if ( $fee ) {
		$off  = -(float) $fee->get_total();
		$full = fika_dice_candy( $order ) - $off <= 0.004;
		$text = $full
			? sprintf( 'Your candy is on us: %s off. You pay only the delivery.', fika_dice_money( $off, $order ) )
			: sprintf( '%s off your candy, the top prize of the Christmas dice.', fika_dice_money( $off, $order ) );
	} else {
		// owner, 18 Dec 2026: a roll that was not a 6 is told too, with the reason to come back
		$text = sprintf( 'Not a 6 this time. Your next order rolls again, and a 6 makes your candy free, up to %s.', fika_dice_cap_text() );
	}
	if ( $plain_text ) {
		echo esc_html( $head . ' ' . $text ) . "\n\n";
		return;
	}
	echo '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:0 0 22px;border-collapse:separate;"><tr>'
		. '<td style="padding:16px 18px;border-radius:16px;background:#fdeaf2;border:1px solid #f3d3e1;font-family:Outfit,\'Helvetica Neue\',Helvetica,Arial,sans-serif;text-align:left;">'
		. '<div style="font-family:\'Fanwood Text\',Georgia,\'Times New Roman\',serif;font-variant:small-caps;font-size:21px;line-height:1.25;color:#004aad;margin:0 0 4px;">' . esc_html( $head ) . '</div>'
		. '<div style="font-size:15px;line-height:1.5;color:#1b2a4a;">' . esc_html( $text ) . '</div>'
		. '</td></tr></table>';
}, 5, 4 );

// ---------- the shop admin's look at a winner's order email (made, never sent or saved) ----------
add_action( 'rest_api_init', function () {
	register_rest_route( 'fika/v1', '/dice-email', array(
		'methods'             => 'GET',
		'permission_callback' => function () {
			return current_user_can( 'manage_woocommerce' );
		},
		'callback'            => function ( $req ) {
			try {
				$GLOBALS['fika_xm_mail_force'] = (bool) $req->get_param( 'xmas' );
				$o = new WC_Order();
				$o->set_billing_first_name( 'Lea' );
				$o->set_billing_last_name( 'Test' );
				$o->set_billing_email( 'lea@example.com' );
				$o->set_billing_phone( '70000000' );
				$o->set_billing_country( 'LB' );
				$o->set_billing_state( 'BA' );
				$o->set_billing_city( 'Beirut' );
				$o->set_billing_address_1( 'Mar Mikhael, Armenia Street' );
				$o->set_shipping_first_name( 'Lea' );
				$o->set_shipping_last_name( 'Test' );
				$o->set_shipping_country( 'LB' );
				$o->set_shipping_state( 'BA' );
				$o->set_shipping_city( 'Beirut' );
				$o->set_shipping_address_1( 'Mar Mikhael, Armenia Street' );
				$o->set_payment_method( 'cod' );
				$o->set_payment_method_title( 'Cash on delivery' );
				// three loose candies in stock, 800 g together ($2.80 per 100 g): no Ready Mix bag, no gift card
				$ids = array();
				foreach ( wc_get_products( array( 'status' => 'publish', 'limit' => 40, 'return' => 'ids', 'stock_status' => 'instock', 'orderby' => 'date', 'order' => 'DESC' ) ) as $pid ) {
					$p = wc_get_product( $pid );
					if ( ! $p || $p->is_virtual() || 'fika-gift-card' === $p->get_sku() || has_term( 'ready-mix', 'product_cat', $pid ) ) {
						continue;
					}
					$ids[] = $pid;
					if ( 3 === count( $ids ) ) {
						break;
					}
				}
				$candy = 0.0;
				foreach ( array_values( $ids ) as $i => $pid ) {
					$qty = array( 3, 3, 2 )[ $i ] ?? 1;
					$it  = new WC_Order_Item_Product();
					$it->set_product( wc_get_product( $pid ) );
					$it->set_quantity( $qty );
					$it->set_subtotal( 2.8 * $qty );
					$it->set_total( 2.8 * $qty );
					$it->add_meta_data( 'Weight', ( 100 * $qty ) . ' g' );
					$o->add_item( $it );
					$candy += 2.8 * $qty;
				}
				$ship = new WC_Order_Item_Shipping();
				$ship->set_method_title( 'Inside Beirut' );
				$ship->set_method_id( 'flat_rate' );
				$ship->set_total( 5 );
				$o->add_item( $ship );
				$lost = 'lose' === $req->get_param( 'result' );
				$a    = $lost ? 3 : 2;
				$b    = $lost ? 5 : 4;
				$off  = $lost ? 0 : round( min( (float) FIKA_DICE_CAP, $candy ), 2 );
				if ( ! $lost ) {
					$fee = new WC_Order_Item_Fee();
					$fee->set_name( sprintf( 'Christmas dice (%1$d + %2$d = %3$d)', $a, $b, $a + $b ) );
					$fee->set_amount( -$off );
					$fee->set_total( -$off );
					$fee->add_meta_data( '_fika_dice_fee', 1, true );
					$o->add_item( $fee );
				}
				$o->update_meta_data( '_fika_dice', array( 'a' => $a, 'b' => $b, 'win' => ! $lost, 'off' => $off, 'at' => time() ) );
				$o->update_meta_data( '_fika_order_number', '1234' ); // the shop's order number (fika-imported-orders.php); never saved
				$o->set_shipping_total( 5 );
				$o->set_discount_total( 0 );
				$o->set_total( round( $candy + 5 - $off, 2 ) );
				$o->set_status( 'processing' );
				$o->set_date_created( time() );
				$mails = WC()->mailer()->get_emails();
				$m     = $mails['WC_Email_Customer_Processing_Order'];
				$m->object    = $o;
				$m->recipient = 'lea@example.com';
				$m->placeholders['{order_date}']   = wc_format_datetime( new WC_DateTime() );
				$m->placeholders['{order_number}'] = '1234';
				$html = apply_filters( 'woocommerce_mail_content', $m->style_inline( $m->get_content_html() ) );
				$subj = $m->get_subject();
				if ( fika_xm_mail_on() ) {
					$subj = fika_xm_mail_subject( $subj );
				}
				return new WP_REST_Response( array( 'subject' => $subj, 'html' => $html ) );
			} catch ( Throwable $e ) {
				return new WP_REST_Response( array( 'error' => $e->getMessage() . ' @' . basename( $e->getFile() ) . ':' . $e->getLine() ), 500 );
			}
		},
	) );
} );
