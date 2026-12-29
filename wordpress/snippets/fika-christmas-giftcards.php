<?php
// ===================================================================================================================
// Fika gift cards in the Christmas look (part of the Christmas snippet, built in by build-christmas.py)
// The gift cards themselves (selling, Whish, the codes, checkout) are their own snippet since 29 Dec 2026:
// wordpress/snippets/fika-gift-cards.php. While the Christmas look shows, that snippet takes from here:
// - fika_xm_gc_page_html(): what /gift-cards/ shows (the form in it is made by fika-christmas.js);
// - fika_xm_gc_email_html(): the card in its email;
// and only a card bought in the Christmas look gives its buyer a free delivery (below).
// ===================================================================================================================

if ( ! defined( 'FIKA_GC_FREE_SHIP_FROM' ) ) {
	define( 'FIKA_GC_FREE_SHIP_FROM', 50 );
	define( 'FIKA_GC_SHIP_UNTIL', '2027-01-31' );
}
if ( ! function_exists( 'fika_xm_gc_email_html' ) ) {
	// the card's look by amount: blush (under $50), rose ($50 to $99), velvet ($100 and more)
	function fika_xm_gc_tier( $amt ) {
		return $amt >= 100 ? 'velvet' : ( $amt >= FIKA_GC_FREE_SHIP_FROM ? 'rose' : 'blush' );
	}
	function fika_xm_gc_email_html( $g, $code, $amt, $exp, $to_them ) {
		$e      = 'esc_html';
		$hi     = $to_them ? 'Hi ' . $g['to'] . ',' : 'Hi ' . $g['from'] . ',';
		$lead   = $to_them ? $g['from'] . ' sent you a gift card for Swedish pick-and-mix, delivered anywhere in Lebanon.' : 'Here is your gift card for ' . $g['to'] . '. Forward this email, or send them the code on WhatsApp.';
		$amount = '$' . ( floor( $amt ) == $amt ? number_format( $amt, 0 ) : number_format( $amt, 2 ) ); // phpcs:ignore Universal.Operators.StrictComparisons
		// the card's look by amount (no colours the Christmas email recolouring swaps)
		$tier = fika_xm_gc_tier( $amt );
		$pal  = array(
			'blush'  => array( 'bg' => '#fbe1eb', 'grad' => '#fdebf3 0%,#f8d6e3 55%,#f3c4d6 100%', 'line' => '#dcb57a', 'word' => 'gc-word', 'big' => '#b3202c', 'ink' => '#7a2e3a', 'soft' => '#a5737c', 'msg' => '#8a3a48', 'chip' => '#ffffff', 'chipink' => '#b3202c', 'chipline' => '#e7c3cf' ),
			'rose'   => array( 'bg' => '#efb3c7', 'grad' => '#f7c9d8 0%,#efb0c5 55%,#e597b2 100%', 'line' => '#c99646', 'word' => 'gc-word', 'big' => '#9c1626', 'ink' => '#6e1f2d', 'soft' => '#8f4a5a', 'msg' => '#7a2333', 'chip' => '#fff7f9', 'chipink' => '#9c1626', 'chipline' => '#d99bb0' ),
			'velvet' => array( 'bg' => '#651626', 'grad' => '#8a1f33 0%,#6a1627 55%,#4c0e1b 100%', 'line' => '#c99646', 'word' => 'gc-word-gold', 'big' => '#e9c27a', 'ink' => '#f7e6d0', 'soft' => '#d8b48a', 'msg' => '#f3d9c0', 'chip' => '#4c0e1b', 'chipink' => '#e9c27a', 'chipline' => '#a5793a' ),
		);
		$p      = $pal[ $tier ];
		$word   = function_exists( 'fika_xm_mail_img' ) ? fika_xm_mail_img( $p['word'] ) : '';
		$word   = $word ? '<img src="' . esc_url( $word ) . '" width="104" height="51" alt="Fika" style="display:block;border:0;width:104px;height:51px">' : '<span style="font:bold 30px Georgia,serif;color:' . $p['big'] . '">Fika</span>';
		$card   = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:separate;margin:6px 0 16px"><tr><td bgcolor="' . $p['bg'] . '" style="background:' . $p['bg'] . ';background-image:linear-gradient(140deg,' . $p['grad'] . ');border:1px solid ' . $p['line'] . ';border-radius:18px;padding:20px 22px 20px;color:' . $p['ink'] . ';font-family:Arial,sans-serif">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td valign="middle">' . $word . '</td><td align="right" valign="middle" style="font-size:12px;letter-spacing:2px;text-transform:uppercase;color:' . $p['soft'] . '">God Jul</td></tr></table>'
			. '<div style="font:bold 46px/1.1 Arial,sans-serif;margin:16px 0 4px;color:' . $p['big'] . '">' . $e( $amount ) . '</div>'
			. '<div style="font-size:15px;color:' . $p['ink'] . '">For <b>' . $e( $g['to'] ) . '</b> · from <b>' . $e( $g['from'] ) . '</b></div>'
			. ( '' !== $g['msg'] ? '<div style="font:italic 17px/1.35 Georgia,serif;color:' . $p['msg'] . ';margin-top:6px">' . $e( $g['msg'] ) . '</div>' : '' )
			. '<div style="display:inline-block;margin-top:14px;background:' . $p['chip'] . ';border:1px solid ' . $p['chipline'] . ';border-radius:8px;padding:8px 12px;font:bold 17px Arial,sans-serif;letter-spacing:2px;color:' . $p['chipink'] . '">' . $e( $code ) . '</div>'
			. '</td></tr></table>';
		return '<p>' . $e( $hi ) . '</p><p>' . $e( $lead ) . '</p>' . $card
			. '<p><b>How to use it:</b> fill your bag on <a href="' . esc_url( home_url( '/mix-your-own/' ) ) . '">swedishfikalb.com</a> and type the code in "Gift card or code" at checkout. It pays for the candy and the delivery. Spend it in one order or several: whatever you do not spend stays on the code.</p>'
			. '<p>Valid until ' . $e( $exp->format( 'j F Y' ) ) . '.</p>'
			. '<p style="text-align:center;margin:20px 0"><a href="' . esc_url( home_url( '/mix-your-own/' ) ) . '" style="display:inline-block;background:#b3202c;color:#ffffff;text-decoration:none;font-weight:bold;border-radius:10px;padding:13px 26px">Start shopping</a></p>';
	}
	function fika_xm_gc_page_html() {
		return '<main class="xm-gcp" id="gift-cards">'
		. '<div class="xm-gcp-in">'
		. '<header class="xm-gcp-top"><p class="xm-gcp-kick">Gift cards</p><h1>A Fika gift card</h1>'
		. '<p>They choose their own Swedish pick-and-mix, delivered anywhere in Lebanon. Any amount from $5 to $250, sent by email and valid for 3 months.</p></header>'
		. '<div id="xmGcPage" class="xm-gcp-form"><noscript><p>Please switch on JavaScript to buy a gift card.</p></noscript></div>'
		. '<ol class="xm-gcp-how"><li><b>Choose</b> the amount and write a short message.</li><li><b>Pay with Whish</b> to 79 411 565. Your order waits until we see the payment.</li><li><b>We send the card</b> by email, to them or to you, as soon as the payment is confirmed.</li><li><b>They spend it</b> on candy and delivery, in one order or several, for 3 months.</li></ol>' . '<p class="xm-gcp-perk"><b>A thank-you for you:</b> buy a card of $50 or more and your own next delivery is free, on one order until 31 January.</p>'
		. '</div></main>';
	}
}
// what the app shows about it
add_filter( 'fika_gc_app_gift', function ( $gift, $xmas ) {
	if ( $xmas ) {
		$until = new DateTime( FIKA_GC_SHIP_UNTIL . ' 23:59:59', wp_timezone() );
		$gift += array( 'free_from' => FIKA_GC_FREE_SHIP_FROM, 'free_until' => $until->format( 'j F' ), 'free_open' => time() <= $until->getTimestamp() ? 1 : 0 );
	}
	return $gift;
}, 10, 2 );
// the free delivery code needs something to deliver, and takes the whole delivery ($5 or $6, whatever the area costs)
add_filter( 'woocommerce_coupon_is_valid', function ( $valid, $coupon ) {
	if ( $coupon instanceof WC_Coupon && $coupon->get_meta( '_fika_ship' ) && function_exists( 'WC' ) && WC()->cart && ! WC()->cart->needs_shipping() ) {
		throw new Exception( 'This code gives free delivery: add some candy to your bag first.' );
	}
	return $valid;
}, 20, 2 );
add_action( 'woocommerce_cart_calculate_fees', function ( $cart ) {
	$ship = (float) $cart->get_shipping_total() + (float) $cart->get_shipping_tax();
	foreach ( $ship > 0 ? $cart->get_applied_coupons() : array() as $code ) {
		$c = new WC_Coupon( $code );
		if ( (int) $c->get_id() && $c->get_meta( '_fika_ship' ) ) {
			$cart->fees_api()->add_fee( array( 'id' => 'fika-ship-' . sanitize_title( $code ), 'name' => 'Free delivery (code ' . strtoupper( $code ) . ')', 'amount' => -round( $ship, 2 ), 'taxable' => false ) );
			return;
		}
	}
}, 98 ); // before a gift card pays for the rest (99)

