<?php
/**
 * Fika: 6-digit codes sent on WhatsApp, so customers confirm their account without leaving the page for their email
 * (owner, 17 Dec 2026: "i want them to receive a message on the phone with the code").
 * - Sent with Meta's WhatsApp Cloud API as an "authentication" template (the code, and a "Copy code" button).
 * - Settings: WooCommerce > WhatsApp codes (phone number ID, access token, template name and language, the switch,
 *   and "Send a test code"). The token is typed there by the owner; it is never shown again or written anywhere else.
 * - While it is off or not set up, nothing changes: accounts are confirmed by email as before (fika-accounts.php,
 *   fika-club.php ask fika_wa_ready()).
 * - Codes: 6 digits, kept hashed, 10 minutes, 5 tries. One message per 60 s and 5 per hour for the same account or
 *   number, 15 per hour per visitor. Each send is counted before it goes out and is never repeated by itself.
 * Installed with the Code Snippets plugin. Source: wordpress/snippets/fika-wa-codes.php
 */

if ( ! function_exists( 'fika_wa_ready' ) ) {
	function fika_wa_opt() {
		$o = get_option( 'fika_wa', array() );
		return wp_parse_args( is_array( $o ) ? $o : array(), array( 'on' => 0, 'phone_id' => '', 'template' => 'fika_code', 'lang' => 'en', 'button' => 1, 'version' => 'v23.0' ) );
	}
	// switched on and set up
	function fika_wa_ready() {
		$o = fika_wa_opt();
		return ! empty( $o['on'] ) && '' !== $o['phone_id'] && '' !== $o['template'] && '' !== (string) get_option( 'fika_wa_token', '' );
	}
	// a phone number as WhatsApp wants it (country code, digits only), or '' when it cannot be one.
	// Lebanese numbers are typed many ways: 03 123 456, 3123456, 70 123 456, +961 70 123 456, 00961 3 123456.
	function fika_wa_to( $raw ) {
		$raw = trim( (string) $raw );
		$d   = preg_replace( '/\D+/', '', $raw );
		if ( 0 === strpos( $d, '00' ) ) {
			$d = substr( $d, 2 );
		} elseif ( '' === $d ) {
			return '';
		}
		if ( 0 === strpos( $d, '961' ) && strlen( $d ) >= 10 ) {
			$d = '961' . ltrim( substr( $d, 3 ), '0' );
		} elseif ( '+' !== substr( $raw, 0, 1 ) && 0 === strpos( $d, '0' ) && strlen( $d ) <= 9 ) {
			$d = '961' . substr( $d, 1 );
		} elseif ( '+' !== substr( $raw, 0, 1 ) && strlen( $d ) >= 7 && strlen( $d ) <= 8 ) {
			$d = '961' . $d;
		}
		return ( strlen( $d ) >= 10 && strlen( $d ) <= 15 ) ? $d : '';
	}
	// the number as people read it: +961 3 123 456 / +961 70 123 456
	function fika_wa_show( $to ) {
		if ( preg_match( '/^961(3|[0-9]{2})(\d{3})(\d{3})$/', $to, $m ) && ( 7 === strlen( $m[1] . $m[2] . $m[3] ) || 8 === strlen( $m[1] . $m[2] . $m[3] ) ) ) {
			return '+961 ' . $m[1] . ' ' . $m[2] . ' ' . $m[3];
		}
		return '+' . $to;
	}
	function fika_wa_hash( $scope, $code ) {
		return hash_hmac( 'sha256', $scope . '|' . $code, wp_salt( 'auth' ) );
	}
	// a fresh code for $scope (an account, or an email at checkout), sent to $to.
	// Returns array( 'ok' => bool, 'wait' => seconds, 'error' => text for the customer ).
	function fika_wa_code_send( $scope, $to ) {
		if ( ! fika_wa_ready() ) {
			return array( 'ok' => false, 'error' => 'Codes on WhatsApp are not available right now.' );
		}
		if ( '' === $to ) {
			return array( 'ok' => false, 'error' => 'Please check your phone number: we could not read it.' );
		}
		$k   = 'fika_wa_' . md5( $scope );
		$kp  = 'fika_wa_n_' . md5( $to );
		$now = time();
		$rec = get_transient( $k );
		$rec = is_array( $rec ) ? $rec : array();
		$cut = function ( $list ) use ( $now ) {
			return array_values( array_filter( (array) $list, function ( $t ) use ( $now ) { return $t > $now - HOUR_IN_SECONDS; } ) );
		};
		$sent  = $cut( isset( $rec['sent'] ) ? $rec['sent'] : array() );
		$sentn = $cut( get_transient( $kp ) );
		// a minute between codes to the same number (a corrected number can have its code straight away)
		$same  = isset( $rec['to'] ) && $rec['to'] === $to;
		$last  = max( $same && $sent ? end( $sent ) : 0, $sentn ? end( $sentn ) : 0 );
		if ( $last > $now - 60 ) {
			return array( 'ok' => false, 'wait' => 60 - ( $now - $last ), 'error' => 'We just sent a code. You can ask for a new one in a minute.' );
		}
		if ( count( $sent ) >= 5 || count( $sentn ) >= 5 ) {
			return array( 'ok' => false, 'error' => 'Too many codes asked for. Please try again in an hour.' );
		}
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ki = 'fika_wa_ip_' . md5( $ip );
		$ni = (int) get_transient( $ki );
		if ( $ni >= 15 ) {
			return array( 'ok' => false, 'error' => 'Too many codes asked for. Please try again in an hour.' );
		}
		$code = (string) random_int( 100000, 999999 );
		// counted and stored before it goes out: a send that fails or is cut off is not sent again by itself
		$sent[]  = $now;
		$sentn[] = $now;
		set_transient( $k, array( 'h' => fika_wa_hash( $scope, $code ), 'to' => $to, 'exp' => $now + 10 * MINUTE_IN_SECONDS, 'tries' => 0, 'sent' => $sent ), HOUR_IN_SECONDS );
		set_transient( $kp, $sentn, HOUR_IN_SECONDS );
		set_transient( $ki, $ni + 1, HOUR_IN_SECONDS );
		$ok = fika_wa_deliver( $to, $code );
		if ( ! $ok ) {
			// not delivered: that code can never be used (the count above stays)
			set_transient( $k, array( 'h' => '', 'to' => $to, 'exp' => 0, 'tries' => 5, 'sent' => $sent ), HOUR_IN_SECONDS );
		}
		return $ok ? array( 'ok' => true, 'to' => $to ) : array( 'ok' => false, 'error' => 'We could not send the code to this number on WhatsApp. Please check the number.' );
	}
	// check a code: 'ok', 'bad' (with tries left), 'expired' or 'none'. A right code works once.
	function fika_wa_code_check( $scope, $code, $to = '' ) {
		$k   = 'fika_wa_' . md5( $scope );
		$rec = get_transient( $k );
		$code = preg_replace( '/\D+/', '', (string) $code );
		if ( ! is_array( $rec ) || empty( $rec['h'] ) ) {
			return array( 'r' => 'none' );
		}
		if ( (int) $rec['exp'] < time() || (int) $rec['tries'] >= 5 || ( '' !== $to && $to !== $rec['to'] ) ) {
			return array( 'r' => 'expired' );
		}
		if ( ! hash_equals( $rec['h'], fika_wa_hash( $scope, $code ) ) ) {
			$rec['tries'] = (int) $rec['tries'] + 1;
			set_transient( $k, $rec, HOUR_IN_SECONDS );
			return array( 'r' => $rec['tries'] >= 5 ? 'expired' : 'bad', 'left' => 5 - $rec['tries'] );
		}
		$rec['h'] = '';
		set_transient( $k, $rec, HOUR_IN_SECONDS );
		return array( 'r' => 'ok', 'to' => $rec['to'] );
	}
	// the number a code for $scope went to, while it is still good
	function fika_wa_code_to( $scope ) {
		$rec = get_transient( 'fika_wa_' . md5( $scope ) );
		return ( is_array( $rec ) && ! empty( $rec['h'] ) && (int) $rec['exp'] > time() ) ? (string) $rec['to'] : '';
	}
	// the WhatsApp message itself
	function fika_wa_deliver( $to, $code ) {
		$o    = fika_wa_opt();
		$comp = array( array( 'type' => 'body', 'parameters' => array( array( 'type' => 'text', 'text' => $code ) ) ) );
		if ( ! empty( $o['button'] ) ) {
			$comp[] = array( 'type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => array( array( 'type' => 'text', 'text' => $code ) ) );
		}
		$res = wp_remote_post( 'https://graph.facebook.com/' . rawurlencode( $o['version'] ) . '/' . rawurlencode( $o['phone_id'] ) . '/messages', array(
			'timeout' => 15,
			'headers' => array( 'Authorization' => 'Bearer ' . get_option( 'fika_wa_token', '' ), 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode( array(
				'messaging_product' => 'whatsapp',
				'to'                => $to,
				'type'              => 'template',
				'template'          => array( 'name' => $o['template'], 'language' => array( 'code' => $o['lang'] ), 'components' => $comp ),
			) ),
		) );
		$st  = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
		$ok  = $st >= 200 && $st < 300;
		$log = get_option( 'fika_wa_log', array() );
		$log = is_array( $log ) ? $log : array();
		$err = '';
		if ( ! $ok ) {
			$j   = is_wp_error( $res ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
			$err = is_wp_error( $res ) ? $res->get_error_message() : ( isset( $j['error']['message'] ) ? $j['error']['message'] : 'HTTP ' . $st );
		}
		// for the settings page: when, the last 4 digits of the number, and what Meta said (never the code)
		array_unshift( $log, array( 't' => time(), 'n' => substr( $to, -4 ), 'ok' => $ok, 'e' => substr( (string) $err, 0, 300 ) ) );
		update_option( 'fika_wa_log', array_slice( $log, 0, 20 ), false );
		return $ok;
	}
}

// ---------- read-only status for shop managers: setup flags and recent results (never the token or a code) ----------
add_action( 'rest_api_init', function () {
	// the on/off switch, as on the settings page: POST { on: 1 | 0 } (shop managers only)
	register_rest_route( 'fika/v1', '/wa-switch', array(
		'methods'             => 'POST',
		'permission_callback' => function () { return current_user_can( 'manage_woocommerce' ); },
		'callback'            => function ( $req ) {
			$o       = fika_wa_opt();
			$o['on'] = $req->get_param( 'on' ) ? 1 : 0;
			update_option( 'fika_wa', $o, false );
			return array( 'on' => $o['on'], 'ready' => fika_wa_ready() );
		},
	) );
	register_rest_route( 'fika/v1', '/wa-status', array(
		'methods'             => 'GET',
		'permission_callback' => function () { return current_user_can( 'manage_woocommerce' ); },
		'callback'            => function ( $req ) {
			$o   = fika_wa_opt();
			$log = get_option( 'fika_wa_log', array() );
			$meta = null;
			// ?meta=1: ask Meta (read only) about the sending number; nothing is sent
			if ( $req->get_param( 'meta' ) && '' !== $o['phone_id'] ) {
				$res  = wp_remote_get( 'https://graph.facebook.com/' . rawurlencode( $o['version'] ) . '/' . rawurlencode( $o['phone_id'] ) . '?fields=display_phone_number,verified_name,status,code_verification_status,quality_rating,platform_type,name_status,messaging_limit_tier,account_mode', array(
					'timeout' => 15,
					'headers' => array( 'Authorization' => 'Bearer ' . get_option( 'fika_wa_token', '' ) ),
				) );
				$meta = is_wp_error( $res ) ? array( 'error' => $res->get_error_message() ) : json_decode( wp_remote_retrieve_body( $res ), true );
			}
			return array(
				'meta'     => $meta,
				'on'       => ! empty( $o['on'] ),
				'ready'    => fika_wa_ready(),
				'phone_id' => '' !== $o['phone_id'],
				'token'    => '' !== (string) get_option( 'fika_wa_token', '' ),
				'template' => $o['template'],
				'lang'     => $o['lang'],
				'button'   => ! empty( $o['button'] ),
				'version'  => $o['version'],
				'log'      => is_array( $log ) ? array_map( function ( $l ) {
					return array( 'when' => wp_date( 'j M, H:i', (int) $l['t'] ), 'n' => $l['n'], 'ok' => (bool) $l['ok'], 'e' => $l['e'] );
				}, $log ) : array(),
			);
		},
	) );
} );

// ---------- WooCommerce > WhatsApp codes ----------
add_action( 'admin_menu', function () {
	add_submenu_page( 'woocommerce', 'WhatsApp codes', 'WhatsApp codes', 'manage_woocommerce', 'fika-wa-codes', function () {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$note = '';
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && check_admin_referer( 'fika_wa_save' ) ) {
			$o = fika_wa_opt();
			if ( isset( $_POST['save'] ) ) {
				$o['on']       = empty( $_POST['on'] ) ? 0 : 1;
				$o['phone_id'] = preg_replace( '/\D+/', '', wp_unslash( $_POST['phone_id'] ?? '' ) );
				$o['template'] = sanitize_key( wp_unslash( $_POST['template'] ?? '' ) );
				$o['lang']     = preg_replace( '/[^A-Za-z_]/', '', wp_unslash( $_POST['lang'] ?? 'en' ) );
				$o['button']   = empty( $_POST['button'] ) ? 0 : 1;
				$o['version']  = preg_match( '/^v\d+\.\d+$/', wp_unslash( $_POST['version'] ?? '' ) ) ? wp_unslash( $_POST['version'] ) : 'v23.0';
				update_option( 'fika_wa', $o, false );
				$tok = trim( (string) wp_unslash( $_POST['token'] ?? '' ) );
				if ( '' !== $tok ) {
					update_option( 'fika_wa_token', $tok, false );
				}
				$note = 'Saved.';
			} elseif ( isset( $_POST['test'] ) ) {
				$to = fika_wa_to( wp_unslash( $_POST['test_to'] ?? '' ) );
				if ( ! $to ) {
					$note = 'Please type a phone number for the test.';
				} elseif ( '' === $o['phone_id'] || '' === (string) get_option( 'fika_wa_token', '' ) ) {
					$note = 'Save the phone number ID and the access token first.';
				} else {
					// a test works while the switch is off too: customers see nothing until it is on
					$ok = fika_wa_deliver( $to, (string) random_int( 100000, 999999 ) );
					$note = $ok ? 'Test code sent to ' . fika_wa_show( $to ) . '. Check WhatsApp on that phone.' : 'WhatsApp did not accept the test. See the last line under "Recent messages".';
				}
			}
		}
		$o   = fika_wa_opt();
		$has = '' !== (string) get_option( 'fika_wa_token', '' );
		$log = get_option( 'fika_wa_log', array() );
		echo '<div class="wrap"><h1>WhatsApp codes</h1>';
		if ( $note ) {
			echo '<div class="notice notice-info"><p>' . esc_html( $note ) . '</p></div>';
		}
		echo '<p style="max-width:720px">When this is on, new accounts are confirmed with a 6-digit code sent on WhatsApp to the phone number they type, instead of a link by email. The checkout&rsquo;s &ldquo;Create a Fika Club account&rdquo; box works the same way. While it is off, everything stays as it is (email).</p>';
		echo '<form method="post">';
		wp_nonce_field( 'fika_wa_save' );
		echo '<table class="form-table" role="presentation">';
		echo '<tr><th>Switch</th><td><label><input type="checkbox" name="on" value="1"' . checked( ! empty( $o['on'] ), true, false ) . '> Customers get their code on WhatsApp</label>'
			. ( ! empty( $o['on'] ) && ! fika_wa_ready() ? '<p style="color:#b32d2e">On, but not set up yet: customers still get emails.</p>' : '' ) . '</td></tr>';
		echo '<tr><th><label for="fwa1">Phone number ID</label></th><td><input id="fwa1" class="regular-text" name="phone_id" value="' . esc_attr( $o['phone_id'] ) . '"><p class="description">Meta: WhatsApp Manager &gt; API Setup (a long number, not the phone number itself).</p></td></tr>';
		echo '<tr><th><label for="fwa2">Access token</label></th><td><input id="fwa2" class="regular-text" type="password" name="token" value="" autocomplete="new-password" placeholder="' . ( $has ? 'Saved (type a new one to replace it)' : 'Paste the permanent token' ) . '"><p class="description">A permanent token from a system user in Meta Business settings, with the whatsapp_business_messaging permission. It is kept here only.</p></td></tr>';
		echo '<tr><th><label for="fwa3">Template name</label></th><td><input id="fwa3" name="template" value="' . esc_attr( $o['template'] ) . '"> <label>Language <input name="lang" size="6" value="' . esc_attr( $o['lang'] ) . '"></label><p class="description">The approved Authentication template.</p></td></tr>';
		echo '<tr><th>Copy code button</th><td><label><input type="checkbox" name="button" value="1"' . checked( ! empty( $o['button'] ), true, false ) . '> The template has a &ldquo;Copy code&rdquo; button</label></td></tr>';
		echo '<tr><th><label for="fwa4">API version</label></th><td><input id="fwa4" name="version" size="8" value="' . esc_attr( $o['version'] ) . '"></td></tr>';
		echo '</table><p><button class="button button-primary" name="save" value="1">Save</button></p>';
		echo '<h2>Send a test code</h2><p><input name="test_to" placeholder="e.g. 03 123 456" class="regular-text"> <button class="button" name="test" value="1">Send a test code</button></p>';
		echo '</form>';
		if ( is_array( $log ) && $log ) {
			echo '<h2>Recent messages</h2><table class="widefat striped" style="max-width:720px"><thead><tr><th>When</th><th>Number</th><th>Result</th></tr></thead><tbody>';
			foreach ( $log as $l ) {
				echo '<tr><td>' . esc_html( wp_date( 'j M, H:i', (int) $l['t'] ) ) . '</td><td>&hellip;' . esc_html( $l['n'] ) . '</td><td>' . ( $l['ok'] ? 'Sent' : esc_html( 'Not sent: ' . $l['e'] ) ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div>';
	} );
}, 60 );
