<?php
/**
 * Fika: no order gets lost (owner, 2 Jan 2027: "anyone that places an order, it needs to go through").
 * In the browser, on every page of the shop:
 * - The host can refuse a single request (403/429 with a web page instead of an answer). The shop never saw it, so it is
 *   sent again by itself, up to three times. A reading request that got lost on the way is also sent again.
 *   "Place order" is never repeated when the shop may already have it: then the cart is asked whether the order arrived.
 * - A tap on Place order while WooCommerce is still saving the address is kept and made as soon as the button is free.
 * - A style sheet or picture that was refused is asked for again; a checkout whose form did not appear loads once more.
 * - When an order still does not go through, a note above Place order says so and gives the WhatsApp number.
 * On the server:
 * - Every refusal and every failed Place order is written down (option fika_trouble, last 80; GET /wp-json/fika/v1/trouble).
 * - Someone who pressed Place order without success and has no order 20 minutes later: one email to the shop's order
 *   address with their name, phone, email and bag, so the order can be placed by hand. Customers are never emailed.
 * - Every hour: an order of the last 3 days that is not at RT 45 minutes after it was placed: one email per order.
 * Installed with the Code Snippets plugin. Source: wordpress/snippets/fika-order-safe.php
 */

if ( ! function_exists( 'fika_trouble_log' ) ) {
	function fika_trouble_log() {
		$l = get_option( 'fika_trouble', array() );
		return is_array( $l ) ? $l : array();
	}
	function fika_trouble_to() {
		$s = get_option( 'woocommerce_new_order_settings', array() );
		return is_array( $s ) && ! empty( $s['recipient'] ) ? $s['recipient'] : get_option( 'admin_email' );
	}
	// what we know of the customer and the bag from their shop session
	function fika_trouble_who() {
		$w = array( 'name' => '', 'email' => '', 'phone' => '', 'address' => '', 'bag' => array(), 'total' => '' );
		if ( ! function_exists( 'WC' ) || ! WC()->customer || ! WC()->cart ) {
			return $w;
		}
		$c            = WC()->customer;
		$w['name']    = trim( $c->get_shipping_first_name() . ' ' . $c->get_shipping_last_name() );
		$w['email']   = $c->get_billing_email();
		$w['phone']   = $c->get_billing_phone() ? $c->get_billing_phone() : (string) $c->get_meta( '_wc_other/fika/phone' );
		$w['address'] = trim( $c->get_shipping_address_1() . ', ' . $c->get_shipping_city(), ', ' );
		foreach ( WC()->cart->get_cart() as $i ) {
			$w['bag'][] = $i['quantity'] . ' x ' . $i['data']->get_name();
		}
		$w['total'] = (string) WC()->cart->get_total( 'edit' );
		return $w;
	}
	function fika_trouble_ordered( $email, $phone, $since ) {
		$digits = substr( preg_replace( '/\D/', '', (string) $phone ), -7 );
		foreach ( wc_get_orders( array( 'limit' => 50, 'date_created' => '>' . ( (int) $since - 300 ), 'type' => 'shop_order' ) ) as $o ) {
			if ( in_array( $o->get_status(), array( 'checkout-draft', 'failed', 'cancelled' ), true ) ) {
				continue;
			}
			if ( $email && 0 === strcasecmp( $o->get_billing_email(), $email ) ) {
				return true;
			}
			if ( strlen( $digits ) === 7 && substr( preg_replace( '/\D/', '', $o->get_billing_phone() ), -7 ) === $digits ) {
				return true;
			}
		}
		return false;
	}
}