// ---------- the buyer's free delivery: a card of $50 or more gives its buyer one free delivery until 31 January ----------
// A code (FIKA-XXXX-XXXX) for one order, only with the buyer's email; it takes off the whole delivery of that order
// (inside or outside Beirut). Made once when the payment is confirmed (before WooCommerce's "order confirmed" email,
// which shows it), and written in the order notes. A cancelled order gives the use back (WooCommerce's own count).
if ( ! function_exists( 'fika_gc_ship_make' ) ) {
	function fika_gc_ship_make( $order ) {
		if ( ! $order instanceof WC_Order || $order->get_meta( '_fika_gc_ship_code' ) || ! is_email( $order->get_billing_email() ) ) {
			return;
		}
		$big = false;
		foreach ( $order->get_items() as $item ) {
			$g = $item->get_meta( '_fika_gc' );
			if ( is_array( $g ) && ! empty( $g['xm'] ) && (float) $g['amount'] >= FIKA_GC_FREE_SHIP_FROM ) { // bought in the Christmas look
				$big = true;
			}
		}
		$until = new DateTime( FIKA_GC_SHIP_UNTIL . ' 23:59:59', wp_timezone() );
		if ( ! $big || $until->getTimestamp() < time() ) {
			return;
		}
		$code = fika_gc_code();
		// marked first: one code per order, whatever happens next
		$order->update_meta_data( '_fika_gc_ship_code', $code );
		$order->save_meta_data();
		$c = new WC_Coupon();
		$c->set_code( $code );
		$c->set_discount_type( 'fixed_cart' );
		$c->set_amount( 0 );
		$c->set_individual_use( false );
		$c->set_usage_limit( 1 );
		$c->set_email_restrictions( array( $order->get_billing_email() ) );
		$c->set_date_expires( $until->getTimestamp() );
		$c->set_description( 'Free delivery for the buyer of gift card order #' . $order->get_order_number() . ': one order, until ' . $until->format( 'j F Y' ) . '.' );
		$c->update_meta_data( '_fika_ship', 1 );
		$c->update_meta_data( '_fika_ship_order', $order->get_id() );
		$c->save();
		$order->add_order_note( 'Free delivery code for the buyer: ' . $code . ' (one order, only with ' . $order->get_billing_email() . ', until ' . $until->format( 'j F Y' ) . '). It is shown in the "order confirmed" email.' );
	}
}
foreach ( array( 'processing', 'completed' ) as $fika_st ) {
	add_action( 'woocommerce_order_status_' . $fika_st, function ( $order_id, $order = null ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
		if ( $order && function_exists( 'fika_gc_order_has' ) && fika_gc_order_has( $order ) ) {
			fika_gc_ship_make( $order );
		}
	}, 5, 2 );
}
unset( $fika_st );
if ( ! function_exists( 'fika_gc_ship_box' ) ) {
	function fika_gc_ship_box( $code, $plain = false ) {
		$until = ( new DateTime( FIKA_GC_SHIP_UNTIL, wp_timezone() ) )->format( 'j F' );
		if ( $plain ) {
			return "A thank-you for you: free delivery on your next order with the code " . $code . " (one order, until " . $until . ").\n";
		}
		return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 18px"><tr><td bgcolor="#fbe1eb" style="background:#fbe1eb;border:1px solid #dcb57a;border-radius:14px;padding:16px 18px;font-family:Arial,sans-serif;color:#7a2e3a">'
			. '<div style="font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#a5737c">A thank-you for you</div>'
			. '<div style="font-size:16px;line-height:1.45;margin:6px 0 10px">Free delivery on your next order, inside or outside Beirut. Type this code in "Gift card or code" at checkout:</div>'
			. '<div style="display:inline-block;background:#ffffff;border:1px solid #e7c3cf;border-radius:8px;padding:8px 12px;font:bold 17px Arial,sans-serif;letter-spacing:2px;color:#b3202c">' . esc_html( $code ) . '</div>'
			. '<div style="font-size:13px;color:#a5737c;margin-top:8px">One order, with this email address, until ' . esc_html( $until ) . '.</div>'
			. '</td></tr></table>';
	}
}
add_action( 'woocommerce_email_before_order_table', function ( $order, $sent_to_admin, $plain = false, $email = null ) {
	if ( $sent_to_admin || ! $order instanceof WC_Order || ! $email || ! in_array( $email->id, array( 'customer_processing_order', 'customer_completed_order' ), true ) ) {
		return;
	}
	$code = $order->get_meta( '_fika_gc_ship_code' );
	if ( ! $code || ( $order->get_meta( '_fika_gc_ship_shown' ) && empty( $GLOBALS['fika_gc_preview'] ) ) ) {
		return; // shown once: in the first "order confirmed" or "order complete" email after the payment
	}
	if ( empty( $GLOBALS['fika_gc_preview'] ) ) {
		$order->update_meta_data( '_fika_gc_ship_shown', time() );
		$order->save_meta_data();
	}
	echo fika_gc_ship_box( $code, $plain ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
}, 6, 4 );
