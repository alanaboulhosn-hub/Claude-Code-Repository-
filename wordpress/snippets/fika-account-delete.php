<?php
/**
 * Fika: customers can delete their own account (needed for the iPhone app: Apple asks that an app with sign-up also
 * lets people delete their account from inside it; the app opens this same page).
 * - My account > My details ends with "Delete your account". The customer types their password and confirms.
 * - Not while an order is still on its way (processing or on hold): the courier needs the name, phone and address.
 * - What goes: the log-in (the WordPress user and everything kept on it: details, delivery address, Fika Club kg,
 *   rewards and mystery tastes), saved bags, an unused personal win-back code, their name and email on reviews.
 *   Their orders stay for the books (totals, candies, dates) with name, phone, email, address and notes taken off,
 *   using WooCommerce's own eraser.
 * - What stays, on purpose: the records that make sure someone is never emailed twice or after saying stop
 *   (win-back sent list and log, the stop list, bounced addresses).
 * - No email is sent to anyone. The owner sees a count and dates (no names) under WooCommerce > Account deletion.
 * - Off for customers until the owner switches it on (WooCommerce > Account deletion); test accounts with an
 *   @example.com email can always use it, so it can be tried on the live shop without anyone seeing it.
 * - Shop staff (anyone who can edit the shop or posts) can never delete themselves here.
 * Installed with the Code Snippets plugin. Source: wordpress/snippets/fika-account-delete.php
 */

