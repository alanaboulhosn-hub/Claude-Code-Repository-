<?php
// ===================================================================================================================
// Fika gift cards (part of the Christmas snippet, built in by build-christmas.py)
// - Bought only through the gift card window, which shows only with the Christmas look (switched on, or the private
//   preview link). The product "Fika gift card" (SKU fika-gift-card) is hidden; added any other way it is removed.
// - Any amount from $5 to $250. Paid in advance by Whish (payment method "fika_whish", offered only when the bag holds
//   a gift card; cash on delivery is then not offered). The order waits On hold; unpaid after 24 hours it is cancelled.
// - When the owner moves the order to Processing (or Completed), each card is made once: the line is marked as issued
//   BEFORE the coupon is made and the email is sent, so a card is never made or emailed twice (a failed send is noted on
//   the order and not retried). A bag holding only gift cards is never sent to RT and is completed straight away.
// - A card is a WooCommerce coupon (FIKA-XXXX-XXXX, fixed cart, valid 3 months). It pays candy first, then delivery
//   (as a negative fee); what is not spent stays on the code. A cancelled order gives the spent amount back.
// ===================================================================================================================

if ( ! defined( 'FIKA_GC_SKU' ) ) {
	define( 'FIKA_GC_SKU', 'fika-gift-card' );
	define( 'FIKA_GC_MIN', 5 );
	define( 'FIKA_GC_MAX', 250 );
	define( 'FIKA_GC_MONTHS', 3 );
	define( 'FIKA_GC_WHISH', '79 411 565' );
	define( 'FIKA_GC_HOLD_HOURS', 24 );
}

if ( ! function_exists( 'fika_gc_product_id' ) ) {
	function fika_gc_product_id() {
		static $id = null;
		if ( null === $id ) {
			$id = function_exists( 'wc_get_product_id_by_sku' ) ? (int) wc_get_product_id_by_sku( FIKA_GC_SKU ) : 0;
		}
		return $id;
	}
	function fika_gc_is_item( $item ) {
		$pid = is_array( $item ) ? (int) ( $item['product_id'] ?? 0 ) : ( is_object( $item ) && method_exists( $item, 'get_product_id' ) ? (int) $item->get_product_id() : 0 );
		return $pid && $pid === fika_gc_product_id();
	}
	function fika_gc_cart_has() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return false;
		}
		foreach ( WC()->cart->get_cart() as $ci ) {
			if ( fika_gc_is_item( $ci ) ) {
				return true;
			}
		}
		return false;
	}
	function fika_gc_order_has( $order ) {
		foreach ( $order->get_items() as $it ) {
			if ( fika_gc_is_item( $it ) ) {
				return true;
			}
		}
		return false;
	}
	function fika_gc_order_only( $order ) {
		$n = 0;
		foreach ( $order->get_items() as $it ) {
			if ( ! fika_gc_is_item( $it ) ) {
				return false;
			}
			$n++;
		}
		return $n > 0;
	}
	function fika_gc_money( $n ) {
		return '$' . number_format( (float) $n, 2 );
	}
	function fika_gc_code() {
		$abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
		do {
			$c = 'FIKA-';
			for ( $i = 0; $i < 8; $i++ ) {
				$c .= $abc[ random_int( 0, strlen( $abc ) - 1 ) ] . ( 3 === $i ? '-' : '' );
			}
		} while ( wc_get_coupon_id_by_code( $c ) );
		return $c;
	}
	function fika_gc_is_card( $coupon ) {
		return $coupon instanceof WC_Coupon && (int) $coupon->get_id() && $coupon->get_meta( '_fika_gc' );
	}
	function fika_gc_clean( $s, $max ) {
		$s = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $s ) ) );
		return function_exists( 'mb_substr' ) ? mb_substr( $s, 0, $max ) : substr( $s, 0, $max );
	}
}

// ---------- the gift card window adds the card to the bag (only while the Christmas look shows for this visitor) ----
add_action( 'wc_ajax_fika_gc_add', function () {
	// phpcs:disable WordPress.Security.NonceVerification
	$ok_look = get_option( 'fika_xm_on' ) || ( isset( $_POST['fika_xm_preview'] ) && is_string( $_POST['fika_xm_preview'] ) && hash_equals( FIKA_XM_PREVIEW_KEY, wp_unslash( $_POST['fika_xm_preview'] ) ) );
	if ( ! $ok_look || ! fika_gc_product_id() ) {
		wp_send_json_error( array( 'msg' => 'Gift cards are not available right now.' ), 403 );
	}
	$amt  = round( (float) str_replace( ',', '.', (string) wp_unslash( $_POST['amount'] ?? '' ) ), 2 );
	$to   = fika_gc_clean( wp_unslash( $_POST['to'] ?? '' ), 30 );
	$from = fika_gc_clean( wp_unslash( $_POST['from'] ?? '' ), 30 );
	$msg  = fika_gc_clean( wp_unslash( $_POST['msg'] ?? '' ), 140 );
	$send = 'me' === ( $_POST['send'] ?? '' ) ? 'me' : 'mail';
	$mail = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	// phpcs:enable
	if ( $amt < FIKA_GC_MIN || $amt > FIKA_GC_MAX ) {
		wp_send_json_error( array( 'msg' => 'Please choose an amount from $' . FIKA_GC_MIN . ' to $' . FIKA_GC_MAX . '.' ) );
	}
	if ( '' === $to || '' === $from ) {
		wp_send_json_error( array( 'msg' => 'Please write who it is for and who it is from.' ) );
	}
	if ( 'mail' === $send && ! is_email( $mail ) ) {
		wp_send_json_error( array( 'msg' => 'Please check their email address.' ) );
	}
	$GLOBALS['fika_gc_adding'] = true;
	$key = WC()->cart->add_to_cart( fika_gc_product_id(), 1, 0, array(), array(
		'fika_gc' => array( 'amount' => $amt, 'to' => $to, 'from' => $from, 'msg' => $msg, 'send' => $send, 'email' => 'mail' === $send ? $mail : '', 'k' => wp_generate_password( 8, false ) ),
	) );
	unset( $GLOBALS['fika_gc_adding'] );
	if ( ! $key ) {
		wp_send_json_error( array( 'msg' => 'The gift card could not be added. Please try again.' ) );
	}
	wp_send_json_success( array( 'checkout' => wc_get_checkout_url() ) );
} );

