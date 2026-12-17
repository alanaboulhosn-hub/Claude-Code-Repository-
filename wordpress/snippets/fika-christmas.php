<?php
/**
 * Fika: Christmas look. A warm, cosy Swedish Christmas over the normal site: cream paper, pine green, cranberry and
 * candle gold, snow, fairy lights, Santa hats, a gift card on the home page, a snowy village in the footer and a
 * candy cane cursor (the Christmas calendar was taken out on 15 Dec 2026). Colours and decorations only: every page, button and checkout step works exactly as before.
 * - Installed switched off. One click on "Christmas look" in the WP admin top bar switches it on (option fika_xm_on),
 *   another click switches it off again. Deactivating the snippet removes it completely; the site underneath is never
 *   changed.
 * - GET /wp-json/fika/v1/christmas (shop admins): whether it is on and the version installed.
 * - The page cache (LiteSpeed) is cleared at each click, so no visitor gets a stale look.
 * - Private preview while it is off: any shop page with ?fika_xm_preview=<FIKA_XM_PREVIEW_KEY> shows the look to
 *   whoever opens that link (no login needed), nobody else; links on the page keep the key, a small note says so.
 *   The link also leaves a cookie for that browser's session, so the bag, checkout and account pages (never cached)
 *   keep the look even when a script sends the shopper there without the key; ?fika_xm_preview=off ends it.
 *   Pages shown through the cookie are never cached.
 * - Emails to customers get a Christmas look too, but only while it is on for everyone (not with the preview link):
 *   colours, red logo with the Santa hat, pine footer, "God Jul!", a 🎄 in some subjects (see the end of this file).
 * - Built from wordpress/snippets/fika-christmas.css, fika-christmas.js and fika-christmas-emails.php by
 *   build-christmas.py (edit those, rebuild). Gift cards: fika-christmas-giftcards.php, built in at the end.
 * Installed with the Code Snippets plugin. Source: wordpress/snippets/fika-christmas.php
 */

if ( ! defined( 'FIKA_XM_VERSION' ) ) {
	define( 'FIKA_XM_VERSION', '5160e77340' );
}
if ( ! defined( 'FIKA_XM_PREVIEW_KEY' ) ) {
	define( 'FIKA_XM_PREVIEW_KEY', '7c2e94b1d8' ); // ?fika_xm_preview=<key>: the look for whoever opens that link only
}

if ( ! function_exists( 'fika_xm_on' ) ) {
	// the private preview link: the look on that page for whoever opens it (links on the page keep the key)
	function fika_xm_preview_key() {
		return isset( $_GET['fika_xm_preview'] ) && is_string( $_GET['fika_xm_preview'] ) && hash_equals( FIKA_XM_PREVIEW_KEY, $_GET['fika_xm_preview'] ); // phpcs:ignore WordPress.Security.NonceVerification
	}
	// the preview cookie counts only on the bag, checkout, account and gift card pages, which are then never cached
	function fika_xm_preview_cookie() {
		return isset( $_COOKIE['fika_xm_preview'] ) && is_string( $_COOKIE['fika_xm_preview'] ) && hash_equals( FIKA_XM_PREVIEW_KEY, $_COOKIE['fika_xm_preview'] )
			&& function_exists( 'is_checkout' ) && did_action( 'wp' ) && ( is_checkout() || is_cart() || is_account_page() || ! empty( $GLOBALS['fika_gc_page'] ) );
	}
	function fika_xm_preview() {
		return ! is_admin() && ( fika_xm_preview_key() || fika_xm_preview_cookie() );
	}
	function fika_xm_on() {
		return ! is_admin() && ( get_option( 'fika_xm_on' ) || fika_xm_preview() );
	}
}

