<?php
/**
 * Fika: what the iPhone app needs to sign customers up, sign them in and let them order inside the app.
 * The app goes through the website's own steps, so nothing about accounts or orders works differently:
 * - Sign up (POST /fika/v1/app/signup: first name, phone, email, password): WooCommerce's own sign-up
 *   (wc_create_new_customer) with the same checks and the same follow-up as the Create an account form in
 *   My account: the WhatsApp code when codes are on (fika-wa-codes.php), else the "Confirm your email" email
 *   (fika-accounts.php). Earlier guest orders join the account once it is confirmed, as on the website.
 * - The code (POST /fika/v1/app/code): check it, send a new one, or send it to another number; the same rules,
 *   limits and messages as the code screen on the website. A right code signs the app in.
 * - Log in (POST /fika/v1/app/login): WordPress's own log-in (wp_authenticate), so the shop's log-in limits
 *   (fika-security.php) and "confirm first" rule apply. Shop staff cannot sign in to the app.
 * - Signed in, the app sends its key in the X-Fika-App header. The key only works for the shop's cart and checkout
 *   (WooCommerce's Store API, the same one the website's checkout uses) and for these app routes. Keys are stored
 *   hashed on the account (user meta fika_app_tokens, at most 5 phones), stop after 180 days unused, and all stop
 *   when the password changes. Log out (POST /fika/v1/app/logout) removes the phone's key.
 * - Orders placed in the app go through the Store API checkout like the website's, so they are ordinary
 *   WooCommerce orders (same emails, delivery fees, rewards, books, courier), linked to the account when signed in.
 *   They are marked as coming from the app: order meta _fika_app = ios, and "Fika-app" as their Origin in Orders.
 * - The app's own reads: POST /fika/v1/app/me (name, contact, delivery address, Fika Club kilograms) and
 *   POST /fika/v1/app/orders (the last 20 orders). POST /fika/v1/app/web gives a one-time link (2 minutes) that opens
 *   a My account page inside the app already signed in (Rewards, My details, Delete account).
 * - Fika Club in the app (the same lane, gifts and spins as the website, from fika-loyalty.php, fika-taste.php and
 *   fika-bag-rewards.php, so the numbers always match): POST /fika/v1/app/club (the lane, saved rewards and what a
 *   bag can unlock), POST /fika/v1/app/club/claim { lap, g } (the website's own claim, POST /fika/v1/swim-claim) and
 *   POST /fika/v1/app/club/spin { lap, g, filter, bag } (the website's own wheel, POST /fika/v1/taste-spin). A gift
 *   that only this bag reaches is claimed at checkout through the Store API (POST /wc/store/v1/cart/extensions,
 *   namespace fika-app, data { claim: "lap:g" }), with the app's bag loaded, then put on that bag; saved rewards go on
 *   and off the bag with the Store API's own apply / remove coupon, which keeps the website's rules.
 * - Nothing here sends an email or a WhatsApp message by itself: only the same sign-up, code and confirmation
 *   steps as the website, each with the website's limits.
 * Installed with the Code Snippets plugin. Source: wordpress/snippets/fika-app-api.php
 */

