<?php
/**
 * Fika: "Find my mix", the taste quiz. A button at the bottom left of every page (the help chat has the bottom right);
 * the quiz opens in a panel only when it is clicked.
 * - INSTALLED OFF: customers see nothing, no page prints anything. Private preview: any shop page with
 *   ?fika_quiz_preview=<FIKA_QUIZ_KEY> shows the button to whoever opens that link (no login needed), nobody else;
 *   links on the page keep the key. For someone logged in (their pages are never cached) a cookie keeps the preview
 *   for the browser session; ?fika_quiz_preview=off ends it. WooCommerce > Fika quiz: Preview only / On for everyone.
 * - GOES ON WITH CHRISTMAS: switches itself on for everyone when the Christmas look is switched on (once), then stays on
 *   after Christmas is switched off, until changed in WooCommerce > Fika quiz. The same rule as the help chat.
 *   (The snippet itself has to stay active in Code Snippets: an inactive snippet does not run, so no link could work.)
 * - New customers: sweet or sour, flavours, labels and leave-outs, texture, bag size; then a mix with the reasons.
 *   Logged-in customers with a delivered order: rate the last bag, correct their taste, get the next 500 g (normally
 *   three favourites and two new candies). Their answers are kept with their account (user meta fika_quiz_taste).
 * - "Add mix to bag" puts the candies in the shop's own bag (localStorage fika_bag_v1), at the shop's own prices and
 *   within the "Max per order" limits; the usual bag, rewards and checkout do the rest. No order is made here.
 * - Names, prices, labels, stock and limits are read from the shop each time the quiz opens. What each candy tastes of
 *   (flavour, bite, sourness) is in quiz/palate.js: a new candy has to be added there and to fika_quiz_ids().
 * - The quiz's script (about 60 KB) and pictures load only after the button is touched, so pages stay as fast.
 * - Not shown at the checkout, on the order-received page or on the log-in form. In the preview, nothing is sent to Meta.
 * - Pictures: wordpress/quiz-pictures, in the media library as fika-quiz-*.webp.
 * Built from wordpress/snippets/quiz/ by build-quiz.py (edit those, rebuild).
 * Installed with the Code Snippets plugin. Source: wordpress/snippets/fika-quiz.php
 */

if ( ! defined( 'FIKA_QUIZ_VERSION' ) ) {
	define( 'FIKA_QUIZ_VERSION', 'edd8229057' );
}
if ( ! defined( 'FIKA_QUIZ_KEY' ) ) {
	define( 'FIKA_QUIZ_KEY', '4b9e07c6a2' ); // ?fika_quiz_preview=<key>: the quiz for whoever opens that link only
}

