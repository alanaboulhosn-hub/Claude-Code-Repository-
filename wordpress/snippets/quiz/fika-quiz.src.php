<?php
/**
 * Fika: "Help me choose", the taste quiz. A button at the bottom left of every page (the help chat has the bottom right);
 * the quiz opens in a panel only when it is clicked.
 * - INSTALLED OFF: customers see nothing, no page prints anything. Private preview: any shop page with
 *   ?fika_quiz_preview=<FIKA_QUIZ_KEY> shows the button to whoever opens that link (no login needed), nobody else;
 *   links on the page keep the key. For someone logged in (their pages are never cached) a cookie keeps the preview
 *   for the browser session; ?fika_quiz_preview=off ends it. WooCommerce > Fika quiz: Preview only / On for everyone.
 * - GOES ON WITH CHRISTMAS: switches itself on for everyone when the Christmas look is switched on (once), then stays on
 *   after Christmas is switched off, until changed in WooCommerce > Fika quiz. The same rule as the help chat.
 *   (The snippet itself has to stay active in Code Snippets: an inactive snippet does not run, so no link could work.)
 * - New customers: THREE questions, one tap each (sweet or sour, texture, flavour: three or four answers, from what is on
 *   the shelf), and the mix is there. Logged-in customers with a delivered order: rate the last bag (or skip), then
 *   their next mix; "Change my taste" is there for who wants it. Their answers are kept with their account (user meta
 *   fika_quiz_taste).
 * - How much: the suggestion is just over the shop's average order (candy, without delivery, last 30 days), and just
 *   over the customer's own average if they order more. A slider and a box to type in change it, 100 g at a time.
 *   Smaller: the candies we are least sure they will like go first; what is left is always the surest (quiz/mix.js).
 * - How sure we are of a candy: first how well it fits their answers, then what the shop's own orders say, worked out
 *   once a day (fika_quiz_learn).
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
	define( 'FIKA_QUIZ_VERSION', '%VERSION%' );
}
if ( ! defined( 'FIKA_QUIZ_KEY' ) ) {
	define( 'FIKA_QUIZ_KEY', '%KEY%' ); // ?fika_quiz_preview=<key>: the quiz for whoever opens that link only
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
	// The product list written into every page (fika-products-inline.php, kept 12 hours) holds an address per candy, made from
	// the page that happened to be open when it was put together. When that was a preview, its key does not belong there.
	add_filter( 'transient_fika_products_json', function ( $json ) {
		if ( ! is_string( $json ) || false === strpos( $json, '_preview=' ) ) {
			return $json;
		}
		return preg_replace( '/fika_(?:quiz|xm)_preview=[0-9A-Za-z]*(?:' . preg_quote( chr( 92 ) . 'u0026', '/' ) . '(?:#038;|amp;)?)?/', '', $json );
	} );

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
		return array( %IDS% );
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

	// WHAT THE SHOP'S ORDERS SAY, worked out once a day from the last 180 days (candies picked one by one; Ready Mixes and
	// free mystery tastes do not count). For each candy: how likely it is to be in a bag on the days it is on sale, for
	// bags of all kinds, only-sweet bags and only-sour bags. Kept as log odds x 100. A candy with few sales is pulled
	// towards the middle. And how much to suggest: the first 100 g step at least 5% over the average order.
	function fika_quiz_learn( $candies ) {
		$had = get_transient( 'fika_quiz_learn' );
		if ( is_array( $had ) && FIKA_QUIZ_VERSION === ( $had['v'] ?? '' ) ) {
			return $had;
		}
		global $wpdb;
		$kind  = array();
		$price = array();
		foreach ( $candies as $c ) {
			if ( 'ready-mix' !== $c['kind'] ) {
				$kind[ $c['id'] ] = $c['kind'];
				if ( $c['stock'] && $c['price'] > 0 ) {
					$price[] = $c['price'];
				}
			}
		}
		$in   = implode( ',', array_map( 'intval', array_keys( $kind ) ) );
		$from = gmdate( 'Y-m-d', time() - 180 * DAY_IN_SECONDS );
		// phpcs:disable WordPress.DB
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT l.order_id AS o, l.product_id AS p, TO_DAYS(l.date_created) AS d
			FROM {$wpdb->prefix}wc_order_product_lookup l
			JOIN {$wpdb->prefix}wc_order_stats s ON s.order_id = l.order_id AND s.parent_id = 0 AND s.status IN ('wc-completed','wc-processing')
			LEFT JOIN {$wpdb->prefix}woocommerce_order_itemmeta m ON m.order_item_id = l.order_item_id AND m.meta_key IN ('_fika_taste','Mystery taste')
			WHERE l.product_id IN ($in) AND l.product_qty > 0 AND l.date_created >= %s AND m.meta_id IS NULL", $from ) );
		$avg = 0;
		foreach ( array( 30, 90 ) as $days ) { // a quiet month: look back further
			$a = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) AS n, AVG(net_total) AS v FROM {$wpdb->prefix}wc_order_stats
				WHERE parent_id = 0 AND net_total > 0 AND status IN ('wc-completed','wc-processing') AND date_created >= %s", gmdate( 'Y-m-d', time() - $days * DAY_IN_SECONDS ) ) );
			if ( $a && $a->n ) {
				$avg = (float) $a->v;
			}
			if ( $a && $a->n >= 30 ) {
				break;
			}
		}
		// phpcs:enable
		$bags = array();
		$day  = array();
		$sold = array();
		foreach ( (array) $rows as $x ) {
			$bags[ $x->o ][ (int) $x->p ] = 1;
			$day[ $x->o ]                 = (int) $x->d;
			$sold[ (int) $x->p ][ (int) $x->d ] = ( $sold[ (int) $x->p ][ (int) $x->d ] ?? 0 ) + 1;
		}
		// on sale that day: at least two bags had it within eight days of it
		$open = array();
		foreach ( $sold as $p => $by ) {
			$near = array();
			foreach ( $by as $d => $n ) {
				for ( $i = -8; $i <= 8; $i++ ) {
					$near[ $d + $i ] = ( $near[ $d + $i ] ?? 0 ) + $n;
				}
			}
			$open[ $p ] = array_filter( $near, function ( $n ) { return $n >= 2; } );
		}
		$with = array(); // [ candy ][ all | sweet | sour ] = bags with it, bags while it was on sale
		foreach ( $bags as $o => $has ) {
			$kinds = array_unique( array_intersect_key( $kind, $has ) );
			$types = 1 === count( $kinds ) ? array( 'all', reset( $kinds ) ) : array( 'all', 'both' );
			foreach ( $kind as $p => $k ) {
				if ( isset( $open[ $p ][ $day[ $o ] ] ) ) {
					foreach ( $types as $t ) {
						$with[ $p ][ $t ][0] = ( $with[ $p ][ $t ][0] ?? 0 ) + ( isset( $has[ $p ] ) ? 1 : 0 );
						$with[ $p ][ $t ][1] = ( $with[ $p ][ $t ][1] ?? 0 ) + 1;
					}
				}
			}
		}
		$odds = array();
		foreach ( $kind as $p => $k ) {
			$all = ( ( $with[ $p ]['all'][0] ?? 0 ) + 2 ) / ( ( $with[ $p ]['all'][1] ?? 0 ) + 8 );
			foreach ( array( 'both', 'sweet', 'sour' ) as $t ) {
				$q            = ( ( $with[ $p ][ $t ][0] ?? 0 ) + 15 * $all ) / ( ( $with[ $p ][ $t ][1] ?? 0 ) + 15 );
				$odds[ $p ][] = (int) round( 100 * log( $q / ( 1 - $q ) ) );
			}
		}
		$each  = $price ? array_sum( $price ) / count( $price ) / 100 : 2.8;
		$start = $avg ? (int) ceil( $avg * 1.05 / $each - 0.001 ) : 10;
		$out   = array( 'v' => FIKA_QUIZ_VERSION, 'start' => max( 5, min( 20, $start ) ), 'odds' => $odds, 'bags' => count( $bags ), 'average' => round( $avg, 2 ) );
		set_transient( 'fika_quiz_learn', $out, DAY_IN_SECONDS );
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
			$out['likes'] = array_slice( array_values( array_intersect( array( %FLAVOURS% ), $in['likes'] ) ), 0, 3 );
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
				$candies = fika_quiz_candies();
				$learnt  = fika_quiz_learn( $candies );
				foreach ( $candies as &$c ) {
					$c['odds'] = $learnt['odds'][ $c['id'] ] ?? null;
				}
				unset( $c );
				return array(
					'candies' => $candies,
					'start'   => $learnt['start'],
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
				if ( $req->get_param( 'learnt' ) ) { // ?learnt=1: what the shop's orders say
					$out['learnt'] = fika_quiz_learn( fika_quiz_candies() );
				}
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
			<p>"Help me choose": the taste quiz behind the button at the bottom left of the shop.</p>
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
			'pics'    => content_url( 'uploads/%UPLOADS%/fika-quiz-' ),
			'own'     => home_url( '/mix-your-own/' ),
			'account' => home_url( '/my-account/' ),
		);
		?>
<button type="button" id="fkqz-b" aria-haspopup="dialog"><img src="data:image/webp;base64,%ICON%" width="36" height="36" alt=""><span>Help me choose</span></button>
<style id="fkqz-css">
%BUTTON_CSS%
<?php if ( '' !== $k ) : // both previews open: the Christmas preview's note makes room for the button and the quiz ?>
@media (max-width:700px){#xmPvNote{bottom:80px!important}}
html.fkqz-on #xmPvNote{display:none}
<?php endif; ?>
</style>
<script id="fkqz-js">
(function () {
	var D = <?php echo wp_json_encode( $d, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
%BUTTON_JS%
})();
</script>
		<?php
	}, 30 );

	function fika_quiz_js() {
		return <<<'FIKA_QUIZ_JS'
%APP_JS%
FIKA_QUIZ_JS;
	}
}
