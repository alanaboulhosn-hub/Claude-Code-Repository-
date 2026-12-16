<?php
/**
 * Fika: "Ask Fika", the free help chat (no AI, no cost). Tap a topic for an instant answer, or write a message that
 * opens in WhatsApp, ready to send to the shop's number (79 411 565, the number in the site footer).
 * - Topics: Delivery (prices, and the dates an order placed now arrives, by the checkout's own rule), In stock (every
 *   candy with its cartoon), How to order, Ready mixes, Gelatin-free & vegan (pork gelatin, vegan and gluten-free
 *   lists), Fika Club, Payment, My order. Every answer has a WhatsApp button with a message started for its topic,
 *   and the welcome has a "Chat with our team" button that opens WhatsApp straight away.
 * - Look: like the bag drawer. Pink header, the title in NF Le Petit Cochon, topic chips like the Mix your own filters
 *   (Bebas Neue), text in Outfit, notes in Fanwood Text small caps, the Swedish fish cartoon as the avatar. A blue
 *   "Ask Fika" pill at the bottom right on computers, a round button on phones; on phones the chat opens as a sheet
 *   from the bottom (swipe the header down, tap outside or press Esc to close).
 * - Stock, prices, ready mixes and the gelatin / vegan / gluten-free lists are read from the shop (published, visible
 *   in the catalogue, in stock) and cached 10 minutes (cleared when a product changes). The chat also asks
 *   GET /fika/v1/help when it opens, so a page kept in the page cache still answers with today's stock.
 * - The conversation stays while the visitor moves between pages (sessionStorage, this tab only).
 * - WooCommerce > Fika help: Off / Preview / On, and the preview link. Preview: shop managers, and visitors who opened
 *   the preview link (a cookie for 7 days; the link with ?fika_help=off removes it). Every visitor gets the same page,
 *   so the page cache can never pass the preview on: the chat shows itself only to those visitors. Changing the
 *   setting clears the page cache. GET /fika/v1/assistant-preview (shop managers) returns the preview link.
 * - Switches itself on when the Christmas look is switched on (once), then stays on until changed in Fika help.
 * - Not shown on the checkout or order-received pages.
 * - The AI version is kept, not installed, in wordpress/snippets/fika-assistant-ai.php.
 * Installed with the Code Snippets plugin (snippet 352). Source: wordpress/snippets/fika-assistant.php
 */

