<?php
/**
 * Fika: shop money per day, for the Fika Books tabs in the FIKA Google Sheet (wordpress/google-sheet/fika-books.gs).
 * - GET /wp-json/fika/v1/books?from=YYYY-MM-DD&to=YYYY-MM-DD with the header X-Fika-Key. Days are Beirut days, by the
 *   day the order was placed; at most 400 days per request.
 *   Answer: { rows: [ { date, orders, list, discounts, sweets, delivery, kg, delivered, delivered_sweets, open,
 *   open_sweets, lost, lost_sweets } ] }. Totals only: no customer names, phones or emails.
 * - Sold = processing, on hold or completed. sweets = what the customer pays for the sweets (order total - delivery -
 *   anything refunded); list = the sweets at full price; discounts = list - sweets (codes, Black Friday, rewards).
 *   delivery = the delivery fee charged (the courier keeps it). kg as packed: 100 g per candy unit, Ready Mix 500 g
 *   a bag, the free mystery taste 50 g, refunded units off. delivered = completed; open = processing / on hold (cash
 *   still with the courier or not yet collected). lost = cancelled, refunded or undelivered (refused) orders.
 *   Orders whose note has "TEST ORDER" are left out; failed orders (never placed) are left out.
 * - The key: made on first use (option fika_books_key). WP admins read it at GET /wp-json/fika/v1/books-key.
 * Installed with the Code Snippets plugin. Source: wordpress/snippets/fika-books.php
 */

if ( ! function_exists( 'fika_books_rows' ) ) {
	function fika_books_key() {
		$k = get_option( 'fika_books_key' );
		if ( ! $k ) {
			$k = wp_generate_password( 40, false );
			add_option( 'fika_books_key', $k, '', false );
			$k = get_option( 'fika_books_key' );
		}
		return $k;
	}
	// grams as packed, refunded units taken off
	function fika_books_grams( $o ) {
		$g = 0;
		foreach ( $o->get_items() as $item_id => $item ) {
			$qty = (int) $item->get_quantity() + (int) $o->get_qty_refunded_for_item( $item_id );
			if ( $qty <= 0 || $item->get_meta( '_fika_gc' ) ) { // a gift card weighs nothing
				continue;
			}
			if ( $item->get_meta( '_fika_taste' ) ) {
				$g += 50;
			} elseif ( has_term( 'ready-mix', 'product_cat', $item->get_product_id() ) ) {
				$g += $qty * 500;
			} else {
				$g += $qty * 100;
			}
		}
		return $g;
	}
	function fika_books_rows( $from, $to ) {
		$tz     = new DateTimeZone( 'Asia/Beirut' );
		$start  = new DateTime( $from . ' 00:00:00', $tz );
		$end    = new DateTime( $to . ' 23:59:59', $tz );
		$orders = wc_get_orders( array(
			'limit'        => -1,
			'type'         => 'shop_order',
			'status'       => array( 'wc-processing', 'wc-on-hold', 'wc-completed', 'wc-cancelled', 'wc-refunded', 'wc-undelivered' ),
			'date_created' => $start->getTimestamp() . '...' . $end->getTimestamp(),
		) );
		$zero = array( 'orders' => 0, 'list' => 0.0, 'discounts' => 0.0, 'sweets' => 0.0, 'delivery' => 0.0, 'grams' => 0,
			'delivered' => 0, 'delivered_sweets' => 0.0, 'open' => 0, 'open_sweets' => 0.0, 'lost' => 0, 'lost_sweets' => 0.0 );
		$days = array();
		foreach ( $orders as $o ) {
			if ( false !== stripos( (string) $o->get_customer_note(), 'TEST ORDER' ) ) {
				continue;
			}
			$day    = $o->get_date_created()->setTimezone( $tz )->format( 'Y-m-d' );
			$d      = $days[ $day ] ?? $zero;
			$status = $o->get_status();
			$sweets = (float) $o->get_total() - (float) $o->get_shipping_total() - (float) $o->get_total_refunded();
			if ( in_array( $status, array( 'cancelled', 'refunded', 'undelivered' ), true ) ) {
				$d['lost']++;
				$d['lost_sweets'] += (float) $o->get_total() - (float) $o->get_shipping_total();
			} else {
				$d['orders']++;
				$d['list']      += (float) $o->get_subtotal();
				$d['sweets']    += $sweets;
				$d['delivery']  += (float) $o->get_shipping_total();
				$d['grams']     += fika_books_grams( $o );
				if ( 'completed' === $status ) {
					$d['delivered']++;
					$d['delivered_sweets'] += $sweets;
				} else {
					$d['open']++;
					$d['open_sweets'] += $sweets;
				}
			}
			$days[ $day ] = $d;
		}
		ksort( $days );
		$rows = array();
		foreach ( $days as $day => $d ) {
			$rows[] = array(
				'date'             => $day,
				'orders'           => $d['orders'],
				'list'             => round( $d['list'], 2 ),
				'discounts'        => round( $d['list'] - $d['sweets'], 2 ),
				'sweets'           => round( $d['sweets'], 2 ),
				'delivery'         => round( $d['delivery'], 2 ),
				'kg'               => round( $d['grams'] / 1000, 3 ),
				'delivered'        => $d['delivered'],
				'delivered_sweets' => round( $d['delivered_sweets'], 2 ),
				'open'             => $d['open'],
				'open_sweets'      => round( $d['open_sweets'], 2 ),
				'lost'             => $d['lost'],
				'lost_sweets'      => round( $d['lost_sweets'], 2 ),
			);
		}
		return $rows;
	}
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'fika/v1', '/books', array(
		'methods'             => 'GET',
		'permission_callback' => function ( $req ) {
			$k = (string) $req->get_header( 'x-fika-key' );
			return '' !== $k && hash_equals( fika_books_key(), $k );
		},
		'callback'            => function ( $req ) {
			$from = (string) $req->get_param( 'from' );
			$to   = (string) $req->get_param( 'to' );
			$ok   = '/^\d{4}-\d{2}-\d{2}$/';
			if ( ! preg_match( $ok, $from ) || ! preg_match( $ok, $to ) || $from > $to ) {
				return new WP_Error( 'fika_books_dates', 'from and to must be YYYY-MM-DD, from <= to', array( 'status' => 400 ) );
			}
			if ( ( strtotime( $to ) - strtotime( $from ) ) / DAY_IN_SECONDS > 400 ) {
				return new WP_Error( 'fika_books_range', 'at most 400 days per request', array( 'status' => 400 ) );
			}
			nocache_headers();
			return array( 'rows' => fika_books_rows( $from, $to ) );
		},
	) );
	register_rest_route( 'fika/v1', '/books-key', array(
		'methods'             => 'GET',
		'permission_callback' => function () {
			return current_user_can( 'manage_options' );
		},
		'callback'            => function () {
			nocache_headers();
			return array( 'key' => fika_books_key() );
		},
	) );
} );