if ( ! function_exists( 'fika_del_can' ) ) {
	// May this user see and use account deletion?
	function fika_del_can( $user ) {
		if ( ! $user instanceof WP_User || ! $user->exists() ) {
			return false;
		}
		if ( user_can( $user, 'manage_woocommerce' ) || user_can( $user, 'edit_posts' ) || ! in_array( 'customer', (array) $user->roles, true ) ) {
			return false;
		}
		return '1' === (string) get_option( 'fika_delete_on', '0' ) || '@example.com' === substr( strtolower( $user->user_email ), -12 );
	}

	// The email addresses this account uses (sign-in and billing), lower case.
	function fika_del_emails( $user ) {
		$emails = array( strtolower( trim( $user->user_email ) ), strtolower( trim( (string) get_user_meta( $user->ID, 'billing_email', true ) ) ) );
		return array_values( array_unique( array_filter( $emails, 'is_email' ) ) );
	}

	// Every order of this account: linked to it, or placed as a guest with its email.
	function fika_del_orders( $user ) {
		$args = array( 'limit' => -1, 'type' => 'shop_order', 'status' => array_keys( wc_get_order_statuses() ) );
		$all  = wc_get_orders( $args + array( 'customer_id' => $user->ID ) );
		foreach ( fika_del_emails( $user ) as $e ) {
			$all = array_merge( $all, wc_get_orders( $args + array( 'billing_email' => $e ) ) );
		}
		$out = array();
		foreach ( $all as $o ) {
			$out[ $o->get_id() ] = $o;
		}
		return $out;
	}

	// An order still on its way stops the deletion (returns its number), else ''.
	function fika_del_open_order( $user ) {
		foreach ( fika_del_orders( $user ) as $o ) {
			if ( $o->has_status( array( 'processing', 'on-hold' ) ) ) {
				return $o->get_order_number();
			}
		}
		return '';
	}

	// Removes the account. Returns the number of orders whose personal details were taken off.
	function fika_del_erase( $user ) {
		$emails = fika_del_emails( $user );
		$orders = fika_del_orders( $user );
		if ( ! class_exists( 'WC_Privacy_Erasers' ) && defined( 'WC_ABSPATH' ) ) {
			include_once WC_ABSPATH . 'includes/class-wc-privacy-erasers.php';
		}
		foreach ( $orders as $o ) {
			// the shop's own fields first: the checkout phone, what Meta was told, the owner's packing note
			foreach ( array( '_wc_other/fika/phone', '_fika_meta_user', '_fika_meta_url', '_fika_owner_note', '_fika_reward_user' ) as $k ) {
				$o->delete_meta_data( $k );
			}
			$o->set_customer_note( '' );
			$o->save();
			if ( class_exists( 'WC_Privacy_Erasers' ) ) {
				WC_Privacy_Erasers::remove_order_personal_data( $o ); // name, phone, email, address, IP, notes, customer link
			}
		}

		// saved bags (the bag reminder) and an unused personal win-back code
		$bags = get_option( 'fika_saved_bags', array() );
		if ( is_array( $bags ) ) {
			foreach ( $bags as $t => $r ) {
				if ( isset( $r['email'] ) && in_array( strtolower( trim( (string) $r['email'] ) ), $emails, true ) ) {
					unset( $bags[ $t ] );
				}
			}
			update_option( 'fika_saved_bags', $bags, false );
		}
		$owed = get_option( 'fika_wb_owed', array() );
		if ( is_array( $owed ) ) {
			foreach ( $emails as $e ) {
				unset( $owed[ $e ] );
			}
			update_option( 'fika_wb_owed', $owed, false );
		}
		foreach ( $emails as $e ) {
			$ids = get_posts( array(
				'post_type'   => 'shop_coupon',
				'post_status' => 'any',
				'numberposts' => 50,
				'fields'      => 'ids',
				'meta_query'  => array( array( 'key' => 'customer_email', 'value' => '"' . $e . '"', 'compare' => 'LIKE' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			) );
			foreach ( $ids as $cid ) {
				$c    = new WC_Coupon( $cid );
				$only = array_map( 'strtolower', (array) $c->get_email_restrictions() );
				if ( array( $e ) === $only && 0 === (int) $c->get_usage_count() ) {
					wp_trash_post( $cid ); // a code only this person could use, never used
				}
			}
			if ( function_exists( 'wp_comments_personal_data_eraser' ) ) {
				for ( $page = 1; $page <= 20; $page++ ) {
					$r = wp_comments_personal_data_eraser( $e, $page ); // reviews: name, email and IP become "Anonymous"
					if ( ! empty( $r['done'] ) ) {
						break;
					}
				}
			}
		}

		// the account itself (its details, delivery address, Club kg, rewards and tastes live on it)
		require_once ABSPATH . 'wp-admin/includes/user.php';
		$uid = $user->ID;
		wp_destroy_other_sessions();
		wp_logout();
		wp_delete_user( $uid );

		$log = get_option( 'fika_delete_log', array() );
		$log = is_array( $log ) ? $log : array();
		array_unshift( $log, array( 't' => time(), 'orders' => count( $orders ) ) );
		update_option( 'fika_delete_log', array_slice( $log, 0, 100 ), false );
		return count( $orders );
	}
}

// ---------- the form, at the end of My details ----------
add_action( 'woocommerce_after_edit_account_form', function () {
	$user = wp_get_current_user();
	if ( ! fika_del_can( $user ) ) {
		return;
	}
	$open  = fika_del_open_order( $user );
	$error = isset( $GLOBALS['fika_del_error'] ) ? $GLOBALS['fika_del_error'] : '';
	echo '<section id="delete-account" class="fika-del">';
	echo '<h3>Delete your account</h3>';
	echo '<p>This removes your Fika account for good: your log-in, your saved details and address, and your Fika Club kilograms and rewards. It cannot be undone.</p>';
	echo '<p>Your past orders stay in our books, with your name, phone, email and address taken off them. Nothing is emailed to you.</p>';
	if ( '' !== $open ) {
		echo '<p class="fika-del-wait">Your order #' . esc_html( $open ) . ' is still on its way. You can delete your account once it has arrived.</p>';
	} else {
		echo '<details' . ( $error ? ' open' : '' ) . '><summary>Delete my account</summary>';
		echo '<form method="post" action="' . esc_url( wc_get_account_endpoint_url( 'edit-account' ) ) . '#delete-account">';
		if ( $error ) {
			echo '<p class="fika-del-error" role="alert">' . esc_html( $error ) . '</p>';
		}
		echo '<p><label for="fika_del_password">Your password, to confirm it is you</label>';
		echo '<input type="password" class="woocommerce-Input input-text" id="fika_del_password" name="fika_del_password" autocomplete="current-password" required></p>';
		wp_nonce_field( 'fika_del_' . $user->ID, 'fika_del_nonce' );
		echo '<input type="hidden" name="fika_del" value="1">';
		echo '<p><button type="submit" class="button fika-del-go">Delete my account for good</button></p>';
		echo '<p class="fika-del-small">Forgot your password? Log out and use &ldquo;Forgot your password?&rdquo; to set a new one first.</p>';
		echo '</form></details>';
	}
	echo '</section>';
	$GLOBALS['fika_del_css'] = true;
}, 30 );

add_action( 'wp_footer', function () {
	if ( ! empty( $GLOBALS['fika_del_css'] ) ) {
		echo '<style>.fika-del{margin-top:34px;padding-top:26px;border-top:1px solid #f3dbe6;scroll-margin-top:120px;color:#33405c}.fika-del h3{margin-top:0}.fika-del p{max-width:560px}.fika-del summary{cursor:pointer;color:#004AAD;font-weight:600;padding:6px 0}.fika-del form{margin-top:12px}.fika-del label{display:block;margin-bottom:6px}.fika-del input[type=password]{width:100%;max-width:360px;box-sizing:border-box}.fika-del button.fika-del-go,.woocommerce .fika-del button.button.fika-del-go{background:#fff!important;background-color:#fff!important;background-image:none!important;color:#a3123a!important;border:1.5px solid #a3123a!important;box-shadow:none!important}.fika-del button.fika-del-go:hover{background-color:#fdeaf2!important}.fika-del .fika-del-error{color:#a3123a;font-weight:600}.fika-del .fika-del-wait{background:#fdeaf2;padding:12px 14px;border-radius:10px}.fika-del .fika-del-small{color:#6b7894;font-size:14px}</style>';
	}
	if ( isset( $_GET['fika-account-deleted'] ) && ! is_user_logged_in() ) { // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="fika-del-done" role="status" style="position:fixed;left:16px;right:16px;bottom:20px;z-index:99999;max-width:480px;margin:0 auto;background:#004AAD;color:#fff;padding:14px 18px;border-radius:12px;font-size:15px;text-align:center;box-shadow:0 6px 24px rgba(0,0,0,.18)">Your account has been deleted. Thank you for being part of Fika.</div>';
	}
}, 30 );

// ---------- the confirmation ----------
add_action( 'template_redirect', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['fika_del'] ) || ! is_user_logged_in() ) {
		return;
	}
	$user = wp_get_current_user();
	if ( ! fika_del_can( $user ) || ! isset( $_POST['fika_del_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fika_del_nonce'] ) ), 'fika_del_' . $user->ID ) ) {
		$GLOBALS['fika_del_error'] = 'This page was open too long. Please try again.';
		return;
	}
	$tries_key = 'fika_del_tries_' . $user->ID;
	$tries     = (int) get_transient( $tries_key );
	if ( $tries >= 5 ) {
		$GLOBALS['fika_del_error'] = 'Too many tries. Please wait 15 minutes and try again.';
		return;
	}
	$pass = isset( $_POST['fika_del_password'] ) ? (string) wp_unslash( $_POST['fika_del_password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( '' === $pass || ! wp_check_password( $pass, $user->user_pass, $user->ID ) ) {
		set_transient( $tries_key, $tries + 1, 15 * MINUTE_IN_SECONDS );
		$GLOBALS['fika_del_error'] = 'That password is not right. Please try again.';
		return;
	}
	if ( '' !== fika_del_open_order( $user ) ) {
		return; // the form now says which order is on its way
	}
	delete_transient( $tries_key );
	fika_del_erase( $user );
	wp_safe_redirect( add_query_arg( 'fika-account-deleted', '1', home_url( '/' ) ) );
	exit;
}, 5 );