// ---------- the browser tells the shop what went wrong ----------
add_action( 'wc_ajax_fika_trouble', function () {
	$in   = json_decode( (string) file_get_contents( 'php://input' ), true );
	$in   = is_array( $in ) ? $in : array();
	$what = isset( $in['what'] ) ? sanitize_key( $in['what'] ) : '';
	$ip   = 'fika_tr_' . md5( ( isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '' ) . wp_salt() ); // phpcs:ignore
	$n    = (int) get_transient( $ip );
	if ( ! in_array( $what, array( 'rescued', 'refused', 'lost', 'form', 'noform' ), true ) || $n >= 20 ) {
		wp_send_json( array( 'ok' => false ) );
	}
	set_transient( $ip, $n + 1, HOUR_IN_SECONDS );
	$cut = function ( $k, $max ) use ( $in ) {
		return isset( $in[ $k ] ) && is_scalar( $in[ $k ] ) ? mb_substr( sanitize_text_field( (string) $in[ $k ] ), 0, $max ) : '';
	};
	$row = array(
		'at'    => time(),
		'what'  => $what,
		'url'   => $cut( 'url', 120 ),
		'code'  => $cut( 'code', 80 ),
		'msg'   => $cut( 'msg', 240 ),
		'tries' => (int) $cut( 'tries', 3 ),
		'ua'    => mb_substr( sanitize_text_field( isset( $_SERVER['HTTP_USER_AGENT'] ) ? wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : '' ), 0, 160 ),
	);
	if ( in_array( $what, array( 'lost', 'form' ), true ) ) {
		$who = fika_trouble_who();
		foreach ( array( 'name' => 80, 'email' => 120, 'phone' => 30, 'address' => 200 ) as $k => $max ) { // what is typed in the form counts first
			if ( '' !== $cut( $k, $max ) ) {
				$who[ $k ] = $cut( $k, $max );
			}
		}
		$row['who'] = $who;
		$key        = md5( strtolower( $who['email'] . '|' . $who['phone'] ) );
		if ( ( $who['email'] || $who['phone'] ) && $who['bag'] && ! get_transient( 'fika_trt_' . $key ) && function_exists( 'as_schedule_single_action' ) ) {
			set_transient( 'fika_trt_' . $key, 1, 12 * HOUR_IN_SECONDS ); // one email per customer per 12 hours
			as_schedule_single_action( time() + 20 * MINUTE_IN_SECONDS, 'fika_trouble_tell', array( $row ), 'fika' );
		}
		$row['who'] = array( 'name' => $who['name'] ); // the log keeps no contact details
	}
	$l = fika_trouble_log();
	array_unshift( $l, $row );
	update_option( 'fika_trouble', array_slice( $l, 0, 80 ), false );
	wp_send_json( array( 'ok' => true ) );
} );

// 20 minutes later: still no order? Then the owner hears about it, once.
add_action( 'fika_trouble_tell', function ( $row ) {
	$w = isset( $row['who'] ) ? $row['who'] : array();
	if ( ! $w || preg_match( '/@example\.(com|org|net)$/i', $w['email'] ) && ! defined( 'FIKA_TROUBLE_TEST' ) || fika_trouble_ordered( $w['email'], $w['phone'], $row['at'] ) ) {
		return;
	}
	$why = 'form' === $row['what'] ? 'The checkout asked to correct something: ' . $row['msg'] : 'The order did not reach the shop (' . trim( $row['code'] . ' ' . $row['msg'] ) . ').';
	wp_mail( fika_trouble_to(), '[Fika] An order did not go through: ' . ( $w['name'] ? $w['name'] : $w['email'] ),
		"A customer pressed Place order at " . wp_date( 'H:i', $row['at'] ) . " and has no order 20 minutes later.\n\n"
		. 'Name: ' . $w['name'] . "\nPhone: " . $w['phone'] . "\nEmail: " . $w['email'] . "\nAddress: " . $w['address']
		. "\n\nBag:\n" . implode( "\n", $w['bag'] ) . "\nTotal: $" . $w['total'] . "\n(1 x a candy = 100 g)\n\n" . $why
		. "\n\nThe customer has not been emailed. Ask them on WhatsApp if they still want it; the order can then be placed by hand." );
} );

// ---------- every hour: is every new order at RT? ----------
add_action( 'fika_guard_hourly', function () {
	if ( ! function_exists( 'fika_rtd_send_on' ) || ! fika_rtd_send_on() ) {
		return;
	}
	foreach ( wc_get_orders( array( 'limit' => 50, 'status' => 'processing', 'type' => 'shop_order', 'date_created' => ( time() - 3 * DAY_IN_SECONDS ) . '...' . ( time() - 45 * MINUTE_IN_SECONDS ) ) ) as $o ) {
		if ( $o->get_meta( '_fika_rtd_tracking' ) || $o->get_meta( '_fika_rt_told' ) || preg_match( '/@example\.(com|org|net)$/i', $o->get_billing_email() ) ) {
			continue;
		}
		$o->update_meta_data( '_fika_rt_told', time() ); // marked first: one email per order
		$o->save_meta_data();
		wp_mail( fika_trouble_to(), '[Fika] Order #' . $o->get_order_number() . ' is not at RT yet',
			'Order #' . $o->get_order_number() . ' (' . $o->get_formatted_billing_full_name() . ') was placed at ' . $o->get_date_created()->date_i18n( 'j M, H:i' ) . " and has no RT parcel.\n"
			. ( $o->get_meta( '_fika_rtd_send_error' ) ? 'RT said: ' . $o->get_meta( '_fika_rtd_send_error' ) . "\n" : '' )
			. "First look in RT whether the parcel is there. If not, open the order and send it to RT:\n" . $o->get_edit_order_url() );
	}
} );

