<?php
/**
 * Fika: live stock feed for the "Fika inventory" page (a claude.ai page with its own small database).
 * - A read-only connector (MCP over HTTP) at /wp-json/fika/v1/stock-feed/<secret key>. The owner adds that link once in
 *   claude.ai (Settings, Connectors, Add custom connector, name "Fika shop"); the page then reads new orders by itself
 *   every minute while it is open. Without the right key the address answers "not found".
 * - One tool, stock_feed: the products (id, name, price, on sale or not) and, for each order since the first day of the
 *   month before, the grams of each candy, the status and when it was packed. No names, phones, emails, addresses or
 *   amounts paid. It can change nothing in the shop.
 * - The same rows as wordpress/tools/inventory/sync.js: 100 g a unit, Ready Mix 500 g a bag, mystery taste 50 g, refunded
 *   units off; orders with "TEST ORDER" in the note are left out.
 * - The link is shown to shop admins under WooCommerce > Stock link, where a new one can be made (the old one stops).
 * - Light on the shop: the answer is kept for 40 seconds, and only orders that changed are read again.
 * Installed with the Code Snippets plugin. Source: wordpress/snippets/fika-stock-feed.php
 */

if ( ! function_exists( 'fika_stock_key' ) ) {
	function fika_stock_key( $new = false ) {
		$k = $new ? '' : (string) get_option( 'fika_stock_key' );
		if ( strlen( $k ) < 40 ) {
			$k = wp_generate_password( 48, false );
			update_option( 'fika_stock_key', $k, false );
		}
		return $k;
	}

	function fika_stock_mix_ids() {
		$ids = array( 94, 95, 96, 1200, 1201 );
		return array_unique( array_merge( $ids, array_map( 'intval', wc_get_products( array( 'limit' => -1, 'return' => 'ids', 'category' => array( 'ready-mix' ), 'status' => array( 'publish', 'private', 'draft' ) ) ) ) ) );
	}

	// one order in grams, or null when it does not touch the shelf
	function fika_stock_row( $o, $mix ) {
		$s = $o->get_status();
		if ( in_array( $s, array( 'checkout-draft', 'auto-draft', 'trash', 'pending' ), true ) || false !== stripos( (string) $o->get_customer_note(), 'TEST ORDER' ) || ! $o->get_date_created() ) {
			return null;
		}
		$l = array();
		$m = array();
		$x = array();
		foreach ( $o->get_items() as $item_id => $item ) {
			$q  = (int) $item->get_quantity() + (int) $o->get_qty_refunded_for_item( $item_id );
			$id = (int) $item->get_product_id();
			if ( $q <= 0 || ! $id ) {
				continue;
			}
			if ( $item->get_meta( '_fika_taste' ) ) {
				$x[ $id ] = ( $x[ $id ] ?? 0 ) + 50;
			} elseif ( in_array( $id, $mix, true ) ) {
				$m[ $id ] = ( $m[ $id ] ?? 0 ) + 500 * $q;
			} else {
				$l[ $id ] = ( $l[ $id ] ?? 0 ) + 100 * $q;
			}
		}
		if ( ! $l && ! $m && ! $x ) {
			return null;
		}
		$t    = $o->get_date_created()->getTimestamp();
		$mark = (string) $o->get_meta( '_fika_packed' );
		$at   = (int) $o->get_meta( '_fika_packed_at' );
		$p    = 'yes' === $mark ? ( $at ? $at : $t + 12 * HOUR_IN_SECONDS ) : 0;
		if ( 'no' === $mark && 'completed' === $s ) {
			$s = 'processing';
		}
		$n = (int) $o->get_order_number();
		$r = array( 'n' => $n ? $n : $o->get_id(), 'd' => $o->get_date_created()->date( 'Y-m-d' ), 't' => $t * 1000, 's' => $s, 'p' => $p * 1000, 'l' => (object) $l );
		if ( $o->get_id() !== $r['n'] ) {
			$r['id'] = $o->get_id();
		}
		if ( $o->get_date_completed() ) {
			$r['c'] = $o->get_date_completed()->getTimestamp() * 1000;
		}
		$rt = (string) $o->get_meta( '_fika_rtd_status' );
		if ( '' !== $rt ) {
			$r['r'] = $rt;
		}
		if ( $m ) {
			$r['m'] = (object) $m;
		}
		if ( $x ) {
			$r['x'] = (object) $x;
		}
		return $r;
	}

	function fika_stock_feed() {
		$hot = get_transient( 'fika_stock_hot' );
		if ( is_array( $hot ) ) {
			return $hot;
		}
		$now   = time();
		$tz    = wp_timezone();
		$since = ( new DateTime( 'first day of last month', $tz ) )->format( 'Y-m-d' );
		$start = ( new DateTime( $since . ' 00:00:00', $tz ) )->getTimestamp();
		$mix   = fika_stock_mix_ids();
		$keep  = get_transient( 'fika_stock_rows' ); // read in full once an hour, in between only what changed
		$full  = ! is_array( $keep ) || ( $keep['since'] ?? '' ) !== $since || $now - (int) $keep['full'] > HOUR_IN_SECONDS;
		$rows  = $full ? array() : $keep['rows'];
		$args  = array( 'limit' => -1, 'type' => 'shop_order', 'status' => array_keys( wc_get_order_statuses() ), 'date_created' => '>=' . $start );
		if ( ! $full ) {
			$args['date_modified'] = '>=' . ( (int) $keep['at'] - 120 );
		}
		foreach ( wc_get_orders( $args ) as $o ) {
			$r = fika_stock_row( $o, $mix );
			if ( $r ) {
				$rows[ $o->get_id() ] = $r;
			} else {
				unset( $rows[ $o->get_id() ] );
			}
		}
		set_transient( 'fika_stock_rows', array( 'since' => $since, 'full' => $full ? $now : (int) $keep['full'], 'at' => $now, 'rows' => $rows ), 2 * HOUR_IN_SECONDS );
		$products = array();
		foreach ( wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'private', 'draft', 'pending' ) ) ) as $p ) {
			$v = array(
				'id'    => $p->get_id(),
				'name'  => html_entity_decode( wp_strip_all_tags( $p->get_name() ), ENT_QUOTES, 'UTF-8' ),
				'on'    => 'publish' === $p->get_status() && 'hidden' !== $p->get_catalog_visibility() && 'instock' === $p->get_stock_status(),
				'pub'   => 'publish' === $p->get_status(),
				'price' => (float) $p->get_price(),
			);
			if ( in_array( $p->get_id(), $mix, true ) ) {
				$v['mix'] = true;
			}
			if ( $p->is_virtual() ) {
				$v['gift'] = true;
			}
			$slugs = wp_get_post_terms( $p->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
			$slugs = is_array( $slugs ) ? $slugs : array();
			if ( in_array( 'sour', $slugs, true ) ) {
				$v['group'] = 'sour';
			} elseif ( in_array( 'sweet', $slugs, true ) ) {
				$v['group'] = 'sweet';
			}
			$products[] = $v;
		}
		usort( $products, fn( $a, $b ) => $a['id'] <=> $b['id'] );
		$rows = array_values( $rows );
		usort( $rows, fn( $a, $b ) => $a['n'] <=> $b['n'] );
		$out = array( 'at' => $now * 1000, 'since' => $since, 'products' => $products, 'orders' => $rows );
		set_transient( 'fika_stock_hot', $out, 40 );
		return $out;
	}

	function fika_stock_mcp( WP_REST_Request $req ) {
		$q    = json_decode( $req->get_body(), true );
		$id   = is_array( $q ) ? ( $q['id'] ?? null ) : null;
		$done = function ( $body, $code = 200 ) {
			$res = new WP_REST_Response( $body, $code );
			$res->header( 'Cache-Control', 'no-store, private' );
			$res->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
			$res->header( 'X-Robots-Tag', 'noindex' );
			return $res;
		};
		$bad = fn( $c, $m ) => $done( array( 'jsonrpc' => '2.0', 'id' => $id, 'error' => array( 'code' => $c, 'message' => $m ) ) );
		$ok  = fn( $r ) => $done( array( 'jsonrpc' => '2.0', 'id' => $id, 'result' => $r ) );
		if ( 'POST' !== $req->get_method() ) { // the connector may ask for a stream first: there is none
			$r = $done( null, 405 );
			$r->header( 'Allow', 'POST' );
			return $r;
		}
		if ( ! is_array( $q ) || empty( $q['method'] ) || ! is_string( $q['method'] ) ) {
			return $bad( -32600, 'Not a valid request' );
		}
		if ( null === $id ) { // a notification: nothing to answer
			return $done( null, 202 );
		}
		switch ( $q['method'] ) {
			case 'initialize':
				$want = (string) ( $q['params']['protocolVersion'] ?? '' );
				return $ok( array(
					'protocolVersion' => in_array( $want, array( '2024-11-05', '2025-03-26', '2025-06-18' ), true ) ? $want : '2025-06-18',
					'capabilities'    => array( 'tools' => (object) array() ),
					'serverInfo'      => array( 'name' => 'Fika shop', 'version' => '1.0.0' ),
					'instructions'    => 'Read-only stock feed of the Fika candy shop: grams per candy per order, and which candies are on sale. No customer data.',
				) );
			case 'ping':
				return $ok( (object) array() );
			case 'tools/list':
				return $ok( array( 'tools' => array( array(
					'name'        => 'stock_feed',
					'title'       => 'Orders and products for the stock',
					'description' => 'Every order since the first day of last month as grams per candy (l loose, m Ready Mix, x mystery taste), its status (s), when it was placed (t) and packed (p), and all products with on (on sale). Times in milliseconds. No customer data. Changes nothing.',
					'inputSchema' => array( 'type' => 'object', 'properties' => (object) array(), 'additionalProperties' => false ),
					'annotations' => array( 'readOnlyHint' => true, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false ),
				) ) ) );
			case 'tools/call':
				if ( 'stock_feed' !== ( $q['params']['name'] ?? '' ) ) {
					return $bad( -32602, 'Unknown tool' );
				}
				$f = fika_stock_feed();
				return $ok( array( 'content' => array( array( 'type' => 'text', 'text' => wp_json_encode( $f, JSON_UNESCAPED_UNICODE ) ) ), 'structuredContent' => $f, 'isError' => false ) );
		}
		return $bad( -32601, 'Unknown method' );
	}
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'fika/v1', '/stock-feed/(?P<key>[A-Za-z0-9]{40,64})', array(
		'methods'             => 'GET, POST, DELETE',
		'show_in_index'       => false,
		'callback'            => 'fika_stock_mcp',
		'permission_callback' => function ( $req ) {
			$k = (string) get_option( 'fika_stock_key' );
			return strlen( $k ) >= 40 && hash_equals( $k, (string) $req['key'] ) ? true : new WP_Error( 'rest_no_route', 'Not found', array( 'status' => 404 ) );
		},
	) );
} );