// the preview link leaves a cookie for this browser's session (?fika_xm_preview=off removes it)
add_action( 'init', function () {
	if ( is_admin() || headers_sent() || ! isset( $_GET['fika_xm_preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	if ( 'off' === $_GET['fika_xm_preview'] ) { // phpcs:ignore WordPress.Security.NonceVerification
		setcookie( 'fika_xm_preview', '', time() - 3600, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
	} elseif ( fika_xm_preview_key() && ! fika_xm_preview_cookie() ) {
		setcookie( 'fika_xm_preview', FIKA_XM_PREVIEW_KEY, 0, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
	}
} );
// a page shown through the cookie (no key in its address) is never cached, so nobody else can be served it
add_action( 'template_redirect', function () {
	if ( is_admin() || get_option( 'fika_xm_on' ) || fika_xm_preview_key() || ! fika_xm_preview_cookie() ) {
		return;
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	do_action( 'litespeed_control_set_nocache', 'fika christmas preview' );
	nocache_headers();
}, 0 );

// the preview link: links on the page keep the key, and a small note says it is a preview
add_action( 'wp_footer', function () {
	if ( ! fika_xm_preview() || get_option( 'fika_xm_on' ) ) {
		return;
	}
	echo '<script>(function () { var k = ' . wp_json_encode( FIKA_XM_PREVIEW_KEY ) . '; document.addEventListener("click", function (e) { var a = e.target.closest ? e.target.closest("a[href]") : null; if (!a || a.host !== location.host || /\/wp-(admin|login)/.test(a.pathname)) return; try { var u = new URL(a.href); if (u.searchParams.get("fika_xm_preview") !== k) { u.searchParams.set("fika_xm_preview", k); a.href = u.toString(); } } catch (x) {} }, true); })();</script>' . "\n";
	echo '<div id="xmPvNote" style="position:fixed;left:50%;bottom:10px;transform:translateX(-50%);white-space:nowrap;z-index:2147483000;background:#123d2c;color:#fbf4e8;border:1px solid #d6a03e;border-radius:999px;padding:6px 12px;font:600 12px/1.2 Outfit,Arial,sans-serif;pointer-events:none">Preview of the Christmas look: only this link shows it</div>' . "\n";
}, 99 );

// the switch in the admin top bar (shop admins only)
add_action( 'admin_bar_menu', function ( $bar ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$off = ! get_option( 'fika_xm_on' );
	$bar->add_node( array(
		'id'    => 'fika-xm',
		'title' => $off ? '&#127876; Christmas look: off (click to switch on)' : '&#127876; Christmas look: on (click to switch off)',
		'href'  => wp_nonce_url( admin_url( 'admin-post.php?action=fika_xm_toggle' ), 'fika_xm_toggle' ),
	) );
}, 100 );
add_action( 'admin_post_fika_xm_toggle', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	check_admin_referer( 'fika_xm_toggle' );
	$on = get_option( 'fika_xm_on' ) ? 0 : 1;
	update_option( 'fika_xm_on', $on, false );
	if ( $on ) {
		update_option( 'fika_xm_live', FIKA_XM_VERSION, false );
	}
	do_action( 'litespeed_purge_all' );
	if ( function_exists( 'fika_cache_purge_all' ) ) {
		fika_cache_purge_all();
	}
	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : home_url( '/' ) );
	exit;
} );

// while it is on: clear the page cache once if the look itself was updated
add_action( 'init', function () {
	if ( ! get_option( 'fika_xm_on' ) || get_option( 'fika_xm_live' ) === FIKA_XM_VERSION ) {
		return;
	}
	update_option( 'fika_xm_live', FIKA_XM_VERSION, false );
	do_action( 'litespeed_purge_all' );
} );

add_action( 'rest_api_init', function () {
	register_rest_route( 'fika/v1', '/christmas', array(
		'methods'             => 'GET',
		'permission_callback' => function () { return current_user_can( 'manage_options' ); },
		'callback'            => function () {
			return array( 'on' => (bool) get_option( 'fika_xm_on' ), 'version' => FIKA_XM_VERSION );
		},
	) );
} );

add_filter( 'body_class', function ( $classes ) {
	if ( fika_xm_on() ) {
		$classes[] = 'fika-xm';
	}
	return $classes;
} );

add_action( 'wp_head', function () {
	if ( ! fika_xm_on() ) {
		return;
	}
	echo "<style id=\"fika-xm\">\n" . <<<'FIKA_XM_CSS'
/* Generated by christmas_recolour.py from the pop-ups' own styles: the same selectors, Christmas colours only. */
/* fika-signup-nudge */
body.fika-xm .fk-cloud { background: var(--xm-paper) !important; box-shadow: 0 16px 44px rgba(18, 61, 44, .20) !important; color: var(--xm-ink) !important; }
body.fika-xm .fk-cloud .fkc-x { background: var(--xm-cream-2) !important; color: var(--xm-pine) !important; }
body.fika-xm .fk-cloud .fkc-x:hover { background: var(--xm-cream-2) !important; }
body.fika-xm .fk-cloud h3 { color: var(--xm-red) !important; }
body.fika-xm .fk-cloud p b { color: var(--xm-pine) !important; }
body.fika-xm .fk-cloud li i { background: var(--xm-cream-2) !important; }
body.fika-xm .fk-cloud li svg { stroke: var(--xm-pine) !important; }
body.fika-xm .fk-cloud .fkc-go { background: var(--xm-red) !important; }
body.fika-xm .fk-cloud .fkc-go:hover { background: var(--xm-red-d) !important; }
body.fika-xm .fk-cloud .fkc-in { color: var(--xm-muted) !important; }
body.fika-xm .fk-cloud .fkc-in a { color: var(--xm-pine) !important; }
body.fika-xm .fika-signcard { background: linear-gradient(120deg, #fff 0%, #fff 55%, var(--xm-cream-2) 100%) !important; border: 2px solid #f3c9c4 !important; box-shadow: 0 10px 30px rgba(18, 61, 44, .10) !important; color: var(--xm-ink) !important; }
body.fika-xm .fika-signcard .fsc-tag { background: #d9434f !important; }
body.fika-xm .fika-signcard b.fsc-title { color: var(--xm-red) !important; }
body.fika-xm .fika-signcard .fsc-sub b { color: var(--xm-pine) !important; }
body.fika-xm .fika-signcard .fsc-lane { background: var(--xm-cream-2) !important; }
body.fika-xm .fika-signcard .fsc-fill { background: repeating-linear-gradient(135deg, #d9434f 0 6px, #e46a6f 6px 12px) !important; }
body.fika-xm .fika-signcard .fsc-cp i { color: var(--xm-pine) !important; }
body.fika-xm .fika-signcard .fsc-cp.is-spin i { color: var(--xm-red) !important; }
body.fika-xm .fika-signcard .fsc-cp small { color: var(--xm-muted) !important; }
body.fika-xm .fika-signcard .fsc-chips span { background: var(--xm-cream-2) !important; color: var(--xm-pine) !important; }
body.fika-xm .fika-signcard .fsc-go { background: var(--xm-red) !important; box-shadow: 0 6px 16px rgba(18, 61, 44, .28) !important; }
body.fika-xm .fika-signcard .fsc-go:hover { background: var(--xm-red-d) !important; }
body.fika-xm .fika-signcard .fsc-quick { color: var(--xm-muted) !important; }
body.fika-xm .fika-signcard .fsc-warn { color: var(--xm-red-d) !important; }
body.fika-xm .fika-signcard .fsc-in { color: var(--xm-muted) !important; }
body.fika-xm .fika-signcard .fsc-in a { color: var(--xm-pine) !important; }
/* fika-club-invite */
body.fika-xm .fki-veil { background: rgba(18, 61, 44, .35) !important; }
body.fika-xm .fki-card { background: var(--xm-paper) !important; box-shadow: 0 20px 50px rgba(18, 61, 44, .2) !important; color: var(--xm-ink) !important; }
body.fika-xm .fki-x { background: var(--xm-cream-2) !important; color: var(--xm-muted) !important; }
body.fika-xm .fki-x:hover { background: var(--xm-cream-2) !important; }
body.fika-xm .fki-h { color: var(--xm-red) !important; }
body.fika-xm .fki-p { color: var(--xm-muted) !important; }
body.fika-xm .fki-go { background: var(--xm-red) !important; }
body.fika-xm .fki-go:hover, body.fika-xm .fki-go:focus-visible { background: var(--xm-red-d) !important; }
body.fika-xm .fki-member { color: var(--xm-muted) !important; }
body.fika-xm .fki-member u { color: var(--xm-pine) !important; }
/* fika-order-confirmed */
body.fika-xm .fkoc-veil { background: rgba(251, 244, 232, .78) !important; }
body.fika-xm .fkoc-card { background: var(--xm-paper) !important; box-shadow: 0 24px 60px rgba(18, 61, 44, .22) !important; color: var(--xm-ink) !important; }
body.fika-xm .fkoc-x { background: var(--xm-cream-2) !important; color: var(--xm-pine) !important; }
body.fika-xm .fkoc-tick { background: var(--xm-red) !important; }
body.fika-xm .fkoc-h { color: var(--xm-red) !important; }
body.fika-xm .fkoc-sum { background: var(--xm-cream-2) !important; }
body.fika-xm .fkoc-sum b { color: var(--xm-pine) !important; }
body.fika-xm .fkoc-note { color: var(--xm-muted) !important; }
body.fika-xm .fkoc-go { background: var(--xm-red) !important; }
body.fika-xm .fkoc-go:hover { background: var(--xm-red-d) !important; }
body.fika-xm .fkoc-link { color: var(--xm-pine) !important; }
/* fika-exit-offer */
body.fika-xm .fkx-veil { background: rgba(251, 244, 232, .74) !important; }
body.fika-xm .fkx-card { background: var(--xm-paper) !important; box-shadow: 0 24px 60px rgba(18, 61, 44, .22) !important; color: var(--xm-ink) !important; }
body.fika-xm .fkx-x { background: var(--xm-cream-2) !important; color: var(--xm-pine) !important; }
body.fika-xm .fkx-x:hover { background: var(--xm-cream-2) !important; }
body.fika-xm .fkx-h { color: var(--xm-red) !important; }
body.fika-xm .fkx-opt { border: 2px solid var(--xm-pine) !important; background: var(--xm-paper) !important; color: var(--xm-pine) !important; }
body.fika-xm .fkx-opt:hover, body.fika-xm .fkx-opt:focus-visible { background: var(--xm-pine) !important; }
body.fika-xm .fkx-go { background: var(--xm-red) !important; }
body.fika-xm .fkx-go:hover { background: var(--xm-red-d) !important; }
body.fika-xm .fkx-link { color: var(--xm-muted) !important; }
body.fika-xm .fkx-badge { background: radial-gradient(circle at 35% 30%, #c9303b, var(--xm-red) 70%) !important; box-shadow: 0 10px 30px rgba(18, 61, 44, .35) !important; }
body.fika-xm .fkx-code { color: var(--xm-muted) !important; }
body.fika-xm .fkx-code b { color: var(--xm-pine) !important; }
body.fika-xm .fkx-msg { color: var(--xm-red) !important; }
/* fika-checkout-edit */
body.fika-xm .fke-btn { border: 2px solid var(--xm-pine) !important; background: var(--xm-paper) !important; color: var(--xm-pine) !important; }
body.fika-xm .fke-btn:hover { background: var(--xm-red) !important; }
body.fika-xm .fke-veil { background: rgba(18, 61, 44, .38) !important; }
body.fika-xm .fke-panel { background: var(--xm-paper) !important; color: var(--xm-ink) !important; box-shadow: -12px 0 40px rgba(18, 61, 44, .18) !important; }
body.fika-xm .fke-panel { box-shadow: 0 -12px 40px rgba(18, 61, 44, .2) !important; }
body.fika-xm .fke-head { background: var(--xm-cream-2) !important; }
body.fika-xm .fke-head b { color: var(--xm-red) !important; }
body.fika-xm .fke-x { background: var(--xm-paper) !important; color: var(--xm-pine) !important; }
body.fika-xm .fke-line { border-bottom: 1px solid var(--xm-cream-2) !important; }
body.fika-xm .fke-line .n { color: var(--xm-pine) !important; }
body.fika-xm .fke-line .n small { color: var(--xm-muted) !important; }
body.fika-xm .fke-q button { background: var(--xm-red) !important; }
body.fika-xm .fke-q button:disabled { background: var(--xm-line) !important; }
body.fika-xm .fke-q span { color: var(--xm-ink) !important; }
body.fika-xm .fke-p { color: var(--xm-pine) !important; }
body.fika-xm .fke-rm { color: #a8927c !important; }
body.fika-xm .fke-rm:hover { color: var(--xm-red) !important; }
body.fika-xm .fke-empty { color: var(--xm-muted) !important; }
body.fika-xm .fke-sug h4 { color: var(--xm-red) !important; }
body.fika-xm .fke-card { border: 1px solid var(--xm-cream-2) !important; background: var(--xm-paper) !important; }
body.fika-xm .fke-card .t { color: var(--xm-pine) !important; }
body.fika-xm .fke-card .t small { color: var(--xm-muted) !important; }
body.fika-xm .fke-card button { background: var(--xm-red) !important; }
body.fika-xm .fke-foot { border-top: 1px solid var(--xm-cream-2) !important; background: var(--xm-paper) !important; }
body.fika-xm .fke-bf { background: var(--xm-ink) !important; }
body.fika-xm .fke-sum { color: var(--xm-ink) !important; }
body.fika-xm .fke-done { background: var(--xm-red) !important; }
/* fika-club */
body.fika-xm .fkc-box { border: 2px solid var(--xm-pine) !important; background: var(--xm-paper) !important; color: var(--xm-ink) !important; }
body.fika-xm .fkc-box p b { color: var(--xm-pine) !important; }
body.fika-xm .fkc-code { background: var(--xm-paper) !important; color: var(--xm-ink) !important; }
body.fika-xm .fkc-code:focus { border-color: var(--xm-pine) !important; box-shadow: 0 0 0 4px rgba(18, 61, 44, .15) !important; }
body.fika-xm .fkc-go { background: var(--xm-red) !important; }
body.fika-xm .fkc-go:hover { background: var(--xm-red-d) !important; }
body.fika-xm .fkc-links button, body.fika-xm .fkc-links a { color: var(--xm-muted) !important; }
body.fika-xm .fkc-msg { color: var(--xm-red-d) !important; }
body.fika-xm .fkc-veil { background: rgba(251, 244, 232, .8) !important; }
body.fika-xm .fkc-card { background: var(--xm-paper) !important; box-shadow: 0 24px 60px rgba(18, 61, 44, .22) !important; color: var(--xm-ink) !important; }
body.fika-xm .fkc-x { background: var(--xm-cream-2) !important; color: var(--xm-pine) !important; }
body.fika-xm .fkc-tag { background: var(--xm-red) !important; }
body.fika-xm .fkc-h { color: var(--xm-red) !important; }
body.fika-xm .fkc-lane .d { background: var(--xm-pine) !important; }
body.fika-xm .fkc-lane .b { background: repeating-linear-gradient(45deg, #d9434f 0 6px, #fffaf3 6px 12px) !important; }
body.fika-xm .fkc-lane .s { background: var(--xm-paper) !important; border: 2px solid #d9434f !important; }
body.fika-xm .fkc-lane .s.got { background: #d9434f !important; }
body.fika-xm .fkc-lane .t { color: var(--xm-muted) !important; }
body.fika-xm .fkc-sum .dl { color: var(--xm-pine) !important; }
body.fika-xm .fkc-sum .bg { color: var(--xm-red-d) !important; }
body.fika-xm .fkc-rew { background: var(--xm-cream-2) !important; }
body.fika-xm .fkc-rew .ic { background: var(--xm-pine) !important; }
body.fika-xm .fkc-rew .ic.sp { background: conic-gradient(#d9434f 0 25%, var(--xm-pine) 0 50%, #ffd23f 0 75%, #36c08b 0) !important; box-shadow: 0 0 0 2px var(--xm-pine) !important; }
body.fika-xm .fkc-rew p b { color: var(--xm-pine) !important; }
body.fika-xm .fkc-rew button { background: var(--xm-red) !important; }
body.fika-xm .fkc-next { color: var(--xm-muted) !important; }
body.fika-xm .fkc-next b { color: var(--xm-ink) !important; }
body.fika-xm .fkc-won img { box-shadow: 0 8px 22px rgba(18, 61, 44, .2) !important; }
body.fika-xm .fkc-btn { background: var(--xm-red) !important; }
body.fika-xm .fkc-btn.ghost { background: var(--xm-paper) !important; color: var(--xm-pine) !important; border: 2px solid var(--xm-pine) !important; }
body.fika-xm .fkc-err { color: var(--xm-red-d) !important; }
/* fika-loyalty */
body.fika-xm .fika-swim { --fs-blue: var(--xm-pine) !important; background: var(--xm-paper) !important; box-shadow: 0 10px 34px rgba(18, 61, 44, .10) !important; color: var(--xm-ink) !important; }
body.fika-xm .fika-swim .fs-kicker { color: var(--xm-muted) !important; }
body.fika-xm .fika-swim .fs-legend { color: var(--xm-muted) !important; }
body.fika-xm .fika-swim .fs-legend .l-b i { background: repeating-linear-gradient(135deg, #d9434f 0 3px, #ffd23f 3px 6px) !important; }
body.fika-xm .fika-swim .fs-big span { color: var(--xm-muted) !important; }
body.fika-xm .fika-swim .fs-lane { background: var(--xm-cream-2) !important; background-image: repeating-linear-gradient(90deg, transparent 0 16px, rgba(18, 61, 44, .08) 16px 26px) !important; }
body.fika-xm .fika-swim .fs-water { box-shadow: inset 0 -6px 12px rgba(18, 61, 44, .18) !important; }
body.fika-xm .fika-swim .fs-ticks { color: #a8927c !important; }
body.fika-xm .fika-swim .fs-ticks i::before { background: var(--xm-line) !important; }
body.fika-xm .fika-swim .fs-reward { background: var(--xm-cream-2) !important; }
body.fika-xm .fika-swim .fs-code span { color: var(--xm-muted) !important; }
body.fika-xm .fika-swim .fs-copy:hover { background: var(--xm-red-d) !important; }
body.fika-xm .fika-swim .fs-note { color: #a8927c !important; }
body.fika-xm .fika-swim .fs-gift rect { fill: var(--xm-cream-2) !important; stroke: var(--xm-line) !important; }
body.fika-xm .fika-swim .fs-gift path { stroke: var(--xm-line) !important; }
body.fika-xm .fika-swim .fs-badge { background: var(--xm-cream-2) !important; color: #a8927c !important; }
body.fika-xm .fika-swim .fs-flag { border-left: 2px dashed rgba(18, 61, 44, .28) !important; }
body.fika-xm .fika-swim .fs-ticks i.m { color: var(--xm-pine) !important; }
body.fika-xm .fika-swim .fs-finish { background: repeating-conic-gradient(var(--xm-ink) 0 25%, #fff 0 50%) 0 0 / 12px 12px !important; box-shadow: 0 0 0 2px #fff, 0 2px 6px rgba(18, 61, 44, .25) !important; }
body.fika-xm .fika-swim .fs-ticks i[data-i="15"]::after { background: repeating-conic-gradient(var(--xm-ink) 0 25%, #fff 0 50%) 0 0 / 5.5px 4px !important; box-shadow: 0 0 0 1px var(--xm-ink) !important; }
body.fika-xm .fika-swim .fs-spin.is-ready::before, body.fika-xm .fika-swim .fs-spin.is-bag::before { background: #c9303b !important; box-shadow: 0 4px 12px rgba(201, 48, 59, .45) !important; }
body.fika-xm .fika-swim .fs-spin.is-ready::after, body.fika-xm .fika-swim .fs-spin.is-bag::after { border-top-color: #c9303b !important; }
body.fika-xm .fika-swim .fs-cp.is-ready rect, body.fika-xm .fika-swim .fs-cp.is-open rect, body.fika-xm .fika-swim .fs-cp.is-bag rect { stroke: var(--xm-pine) !important; }
body.fika-xm .fika-swim .fs-cp.is-ready .fs-badge, body.fika-xm .fika-swim .fs-cp.is-open .fs-badge, body.fika-xm .fika-swim .fs-cp.is-bag .fs-badge { background: repeating-linear-gradient(135deg, #d9434f 0 6px, #e46a6f 6px 12px) !important; }
body.fika-xm .fika-swim .fs-cp.is-claimed rect { fill: #d9434f !important; stroke: var(--xm-pine) !important; }
body.fika-xm .fika-swim .fs-cp.is-used .fs-badge { background: var(--xm-cream-2) !important; color: var(--xm-muted) !important; }
body.fika-xm .mx-df .fk-rw-note { color: var(--xm-ink) !important; }
body.fika-xm .mx-df .fk-rw-note b { color: var(--xm-pine) !important; }
body.fika-xm .fika-rw-lists { color: var(--xm-ink) !important; }
body.fika-xm .fika-rw-lists .fr-col { background: var(--xm-paper) !important; box-shadow: 0 10px 34px rgba(18, 61, 44, .08) !important; }
body.fika-xm .fika-rw-lists h3 { color: var(--xm-red) !important; }
body.fika-xm .fika-rw-lists .fr-item { background: var(--xm-cream-2) !important; }
body.fika-xm .fika-rw-lists .fr-item.is-unlock, body.fika-xm .fika-rw-lists .fr-item.is-spin { background: linear-gradient(120deg, #fff6d6, var(--xm-cream-2)) !important; }
body.fika-xm .fika-rw-lists .fr-t b { color: var(--xm-pine) !important; }
body.fika-xm .fika-rw-lists .fr-t span { color: var(--xm-muted) !important; }
body.fika-xm .fika-rw-lists code { background: var(--xm-paper) !important; border: 1px dashed var(--xm-pine) !important; color: var(--xm-pine) !important; }
body.fika-xm .fika-rw-lists .fr-go { background: var(--xm-red) !important; }
body.fika-xm .fika-rw-lists .fr-go:hover { background: var(--xm-red-d) !important; }
body.fika-xm .fika-rw-lists .fr-go[disabled] { background: var(--xm-line) !important; }
body.fika-xm .fika-rw-lists .is-spin .fr-go, body.fika-xm .fika-rw-lists .is-unlock .fr-go { background: #c9303b !important; }
body.fika-xm .fika-rw-lists .fr-none { color: var(--xm-muted) !important; }
body.fika-xm .fika-freekg { background: var(--xm-paper) !important; box-shadow: 0 6px 24px rgba(18, 61, 44, .08) !important; color: var(--xm-ink) !important; }
body.fika-xm .fika-freekg > b { color: var(--xm-pine) !important; }
body.fika-xm .fika-freekg .fr-row span strong { color: var(--xm-pine) !important; }
body.fika-xm .fika-freekg .fr-row .fr-new { background: #d9434f !important; }
body.fika-xm .fika-freekg .fr-row small { color: var(--xm-muted) !important; }
body.fika-xm .fika-freekg button.fr-use { background: var(--xm-red) !important; }
body.fika-xm .fika-freekg button.fr-use:hover { background: var(--xm-red-d) !important; }
body.fika-xm .fika-freekg button.fr-use[disabled] { background: var(--xm-line) !important; }
body.fika-xm .fika-freekg .fr-row.is-on button.fr-use { background: var(--xm-paper) !important; color: var(--xm-pine) !important; box-shadow: inset 0 0 0 2px var(--xm-pine) !important; }
body.fika-xm .fika-freekg .fr-nudge b { color: var(--xm-pine) !important; }
body.fika-xm .fika-freekg .fr-nudge a { color: var(--xm-pine) !important; }
/* fika-bag-rewards */
body.fika-xm .mx-line.fk-brw { color: var(--xm-ink) !important; }
body.fika-xm .mx-line.fk-brw .fk-brw-ic { background: var(--xm-cream-2) center / cover no-repeat !important; }
body.fika-xm .mx-line.fk-brw > div:nth-child(2) { color: var(--xm-pine) !important; }
body.fika-xm .mx-line.fk-brw small { color: var(--xm-muted) !important; }
body.fika-xm .mx-line.fk-brw.is-later .mx-lp { color: var(--xm-pine) !important; }
body.fika-xm .fk-brw-use { background: var(--xm-red) !important; }
body.fika-xm .fk-brw-use:hover { background: var(--xm-red-d) !important; }
body.fika-xm .fk-brw-off { color: #a8927c !important; }
body.fika-xm .fk-brw-off:hover { color: var(--xm-red) !important; }
body.fika-xm .fk-rwp-veil { background: rgba(18, 61, 44, .35) !important; }
body.fika-xm .fk-rwp { background: var(--xm-paper) !important; color: var(--xm-ink) !important; box-shadow: 0 20px 50px rgba(18, 61, 44, .22) !important; }
body.fika-xm .fk-rwp .fk-rwp-x { background: var(--xm-cream-2) !important; color: var(--xm-muted) !important; }
body.fika-xm .fk-rwp h2 { color: var(--xm-red) !important; }
body.fika-xm .fk-rwp .fk-rwp-what { color: var(--xm-ink) !important; }
body.fika-xm .fk-rwp p { color: var(--xm-muted) !important; }
body.fika-xm .fk-rwp .fk-rwp-now { background: var(--xm-red) !important; }
body.fika-xm .fk-rwp .fk-rwp-now:hover { background: var(--xm-red-d) !important; }
body.fika-xm .fk-rwp .fk-rwp-later { color: var(--xm-pine) !important; }
body.fika-xm .fk-rwp small { color: #a8927c !important; }
body.fika-xm .fika-freekg .fr-row.is-on span, body.fika-xm .fika-freekg .fr-row.is-on span strong { color: #a8927c !important; }
body.fika-xm .fika-freekg .fr-row.is-on strong::after { color: #a8927c !important; }
body.fika-xm .fika-freekg .fr-row.is-on button.fr-use { background: var(--xm-paper) !important; color: var(--xm-muted) !important; }
/* fika-taste */
body.fika-xm .fk-taste { --tb: var(--xm-pine) !important; background: linear-gradient(120deg, #fff6d6, var(--xm-cream-2)) !important; color: var(--xm-ink) !important; }
body.fika-xm .fk-taste .ft-go:hover { background: var(--xm-red-d) !important; }
body.fika-xm .fk-taste .ft-won { box-shadow: 0 4px 14px rgba(18, 61, 44, .15) !important; }
body.fika-xm .fk-wheel-veil { background: rgba(18, 61, 44, .45) !important; }
body.fika-xm .fk-wheel-card { background: var(--xm-paper) !important; color: var(--xm-ink) !important; }
body.fika-xm .fk-wheel-card h2 { color: var(--xm-red) !important; }
body.fika-xm .fk-wheel-x { color: var(--xm-ink) !important; }
body.fika-xm .fk-wheel-chips button { border: 2px solid var(--xm-pine) !important; background: var(--xm-paper) !important; color: var(--xm-pine) !important; }
body.fika-xm .fk-wheel-chips button.on { background: var(--xm-red) !important; }
body.fika-xm .fk-wheel-spin { background: radial-gradient(circle at 35% 30%, #e46a6f, #c9303b) !important; box-shadow: 0 6px 18px rgba(201, 48, 59, .45) !important; }
body.fika-xm .fk-wheel-now { color: var(--xm-pine) !important; }
body.fika-xm .fk-wheel-res img { box-shadow: 0 6px 18px rgba(18, 61, 44, .15) !important; }
body.fika-xm .fk-wheel-res .ft-go { background: var(--xm-red) !important; }
body.fika-xm .mx-df .fk-taste-note { background: var(--xm-cream-2) !important; color: var(--xm-ink) !important; }
body.fika-xm .mx-df .fk-taste-note b { color: var(--xm-pine) !important; }
/* fika-accounts */
body.fika-xm .fika-details-delivery { border-top: 1px solid var(--xm-cream-2) !important; }
body.fika-xm .fika-details-delivery .fika-details-note { color: var(--xm-muted) !important; }
body.fika-xm .fika-acct .fa-btn { color: var(--fika-blue, var(--xm-pine)) !important; }
body.fika-xm .fika-acct.in .fa-btn::after { border: 2px solid var(--xm-cream-2) !important; }
body.fika-xm .fika-acct .fa-card { background: var(--xm-paper) !important; box-shadow: 0 14px 40px rgba(18, 61, 44, .18) !important; }
body.fika-xm .fika-acct .fa-hi { border-bottom: 1px solid var(--xm-cream-2) !important; color: var(--xm-ink) !important; }
body.fika-xm .fika-acct .fa-hi small { color: var(--xm-muted) !important; }
body.fika-xm .fika-acct .fa-card a { color: var(--xm-pine) !important; }
body.fika-xm .fika-acct .fa-card a:hover, body.fika-xm .fika-acct .fa-card a:focus-visible { background: var(--xm-cream-2) !important; }
body.fika-xm .fika-acct .fa-card a.fa-out { color: var(--xm-muted) !important; }
body.fika-xm.woocommerce-account #customer_login > div.fika-pick { box-shadow: 0 0 0 3px var(--xm-pine), 0 6px 24px rgba(18, 61, 44, .12) !important; }
body.fika-xm .fika-past { background: var(--xm-cream-2) !important; }
body.fika-xm .fika-past b { color: var(--xm-pine) !important; }
body.fika-xm .fika-past-btn { background: var(--xm-red) !important; }
body.fika-xm .fika-past-btn:hover { background: var(--xm-red-d) !important; }
body.fika-xm #customer_login .fika-in-box .wc-block-components-notice-banner, body.fika-xm #customer_login .fika-in-box .woocommerce-error, body.fika-xm #customer_login .fika-in-box .woocommerce-message, body.fika-xm #customer_login .fika-in-box .woocommerce-info { background: var(--xm-cream-2) !important; }
body.fika-xm .fika-welcome { background: var(--xm-paper) !important; box-shadow: 0 18px 50px rgba(18, 61, 44, .22) !important; color: var(--xm-ink) !important; }
body.fika-xm .fika-welcome b { color: var(--xm-pine) !important; }
body.fika-xm .fika-welcome button { background: var(--xm-cream-2) !important; color: var(--xm-pine) !important; }
/* fika-checkout-texts */
body.fika-xm .fika-texts { border: 1px solid var(--xm-cream-2) !important; background: var(--xm-cream-2) !important; }
body.fika-xm .fika-texts .ft-head { background: var(--xm-paper) !important; border-bottom: 1px solid var(--xm-cream-2) !important; }
body.fika-xm .fika-texts .ft-av { background: var(--xm-cream-2) !important; }
body.fika-xm .fika-texts .ft-who b { color: var(--xm-pine) !important; }
body.fika-xm .fika-texts .ft-next { border: 1px solid var(--xm-cream-2) !important; background: var(--xm-paper) !important; color: var(--xm-pine) !important; }
body.fika-xm .fika-texts .ft-next:hover { background: var(--xm-cream-2) !important; }
body.fika-xm .fika-texts .ft-next:focus-visible, body.fika-xm .fika-texts .ft-body:focus-visible { outline: 2px solid var(--xm-pine) !important; }
body.fika-xm .fika-texts .ft-foot { background: var(--xm-paper) !important; border-top: 1px solid var(--xm-cream-2) !important; color: var(--xm-muted) !important; }
body.fika-xm .fika-texts .ft-foot b { color: var(--xm-pine) !important; }
body.fika-xm .fika-texts.ft-side { box-shadow: 0 8px 24px rgba(18, 61, 44, .10) !important; }
body.fika-xm .fika-toast { background: var(--xm-paper) !important; border: 1px solid var(--xm-cream-2) !important; box-shadow: 0 8px 28px rgba(18, 61, 44, .18) !important; }
body.fika-xm .fika-toast .ft-av { background: var(--xm-cream-2) !important; }
body.fika-xm .fika-toast .ft-tx b { color: var(--xm-pine) !important; }
/* fika-checkout-bag */
body.fika-xm .fika-bagviz { --fika-blue: var(--xm-pine) !important; --fika-pink: var(--xm-cream-2) !important; }
body.fika-xm .fika-bagviz .fbv-note { color: var(--xm-ink) !important; }
/* fika-delivery-estimate */
body.fika-xm .fika-eta b { color: var(--xm-pine) !important; }
body.fika-xm .fika-eta small { color: var(--xm-muted) !important; }
body.fika-xm .fika-nab { color: var(--xm-muted) !important; }
body.fika-xm svg [fill="#004aad"] { fill: var(--xm-pine); } body.fika-xm svg [stroke="#004aad"] { stroke: var(--xm-pine); }
/* Fika Christmas: a warm, cosy Swedish Christmas layered over the normal site (body.fika-xm).
   Colours and decorations only: every page, button and checkout step works exactly as before. */
body.fika-xm {
  --xm-cream: #fbf4e8;
  --xm-cream-2: #f4e6d1;
  --xm-paper: #fffaf3;
  --xm-pine: #1d5a42;
  --xm-pine-d: #123d2c;
  --xm-pine-2: #2b7456;
  --xm-red: #b3202c;
  --xm-red-d: #8c1620;
  --xm-gold: #d6a03e;
  --xm-gold-l: #f4d892;
  --xm-ink: #3a2a1f;
  --xm-muted: #7a6656;
  --xm-line: #e9d7bd;
  --xm-flake: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cg fill='none' stroke='%23000' stroke-width='1.7' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M12 2v20M3.3 7l17.4 10M3.3 17L20.7 7'/%3E%3Cpath d='M9.4 3.6 12 6.2l2.6-2.6M9.4 20.4 12 17.8l2.6 2.6M3.2 10.3l3.5-.9-.9-3.5M20.8 13.7l-3.5.9.9 3.5M3.2 13.7l3.5.9-.9 3.5M20.8 10.3l-3.5-.9.9-3.5'/%3E%3C/g%3E%3C/svg%3E");
  --xm-star: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath d='M12 1.8l2.9 6.6 7.2.7-5.4 4.8 1.6 7.1L12 17.3 5.7 21l1.6-7.1L1.9 9.1l7.2-.7z'/%3E%3C/svg%3E");
  /* faint snowflakes and little stars on the cream pages */
  --xm-paper-bg: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='240' height='240' viewBox='0 0 240 240'%3E%3Cg fill='none' stroke='%23e7d6bb' stroke-width='1.3' stroke-linecap='round'%3E%3Cg transform='translate(36 44)'%3E%3Cpath d='M0-9v18M-7.8-4.5l15.6 9M-7.8 4.5l15.6-9'/%3E%3C/g%3E%3Cg transform='translate(176 98) scale(.7)'%3E%3Cpath d='M0-9v18M-7.8-4.5l15.6 9M-7.8 4.5l15.6-9'/%3E%3C/g%3E%3Cg transform='translate(88 196) scale(.85)'%3E%3Cpath d='M0-9v18M-7.8-4.5l15.6 9M-7.8 4.5l15.6-9'/%3E%3C/g%3E%3C/g%3E%3Cg fill='%23ecdcc2'%3E%3Ccircle cx='132' cy='30' r='1.6'/%3E%3Ccircle cx='212' cy='186' r='1.8'/%3E%3Ccircle cx='20' cy='140' r='1.4'/%3E%3Ccircle cx='150' cy='150' r='1.2'/%3E%3C/g%3E%3C/svg%3E");
  /* a Nordic knitted band: little hearts and crosses between rows of stitches */
  --xm-knit: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='48' height='26' viewBox='0 0 48 26'%3E%3Crect width='48' height='26' fill='%23b3202c'/%3E%3Cg fill='%23fbf4e8'%3E%3Cpath d='M0 2h4v2H0zM8 2h4v2H8zM16 2h4v2h-4zM24 2h4v2h-4zM32 2h4v2h-4zM40 2h4v2h-4zM0 22h4v2H0zM8 22h4v2H8zM16 22h4v2h-4zM24 22h4v2h-4zM32 22h4v2h-4zM40 22h4v2h-4z'/%3E%3Cpath d='M12 9c-1.6-1.8-4.6-.6-4 1.8.4 1.6 2.4 3 4 4.4 1.6-1.4 3.6-2.8 4-4.4.6-2.4-2.4-3.6-4-1.8z'/%3E%3Cpath d='M35 9h2v3h3v2h-3v3h-2v-3h-3v-2h3z'/%3E%3C/g%3E%3C/svg%3E");
  background-color: var(--xm-cream) !important;
  background-image: var(--xm-paper-bg) !important;
}
html:has(body.fika-xm) { background: var(--xm-cream); }

/* the shop's own colour variables: blue becomes pine green, pink becomes warm cream */
body.fika-xm .fika-hero, body.fika-xm .fika-header, body.fika-xm .fika-sec, body.fika-xm .mx-page,
body.fika-xm .mx-fab, body.fika-xm .mx-drawer, body.fika-xm .mx-veil, body.fika-xm .fika-banner, body.fika-xm .fika-bagviz {
  --fika-blue: var(--xm-pine);
  --fika-pink: var(--xm-cream-2);
}

/* ---------- the top strip: cranberry, snowflakes between the messages ---------- */
body.fika-xm .fika-banner { background: var(--xm-red) !important; color: var(--xm-cream) !important;
  border-bottom: 1px solid var(--xm-red-d); box-shadow: inset 0 -3px 0 rgba(0, 0, 0, .08); }
body.fika-xm .fika-banner a { color: var(--xm-gold-l) !important; }
body.fika-xm .xm-sf { display: inline-block; width: 1em; height: 1em; margin: 0 .6em; vertical-align: -.14em; background: var(--xm-gold-l);
  -webkit-mask: var(--xm-flake) center / contain no-repeat; mask: var(--xm-flake) center / contain no-repeat; }
body.fika-xm .xm-tk-hi { color: var(--xm-gold-l); }

/* ---------- header: warm cream when scrolled, a Santa hat on the logo ---------- */
body.fika-xm .fika-header.fika-scrolled, body.fika-xm .fika-header:not(.fika-top) {
  background: rgba(251, 244, 232, .97) !important; box-shadow: 0 4px 20px rgba(58, 42, 31, .12) !important; }
body.fika-xm .fika-logo { color: var(--xm-red) !important; position: relative; }
body.fika-xm .fika-nav a, body.fika-xm .fika-nav .fika-menu-btn, body.fika-xm .fika-cart, body.fika-xm .fika-acct .fa-btn { color: var(--xm-pine) !important; }
body.fika-xm .fika-nav a:hover, body.fika-xm .fika-nav a.on { border-bottom-color: var(--xm-red) !important; color: var(--xm-red) !important; }
body.fika-xm .fika-cart .fk-count { background: var(--xm-red) !important; color: #fff !important; border-color: var(--xm-cream) !important; }
@media (max-width: 760px) {
  body.fika-xm .fika-nav .fika-nav-links { background: var(--xm-paper) !important; border: 1px solid var(--xm-line); }
  body.fika-xm .fika-nav .fika-nav-links a:hover, body.fika-xm .fika-nav .fika-nav-links a.on { background: var(--xm-cream-2) !important; }
}
@media (min-width: 761px) { body.fika-xm .fika-nav .fika-nav-links { background: none !important; } }
.xm-hat { position: absolute; left: -.12em; top: -.33em; width: .56em; height: .47em; pointer-events: none; transform: scaleX(-1) rotate(4deg); filter: drop-shadow(0 2px 2px rgba(0, 0, 0, .18)); }

/* ---------- heroes: the same photos in warm candlelight, fairy lights and a snow bank ---------- */
body.fika-xm .fika-hero { position: relative; }
.xm-fx { position: absolute; inset: 0; pointer-events: none; overflow: hidden; z-index: 1;
  background:
    radial-gradient(ellipse 46% 52% at 82% 30%, rgba(255, 214, 140, .26), transparent 70%),
    radial-gradient(ellipse 60% 50% at 10% 95%, rgba(255, 190, 120, .22), transparent 70%),
    linear-gradient(180deg, rgba(255, 246, 228, .42) 0, rgba(255, 246, 228, .1) 130px, rgba(120, 40, 20, .04) 55%, rgba(70, 24, 14, .30) 100%); }
body.fika-xm .fika-hero .fika-content, body.fika-xm .fika-hero .fsh-in { position: relative; z-index: 3; }
body.fika-xm .fika-hero .fika-title, body.fika-xm .fika-hero .fsh-title {
  color: var(--xm-red) !important;
  text-shadow: 0 0 2px #fff8ec, 0 0 18px rgba(255, 248, 236, .95), 0 3px 0 rgba(255, 248, 236, .9) !important; }
body.fika-xm .fika-hero .fika-text, body.fika-xm .fika-hero .fsh-text { color: #fffaf2 !important; text-shadow: 0 2px 12px rgba(70, 24, 14, .85), 0 0 2px rgba(70, 24, 14, .6) !important; }
body.fika-xm .fika-btn { background: var(--xm-red) !important; color: #fff !important; box-shadow: 0 6px 18px rgba(179, 32, 44, .3); }
body.fika-xm .fika-btn:hover { background: var(--xm-red-d) !important; }

/* "God Jul from Fika" above the headline, a countdown under the words */
.xm-kicker { display: inline-flex; align-items: center; gap: 8px; margin: 0 0 12px; padding: 6px 14px 6px 10px; border-radius: 999px;
  background: var(--xm-pine); color: var(--xm-gold-l); font: 600 13px/1.1 'Outfit', 'Open Sans', Arial, sans-serif; letter-spacing: .12em; text-transform: uppercase;
  box-shadow: 0 6px 16px rgba(18, 61, 44, .28); }
.xm-kicker svg { width: 20px; height: 16px; flex: none; }
.xm-count { display: inline-flex; align-items: center; gap: 9px; margin: -10px 0 18px; padding: 7px 15px; border-radius: 12px;
  background: rgba(255, 250, 243, .93); color: var(--xm-pine); font: 600 14px/1.2 'Outfit', 'Open Sans', Arial, sans-serif;
  box-shadow: 0 6px 18px rgba(58, 42, 31, .18); }
.xm-count b { font-family: 'NF Le Petit Cochon', cursive; font-size: 22px; font-weight: 400; color: var(--xm-red); line-height: 1; }
.xm-count i { width: 16px; height: 16px; background: var(--xm-gold); -webkit-mask: var(--xm-star) center / contain no-repeat; mask: var(--xm-star) center / contain no-repeat; }

/* the fairy lights strung under the header */
.xm-lights { position: absolute; left: 0; right: 0; height: 64px; z-index: 2; pointer-events: none; }
.xm-lights svg.wire { position: absolute; inset: 0; width: 100%; height: 100%; overflow: visible; }
.xm-bulb { position: absolute; width: 11px; height: 17px; margin: -2px 0 0 -5.5px; transform-origin: 50% 0; transform: rotate(var(--r, 0deg)); }
.xm-bulb::before { content: ''; position: absolute; left: 3px; top: 0; width: 5px; height: 5px; border-radius: 1.5px; background: #5c4a2e; }
.xm-bulb::after { content: ''; position: absolute; left: 0; top: 4px; width: 11px; height: 13px; border-radius: 50% 50% 46% 46% / 42% 42% 58% 58%;
  background: radial-gradient(circle at 40% 32%, #fff 0 14%, var(--c) 42%, var(--c2) 100%);
  box-shadow: 0 0 8px 2px var(--g), 0 0 18px 4px var(--g); animation: xmTwinkle var(--t, 2.6s) ease-in-out var(--d, 0s) infinite; }
@keyframes xmTwinkle { 0%, 100% { opacity: 1; filter: brightness(1.05); } 45% { opacity: .55; filter: brightness(.8); } 60% { opacity: 1; } }
@media (max-width: 760px) { .xm-bulb { transform: rotate(var(--r, 0deg)) scale(.8); } }

/* snow drifting down in the heroes, the calendar and the footer (a canvas, drawn by the script) */
.xm-snow { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; z-index: 2; }

/* a soft bank of snow at the foot of each hero */
.xm-bank { position: absolute; left: -2%; right: -2%; bottom: -1px; height: 46px; z-index: 2; pointer-events: none; }
.xm-bank svg { width: 100%; height: 100%; display: block; }
@media (max-width: 760px) { .xm-bank { height: 30px; } }

/* the round sticker on the home hero */
.xm-stk { position: absolute; z-index: 4; right: 9%; top: 34%; width: 178px; height: 178px; border-radius: 50%; text-decoration: none !important;
  display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; gap: 2px;
  background: radial-gradient(circle at 34% 28%, #c9303b, var(--xm-red) 55%, var(--xm-red-d)); color: var(--xm-cream) !important;
  box-shadow: 0 14px 30px rgba(92, 16, 22, .35), inset 0 0 0 6px rgba(255, 255, 255, .06);
  transform: rotate(-8deg); transition: transform .25s ease; font-family: 'Outfit', 'Open Sans', Arial, sans-serif; }
.xm-stk::before { content: ''; position: absolute; inset: 8px; border-radius: 50%; border: 2px dashed rgba(244, 216, 146, .8); }
.xm-stk:hover { transform: rotate(-3deg) scale(1.04); }
.xm-stk .a { font-size: 11.5px; font-weight: 700; letter-spacing: .2em; text-transform: uppercase; color: var(--xm-gold-l); }
.xm-stk .b { font-family: 'NF Le Petit Cochon', cursive; font-size: 34px; line-height: .95; color: #fff; }
.xm-stk .c { font-size: 11px; font-weight: 600; letter-spacing: .04em; line-height: 1.25; max-width: 120px; }
.xm-stk .bow { position: absolute; top: -18px; left: 50%; width: 54px; height: 34px; transform: translateX(-50%); }
@media (max-width: 760px) { .xm-stk { width: 112px; height: 112px; right: 14px; top: 124px; bottom: auto; }
  .xm-stk .b { font-size: 23px; } .xm-stk .a { font-size: 8px; } .xm-stk .c { font-size: 7.6px; max-width: 84px; }
  .xm-stk .bow { width: 38px; height: 24px; top: -12px; } .xm-stk::before { inset: 5px; } }

/* ---------- sections: warm paper, cranberry headings with a sprig of holly ---------- */
body.fika-xm .fika-sec, body.fika-xm .fika-sec.fika-whitebg, body.fika-xm .mx-page {
  background-color: transparent !important; background-image: none !important; }
body.fika-xm .fika-sec.fika-pinkbg { background-color: var(--xm-cream-2) !important; }
body.fika-xm .fika-h2, body.fika-xm .mx-h1, body.fika-xm .fika-shoptitle h1 { color: var(--xm-red) !important; }
body.fika-xm .xm-sprig { display: inline-block; width: .95em; height: .7em; margin-right: .22em; vertical-align: -.02em; }
body.fika-xm .fika-sec, body.fika-xm .fika-sec p, body.fika-xm .fika-text:not(.fika-hero .fika-text) { color: var(--xm-ink); }
body.fika-xm .mx-count, body.fika-xm .mx-empty { color: var(--xm-muted) !important; }

/* the knitted band between parts of the page */
.xm-knit { margin-top: 0 !important; margin-bottom: 0 !important; height: 26px; background: var(--xm-knit) repeat-x center / 48px 26px; box-shadow: 0 2px 0 rgba(0, 0, 0, .05), 0 -2px 0 rgba(0, 0, 0, .05); }

/* ---------- candy cards: little wrapped gifts with a bow ---------- */
body.fika-xm .mx-img { position: relative; background: var(--xm-paper) !important; border: 1.5px solid var(--xm-line) !important; border-radius: 16px !important;
  box-shadow: 0 6px 18px rgba(58, 42, 31, .07); overflow: visible !important; transition: transform .25s ease, box-shadow .25s ease; }
body.fika-xm .mx-card:hover .mx-img { transform: translateY(-3px) rotate(-.6deg); box-shadow: 0 14px 28px rgba(58, 42, 31, .13); }
body.fika-xm .mx-img::after { content: ''; position: absolute; top: -11px; left: 50%; width: 38px; height: 24px; transform: translateX(-50%); z-index: 3; pointer-events: none;
  background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 60 38'%3E%3Cpath d='M30 19C22 4 6 2 5 12c-1 9 13 10 25 7z' fill='%23b3202c' stroke='%238c1620' stroke-width='2'/%3E%3Cpath d='M30 19c8-15 24-17 25-7 1 9-13 10-25 7z' fill='%23b3202c' stroke='%238c1620' stroke-width='2'/%3E%3Cpath d='M28 20l-9 16 6-1 4 3 1-18zM32 20l9 16-6-1-4 3-1-18z' fill='%23961a24'/%3E%3Ccircle cx='30' cy='19' r='5.5' fill='%23d6a03e' stroke='%238c1620' stroke-width='1.6'/%3E%3C/svg%3E") center / contain no-repeat; }
body.fika-xm .mx-name { color: var(--xm-pine) !important; }
body.fika-xm .mx-price { color: var(--xm-muted) !important; }
body.fika-xm .mx-badge { background: var(--xm-pine) !important; color: var(--xm-cream) !important; }
body.fika-xm .mx-add, body.fika-xm .mx-card button.mx-add { border-color: var(--xm-red) !important; color: var(--xm-red) !important; background: var(--xm-paper) !important; }
body.fika-xm .mx-add:hover { background: var(--xm-red) !important; color: #fff !important; }
body.fika-xm .mx-pill { border-color: var(--xm-line) !important; }
body.fika-xm .mx-qb { background: var(--xm-red) !important; color: #fff !important; }
body.fika-xm .mx-prog { background: var(--xm-line) !important; }
body.fika-xm .mx-prog i, body.fika-xm .mx-prog span { background: var(--xm-red) !important; }
body.fika-xm .mx-nav { background: var(--xm-paper) !important; color: var(--xm-pine) !important; border: 1.5px solid var(--xm-line) !important; }
body.fika-xm .mx-nav:hover { background: var(--xm-pine) !important; color: #fff !important; }
body.fika-xm #shop .fk-allpm, body.fika-xm .fk-allpm { color: var(--xm-red) !important; }
body.fika-xm .fk-allpm .sq { stroke: rgba(179, 32, 44, .5) !important; }

/* filters and search on Mix your own */
body.fika-xm .fs-bar { background: rgba(251, 244, 232, .97) !important; border-color: var(--xm-line) !important; }
body.fika-xm .fs-chip { background: var(--xm-paper) !important; color: var(--xm-pine) !important; border-color: var(--xm-pine) !important; }
body.fika-xm .fs-chip.on { background: var(--xm-pine) !important; color: var(--xm-cream) !important; }
body.fika-xm .fs-search input { background: var(--xm-paper) !important; color: var(--xm-ink) !important; border-color: var(--xm-line) !important; }
body.fika-xm .fs-search input:focus { border-color: var(--xm-red) !important; }
body.fika-xm .fs-search svg { stroke: var(--xm-red) !important; }

/* ---------- the bag (drawer) and its button ---------- */
body.fika-xm .mx-fab { background: var(--xm-red) !important; color: #fff !important; box-shadow: 0 10px 26px rgba(140, 22, 32, .35), 0 0 0 3px var(--xm-gold-l) !important; }
body.fika-xm .mx-fab b { background: var(--xm-gold-l) !important; color: var(--xm-red-d) !important; }
body.fika-xm .mx-drawer { background: var(--xm-cream) !important; color: var(--xm-ink); }
body.fika-xm .mx-dh { background: var(--xm-pine) !important; position: relative; overflow: hidden; }
body.fika-xm .mx-dh::after { content: ''; position: absolute; inset: 0; pointer-events: none; opacity: .18;
  background: radial-gradient(circle, #fff 1.4px, transparent 1.8px) 0 0 / 22px 22px, radial-gradient(circle, #fff 1px, transparent 1.4px) 11px 11px / 22px 22px; }
body.fika-xm .mx-dh h3 { color: var(--xm-cream) !important; position: relative; z-index: 1; }
body.fika-xm .mx-x { position: relative; z-index: 1; background: var(--xm-cream) !important; color: var(--xm-pine) !important; }
body.fika-xm .mx-sug h4 { color: var(--xm-red) !important; }
body.fika-xm .mx-line, body.fika-xm .mx-df, body.fika-xm .mx-none { border-color: var(--xm-line) !important; }
body.fika-xm .mx-go { background: var(--xm-red) !important; color: #fff !important; box-shadow: 0 8px 20px rgba(179, 32, 44, .3); }
body.fika-xm .mx-go:hover { background: var(--xm-red-d) !important; }
body.fika-xm .mx-sc { background: var(--xm-paper) !important; border-color: var(--xm-line) !important; }
body.fika-xm .mx-sc small { color: var(--xm-red) !important; }

/* ---------- home: the Christmas calendar ---------- */
.xm-cal { position: relative; margin-top: 0 !important; margin-bottom: 0 !important; padding: 70px 6% 80px; overflow: hidden;
  background: radial-gradient(ellipse 80% 60% at 50% 0%, rgba(255, 220, 160, .18), transparent 70%), var(--xm-pine); color: var(--xm-cream); }
.xm-cal::before { content: ''; position: absolute; inset: 0; pointer-events: none; opacity: .09;
  background: var(--xm-paper-bg); filter: invert(1); }
.xm-cal-in { position: relative; z-index: 3; max-width: 1080px; margin: 0 auto; text-align: center; }
.xm-cal h2 { font-family: 'NF Le Petit Cochon', cursive; font-variant: small-caps; font-weight: 400; font-size: clamp(34px, 4vw, 56px); line-height: 1.1;
  margin: 0 0 10px; color: var(--xm-cream); }
.xm-cal h2 span { color: var(--xm-gold-l); }
.xm-cal .sub { font-family: 'Fanwood Text', Georgia, serif; font-variant: small-caps; font-size: 19px; color: #d9e6dc; margin: 0 auto 34px; max-width: 640px; line-height: 1.5; }
.xm-doors { display: grid; grid-template-columns: repeat(8, 1fr); gap: 12px; perspective: 900px; }
.xm-door { position: relative; aspect-ratio: 1 / 1.08; border: 0; padding: 0; background: none; cursor: pointer; font: inherit; }
.xm-door .in { position: absolute; inset: 0; border-radius: 12px; background: var(--xm-paper); color: var(--xm-pine);
  display: flex; align-items: center; justify-content: center; box-shadow: inset 0 0 0 2px rgba(214, 160, 62, .5), inset 0 6px 14px rgba(58, 42, 31, .18); }
.xm-door .in svg { width: 46%; height: 46%; }
.xm-door .lid { position: absolute; inset: 0; border-radius: 12px; transform-origin: 0 50%; transition: transform .7s cubic-bezier(.2, .7, .2, 1), box-shadow .3s ease;
  display: flex; flex-direction: column; align-items: center; justify-content: center; backface-visibility: hidden;
  background: var(--lid, var(--xm-red)); box-shadow: 0 6px 14px rgba(0, 0, 0, .22), inset 0 0 0 2px rgba(244, 216, 146, .55), inset 0 0 0 5px var(--lid, var(--xm-red)), inset 0 0 0 6px rgba(244, 216, 146, .35); }
.xm-door .lid b { font-family: 'NF Le Petit Cochon', cursive; font-size: clamp(22px, 2.6vw, 36px); font-weight: 400; line-height: 1; color: var(--xm-cream); text-shadow: 0 2px 0 rgba(0, 0, 0, .18); }
.xm-door .lid small { margin-top: 4px; font: 600 9.5px/1 'Outfit', Arial, sans-serif; letter-spacing: .14em; text-transform: uppercase; color: var(--xm-gold-l); opacity: .9; }
.xm-door:nth-child(3n+2) .lid { --lid: #22654b; }
.xm-door:nth-child(3n) .lid { --lid: #a3773f; }
.xm-door.locked { cursor: default; }
.xm-door.locked .lid { filter: saturate(.85) brightness(.92); }
.xm-door.locked .lid small::before { content: ''; display: inline-block; width: 8px; height: 8px; margin-right: 4px; vertical-align: -1px;
  background: currentColor; -webkit-mask: var(--xm-star) center / contain no-repeat; mask: var(--xm-star) center / contain no-repeat; }
.xm-door.today .lid { animation: xmNudge 3.2s ease-in-out infinite; box-shadow: 0 0 0 3px var(--xm-gold-l), 0 0 26px 6px rgba(244, 216, 146, .55), inset 0 0 0 5px var(--lid, var(--xm-red)); }
@keyframes xmNudge { 0%, 88%, 100% { transform: rotate(0); } 91% { transform: rotate(-2.5deg); } 94% { transform: rotate(2deg); } 97% { transform: rotate(-1deg); } }
.xm-door.open .lid { transform: rotateY(-108deg); box-shadow: -6px 6px 14px rgba(0, 0, 0, .2); animation: none; }
.xm-door:focus-visible { outline: 3px solid var(--xm-gold-l); outline-offset: 3px; border-radius: 12px; }
.xm-note { position: relative; max-width: 640px; margin: 34px auto 0; padding: 26px 30px 24px; border-radius: 18px; text-align: left;
  background: var(--xm-paper); color: var(--xm-ink); box-shadow: 0 18px 40px rgba(0, 0, 0, .28); }
.xm-note::before { content: ''; position: absolute; top: -12px; left: 50%; width: 120px; height: 24px; transform: translateX(-50%) rotate(-2deg);
  background: rgba(244, 216, 146, .85); box-shadow: 0 2px 6px rgba(0, 0, 0, .12); }
.xm-note .d { font: 700 12px/1 'Outfit', Arial, sans-serif; letter-spacing: .16em; text-transform: uppercase; color: var(--xm-red); }
.xm-note h3 { margin: 8px 0 8px; font-family: 'NF Le Petit Cochon', cursive; font-variant: small-caps; font-weight: 400; font-size: 30px; line-height: 1.1; color: var(--xm-pine); }
.xm-note p { margin: 0; font-family: 'Fanwood Text', Georgia, serif; font-size: 19px; line-height: 1.55; color: var(--xm-ink); }
.xm-note .go { display: inline-block; margin-top: 16px; padding: 10px 20px; border-radius: 999px; background: var(--xm-red); color: #fff !important; text-decoration: none !important;
  font: 600 14px/1 'Outfit', Arial, sans-serif; letter-spacing: .04em; }
.xm-note .go:hover { background: var(--xm-red-d); }
@media (max-width: 900px) { .xm-doors { grid-template-columns: repeat(6, 1fr); gap: 10px; } }
@media (max-width: 560px) { .xm-cal { padding: 52px 16px 60px; } .xm-doors { grid-template-columns: repeat(4, 1fr); gap: 9px; }
  .xm-cal .sub { font-size: 17px; margin-bottom: 26px; } .xm-note { padding: 22px 20px 20px; } .xm-note h3 { font-size: 26px; } .xm-note p { font-size: 17.5px; } }

/* ---------- home: the gift card ---------- */
.xm-gift { position: relative; max-width: 1080px; margin: 64px auto; padding: 0 6%; }
.xm-gift-card { position: relative; display: grid; grid-template-columns: 1.25fr 1fr; align-items: center; gap: 30px; overflow: hidden;
  padding: 44px 48px; border-radius: 24px; background: #c9a274; color: #3a2414;
  background-image: repeating-linear-gradient(115deg, rgba(255, 255, 255, .05) 0 3px, transparent 3px 9px), radial-gradient(ellipse at 20% 10%, rgba(255, 240, 210, .45), transparent 60%);
  box-shadow: 0 20px 44px rgba(58, 42, 31, .18); }
.xm-gift-card::before { content: ''; position: absolute; top: 0; bottom: 0; right: 41%; width: 34px; background: var(--xm-red);
  box-shadow: inset 4px 0 0 rgba(255, 255, 255, .12), inset -4px 0 0 rgba(0, 0, 0, .1); }
.xm-gift-card::after { content: ''; position: absolute; left: 0; right: 0; top: 50%; height: 34px; margin-top: -17px; background: var(--xm-red); opacity: 0; }
.xm-gift-card .txt { position: relative; z-index: 2; }
.xm-gift-card h2 { margin: 0 0 12px; font-family: 'NF Le Petit Cochon', cursive; font-variant: small-caps; font-weight: 400; font-size: clamp(32px, 3.4vw, 48px); line-height: 1.08; color: var(--xm-red-d); }
.xm-gift-card p { margin: 0 0 22px; font-family: 'Fanwood Text', Georgia, serif; font-size: 20px; line-height: 1.5; color: #3a2414; }
.xm-gift-card .btns { display: flex; flex-wrap: wrap; gap: 12px; }
.xm-gift-card .btns a { display: inline-block; padding: 13px 24px; border-radius: 999px; text-decoration: none !important; font: 600 14.5px/1 'Outfit', Arial, sans-serif; letter-spacing: .03em; }
.xm-gift-card .btns a.p { background: var(--xm-red); color: #fff !important; box-shadow: 0 8px 18px rgba(140, 22, 32, .3); }
.xm-gift-card .btns a.p:hover { background: var(--xm-red-d); }
.xm-gift-card .btns a.s { background: var(--xm-paper); color: var(--xm-pine) !important; }
.xm-gift-card .btns a.s:hover { background: #fff; }
.xm-gift-card .small { margin: 16px 0 0; font: 500 13.5px/1.4 'Outfit', Arial, sans-serif; color: #5a3b22; }
.xm-gift-card .art { position: relative; z-index: 2; display: flex; justify-content: center; }
.xm-gift-card .art svg { width: min(100%, 300px); height: auto; filter: drop-shadow(0 16px 22px rgba(58, 30, 14, .28)); }
@media (max-width: 760px) { .xm-gift { margin: 44px auto; padding: 0 16px; }
  .xm-gift-card { grid-template-columns: 1fr; padding: 30px 24px 28px; gap: 8px; }
  .xm-gift-card::before { right: 7%; width: 20px; }
  .xm-gift-card .txt { padding-right: 30px; }
  .xm-gift-card .art { order: -1; } .xm-gift-card .art svg { width: 200px; } .xm-gift-card p { font-size: 18px; } }

/* ---------- home: reviews, cards, FAQ ---------- */
body.fika-xm .fika-card { background: var(--xm-paper) !important; border: 1.5px solid var(--xm-line); box-shadow: 0 8px 22px rgba(58, 42, 31, .08) !important; }
body.fika-xm .fika-card h3, body.fika-xm .fika-card .fika-note { color: var(--xm-red) !important; }
body.fika-xm .fika-icon { background: var(--xm-cream-2) !important; color: var(--xm-pine) !important; }
body.fika-xm .fika-tile { background: var(--xm-red) !important; color: #fff !important; }
body.fika-xm .fika-tile.fika-light { background: var(--xm-paper) !important; color: var(--xm-pine) !important; border-color: var(--xm-pine) !important; }
body.fika-xm .fika-faq details { background: var(--xm-paper) !important; border: 1.5px solid var(--xm-line); }
body.fika-xm .fika-faq details[open] { border-color: var(--xm-gold); }
body.fika-xm .fika-faq summary { color: var(--xm-pine) !important; }
body.fika-xm .fika-faq summary::after { color: var(--xm-red) !important; }
body.fika-xm .fika-faq .fika-answer, body.fika-xm .fika-faq .fika-answer p { color: var(--xm-ink) !important; }
body.fika-xm .fika-faq .fika-answer a { color: var(--xm-red) !important; }
/* the videos ("Loved across Lebanon"): a pine green evening with snow */
body.fika-xm #fkVideos.fika-sec { position: relative; overflow: hidden; background: var(--xm-pine-d) !important;
  background-image: radial-gradient(ellipse 70% 55% at 50% 30%, rgba(255, 214, 140, .14), transparent 70%) !important; }
body.fika-xm #fkVideos .fika-h2 { color: var(--xm-cream) !important; }
body.fika-xm #fkVideos .fika-h2 .xm-sprig { filter: brightness(1.2); }
body.fika-xm .fk-vr-sub { color: #cfe0d4 !important; }
body.fika-xm #fkVideos > * { position: relative; z-index: 3; }
body.fika-xm #fkVideos > .xm-snow { position: absolute; z-index: 1; }
body.fika-xm .fk-vr-arrow { background: var(--xm-cream) !important; box-shadow: 0 6px 18px rgba(0, 0, 0, .3) !important; }
body.fika-xm .fk-vr-arrow svg { stroke: var(--xm-pine) !important; }
body.fika-xm .fk-vr-arrow:hover { background: var(--xm-gold-l) !important; }
body.fika-xm .fk-vr-dots button { background: rgba(251, 244, 232, .35) !important; }
body.fika-xm .fk-vr-dots button.on { background: var(--xm-gold-l) !important; }
body.fika-xm .fk-vr-sound { background: rgba(18, 61, 44, .85) !important; color: var(--xm-cream) !important; }

/* ---------- About page ---------- */
body.fika-xm .fa-lede { color: var(--xm-red) !important; }
body.fika-xm .fa-say { background: var(--xm-paper) !important; color: var(--xm-ink) !important; border-color: var(--xm-gold) !important; }
body.fika-xm .fika-about .fa-step, body.fika-xm .fa-step { background: var(--xm-paper) !important; border: 1.5px solid var(--xm-line); box-shadow: 0 8px 24px rgba(58, 42, 31, .08) !important; color: var(--xm-ink); }
body.fika-xm .fika-about .fa-step::before { background: var(--xm-red) !important; color: #fff !important; }
body.fika-xm .fika-about .fa-step h3, body.fika-xm .fa-step h3 { color: var(--xm-pine) !important; }
body.fika-xm .fika-about .fa-step p, body.fika-xm .fa-step p { color: var(--xm-ink) !important; }
body.fika-xm .fika-about .fa-step a, body.fika-xm .fa-step a { color: var(--xm-red) !important; }
body.fika-xm .fa-mys-go a, body.fika-xm .fa-btns a.solid { background: var(--xm-red) !important; color: #fff !important; border-color: var(--xm-red) !important; }
body.fika-xm .fa-mys-go a:hover, body.fika-xm .fa-btns a.solid:hover { background: var(--xm-red-d) !important; }
body.fika-xm .fa-btns a.line { background: transparent !important; color: var(--xm-pine) !important; border-color: var(--xm-pine) !important; }
body.fika-xm .fa-btns a.line:hover { background: var(--xm-cream-2) !important; }

/* "Can't decide?" / "Rather pick your own?": a pine card with gold */
body.fika-xm .fs-cross { background: var(--xm-pine) !important; border: 2px solid var(--xm-gold) !important; box-shadow: 0 14px 30px rgba(18, 61, 44, .25) !important; }
body.fika-xm .fs-cross .t { color: var(--xm-gold-l) !important; }
body.fika-xm .fs-cross .s { color: var(--xm-cream) !important; }
body.fika-xm .fs-cross a.go { background: var(--xm-red) !important; color: #fff !important; border-color: var(--xm-red) !important; }
body.fika-xm .fs-cross a.go:hover { background: var(--xm-red-d) !important; }

/* ---------- footer: a snowy Swedish village at night ---------- */
body.fika-xm .fika-footer.fika-sec { background: transparent !important; }
body.fika-xm .fika-footer svg path[fill="#004aad"], body.fika-xm .fika-footer svg [fill="#004aad"] { fill: var(--xm-pine-d) !important; }
body.fika-xm .fika-footer .fika-foot-body { background: var(--xm-pine-d) !important; position: relative; }
body.fika-xm .fika-footer .fika-foot-logo { color: var(--xm-cream) !important; position: relative; }
body.fika-xm .fika-footer .fika-foot-tag, body.fika-xm .fika-footer li a { color: #e6efe8 !important; }
body.fika-xm .fika-footer li a:hover { color: var(--xm-gold-l) !important; }
body.fika-xm .fika-footer h4 { color: var(--xm-gold-l) !important; }
body.fika-xm .fika-footer .fika-foot-social a { background: rgba(251, 244, 232, .12) !important; color: var(--xm-cream) !important; }
body.fika-xm .fika-footer .fika-foot-bottom, body.fika-xm .fika-footer .fika-foot-bottom * { color: #b9cdbf !important; border-color: rgba(251, 244, 232, .14) !important; }
.xm-village { position: relative; height: 150px; overflow: hidden; }
.xm-village svg.v { position: absolute; left: 0; right: 0; bottom: 0; width: 100%; height: 100%; }
.xm-village .xm-snow { z-index: 1; }
.xm-village svg.v { z-index: 2; }
.xm-win { animation: xmWin 5s ease-in-out infinite; }
.xm-win:nth-of-type(3n) { animation-delay: -1.7s; } .xm-win:nth-of-type(4n) { animation-delay: -3.1s; }
@keyframes xmWin { 0%, 100% { opacity: 1; } 50% { opacity: .78; } }
.xm-sky i { position: absolute; width: 3px; height: 3px; border-radius: 50%; background: #fff7df; box-shadow: 0 0 6px 1px rgba(255, 240, 200, .7); animation: xmStar 3.6s ease-in-out infinite; }
@keyframes xmStar { 0%, 100% { opacity: .95; } 50% { opacity: .3; } }
.xm-greet { text-align: center; padding: 10px 6% 30px; }
.xm-greet b { display: block; font-family: 'NF Le Petit Cochon', cursive; font-variant: small-caps; font-weight: 400; font-size: clamp(30px, 3.6vw, 48px); line-height: 1.1; color: var(--xm-cream); }
.xm-greet span { display: block; margin-top: 6px; font-family: 'Fanwood Text', Georgia, serif; font-variant: small-caps; font-size: 18px; color: var(--xm-gold-l); }
@media (max-width: 760px) { .xm-village { height: 96px; } .xm-greet span { font-size: 16px; } }

/* ---------- cart, checkout, My account: warm paper, cranberry buttons ---------- */
body.fika-xm.woocommerce-page, body.fika-xm.woocommerce-account { --fika-blue: var(--xm-pine); --fika-pink: var(--xm-cream-2); }
body.fika-xm .fika-shopbar { background: rgba(251, 244, 232, .97) !important; border-bottom: 1px solid var(--xm-line); }
body.fika-xm .fika-shopbar .fs-logo { color: var(--xm-red) !important; position: relative; }
body.fika-xm .fika-shopbar nav a { color: var(--xm-pine) !important; }
body.fika-xm .fika-shopbar nav a:hover { border-bottom-color: var(--xm-red) !important; }
body.fika-xm .fika-shoptitle, body.fika-xm .fika-shoptitle p { color: var(--xm-ink) !important; }
body.fika-xm .fika-shoptitle a, body.fika-xm .fika-shoptitle .fika-back { color: var(--xm-red) !important; }
html body.fika-xm .wc-block-components-checkout-place-order-button.wc-block-components-button, html body.fika-xm .wc-block-cart__submit-button.wc-block-components-button,
html body.fika-xm .wc-block-components-checkout-place-order-button, html body.fika-xm .wc-block-cart__submit-button,
html body.fika-xm.woocommerce-account .woocommerce .button, html body.fika-xm.woocommerce-account .woocommerce button.button {
  background: var(--xm-red) !important; color: #fff !important; box-shadow: 0 8px 20px rgba(179, 32, 44, .28) !important; }
html body.fika-xm .wc-block-components-checkout-place-order-button.wc-block-components-button:hover, html body.fika-xm .wc-block-cart__submit-button.wc-block-components-button:hover,
html body.fika-xm.woocommerce-account .woocommerce .button:hover { background: var(--xm-red-d) !important; }
html body.fika-xm .wc-block-components-checkout-place-order-button *, html body.fika-xm .wc-block-cart__submit-button * { color: #fff !important; }
body.fika-xm .wc-block-checkout__form, body.fika-xm .wc-block-components-sidebar { accent-color: var(--xm-pine); }
body.fika-xm .fika-shophelp { color: var(--xm-muted) !important; }
body.fika-xm .fika-shophelp a { color: var(--xm-red) !important; }
/* the Fika inbox card at checkout: a warm paper note */
body.fika-xm .fika-texts { background: var(--xm-paper) !important; border-color: var(--xm-line) !important; }
body.fika-xm .fika-texts .ft-who b, body.fika-xm .fika-texts .ft-foot b, body.fika-xm .fika-texts .ft-next { color: var(--xm-red) !important; }
body.fika-xm .fika-texts .ft-av { background: var(--xm-pine) !important; }

/* ---------- the rewards fish wears a Santa hat ---------- */
.xm-fhat { pointer-events: none; }

/* ---------- the candy cane cursor (instead of the fish), with a sparkle over links and buttons ---------- */
body.fika-xm, body.fika-xm *, html.fika-biting body.fika-xm, html.fika-biting body.fika-xm * {
  cursor: url(data:image/png;base64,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) 10 5, auto !important;
  cursor: image-set(url(data:image/png;base64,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) 1x, url(data:image/png;base64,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) 2x) 10 5, auto !important;
}
body.fika-xm a, body.fika-xm a *, body.fika-xm button, body.fika-xm button *, body.fika-xm summary, body.fika-xm summary *,
body.fika-xm label, body.fika-xm select, body.fika-xm [role="button"], body.fika-xm [role="button"] *, body.fika-xm input[type="submit"],
body.fika-xm input[type="button"], body.fika-xm input[type="checkbox"], body.fika-xm input[type="radio"], body.fika-xm [onclick] {
  cursor: url(data:image/png;base64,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) 10 5, pointer !important;
  cursor: image-set(url(data:image/png;base64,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) 1x, url(data:image/png;base64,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) 2x) 10 5, pointer !important;
}
body.fika-xm input[type="text"], body.fika-xm input[type="email"], body.fika-xm input[type="search"], body.fika-xm input[type="tel"],
body.fika-xm input[type="number"], body.fika-xm input[type="password"], body.fika-xm input:not([type]), body.fika-xm textarea,
body.fika-xm [contenteditable="true"] { cursor: text !important; }
body.fika-xm .fika-bite { display: none !important; }

/* a click: a soft gold ring and a few snowflakes */
.xm-pop { position: fixed; width: 0; height: 0; pointer-events: none; z-index: 2147483646; }
.xm-pop::before { content: ''; position: absolute; left: -15px; top: -15px; width: 30px; height: 30px; border-radius: 50%;
  border: 2px solid rgba(214, 160, 62, .8); box-shadow: 0 0 12px rgba(244, 216, 146, .7); animation: xmPopRing .55s ease-out forwards; }
.xm-pop i { position: absolute; left: -5px; top: -5px; width: 10px; height: 10px; background: #fff; opacity: 0;
  filter: drop-shadow(0 0 2px rgba(120, 150, 170, .9));
  -webkit-mask: var(--xm-flake) center / contain no-repeat; mask: var(--xm-flake) center / contain no-repeat;
  animation: xmPopFlake .8s ease-out var(--d, 0ms) forwards; }
.xm-pop i:nth-child(even) { background: var(--xm-gold-l); }
@keyframes xmPopRing { from { transform: scale(.35); opacity: 1; } to { transform: scale(1.5); opacity: 0; } }
@keyframes xmPopFlake { 0% { transform: translate(0, 0) rotate(0) scale(.6); opacity: 0; } 15% { opacity: 1; } 100% { transform: translate(var(--x), var(--y)) rotate(160deg) scale(1); opacity: 0; } }

@media (prefers-reduced-motion: reduce) {
  .xm-bulb::after, .xm-door.today .lid, .xm-win, .xm-sky i { animation: none !important; }
  .xm-door .lid { transition: none; }
}

/* the product photos are on white: blend them into the cards' warm paper */
body.fika-xm .mx-img img { mix-blend-mode: multiply; }

/* checkout: the Fika Club invite and the delivery date in Christmas colours (the lane fills like a candy cane) */
body.fika-xm .fika-signcard { background: linear-gradient(120deg, var(--xm-paper) 0%, var(--xm-paper) 55%, #f6e3c8 100%) !important;
  border-color: var(--xm-gold-l) !important; box-shadow: 0 10px 30px rgba(58, 42, 31, .10) !important; color: var(--xm-ink) !important; }
body.fika-xm .fika-signcard .fsc-tag { background: var(--xm-red) !important; }
body.fika-xm .fika-signcard b.fsc-title { color: var(--xm-red) !important; }
body.fika-xm .fika-signcard .fsc-sub b, body.fika-xm .fika-signcard .fsc-cp i { color: var(--xm-pine) !important; }
body.fika-xm .fika-signcard .fsc-cp.is-spin i { color: var(--xm-red) !important; }
body.fika-xm .fika-signcard .fsc-lane { background: var(--xm-cream-2) !important; }
body.fika-xm .fika-signcard .fsc-fill { background: repeating-linear-gradient(135deg, var(--xm-red) 0 6px, #fffaf3 6px 12px) !important; box-shadow: inset 0 0 0 1px rgba(140, 22, 32, .35); }
body.fika-xm .fika-signcard .fsc-chips span { background: var(--xm-cream-2) !important; color: var(--xm-pine) !important; }
body.fika-xm .fika-signcard .fsc-go { background: var(--xm-red) !important; color: #fff !important; }
body.fika-xm .fika-signcard .fsc-go:hover { background: var(--xm-red-d) !important; }
body.fika-xm .fika-signcard .fsc-warn { color: var(--xm-red-d) !important; }
body.fika-xm .fika-eta { background: #eaf2ec !important; color: var(--xm-pine-d) !important; border: 1px solid #cfe0d4; }
body.fika-xm .fika-eta b { color: var(--xm-pine) !important; }
body.fika-xm .fika-eta small, body.fika-xm .fika-nab { color: var(--xm-muted) !important; }
body.fika-xm .fika-bagviz { border-bottom-color: var(--xm-line) !important; }
body.fika-xm .fika-bagviz .fbv-title, body.fika-xm .fika-bagviz .fbv-kg { color: var(--xm-pine) !important; }

/* the hero words on a frosted window pane, so they read easily over the busy candy photo */
body.fika-xm .fika-hero .fika-content, body.fika-xm .fika-hero .fsh-in {
  background: rgba(255, 250, 243, .80); -webkit-backdrop-filter: blur(7px) saturate(1.1); backdrop-filter: blur(7px) saturate(1.1);
  border-radius: 26px; box-shadow: 0 18px 40px rgba(70, 24, 14, .18), inset 0 0 0 1px rgba(255, 255, 255, .7); }
body.fika-xm .fika-hero .fika-content { max-width: 620px; margin: auto 0 78px max(6%, calc((100vw - 1320px) / 2)); padding: 26px 32px 24px; box-sizing: border-box; }
body.fika-xm .fika-hero .fsh-in { padding: 24px 30px 22px; }
body.fika-xm .fika-hero .fika-title, body.fika-xm .fika-hero .fsh-title { text-shadow: none !important; }
body.fika-xm .fika-hero .fika-text, body.fika-xm .fika-hero .fsh-text { color: var(--xm-ink) !important; text-shadow: none !important; }
body.fika-xm .fika-hero .fika-text { margin-bottom: 18px; }
body.fika-xm .fika-hero .fsh-kicker { color: var(--xm-muted) !important; text-shadow: none !important; }
body.fika-xm .xm-count { margin: 0; background: var(--xm-cream-2); box-shadow: none; }
@media (max-width: 760px) {
  body.fika-xm .fika-hero .fika-content { margin: auto 12px 40px; padding: 18px 18px 16px; max-width: none; border-radius: 20px; }
  body.fika-xm .fika-hero .fsh-in { padding: 16px 16px 14px; border-radius: 20px; }
  body.fika-xm .fika-hero .fika-text { margin-bottom: 12px; }
}
@media (min-width: 761px) { .xm-bulb { transform: scale(1.25); } }

/* Santa and his sleigh drift across the top of the big photo every half minute or so (behind the words, never in the way) */
.xm-ride { position: absolute; left: 0; right: 0; height: 136px; z-index: 2; pointer-events: none; overflow: hidden; }
.xm-santa { position: absolute; left: 0; top: 12px; width: 320px; transform: translateX(-350px); animation: xmRide 30s linear 2s infinite; }
.xm-santa .b { animation: xmBob 2.4s ease-in-out infinite; }
.xm-santa svg { display: block; width: 100%; height: auto; overflow: visible; filter: drop-shadow(0 0 6px rgba(255, 250, 243, .75)) drop-shadow(0 8px 10px rgba(40, 20, 10, .28)); }
.xm-santa .nose { animation: xmTwinkle 1.4s ease-in-out infinite; }
.xm-santa .tr { animation: xmTrail 1.2s ease-in-out infinite; }
@keyframes xmRide { 0% { transform: translateX(-350px); } 62% { transform: translateX(calc(100vw + 40px)); } 100% { transform: translateX(calc(100vw + 40px)); } }
@keyframes xmBob { 0%, 100% { transform: translateY(0) rotate(-2deg); } 50% { transform: translateY(-9px) rotate(1deg); } }
@keyframes xmTrail { 0%, 100% { opacity: .5; } 50% { opacity: 1; } }
@media (max-width: 760px) { .xm-ride { height: 84px; } .xm-santa { top: 10px; width: 200px; animation-duration: 22s; } }
@media (prefers-reduced-motion: reduce) { .xm-ride { display: none; } }


/* a click: little wrapped presents pop out around the candy cane */
.xm-pop b { position: absolute; left: 0; top: 0; margin: -8px 0 0 -8px; opacity: 0; filter: drop-shadow(0 2px 2px rgba(40, 20, 10, .25));
  animation: xmGift 1.05s cubic-bezier(.2, .8, .3, 1) var(--d, 0ms) forwards; }
.xm-pop b svg { display: block; width: 100%; height: 100%; }
@keyframes xmGift { 0% { transform: translate(0, 0) scale(.2) rotate(0); opacity: 0; } 18% { opacity: 1; }
  55% { transform: translate(var(--x), var(--y)) scale(1.08) rotate(var(--r)); opacity: 1; }
  100% { transform: translate(var(--x), calc(var(--y) + 16px)) scale(.9) rotate(var(--r)); opacity: 0; } }
@media (prefers-reduced-motion: reduce) { .xm-pop b { display: none; } }

/* gift cards: the window */
/* the Gift cards page (/gift-cards/): words and steps on the left, the card and form on the right; one column on a phone */
.xm-gcp { background: #fffaf3; color: #3a2a1f; font: 16px/1.5 Outfit, Arial, sans-serif; box-sizing: border-box; width: 100vw; max-width: 100vw !important; margin-left: calc(50% - 50vw) !important; margin-right: calc(50% - 50vw) !important; overflow-x: clip; }
.xm-gcp-in { max-width: 1120px; margin: 0 auto; padding: 150px max(18px, 5%) 80px; display: grid; grid-template-columns: minmax(0, 1fr); grid-template-areas: "top" "form" "how" "perk"; gap: 26px; }
@media (min-width: 900px) { .xm-gcp-in { grid-template-columns: minmax(0, 1fr) minmax(0, 520px); grid-template-areas: "top form" "how form" "perk form"; grid-template-rows: auto auto 1fr; column-gap: 56px; align-items: start; padding-top: 170px; } .xm-gcp-form { position: sticky; top: 110px; } }
.xm-gcp-top { grid-area: top; }
.xm-gcp-kick { margin: 0 0 4px; font-family: 'Fanwood Text', Georgia, serif; font-variant: small-caps; font-size: 19px; color: #1d5a42; }
.xm-gcp-top h1 { margin: 0 0 12px; font: 400 clamp(44px, 6vw, 72px)/1 'NF Le Petit Cochon', cursive; font-variant: small-caps; color: #b3202c; }
.xm-gcp-top p { margin: 0; font-size: 18px; color: #6f5c4d; max-width: 46ch; }
.xm-gcp-form { grid-area: form; }
.xm-gcp-how { grid-area: how; list-style: none; counter-reset: s; margin: 0; padding: 0; display: grid; gap: 14px; max-width: 46ch; }
.xm-gcp-how li { counter-increment: s; position: relative; padding: 2px 0 0 52px; min-height: 38px; color: #6f5c4d; }
.xm-gcp-how li::before { content: counter(s); position: absolute; left: 0; top: 0; width: 38px; height: 38px; border-radius: 50%; background: #fdeaf2; border: 1px solid rgba(201, 150, 70, .55); color: #b3202c; font: 400 22px/38px 'Bebas Neue', Arial, sans-serif; text-align: center; }
.xm-gcp-how b { color: #3a2a1f; }
.xm-gcp-perk { grid-area: perk; margin: 0; max-width: 46ch; padding: 14px 16px; border-radius: 14px; background: #fdeaf2; border: 1px solid rgba(201, 150, 70, .55); color: #7a2e3a; } .xm-gcp-perk b { color: #b3202c; }
.xm-gc-sheet { background: #fff; color: #3a2a1f; border: 1px solid #efe0cb; border-radius: 22px; padding: 20px 18px 22px; box-shadow: 0 18px 40px -28px rgba(58, 42, 31, .45); font: 16px/1.45 Outfit, Arial, sans-serif; text-align: left; }
@media (min-width: 761px) { .xm-gc-sheet { padding: 26px 28px; } }
.xm-gc-card { position: relative; overflow: hidden; border-radius: 18px; padding: 18px 20px; color: #7a2e3a; background: radial-gradient(circle at 86% 8%, rgba(255, 255, 255, .85), transparent 38%), radial-gradient(circle at 8% 100%, rgba(214, 160, 62, .18), transparent 45%), linear-gradient(140deg, #fdeaf2 0%, #f8d6e3 55%, #f3c4d6 100%); border: 1px solid rgba(201, 150, 70, .55); box-shadow: inset 0 0 0 5px rgba(255, 250, 243, .55), inset 0 0 0 6px rgba(201, 150, 70, .35), 0 16px 30px -18px rgba(179, 32, 44, .55); min-height: 170px; display: flex; flex-direction: column; justify-content: space-between; gap: 10px; }
.xm-gc-card::after { content: ""; position: absolute; inset: 0; background: linear-gradient(115deg, transparent 40%, rgba(255, 255, 255, .45) 50%, transparent 60%); pointer-events: none; }
.xm-gc-card .t { display: flex; justify-content: space-between; align-items: center; font-size: 13px; letter-spacing: .12em; text-transform: uppercase; color: #a5737c; }
.xm-gc-card .k { font: 400 34px/1 'NF Le Petit Cochon', cursive; font-variant: small-caps; letter-spacing: 0; text-transform: none; color: #b3202c; }
.xm-gc-card .v { font: 400 52px/1 'Bebas Neue', Arial, sans-serif; color: #b3202c; }
.xm-gc-card .w { font-size: 14px; color: #7a2e3a; } .xm-gc-card .w b { font-weight: 600; }
.xm-gc-card .m { font: italic 16px/1.3 'Fanwood Text', Georgia, serif; color: #8a3a48; overflow-wrap: anywhere; }
.xm-gc-card, .xm-gc-card .k, .xm-gc-card .v, .xm-gc-card .w, .xm-gc-card .m, .xm-gc-card .t { transition: background .35s ease, color .35s ease, border-color .35s ease; }
/* $50 to $99: rose */
.xm-gc-card.tr-rose { color: #6e1f2d; background: radial-gradient(circle at 86% 8%, rgba(255, 255, 255, .7), transparent 38%), radial-gradient(circle at 8% 100%, rgba(214, 160, 62, .25), transparent 45%), linear-gradient(140deg, #f7c9d8 0%, #efb0c5 55%, #e597b2 100%); border-color: rgba(201, 150, 70, .85); box-shadow: inset 0 0 0 5px rgba(255, 247, 249, .5), inset 0 0 0 6px rgba(201, 150, 70, .6), 0 16px 30px -18px rgba(156, 22, 38, .6); }
.xm-gc-card.tr-rose .k, .xm-gc-card.tr-rose .v { color: #9c1626; }
.xm-gc-card.tr-rose .t { color: #8f4a5a; } .xm-gc-card.tr-rose .w { color: #6e1f2d; } .xm-gc-card.tr-rose .m { color: #7a2333; }
/* $100 and more: velvet */
.xm-gc-card.tr-velvet { color: #f7e6d0; background: radial-gradient(circle at 86% 8%, rgba(255, 220, 160, .28), transparent 40%), linear-gradient(140deg, #8a1f33 0%, #6a1627 55%, #4c0e1b 100%); border-color: rgba(201, 150, 70, .9); box-shadow: inset 0 0 0 5px rgba(76, 14, 27, .4), inset 0 0 0 6px rgba(201, 150, 70, .75), 0 18px 32px -18px rgba(76, 14, 27, .9); }
.xm-gc-card.tr-velvet::after { background: linear-gradient(115deg, transparent 40%, rgba(255, 226, 170, .18) 50%, transparent 60%); }
.xm-gc-card.tr-velvet .k, .xm-gc-card.tr-velvet .v { color: #e9c27a; }
.xm-gc-card.tr-velvet .t { color: #d8b48a; } .xm-gc-card.tr-velvet .w { color: #f7e6d0; } .xm-gc-card.tr-velvet .m { color: #f3d9c0; }
.xm-gc label { display: block; font-size: 13px; font-weight: 600; color: #6f5c4d; margin: 14px 0 5px; }
.xm-gc input, .xm-gc textarea { width: 100%; box-sizing: border-box; font: 16px Outfit, Arial, sans-serif; color: #3a2a1f; background: #fff; border: 1px solid #d9c3a3; border-radius: 10px; min-height: 46px; padding: 10px 12px; }
.xm-gc textarea { min-height: 64px; resize: vertical; }
.xm-gc input:focus, .xm-gc textarea:focus, .xm-gc button:focus-visible { outline: 2px solid #1d5a42; outline-offset: 2px; }
.xm-gc-picks { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 6px; }
.xm-gc-picks button { border: 1.5px solid #e9d7bd; background: #fff; color: #3a2a1f; border-radius: 12px; min-height: 46px; font: 600 16px Outfit, Arial, sans-serif; cursor: pointer; }
.xm-gc-picks button[aria-pressed="true"] { border-color: #1d5a42; background: #e7f0ea; color: #1d5a42; }
.xm-gc-amt { display: grid; grid-template-columns: auto minmax(0, 1fr); align-items: center; gap: 8px; margin-top: 8px; }
.xm-gc-amt span { font-weight: 700; font-size: 20px; color: #1d5a42; }
.xm-gc-seg { display: grid; grid-template-columns: 1fr 1fr; gap: 4px; background: #f4e6d1; padding: 4px; border-radius: 12px; }
.xm-gc-seg button { border: 0; background: none; border-radius: 9px; min-height: 42px; font: 600 14px Outfit, Arial, sans-serif; color: #3a2a1f; cursor: pointer; }
.xm-gc-seg button[aria-pressed="true"] { background: #fff; color: #1d5a42; box-shadow: 0 1px 4px rgba(0, 0, 0, .12); }
.xm-gc-hint { font-size: 13px; color: #6f5c4d; margin: 6px 0 0; }
.xm-gc-err { font-size: 14px; color: #b3202c; font-weight: 600; margin: 8px 0 0; }
.xm-gc-err:empty { display: none; }
.xm-gc-go { width: 100%; border: 0; border-radius: 12px; min-height: 52px; margin-top: 16px; background: #b3202c; color: #fff; font: 600 17px Outfit, Arial, sans-serif; cursor: pointer; }
.xm-gc-go:disabled { opacity: .6; cursor: default; }
/* a bag holding only gift cards: no Fika Club grams, no bag drawing, no delivery dates at checkout */
body.xm-gc-only .fika-signcard, body.xm-gc-only .fika-bagviz, body.xm-gc-only .fika-eta { display: none !important; }
body.xm-gc-only .wc-block-checkout__sidebar:not(:has(> :not(.fika-bagviz))) { display: none !important; }

/* the usual "Order confirmed" popup at Christmas: a heading over the order confirmation (fika-christmas.js) */
.xm-oc-conf { display: flex; align-items: center; justify-content: center; gap: 8px; margin: 0 0 8px; color: var(--xm-pine, #1d5a42);
  font: 600 12.5px/1.2 'Outfit', Arial, sans-serif; letter-spacing: .14em; text-transform: uppercase; }
.xm-oc-conf::before, .xm-oc-conf::after { content: ''; width: 18px; height: 1.5px; background: #d6a03e; }
.fkoc-card[data-xm] .fkoc-h { margin-left: 34px; margin-right: 34px; font-size: 30px; line-height: 1.1; }
@media (max-width: 480px) { .fkoc-card[data-xm] .fkoc-h { font-size: 28px; } }
/* ---------- Christmas dice: the notes before ordering, with two small 3D dice (fika-christmas-dice-note.js) ---------- */
.xm-dice2 { --s: 22px; display: inline-flex; gap: 7px; flex: none; padding: 2px 3px; perspective: 260px; }
.xm-die { --h: calc(var(--s) / 2); position: relative; display: block; width: var(--s); height: var(--s); transform-style: preserve-3d;
  transform: rotateX(-26deg) rotateY(-38deg); animation: xmDieTurn 7s cubic-bezier(.5, 0, .3, 1) infinite; }
.xm-die-blue { transform: rotateX(-26deg) rotateY(34deg) rotateZ(4deg); animation-name: xmDieTurn2; animation-delay: -3.5s; }
@keyframes xmDieTurn { 0%, 72% { transform: rotateX(-26deg) rotateY(-38deg) rotate3d(1, 1, 0, 0deg); } 100% { transform: rotateX(-26deg) rotateY(-38deg) rotate3d(1, 1, 0, 360deg); } }
@keyframes xmDieTurn2 { 0%, 72% { transform: rotateX(-26deg) rotateY(34deg) rotateZ(4deg) rotate3d(1, -1, 0, 0deg); } 100% { transform: rotateX(-26deg) rotateY(34deg) rotateZ(4deg) rotate3d(1, -1, 0, -360deg); } }
.xm-die > b { position: absolute; inset: 0; display: grid; grid-template: repeat(3, 1fr) / repeat(3, 1fr); padding: 15%; box-sizing: border-box; border-radius: 16%;
  -webkit-backface-visibility: hidden; backface-visibility: hidden; }
.xm-die > b > i, .xm-die > b > u { display: block; width: 76%; height: 76%; align-self: center; justify-self: center; border-radius: 50%; }
.xm-die > b.f1 { transform: translateZ(var(--h)); }
.xm-die > b.f6 { transform: rotateY(180deg) translateZ(var(--h)); }
.xm-die > b.f2 { transform: rotateY(90deg) translateZ(var(--h)); filter: brightness(.86); }
.xm-die > b.f5 { transform: rotateY(-90deg) translateZ(var(--h)); filter: brightness(.94); }
.xm-die > b.f3 { transform: rotateX(90deg) translateZ(var(--h)); filter: brightness(1.04); }
.xm-die > b.f4 { transform: rotateX(-90deg) translateZ(var(--h)); filter: brightness(.9); }
.xm-die > em { position: absolute; inset: 3%; display: block; }
.xm-die > em:nth-of-type(2) { transform: rotateX(90deg); }
.xm-die > em:nth-of-type(3) { transform: rotateY(90deg); }
.xm-die-pink > b { background: linear-gradient(145deg, #ffd6e6, #f3a6c6); box-shadow: inset 0 0 0 .5px rgba(150, 40, 90, .25); }
.xm-die-pink > b > i { background: #004aad; }
.xm-die-pink > em { background: #f2a3c4; }
.xm-die-blue > b { background: linear-gradient(145deg, #2a73d6, #0045a3); }
.xm-die-blue > b > i { background: #ffffff; }
.xm-die-blue > em { background: #0a4ba8; }

/* the header line (home page, shop pages) */
.xm-dice-pill { display: flex; align-items: center; gap: 11px; width: fit-content; max-width: 100%; box-sizing: border-box; margin: 12px 0 0; padding: 8px 16px 8px 10px;
  border-radius: 14px; background: #123d2c; color: #fbf4e8 !important; text-decoration: none !important; font: 500 14.5px/1.35 'Outfit', 'Open Sans', Arial, sans-serif;
  box-shadow: 0 8px 18px rgba(18, 61, 44, .22), inset 0 0 0 1px rgba(244, 216, 146, .35); }
.xm-dice-pill > span > b { color: #f4d892; font-weight: 600; }
a.xm-dice-pill:hover { background: #0e3022; }
.fika-hero .fika-content > .xm-count + .xm-dice-pill { margin-top: 10px; }

/* the bag and the checkout (the text rules name the text only: the dice faces are <b> and <span> too) */
.xm-dice-note { display: flex; align-items: center; gap: 12px; margin: 10px 0 12px; padding: 11px 14px 11px 10px; border-radius: 14px; text-align: left;
  background: #fbf4e8; border: 1px solid #e9d7bd; color: #3a2a1f; font: 400 14px/1.4 'Outfit', 'Open Sans', Arial, sans-serif; }
.xm-dice-note > div { min-width: 0; }
.xm-dice-note > div > b { display: block; margin-bottom: 1px; color: #b3202c; font: 600 12.5px/1.3 'Outfit', 'Open Sans', Arial, sans-serif; letter-spacing: .1em; text-transform: uppercase; }
.xm-dice-note > div > span { display: block; }
.xm-dice-note.is-co { margin: 0 0 12px; font-size: 15px; }
.xm-dice-note.is-bag .xm-dice2 { --s: 19px; gap: 6px; }
@media (max-width: 760px) {
  .xm-dice-pill { font-size: 13.5px; padding: 7px 13px 7px 9px; gap: 9px; }
  .xm-dice-pill .xm-dice2 { --s: 19px; gap: 6px; }
}
@media (prefers-reduced-motion: reduce) { .xm-die { animation: none; } }
FIKA_XM_CSS
	. "\n</style>\n";
}, 99 );

add_action( 'wp_footer', function () {
	if ( ! fika_xm_on() ) {
		return;
	}
	echo "<script id=\"fika-xm-js\">\n" . <<<'FIKA_XM_JS'
/* Fika Christmas: decorations only (snow, fairy lights, Santa hats, a gift card, a snowy village).
   Needs body.fika-xm. Every part is optional: if one fails, the page and the rest carry on. */
(function () {
	var b = document.body;
	if (!b || !b.classList.contains('fika-xm')) { return; }
	var reduce = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
	var small = window.matchMedia ? window.matchMedia('(max-width: 760px)').matches : false;
	function safe(f) { try { f(); } catch (e) { if (window.console) { console.warn('fika christmas:', e); } } }
	function div(cls, html) { var d = document.createElement('div'); d.className = cls; if (html) { d.innerHTML = html; } return d; }
	// stretch a part to the full width of the page, whatever column it sits in
	var bleeds = [];
	function bleed(el) {
		bleeds.push(el);
		fit(el);
	}
	function fit(el) {
		el.style.marginLeft = '0px'; el.style.marginRight = '0px'; el.style.width = 'auto'; el.style.maxWidth = 'none';
		var W = document.documentElement.clientWidth, r = el.getBoundingClientRect();
		el.style.width = W + 'px';
		el.style.marginLeft = (-r.left) + 'px';
		el.style.marginRight = '0px';
	}
	var bt;
	window.addEventListener('resize', function () { clearTimeout(bt); bt = setTimeout(function () { bleeds.forEach(fit); }, 120); });
	window.addEventListener('load', function () { bleeds.forEach(fit); });

	// today in Beirut
	var today = (function () {
		try {
			var p = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Beirut', year: 'numeric', month: 'numeric', day: 'numeric' }).formatToParts(new Date()), o = {};
			p.forEach(function (x) { o[x.type] = +x.value; });
			return { y: o.year, m: o.month, d: o.day };
		} catch (e) { var n = new Date(); return { y: n.getFullYear(), m: n.getMonth() + 1, d: n.getDate() }; }
	})();
	var home = b.classList.contains('home') || location.pathname === '/';

	/* ---------- little drawings ---------- */
	var HOLLY = '<svg class="xm-sprig" viewBox="0 0 40 28" aria-hidden="true"><path d="M20 15C14 4 4 6 1 10c4 0 5 3 4 5 3-1 5 1 5 4 2-2 5-2 6 0 1-2 3-3 4-4z" fill="#1d5a42"/>' +
		'<path d="M20 15c6-11 16-9 19-5-4 0-5 3-4 5-3-1-5 1-5 4-2-2-5-2-6 0-1-2-3-3-4-4z" fill="#2b7456"/>' +
		'<path d="M20 15C14 6 8 8 5 11M20 15c6-9 12-7 15-4" fill="none" stroke="#123d2c" stroke-width="1" opacity=".5"/>' +
		'<circle cx="17" cy="18" r="4" fill="#c42634"/><circle cx="23.5" cy="18.5" r="4" fill="#b3202c"/><circle cx="20" cy="13" r="4" fill="#d02f3c"/>' +
		'<circle cx="18.6" cy="11.8" r="1.2" fill="#fff" opacity=".7"/></svg>';
	var HAT = '<svg class="xm-hat" viewBox="0 0 64 54" aria-hidden="true"><path d="M8 40C14 18 30 6 48 6c7 0 12 4 13 10-9-1-16 4-20 18z" fill="#c4202e"/>' +
		'<path d="M8 40C14 18 30 6 48 6c-12 4-22 16-26 32z" fill="#e0353f" opacity=".55"/>' +
		'<rect x="3" y="34" width="44" height="14" rx="7" fill="#fffaf3"/><circle cx="58" cy="18" r="6.5" fill="#fffaf3"/></svg>';
	var BOW = '<svg class="bow" viewBox="0 0 60 38" aria-hidden="true"><path d="M30 19C22 4 6 2 5 12c-1 9 13 10 25 7z" fill="#d6a03e" stroke="#8c6420" stroke-width="2"/>' +
		'<path d="M30 19c8-15 24-17 25-7 1 9-13 10-25 7z" fill="#d6a03e" stroke="#8c6420" stroke-width="2"/><circle cx="30" cy="19" r="5.5" fill="#f4d892" stroke="#8c6420" stroke-width="1.6"/></svg>';
	var STAR = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1.8l2.9 6.6 7.2.7-5.4 4.8 1.6 7.1L12 17.3 5.7 21l1.6-7.1L1.9 9.1l7.2-.7z" fill="currentColor"/></svg>';
	var ICON = {
		candle: '<rect x="20" y="22" width="8" height="20" rx="2" fill="#b3202c"/><path d="M24 8c4 5 4 9 0 12-4-3-4-7 0-12z" fill="#f2b33d"/><path d="M24 12c2 3 2 5 0 7-2-2-2-4 0-7z" fill="#fff1c1"/><rect x="16" y="41" width="16" height="3" rx="1.5" fill="#a3773f"/>',
		star: '<path d="M24 5l5.5 12.4 13.5 1.3-10.2 9 3 13.3L24 34.2 12.2 41l3-13.3L5 18.7l13.5-1.3z" fill="#d6a03e"/>',
		heart: '<path d="M24 41C10 31 5 24 5 17c0-6 5-10 10-10 4 0 7 2 9 6 2-4 5-6 9-6 5 0 10 4 10 10 0 7-5 14-19 24z" fill="#b3202c"/><path d="M12 15c1-3 3-4 5-4" stroke="#fff" stroke-width="2" stroke-linecap="round" opacity=".6"/>',
		tree: '<path d="M24 6l9 12h-5l9 11h-6l9 11H8l9-11h-6l9-11h-5z" fill="#1d5a42"/><rect x="21" y="40" width="6" height="5" fill="#7a4e2a"/><circle cx="19" cy="24" r="2" fill="#b3202c"/><circle cx="29" cy="31" r="2" fill="#d6a03e"/><circle cx="21" cy="35" r="2" fill="#b3202c"/><path d="M24 2l1.3 3 3.2.3-2.4 2.1.7 3.1L24 8.9l-2.8 1.6.7-3.1-2.4-2.1 3.2-.3z" fill="#d6a03e"/>',
		bell: '<path d="M24 7c-7 0-11 6-11 13 0 8-3 11-5 13h32c-2-2-5-5-5-13 0-7-4-13-11-13z" fill="#d6a03e"/><circle cx="24" cy="37" r="4" fill="#a3773f"/><path d="M18 33h12" stroke="#a3773f" stroke-width="2"/><path d="M20 5c1-2 7-2 8 0" stroke="#b3202c" stroke-width="3" fill="none" stroke-linecap="round"/>',
		gift: '<rect x="8" y="18" width="32" height="24" rx="3" fill="#b3202c"/><rect x="6" y="13" width="36" height="8" rx="2" fill="#c42634"/><rect x="21" y="13" width="6" height="29" fill="#d6a03e"/><path d="M24 13c-4-7-12-7-11-2 1 3 7 3 11 2zM24 13c4-7 12-7 11-2-1 3-7 3-11 2z" fill="none" stroke="#d6a03e" stroke-width="2.4"/>',
		flake: '<g fill="none" stroke="#5c8fb0" stroke-width="2.4" stroke-linecap="round"><path d="M24 5v38M7.5 14.5l33 19M7.5 33.5l33-19"/><path d="M19 9l5 5 5-5M19 39l5-5 5 5M7 19.5l6.8-1.8L12 11M41 28.5l-6.8 1.8L36 37M7 28.5l6.8 1.8L12 37M41 19.5l-6.8-1.8L36 11"/></g>',
		cup: '<path d="M10 18h24v12c0 7-5 12-12 12s-12-5-12-12z" fill="#b3202c"/><path d="M34 21h3c4 0 4 9 0 9h-3" fill="none" stroke="#b3202c" stroke-width="3"/><path d="M16 14c-2-3 2-4 0-8M22 14c-2-3 2-4 0-8M28 14c-2-3 2-4 0-8" stroke="#a3773f" stroke-width="2" fill="none" stroke-linecap="round"/><rect x="10" y="21" width="24" height="3" fill="#fff" opacity=".35"/>',
		ginger: '<circle cx="24" cy="12" r="7" fill="#b9793f"/><path d="M14 22h20l6 6-3 3-5-4v8l5 9-4 2-9-8-9 8-4-2 5-9v-8l-5 4-3-3z" fill="#b9793f"/><circle cx="21.5" cy="11" r="1.2" fill="#fff"/><circle cx="26.5" cy="11" r="1.2" fill="#fff"/><path d="M21 14.5c2 1.5 4 1.5 6 0" stroke="#fff" stroke-width="1.3" fill="none" stroke-linecap="round"/><circle cx="24" cy="25" r="1.6" fill="#b3202c"/><circle cx="24" cy="30" r="1.6" fill="#1d5a42"/>',
		goat: '<path d="M12 22c0-5 4-8 9-8h11l4-6 2 1-2 6 4 3-2 3h-4v14h-3V27H19v8h-3V25c-2 0-4-1-4-3z" fill="#d9b36a"/><path d="M33 8c-3-1-5 1-4 4M37 8c3-2 6 0 5 3" stroke="#a3773f" stroke-width="2" fill="none"/><path d="M15 21h20" stroke="#b3202c" stroke-width="2.4"/><path d="M15 25h18" stroke="#b3202c" stroke-width="2.4"/>',
		crown: '<rect x="9" y="30" width="30" height="7" rx="3.5" fill="#2b7456"/><circle cx="12" cy="31" r="2" fill="#b3202c"/><circle cx="36" cy="31" r="2" fill="#b3202c"/><rect x="13" y="18" width="4" height="12" rx="1" fill="#fffaf3"/><rect x="22" y="16" width="4" height="14" rx="1" fill="#fffaf3"/><rect x="31" y="18" width="4" height="12" rx="1" fill="#fffaf3"/><path d="M15 10c2 3 2 5 0 7-2-2-2-4 0-7zM24 8c2 3 2 5 0 7-2-2-2-4 0-7zM33 10c2 3 2 5 0 7-2-2-2-4 0-7z" fill="#f2b33d"/>',
		moon: '<path d="M30 6a18 18 0 1 0 12 30A15 15 0 0 1 30 6z" fill="#d6a03e"/><circle cx="12" cy="12" r="1.6" fill="#d6a03e"/><circle cx="40" cy="10" r="1.2" fill="#d6a03e"/>',
		candy: '<path d="M30 40V17a6 6 0 0 0-12 0" fill="none" stroke="#fffaf3" stroke-width="7" stroke-linecap="round"/><path d="M30 40V17a6 6 0 0 0-12 0" fill="none" stroke="#b3202c" stroke-width="7" stroke-linecap="round" stroke-dasharray="4 5"/>',
		bun: '<path d="M10 30c0-10 8-14 14-14s14 4 14 14c-3 6-25 6-28 0z" fill="#e8a93a"/><path d="M16 24c3-5 10-6 14-2M18 31c4 2 10 2 14-1" stroke="#c2801c" stroke-width="2" fill="none" stroke-linecap="round"/><circle cx="17" cy="23" r="2" fill="#5a2a12"/><circle cx="31" cy="29" r="2" fill="#5a2a12"/>',
		house: '<path d="M8 24l16-14 16 14v18H8z" fill="#b3202c"/><path d="M5 25l19-17 19 17" fill="none" stroke="#fffaf3" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/><rect x="14" y="28" width="7" height="7" fill="#f4d892"/><rect x="27" y="28" width="7" height="14" fill="#7a2a1e"/>'
	};
	function icon(k) { return '<svg viewBox="0 0 48 48" aria-hidden="true">' + ICON[k] + '</svg>'; }

	/* ---------- a gentle snowfall on a canvas (paused when off screen or the tab is hidden) ---------- */
	function snow(host, opt) {
		opt = opt || {};
		var c = document.createElement('canvas');
		c.className = 'xm-snow';
		c.setAttribute('aria-hidden', 'true');
		host.appendChild(c);
		var ctx = c.getContext('2d'), W = 0, H = 0, dpr = Math.min(window.devicePixelRatio || 1, 2), flakes = [], on = false, raf = 0;
		var density = opt.density || (small ? 0.00009 : 0.00007), tint = opt.tint || '255,255,255';
		function size() {
			var r = host.getBoundingClientRect();
			W = Math.max(1, r.width); H = Math.max(1, r.height);
			c.width = Math.round(W * dpr); c.height = Math.round(H * dpr);
			ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
			var n = Math.min(opt.max || 120, Math.round(W * H * density));
			while (flakes.length < n) { flakes.push(make(true)); }
			flakes.length = n;
			if (reduce) { draw(); }
		}
		function make(any) {
			var r = Math.random() * (opt.big || 2.6) + 0.9;
			return { x: Math.random() * W, y: any ? Math.random() * H : -6, r: r, v: 0.25 + r * 0.14 + Math.random() * 0.25, w: Math.random() * Math.PI * 2, a: 0.75 + Math.random() * 0.25, rot: Math.random() * Math.PI, spin: (Math.random() - 0.5) * 0.02 };
		}
		function draw() {
			ctx.clearRect(0, 0, W, H);
			for (var i = 0; i < flakes.length; i++) {
				var f = flakes[i];
				if (opt.crystal && f.r > 2.6) {
					// a real six-armed snowflake, with a soft blue-grey edge so it shows on the pale photos
					var L = f.r * 1.9;
					ctx.save(); ctx.translate(f.x, f.y); ctx.rotate(f.rot);
					for (var pass = 0; pass < 2; pass++) {
						ctx.beginPath();
						for (var k = 0; k < 6; k++) {
							var an = k * Math.PI / 3, cx = Math.cos(an), sy = Math.sin(an);
							ctx.moveTo(0, 0); ctx.lineTo(cx * L, sy * L);
							var m = L * 0.55, bx = cx * m, by = sy * m, bl = L * 0.32;
							ctx.moveTo(bx, by); ctx.lineTo(bx + Math.cos(an + 0.7) * bl, by + Math.sin(an + 0.7) * bl);
							ctx.moveTo(bx, by); ctx.lineTo(bx + Math.cos(an - 0.7) * bl, by + Math.sin(an - 0.7) * bl);
						}
						ctx.lineCap = 'round';
						if (pass === 0) { ctx.lineWidth = 3; ctx.strokeStyle = 'rgba(95,120,155,' + (f.a * 0.45) + ')'; }
						else { ctx.lineWidth = 1.4; ctx.strokeStyle = 'rgba(' + tint + ',' + f.a + ')'; }
						ctx.stroke();
					}
					ctx.restore();
				} else {
					ctx.beginPath(); ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
					ctx.fillStyle = 'rgba(' + tint + ',' + f.a + ')'; ctx.fill();
					if (opt.ring || opt.crystal) { ctx.lineWidth = 0.9; ctx.strokeStyle = 'rgba(95,120,155,' + (f.a * 0.45) + ')'; ctx.stroke(); }
				}
			}
		}
		function step() {
			for (var i = 0; i < flakes.length; i++) {
				var f = flakes[i];
				f.w += 0.012; f.rot += f.spin || 0; f.y += f.v; f.x += Math.sin(f.w) * 0.35 + (opt.wind || 0.08);
				if (f.y > H + 6 || f.x > W + 8 || f.x < -8) { flakes[i] = make(false); flakes[i].x = Math.random() * W; }
			}
			draw();
			raf = on ? requestAnimationFrame(step) : 0;
		}
		function go(v) { on = v && !document.hidden && !reduce; if (on && !raf) { raf = requestAnimationFrame(step); } }
		size();
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (es) { go(es[0].isIntersecting); }).observe(host);
		} else { go(true); }
		document.addEventListener('visibilitychange', function () { go(!document.hidden); });
		var t; window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(size, 200); });
		return c;
	}

	/* ---------- the top strip: a Christmas line, snowflakes between the messages ---------- */
	safe(function () {
		var bn = document.querySelector('.fika-banner'), tk = bn && bn.querySelector('.fika-ticker');
		if (!tk || tk.getAttribute('data-xm')) { return; }
		var w0 = tk.scrollWidth;
		tk.insertAdjacentHTML('afterbegin', '<span class="xm-tk-hi">God Jul from Fika</span> &middot; Swedish Christmas candy, freshly sealed &middot; A bag of pick-and-mix makes the easiest gift &middot; ');
		var walk = document.createTreeWalker(tk, NodeFilter.SHOW_TEXT, null), n, list = [];
		while ((n = walk.nextNode())) { if (n.nodeValue.indexOf('·') !== -1) { list.push(n); } }
		list.forEach(function (t) {
			var parts = t.nodeValue.split('·'), f = document.createDocumentFragment();
			parts.forEach(function (p, i) {
				if (i) { var s = document.createElement('i'); s.className = 'xm-sf'; s.setAttribute('aria-hidden', 'true'); f.appendChild(s); p = p.replace(/^\s+/, ''); }
				if (i < parts.length - 1) { p = p.replace(/\s+$/, ''); }
				f.appendChild(document.createTextNode(p));
			});
			t.parentNode.replaceChild(f, t);
		});
		// the same reading speed as before: a longer line takes longer to cross
		var w1 = tk.scrollWidth, d0 = parseFloat(getComputedStyle(tk).animationDuration) || 22;
		if (w0 > 0 && w1 > w0) { tk.style.animationDuration = (d0 * w1 / w0).toFixed(1) + 's'; }
		tk.setAttribute('data-xm', '1');
	});

	/* ---------- a Santa hat on every Fika logo ---------- */
	safe(function () {
		document.querySelectorAll('.fika-logo, .fika-foot-logo, .fika-shopbar .fs-logo').forEach(function (l) {
			if (l.querySelector('.xm-hat')) { return; }
			var first = l.querySelector('span') || l;
			if (getComputedStyle(first).position === 'static') { first.style.position = 'relative'; }
			first.insertAdjacentHTML('beforeend', HAT);
		});
	});

	/* ---------- heroes: candlelight, fairy lights, snow, a snow bank, the greeting and the countdown ---------- */
	function lights(hero) {
		var box = div('xm-lights'), hd = document.querySelector('.fika-header');
		box.setAttribute('aria-hidden', 'true');
		function place() {
			var top = 0;
			if (hd) { var hr = hero.getBoundingClientRect(), r = hd.getBoundingClientRect(); top = Math.max(0, r.bottom - hr.top - (small ? 10 : 6)); }
			box.style.top = top + 'px';
		}
		var swags = small ? 2 : 3, per = small ? 7 : 9, sag = small ? 34 : 44, cols = [['#fff6d6', '#f2c96a', 'rgba(255,214,120,.75)'], ['#ff8a8a', '#c4202e', 'rgba(255,90,90,.6)'],
			['#9be0a8', '#2b7456', 'rgba(110,210,140,.55)'], ['#ffe08a', '#d6a03e', 'rgba(255,200,90,.7)']];
		var path = '', html = '', k = 0;
		for (var s = 0; s < swags; s++) {
			var x0 = s / swags, x1 = (s + 1) / swags;
			path += 'M' + (x0 * 1000).toFixed(1) + ' 4 Q' + (((x0 + x1) / 2) * 1000).toFixed(1) + ' ' + (sag * 2 - 4) + ' ' + (x1 * 1000).toFixed(1) + ' 4 ';
			for (var i = 1; i < per; i++) {
				var t = i / per, x = x0 + (x1 - x0) * t, y = 4 + (sag - 4) * 4 * t * (1 - t);
				var c = cols[k++ % cols.length];
				html += '<i class="xm-bulb" style="left:' + (x * 100).toFixed(2) + '%;top:' + y.toFixed(1) + 'px;--c:' + c[0] + ';--c2:' + c[1] + ';--g:' + c[2] + ';--d:-' + (Math.random() * 3).toFixed(2) + 's;--t:' + (2.2 + Math.random() * 1.6).toFixed(2) + 's"></i>';
			}
		}
		box.innerHTML = '<svg class="wire" viewBox="0 0 1000 ' + (sag * 2) + '" preserveAspectRatio="none"><path d="' + path + '" fill="none" stroke="#3b3324" stroke-width="2" vector-effect="non-scaling-stroke" opacity=".75"/></svg>' + html;
		hero.appendChild(box);
		place();
		window.addEventListener('resize', place);
		window.addEventListener('load', place);
		setTimeout(place, 600);
	}
	/* Santa and his sleigh, drifting across the top of the hero now and then: a shaded drawing (velvet sack, lacquered
	   sleigh with gold scrollwork, two reindeer in a flying gallop, the lead one with the red nose).
	   The reindeer gallop for real: every leg has two joints (shoulder and knee, hip and hock), each turning through the
	   poses of a gallop (SVG animation, one clock for all); the body rises and pitches with the stride, and the reins and
	   traces are worked out from the same poses, so they stay fixed to each reindeer's halter and collar. */
	var GAL = {
		dur: '0.66s', kt: '0;0.2;0.4;0.6;0.8;1', ks: '.45 0 .55 1;.45 0 .55 1;.45 0 .55 1;.45 0 .55 1;.45 0 .55 1',
		// [upper, lower] angles in degrees (0 = straight down; minus = reaching forward)
		front: [[-64, 4], [-50, 12], [-30, 18], [0, 34], [-8, 104], [-64, 4]],
		hind: [[58, 12], [24, 58], [-20, 44], [-28, 26], [16, 12], [58, 12]],
		bodyY: [-2.2, -1, 1.4, 1.6, 0, -2.2], bodyR: [0, -3, -1.5, 3, 1.5, 0]
	};
	var DEER_C = [42, 32];                                 // the body turns about this point
	function smil(type, vals, extra) {
		return '<animateTransform attributeName="transform" type="' + type + '" dur="' + GAL.dur + '" repeatCount="indefinite" calcMode="spline" keyTimes="' +
			GAL.kt + '" keySplines="' + GAL.ks + '" values="' + vals.join(';') + '"' + (extra || '') + '/>';
	}
	// a leg hung from (x, y): front (knee bends back) or hind (thigh and hock), near (lit) or far (in shadow)
	function leg(front, x, y, near, begin) {
		var P = front ? GAL.front : GAL.hind, L = front ? 17 : 19, c = near ? 'url(#xmsLeg)' : '#4a2d18', b = begin ? ' begin="' + begin + '"' : '';
		var upper = front ? 'M-3.8 -4 C-4.4 6 -2.8 ' + (L - 5) + ' -2.1 ' + L + ' L2.1 ' + L + ' C3 ' + (L - 5) + ' 4.2 6 4 -4Z'
			: 'M-6 -6 C-6.8 5 -3.6 ' + (L - 6) + ' -2.2 ' + L + ' L2.4 ' + L + ' C4.6 ' + (L - 7) + ' 7 3 5.6 -6Z';
		var e = L + 14;
		return '<g transform="translate(' + x + ' ' + y + ')"><g>' + smil('rotate', P.map(function (q) { return q[0]; }), b) +
			'<path d="' + upper + '" fill="' + c + '"/><circle cx="0" cy="' + L + '" r="2.2" fill="' + (near ? '#6f4728' : '#43291a') + '"/>' +
			'<g>' + smil('rotate', P.map(function (q) { return q[1] + ' 0 ' + L; }), b) +
			'<path d="M-2 ' + L + ' L-1.6 ' + e + ' L1.7 ' + e + ' L2 ' + L + 'Z" fill="' + c + '"/>' +
			'<path d="M-1.7 ' + (e - 4) + ' L1.8 ' + (e - 4) + ' L1.8 ' + e + ' L-1.7 ' + e + 'Z" fill="' + (near ? '#efe4d0' : '#bfb3a0') + '"/>' +
			'<path d="M-2.4 ' + e + ' L2.8 ' + e + ' L3.4 ' + (e + 3.2) + ' L0.4 ' + (e + 3.2) + ' L0.2 ' + (e + 1.6) + ' L-0.1 ' + (e + 3.2) + ' L-2.2 ' + (e + 3.2) + 'Z" fill="#1d130b"/>' +
			'</g></g></g>';
	}
	function deer(lead) {
		var nose = lead ? '<circle class="nose" cx="99.5" cy="8.6" r="2.8" fill="url(#xmsNose)"/>' : '<path d="M97.6 6.8 C99.6 6.4 101 7.6 100.6 9.4 C99.4 10 98 9.6 97.6 6.8Z" fill="#24170d"/>';
		var antler = function (dx, col, w) {
			return '<g transform="translate(' + dx + ' 0)" fill="none" stroke="' + col + '" stroke-width="' + w + '" stroke-linecap="round" stroke-linejoin="round">' +
				'<path d="M83 -1 C79 -8 72 -14 70 -22 C68 -30 72 -37 80 -41"/><path d="M82 -4 C86 -7 89 -11 89 -15"/><path d="M89 -15 C90 -17 92 -18 94 -18"/>' +
				'<path d="M76.5 -11 C79.5 -14 81.5 -18 81.5 -22"/><path d="M70 -24 C66.5 -27 63.5 -30 62.5 -34"/><path d="M76 -39 C76.5 -43.5 75.5 -46.5 73.5 -48.5"/>' +
				'<path d="M80 -41 C83.5 -42 85.5 -45 85.5 -48"/></g>';
		};
		return '<g class="rd' + (lead ? ' r2' : '') + '"><g>' + smil('translate', GAL.bodyY.map(function (v) { return '0 ' + v; })) +
			'<g>' + smil('rotate', GAL.bodyR.map(function (v) { return v + ' ' + DEER_C[0] + ' ' + DEER_C[1]; })) +
			// the far legs, in shadow
			leg(false, 23, 34, false, '-0.06s') + leg(true, 61, 37, false, '-0.05s') +
			// the far antler, behind the head
			antler(4, '#a88a66', 1.9) +
			// tail, body, white rump, cream belly
			'<path d="M12 25 C8 21 4 22 5 26 C6 29 10 29 13 28Z" fill="#f6efe2"/>' +
			'<path d="M22 21 C34 17 50 16 62 19 C70 21 75 29 73 37 C71 45 63 49 55 48 C45 47 35 48 27 47 C17 46 10 40 11 32 C12 26 16 22 22 21Z" fill="url(#xmsBody)"/>' +
			'<path d="M12 27 C10 31 11 37 15 40 C17 35 17 30 15 26Z" fill="#efe4d0" opacity=".9"/>' +
			'<path d="M28 46 C38 48.5 50 48.5 60 46.5 C54 47.5 38 47.8 28 46Z" fill="#e8dcc6"/>' +
			'<path d="M24 22 C36 18.5 50 18 60 20.5" stroke="#3a2414" stroke-width="1.4" fill="none" opacity=".4"/>' +
			// neck, cream mane, head and muzzle, ear, eye
			'<path d="M56 21 C62 13 70 5 79 1 L89 7 C83 13 78 23 76 36 C69 34 61 28 56 21Z" fill="url(#xmsBody)"/>' +
			'<path d="M69 33 C72 26 77 17 84 11 L87 13 C83 20 81 29 80 38 C78 41 74 40 72 38 C71 37 70 35 69 33Z" fill="#efe4d0"/>' +
			'<path d="M70.6 35.6 L71.4 39 L73 36.8 L74.4 40.2 L75.6 37.6 L77.4 40.6 L78.6 37.4 L80 38.6 L80 37 C77 38 73 37.6 70.6 35.6Z" fill="#efe4d0"/>' +
			'<path d="M78 1 C82 -4 90 -4 94 0 L100.5 5 C102.5 7 102 10.5 99 10.8 L92 11.6 C87.6 11.8 83.6 9.6 80.6 7.4Z" fill="url(#xmsHead)"/>' +
			'<path d="M92.4 10.6 C95 11.6 98 11.4 100 10.6" stroke="#2a1a0e" stroke-width=".7" fill="none"/>' +
			'<path d="M80.5 0.5 C77 -2.5 73 -3 71 -2 C73 0.5 77 2.6 81 3Z" fill="#6b4426"/><path d="M79.5 1 C77 -0.6 74.5 -1.2 73 -1" stroke="#cfae86" stroke-width=".9" fill="none"/>' +
			'<ellipse cx="88.6" cy="1.8" rx="1.5" ry="1.25" fill="#160e08"/><circle cx="89.1" cy="1.3" r=".45" fill="#fff"/><path d="M86.6 0.4 C87.8 -0.6 89.6 -0.6 90.8 0.2" stroke="#3a2414" stroke-width=".6" fill="none"/>' +
			nose +
			// halter: noseband, cheek strap, the ring where the rein is tied
			'<path d="M93.6 2.2 C95.4 5 95.6 8.4 94 11.2" stroke="#9e1622" stroke-width="1.5" fill="none"/><path d="M83 3.6 L93.8 6.6" stroke="#9e1622" stroke-width="1.3"/>' +
			'<circle cx="94.6" cy="7.2" r="1.4" fill="none" stroke="url(#xmsGold)" stroke-width="1"/>' +
			antler(0, 'url(#xmsAnt)', 2.3) +
			// harness: a red collar with gold bells, a girth band and a saddle pad
			'<path d="M60.5 14.5 Q72 18.5 79.5 31" fill="none" stroke="#6e0c16" stroke-width="4.6" stroke-linecap="round"/><path d="M60.5 14.5 Q72 18.5 79.5 31" fill="none" stroke="#c4202e" stroke-width="3" stroke-linecap="round"/>' +
			'<path d="M61 13.6 Q72.6 17.6 80.3 30.2" fill="none" stroke="#f0c86a" stroke-width=".6" opacity=".8"/>' +
			'<path d="M67.4 19 l.3 2.2 M72.6 22.4 l.2 2.2 M76.6 26.8 l0 2.2" stroke="#7a5a1e" stroke-width=".7"/>' +
			'<circle cx="67.8" cy="22.6" r="1.7" fill="url(#xmsGold)"/><circle cx="72.9" cy="26" r="1.7" fill="url(#xmsGold)"/><circle cx="76.7" cy="30.4" r="1.7" fill="url(#xmsGold)"/>' +
			// the near legs, with the haunch and shoulder over their tops
			leg(false, 21, 33, true) + leg(true, 62, 37, true) +
			'<path d="M14 25 C9 31 11 41 19 45 C26 47 31 40 30 32 C29 26 22 23 14 25Z" fill="url(#xmsBody)"/>' +
			'<path d="M15 28 C13 33 14 39 18 42" stroke="#3a2414" stroke-width=".8" fill="none" opacity=".35"/>' +
			'<path d="M55 23 C63 25 68 33 66.5 41.5 C63 46 56.5 44.5 54 39 C52 33 52.5 27 55 23Z" fill="url(#xmsBody)"/>' +
			// saddle pad on the back, the girth band from it round the belly
			'<path d="M50.5 22 C52.5 31 53.5 40 52.6 48" fill="none" stroke="#7d0f19" stroke-width="3.4"/><path d="M50.5 22 C52.5 31 53.5 40 52.6 48" fill="none" stroke="#b81f2b" stroke-width="2.2"/>' +
			'<path d="M37 19.4 C42 16.8 50 16.6 55 18.6 L55.6 23.4 C50 25.4 42.4 25.4 37.4 23.8Z" fill="url(#xmsRed)" stroke="url(#xmsGoldL)" stroke-width=".9"/>' +
			'<circle cx="52.9" cy="44" r="1.1" fill="url(#xmsGold)"/>' +
			'</g></g></g>';
	}
	// where a point of a reindeer is at each pose of the stride (the reins follow it), placed at (x, y) and scale k
	function deerAt(x, y, k, px, py) {
		return GAL.bodyR.map(function (r, i) {
			var a = r * Math.PI / 180, dx = px - DEER_C[0], dy = py - DEER_C[1];
			var qx = DEER_C[0] + dx * Math.cos(a) - dy * Math.sin(a), qy = DEER_C[1] + dx * Math.sin(a) + dy * Math.cos(a) + GAL.bodyY[i];
			return [x + qx * k, y + qy * k];
		});
	}
	// a slack line from a (a fixed point, or one per pose) to each pose of b, moving with the stride
	function line(a, bs, sag, w, col) {
		var vals = bs.map(function (b, i) {
			var a0 = a[0].length ? a[0 + i] : a;
			var mx = (a0[0] + b[0]) / 2, my = (a0[1] + b[1]) / 2 + sag;
			return 'M' + (+a0[0]).toFixed(1) + ' ' + (+a0[1]).toFixed(1) + ' Q' + mx.toFixed(1) + ' ' + my.toFixed(1) + ' ' + b[0].toFixed(1) + ' ' + b[1].toFixed(1);
		});
		return '<path d="' + vals[0] + '" fill="none" stroke="' + col + '" stroke-width="' + w + '" stroke-linecap="round"><animate attributeName="d" dur="' + GAL.dur +
			'" repeatCount="indefinite" calcMode="spline" keyTimes="' + GAL.kt + '" keySplines="' + GAL.ks + '" values="' + vals.join(';') + '"/></path>';
	}
	var D1 = [210, 47, 0.68], D2 = [294, 41, 0.68], HAND = [158.5, 40.5];
	function harness() {
		var h1 = deerAt(D1[0], D1[1], D1[2], 94.6, 7.2), h2 = deerAt(D2[0], D2[1], D2[2], 94.6, 7.2);
		var c1 = deerAt(D1[0], D1[1], D1[2], 72.6, 22.8), c2 = deerAt(D2[0], D2[1], D2[2], 72.6, 22.8);
		var t1 = deerAt(D1[0], D1[1], D1[2], 52.5, 40);
		// traces: from the sleigh's front to the near reindeer's collar, and on from its girth to the lead's collar
		return line([176, 59], c1, 3, 1.3, '#4a3020') + line(t1, c2, 2, 1.2, '#4a3020') +
			// the reins: from Santa's hand, one to each halter
			line(HAND, h1, 5, 1, '#2b1a0f') + line(HAND, h2, 7, 1, '#2b1a0f');
	}
	var SLEIGH = '<svg viewBox="0 0 380 120" aria-hidden="true"><defs>' +
		'<linearGradient id="xmsBody" gradientUnits="userSpaceOnUse" x1="0" y1="16" x2="0" y2="49"><stop offset="0" stop-color="#5a3619"/><stop offset=".45" stop-color="#8a5a32"/><stop offset=".8" stop-color="#a8784a"/><stop offset="1" stop-color="#cdb08a"/></linearGradient>' +
		'<linearGradient id="xmsHead" gradientUnits="userSpaceOnUse" x1="0" y1="-3" x2="0" y2="12"><stop offset="0" stop-color="#6a4322"/><stop offset=".6" stop-color="#94643a"/><stop offset="1" stop-color="#c9a984"/></linearGradient>' +
		'<linearGradient id="xmsLeg" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#5a3820"/><stop offset=".5" stop-color="#7d5230"/><stop offset="1" stop-color="#4e301a"/></linearGradient>' +
		'<linearGradient id="xmsAnt" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#8a6a48"/><stop offset="1" stop-color="#e2cba5"/></linearGradient>' +
		'<radialGradient id="xmsNose" cx=".35" cy=".35" r=".7"><stop offset="0" stop-color="#ff8a80"/><stop offset=".45" stop-color="#e3202c"/><stop offset="1" stop-color="#8c0d16"/></radialGradient>' +
		'<radialGradient id="xmsGold" cx=".35" cy=".35" r=".7"><stop offset="0" stop-color="#fff3c4"/><stop offset=".5" stop-color="#e0ac48"/><stop offset="1" stop-color="#8f6420"/></radialGradient>' +
		'<linearGradient id="xmsGoldL" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f7dc8e"/><stop offset=".5" stop-color="#d6a03e"/><stop offset="1" stop-color="#9a6c22"/></linearGradient>' +
		'<linearGradient id="xmsRed" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#e2474b"/><stop offset=".4" stop-color="#b81f2b"/><stop offset="1" stop-color="#6c0b15"/></linearGradient>' +
		'<linearGradient id="xmsCoat" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#e0383f"/><stop offset=".6" stop-color="#b01b27"/><stop offset="1" stop-color="#7a0f19"/></linearGradient>' +
		'<radialGradient id="xmsSack" cx=".35" cy=".3" r=".8"><stop offset="0" stop-color="#3f9a72"/><stop offset=".6" stop-color="#1f6447"/><stop offset="1" stop-color="#0f3a28"/></radialGradient>' +
		'<linearGradient id="xmsBeard" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset="1" stop-color="#d9d2c8"/></linearGradient>' +
		'<radialGradient id="xmsSkin" cx=".45" cy=".4" r=".7"><stop offset="0" stop-color="#ffe0cc"/><stop offset="1" stop-color="#e9b08f"/></radialGradient>' +
		'</defs>' +
		// a trail of gold sparkle
		'<g class="tr" fill="#f4d892"><circle cx="8" cy="78" r="1.6" opacity=".35"/><circle cx="22" cy="72" r="2" opacity=".5"/><circle cx="36" cy="80" r="1.4" opacity=".45"/><circle cx="50" cy="70" r="2.2" opacity=".7"/><path d="M62 74l1.6 3.6 3.6 1.6-3.6 1.6-1.6 3.6-1.6-3.6-3.6-1.6 3.6-1.6z"/></g>' +
		// the sack, with a present peeping out
		'<path d="M80 56 C74 44 78 30 90 26 C102 22 112 30 112 42 C112 50 108 56 104 58Z" fill="url(#xmsSack)"/>' +
		'<path d="M86 30 C92 34 100 34 106 30" stroke="#0f3a28" stroke-width="1" fill="none" opacity=".6"/><path d="M84 44 C90 42 96 46 100 52" stroke="#0f3a28" stroke-width="1" fill="none" opacity=".5"/>' +
		'<rect x="90" y="16" width="14" height="12" rx="1.5" transform="rotate(-12 97 22)" fill="#f2e6cf"/><path d="M97 15 L95 29 M90 22 L104 20" transform="rotate(-12 97 22)" stroke="#c4202e" stroke-width="2.2"/>' +
		'<path d="M96 15 c-4 -5 -8 -1 -3 1 M96 15 c3 -6 8 -2 2 1" transform="rotate(-12 97 22)" stroke="#c4202e" stroke-width="1.4" fill="none"/>' +
		// Santa: coat, belt, arm on the reins, the beard and the hat
		'<path d="M112 60 C110 44 114 32 126 29 C138 27 146 36 147 50 L147 60Z" fill="url(#xmsCoat)"/>' +
		'<path d="M138 30 C142 40 143 50 142 60" stroke="#fbf6ec" stroke-width="4.5" fill="none" stroke-linecap="round"/>' +
		'<path d="M113 52 L147 51" stroke="#1f1612" stroke-width="4"/><rect x="133" y="48.5" width="6" height="5" rx="1" fill="none" stroke="url(#xmsGoldL)" stroke-width="1.6"/>' +
		'<path d="M128 36 C136 38 146 40 156 40" stroke="url(#xmsCoat)" stroke-width="7" fill="none" stroke-linecap="round"/>' +
		'<path d="M151 36.5 L152 43.5" stroke="#fbf6ec" stroke-width="3.6" stroke-linecap="round"/><ellipse cx="157.5" cy="40" rx="3.6" ry="3.2" fill="#1f1612"/>' +
		'<circle cx="134" cy="19" r="7.5" fill="url(#xmsSkin)"/><circle cx="139.5" cy="20.5" r="2.2" fill="#f19a8c" opacity=".75"/><ellipse cx="141.6" cy="18.6" rx="2" ry="1.7" fill="#eaa287"/>' +
		'<path d="M127 19 C125 30 131 39 139 39 C144 38 146 31 144 22 C141 25 136 25 133 23 C131 22 129 21 127 19Z" fill="url(#xmsBeard)"/>' +
		'<path d="M136 23 C139 21 143 22 145 24 C142 25 139 25 136 23Z" fill="#fff"/><path d="M130 28 C133 31 135 34 134 37 M136 29 C139 32 140 35 139 38" stroke="#cfc6ba" stroke-width=".7" fill="none"/>' +
		'<circle cx="137.5" cy="16.6" r=".9" fill="#2a1a10"/><path d="M135.6 14.6 C136.8 13.9 138.2 14 139.2 14.6" stroke="#f4f0ea" stroke-width="1.1" fill="none" stroke-linecap="round"/>' +
		'<path d="M126 14 C126 5 134 1 142 6 C136 5 128 6 124 12 C121 10 118 9 114 12 C117 8 122 8 126 14Z" fill="url(#xmsRed)"/>' +
		'<path d="M125.5 14.5 C131 11.5 138 11 143.5 13" stroke="#fbf6ec" stroke-width="4.4" stroke-linecap="round" fill="none"/><circle cx="113.5" cy="12.5" r="3.4" fill="#fbf6ec"/>' +
		// the sleigh: lacquered red body, a scroll at the front, gold trim and runners
		'<path d="M74 50 C70 36 78 30 86 34 L88 52Z" fill="url(#xmsRed)"/>' +
		'<path d="M72 50 C70 64 76 78 94 81 L150 81 C166 81 176 71 178 57 L178 54 L72 52Z" fill="url(#xmsRed)"/>' +
		'<path d="M72 52 L178 54" stroke="url(#xmsGoldL)" stroke-width="2.6" stroke-linecap="round"/>' +
		'<path d="M178 56 C183 44 177 35 169 38 C163 41 166 49 172 47" fill="none" stroke="url(#xmsGoldL)" stroke-width="2.8" stroke-linecap="round"/>' +
		'<path d="M96 64 C104 58 112 70 120 64 C126 60 132 66 128 70 M120 64 C130 58 140 72 150 64 C156 60 162 64 160 68" fill="none" stroke="url(#xmsGoldL)" stroke-width="1.5" stroke-linecap="round"/>' +
		'<path d="M80 72 C92 80 140 80 166 74" stroke="#5a0a12" stroke-width="1" fill="none" opacity=".5"/>' +
		'<path d="M96 81 L94 92 M150 81 L152 92" stroke="url(#xmsGoldL)" stroke-width="2.6" stroke-linecap="round"/>' +
		'<path d="M74 93 L168 93 C180 93 186 87 186 79 C186 73 180 71 177 75" fill="none" stroke="url(#xmsGoldL)" stroke-width="3.2" stroke-linecap="round"/>' +
		// the two reindeer, then their traces and reins
		'<g transform="translate(' + D1[0] + ' ' + D1[1] + ') scale(' + D1[2] + ')">' + deer(false) + '</g>' +
		'<g transform="translate(' + D2[0] + ' ' + D2[1] + ') scale(' + D2[2] + ')">' + deer(true) + '</g>' +
		harness() +
		'</svg>';
	function santa(hero) {
		var lane = div('xm-ride', '<div class="xm-santa"><div class="b">' + SLEIGH + '</div></div>'), hd = document.querySelector('.fika-header');
		lane.setAttribute('aria-hidden', 'true');
		function place() {
			var top = 0;
			if (hd) { var hr = hero.getBoundingClientRect(), r = hd.getBoundingClientRect(); top = Math.max(0, r.bottom - hr.top); }
			lane.style.top = (top + (small ? 42 : 60)) + 'px';
		}
		hero.appendChild(lane);
		place();
		window.addEventListener('resize', place);
		setTimeout(place, 600);
	}
	function bank() {
		return div('xm-bank', '<svg viewBox="0 0 1200 60" preserveAspectRatio="none" aria-hidden="true">' +
			'<path d="M0 34 C90 14 170 30 250 22 C340 12 420 34 520 26 C620 18 700 6 800 20 C890 32 980 14 1070 22 C1130 27 1170 18 1200 20 V60 H0 Z" fill="#e9eef3" opacity=".75"/>' +
			'<path d="M0 42 C110 26 200 44 300 34 C400 24 470 44 580 38 C690 32 760 20 870 32 C960 42 1050 28 1130 34 C1170 37 1190 33 1200 32 V60 H0 Z" fill="#fbf4e8"/></svg>');
	}
	function sleeps() {
		if (today.m !== 12 && today.m !== 11) { return ''; }
		if (today.m === 12 && today.d > 25) { return '<i></i>Gott Nytt År from all of us at Fika'; }
		if (today.m === 12 && today.d === 25) { return '<i></i>God Jul from all of us at Fika'; }
		if (today.m === 12 && today.d === 24) { return '<i></i>It is Christmas Eve: God Jul'; }
		var n = today.m === 12 ? 25 - today.d : 25 + (30 - today.d);
		return '<i></i><b>' + n + '</b> sleeps until Christmas';
	}
	safe(function () {
		document.querySelectorAll('.fika-hero').forEach(function (h) {
			if (h.querySelector('.xm-fx')) { return; }
			var fx = div('xm-fx'); fx.setAttribute('aria-hidden', 'true');
			var eyes = h.querySelector('.fika-eyes');
			// under the googly eyes, so they still look around
			var photo = h.querySelector('.fika-photo');
			if (photo && photo.nextSibling) { h.insertBefore(fx, photo.nextSibling); } else { h.appendChild(fx); }
			if (eyes) { eyes.style.zIndex = 2; }
			snow(h, { max: small ? 80 : 160, big: small ? 3.6 : 4.6, crystal: true, density: small ? 0.00024 : 0.00012 });
			lights(h);
			if (!h.querySelector('.xm-ride')) { santa(h); }
			h.appendChild(bank());
			var content = h.querySelector('.fika-content') || h.querySelector('.fsh-in');
			var title = content && (content.querySelector('.fika-title') || content.querySelector('.fsh-title'));
			if (title && !content.querySelector('.xm-kicker')) {
				var k = document.createElement('div');
				k.className = 'xm-kicker';
				// the greeting follows the calendar: Lucia on the 13th, a happy New Year after Christmas
				var greet = 'God Jul from Fika';
				if (today.m === 12 && today.d === 13) { greet = 'Glad Lucia from Fika'; }
				else if (today.m === 12 && today.d > 26) { greet = 'Gott Nytt År from Fika'; }
				else if (today.m === 1 && today.d <= 6) { greet = 'Gott Nytt År from Fika'; }
				k.innerHTML = HOLLY.replace('xm-sprig', 'xm-sprig-k') + '<span>' + greet + '</span>';
				var old = content.querySelector('.fsh-kicker');
				title.parentNode.insertBefore(k, old || title);
				var c = sleeps();
				if (c && home) {
					var p = content.querySelector('.fika-text, .fsh-text');
					var cd = document.createElement('div'); cd.className = 'xm-count'; cd.innerHTML = c;
					if (p && p.nextSibling) { p.parentNode.insertBefore(cd, p.nextSibling); } else if (p) { p.parentNode.appendChild(cd); }
				}
			}
			if (home && !h.classList.contains('fika-shop-hero') && !h.querySelector('.xm-stk')) {
				var a = document.createElement('a');
				a.className = 'xm-stk'; a.href = '/mix-your-own/';
				a.setAttribute('aria-label', 'Swedish Christmas candy: mix your own bag');
				a.innerHTML = BOW + '<span class="a">Swedish</span><span class="b">Julgodis</span><span class="c">Christmas candy, mixed your way</span>';
				h.appendChild(a);
			}
		});
	});

	/* ---------- a sprig of holly before each heading ---------- */
	function sprigs() {
		document.querySelectorAll('.fika-h2, .mx-h1, .fika-shoptitle h1').forEach(function (h) {
			if (h.querySelector('.xm-sprig') || h.closest('.xm-cal, .xm-gift')) { return; }
			h.insertAdjacentHTML('afterbegin', HOLLY);
		});
	}
	safe(sprigs);

	/* ---------- the gift card (home page) ---------- */
	function giftCard() {
		var g = div('xm-gift');
		g.innerHTML = '<div class="xm-gift-card"><div class="txt"><h2>Give the gift of Swedish candy</h2>' +
			'<p>A bag of pick-and-mix is the easiest present to love. Mix one for every friend, colleague and teacher, or choose a Ready Mix bag.</p>' +
			'<div class="btns"><a class="p" href="/mix-your-own/">Mix a gift bag</a><a class="s" href="/ready-mix/">Ready Mix bags</a></div>' +
			'<p class="small">Order early for delivery before Christmas.</p></div>' +
			'<div class="art"><svg viewBox="0 0 300 260" aria-hidden="true">' +
			'<ellipse cx="150" cy="240" rx="120" ry="12" fill="#3a2414" opacity=".18"/>' +
			'<path d="M70 90h160l-12 150H82z" fill="#fffaf3"/><path d="M70 90h160l-3 30H73z" fill="#f4e6d1"/>' +
			'<path d="M118 90c0-40 64-40 64 0" fill="none" stroke="#b3202c" stroke-width="8" stroke-linecap="round"/>' +
			'<rect x="186" y="90" width="22" height="150" fill="#b3202c"/>' +
			'<text x="128" y="186" text-anchor="middle" font-family="NF Le Petit Cochon, cursive" font-size="46" fill="#1d5a42" transform="rotate(-6 128 172)">Fika</text>' +
			'<circle cx="104" cy="216" r="9" fill="#d6a03e"/><circle cx="150" cy="222" r="7" fill="#2b7456"/><circle cx="92" cy="132" r="7" fill="#b3202c"/><circle cx="160" cy="128" r="6" fill="#d6a03e"/>' +
			'<path d="M197 82c-18-26-46-24-44-8 2 14 28 12 44 8zM197 82c18-26 46-24 44-8-2 14-28 12-44 8z" fill="#c4202e" stroke="#8c1620" stroke-width="3"/>' +
			'<path d="M193 86l-14 30 10-2 6 7zM201 86l14 30-10-2-6 7z" fill="#a31b26"/><circle cx="197" cy="82" r="9" fill="#d6a03e" stroke="#8c1620" stroke-width="2.5"/>' +
			'<g transform="translate(226 124) rotate(14)"><rect x="0" y="0" width="46" height="30" rx="5" fill="#f4d892"/><circle cx="8" cy="15" r="3.2" fill="#c9a274"/><text x="27" y="20" text-anchor="middle" font-family="Outfit, Arial" font-size="10" font-weight="700" fill="#8c1620">for you</text></g>' +
			'<path d="M227 130c-10-8-18-10-26-8" fill="none" stroke="#8c6420" stroke-width="1.5"/></svg></div></div>';
		return g;
	}
	safe(function () {
		if (!home || document.querySelector('.xm-gift')) { return; }
		var at = document.getElementById('fkVideos') || document.querySelector('.fika-footer');
		if (!at || !at.parentNode) { return; }
		// the Christmas calendar that stood here was taken out on 15 Dec 2026 (too late in December for it)
		at.parentNode.insertBefore(giftCard(), at);
	});
	// snow in the videos section
	safe(function () { var v = document.getElementById('fkVideos'); if (v && !v.querySelector('.xm-snow')) { snow(v, { max: small ? 40 : 90 }); } });

	/* ---------- the footer: a snowy Swedish village at night, and a greeting ---------- */
	function village() {
		var W = 1200, H = 150, s = '<svg class="v" viewBox="0 0 ' + W + ' ' + H + '" preserveAspectRatio="xMidYMax slice" aria-hidden="true">';
		s += '<path d="M0 108 C120 92 240 104 360 98 C480 90 600 110 720 102 C840 94 960 108 1080 100 C1140 96 1180 100 1200 98 V150 H0 Z" fill="#e8eef0"/>';
		s += '<path d="M0 122 C160 112 300 128 460 120 C620 112 760 130 920 122 C1040 116 1140 126 1200 120 V150 H0 Z" fill="#fbf4e8"/>';
		// fir trees
		var trees = [[40, 1], [96, .75], [300, .9], [352, .62], [610, .8], [660, 1.05], [905, .7], [956, .95], [1150, .85]];
		trees.forEach(function (t) {
			var x = t[0], k = t[1], base = 112;
			s += '<g transform="translate(' + x + ' ' + base + ') scale(' + k + ')"><path d="M0-80 L18-48 H9 L24-22 H12 L28 4 H-28 L-12-22 H-24 L-9-48 H-18 Z" fill="#0d2e21"/>' +
				'<path d="M0-80 L8-64 L0-60 L-8-64 Z M-9-48 L9-48 L4-44 L-4-44 Z M-12-22 L12-22 L6-18 L-6-18 Z" fill="#fbf4e8" opacity=".85"/></g>';
		});
		// little falu-red cottages with warm windows
		var houses = [[150, 1], [228, .82], [440, 1.1], [520, .86], [770, 1], [846, .8], [1040, 1.05]];
		houses.forEach(function (h) {
			var x = h[0], k = h[1];
			s += '<g transform="translate(' + x + ' 114) scale(' + k + ')">' +
				'<rect x="-30" y="-36" width="60" height="38" fill="#8f2a22"/>' +
				'<path d="M-36-34 L0-62 L36-34 Z" fill="#5a1a14"/><path d="M-38-33 L0-64 L38-33 L33-30 L0-56 L-33-30 Z" fill="#fbf4e8"/>' +
				'<rect x="14" y="-58" width="7" height="14" fill="#5a1a14"/><rect x="13" y="-61" width="9" height="4" fill="#fbf4e8"/>' +
				'<rect class="xm-win" x="-21" y="-26" width="12" height="11" fill="#ffd77a"/><rect class="xm-win" x="9" y="-26" width="12" height="11" fill="#ffd77a"/>' +
				'<path d="M-15-26v11M-21-20.5h12M15-26v11M9-20.5h12" stroke="#8f2a22" stroke-width="1.6"/>' +
				'<rect x="-5" y="-16" width="10" height="18" fill="#3a120d"/>' +
				'<path d="M-30-36 H30" stroke="#fffaf3" stroke-width="2" opacity=".6"/></g>';
		});
		s += '</svg>';
		var v = div('xm-village');
		v.setAttribute('aria-hidden', 'true');
		var stars = '';
		for (var i = 0; i < 16; i++) { stars += '<i style="left:' + (3 + Math.random() * 94).toFixed(1) + '%;top:' + (6 + Math.random() * 40).toFixed(1) + '%;animation-delay:-' + (Math.random() * 3.6).toFixed(2) + 's"></i>'; }
		v.innerHTML = '<div class="xm-sky">' + stars + '</div>' + s;
		snow(v, { max: small ? 30 : 70, density: 0.0003, big: 2 });
		return v;
	}
	safe(function () {
		var fb = document.querySelector('.fika-footer .fika-foot-body');
		if (!fb || fb.querySelector('.xm-village')) { return; }
		var g = div('xm-greet', '<b>God Jul &amp; Gott Nytt År</b><span>Merry Christmas and a happy New Year, from all of us at Fika</span>');
		fb.insertBefore(g, fb.firstChild);
		var v = village();
		fb.insertBefore(v, fb.firstChild);
		bleed(v);
	});

	/* ---------- the rewards fish wears a Santa hat (also fish drawn later) ---------- */
	var FHAT = '<g class="xm-fhat"><path d="M15 33 C18 20 30 12 44 11 C50 11 54 13 55 16 C47 15 41 19 39 28 Z" fill="#c4202e" stroke="#8c1620" stroke-width="1.6" stroke-linejoin="round"/>' +
		'<path d="M11 35 Q27 27 43 27 Q45 30 44 33 Q28 33 13 40 Q10 38 11 35 Z" fill="#fffaf3" stroke="#d9cbb5" stroke-width="1"/><circle cx="55.5" cy="16" r="4.6" fill="#fffaf3" stroke="#d9cbb5" stroke-width="1"/></g>';
	function fishHats() {
		var svgs = document.querySelectorAll('svg:not([data-xm])');
		for (var i = 0; i < svgs.length; i++) {
			if (svgs[i].innerHTML.indexOf('M62 38 L90 22') === -1) { continue; }
			svgs[i].setAttribute('data-xm', '1');
			svgs[i].style.overflow = 'visible';
			svgs[i].insertAdjacentHTML('beforeend', FHAT);
		}
	}
	safe(fishHats);
	var mt = null;
	safe(function () {
		new MutationObserver(function () { clearTimeout(mt); mt = setTimeout(function () { safe(fishHats); safe(sprigs); }, 150); }).observe(document.body, { childList: true, subtree: true });
	});

	/* ---------- gift cards: a link in the menu and footer, a button on the home gift card, the form on /gift-cards/ ---------- */
	var GC = { min: 5, max: 250, free: 50, picks: [10, 25, 50, 100] };
	function esc(t) { return String(t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function gcKey() { try { return new URLSearchParams(location.search).get('fika_xm_preview') || ''; } catch (e) { return ''; } }
	function gcBuild(w) {
		w.classList.add('xm-gc');
		w.innerHTML = '<div class="xm-gc-sheet">' +
			'<div class="xm-gc-card"><div class="t"><span class="k">Fika</span><span>God Jul</span></div><div><div class="v" data-o="v">$25</div>' +
			'<div class="w">For <b data-o="to">…</b> · from <b data-o="from">…</b></div><div class="m" data-o="msg"></div></div></div>' +
			'<form novalidate><label>How much?</label><div class="xm-gc-picks">' + GC.picks.map(function (n) { return '<button type="button" data-a="' + n + '">$' + n + '</button>'; }).join('') + '</div>' +
			'<div class="xm-gc-amt"><span>$</span><input id="xmGcA" inputmode="decimal" autocomplete="off" value="25" aria-label="Any amount"></div><p class="xm-gc-hint" data-o="ah"></p>' +
			'<label for="xmGcTo">Who is it for?</label><input id="xmGcTo" maxlength="30" autocomplete="off">' +
			'<label for="xmGcFr">From</label><input id="xmGcFr" maxlength="30" autocomplete="name">' +
			'<label for="xmGcM">A short message (optional)</label><textarea id="xmGcM" maxlength="140" rows="2"></textarea>' +
			'<label>How should it reach them?</label><div class="xm-gc-seg"><button type="button" data-s="mail" aria-pressed="true">Email it to them</button><button type="button" data-s="me" aria-pressed="false">Send it to me</button></div>' +
			'<div data-o="mailrow"><label for="xmGcE">Their email</label><input id="xmGcE" type="email" autocomplete="off" inputmode="email"></div>' +
			'<p class="xm-gc-hint" data-o="sh">They get it by email as soon as your Whish payment is confirmed.</p>' +
			'<p class="xm-gc-err" role="alert" data-o="err"></p><button type="submit" class="xm-gc-go">Add to bag and pay with Whish</button>' +
			'<p class="xm-gc-hint">Gift cards are paid in advance with Whish Money. They pay for candy and delivery, and whatever is not spent stays on the code.</p></form></div>';
		var st = { a: 25, send: 'mail' };
		function o(k) { return w.querySelector('[data-o="' + k + '"]'); }
		function val(id) { return (w.querySelector('#' + id).value || '').trim(); }
		function draw() {
			var a = st.a, ok = a >= GC.min && a <= GC.max, card = w.querySelector('.xm-gc-card');
			card.classList.toggle('tr-rose', a >= GC.free && a < 100); card.classList.toggle('tr-velvet', a >= 100);
			o('v').textContent = '$' + (a ? (Math.round(a) === a ? a : a.toFixed(2)) : '0');
			o('to').textContent = val('xmGcTo') || '…'; o('from').textContent = val('xmGcFr') || '…'; o('msg').textContent = val('xmGcM');
			o('ah').className = ok ? 'xm-gc-hint' : 'xm-gc-err';
			o('ah').textContent = ok ? 'Any amount from $' + GC.min + ' to $' + GC.max + '. From $' + GC.free + ', your own next delivery is free.' : 'Please choose an amount from $' + GC.min + ' to $' + GC.max + '.';
			w.querySelectorAll('.xm-gc-picks button').forEach(function (b) { b.setAttribute('aria-pressed', +b.getAttribute('data-a') === a ? 'true' : 'false'); });
			w.querySelectorAll('.xm-gc-seg button').forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-s') === st.send ? 'true' : 'false'); });
			o('mailrow').hidden = st.send !== 'mail';
			o('sh').textContent = st.send === 'mail' ? 'They get it by email as soon as your Whish payment is confirmed.' : 'You get it by email, to forward on WhatsApp or print.';
		}
		w.addEventListener('input', function (e) {
			if (e.target.id === 'xmGcA') { var n = parseFloat(String(e.target.value).replace(',', '.')); st.a = isFinite(n) ? Math.round(n * 100) / 100 : 0; }
			o('err').textContent = ''; draw();
		});
		w.addEventListener('click', function (e) {
			var t = e.target;
			var pk = t.closest('.xm-gc-picks button'); if (pk) { st.a = +pk.getAttribute('data-a'); w.querySelector('#xmGcA').value = st.a; draw(); return; }
			var sg = t.closest('.xm-gc-seg button'); if (sg) { st.send = sg.getAttribute('data-s'); draw(); }
		});
		w.querySelector('form').addEventListener('submit', function (e) {
			e.preventDefault();
			var go = w.querySelector('.xm-gc-go'), err = o('err');
			if (!(st.a >= GC.min && st.a <= GC.max)) { err.textContent = 'Please choose an amount from $' + GC.min + ' to $' + GC.max + '.'; return; }
			if (!val('xmGcTo') || !val('xmGcFr')) { err.textContent = 'Please write who it is for and who it is from.'; return; }
			if (st.send === 'mail' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val('xmGcE'))) { err.textContent = 'Please check their email address.'; return; }
			var fd = new FormData();
			fd.append('amount', st.a); fd.append('to', val('xmGcTo')); fd.append('from', val('xmGcFr')); fd.append('msg', val('xmGcM'));
			fd.append('send', st.send); fd.append('email', val('xmGcE')); fd.append('fika_xm_preview', gcKey());
			go.disabled = true; go.textContent = 'Adding…';
			fetch('/?wc-ajax=fika_gc_add', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
				if (!r || !r.success) { throw new Error((r && r.data && r.data.msg) || 'The gift card could not be added. Please try again.'); }
				var u = r.data.checkout || '/checkout/', k = gcKey();
				location.href = k ? u + (u.indexOf('?') < 0 ? '?' : '&') + 'fika_xm_preview=' + encodeURIComponent(k) : u;
			}).catch(function (x) {
				err.textContent = x && x.message ? x.message : 'The gift card could not be added. Please try again.';
				go.disabled = false; go.textContent = 'Add to bag and pay with Whish';
			});
		});
		draw();
		return w;
	}
	safe(function () {
		if (/\/checkout\//.test(location.pathname)) { return; }
		var about = document.querySelector('.fika-nav-links a[href*="about-us"]');
		if (about && !document.querySelector('.fika-nav-links .xm-gc-link')) {
			var a = about.cloneNode(false);
			a.className = (about.className ? about.className + ' ' : '') + 'xm-gc-link'; a.removeAttribute('aria-current');
			a.href = '/gift-cards/'; a.textContent = 'Gift cards';
			about.parentNode.insertBefore(a, about);
		}
		var fa = document.querySelector('.fika-foot-shop a[href*="about-us"]');
		if (fa && fa.closest('li') && !document.querySelector('.fika-foot-shop .xm-gc-link')) {
			var li = fa.closest('li').cloneNode(true), l = li.querySelector('a');
			l.href = '/gift-cards/'; l.textContent = 'Gift cards'; l.classList.add('xm-gc-link');
			fa.closest('li').parentNode.insertBefore(li, fa.closest('li'));
		}
		var btns = document.querySelector('.xm-gift .btns');
		if (btns && !btns.querySelector('.xm-gc-btn')) {
			btns.innerHTML = '<a class="p" href="/mix-your-own/">Send a gift bag</a><a class="s xm-gc-btn" href="/gift-cards/">Buy a gift card</a>';
		}
		// the old address of the gift card window goes to the page
		if (home && location.hash === '#gift-cards') { location.replace('/gift-cards/' + location.search); return; }
		var host = document.getElementById('xmGcPage');
		if (host) {
			gcBuild(host);
			document.querySelectorAll('.fika-nav-links a, .fika-foot-shop a').forEach(function (x) {
				var me = x.classList.contains('xm-gc-link');
				x.classList.toggle('on', me);
				if (me) { x.setAttribute('aria-current', 'page'); } else if (/about-us/.test(x.getAttribute('href') || '')) { x.removeAttribute('aria-current'); }
			});
		}
	});
	/* ---------- checkout: the code box takes gift cards too ---------- */
	safe(function () {
		if (!/\/checkout\//.test(location.pathname)) { return; }
		var t;
		function words() {
			document.querySelectorAll('.wc-block-components-totals-coupon-link, .wc-block-components-totals-coupon .wc-block-components-panel__button, .wc-block-components-totals-coupon__input label').forEach(function (el) {
				for (var i = 0; i < el.childNodes.length; i++) {
					var w = el.childNodes[i];
					if (w.nodeType === 3 && /^\s*(Add (a )?coupons?|Enter code)\s*$/i.test(w.nodeValue)) { w.nodeValue = 'Gift card or code'; }
				}
			});
		}
		words();
		new MutationObserver(function () { clearTimeout(t); t = setTimeout(function () { safe(words); }, 120); }).observe(document.body, { childList: true, subtree: true });
	});

	/* ---------- a click: a soft gold ring and a few snowflakes ---------- */
	safe(function () {
		if (reduce) { return; }
		document.addEventListener('pointerdown', function (e) {
			if (e.pointerType !== 'mouse' || e.button !== 0) { return; }
			var p = document.createElement('span');
			p.className = 'xm-pop'; p.setAttribute('aria-hidden', 'true');
			p.style.left = (e.clientX + 8) + 'px'; p.style.top = (e.clientY + 8) + 'px';
			var html = '';
			// little wrapped presents burst out around the candy cane, each a different paper and ribbon
			var PAPER = [['#c4202e', '#f4d892'], ['#1d5a42', '#f4d892'], ['#d6a03e', '#b3202c'], ['#fffaf3', '#c4202e'], ['#2b7456', '#fffaf3'], ['#b3202c', '#fffaf3']];
			var n = 6, off = Math.random() * Math.PI * 2;
			for (var k = 0; k < n; k++) {
				var a = off + k * (Math.PI * 2 / n) + (Math.random() - 0.5) * 0.5, r = 30 + Math.random() * 18, c = PAPER[(k + Math.floor(Math.random() * 6)) % 6];
				var sz = 13 + Math.round(Math.random() * 6), rot = Math.round((Math.random() - 0.5) * 70);
				html += '<b style="--x:' + Math.round(Math.cos(a) * r) + 'px;--y:' + Math.round(Math.sin(a) * r - 12) + 'px;--d:' + (k * 30) + 'ms;--r:' + rot + 'deg;width:' + sz + 'px;height:' + sz + 'px">' +
					'<svg viewBox="0 0 20 20"><rect x="2" y="7" width="16" height="12" rx="1.5" fill="' + c[0] + '" stroke="rgba(0,0,0,.18)" stroke-width=".8"/>' +
					'<rect x="1" y="5" width="18" height="4" rx="1" fill="' + c[0] + '" stroke="rgba(0,0,0,.18)" stroke-width=".8"/>' +
					'<rect x="8.6" y="5" width="2.8" height="14" fill="' + c[1] + '"/><rect x="1" y="6.2" width="18" height="1.6" fill="' + c[1] + '"/>' +
					'<path d="M10 5C8 1 4.5 1.2 5 3.4 5.4 5 8 5 10 5zM10 5c2-4 5.5-3.8 5-1.6C14.6 5 12 5 10 5z" fill="' + c[1] + '" stroke="rgba(0,0,0,.2)" stroke-width=".6"/></svg></b>';
			}
			p.innerHTML = html;
			document.body.appendChild(p);
			setTimeout(function () { if (p.parentNode) { p.parentNode.removeChild(p); } }, 1250);
		}, { passive: true });
	});

	/* ---------- the usual "Order confirmed" popup, for orders without a dice roll (fika-order-confirmed.php) ----------
	   The owner: thank them and show the order confirmation; nothing sends them off to shop. Only while Christmas is on:
	   the title and line lose their exclamation marks, a heading names the confirmation, the button only closes the
	   popup (and brings the page back to its top) and the "See my orders" link goes. */
	safe(function () {
		function fix(v) {
			var card = v.querySelector('.fkoc-card');
			if (!card || card.getAttribute('data-xm')) { return; }
			card.setAttribute('data-xm', '1');
			var h = card.querySelector('.fkoc-h'), p = card.querySelector('.fkoc-p'), sum = card.querySelector('.fkoc-sum');
			var go = card.querySelector('.fkoc-go'), my = card.querySelector('.fkoc-link');
			if (h) { h.textContent = 'Thank you for your order'; }
			if (p) {
				var m = /^Thank you, (.+?)! /.exec(p.textContent || '');
				p.textContent = (m ? m[1] + ', w' : 'W') + 'e are packing your sweets with care.';
			}
			if (sum && !card.querySelector('.xm-oc-conf')) {
				var l = document.createElement('div'); l.className = 'xm-oc-conf'; l.textContent = 'Your order confirmation';
				sum.parentNode.insertBefore(l, sum);
			}
			if (go) {
				go.textContent = 'See my order details';
				go.addEventListener('click', function () { try { window.scrollTo({ top: 0, behavior: 'smooth' }); } catch (e) { window.scrollTo(0, 0); } });
			}
			if (my && my.parentNode) { my.parentNode.removeChild(my); }
		}
		function look() { var v = document.querySelector('.fkoc-veil'); if (v) { fix(v); } }
		look();
		if (window.MutationObserver) {
			var mo = new MutationObserver(look);
			mo.observe(document.body, { childList: true });
			setTimeout(function () { mo.disconnect(); }, 20000);
		}
	});
})();
/* ---------- Christmas dice: the notes before ordering (fika-christmas-dice.php) ----------
   A line with two small 3D dice on the home page and shop page headers, in the bag (above Checkout) and at the
   checkout (above the delivery date and Place order), so shoppers know the roll is coming. Not for a bag of gift
   cards only (nothing to make free). */
(function () {
	var C = window.FIKA_DICE || {};
	var cap = C.cap || '$30', sum = C.sum || 6;
	var PIPS = { 1: [4], 2: [0, 8], 3: [0, 4, 8], 4: [0, 2, 6, 8], 5: [0, 2, 4, 6, 8], 6: [0, 2, 3, 5, 6, 8] };
	function face(v) {
		var h = '<b class="f' + v + '">';
		for (var i = 0; i < 9; i++) { h += PIPS[v].indexOf(i) > -1 ? '<i></i>' : '<u></u>'; }
		return h + '</b>';
	}
	function die(kind) { return '<span class="xm-die xm-die-' + kind + '">' + [1, 2, 3, 4, 5, 6].map(face).join('') + '<em></em><em></em><em></em></span>'; }
	function pair() { return '<span class="xm-dice2" aria-hidden="true">' + die('pink') + die('blue') + '</span>'; }
	function safe(f) { try { f(); } catch (e) { if (window.console) { console.warn('fika dice:', e); } } }

	// the home page and shop page headers: under the countdown (or the words)
	safe(function () {
		document.querySelectorAll('.fika-hero').forEach(function (h) {
			var content = h.querySelector('.fika-content') || h.querySelector('.fsh-in');
			if (!content || content.querySelector('.xm-dice-pill')) { return; }
			var shop = h.classList.contains('fika-shop-hero');
			var a = document.createElement(shop ? 'div' : 'a');
			a.className = 'xm-dice-pill';
			if (!shop) { a.href = '/mix-your-own/'; }
			a.innerHTML = pair() + '<span><b>Christmas dice:</b> roll a total of ' + sum + ' after you order, and your candy is free</span>';
			var at = content.querySelector('.xm-count') || content.querySelector('.fika-text, .fsh-text');
			if (at && at.parentNode) { at.parentNode.insertBefore(a, at.nextSibling); } else { content.appendChild(a); }
		});
	});

	function note(id, cls, html) {
		var n = document.createElement('div');
		n.id = id; n.className = 'xm-dice-note ' + cls;
		n.innerHTML = pair() + '<div>' + html + '</div>';
		return n;
	}
	// the bag (Mix your own, Ready Mix): just above Checkout
	safe(function () {
		var goBtn = document.getElementById('mxGo');
		if (!goBtn || document.getElementById('xmDiceBag')) { return; }
		goBtn.parentNode.insertBefore(note('xmDiceBag', 'is-bag', '<b>Christmas dice</b><span>After you order, you roll two dice. A total of ' + sum + ' makes your candy free, up to ' + cap + '.</span>'), goBtn);
	});

	// the checkout: above the delivery date and the Place order button (the checkout draws itself and redraws)
	function checkout() {
		if (document.body.classList.contains('xm-gc-only')) {
			var gone = document.getElementById('xmDiceCo'); if (gone) { gone.remove(); }
			return;
		}
		var row = document.querySelector('.wc-block-checkout__actions_row');
		if (!row) { return; }
		var eta = document.getElementById('fika-eta'), before = eta && eta.parentNode === row.parentNode ? eta : row;
		var n = document.getElementById('xmDiceCo');
		if (n && n.nextElementSibling === before) { return; }
		if (!n) { n = note('xmDiceCo', 'is-co', '<b>Christmas dice</b><span>After you place your order, you roll two dice. If they add up to ' + sum + ', your candy is free, up to ' + cap + '. Delivery is paid as usual.</span>'); }
		before.parentNode.insertBefore(n, before);
	}
	if (document.querySelector('.wc-block-checkout, .woocommerce-checkout')) {
		var t = null;
		safe(checkout);
		new MutationObserver(function () { clearTimeout(t); t = setTimeout(function () { safe(checkout); }, 140); }).observe(document.body, { childList: true, subtree: true });
	}
})();
FIKA_XM_JS
	. "\n</script>\n";
}, 98 );

// ---------- Christmas emails (part of the Christmas look; build-christmas.py appends this to fika-christmas.php) ----------
// Only while the Christmas look is switched ON for everyone (option fika_xm_on; the private preview link does not
// count), and only for emails to customers: shop emails (new order, cancelled, failed, payment method) stay as they
// are. Nothing about when or to whom an email goes changes: only its look and, for a few, the subject line.
// - Colours as on the Christmas website: the Fika blue becomes pine green (text) and Christmas red (buttons, headings,
//   coloured panels), pink becomes warm cream, navy text warm ink.
// - Pictures: the red logo with the Santa hat, the pine-green footer and red headings, same sizes as the normal ones
//   (made by wordpress/email-assets/christmas/make-xm-images.py and hat-logo.js). They travel inside this snippet
//   and are written to uploads/fika-xm-email/ the first time a Christmas email needs them, so nothing is added to the
//   site while the look is off. A picture that cannot be written stays the normal one.
// - A "God Jul!" line at the end of every customer email, above the footer.
// - Subjects: a 🎄 on the order confirmation, the bag reminder, Email 0 and the win-back emails (the 🍬 becomes 🎄).

if ( ! function_exists( 'fika_xm_mail_on' ) ) {
	function fika_xm_mail_on() {
		return (bool) get_option( 'fika_xm_on' ) || ! empty( $GLOBALS['fika_xm_mail_force'] );
	}
	// the Christmas colours and pictures for an email's finished HTML (after WooCommerce has inlined its styles)
	function fika_xm_mail_html( $html ) {
		$pine = '#1d5a42';
		$red  = '#b3202c';
		$map  = array(
			'#fdeaf2' => '#fbf4e8', '#f3dbe6' => '#ecdcc4', '#f3d3e1' => '#ecdcc4', '#f3b7cf' => '#e2c9a6',
			'#1b2a4a' => '#3a2a1f', '#6c7b9c' => '#7a6656', '#8a96b3' => '#a8927c', '#d35d93' => $red,
			'#eaf2ff' => '#f4e6d1', '#eef4fb' => '#f4e6d1', '#003a8a' => '#123d2c',
		);
		// each tag's own colours: on buttons and coloured panels the blue becomes red, on headings red, else pine
		$html = preg_replace_callback( '/<([a-z][a-z0-9]*)\b([^<>]*)>/i', function ( $m ) use ( $pine, $red ) {
			if ( false === stripos( $m[2], '#004aad' ) && false === stripos( $m[2], 'rgba(0, 74, 173' ) && false === stripos( $m[2], 'rgba(0,74,173' ) ) {
				return $m[0];
			}
			$tag   = strtolower( $m[1] );
			$attrs = preg_replace( '/bgcolor="#004aad"/i', 'bgcolor="' . $red . '"', $m[2] );
			$attrs = preg_replace( '/(background(?:-color)?\s*:\s*)#004aad/i', '${1}' . $red, $attrs );
			$attrs = preg_replace( '/(\bcolor\s*:\s*)#004aad/i', '${1}' . ( in_array( $tag, array( 'h1', 'h2' ), true ) ? $red : $pine ), $attrs );
			$attrs = str_ireplace( '#004aad', $pine, $attrs );
			$attrs = preg_replace( '/rgba\(\s*0\s*,\s*74\s*,\s*173\s*,/i', 'rgba(29, 90, 66,', $attrs );
			return '<' . $m[1] . $attrs . '>';
		}, $html );
		// what is left (style blocks): pine
		$html = str_ireplace( '#004aad', $pine, $html );
		$html = preg_replace( '/rgba\(\s*0\s*,\s*74\s*,\s*173\s*,/i', 'rgba(29, 90, 66,', $html );
		foreach ( $map as $from => $to ) {
			$html = str_ireplace( $from, $to, $html );
		}
		// the Christmas pictures (same sizes as the normal ones)
		$html = preg_replace_callback( '#https?://[^"\'\s()]*?/wp-content/uploads/2026/10/fika-email-(logo|foot-(?:top|bottom|wa|mail|ig)|h-[a-z-]+|r-[a-z0-9-]+)\.png#', function ( $m ) {
			$url = fika_xm_mail_img( $m[1] );
			return $url ? $url : $m[0];
		}, $html );
		// "God Jul!" above the footer
		$jul = '<tr><td align="center" bgcolor="#ffffff" style="background:#ffffff;padding:6px 24px 26px;text-align:center;">'
			. '<div style="font-family:\'Fanwood Text\',Georgia,\'Times New Roman\',serif;font-variant:small-caps;font-size:26px;line-height:1.2;color:' . $red . ';">God Jul!</div>'
			. '<div style="font-family:Outfit,\'Helvetica Neue\',Helvetica,Arial,sans-serif;font-size:14px;line-height:1.5;color:#7a6656;margin-top:2px;">Merry Christmas from all of us at Fika &#127876;</div>'
			. '</td></tr>';
		$html = preg_replace( '#(<tr>\s*<td[^>]*>\s*<img[^>]*(?:fika-xm-email/foot-top-[0-9a-f]+|fika-email-foot-top)\.png)#i', $jul . '$1', $html, 1 );
		return $html;
	}
	// a Christmas picture's address, written to uploads/fika-xm-email/ the first time it is needed; '' if it cannot be
	function fika_xm_mail_img( $name ) {
		static $imgs = null;
		if ( null === $imgs ) {
			$imgs = json_decode( fika_xm_mail_imgs(), true );
		}
		if ( empty( $imgs[ $name ] ) ) {
			return '';
		}
		$up = wp_upload_dir( null, false );
		if ( ! empty( $up['error'] ) ) {
			return '';
		}
		$file = $name . '-' . substr( md5( $imgs[ $name ] ), 0, 8 ) . '.png'; // a new name when the picture changes
		$path = trailingslashit( $up['basedir'] ) . 'fika-xm-email/' . $file;
		if ( ! file_exists( $path ) ) {
			if ( ! wp_mkdir_p( dirname( $path ) ) || ! file_put_contents( $path, base64_decode( $imgs[ $name ] ) ) ) {
				return '';
			}
		}
		return trailingslashit( $up['baseurl'] ) . 'fika-xm-email/' . $file;
	}
	function fika_xm_mail_subject( $subject ) {
		$subject = (string) $subject;
		if ( false !== strpos( $subject, '🎄' ) || preg_match( '/password|code|confirm your email|note about/i', $subject ) ) {
			return $subject;
		}
		if ( 'Your Fika bag is waiting' === $subject ) {
			return 'Your Fika bag is waiting under the tree 🎄';
		}
		if ( false !== strpos( $subject, '🍬' ) ) {
			return str_replace( '🍬', '🎄', $subject );
		}
		if ( preg_match( '/is confirmed$|It.s been a while/u', $subject ) ) {
			return $subject . ' 🎄';
		}
		return $subject;
	}
}

// which email is being made: WooCommerce asks for its styles (with the email) just before the finished HTML
add_filter( 'woocommerce_email_styles', function ( $css, $email = null ) {
	$GLOBALS['fika_xm_mail_cust'] = fika_xm_mail_on() && ( ! is_object( $email ) || empty( $email->id ) || ( method_exists( $email, 'is_customer_email' ) && $email->is_customer_email() ) );
	return $css;
}, 99, 2 );
add_filter( 'woocommerce_mail_content', function ( $html ) {
	if ( empty( $GLOBALS['fika_xm_mail_cust'] ) ) {
		return $html;
	}
	$GLOBALS['fika_xm_mail_cust'] = false;
	return fika_xm_mail_html( $html );
}, 30 );
add_filter( 'woocommerce_mail_callback_params', function ( $p, $email = null ) {
	if ( ! fika_xm_mail_on() || ( is_object( $email ) && ! empty( $email->id ) && method_exists( $email, 'is_customer_email' ) && ! $email->is_customer_email() ) ) {
		return $p;
	}
	if ( isset( $p[1] ) ) {
		$p[1] = fika_xm_mail_subject( $p[1] );
	}
	return $p;
}, 30, 2 );

// the Christmas email pictures (PNG, base64), added by build-christmas.py
if ( ! function_exists( 'fika_xm_mail_imgs' ) ) {
	function fika_xm_mail_imgs() {
		return <<<'FIKA_XM_IMGS'
{"foot-bottom": "iVBORw0KGgoAAAANSUhEUgAABLAAAAB8CAMAAABOmrkhAAAAwFBMVEUdWkLR18kvZk+4xbaNp5WouqpMe2VZg294mYYhXUVki3ebsqBtkX7CzL1Cc13Fz8A9cFqZsJ+An4wAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAB5/VhUAAAAQHRSTlP/////////////////////////AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAjgtG8gAAFcpJREFUeNrtndmCqyoQRZUZx6T//2MvFMWkJumcsU/fvR66NSoUCFsoUIYBAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAPBHEMYI3rwZz1ub2YZBafsD4W0lkE/FXSAjhHWLOZ1mojX57C1viOY440+JqjE8McNp9+iQlTr81XL6TZmvtfjEr0LJkW20en4UGFn55PhX4bpcHX/1Ic1Sice51N1BqYYfLbDg38KP48KbcrRly8U/y9Nid1mJ/f70qoMSjRUbyyhtSXM6a6pnh/roaKNEI0oYuVj7UNaTeNl8SD5Lyviwkk/jOrzKiZ8RrHHcYiTSH369dfsypkA1Bl1CVj45/lWgwiXkas7WN+VI010TV/lxdQfvv/M2gS/1wBt1qSeqSIR4df/16K5r+FNtOLTGNCMpwjlcq8KfcToUZVnO3qO2TGGjEaxtHDkYUZKUtcuNezo0f2HBquZeC5YKGi6WQUUl/y6CZcdDnh7yOJQjKxYxSQfBAn2vJ1eX2HBJT/oPkogfEqz4YDQ/JpoLNbOondWWz6UNcM7a0jTk7FEibZU8lTV4+MKCJdQyPBOsFH349f59BMs75Z8JFt84GZMDwQJ9n3AqWmNrkfohwQqtHfkZjTjV2ynGpw4tPdrb270rwZpyE3EYTter8eP3CVaodHLc2dHyE4J18WtXQdd0g75EC+vn08yl69L69kbTPZxWtLDAdX0NxUKnUnJLba4fEazQVJoOHZxPEDpuPsbKLal7q0AfXXBXguWotLbeDymqlctvEywTXUsy/lH+TwjWV/Bh/YI0vyVYA3xY4KJP6Knrpe24JwWQXITsHIenUtEUTo+rnmjIRkUnktRxVMbJPWxNtank91wgnXZCBflQJETxwhSeOBdWlR1nnVcthRhCm5x9LFiHbl/o2To3iRyy/ZRg3eqYVLCEdraTYIUc2Kv5wV5KmLeSjTJ6HVfpvNc6Se/sOB8U59+ulyYzZ5sEy+iY3jgUGHLSpAoaogrHo3Gc1RFbBClkpiuWijTMmQXLx2sPQyIxcDlPZXtlQ6yeaQgyJD3/f6pXD9Mc7OTE5t91iMBP4bDMORZ3QmlKTvfkcaylpy1tLjor15Tm2sLydx1VkpKijNX6QrC29j6Cb9sntKnJ5FMjhx+BofSkETbSgzRUFXZiHeMDoYYsdZAv+Zt89BEX4eGLXJKemUfsxKkaiKFpYbVPVxUqYLRNPRas+yjXMStMGXlMpXalNBw1UijnO8GSrWGqSVIrWDkH0vCWGIsWitTa3HLMwaKZTYnRpIHTG18d63GfmUN6TsxlqFOM2aAlxl1x2aBwfQyHM3/VFB8LVr5r2nfPpPSbqNuU2ClHJc1+cW8mZQ5Nv4dpXmIrmQqTKTdK6CYqHgMeg2q53LZsSk9b2lST5jkLFrec2c5QlvazYOVyaVCrvzP3WEioVKiyRfd/lFaYOevZ6ExoIo2xpG0m9A1UnOwU/glv8gAdNZVuuVjHcsfX2DT7QFuxuf0wis8tKi+5jpmx9hl4SsNTwYqlVO5ZNIPVu6LGSgws/LrLUz2c+yGqYOe6iC38+0gtNJWM3jrBCiIhl5uYdGoJknfMW2esE+GQp2Tc/E3tt9xYVMl4GtWIEjOJm1spJZyZeqyCFRunQliZbsB4D4dp7NSYENpHnEkmi2CxXpmSoZ1gRfONah2B6cTwW8iGfNFKQUx0j2/xTq3pf9taDXdy7W/U4zSLrPAUQtqbQ+tqE5Ok7HfFsCpYTelpS9vNGD3qmGZdBIv1SoQWW8inKd7ms2CVY2hjffs+4RTbRTTgxj3CgSczeVIhmx9bmt0u7MPikT2RK8aNDs1ZCCxfI5OPrBWhg8udyvo9RLitTXnT6ZqngiWoAxbKdow82OlSB5fss7EuxA6M7JtUnQV5WoFiM21t5zWC5cadzgr5cafTRH7ai+EjhsdGFvefH1OK6SnwwWq8xdMPmUmCxSInmlGDnDHswyqCxXqVMyde2gqWyj3jYy4OcTZt3hYjn27YEG4YyV6wZH+jnqRZZSkeqe1HpSnlmIiWifwYco1gNaWnK22lla2yYPk5PXTyvRL7pWClY+v74z7gX+sTUgnxqb/nOucoNYCKX8n0gqXjQ61vKg1TKwDlmtqf0L2T2+XZFLGlEz02tbjZUp+eCFauTlRM52xnV/W2XqH8ZM4tPBbupRq9d4JVRj+npDnhGhlaJS7tpY6MK9O/dAxOcwfPNM60mG+HzMwtLG19FgbT3oGDYGW9OmZoFiyRb6o79+SabTIinJ7T1P3PirWI7sH2LM2GE6tjBFQ6inPRBfuKYaIRrKb0dKXtLFgqpLu04Xmg5ixYV8fA9yOUDvY9hIJWRq7yoAu1uIpk+F6wyBujJ9+2CHJdqd7weEA0sznlyeVevN1t/y08blcXCY9fRxXjiWAlfSxDUFOWwaFTvAdO91rlWv+JaASr1nTSkykEaKgLqWOzg9Se+qZO5LaIHicVrJm43VZQx8xMPizyLSnbjorxeb1gBUVIjTVbUqhawZKnJNsmK+o2aVMeVOThlnj4cT49T3OIfwq3VkVZEzzzeKwvGtSRFF0Fqyk9XWk7CZZmvfLlLtgrwZpapyj4tkzjblPJDeW9NDG6IiTzhCbRC1Ya3EpVyNUCGj3lnxQs2w9au2akfxvHTj6eC9YSK1tpStnDdAj9A4LlXwmW48q7UQhx6G9MNetOwu9NSCnNrOgFq2RmK1hBrvfUunwhWHLcb724/FHBepjmJeSxHE1Ik3BsUEFfC1ZTel4JVsp9AcECQxqWUv3WoQgVpTh0CUlX2Cck+1cDu5d+zLEz8kBLWo97qA3MOy2s0i0YL1txrwSrV9OmS1gMs6lDNAe5WUXeU9niNM81KJWLG6EnmCrP2M6vOGRmqXve5k7kE8GKXUJqg25F2q+6hM10p60ZNqvblF1vCdaLNMcbHMMMzcrUAW5He9Ncu9r+rjPQuPQ8F6zbzHbXOTNPuoRL17oG37FPWP3jpUR3RWjKBezgdBd8veuaSpK9zRyUioW1ON1vrSaVfmRxRF01hZ76sNiJcqPWSfY1Cyq9nqcvTMf3Ex8LVtFV4XvBUtxV9eS2FjFTljL/gN7dFsV9Re+UxHxy45prHk8z4MkEW/baFcFKge9J2p8J1pAVS1a7W8FyOclbleu5JKlsr3WWxCcF61Wa1UhhbuGfbH2ZeSRhyWpSu4S19LwQLM/DAqq+EH0hWDIPi8yo09+8T5ifSa4ODHVFKHoblqA6aVpDEaxtjTN1QuFf6vhTKpQiTWvgaxxPawi/Tjv7Iw4ud66iq3hTsOKok/AmDu7faPRI2vhZGNqLTl3v41C69J8UrGi1EnFkUfl+WsNIIRuuOXOsr0ZpNVEbkKZCWh+nHqkmH0XWf75aqLh7yEyb3PtO5CkQLwSLEikol/Vt8NNpWkOcBZoeD25NqaATrbx73h6mlYbw3hKsV2k2Y35FIolmdEHGZDq6V/diWBGstvS8EKwYWMyVbSz3l1ReSzO00xpsmo2PiVjfvk+ojluHIkQTMkNRWDvBsjzRaRVdU0k08/8kj+6LstcWJy/7fsN1UXsmWKL0RJdca0qntHxd5uoNmAeClfzI7DRrJ47aLp6Nx+xrHkq+LjtbXDJYlo7kuEoeAu0zk9QiOgDjBFg9vBYs+kCFTxkcg1x7wUo/ytQT5XYJuxZF42k0w7uC9SLNufVWZlQEKWJbfHNuFaym9LwUrHj9KlIC1zWmeU9R6Vaw+L0hhyr9zdHFxaKLZByK0I2mYs8HH9ZGk4vjM/ujbSpRJzCUtonqk8uj8FRxtHnkcjfjA1fT0y6hd+l7UdknoptIBDmy1+cva/SClcO7b8Ph1RyTQrZZXFfuO5ZXXqjC8OF7qrS2epLSF55SJ/Wmm8zkUUKZJ+i/Fiya/hnfYaHsXTqn+5rMTEnm2UvDRL/dm+10/D3BepXmJYt17pGlwxwXn5smwKYuYS09rwUr94RtMn8hi016fGTBcimKCRUaxJq8mavvYxojHguBL0ep2Aljfoc7VBjhWzs33x37gfCuL/Lt91TD032dVawj+UVgb57G5W/Nh08vzhVm8z9g6fmazdzyj2WjTZKox9/k7TR3BnYZ8Kr0fO7uCPHz4QHQtVwawfpWpKZM32L87vwf0wwgWN/F9/c/fJ6jDQMgWAAAAMECAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAIb4Bv/klr/1xpnIiyR+Ebolii8Op4WMj4n45V+10D/x0ZXfmKUa34IBfxmRPxcn7VvXLZqXmF5/6lMA77wCpPTvry7T0zWnVPtRwEbGnn+V3Gu9vWmGPH8Ev8v2S0wS2z5Lp6efb/00aYmSh2YB8If0Kn5mcte03ub0XgnWXFd/qgy/I1j6D3yb8qlgLfErfmJaj8u8vBKs9z8C/FAZ1JMFhfh7fn2Wql+zJo1sv40IwN/SK8lra9KS4e+0sbjmeKd+6gH+TwmWKYsVuX9GsIT6JRpjZgPBAn8dXeuSkG89i5/VnO8qWAN/Y/S40OtXFqxfCgQL/FVs2w8U47PlACFYrSEQLAD+PKpbh1RRvXM6yYLSVDjjYsG7XtLq9nHlX6nNMGkdtnQ4Mw9JhdP2UadFB62ehdKj5IUmnNzDRY2DbNJrONWruEBErF12lvnSFMfK8c28hIQOUSqtY9z8i9D82V+vycxJyxxftmjTtFSNtnFh19pvbQ0Np97isN/C8UplsmAZVQIMGWKDTbNohMFeCFZrbZNqzYbnhbSb0PpIUp6Zogw2X3PLia3Z3ucTn0THZsrSkMh1JnPYE3+6CU3cdL/CLaB1vdL/fOdXPaX8TKUCggX+KmvXVLDUEsgrAKdmxI2X5aKFRee8DH1efGoui5jzaWtajSqv3hkPLc1CXiQxPNSmV16PhUOVvG5Ns8cL0NBCzLofoMurb9Lyn6I9eOOerSEVkWyKbTq+xVDBhu5iMDunKAmW6pbEXnnRegrAqvHYykmC1VrbpDqv03XLT4USWh+JZstcFqziKlN5oK9me59PnNyUsJKqkZc72y9uQhd3uV+Sc4ECzTmVlo9tlvoB4G/Re4/TWoWdYIVSG56xN0fKFo8LYaWKE4/uoXibLa8JHJspNzFpXh5wHD9uYtmpYstRCW/q3KBQ65QRpi7ROWorNrdTrTS8t5JCthKwGRNCKl8oz+sUk5Vx7VdDSmLPgjWqTSxT1avG0Bi5E+Jji4OlMqRt4hU/k4125ro66hh6EafxuA7ZhWDVVBtjo3nZ8BraMRJKw5w0JK9ezbeFZaJme59PfCyuE2loKerxHoJKPskkWNc3geOOgmXFLZqwpv8quTfZIAgW+Bo0q6na5GtZDoL1wRVii4WfVwIUrTMlCZbjNTu9jEvO5aXmk6ikGuhFjdPlOpMES+cWwlTXo06VtJOA3oflqX0Wr7rFPya3XvxJsLrWUG9oHe7Lg/9ij/Vb5KbIzA0h0YrTeVrmhWC1qe58WCW0UyTcoSSVImW4petcTNXBh9Xn08mHperdTYJ1vglN3BPbl0dgaDlZm43WECzw5VpYipd3twfBkrkTEcUiiov1fc1JglUWhCaNmtgHLajMxwXoRevVrhXWNVUnnDc3exT8E8HianyPpxVHNF1+FCzXe41bQ0VRkvK7i/V7ya49E/d6P7e98HpfCFab6oNg8fXHSMpeytCFsyRLc3f5IZ9OgpUdYS4L1uEm9HFPvB5r978EbCBY4Kug88ITKj6pk5a0giXGimLHibInwar1hypLXqA4VV3yhejJHyts0h9Rmi9xEeE63EaV5plgUZypbha1oSp6FKxlOFxUDS3jab78bpN6VMRhdY5PClab6oNgzb0XKUeiykNkymbbVv7b7Dvk00mwbvWRkwTrdBPauC8XlC4joR6CBb4KrshFKMJT6o08EazB0Fry6i3BSmOLxddSBUv+lGBRQCp7yX5SsMRjwfLH5YTc9BnBalP9WrD8tWBRes6p/gHBOt2ENu5LwZLjR8kpCBb4Mk4s1T50p2EoVYf05DT73dvkr+67hKVradsndr16U8VbFvpc/rJLGAPcStWmLhLXD198LG3VDcK07XTx3HQJpyKBqfoeqlhvaJ2xtOffqUvoDrM95pe637y3UuUpp/pasI6R6EZJc1ghYNNP503nHfLpE4J1vAlt3JeCNWc70SUEX4dlzD5kr9n97dIgelISlR/KovzxO1WWTrAUD697cgYfuoTs3XVD7yYuTvc564+rsxUEOW64W2LLiKDr+7My1bspzZ/gBqPnaqmq97qt762hoplskH4PXafW6S78C8HaRO1Zd9a2qb4WrGMkZeBgrw1DmqGghrOw9fn0iS7h6SY0cV8KVslUON3Bl/JijTK6NtJHGyy3uuIQOFUckb7iEI6aWIadKPLRCRafZtI4UydY2xrnQoaKlYv6naYFiHZaQ5wKsY9rmhGhQ22bVhrNC3vOx5eN9XAhWDa/r+3jC5GegnSpyttBJD08VrHe0CpYG//O0xoU2egtTTjtBWtZm5cnTdS5GBVPZyrWdqm+FqxjJEHIQxrm3mw1Ht6X4mzv8+mlYJ1uQhf3pWBFrxcbdBQstyqPmgP+Cr66MyS//txNMoyqsMrkuIrzFuXKDbFOsMo8RirQnWDFI3sIYC1D6jE0medIJi8Z7RpuJCUMixtNhhRXghUnhfrczkjcSwTZYXNsE3SGNi+xLJwBK1Xa2NxMRomjYK2t+kx1JmdvbZfqB4J1iCTnA7eglmOfve869vn0SrBON6GL+1Kw0kxUypGjYI3vv2oEwC/zY5E7dtR28HMqidFNNersiKFZ5NLF2m/pzDRtshcsarNQIEfB4gD0rYkwzarOTndL+zm+SY/N1Ey3NjsHwQp906UP0jV7O1l87sS0hrZv3dkU75IqrXeU1Pt26hKqOrk8XrWWzOmtbVP9QLCOkcRZq+Pam70d3wssvq4+n151CU83oY37WrCGG72CMJ99WHOXBQD8cc0yIo2/56nQov0Aqb8ZU8/cHvUG/Pbos5vCHL5n6oUxhxN8u3fr9vxjV3d3XmvydnvcaXlk6MHMk9VMH7I/XuRfXX8dZxQEf75ifuI/6/Pp0zENnzcw5NQnsgCAv9ZB/IeenP2Eyn+da8/+DZ0vAL4Hy6/5lOaXFqz+axoAgH+2MSjf+XrXvylY4r2PwAIAvirTt2pgXQuW6rx0AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAB/lf8AwFKsH0wCNfAAAAAASUVORK5CYII=", "foot-ig": "iVBORw0KGgoAAAANSUhEUgAAAZAAAACACAMAAAASwM/RAAAAwFBMVEUdWkL68+fR18gwZ1Do5tlXgm2Np5VljHiluKi3xbV3mYVLemQiXUXCzL3y7eGYsJ6csqE9cFpBclxskX3e4NKAn4zFz8AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAACwXf40AAAAQHRSTlP//////////////////////////////wAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAt3QuqQAAB2RJREFUeNrtndd2ozoYhUENFcAUJ+//qEcNJBwgbjjMWfu7mJixKdbmrwhcFAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAD/O0ylhWxI25JGCl0ZjMgfUnPJyhtYx2uMzF9Aq59qRE1kRTE+n5ZDtOUOTECSj/oqzcpfYBqe62OMv8rhuI4YqY9QkfJOCMdoHY8sH0BivI4O5qp8CIXgfqwepHwQAkVOpQcUORLOyidgaKecyD5gIweiyidRGLsjEOXTCIze+9HlC1QYv3djXtGjbBHY3831JUHKK0bwRA7LoTGGb8142auCMHTjT5JhIdP6pIEQqfkCLbeqR4by8H3IR1q5Ww3hDuP4NgNZT2U347Revd7ebpkI54bSmho+YKhfSLHaPohlco9lwqAP7QOJVpKbYKhfaGK54aVr87LoloRq1wTR8HrNY7nxq1ZjPXN9kmbtne2wznC19wGqtcHlVqgVx9SKkbh8ij/W0WJIi1/NsWydR9ZnNfCyKYr6sSkPBII8wJpjsmPeLwoSMnsy7X3TmloMgrwDs1F3z16p/fLBIcwubWTr/dlqbW9+E8RcLHM2JtxSmG5nZKPEQO2GidBVhmhi4rHMmXmnmqbTtKjdsRn7wVEL8XU76Vgs95Vtwx/JOWtZvREOptDSzIdNv9O740MdxkkQfmlCfIqDpEovDyVlNwrCpE2M20Z2dqysvdl/pSJBkHFhYZy4HoKWhAnt3r8oZj/efbOyXZSnA2uSIMva1R4RufT/Th8rCUJuBvZGrvv6WcllCfuSzWcq917O6uE1qlpS9GTyo+FF5dPlmuXHIWfpK1I2MXN3f2u1PAaVZ35MZR1Qc2InKncF8fV3RRjz80Zj4rUliLxDEKmzaRFBEDEVKV+k4M20RlBg9G/pJvOHOjPFWjXxS/i/dZP31Chh2aizKltPivMKonYF0cmGvmb/tiWIukcQdwaohSBketP6H2qmNb5jp8AvWSOa1LYnRbYfrXJB3PGlCccXLTPDYsV1XqKMnlcQsitIkUV3PqW7W4KQOwTpijot8WtwT3GEq0u2RpNF4MaeFCxZtNkUxGSC1KTm2WeZO7HMvNZ5BWF7gpC8Knff/bonCLtLEN/tr2J03kqKr7kZyLEYplXqdqH7UN1YSHJZWrovd5mNwrUkopmRqmhPK0i5J4jKFWOTOluClPcJUpg2zncMgjiXSKrb0yQJQq9+E2Ew+WqomgSRWaZHBrfM5oDivHOQa2BuB/+khXzfCkLeYCF+7SudBQl5heJbggjhVQuDqVd9TRREsDHLjYN8cbMD8Uter4s4syC7MaTNo74bovapGHK9EcQZRZMEiW3Mq14XxCdlfRzMrw1BSmJpMzuTOmxHTomuPw6/Q9afWZBmN6j3y6A+7Ab15vfmYtfNuV2XBCmobpZ5cyZI5ceaxNxsy0LsliiX6Sonbf1a7VR8+F2FsF41xZkF2a9DRDgppwy4e64OSYLIbnLpboM8symj8oZxJkj0ZSJUeTzLrn0/5GKyGDLONY4QU8gZYw0ZrjTYY1TjqQXp9it193V7eSWyT32vLUG6HUG6pSA+1TK8uekZyLTG9HIgc89NhCxrDlW8sqtoOlnIoqa50qWyXhAf1qm3GXbaSQBvbJ3oOwSZSw1uRzY0RlQ1FQ7p5G9nQTpRLIr3bjrnY3ZAi1wQsWi5BAcQkgESDUaHMMZOe8nst+bi92pzsXroClW6YpgEcTtmQRA9Nw1ESsblXFSnM8eESj3VGj8E0TH3bqpiYVhREKcqMecWZNhoE5p0lTBrv09ubNWuhp1aJ3591S1sMwjyFS2Epbp6XkHMRkOjmVkRVL0lyBiOwrDMqkOxQ6Z9kh9p3D9QiKibi4KE3NR/6pEyhKYMrOkW+YQfdcmEC1C0SwYyF9U1yyq9mDGN8y3yNG4hFYBVMCMl86TFJEFoG2fqn1gQuVFRyL2708ndSVa6/P5t/UbLCJkvQ9SNjJc3SnVR7TwTzDj9GZG+W0+IiI17e+YQ/xFuTweiOkWY5GED7i0VBSHEbtCvPb3FOkqYTYN9+Pdbk34HJ82z+MYMkq0Jps6D1xsTI1a3zw2tqZ8oR437mzXIo6enXItLeqBN7dbojSnCCuH/e97X0+uCjl9C6OlJUTUf7MfCmU97uwOeFt0sPfua93Twx0f9OsbtgJ909mu9da2pWp+hWG2kZpgAf+gVEXc69SuOyTscjns/P574Mu/prZ0vGLyV9wz37BzJeyZbl7gf4djuST7fZCFfg9sRDjcR3LDzL/SzcEvbCU3k/ps+YSDHJ1q4LfoPi8NXHxyAovDNvPZojRKP1jiX04LDOgD5vB4oQQ4JI3iA2dlyXzzi72T0zz0Es8fInclGYB+HKvJwHFEoQE7V1UIH63DG9oFHLeLnEU7ltvAk/k+1Ue6K7QTtks9R/dprvOJRvZ8t2wXDL1CdLJTgZ/NOGEzEj2hCBELH3xqKqfRFuSc5qIuuDEwDAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA4M/5D+CBPajLR1viAAAAAElFTkSuQmCC", "foot-mail": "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", "foot-top": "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", "foot-wa": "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", "gc-word": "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", "gc-word-gold": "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", "h-family-time": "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", "h-fredagsmys-is-here": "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", "h-fresh-from-sweden": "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", "h-join-the-fika-club": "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", "h-lordagsmys-is-here": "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", "h-made-for-sharing": "iVBORw0KGgoAAAANSUhEUgAAAvsAAABiCAMAAAD5qezeAAAAwFBMVEUAAACzICyzICyzIS2zICyzICyzICyzICyzICwAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAz9544AAAAQHRSTlMA/s4RTrCOby4AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAsGAquwAAESBJREFUeNrtXe1i2zoITfh+/ye+Tbq2iQ0IZKdrd8XPrbEldIAjQPLlsmTJkiVLlixZsmTJkiVLlixZsmTJh5gyXK+stlSx5H8lxNcP4YX+Jb9cUIVZlCrIh+uj0FLekt+M/E9HDoqDv5XrRnTpb8nv5TANLPP1usC/5N+E/huHx0KAeJTF+Zf8G9BPPDmCB/0rLCUu+ZVc30OzdKC/9rtLfqe4LMblPSH0l+Nf8o8wnnfwV61kMf4l/5Tb9zx/Av2AIy1Z8oPFYjxvPL8m0F+kZ8nvE7kWwW/XVJYml/w2gQzQWv3DRfiX/DrBHNFUig+rtltil3QXw39/iqW/vSOK/yJu9Fpz5zT4u7XZTYXkMWyCKJ1sAUjC8CZ/rascn6fIkg/koYHsr9WGRu78ipXwsDa76Tq7SgY5Df/2BLurfH9kMfanGOHf4AdQBqhhmofYX5vdFvKrTbOF5yv87TK7JfBgbyzk+ddvlzGmpcCM/uIEfjwFHqkXX2FZ3+pKqbsVtB/REYMFUFvpr/5Wosf0RnSZRVSLu6yfBP2D6NcfsBo0nqLmZIN+6tK8eXSu/JWeCeYvVgDZpsnxem+7PfpBIQheqbpkYUrbL1Kxb3Gfzxta+hk5Qi0NvPJH5yR6Nru2T9Lo82J9KZH+Jp84ODAx67hsrOp3TR1Fv9Sm+IBv/hk5wuLAS+t3AlISK3POxNMrifQ3uv0bAvFsu6Lyr+n1bv8JH/jS3QmSqpQ8H5+H/TTRY/cR5S7GoMeL8QV4Qju1/GRl5fUHS8WqpN3uIKDs15ium+RI0rpzxGjg5/H9z4yTfi/2cZwCAz1ED6indenqDfabh2NVqDow2uAfqcueQ+nm8Vhxu1830SQX0XCbGejLUoSPudYxjYQTsW+VDVk4JGrzKj4UiRr0D6bpU4dSwqkRRba6h3jdoRCG5QwEiY/9k+j+JvEx5OAnQj9wH1bzb9iLmzWtN2Ip5k+bvIGrFVY7EEAoQT96fKG2pMXR9d0jvSYfS0194pnYl5o750PsgDtapxNROrUf64VVPGu4HwRdosfzUE9SVUBrhuCB7pydrnRTXXQm9rn4AjqkQm3YLc07jXPykHB9jePPGM9XEwGG2hiiT6qm2fSetLc8PoXvQDvzqGdiH6qawUNGaHWt26kg5SipRhYlhs7KFtSH+7g10ci0bGR0VJ6/TWDEkqfeCzwgzcyPTez35EzsX6uhWQ8NBOrYPzkXuVuQ2x2mD22ZhyklHY1Sz7GJI99EA1Rj3ZXQjHlrhIWv7apTcrubhdsaZzO+j0/FPhYVA8fIAVWBVSeSOhPYiI9WIGZJD8+1zYTT5ZonkhOwT08D2CjsiblIsEZc91z0XSlOx8zqN1lNcKshsBpEkvvG7deg9RD2i2lOLOo/HL7k78UGJ6M580YB3jeqcBLEJFxXm4qjp6Z59q+iMiptwsZGg+8k5aE7wbBj/SlWm1MquAkfI2k6frOLfStiXxqBdD8Wvk8RJhwSJcOyEGc4t3+yc7EvZW96zHtwNGdQovejc9BrUOzmmKgWHCx+ABzAPhfrwrPY70RSDV+i7dAGCaAgHAbMBX46F/tcjip0bCDoP346W4bNwJbuzB9AaMnC63yip7qvm8Q+dRxpVgLjDPu027hSghMLh6GTaT7/dwznYF/rVLyZayXXqc4niq1jc8OkFNRyiTbr97G6ry+7ZKhufnQIoRGa4dn8HokaJ6qU6CU2mzXzF5FmwwHUN5DHsC/urO3V2JdiPlaj5w578eYznJcO9ilduFb6QNPIwNETdD+o1KQhMMHkdmSb2eLNpz7rRMIOYR9cwF5ejH0u/7GVsH+ZzPNQNTsaMpYU+9SqmOTYt2Cg5jySklCL0WwjP8Q0RRx5fg+MZR3KEPuEtytfkiWg87BfCXSfp+6gHgAH2Ie5/L5W4ztEy5PtQ/KwRj3sY/AAcSYtCVAsCD8WLBXOEcd7QJms91o5Zw4j8Jnbl/qoYZpDTg37AM9dvl9+pBSiyF8aHbgenca+VbAfvhnKOS8ZDcYGft/278DUp6CzQJDupmk+1Fsl8WFj7HfqYBQTS4t+7XSIvts7Wve6BooxaJtjXLWUEFT6ZmwyzSOT2IcS9ptXDmtvSwPOOzTFi3jPScZaLOtQPDsZIRdGEZE6tQBL/tvbztDQAesB7OvxtLC50xokpouJKq1ON8Y+xC+WXv1Ss4FgsOw6tIeNQwiYFXeTO4MdJhTcmwWMRhvdaZhiX3NqRpf6TaJt7MMJ3Q865tU8u25ULePECJf419DKY6etQY7XQm/qljoVDZmVHVh0SSYnA9sfYr9aJ/LhrbmNaoV44yT2+YQqGPuL8zUk72qdIztzG2NfCt3N4wlijn1I2RPHA9PsjTTcMXf9HSdkZFSUlQGRsRo6Sti/zO3H5QV+P+pM9XFsocHTAZqGg2pyhH0NpyGNbLMOuENlW+IFJMne6GIfj4T6tBORcoetA7SNM0WYoVvzAEWlN7yA73svvZ/l3V6w4sdxTTrh4Ni68fDv4mqoNrr6Rn1vljQsSbDaAzIZJMxoluuHtIQGzJYS0+BOZ6TWsa9z2LdJ7N/uxw9OYkGokA25pTh9FfSA1p2WFMPcllrovcPyfm9ppO0Cp8N8LJq06mHwEsyxTz72+UCOG/MlwNQ0BtgvVMc4w5TmTMNK2KfLEQbtXmyYcA0seCaIu58bK2fFJ5T7sqhTYB+EZImv16No/JQPFnZYlMiCjqkQ0/9PCetDPHTzcMlYIV1HajqKbp4zTlzKqE6JAQzEf65CjUpMHTfYnqbnPvadnzBnI91hH2S4/3Kzepmhqod9SlfbzCbT+4Nqa2Q4kOowu5sCepyntrJ0HPublijMXrE/gt1oU2pdAkGlwdaxbxkNVsrIWb31i8N2ovtq59pxOIMkwOU/Zmi9DuZEx4yXIvbRRWJcaxncyM7ee07EvlapWZqwv+z+p479ZiGaS1PmtuF5RoWYxeTyOx4SUW43Sm43TmaIo1E9po+jBgcZJ0co9MWW/tjVYdb7wa3sv9TYLJ6B/aen5A06vMW+vAj6yZZUZnCZQQL2z5nZUwAm6h5i33NIoQohi4WpajZK5jLzffyxuMNN2ls4A4O6RL6bjZvFPiXYt9CZwJzjPc7SHta6j31wN01Zz04HrSE6eAL7WLZfqmJ/B5jb+VfYH6nPse/rMCE9KfbBdZND7NM52NcE+0m+r5Vo6R85qxwsrIadlKra/p+5X+fOvz3B3WsTIG5rxhIQ4IizTLGP/orsGpJjF4XjZsBOlJ1KmBewn5jQpeXL+jfQF86pStfygjOGGDdDN4744bnYj0rTVKKU15dh3z1Z5BwDlgr2o2bA86BfP66BqbK22LfWYnbFhjBrY9+j+8IH6wH7xYYXYF+ztYQaesvRN8N+n+dCjP2o39HNA98/FHL7wHirh1nK+9BUWbpRd+fc88SnR+IvzXEP+zJP3juHnCx8jUxgXxvY31V66HXY7684hICj4C14yNM3sJ/wRL6ke93WKeSZwVPO06rA1HoxfjvYzsluzrBv1SLgx6Na2IcSYZQTsG99dYT5fYyGiGe4zsIKcvKXkmO/dfJz6hb68JvtmBCSt6gI7ClO+4NtXWdj0ZKqk0GjHvYlhzXOdUQ1sA9tEoiDngbv0FZ0cOHyEuxTojSJH8OXF355Ykx81M+jfx7iNi/I1p144y7svRuxCvZx5JCiI7xWoZR8zP0kKmkEwvDygxj6oQbxFdjPtrNbzgPFcg0LkZ7j+C/B5ym9snJYlsc+kDGP8LcPfDtNe5HXot0/Qs4eZM/3MCUkWllwOgH7ExzQv65Dk8hJ8yGrg33LkiscqyRqUQENz9udul1xTrmGO4U23f/Ekt/N+ye6aLDabpuYk66XFPvh/S+jkyUxVStjP/7IS+tat/CCCghuK+Z4n8d4OvY1TY5B/H+U3DARONn5706pv44JQVNnFhMfhdQsOUDB7MkDgZOyxNz0wn0ZwTCFU/JzPexLW4cfC16nxpblOGTuXkKoZx4h3mLQZjktzRrBGTn+2Hj3pzo1ChU8v2/VLDkQpSnIUwo5iteUKsepQeeMRAn7eBz7LR1CU+88qqowfYhNz+X9GnP2vicusafQfDnHmfH5C0V9Aphgn/dj6u1bYzcnGUTCOr16MITM8iRLcdMM9g/xBO3r8M+CQ9ftl5JJoDiF/TLKUjzl2NcDObZClZ3r2JdLn6r+QaekNDGoCKs3Vu/KnvzOHsrqO/nNSAfLui72aUKHvVih3Wp6yZd2HEBIU3A7Tk2dIo4rMEf6GwbYh/1/NO+hpBQEmXnrOEbJYAsSFDfj/rDKt6DkEPYtbKj4kGjBi9jnYi22SeI62OfItGSQZtmuAZyY6fFTKtzCPrSW7R0pnCo8MG+t700wg4F3NtCCogcVOE+9NioRYYI8gWHq3eYBbSBLO1KUGQPUqTX7DwlPbVk6gaL2b582FbXUj0kX+5gOFtG8OzE5Z82+eRduHhgwW01Imm+qWMD+ob5fiKlnEqClXg6jiUNJ0GcM0DAUdeurGq1N3oxTirqfSYzPL/p6tV2tcx4KhqN5cKHwjNLAvN2bB8RXk/9tCesmpqCcoJ/NKQcZLBqYTdmLcykv2d+9W0sL7BUVNvDDYKfGOemsqP8ZDX6J2PWlIfYtwCnmKQH2QaC5eWvgaiTQQ5Yoru8stZqoOVRPcf595DqpiP3nPs0XYl96+UTdwY9LJ4h4Cvtcn3UxzxMfKMlnji4IMOcWGhwDk4b9QBsDWKyEz/fP+mkvHq2f1LI2mxbl6+uwTxOndryYPNAvzWC/mEF2rkihYPE5wJGOcgIU5ZcyjDkVWXEzBYO6XaskoYVzP51joxagjAs63O8XqQv9V2Lf2hHvWsvQyWAKPKX2ay3bTMEcJBiMjfZ44lkMDUbrHNumqMkiovw4PsAw2r8dLCwGSz5KL/ldMVbFUxv73J/KUdeL0crYIPLqWX7f+5yDBaCMgtQw1stl+JVq/5oBcbRCsRqy7VipyjO04mv3tgD2X8EVHsVbfWHFj9V6cCZyJ9BTQ/nTJIOh2EyOExqrnawDbDFeyo/tpjOii1qoyO50gTm9psZaRB4FD7n96KsDUtGh7iCRLqn3DaVqjrOCJ+l5X4SisenAC/DEdqsS5r2v0kZf95Oop2no75zK7vBQOO//kbdmNfiI74YRTX6GQWZruu60gsvJZfhbG9gv24TzbeEJm7+wKsfi3AptJss2Nnr33gUJHoOBPmloeLj3AzjykA430O20KPeVw9BSQvXzuNtHvX2Tx5Lfle3gsIf83qavFcP4kPONDwjRyIBhSu+Oxtzv6JKvv/Ab8MPvD+y/OwDDDx+J8y7cqBRyhXMvEmrF3/VvOQi8pZY2jrB9r5bZTof0VLcw0mR+BkVTox0gL3mNaa60Ejg6TgzLNsPiiuLMeY2kHtY8jMl+uJh7K0osI7msBStLOHPmifxFl4rf/XAXnFx3kX8lGAu7vnqtTprMz+WZrqWSMIe91NaNUH8aeooEETPDwrdxhQiywYCffplOkRz3irD/N8q9FSrfmtKDd/h3DA4KNe8T5rn7Pb5Mx4KRJOC79bQ9jW7Twj3uvR9QfhDsG3I9/G0PB1UPC/hYgubBFfPuudufW/tYIWrGE0uMHmIimj720b1+uI7d9cyzlyztj2oVzvAhKc3fcHC7qdZZ9fvl/8CC3afxnxNTtSG9+QJ46LS93Ttzk9s3pah9CApvxtja7+N99rfxvg14VoN3FMCk79EvA4Cnzs4nB1F2AnffGhxYOyB3XG7NxW53HOsWNXzgzfTpDiJdLFmyZMmSJUuWLFmyZMmSJUuWLFmyZMmSJUt+ofwHgkuinac7gzIAAAAASUVORK5CYII=", "h-picked-for-you": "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", "h-real-quality": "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", "h-the-warmth-of-sharing": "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", "h-waiting-for-you": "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", "h-we-miss-you": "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", "h-your-fika-club": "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", "logo": "iVBORw0KGgoAAAANSUhEUgAAAsQAAADACAMAAAA0hYWOAAACQFBMVEWXMFTV2K1jGiavSWvILSrdal21VFOVFh2kSmrX2dujIiS4XolsIEuhkprKJTLmCxDr4+b49/jdjXWt2e3gn5Oeo8ThpMScOFXFJTHu3NkpERCcFRbDZpJaVE6uVoa3XYitopPayrLezbagFA2sRDKxxXzSVjbCZJF6EhuuoY7It6LYqZ66n3XBSWXMO0PQwqnHt6bOtsOXjHxmZjO/PEKqPUGAKoCxQTq/SWaSgG3HeHDAYIwAAACyICtKFS/z9tj1pcbJJDGP0+/+aTz9+fH8fZriIx5IAEiAAACuHipJJCSnFw9MCCkxADDHapVUAACwcYuxHCnLTmvZlbDv59HPVXD5xdRPFjCxGCfyl7FujaX3qLayHiqGutTsVjKyICs4GC/w18rYIRvOt9CzHiuyHiuyHir6gpxmADLa3MKyHiv7+vrLc5frSS3EZ5P5iaWqx+OzxNjvt7P2t87Vh6nuxbayICvKHRg4GxvITGmwzoCzudFkIkOXzOeyICuhFQ7SZXbqNyezAACyICpCIEGt2e6RExKyICnGS2nSy6lxKEezJRezICquGhr26umPEhKUExLRe6PSiZDlKiGulbStqMbDZpK0h6uztnXWl5PmaYW30orQp7CyISeZFBCcFA/Lw9HM6PWMNlXFS2j62uXatbFoFSqYSG91kqmTRGqzW4XYRyqgFA6yACa5eqPGS2hyCBe8R2O9Yo3VppSyR2jESWbCZZGNmLCNOS2yWYS7YYynPFm3prnxqJN3ExyQpbkUEG9UAAAAwHRSTlMb+BVj7fr0GRny71QW/58PHmP///n//01npBdekxccihhnnpD8//9RRlperf81/zMiFUcFq/8GmqgOsTUA/hL///7///7//wMC+Qf6DAX4A/8v9P/9/v8iFP///07//9AL/P//0Y9w/wX/r5r+/8//////////r/8Jz///DP+Nz/7/A24I/1AssP8q/U4K/jNu//7///+w/v//////EYyu//8ykv//K0r/MnD/sQb+cBCMqv0uUW///yqPUf/+Mv/2IHVHAAArSElEQVR42u2diV8T197/Q4ACirVXUXurtbXtvd3u+vx+z2+V0VJsFieJYQmJRJNIErg8CAQEoawPqyKbFOXSggUVt9Z9u1qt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", "r-100-g-on-us": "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", "r-200-g-on-us": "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II3GAnyWq8glLlqJTq1Z87PzX5q/pGh03OSIGrXs3O09s9ubl63KpE2dVjRsm85aep6DU8E8TPig40kENPgMZzigv90oyCUO7EerK6w6eoW5DoeqOHVSZul7M7ja6pyfrDnxudXqNfCOutLaQSYuXJFnclGcHG66XBE4pLAatToQhmx341iuuockxhmeyvTx1Zl30WiQZ3W48pRNbG3x+1kW3WV/4VYPiCwqHCxw1JYYhygUeTbkKz1sBGklmRwPGjgchAC4cDepw2aa73VoZeg4h4YYMIvPXAXWlgpQObhKcbZOhZJHjFEEGauIkzWgnpsd+wudFVr59vXiof2tNns50B9DFzo/zBjcBc0vPU3yI9nxrcABoGZedAJaCrRgTy962n+/JFoIbswkpVLQ6rDJ94xo5B4kyJJQLz10HmgaWyZ52n/HeFw1+0HpRnhobRwy5xb+S63d5unoy306g6YlEoxqKEUcornaf2vB0VWzn1TVKoqtFITC+O57cyiK7xeaG1jyOdxOL3ERaM3RTmORr/34p128tLkom6APCGdeMMdEkAibRhd9+vBH9rXfI6LIVn3r8twANTP2caOtsd4dwjO+5XvaS/edCmRpndeNpPLn5t3dBzLoDQNvIChAF9T+PzupQB/0dsliHRY+eGM33gjr5Nif63zTF9OuEaFnfdn5z3Hlx/zDz8vf7ftNKP/Q1+g3bdq0adOmTZs2bdq0adOmTZs2bdq0adML0H/DVWnURZIr2AAAAABJRU5ErkJggg==", "r-400-g-on-us": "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", "r-a-whole-kilo-on-us": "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", "r-a-whole-kilogram-on-us": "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", "r-mystery-taste": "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"}
FIKA_XM_IMGS;
	}
}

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
	return get_option( 'fika_xm_on' ) || $key( $_GET['fika_xm_preview'] ?? '' ) || $key( $_POST['fika_xm_preview'] ?? '' ) || $key( $_COOKIE['fika_xm_preview'] ?? '' );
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
/* Fika Christmas dice: the popup after an order, with the felt tray and the two 3D dice (fika-christmas-dice.js).
   Its own colours (cream paper, pine felt, cranberry, candle gold), so it looks the same with or without the rest of
   the Christmas look. */
.fkd-veil { position: fixed; inset: 0; z-index: 200000; display: flex; align-items: flex-start; justify-content: center; padding: 14px;
  background: rgba(251, 244, 232, .8); -webkit-backdrop-filter: blur(7px); backdrop-filter: blur(7px); opacity: 0; transition: opacity .3s; }
.fkd-veil.on { opacity: 1; }
.fkd-card { --fkd-s: 58px; --fkd-tilt: 42deg; position: relative; width: 100%; max-width: 440px; max-height: calc(100vh - 28px); max-height: calc(100dvh - 28px); overflow: auto;
  overscroll-behavior: contain; box-sizing: border-box; padding: 26px 24px 22px; border-radius: 28px; text-align: center; color: #3a2a1f;
  background: #fffaf3 url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160' viewBox='0 0 160 160'%3E%3Cg fill='none' stroke='%23efe1c9' stroke-width='1.2' stroke-linecap='round'%3E%3Cpath d='M30 22v16M22 30h16M24 24l12 12M36 24L24 36'/%3E%3Cpath d='M118 96v12M112 102h12M114 98l8 8M122 98l-8 8'/%3E%3C/g%3E%3C/svg%3E");
  box-shadow: 0 26px 60px rgba(58, 42, 31, .26), inset 0 0 0 1px rgba(214, 160, 62, .35); font-family: 'Outfit', 'Open Sans', Arial, sans-serif;
  transform: translateY(20px) scale(.95); transition: transform .45s cubic-bezier(.3, 1.45, .5, 1), margin-top .5s cubic-bezier(.2, .9, .3, 1); }
.fkd-veil.on .fkd-card { transform: none; }
.fkd-card:focus, .fkd-res:focus { outline: none; }
.fkd-x { position: absolute; top: 12px; right: 12px; z-index: 3; width: 40px; height: 40px; border: 0; border-radius: 50%; background: #f4e6d1; color: #1d5a42;
  font: 400 24px/1 'Outfit', Arial, sans-serif; cursor: pointer; }
.fkd-demo { display: inline-block; margin: 0 44px 8px; padding: 4px 12px; border-radius: 999px; background: #123d2c; color: #f4d892;
  font: 600 11.5px/1.3 'Outfit', Arial, sans-serif; letter-spacing: .1em; text-transform: uppercase; }
.fkd-h { margin: 2px 44px 4px; font-family: 'NF Le Petit Cochon', cursive; font-variant: small-caps; font-weight: 400; font-size: 34px; line-height: 1.05; color: #b3202c; }
.fkd-thanks { margin: 0 6px 6px; font-family: 'Fanwood Text', Georgia, serif; font-variant: small-caps; font-size: 18px; line-height: 1.4; color: #3a2a1f; }

/* the stage: a felt tray seen from above, leaning back; the dice live on it */
.fkd-stage { position: relative; height: 220px; margin: 0 -8px 6px; cursor: pointer; -webkit-tap-highlight-color: transparent; }
.fkd-done .fkd-stage { cursor: default; }
.fkd-scene { position: absolute; left: 0; right: 0; bottom: 0; height: 210px; perspective: 720px; perspective-origin: 50% -30%; }
.fkd-tray { position: absolute; left: 14px; right: 14px; bottom: 6px; height: 210px; transform-origin: 50% 100%; transform: rotateX(var(--fkd-tilt));
  transform-style: preserve-3d; }
.fkd-rim { position: absolute; inset: -15px; border-radius: 36px; transform: translateZ(-1px);
  background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='90' height='90'%3E%3Cfilter id='f'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='1.1' numOctaves='4' stitchTiles='stitch'/%3E%3CfeColorMatrix values='0 0 0 0 .5 0 0 0 0 .46 0 0 0 0 .44 0 0 0 .9 -.12'/%3E%3C/filter%3E%3Crect width='90' height='90' filter='url(%23f)'/%3E%3C/svg%3E"),
    linear-gradient(160deg, #ffffff, #f6f1ea 50%, #e4dcd1);
  box-shadow: inset 0 5px 7px rgba(255, 255, 255, .95), inset 0 -8px 12px rgba(120, 100, 90, .32), inset 0 0 0 3px rgba(255, 255, 255, .5), 0 0 3px 2px rgba(255, 255, 255, .85), 0 0 9px 3px rgba(255, 255, 255, .5), 0 26px 30px rgba(58, 20, 24, .32); }
/* the front edge: the fur turned down */
.fkd-lip { position: absolute; left: 8px; right: 8px; top: calc(100% + 14px); height: 13px; border-radius: 0 0 12px 12px; transform-origin: 50% 0; transform: rotateX(-90deg);
  background: linear-gradient(#e9e2d8, #c9beb1); }
/* Santa's suit: red velvet, with his black belt and gold buckle across the back of the table */
.fkd-felt { position: absolute; inset: 0; overflow: hidden; border-radius: 22px;
  background: radial-gradient(ellipse 85% 75% at 50% 45%, #d1303b 0%, #a3192a 56%, #6c0c18 100%);
  box-shadow: inset 0 0 0 1.5px rgba(80, 0, 12, .55), inset 0 10px 18px rgba(40, 0, 8, .5), inset 0 -4px 10px rgba(40, 0, 8, .3); }
.fkd-felt::before { content: ''; position: absolute; inset: 0; opacity: .42; mix-blend-mode: overlay;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.9' numOctaves='2' stitchTiles='stitch'/%3E%3CfeColorMatrix values='0 0 0 0 1 0 0 0 0 1 0 0 0 0 1 0 0 0 .55 0'/%3E%3C/filter%3E%3Crect width='140' height='140' filter='url(%23n)'/%3E%3C/svg%3E"); }
.fkd-belt { position: absolute; left: 0; right: 0; top: 13%; height: 20px;
  background: linear-gradient(#3a3330, #161211 45%, #0b0908 70%, #2a2422);
  box-shadow: 0 3px 5px rgba(30, 0, 6, .5), inset 0 1px 0 rgba(255, 255, 255, .12); }
.fkd-belt::before { content: ''; position: absolute; left: 0; right: 0; top: 3px; bottom: 3px; border-top: 1px dashed rgba(255, 255, 255, .18); border-bottom: 1px dashed rgba(255, 255, 255, .18); }
.fkd-belt::after { content: ''; position: absolute; left: 50%; top: -5px; width: 38px; height: 30px; margin-left: -19px; box-sizing: border-box; border-radius: 4px;
  border: 5px solid #d6a03e; border-color: #f7dc8e #b07c26 #8f6420 #e9bb55;
  box-shadow: inset 0 0 0 1px rgba(90, 60, 10, .5), 0 0 0 1px rgba(90, 60, 10, .5), 0 3px 5px rgba(20, 0, 4, .45);
  background: linear-gradient(90deg, transparent 47%, #c8963c 47%, #f0cd7c 53%, transparent 53%), linear-gradient(#1a1513, #0b0908); }
.fkd-mark { position: absolute; left: 0; right: 0; top: 50%; transform: translateY(-58%); font-family: 'NF Le Petit Cochon', cursive; font-size: 64px; line-height: 1;
  color: rgba(255, 224, 160, .16); letter-spacing: .02em; pointer-events: none; user-select: none; }
.fkd-glow { position: absolute; left: 6%; right: 6%; top: 14%; bottom: 4%; border-radius: 50%; transform: translateZ(.4px); opacity: 0; transition: opacity .6s;
  background: radial-gradient(closest-side, rgba(255, 236, 170, .75), rgba(214, 160, 62, .32) 55%, rgba(214, 160, 62, 0)); }
.fkd-glow.on { opacity: 1; animation: fkdGlow 1.8s ease-in-out .2s 2; }
@keyframes fkdGlow { 50% { opacity: .55; } }
.fkd-sh { position: absolute; left: 50%; top: 50%; width: calc(var(--fkd-s) * 1.25); height: calc(var(--fkd-s) * 1.25); margin: calc(var(--fkd-s) * -.625) 0 0 calc(var(--fkd-s) * -.625);
  border-radius: 38%; background: radial-gradient(closest-side, rgba(36, 2, 8, .7), rgba(36, 2, 8, .35) 55%, rgba(36, 2, 8, 0)); pointer-events: none; }

/* a die: six faces with sunk pips and softly rounded corners; three planes inside, in the body colour, fill the
   corners so the edges read as one rounded block. Fika colours: a pink die with blue pips, a blue die with white pips. */
.fkd-die { --h: calc(var(--fkd-s) / 2); position: absolute; left: 50%; top: 50%; width: var(--fkd-s); height: var(--fkd-s);
  margin: calc(var(--fkd-s) / -2) 0 0 calc(var(--fkd-s) / -2); transform-style: preserve-3d; will-change: transform; }
.fkd-die > b { position: absolute; inset: 0; display: grid; grid-template: repeat(3, 1fr) / repeat(3, 1fr); padding: 15%; box-sizing: border-box; overflow: hidden;
  border-radius: 13%; -webkit-backface-visibility: hidden; backface-visibility: hidden; background: var(--body);
  box-shadow: inset 0 0 0 1px var(--rim), inset 2px 2px 3px var(--lift), inset -3px -3px 6px var(--sink); }
.fkd-die > b::before { content: ''; position: absolute; inset: 0; opacity: var(--g, .12); pointer-events: none;
  background: radial-gradient(120% 90% at 26% 16%, rgba(255, 255, 255, .9), rgba(255, 255, 255, 0) 55%); }
.fkd-die > b::after { content: ''; position: absolute; inset: 0; background: var(--shade); opacity: var(--d, 0); pointer-events: none; }
.fkd-die > b > i, .fkd-die > b > u { display: block; width: 68%; height: 68%; align-self: center; justify-self: center; border-radius: 50%; }
.fkd-die > b > i { background: var(--pip); box-shadow: inset 0 calc(var(--fkd-s) * .03) calc(var(--fkd-s) * .035) var(--pit), 0 1px 0 var(--lip); }
.fkd-die > b.f1 { transform: translateZ(var(--h)); }
.fkd-die > b.f6 { transform: rotateY(180deg) translateZ(var(--h)); }
.fkd-die > b.f2 { transform: rotateY(90deg) translateZ(var(--h)); }
.fkd-die > b.f5 { transform: rotateY(-90deg) translateZ(var(--h)); }
.fkd-die > b.f3 { transform: rotateX(90deg) translateZ(var(--h)); }
.fkd-die > b.f4 { transform: rotateX(-90deg) translateZ(var(--h)); }
.fkd-die > b.f1 > i { width: 84%; height: 84%; }
.fkd-die > em { position: absolute; inset: 1%; display: block; border-radius: 8%; background: var(--core); }
.fkd-die > em:nth-of-type(2) { transform: rotateX(90deg); }
.fkd-die > em:nth-of-type(3) { transform: rotateY(90deg); }
/* Fika pink, with Fika blue pips */
.fkd-pink { --body: linear-gradient(145deg, #ffd6e6 0%, #f8b3cf 55%, #ee98bc 100%); --core: #f2a3c4; --rim: rgba(255, 255, 255, .55);
  --lift: rgba(255, 255, 255, .55); --sink: rgba(150, 40, 90, .22); --shade: #3a0d24;
  --pip: radial-gradient(circle at 50% 62%, #1d63c9 0%, #004aad 55%, #00307a 100%); --pit: rgba(0, 18, 60, .65); --lip: rgba(255, 255, 255, .7); }
/* Fika blue, with white pips */
.fkd-blue { --body: linear-gradient(145deg, #2a73d6 0%, #0b52b6 55%, #003e94 100%); --core: #0a4ba8; --rim: rgba(160, 200, 255, .35);
  --lift: rgba(170, 205, 255, .4); --sink: rgba(0, 12, 45, .35); --shade: #00081f;
  --pip: radial-gradient(circle at 50% 62%, #ffffff 0%, #f4f1ec 60%, #d9d4cc 100%); --pit: rgba(0, 20, 70, .7); --lip: rgba(140, 185, 255, .45); }
.fkd-fade .fkd-die, .fkd-fade .fkd-sh { animation: fkdFade .26s ease-out; }
/* the WebGL dice (fika-christmas-dice.js): a canvas over the tray; the CSS dice keep moving underneath, unseen */
.fkd-cv { position: absolute; left: 0; z-index: 1; display: block; pointer-events: none; }
.fkd-gl .fkd-die { visibility: hidden; }
.fkd-gl .fkd-sh { opacity: .45 !important; }
@keyframes fkdFade { from { opacity: 0; } }

/* the total, over the tray */
.fkd-chip { position: absolute; left: 50%; top: 0; z-index: 2; padding: 7px 18px 4px; border-radius: 999px; white-space: nowrap; pointer-events: none;
  font: 400 32px/1 'Bebas Neue', 'Outfit', Arial, sans-serif; letter-spacing: .05em; color: #fbf4e8; background: #1d5a42;
  box-shadow: 0 8px 18px rgba(18, 61, 44, .3), inset 0 0 0 1.5px rgba(244, 216, 146, .5);
  opacity: 0; transform: translate(-50%, 10px) scale(.6); transition: opacity .25s, transform .45s cubic-bezier(.3, 1.7, .5, 1); }
.fkd-chip.on { opacity: 1; transform: translate(-50%, 0) scale(1); }
.fkd-chip.win { color: #7d1220; background: linear-gradient(160deg, #fbe7a6, #e9bb55 55%, #d6a03e); box-shadow: 0 10px 24px rgba(214, 160, 62, .5), inset 0 0 0 1.5px rgba(255, 255, 255, .6); }

/* before the throw */
.fkd-play { padding: 6px 4px 2px; }
.fkd-label { display: inline-flex; align-items: center; gap: 8px; color: #1d5a42; font: 600 12.5px/1.2 'Outfit', Arial, sans-serif; letter-spacing: .14em; text-transform: uppercase; }
.fkd-label::before, .fkd-label::after { content: ''; width: 18px; height: 1.5px; background: #d6a03e; }
.fkd-lead { margin: 6px 4px 4px; font-size: 16px; line-height: 1.45; color: #3a2a1f; }
.fkd-fine { margin: 0 4px 14px; font-size: 12.5px; line-height: 1.4; color: #7a6656; }
.fkd-roll { position: relative; display: inline-flex; align-items: center; justify-content: center; gap: 10px; width: 100%; max-width: 320px; padding: 15px 22px;
  border: 0; border-radius: 999px; background: linear-gradient(180deg, #c52a38, #a3192a); color: #fffaf3; cursor: pointer;
  font: 700 15.5px/1.2 'Outfit', 'Open Sans', Arial, sans-serif; letter-spacing: .07em; text-transform: uppercase;
  box-shadow: 0 10px 22px rgba(140, 22, 32, .32), inset 0 1px 0 rgba(255, 255, 255, .25); transition: transform .15s, box-shadow .2s, opacity .2s; }
.fkd-roll::after { content: ''; position: absolute; inset: -5px; border-radius: inherit; border: 2px solid rgba(197, 42, 56, .45); animation: fkdRing 1.8s ease-out infinite; pointer-events: none; }
@keyframes fkdRing { from { transform: scale(.96); opacity: 1; } to { transform: scale(1.08); opacity: 0; } }
.fkd-roll:disabled { opacity: .75; cursor: default; }
.fkd-roll:disabled::after { display: none; }
.fkd-roll:active:not(:disabled) { transform: scale(.98); }
.fkd-roll-ic { display: inline-flex; width: 22px; height: 22px; }
.fkd-roll-ic svg { width: 100%; height: 100%; fill: #fffaf3; }
.fkd-roll.fkd-nudge { animation: fkdNudge .5s ease-in-out; }
@keyframes fkdNudge { 20% { transform: translateX(-6px); } 40% { transform: translateX(6px); } 60% { transform: translateX(-4px); } 80% { transform: translateX(3px); } }
.fkd-hint { margin: 10px 0 0; font-size: 14px; color: #7a6656; }
.fkd-roll:focus-visible, .fkd-go:focus-visible, .fkd-x:focus-visible, .fkd-again:focus-visible { outline: 3px solid #d6a03e; outline-offset: 3px; }

/* after the throw */
.fkd-res { padding: 12px 4px 0; animation: fkdUp .45s cubic-bezier(.2, .9, .3, 1) both; }
.fkd-rh { margin: 0 0 4px; font-family: 'NF Le Petit Cochon', cursive; font-variant: small-caps; font-weight: 400; font-size: 30px; line-height: 1.08; color: #1d5a42; }
.fkd-won .fkd-rh { color: #b3202c; font-size: 32px; }
.fkd-rp { margin: 0 0 14px; font-size: 16px; line-height: 1.45; }
.fkd-after { animation: fkdUp .5s cubic-bezier(.2, .9, .3, 1) .08s both; }
@keyframes fkdUp { from { opacity: 0; transform: translateY(12px); } }
.fkd-sum { margin: 0 0 12px; padding: 10px 16px; border-radius: 18px; background: #f4e6d1; text-align: left; font-size: 15px; }
.fkd-sum div { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; padding: 2px 0; line-height: 1.35; }
.fkd-sum b { color: #1d5a42; font-weight: 600; text-align: right; }
.fkd-sum .is-dice b { color: #b3202c; }
.fkd-sum .is-total { margin-top: 4px; padding-top: 7px; border-top: 1px dashed rgba(122, 102, 86, .35); }
.fkd-sum .is-total b { font-size: 16.5px; }
.fkd-sum s { color: #a8927c; font-weight: 400; margin-right: 4px; }
.fkd-conf { margin: 2px 0 8px; }
.fkd-done .fkd-h { font-size: 30px; }
.fkd-note { margin: 0 0 14px; font-size: 13.5px; color: #7a6656; overflow-wrap: anywhere; }
.fkd-go { display: block; width: 100%; padding: 15px 18px; border: 0; border-radius: 999px; background: #1d5a42; color: #fffaf3; cursor: pointer; box-sizing: border-box;
  font: 700 15px/1.2 'Outfit', 'Open Sans', Arial, sans-serif; letter-spacing: .05em; text-transform: uppercase; }
.fkd-link { display: inline-block; margin-top: 12px; color: #1d5a42; font-size: 14.5px; font-weight: 500; }
.fkd-again { display: block; margin: 12px auto 0; padding: 6px 10px; border: 0; background: none; color: #b3202c; font: 600 14px/1.3 'Outfit', Arial, sans-serif;
  text-decoration: underline; text-underline-offset: 3px; cursor: pointer; }
.fkd-sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); clip-path: inset(50%); white-space: nowrap; }
@media (hover: hover) {
  .fkd-roll:hover:not(:disabled) { box-shadow: 0 12px 26px rgba(140, 22, 32, .4), inset 0 1px 0 rgba(255, 255, 255, .25); background: linear-gradient(180deg, #b52432, #8c1620); }
  .fkd-go:hover { background: #123d2c; }
  .fkd-x:hover { background: #ecdcc4; }
}

/* a win: confetti and candy over the whole screen */
.fkd-burst { position: fixed; z-index: 200001; width: 0; height: 0; pointer-events: none; }
.fkd-bit { position: absolute; left: -7px; top: -5px; width: 14px; height: 9px; border-radius: 2px; opacity: 0;
  animation: fkdBit 1.6s cubic-bezier(.15, .75, .35, 1) forwards; }
.fkd-bit.red { background: #c52a38; }
.fkd-bit.gold { background: #e3b24f; }
.fkd-bit.pine { background: #2b7456; }
.fkd-bit.cream { background: #fffaf3; box-shadow: 0 0 0 1px rgba(214, 160, 62, .5); }
.fkd-bit.star { width: 16px; height: 16px; border-radius: 0; background: #e3b24f;
  -webkit-mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath d='M12 1.8l2.9 6.6 7.2.7-5.4 4.8 1.6 7.1L12 17.3 5.7 21l1.6-7.1L1.9 9.1l7.2-.7z'/%3E%3C/svg%3E") center / contain no-repeat;
  mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath d='M12 1.8l2.9 6.6 7.2.7-5.4 4.8 1.6 7.1L12 17.3 5.7 21l1.6-7.1L1.9 9.1l7.2-.7z'/%3E%3C/svg%3E") center / contain no-repeat; }
.fkd-bit.toon { left: -18px; top: -18px; width: 36px; height: 36px; border-radius: 0; background: none; }
.fkd-bit.toon svg { display: block; width: 100%; height: 100%; overflow: visible; }
@keyframes fkdBit { 0% { opacity: 0; transform: translate(0, 0) scale(.3) rotate(0); } 12% { opacity: 1; }
  70% { opacity: 1; } 100% { opacity: 0; transform: translate(var(--dx), calc(var(--dy) + 90px)) scale(1) rotate(var(--r)); } }

@media (max-width: 480px) {
  .fkd-card { padding: 22px 16px 18px; border-radius: 24px; }
  .fkd-h { font-size: 30px; margin-top: 4px; }
  .fkd-thanks { font-size: 17px; }
  .fkd-stage { height: 204px; margin: 0 -4px 4px; }
  .fkd-scene { height: 196px; }
  .fkd-tray { left: 10px; right: 10px; height: 196px; }
  .fkd-mark { font-size: 54px; }
}
@media (max-width: 380px) {
  .fkd-demo span { display: none; }
}
@media (max-height: 640px) {
  .fkd-stage { height: 188px; }
  .fkd-scene, .fkd-tray { height: 178px; }
}
/* the preview link's own label (bottom of the page) steps aside while the dice are open */
body:has(.fkd-veil.on) #xmPvNote { display: none; }
@media (prefers-reduced-motion: reduce) {
  .fkd-card, .fkd-veil { transition: none; }
  .fkd-roll::after, .fkd-glow.on, .fkd-res, .fkd-after, .fkd-roll.fkd-nudge { animation: none; }
}
FIKA_DICE_CSS
	. "\n</style>\n<script id=\"fika-dice-js\">\nwindow.FIKA_DICE_ROLL = " . wp_json_encode( $r, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ";\n" . <<<'FIKA_DICE_JS'
/* Fika Christmas dice: the throw after an order (home page, right after "Place order").
   The data (window.FIKA_DICE_ROLL) is printed by fika-christmas-dice.php: the order's details and the throw the server
   made when the order was placed (a + b). These dice only show that throw: nothing on this page can change it.
   Two 3D dice thrown onto a felt tray: they tumble, bounce, tip over an edge and settle on the server's numbers.
   The throw is worked out here; the dice are drawn by three.js (WebGL, loaded when the popup opens) as glossy resin
   dice, and by CSS 3D (each face shaded from its angle to the lamp) until then, or if WebGL is not there.
   With "reduce motion" the dice simply appear on their numbers. Preview (?fika_dice_demo=1|win|lose with the
   Christmas preview link): a made-up order, any number of throws, nothing saved. */
(function () {
	'use strict';
	var D = window.FIKA_DICE_ROLL;
	if (!D || !window.requestAnimationFrame || !document.body) { return; }
	var demo = D.demo || '';
	var reduce = false;
	try { reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches; } catch (e) {}

	// this popup replaces the usual "Order confirmed" one (fika-order-confirmed.php) for this order: its own "shown"
	// mark stops it, and the browser's Purchase event goes from here (same event ID as the server's, so Meta counts once)
	if (!demo) {
		var seen = false;
		try { seen = !!sessionStorage.getItem('fika_oc_' + D.id); sessionStorage.setItem('fika_oc_' + D.id, '1'); } catch (e) {}
		try { history.replaceState(null, '', location.pathname + location.hash); } catch (e) {}
		if (seen) { return; }
		try {
			if (typeof window.fikaTrack === 'function') { window.fikaTrack('Purchase', { value: D.value, currency: D.cur }, 'purchase.' + D.id); }
			else if (typeof window.fbq === 'function') { window.fbq('track', 'Purchase', { value: D.value, currency: D.cur }); }
		} catch (e) {}
	}

	/* ---------- little helpers ---------- */
	function el(tag, cls, text) { var n = document.createElement(tag); if (cls) { n.className = cls; } if (text != null) { n.textContent = text; } return n; }
	function money(n) { return '$' + (Math.round(n * 100) / 100).toFixed(2); }
	function rnd(a, b) { return a + Math.random() * (b - a); }
	function pick(list) { return list[Math.floor(Math.random() * list.length)]; }
	var PIPS = { 1: [4], 2: [0, 8], 3: [0, 4, 8], 4: [0, 2, 6, 8], 5: [0, 2, 4, 6, 8], 6: [0, 2, 3, 5, 6, 8] };

	/* ---------- 3D maths: vectors, quaternions [w, x, y, z], rotation matrices (rows) ---------- */
	function dot(a, b) { return a[0] * b[0] + a[1] * b[1] + a[2] * b[2]; }
	function cross(a, b) { return [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]]; }
	function unit(a) { var l = Math.sqrt(dot(a, a)) || 1; return [a[0] / l, a[1] / l, a[2] / l]; }
	function qAx(ax, ang) { var s = Math.sin(ang / 2); return [Math.cos(ang / 2), ax[0] * s, ax[1] * s, ax[2] * s]; }
	function qMul(a, b) {
		return [a[0] * b[0] - a[1] * b[1] - a[2] * b[2] - a[3] * b[3],
			a[0] * b[1] + a[1] * b[0] + a[2] * b[3] - a[3] * b[2],
			a[0] * b[2] - a[1] * b[3] + a[2] * b[0] + a[3] * b[1],
			a[0] * b[3] + a[1] * b[2] - a[2] * b[1] + a[3] * b[0]];
	}
	function qInv(q) { return [q[0], -q[1], -q[2], -q[3]]; }
	function qMat(q) {
		var w = q[0], x = q[1], y = q[2], z = q[3];
		return [[1 - 2 * (y * y + z * z), 2 * (x * y - w * z), 2 * (x * z + w * y)],
			[2 * (x * y + w * z), 1 - 2 * (x * x + z * z), 2 * (y * z - w * x)],
			[2 * (x * z - w * y), 2 * (y * z + w * x), 1 - 2 * (x * x + y * y)]];
	}
	function mv(m, v) { return [dot(m[0], v), dot(m[1], v), dot(m[2], v)]; }
	// the rotation from a to b, as an axis and an angle in [0, pi]
	function between(a, b) {
		var d = qMul(b, qInv(a));
		if (d[0] < 0) { d = [-d[0], -d[1], -d[2], -d[3]]; }
		var s = Math.sqrt(Math.max(0, 1 - d[0] * d[0]));
		return s < 1e-6 ? { ax: [1, 0, 0], ang: 0 } : { ax: [d[1] / s, d[2] / s, d[3] / s], ang: 2 * Math.acos(Math.min(1, d[0])) };
	}
	// on the tray: x to the right, y towards the customer, z up from the felt. A face's outward direction on the die:
	var NORMAL = { 1: [0, 0, 1], 6: [0, 0, -1], 2: [1, 0, 0], 5: [-1, 0, 0], 3: [0, -1, 0], 4: [0, 1, 0] };
	// the turn that puts each number on top (same turns as the faces in the CSS)
	var UP = {
		1: [1, 0, 0, 0], 6: qAx([1, 0, 0], Math.PI), 2: qAx([0, 1, 0], -Math.PI / 2), 5: qAx([0, 1, 0], Math.PI / 2),
		3: qAx([1, 0, 0], -Math.PI / 2), 4: qAx([1, 0, 0], Math.PI / 2)
	};
	var LIGHT = unit([-0.35, 0.45, 0.82]);                 // a lamp above, a little to the left and in front
	var TILT = 42;                                         // the tray leans back this many degrees (CSS --fkd-tilt)
	var VIEW = unit([0, Math.sin(TILT * Math.PI / 180), Math.cos(TILT * Math.PI / 180)]);
	var HALF = unit([LIGHT[0] + VIEW[0], LIGHT[1] + VIEW[1], LIGHT[2] + VIEW[2]]);

	var G = { on: false };                                 // the WebGL dice, once three.js has loaded (below)

	/* ---------- a die: six faces with pips, and three inner planes that fill the rounded edges ---------- */
	function makeDie(kind) {
		var d = el('div', 'fkd-die fkd-' + kind), faces = {};
		for (var v = 1; v <= 6; v++) {
			var f = el('b', 'f' + v);
			for (var i = 0; i < 9; i++) { f.appendChild(el(PIPS[v].indexOf(i) > -1 ? 'i' : 'u')); }
			faces[v] = f; d.appendChild(f);
		}
		for (var k = 0; k < 3; k++) { d.appendChild(el('em')); }
		return { el: d, kind: kind, faces: faces, q: [1, 0, 0, 0], c: [0, 0, 0], sh: el('div', 'fkd-sh') };
	}
	// how high the die's centre sits when its lowest corner or edge touches the felt
	function rest(m, h) { return h * (Math.abs(m[2][0]) + Math.abs(m[2][1]) + Math.abs(m[2][2])); }
	function draw(die, h) {
		var m = qMat(die.q), c = die.c;
		die.el.style.transform = 'matrix3d(' + [m[0][0], m[1][0], m[2][0], 0, m[0][1], m[1][1], m[2][1], 0, m[0][2], m[1][2], m[2][2], 0,
			c[0].toFixed(2), c[1].toFixed(2), c[2].toFixed(2), 1].map(function (x) { return typeof x === 'number' ? +x.toFixed(5) : x; }).join(',') + ')';
		for (var v = 1; v <= 6; v++) {
			var n = mv(m, NORMAL[v]), lit = Math.max(0, dot(n, LIGHT)), gl = Math.pow(Math.max(0, dot(n, HALF)), 18);
			var st = die.faces[v].style;
			st.setProperty('--d', (0.42 * (1 - lit)).toFixed(3));
			st.setProperty('--g', (0.12 + 0.55 * gl).toFixed(3));
		}
		// its shadow on the felt: under the die, pushed away from the lamp, softer and paler as it rises
		var air = Math.max(0, c[2] - h), k = 1 + air / (h * 5), o = 0.62 * Math.max(0, 1 - air / (h * 7));
		die.sh.style.transform = 'translate3d(' + (c[0] - LIGHT[0] / LIGHT[2] * air * 0.6).toFixed(1) + 'px,' + (c[1] - LIGHT[1] / LIGHT[2] * air * 0.6).toFixed(1) + 'px,0.5px) scale(' + k.toFixed(3) + ')';
		die.sh.style.opacity = o.toFixed(3);
		if (G.on) { glPut(die); }
	}

	/* ---------- the popup ---------- */
	var won = false, rolled = false, busy = false, hinted = false;
	var veil = el('div', 'fkd-veil');
	veil.setAttribute('role', 'dialog'); veil.setAttribute('aria-modal', 'true'); veil.setAttribute('aria-labelledby', 'fkdTitle');
	var card = el('div', 'fkd-card'); card.tabIndex = -1; veil.appendChild(card);
	var x = el('button', 'fkd-x', '×'); x.type = 'button'; x.setAttribute('aria-label', 'Close'); card.appendChild(x);
	if (demo) { var tag = el('div', 'fkd-demo', 'Preview'); tag.appendChild(el('span', null, ' · no order placed')); card.appendChild(tag); }
	var title = el('h2', 'fkd-h', 'Order confirmed'); title.id = 'fkdTitle'; card.appendChild(title);
	var thanks = el('p', 'fkd-thanks', 'Thank you' + (D.first ? ', ' + D.first : '') + '. We are packing your sweets with care.'); card.appendChild(thanks);

	var stage = el('div', 'fkd-stage'); stage.setAttribute('aria-hidden', 'true');
	var scene = el('div', 'fkd-scene'), tray = el('div', 'fkd-tray');
	tray.appendChild(el('div', 'fkd-rim')); tray.appendChild(el('div', 'fkd-lip'));
	var felt = el('div', 'fkd-felt'); felt.appendChild(el('span', 'fkd-belt')); felt.appendChild(el('span', 'fkd-mark', 'Fika')); tray.appendChild(felt);
	var glow = el('div', 'fkd-glow'); tray.appendChild(glow);
	var dice = [makeDie('pink'), makeDie('blue')];
	dice.forEach(function (d) { tray.appendChild(d.sh); });
	dice.forEach(function (d) { tray.appendChild(d.el); });
	scene.appendChild(tray); stage.appendChild(scene);
	var chip = el('div', 'fkd-chip'); stage.appendChild(chip);
	card.appendChild(stage);

	var play = el('div', 'fkd-play');
	play.appendChild(el('div', 'fkd-label', 'Your Christmas roll'));
	// the owner's words; the small line under them keeps the promise exact (candy up to the cap, delivery paid)
	play.appendChild(el('p', 'fkd-lead', 'It is time to test your Christmas luck. Get a ' + D.sum + ' and get your order for free.'));
	play.appendChild(el('p', 'fkd-fine', 'Two dice, added together. Free candy up to ' + D.cap + '; delivery is paid as usual.'));
	var roll = el('button', 'fkd-roll'); roll.type = 'button';
	roll.innerHTML = '<span class="fkd-roll-ic" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="2.5" y="6.5" width="11" height="11" rx="2.6" transform="rotate(-12 8 12)"/><rect x="10.5" y="4.5" width="11" height="11" rx="2.6" transform="rotate(14 16 10)"/></svg></span><span class="fkd-roll-t">Roll the dice</span>';
	play.appendChild(roll);
	var hint = el('p', 'fkd-hint', 'Your roll is waiting: it takes two seconds.'); hint.hidden = true; play.appendChild(hint);
	card.appendChild(play);

	var res = el('div', 'fkd-res'); res.hidden = true; res.tabIndex = -1;
	var rh = el('h3', 'fkd-rh'), rp = el('p', 'fkd-rp');
	res.appendChild(rh); res.appendChild(rp); card.appendChild(res);

	var after = el('div', 'fkd-after'); after.hidden = true;
	after.appendChild(el('div', 'fkd-label fkd-conf', 'Your order confirmation'));
	var box = el('div', 'fkd-sum'); after.appendChild(box);
	if (D.email) { after.appendChild(el('p', 'fkd-note', 'Your receipt is on its way to ' + D.email + '.')); }
	// the owner: after the roll, thank them and show the confirmation; nothing sends them off to shop.
	// The button only closes the popup and brings the order page underneath back to its top.
	var go = el('button', 'fkd-go', 'See my order details'); go.type = 'button'; after.appendChild(go);
	var again = null;
	if (demo) { again = el('button', 'fkd-again', 'Roll again (preview)'); again.type = 'button'; after.appendChild(again); }
	card.appendChild(after);
	var live = el('div', 'fkd-sr'); live.setAttribute('aria-live', 'polite'); card.appendChild(live);

	/* ---------- the dice drawn for real: three.js (WebGL), loaded only when this popup opens ----------
	   The same throw as above; only the drawing changes. A canvas lies over the tray and draws the two dice as solid
	   resin dice: rounded edges and corners, drilled and painted pips, a glossy clear coat, a studio light and its
	   reflections, and a real shadow on the felt. Its camera matches the CSS perspective of the tray exactly, so the
	   dice sit where the CSS dice would. If three.js does not load, or the phone has no WebGL, the CSS dice stay. */
	var THREE_URL = 'https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.min.js';
	var GL_TOP = 50;                                       // the canvas reaches this far above the tray's box (dice in the air)
	function glLoad() {
		if (G.on || G.loading) { return; }
		try { if (!('noModule' in document.createElement('script'))) { return; } } catch (e) { return; }
		G.loading = true;
		function ready() {
			window.removeEventListener('fkd-three', ready);
			var T = window.__fkdThree;
			(function start() {
				if (!T || !veil.parentNode) { return; }
				if (busy) { setTimeout(start, 250); return; }    // never swap the dice in the middle of a throw
				try { glStart(T); } catch (e) { glStop(); }
			})();
		}
		if (window.__fkdThree) { ready(); return; }
		window.addEventListener('fkd-three', ready);
		var s = document.createElement('script'); s.type = 'module';
		s.textContent = 'import * as T from "' + THREE_URL + '";window.__fkdThree=T;window.dispatchEvent(new Event("fkd-three"));';
		document.head.appendChild(s);
	}
	// a studio around the dice, as light: a large soft lamp where LIGHT points, a weaker one opposite, a warm room
	function glEnv(T) {
		var w = 256, h = 128, data = new Float32Array(w * h * 4);
		function world(v) {                                // tray direction -> three.js world direction
			var a = TILT * Math.PI / 180, y = Math.cos(a) * v[1] - Math.sin(a) * v[2], z = Math.sin(a) * v[1] + Math.cos(a) * v[2];
			return unit([v[0], -y, z]);
		}
		var lamps = [
			{ d: world(LIGHT), size: 0.32, rgb: [9, 8.6, 8] },
			{ d: unit([-0.32, 0.92, 0.2]), size: 0.13, rgb: [3.2, 3.1, 3] },   // a lamp overhead: the glint on the top faces
			{ d: world(unit([0.75, -0.2, 0.62])), size: 0.42, rgb: [1.6, 1.7, 1.9] },
			{ d: world(unit([0.1, -0.9, 0.45])), size: 0.5, rgb: [1.1, 1.0, 0.9] }
		];
		for (var j = 0; j < h; j++) {
			var e = ((j + 0.5) / h - 0.5) * Math.PI;
			for (var i = 0; i < w; i++) {
				var th = ((i + 0.5) / w - 0.5) * Math.PI * 2, dir = [Math.cos(th) * Math.cos(e), Math.sin(e), Math.sin(th) * Math.cos(e)];
				var up = dir[1], k = (j * w + i) * 4;
				// the room: light from above, warm walls, dark below
				var r = 0.32 + 0.22 * Math.max(0, up), g = 0.28 + 0.2 * Math.max(0, up), b = 0.24 + 0.2 * Math.max(0, up);
				if (up < 0) { r *= 1 + up * 0.7; g *= 1 + up * 0.6; b *= 1 + up * 0.7; }
				lamps.forEach(function (L) {
					var c = Math.acos(Math.max(-1, Math.min(1, dot(dir, L.d)))), f = Math.exp(-Math.pow(c / L.size, 4));
					r += L.rgb[0] * f; g += L.rgb[1] * f; b += L.rgb[2] * f;
				});
				data[k] = r; data[k + 1] = g; data[k + 2] = b; data[k + 3] = 1;
			}
		}
		var t = new T.DataTexture(data, w, h, T.RGBAFormat, T.FloatType);
		t.mapping = T.EquirectangularReflectionMapping; t.magFilter = T.LinearFilter; t.minFilter = T.LinearFilter; t.needsUpdate = true;
		return t;
	}
	// one face picture per number, in a 3 x 2 sheet: the colour (body and painted pips) and the depth of the drilled pips
	function glFaces(T, kind, aniso) {
		var C = 512, pink = kind === 'pink';
		var body = pink ? '#f084b4' : '#0b4cb0', paint = pink ? ['#1c5fc4', '#0a4aa8', '#052f73'] : ['#ffffff', '#f6f1ea', '#c9c3bc'];
		var col = document.createElement('canvas'), dep = document.createElement('canvas');
		col.width = dep.width = C * 3; col.height = dep.height = C * 2;
		var a = col.getContext('2d'), b = dep.getContext('2d');
		a.fillStyle = body; a.fillRect(0, 0, C * 3, C * 2);
		// a faint mottle in the resin, so the faces are not flat colour
		for (var n = 0; n < (pink ? 900 : 300); n++) {
			a.fillStyle = pink ? 'rgba(255,255,255,' + (Math.random() * 0.035).toFixed(3) + ')' : 'rgba(120,170,255,' + (Math.random() * 0.018).toFixed(3) + ')';
			a.beginPath(); a.arc(Math.random() * C * 3, Math.random() * C * 2, 10 + Math.random() * 40, 0, Math.PI * 2); a.fill();
		}
		b.fillStyle = '#fff'; b.fillRect(0, 0, C * 3, C * 2);
		for (var v = 1; v <= 6; v++) {
			var x0 = ((v - 1) % 3) * C, y0 = Math.floor((v - 1) / 3) * C;
			PIPS[v].forEach(function (p) {
				var x = x0 + C / 2 + ((p % 3) - 1) * C * 0.265, y = y0 + C / 2 + (Math.floor(p / 3) - 1) * C * 0.265, R = C * (v === 1 ? 0.112 : 0.088);
				var gc = a.createRadialGradient(x - R * 0.2, y - R * 0.25, 0, x, y, R);
				gc.addColorStop(0, paint[0]); gc.addColorStop(0.7, paint[1]); gc.addColorStop(1, paint[2]);
				a.fillStyle = gc; a.beginPath(); a.arc(x, y, R, 0, Math.PI * 2); a.fill();
				var gd = b.createRadialGradient(x, y, 0, x, y, R * 1.04);
				gd.addColorStop(0, '#3a3a3a'); gd.addColorStop(0.55, '#5c5c5c'); gd.addColorStop(0.82, '#9a9a9a'); gd.addColorStop(0.96, '#f2f2f2'); gd.addColorStop(1, '#fff');
				b.fillStyle = gd; b.beginPath(); b.arc(x, y, R * 1.04, 0, Math.PI * 2); b.fill();
			});
		}
		var map = new T.CanvasTexture(col), bump = new T.CanvasTexture(dep);
		map.colorSpace = T.SRGBColorSpace;
		[map, bump].forEach(function (t) { t.flipY = false; t.anisotropy = aniso; });
		return { map: map, bump: bump };
	}
	// a die of size 1: a cube with rounded edges and corners (every face a fine grid, bent round near its edges)
	function glShape(T) {
		var h = 0.5, rr = 0.09, ts = [], i, j;
		for (i = 0; i <= 8; i++) { ts.push(-h + rr * i / 8); }
		for (i = 1; i < 6; i++) { ts.push(-(h - rr) + 2 * (h - rr) * i / 6); }
		for (i = 8; i >= 0; i--) { ts.push(h - rr * i / 8); }
		var axes = { 1: [[0, 0, 1], [1, 0, 0]], 6: [[0, 0, -1], [1, 0, 0]], 2: [[1, 0, 0], [0, 1, 0]], 5: [[-1, 0, 0], [0, 1, 0]],
			3: [[0, -1, 0], [1, 0, 0]], 4: [[0, 1, 0], [1, 0, 0]] };
		var pos = [], nor = [], uv = [], idx = [], N = ts.length;
		for (var v = 1; v <= 6; v++) {
			var nn = axes[v][0], uu = axes[v][1], vv = cross(nn, uu), base = pos.length / 3;
			var u0 = ((v - 1) % 3) / 3, v0 = Math.floor((v - 1) / 3) / 2;
			for (j = 0; j < N; j++) {
				for (i = 0; i < N; i++) {
					var a = ts[i], b = ts[j], p = [nn[0] * h + uu[0] * a + vv[0] * b, nn[1] * h + uu[1] * a + vv[1] * b, nn[2] * h + uu[2] * a + vv[2] * b];
					var c = p.map(function (q) { return Math.max(-(h - rr), Math.min(h - rr, q)); });
					var d = unit([p[0] - c[0], p[1] - c[1], p[2] - c[2]]);
					pos.push(c[0] + d[0] * rr, c[1] + d[1] * rr, c[2] + d[2] * rr);
					nor.push(d[0], d[1], d[2]);
					uv.push(u0 + (a + h) / (2 * h) / 3, v0 + (b + h) / (2 * h) / 2);
				}
			}
			for (j = 0; j < N - 1; j++) {
				for (i = 0; i < N - 1; i++) {
					var q0 = base + j * N + i;
					idx.push(q0, q0 + 1, q0 + N + 1, q0, q0 + N + 1, q0 + N);
				}
			}
		}
		var g = new T.BufferGeometry();
		g.setIndex(idx);
		g.setAttribute('position', new T.Float32BufferAttribute(pos, 3));
		g.setAttribute('normal', new T.Float32BufferAttribute(nor, 3));
		g.setAttribute('uv', new T.Float32BufferAttribute(uv, 2));
		return g;
	}
	function glStart(T) {
		var cv = document.createElement('canvas'); cv.className = 'fkd-cv';
		var r = new T.WebGLRenderer({ canvas: cv, antialias: true, alpha: true, powerPreference: 'low-power' });
		r.setClearColor(0x000000, 0);
		r.toneMapping = T.ACESFilmicToneMapping; r.toneMappingExposure = 1.05;
		r.shadowMap.enabled = true; r.shadowMap.type = T.VSMShadowMap;
		var sc = new T.Scene();
		// everything below is in the page's own pixels (x right, y down, z towards the eye): the root turns y up
		var root = new T.Group(); root.matrixAutoUpdate = false; root.matrix.makeScale(1, -1, 1); sc.add(root);
		var trayN = new T.Group(); trayN.matrixAutoUpdate = false; root.add(trayN);
		var pm = new T.PMREMGenerator(r), env = glEnv(T);
		sc.environment = pm.fromEquirectangular(env).texture; env.dispose(); pm.dispose();
		var key = new T.DirectionalLight(0xfff3e6, 1.6); key.castShadow = true;
		key.shadow.mapSize.set(512, 512); key.shadow.bias = -0.0005; key.shadow.radius = 9; key.shadow.blurSamples = 16;
		trayN.add(key); trayN.add(key.target);
		var catcher = new T.Mesh(new T.PlaneGeometry(1, 1), new T.ShadowMaterial({ color: 0x24020a, opacity: 0.6 }));
		catcher.receiveShadow = true; catcher.matrixAutoUpdate = false; trayN.add(catcher);
		var shape = glShape(T), aniso = r.capabilities.getMaxAnisotropy();
		dice.forEach(function (d) {
			var f = glFaces(T, d.kind, aniso);
			var mat = new T.MeshPhysicalMaterial({ map: f.map, bumpMap: f.bump, bumpScale: 3, roughness: 0.3, metalness: 0,
				clearcoat: 1, clearcoatRoughness: 0.05, envMapIntensity: 1 });
			var m = new T.Mesh(shape, mat); m.matrixAutoUpdate = false; m.castShadow = true; trayN.add(m);
			d.mesh = m; d.glKey = '';
		});
		cv.addEventListener('webglcontextlost', function (e) { e.preventDefault(); glStop(); });
		G = { on: true, T: T, r: r, sc: sc, cam: new T.PerspectiveCamera(), trayN: trayN, key: key, catcher: catcher, cv: cv, raf: 0 };
		scene.appendChild(cv);
		glSize();
		G.r.render(G.sc, G.cam);
		stage.classList.add('fkd-gl');
	}
	// sizes and the camera, from the page: the eye of the CSS perspective (720px, at 50% / -30% of the scene)
	function glSize() {
		var T = G.T, sw = scene.clientWidth, sh = scene.clientHeight, P = 720, top = GL_TOP;
		var ex = sw * 0.5, ey = sh * 0.3, near = 20, far = 4000;
		G.cv.style.cssText = 'top:' + (-top) + 'px;width:' + sw + 'px;height:' + (sh + top) + 'px';
		G.r.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
		G.r.setSize(sw, sh + top, false);
		G.cam.position.set(ex, ey, P); G.cam.updateMatrixWorld();
		G.cam.projectionMatrix.makePerspective(-ex * near / P, (sw - ex) * near / P, (top - ey) * near / P, (-sh - ey) * near / P, near, far);
		G.cam.projectionMatrixInverse.copy(G.cam.projectionMatrix).invert();
		// the tray: its box in the scene, leaning back about its bottom edge
		var tw = tray.offsetWidth, th = tray.offsetHeight, ox = tray.offsetLeft + tw / 2, oy = tray.offsetTop + th;
		var a = TILT * Math.PI / 180, R = new T.Matrix4().makeRotationX(a);
		G.trayN.matrix.makeTranslation(ox, oy, 0).multiply(R).multiply(new T.Matrix4().makeTranslation(-tw / 2, -th, 0));
		G.trayN.matrixWorldNeedsUpdate = true;
		G.tw = tw; G.th = th;
		G.catcher.matrix.makeTranslation(tw / 2, th / 2, 0.3).multiply(new T.Matrix4().makeScale(tw, th, 1));
		G.catcher.matrixWorldNeedsUpdate = true;
		var K = unit([-0.3, 0.22, 0.93]);                  // the shadow lamp: more overhead than LIGHT, for short shadows
		G.key.position.set(tw / 2 + K[0] * 900, th / 2 + K[1] * 900, K[2] * 900);
		G.key.target.position.set(tw / 2, th / 2, 0);
		var c = G.key.shadow.camera, ext = Math.max(tw, th) * 0.75;
		c.left = -ext; c.right = ext; c.top = ext; c.bottom = -ext; c.near = 300; c.far = 1600; c.updateProjectionMatrix();
		dice.forEach(function (d) { d.glKey = ''; glPut(d); });
	}
	function glPut(d) {
		var m = qMat(d.q), c = d.c, s = S, k = d.q.join() + c.join() + s;
		if (k === d.glKey) { return; }
		d.glKey = k;
		d.mesh.matrix.set(m[0][0] * s, m[0][1] * s, m[0][2] * s, G.tw / 2 + c[0],
			m[1][0] * s, m[1][1] * s, m[1][2] * s, G.th / 2 + c[1],
			m[2][0] * s, m[2][1] * s, m[2][2] * s, c[2],
			0, 0, 0, 1);
		d.mesh.matrixWorldNeedsUpdate = true;
		if (!G.raf) { G.raf = requestAnimationFrame(glFrame); }
	}
	function glFrame() {
		G.raf = 0;
		if (!G.on) { return; }
		try { G.r.render(G.sc, G.cam); } catch (e) { glStop(); }
	}
	function glStop() {
		var g = G;
		G = { on: false, loading: g.loading && !g.on };
		stage.classList.remove('fkd-gl');
		if (g.raf) { cancelAnimationFrame(g.raf); }
		if (g.r) {
			try {
				g.sc.traverse(function (o) { if (o.geometry) { o.geometry.dispose(); } if (o.material) { ['map', 'bumpMap'].forEach(function (t) { if (o.material[t]) { o.material[t].dispose(); } }); o.material.dispose(); } });
				if (g.sc.environment) { g.sc.environment.dispose(); }
				g.r.dispose(); g.r.forceContextLoss();
			} catch (e) {}
		}
		if (g.cv && g.cv.parentNode) { g.cv.parentNode.removeChild(g.cv); }
	}

	/* ---------- sizes, and where the dice wait ---------- */
	var S = 56, H = 28, W = 300, DEP = 210;
	function measure() {
		var w = stage.clientWidth || 300;
		S = w >= 380 ? 62 : (w >= 330 ? 58 : 52); H = S / 2;
		W = tray.clientWidth || w; DEP = tray.clientHeight || 210;
		card.style.setProperty('--fkd-s', S + 'px');
		card.style.setProperty('--fkd-tilt', TILT + 'deg');
		if (G.on) { glSize(); }
	}
	function home(i) { return [(i ? 1 : -1) * S * 0.95, DEP / 2 - S * 0.78, H]; }
	// where the card sits: placed once, so that it is centred and the result (which makes it taller) still fits below
	// without moving it; the tray never jumps. The height with the result is measured unseen, with the longest words.
	var gap = null, tall = 0;
	function tallest() {
		if (rolled) { return card.offsetHeight; }
		rh.textContent = '$30.00 off your candy';
		rp.textContent = '6 + 6 = 12, the top prize of the Christmas dice. Your new total is $99.99, cash on delivery.';
		for (var i = 0; i < 5; i++) { box.appendChild(row('Total, cash on delivery', '$99.99')); }
		play.hidden = true; res.hidden = false; after.hidden = false;
		var h = card.offsetHeight;
		play.hidden = false; res.hidden = true; after.hidden = true;
		rh.textContent = ''; rp.textContent = ''; box.innerHTML = '';
		return h;
	}
	function seat() {
		var room = veil.clientHeight - 28, h = card.offsetHeight;
		if (gap === null) { gap = Math.min((room - h) / 2, room - Math.min(room, tall)); }
		gap = Math.max(0, Math.min(gap, room - h));
		card.style.marginTop = Math.round(gap) + 'px';
	}

	/* ---------- the dice waiting: resting on the felt, now and then a little hop ---------- */
	var raf = 0, idleOn = false, t0 = 0;
	function idle() {
		idleOn = true; t0 = performance.now();
		dice.forEach(function (d, i) {
			d.base = d.q; d.at = d.c.slice(); d.hop = 1.2 + i * 1.5;
		});
		if (!raf) { raf = requestAnimationFrame(tick); }
	}
	function tick(now) {
		raf = 0;
		if (!idleOn) { return; }
		var t = (now - t0) / 1000;
		dice.forEach(function (d, i) {
			var p = ((t - d.hop) % 3.6 + 3.6) % 3.6, q = d.base, z = 0;
			if (!reduce && t > d.hop && p < 0.42) {
				var u = p / 0.42;
				z = 4 * H * 0.42 * u * (1 - u);
				q = qMul(qAx([1, 0, 0], Math.sin(u * Math.PI * 2) * 0.16 * (1 - u)), d.base);
			}
			d.q = q; d.c = [d.at[0], d.at[1], rest(qMat(q), H) + z];
			draw(d, H);
		});
		raf = requestAnimationFrame(tick);
	}

	/* ---------- a throw that lands on the numbers a and b ----------
	   Thrown away from the customer with backspin: the die flies to the back of the tray, comes down there, bounces
	   twice coming back a little, then rolls once over its front edge onto the number. */
	function plan(d, i, v) {
		var side = i ? 1 : -1;
		// each die ends turned a little towards its own side, so that the last roll brings the two in towards each other
		var qEnd = qMul(qAx([0, 0, 1], side * rnd(0.3, 0.6)), UP[v]), mEnd = qMat(qEnd);
		// the last roll is towards the customer: a turn about the side face that points most to the left (-x)
		var best = null;
		[1, 2, 3, 4, 5, 6].forEach(function (k) {
			var n = mv(mEnd, NORMAL[k]);
			if (Math.abs(n[2]) > 0.5) { return; }
			if (!best || n[0] < best[0]) { best = n; }
		});
		var axis = unit([best[0], best[1], 0]), dir = cross(axis, [0, 0, 1]); // the roll moves the die along dir
		// on the felt, a die stays at least 1.15 dice from the back edge: any further back and, seen from the front, its
		// top would show above the tray's back rim (it would look off the tray). The first touch is there, at the back;
		// the two bounces bring it a little forward and the last roll (one die length) into the front half.
		var hitY = -DEP / 2 + S * rnd(1.15, 1.3), landY = hitY + S * rnd(0.04, 0.12);
		var shift = Math.min(0, DEP / 2 - S * 0.8 - (landY + dir[1] * S));    // keeps the end clear of the front rim
		var end = [side * S * rnd(0.8, 1), landY + dir[1] * S + shift, H];
		var land = [end[0] - dir[0] * S, end[1] - dir[1] * S, H];              // where it comes down last, one roll before the end
		var hit = [land[0] + side * rnd(0, 0.18) * S, Math.min(land[1], hitY + shift), H]; // the first touch, at the back
		var t1 = rnd(0.45, 0.48), r = rnd(0.22, 0.27), t2 = t1 + t1 * Math.sqrt(r), t3 = Math.min(0.86, t2 + t1 * r);
		var qPre = qMul(qAx(axis, -Math.PI / 2), qEnd), from = between(d.q, qPre);
		var spin = Math.PI * 2 * (Math.random() < 0.5 ? 2 : 3);
		// the spin slows down so that, at the last bounce, it turns as fast as the roll that follows
		var k = Math.max(0, Math.min(0.6, 1 - (Math.PI / 2) * (1.4 / 0.8) * t3 / ((1 - t3) * spin)));
		return {
			q0: d.q, c0: d.c.slice(), qPre: qPre, ax: from.ax, ang: from.ang + (Math.random() < 0.6 ? Math.PI * 2 : 0),
			axis: axis, dir: dir, hit: hit, land: land, end: end, t1: t1, t2: t2, t3: t3, r: r, top: S * rnd(1, 1.15),
			spin: spin, k: k, bend: side * rnd(0, 0.25) * S, delay: i ? rnd(0.02, 0.07) : 0
		};
	}
	function airAt(p, t) {
		if (t < p.t1) { return 4 * p.top * t * (p.t1 - t) / (p.t1 * p.t1); }
		if (t < p.t2) { return 4 * p.top * p.r * (t - p.t1) * (p.t2 - t) / ((p.t2 - p.t1) * (p.t2 - p.t1)); }
		if (t < p.t3) { return 4 * p.top * p.r * p.r * (t - p.t2) * (p.t3 - t) / ((p.t3 - p.t2) * (p.t3 - p.t2)); }
		return 0;
	}
	// where it is over the felt: straight to the back wall in the first flight (a little curve outwards), then back
	// towards the middle, slower at each bounce
	function overAt(p, t) {
		if (t < p.t1) {
			var u = t / p.t1;
			return [p.c0[0] + (p.hit[0] - p.c0[0]) * u + Math.sin(u * Math.PI) * p.bend, p.c0[1] + (p.hit[1] - p.c0[1]) * u];
		}
		var f = t < p.t2 ? 0.72 * (t - p.t1) / (p.t2 - p.t1) : Math.min(1, 0.72 + 0.28 * (t - p.t2) / (p.t3 - p.t2));
		return [p.hit[0] + (p.land[0] - p.hit[0]) * f, p.hit[1] + (p.land[1] - p.hit[1]) * f];
	}
	function place(d, p, t) {
		if (t <= p.t3) {
			var u = t / p.t3, sm = u * u * (3 - 2 * u);
			var spin = p.spin * (u * (1 + p.k) - p.k * u * u);
			d.q = qMul(qAx(p.axis, spin), qMul(qAx(p.ax, p.ang * sm), p.q0));
			var o = overAt(p, t);
			d.c = [o[0], o[1], rest(qMat(d.q), H) + airAt(p, t)];
			return;
		}
		// the roll: over the front bottom edge, landing flat on the number; then a small rock back and still
		var tau = (t - p.t3) / (1 - p.t3), phi;
		if (tau < 0.8) { var s2 = tau / 0.8; phi = (Math.PI / 2) * (1.4 * s2 - s2 * s2 + 0.6 * s2 * s2 * s2); }
		else { var y = (tau - 0.8) / 0.2; phi = Math.PI / 2 - 0.07 * Math.sin(y * Math.PI) * (1 - y * 0.5); }
		d.q = qMul(qAx(p.axis, phi), p.qPre);
		var piv = [p.land[0] + p.dir[0] * H, p.land[1] + p.dir[1] * H, 0];
		var off = mv(qMat(qAx(p.axis, phi)), [-p.dir[0] * H, -p.dir[1] * H, H]);
		d.c = [piv[0] + off[0], piv[1] + off[1], off[2]];
	}
	function throwDice(a, b, done) {
		idleOn = false;
		if (raf) { cancelAnimationFrame(raf); raf = 0; }
		var vals = [a, b];
		if (reduce) {
			dice.forEach(function (d, i) {
				var e = plan(d, i, vals[i]).end;
				d.q = qMul(qAx([0, 0, 1], rnd(-0.3, 0.3)), UP[vals[i]]); d.c = [e[0], e[1], H]; draw(d, H);
			});
			stage.classList.add('fkd-fade');
			setTimeout(function () { stage.classList.remove('fkd-fade'); done(); }, 260);
			return;
		}
		var plans = dice.map(function (d, i) { return plan(d, i, vals[i]); });
		var T = 1850, start = performance.now();
		stage.classList.add('fkd-rolling');
		function step(now) {
			var all = true;
			dice.forEach(function (d, i) {
				var p = plans[i], t = Math.max(0, Math.min(1, (now - start) / T - p.delay));
				if ((now - start) / T - p.delay < 1) { all = false; }
				place(d, p, t); draw(d, H);
			});
			if (all) {
				dice.forEach(function (d, i) { place(d, plans[i], 1); draw(d, H); });
				stage.classList.remove('fkd-rolling');
				done();
				return;
			}
			requestAnimationFrame(step);
		}
		requestAnimationFrame(step);
	}
	// a win: both dice jump and turn once around, still showing their numbers
	function twirl() {
		if (reduce) { return; }
		var base = dice.map(function (d) { return { q: d.q, c: d.c.slice() }; }), start = performance.now(), T = 720;
		function step(now) {
			var u = Math.min(1, (now - start) / T), e = u < 1 ? u : 1;
			dice.forEach(function (d, i) {
				var lift = 4 * S * 0.55 * e * (1 - e), turn = (i ? -1 : 1) * Math.PI * 2 * (1 - Math.pow(1 - e, 2.2));
				d.q = qMul(qAx([0, 0, 1], turn), base[i].q); d.c = [base[i].c[0], base[i].c[1], base[i].c[2] + lift]; draw(d, H);
			});
			if (u < 1) { requestAnimationFrame(step); }
		}
		requestAnimationFrame(step);
	}

	/* ---------- the result ---------- */
	function burst() {
		if (reduce) { return; }
		var r = stage.getBoundingClientRect(), wrap = el('div', 'fkd-burst');
		wrap.style.left = (r.left + r.width / 2) + 'px'; wrap.style.top = (r.top + r.height * 0.52) + 'px';
		var toon = window.FIKA_CARTOON, slugs = (window.FIKA_CARTOON_SLUGS || []).slice().sort(function () { return Math.random() - 0.5; }).slice(0, 10);
		var bits = [];
		slugs.forEach(function (s) { if (toon) { bits.push({ html: toon(s), cls: 'toon' }); } });
		for (var i = 0; i < 22; i++) { bits.push({ cls: pick(['red', 'gold', 'pine', 'cream', 'gold']) + (i % 4 ? '' : ' star') }); }
		bits.forEach(function (b, i) {
			var n = el('i', 'fkd-bit ' + b.cls), ang = (i / bits.length) * Math.PI * 2 + rnd(-0.2, 0.2), dist = rnd(120, 230);
			if (b.html) { n.innerHTML = b.html; }
			n.style.cssText = '--dx:' + Math.round(Math.cos(ang) * dist) + 'px;--dy:' + Math.round(Math.sin(ang) * dist * 0.85 - 40) + 'px;--r:' + Math.round(rnd(-540, 540)) + 'deg;animation-delay:' + (i * 0.012).toFixed(3) + 's';
			wrap.appendChild(n);
		});
		veil.appendChild(wrap);
		setTimeout(function () { if (wrap.parentNode) { wrap.parentNode.removeChild(wrap); } }, 2600);
	}
	function row(label, value, cls) {
		var r = el('div', cls || ''), l = el('span', null, label), v = el('b');
		if (value && value.nodeType) { v.appendChild(value); } else { v.textContent = value; }
		r.appendChild(l); r.appendChild(v); return r;
	}
	function show(a, b, n) {
		var sum = a + b, win = sum === D.sum, cod = !!D.cod;
		var off = win ? n.off : 0, total = win ? n.after : n.before;
		won = win; rolled = true;
		chip.textContent = a + ' + ' + b + ' = ' + sum;
		chip.className = 'fkd-chip on' + (win ? ' win' : '');
		card.classList.toggle('fkd-won', win);
		if (win) {
			var full = n.left <= 0.004;
			rh.textContent = full ? 'Your candy is on us' : money(off) + ' off your candy';
			rp.textContent = full
				? a + ' + ' + b + ' = ' + sum + '. We have taken ' + money(off) + ' off, so you pay only the delivery: ' + money(total) + (cod ? ', cash on delivery.' : '.')
				: a + ' + ' + b + ' = ' + sum + ', the top prize of the Christmas dice. Your new total is ' + money(total) + (cod ? ', cash on delivery.' : '.');
			glow.classList.add('on'); burst(); twirl();
		} else {
			rh.textContent = sum === D.sum - 1 || sum === D.sum + 1 ? 'One away from ' + D.sum : 'Not a ' + D.sum + ' this time';
			rp.textContent = a + ' + ' + b + ' = ' + sum + '. Every order while Christmas lasts gets a fresh roll.';
		}
		box.innerHTML = '';
		box.appendChild(row('Order', '#' + D.number));
		box.appendChild(row('Your bag', D.weight));
		if (win) { box.appendChild(row('Christmas dice', '−' + money(off), 'is-dice')); }
		var tv = document.createElement('span');
		if (win) { var was = el('s', null, money(n.before)); tv.appendChild(was); tv.appendChild(document.createTextNode(' ')); }
		tv.appendChild(document.createTextNode(money(total)));
		box.appendChild(row(cod ? 'Total, cash on delivery' : 'Total', tv, 'is-total'));
		box.appendChild(row('Delivery', D.days));
		title.textContent = 'Thank you for your order';
		thanks.textContent = (D.first ? D.first + ', w' : 'W') + 'e are packing your sweets with care.';
		play.hidden = true; res.hidden = false; after.hidden = false;
		card.classList.add('fkd-done');
		seat();
		live.textContent = rh.textContent + '. ' + rp.textContent;
		setTimeout(function () { try { res.focus({ preventScroll: true }); } catch (e) { res.focus(); } }, 60);
	}
	function numbers() {
		// the money for this order (a preview makes up its own bag)
		if (!demo) { return { off: D.off, after: D.total, before: D.before, left: D.left }; }
		var off = Math.min(D.capn, D.candy);
		return { off: off, after: D.candy + D.delivn - off, before: D.candy + D.delivn, left: D.candy - off };
	}
	function go1() {
		if (busy) { return; }
		var a = D.a, b = D.b;
		if (demo) {
			if (demo === 'win') { var w = pick([[1, 5], [2, 4], [3, 3], [4, 2], [5, 1]]); a = w[0]; b = w[1]; }
			else if (demo === 'lose') { do { a = 1 + Math.floor(Math.random() * 6); b = 1 + Math.floor(Math.random() * 6); } while (a + b === D.sum); }
			else { a = 1 + Math.floor(Math.random() * 6); b = 1 + Math.floor(Math.random() * 6); }
		}
		busy = true; hint.hidden = true;
		roll.disabled = true; roll.querySelector('.fkd-roll-t').textContent = 'Rolling…';
		if (rolled) {
			// preview only: back to the start for another throw
			res.hidden = true; after.hidden = true; play.hidden = false; chip.className = 'fkd-chip';
			glow.classList.remove('on'); card.classList.remove('fkd-won', 'fkd-done'); title.textContent = 'Order confirmed'; thanks.textContent = 'Thank you' + (D.first ? ', ' + D.first : '') + '. We are packing your sweets with care.';
		}
		throwDice(a, b, function () {
			setTimeout(function () { busy = false; show(a, b, numbers()); }, reduce ? 0 : 140);
		});
	}
	roll.addEventListener('click', go1);
	stage.addEventListener('click', function () { if (!rolled) { go1(); } });
	if (again) {
		again.addEventListener('click', function () {
			roll.disabled = false; roll.querySelector('.fkd-roll-t').textContent = 'Roll the dice';
			go1();
		});
	}

	/* ---------- opening and closing ---------- */
	function close() {
		if (!rolled && !hinted && !busy) {
			// the first close before the throw: a gentle reminder, the next one closes
			hinted = true; hint.hidden = false;
			roll.classList.remove('fkd-nudge'); void roll.offsetWidth; roll.classList.add('fkd-nudge');
			try { roll.focus({ preventScroll: true }); } catch (e) { roll.focus(); }
			return;
		}
		idleOn = false;
		veil.classList.remove('on');
		document.removeEventListener('keydown', key);
		setTimeout(function () { glStop(); if (veil.parentNode) { veil.parentNode.removeChild(veil); } }, 320);
	}
	function key(e) {
		if (e.key === 'Escape') { close(); return; }
		if (e.key !== 'Tab') { return; }
		var f = [].filter.call(card.querySelectorAll('button, a[href], [tabindex="-1"]'), function (n) { return n.offsetParent !== null && !n.disabled && n.tabIndex >= 0; });
		if (!f.length) { return; }
		var first = f[0], last = f[f.length - 1];
		if (e.shiftKey && (document.activeElement === first || !card.contains(document.activeElement))) { e.preventDefault(); last.focus(); }
		else if (!e.shiftKey && (document.activeElement === last || !card.contains(document.activeElement))) { e.preventDefault(); first.focus(); }
	}
	veil.addEventListener('click', function (e) {
		if (e.target === veil || e.target === x || e.target === go) {
			close();
			if (e.target === go) { try { window.scrollTo({ top: 0, behavior: 'smooth' }); } catch (er) { window.scrollTo(0, 0); } }
		}
	});
	function open() {
		// the usual "Order confirmed" popup, if it opened anyway (no session storage in this browser)
		[].forEach.call(document.querySelectorAll('.fkoc-veil'), function (n) { n.parentNode.removeChild(n); });
		document.body.appendChild(veil);
		measure(); tall = tallest(); seat();
		dice.forEach(function (d, i) {
			d.q = qMul(qAx([0, 0, 1], rnd(-0.25, 0.25)), UP[1 + Math.floor(Math.random() * 6)]);
			d.c = home(i); draw(d, H);
		});
		idle();
		glLoad();
		document.addEventListener('keydown', key);
		requestAnimationFrame(function () {
			veil.classList.add('on');
			try { roll.focus({ preventScroll: true }); } catch (e) { roll.focus(); }
		});
		// the usual popup is drawn on "load" too: take it away if it still came
		if (window.MutationObserver) {
			var mo = new MutationObserver(function () { [].forEach.call(document.querySelectorAll('.fkoc-veil'), function (n) { n.parentNode.removeChild(n); }); });
			mo.observe(document.body, { childList: true });
			setTimeout(function () { mo.disconnect(); }, 4000);
		}
		window.addEventListener('resize', function () {
			if (!veil.parentNode) { return; }
			var s0 = S; measure(); tall = tallest(); gap = null; seat();
			if (S !== s0 && !busy) { dice.forEach(function (d, i) { d.c = rolled ? [d.c[0] * S / s0, d.c[1], H] : home(i); draw(d, H); }); if (!rolled) { idle(); } }
		});
	}
	if (document.readyState === 'complete') { open(); } else { window.addEventListener('load', open); }
})();
FIKA_DICE_JS
	. "\n</script>\n";
}, 59 );
// the notes before ordering (in the Christmas script) read the prize from here
add_action( 'wp_footer', function () {
	if ( function_exists( 'fika_xm_on' ) && fika_xm_on() ) {
		echo '<script>window.FIKA_DICE = ' . wp_json_encode( array( 'sum' => FIKA_DICE_SUM, 'cap' => fika_dice_cap_text() ) ) . ";</script>\n";
	}
}, 97 );

// ---------- the order emails: one line for a winner, above the order table ----------
add_action( 'woocommerce_email_before_order_table', function ( $order, $sent_to_admin = false, $plain_text = false, $email = null ) {
	if ( $sent_to_admin || ! $order instanceof WC_Order || ! is_object( $email ) || empty( $email->id )
		|| ! in_array( $email->id, array( 'customer_processing_order', 'customer_on_hold_order', 'customer_invoice' ), true ) ) {
		return;
	}
	$d   = $order->get_meta( '_fika_dice' );
	$fee = fika_dice_fee( $order );
	if ( ! is_array( $d ) || ! $fee ) {
		return;
	}
	$off  = -(float) $fee->get_total();
	$full = fika_dice_candy( $order ) - $off <= 0.004;
	$head = sprintf( 'You rolled %1$d + %2$d = %3$d on the Christmas dice.', $d['a'], $d['b'], (int) $d['a'] + (int) $d['b'] );
	$text = $full
		? sprintf( 'Your candy is on us: %s off. You pay only the delivery.', fika_dice_money( $off, $order ) )
		: sprintf( '%s off your candy, the top prize of the Christmas dice.', fika_dice_money( $off, $order ) );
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