if ( ! function_exists( 'fika_help_mode' ) ) {

	function fika_help_mode() {
		$m = get_option( 'fika_help_mode', 'preview' );
		return in_array( $m, array( 'off', 'preview', 'on' ), true ) ? $m : 'preview';
	}

	function fika_help_key() {
		$k = get_option( 'fika_help_preview' );
		if ( ! $k ) {
			$k = substr( md5( wp_generate_password( 32, false ) ), 0, 10 );
			update_option( 'fika_help_preview', $k, false );
		}
		return $k;
	}

	function fika_help_link() { return home_url( '/?fika_help=' . fika_help_key() ); }

	// The shop's WhatsApp, as in the site footer ("WhatsApp 79 411 565").
	function fika_help_wa() { return '96179411565'; }
	function fika_help_wa_label() { return '79 411 565'; }

	// Pages the chat belongs on: all but the checkout and the order-received page.
	function fika_help_here() {
		if ( 'off' === fika_help_mode() || is_admin() ) return false;
		if ( function_exists( 'is_checkout' ) && ( is_checkout() || is_order_received_page() ) ) return false;
		return true;
	}

	// Shown straight from the page: on for everyone, shop managers, and the preview link's own page.
	function fika_help_show() {
		return 'on' === fika_help_mode() || current_user_can( 'manage_woocommerce' ) || ! empty( $GLOBALS['fika_help_opened'] );
	}

	add_action( 'init', function () {
		if ( ! isset( $_GET['fika_help'] ) ) return;
		$v    = (string) wp_unslash( $_GET['fika_help'] );
		$path = COOKIEPATH ? COOKIEPATH : '/';
		if ( 'off' === $v ) {
			setcookie( 'fika_help_pv', '', time() - HOUR_IN_SECONDS, $path, COOKIE_DOMAIN, is_ssl(), false );
			return;
		}
		if ( hash_equals( fika_help_key(), $v ) ) {
			// Read by the chat's script in the browser, so cached pages show the preview too.
			setcookie( 'fika_help_pv', '1', time() + 7 * DAY_IN_SECONDS, $path, COOKIE_DOMAIN, is_ssl(), false );
			$GLOBALS['fika_help_opened'] = true;
		}
	} );

	// The preview link's own page is never kept in the page cache (LiteSpeed).
	add_action( 'template_redirect', function () {
		if ( isset( $_GET['fika_help'] ) ) {
			do_action( 'litespeed_control_set_nocache', 'fika help preview link' );
		}
	}, 0 );

	// The owner's wish (16 Dec 2026): the chat goes on for everyone when the Christmas look is switched on (option
	// fika_xm_on, the "Christmas look" button in the admin top bar), and stays on until the owner changes it here,
	// even after Christmas is switched off. It happens once: a later Off or Preview chosen here is kept.
	function fika_help_xmas_start() {
		if ( get_option( 'fika_help_xmas_done' ) || ! get_option( 'fika_xm_on' ) ) return;
		update_option( 'fika_help_xmas_done', gmdate( 'c' ), false );
		if ( 'preview' === fika_help_mode() ) update_option( 'fika_help_mode', 'on', false );
	}
	foreach ( array( 'update_option_fika_xm_on', 'add_option_fika_xm_on' ) as $fika_help_h ) {
		add_action( $fika_help_h, 'fika_help_xmas_start', 20 );
	}
	add_action( 'init', 'fika_help_xmas_start', 5 ); // in case Christmas was switched on some other way

	// Off / Preview / On changes what every page holds: clear the page cache.
	foreach ( array( 'update_option_fika_help_mode', 'add_option_fika_help_mode' ) as $fika_help_h ) {
		add_action( $fika_help_h, function () { do_action( 'litespeed_purge_all', 'Fika help: setting changed' ); } );
	}

	add_action( 'rest_api_init', function () {
		register_rest_route( 'fika/v1', '/assistant-preview', array(
			'methods'             => 'GET',
			'permission_callback' => function () { return current_user_can( 'manage_woocommerce' ); },
			'callback'            => function () { return array( 'mode' => fika_help_mode(), 'link' => fika_help_link() ); },
		) );
		// Today's stock for the chat (public: the same names and prices the shop shows).
		register_rest_route( 'fika/v1', '/help', array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => function () { return fika_help_data(); },
		) );
	} );

	function fika_help_mix_line( $name ) {
		$sweet = false !== stripos( $name, 'sweet' );
		$sour  = false !== stripos( $name, 'sour' );
		if ( $sweet && $sour ) return 'Our sweet and sour candies together';
		if ( $sour ) return 'A mix of our sour candies';
		if ( $sweet ) return 'A mix of our sweet candies';
		return '';
	}

	// What the answers are made of, read from the shop's products.
	function fika_help_data() {
		$d = get_transient( 'fika_help_d2' );
		if ( is_array( $d ) ) return $d;
		$d      = array( 'price' => '', 'sour' => array(), 'sweet' => array(), 'mixes' => array(), 'vegan' => array(), 'gluten' => array(), 'pork' => array() );
		$prices = array();
		if ( function_exists( 'wc_get_products' ) ) {
			$ps = wc_get_products( array( 'status' => 'publish', 'limit' => 200, 'stock_status' => 'instock', 'visibility' => 'catalog', 'orderby' => 'menu_order', 'order' => 'ASC' ) );
			foreach ( $ps as $p ) {
				$ct    = get_the_terms( $p->get_id(), 'product_cat' );
				$tt    = get_the_terms( $p->get_id(), 'product_tag' );
				$cats  = is_array( $ct ) ? wp_list_pluck( $ct, 'name' ) : array();
				$tags  = is_array( $tt ) ? wp_list_pluck( $tt, 'name' ) : array();
				$name  = wp_strip_all_tags( html_entity_decode( $p->get_name(), ENT_QUOTES, 'UTF-8' ) );
				$price = (string) wc_format_decimal( $p->get_price(), 2 );
				if ( in_array( 'Ready Mix', $cats, true ) ) {
					$img = $p->get_image_id() ? wp_get_attachment_image_url( $p->get_image_id(), 'thumbnail' ) : '';
					$w   = preg_match( '/(\d[\d.,]*)\s*(kg|g)\b/i', wp_strip_all_tags( $p->get_short_description() ), $m ) ? $m[1] . ' ' . strtolower( $m[2] ) : '500 g';
					$d['mixes'][] = array( 'n' => $name, 'p' => $price, 'w' => $w, 'i' => $img ? set_url_scheme( $img, 'https' ) : '', 'd' => fika_help_mix_line( $name ), 'g' => in_array( 'Gelatin Free', $tags, true ) );
					continue;
				}
				$c = array( 'n' => $name, 's' => $p->get_slug() );
				$prices[ $price ] = true;
				if ( in_array( 'Sour', $cats, true ) ) {
					$d['sour'][] = $c;
				} else {
					$d['sweet'][] = $c;
				}
				if ( in_array( 'Vegan', $tags, true ) ) $d['vegan'][] = $c;
				if ( in_array( 'Gluten Free', $tags, true ) ) $d['gluten'][] = $c;
				if ( in_array( 'Pork Gelatin', $tags, true ) ) $d['pork'][] = $c;
			}
		}
		if ( 1 === count( $prices ) ) $d['price'] = (string) key( $prices );
		set_transient( 'fika_help_d2', $d, 10 * MINUTE_IN_SECONDS );
		return $d;
	}
	foreach ( array( 'woocommerce_update_product', 'woocommerce_new_product', 'woocommerce_product_set_stock_status' ) as $fika_help_h ) {
		add_action( $fika_help_h, function () { delete_transient( 'fika_help_d2' ); delete_transient( 'fika_help_answers' ); } );
	}

	add_action( 'admin_menu', function () {
		add_submenu_page( 'woocommerce', 'Fika help', 'Fika help', 'manage_woocommerce', 'fika-help', 'fika_help_admin' );
	}, 60 );

	function fika_help_admin() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) return;
		if ( isset( $_POST['fika_help_save'] ) && check_admin_referer( 'fika_help' ) ) {
			$was = fika_help_mode();
			$m   = sanitize_key( $_POST['fika_help_mode'] ?? 'preview' );
			$m   = in_array( $m, array( 'off', 'preview', 'on' ), true ) ? $m : 'preview';
			update_option( 'fika_help_mode', $m, false );
			echo '<div class="notice notice-success"><p>' . esc_html( $was === $m ? 'Saved.' : 'Saved. The page cache was cleared, so every page shows the change.' ) . '</p></div>';
		}
		$mode = fika_help_mode();
		?>
		<div class="wrap">
			<h1>Fika help</h1>
			<p>The "Ask Fika" chat: tap-to-answer topics, and messages that open in WhatsApp to <?php echo esc_html( fika_help_wa_label() ); ?>. Answers about stock, prices and gelatin update by themselves from the products.</p>
			<form method="post"><?php wp_nonce_field( 'fika_help' ); ?>
				<table class="form-table">
					<tr><th>Show the chat</th><td>
						<?php foreach ( array( 'off' => 'Off', 'preview' => 'Preview only (the link below and shop managers)', 'on' => 'On for every visitor' ) as $v => $l ) : ?>
							<label style="display:block;margin:4px 0"><input type="radio" name="fika_help_mode" value="<?php echo esc_attr( $v ); ?>" <?php checked( $mode, $v ); ?>> <?php echo esc_html( $l ); ?></label>
						<?php endforeach; ?>
					</td></tr>
					<tr><th>Preview link</th><td><code><?php echo esc_html( fika_help_link() ); ?></code><p class="description">Opens the preview on that browser for 7 days.</p></td></tr>
				</table>
				<p class="description"><?php echo esc_html( get_option( 'fika_help_xmas_done' ) ? 'The chat was switched on with the Christmas look. It stays as chosen here.' : 'Switches itself on for every visitor when the Christmas look is switched on, and stays on until changed here.' ); ?></p>
				<p><button class="button button-primary" name="fika_help_save" value="1">Save</button></p>
			</form>
		</div>
		<?php
	}

	add_action( 'wp_footer', function () {
		if ( ! fika_help_here() ) return;
		$d        = fika_help_data();
		$d['wa']  = fika_help_wa();
		$d['wal'] = fika_help_wa_label();
		$d['api'] = rest_url( 'fika/v1/help' );
		$d['u']   = array( 'mix' => home_url( '/mix-your-own/' ), 'ready' => home_url( '/ready-mix/' ), 'account' => home_url( '/my-account/' ) );
		$wa       = 'https://wa.me/' . fika_help_wa();
		?>
<div id="fkai" class="fkai" data-open="0" data-show="<?php echo fika_help_show() ? '1' : '0'; ?>">
<button type="button" class="fkai-b" aria-label="Ask Fika" aria-haspopup="dialog" aria-expanded="false" aria-controls="fkai-p"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.5 11.6a8.1 8.1 0 0 1-11.7 7.3L3.5 20.5l1.6-4.8a8.1 8.1 0 1 1 15.4-4.1z"/><circle cx="8.4" cy="11.8" r="1.1" fill="currentColor" stroke="none"/><circle cx="12.4" cy="11.8" r="1.1" fill="currentColor" stroke="none"/><circle cx="16.4" cy="11.8" r="1.1" fill="currentColor" stroke="none"/></svg><span class="fkai-bl">Ask Fika</span></button>
<div class="fkai-v" hidden></div>
<section id="fkai-p" class="fkai-p" role="dialog" aria-modal="false" aria-labelledby="fkai-t" tabindex="-1" hidden>
<div class="fkai-h"><span class="fkai-av" aria-hidden="true"></span><div class="fkai-ht"><h2 id="fkai-t">Ask Fika</h2><p>Quick answers, or WhatsApp us</p></div><button type="button" class="fkai-x" aria-label="Close"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg></button></div>
<div class="fkai-m" role="log" aria-live="polite"></div>
<form class="fkai-c" action="<?php echo esc_url( $wa ); ?>" method="get" target="_blank" rel="noopener"><label class="fkai-sr" for="fkai-i">Message for our team, sent on WhatsApp</label><input class="fkai-i" id="fkai-i" name="text" type="text" placeholder="Write to our team…" autocomplete="off" enterkeyhint="send" maxlength="600"><a class="fkai-s" href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener" aria-label="Send on WhatsApp"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 20.5l1.3-4.2A8.5 8.5 0 1 1 8 19.4z"/><path d="M9 8.6c0 3.3 3 6.4 6.4 6.4l1.2-1.6-2-1-1 .8a5 5 0 0 1-2.8-2.8l.8-1-1-2z" fill="currentColor" stroke="none"/></svg></a></form>
<p class="fkai-f">Opens WhatsApp, ready to send to <?php echo esc_html( fika_help_wa_label() ); ?></p>
</section>
</div>
<style id="fkai-css">
#fkai{--fb:#004AAD;--fbd:#003A8A;--ink:#1B2A4A;--mut:#5A6A8E;--pk:#FDEAF2;--ln:#E6EBF5;--soft:#F3F6FB;--acc:#D13B73;--wa:#12804A;--wab:#1FA855;--wal:#EAF7EF;--wat:#0A6638;
--fish:url("data:image/svg+xml,%3Csvg viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cdefs%3E%3CclipPath id='c'%3E%3Cpath d='M8 52 C16 32 44 25 64 37 L88 24 C84 40 84 62 88 77 L64 65 C44 78 16 72 8 52 Z'/%3E%3C/clipPath%3E%3ClinearGradient id='g' gradientTransform='rotate(0 .5 .5)'%3E%3Cstop offset='51%25' stop-color='%23ff6a3d'/%3E%3Cstop offset='59%25' stop-color='%23e3241f'/%3E%3C/linearGradient%3E%3C/defs%3E%3Cpath d='M8 52 C16 32 44 25 64 37 L88 24 C84 40 84 62 88 77 L64 65 C44 78 16 72 8 52 Z' fill='url(%23g)'/%3E%3Cg clip-path='url(%23c)'%3E%3Cellipse cx='50' cy='96' rx='60' ry='22' fill='%23000' opacity='.10'/%3E%3C/g%3E%3Ccircle cx='25' cy='47' r='3' fill='%232b1020' opacity='.55'/%3E%3Cpath d='M38 40 Q42 50 38 62 M48 38 Q52 50 48 64 M58 40 Q61 50 58 62' fill='none' stroke='%23a3160f' stroke-opacity='.35' stroke-width='1.6'/%3E%3Cellipse cx='34' cy='30' rx='12' ry='6' transform='rotate(-35 34 30)' fill='%23fff' opacity='0.6'/%3E%3Cpath d='M8 52 C16 32 44 25 64 37 L88 24 C84 40 84 62 88 77 L64 65 C44 78 16 72 8 52 Z' fill='none' stroke='%23a3160f' stroke-width='2.6' stroke-linejoin='round'/%3E%3C/svg%3E");
font-family:'Outfit','Open Sans',Arial,sans-serif;font-size:15px;line-height:1.5;color:var(--ink);text-align:left;-webkit-font-smoothing:antialiased}
#fkai *,#fkai *::before,#fkai *::after{box-sizing:border-box}
#fkai .fkai-b{display:none}
#fkai.on .fkai-b{display:inline-flex}
#fkai .fkai-b{position:fixed;z-index:99980;right:max(16px,env(safe-area-inset-right));bottom:calc(16px + env(safe-area-inset-bottom));align-items:center;gap:8px;height:48px;margin:0;padding:0 19px 0 15px;border:0;border-radius:999px;background:var(--fb);color:#fff;font:400 19px/1 'Bebas Neue',Impact,sans-serif;letter-spacing:.06em;text-transform:none;text-decoration:none;box-shadow:0 0 0 3px #fff,0 14px 30px rgba(0,58,138,.34);transition:transform .2s ease,box-shadow .2s ease,background-color .2s,opacity .2s,visibility 0s;animation:fkaiPop .55s cubic-bezier(.3,1.5,.5,1) .3s backwards}
#fkai .fkai-b svg{display:block;flex:none;width:23px;height:23px}
#fkai .fkai-bl{display:block;padding-top:2px}
#fkai[data-open="1"] .fkai-b{opacity:0;visibility:hidden;transform:scale(.85);transition:opacity .15s,transform .15s,visibility 0s .15s}
@keyframes fkaiPop{from{opacity:0;transform:translateY(12px) scale(.7)}to{opacity:1;transform:none}}
#fkai .fkai-v{position:fixed;top:0;right:0;bottom:0;left:0;z-index:99981;background:rgba(27,42,74,.42);-webkit-backdrop-filter:blur(2px);backdrop-filter:blur(2px);animation:fkaiFade .25s ease}
#fkai .fkai-v.out{animation:fkaiFadeOut .22s ease forwards}
#fkai .fkai-v[hidden]{display:none!important}
@keyframes fkaiFade{from{opacity:0}}
@keyframes fkaiFadeOut{to{opacity:0}}
#fkai .fkai-p{position:fixed;z-index:99982;right:max(20px,env(safe-area-inset-right));bottom:calc(20px + env(safe-area-inset-bottom));width:396px;max-width:calc(100vw - 40px);height:680px;max-height:calc(100vh - 40px);max-height:calc(100dvh - 40px);display:flex;flex-direction:column;margin:0;padding:0;border:0;background:#fff;color:var(--ink);border-radius:26px;overflow:hidden;box-shadow:0 30px 80px rgba(0,40,110,.30),0 4px 14px rgba(0,40,110,.10);transform-origin:100% 100%;animation:fkaiIn .28s cubic-bezier(.2,.8,.2,1);transition:transform .22s ease}
#fkai .fkai-p[hidden]{display:none!important}
#fkai .fkai-p.out{animation:fkaiOut .2s ease-in forwards}
#fkai .fkai-p:focus{outline:0}
@keyframes fkaiIn{from{opacity:0;transform:translateY(18px) scale(.96)}to{opacity:1;transform:none}}
@keyframes fkaiOut{to{opacity:0;transform:translateY(14px) scale(.97)}}
@keyframes fkaiUp{from{transform:translateY(100%)}to{transform:none}}
@keyframes fkaiDown{to{transform:translateY(100%)}}
#fkai .fkai-h{position:relative;flex:none;display:flex;align-items:center;gap:13px;margin:0;padding:18px 16px 18px 20px;background:var(--pk)}
#fkai .fkai-h::after{content:"";position:absolute;left:0;right:0;bottom:0;height:1px;background:rgba(0,74,173,.08)}
#fkai .fkai-av{display:block;flex:none;width:52px;height:52px;border-radius:50%;background:#fff var(--fish) 50% 54%/72% no-repeat;box-shadow:0 0 0 3px rgba(255,255,255,.65),0 6px 18px rgba(0,74,173,.18)}
#fkai .fkai-ht{flex:1;min-width:0}
#fkai .fkai-ht h2{margin:0;padding:0;border:0;background:none;font-family:'NF Le Petit Cochon',cursive;font-variant:small-caps;font-weight:400;font-style:normal;font-size:31px;line-height:1;letter-spacing:0;text-transform:none;text-shadow:none;color:var(--fb)}
#fkai .fkai-ht p{margin:5px 0 0;padding:0;font-family:'Fanwood Text',Georgia,serif;font-variant:small-caps;font-size:16px;line-height:1.2;letter-spacing:.01em;color:#4A5B85}
#fkai .fkai-x{flex:none;display:grid;place-items:center;width:42px;height:42px;margin:0;padding:0;border:0;border-radius:50%;background:#fff;color:var(--fb);box-shadow:0 3px 10px rgba(0,74,173,.12);transition:transform .25s ease,color .15s}
#fkai .fkai-x svg{display:block;width:18px;height:18px}
#fkai .fkai-m{position:relative;flex:1;min-height:0;display:flex;flex-direction:column;gap:12px;margin:0;padding:18px 16px 16px;overflow-x:hidden;overflow-y:auto;overscroll-behavior:contain;-webkit-overflow-scrolling:touch;background:#fff;scrollbar-width:thin;scrollbar-color:#D5DDEE transparent}
#fkai .fkai-r{display:flex;gap:9px;align-items:flex-start;max-width:100%;animation:fkaiMsg .3s cubic-bezier(.2,.8,.2,1) both}
#fkai .fkai-r.nm,#fkai .fkai-qr.nm{animation:none}
@keyframes fkaiMsg{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
#fkai .fkai-r.me{justify-content:flex-end}
#fkai .fkai-mav{display:block;flex:none;width:30px;height:30px;margin-top:1px;border-radius:50%;background:var(--pk) var(--fish) 50% 56%/74% no-repeat}
#fkai .fkai-col{flex:1;min-width:0;display:flex;flex-direction:column;align-items:flex-start;gap:6px}
#fkai .fkai-bb{max-width:92%;margin:0;padding:10px 14px;border-radius:18px;background:var(--soft);color:var(--ink);font-size:15px;line-height:1.5;overflow-wrap:anywhere}
#fkai .fkai-col>.fkai-bb:first-child,#fkai .fkai-col>.fkai-typ:first-child{border-top-left-radius:6px}
#fkai .fkai-me{max-width:80%;margin:0;padding:10px 15px;border-radius:18px 6px 18px 18px;background:var(--fb);color:#fff;font-size:15px;line-height:1.5;overflow-wrap:anywhere;white-space:pre-wrap;box-shadow:0 4px 12px rgba(0,74,173,.18)}
#fkai .fkai-typ{display:inline-flex;align-items:center;gap:5px;height:42px;padding:0 17px;border-radius:18px;background:var(--soft)}
#fkai .fkai-typ i{display:block;width:7px;height:7px;border-radius:50%;background:#8E9CBD;animation:fkaiDot 1.1s infinite ease-in-out}
#fkai .fkai-typ i:nth-child(2){animation-delay:.16s}
#fkai .fkai-typ i:nth-child(3){animation-delay:.32s}
@keyframes fkaiDot{0%,60%,100%{transform:translateY(0);opacity:.45}30%{transform:translateY(-4px);opacity:1}}
#fkai .fkai-card{width:100%;margin:0;padding:15px 15px 14px;border:1px solid var(--ln);border-radius:6px 20px 20px 20px;background:#fff;box-shadow:0 6px 20px rgba(0,40,110,.07)}
#fkai .fkai-card>:last-child{margin-bottom:0}
#fkai .fkai-ch{display:flex;align-items:center;gap:10px;margin:0 0 11px}
#fkai .fkai-ci{flex:none;display:grid;place-items:center;width:36px;height:36px;border-radius:50%;background:var(--pk);color:var(--fb)}
#fkai .fkai-ci svg{display:block;width:20px;height:20px}
#fkai .fkai-ct{margin:0;padding:0;border:0;font-family:'NF Le Petit Cochon',cursive;font-variant:small-caps;font-weight:400;font-style:normal;font-size:24px;line-height:1.05;letter-spacing:0;text-transform:none;color:var(--fb)}
#fkai .fkai-tx{margin:0 0 10px;padding:0;font-size:14.5px;line-height:1.5;color:var(--ink)}
#fkai .fkai-big{margin:0 0 4px;padding:0;font-size:16px;font-weight:600;line-height:1.4;color:var(--fb)}
#fkai .fkai-k{margin:14px 0 7px;padding:0;font:400 15px/1 'Bebas Neue',Impact,sans-serif;letter-spacing:.07em;text-transform:none;color:var(--acc)}
#fkai .fkai-note{margin:9px 0 0;padding:0;font-size:13px;line-height:1.45;color:var(--mut)}
#fkai .fkai-rows{margin:0;border:1px solid var(--ln);border-radius:16px;overflow:hidden;background:#FBFCFE}
#fkai .fkai-row{display:flex;align-items:center;gap:12px;padding:12px 14px}
#fkai .fkai-row+.fkai-row{border-top:1px solid var(--ln)}
#fkai .fkai-row>div{flex:1;min-width:0}
#fkai .fkai-row b{display:block;font-size:15px;font-weight:600;line-height:1.3;color:var(--fb)}
#fkai .fkai-row small{display:block;margin-top:2px;font-size:13px;line-height:1.35;color:var(--mut)}
#fkai .fkai-pr{flex:none;font:400 32px/1 'Bebas Neue',Impact,sans-serif;letter-spacing:.02em;color:var(--fb)}
#fkai .fkai-pills{display:flex;flex-wrap:wrap;gap:6px}
#fkai .fkai-pill{display:inline-flex;align-items:center;gap:6px;min-height:32px;margin:0;padding:3px 12px 3px 5px;border:1px solid var(--ln);border-radius:999px;background:#F8FAFD;font-size:13.5px;font-weight:500;line-height:1.2;color:var(--fb)}
#fkai .fkai-pi{display:block;flex:none;width:24px;height:24px}
#fkai .fkai-pi svg{display:block;width:100%;height:100%}
#fkai .fkai-pi.dot{width:9px;height:9px;margin:0 2px 0 6px;border-radius:50%;background:var(--acc)}
#fkai .fkai-pill.pork{border-color:#F5C7D5;background:#FFF5F8;color:#B4234F}
#fkai .fkai-steps{margin:2px 0 0;padding:0;list-style:none;counter-reset:fkai}
#fkai .fkai-steps li{position:relative;margin:0 0 11px;padding:2px 0 0 40px;list-style:none;font-size:14.5px;line-height:1.45;color:var(--ink)}
#fkai .fkai-steps li::before{content:counter(fkai);counter-increment:fkai;position:absolute;left:0;top:0;width:28px;height:28px;border-radius:50%;background:var(--fb);color:#fff;font:400 18px/29px 'Bebas Neue',Impact,sans-serif;text-align:center}
#fkai .fkai-mx{display:flex;align-items:center;gap:12px;padding:10px 0}
#fkai .fkai-mx+.fkai-mx{border-top:1px solid var(--ln)}
#fkai .fkai-mx img,#fkai .fkai-mx .ph{display:block;flex:none;width:60px;height:60px;max-width:none;margin:0;padding:4px;border:1px solid var(--ln);border-radius:16px;background:#fff;object-fit:contain}
#fkai .fkai-mxt{flex:1;min-width:0}
#fkai .fkai-mxt b{display:block;font-size:15px;font-weight:600;line-height:1.3;color:var(--fb)}
#fkai .fkai-mxt small{display:block;margin-top:1px;font-size:13px;line-height:1.35;color:var(--mut)}
#fkai .fkai-tag{display:inline-flex;align-items:center;gap:3px;margin-top:5px;padding:2px 8px 2px 5px;border-radius:999px;background:#EEF4FF;color:var(--fb);font-size:11.5px;font-weight:600;line-height:1.4}
#fkai .fkai-tag svg{display:block;width:12px;height:12px}
#fkai .fkai-mxp{flex:none;text-align:right}
#fkai .fkai-mxp b{display:block;font:400 26px/1 'Bebas Neue',Impact,sans-serif;letter-spacing:.02em;color:var(--fb)}
#fkai .fkai-mxp small{display:block;margin-top:2px;font-size:12px;color:var(--mut)}
#fkai .fkai-lad{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px;margin:4px 0 2px}
#fkai .fkai-lad div{padding:11px 4px 10px;border-radius:14px;background:var(--pk);text-align:center}
#fkai .fkai-lad b{display:block;font:400 25px/1 'Bebas Neue',Impact,sans-serif;letter-spacing:.02em;color:var(--fb)}
#fkai .fkai-lad small{display:block;margin-top:4px;font-size:11.5px;line-height:1.2;color:#4A5B85}
#fkai .fkai-lad .top{background:var(--fb)}
#fkai .fkai-lad .top b,#fkai .fkai-lad .top small{color:#fff}
#fkai .fkai-acts{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}
#fkai .fkai-go{display:inline-flex;align-items:center;gap:7px;min-height:44px;margin:0;padding:0 16px 0 18px;border:1.5px solid var(--fb);border-radius:999px;background:var(--fb);color:#fff;font-family:'Outfit','Open Sans',Arial,sans-serif;font-variant:small-caps;font-size:17px;font-weight:500;line-height:1;letter-spacing:.03em;text-decoration:none;box-shadow:0 6px 16px rgba(0,74,173,.22);transition:background-color .15s,border-color .15s,transform .15s}
#fkai .fkai-go.ghost{background:#fff;color:var(--fb);box-shadow:none}
#fkai .fkai-go svg{display:block;flex:none;width:16px;height:16px}
#fkai .fkai-wa{display:inline-flex;align-items:center;gap:8px;min-height:44px;margin:0;padding:0 16px 0 12px;border:1px solid #C3E9D2;border-radius:999px;background:var(--wal);color:var(--wat);font-family:'Outfit','Open Sans',Arial,sans-serif;font-size:14.5px;font-weight:500;line-height:1.2;text-decoration:none;transition:background-color .15s,transform .15s}
#fkai .fkai-wa svg{display:block;flex:none;width:21px;height:21px;color:var(--wab)}
#fkai .fkai-wa.solid{width:100%;justify-content:center;border-color:var(--wa);background:var(--wa);color:#fff;font-size:15.5px;font-weight:600;box-shadow:0 8px 18px rgba(18,128,74,.25)}
#fkai .fkai-wa.solid svg{color:#fff}
#fkai .fkai-qr{display:flex;flex-direction:column;gap:8px;padding:2px 0 0 39px;animation:fkaiMsg .3s cubic-bezier(.2,.8,.2,1) both}
#fkai .fkai-ql{margin:0;padding:0;font-family:'Fanwood Text',Georgia,serif;font-variant:small-caps;font-size:15.5px;line-height:1.2;color:var(--mut)}
#fkai .fkai-chips{display:flex;flex-wrap:wrap;gap:7px}
#fkai .fkai-chip{display:inline-flex;align-items:center;gap:6px;height:40px;margin:0;padding:0 15px;border:1.5px solid var(--fb);border-radius:999px;background:#fff;color:var(--fb);font:400 17.5px/1 'Bebas Neue',Impact,sans-serif;letter-spacing:.045em;text-transform:none;text-decoration:none;box-shadow:none;transition:background-color .15s,color .15s,transform .15s}
#fkai .fkai-chip:active{transform:scale(.96)}
#fkai .fkai-chip span{display:block;padding-top:2px}
#fkai .fkai-chip small{display:block;font:600 12px/1 'Outfit','Open Sans',Arial,sans-serif;letter-spacing:0;opacity:.7}
#fkai .fkai-team{display:flex;align-items:center;gap:12px;width:100%;margin:6px 0 0;padding:11px 16px 11px 11px;border:1px solid #C3E9D2;border-radius:20px;background:var(--wal);color:var(--wat);text-decoration:none;transition:background-color .15s,transform .15s,box-shadow .15s}
#fkai .fkai-team-i{flex:none;display:grid;place-items:center;width:42px;height:42px;border-radius:50%;background:var(--wab);color:#fff;box-shadow:0 4px 12px rgba(18,128,74,.28)}
#fkai .fkai-team-i svg{display:block;width:23px;height:23px}
#fkai .fkai-team-t{flex:1;min-width:0}
#fkai .fkai-team-t b{display:block;font-size:15.5px;font-weight:600;line-height:1.25;color:var(--wat)}
#fkai .fkai-team-t small{display:block;margin-top:2px;font-family:'Fanwood Text',Georgia,serif;font-variant:small-caps;font-size:15px;line-height:1.2;letter-spacing:.01em;color:#2F6E4D}
#fkai .fkai-team-a{flex:none;display:block;width:18px;height:18px;color:var(--wat);transition:transform .15s}
#fkai .fkai-team-a svg{display:block;width:100%;height:100%}
#fkai .fkai-c{flex:none;display:flex;align-items:center;gap:8px;margin:0;padding:12px 14px 6px;border:0;border-top:1px solid #EDF1F8;background:#fff}
#fkai .fkai-i{flex:1;min-width:0;width:auto;height:50px;margin:0;padding:0 20px;border:1.5px solid #C9D4EA;border-radius:999px;background:#fff;color:var(--ink);font-family:'Outfit','Open Sans',Arial,sans-serif;font-size:16px;font-weight:400;line-height:normal;letter-spacing:0;box-shadow:none;outline:0;-webkit-appearance:none;appearance:none;transition:border-color .15s,box-shadow .15s}
#fkai .fkai-i:focus{border-color:var(--fb);box-shadow:0 0 0 4px rgba(0,74,173,.10)}
#fkai .fkai-i::placeholder{color:#8794B3;opacity:1}
#fkai .fkai-s{flex:none;display:grid;place-items:center;width:50px;height:50px;margin:0;padding:0;border-radius:50%;background:var(--wab);color:#fff;text-decoration:none;box-shadow:0 6px 14px rgba(18,128,74,.28);transition:background-color .15s,transform .15s}
#fkai .fkai-s svg{display:block;width:25px;height:25px}
#fkai .fkai-f{flex:none;margin:0;padding:2px 16px calc(12px + env(safe-area-inset-bottom));background:none;font-family:'Fanwood Text',Georgia,serif;font-variant:small-caps;font-size:14.5px;line-height:1.3;color:var(--mut);text-align:center}
#fkai a:focus-visible,#fkai button:focus-visible{outline:3px solid rgba(0,74,173,.5);outline-offset:2px}
#fkai .fkai-b:focus-visible{outline:3px solid #FCD34D;outline-offset:3px}
#fkai .fkai-sr{position:absolute!important;width:1px!important;height:1px!important;margin:-1px!important;padding:0!important;overflow:hidden!important;clip:rect(0 0 0 0)!important;white-space:nowrap!important;border:0!important}
html.fkai-lock{overflow:hidden!important}
@media (hover:hover){
#fkai .fkai-b:hover{background:var(--fbd);color:#fff;transform:translateY(-2px);box-shadow:0 0 0 3px #fff,0 18px 36px rgba(0,58,138,.40)}
#fkai .fkai-x:hover{background:#fff;color:var(--fbd);transform:rotate(90deg)}
#fkai .fkai-go:hover{background:var(--fbd);border-color:var(--fbd);color:#fff;text-decoration:none;transform:translateY(-1px)}
#fkai .fkai-go.ghost:hover{background:var(--pk);border-color:var(--fb);color:var(--fb)}
#fkai .fkai-wa:hover{background:#DDF3E6;color:var(--wat);text-decoration:none;transform:translateY(-1px)}
#fkai .fkai-wa.solid:hover{background:#0E6E3F;border-color:#0E6E3F;color:#fff}
#fkai .fkai-chip:hover{background:var(--pk);border-color:var(--fb);color:var(--fb)}
#fkai .fkai-team:hover{background:#DFF3E7;color:var(--wat);text-decoration:none;transform:translateY(-1px);box-shadow:0 8px 20px rgba(18,128,74,.14)}
#fkai .fkai-team:hover .fkai-team-a{transform:translateX(3px)}
#fkai .fkai-s:hover{background:var(--wa);color:#fff;transform:scale(1.06)}
}
@media (min-width:561px){#fkai .fkai-v{display:none!important}}
@media (max-width:560px){
#fkai .fkai-b{width:56px;height:56px;padding:0;gap:0;justify-content:center}
#fkai .fkai-b svg{width:27px;height:27px}
#fkai .fkai-bl{display:none}
#fkai .fkai-p{left:0;right:0;bottom:0;width:100%;max-width:none;height:calc(100vh - 16px);height:calc(100dvh - 16px);max-height:none;border-radius:24px 24px 0 0;transform-origin:50% 100%;animation-name:fkaiUp;animation-duration:.32s}
#fkai .fkai-p.out{animation-name:fkaiDown;animation-duration:.24s}
#fkai .fkai-h{gap:12px;padding:26px 14px 16px 16px;touch-action:none}
#fkai .fkai-av{width:50px;height:50px}
#fkai .fkai-h::before{content:"";position:absolute;top:10px;left:50%;width:42px;height:5px;margin-left:-21px;border-radius:3px;background:rgba(0,74,173,.2)}
#fkai .fkai-ht p{font-size:15px}
#fkai .fkai-m{padding:16px 14px 14px}
}
@media (prefers-reduced-motion:reduce){#fkai *,#fkai .fkai-b,#fkai .fkai-p,#fkai .fkai-v{animation:none!important;transition:none!important}}
@media print{#fkai{display:none!important}}
</style>
<script>
(function () {
	'use strict';
	var R = document.getElementById('fkai');
	if (!R || R.getAttribute('data-ready')) return;
	R.setAttribute('data-ready', '1');
	var flag = false;
	try { flag = /(?:^|;\s*)fika_help_pv=1(?:;|$)/.test(document.cookie); } catch (e) {}
	if (R.getAttribute('data-show') !== '1' && !flag) return; // preview: only for those who opened the preview link

	var D = <?php echo wp_json_encode( $d, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE ); ?>;
	var GREET = 'Hello Fika, ';
	var B = R.querySelector('.fkai-b'), V = R.querySelector('.fkai-v'), P = R.querySelector('.fkai-p'), H = R.querySelector('.fkai-h'),
		M = R.querySelector('.fkai-m'), F = R.querySelector('.fkai-c'), I = R.querySelector('.fkai-i'), S = R.querySelector('.fkai-s'), X = R.querySelector('.fkai-x');
	var mq = window.matchMedia ? window.matchMedia('(max-width: 560px)') : null;
	var still = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
	function phone() { return mq ? mq.matches : window.innerWidth <= 560; }
	R.className += ' on';

	function ic(d, w) { return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="' + (w || 1.8) + '" stroke-linecap="round" stroke-linejoin="round">' + d + '</svg>'; }
	var IC = {
		truck: ic('<path d="M2.5 6.5h11v9h-11z"/><path d="M13.5 9.5h4.3l3.2 3.5v2.5h-7.5"/><circle cx="6.5" cy="17" r="1.9"/><circle cx="17" cy="17" r="1.9"/>'),
		candy: ic('<circle cx="12" cy="12" r="4.6"/><path d="M7.7 10.4 3 7.6v8.8l4.7-2.8M16.3 10.4 21 7.6v8.8l-4.7-2.8"/><path d="M10.2 10.6c1.4-.9 3.3-.1 3.7 1.5"/>'),
		steps: ic('<path d="M10 6.5h10M10 12h10M10 17.5h10"/><circle cx="5" cy="6.5" r="1.5"/><circle cx="5" cy="12" r="1.5"/><circle cx="5" cy="17.5" r="1.5"/>'),
		bag: ic('<path d="M5.5 8.5h13l-1.2 12H6.7z"/><path d="M9 11V7.5a3 3 0 0 1 6 0V11"/>'),
		leaf: ic('<path d="M5 19.5C4.6 11 9.6 5.2 20 4.6 19.7 14.6 14 19.9 5 19.5z"/><path d="M5 19.5c3.4-4.6 6.9-7.6 10.6-9.6"/>'),
		fish: ic('<path d="M2.8 12c2.7-4.3 8.7-5.6 12.7-2.1L20.6 7v10l-5.1-2.9C11.5 17.6 5.5 16.3 2.8 12z"/><circle cx="7.7" cy="11.3" r="1.05" fill="currentColor" stroke="none"/>'),
		cash: ic('<rect x="2.5" y="6.5" width="19" height="11" rx="2.2"/><circle cx="12" cy="12" r="2.6"/><path d="M6 10v4M18 10v4"/>'),
		box: ic('<path d="M3.5 7.7 12 3.5l8.5 4.2v8.6L12 20.5l-8.5-4.2z"/><path d="M3.5 7.7 12 12l8.5-4.3M12 12v8.5"/>'),
		arrow: ic('<path d="M5 12h14M13 6l6 6-6 6"/>', 2.2),
		check: ic('<path d="M5 12.5l4.5 4.5L19 7.5"/>', 3),
		wa: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 20.5l1.3-4.2A8.5 8.5 0 1 1 8 19.4z"/><path d="M9 8.6c0 3.3 3 6.4 6.4 6.4l1.2-1.6-2-1-1 .8a5 5 0 0 1-2.8-2.8l.8-1-1-2z" fill="currentColor" stroke="none"/></svg>'
	};

	// ---------- small helpers ----------
	function el(tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined && text !== null) n.textContent = String(text); return n; }
	function list(k) { return Array.isArray(D[k]) ? D[k] : []; }
	function count() { return list('sour').length + list('sweet').length; }
	function money(p) { p = String(p); return '$' + (/\.00$/.test(p) ? p.slice(0, -3) : p); }
	function waUrl(t) { return 'https://wa.me/' + String(D.wa) + (t ? '?text=' + encodeURIComponent(t) : ''); }
	function url(k) { var u = D.u && D.u[k]; return typeof u === 'string' && /^https:\/\//.test(u) ? u : '/'; }

	// The conversation, kept while the visitor moves between pages (this tab only).
	var KEY = 'fkai2', st = { e: [] };
	try { var s0 = JSON.parse(sessionStorage.getItem(KEY) || 'null'); if (s0 && Array.isArray(s0.e)) st = s0; } catch (e) {}
	function save() { try { st.e = st.e.slice(-30); sessionStorage.setItem(KEY, JSON.stringify(st)); } catch (e) {} }

	// ---------- answer cards ----------
	function card(icon, title) {
		var c = el('div', 'fkai-card'), h = el('div', 'fkai-ch'), i = el('span', 'fkai-ci');
		i.innerHTML = IC[icon] || '';
		h.appendChild(i); h.appendChild(el('h3', 'fkai-ct', title)); c.appendChild(h);
		return c;
	}
	function tx(c, t, cls) { var p = el('p', cls || 'fkai-tx', t); c.appendChild(p); return p; }
	function acts(c, a) { var w = el('div', 'fkai-acts'); a.forEach(function (x) { if (x) w.appendChild(x); }); c.appendChild(w); return w; }
	function go(label, href, ghost) {
		var a = el('a', 'fkai-go' + (ghost ? ' ghost' : ''));
		a.href = href;
		a.appendChild(el('span', null, label));
		a.insertAdjacentHTML('beforeend', IC.arrow);
		a.addEventListener('click', function (e) { if (a.host === location.host && a.pathname === location.pathname) { e.preventDefault(); close(); } });
		return a;
	}
	function waBtn(label, text, solid) {
		var a = el('a', 'fkai-wa' + (solid ? ' solid' : ''));
		a.href = waUrl(text); a.target = '_blank'; a.rel = 'noopener';
		a.insertAdjacentHTML('afterbegin', IC.wa);
		a.appendChild(el('span', null, label));
		return a;
	}
	function pills(c, a, cls) {
		var w = el('div', 'fkai-pills');
		a.forEach(function (x) {
			if (!x || !x.n) return;
			var p = el('span', 'fkai-pill' + (cls ? ' ' + cls : '')), i = el('span', 'fkai-pi'), art = '';
			i.setAttribute('aria-hidden', 'true');
			try { if (typeof window.FIKA_CARTOON === 'function' && x.s) art = String(window.FIKA_CARTOON(String(x.s)) || ''); } catch (e) { art = ''; }
			if (art.indexOf('<svg') === 0) i.innerHTML = art; else i.className += ' dot';
			p.appendChild(i); p.appendChild(el('span', null, x.n)); w.appendChild(p);
		});
		c.appendChild(w);
		return w;
	}

	// Delivery dates: the checkout's rule (Beirut time). Before 5 pm: Beirut the next day, outside Beirut in 2 days;
	// from 5 pm a day more. No deliveries on Sundays.
	function beirut() {
		var v = {};
		new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Beirut', year: 'numeric', month: 'numeric', day: 'numeric', hour: 'numeric', hourCycle: 'h23' }).formatToParts(new Date()).forEach(function (p) { v[p.type] = parseInt(p.value, 10); });
		if (!v.year || !v.month || !v.day || isNaN(v.hour)) throw new Error('date');
		return v;
	}
	function due(out, n) {
		var days = (n.hour >= 17 ? 2 : 1) + (out ? 1 : 0);
		var d = new Date(Date.UTC(n.year, n.month - 1, n.day));
		while (days > 0) { d.setUTCDate(d.getUTCDate() + 1); if (d.getUTCDay() !== 0) days--; }
		return d.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', timeZone: 'UTC' });
	}

	function rDel() {
		var c = card('truck', 'Delivery'), n = null, rows = el('div', 'fkai-rows');
		try { n = beirut(); } catch (e) { n = null; }
		[['Beirut', '$5', false], ['Outside Beirut', '$6', true]].forEach(function (x) {
			var r = el('div', 'fkai-row'), l = el('div'), when = '';
			try { when = n ? 'Arrives ' + due(x[2], n) : ''; } catch (e) { when = ''; }
			l.appendChild(el('b', null, x[0]));
			l.appendChild(el('small', null, when || (x[2] ? 'In 2 days if you order before 5 pm' : 'The next day if you order before 5 pm')));
			r.appendChild(l); r.appendChild(el('span', 'fkai-pr', x[1])); rows.appendChild(r);
		});
		c.appendChild(rows);
		if (n) tx(c, n.hour >= 17 ? 'It’s after 5 pm in Beirut, so these dates include one extra day.' : 'Order before 5 pm today for these dates.', 'fkai-note');
		tx(c, 'We deliver Monday to Saturday. We can’t deliver to Nabatieh and bordering cities for now.', 'fkai-note');
		acts(c, [waBtn('Ask about delivery', 'Hello Fika, I have a question about delivery: ')]);
		return c;
	}
	function rStock() {
		var c = card('candy', 'In stock today');
		if (!count()) {
			tx(c, 'We’re restocking right now. Message us and we’ll tell you when your favourites are back.');
			acts(c, [waBtn('Ask about restocking', 'Hello Fika, when will you restock? ')]);
			return c;
		}
		tx(c, D.price ? 'Every candy is ' + money(D.price) + ' per 100 g. Mix them any way you like.' : 'Prices are per 100 g, shown on each candy.');
		if (list('sour').length) { tx(c, 'Sour · ' + list('sour').length, 'fkai-k'); pills(c, list('sour')); }
		if (list('sweet').length) { tx(c, 'Sweet · ' + list('sweet').length, 'fkai-k'); pills(c, list('sweet')); }
		acts(c, [go('Shop Mix your own', url('mix')), waBtn('Ask about a candy', 'Hello Fika, I have a question about your candies: ')]);
		return c;
	}
	function rHow() {
		var c = card('steps', 'How to order'), ol = el('ol', 'fkai-steps');
		['Pick your candies on Mix your own, 100 g at a time, or choose a 500 g ready mix.', 'Open your bag and go to checkout. Orders start from 100 g.', 'Pay cash when your bag arrives.'].forEach(function (t) { ol.appendChild(el('li', null, t)); });
		c.appendChild(ol);
		acts(c, [go('Mix your own', url('mix')), go('Ready mix', url('ready'), true)]);
		return c;
	}
	function rMix() {
		var c = card('bag', 'Ready mixes'), mixes = list('mixes');
		if (!mixes.length) {
			tx(c, 'Our ready mixes are sold out right now. You can build your own bag on Mix your own.');
			acts(c, [go('Mix your own', url('mix'))]);
			return c;
		}
		tx(c, 'Having a hard time deciding? Our ready mixes come in 500 g bags, mixed for you.');
		mixes.forEach(function (m) {
			var r = el('div', 'fkai-mx'), t = el('div', 'fkai-mxt'), p = el('div', 'fkai-mxp');
			if (m.i && /^https:\/\//.test(m.i)) { var im = el('img'); im.src = m.i; im.alt = ''; im.decoding = 'async'; im.width = 60; im.height = 60; r.appendChild(im); }
			else r.appendChild(el('span', 'ph'));
			t.appendChild(el('b', null, m.n));
			if (m.d) t.appendChild(el('small', null, m.d));
			if (m.g) { var g = el('span', 'fkai-tag'); g.innerHTML = IC.check; g.appendChild(el('span', null, 'Gelatin-free')); t.appendChild(g); }
			p.appendChild(el('b', null, money(m.p))); p.appendChild(el('small', null, m.w || '500 g'));
			r.appendChild(t); r.appendChild(p); c.appendChild(r);
		});
		acts(c, [go('See the ready mixes', url('ready')), waBtn('Ask about the mixes', 'Hello Fika, I have a question about the ready mixes: ')]);
		return c;
	}
	function rDiet() {
		var c = card('leaf', 'Gelatin-free and vegan'), all = count(), pk = list('pork').length, mixes = list('mixes');
		var mixGf = mixes.length && mixes.every(function (m) { return m.g; });
		tx(c, pk ? (all - pk) + ' of our ' + all + ' candies are gelatin-free.' : 'All our candies in stock today are gelatin-free.', 'fkai-big');
		if (pk) { tx(c, pk === 1 ? 'Contains pork gelatin' : 'These contain pork gelatin', 'fkai-k'); pills(c, list('pork'), 'pork'); }
		if (list('vegan').length) { tx(c, 'Vegan · ' + list('vegan').length, 'fkai-k'); pills(c, list('vegan')); }
		if (list('gluten').length) { tx(c, 'Gluten-free · ' + list('gluten').length, 'fkai-k'); pills(c, list('gluten')); }
		tx(c, 'On Mix your own, the Gelatin-free filter shows them at a glance.' + (mixGf ? ' Our ready mixes are all gelatin-free too.' : ''), 'fkai-note');
		acts(c, [go('Mix your own', url('mix')), waBtn('Ask about ingredients', 'Hello Fika, I have a question about ingredients: ')]);
		return c;
	}
	function rClub() {
		var c = card('fish', 'Fika Club'), lad = el('div', 'fkai-lad');
		tx(c, 'Free to join. Every kilogram we deliver to you swims you closer to free sweets.');
		[['3 kg', '100 g free'], ['6 kg', '200 g free'], ['10 kg', '400 g free'], ['15 kg', '1 kg free']].forEach(function (x, i) {
			var d = el('div', i === 3 ? 'top' : ''); d.appendChild(el('b', null, x[0])); d.appendChild(el('small', null, x[1])); lad.appendChild(d);
		});
		c.appendChild(lad);
		tx(c, 'After 15 kg, a new lap begins. To join, tick “Create a Fika Club account” at checkout.', 'fkai-note');
		acts(c, [go('See my progress', url('account')), waBtn('Ask about Fika Club', 'Hello Fika, I have a question about Fika Club: ')]);
		return c;
	}
	function rPay() {
		var c = card('cash', 'Payment');
		tx(c, 'We take cash on delivery only. You pay the driver when your bag arrives, so there is nothing to pay online.');
		acts(c, [waBtn('Ask about payment', 'Hello Fika, I have a question about payment: ')]);
		return c;
	}
	function rTrack() {
		var c = card('box', 'Your order');
		tx(c, 'Send us your order number, or the phone number you ordered with, and we’ll check on it for you.');
		tx(c, 'Delivery takes 1 to 2 days in Beirut and 2 to 3 days outside Beirut, Monday to Saturday.', 'fkai-note');
		acts(c, [waBtn('Message us about my order', 'Hello Fika, could you check on my order? My order number is ', true)]);
		return c;
	}

	var T = {
		del: { c: 'Delivery', q: 'How much is delivery, and when will it arrive?', r: rDel },
		stock: { c: 'In stock', q: 'What’s in stock today?', r: rStock },
		how: { c: 'How to order', q: 'How do I order?', r: rHow },
		mix: { c: 'Ready mixes', q: 'What are the ready mixes?', r: rMix },
		diet: { c: 'Gelatin-free & vegan', q: 'Which candies are gelatin-free or vegan?', r: rDiet },
		club: { c: 'Fika Club', q: 'How does Fika Club work?', r: rClub },
		pay: { c: 'Payment', q: 'How do I pay?', r: rPay },
		track: { c: 'My order', q: 'Can you check on my order?', r: rTrack }
	};
	var ORDER = ['del', 'stock', 'how', 'mix', 'diet', 'club', 'pay', 'track'];

	// ---------- the thread ----------
	var quiet = false; // rows restored from earlier pages appear without the entrance animation
	function row(cls) { var r = el('div', 'fkai-r ' + cls + (quiet ? ' nm' : '')); M.appendChild(r); return r; }
	function bot(nodes) {
		var r = row('bot'), a = el('span', 'fkai-mav'), c = el('div', 'fkai-col');
		a.setAttribute('aria-hidden', 'true');
		r.appendChild(a); r.appendChild(c);
		nodes.forEach(function (n) { if (n) c.appendChild(n); });
		return r;
	}
	function bubble(t) { return el('p', 'fkai-bb', t); }
	function me(t) { var r = row('me'); r.appendChild(el('p', 'fkai-me', t)); return r; }
	function drop(n) { if (n && n.parentNode) n.parentNode.removeChild(n); }
	function dropChips() { var q = M.querySelectorAll('.fkai-qr'); for (var i = 0; i < q.length; i++) drop(q[i]); }
	function scrollTo(n) {
		var top = n ? Math.max(0, n.offsetTop - 12) : M.scrollHeight;
		try { M.scrollTo({ top: top, behavior: still ? 'auto' : 'smooth' }); } catch (e) { M.scrollTop = top; }
	}
	function answer(k) {
		try { return T[k].r(); } catch (e) {
			var c = el('div', 'fkai-card');
			tx(c, 'Sorry, this answer did not load. Our team will gladly help on WhatsApp.');
			acts(c, [waBtn('Message us on WhatsApp', GREET, true)]);
			return c;
		}
	}
	function chips(ex, more) {
		dropChips();
		var w = el('div', 'fkai-qr' + (quiet ? ' nm' : '')), c = el('div', 'fkai-chips');
		if (more) w.appendChild(el('p', 'fkai-ql', 'Anything else?'));
		ORDER.forEach(function (k) {
			if (k === ex) return;
			var b = el('button', 'fkai-chip');
			b.type = 'button'; b.setAttribute('data-k', k);
			b.appendChild(el('span', null, T[k].c));
			if (k === 'stock' && count()) b.appendChild(el('small', null, count()));
			b.addEventListener('click', function () { ask(k); });
			c.appendChild(b);
		});
		w.appendChild(c);
		if (!more) w.appendChild(team());
		M.appendChild(w);
		return w;
	}
	// The welcome's direct line to the team: WhatsApp opens with a message started.
	function team() {
		var a = el('a', 'fkai-team'), t = el('span', 'fkai-team-t'), i = el('span', 'fkai-team-i'), g = el('span', 'fkai-team-a');
		a.href = waUrl(GREET); a.target = '_blank'; a.rel = 'noopener';
		i.innerHTML = IC.wa; g.innerHTML = IC.arrow; g.setAttribute('aria-hidden', 'true');
		t.appendChild(el('b', null, 'Chat with our team'));
		t.appendChild(el('small', null, 'WhatsApp ' + D.wal));
		a.appendChild(i); a.appendChild(t); a.appendChild(g);
		a.addEventListener('click', function () { setTimeout(function () { sent(''); }, 0); });
		return a;
	}
	var busy = false;
	function ask(k) {
		if (busy || !T[k]) return;
		busy = true; dropChips();
		var u = me(T[k].q), t = bot([el('div', 'fkai-typ')]);
		t.setAttribute('aria-hidden', 'true');
		t.querySelector('.fkai-typ').innerHTML = '<i></i><i></i><i></i>';
		st.e.push(['q', k]); save();
		scrollTo(u);
		setTimeout(function () {
			drop(t);
			bot([answer(k)]);
			chips(k, true);
			busy = false;
			scrollTo(u);
		}, still ? 0 : 700);
	}
	function sentNote(t, past) {
		if (t) return past ? 'Your message opened in WhatsApp, ready to send to ' + D.wal + '.' : 'WhatsApp is opening with your message, ready to send to ' + D.wal + '. Our team replies there.';
		return past ? 'WhatsApp opened for a message to our team.' : 'WhatsApp is opening, so you can write to our team there.';
	}
	var built = false;
	function build() {
		if (built) return;
		built = true;
		quiet = st.e.length > 0;
		bot([bubble('Hej, and welcome to Fika.'), bubble('Choose a topic for a quick answer, or chat with our team on WhatsApp.')]);
		var last = null, any = false;
		st.e.forEach(function (ev) {
			if (!ev || !ev.length) return;
			if (ev[0] === 'q' && T[ev[1]]) { me(T[ev[1]].q); bot([answer(ev[1])]); last = ev[1]; any = true; }
			else if (ev[0] === 'w') { var t = String(ev[1] || ''); if (t) me(t); bot([bubble(sentNote(t, true)), waBtn('Open WhatsApp', t || GREET)]); last = null; any = true; }
		});
		chips(last, any);
		quiet = false;
	}

	// ---------- writing to the team: opens WhatsApp with the message ----------
	function typed() { return I.value.replace(/^\s+|\s+$/g, ''); }
	function syncSend() { S.href = waUrl(typed() || GREET); }
	I.addEventListener('input', syncSend);
	function sent(t) {
		st.e.push(['w', t]); save();
		dropChips();
		if (t) me(t);
		bot([bubble(sentNote(t, false)), waBtn('Open WhatsApp', t || GREET)]);
		chips(null, true);
		setTimeout(function () { scrollTo(null); }, 30);
	}
	S.addEventListener('click', function () {
		var t = typed().slice(0, 600);
		S.href = waUrl(t || GREET);
		sent(t);
		I.value = '';
		setTimeout(syncSend, 30);
	});
	F.addEventListener('submit', function (e) { e.preventDefault(); S.click(); });
	syncSend();

	// ---------- today's stock (the page may come from the page cache) ----------
	var fresh = false;
	function refresh() {
		if (fresh || !window.fetch || typeof D.api !== 'string') return;
		fresh = true;
		window.fetch(D.api, { credentials: 'omit', headers: { Accept: 'application/json' } }).then(function (r) { return r.ok ? r.json() : null; }).then(function (j) {
			if (!j || !Array.isArray(j.sour) || !Array.isArray(j.sweet)) return;
			['sour', 'sweet', 'mixes', 'vegan', 'gluten', 'pork'].forEach(function (k) { if (Array.isArray(j[k])) D[k] = j[k]; });
			if (typeof j.price === 'string') D.price = j.price;
			var s = M.querySelector('.fkai-chip[data-k="stock"] small');
			if (s) s.textContent = String(count());
		})['catch'](function () {});
	}

	// ---------- open and close ----------
	function lock(on) { document.documentElement.classList[on && phone() ? 'add' : 'remove']('fkai-lock'); }
	function fit() {
		var vv = window.visualViewport;
		if (vv && !P.hidden && phone() && window.innerHeight - vv.height > 120) { // the phone's keyboard is up
			P.style.top = Math.round(vv.offsetTop + 8) + 'px'; P.style.bottom = 'auto'; P.style.height = Math.round(vv.height - 8) + 'px';
		} else { P.style.top = ''; P.style.bottom = ''; P.style.height = ''; }
	}
	var closing = 0;
	function open() {
		if (!P.hidden && !closing) return;
		clearTimeout(closing); closing = 0;
		P.classList.remove('out'); V.classList.remove('out'); P.style.transform = '';
		build();
		R.setAttribute('data-open', '1');
		B.setAttribute('aria-expanded', 'true');
		P.setAttribute('aria-modal', phone() ? 'true' : 'false');
		P.hidden = false; V.hidden = !phone();
		lock(true); fit(); refresh();
		M.scrollTop = M.scrollHeight;
		setTimeout(function () { try { P.focus({ preventScroll: true }); } catch (e) { P.focus(); } }, 40);
	}
	function close() {
		if (P.hidden || closing) return;
		R.setAttribute('data-open', '0');
		B.setAttribute('aria-expanded', 'false');
		lock(false);
		function done() { closing = 0; P.hidden = true; V.hidden = true; P.classList.remove('out'); V.classList.remove('out'); P.style.transform = ''; P.style.transition = ''; fit(); }
		if (still) done(); else { P.classList.add('out'); V.classList.add('out'); closing = setTimeout(done, 260); }
		try { B.focus({ preventScroll: true }); } catch (e) {}
	}
	B.addEventListener('click', open);
	X.addEventListener('click', close);
	V.addEventListener('click', close);
	document.addEventListener('keydown', function (e) { if ((e.key === 'Escape' || e.key === 'Esc') && !P.hidden && !closing) close(); });
	// On phones the chat is a sheet: keep keyboard focus inside it.
	P.addEventListener('keydown', function (e) {
		if (e.key !== 'Tab' || !phone()) return;
		var f = P.querySelectorAll('button, a[href], input'), a = [];
		for (var i = 0; i < f.length; i++) if (f[i].offsetParent !== null) a.push(f[i]);
		if (!a.length) return;
		if (e.shiftKey && (document.activeElement === a[0] || document.activeElement === P)) { e.preventDefault(); a[a.length - 1].focus(); }
		else if (!e.shiftKey && document.activeElement === a[a.length - 1]) { e.preventDefault(); a[0].focus(); }
	});
	// Swipe the sheet's header down to close it.
	var y0 = null, dy = 0;
	H.addEventListener('touchstart', function (e) { if (!phone() || e.touches.length !== 1) return; y0 = e.touches[0].clientY; dy = 0; }, { passive: true });
	H.addEventListener('touchmove', function (e) { if (y0 === null) return; dy = Math.max(0, e.touches[0].clientY - y0); P.style.transition = 'none'; P.style.transform = dy ? 'translateY(' + dy + 'px)' : ''; }, { passive: true });
	function swipeEnd() { if (y0 === null) return; y0 = null; P.style.transition = ''; if (dy > 90) close(); else P.style.transform = ''; dy = 0; }
	H.addEventListener('touchend', swipeEnd);
	H.addEventListener('touchcancel', function () { dy = 0; swipeEnd(); });
	if (window.visualViewport) { window.visualViewport.addEventListener('resize', fit); window.visualViewport.addEventListener('scroll', fit); }
	if (mq) {
		var onMq = function () { if (P.hidden) return; V.hidden = !phone(); P.setAttribute('aria-modal', phone() ? 'true' : 'false'); lock(true); fit(); };
		if (mq.addEventListener) mq.addEventListener('change', onMq); else if (mq.addListener) mq.addListener(onMq);
	}
})();
</script>
		<?php
	}, 50 );
}