// shop admins (and the checks) can read the link here too
add_action( 'rest_api_init', function () {
	register_rest_route( 'fika/v1', '/stock-link', array(
		'methods'             => 'GET',
		'show_in_index'       => false,
		'callback'            => function () {
			$res = new WP_REST_Response( array( 'url' => rest_url( 'fika/v1/stock-feed/' . fika_stock_key() ) ) );
			$res->header( 'Cache-Control', 'no-store, private' );
			$res->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
			return $res;
		},
		'permission_callback' => fn() => current_user_can( 'manage_options' ),
	) );
} );

add_action( 'admin_menu', function () {
	add_submenu_page( 'woocommerce', 'Stock link', 'Stock link', 'manage_options', 'fika-stock-link', function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$new = isset( $_POST['fika_stock_new'] ) && check_admin_referer( 'fika_stock_new' );
		$url = rest_url( 'fika/v1/stock-feed/' . fika_stock_key( $new ) );
		echo '<div class="wrap"><h1>Stock link for the Fika inventory page</h1>';
		if ( $new ) {
			echo '<div class="notice notice-success"><p>New link made. The old one no longer works: change it in Claude too.</p></div>';
		}
		echo '<p style="max-width:640px">With this link the inventory page reads new orders every minute while it is open. It can only read the grams of each candy in each order and which candies are on sale. It holds nothing about customers and can change nothing in the shop. Keep it to yourself all the same.</p>'
			. '<p><input type="text" readonly value="' . esc_attr( $url ) . '" style="width:100%;max-width:640px" onfocus="this.select()" aria-label="The link"> <button type="button" class="button button-primary" onclick="navigator.clipboard.writeText(this.previousElementSibling.value);this.textContent=\'Copied\'">Copy the link</button></p>'
			. '<ol><li>In Claude, open Settings, then Connectors, then Add custom connector.</li><li>Name it <strong>Fika shop</strong>, exactly like that, and paste the link.</li><li>Open the Fika inventory page and allow it to use Fika shop.</li></ol>'
			. '<form method="post">' . wp_nonce_field( 'fika_stock_new', '_wpnonce', true, false ) . '<p><button class="button" name="fika_stock_new" value="1" onclick="return confirm(\'Make a new link? The old one stops at once.\')">Make a new link</button></p></form></div>';
	} );
}, 60 );