if ( ! function_exists( 'fika_quiz_live' ) ) {

	function fika_quiz_live() {
		return 'on' === get_option( 'fika_quiz_mode', 'preview' );
	}
	function fika_quiz_is_key( $v ) {
		return is_string( $v ) && hash_equals( FIKA_QUIZ_KEY, $v );
	}
	function fika_quiz_previewing() {
		return fika_quiz_is_key( $_GET['fika_quiz_preview'] ?? null ) // phpcs:ignore WordPress.Security.NonceVerification
			|| ( is_user_logged_in() && fika_quiz_is_key( $_COOKIE['fika_quiz_preview'] ?? null ) );
	}
	function fika_quiz_here() {
		if ( is_admin() || is_feed() || ( function_exists( 'is_checkout' ) && ( is_checkout() || is_order_received_page() ) ) ) {
			return false;
		}
		if ( function_exists( 'is_account_page' ) && is_account_page() && ! is_user_logged_in() ) {
			return false; // the log-in form: the button would sit on top of "Log in" on a phone
		}
		return fika_quiz_live() || fika_quiz_previewing();
	}
	// the quiz's own files and data: open to all when it is on, else only with the key
	function fika_quiz_may( $req ) {
		return fika_quiz_live() || fika_quiz_is_key( $req->get_param( 'k' ) );
	}

	add_action( 'init', function () {
		if ( is_admin() || headers_sent() || ! isset( $_GET['fika_quiz_preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$v    = $_GET['fika_quiz_preview']; // phpcs:ignore WordPress.Security.NonceVerification
		$path = COOKIEPATH ? COOKIEPATH : '/';
		if ( 'off' === $v ) {
			setcookie( 'fika_quiz_preview', '', time() - 3600, $path, COOKIE_DOMAIN, is_ssl(), true );
			unset( $_COOKIE['fika_quiz_preview'] );
		} elseif ( fika_quiz_is_key( $v ) ) {
			setcookie( 'fika_quiz_preview', FIKA_QUIZ_KEY, 0, $path, COOKIE_DOMAIN, is_ssl(), true );
			$GLOBALS['fika_help_opened'] = true; // show the help chat too (when it is not switched off), to see both corners
		}
	} );
	// a page shown with the preview is never kept in the page cache
	add_action( 'template_redirect', function () {
		if ( ! fika_quiz_live() && fika_quiz_previewing() ) {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			do_action( 'litespeed_control_set_nocache', 'fika quiz preview' );
		}
	}, 0 );
	// The owner's wish (23 Dec 2026): the quiz goes on for everyone when the Christmas look is switched on (option
	// fika_xm_on, the "Christmas look" button in the admin top bar), and stays on until the owner changes it, even after
	// Christmas is switched off. It happens once: a later "Preview only" chosen in Fika quiz is kept.
	// The Christmas preview link does not count: it leaves the option alone.
	function fika_quiz_xmas_start() {
		if ( ! get_option( 'fika_xm_on' ) || get_option( 'fika_quiz_xmas_done' ) ) {
			return;
		}
		update_option( 'fika_quiz_xmas_done', gmdate( 'c' ), false );
		update_option( 'fika_quiz_mode', 'on', true );
	}
	foreach ( array( 'update_option_fika_xm_on', 'add_option_fika_xm_on' ) as $fika_quiz_h ) {
		add_action( $fika_quiz_h, 'fika_quiz_xmas_start', 20 );
	}
	add_action( 'init', 'fika_quiz_xmas_start', 5 ); // in case Christmas was switched on some other way

	foreach ( array( 'update_option_fika_quiz_mode', 'add_option_fika_quiz_mode' ) as $fika_quiz_h ) {
		add_action( $fika_quiz_h, function () { do_action( 'litespeed_purge_all', 'Fika quiz: setting changed' ); } );
	}

	// every candy the quiz knows (quiz/palate.js), and the three Ready Mixes
	function fika_quiz_ids() {
		return array( 90, 91, 92, 93, 99, 100, 101, 102, 103, 104, 105, 106, 107, 108, 109, 110, 111, 112, 113, 114, 115, 116, 117, 118, 119, 120, 121, 122, 123, 124, 125, 94, 95, 96 );
	}

	// the candies as the shop has them now
	function fika_quiz_candies() {
		$out = array();
		foreach ( fika_quiz_ids() as $id ) {
			$p    = wc_get_product( $id );
			$has  = $p && 'publish' === $p->get_status();
			$tags = $has ? wp_get_post_terms( $id, 'product_tag', array( 'fields' => 'slugs' ) ) : array();
			$cap  = $has && function_exists( 'fika_cap_qty' ) ? fika_cap_qty( $p ) : 0;
			$max  = $cap ? $cap : 9999;
			if ( $has && $p->managing_stock() && ! $p->backorders_allowed() ) {
				$max = min( $max, max( 0, (int) $p->get_stock_quantity() ) );
			}
			$out[] = array(
				'id'    => $id,
				'name'  => $has ? html_entity_decode( wp_strip_all_tags( $p->get_name() ), ENT_QUOTES, 'UTF-8' ) : '',
				'price' => $has ? (int) round( 100 * (float) $p->get_price() ) : 0,
				'tags'  => array_values( array_intersect( array( 'gelatin-free', 'gluten-free', 'vegan', 'pork-gelatin' ), is_array( $tags ) ? $tags : array() ) ),
				'kind'  => $has && has_term( 'ready-mix', 'product_cat', $id ) ? 'ready-mix' : ( $has && has_term( 'sour', 'product_cat', $id ) ? 'sour' : 'sweet' ),
				'max'   => $max,
				'stock' => $has && $p->is_visible() && $p->is_in_stock() && $p->is_purchasable() && $max > 0,
				'img'   => $has && $p->get_image_id() ? (string) wp_get_attachment_image_url( $p->get_image_id(), 'woocommerce_thumbnail' ) : '',
			);
		}
		return $out;
	}

	// the logged-in customer's own delivered orders, oldest first: [ day, [ [ candy, scoops of 100 g / bags ] ] ]
	function fika_quiz_orders( $uid ) {
		$out  = array();
		$ids  = fika_quiz_ids();
		$list = $uid ? wc_get_orders( array( 'customer_id' => $uid, 'status' => array( 'wc-completed' ), 'type' => 'shop_order', 'limit' => 40, 'orderby' => 'date', 'order' => 'DESC' ) ) : array();
		foreach ( array_reverse( $list ) as $o ) {
			$n = array();
			foreach ( $o->get_items() as $it ) {
				$id = (int) $it->get_product_id();
				// a free mystery taste (50 g) says nothing about what they chose
				if ( in_array( $id, $ids, true ) && $it->get_quantity() > 0 && ! $it->get_meta( '_fika_taste' ) && ! $it->get_meta( 'Mystery taste' ) ) {
					$n[ $id ] = ( $n[ $id ] ?? 0 ) + (int) $it->get_quantity();
				}
			}
			if ( $n ) {
				$out[] = array( 'day' => $o->get_date_created() ? $o->get_date_created()->date_i18n( 'j F' ) : '', 'items' => array_map( null, array_keys( $n ), array_values( $n ) ) );
			}
		}
		return $out;
	}

	// what a customer may save: only known candies and known answers
	function fika_quiz_clean( $in ) {
		$ids = fika_quiz_ids();
		$out = array( 'rated' => array(), 'keep' => array(), 'likes' => null, 'lean' => '', 'rules' => null );
		foreach ( is_array( $in['rated'] ?? null ) ? $in['rated'] : array() as $id => $v ) {
			if ( in_array( (int) $id, $ids, true ) && in_array( $v, array( 'love', 'fine', 'no' ), true ) ) {
				$out['rated'][ (int) $id ] = $v;
			}
		}
		foreach ( is_array( $in['keep'] ?? null ) ? $in['keep'] : array() as $id => $v ) {
			if ( in_array( (int) $id, $ids, true ) ) {
				$out['keep'][ (int) $id ] = (bool) $v;
			}
		}
		if ( is_array( $in['likes'] ?? null ) ) {
			$out['likes'] = array_slice( array_values( array_intersect( array( 'Berries', 'Peach', 'Apple', 'Melon', 'Cherry', 'Lemon', 'Mixed fruit', 'Rhubarb', 'Cola', 'Pear', 'Pineapple', 'Banana toffee', 'Liquorice', 'Bubblegum' ), $in['likes'] ) ), 0, 3 );
		}
		if ( in_array( $in['lean'] ?? '', array( 'sweet', 'msweet', 'even', 'msour', 'sour' ), true ) ) {
			$out['lean'] = $in['lean'];
		}
		if ( is_array( $in['rules'] ?? null ) ) {
			$out['rules'] = array_values( array_intersect( array( 'gelatin-free', 'gluten-free', 'vegan' ), $in['rules'] ) );
		}
		return $out;
	}

	add_action( 'rest_api_init', function () {
		// the quiz itself: one script, kept by the browser until the version changes
		register_rest_route( 'fika/v1', '/quiz/app', array(
			'methods'             => 'GET',
			'permission_callback' => 'fika_quiz_may',
			'callback'            => function () {
				header( 'Content-Type: text/javascript; charset=utf-8' );
				header( 'Cache-Control: ' . ( fika_quiz_live() ? 'public' : 'private' ) . ', max-age=31536000, immutable' );
				do_action( 'litespeed_control_set_nocache', 'fika quiz script' );
				echo fika_quiz_js(); // phpcs:ignore WordPress.Security.EscapeOutput
				exit;
			},
		) );
		register_rest_route( 'fika/v1', '/quiz/data', array(
			'methods'             => 'GET',
			'permission_callback' => 'fika_quiz_may',
			'callback'            => function () {
				nocache_headers();
				do_action( 'litespeed_control_set_nocache', 'fika quiz data' );
				$uid    = get_current_user_id(); // 0 without this page's own nonce
				$orders = fika_quiz_orders( $uid );
				$saved  = $uid ? get_user_meta( $uid, 'fika_quiz_taste', true ) : null;
				return array(
					'candies' => fika_quiz_candies(),
					'me'      => $orders ? array( 'orders' => $orders ) : null,
					'saved'   => is_array( $saved ) ? fika_quiz_clean( $saved ) : null,
				);
			},
		) );
		// a returning customer's ratings and corrections, kept with their own account
		register_rest_route( 'fika/v1', '/quiz/taste', array(
			'methods'             => 'POST',
			'permission_callback' => 'is_user_logged_in',
			'callback'            => function ( $req ) {
				$in = $req->get_json_params();
				$t  = fika_quiz_clean( is_array( $in ) ? $in : array() );
				if ( fika_quiz_clean( array() ) === $t ) {
					delete_user_meta( get_current_user_id(), 'fika_quiz_taste' ); // everything taken back: nothing to keep
				} else {
					update_user_meta( get_current_user_id(), 'fika_quiz_taste', $t );
				}
				return array( 'ok' => true );
			},
		) );
		register_rest_route( 'fika/v1', '/quiz', array(
			'methods'             => 'GET',
			'permission_callback' => function () { return current_user_can( 'manage_woocommerce' ); },
			// ?customer=<id>: the past bags the quiz would start from for that customer
			'callback'            => function ( $req ) {
				$out = array( 'on' => fika_quiz_live(), 'version' => FIKA_QUIZ_VERSION, 'preview' => home_url( '/?fika_quiz_preview=' . FIKA_QUIZ_KEY ), 'christmas' => get_option( 'fika_quiz_xmas_done' ) ? 'went on ' . get_option( 'fika_quiz_xmas_done' ) : 'waits for the Christmas look' );
				if ( $req->get_param( 'customer' ) ) {
					$out['orders'] = fika_quiz_orders( absint( $req->get_param( 'customer' ) ) );
				}
				return $out;
			},
		) );
	} );

	add_action( 'admin_menu', function () {
		add_submenu_page( 'woocommerce', 'Fika quiz', 'Fika quiz', 'manage_woocommerce', 'fika-quiz', 'fika_quiz_admin' );
	}, 61 );
	function fika_quiz_admin() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		if ( isset( $_POST['fika_quiz_save'] ) && check_admin_referer( 'fika_quiz' ) ) {
			update_option( 'fika_quiz_mode', 'on' === ( $_POST['fika_quiz_mode'] ?? '' ) ? 'on' : 'preview', true );
			echo '<div class="notice notice-success"><p>Saved.</p></div>';
		}
		$on   = fika_quiz_live();
		$link = home_url( '/?fika_quiz_preview=' . FIKA_QUIZ_KEY );
		?>
		<div class="wrap">
			<h1>Fika quiz</h1>
			<p>"Find my mix": the taste quiz behind the button at the bottom left of the shop.</p>
			<form method="post"><?php wp_nonce_field( 'fika_quiz' ); ?>
				<table class="form-table">
					<tr><th>Show the quiz</th><td>
						<label style="display:block;margin:4px 0"><input type="radio" name="fika_quiz_mode" value="preview" <?php checked( ! $on ); ?>> Preview only (whoever opens the link below)</label>
						<label style="display:block;margin:4px 0"><input type="radio" name="fika_quiz_mode" value="on" <?php checked( $on ); ?>> On for every visitor</label>
						<p class="description"><?php echo get_option( 'fika_quiz_xmas_done' ) ? 'It went on with the Christmas look. It stays on after Christmas, until you change it here.' : 'It goes on by itself when the Christmas look is switched on, and stays on after Christmas, until you change it here.'; ?></p>
					</td></tr>
					<tr><th>Preview link</th><td><a href="<?php echo esc_url( $link ); ?>" target="_blank"><code><?php echo esc_html( $link ); ?></code></a></td></tr>
				</table>
				<p><button class="button button-primary" name="fika_quiz_save" value="1">Save</button></p>
			</form>
		</div>
		<?php
	}

	add_action( 'wp_footer', function () {
		if ( ! fika_quiz_here() ) {
			return;
		}
		$k = fika_quiz_live() ? '' : FIKA_QUIZ_KEY;
		$d = array(
			'api'     => rest_url( 'fika/v1/quiz' ),
			'v'       => FIKA_QUIZ_VERSION,
			'k'       => $k,
			'preview' => '' !== $k,
			'in'      => is_user_logged_in(),
			'nonce'   => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
			'pics'    => content_url( 'uploads/2026/12/fika-quiz-' ),
			'own'     => home_url( '/mix-your-own/' ),
			'account' => home_url( '/my-account/' ),
		);
		?>
<button type="button" id="fkqz-b" aria-haspopup="dialog"><img src="data:image/webp;base64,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" width="36" height="36" alt=""><span>Find my mix</span></button>
<style id="fkqz-css">
#fkqz-b{position:fixed;z-index:99980;left:max(16px,env(safe-area-inset-left));bottom:calc(16px + env(safe-area-inset-bottom));display:inline-flex;align-items:center;gap:9px;box-sizing:border-box;width:auto;min-width:0;height:48px;margin:0;padding:0 19px 0 6px;border:0;border-radius:999px;background:#fdeaf2;color:#004aad;font:400 19px/1 'Bebas Neue',Impact,sans-serif;letter-spacing:.06em;text-transform:none;white-space:nowrap;text-decoration:none;box-shadow:0 0 0 3px #fff,0 14px 30px rgba(0,58,138,.3);cursor:pointer;-webkit-tap-highlight-color:transparent;transition:transform .2s ease,box-shadow .2s ease;animation:fkqzPop .55s cubic-bezier(.3,1.5,.5,1) .3s backwards}
#fkqz-b img{display:block;flex:none;width:36px;height:36px;margin:0;border-radius:50%;object-fit:cover}
#fkqz-b span{padding-top:2px}
#fkqz-b[aria-busy="true"] img{animation:fkqzTurn .9s linear infinite}
#fkqz-b:focus-visible{outline:3px solid #bf205b;outline-offset:5px}
@media (hover:hover){#fkqz-b:hover{transform:translateY(-2px);box-shadow:0 0 0 3px #fff,0 18px 34px rgba(0,58,138,.38)}}
@keyframes fkqzPop{from{opacity:0;transform:translateY(12px) scale(.7)}to{opacity:1;transform:none}}
@keyframes fkqzTurn{to{transform:rotate(360deg)}}
html.fkqz-on{overflow:hidden}
html.fkqz-on #fkqz-b{visibility:hidden}
@media (prefers-reduced-motion:reduce){#fkqz-b,#fkqz-b img{animation:none!important;transition:none!important}}
@media print{#fkqz-b{display:none!important}}
<?php if ( '' !== $k ) : // both previews open: the Christmas preview's note makes room for the button and the quiz ?>
@media (max-width:700px){#xmPvNote{bottom:80px!important}}
html.fkqz-on #xmPvNote{display:none}
<?php endif; ?>
</style>
<script id="fkqz-js">
(function () {
	var D = <?php echo wp_json_encode( $d, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
	var B = document.getElementById('fkqz-b'), app = null, loading = null;
	if (!B) return;
	function q(path, more) { return D.api + path + (D.api.indexOf('?') < 0 ? '?' : '&') + 'v=' + D.v + (D.k ? '&k=' + D.k : '') + (more || ''); }
	function script() {
		return new Promise(function (ok, no) {
			var s = document.createElement('script');
			s.src = q('/app'); s.onload = ok; s.onerror = no;
			document.head.appendChild(s);
		});
	}
	function data() {
		var h = D.nonce ? { 'X-WP-Nonce': D.nonce } : {};
		return fetch(q('/data'), { credentials: 'same-origin', headers: h }).then(function (r) { if (!r.ok) throw new Error('quiz ' + r.status); return r.json(); });
	}
	// loaded once, from the moment the button is touched
	function load() {
		if (!loading) {
			loading = Promise.all([script(), data()]).then(function (r) {
				for (var k in r[1]) D[k] = r[1][k];
				app = window.fikaQuizBoot(D);
			});
			loading.catch(function () { loading = null; });
		}
		return loading;
	}
	B.addEventListener('pointerenter', function () { load().catch(function () {}); });
	B.addEventListener('click', function () {
		if (app) { app.open(B); return; }
		B.setAttribute('aria-busy', 'true');
		load().then(function () { B.removeAttribute('aria-busy'); app.open(B); }, function () {
			B.removeAttribute('aria-busy');
			location.href = D.own; // no quiz just now: the shop still works
		});
	});
	// the private preview: links on the page keep the key
	if (D.k) document.addEventListener('click', function (e) {
		var a = e.target.closest ? e.target.closest('a[href]') : null;
		if (!a || a.host !== location.host || /\/wp-(admin|login)/.test(a.pathname)) return;
		try { var u = new URL(a.href); if (u.searchParams.get('fika_quiz_preview') !== D.k) { u.searchParams.set('fika_quiz_preview', D.k); a.href = u.toString(); } } catch (x) {}
	}, true);
})();
</script>
		<?php
	}, 30 );

	function fika_quiz_js() {
		return <<<'FIKA_QUIZ_JS'
window.fikaQuizBoot=function(SITE){
'use strict';
const esc=t=>String(t).replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
const catalog=SITE.candies.map(p=>({...p,shop:p.name,name:esc(p.name),img:esc(p.img)}));
SITE.css=`:host{all:initial;display:block;color-scheme:light;--blue:#004aad;--ink:#1f2f4d;--soft:#52617c;--pink:#fdeaf2;--line:#dfe3ec;--berry:#ad124b;--gold:#fcd34d;--wood:#f3f0ec;--f:'NF Le Petit Cochon',Outfit,sans-serif;--label:'Bebas Neue',Impact,sans-serif;--side:44px;
color:var(--ink);font:400 16px/1.3 Outfit,Arial,sans-serif;-webkit-text-size-adjust:100%;-webkit-font-smoothing:antialiased;cursor:var(--cur,auto)}
[hidden]{display:none!important}
*{box-sizing:border-box}
h1,h2,h3,p{margin:0}
.veil{position:fixed;inset:0;z-index:100010;background:rgba(27,42,74,.5)}
.quiz{position:fixed;z-index:100011;inset:0;margin:auto;width:min(1180px,calc(100vw - 56px));height:min(860px,calc(100vh - 56px));height:min(860px,calc(100dvh - 56px));display:flex;flex-direction:column;background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 30px 80px rgba(0,40,110,.3)}
.frame{position:relative;flex:1;min-height:0;container:quiz/size}
.scroller{position:absolute;inset:0;overflow:hidden auto;overscroll-behavior:contain;-webkit-overflow-scrolling:touch}
main{min-height:100%;display:grid;align-content:stretch;grid-template-columns:minmax(0,1fr)}
.shut{position:absolute;z-index:5;right:16px;top:14px;width:44px;height:44px;display:grid;place-items:center;border-radius:50%;background:#fff;color:var(--blue)}
.shut .ic{width:22px;height:22px}
button,input,textarea,select{font:inherit;color:inherit}
button,a{-webkit-tap-highlight-color:transparent;touch-action:manipulation}
button{background:none;border:0;padding:0;cursor:var(--curp,pointer);text-align:inherit}
button:disabled{opacity:.45;cursor:inherit}
a{text-decoration:none;color:inherit;cursor:var(--curp,pointer)}
:focus-visible{outline:3px solid #bf205b;outline-offset:3px}
main:focus{outline:0}
.ic{width:1.32em;height:1.32em;flex:none;vertical-align:middle}
.link,.small a,.info a{color:var(--blue);font-weight:500;text-decoration:underline;text-decoration-thickness:1px;text-underline-offset:4px}
.prev{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:4px 16px;padding:6px 14px;background:#1f2f4d;color:#fff;font-size:.9rem}
.prev b{font-weight:600}
.shelf{display:inline-flex;background:#ffffff26;border-radius:22px;padding:3px}
.shelf button{min-height:34px;padding:0 13px;border-radius:20px;font-weight:600;white-space:nowrap}
.shelf [aria-pressed=true]{background:#fff;color:#1f2f4d}
h1,h2,.primary,.secondary{color:var(--blue)}
h1{font:400 2.9rem/1.08 var(--f);letter-spacing:-.01em}
.primary,.secondary{display:inline-flex;align-items:center;justify-content:center;gap:9px;min-height:54px;padding:0 30px;border-radius:999px;border:2px solid var(--blue);font-weight:600;font-size:1.1rem;line-height:1.15;text-align:center}
.primary{background:var(--blue);color:#fff}
.wide{width:100%}
.tagbtn{font:400 1.22rem/1 var(--label);letter-spacing:.025em;color:var(--blue);background:#fff;border:2px solid var(--blue);border-radius:999px;min-height:42px;padding:3px 17px 1px}
.tagbtn[aria-pressed=true]{background:var(--blue);color:#fff}
.tagbtn.out[aria-pressed=true]{background:#fff;border-color:var(--berry);color:var(--berry);text-decoration:line-through;text-decoration-thickness:2px}
.tags{display:flex;flex-wrap:wrap;gap:8px}
.tick{width:24px;height:24px;border:2px solid #98a9c6;border-radius:5px;flex:none;display:inline-grid;place-items:center;color:#fff0;background:#fff}
.tick .ic{width:16px;height:16px}
[aria-pressed=true]>.tick{border-color:var(--blue);background:var(--blue);color:#fff}
.tray{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));width:100%;border:5px solid var(--wood);background:var(--wood);box-shadow:0 1px 0 #cfc6bd,0 2px 3px #6a4a3a33,0 18px 34px -14px #6a4a3a66;border-radius:3px}
.c1{grid-template-columns:minmax(0,1fr)}.c2{grid-template-columns:repeat(2,minmax(0,1fr))}.c4{grid-template-columns:repeat(4,minmax(0,1fr))}.c6{grid-template-columns:repeat(6,minmax(0,1fr))}.c7{grid-template-columns:repeat(7,minmax(0,1fr))}
.bin{position:relative;display:block;min-width:0;background:#fbf9f7}
.cell{display:block;width:100%;aspect-ratio:1;object-fit:cover;transition:opacity .22s}
.tag{position:absolute;left:50%;bottom:3.5%;transform:translateX(-50%);width:max-content;max-width:92%;padding:5px 9px 2px;background:#fff;color:var(--ink);font:400 1.18rem/1.02 var(--label);letter-spacing:.02em;text-align:center;border-radius:2px;box-shadow:0 1px 0 #d9d2cb,0 2px 5px #3b241a59}
.tag small{display:block;font:500 .82rem/1.2 Outfit,Arial,sans-serif;letter-spacing:0;padding:1px 0 3px;color:var(--soft)}
button.bin{z-index:0}
button.bin[aria-pressed=true]:after,.shelf3 button[aria-pressed=true]:after{content:"";position:absolute;inset:0;border:4px solid var(--blue);border-radius:3px;pointer-events:none}
[aria-pressed=true]>.tag{background:var(--blue);color:#fff}
[aria-pressed=true]>.tag small{color:#dce8fb}
[aria-pressed=true]>.tag:before{content:"";display:inline-block;width:.72em;height:.62em;margin-right:.32em;background:currentColor;clip-path:polygon(0 54%,14% 38%,37% 62%,85% 4%,100% 18%,38% 96%)}
.row{grid-column:1/-1;display:grid;grid-template-columns:repeat(3,minmax(0,1fr))}
.row .tag{left:2.2%;transform:none;text-align:left;font-size:1.5rem;padding:7px 13px 3px;bottom:7%}
.row .tag small{font-size:.95rem}
.small .bin.off .cell,.small .bin[aria-pressed=true] .cell,.fav[aria-pressed=false] .cell{opacity:.13}
.small .bin[aria-pressed=true]:after{border-color:var(--berry);border-width:2px}
.count{font-size:1rem;margin-bottom:10px}.count b{font-weight:600}
.under{margin-top:12px}
.mix .isnew .tag{background:var(--gold);color:#3b2f00}
.mix .isnew .tag small{color:#3b2f00}
.card{position:absolute;inset:19% 17% 21% 19%;display:grid;place-content:center;text-align:center;background:#fff;color:var(--ink);font:600 .95rem/1 Outfit,Arial,sans-serif;transform:rotate(-4deg);box-shadow:0 1px 1px #3b241a40,2px 5px 9px #3b241a40}
.card i{font:normal 1.9rem/.95 var(--f);font-variant:small-caps;color:var(--blue);padding-bottom:3px}
.page{display:grid;padding:16px 16px 0}
.top{display:flex;align-items:center;gap:16px;min-height:32px;font-size:.98rem;color:var(--soft)}
.backlink{display:inline-flex;align-items:center;gap:7px;min-height:44px;margin-block:-6px;color:var(--blue);font-weight:600}
.backlink svg{width:8px}
.ask{padding:4px 0 18px}
.intro{font-size:1.08rem;line-height:1.45;margin-top:7px;color:var(--ink);text-wrap:pretty}
.part{margin-top:26px}
.part h2,.more h2{font:600 1.13rem/1.3 Outfit,Arial,sans-serif;color:var(--ink);margin-bottom:11px}
.part .hint{margin:-7px 0 12px}
.hint,.info{color:var(--soft);font-size:.98rem;line-height:1.5}
.info{margin-top:18px}.info b{color:var(--ink);font-weight:600}
.missing,.error:not(:empty){color:var(--berry);font-weight:500;line-height:1.4;margin-top:16px}
.error:not(:empty){margin:0 0 12px}
.go{position:sticky;bottom:0;z-index:3;background:#fff;margin:24px -16px 0;padding:12px 16px max(14px,env(safe-area-inset-bottom));border-top:1px solid var(--line)}
.small:not(.tray){display:flex;justify-content:center;gap:26px;padding:13px 0 2px}
.checks3{margin-top:16px;border-bottom:1px solid var(--line)}
.checkrow{display:flex;align-items:center;gap:14px;width:100%;min-height:58px;padding:9px 0;border-top:1px solid var(--line)}
.checkrow b{display:block;font-weight:600;color:var(--ink)}
.checkrow span span{display:block;color:var(--soft);font-size:.95rem;line-height:1.35}
.flat{margin-top:0}.flat .checkrow{min-height:50px}
.splits{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
.splits button{font:400 1.15rem/1 var(--label);letter-spacing:.02em;text-align:center;color:var(--ink);padding-bottom:4px;min-height:44px}
.strip{display:flex;border:4px solid var(--wood);margin-bottom:9px;box-shadow:0 1px 4px #6a4a3a4d;border-radius:2px}
.strip .cell{flex:1 1 0;min-width:0;height:48px;aspect-ratio:auto;object-position:50% 45%}
.splits [aria-pressed=true]{color:var(--blue)}.splits [aria-pressed=true] .strip{outline:3px solid var(--blue)}
.pairing{display:grid;grid-template-columns:104px minmax(0,1fr);gap:16px;align-items:center}
.pairing h2,.pairing .hint{margin:0}.pairing .checkrow{border:0;min-height:44px;padding:4px 0 0}
.shelf3{display:grid;grid-template-columns:.86fr 1fr 1.2fr;grid-template-rows:1fr auto auto;background:linear-gradient(90deg,#d9d2cb66,#fff0 9%),linear-gradient(#d9d2cb70,#fff0 12%),linear-gradient(#f8f6f3,#fdfcfb);border:8px solid var(--wood);border-bottom:0;border-radius:3px 3px 0 0;box-shadow:0 0 0 1px #e3dcd5}
.shelf3 button{display:grid;grid-row:span 3;grid-template-rows:subgrid;position:relative;text-align:center;padding-top:26px}
.shelf3 img{display:block;align-self:end;justify-self:center;width:88%;filter:drop-shadow(5px 3px 6px #5a3b2e4d)}
.shelf3 .size3 img{width:78%}.shelf3 .size5 img{width:86%}.shelf3 .size10 img{width:94%}
.shelf3 .tag{position:static;transform:none;width:100%;max-width:none;border-radius:0;border-top:7px solid #ebe5df;box-shadow:0 2px 3px #6a4a3a40;font-size:1.5rem;padding:9px 4px 5px}
.shelf3 .tag small{font-size:1rem;font-weight:600;color:var(--ink)}
.shelf3 [aria-pressed=true]>.tag{border-top-color:var(--blue)}
.shelf3 [aria-pressed=true]>.tag small{color:#fff}
.shelf3 .split{background:#fff;font-size:.93rem;line-height:1.4;color:var(--soft);padding:10px 4px 12px}
.mix .tag,.shelf3 .tag{font-family:Outfit,Arial,sans-serif;font-weight:600;letter-spacing:0}
.mix .tag{font-size:1rem;padding:4px 9px}.mix .tag small{padding:1px 0 0}
.shelf3 .tag{font-size:1.2rem;padding:9px 4px 8px}.shelf3 .tag small{padding:2px 0 0}
.receipt{margin-top:20px}
.mixrow{display:grid;grid-template-columns:minmax(0,1fr) auto 48px;gap:4px 14px;align-items:baseline;padding:12px 0;border-top:1px solid var(--line)}
.mixrow b{font-weight:600}
.mixrow div>span{display:block;color:var(--soft);font-size:.96rem;line-height:1.4;margin-top:2px}
.mixrow .g{font-weight:500;color:var(--ink)}
.swap{justify-self:end}
.sum{border-top:2px solid var(--ink);grid-template-columns:minmax(0,1fr) auto}.sum .g{font-size:1.4rem;font-weight:600;color:var(--blue)}
.mixrow .pork,.pork,.desc .pork{color:var(--berry);font-weight:500;font-size:.92rem}
.fresh{display:table;font-style:normal;font-weight:600;font-size:.88rem;color:#3b2f00;background:var(--gold);border-radius:2px;padding:1px 7px;margin:2px 0 3px;white-space:nowrap}
.rate{display:grid;grid-template-columns:104px minmax(0,1fr);gap:16px;padding:16px 0;border-top:1px solid var(--line);align-items:center}
.rate:first-child{border-top:0;padding-top:4px}
.rate .bin{border:4px solid var(--wood);box-shadow:0 1px 4px #6a4a3a59;border-radius:2px}
.say b{display:block;font-weight:600;font-size:1.08rem;line-height:1.25}
.say>span{display:block;color:var(--soft);font-size:.96rem;line-height:1.35;margin-top:2px}
.seg{display:grid;grid-template-columns:1.1fr .75fr 1.15fr;margin-top:10px;border:2px solid var(--blue);border-radius:999px;overflow:hidden;color:var(--blue)}
.seg button{font:400 1.13rem/1 var(--label);letter-spacing:.02em;text-align:center;min-height:42px;padding:3px 4px 0;white-space:nowrap}
.seg button+button{border-left:2px solid var(--blue)}
.seg [aria-pressed=true]{background:var(--blue);color:#fff}
.seg :focus-visible{outline-offset:-4px}
.fav .tag{font-size:1.02rem;padding:5px 7px 2px}
button.fav[aria-pressed=true]:after{display:none}
.fav[aria-pressed=true]>.tag{background:#fff;color:var(--ink)}.fav[aria-pressed=true]>.tag:before{background:var(--blue)}
.fav[aria-pressed=false]>.tag{color:var(--soft);text-decoration:line-through}
.fav>.tag small,.fav[aria-pressed=true]>.tag small{color:var(--berry)}
.scale{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));position:relative}
.scale:before{content:"";position:absolute;left:10%;right:10%;top:20px;height:4px;border-radius:2px;background:linear-gradient(90deg,#f39ab9,#f9c65a 50%,#b9d24d)}
.scale button{position:relative;display:grid;justify-items:center;align-content:start;gap:7px;text-align:center;font-size:.92rem;line-height:1.2;color:var(--soft);padding:11px 2px 4px}
.scale i{width:22px;height:22px;border-radius:50%;background:#fff;border:2px solid #98a9c6}
.scale [aria-pressed=true]{color:var(--blue);font-weight:600}
.scale [aria-pressed=true] i{border:7px solid var(--blue)}
.veil2{position:absolute;inset:0;z-index:6;background:#101e4280}
.dlg{position:absolute;inset:0;margin:auto;z-index:7;display:flex;flex-direction:column;background:#fff;border-radius:14px;height:fit-content;max-height:min(94%,780px);width:min(94%,510px);box-shadow:0 24px 90px #0e264c40}
.dlg:focus{outline:0}
.icon{display:inline-grid;place-items:center;width:44px;height:44px;color:var(--blue);flex:none}
.dlg-top{display:flex;justify-content:space-between;align-items:center;padding:16px 14px 12px 22px}
.dlg-top h2{font:400 2rem/1.1 var(--f)}
.dlg .hint{padding:0 22px 14px}
.scroll{overflow:auto;padding:0 22px;overscroll-behavior:contain}
.dlg-end{border-top:1px solid var(--line);padding:16px 22px 20px}
.dlg-end .info{margin:0 0 12px}
.line{display:flex;width:100%;align-items:center;gap:14px;min-height:78px;padding:9px 3px;border-top:1px solid var(--line)}
.scroll button.line{outline-offset:-3px}
.scroll .line[aria-pressed=true]{background:#fdf3f7}
.scroll [aria-pressed=true]>.tick{background:var(--berry);border-color:var(--berry)}
.line .photo{width:72px;height:60px}
.photo{display:block;object-fit:contain;max-width:100%}
.desc{display:grid;gap:3px;flex:1;min-width:0}
.desc b{font-weight:600;line-height:1.2}
.desc>span{font-size:.95rem;color:var(--soft);line-height:1.35}
.toast:not(:empty){position:absolute;z-index:8;bottom:96px;left:50%;transform:translateX(-50%);background:var(--ink);border-radius:6px;padding:13px 20px;color:#fff;text-align:center;max-width:90%;width:max-content}
@media(max-width:700px){.quiz{inset:0;width:100%;height:100%;border-radius:0}}
@container quiz (max-width:899px){
.top{position:sticky;top:0;z-index:4;background:#fff;min-height:60px;margin:-16px -16px 0;padding:0 72px 0 16px}.backlink{margin-block:0}
.shut{top:8px;right:8px}
h1{font-size:clamp(2.2rem,10cqw,2.9rem)}
.page{max-width:640px;margin:auto;width:100%;min-height:100cqh;grid-template-rows:auto auto auto 1fr auto}
.stage .tray,.shelf3{margin-inline:-8px;width:calc(100% + 16px)}
}
@container quiz (max-width:379px){.tag{font-size:1.06rem}.fav .tag{font-size:.94rem}.row .tag{font-size:1.35rem}.rate{grid-template-columns:84px minmax(0,1fr);gap:12px}.seg button{font-size:1.04rem}.splits button{font-size:1.06rem}.scale button{font-size:.86rem}.shelf3 .split{font-size:.86rem}}
@container quiz (max-width:560px){.c3>.bin:not(.row,.fav)>.tag{font-size:1.1rem;padding:5px 7px 2px;letter-spacing:.01em}.mix.c3>.bin>.tag{font-size:1rem!important;padding:4px 9px!important}}
.only4{display:none}
@container quiz (min-width:900px){
.counter{background:linear-gradient(90deg,#fff 43%,var(--pink) 43%)}
.page{grid-template:"top stage" auto "ask stage" auto "more stage" auto "go stage" 1fr/43fr 57fr;padding:0;min-height:100cqh}
.top{grid-area:top;padding-top:34px}.ask{grid-area:ask;padding:12px 0 0}.more{grid-area:more}.go{grid-area:go;position:static;margin:28px 0 0;padding-block:0 44px;border:0;background:none}
.top,.ask,.more,.go{padding-left:var(--side);padding-right:clamp(28px,4cqw,56px)}
.stage{grid-area:stage;align-self:start;position:sticky;top:0;padding:64px var(--side) 40px clamp(28px,4cqw,56px)}
h1{font-size:clamp(2.7rem,4.7cqw,3.5rem)}
.intro{font-size:1.15rem}
.stage .tray{max-width:min(100%,calc(100cqh - 120px));min-width:min(100%,480px)}
.only4{display:block}.only3{display:none}
.c4x{grid-template-columns:repeat(4,minmax(0,1fr))}.stage .tray.c4x{max-width:none}
.stage .m1{max-width:380px;min-width:0}
.rating{background:#fff;padding:12px 26px;box-shadow:0 14px 30px -16px #6a4a3a59;border-radius:3px}
.rate{grid-template-columns:112px minmax(0,1fr);gap:20px}
.seg{max-width:380px}
.shelf3 button{padding-top:34px}
.shelf3 .size3 img{width:66%}.shelf3 .size5 img{width:70%}.shelf3 .size10 img{width:74%}
.toast:not(:empty){bottom:28px}
}
@media(hover:hover){
.primary:hover{background:#003884}.secondary:hover,.tagbtn:not([aria-pressed=true]):hover{background:#e9f1fc}
button.bin:not([aria-pressed=true]):hover .tag{background:#e9f1fc}
.link:hover,.small a:hover{text-decoration-thickness:2px}
}
@media(prefers-reduced-motion:no-preference){
.enter .stage{animation:setdown .34s cubic-bezier(.2,.8,.3,1)}
@keyframes setdown{from{transform:translateY(16px);opacity:.3}}
}`;
// Editorial tasting notes. Taste and product labels come from catalog.js.
// A rating of 1 is a fruity tang, 2 is a sharper finish.
const flavors={Berries:[106,99,111,104,122,93,108,107,125,121],Peach:[109],Apple:[101],Melon:[117,113],Cherry:[116],Lemon:[118,122],'Mixed fruit':[103,102,112,118,119,115,100,92],Rhubarb:[105],Cola:[124,90],Pear:[123],Pineapple:[114],'Banana toffee':[110],Liquorice:[107],Bubblegum:[120]};
const labels=id=>Object.keys(flavors).filter(f=>flavors[f].includes(id));
const textures={Soft:[91,103,109,117,122,124,108,123,119,110,120,121],Chewy:[91,93,99,101,102,104,105,106,109,111,112,113,116,118,125,115,107,114,100,90,92],'Filled center':[104,105,111],'Sugar-coated':[93,99,101,103,109,111,112,116,117,124,119,125,115,114,90,92,120]};
const finish={111:1,112:2,113:1,116:2,117:2,118:1,122:1,124:1,123:1,119:1,125:1,115:1,114:2,90:1,92:1,120:1};
const names=['','Fruity tang','Big pucker'];
const hasBite=(id,b)=>textures[b]?.includes(id);
const pairings={
 Berries:['Cherry','Rhubarb','Peach','Lemon','Apple','Melon'],
 Cherry:['Berries','Apple','Rhubarb','Peach','Mixed fruit','Cola'],
 Apple:['Peach','Cherry','Rhubarb','Berries','Lemon','Pear'],
 Peach:['Apple','Melon','Berries','Mixed fruit','Cherry','Pear'],
 Lemon:['Berries','Mixed fruit','Melon','Apple','Peach','Cola'],
 Melon:['Peach','Mixed fruit','Lemon','Berries','Apple','Pineapple'],
 'Mixed fruit':['Melon','Lemon','Peach','Apple','Berries','Pineapple'],
 Rhubarb:['Berries','Apple','Cherry','Peach','Lemon','Pear'],
 Cola:['Cherry','Lemon','Berries','Mixed fruit','Peach','Bubblegum'],
 Pear:['Apple','Peach','Berries','Rhubarb','Lemon','Melon'],
 Pineapple:['Mixed fruit','Melon','Peach','Lemon','Berries','Banana toffee'],
 'Banana toffee':['Berries','Peach','Pear','Cola','Mixed fruit','Melon'],
 Liquorice:['Berries','Cherry','Lemon','Cola','Apple','Mixed fruit'],
 Bubblegum:['Mixed fruit','Berries','Cola','Melon','Lemon','Peach']
};
// Rank a discovery against the full preference set. Lead flavor has twice the influence.
function affinity(a,id){
 const target=labels(id);
 if(!a.likes.length||!target.length)return 0;
 let total=0,weight=0;
 for(const f of a.likes){
  const w=a.star===f?2:1;
  total+=w*target.reduce((v,t)=>{const i=pairings[f].indexOf(t);return v+(i<0?0:6-i)},0)/target.length;
  weight+=w;
 }
 return Math.round(10*total/weight);
}
// catalog: the candies as the shop has them right now (GET /wp-json/fika/v1/quiz/data), passed in when the quiz opens
const onShelf=p=>p.stock;
const product = id => catalog.find(p=>p.id===id);
const money = cents => '$'+(cents/100).toFixed(2);
const wt = n => n>=10?n/10+' kg':n*100+' g';
const ready = p=>p.kind==='ready-mix';
const price = list=>money(list.reduce((v,i)=>v+product(i).price,0));
const weight = list=>wt(list.reduce((v,i)=>v+(ready(product(i))?5:1),0));
const count = (list,id)=>list.filter(x=>x===id).length;
const diets={'gelatin-free':'Gelatin-free','gluten-free':'Gluten-free',vegan:'Vegan'};
const note={109:'Sugary peach slices',99:'Sugar-coated strawberry',106:'Chewy forest berries',103:'Fruity sugar rings',102:'Tropical gummies',101:'Sugared apple',104:'Chewy strawberry',105:'Chewy rhubarb',91:'Soft and sweet',93:'Sugared raspberry',117:'Tangy melon slices',116:'Tart cherry gummies',113:'Sour watermelon',111:'Tangy strawberry',112:'Mixed fruit with a kick',118:'Zesty lemon and fruit',122:'Lemon and raspberry',124:'Sour cola foam',108:'Soft berry foam',123:'Soft pear foam',119:'Sour mixed fruit',125:'Sour blue raspberry',115:'Swedish fish with a kick',110:'Banana and toffee foam',107:'Raspberry and salty liquorice',114:'Sour pineapple',100:'Classic fruity fish',90:'Fizzy cola',92:'Fizzy fruit',120:'Sour bubblegum',121:'Mini berry ovals'};
const sweets=[109,122,106,113,103,116,99,117,101,118,102,111,105,112,104,93,91,124,108,123,119,125,115,110,107,114,100,90,92,120,121].map(product);
const blank=()=>({taste:'',balance:'even',likes:[],star:'',avoid:[],rules:['gelatin-free'],skip:[],size:5,bite:'',kick:0,pairSide:'',extra:false});
const matches=(a,id)=>a.likes.filter(f=>flavors[f].includes(id));
const inTaste=(a,p)=>a.taste==='both'||p.kind===a.taste;
const valid=(bag,items)=>items.every(id=>product(id)&&onShelf(product(id))&&count(bag,id)+count(items,id)<=product(id).max);
const eligible=(a,bag=[])=>sweets.filter(p=>onShelf(p)&&inTaste(a,p)&&a.rules.every(r=>p.tags.includes(r))&&!a.skip.includes(p.id)
 &&!a.avoid.some(f=>flavors[f].includes(p.id))&&count(bag,p.id)<p.max);
const missingSide=a=>{
 if(a.taste!=='both'||!a.likes.length)return '';
 return ['sweet','sour'].find(side=>!a.likes.some(f=>flavors[f].some(id=>product(id).kind===side&&onShelf(product(id)))))||'';
};
const missingLikes=(a,bag)=>a.likes.filter(f=>!eligible(a,bag).some(p=>flavors[f].includes(p.id)));
const isPair=(a,id)=>a.likes.length>0&&!matches(a,id).length;
function role(a,id){
 if(!isPair(a,id))return 'direct';
 if(!affinity(a,id))return '';
 if(a.pairSide)return a.pairSide===product(id).kind&&a.pairSide===missingSide(a)?'side':'';
 return a.extra?'extra':'';
}
function sensory(a,bag){
 const pool=eligible(a,bag).filter(p=>role({...a,extra:false},p.id));
 const bites=Object.keys(textures).filter(b=>pool.some(p=>hasBite(p.id,b))&&pool.some(p=>!hasBite(p.id,b)));
 const askKick=[1,2].every(k=>pool.some(p=>finish[p.id]===k));
 return {bites,askKick,ask:!!bites.length||askKick};
}
function splits(a){
 if(a.taste==='sweet')return [a.size];
 if(a.taste==='sour')return [0];
 if(a.balance==='even')return [...new Set([Math.floor(a.size/2),Math.ceil(a.size/2)])];
 return [Math.round(a.size*(a.balance==='sweet'?2:1)/3)];
}
// Score individual products with diminishing returns for repeats. Respect explicit
// flavors before sensory preferences, then use variety to break close calls.
function value(a,p,n,kind){
 const paired=kind!=='direct',id=p.id;
 const bite=a.bite&&hasBite(id,a.bite)?22:0;
 const tang=a.kick&&a.kick===finish[id]?26:0;
 const blend=!paired&&a.likes.length&&labels(id).some(f=>!a.likes.includes(f));
 const fit=(paired?affinity(a,id):0)+bite+tang-(blend?14:0)-(p.tags.includes('pork-gelatin')?9:0);
 return n*fit+12-n*(n-1)*1.6;
}
function distribution(a,portions){
 if(portions.length<2)return 0;
 // Each unit is half a scoop so a dual-flavor product is never counted twice.
 const total=portions.reduce((v,n)=>v+n,0)/2;
 const lead=a.likes.indexOf(a.star),k=portions.length;
 const target=lead<0?total/k:Math.max(total/k,Math.min(Math.ceil(total*.6),total-k+1));
 const other=lead<0?target:(total-target)/(k-1);
 const error=portions.reduce((v,n,i)=>v+(n/2-(i===lead?target:other))**2,0);
 return -Math.round(error*100);
}
const shares=(a,id)=>{
 const hit=matches(a,id);
 return a.likes.map(f=>hit.includes(f)?2/hit.length:0);
};
function candidates(a,bag){
 return eligible(a,bag).map(p=>({p,kind:role(a,p.id),unit:shares(a,p.id),limit:p.max-count(bag,p.id)})).filter(x=>x.kind);
}
function acceptable(a,split,extra,parts){
 return splits(a).includes(split)&&extra===Number(a.extra)&&parts.every(n=>n>0);
}
// Bounded dynamic programming. For each combination of amount, sweet scoops,
// discovery count and flavor shares, retain the best feasible partial bag.
// Future options depend only on that state because each SKU is visited once.
function plan(a,bag=[]){
 if(a.likes.length>3||!a.taste||a.extra&&(!a.likes.length||a.pairSide))return null;
 const s=splits(a),maxSweet=Math.max(...s),maxSour=a.size-Math.min(...s);
 const empty={ids:[],sweet:0,extra:0,parts:a.likes.map(()=>0),score:0};
 const states=new Map([[0,empty]]);
 for(const {p,kind,unit,limit} of candidates(a,bag)){
  const sweet=p.kind==='sweet',bonus=kind==='extra';
  for(const old of [...states.values()]){
   const max=Math.min(a.size-old.ids.length,limit,bonus?1-old.extra:Infinity,sweet?maxSweet-old.sweet:maxSour-(old.ids.length-old.sweet));
   for(let n=1;n<=max;n++){
    const total=old.ids.length+n,ns=old.sweet+(sweet?n:0),extra=old.extra+(bonus?n:0);
    const parts=old.parts.map((v,i)=>v+unit[i]*n);
    const key=parts.reduce((v,f)=>v*32+f,(total*12+ns)*2+extra);
    const score=old.score+value(a,p,n,kind);
    if(!states.has(key)||states.get(key).score<score-1e-7){
     states.set(key,{ids:old.ids.concat(Array(n).fill(p.id)),sweet:ns,extra,parts,score});
    }
   }
  }
 }
 let best=null,top=-Infinity;
 for(const {ids,sweet,extra,parts,score} of states.values()){
  if(ids.length!==a.size||!acceptable(a,sweet,extra,parts))continue;
  const rank=score+distribution(a,parts);
  if(rank>top+1e-7){top=rank;best=ids}
 }
 return best;
}
// Score a complete list independently so manual swaps obey the same constraints.
function scoreBag(a,bag,ids){
 if(ids.length!==a.size||!valid(bag,ids))return -Infinity;
 let sweet=0,extra=0,score=0;
 const parts=a.likes.map(()=>0),pool=candidates(a,bag);
 for(const id of new Set(ids)){
  const row=pool.find(c=>c.p.id===id);
  if(!row)return -Infinity;
  const {p,unit,kind}=row,n=count(ids,id);
  if(p.kind==='sweet')sweet+=n;
  if(kind==='extra')extra+=n;
  unit.forEach((v,i)=>parts[i]+=n*v);
  score+=value(a,p,n,kind);
 }
 return acceptable(a,sweet,extra,parts)?score+distribution(a,parts):-Infinity;
}
function swaps(a,bag,ids,index){
 return eligible(a,bag).filter(p=>p.id!==ids[index])
 .map(p=>({p,score:scoreBag(a,bag,ids.with(index,p.id))}))
 .filter(x=>Number.isFinite(x.score)).sort((x,y)=>y.score-x.score).map(x=>x.p);
}
function options(a,bag){
 return [3,5,10].map(size=>{
   const strict=plan({...a,extra:false,size},bag);
   const plus=a.likes.length&&!a.pairSide?plan({...a,extra:true,size},bag):null;
   return {size,strict,plus};
 });
}
// Returning customers: what their past mixes say about their taste, and their next mix.
// A customer is {orders:[{day,items}]}, oldest order first. items: [candy, scoops of 100 g], or one Ready Mix bag.
// Only for the owner's private preview, so the version for returning customers can be seen without an account:
const madeUp={orders:[
  {day:'24 September',items:[[124,2],[122,1],[116,1],[113,1]]},
  {day:'2 November',items:[[124,1],[122,1],[116,1],[111,1],[103,1]]},
  {day:'29 November',items:[[122,1],[116,1],[117,1],[118,1],[109,1]]}]};
const leanings={sweet:'Sweet only',msweet:'Mostly sweet',even:'Half & half',msour:'Mostly sour',sour:'Sour only'};
const sweetScoops={sweet:[5],msweet:[4],even:[2,3],msour:[1],sour:[0]};
const lastBag=c=>[...c.orders.at(-1).items].sort((x,y)=>y[1]-x[1]).map(i=>i[0]);
const timesHad=(c,id)=>c.orders.filter(o=>o.items.some(i=>i[0]===id)).length;
// s.rated {id:'love'|'fine'|'no'}, s.keep {id:true|false}, s.likes, s.lean and s.rules are null until the customer changes them
const freshTaste=()=>({rated:{},keep:{},likes:null,lean:'',rules:null});
function learn(c,s){
 const had=new Map();
 for(const o of c.orders)for(const [id,n] of o.items)had.set(id,(had.get(id)||0)+1+(n-1)*.5);
 const picks=[...had].filter(([id])=>!ready(product(id))).map(([id,base])=>({id,
  score:base+(s.rated[id]==='love'?4:s.rated[id]==='fine'?-1.5:0)})).sort((x,y)=>y.score-x.score);
 const fine=picks.filter(p=>s.rated[p.id]!=='no');
 const w=p=>Math.max(p.score,.2),sum=k=>k.reduce((v,p)=>v+w(p),0);
 let lean='even';
 const mixes=[...had.keys()].filter(id=>ready(product(id)));
 if(fine.length){
  const share=sum(fine.filter(p=>product(p.id).kind==='sweet'))/sum(fine);
  lean=share===1?'sweet':share===0?'sour':share>=.6?'msweet':share<=.4?'msour':'even';
 }else if(mixes.length)lean={96:'sweet',95:'sour',94:'even'}[mixes[0]]||'even';
 const tally={};
 for(const p of fine)for(const f of labels(p.id))tally[f]=(tally[f]||0)+w(p)/labels(p.id).length;
 const likes=Object.keys(tally).sort((x,y)=>tally[y]-tally[x]).slice(0,3);
 // Pork gelatin is only suggested to someone who has chosen it before, unless they change the label themselves.
 const pork=picks.some(p=>product(p.id).tags.includes('pork-gelatin'));
 const kept=p=>s.keep[p.id]??s.rated[p.id]!=='fine';
 return {known:[...had.keys()],mixes,picks:fine,favourites:fine.filter(kept),lean:s.lean||lean,likes:s.likes||likes,rules:s.rules||(pork?[]:['gelatin-free'])};
}
function allowed(t,s,bag=[]){
 const only=t.lean==='sweet'||t.lean==='sour';
 return sweets.filter(p=>onShelf(p)&&s.rated[p.id]!=='no'&&s.keep[p.id]!==false&&count(bag,p.id)<p.max
  &&t.rules.every(r=>p.tags.includes(r))&&(!only||p.kind===t.lean));
}
const isBubs=id=>product(id).name.startsWith('BUBS');
// how well a candy they have not had fits: their flavours first, then what goes with them, then the brand they buy
function fit(t,id){
 const hit=labels(id).filter(f=>t.likes.includes(f)).length;
 const flavour=hit?7:affinity({likes:t.likes,star:''},id)/12;
 // salty liquorice divides people, so it is only a surprise for someone who likes liquorice
 if(labels(id).includes('Liquorice')&&!t.likes.includes('Liquorice'))return -8;
 return flavour+(isBubs(id)&&t.favourites.some(f=>isBubs(f.id))?1:0);
}
const combos=(list,k)=>k===0?[[]]:list.flatMap((x,i)=>combos(list.slice(i+1),k-1).map(r=>[x,...r]));
// 500 g: three scoops they love and two new ones. Fewer favourites on the shelf means more new ones, and the reverse.
function nextMix(t,s,bag=[]){
 const pool=allowed(t,s,bag),open=new Set(pool.map(p=>p.id));
 const favs=t.favourites.filter(f=>open.has(f.id)).slice(0,9);
 const fresh=pool.filter(p=>!t.known.includes(p.id)).map(p=>({id:p.id,score:fit(t,p.id)})).sort((x,y)=>y.score-x.score).slice(0,14);
 const goal=sweetScoops[t.lean];
 for(const loved of [3,2,4,1,5,0]){
  let best=null,top=-Infinity;
  for(const set of combos(favs,Math.min(loved,favs.length))){
   const ids=set.map(f=>f.id);
   for(const f of set)if(ids.length<loved&&product(f.id).max-count(bag,f.id)>1)ids.push(f.id);
   if(ids.length!==loved)continue;
   const base=set.reduce((v,f)=>v+f.score,0);
   for(const extra of combos(fresh,5-loved)){
    const all=ids.concat(extra.map(e=>e.id)),sweet=all.filter(id=>product(id).kind==='sweet').length;
    const off=Math.min(...goal.map(g=>Math.abs(g-sweet)));
    const same=extra.filter((e,i)=>extra.slice(0,i).some(o=>labels(o.id).some(f=>labels(e.id).includes(f)))).length;
    const score=base+extra.reduce((v,e)=>v+e.score,0)-off*5-same*2;
    if(score>top+1e-7){top=score;best=all}
   }
  }
  if(best)return best;
 }
 return null;
}
const soldOut=t=>t.favourites.filter(f=>!onShelf(product(f.id))).map(f=>f.id);
function nextSwaps(t,s,bag,ids,index){
 const rest=ids.toSpliced(index,1);
 return allowed(t,s,bag).filter(p=>p.id!==ids[index]&&count(bag,p.id)+count(rest,p.id)<p.max)
  .sort((x,y)=>rank(y.id)-rank(x.id));
 function rank(id){const f=t.favourites.find(p=>p.id===id);return (ids.includes(id)?-20:0)+(f?8+f.score:fit(t,id))}
}
// The taste quiz on the shop: opens in a panel over the page, from the button at the bottom left.
// boot(data) runs once, on the first click. Everything lives in a shadow root, so the page's styles and the quiz's
// never touch. data: {css,pics,candies,me,saved,preview,in,account,own,api,nonce} (see fika-quiz.php).
const PICS=SITE.pics;
const host=document.createElement('div');host.id='fkqz';
const root=host.attachShadow({mode:'open'});
root.innerHTML=`<style>${SITE.css}</style><div class="veil" data-do="shut"></div>
<section class="quiz" role="dialog" aria-modal="true" aria-label="Find my mix">
${SITE.preview?'<div class="prev"></div>':''}
<div class="frame"><div class="scroller"><main tabindex="-1"></main></div>
<button class="shut" data-do="shut" aria-label="Close"></button>
<div class="veil2" data-do="close" hidden></div><section class="dlg" role="dialog" aria-modal="true" aria-labelledby="dlg-title" tabindex="-1" hidden></section>
<div class="toast" role="status"></div></div></section>`;
const $=sel=>root.querySelector(sel);
const main=$('main'),scroller=$('.scroller');
const paths={
 bag:'M4 8h16l1 13H3L4 8zM8 9V6a4 4 0 1 1 8 0v3',
 person:'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M3 21c0-5 4-8 9-8s9 3 9 8',
 truck:'M2 17V5h12v12h-4m-4 0H2m12 0h1m4 0h3v-5l-3-4h-5m4 0v4h4M10 17a2 2 0 1 1-4 0 2 2 0 1 1 4 0m9 0a2 2 0 1 1-4 0 2 2 0 1 1 4 0',
 shine:'M10 2Q9 11 2 12q7 1 8 10 1-9 8-10-7-1-8-10ZM19 2v6m-3-3h6',
 menu:'M3 6h18M3 12h18M3 18h13',check:'m5 12 5 5 10-10',close:'m5 5 14 14M5 19 19 5',plus:'M4 12h16m-8-8v16',minus:'M4 12h16',
 swap:'M20 10a8 8 0 0 0-14-3L4 9m0-5v5h5M4 14a8 8 0 0 0 14 3l2-2m0 5v-5h-5',
 plant:'M12 21c0-9 7-13 7-13m-7 8c-2-9 4-12 10-13 0 8-1 13-10 13zm-1 1C3 17 3 12 2 8c4 0 8 2 9 9z',
 wheat:'m2 2 20 20M4 20l6-6m6-6 3-3m-5 1q0-4 7-4-1 7-5 7m-4 7c-5 2-8 0-8-6 3 0 5 1 5 4m-1 3q2 5 9 3',
 heart:'M12 21 4 13C-3 6 6-2 12 6c6-8 15 0 8 7z'
};
const icon=k=>`<svg class="ic" viewBox="0 0 24 24" fill="none" aria-hidden="true" stroke="currentColor" stroke-width="${k==='check'?3:1.8}" stroke-linejoin="round" stroke-linecap="round"><path d="${paths[k]}"/></svg>`;
const photo=(id,c='')=>`<img class="photo ${c}" src="${product(id).img}" alt="" draggable="false">`;
const cell=(id,c='')=>`<img class="cell ${c}" src="${PICS}${id}.webp" alt="" draggable="false">`;
const spare='<span class="bin">'+cell('empty')+'</span>';
const tag=(t,sub='')=>`<b class="tag">${t}${sub?'<small>'+sub+'</small>':''}</b>`;
// bins in rows of cols, empty compartments make up the last row
const tray=(bins,cols,label,cl='')=>{
 const n=bins.length,fill=c=>(c-n%c)%c,big=cols===3&&n>9,s3=fill(cols),s4=big?fill(4):s3; // over nine: four across on a computer
 const rest=Array.from({length:Math.max(s3,s4)},(_,i)=>i>=s3?spare.replace('bin','bin only4'):i>=s4?spare.replace('bin','bin only3'):spare).join('');
 return `<div class="tray c${cols} ${big?'c4x':''} ${cl}" role="group" aria-label="${label}">${bins.join('')}${rest}</div>`;
};
const bin=(key,val,sel,name,pics,sub='',cl='')=>`<button class="bin ${cl}" ${action(key,val,sel)}>${pics}${tag(name,sub)}</button>`;
const tagbtn=(key,value,sel,label,cl='')=>`<button class="tagbtn ${cl}" ${action(key,value,sel)}>${label}</button>`;
const checkrow=(key,value,sel,t,sub='')=>`<button class="checkrow" ${action(key,value,sel)}>${tick}<span><b>${t}</b>${sub?`<span>${sub}</span>`:''}</span></button>`;
const part2=(t,inner,hint='')=>`<div class="part"><h2>${t}</h2>${hint?`<p class="hint">${hint}</p>`:''}${inner}</div>`;
// one page of the quiz: words and controls on the left, the tray on the right; one column on a phone
const sheet=({cl='',back='',count='',ask,stage='',more='',go=''})=>`<section class="counter ${cl}"><div class="page">
 <div class="top">${back}<span>${count}</span></div><div class="ask">${ask}</div><div class="stage">${stage}</div><div class="more">${more}</div><div class="go"><div role="alert" class="error"></div>${go}</div></div></section>`;
const tick=`<span class="tick">${icon('check')}</span>`;
const action=(key,value='',active)=>`data-do="${key}" data-key="${value}" ${active!=null?'aria-pressed="'+active+'"':''}`;
const btn=(k,txt,cl='primary',v)=>`<button class="${cl}" ${action(k,v)}>${txt}</button>`;
const ext=(url,txt,rest='')=>`<a href="${url}" target="_blank" rel="noopener" ${rest}>${txt}</a>`;
$('.shut').innerHTML=icon('close');
const tastes={sweet:'Sweet only',sour:'Sour only',both:'A bit of both'};
// me: the logged-in customer's own delivered orders. who: whose bags the returning version uses.
const me=SITE.me&&SITE.me.orders.length?SITE.me:null;
let who=me||madeUp,page=me?'returning':'quiz';
let step=1,a=blank(),mix=[],bag=[],added=false,timer;
let part=1,mine=startTaste(),nmix=[],nadded=false,allRows=false;
// what they told us before (saved with their account)
function startTaste(){
 const t=freshTaste(),s=me&&who===me&&SITE.saved;
 return s?{...t,...s,rated:{...s.rated},keep:{...s.keep}}:t;
}
let saving;
function keepTaste(){
 if(!me||who!==me)return;
 clearTimeout(saving);
 saving=setTimeout(()=>fetch(SITE.api+'/taste',{method:'POST',credentials:'same-origin',keepalive:true,headers:{'Content-Type':'application/json','X-WP-Nonce':SITE.nonce},body:JSON.stringify(mine)}).catch(()=>{}),700);
}

// ---- the shop's own bag (localStorage, shared with every shop page) ----
const KEY='fika_bag_v1';
function shopBag(){
 try{const s=JSON.parse(localStorage.getItem(KEY)||'null');if(s)return {bag:s.bag||{},meta:s.meta||{}}}catch{}
 return {bag:{},meta:{}};
}
// the shop bag as the quiz counts it: one entry per 100 g, or per Ready Mix bag
function syncBag(){
 bag=[];
 for(const [k,g] of Object.entries(shopBag().bag)){
  const m=/^(r?)w(\d+)$/.exec(k),p=m&&product(Number(m[2]));
  if(p)for(let n=Math.round(g/(m[1]?500:100));n>0;n--)bag.push(p.id);
 }
}
function add(ids){
 syncBag();
 if(!valid(bag,ids)){toast('That would go over the limit for one of these sweets.');return false;}
 const s=shopBag();
 for(const id of ids){
  const p=product(id),big=ready(p),k=(big?'rw':'w')+id;
  s.bag[k]=(Number(s.bag[k])||0)+(big?500:100);s.meta[k]={name:p.shop,price:p.price/(big?500:100)};
 }
 try{localStorage.setItem(KEY,JSON.stringify(s))}catch{toast('Your browser didn’t let us save the bag.');return false;}
 syncBag();
 window.dispatchEvent(new CustomEvent('fikabag',{detail:'quiz'}));
 if(!SITE.preview)try{window.fikaTrack?.('AddToCart',{value:ids.reduce((v,id)=>v+product(id).price,0)/100,currency:'USD',content_name:'Find my mix',content_ids:unique(ids).map(String)})}catch{}
 return true;
}
// another page of the shop (in the private preview, with its key)
const visit=url=>{const u=new URL(url,location.href);if(SITE.k)u.searchParams.set('fika_quiz_preview',SITE.k);location.href=u};
// the shop's bag drawer, or the bag page where there is no drawer
function openBag(){
 const link=document.querySelector('.fika-cart');
 if(document.getElementById('mxDrawer')&&link){shut();link.click();}
 else visit(SITE.own+'?bag=open');
}

const title=(t,sub)=>`<h1>${t}</h1><p class="intro">${sub}</p>`;
const mixCells={sweet:[109,106,99],sour:[122,112,116],both:[103,'mix-both',113]};
function taste(){
 const tell={sweet:'Soft, fruity and mellow',sour:'Give me that zing',both:'Sweet with a sour kick'};
 return {ask:title('Sweet or sour?','Tell us what you like and we’ll pick your first Fika mix.'),
 stage:tray(['sweet','both','sour'].map(k=>bin('taste',k,a.taste===k,tastes[k],mixCells[k].map(i=>cell(i)).join(''),tell[k],'row')),3,'Taste'),
 more:a.taste==='both'?part2('How should we split it?',`<div class="splits" role="group" aria-label="How should we split it?">${[['sweet',[109,106,122]],['even',[109,122]],['sour',[109,122,116]]].map(([k,ids])=>`<button ${action('balance',k,a.balance===k)}><span class="strip">${ids.map(i=>cell(i)).join('')}</span>${k==='even'?'Half & half':balanceNames[k]}</button>`).join('')}</div>`):SITE.in?'':`<p class="info">Ordered before? <a href="${SITE.account}">Log in</a> and we’ll start from your last bag.</p>`};
}
const listWords=items=>new Intl.ListFormat('en').format(items);
const splitText=ids=>{
 const n=ids.filter(i=>product(i).kind==='sweet').length;
 return [n?wt(n)+' sweet':'',ids.length>n?wt(ids.length-n)+' sour':''].filter(Boolean).join(' + ');
};
const group=(legend,key,values,current,name=legend)=>part2(legend,`<div class="tags" role="group" aria-label="${name}">${values.map(([v,l])=>tagbtn(key,v,current===v,l)).join('')}</div>`);
const balanceNames={sweet:'Mostly sweet',even:'About half & half',sour:'Mostly sour'};
const missing=()=>missingSide(a);
const tasteText=()=>a.taste==='both'?balanceNames[a.balance]:tastes[a.taste];
function favorite(){
 const side=missing();
 const bins=Object.entries(flavors).map(([name,ids])=>{const id=ids.find(i=>inTaste(a,product(i))&&onShelf(product(i)));return id?bin('flavor',name,a.likes.includes(name),name,cell(id)):''}).filter(Boolean);
 bins.push(bin('flavor','',!a.likes.length,'Surprise me',cell(a.taste==='both'?'mix-both':'mix-'+a.taste)));
 return {ask:title('Favourite flavours?','Pick up to three, or let us surprise you.'),stage:tray(bins,3,'Favourite flavours',bins.length>9?'many':''),
 more:(a.likes.length>1?group('Which should stand out?','star',[['','All equal'],...a.likes.map(f=>[f,f])],a.star,'Lead flavour'):'')+
 (side?part2('One more thing',tagbtn('side',side,a.pairSide===side,'Choose my '+side+' sweets for me'),`Your picks are all ${side==='sour'?'sweet':'sour'}. Pick a ${side} flavour too, or let Fika pair it.`):'')};
}
const whyNot=p=>{
 const miss=a.rules.filter(r=>!p.tags.includes(r)).map(r=>diets[r].toLowerCase());
 if(miss.length)return p.name+' isn’t labelled '+listWords(miss)+'.';
 const out=a.avoid.filter(f=>flavors[f].includes(p.id));
 return out.length?p.name+' has '+listWords(out).toLowerCase()+' in it.':p.name+' is at its limit in your bag.';
};
function rules(){
 const unavailable=missingLikes(a,bag);
 const allowed=Object.keys(flavors).filter(f=>!a.likes.includes(f)&&flavors[f].some(i=>inTaste(a,product(i))&&onShelf(product(i))));
 const all=sweets.filter(p=>onShelf(p)&&inTaste(a,p)),fits=eligible(a,bag),open=id=>fits.some(p=>p.id===id);
 const cols=all.length>8?6:4;
 return {ask:title('Anything to avoid?','We start with gelatin-free sweets. Tick any other labels you need.')+
 `<div class="checks3" role="group" aria-label="Required labels">${Object.entries(diets).map(([key,name],i)=>checkrow('diet',key,a.rules.includes(key),name,['Skip sweets made with gelatin','Only sweets labelled gluten-free','Only sweets labelled vegan'][i])).join('')}</div>`,
 stage:`<p class="count"><b>${fits.length} of ${all.length}</b> sweets fit. Tap one to leave it out.</p>`+tray(all.map(p=>`<button class="bin ${open(p.id)?'':'off'}" ${action(open(p.id)||a.skip.includes(p.id)?'leave':'whynot',p.id,a.skip.includes(p.id))} aria-label="${open(p.id)?'Leave out '+p.name:p.name+', left out'}">${cell(p.id)}</button>`),cols,'Sweets that fit','small')+
 `<p class="under">${btn('avoid','Choose from a list'+(a.skip.length?' ('+a.skip.length+' left out)':''),'link exclude')}</p>`,
 more:(allowed.length?part2('Any flavours to leave out?',`<div class="tags" role="group" aria-label="Exclude flavours">${allowed.map(f=>tagbtn('omit',f,a.avoid.includes(f),f,'out')).join('')}</div>`):'')+
 `<p class="info">${!a.rules.some(d=>d==='vegan'||d==='gelatin-free')?'<b>Some picks may contain pork gelatin.</b> ':''}We go by Fika’s product labels. For allergies, check with ${ext('https://wa.me/96179411565','Fika')} before ordering.</p>
 ${unavailable.length?`<p class="missing">We can’t include ${listWords(unavailable)} with these choices. Edit them or ${btn('jump','change flavours','link',2)}.</p>`:''}`};
}
function sensations(){
 const {bites,askKick}=sensory(a,bag);
 const sample={Soft:109,Chewy:106,'Filled center':104,'Sugar-coated':99};
 const pool=eligible(a,bag).filter(p=>role({...a,extra:false},p.id));
 const bins=bites.map(b=>{
  const ids=pool.filter(p=>hasBite(p.id,b)).map(p=>p.id);
  const id=ids.includes(sample[b])?sample[b]:ids.find(i=>!Object.values(sample).includes(i))||ids[0];
  return bin('bite',b,a.bite===b,b.replace('center','centre'),cell(id))});
 return {ask:title(bites.length?'Pick your bite':'How sour?','Choose what you’d like more of. Your flavours come first.'),
 stage:bins.length?tray(bins,2,'Texture'):tray([cell(122),cell(112)].map(c=>'<span class="bin">'+c+'</span>'),2,'Sour sweets'),
 more:(bins.length?`<div class="part">${tagbtn('bite','',!a.bite,'Any texture')}</div>`:'')+(askKick?group('How much of a sour kick?','kick',[[1,names[1]],[0,'Either'],[2,names[2]]],a.kick):'')};
}
function sizes(){
 const rows=options(a,bag),chosen=rows.find(row=>row.size===a.size);
 const extra=chosen.plus?.find(id=>isPair(a,id));
 const current=a.extra?chosen.plus:chosen.strict;
 const paired=current?.filter(id=>isPair(a,id))||[];
 return {ask:title('How much candy?','We fill it scoop by scoop, 100 g at a time.'),
 stage:`<div class="shelf3" role="group" aria-label="Bag size">${rows.map(({size,strict,plus})=>{
 const ids=size===a.size&&a.extra&&plus?plus:strict||plus;
 return `<button class="size${size}" ${action('size',size,size===a.size)} ${ids?'':'disabled'}><img src="${PICS}paperbag.webp" alt="" draggable="false">${tag(wt(size),ids?price(ids):'Not available')}<span class="split">${!ids?'Over the limit':!strict?'With a pairing':splitText(ids).replace(' + ',',<br>')}</span></button>`;
 }).join('')}</div>`,
 more:`${extra?`<div class="part pairing">${tray(['<span class="bin">'+cell(extra)+'</span>'],1,'Suggestion')}<div><h2>${chosen.strict?'Try something new?':'One more scoop needed'}</h2>
 <p class="hint">${chosen.strict?'Swap one scoop for':'We can fill '+wt(a.size-1)+' with your picks. Add 100 g of'} ${product(extra).name}. Same price.</p>
 ${checkrow('extra','',a.extra,'Add this scoop')}</div></div>`:''}
 ${a.pairSide&&paired.length?`<p class="info">Our ${a.pairSide} pairing includes ${listWords(unique(paired).map(id=>product(id).name))}.</p>`:''}
 ${rows.some(r=>!r.strict&&!r.plus)?'<p class="info">Some sizes go over the quantity limits for these picks.</p>':''}`};
}
const backLink=(k,v)=>`<button class="backlink" ${action(k,v)}><svg viewBox="0 0 8 12" aria-hidden="true"><path d="M6.500 1.500 2 6l4.500 4.500" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>Back</button>`;
function quiz(){
 if(step===6)return result();
 const skip=step===3&&!sensory(a,bag).ask;
 const label=step===5?'See my mix':step===4||skip?'Choose bag size':'Next';
 const short=step>=3&&!sensory(a,bag).ask;
 const v=[taste,favorite,rules,sensations,sizes][step-1]();
 return sheet({...v,cl:'q'+step,back:step>1?backLink('back'):'',count:'Question '+(short&&step===5?4:step)+' of '+(short?4:5),
 go:btn('next',label,'primary wide')+(step===1?'<div class="small">'+(me?btn('person','Start from my last bag','link','returning'):'')+btn('own','I’ll pick my own','link')+'</div>':'')});
}

const pork=p=>p.tags.includes('pork-gelatin')?'<span class="pork">Pork gelatin</span>':'';
const line=(p,sub)=>`${photo(p.id)}<span class="desc"><b>${p.name}</b><span>${sub}</span>${pork(p)}</span>`;
const unique=ids=>Array.from(new Set(ids));
// compartments for a finished mix: one per candy, with a small card in the space left over
function mixTray(ids,label,mark=()=>''){
 const list=unique(ids),m=list.length,c=m===1?1:m===2||m===4?2:3;
 const bins=list.map(id=>`<span class="bin ${mark(id)?'isnew':''}">${cell(id)}${tag(wt(count(ids,id)),mark(id))}</span>`);
 if(m%c)bins.push(`<span class="bin">${cell('empty')}<span class="card"><i>Fika</i>${weight(ids)}</span></span>`);
 return tray(bins,c,label,'mix m'+m);
}
function mixRow(id,ids,sub,swap){
 const p=product(id);
 return `<div class="mixrow"><div><b>${p.name}</b><span>${sub}</span>${pork(p)}</div><b class="g">${wt(count(ids,id))}</b>${swap||'<i></i>'}</div>`;
}
function why(id){
 const parts=[],hit=matches(a,id);
 if(isPair(a,id))parts.push('Paired with '+(a.star||listWords(a.likes)).toLowerCase());
 else if(hit.length){
  parts.push(labels(id).join(' + '));
  if(a.star&&hit.includes(a.star))parts.push('Your favourite');
 }else parts.push(note[id]);
 if(a.bite&&hasBite(id,a.bite))parts.push(a.bite.replace('center','centre'));
 if(a.kick&&finish[id]===a.kick)parts.push(names[a.kick]);
 return parts.join(' · ');
}
const textureWords={'Soft':'a soft bite',Chewy:'a chewy bite','Filled center':'a soft centre','Sugar-coated':'a sugar coating'};
const tangWords=['','a gentle tang','a sharp finish'];
function story(){
 const hits=f=>mix.filter(i=>flavors[f].includes(i)).length;
 const lead=a.star||a.likes[0],other=a.likes.filter(f=>f!==lead);
 const qty=lead?hits(lead):0;
 const leadIds=lead?unique(mix.filter(id=>flavors[lead].includes(id))):[];
 const add=mix.filter(i=>isPair(a,i));
 const text=[];
 const soft=mix.filter(i=>a.bite&&hasBite(i,a.bite));
 const tang=mix.filter(i=>a.kick&&finish[i]===a.kick);
 const both=soft.some(id=>tang.includes(id));
 const side=lead&&['sweet','sour'].find(s=>flavors[lead].filter(id=>onShelf(product(id))).every(id=>product(id).kind===s));
 const constrained=a.star&&a.taste==='both'&&side&&other.some(f=>hits(f)>=qty)&&mix.filter(i=>product(i).kind===side).length===qty;
 if(constrained){
  text.push(lead+' only comes in '+side+', so we gave it all '+wt(qty)+' of your '+side+' portion.');
 }else if(a.star&&leadIds.length===1&&qty<mix.length&&qty>=Math.max(...other.map(hits))){
  const traits=[soft.includes(leadIds[0])&&textureWords[a.bite],tang.includes(leadIds[0])&&tangWords[a.kick]].filter(Boolean);
  text.push('You put '+lead.toLowerCase()+' first, so we picked '+wt(qty)+' of '+product(leadIds[0]).name+'.');
  if(traits.length)text.push('It has '+listWords(traits)+'.');
  else if(!add.length&&other.length===1&&!mix.some(i=>matches(a,i).length>1))text.push('That leaves '+wt(mix.length-qty)+' for '+other[0].toLowerCase()+'.');
 }else if(a.star){
  text.push('Your favourite, '+lead.toLowerCase()+', features in '+wt(qty)+' of this mix.');
 }else if(a.likes.length===1){
  if(unique(mix).length===1)text.push('You chose '+lead.toLowerCase()+', so the whole '+weight(mix)+' is '+product(mix[0]).name+'.');
  else if(a.extra&&leadIds.length===1&&finish[leadIds[0]]&&finish[add[0]]){
   const contrast=finish[add[0]]-finish[leadIds[0]];
   const line=contrast<0?'adds a gentler tang':contrast>0?'adds a sharper kick':'keeps the same sour kick';
   text.push('We kept '+wt(qty)+' of '+product(leadIds[0]).name+'. Your scoop of '+product(add[0]).name+' '+line+'.');
  }
  else if(add.length)text.push('We paired '+wt(qty)+' of '+lead.toLowerCase()+' candy with '+wt(add.length)+' of '+listWords(unique(add).map(id=>product(id).name))+'.');
  else text.push('Every scoop includes '+lead.toLowerCase()+'.');
 }else if(a.likes.length>1){
  const separate=mix.every(id=>matches(a,id).length<2);
  if(separate)text.push('We picked '+listWords(a.likes.map(f=>wt(hits(f))+' of '+f.toLowerCase()))+'.');
  else text.push('We included '+listWords(a.likes.map(f=>f.toLowerCase()))+' with a two-flavour scoop.');
 }else text.push('You left the flavours open, so we picked '+(unique(mix).length===1?product(mix[0]).name:'a range of '+(a.taste==='both'?'sweet and sour':a.taste)+' favourites')+'.');
 if(a.bite&&!soft.length)text.push('This mix couldn’t include '+textureWords[a.bite]+'.');
 if(a.kick&&!tang.length)text.push('This mix couldn’t include '+tangWords[a.kick]+'.');
 if(soft.length&&tang.length&&!both)text.push('Different sweets give you '+textureWords[a.bite]+' and '+tangWords[a.kick]+'.');
 else if(text.length===1){
  if(both)text.push('You get '+textureWords[a.bite]+' and '+tangWords[a.kick]+'.');
  else if(soft.length)text.push('We chose '+wt(soft.length)+' with '+textureWords[a.bite]+'.');
  else if(tang.length)text.push('We chose '+wt(tang.length)+' with '+tangWords[a.kick]+'.');
 }
 return text.join(' ');
}
function result(){
 const choices=unique(mix).sort((x,y)=>count(mix,y)-count(mix,x)),order=choices.flatMap(id=>Array(count(mix,id)).fill(id));
 const rows=choices.map(id=>{
  const p=product(id),index=mix.indexOf(id),can=!added&&swaps(a,bag,mix,index).length;
  return mixRow(id,mix,why(id),can?`<button class="link swap" ${action('swap',index)} aria-label="Swap 100 g of ${p.name}">Swap</button>`:'');
 }).join('');
 return sheet({cl:'q6 done',back:backLink('jump',5),count:'Picked for you',ask:title('Your Fika mix',story()),stage:mixTray(order,'Your mix'),
 more:`<div class="receipt">${rows}<div class="mixrow sum"><div><b>${weight(mix)}</b><span>${splitText(mix)}${a.rules.length?' · '+a.rules.map(r=>diets[r]).join(', '):''}</span></div><b class="g">${price(mix)}</b></div></div>`,
 go:btn(added?'bag':'addMix',added?'View bag':'Add mix to bag · '+price(mix),'primary wide')+`<div class="small">${added?btn('shut','Keep shopping','link'):btn('edit','Fine-tune my mix','link')}${btn('reset','Start over','link')}</div>`});
}
function edit(){
 const rows=[[1,'Taste',tasteText()],[2,'Flavours',(listWords(a.likes)||'Surprise me')+(a.star?' · '+a.star+' first':'')],
 [3,'Filters',[...a.rules.map(k=>diets[k]),...a.avoid.map(f=>'No '+f),...a.skip.map(i=>'No '+product(i).name)].join(' · ')||'No filters']];
 if(sensory(a,bag).ask)rows.push([4,'Texture & tang',[a.bite.replace('center','centre'),names[a.kick]].filter(Boolean).join(' · ')||'Any']);
 rows.push([5,'Size & pairing',wt(a.size)+(a.extra?' · With a pairing':'')]);
 panel('Fine-tune my mix','<p class="hint">Change an answer to recalculate your mix.</p><div class="scroll">'+rows.map(([i,t,v])=>`<button class="line" ${action('jump',i)}><span class="desc"><b>${t}</b><span>${v}</span></span><b>Edit</b></button>`).join('')+'</div>');
}
// ---- returning customers ----
const rateWords={love:['heart','Loved it'],fine:['check','Fine'],no:['close','Not again']};
const learned=()=>learn(who,mine);
const nthOrder=n=>n===1?'You’ve ordered once':n===2?'You’ve ordered twice':'You’ve ordered '+n+' times';
function rateRow(id){
 const p=product(id);
 return `<div class="rate">${ready(p)?`<span class="bin whole">${cell({96:'mix-sweet',95:'mix-sour',94:'mix-both'}[id])}</span>`:'<span class="bin">'+cell(id)+'</span>'}<div class="say"><b>${p.name}</b><span>${ready(p)?'500 g Ready Mix':note[id]}</span>${pork(p)}
 <div class="seg" role="group" aria-label="${p.name}">${Object.entries(rateWords).map(([k,[,t]])=>`<button class="${k}" ${action('rate',id+','+k,mine.rated[id]===k)}>${t}</button>`).join('')}</div></div></div>`;
}
function rateStep(){
 const all=lastBag(who),list=all.length>9&&!allRows?all.slice(0,8):all; // a big bag: the eight they had most of first
 const n=all.filter(id=>mine.rated[id]).length;
 return {count:'Step 1 of 3',ask:title('How was your mix?','Tell us about your '+who.orders.at(-1).day+' bag. Your next mix learns from it.'),
 stage:`<div class="rating">${list.map(rateRow).join('')}${list.length<all.length?`<p class="under">${btn('allrows','Show the other '+(all.length-list.length),'link')}</p>`:''}</div>`,
 go:btn('part',n?'See my taste':'Skip for now',n?'primary wide':'secondary wide',2)+'<div class="small">'+btn('person','Start from scratch instead','link','quiz')+'</div>'};
}
function tasteStep(){
 const t=learned(),only=t.lean==='sweet'||t.lean==='sour';
 const shown=t.picks.slice(0,6);
 const open=Object.keys(flavors).filter(f=>flavors[f].some(i=>onShelf(product(i))&&(!only||product(i).kind===t.lean))||t.likes.includes(f));
 const bags=who.orders.length>1?'your bags tell':'your bag tells';
 return {count:'Step 2 of 3',back:backLink('part',1),
 ask:title('Your taste so far',shown.length?nthOrder(who.orders.length)+'. This is what '+bags+' us. Change anything that’s off.':'You’ve had our '+product(t.mixes[0]).name+'. Tell us which flavours you like and we’ll pick candy by candy.'),
 stage:shown.length?`<p class="count"><b>Your favourites.</b> Tap one to leave it out of your next mix.</p>`+tray(shown.map(({id})=>{
  const p=product(id),on=t.favourites.some(f=>f.id===id);
  return bin('keep',id,on,p.name.replace('BUBS ',''),cell(id),onShelf(p)?'':'Sold out now','fav')}),3,'Your favourites'):tray([['mix-sweet'],['mix-both'],['mix-sour']].map(([c])=>'<span class="bin">'+cell(c)+'</span>'),3,'Sweets'),
 more:part2('Sweet or sour?',`<div class="scale" role="group" aria-label="Sweet or sour?">${Object.entries(leanings).map(([k,l])=>`<button ${action('lean',k,t.lean===k)}><i></i><span>${l}</span></button>`).join('')}</div>`)+
 part2('Flavours you like',`<div class="tags" role="group" aria-label="Flavours you like">${open.map(f=>tagbtn('nlike',f,t.likes.includes(f),f)).join('')}</div>`,'Up to three. We use these to find you something new.')+
 part2('Only sweets labelled',`<div class="checks3 flat" role="group" aria-label="Required labels">${Object.entries(diets).map(([k,name])=>checkrow('nrule',k,t.rules.includes(k),name)).join('')}</div>
 <p class="info">${t.rules.some(d=>d==='vegan'||d==='gelatin-free')?'':'<b>Some picks may contain pork gelatin.</b> '}For allergies, check with ${ext('https://wa.me/96179411565','Fika')} before ordering.</p>`),
 go:btn('part','See my next mix','primary wide',3)};
}
const isLoved=(t,id)=>t.favourites.some(f=>f.id===id);
function because(t,id){
 if(mine.rated[id]==='love')return 'You loved it';
 if(t.known.includes(id)){
  const n=timesHad(who,id),all=who.orders.length;
  return all>1&&n>1?(n===all?'In all '+all+' of your mixes':'In '+n+' of your '+all+' mixes'):lastBag(who).includes(id)?'In your last mix':'You’ve had it before';
 }
 const hit=labels(id).filter(f=>t.likes.includes(f));
 if(hit.length){
  const twin=t.favourites.find(f=>labels(f.id).some(l=>hit.includes(l)));
  return hit[0]+(twin?', like '+product(twin.id).name:', a flavour you like');
 }
 return t.likes.length?labels(id)[0]+', goes with '+t.likes[0].toLowerCase():note[id];
}
function nextStory(t){
 const loved=nmix.filter(id=>isLoved(t,id)).length,fresh=nmix.filter(id=>!t.known.includes(id)).length;
 if(!t.picks.length)return 'We picked '+wt(5)+' to match your answers. Rate them when they arrive and your next mix gets closer.';
 if(!loved)return 'None of your favourites are free to pick right now, so this one is all new to you.';
 return wt(loved)+' of your favourites'+(fresh?' and '+wt(fresh)+' of something new.':'. There’s nothing new on the shelf that fits right now.');
}
function nextStep(){
 const t=learned(),gone=soldOut(t),ids=unique(nmix),isNew=id=>t.picks.length&&!t.known.includes(id);
 const first=t.mixes[0],again=first&&mine.rated[first]!=='no'&&onShelf(product(first));
 return {cl:'done',count:'Step 3 of 3',back:backLink('part',2),ask:title('Your next mix',nextStory(t)),stage:mixTray(nmix,'Your next mix',id=>isNew(id)?'New to you':''),
 more:`<div class="receipt">${ids.map(id=>{const p=product(id),i=nmix.indexOf(id);
  return mixRow(id,nmix,because(t,id),!nadded&&nextSwaps(t,mine,bag,nmix,i).length?`<button class="link swap" ${action('nswap',i)} aria-label="Swap 100 g of ${p.name}">Swap</button>`:'')}).join('')}
 <div class="mixrow sum"><div><b>${weight(nmix)}</b><span>${splitText(nmix)}${t.rules.length?' · '+t.rules.map(r=>diets[r]).join(', '):''}</span></div><b class="g">${price(nmix)}</b></div></div>
 ${gone.length?`<p class="info">${listWords(gone.map(id=>product(id).name))} ${gone.length>1?'are':'is'} sold out right now. We’ve remembered ${gone.length>1?'them':'it'} for a later mix.</p>`:''}
 ${again?`<p class="info">Happy with the same again? ${btn('add','Add '+product(first).name+' · '+money(product(first).price),'link',first)}</p>`:''}`,
 go:btn(nadded?'bag':'nadd',nadded?'View bag':'Add mix to bag · '+price(nmix),'primary wide')+`<div class="small">${nadded?btn('shut','Keep shopping','link'):btn('part','Change my taste','link',2)}</div>`};
}
function back(){
 const v=[rateStep,tasteStep,nextStep][part-1]();
 return sheet({...v,cl:'back b'+part+' '+(v.cl||'')});
}
function goPart(n){
 if(n===3){
  const m=nextMix(learned(),mine,bag);
  if(!m)return problem('These choices won’t fill a 500 g bag. Allow another label, or bring back a favourite.');
  nmix=m;nadded=false;
 }
 part=n;render();
}
function restart(){part=1;mine=startTaste();nmix=[];nadded=false;allRows=false;}
function tweak(k,v){
 const t=learned();
 if(k==='rate'){const [id,w]=v.split(',');if(mine.rated[id]===w)delete mine.rated[id];else mine.rated[id]=w;delete mine.keep[id];}
 if(k==='keep')mine.keep[v]=!t.favourites.some(f=>f.id===Number(v));
 if(k==='lean')mine.lean=v;
 if(k==='nlike'){
  if(!t.likes.includes(v)&&t.likes.length>=3)return problem('Choose up to three. Tap a chosen flavour to make room.');
  mine.likes=[...t.likes];toggle(mine.likes,v);
 }
 if(k==='nrule'){mine.rules=[...t.rules];toggle(mine.rules,v);}
 keepTaste();render(false);$(`main [data-do="${k}"][data-key="${v}"]`)?.focus({preventScroll:true});
}

function preview(){
 if(!SITE.preview)return;
 $('.prev').innerHTML=`<b>Preview. Customers can’t see this yet.</b><span class="shelf" role="group" aria-label="Which customer">${[['quiz','New customer'],['returning',me?'Returning (you)':'Returning (made up)']].map(([v,t])=>`<button ${action('person',v,v===page)}>${t}</button>`).join('')}</span>`;
}
function render(move=true){
 main.classList.toggle('enter',move);
 preview();
 main.innerHTML=(page==='quiz'?quiz:back)();
 if(move){scroller.scrollTop=0;main.focus({preventScroll:true})}
}
function reset(){a=blank();step=1;mix=[];added=false;}
// swap and leave-out lists, over the quiz
const dlg={box:$('.dlg'),from:null,
 get isOpen(){return !this.box.hidden},
 open(){if(!this.isOpen){this.from=root.activeElement;this.box.hidden=$('.veil2').hidden=false;scroller.inert=true;}this.box.focus({preventScroll:true});},
 close(){
  if(!this.isOpen)return;
  this.box.hidden=$('.veil2').hidden=true;scroller.inert=false;
  if(this.box.classList.contains('avoid')&&page==='quiz'&&step===3){render(false);$('.exclude')?.focus({preventScroll:true});}
  else if(this.from?.isConnected)this.from.focus({preventScroll:true});
 }};
function toast(t){$('.toast').textContent=t;clearTimeout(timer);timer=setTimeout(()=>$('.toast').textContent='',2500);}
function panel(t,html,cl=''){
 dlg.box.className='dlg '+cl;
 dlg.box.innerHTML=`<div class="dlg-top"><h2 id="dlg-title">${t}</h2><button class="icon" aria-label="Close" data-do="close">${icon('close')}</button></div>`+html;
 dlg.open();
}
function avoid(){
 panel('Leave these out',`<p class="hint">Select sweets you don’t want in the bag.</p><div class="scroll">${sweets.filter(p=>onShelf(p)&&inTaste(a,p)).map(p=>`<button class="line" ${action('skip',p.id,a.skip.includes(p.id))}>${line(p,note[p.id])}${tick}</button>`).join('')}</div><div class="dlg-end">${btn('close','Done','primary wide')}</div>`,'avoid');
}
function swap(i){
 panel('Swap a scoop',`<p class="hint">Replace 100 g of ${product(mix[i]).name}. The price stays the same.</p>
 <div class="scroll">${swaps(a,bag,mix,i).map(p=>`<button class="line" ${action('replace',i+','+p.id)}>${line(p,why(p.id)+(mix.includes(p.id)?' · In your mix':''))}<span class="link">Choose</span></button>`).join('')}</div>`);
}
function toggle(list,v){if(list.includes(v))list.splice(list.indexOf(v),1);else list.push(v);}
function problem(text){
 $('.error').textContent=text;$('.error').scrollIntoView({block:'nearest'});
}
function next(){
 if(step===1&&!a.taste)return problem('Pick sweet, sour or both to get started.');
 if(step===2&&missing()&&a.pairSide!==missing())return problem('Pick a '+missing()+' flavour or let Fika choose that part of your mix.');
 if(step===2&&a.likes.length&&!missing()&&!a.skip.length&&!a.avoid.length&&options(a,bag).every(r=>!r.strict&&!r.plus)){
  const g=eligible(a,bag).filter(p=>matches(a,p.id).length).reduce((v,p)=>v+Math.min(10,p.max-count(bag,p.id)),0);
  if(g)return problem('We can only put '+wt(g)+' of '+listWords(a.likes).toLowerCase()+' in one order. Pick another flavour to go with it.');
 }
 if(step===3){
  if(missingLikes(a,bag).length)return problem('Please review the missing flavours above.');
  const rows=options(a,bag),selected=rows.find(r=>r.size===a.size);
  const best=rows.find(r=>r.strict)||rows.find(r=>r.plus);
  if(!best)return problem('These choices won’t fill a bag. Review your labels, exclusions, flavour choices or the sweets already in your bag.');
  if(!selected.strict&&!(a.extra&&selected.plus)){a.size=best.size;a.extra=false;}
  const {bites,askKick,ask}=sensory(a,bag);
  if(!bites.includes(a.bite))a.bite='';
  if(!askKick)a.kick=0;
  if(!ask)step++;
 }
 if(step===5){
  mix=plan(a,bag);
  if(!mix)return problem('Choose a different size or include the suggested pairing.');
 }
 step++;render();
}
function update(k,v){
 if(k==='taste'&&a.taste!==v){
  a.taste=v;
  a.likes=a.likes.filter(f=>flavors[f].some(i=>inTaste(a,product(i))));
  a.pairSide='';
 }
 if(k==='balance')a.balance=v;
 if(k==='flavor'&&!v)a.likes=[],a.pairSide='';
 else if(k==='flavor'){
  if(a.avoid.includes(v)&&!a.likes.includes(v)){
   $('.error').innerHTML='You excluded '+v.toLowerCase()+'. '+btn('allow','Remove that exclusion','link',v);
   $('.error').scrollIntoView({block:'nearest'});return;
  }
  if(!a.likes.includes(v)&&a.likes.length>=3)return problem('Choose up to three. Tap a selected flavour to make room.');
  toggle(a.likes,v);
  a.pairSide='';
 }
 if(k==='star')a.star=v;
 if(k==='side')a.pairSide=a.pairSide?'':v;
 if(k==='diet')toggle(a.rules,v);
 if(k==='leave')toggle(a.skip,Number(v));
 if(k==='omit')toggle(a.avoid,v);
 if(k==='bite')a.bite=a.bite===v?'':v;
 if(k==='kick')a.kick=Number(v);
 if(k==='size')a.size=Number(v);
 if(!a.likes.includes(a.star)||a.likes.length<2)a.star='';
 a.extra=k==='extra'&&!a.extra;
 render(false);root.querySelectorAll('button[data-do="'+k+'"]').forEach(el=>{if(el.dataset.key===v)el.focus({preventScroll:true})});
}

root.addEventListener('click',e=>{
 const b=e.target.closest('[data-do]');
 if(!b)return;
 const k=b.dataset.do,v=b.dataset.key,id=Number(v);
 if(['taste','balance','flavor','star','side','diet','omit','bite','kick','size','extra','leave'].includes(k)){update(k,v);return}
 if(['rate','keep','lean','nlike','nrule'].includes(k)){tweak(k,v);return}
 switch(k){
  case 'shut':shut();break;
  case 'own':if(location.pathname===new URL(SITE.own,location.href).pathname)shut();else visit(SITE.own);break;
  case 'person':page=v;if(v==='quiz')reset();else restart();render();break;
  case 'allrows':allRows=true;render(false);break;
  case 'part':goPart(id);break;
  case 'nadd':if(add(nmix)){nadded=true;render(false);openBag();}break;
  case 'nswap':{const t=learned();panel('Swap a scoop',`<p class="hint">Replace 100 g of ${product(nmix[id]).name}. The price stays the same.</p><div class="scroll">${nextSwaps(t,mine,bag,nmix,id).map(p=>`<button class="line" ${action('nreplace',id+','+p.id)}>${line(p,(t.picks.length&&!t.known.includes(p.id)?'<em class="fresh">New to you</em> ':'')+because(t,p.id)+(nmix.includes(p.id)?' · In your mix':''))}<span class="link">Choose</span></button>`).join('')}</div>`);break;}
  case 'nreplace':{const [i,p]=v.split(',').map(Number);nmix[i]=p;dlg.close();render(false);toast('Scoop swapped');break;}
  case 'allow':a.avoid=a.avoid.filter(f=>f!==v);a.extra=false;render(false);toast(v+' is available to pick again.');break;
  case 'edit':edit();break;
  case 'jump':dlg.close();step=id;render();break;
  case 'back':step=step===5&&!sensory(a,bag).ask?3:Math.max(1,step-1);render();break;
  case 'next':next();break;
  case 'reset':reset();render();break;
  case 'swap':swap(id);break;
  case 'replace':{const [i,p]=v.split(',').map(Number);mix[i]=p;dlg.close();render(false);toast('Scoop swapped');break;}
  case 'whynot':toast(whyNot(product(id)));break;
  case 'avoid':avoid();break;
  case 'skip':a.extra=false;toggle(a.skip,id);b.setAttribute('aria-pressed',a.skip.includes(id));break;
  case 'addMix':if(add(mix)){added=true;render(false);openBag();}break;
  case 'close':dlg.close();break;
  case 'bag':openBag();break;
  case 'add':if(add([id]))openBag();break;
 }
});

// ---- opening and closing ----
let isOpen=false,opener=null,held=[];
function open(from){
 if(isOpen)return;
 isOpen=true;opener=from||null;
 syncBag();
 // pick up where they left off, unless that mix is already in the bag or no longer fits
 if(page==='quiz'){if(added)reset();else if(step===6&&!valid(bag,mix))step=3;else if(step===5)a.extra=false;}
 else if(nadded)restart();else if(part===3&&!valid(bag,nmix))part=2;
 // the shop's fish cursor
 host.style.setProperty('--cur',getComputedStyle(document.body).cursor);
 if(from)host.style.setProperty('--curp',getComputedStyle(from).cursor);
 document.body.append(host);
 held=[...document.body.children].filter(el=>el!==host&&!el.inert&&!/^(SCRIPT|STYLE|LINK)$/.test(el.tagName));
 held.forEach(el=>el.inert=true);
 document.documentElement.classList.add('fkqz-on');
 history.pushState({fikaQuiz:1},''); // the phone's Back button closes the quiz, not the page
 render();
}
function hide(){
 if(!isOpen)return;
 isOpen=false;dlg.close();
 held.forEach(el=>el.inert=false);held=[];
 document.documentElement.classList.remove('fkqz-on');
 host.remove();opener?.focus({preventScroll:true});
}
function shut(){hide();if(history.state?.fikaQuiz)history.back();}
window.addEventListener('popstate',hide);
document.addEventListener('keydown',e=>{
 if(!isOpen||e.key!=='Escape')return;
 e.preventDefault();e.stopImmediatePropagation();
 if(dlg.isOpen)dlg.close();else shut();
},true);
return {open};
};
FIKA_QUIZ_JS;
	}
}
