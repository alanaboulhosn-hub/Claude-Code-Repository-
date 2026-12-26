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
	define( 'FIKA_QUIZ_VERSION', '564ab0fd11' );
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
			'pics'    => content_url( 'uploads/2026/12/fika-quiz-' ),
			'own'     => home_url( '/mix-your-own/' ),
			'account' => home_url( '/my-account/' ),
		);
		?>
<button type="button" id="fkqz-b" aria-haspopup="dialog"><img src="data:image/webp;base64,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" width="36" height="36" alt=""><span>Help me choose</span></button>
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
.tags{display:flex;flex-wrap:wrap;gap:8px}
.tick{width:24px;height:24px;border:2px solid #98a9c6;border-radius:5px;flex:none;display:inline-grid;place-items:center;color:#fff0;background:#fff}
.tick .ic{width:16px;height:16px}
[aria-pressed=true]>.tick{border-color:var(--blue);background:var(--blue);color:#fff}
.tray{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));width:100%;border:5px solid var(--wood);background:var(--wood);box-shadow:0 1px 0 #cfc6bd,0 2px 3px #6a4a3a33,0 18px 34px -14px #6a4a3a66;border-radius:3px}
.c1{grid-template-columns:minmax(0,1fr)}.c2{grid-template-columns:repeat(2,minmax(0,1fr))}.c4{grid-template-columns:repeat(4,minmax(0,1fr))}
.bin{position:relative;display:block;min-width:0;background:#fbf9f7}
.cell{display:block;width:100%;aspect-ratio:1;object-fit:cover;transition:opacity .22s}
.tag{position:absolute;left:50%;bottom:3.5%;transform:translateX(-50%);width:max-content;max-width:92%;padding:5px 9px 2px;background:#fff;color:var(--ink);font:400 1.18rem/1.02 var(--label);letter-spacing:.02em;text-align:center;border-radius:2px;box-shadow:0 1px 0 #d9d2cb,0 2px 5px #3b241a59}
.tag small{display:block;font:500 .82rem/1.2 Outfit,Arial,sans-serif;letter-spacing:0;padding:1px 0 3px;color:var(--soft)}
button.bin{z-index:0}
button.bin[aria-pressed=true]:after{content:"";position:absolute;inset:0;border:4px solid var(--blue);border-radius:3px;pointer-events:none}
[aria-pressed=true]>.tag{background:var(--blue);color:#fff}
[aria-pressed=true]>.tag small{color:#dce8fb}
[aria-pressed=true]>.tag:before{content:"";display:inline-block;width:.72em;height:.62em;margin-right:.32em;background:currentColor;clip-path:polygon(0 54%,14% 38%,37% 62%,85% 4%,100% 18%,38% 96%)}
.row{grid-column:1/-1;display:grid;grid-template-columns:repeat(3,minmax(0,1fr))}
.row .tag{left:2.2%;transform:none;text-align:left;font-size:1.5rem;padding:7px 13px 3px;bottom:7%}
.row .tag small{font-size:.95rem}
.c4 .row{grid-template-columns:repeat(4,minmax(0,1fr))}
.c4 .row .tag{font-size:1.36rem;padding:6px 11px 2px}.c4 .row .tag small{font-size:.88rem}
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
.mix .tag{font-family:Outfit,Arial,sans-serif;font-weight:600;letter-spacing:0}
.mix .tag{font-size:1rem;padding:4px 9px}.mix .tag small{padding:1px 0 0}
.mix .under{position:absolute;inset:0}
.mix .cell:not(.under){position:relative}
.mix .out .cell:not(.under){opacity:0}
.mix .tag:empty,.mix .out .tag{display:none}
.mix .tag{bottom:6%}
.amount{display:grid;grid-template-columns:1fr auto;align-items:center;gap:2px 12px;margin-bottom:12px}
.amount label{font-weight:600;font-size:1.06rem}
.kg{display:inline-flex;align-items:center;gap:6px;height:44px;padding:0 12px 0 4px;border:2px solid #98a9c6;border-radius:8px;background:#fff;font-weight:600;color:var(--ink)}
.kg:focus-within{border-color:var(--blue);outline:3px solid #bf205b;outline-offset:2px}
.kg input{width:56px;height:100%;border:0;background:none;text-align:right;font:600 1.25rem/1 Outfit,Arial,sans-serif;color:var(--blue);outline:0;padding:0;user-select:text;-webkit-user-select:text}
.slide{position:relative;grid-column:1/-1;height:44px}
.slide input{-webkit-appearance:none;appearance:none;display:block;width:100%;height:44px;margin:0;background:none;touch-action:pan-y;cursor:var(--curp,pointer);--fill:calc(16px + (100% - 32px)*var(--at))}
.slide input::-webkit-slider-runnable-track{height:10px;border-radius:5px;background:linear-gradient(90deg,#f4a3c1,var(--blue)) 0/var(--fill) 100% no-repeat #f6dbe6}
.slide input::-moz-range-track{height:10px;border-radius:5px;background:linear-gradient(90deg,#f4a3c1,var(--blue)) 0/var(--fill) 100% no-repeat #f6dbe6}
.slide input::-webkit-slider-thumb{-webkit-appearance:none;width:32px;height:32px;margin-top:-11px;border-radius:50%;background:#fff;border:3px solid var(--blue);box-shadow:0 2px 7px rgba(0,58,138,.35)}
.slide input::-moz-range-thumb{box-sizing:border-box;width:32px;height:32px;border-radius:50%;background:#fff;border:3px solid var(--blue);box-shadow:0 2px 7px rgba(0,58,138,.35)}
.slide input:focus-visible{outline-offset:-4px;border-radius:10px}
.slide i{position:absolute;left:calc(16px + (100% - 32px)*var(--at));top:34px;width:2px;height:8px;margin-left:-1px;background:#98a9c6;pointer-events:none}
.ends{position:relative;grid-column:1/-1;display:flex;justify-content:space-between;color:var(--soft);font-size:.9rem;line-height:1.2}
.ours{position:absolute;left:calc(16px + (100% - 32px)*var(--at));transform:translateX(-50%);white-space:nowrap}
.note{grid-column:1/-1;color:var(--ink);font-size:.98rem;line-height:1.35;margin-top:8px;min-height:1.35em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.head{display:flex;justify-content:space-between;align-items:baseline;gap:16px;margin:26px 0 8px}
.more .head h2{margin:0}.head span{color:var(--soft);font-size:.98rem}
.receipt{border-bottom:1px solid var(--line)}
.mixrow{display:grid;grid-template-columns:minmax(0,1fr) auto 48px;gap:4px 14px;align-items:baseline;padding:12px 0;border-top:1px solid var(--line)}
.mixrow b{font-weight:600}
.mixrow div>span{display:block;color:var(--soft);font-size:.96rem;line-height:1.4;margin-top:2px}
.why{font-style:normal;font-weight:500;color:var(--blue)}
.mixrow .g{font-weight:500;color:var(--ink)}
.swap{justify-self:end}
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
.fav[aria-pressed=false] .cell{opacity:.13}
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
.stage .tray{margin-inline:-8px;width:calc(100% + 16px)}
}
@container quiz (max-width:379px){.tag{font-size:1.06rem}.fav .tag{font-size:.94rem}.row .tag{font-size:1.35rem}.rate{grid-template-columns:84px minmax(0,1fr);gap:12px}.seg button{font-size:1.04rem}.scale button{font-size:.86rem}}
@container quiz (max-width:560px){.c3>.bin:not(.row,.fav)>.tag{font-size:1.1rem;padding:5px 7px 2px;letter-spacing:.01em}}
@container quiz (min-width:900px){
.counter{background:linear-gradient(90deg,#fff 43%,var(--pink) 43%)}
.page{grid-template:"top stage" auto "ask stage" auto "more stage" auto "go stage" 1fr/43fr 57fr;padding:0;min-height:100cqh}
.top{grid-area:top;padding-top:34px}.ask{grid-area:ask;padding:12px 0 0}.more{grid-area:more}.go{grid-area:go;position:static;margin:28px 0 0;padding-block:0 44px;border:0;background:none}
.top,.ask,.more,.go{padding-left:var(--side);padding-right:clamp(28px,4cqw,56px)}
.stage{grid-area:stage;align-self:start;position:sticky;top:0;padding:64px var(--side) 40px clamp(28px,4cqw,56px)}
h1{font-size:clamp(2.7rem,4.7cqw,3.5rem)}
.intro{font-size:1.15rem}
.stage .tray{max-width:min(100%,calc(100cqh - 120px));min-width:min(100%,480px)}
.done .page{grid-template:"top stage" auto "ask stage" auto "more stage" 1fr/43fr 57fr}
.done .more{padding-bottom:40px}
.done .stage{padding-top:52px;padding-bottom:0}
.done .stage .tray{max-width:min(100%,calc((100cqh - 338px)*4/3));min-width:0;margin:auto}
.done .go{grid-area:stage;align-self:end;position:sticky;bottom:0;margin:0;padding:0 var(--side) 24px clamp(28px,4cqw,56px)}
.fill{background:#fff;border-radius:14px;padding:12px 22px 20px;box-shadow:0 14px 30px -16px #6a4a3a59;max-width:560px;margin:auto}
.rating{background:#fff;padding:12px 26px;box-shadow:0 14px 30px -16px #6a4a3a59;border-radius:3px}
.rate{grid-template-columns:112px minmax(0,1fr);gap:20px}
.seg{max-width:380px}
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
// What each candy tastes of: our tasting notes. Names, prices, labels and stock come from the shop itself.
const flavors={Berries:[106,99,111,104,122,93,108,107,125,121],Peach:[109],Apple:[101],Melon:[117,113],Cherry:[116],Lemon:[118,122],'Mixed fruit':[103,102,112,118,119,115,100,92],Rhubarb:[105],Cola:[124,90],Pear:[123],Pineapple:[114],'Banana toffee':[110],Liquorice:[107],Bubblegum:[120]};
const labels=id=>Object.keys(flavors).filter(f=>flavors[f].includes(id));
// THE QUESTIONS for new customers, after sweet or sour. Every candy has one texture; its flavour can be in two groups when
// its name says so (Lemon Raspberry). An answer is only offered while a candy for it is on the shelf.
const textures={
 soft:{name:'Soft',tell:'Light and pillowy',is:[109,122,103,117,91,108,110,119,120,121,123,124]},
 chewy:{name:'Chewy',tell:'Something to bite into',is:[106,118,102,112,100,107]},
 sugar:{name:'Sugar-coated',tell:'A sparkly crunch first',is:[116,99,113,101,93,90,92,114,115,125]},
 filled:{name:'Filled',tell:'A soft centre inside',is:[104,111,105]}
};
// a group without a name of its own is called after its first two flavours on the shelf: Peach & apple
const groups={
 berry:{name:'Berries',has:{strawberry:[99,111,104],cherry:[116],raspberry:[122,93,107,125],'forest berries':[106,108,121]}},
 orchard:{tell:'Ripe and mellow',has:{peach:[109],apple:[101],rhubarb:[105],pear:[123]}},
 fresh:{tell:'Fresh and zesty',has:{melon:[113,117],lemon:[118,122],pineapple:[114]}},
 tutti:{name:'Tutti frutti',tell:'A little of every fruit',has:{'mixed fruit':[103,112,102,118,117,119,115,100,92],cola:[124,90],bubblegum:[120],'banana toffee':[110]}}
};
const upper=t=>t.charAt(0).toUpperCase()+t.slice(1);
// the answers to a question, from the candies they can have: {key,name,tell,ids}
function answers(q,ids){
 if(q==='texture')return Object.entries(textures).map(([key,t])=>({key,name:t.name,tell:t.tell,ids:t.is.filter(i=>ids.includes(i))})).filter(t=>t.ids.length);
 return Object.entries(groups).map(([key,g])=>{
  const here=Object.entries(g.has).map(([f,l])=>[f,l.filter(i=>ids.includes(i))]).filter(([,l])=>l.length),words=here.map(([f])=>f),rest=g.name?words:words.slice(2);
  // one candy of each flavour first, so the tray shows them all
  const mixed=[0,1,2,3].flatMap(n=>here.map(([,l])=>l[n])).filter((i,n,all)=>i&&all.indexOf(i)===n);
  return {key,name:g.name||upper(words.slice(0,2).join(' & ')),tell:rest.length>(g.name?1:0)?(g.name?upper(rest.slice(0,3).join(', ')):'And '+rest.join(', ')):g.tell,ids:mixed};
 }).filter(g=>g.ids.length);
}
const suits=(q,key,id)=>q==='texture'?!!textures[key]?.is.includes(id):Object.values(groups[key]?.has||{}).some(l=>l.includes(id));
// catalog: the candies as the shop has them right now (GET /wp-json/fika/v1/quiz/data), passed in when the quiz opens
const onShelf=p=>p.stock;
const product = id => catalog.find(p=>p.id===id);
const money = cents => '$'+(cents/100).toFixed(2);
const wt = n => n>=10?n/10+' kg':n*100+' g';
const ready = p=>p.kind==='ready-mix';
const price = list=>money(list.reduce((v,i)=>v+product(i).price,0));
const count = (list,id)=>list.filter(x=>x===id).length;
const diets={'gelatin-free':'Gelatin-free','gluten-free':'Gluten-free',vegan:'Vegan'};
const note={109:'Sugary peach slices',99:'Sugar-coated strawberry',106:'Chewy forest berries',103:'Fruity sugar rings',102:'Tropical gummies',101:'Sugared apple',104:'Chewy strawberry',105:'Chewy rhubarb',91:'Soft and sweet',93:'Sugared raspberry',117:'Tangy melon slices',116:'Tart cherry gummies',113:'Sour watermelon',111:'Tangy strawberry',112:'Mixed fruit with a kick',118:'Zesty lemon and fruit',122:'Lemon and raspberry',124:'Sour cola foam',108:'Soft berry foam',123:'Soft pear foam',119:'Sour mixed fruit',125:'Sour blue raspberry',115:'Swedish fish with a kick',110:'Banana and toffee foam',107:'Raspberry and salty liquorice',114:'Sour pineapple',100:'Classic fruity fish',90:'Fizzy cola',92:'Fizzy fruit',120:'Sour bubblegum',121:'Mini berry ovals'};
const sweets=[109,122,106,113,103,116,99,117,101,118,102,111,105,112,104,93,91,124,108,123,119,125,115,110,107,114,100,90,92,120,121].map(product);
const valid=(bag,items)=>items.every(id=>product(id)&&onShelf(product(id))&&count(bag,id)+count(items,id)<=product(id).max);
// A new customer's answers. skip: candies they swapped away. chosen: candies they swapped in themselves.
// texture and flavor: a key from palate.js, or 'any'.
const blank=()=>({taste:'',texture:'',flavor:'',rules:['gelatin-free'],skip:[],chosen:[]});
const free=(bag,id)=>product(id).max-count(bag,id);
const may=(p,rules,skip,bag)=>onShelf(p)&&free(bag,p.id)>0&&!skip.includes(p.id)&&rules.every(r=>p.tags.includes(r));

// HOW SURE WE ARE that someone will like a candy. The shop works it out from its own orders (fika_quiz_learn in the
// PHP): how often a candy is in a bag when it is on sale, for bags of everything, only sweet and only sour. Replaying
// real orders, this predicts a bag far better than asking for flavours does. As log odds; higher is surer.
const odds=(id,taste='both')=>(product(id).odds?.[{both:0,sweet:1,sour:2}[taste]]??-200-10*sweets.findIndex(p=>p.id===id))/100;
// what of their answers a candy has: 3 = their flavour, 2 = their texture, 5 = both
const fits=(a,id)=>(suits('flavor',a.flavor,id)?3:0)+(suits('texture',a.texture,id)?2:0);
const offer=(a,bag=[],skip=[])=>sweets.filter(p=>(a.taste==='both'||p.kind===a.taste)&&may(p,a.rules,skip,bag)).map(p=>p.id);
// Surest first: what they told us leads, and between two that fit equally well, what the shop's customers pick most. What
// they swapped in themselves is surest of all.
function ranked(a,bag=[]){
 const sure=id=>10*fits(a,id)+odds(id,a.taste),ids=offer(a,bag,a.skip).sort((x,y)=>sure(y)-sure(x));
 // they asked for both, so the last two to go are one sweet and one sour
 if(a.taste==='both'&&ids.length>1){
  const other=ids.findIndex(id=>product(id).kind!==product(ids[0]).kind);
  if(other>1)ids.splice(1,0,...ids.splice(other,1));
 }
 return lead(ids,a.chosen);
}
// the candies that fit every answer, or the nearest to it: they get a double scoop
function closest(a,ids){
 const best=Math.max(0,...ids.map(id=>fits(a,id)));
 return best?ids.filter(id=>fits(a,id)===best):[];
}
const lead=(ids,chosen)=>[...chosen.filter(id=>ids.includes(id)),...ids.filter(id=>!chosen.includes(id))];

// THE MIX AS A LADDER: one step for every 100 g, and a mix of n steps is always the first n. So a smaller mix is the same
// mix without the candies we are least sure of, and going back up brings back the same ones.
// ids: surest first. start: the steps we suggest. Up to there it holds 100 g of each candy, the way people fill a bag, and
// 200 g of up to two of top (closest); with fewer candies than steps more of the surest get 200 g. Above it: the next
// surest candies, then another 100 g of each.
const most=30;
function ladder(ids,start,bag=[],chosen=[],top=[]){
 const got=new Map(),give=id=>got.set(id,(got.get(id)||0)+1),more=id=>(got.get(id)||0)<free(bag,id);
 const twice=top.filter(id=>free(bag,id)>1).slice(0,2),first=ids.slice(0,start-twice.length),own=id=>chosen.includes(id);
 first.forEach(give);
 let left=start-first.length;
 for(const id of [...twice,...first.filter(i=>!own(i)),...first.filter(own)])if(left&&got.get(id)===1&&more(id)){give(id);left--;}
 const steps=first.flatMap(id=>Array(got.get(id)).fill(id)),size=steps.length;
 for(let n=1;steps.length<most&&ids.some(more);n++)for(const id of ids)if((got.get(id)||0)<n&&more(id)){give(id);steps.push(id);}
 return {ids,steps:steps.slice(0,most),size};
}
// Returning customers: what their past mixes say about their taste, and their next mix.
// A customer is {orders:[{day,items}]}, oldest order first. items: [candy, scoops of 100 g], or one Ready Mix bag.
// Only for the owner's private preview, so the version for returning customers can be seen without an account:
const madeUp={orders:[
  {day:'24 September',items:[[124,2],[122,1],[116,1],[113,1]]},
  {day:'2 November',items:[[124,1],[122,1],[116,1],[111,1],[103,1]]},
  {day:'29 November',items:[[122,1],[116,1],[117,1],[118,1],[109,1]]}]};
const leanings={sweet:'Sweet only',msweet:'Mostly sweet',even:'Half & half',msour:'Mostly sour',sour:'Sour only'};
// how much of the mix is sweet
const shareOf={msweet:[.6,.85],even:[.4,.6],msour:[.15,.4]};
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
// The amount to suggest: the shop's (just over the average order), or just over their own average if they order more.
const scoops=o=>o.items.reduce((v,[id,n])=>v+n*(ready(product(id))?5:1),0);
const usual=(c,start)=>Math.min(30,Math.max(start,Math.ceil(c.orders.reduce((v,o)=>v+scoops(o),0)/c.orders.length*1.05)));
// Every candy they could get, surest first. own: {skip,chosen}, what they swapped in this mix.
// What everyone buys most, moved up by what they told us (loved it) and by what they buy again and again. Having had a
// candy once says little; having it in most of their bags says a lot (checked against the shop's repeat orders).
function nextRank(t,s,c,start,own,bag=[]){
 const only=t.lean==='sweet'||t.lean==='sour'?t.lean:'';
 const pool=sweets.filter(p=>may(p,t.rules,own.skip,bag)&&s.rated[p.id]!=='no'&&s.keep[p.id]!==false&&(!only||p.kind===only));
 const known=id=>t.known.includes(id),orders=c.orders.length;
 const score=new Map(pool.map(({id})=>{
  const n=timesHad(c,id);
  return [id,odds(id,only||'both')+(n?.8:0)+(n>1?.8*n/orders:0)+({love:3,fine:-1.2}[s.rated[id]]||0)+(s.keep[id]?2:0)+(labels(id).some(f=>t.likes.includes(f))?(s.likes?1:.3):0)];
 }));
 let tilt=0,ids;
 const sweet=id=>product(id).kind==='sweet',sworn=id=>s.rated[id]==='love'||s.keep[id];
 for(let i=0;i<40;i++){
  const at=id=>score.get(id)+(sworn(id)?50:sweet(id)?tilt:0); // what they said they love comes first
  ids=[...score.keys()].sort((x,y)=>at(y)-at(x));
  const want=shareOf[t.lean],top=ids.slice(0,start),share=top.filter(sweet).length/top.length;
  if(!want||!top.length||share>=want[0]&&share<=want[1])break;
  tilt+=share<want[0]?.25:-.25;
 }
 // always something to discover: at least three candies they have not had, the first to go
 if(t.picks.length){
  const top=ids.slice(0,start),rest=ids.slice(start),out=[];
  const fresh=rest.filter(id=>!known(id)).slice(0,Math.max(0,3-top.filter(id=>!known(id)).length));
  for(const f of fresh){ // each takes the place of the least sure one they had, a sweet for a sweet if possible
   const spare=id=>known(id)&&!sworn(id),like=top.findLastIndex(id=>spare(id)&&sweet(id)===sweet(f)),i=like<0?top.findLastIndex(spare):like;
   if(i>=0)out.unshift(...top.splice(i,1));
  }
  const come=top.length<start?fresh.slice(0,start-top.length):[];
  ids=[...top,...come,...out,...rest.filter(id=>!come.includes(id))];
 }
 return lead(ids,own.chosen);
}
const soldOut=t=>t.favourites.filter(f=>!onShelf(product(f.id))).map(f=>f.id);
// The taste quiz on the shop: opens in a panel over the page, from the button at the bottom left.
// boot(data) runs once, on the first click. Everything lives in a shadow root, so the page's styles and the quiz's
// never touch. data: {css,pics,candies,me,saved,preview,in,account,own,api,nonce} (see fika-quiz.php).
const PICS=SITE.pics;
const host=document.createElement('div');host.id='fkqz';
const root=host.attachShadow({mode:'open'});
root.innerHTML=`<style>${SITE.css}</style><div class="veil" data-do="shut"></div>
<section class="quiz" role="dialog" aria-modal="true" aria-label="Help me choose">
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
const tag=(t,sub='')=>`<b class="tag">${t}${sub?'<small>'+sub+'</small>':''}</b>`;
const tray=(bins,cols,label,cl='')=>`<div class="tray c${cols} ${cl}" role="group" aria-label="${label}">${bins.join('')}</div>`;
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
let step=1,a=blank(),bag=[],added=false,timer;
let part=1,mine=startTaste(),own={skip:[],chosen:[]},allRows=false;
// plan: the ladder of candies, surest first (mix.js). size: how many 100 g of it they want.
let plan=null,size=0,moved=false;
const mix=()=>plan.steps.slice(0,size);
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
 if(!SITE.preview)try{window.fikaTrack?.('AddToCart',{value:ids.reduce((v,id)=>v+product(id).price,0)/100,currency:'USD',content_name:'Help me choose',content_ids:unique(ids).map(String)})}catch{}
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
// ---- three questions, one tap each ----
const tell={sweet:'Soft, fruity and mellow',sour:'Give me that zing',both:'Sweet with a sour kick'};
const options=q=>q==='taste'?['sweet','both','sour'].map(key=>({key,name:tastes[key],tell:tell[key],ids:mixCells[key]})):answers(q,offer(a,bag));
const asked={taste:['Sweet or sour?','Three quick taps and we’ll fill your bag.'],texture:['Which texture?','What do you like to bite into?'],flavor:['Which flavour?','Last one, then your mix is ready.']};
// a question with one answer left on the shelf is not worth asking
const DONE=9;
const asks=()=>['taste','texture','flavor'].filter(q=>q==='taste'||!a.taste||options(q).length>1);
function question(){
 const q=asks()[step-1],all=options(q),n=Math.max(3,all.length);
 return sheet({cl:'q',back:step>1?backLink('back'):'',count:'Question '+step+' of '+asks().length,ask:title(...asked[q]),
 stage:tray(all.map(o=>bin(q,o.key,a[q]===o.key,o.name,Array.from({length:n},(_,i)=>cell(o.ids[i%o.ids.length])).join(''),o.tell,'row')),n,asked[q][0]),
 more:step>1||SITE.in?'':`<p class="info">Ordered before? <a href="${SITE.account}">Log in</a> and we’ll start from your last bag.</p>`,
 go:'<div class="small">'+(step>1?btn(q,'I like them all','link','any'):(me?btn('person','Start from my last bag','link','returning'):'')+btn('own','I’ll pick my own','link'))+'</div>'});
}
// one tap: the next question, or the mix
function choose(q,v){
 if(a[q]!==v){a={...a,[q]:v,skip:[],chosen:[]};moved=false;}
 if(!offer(a,bag).length)return problem('There’s nothing on the shelf for that right now. Try another one.');
 const list=asks();
 for(const k of ['texture','flavor'])if(!list.includes(k)||a[k]!=='any'&&!options(k).some(o=>o.key===a[k]))a[k]=''; // sold out for this taste: ask again
 const next=list[list.indexOf(q)+1];
 if(!next&&!fill())return problem('There’s nothing on the shelf for that right now. Try another one.');
 step=next?list.indexOf(next)+1:DONE;render();
}
const listWords=items=>new Intl.ListFormat('en').format(items);
const backLink=(k,v)=>`<button class="backlink" ${action(k,v)}><svg viewBox="0 0 8 12" aria-hidden="true"><path d="M6.500 1.500 2 6l4.500 4.500" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>Back</button>`;
const pork=p=>p.tags.includes('pork-gelatin')?'<span class="pork">Pork gelatin</span>':'';
const line=(p,sub)=>`${photo(p.id)}<span class="desc"><b>${p.name}</b><span>${sub}</span>${pork(p)}</span>`;
const unique=ids=>Array.from(new Set(ids));

// ---- the mix, and how much of it ----
// the candies on show: the ones we suggest, and more of them once they ask for more
const onShow=()=>unique(plan.steps.slice(0,Math.max(size,plan.size)));
function mixTray(isNew){
 const list=onShow(),rest=(4-list.length%4)%4;
 const bins=list.map(id=>`<span class="bin ${isNew(id)?'isnew':''}" data-id="${id}">${cell('empty','under')}${cell(id)}<b class="tag"></b></span>`);
 for(let i=0;i<rest;i++)bins.push(`<span class="bin">${cell('empty')}${i===rest-1?'<span class="card"><i>Fika</i><span></span></span>':''}</span>`);
 return tray(bins,4,'Your mix','mix');
}
const receipt=sub=>`<div class="receipt">${onShow().map(id=>{const p=product(id);
 return `<div class="mixrow" data-id="${id}"><div><b>${p.name}</b><span>${sub(id)}</span>${pork(p)}</div><b class="g"></b><button class="link swap" ${action('swap',id)} aria-label="Swap ${p.name}">Swap</button></div>`}).join('')}</div>`;
// the slider and the box to type in
const at=n=>plan.steps.length>1?(n-1)/(plan.steps.length-1):0;
const amount=()=>{
 const max=plan.steps.length,pick=at(plan.size);
 return `<div class="amount"><label for="kg">How much candy?</label><span class="kg"><input id="kg" type="text" inputmode="decimal" autocomplete="off" enterkeyhint="done" aria-describedby="kgs"><span id="kgs">kg</span></span>
 <div class="slide"><input type="range" min="1" max="${max}" step="1" aria-label="How much candy?" ${max>1?'':'disabled'}><i style="--at:${pick}"></i></div>
 <div class="ends" aria-hidden="true"><span>100 g</span>${pick>.17&&pick<.8?`<span class="ours" style="--at:${pick}">Our pick</span>`:''}<span>${wt(max)}</span></div>
 <p class="note" role="status"></p></div>`;
};
const short=id=>product(id).name.replace('BUBS ','').replace(' (Mini)','');
const names=ids=>short(ids[0])+(ids.length>1?' and '+(ids.length-1)+' more':'');
let subOf=()=>'',newTo=()=>false,shown=0;
// put the amount on the page: which candies are in, their weights, the price. Runs on every move of the slider.
function paint(typing=false){
 if(!plan||!main.querySelector('.amount'))return;
 const ids=mix(),show=onShow();
 if(show.length!==shown){shown=show.length;main.querySelector('.stage').innerHTML=mixTray(newTo);main.querySelector('.receipt').outerHTML=receipt(subOf);}
 for(const id of show){
  const n=count(ids,id),b=main.querySelector(`.bin[data-id="${id}"]`),row=main.querySelector(`.mixrow[data-id="${id}"]`);
  b.classList.toggle('out',!n);
  const t=n?[n>1?wt(n):'',newTo(id)?'<small>New</small>':''].join(''):'';
  if(b.lastChild.innerHTML!==t)b.lastChild.innerHTML=t;
  row.hidden=!n;row.querySelector('.g').textContent=wt(n);
  row.querySelector('.swap').hidden=!swaps(id).length;
 }
 const card=main.querySelector('.card span');if(card)card.textContent=wt(size);
 const range=main.querySelector('[type=range]'),box=main.querySelector('#kg');
 range.value=size;range.style.setProperty('--at',at(size));range.setAttribute('aria-valuetext',wt(size)+', '+price(ids));
 if(!typing)box.value=size/10;
 main.querySelector('.go .primary').textContent='Add '+wt(size)+' to bag · '+price(ids);
 const now=unique(ids),was=unique(plan.steps.slice(0,plan.size)),out=was.filter(id=>!now.includes(id)),more=now.filter(id=>!was.includes(id));
 main.querySelector('.note').textContent=out.length?'Taken out: '+names(out.reverse())+'.':more.length?'Added: '+names(more)+'.':size<plan.size?'Less '+short(ids.at(-1))+'.':size>plan.size?'More of your surest picks.':'Want less? Our least sure picks go first.';
}
function resize(n,typing){
 n=Math.max(1,Math.min(plan.steps.length,n));
 if(n!==size){size=n;moved=true;}
 paint(typing);
}
// "1.2", "1,2 kg", "800 g" and "800" all work; to the nearest 100 g
function typed(text){
 const m=/^\s*(\d*[.,]?\d+|\d+[.,]?)\s*(kg|kilo\w*|g|gr|gram\w*)?\s*$/i.exec(text);
 if(!m)return 0;
 const v=parseFloat(m[1].replace(',','.')),grams=m[2]?/^g/i.test(m[2]):v>=50;
 return Math.round(grams?v/100:v*10);
}
// candies that could take another one's place: the surest that are not in the mix
const swaps=id=>{const ids=mix();return plan.ids.filter(i=>i!==id&&!ids.includes(i));};
function swap(id){
 panel('Swap '+product(id).name,`<p class="hint">Pick what you’d like instead. It’ll be the last to go if you make your mix smaller.</p>
 <div class="scroll">${swaps(id).map(i=>`<button class="line" ${action('replace',id+','+i)}>${line(product(i),(newTo(i)?'<em class="fresh">New to you</em> ':'')+subOf(i))}<span class="link">Choose</span></button>`).join('')}</div>
 ${unique(mix()).length>1?`<div class="dlg-end">${btn('leave','Just take it out','link',id)}</div>`:''}`);
}
// work out the mix again; an amount they chose themselves is kept
function fill(){
 const back=page==='returning',t=back&&learned();
 const start=back?usual(who,SITE.start):SITE.start,ids=back?nextRank(t,mine,who,start,own,bag):ranked(a,bag);
 if(!ids.length)return false;
 plan=ladder(ids,start,bag,(back?own:a).chosen,back?[]:closest(a,ids));
 size=moved?Math.max(1,Math.min(size,plan.steps.length)):plan.size;shown=onShow().length;
 newTo=back?id=>t.picks.length>0&&!t.known.includes(id):()=>false;
 const picked=(back?own:a).chosen;
 const liked=back?[]:[...ids].sort((x,y)=>odds(y,a.taste)-odds(x,a.taste)).slice(0,5);
 const why=id=>({5:'Your flavour and texture',3:'Your flavour',2:'Your texture'})[fits(a,id)]||(liked.includes(id)?'Customer favourite':'');
 subOf=id=>picked.includes(id)?'You swapped this in':back?because(t,id):(why(id)?`<em class="why">${why(id)}</em> · `:'')+note[id];
 return true;
}
const listHead=(extra='')=>`<div class="head"><h2>In your mix</h2>${extra||'<span>Best match first</span>'}</div>`;
const allergy=rules=>`<p class="info">${rules.some(d=>d==='vegan'||d==='gelatin-free')?'':'<b>Some picks may contain pork gelatin.</b> '}We go by Fika’s product labels. For allergies, check with ${ext('https://wa.me/96179411565','Fika')} before ordering.</p>`;
function result(){
 const kind={sweet:'Sweet',sour:'Sour',both:'Sweet and sour'}[a.taste],said=['texture','flavor'].flatMap(q=>options(q).filter(o=>o.key===a[q]).map(o=>o.name.toLowerCase().replace('&','and')));
 return sheet({cl:'done',back:backLink('back'),count:'Picked for you',ask:title('Your Fika mix',said.length?[kind,...said].join(', ')+'. Your best matches come first.':'The '+kind.toLowerCase()+' candies our customers choose most.'),stage:mixTray(newTo),
 more:listHead()+receipt(subOf)+part2('Only sweets labelled',`<div class="tags" role="group" aria-label="Required labels">${Object.entries(diets).map(([k,name])=>tagbtn('diet',k,a.rules.includes(k),name)).join('')}</div>`)+allergy(a.rules),
 go:'<div class="fill">'+amount()+btn('addMix','','primary wide')+'</div>'});
}
const quiz=()=>step===DONE?result():question();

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
 return {count:'Your last bag',ask:title('How was your mix?','Tell us about your '+who.orders.at(-1).day+' bag. Your next mix learns from it.'),
 stage:`<div class="rating">${list.map(rateRow).join('')}${list.length<all.length?`<p class="under">${btn('allrows','Show the other '+(all.length-list.length),'link')}</p>`:''}</div>`,
 go:btn('part',n?'See my next mix':'Skip to my next mix',n?'primary wide':'secondary wide',3)+'<div class="small">'+btn('person','Start from scratch instead','link','quiz')+'</div>'};
}
function tasteStep(){
 const t=learned(),only=t.lean==='sweet'||t.lean==='sour';
 const best=t.picks.slice(0,6);
 const open=Object.keys(flavors).filter(f=>flavors[f].some(i=>onShelf(product(i))&&(!only||product(i).kind===t.lean))||t.likes.includes(f));
 const bags=who.orders.length>1?'your bags tell':'your bag tells';
 return {count:'Your taste',back:backLink('part',3),
 ask:title('Your taste so far',best.length?nthOrder(who.orders.length)+'. This is what '+bags+' us. Change anything that’s off.':'You’ve had our '+product(t.mixes[0]).name+'. Tell us which flavours you like and we’ll pick candy by candy.'),
 stage:best.length?`<p class="count"><b>Your favourites.</b> Tap one to leave it out of your next mix.</p>`+tray(best.map(({id})=>{
  const p=product(id),on=t.favourites.some(f=>f.id===id);
  return bin('keep',id,on,p.name.replace('BUBS ',''),cell(id),onShelf(p)?'':'Sold out now','fav')}),3,'Your favourites'):tray([['mix-sweet'],['mix-both'],['mix-sour']].map(([c])=>'<span class="bin">'+cell(c)+'</span>'),3,'Sweets'),
 more:part2('Sweet or sour?',`<div class="scale" role="group" aria-label="Sweet or sour?">${Object.entries(leanings).map(([k,l])=>`<button ${action('lean',k,t.lean===k)}><i></i><span>${l}</span></button>`).join('')}</div>`)+
 part2('Flavours you like',`<div class="tags" role="group" aria-label="Flavours you like">${open.map(f=>tagbtn('nlike',f,t.likes.includes(f),f)).join('')}</div>`,'Up to three. We use these to find you something new.')+
 part2('Only sweets labelled',`<div class="checks3 flat" role="group" aria-label="Required labels">${Object.entries(diets).map(([k,name])=>checkrow('nrule',k,t.rules.includes(k),name)).join('')}</div>
 ${allergy(t.rules)}`),
 go:btn('part','See my next mix','primary wide',3)};
}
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
 return note[id];
}
function nextStep(){
 const t=learned(),gone=soldOut(t),first=t.mixes[0],again=first&&mine.rated[first]!=='no'&&onShelf(product(first));
 return {cl:'done',count:'Picked for you',back:backLink('part',1),ask:title('Your next mix',t.picks.length?'What you like, and something new to try.':'What our customers choose most. Rate it when it arrives and your next mix gets closer.'),stage:mixTray(newTo),
 more:listHead(btn('part','Change my taste','link',2))+receipt(subOf)+`
 ${gone.length?`<p class="info">${listWords(gone.map(id=>product(id).name))} ${gone.length>1?'are':'is'} sold out right now. We’ve remembered ${gone.length>1?'them':'it'} for a later mix.</p>`:''}
 ${again?`<p class="info">Happy with the same again? ${btn('add','Add '+product(first).name+' · '+money(product(first).price),'link',first)}</p>`:''}`,
 go:'<div class="fill">'+amount()+btn('nadd','','primary wide')+'</div>'};
}
function back(){
 const v=[rateStep,tasteStep,nextStep][part-1]();
 return sheet({...v,cl:'back b'+part+' '+(v.cl||'')});
}
function goPart(n){
 if(n===3&&!fill())return problem('No sweets on the shelf fit these choices. Allow another label, or bring back a favourite.');
 part=n;render();
}
function restart(){part=1;mine=startTaste();own={skip:[],chosen:[]};plan=null;moved=added=allRows=false;}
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
 paint();
 if(move){scroller.scrollTop=0;main.focus({preventScroll:true})}
}
function reset(){a=blank();step=1;plan=null;moved=added=false;}
// swap and leave-out lists, over the quiz
const dlg={box:$('.dlg'),from:null,
 get isOpen(){return !this.box.hidden},
 open(){if(!this.isOpen){this.from=root.activeElement;this.box.hidden=$('.veil2').hidden=false;scroller.inert=true;}this.box.focus({preventScroll:true});},
 close(){
  if(!this.isOpen)return;
  this.box.hidden=$('.veil2').hidden=true;scroller.inert=false;
  if(this.from?.isConnected)this.from.focus({preventScroll:true});
 }};
function toast(t){$('.toast').textContent=t;clearTimeout(timer);timer=setTimeout(()=>$('.toast').textContent='',2500);}
function panel(t,html,cl=''){
 dlg.box.className='dlg '+cl;
 dlg.box.innerHTML=`<div class="dlg-top"><h2 id="dlg-title">${t}</h2><button class="icon" aria-label="Close" data-do="close">${icon('close')}</button></div>`+html;
 dlg.open();
}
function toggle(list,v){if(list.includes(v))list.splice(list.indexOf(v),1);else list.push(v);}
function problem(text){
 $('.error').textContent=text;$('.error').scrollIntoView({block:'nearest'});
}
function diet(k){
 toggle(a.rules,k);
 if(!fill()){toggle(a.rules,k);fill();return toast('No sweets on the shelf fit all of those.');}
 render(false);$(`main [data-do="diet"][data-key="${k}"]`)?.focus({preventScroll:true});
}
function change(old,next){
 const s=page==='quiz'?a:own,n=count(mix(),old);
 s.skip.push(old);s.chosen=s.chosen.filter(i=>i!==old);
 if(next)s.chosen.push(next);else{size=Math.max(1,size-n);moved=true;}
 if(!fill()){s.skip.pop();fill();}
 dlg.close();render(false);toast(next?product(next).name+' is in':product(old).name+' is out');
}

root.addEventListener('click',e=>{
 const b=e.target.closest('[data-do]');
 if(!b)return;
 const k=b.dataset.do,v=b.dataset.key,id=Number(v);
 if(['rate','keep','lean','nlike','nrule'].includes(k)){tweak(k,v);return}
 switch(k){
  case 'shut':shut();break;
  case 'taste':case 'texture':case 'flavor':choose(k,v);break;
  case 'diet':diet(v);break;
  case 'own':if(location.pathname===new URL(SITE.own,location.href).pathname)shut();else visit(SITE.own);break;
  case 'person':page=v;if(v==='quiz')reset();else restart();render();break;
  case 'allrows':allRows=true;render(false);break;
  case 'part':goPart(id);break;
  case 'back':step=step===DONE?asks().length:Math.max(1,step-1);render();break;
  case 'swap':swap(id);break;
  case 'replace':change(...v.split(',').map(Number));break;
  case 'leave':change(id);break;
  case 'addMix':case 'nadd':if(add(mix())){added=true;openBag();}break;
  case 'close':dlg.close();break;
  case 'bag':openBag();break;
  case 'add':if(add([id]))openBag();break;
 }
});

root.addEventListener('input',e=>{
 if(e.target.type==='range')resize(Number(e.target.value));
 else if(e.target.id==='kg'){const n=typed(e.target.value);if(n>0&&n<=plan.steps.length)resize(n,true);}
});
root.addEventListener('change',e=>{
 if(e.target.id!=='kg')return;
 const n=typed(e.target.value),max=plan.steps.length;
 if(n>max)toast(max<30?wt(max)+' is all we have for this mix.':wt(max)+' is the most in one mix.');
 resize(n>0?n:size);
});
root.addEventListener('focusin',e=>{if(e.target.id==='kg')e.target.select()});
root.addEventListener('keydown',e=>{if(e.target.id==='kg'&&e.key==='Enter')e.target.blur()});

// ---- opening and closing ----
let isOpen=false,opener=null,held=[];
function open(from){
 if(isOpen)return;
 isOpen=true;opener=from||null;
 syncBag();
 // pick up where they left off, unless that mix is in the bag already
 if(added)page==='quiz'?reset():restart();
 else if(plan&&(page==='quiz'?step===DONE:part===3)&&!fill()){step=1;part=1;}
 // the shop's fish cursor
 host.style.setProperty('--cur',getComputedStyle(document.body).cursor);
 if(from)host.style.setProperty('--curp',getComputedStyle(from).cursor);
 document.body.append(host);
 held=[...document.body.children].filter(el=>el!==host&&!el.inert&&!/^(SCRIPT|STYLE|LINK)$/.test(el.tagName));
 held.forEach(el=>el.inert=true);
 document.documentElement.classList.add('fkqz-on');
 history.pushState({fikaQuiz:1},''); // the phone's Back button closes the quiz, not the page
 render();
 // the pictures of the next questions and the mix, so they are there when tapped
 for(const id of ['empty',...offer({taste:'both',rules:a.rules})])new Image().src=PICS+id+'.webp';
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
