<?php
/**
 * Fika help: a free chat bubble with tap-to-answer questions (no AI, nothing typed, no cost).
 * - Bottom-left button opens "Fika help": Delivery prices and times, How to order, What's in stock today, Ready
 *   mixes, Gelatin-free and vegan, Fika Club rewards, Payment, and a green "Talk to us on WhatsApp" (79 411 565).
 * - Stock, prices, ready mixes and the gelatin / vegan / pork gelatin lists are read from the shop (published,
 *   visible in the catalogue, in stock), cached 10 minutes and cleared when a product changes.
 * - WooCommerce > Fika help: Off / Preview / On, and the preview link. Preview: visitors who opened the preview
 *   link (cookie for 7 days) and shop managers. Mode defaults to Preview until it is saved.
 *   GET /fika/v1/assistant-preview (shop managers) returns the preview link.
 * - Not shown on the checkout or order-received pages.
 * - The AI version (Claude Haiku 5.5) is kept, not installed, in wordpress/snippets/fika-assistant-ai.php.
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

	function fika_help_visible() {
		$mode = fika_help_mode();
		if ( 'off' === $mode ) return false;
		if ( function_exists( 'is_checkout' ) && ( is_checkout() || is_order_received_page() ) ) return false;
		if ( 'on' === $mode || current_user_can( 'manage_woocommerce' ) ) return true;
		return isset( $_COOKIE['fika_help_p'] ) && hash_equals( fika_help_key(), (string) $_COOKIE['fika_help_p'] );
	}

	add_action( 'init', function () {
		if ( isset( $_GET['fika_help'] ) && hash_equals( fika_help_key(), (string) $_GET['fika_help'] ) ) {
			setcookie( 'fika_help_p', fika_help_key(), time() + 7 * DAY_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
			$_COOKIE['fika_help_p'] = fika_help_key();
		}
	} );

	add_action( 'rest_api_init', function () {
		register_rest_route( 'fika/v1', '/assistant-preview', array(
			'methods'             => 'GET',
			'permission_callback' => function () { return current_user_can( 'manage_woocommerce' ); },
			'callback'            => function () { return array( 'mode' => fika_help_mode(), 'link' => fika_help_link() ); },
		) );
	} );

	// The answers, built from the shop's products.
	function fika_help_answers() {
		$a = get_transient( 'fika_help_answers' );
		if ( false !== $a ) return $a;
		$sour = $sweet = $mixes = $vegan = $pork = $prices = array();
		$ps = wc_get_products( array( 'status' => 'publish', 'limit' => 200, 'stock_status' => 'instock', 'visibility' => 'catalog', 'orderby' => 'menu_order', 'order' => 'ASC' ) );
		foreach ( $ps as $p ) {
			$cats = wp_list_pluck( get_the_terms( $p->get_id(), 'product_cat' ) ?: array(), 'name' );
			$tags = wp_list_pluck( get_the_terms( $p->get_id(), 'product_tag' ) ?: array(), 'name' );
			$name = html_entity_decode( $p->get_name(), ENT_QUOTES );
			if ( in_array( 'Ready Mix', $cats, true ) ) { $mixes[] = '- ' . $name . ': $' . wc_format_decimal( $p->get_price(), 2 ); continue; }
			$prices[ wc_format_decimal( $p->get_price(), 2 ) ][] = $name;
			if ( in_array( 'Sour', $cats, true ) ) $sour[] = '- ' . $name; else $sweet[] = '- ' . $name;
			if ( in_array( 'Vegan', $tags, true ) ) $vegan[] = '- ' . $name;
			if ( in_array( 'Pork Gelatin', $tags, true ) ) $pork[] = $name;
		}
		$priceline = 1 === count( $prices ) ? 'All candies are $' . key( $prices ) . ' per 100 g.' : 'Prices are per 100 g and shown on each candy.';
		$gel = $pork ? 'Almost all our candies are gelatin-free. ' . ( 1 === count( $pork ) ? 'One contains pork gelatin: ' . $pork[0] . '.' : count( $pork ) . ' contain pork gelatin: ' . implode( ', ', array_slice( $pork, 0, -1 ) ) . ' and ' . end( $pork ) . '.' ) : 'All our candies in stock today are gelatin-free.';
		$a = array(
			array( 'Delivery prices and times', "Inside Beirut: \$5. Order before 5 pm and it arrives the next day; from 5 pm, in two days.\nOutside Beirut: \$6. Before 5 pm, in two days; from 5 pm, in three days.\nWe deliver Monday to Saturday. We cannot deliver to Nabatieh and bordering cities for now." ),
			array( 'How to order', "Build your own bag on Mix your own, choosing each candy by 100 g, or pick a ready mix of 500 g. Add them to your bag, go to checkout and pay cash on delivery. You can order from 100 g.\n" . home_url( '/mix-your-own/' ) ),
			array( "What's in stock today", $priceline . ( $sour ? "\n\nSour:\n" . implode( "\n", $sour ) : '' ) . ( $sweet ? "\n\nSweet:\n" . implode( "\n", $sweet ) : '' ) ),
			array( 'Ready mixes', $mixes ? "500 g bags:\n" . implode( "\n", $mixes ) . "\nThe Sour Mix is made from our sour candies, the Sweet Mix from our sweet ones, and the Sweet & Sour Mix from both.\n" . home_url( '/ready-mix/' ) : 'Our ready mixes are sold out right now. You can build your own bag on Mix your own.' ),
			array( 'Gelatin-free and vegan', $gel . ( $vegan ? "\n\nVegan:\n" . implode( "\n", $vegan ) : '' ) ),
			array( 'Fika Club rewards', "Fika Club is free: tick \"Create a Fika Club account\" at checkout. Every delivered kilogram counts:\n- 3 kg: 100 g on us\n- 6 kg: 200 g on us\n- 10 kg: 400 g on us\n- 15 kg: a whole kilogram on us\nThen the next lap starts." ),
			array( 'Payment', 'We take cash on delivery only. You pay the driver when your bag arrives.' ),
		);
		set_transient( 'fika_help_answers', $a, 10 * MINUTE_IN_SECONDS );
		return $a;
	}
	foreach ( array( 'woocommerce_update_product', 'woocommerce_product_set_stock_status' ) as $h ) {
		add_action( $h, function () { delete_transient( 'fika_help_answers' ); } );
	}

	add_action( 'admin_menu', function () {
		add_submenu_page( 'woocommerce', 'Fika help', 'Fika help', 'manage_woocommerce', 'fika-help', 'fika_help_admin' );
	}, 60 );

	function fika_help_admin() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) return;
		if ( isset( $_POST['fika_help_save'] ) && check_admin_referer( 'fika_help' ) ) {
			$m = sanitize_key( $_POST['fika_help_mode'] ?? 'preview' );
			update_option( 'fika_help_mode', in_array( $m, array( 'off', 'preview', 'on' ), true ) ? $m : 'preview', false );
			echo '<div class="notice notice-success"><p>Saved.</p></div>';
		}
		$mode = fika_help_mode();
		?>
		<div class="wrap">
			<h1>Fika help</h1>
			<p>The chat button with tap-to-answer questions. Answers about stock, prices and gelatin update by themselves from the products.</p>
			<form method="post"><?php wp_nonce_field( 'fika_help' ); ?>
				<table class="form-table">
					<tr><th>Show the button</th><td>
						<?php foreach ( array( 'off' => 'Off', 'preview' => 'Preview only (the link below and shop managers)', 'on' => 'On for every visitor' ) as $v => $l ) : ?>
							<label style="display:block;margin:4px 0"><input type="radio" name="fika_help_mode" value="<?php echo esc_attr( $v ); ?>" <?php checked( $mode, $v ); ?>> <?php echo esc_html( $l ); ?></label>
						<?php endforeach; ?>
					</td></tr>
					<tr><th>Preview link</th><td><code><?php echo esc_html( fika_help_link() ); ?></code></td></tr>
				</table>
				<p><button class="button button-primary" name="fika_help_save" value="1">Save</button></p>
			</form>
		</div>
		<?php
	}

	add_action( 'wp_footer', function () {
		if ( ! fika_help_visible() ) return;
		?>
<div id="fkai" class="fkai" data-open="0">
<button type="button" class="fkai-b" aria-label="Questions? Fika help" aria-expanded="false" aria-controls="fkai-p"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/></svg></button>
<section id="fkai-p" class="fkai-p" role="dialog" aria-label="Fika help" hidden>
<header><b>Fika help</b><button type="button" class="fkai-x" aria-label="Close">&times;</button></header>
<div class="fkai-m" aria-live="polite"></div>
<div class="fkai-q"></div>
<p class="fkai-n">Anything else? <a href="https://wa.me/96179411565" target="_blank" rel="noopener">WhatsApp us on 79 411 565</a></p>
</section>
</div>
<style>
.fkai{position:fixed;z-index:99990;left:max(16px,env(safe-area-inset-left));bottom:calc(16px + env(safe-area-inset-bottom));font-size:16px;line-height:1.45}
.fkai-b{width:56px;height:56px;border-radius:50%;border:0;background:#004AAD;color:#fff;display:grid;place-items:center;cursor:pointer;box-shadow:0 6px 18px rgba(0,40,100,.3)}
.fkai[data-open="1"] .fkai-b{display:none}
.fkai-p{width:min(360px,calc(100vw - 32px));height:min(560px,calc(100dvh - 32px));background:#fff;color:#14213d;border-radius:18px;box-shadow:0 12px 40px rgba(0,30,80,.28);display:flex;flex-direction:column;overflow:hidden}
.fkai-p[hidden]{display:none}
.fkai-p header{display:flex;align-items:center;justify-content:space-between;padding:10px 8px 10px 16px;background:#FDEAF2;color:#004AAD}
.fkai-p header b{font-size:17px}
.fkai-x{width:44px;height:44px;border:0;background:none;font-size:28px;line-height:1;color:#004AAD;cursor:pointer}
.fkai-m{position:relative;flex:1;overflow-y:auto;padding:12px;display:flex;flex-direction:column;gap:8px}
.fkai-m p{margin:0;padding:9px 12px;border-radius:14px;max-width:85%;white-space:pre-wrap;overflow-wrap:anywhere;font-size:15px}
.fkai-m .a{background:#f1f4f9;align-self:flex-start}
.fkai-m .u{background:#004AAD;color:#fff;align-self:flex-end}
.fkai-m a{color:inherit;text-decoration:underline}
.fkai-q{display:flex;flex-wrap:wrap;gap:6px;padding:10px 12px;border-top:1px solid #e5e9f0;max-height:44%;overflow-y:auto}
.fkai-q button{min-height:40px;padding:6px 12px;border:1.5px solid #004AAD;border-radius:999px;background:#fff;color:#004AAD;font-weight:600;font-size:14px;cursor:pointer}
.fkai-q a{min-height:40px;display:inline-flex;align-items:center;padding:0 14px;border-radius:999px;background:#25D366;color:#fff;font-weight:600;font-size:14px;text-decoration:none}
.fkai-n{margin:0;padding:0 12px 10px;font-size:12px;color:#6b7280}
.fkai-n a{color:#004AAD}
</style>
<script>
(function(){var A=<?php echo wp_json_encode( fika_help_answers() ); ?>;var R=document.getElementById('fkai'),B=R.querySelector('.fkai-b'),P=R.querySelector('.fkai-p'),M=R.querySelector('.fkai-m'),Q=R.querySelector('.fkai-q');
function add(cls,t){var p=document.createElement('p');p.className=cls;String(t).split(/(https:\/\/\S+)/).forEach(function(s,i){if(i%2){var a=document.createElement('a');a.href=s;a.target='_blank';a.rel='noopener';a.textContent=s.replace(/^https:\/\/(www\.)?/,'');p.appendChild(a);}else p.appendChild(document.createTextNode(s));});M.appendChild(p);return p;}
function open(o){R.dataset.open=o?'1':'0';P.hidden=!o;B.setAttribute('aria-expanded',o?'true':'false');if(o&&!M.firstChild)add('a','Hello. What would you like to know? Tap a question below.');if(!o)B.focus();}
A.forEach(function(x){var b=document.createElement('button');b.type='button';b.textContent=x[0];b.onclick=function(){var u=add('u',x[0]);add('a',x[1]);M.scrollTop=u.offsetTop-12;};Q.appendChild(b);});
var w=document.createElement('a');w.href='https://wa.me/96179411565';w.target='_blank';w.rel='noopener';w.textContent='Talk to us on WhatsApp';Q.appendChild(w);
B.onclick=function(){open(true);};R.querySelector('.fkai-x').onclick=function(){open(false);};
document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!P.hidden)open(false);});})();
</script>
		<?php
	}, 50 );
}