// ---------- owner: WooCommerce > Account deletion (the switch and a count, no names) ----------
add_action( 'admin_menu', function () {
	add_submenu_page( 'woocommerce', 'Account deletion', 'Account deletion', 'manage_woocommerce', 'fika-account-delete', function () {
		if ( isset( $_POST['fika_delete_save'] ) && check_admin_referer( 'fika_delete_save' ) ) {
			update_option( 'fika_delete_on', empty( $_POST['fika_delete_on'] ) ? '0' : '1', false );
			echo '<div class="notice notice-success"><p>Saved.</p></div>';
		}
		$on  = '1' === (string) get_option( 'fika_delete_on', '0' );
		$log = (array) get_option( 'fika_delete_log', array() );
		echo '<div class="wrap"><h1>Account deletion</h1>';
		echo '<p>Customers can delete their own Fika account at the end of My account &gt; My details (the iPhone app opens the same page). Their orders stay for the books with name, phone, email and address taken off. Nobody is emailed.</p>';
		echo '<form method="post">';
		wp_nonce_field( 'fika_delete_save' );
		echo '<p><label><input type="checkbox" name="fika_delete_on" value="1"' . checked( $on, true, false ) . '> Customers can delete their account</label></p>';
		echo '<p class="description">While this is off, only test accounts (an @example.com email) see it.</p>';
		echo '<p><button class="button button-primary" name="fika_delete_save" value="1">Save</button></p></form>';
		echo '<h2>Deleted accounts</h2>';
		if ( ! $log ) {
			echo '<p>None yet.</p>';
		} else {
			echo '<table class="widefat striped" style="max-width:420px"><thead><tr><th>When</th><th>Orders kept, details removed</th></tr></thead><tbody>';
			foreach ( $log as $l ) {
				echo '<tr><td>' . esc_html( wp_date( 'j M Y, H:i', (int) $l['t'] ) ) . '</td><td>' . (int) $l['orders'] . '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div>';
	} );
}, 60 );

// read-only status for shop managers (the switch and the count), used by the site check and Claude
add_action( 'rest_api_init', function () {
	register_rest_route( 'fika/v1', '/account-delete-status', array(
		'methods'             => 'GET',
		'permission_callback' => function () { return current_user_can( 'manage_woocommerce' ); },
		'callback'            => function () {
			return array(
				'on'      => '1' === (string) get_option( 'fika_delete_on', '0' ),
				'deleted' => count( (array) get_option( 'fika_delete_log', array() ) ),
			);
		},
	) );
} );
