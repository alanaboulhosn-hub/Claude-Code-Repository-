#!/usr/bin/env python3
"""Builds fika-christmas.php (the Code Snippets snippet) from fika-christmas.css, fika-christmas.js and
fika-christmas-emails.php (with the pictures in wordpress/email-assets/christmas), the gift cards' Christmas look
(fika-christmas-giftcards.php) and the Christmas dice (fika-christmas-dice.php with its .css/.js, and the notes in
fika-christmas-dice-note.css/.js)."""
import base64, hashlib, pathlib
d = pathlib.Path(__file__).parent
import christmas_recolour  # the pop-ups' and members' parts in Christmas colours (fika-christmas-extras.css)
css = christmas_recolour.build().strip() + '\n' + (d / 'fika-christmas.css').read_text().strip()
# the candy cane cursor pictures (wordpress/cursor/christmas, drawn by draw.py), inlined
for key, f in (('CANE_40', 'cane-40'), ('CANE_80', 'cane-80'), ('CANE_LIT_44', 'cane-lit-44'), ('CANE_LIT_88', 'cane-lit-88')):
    b64 = base64.b64encode((d.parent / 'cursor' / 'christmas' / (f + '.png')).read_bytes()).decode()
    css = css.replace('{{%s}}' % key, 'data:image/png;base64,' + b64)
assert '{{' not in css
js = (d / 'fika-christmas.js').read_text().strip()
# the Christmas dice notes (home page, shop pages, bag, checkout): with the rest of the look
css += '\n' + (d / 'fika-christmas-dice-note.css').read_text().strip()
js += '\n' + (d / 'fika-christmas-dice-note.js').read_text().strip()
for t, tag in ((css, 'FIKA_XM_CSS'), (js, 'FIKA_XM_JS')):
    assert tag not in t and '</script' not in t and '</style' not in t
# the Christmas emails (fika-christmas-emails.php) with their pictures (wordpress/email-assets/christmas), made
# smaller (64-colour palettes, 192 for the logo) and carried inside the snippet as base64
import io, json
from PIL import Image
imgs = {}
for f in sorted((d.parent / 'email-assets' / 'christmas').glob('fika-email-xm-*.png')):
    name = f.stem.replace('fika-email-xm-', '')
    if name == 'logo-base':
        continue
    q = Image.open(f).convert('RGBA').quantize(colors=192 if name == 'logo' else 128 if name == 'garland' or name.startswith('s-') else 64, method=Image.Quantize.FASTOCTREE, dither=Image.Dither.NONE)
    buf = io.BytesIO(); q.save(buf, 'PNG', optimize=True)
    imgs[name] = base64.b64encode(buf.getvalue()).decode()
mail = (d / 'fika-christmas-emails.php').read_text().replace('<?php', '', 1).strip()
mail = mail.replace('%IMGS%', json.dumps(imgs, sort_keys=True))
assert 'FIKA_XM_IMGS' not in json.dumps(imgs)
# the Christmas dice (fika-christmas-dice.php), with the popup's CSS and JS inlined
dcss = (d / 'fika-christmas-dice.css').read_text().strip()
djs = (d / 'fika-christmas-dice.js').read_text().strip()
for t, tag in ((dcss, 'FIKA_DICE_CSS'), (djs, 'FIKA_DICE_JS')):
    assert tag not in t and '</script' not in t and '</style' not in t
dice = (d / 'fika-christmas-dice.php').read_text().replace('<?php', '', 1).strip()
assert dice.count('%DICE_CSS%') == 1 and dice.count('%DICE_JS%') == 1
dice = dice.replace('%DICE_CSS%', dcss).replace('%DICE_JS%', djs)
ver = hashlib.sha1((css + js + mail + (d / 'fika-christmas-giftcards.php').read_text() + dice).encode()).hexdigest()[:10]
php = r"""<?php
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
	define( 'FIKA_XM_VERSION', '%VER%' );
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
%CSS%
FIKA_XM_CSS
	. "\n</style>\n";
}, 99 );

add_action( 'wp_footer', function () {
	if ( ! fika_xm_on() ) {
		return;
	}
	echo "<script id=\"fika-xm-js\">\n" . <<<'FIKA_XM_JS'
%JS%
FIKA_XM_JS
	. "\n</script>\n";
}, 98 );
"""
gc = (d / 'fika-christmas-giftcards.php').read_text().replace('<?php', '', 1).strip()
php = php.replace('%VER%', ver).replace('%CSS%', css).replace('%JS%', js) + '\n' + mail + '\n\n' + gc + '\n\n' + dice + '\n'
(d / 'fika-christmas.php').write_text(php)
print('fika-christmas.php', ver, len(php), 'bytes')
