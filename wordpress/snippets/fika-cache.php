<?php
/**
 * Fika: page caching (LiteSpeed Cache plugin).
 *
 * - The Hostinger theme marks every page "do not cache" on WooCommerce's cart_updated hook, which WooCommerce fires
 *   on every page for a new visitor, so nothing was ever cached. That one hook is removed; the theme's add-to-cart
 *   hooks stay. Signed-in visitors, the checkout, My account and the REST API are never cached (LiteSpeed defaults),
 *   and the shop pages load products, prices, stock and the bag in the browser, so a cached page is never stale.
 * - The whole cache is cleared when the header/footer patterns, a snippet, the Meta pixel settings or a product's
 *   "Max per order" change.
 *   Anything else: WP Admin top bar > LiteSpeed Cache > Purge All.
 * - EVERY VISITOR GETS THE SAME, RIGHT PAGE (owner, 29 Dec 2026: "we can not have instances like this happening").
 *   What went wrong: the Hostinger theme hides its own header and footer on our pages, except when a page is asked for
 *   as JSON (some robots do). On 29 Dec at 05:43 the home page was asked for that way, and that copy, with a second
 *   plain header and footer, was kept and shown to everyone until 21:50. Now:
 *   1. the theme's own header and footer are never printed on the shop's pages, however a page is asked for;
 *   2. a page asked for as JSON is answered but never kept (who asked is noted, see the route below);
 *   3. a page is only kept if it looks right (fika_page_fault): whole, nothing of the theme's header or footer, not
 *      WooCommerce's own catalogue, and on our own pages one Fika header and one Fika footer. An error page is never
 *      kept (LiteSpeed would for 10 minutes), nor "page not found" at the address of one of our own pages (an hour);
 *   4. every hour, with the snippet guard's scan, the shop opens its own pages as a visitor does. A faulty one: the page
 *      cache is cleared and the pages are looked at again two minutes later. Still faulty: an email to the site's admin
 *      address (fika-guard.php, at most one per 6 hours). Found and cleared: in the guard's log only.
 *   Status for shop managers: GET /wp-json/fika/v1/pages (?look=1 looks at the pages now).
 * Installed with the Code Snippets plugin. Source: wordpress/snippets/fika-cache.php
 */

add_action( 'init', function () {
	global $wp_filter;
	if ( empty( $wp_filter['woocommerce_cart_updated'] ) ) {
		return;
	}
	foreach ( $wp_filter['woocommerce_cart_updated']->callbacks as $prio => $cbs ) {
		foreach ( $cbs as $cb ) {
			$f = $cb['function'];
			if ( is_array( $f ) && is_object( $f[0] ) && 'Hostinger\AiTheme\Compatibility\LiteSpeedCache' === get_class( $f[0] ) ) {
				remove_action( 'woocommerce_cart_updated', $f, $prio );
			}
		}
	}
}, 20 );

function fika_cache_purge_all() {
	do_action( 'litespeed_purge_all', 'Fika: site part changed' );
}
add_action( 'save_post_wp_block', 'fika_cache_purge_all' );
add_action( 'update_option_fika_meta', 'fika_cache_purge_all' );
add_action( 'code_snippets/create_snippet', 'fika_cache_purge_all' );
add_action( 'code_snippets/update_snippet', 'fika_cache_purge_all' );
add_action( 'code_snippets/activate_snippet', 'fika_cache_purge_all' );
add_action( 'code_snippets/deactivate_snippet', 'fika_cache_purge_all' );
// a product's "Max per order" is written into the shop pages (the + button stops there): clear them when it changes
add_action( 'updated_post_meta', function ( $mid, $post_id, $key ) { if ( 'fika_max_g' === $key ) { fika_cache_purge_all(); } }, 10, 3 );
add_action( 'added_post_meta', function ( $mid, $post_id, $key ) { if ( 'fika_max_g' === $key ) { fika_cache_purge_all(); } }, 10, 3 );
add_action( 'deleted_post_meta', function ( $mids, $post_id, $key ) { if ( 'fika_max_g' === $key ) { fika_cache_purge_all(); } }, 10, 3 );