if ( ! function_exists( 'fika_app_key_new' ) ) {
	function fika_app_hash( $raw ) {
		return hash_hmac( 'sha256', 'app|' . $raw, wp_salt( 'auth' ) );
	}
	// a new key for this phone; returns "<user id>.<secret>" (the secret is never stored)
	function fika_app_key_new( $user_id ) {
		$raw  = wp_generate_password( 40, false, false );
		$keys = get_user_meta( $user_id, 'fika_app_tokens', true );
		$keys = is_array( $keys ) ? $keys : array();
		$keys[] = array( 'h' => fika_app_hash( $raw ), 't' => time(), 'u' => time() );
		update_user_meta( $user_id, 'fika_app_tokens', array_slice( $keys, -5 ) );
		return $user_id . '.' . $raw;
	}
	// the customer a key belongs to, or 0
	function fika_app_key_user( $key, $drop = false ) {
		$p = explode( '.', (string) $key, 2 );
		if ( 2 !== count( $p ) || ! absint( $p[0] ) || strlen( $p[1] ) < 30 ) {
			return 0;
		}
		$uid  = absint( $p[0] );
		$keys = get_user_meta( $uid, 'fika_app_tokens', true );
		if ( ! is_array( $keys ) ) {
			return 0;
		}
		$h = fika_app_hash( $p[1] );
		foreach ( $keys as $i => $k ) {
			if ( ! is_array( $k ) || empty( $k['h'] ) || ! hash_equals( $k['h'], $h ) ) {
				continue;
			}
			if ( $drop || (int) $k['u'] < time() - 180 * DAY_IN_SECONDS ) {
				unset( $keys[ $i ] );
				update_user_meta( $uid, 'fika_app_tokens', array_values( $keys ) );
				return $drop ? $uid : 0;
			}
			$u = get_userdata( $uid );
			if ( ! $u || ! fika_app_customer( $u ) ) {
				return 0;
			}
			if ( (int) $k['u'] < time() - DAY_IN_SECONDS ) {
				$keys[ $i ]['u'] = time();
				update_user_meta( $uid, 'fika_app_tokens', $keys );
			}
			return $uid;
		}
		return 0;
	}
	// only confirmed customer accounts use the app (never shop staff)
	function fika_app_customer( $u ) {
		return $u instanceof WP_User && in_array( 'customer', (array) $u->roles, true ) && ! user_can( $u, 'edit_posts' ) && ! user_can( $u, 'manage_woocommerce' )
			&& ( ! function_exists( 'fika_email_confirmed' ) || fika_email_confirmed( $u->ID ) );
	}
	function fika_app_error( $code, $message, $status = 400, $extra = array() ) {
		$msg = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( html_entity_decode( (string) $message, ENT_QUOTES, 'UTF-8' ) ) ) );
		return new WP_Error( $code, $msg, array_merge( array( 'status' => $status ), $extra ) );
	}
	// a limit per visitor (IP address) for each kind of request
	function fika_app_limited( $what, $max, $window ) {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$k  = 'fika_app_' . $what . '_' . md5( $ip );
		$n  = (int) get_transient( $k );
		if ( $n >= $max ) {
			return true;
		}
		set_transient( $k, $n + 1, $window );
		return false;
	}
	// what the app shows about the signed-in customer
	function fika_app_profile( $uid ) {
		$u = get_userdata( $uid );
		$m = function ( $k ) use ( $uid ) {
			return (string) get_user_meta( $uid, $k, true );
		};
		$t = function_exists( 'fika_customer_totals' ) ? fika_customer_totals( $uid ) : array( 'orders' => 0, 'grams' => 0 );
		return array(
			'first_name' => $u->first_name,
			'last_name'  => $u->last_name,
			'email'      => $u->user_email,
			'phone'      => '' !== $m( 'billing_phone' ) ? $m( 'billing_phone' ) : $m( 'shipping_phone' ),
			'shipping'   => array(
				'first_name' => $m( 'shipping_first_name' ),
				'last_name'  => $m( 'shipping_last_name' ),
				'address_1'  => $m( 'shipping_address_1' ),
				'address_2'  => $m( 'shipping_address_2' ),
				'city'       => $m( 'shipping_city' ),
				'state'      => $m( 'shipping_state' ),
			),
			'club'       => array( 'orders' => (int) $t['orders'], 'grams' => (int) $t['grams'] ),
		);
	}
	// signed in: a key and the profile
	function fika_app_signed_in( $uid, $joined = 0 ) {
		$u = get_userdata( $uid );
		if ( ! fika_app_customer( $u ) ) {
			return fika_app_error( 'fika_app_staff', 'Shop staff accounts sign in on the website, not in the app.', 403 );
		}
		return array( 'next' => 'done', 'key' => fika_app_key_new( $uid ), 'joined' => (int) $joined, 'profile' => fika_app_profile( $uid ) );
	}
	// the code step, as the website words it
	function fika_app_code_reply( $uid, $state ) {
		$msgs = array(
			'bad'     => 'That code is not right. Please check WhatsApp and try again.',
			'expired' => 'That code has expired. Tap "Send a new code".',
			'none'    => 'Please ask for a code first.',
			'wait'    => 'We just sent a code. You can ask for a new one in a minute.',
			'many'    => 'Too many codes asked for. Please try again in an hour.',
			'fail'    => 'We could not send the code to this number on WhatsApp. Please check the number below.',
			'phone'   => 'Please check the phone number: we could not read it.',
			'sent'    => '',
		);
		$to = function_exists( 'fika_wa_code_to' ) ? fika_wa_code_to( 'acct|' . $uid ) : '';
		$to = $to ? $to : fika_user_wa( $uid );
		return array(
			'next'    => 'code',
			'ticket'  => fika_code_token( $uid ),
			'state'   => $state,
			'message' => isset( $msgs[ $state ] ) ? $msgs[ $state ] : '',
			'to'      => $to ? fika_wa_show( $to ) : '',
		);
	}
	function fika_app_send_state( $r ) {
		return $r['ok'] ? 'sent' : ( ! empty( $r['wait'] ) ? 'wait' : ( false !== strpos( (string) $r['error'], 'hour' ) ? 'many' : 'fail' ) );
	}
}