// the card can only be added by the window above; anything else (a link, the Store API) is refused or removed
add_filter( 'woocommerce_add_to_cart_validation', function ( $ok, $product_id ) {
	if ( (int) $product_id === fika_gc_product_id() && empty( $GLOBALS['fika_gc_adding'] ) ) {
		return false;
	}
	return $ok;
}, 99, 2 );
add_action( 'woocommerce_store_api_validate_add_to_cart', function ( $product ) {
	if ( $product && (int) $product->get_id() === fika_gc_product_id() && empty( $GLOBALS['fika_gc_adding'] ) && class_exists( 'Automattic\WooCommerce\StoreApi\Exceptions\RouteException' ) ) {
		throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'fika_gc_window_only', 'Gift cards are bought from the gift card window.', 400 );
	}
} );
// the gift card product is PRIVATE (nobody sees it in the shop, its lists or search); it can only be bought while the
// Christmas look is on, or by whoever holds the preview link (key in the address or form, or the preview cookie)
add_filter( 'woocommerce_is_purchasable', function ( $ok, $product ) {
	if ( ! $product || (int) $product->get_id() !== fika_gc_product_id() ) {
		return $ok;
	}
	// phpcs:disable WordPress.Security.NonceVerification
	$key = static function ( $v ) {
		return is_string( $v ) && hash_equals( FIKA_XM_PREVIEW_KEY, $v );
	};
	return get_option( 'fika_xm_on' ) || $key( $_GET['fika_xm_preview'] ?? '' ) || $key( $_POST['fika_xm_preview'] ?? '' ) || $key( $_COOKIE['fika_xm_preview'] ?? '' ) || $key( $_SERVER['HTTP_X_FIKA_PREVIEW'] ?? '' );
	// phpcs:enable
}, 20, 2 );
add_action( 'woocommerce_before_calculate_totals', function ( $cart ) {
	foreach ( $cart->get_cart() as $k => $ci ) {
		if ( ! fika_gc_is_item( $ci ) ) {
			continue;
		}
		$a = isset( $ci['fika_gc']['amount'] ) ? (float) $ci['fika_gc']['amount'] : 0;
		if ( $a < FIKA_GC_MIN || $a > FIKA_GC_MAX ) {
			$cart->remove_cart_item( $k );
			continue;
		}
		if ( (int) $ci['quantity'] !== 1 ) {
			$cart->set_quantity( $k, 1, false );
		}
		$ci['data']->set_price( $a );
	}
}, 20 );
add_filter( 'woocommerce_cart_item_name', function ( $name, $ci ) {
	return fika_gc_is_item( $ci ) && ! empty( $ci['fika_gc'] ) ? 'Fika gift card ' . fika_gc_money( $ci['fika_gc']['amount'] ) : $name;
}, 20, 2 );
add_filter( 'woocommerce_get_item_data', function ( $data, $ci ) {
	if ( ! fika_gc_is_item( $ci ) || empty( $ci['fika_gc'] ) ) {
		return $data;
	}
	$g      = $ci['fika_gc'];
	$data[] = array( 'key' => 'For', 'value' => $g['to'] );
	$data[] = array( 'key' => 'From', 'value' => $g['from'] );
	if ( '' !== $g['msg'] ) {
		$data[] = array( 'key' => 'Message', 'value' => $g['msg'] );
	}
	$data[] = array( 'key' => 'Sent to', 'value' => 'mail' === $g['send'] ? $g['email'] : 'You, to pass on' );
	return $data;
}, 20, 2 );
add_filter( 'woocommerce_store_api_product_quantity_editable', function ( $editable, $product ) {
	return $product && (int) $product->get_id() === fika_gc_product_id() ? false : $editable;
}, 10, 2 );
add_action( 'woocommerce_checkout_create_order_line_item', function ( $item, $key, $values ) {
	if ( empty( $values['fika_gc'] ) || ! fika_gc_is_item( $values ) ) {
		return;
	}
	$g = $values['fika_gc'];
	$item->set_name( 'Fika gift card ' . fika_gc_money( $g['amount'] ) );
	$item->add_meta_data( 'For', $g['to'], true );
	$item->add_meta_data( 'From', $g['from'], true );
	if ( '' !== $g['msg'] ) {
		$item->add_meta_data( 'Message', $g['msg'], true );
	}
	$item->add_meta_data( 'Sent to', 'mail' === $g['send'] ? $g['email'] : 'The buyer, to pass on', true );
	$item->add_meta_data( '_fika_gc', $g, true );
}, 20, 3 );