// ---------- every visitor gets the same, right page (1 to 4 at the top) ----------
// 1. the theme's own header and footer: every page of ours brings its own, so these never belong there. Must run last:
// WordPress's own filter at 10 (_wp_add_block_level_preset_styles) gives back null whatever was answered before it
add_filter( 'pre_render_block', function ( $pre, $block ) {
	if ( 'core/template-part' === ( $block['blockName'] ?? '' ) && ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST )
		&& preg_match( '/^(header|footer)/', (string) ( $block['attrs']['slug'] ?? '' ) ) ) {
		return '';
	}
	return $pre;
}, 999, 2 );

if ( ! function_exists( 'fika_page_fault' ) ) {
	// what is wrong with a page ('' = nothing). $own: one of our own pages (Fika header and footer), not My account
	function fika_page_fault( $html, $own = true ) {
		$html = (string) $html;
		if ( preg_match( '/<(?:header|footer|div)[^>]*\bclass="[^"]*\bsite-(?:header|footer)\b[^"]*wp-block-template-part/', $html ) ) {
			return "the theme's own header or footer shows";
		}
		if ( false === stripos( substr( $html, -6000 ), '</html>' ) ) {
			return 'the page is cut off';
		}
		if ( ! $own ) {
			return '';
		}
		if ( preg_match( '/<body[^>]*page-template-archive-product/', $html ) ) {
			return "WooCommerce's own catalogue shows instead of our page";
		}
		if ( 1 !== preg_match_all( '/<(?:div|header)[^>]*\bclass="(?:[^"]*\s)?fika-header(?:\s[^"]*)?"/', $html ) ) {
			return 'the Fika header is missing or there twice';
		}
		if ( 1 !== preg_match_all( '/<footer[^>]*\bclass="(?:[^"]*\s)?fika-footer(?:\s[^"]*)?"/', $html ) ) {
			return 'the Fika footer is missing or there twice';
		}
		return '';
	}
	function fika_page_path() {
		return (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH );
	}
	// the shop's pages; true = with the Fika header and footer (My account has its own bar)
	function fika_pages() {
		return array( '/' => true, '/mix-your-own/' => true, '/ready-mix/' => true, '/about-us/' => true, '/my-account/' => false );
	}
	// 4. the shop looks at its own pages as a visitor does (the kept copies, when there are any)
	function fika_pages_look() {
		$seen = array();
		foreach ( fika_pages() as $p => $own ) {
			$r = wp_remote_get( home_url( $p ), array( 'timeout' => 20, 'redirection' => 0, 'user-agent' => 'Mozilla/5.0 (compatible; Fika page watch)', 'headers' => array( 'Accept' => 'text/html' ) ) );
			$c = is_wp_error( $r ) ? 0 : (int) wp_remote_retrieve_response_code( $r );
			if ( 200 === $c ) {
				$seen[ $p ] = fika_page_fault( wp_remote_retrieve_body( $r ), $own );
			} elseif ( $c >= 500 || 404 === $c ) {
				$seen[ $p ] = 'it answers with error ' . $c;
			} else {
				$seen[ $p ] = null; // no answer, or the host's "checking your browser" page: says nothing about ours
			}
		}
		update_option( 'fika_pages_seen', array( 'at' => time(), 'pages' => $seen ), false );
		return array_filter( $seen );
	}
	function fika_pages_say( $bad ) {
		return implode( '; ', array_map( function ( $p, $w ) { return $p . ' (' . $w . ')'; }, array_keys( $bad ), $bad ) );
	}
}
// 2. asked for as JSON: answered, never kept; who asked is noted (the last ten, at most one an hour)
add_action( 'template_redirect', function () {
	if ( wp_doing_ajax() || ! function_exists( 'wp_is_json_request' ) || ! wp_is_json_request() ) {
		return;
	}
	do_action( 'litespeed_control_set_nocache', 'fika: asked for as JSON' );
	$who = substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ), 0, 160 );
	if ( false !== strpos( $who, 'Fika site check' ) || get_transient( 'fika_json_noted' ) ) { // our own nightly test is not news
		return;
	}
	set_transient( 'fika_json_noted', 1, HOUR_IN_SECONDS );
	$l = get_option( 'fika_json_seen', array() );
	$l = is_array( $l ) ? $l : array();
	array_unshift( $l, array( 'at' => time(), 'page' => fika_page_path(), 'who' => $who ) );
	update_option( 'fika_json_seen', array_slice( $l, 0, 10 ), false );
}, 0 );
// 3. just before the page cache decides what to keep (at shutdown, 0): no error page, and only a page that looks right
add_action( 'shutdown', function () {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || headers_sent() ) {
		return;
	}
	$code = (int) http_response_code();
	if ( $code >= 500 ) { // at any address, the app's and the bag's data included
		do_action( 'litespeed_control_set_nocache', 'fika: error ' . $code );
	}
	if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! did_action( 'template_redirect' ) ) {
		return;
	}
	$html = (string) ob_get_contents();
	if ( $code < 500 && false === stripos( substr( $html, 0, 2000 ), '<html' ) ) {
		return; // a redirect, a feed or a file
	}
	$ours = array_filter( fika_pages() );
	if ( $code >= 500 ) {
		$why = 'error ' . $code;
	} elseif ( is_404() && isset( $ours[ trailingslashit( fika_page_path() ) ] ) ) {
		$why = 'it answers "page not found"';
	} else {
		$why = fika_page_fault( $html, is_front_page() || is_404() || is_page( array_filter( array_map( function ( $p ) { return trim( $p, '/' ); }, array_keys( $ours ) ) ) ) );
	}
	if ( '' === $why ) {
		return;
	}
	do_action( 'litespeed_control_set_nocache', 'fika: ' . $why );
	if ( function_exists( 'fika_guard_log' ) && ! get_transient( 'fika_page_not_kept' ) ) { // noted once an hour
		set_transient( 'fika_page_not_kept', 1, HOUR_IN_SECONDS );
		fika_guard_log( 'faulty page made, not kept: ' . fika_page_path() . ' (' . $why . ')' );
	}
}, -5 );
add_action( 'fika_guard_hourly', function () {
	$bad = fika_pages_look();
	if ( ! $bad ) {
		return;
	}
	if ( function_exists( 'fika_guard_log' ) ) {
		fika_guard_log( 'faulty page found, page cache cleared: ' . fika_pages_say( $bad ) );
	}
	fika_cache_purge_all();
	wp_remote_get( home_url( '/my-account/' ), array( 'timeout' => 20 ) ); // from a background job the clearing waits for the next page made by PHP: make one
	if ( ! wp_next_scheduled( 'fika_pages_again' ) ) {
		wp_schedule_single_event( time() + 120, 'fika_pages_again' );
	}
}, 20 );
add_action( 'fika_pages_again', function () {
	$bad = fika_pages_look();
	if ( ! function_exists( 'fika_guard_log' ) ) {
		return;
	}
	if ( ! $bad ) {
		fika_guard_log( 'pages looked at again after clearing: all right' );
		return;
	}
	fika_guard_log( 'faulty page, still there after clearing: ' . fika_pages_say( $bad ) );
	fika_guard_alert( 'pages', 'A page of the shop does not look right', "The shop looked at its own pages and found a fault. Clearing the saved pages did not fix it:\n" . fika_pages_say( $bad ) );
} );
add_action( 'rest_api_init', function () {
	register_rest_route( 'fika/v1', '/pages', array(
		'methods'             => 'GET',
		'permission_callback' => function () { return current_user_can( 'manage_woocommerce' ); },
		'callback'            => function ( $req ) {
			if ( $req->get_param( 'look' ) ) {
				fika_pages_look();
			}
			return array( 'seen' => get_option( 'fika_pages_seen', null ), 'asked_as_json' => get_option( 'fika_json_seen', array() ), 'now' => time() );
		},
	) );
} );