add_action( 'rest_api_init', function () {
	register_rest_route( 'fika/v1', '/trouble', array(
		'methods'             => 'GET',
		'permission_callback' => function () { return current_user_can( 'manage_woocommerce' ); },
		'callback'            => function () { return array( 'log' => fika_trouble_log() ); },
	) );
} );

// Arabic digits in a phone number count as digits (the phone check only knew 0-9)
add_filter( 'rest_pre_dispatch', function ( $res, $server, $req ) {
	if ( false === strpos( $req->get_route(), '/wc/store/v1/checkout' ) ) {
		return $res;
	}
	$f = $req->get_param( 'additional_fields' );
	if ( is_array( $f ) && isset( $f['fika/phone'] ) && is_string( $f['fika/phone'] ) ) {
		$f['fika/phone'] = strtr( $f['fika/phone'], array_combine( preg_split( '//u', '٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹', -1, PREG_SPLIT_NO_EMPTY ), str_split( '01234567890123456789' ) ) );
		$req->set_param( 'additional_fields', $f );
	}
	return $res;
}, 5, 3 );

// ---------- the browser side: before any other script ----------
add_action( 'wp_head', function () {
	if ( is_admin() ) {
		return;
	}
	?>
<script data-no-optimize="1" data-no-defer="1" data-cfasync="false">
(function () {
	if (window.fikaSafe || !window.fetch || !window.Promise) { return; }
	window.fikaSafe = 1;
	var real = window.fetch, WAIT = [900, 2500, 5000], told = 0, CO = /^\/checkout\//.test(location.pathname);
	function pause(ms) { return new Promise(function (ok) { setTimeout(ok, ms); }); }
	function val(s) { var e = document.querySelector(s); return e ? e.value : ''; }
	function tell(d) {
		if (told > 5) { return; } told++;
		if (d.what === 'lost' || d.what === 'form') {
			d.email = val('#email'); d.phone = val('#contact-fika-phone');
			d.name = (val('#shipping-first_name') + ' ' + val('#shipping-last_name')).trim();
			d.address = (val('#shipping-address_1') + ', ' + val('#shipping-city')).replace(/^, |, $/g, '');
		}
		go('/?wc-ajax=fika_trouble', { method: 'POST', credentials: 'same-origin', keepalive: true, headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(d) }, 0, true).catch(function () {});
	}
	function head(init, name) {
		var h = init && init.headers; if (!h) { return ''; }
		if (h.get) { return h.get(name) || ''; }
		for (var k in h) { if (k.toLowerCase() === name.toLowerCase()) { return h[k]; } }
		return '';
	}
	function about(input, init) {
		var isReq = typeof Request !== 'undefined' && input instanceof Request, u;
		try { u = new URL(isReq ? input.url : String(input), location.href); } catch (e) { return null; }
		if (u.origin !== location.origin || !(/^\/wp-json\//.test(u.pathname) || /rest_route=|wc-ajax=/.test(u.search))) { return null; }
		var m = ((init && init.method) || (isReq && input.method) || 'GET').toUpperCase(), over = head(init, 'X-HTTP-Method-Override');
		var body = init && typeof init.body === 'string' ? init.body : '';
		return { path: u.pathname + (/wc-ajax/.test(u.search) ? u.search : ''), get: m === 'GET',
			order: m === 'POST' && !over && /\/wc\/store\/v1\/checkout\/?$/.test(u.pathname) && !/calc_totals/.test(u.search),
			// the whole bag is laid again from empty: safe to repeat
			whole: /\/wc\/store\/v1\/batch/.test(u.pathname) && (/cart\/items"/.test(body) || !/add-item/.test(body)) };
	}
	function html(r) { return !/json/i.test(r.headers.get('content-type') || ''); }
	function go(input, init, n, quiet) {
		var a = about(input, init), isReq = typeof Request !== 'undefined' && input instanceof Request;
		if (!a) { return real.call(window, input, init); }
		return real.call(window, isReq ? input.clone() : input, init).then(function (r) {
			function again() { return WAIT.length > n ? pause(WAIT[n]).then(function () { return go(input, init, n + 1, quiet); }) : r; }
			if (n && r.ok && !quiet) { tell({ what: 'rescued', url: a.path, tries: n }); }
			if (!html(r)) { return r; }
			if (r.status === 403 || r.status === 429) { if (!(WAIT.length > n) && !quiet && !a.order) { tell({ what: 'refused', url: a.path, code: String(r.status), tries: n }); } return again(); }
			if (r.status === 503) { return r.clone().text().then(function (t) { return /scheduled maintenance/i.test(t) ? again() : r; }); } // an update running: the shop did not start on it
			return r;
		}, function (e) {
			var stop = e && e.name === 'AbortError';
			if (!stop && (a.get || a.whole) && 2 > n) { return pause(WAIT[n]).then(function () { return go(input, init, n + 1, quiet); }); }
			throw e;
		});
	}
	function note(text, wa) {
		var b = document.querySelector('.wc-block-checkout__actions, .wp-block-woocommerce-checkout-actions-block'), d = document.getElementById('fikaSafeNote');
		if (!b) { return; }
		if (!d) { d = document.createElement('div'); d.id = 'fikaSafeNote'; d.setAttribute('role', 'alert');
			d.style.cssText = 'margin:0 0 16px;padding:14px 16px;border-radius:12px;background:#FDEAF2;color:#004AAD;font:500 16px/1.45 Outfit,Arial,sans-serif'; b.parentNode.insertBefore(d, b); }
		d.textContent = text;
		if (wa) { var l = document.createElement('a'); l.href = 'https://wa.me/96179411565'; l.textContent = '79 411 565'; l.style.cssText = 'color:#004AAD;font-weight:700;text-decoration:underline;white-space:nowrap'; d.appendChild(l); d.appendChild(document.createTextNode('.')); }
		try { d.scrollIntoView({ block: 'center' }); } catch (e) {}
	}
	// did the order arrive after all? The shop empties the cart once it has an order
	function arrived() {
		return pause(3000).then(function () { return go('/wp-json/wc/store/v1/cart', { credentials: 'same-origin', cache: 'no-store' }, 0, true); })
			.then(function (r) { return r.ok ? r.json() : null; }).then(function (c) { return !!c && c.items_count === 0; }).catch(function () { return false; });
	}
	function failed(code, msg, ours) {
		arrived().then(function (yes) {
			if (yes) { tell({ what: 'rescued', url: 'order arrived', code: code, msg: msg }); note('We have your order. The confirmation is on its way to your email, so please do not order again. Any question, WhatsApp us: ', true); return; }
			tell({ what: 'lost', url: location.pathname, code: code, msg: msg });
			if (ours) { note('Your order did not go through. Please press Place order once more. If it happens again, send us your order on WhatsApp: ', true); }
		});
	}
	var sent = 0;
	function place(input, init, second) {
		sent = Date.now(); var d = document.getElementById('fikaSafeNote'); if (d) { d.remove(); }
		return go(input, init, 0).then(function (r) {
			if (r.ok) { return r; }
			if (html(r)) { failed(String(r.status), 'no answer from the shop', true); return r; }
			return r.clone().json().then(function (j) {
				var c = String((j && j.code) || r.status);
				// the page was open too long: a fresh pass, then once more (the shop stopped before making an order)
				if (!second && /nonce/i.test(c) && init) {
					return go('/wp-json/wc/store/v1/cart', { credentials: 'same-origin', cache: 'no-store' }, 0, true).then(function (q) {
						var n = q.headers.get('Nonce'); if (!n) { return r; }
						var h = {}, o = init.headers || {}; if (o.forEach) { o.forEach(function (v, k) { h[k] = v; }); } else { for (var k in o) { h[k] = o[k]; } }
						for (var x in h) { if (/^(nonce|x-wc-store-api-nonce)$/i.test(x)) { delete h[x]; } }
						h.Nonce = n; var i2 = {}; for (var y in init) { i2[y] = init[y]; } i2.headers = h;
						return place(input, i2, true);
					});
				}
				if (r.status >= 500) { failed(c, j && j.message, true); } else { tell({ what: 'lost', url: location.pathname, code: c, msg: j && j.message }); }
				return r;
			}, function () { failed(String(r.status), 'unreadable answer', true); return r; });
		}, function (e) { failed('network', e && e.message, true); throw e; });
	}
	window.fetch = function (input, init) {
		var a = about(input, init);
		if (!a) { return real.apply(window, arguments); }
		return a.order ? place(input, init) : go(input, init, 0);
	};

	// a refused style sheet or picture is asked for again, twice at most
	window.addEventListener('error', function (e) {
		var t = e.target; if (!t || !t.tagName) { return; }
		var k = t.tagName === 'LINK' ? 'href' : (t.tagName === 'IMG' ? 'src' : ''); if (!k || (k === 'href' && !/stylesheet/i.test(t.rel))) { return; }
		var u = t[k]; if (!u || u.indexOf(location.origin) !== 0) { return; }
		var n = parseInt(t.getAttribute('data-fs') || '0', 10); if (n > 1) { return; }
		t.setAttribute('data-fs', n + 1);
		setTimeout(function () { var w = u.replace(/[?&]fs=\d/, ''); if (k === 'src') { t.removeAttribute('srcset'); } t[k] = w + (w.indexOf('?') > -1 ? '&' : '?') + 'fs=' + (n + 1); }, 900 * (n + 1));
	}, true);

	if (CO && !/order-received/.test(location.pathname)) {
		// WooCommerce freezes Place order while it saves the address. A tap straight after the last field started that save
		// and was lost: nothing happened, no message (found 2 Jan 2027). The tap is remembered and made when the button is free
		var PO = '.wc-block-components-checkout-place-order-button', press = null, want = 0;
		function busy(b) { if (b.disabled || b.getAttribute('aria-disabled') === 'true') { return true; } try { return wp.data.select('wc/store/checkout').isCalculating() || wp.data.select('wc/store/cart').isCustomerDataUpdating(); } catch (e) { return false; } }
		document.addEventListener('pointerdown', function (e) {
			var b = e.target.closest ? e.target.closest(PO) : null;
			if (!b) { var q = document.querySelector(PO), r = q ? q.getBoundingClientRect() : null; if (r && r.width && e.clientX >= r.left && r.right >= e.clientX && e.clientY >= r.top && r.bottom >= e.clientY) { var top = document.elementFromPoint(e.clientX, e.clientY); if (top && top.contains(q)) { b = q; } } }
			press = b && !e.button ? { x: e.clientX, y: e.clientY } : null;
			if (!b) { want = 0; }
		}, true);
		document.addEventListener('pointercancel', function () { press = null; }, true);
		document.addEventListener('click', function (e) { var b = e.target.closest ? e.target.closest(PO) : null; if (b && !b.disabled) { want = 0; } }, true);
		document.addEventListener('pointerup', function (e) {
			if (!press || Math.abs(e.clientX - press.x) > 14 || Math.abs(e.clientY - press.y) > 14) { press = null; return; }
			press = null; var me = want = Date.now();
			setTimeout(function look() {
				if (want !== me) { return; }
				var b = document.querySelector(PO), t = document.activeElement;
				if (Date.now() - me > 30000 || (t && /^(INPUT|SELECT|TEXTAREA)$/.test(t.tagName) && t.type !== 'radio' && t.type !== 'checkbox' && t !== was)) { want = 0; return; }
				if (!b || busy(b)) { setTimeout(look, 120); return; }
				want = 0; b.click();
			}, 180);
			var was = document.activeElement;
		}, true);
		// the form must appear: otherwise load the page once more
		window.addEventListener('load', function () { setTimeout(function () {
			if (document.querySelector('#email, .wc-block-checkout__form input') || document.getElementById('fikaSafeNote')) { try { sessionStorage.removeItem('fikaCo'); } catch (e) {} return; }
			if (!document.querySelector('.wp-block-woocommerce-checkout')) { return; }
			var was = '1'; try { was = sessionStorage.getItem('fikaCo'); sessionStorage.setItem('fikaCo', '1'); } catch (e) {}
			tell({ what: 'noform', url: location.pathname, tries: was ? 1 : 0 });
			if (!was) { setTimeout(function () { location.reload(); }, 600); }
		}, 9000); });
		// pressed Place order, but the form stopped it: write down which field
		document.addEventListener('click', function (e) {
			if (!e.target.closest || !e.target.closest('.wc-block-components-checkout-place-order-button')) { return; }
			var t = Date.now();
			setTimeout(function () {
				if (sent >= t) { return; }
				var m = [].map.call(document.querySelectorAll('.wc-block-components-validation-error, .wc-block-components-notice-banner.is-error'), function (x) { return x.textContent.trim(); }).filter(Boolean);
				if (m.length) { tell({ what: 'form', url: location.pathname, msg: m.slice(0, 5).join(' | ') }); }
			}, 2500);
		}, true);
	}
})();
</script>
	<?php
}, 0 );
