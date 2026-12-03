<?php
/**
 * Fika: Christmas look. A warm, cosy Swedish Christmas over the normal site: cream paper, pine green, cranberry and
 * candle gold, snow, fairy lights, Santa hats, a Christmas calendar on the home page (24 doors, one Swedish Christmas
 * tradition each, opening day by day in Beirut time), a gift card, a snowy village in the footer and a candy cane
 * cursor. Colours and decorations only: every page, button and checkout step works exactly as before.
 * - Installed switched off. One click on "Christmas look" in the WP admin top bar switches it on (option fika_xm_on),
 *   another click switches it off again. Deactivating the snippet removes it completely; the site underneath is never
 *   changed.
 * - GET /wp-json/fika/v1/christmas (shop admins): whether it is on and the version installed.
 * - The page cache (LiteSpeed) is cleared at each click, so no visitor gets a stale look.
 * - Private preview while it is off: any shop page with ?fika_xm_preview=<FIKA_XM_PREVIEW_KEY> shows the look to
 *   whoever opens that link (no login needed), nobody else; links on the page keep the key, a small note says so.
 * - Built from wordpress/snippets/fika-christmas.css and fika-christmas.js by build-christmas.py (edit those, rebuild).
 * Installed with the Code Snippets plugin. Source: wordpress/snippets/fika-christmas.php
 */

if ( ! defined( 'FIKA_XM_VERSION' ) ) {
	define( 'FIKA_XM_VERSION', '59f1a76861' );
}
if ( ! defined( 'FIKA_XM_PREVIEW_KEY' ) ) {
	define( 'FIKA_XM_PREVIEW_KEY', '7c2e94b1d8' ); // ?fika_xm_preview=<key>: the look for whoever opens that link only
}

if ( ! function_exists( 'fika_xm_on' ) ) {
	// the private preview link: the look on that page for whoever opens it (links on the page keep the key)
	function fika_xm_preview() {
		return ! is_admin() && isset( $_GET['fika_xm_preview'] ) && is_string( $_GET['fika_xm_preview'] ) && hash_equals( FIKA_XM_PREVIEW_KEY, $_GET['fika_xm_preview'] ); // phpcs:ignore WordPress.Security.NonceVerification
	}
	function fika_xm_on() {
		return ! is_admin() && ( get_option( 'fika_xm_on' ) || fika_xm_preview() );
	}
}