// ---------- the key works for the cart, the checkout and the app's own routes ----------
add_filter( 'determine_current_user', function ( $uid ) {
	if ( $uid || empty( $_SERVER['HTTP_X_FIKA_APP'] ) ) {
		return $uid;
	}
	$uri   = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$route = isset( $_GET['rest_route'] ) ? (string) wp_unslash( $_GET['rest_route'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$path  = '' !== $route ? $route : (string) wp_parse_url( $uri, PHP_URL_PATH );
	if ( ! preg_match( '#(^|/wp-json)/(wc/store/v1/(cart|checkout|batch)|fika/v1/app/)#', $path ) ) {
		return $uid;
	}
	$found = fika_app_key_user( sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FIKA_APP'] ) ) );
	return $found ? $found : $uid;
}, 30 );

// the password changes (reset, My details, the owner): every phone signs in again
add_action( 'wp_set_password', function ( $password, $uid ) {
	delete_user_meta( $uid, 'fika_app_tokens' );
}, 10, 2 );
add_action( 'after_password_reset', function ( $user ) {
	delete_user_meta( $user->ID, 'fika_app_tokens' );
} );
add_action( 'profile_update', function ( $uid, $old ) {
	$new = get_userdata( $uid );
	if ( $new && $old && $new->user_pass !== $old->user_pass ) {
		delete_user_meta( $uid, 'fika_app_tokens' );
	}
}, 10, 2 );

// ---------- orders from the app ----------
add_action( 'woocommerce_store_api_checkout_update_order_from_request', function ( $order, $request ) {
	if ( 'ios' !== strtolower( (string) $request->get_header( 'X-Fika-Client' ) ) ) {
		return;
	}
	$order->update_meta_data( '_fika_app', 'ios' );
	if ( '' === (string) $order->get_meta( '_wc_order_attribution_source_type' ) ) {
		$order->update_meta_data( '_wc_order_attribution_source_type', 'utm' );
		$order->update_meta_data( '_wc_order_attribution_utm_source', 'fika-app' );
		$order->update_meta_data( '_wc_order_attribution_utm_medium', 'app' );
	}
}, 50, 2 );

// nothing personal is ever kept by a cache
add_filter( 'rest_post_dispatch', function ( $res, $server, $req ) {
	if ( 0 === strpos( $req->get_route(), '/fika/v1/app/' ) && $res instanceof WP_REST_Response ) {
		$res->header( 'Cache-Control', 'no-store, private' );
	}
	return $res;
}, 10, 3 );

// ---------- Fika Club: what the app shows (the website's own numbers) ----------
if ( ! function_exists( 'fika_app_club' ) ) {
	function fika_app_club() {
		if ( ! function_exists( 'fika_swim_state' ) || ! defined( 'FIKA_SWIM_LAP' ) ) {
			return array( 'on' => 0 );
		}
		$s = fika_swim_state();
		if ( ! $s ) {
			return array( 'on' => 0 );
		}
		$open = array();
		foreach ( $s['open'] as $o ) {
			$open[] = array( 'code' => $o[0], 'title' => $o[1], 'text' => $o[2], 'co' => $o[3], 'amount' => (float) $o[4], 'need' => (int) $o[5] );
		}
		$bag = function_exists( 'fika_brw_data' ) ? fika_brw_data( get_current_user_id() ) : null;
		if ( $bag ) {
			unset( $bag['uid'] );
		}
		return array(
			'on'    => 1,
			'goal'  => FIKA_SWIM_LAP,
			'name'  => $s['name'],
			'lap'   => (int) $s['lap'],
			'd'     => (int) $s['d'],  // delivered, in this lap
			'o'     => (int) $s['o'],  // on its way, in this lap
			'u'     => (int) $s['u'],  // delivered in this lap (below 0 when only orders on their way reach it)
			'p'     => (int) $s['p'],  // an order is on its way: the bag does not unlock
			'wn'    => (string) $s['wn'],
			'cps'   => $s['cps'],
			'spins' => $s['spins'],
			'open'  => $open,
			'bag'   => $bag,
			'bf'    => function_exists( 'fika_swim_bf' ) && fika_swim_bf() ? 1 : 0,
		);
	}
	// run one of the website's own Club routes for the signed-in customer and pass its answer on
	function fika_app_club_call( $route, $params ) {
		$req = new WP_REST_Request( 'POST', $route );
		foreach ( $params as $k => $v ) {
			$req->set_param( $k, $v );
		}
		$res  = rest_do_request( $req );
		$data = $res->get_data();
		if ( $res->get_status() >= 400 ) {
			$msg = is_array( $data ) && ! empty( $data['error'] ) ? $data['error'] : ( is_array( $data ) && ! empty( $data['message'] ) ? $data['message'] : 'Something went wrong. Please try again.' );
			return fika_app_error( 'fika_club', $msg, 400 );
		}
		return $data;
	}
}

// a gift only this bag reaches, claimed at checkout and put on the app's bag (Store API, the bag loaded)
add_action( 'init', function () {
	if ( ! function_exists( 'woocommerce_store_api_register_update_callback' ) ) {
		return;
	}
	woocommerce_store_api_register_update_callback( array(
		'namespace' => 'fika-app',
		'callback'  => function ( $data ) {
			$uid = get_current_user_id();
			$key = is_array( $data ) && isset( $data['claim'] ) ? (string) $data['claim'] : '';
			if ( ! $uid || ! function_exists( 'fika_swim_claim' ) || ! preg_match( '/^(\d{1,3}):(\d{3,5})$/', $key, $m ) ) {
				throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'fika_club', 'This reward does not exist.', 400 );
			}
			$cl = fika_swim_claim( $uid, (int) $m[1], (int) $m[2] );
			if ( is_wp_error( $cl ) ) {
				throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'fika_club', $cl->get_error_message(), 400 );
			}
			if ( ! in_array( wc_strtolower( $cl['code'] ), array_map( 'wc_strtolower', WC()->cart->get_applied_coupons() ), true ) ) {
				( new \Automattic\WooCommerce\StoreApi\Utilities\CartController() )->apply_coupon( $cl['code'] );
			}
		},
	) );
}, 20 );

// ---------- routes ----------
add_action( 'rest_api_init', function () {
	$open = function () {
		return true;
	};
	$signed = function () {
		return is_user_logged_in() && fika_app_customer( wp_get_current_user() );
	};

	// sign up: WooCommerce's own, with the same fields and checks as Create an account in My account
	register_rest_route( 'fika/v1', '/app/signup', array(
		'methods'             => 'POST',
		'permission_callback' => $open,
		'callback'            => function ( WP_REST_Request $req ) {
			if ( ! function_exists( 'wc_create_new_customer' ) || 'yes' !== get_option( 'woocommerce_enable_myaccount_registration' ) ) {
				return fika_app_error( 'fika_app_closed', 'Signing up is not open right now.', 403 );
			}
			if ( fika_app_limited( 'signup', 6, HOUR_IN_SECONDS ) ) {
				return fika_app_error( 'fika_app_many', 'Too many tries. Please try again in an hour.', 429 );
			}
			$first = sanitize_text_field( (string) $req->get_param( 'first_name' ) );
			$phone = sanitize_text_field( (string) $req->get_param( 'phone' ) );
			$email = sanitize_email( (string) $req->get_param( 'email' ) );
			$pass  = (string) $req->get_param( 'password' );
			// the sign-up checks and the "account created" steps read the form fields
			$_POST['fika_first_name'] = $first;
			$_POST['fika_phone']      = $phone;
			$_POST['email']           = $email;
			$id = wc_create_new_customer( $email, '', $pass, array( 'first_name' => $first ) );
			if ( is_wp_error( $id ) ) {
				return fika_app_error( $id->get_error_code(), $id->get_error_message() );
			}
			if ( fika_email_confirmed( $id ) ) {
				return fika_app_signed_in( $id ); // not expected for a new customer
			}
			if ( function_exists( 'fika_phone_code_on' ) && fika_phone_code_on() ) {
				return fika_app_code_reply( $id, fika_app_send_state( fika_code_send_user( $id ) ) );
			}
			$u = get_userdata( $id );
			return array( 'next' => 'email', 'email' => $u->user_email, 'ticket' => fika_code_token( $id ) );
		},
	) );

	// the WhatsApp code: check / send / phone; or (email accounts) send the confirmation email again
	register_rest_route( 'fika/v1', '/app/code', array(
		'methods'             => 'POST',
		'permission_callback' => $open,
		'callback'            => function ( WP_REST_Request $req ) {
			$uid = fika_code_token_uid( sanitize_text_field( (string) $req->get_param( 'ticket' ) ) );
			$u   = $uid ? get_userdata( $uid ) : false;
			if ( ! $u ) {
				return fika_app_error( 'fika_app_ticket', 'This sign-up has expired. Please log in to get a new code.', 403 );
			}
			if ( ! in_array( 'customer', (array) $u->roles, true ) ) {
				return fika_app_error( 'fika_app_staff', 'Shop staff accounts sign in on the website, not in the app.', 403 );
			}
			$do = sanitize_key( (string) $req->get_param( 'do' ) );
			if ( fika_email_confirmed( $uid ) ) {
				return array( 'next' => 'login', 'message' => 'Your account is confirmed. Please log in.' );
			}
			if ( 'email' === $do ) {
				if ( time() - (int) get_user_meta( $uid, 'fika_link_sent', true ) >= 2 * MINUTE_IN_SECONDS ) {
					fika_send_confirm( $uid );
				}
				return array( 'next' => 'email', 'email' => $u->user_email, 'ticket' => fika_code_token( $uid ) );
			}
			if ( ! function_exists( 'fika_phone_code_on' ) || ! fika_phone_code_on() ) {
				return array( 'next' => 'email', 'email' => $u->user_email, 'ticket' => fika_code_token( $uid ) );
			}
			if ( 'phone' === $do ) {
				$raw = sanitize_text_field( (string) $req->get_param( 'phone' ) );
				$to  = fika_wa_to( $raw );
				if ( ! $to ) {
					return fika_app_code_reply( $uid, 'phone' );
				}
				$r = fika_wa_code_send( 'acct|' . $uid, $to );
				if ( $r['ok'] ) {
					foreach ( array( 'billing_phone', 'shipping_phone', '_wc_other/fika/phone' ) as $k ) {
						update_user_meta( $uid, $k, $raw ); // the number that received the code becomes the account's phone
					}
				}
				return fika_app_code_reply( $uid, fika_app_send_state( $r ) );
			}
			if ( 'send' === $do ) {
				return fika_app_code_reply( $uid, fika_app_send_state( fika_code_send_user( $uid ) ) );
			}
			$c = fika_wa_code_check( 'acct|' . $uid, sanitize_text_field( (string) $req->get_param( 'code' ) ) );
			if ( 'ok' !== $c['r'] ) {
				return fika_app_code_reply( $uid, $c['r'] );
			}
			$n = fika_link_past_orders_phone( $uid, $c['to'] );
			do_action( 'wp_login', $u->user_login, $u );
			return fika_app_signed_in( $uid, $n );
		},
	) );

	// log in: WordPress's own (the shop's limits and the "confirm first" rule apply)
	register_rest_route( 'fika/v1', '/app/login', array(
		'methods'             => 'POST',
		'permission_callback' => $open,
		'callback'            => function ( WP_REST_Request $req ) {
			$email = sanitize_text_field( (string) $req->get_param( 'email' ) );
			$pass  = (string) $req->get_param( 'password' );
			if ( '' === $email || '' === $pass ) {
				return fika_app_error( 'fika_app_empty', 'Please enter your email and password.' );
			}
			$u = wp_authenticate( $email, $pass );
			if ( is_wp_error( $u ) ) {
				if ( in_array( 'fika_unconfirmed', $u->get_error_codes(), true ) ) {
					// the password was right (the rule only runs after it): the same next step as the website
					$who = get_user_by( 'email', $email );
					$who = $who ? $who : get_user_by( 'login', $email );
					if ( $who && wp_check_password( $pass, $who->user_pass, $who->ID ) ) {
						if ( function_exists( 'fika_phone_code_on' ) && fika_phone_code_on() ) {
							return fika_app_code_reply( $who->ID, 'none' ) + array( 'first' => true );
						}
						return array( 'next' => 'email', 'email' => $who->user_email, 'ticket' => fika_code_token( $who->ID ) );
					}
				}
				return fika_app_error( $u->get_error_code(), $u->get_error_message(), 403 );
			}
			if ( ! fika_app_customer( $u ) ) {
				return fika_app_error( 'fika_app_staff', 'Shop staff accounts sign in on the website, not in the app.', 403 );
			}
			do_action( 'wp_login', $u->user_login, $u );
			return fika_app_signed_in( $u->ID );
		},
	) );

	register_rest_route( 'fika/v1', '/app/logout', array(
		'methods'             => 'POST',
		'permission_callback' => $open,
		'callback'            => function () {
			if ( ! empty( $_SERVER['HTTP_X_FIKA_APP'] ) ) {
				fika_app_key_user( sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FIKA_APP'] ) ), true );
			}
			return array( 'next' => 'out' );
		},
	) );

	register_rest_route( 'fika/v1', '/app/me', array(
		'methods'             => 'POST',
		'permission_callback' => $signed,
		'callback'            => function () {
			return fika_app_profile( get_current_user_id() );
		},
	) );

	register_rest_route( 'fika/v1', '/app/orders', array(
		'methods'             => 'POST',
		'permission_callback' => $signed,
		'callback'            => function () {
			$out = array();
			foreach ( wc_get_orders( array( 'customer_id' => get_current_user_id(), 'type' => 'shop_order', 'status' => array_keys( wc_get_order_statuses() ), 'limit' => 20, 'orderby' => 'date', 'order' => 'DESC' ) ) as $o ) {
				$items = array();
				foreach ( $o->get_items() as $it ) {
					$items[] = array( 'name' => $it->get_name(), 'qty' => (int) $it->get_quantity() );
				}
				$out[] = array(
					'number' => (string) $o->get_order_number(),
					'date'   => $o->get_date_created() ? wp_date( 'j M Y', $o->get_date_created()->getTimestamp() ) : '',
					'status' => wc_get_order_status_name( $o->get_status() ),
					'total'  => html_entity_decode( wp_strip_all_tags( wc_price( $o->get_total(), array( 'currency' => $o->get_currency() ) ) ), ENT_QUOTES, 'UTF-8' ),
					'items'  => $items,
				);
			}
			return $out;
		},
	) );

	// Fika Club: the lane, saved rewards and what a bag can unlock
	register_rest_route( 'fika/v1', '/app/club', array(
		'methods'             => 'POST',
		'permission_callback' => $signed,
		'callback'            => function () {
			return fika_app_club();
		},
	) );
	// tap a gift the delivered orders reach: the website's own claim
	register_rest_route( 'fika/v1', '/app/club/claim', array(
		'methods'             => 'POST',
		'permission_callback' => $signed,
		'callback'            => function ( WP_REST_Request $req ) {
			return fika_app_club_call( '/fika/v1/swim-claim', array( 'lap' => (int) $req->get_param( 'lap' ), 'g' => (int) $req->get_param( 'g' ) ) );
		},
	) );
	// the mystery wheel: the website's own spin (the shop picks the candy)
	register_rest_route( 'fika/v1', '/app/club/spin', array(
		'methods'             => 'POST',
		'permission_callback' => $signed,
		'callback'            => function ( WP_REST_Request $req ) {
			return fika_app_club_call( '/fika/v1/taste-spin', array(
				'lap'    => (int) $req->get_param( 'lap' ),
				'g'      => (int) $req->get_param( 'g' ),
				'filter' => sanitize_key( (string) $req->get_param( 'filter' ) ),
				'bag'    => (int) $req->get_param( 'bag' ),
			) );
		},
	) );

	// a one-time link that opens a My account page in the app, signed in
	register_rest_route( 'fika/v1', '/app/web', array(
		'methods'             => 'POST',
		'permission_callback' => $signed,
		'callback'            => function ( WP_REST_Request $req ) {
			$path = '/' . trim( (string) $req->get_param( 'path' ), '/' ) . '/';
			if ( ! preg_match( '#^/my-account/([a-z0-9-]+/)?$#', $path ) ) {
				$path = '/my-account/';
			}
			$key = wp_generate_password( 32, false, false );
			set_transient( 'fika_app_web_' . hash( 'sha256', $key ), array( 'u' => get_current_user_id(), 'p' => $path ), 2 * MINUTE_IN_SECONDS );
			return array( 'url' => add_query_arg( 'fika-app-web', $key, home_url( '/' ) ) );
		},
	) );
} );

// the one-time link: sign the app's web page in and go to the page
add_action( 'init', function () {
	if ( empty( $_GET['fika-app-web'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	nocache_headers();
	$k   = 'fika_app_web_' . hash( 'sha256', sanitize_text_field( wp_unslash( $_GET['fika-app-web'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$rec = get_transient( $k );
	delete_transient( $k );
	$u = is_array( $rec ) ? get_userdata( (int) $rec['u'] ) : false;
	if ( ! $u || ! fika_app_customer( $u ) ) {
		wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
		exit;
	}
	if ( get_current_user_id() !== $u->ID ) {
		wp_clear_auth_cookie();
		wp_set_current_user( $u->ID );
		wp_set_auth_cookie( $u->ID, true );
	}
	wp_safe_redirect( home_url( $rec['p'] ) );
	exit;
}, 5 );