// ---------- the iPhone app (fika-app-api.php): the season and the gift card, as on the website ----------
// GET /fika/v1/app/season tells the app whether the Christmas look is on (or, with the preview key in the
// X-Fika-Preview header, shows it to whoever holds that key), with the gift card's rules. While this snippet is off the
// route does not exist, so the app shows no Christmas and no gift cards.
if ( ! function_exists( 'fika_gc_app_look' ) ) {
	function fika_gc_app_look() {
		$k = isset( $_SERVER['HTTP_X_FIKA_PREVIEW'] ) ? (string) wp_unslash( $_SERVER['HTTP_X_FIKA_PREVIEW'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$preview = '' !== $k && hash_equals( FIKA_XM_PREVIEW_KEY, $k );
		return array( (bool) get_option( 'fika_xm_on' ) || $preview, $preview && ! get_option( 'fika_xm_on' ) );
	}
}
add_action( 'rest_api_init', function () {
	register_rest_route( 'fika/v1', '/app/season', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			list( $on, $preview ) = fika_gc_app_look();
			$out = array( 'christmas' => $on ? 1 : 0, 'preview' => $preview ? 1 : 0 );
			if ( $on && fika_gc_product_id() ) {
				$until        = new DateTime( FIKA_GC_SHIP_UNTIL, wp_timezone() );
				$out['gift'] = array(
					'min'        => FIKA_GC_MIN,
					'max'        => FIKA_GC_MAX,
					'picks'      => array( 10, 25, 50, 100 ),
					'months'     => FIKA_GC_MONTHS,
					'whish'      => FIKA_GC_WHISH,
					'hold_hours' => FIKA_GC_HOLD_HOURS,
					'free_from'  => FIKA_GC_FREE_SHIP_FROM,
					'free_until' => $until->format( 'j F' ),
					'free_open'  => time() <= (int) ( new DateTime( FIKA_GC_SHIP_UNTIL . ' 23:59:59', wp_timezone() ) )->format( 'U' ) ? 1 : 0,
				);
			}
			$r = new WP_REST_Response( $out );
			$r->header( 'Cache-Control', 'no-store' );
			return $r;
		},
	) );
} );
// The app puts a gift card in its Store API cart with POST cart/extensions {namespace: "fika-giftcard", data: {...}}:
// the same checks and the same cart line as the gift card window above.
add_action( 'init', function () {
	if ( ! function_exists( 'woocommerce_store_api_register_update_callback' ) ) {
		return;
	}
	woocommerce_store_api_register_update_callback( array(
		'namespace' => 'fika-giftcard',
		'callback'  => function ( $data ) {
			$fail = function ( $msg ) {
				throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'fika_gc', $msg, 400 );
			};
			list( $on ) = fika_gc_app_look();
			if ( ! $on || ! fika_gc_product_id() ) {
				$fail( 'Gift cards are not available right now.' );
			}
			$data = is_array( $data ) ? $data : array();
			$amt  = round( (float) str_replace( ',', '.', (string) ( $data['amount'] ?? '' ) ), 2 );
			$to   = fika_gc_clean( $data['to'] ?? '', 30 );
			$from = fika_gc_clean( $data['from'] ?? '', 30 );
			$msg  = fika_gc_clean( $data['msg'] ?? '', 140 );
			$send = 'me' === ( $data['send'] ?? '' ) ? 'me' : 'mail';
			$mail = sanitize_email( (string) ( $data['email'] ?? '' ) );
			if ( $amt < FIKA_GC_MIN || $amt > FIKA_GC_MAX ) {
				$fail( 'Please choose an amount from $' . FIKA_GC_MIN . ' to $' . FIKA_GC_MAX . '.' );
			}
			if ( '' === $to || '' === $from ) {
				$fail( 'Please write who it is for and who it is from.' );
			}
			if ( 'mail' === $send && ! is_email( $mail ) ) {
				$fail( 'Please check their email address.' );
			}
			$GLOBALS['fika_gc_adding'] = true;
			$key = WC()->cart->add_to_cart( fika_gc_product_id(), 1, 0, array(), array(
				'fika_gc' => array( 'amount' => $amt, 'to' => $to, 'from' => $from, 'msg' => $msg, 'send' => $send, 'email' => 'mail' === $send ? $mail : '', 'k' => wp_generate_password( 8, false ), 'app' => 1 ),
			) );
			unset( $GLOBALS['fika_gc_adding'] );
			if ( ! $key ) {
				$fail( 'The gift card could not be added. Please try again.' );
			}
		},
	) );
}, 20 );