// the preview link: links on the page keep the key, and a small note says it is a preview
add_action( 'wp_footer', function () {
	if ( ! fika_xm_preview() || get_option( 'fika_xm_on' ) ) {
		return;
	}
	echo '<script>(function () { var k = ' . wp_json_encode( FIKA_XM_PREVIEW_KEY ) . '; document.addEventListener("click", function (e) { var a = e.target.closest ? e.target.closest("a[href]") : null; if (!a || a.host !== location.host || /\/wp-(admin|login)/.test(a.pathname)) return; try { var u = new URL(a.href); if (u.searchParams.get("fika_xm_preview") !== k) { u.searchParams.set("fika_xm_preview", k); a.href = u.toString(); } } catch (x) {} }, true); })();</script>' . "\n";
	echo '<div style="position:fixed;left:50%;bottom:10px;transform:translateX(-50%);white-space:nowrap;z-index:2147483000;background:#123d2c;color:#fbf4e8;border:1px solid #d6a03e;border-radius:999px;padding:6px 12px;font:600 12px/1.2 Outfit,Arial,sans-serif;pointer-events:none">Preview of the Christmas look: only this link shows it</div>' . "\n";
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
  cursor: url(data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAACwAAAAsCAYAAAAehFoBAAAJiklEQVR42u2WaXRU5RnHn/feWTLJhOwkRAgEhCQtS2SJhbIoUHpsVTxRtIpKaS0uLC4Va+HIqnVBBEopBgVbRVpQDwSCERAKhICEgWACSSBkm0kyk3WWzNx7527/fnDimcMBEeGIH/h/ufec+7zn/s7z/p+F0SUEgGeMafajRy19Ro9+gIjG+JXg7X5HU1agpTUCqoaUzAyyJiWeJaJNd/Trt/5QQ4Np5rTs3hnp0bHDBqUkpqfFxvSMN0f3iI0PyO6q35EezLCkjFwqSyoEIcC1tvtgb/Z6yqucnaWVHe2lF9o6Ozpau5xOChKRRpeR4XKwkOUJZDSucBw7Pqp+dyEFS06S6vZS1IihZBk3hp3/cj9ZExIGj3z80XcO1tfnbvr7209u/ddy+fbs8ZZoq9lotRiNpohIhTgDmK4mmQ1auugqnWswmpuMMFdHWaxnoiJNpohIs9ESyRmMRo3XdWIhDEZEuCLwt7DANCLaVrR6LcHAtJSgTJrZwlivKC75zgkU99A0Ik0iu+0kPv7lRO2OdavGPjz72fz6qqOPaFKbyhsTjMQZwOm+FK3t/PQIXs3wi7pmtcgjFFVP4M3RX/M8xwyMOLOB43iDgVkoknS9g4VgLysuDJYjIh3B4GAi2ly4YBHi0ntr4+fM4dNmzeCDssz5nS6SBIFUWSbiIyiitIKNHTLYYFv/rmI/cOjWp5atXuaqq5Z0jYh0TYcajGamiBpRN52OiuB4STWWcfHZyzQuzq6rCqeqpAclXYek6TwnguMIocziisBERIwxIpNpZe3Bwya1okrLGjiIJwKZ+/Ula2oKibavwGQZBpOJ1GYHufYdIiUgUKasGw++/pYud3b9evz98/s57bVuQdY5mSVUIHLQNkvi0NVBlbeDGV0EaHJQMPslRQkIsixIsuwVJNXr5jWu5fKg3eK7s8sY0wEM1Ine3vfcfJYzbizfuOljkr2dFHP7L6i1o4Vqz1QzT2wP5rLbtc43VnNBQSRdkCh28jhKeeheOE+VcUPuzk0p2r7ui54pvSJ4XjcbKBip6SDieAdxhk5RMbR5uySttVMSHK0+f4PT52tyePwN7oDQ5A3KoYLDlYqOIyKdiMZ4zlUbTIGAqnV0GnwnTpGvtJzO5n8Ow2+msCmnjmhG3uD31tTE7N/yiZ7Y3skNnD+P0n//MPlaW7jqA0V6oLZ5bO6L257e9reJayfclZselDUl0qKZOIO5WlNNkCUP2jyiYG/x++sbvf4mp19wdYiiKHqVEAO+l4dDGtZRdY5i4uNJdrWSRkQtfh+1dPkxae5sNSYmJjfSGpXRa9jQvKn//ZDT7hitJ06+k7SgTCZZpZT6Zla4cJlmtSY/PGnmxon7CrZfcLhEwd7U5bE3ugV7k1s453B7a+q8nuraTk9Ds89b3+j2twZkqa2NlCtl91JtzSOLImUvmU+xfftSf3ExuUpsWkebhyeiQsbYzlDcUwAye44cOc5sNWsGk5mvXrqCDBfqWarXwxXOfwVT161c6Ji4sGb7jpVVw4bflshUWVd0hoAky51totTU7hfqG93+Opc/0NjoC34f2HDg7sCvIhLiSXB7ObNUS/7ys+Q7XAyWmUlEVBfqJBGMMYGIPhw0KmdCwZI3lOG8idclmZROD/VJTmKNiqof2/SxZcqTz6yqLq+5r/DwAXvvhB4WSQ2qoiCprW5R9nSIYmtAlugbWOX7Aoe3NAKQ2vB1mVA4YAhKkm/Vi2LTUMTHqYdzH0EQKOju1QC4GpstBsCJivwCvB/dUy2fcBfq3loFX0UZVGgoePmvaumnn0ECSogo7t7Jt6WOG5HWa2j/qJ5paTFxSUlkJSJzKGmMrlYgYgCYx+st/XL0RJxIy9KOZ43Eyf5DtS9+PgqtjiY7AHM3NBGR0NjRB4DzyyWv6vsf/4OGkKSGWhRN/i3eTEhVfE4nFCCPiGj69Ok9evcmSxgo94NgwyEA7Cr+49M4ZIhXjyT0w/GeA7A7KR21xUc1AD/rvpGw+PEAsHPRUtVuK9GFznZUzpqLPTG9cShzON7PGadAVqACzxMRrVmzxhwGetWwLAzYwBhTAaw8tfyNF0wnS9XonBGGHiOyKWgxaR53F5c59Z4ZjLGPwmK7n/NIlNZsnvOsklxeaUxN60d6wE9dttPkzs6CmjNCn/raMp6I7mGMFXSfo2sRAEPo+WBVfoFefeSgAkAHoBa9+0+x6cgxAFgSHnvRubWiswUb0rOU0jGTUPnEHFxYsAiKLKL4vQ3a58tf1wC4IIoDwuvmWoC7C2+AGhCwd+lrKF6/HmVbtqB8y1YAkAAMvfhnAFjIHgzAnvriY/hg4BC15a13IIt+SD43Go4cxqc549UzO3YBQJlzz56okK3Y9YKeB6DFdf6809vs2g9gBYCcbsBLnQPAGisqEgA4jq3Lw+6/vKy5LlRB9rpRMe0x2JIHIi8ySXGe/hoA8rtv52qhL/VzxhiD2+2OjY2NBWPMe/G371r6IcujyGg8lL/gFXPvhDiWUONgXkcTBY6WUOIDd1NlfA/1rueeN5iSk1Ywxl66Xn7mu98XL17MhTLBXUUd3A8Am+/OVfeZE/WK3Olo2rARgI6648XYOH2GEuqAj1xcE9cCzX6Ix8KgnweA9zOGKc71edABKJIfjiOHcGDMJD3/T7M1AD4Eg8MvTtKPrjDoLe3nq7HthT8rHQ01kFtdOJs7HbbE/tiakKYd//dmAGhsqatLuS6d4xpvh7ft3BkJ4FT59p3In/mEeuZXU3H20SdwPGskTmeNxHup/dWqwr0AcNSWl2f8IUV4PaE5IiKhubkvgJb9r76pbyWrVjnlPpx5cAaqX1wAx+GD2PHKIsVb3wAA638K1vhmfMvyaADa9lmz1X2DsnWxshKACgDoKNiFjbeN7i7CxTfUGhf5+VGoGv7zzFxF9LUDANp27MCJ9CHYG5+mfzTlHg2KiksNpxsJ/Y9AgwOfvfiS4vrgQxy7JQNH+2TBdksmjj02Uzm3Z68OYNZ1a3XXWoSh8f2FveQENphilZN9B6Movi8ca9YCgFKx7RMokvzeDQcOH9+hxf9C2a7d2GLtqXZt3w4AemtFafDwindUAF99lyXYjw3NGNNFUbw1IiKi5ODbq+K4aIue3K8/12g7SZPmzSWKti5njC3qHvV0o/WtnxXlfgBuh+0U6k/YnEFB+B+AhaF+zG5YP/6uHh1ob78FwHAAPeinros9GrZksataL28QNC63tt7UTd3UTd3UTd3UT1r/B5Elocu0t2MuAAAAAElFTkSuQmCC) 10 5, pointer !important;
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
.xm-ride { position: absolute; left: 0; right: 0; height: 124px; z-index: 2; pointer-events: none; overflow: hidden; }
.xm-santa { position: absolute; left: 0; top: 0; width: 300px; transform: translateX(-330px); animation: xmRide 30s linear 2s infinite; }
.xm-santa .b { animation: xmBob 2.4s ease-in-out infinite; }
.xm-santa svg { display: block; width: 100%; height: auto; filter: drop-shadow(0 0 2px #fffaf3) drop-shadow(0 0 10px rgba(255, 250, 243, .9)) drop-shadow(0 6px 8px rgba(40, 20, 10, .25)); }
.xm-santa .rd { animation: xmGallop .5s ease-in-out infinite alternate; transform-box: fill-box; transform-origin: 50% 50%; }
.xm-santa .r2 { animation-delay: -.25s; }
.xm-santa .nose { animation: xmTwinkle 1.4s ease-in-out infinite; }
.xm-santa .tr { animation: xmTrail 1.2s ease-in-out infinite; }
@keyframes xmRide { 0% { transform: translateX(-330px); } 62% { transform: translateX(calc(100vw + 40px)); } 100% { transform: translateX(calc(100vw + 40px)); } }
@keyframes xmBob { 0%, 100% { transform: translateY(0) rotate(-2deg); } 50% { transform: translateY(-9px) rotate(1deg); } }
@keyframes xmGallop { from { transform: translateY(1px) rotate(2deg); } to { transform: translateY(-2px) rotate(-3deg); } }
@keyframes xmTrail { 0%, 100% { opacity: .5; } 50% { opacity: 1; } }
@media (max-width: 760px) { .xm-ride { height: 74px; } .xm-santa { width: 180px; animation-duration: 22s; } }
@media (prefers-reduced-motion: reduce) { .xm-ride { display: none; } }


/* a click: little wrapped presents pop out around the candy cane */
.xm-pop b { position: absolute; left: 0; top: 0; margin: -8px 0 0 -8px; opacity: 0; filter: drop-shadow(0 2px 2px rgba(40, 20, 10, .25));
  animation: xmGift 1.05s cubic-bezier(.2, .8, .3, 1) var(--d, 0ms) forwards; }
.xm-pop b svg { display: block; width: 100%; height: 100%; }
@keyframes xmGift { 0% { transform: translate(0, 0) scale(.2) rotate(0); opacity: 0; } 18% { opacity: 1; }
  55% { transform: translate(var(--x), var(--y)) scale(1.08) rotate(var(--r)); opacity: 1; }
  100% { transform: translate(var(--x), calc(var(--y) + 16px)) scale(.9) rotate(var(--r)); opacity: 0; } }
@media (prefers-reduced-motion: reduce) { .xm-pop b { display: none; } }
FIKA_XM_CSS
	. "\n</style>\n";
}, 99 );

add_action( 'wp_footer', function () {
	if ( ! fika_xm_on() ) {
		return;
	}
	echo "<script id=\"fika-xm-js\">\n" . <<<'FIKA_XM_JS'
/* Fika Christmas: decorations only (snow, fairy lights, Santa hats, the Christmas calendar, a snowy village).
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
	/* Santa and his sleigh, drifting across the top of the hero now and then */
	var SLEIGH = '<svg viewBox="0 0 300 96" aria-hidden="true">' +
		'<g class="tr" fill="#f4d892"><circle cx="8" cy="66" r="1.6" opacity=".35"/><circle cx="22" cy="60" r="2" opacity=".5"/><circle cx="36" cy="66" r="1.4" opacity=".45"/><circle cx="50" cy="58" r="2.2" opacity=".7"/><path d="M64 60l1.6 3.6 3.6 1.6-3.6 1.6-1.6 3.6-1.6-3.6-3.6-1.6 3.6-1.6z"/></g>' +
		// the sack and Santa
		'<path d="M86 44c-4-10 2-20 12-20s14 9 11 19z" fill="#2b7456" stroke="#123d2c" stroke-width="1.5"/><path d="M95 25c2-4 7-4 8 0" fill="none" stroke="#d6a03e" stroke-width="2"/>' +
		'<path d="M108 48c-2-12 3-22 13-22s15 10 13 22z" fill="#c4202e" stroke="#8c1620" stroke-width="1.5"/>' +
		'<circle cx="124" cy="22" r="8" fill="#f6d2b8"/><path d="M116 22c0 9 3 15 8 15s9-6 9-15c-3 3-6 4-9 4s-6-1-8-4z" fill="#fff"/>' +
		'<path d="M115 19c1-9 8-13 15-10l9 6-5 2c-4-3-11-3-19 2z" fill="#c4202e"/><path d="M114 19c5-3 13-4 20-1" stroke="#fff" stroke-width="4" stroke-linecap="round" fill="none"/><circle cx="140" cy="15" r="3.2" fill="#fff"/>' +
		'<circle cx="127" cy="21" r="1.1" fill="#3a2a1f"/><path d="M131 33c4 2 8 1 12-2" stroke="#c4202e" stroke-width="4" stroke-linecap="round" fill="none"/>' +
		// the sleigh
		'<path d="M78 46h78c6 0 8 4 6 10l-4 10c-2 5-6 7-12 7H96c-10 0-16-6-18-14z" fill="#b3202c" stroke="#8c1620" stroke-width="1.8"/>' +
		'<path d="M84 52h70" stroke="#d6a03e" stroke-width="2"/><path d="M86 82h76c8 0 12-4 12-10" fill="none" stroke="#d6a03e" stroke-width="3" stroke-linecap="round"/>' +
		'<path d="M100 73v9M146 73v9" stroke="#d6a03e" stroke-width="2.4"/>' +
		// reins
		'<path d="M150 40C190 30 215 44 248 40" fill="none" stroke="#d6a03e" stroke-width="1.4"/>' +
		// two reindeer
		'<g class="rd"><path d="M188 46c0-7 8-10 20-10s20 3 20 9-8 9-20 9-20-1-20-8z" fill="#8a5a34"/><path d="M194 52l-8 12M200 53l-3 14M216 53l6 12M222 51l10 9" stroke="#6b4426" stroke-width="3" stroke-linecap="round" fill="none"/>' +
		'<path d="M224 40l6-12c2-3 6-3 8 0l4 8-6 4z" fill="#8a5a34"/><path d="M231 27l-3-9m3 9 4-8m-6 1-5-2" stroke="#6b4426" stroke-width="2" stroke-linecap="round" fill="none"/><circle cx="236" cy="31" r="1" fill="#2a1d12"/></g>' +
		'<g class="rd r2"><path d="M238 42c0-7 8-10 20-10s20 3 20 9-8 9-20 9-20-1-20-8z" fill="#9a6640"/><path d="M244 48l-8 12M250 49l-3 14M266 49l6 12M272 47l10 9" stroke="#6b4426" stroke-width="3" stroke-linecap="round" fill="none"/>' +
		'<path d="M274 36l6-12c2-3 6-3 8 0l4 8-6 4z" fill="#9a6640"/><path d="M281 23l-3-9m3 9 4-8m-6 1-5-2" stroke="#6b4426" stroke-width="2" stroke-linecap="round" fill="none"/><circle cx="286" cy="27" r="1" fill="#2a1d12"/><circle cx="292" cy="33" r="3" fill="#e0242f" class="nose"/></g>' +
		'</svg>';
	function santa(hero) {
		var lane = div('xm-ride', '<div class="xm-santa"><div class="b">' + SLEIGH + '</div></div>'), hd = document.querySelector('.fika-header');
		lane.setAttribute('aria-hidden', 'true');
		function place() {
			var top = 0;
			if (hd) { var hr = hero.getBoundingClientRect(), r = hd.getBoundingClientRect(); top = Math.max(0, r.bottom - hr.top); }
			lane.style.top = (top + (small ? 52 : 70)) + 'px';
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

	/* ---------- the Christmas calendar and the gift card (home page) ---------- */
	var DAYS = [
		['candle', 'The first candle', 'Swedish homes light the first of four Advent candles on the first Sunday of Advent, then one more each Sunday until Christmas.'],
		['star', 'A star in every window', 'In December almost every Swedish window holds a glowing paper star or a candle bridge, a little arch of seven lights that keeps the long nights warm.'],
		['candy', 'Julgodis', 'Christmas candy has its own word in Swedish: julgodis. Families make toffee and marzipan, and fill bowls with pick-and-mix to share.'],
		['ginger', 'Pepparkakor', 'Thin ginger biscuits are baked all month. Make a wish, press the middle of one, and if it breaks into three pieces your wish will come true.'],
		['cup', 'Glögg', 'Warm spiced glögg is poured into small cups with raisins and almonds. A cosy December evening often means glögg, biscuits and a bowl of sweets.'],
		['heart', 'Lördagsgodis', 'Swedish children save their sweets for Saturday, lördagsgodis. In December the rule bends a little, and nobody minds.'],
		['house', 'The tomte', 'The tomte is a small bearded elf who looks after the house. Leave him a bowl of rice porridge with butter on Christmas Eve, or he may play tricks.'],
		['goat', 'The Christmas goat', 'A straw goat, the julbock, stands in Swedish homes and town squares. The giant one in Gävle has been built every December since 1966.'],
		['tree', 'A calendar on television', 'Every December, Sweden watches the same television advent calendar: one story in 24 parts, a new door each morning until Christmas Eve.'],
		['candy', 'The first candy cane', 'The red and white candy cane, polkagris, was first made in 1859 in the small town of Gränna, by a widow called Amalia Eriksson.'],
		['bun', 'Saffron', 'Saffron is the taste of a Swedish December, baked into soft golden buns shaped like a curled S.'],
		['moon', 'The night before Lucia', 'Tonight Swedish children press their white gowns and make crowns of candles. Lucia morning starts long before dawn.'],
		['crown', 'Lucia', 'Today is Lucia. Before sunrise, a girl in white with a crown of candles leads a procession of singers, bringing light to the darkest time of the year.'],
		['bun', 'Lussekatter', 'Lucia buns, lussekatter, are saffron buns dotted with raisins. They are eaten with coffee in the afternoon: a true Swedish fika.'],
		['cup', 'Fika', 'Fika is the Swedish coffee break with something sweet, shared with friends or colleagues. In December it tends to last a little longer.'],
		['bell', 'Julbord', 'The Christmas table, julbord, is eaten in rounds: herring first, then ham and cold dishes, then warm meatballs, and sweets at the very end.'],
		['star', 'Straw and red apples', 'Swedish trees are dressed with straw stars, small red apples and paper hearts: simple things that glow under warm lights.'],
		['heart', 'Dipping day', 'On Christmas Eve many families dip bread into the broth the ham was cooked in. That is why the day is also called dopparedagen, dipping day.'],
		['flake', 'Ris à la Malta', 'Rice pudding with whipped cream and orange or a red berry sauce. Whoever finds the hidden almond in the Christmas porridge is said to marry next.'],
		['gift', 'Rhymes on the gifts', 'Swedish presents often come with a short rhyme on the tag, a julklappsrim, giving a playful hint about what is inside.'],
		['moon', 'The shortest day', 'Today is the shortest day of the year. In Stockholm the sun sets before three in the afternoon, which is why Swedes love their candles so much.'],
		['house', 'Mys', 'Mys means cosy time together: blankets, candles, a film and something sweet. A bowl of pick-and-mix is part of it.'],
		['tree', 'Little Christmas Eve', 'The evening before Christmas Eve is lillejulafton. The last gifts are wrapped and the candy bowls are filled.'],
		['gift', 'God Jul', 'Christmas Eve is the big day in Sweden. At three o’clock the whole country watches Donald Duck, Kalle Anka, then come the julbord, the gifts and the julgodis. God Jul from all of us at Fika.']
	];
	function calendar() {
		var c = document.createElement('section');
		c.className = 'xm-cal';
		c.setAttribute('aria-label', 'The Fika Christmas calendar');
		var openUpTo = today.m === 12 ? Math.min(24, today.d) : (today.m === 1 ? 24 : 0);
		var opened = {};
		try { opened = JSON.parse(localStorage.getItem('fika_xm_doors') || '{}') || {}; } catch (e) { opened = {}; }
		var doors = '';
		for (var i = 1; i <= 24; i++) {
			var st = i > openUpTo ? 'locked' : (i === openUpTo && today.m === 12 ? 'today' : 'past');
			if (opened[i] && st !== 'locked') { st += ' open'; }
			doors += '<button type="button" class="xm-door ' + st + '" data-d="' + i + '" aria-label="' + (i > openUpTo ? i + ' December: opens on ' + i + ' December' : 'Open door ' + i) + '">' +
				'<span class="in">' + icon(DAYS[i - 1][0]) + '</span><span class="lid"><b>' + i + '</b><small>' + (i > openUpTo ? 'Dec' : (st.indexOf('today') === 0 ? 'Today' : 'Open')) + '</small></span></button>';
		}
		c.innerHTML = '<div class="xm-cal-in"><h2>The Fika <span>Christmas</span> calendar</h2>' +
			'<p class="sub">One little Swedish Christmas tradition behind each door, from the 1st to the 24th of December. A new door opens every day.</p>' +
			'<div class="xm-doors">' + doors + '</div><div class="xm-note" hidden></div></div>';
		var note = c.querySelector('.xm-note');
		function show(d, scroll) {
			var x = DAYS[d - 1];
			note.hidden = false;
			note.innerHTML = '<div class="d">' + d + ' December</div><h3>' + x[1] + '</h3><p>' + x[2] + '</p>' +
				(d === 3 || d === 6 || d === 22 || d === 24 ? '<a class="go" href="/mix-your-own/">Fill your own bowl</a>' : '');
			if (scroll && note.getBoundingClientRect().bottom > window.innerHeight) { note.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'nearest' }); }
		}
		c.addEventListener('click', function (e) {
			var btn = e.target.closest ? e.target.closest('.xm-door') : null;
			if (!btn || btn.classList.contains('locked')) { return; }
			var d = +btn.getAttribute('data-d');
			btn.classList.add('open');
			opened[d] = 1;
			try { localStorage.setItem('fika_xm_doors', JSON.stringify(opened)); } catch (x) {}
			show(d, true);
		});
		if (openUpTo) { show(openUpTo, false); }
		snow(c, { max: small ? 50 : 110, density: 0.00008 });
		return c;
	}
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
		if (!home || document.querySelector('.xm-cal')) { return; }
		var at = document.getElementById('fkVideos') || document.querySelector('.fika-footer');
		if (!at || !at.parentNode) { return; }
		var k1 = div('xm-knit'), k2 = div('xm-knit'), cal = calendar();
		at.parentNode.insertBefore(giftCard(), at);
		at.parentNode.insertBefore(k1, at);
		at.parentNode.insertBefore(cal, at);
		at.parentNode.insertBefore(k2, at);
		// full width, like the videos section (the page's own 'alignfull' blocks)
		[k1, cal, k2].forEach(function (x) { x.classList.add('alignfull'); });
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
})();
FIKA_XM_JS
	. "\n</script>\n";
}, 98 );