// ---------- Whish Money: offered only when the bag holds a gift card ----------
if ( ! function_exists( 'fika_gc_define_gateway' ) ) {
	// the payment method's classes are declared only once WooCommerce's own base classes exist
	function fika_gc_define_gateway() {
		if ( ! class_exists( 'WC_Payment_Gateway' ) || class_exists( 'Fika_GC_Whish' ) ) {
			return;
		}
		class Fika_GC_Whish extends WC_Payment_Gateway {
			public function __construct() {
				$this->id                 = 'fika_whish';
				$this->method_title       = 'Whish Money (gift cards)';
				$this->method_description = 'Paid in advance by Whish to ' . FIKA_GC_WHISH . '. Offered only when the bag holds a Fika gift card (Christmas snippet). Orders wait On hold until you confirm the payment by moving them to Processing.';
				$this->title              = 'Whish Money';
				$this->description        = 'Pay now from your Whish app. We show you the number and the amount after you place the order.';
				$this->has_fields         = false;
				$this->supports           = array( 'products' );
				$this->enabled            = 'yes';
			}
			public function is_available() {
				return fika_gc_cart_has();
			}
			public function process_payment( $order_id ) {
				$order = wc_get_order( $order_id );
				$order->update_status( 'on-hold', 'Waiting for the Whish payment (' . FIKA_GC_WHISH . ').' );
				wc_maybe_reduce_stock_levels( $order_id );
				if ( WC()->cart ) {
					WC()->cart->empty_cart();
				}
				return array( 'result' => 'success', 'redirect' => $this->get_return_url( $order ) );
			}
		}
	}
	function fika_gc_define_block() {
		if ( class_exists( 'Fika_GC_Whish_Block' ) || ! class_exists( 'Automattic\\WooCommerce\\Blocks\\Payments\\Integrations\\AbstractPaymentMethodType' ) ) {
			return;
		}
		final class Fika_GC_Whish_Block extends \Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType {
			protected $name = 'fika_whish';
			public function initialize() {}
			public function is_active() {
				return true;
			}
			public function get_payment_method_script_handles() {
				wp_register_script( 'fika-gc-whish', false, array( 'wc-blocks-registry', 'wp-element' ), FIKA_XM_VERSION, true );
				wp_add_inline_script( 'fika-gc-whish', fika_gc_block_js() );
				return array( 'fika-gc-whish' );
			}
			public function get_payment_method_data() {
				return array( 'title' => 'Whish Money', 'description' => 'Pay now from your Whish app. We show you the number and the amount after you place the order.' );
			}
		}
	}
}
add_filter( 'woocommerce_payment_gateways', function ( $g ) {
	fika_gc_define_gateway();
	if ( class_exists( 'Fika_GC_Whish' ) ) {
		$g[] = 'Fika_GC_Whish';
	}
	return $g;
} );
add_filter( 'woocommerce_available_payment_gateways', function ( $g ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $g;
	}
	if ( fika_gc_cart_has() ) {
		foreach ( array_keys( $g ) as $id ) {
			if ( 'fika_whish' !== $id ) {
				unset( $g[ $id ] );
			}
		}
	} else {
		unset( $g['fika_whish'] );
	}
	return $g;
}, 50 );
// the checkout page (blocks) needs the payment method registered in its own way
add_action( 'woocommerce_blocks_payment_method_type_registration', function ( $registry ) {
	if ( ! class_exists( 'Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
		return;
	}
	fika_gc_define_block();
	$registry->register( new Fika_GC_Whish_Block() );
} );
if ( ! function_exists( 'fika_gc_block_js' ) ) {
	function fika_gc_block_js() {
		return '(function(){var r=window.wc&&window.wc.wcBlocksRegistry,e=window.wp&&window.wp.element;if(!r||!e)return;var d=(window.wc.wcSettings&&window.wc.wcSettings.getSetting)?window.wc.wcSettings.getSetting("fika_whish_data",{}):{};var t=e.createElement("div",{style:{fontSize:"14px"}},d.description||"");r.registerPaymentMethod({name:"fika_whish",label:e.createElement("span",null,d.title||"Whish Money"),ariaLabel:d.title||"Whish Money",content:t,edit:t,canMakePayment:function(){return true},supports:{features:["products"]}});})();';
	}
}

// what to send, on the thank-you page and in the order emails
if ( ! function_exists( 'fika_gc_pay_box' ) ) {
	function fika_gc_pay_box( $order, $plain = false ) {
		$amt  = fika_gc_money( $order->get_total() );
		$note = 'Fika ' . $order->get_order_number();
		$who  = '';
		foreach ( $order->get_items() as $it ) {
			$g = $it->get_meta( '_fika_gc' );
			if ( is_array( $g ) ) {
				$who = 'mail' === $g['send'] ? 'emailed to ' . $g['to'] : 'emailed to you to pass on';
				break;
			}
		}
		$after = 'As soon as we see your payment, ' . ( $who ? 'the gift card is ' . $who : 'your order goes ahead' ) . '. If no payment arrives within ' . FIKA_GC_HOLD_HOURS . ' hours, the order is cancelled and nothing is sent.';
		if ( $plain ) {
			return "Send the payment from your Whish app\nWhish number: " . FIKA_GC_WHISH . "\nAmount: $amt\nWrite in the note: $note\n$after\n";
		}
		$row = function ( $label, $value, $copy ) {
			return '<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:8px 0;border-top:1px solid #e9d7bd"><div><small style="display:block;font-size:12px;color:#6f5c4d">' . esc_html( $label ) . '</small><b style="font-size:18px">' . esc_html( $value ) . '</b></div>' . ( null !== $copy ? '<button type="button" class="fika-gc-copy" data-copy="' . esc_attr( $copy ) . '" style="border:1px solid #e9d7bd;background:#fffaf3;border-radius:9px;min-height:38px;padding:0 12px;font-weight:600;cursor:pointer">Copy</button>' : '' ) . '</div>';
		};
		return '<section class="fika-gc-pay" style="background:#fff;border:1.5px solid #d6a03e;border-radius:16px;padding:16px 18px;margin:18px 0;color:#3a2a1f;max-width:560px">'
			. '<h2 style="margin:0 0 6px;font-size:22px;color:#1d5a42">Almost done: send the payment from your Whish app</h2>'
			. $row( 'Whish number', FIKA_GC_WHISH, str_replace( ' ', '', FIKA_GC_WHISH ) ) . $row( 'Amount', $amt, number_format( (float) $order->get_total(), 2, '.', '' ) ) . $row( 'Write in the note', $note, $note )
			. '<p style="margin:10px 0 0;font-size:14px;color:#6f5c4d">' . esc_html( $after ) . '</p></section>'
			. '<script>document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest(".fika-gc-copy");if(!b)return;try{navigator.clipboard.writeText(b.getAttribute("data-copy"))}catch(x){}var o=b.textContent;b.textContent="Copied";setTimeout(function(){b.textContent=o},1200)});</script>';
	}
}
add_action( 'woocommerce_thankyou_fika_whish', function ( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( $order && $order->has_status( 'on-hold' ) ) {
		echo fika_gc_pay_box( $order ); // phpcs:ignore WordPress.Security.EscapeOutput -- built and escaped above
	}
} );
add_action( 'woocommerce_email_before_order_table', function ( $order, $sent_to_admin, $plain = false ) {
	if ( $sent_to_admin || ! $order instanceof WC_Order || 'fika_whish' !== $order->get_payment_method() || ! $order->has_status( 'on-hold' ) ) {
		return;
	}
	$box = fika_gc_pay_box( $order, $plain );
	echo $plain ? $box . "\n" : preg_replace( '#<script.*?</script>|<button.*?</button>#s', '', $box ); // phpcs:ignore WordPress.Security.EscapeOutput
}, 5, 3 );

// unpaid after 24 hours: cancelled, nothing sent
add_action( 'woocommerce_order_status_on-hold', function ( $order_id, $order = null ) {
	$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
	if ( $order && 'fika_whish' === $order->get_payment_method() && ! $order->get_meta( '_fika_gc_expiry_set' ) && function_exists( 'as_schedule_single_action' ) ) {
		$order->update_meta_data( '_fika_gc_expiry_set', time() );
		$order->save_meta_data();
		as_schedule_single_action( time() + FIKA_GC_HOLD_HOURS * HOUR_IN_SECONDS, 'fika_gc_unpaid', array( (int) $order_id ), 'fika' );
	}
}, 10, 2 );
add_action( 'fika_gc_unpaid', function ( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( $order && $order->has_status( 'on-hold' ) && 'fika_whish' === $order->get_payment_method() ) {
		$order->update_status( 'cancelled', 'No Whish payment within ' . FIKA_GC_HOLD_HOURS . ' hours: cancelled automatically, no gift card was made or sent.' );
	}
} );

// ---------- the owner confirms the payment (Processing or Completed): each card is made and sent once ----------
add_action( 'woocommerce_order_status_processing', function ( $order_id, $order = null ) {
	$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
	if ( $order && fika_gc_order_only( $order ) && ! $order->get_meta( '_fika_rtd_queued' ) ) {
		// nothing to deliver: keep it away from RT (its sender skips orders already marked as queued)
		$order->update_meta_data( '_fika_rtd_queued', 'gift cards only' );
		$order->save_meta_data();
	}
}, 1, 2 );
add_action( 'woocommerce_order_status_changed', function ( $order_id, $from, $to, $order = null ) {
	if ( ! in_array( $to, array( 'processing', 'completed' ), true ) ) {
		return;
	}
	$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
	if ( ! $order || ! fika_gc_order_has( $order ) ) {
		return;
	}
	fika_gc_issue( $order );
	if ( 'processing' === $to && fika_gc_order_only( $order ) ) {
		$order->update_status( 'completed', 'Gift cards only: nothing for RT to deliver.' );
	}
}, 30, 4 );
if ( ! function_exists( 'fika_gc_issue' ) ) {
	function fika_gc_issue( $order ) {
		foreach ( $order->get_items() as $item ) {
			$g = $item->get_meta( '_fika_gc' );
			if ( ! fika_gc_is_item( $item ) || ! is_array( $g ) || $item->get_meta( '_fika_gc_issued' ) ) {
				continue;
			}
			// marked first: whatever happens next, this card is never made or sent again
			$item->update_meta_data( '_fika_gc_issued', time() );
			$item->save();
			$amt  = (float) $g['amount'];
			$code = fika_gc_code();
			$exp  = ( new DateTime( 'now', wp_timezone() ) )->modify( '+' . FIKA_GC_MONTHS . ' months' )->setTime( 23, 59, 59 );
			$c    = new WC_Coupon();
			$c->set_code( $code );
			$c->set_discount_type( 'fixed_cart' );
			$c->set_amount( $amt );
			$c->set_date_expires( $exp->getTimestamp() );
			$c->set_individual_use( false );
			$c->set_description( 'Fika gift card ' . fika_gc_money( $amt ) . ' for ' . $g['to'] . ' from ' . $g['from'] . ', order #' . $order->get_order_number() . '. Balance left: ' . fika_gc_money( $amt ) . '.' );
			$c->update_meta_data( '_fika_gc', 1 );
			$c->update_meta_data( '_fika_gc_value', $amt );
			$c->update_meta_data( '_fika_gc_order', $order->get_id() );
			$c->save();
			$item->update_meta_data( 'Gift card code', $code );
			$item->update_meta_data( 'Valid until', $exp->format( 'j F Y' ) );
			$item->save();
			$to   = 'mail' === $g['send'] && is_email( $g['email'] ) ? $g['email'] : $order->get_billing_email();
			$sent = is_email( $to ) ? fika_gc_send( $g, $code, $amt, $exp, $to, 'mail' === $g['send'] ) : false;
			$order->add_order_note( 'Gift card ' . $code . ' (' . fika_gc_money( $amt ) . ', valid until ' . $exp->format( 'j F Y' ) . ') made for ' . $g['to'] . '. ' . ( $sent ? 'Emailed once to ' . $to . '.' : 'The email could NOT be sent to ' . ( $to ? $to : 'no address' ) . ': it is not retried. Send the code by hand.' ) );
		}
	}
}
if ( ! defined( 'FIKA_GC_FREE_SHIP_FROM' ) ) {
	define( 'FIKA_GC_FREE_SHIP_FROM', 50 ); // a card of this amount or more: the BUYER gets one free delivery (a code)
}
if ( ! defined( 'FIKA_GC_SHIP_UNTIL' ) ) {
	define( 'FIKA_GC_SHIP_UNTIL', '2027-01-31' ); // the buyer's free delivery code works on one order until this day
}
if ( ! function_exists( 'fika_gc_tier' ) ) {
	// the card's look by amount: blush (under $50), rose ($50 to $99), velvet ($100 and more)
	function fika_gc_tier( $amt ) {
		return $amt >= 100 ? 'velvet' : ( $amt >= FIKA_GC_FREE_SHIP_FROM ? 'rose' : 'blush' );
	}
}
if ( ! function_exists( 'fika_gc_email_html' ) ) {
	function fika_gc_email_html( $g, $code, $amt, $exp, $to_them ) {
		$e      = 'esc_html';
		$hi     = $to_them ? 'Hi ' . $g['to'] . ',' : 'Hi ' . $g['from'] . ',';
		$lead   = $to_them ? $g['from'] . ' sent you a gift card for Swedish pick-and-mix, delivered anywhere in Lebanon.' : 'Here is your gift card for ' . $g['to'] . '. Forward this email, or send them the code on WhatsApp.';
		$amount = '$' . ( floor( $amt ) == $amt ? number_format( $amt, 0 ) : number_format( $amt, 2 ) ); // phpcs:ignore Universal.Operators.StrictComparisons
		// the card's look by amount (no colours the Christmas email recolouring swaps)
		$tier = fika_gc_tier( $amt );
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
	// a plain WooCommerce email (header, footer, the shop's styles and filters), made for gift cards
	function fika_gc_mailer_email() {
		if ( ! function_exists( 'WC' ) ) {
			return null;
		}
		WC()->mailer();
		if ( ! class_exists( 'Fika_GC_Email' ) ) {
			class Fika_GC_Email extends WC_Email {
				public function __construct() {
					$this->id             = 'fika_gift_card';
					$this->title          = 'Fika gift card';
					$this->customer_email = true;
					parent::__construct();
					$this->enabled = 'yes';
				}
			}
		}
		return new Fika_GC_Email();
	}
	function fika_gc_render( $email, $g, $code, $amt, $exp, $to_them ) {
		$heading = $to_them ? 'A Fika gift card for you' : 'Your Fika gift card';
		ob_start();
		do_action( 'woocommerce_email_header', $heading, $email );
		echo fika_gc_email_html( $g, $code, $amt, $exp, $to_them ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped when built
		do_action( 'woocommerce_email_footer', $email );
		return ob_get_clean();
	}
	function fika_gc_send( $g, $code, $amt, $exp, $to, $to_them ) {
		try {
			$email = fika_gc_mailer_email();
			if ( ! $email ) {
				return false;
			}
			$subj = $to_them ? $g['from'] . ' sent you a Fika gift card' : 'Your Fika gift card for ' . $g['to'];
			return (bool) $email->send( $to, $subj, fika_gc_render( $email, $g, $code, $amt, $exp, $to_them ), "Content-Type: text/html\r\n", array() );
		} catch ( Throwable $e ) {
			return false;
		}
	}
}

// ---------- spending a card: candy first (the coupon), then delivery (a negative fee); the rest stays on the code ---
add_filter( 'woocommerce_coupon_is_valid', function ( $valid, $coupon ) {
	if ( fika_gc_is_card( $coupon ) && (float) $coupon->get_amount() <= 0 ) {
		throw new Exception( 'This gift card has been used up.' );
	}
	// the free delivery code needs something to deliver (not a bag of gift cards only)
	if ( $coupon instanceof WC_Coupon && $coupon->get_meta( '_fika_ship' ) && function_exists( 'WC' ) && WC()->cart && ! WC()->cart->needs_shipping() ) {
		throw new Exception( 'This code gives free delivery: add some candy to your bag first.' );
	}
	return $valid;
}, 20, 2 );
add_action( 'woocommerce_cart_calculate_fees', function ( $cart ) {
	$ship = (float) $cart->get_shipping_total() + (float) $cart->get_shipping_tax();
	if ( $ship <= 0 ) {
		return;
	}
	// a gift card buyer's free delivery code takes the whole delivery ($5 or $6, whatever the area costs)
	foreach ( $cart->get_applied_coupons() as $code ) {
		$c = new WC_Coupon( $code );
		if ( (int) $c->get_id() && $c->get_meta( '_fika_ship' ) ) {
			$cart->fees_api()->add_fee( array( 'id' => 'fika-ship-' . sanitize_title( $code ), 'name' => 'Free delivery (code ' . strtoupper( $code ) . ')', 'amount' => -round( $ship, 2 ), 'taxable' => false ) );
			return;
		}
	}
	$used = $cart->get_coupon_discount_totals();
	foreach ( $cart->get_applied_coupons() as $code ) {
		$c = new WC_Coupon( $code );
		if ( ! fika_gc_is_card( $c ) || $ship <= 0 ) {
			continue;
		}
		$left = (float) $c->get_amount() - (float) ( $used[ $code ] ?? 0 );
		$take = round( min( $left, $ship ), 2 );
		if ( $take > 0 ) {
			$cart->fees_api()->add_fee( array( 'id' => 'fika-gc-' . sanitize_title( $code ), 'name' => 'Gift card ' . strtoupper( $code ) . ' (delivery)', 'amount' => -$take, 'taxable' => false ) );
			$ship -= $take;
		}
	}
}, 99 );
if ( ! function_exists( 'fika_gc_spend' ) ) {
	function fika_gc_spend( $order ) {
		if ( ! $order instanceof WC_Order || $order->get_meta( '_fika_gc_spent' ) ) {
			return;
		}
		$spent = array();
		foreach ( $order->get_items( 'coupon' ) as $ci ) {
			$c = new WC_Coupon( $ci->get_code() );
			if ( fika_gc_is_card( $c ) ) {
				$spent[ $c->get_code() ] = (float) $ci->get_discount() + (float) $ci->get_discount_tax();
			}
		}
		foreach ( $order->get_fees() as $fee ) {
			if ( preg_match( '/^Gift card (FIKA-[A-Z0-9-]+) \(delivery\)$/', $fee->get_name(), $m ) ) {
				$k           = strtolower( $m[1] );
				$spent[ $k ] = ( $spent[ $k ] ?? 0 ) + abs( (float) $fee->get_total() );
			}
		}
		if ( ! $spent ) {
			return;
		}
		$order->update_meta_data( '_fika_gc_spent', $spent );
		$order->save_meta_data();
		foreach ( $spent as $code => $amt ) {
			$c = new WC_Coupon( $code );
			if ( ! fika_gc_is_card( $c ) ) {
				continue;
			}
			$left = max( 0, round( (float) $c->get_amount() - $amt, 2 ) );
			$c->set_amount( $left );
			$c->set_description( preg_replace( '/Balance left: \$[0-9.,]+\./', 'Balance left: ' . fika_gc_money( $left ) . '.', (string) $c->get_description() ) );
			$c->save();
			$order->add_order_note( 'Gift card ' . strtoupper( $code ) . ': ' . fika_gc_money( $amt ) . ' spent, ' . fika_gc_money( $left ) . ' left on it.' );
		}
	}
}
add_action( 'woocommerce_checkout_order_processed', function ( $order_id, $data = null, $order = null ) {
	fika_gc_spend( $order instanceof WC_Order ? $order : wc_get_order( $order_id ) );
}, 20, 3 );
add_action( 'woocommerce_store_api_checkout_order_processed', function ( $order ) {
	fika_gc_spend( $order );
}, 20 );
add_action( 'woocommerce_order_status_cancelled', function ( $order_id, $order = null ) {
	$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
	$spent = $order ? $order->get_meta( '_fika_gc_spent' ) : null;
	if ( ! is_array( $spent ) || $order->get_meta( '_fika_gc_given_back' ) ) {
		return;
	}
	$order->update_meta_data( '_fika_gc_given_back', time() );
	$order->save_meta_data();
	foreach ( $spent as $code => $amt ) {
		$c = new WC_Coupon( $code );
		if ( fika_gc_is_card( $c ) ) {
			$left = round( (float) $c->get_amount() + $amt, 2 );
			$c->set_amount( $left );
			$c->set_description( preg_replace( '/Balance left: \$[0-9.,]+\./', 'Balance left: ' . fika_gc_money( $left ) . '.', (string) $c->get_description() ) );
			$c->save();
			$order->add_order_note( 'Order cancelled: ' . fika_gc_money( $amt ) . ' given back to gift card ' . strtoupper( $code ) . ' (' . fika_gc_money( $left ) . ' on it now).' );
		}
	}
}, 10, 2 );

// the shop admin's preview of the gift card email (never sent): GET /wp-json/fika/v1/giftcard-email
add_action( 'rest_api_init', function () {
	register_rest_route( 'fika/v1', '/giftcard-email', array(
		'methods'             => 'GET',
		'permission_callback' => function () {
			return current_user_can( 'manage_woocommerce' );
		},
		'callback'            => function ( $req ) {
			try {
				$GLOBALS['fika_xm_mail_force'] = (bool) $req->get_param( 'xmas' );
				if ( 'confirmed' === $req->get_param( 'mail' ) ) {
					// the buyer's "order confirmed" email for a $50 gift card, with the free delivery code (an order that is never saved)
					$GLOBALS['fika_gc_preview'] = true;
					$o = new WC_Order();
					$o->set_billing_first_name( 'Lea' );
					$o->set_billing_last_name( 'Test' );
					$o->set_billing_email( 'lea@example.com' );
					$o->set_billing_phone( '70000000' );
					$o->set_payment_method( 'fika_whish' );
					$o->set_payment_method_title( 'Whish Money' );
					$it = new WC_Order_Item_Product();
					$it->set_product( wc_get_product( fika_gc_product_id() ) );
					$it->set_quantity( 1 );
					$it->set_subtotal( 50 );
					$it->set_total( 50 );
					foreach ( array( 'For' => 'Maya', 'From' => 'Lea', 'Message' => 'For your next movie night.', 'Sent to' => 'maya@example.com' ) as $k => $v ) {
						$it->add_meta_data( $k, $v );
					}
					$o->add_item( $it );
					$o->set_total( 50 );
					$o->set_status( 'processing' );
					$o->set_date_created( time() );
					$o->set_date_paid( time() );
					$o->update_meta_data( '_fika_gc_ship_code', 'FIKA-SAMP-LE50' );
					$mails = WC()->mailer()->get_emails();
					$m     = $mails['WC_Email_Customer_Processing_Order'];
					$m->object    = $o;
					$m->recipient = 'lea@example.com';
					$m->placeholders['{order_date}']   = wc_format_datetime( new WC_DateTime() );
					$m->placeholders['{order_number}'] = '1234';
					$html = apply_filters( 'woocommerce_mail_content', $m->style_inline( $m->get_content_html() ) );
					return new WP_REST_Response( array( 'subject' => $m->get_subject(), 'html' => $html ) );
				}
				$to_them = 'me' !== $req->get_param( 'send' );
				$g       = array( 'to' => 'Maya', 'from' => 'Lea', 'msg' => 'For your next movie night.', 'send' => $to_them ? 'mail' : 'me', 'email' => 'maya@example.com' );
				$exp     = ( new DateTime( 'now', wp_timezone() ) )->modify( '+' . FIKA_GC_MONTHS . ' months' );
				$GLOBALS['fika_xm_mail_force'] = (bool) $req->get_param( 'xmas' );
				$email   = fika_gc_mailer_email();
				$html    = apply_filters( 'woocommerce_mail_content', $email->style_inline( fika_gc_render( $email, $g, 'FIKA-SAMP-LE25', max( 5, min( 250, (float) ( $req->get_param( 'amount' ) ? $req->get_param( 'amount' ) : 25 ) ) ), $exp, $to_them ) ) );
				return new WP_REST_Response( array( 'subject' => $to_them ? 'Lea sent you a Fika gift card' : 'Your Fika gift card for Maya', 'html' => $html ) );
			} catch ( Throwable $e ) {
				return new WP_REST_Response( array( 'error' => $e->getMessage() . ' @' . basename( $e->getFile() ) . ':' . $e->getLine() ), 500 );
			}
		},
	) );
} );

// a bag holding only gift cards needs no address: nothing is delivered. Checkout hides the billing form for every
// order (fika-checkout.php copies the delivery address into it), so for these bags it shows the billing form again,
// with the first and last name only, and WooCommerce no longer asks for an address it would never see.
function fika_gc_cart_only() {
	if ( ! did_action( 'wp_loaded' ) || ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
		return false;
	}
	foreach ( WC()->cart->get_cart() as $ci ) {
		if ( ! fika_gc_is_item( $ci ) ) {
			return false;
		}
	}
	return true;
}
add_filter( 'woocommerce_get_country_locale', function ( $locale ) {
	if ( fika_gc_cart_only() ) {
		foreach ( array( 'company', 'address_1', 'address_2', 'city', 'state', 'postcode' ) as $f ) {
			$locale['LB'][ $f ] = array_merge( $locale['LB'][ $f ] ?? array(), array( 'required' => false, 'hidden' => true ) );
		}
	}
	return $locale;
}, 40 );
add_action( 'wp_footer', function () {
	if ( function_exists( 'is_checkout' ) && is_checkout() && fika_gc_cart_only() ) {
		echo '<style>body.xm-gc-only .wp-block-woocommerce-checkout-billing-address-block,body.xm-gc-only .wc-block-checkout__billing-fields{display:block!important}</style>';
	}
}, 40 );

// a bag holding only gift cards: the checkout hides the Fika Club grams, the bag drawing and the delivery dates
add_filter( 'body_class', function ( $classes ) {
	if ( function_exists( 'is_checkout' ) && is_checkout() && WC()->cart && ! WC()->cart->is_empty() ) {
		$only = true;
		foreach ( WC()->cart->get_cart() as $ci ) {
			if ( ! fika_gc_is_item( $ci ) ) {
				$only = false;
				break;
			}
		}
		if ( $only ) {
			$classes[] = 'xm-gc-only';
		}
	}
	return $classes;
} );

// ---------- the Gift cards page: swedishfikalb.com/gift-cards/ ----------
// Not a WordPress page: the address only exists while the Christmas look is on (or for the preview link), so it
// disappears with the snippet. It is drawn in the About us page's frame (header, footer) with its own content; the
// gift card form itself is drawn by the Christmas script into #xmGcPage.
if ( ! defined( 'FIKA_GC_PAGE_FRAME' ) ) {
	define( 'FIKA_GC_PAGE_FRAME', 257 ); // the About us page
}
if ( ! function_exists( 'fika_gc_page' ) ) {
	function fika_gc_page() {
		return ! empty( $GLOBALS['fika_gc_page'] );
	}
}
add_filter( 'request', function ( $vars ) {
	if ( is_admin() || empty( $_SERVER['REQUEST_URI'] ) ) {
		return $vars;
	}
	$path = trim( (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( 'gift-cards' !== $path ) {
		return $vars;
	}
	$cookie = isset( $_COOKIE['fika_xm_preview'] ) && is_string( $_COOKIE['fika_xm_preview'] ) && hash_equals( FIKA_XM_PREVIEW_KEY, $_COOKIE['fika_xm_preview'] );
	if ( ! get_option( 'fika_xm_on' ) && ! fika_xm_preview_key() && ! $cookie ) {
		return $vars; // look off: the address stays "page not found"
	}
	$GLOBALS['fika_gc_page'] = true;
	return array( 'page_id' => FIKA_GC_PAGE_FRAME );
} );
// no "this is the About us page" signs in the head
add_action( 'wp', function () {
	if ( fika_gc_page() ) {
		remove_action( 'wp_head', 'rel_canonical' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );
		add_action( 'wp_head', function () {
			echo '<link rel="canonical" href="' . esc_url( home_url( '/gift-cards/' ) ) . '">' . "\n";
		} );
	}
} );
add_filter( 'document_title_parts', function ( $parts ) {
	if ( fika_gc_page() ) {
		$parts['title'] = 'Gift cards';
	}
	return $parts;
}, 99 );
add_filter( 'body_class', function ( $classes ) {
	if ( fika_gc_page() ) {
		$classes   = array_values( array_diff( $classes, array( 'page-id-' . FIKA_GC_PAGE_FRAME ) ) );
		$classes[] = 'xm-gc-pagebody';
	}
	return $classes;
} );
add_filter( 'the_content', function ( $content ) {
	if ( ! fika_gc_page() || ! in_the_loop() || ! is_main_query() || get_the_ID() !== FIKA_GC_PAGE_FRAME ) {
		return $content;
	}
	return '<!-- wp:block {"ref":239} /-->' . "\n\n" . '<!-- wp:html -->' . "\n"
		. '<main class="xm-gcp" id="gift-cards">'
		. '<div class="xm-gcp-in">'
		. '<header class="xm-gcp-top"><p class="xm-gcp-kick">Gift cards</p><h1>A Fika gift card</h1>'
		. '<p>They choose their own Swedish pick-and-mix, delivered anywhere in Lebanon. Any amount from $5 to $250, sent by email and valid for 3 months.</p></header>'
		. '<div id="xmGcPage" class="xm-gcp-form"><noscript><p>Please switch on JavaScript to buy a gift card.</p></noscript></div>'
		. '<ol class="xm-gcp-how"><li><b>Choose</b> the amount and write a short message.</li><li><b>Pay with Whish</b> to 79 411 565. Your order waits until we see the payment.</li><li><b>We send the card</b> by email, to them or to you, as soon as the payment is confirmed.</li><li><b>They spend it</b> on candy and delivery, in one order or several, for 3 months.</li></ol>' . '<p class="xm-gcp-perk"><b>A thank-you for you:</b> buy a card of $50 or more and your own next delivery is free, on one order until 31 January.</p>'
		. '</div></main>' . "\n" . '<!-- /wp:html -->' . "\n\n" . '<!-- wp:block {"ref":242} /-->';
}, 0 );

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
			if ( fika_gc_is_item( $item ) && is_array( $g ) && (float) $g['amount'] >= FIKA_GC_FREE_SHIP_FROM ) {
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
		if ( $order && fika_gc_order_has( $order ) ) {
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
