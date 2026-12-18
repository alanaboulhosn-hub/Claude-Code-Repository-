<?php
// ---------- Christmas emails (part of the Christmas look; build-christmas.py appends this to fika-christmas.php) ----------
// Only while the Christmas look is switched ON for everyone (option fika_xm_on; the private preview link does not
// count), and only for emails to customers: shop emails (new order, cancelled, failed, payment method) stay as they
// are. Nothing about when or to whom an email goes changes: only its look, some words and a few subject lines.
// - Colours as on the Christmas website: the Fika blue becomes pine green (text) and Christmas red (buttons, headings,
//   coloured panels), pink becomes warm cream, navy text warm ink.
// - Pictures: the red logo with the Santa hat, the pine-green footer and red headings, same sizes as the normal ones
//   (made by wordpress/email-assets/christmas/make-xm-images.py and hat-logo.js), and the Christmas art (a pine
//   garland hung with Fika candies, and small drawings for the stories below; xm-story-art.html). They travel inside
//   this snippet and are written to uploads/fika-xm-email/ the first time a Christmas email needs them, so nothing is
//   added to the site while the look is off. A picture that cannot be written stays the normal one, or is left out.
// - At the top of every customer email: the garland and a line that counts down, as on the website ("7 sleeps until
//   Christmas", "Christmas Eve: God Jul", then "Gott Nytt År" until 13 January), worked out when it is sent.
// - "A Swedish Christmas": each kind of email tells one Swedish Christmas tradition that fits it (the bowl of
//   julgodis, the tomte, the cartoon hour at three, the almond in the rice pudding, the gingerbread wish, the knock of
//   the julklapp, the julklapp rhyme, the sweets on the tree), and some add one offer that is on while the look is
//   on: Fika gift cards, or the Christmas dice. Emails about a problem (failed, cancelled, refunded) and the account
//   emails (password, confirm email, notes, invoices) get the look and the closing line only.
// - At the end: "God Jul" (from 26 December "Gott Nytt År") and a thank-you, above the footer.
// - Subjects: a few say Christmas (see fika_xm_mail_subject); no emoji. A hidden inbox preview line where an email
//   has none.

if ( ! function_exists( 'fika_xm_mail_on' ) ) {
	function fika_xm_mail_on() {
		return (bool) get_option( 'fika_xm_on' ) || ! empty( $GLOBALS['fika_xm_mail_force'] );
	}
	// today in the shop's time zone, for the countdown (the preview endpoints can pass ?xm_date=2026-12-24 through
	// $GLOBALS['fika_xm_mail_date'])
	function fika_xm_mail_today() {
		$d = isset( $GLOBALS['fika_xm_mail_date'] ) && preg_match( '/^\d{4}-(\d{2})-(\d{2})$/', (string) $GLOBALS['fika_xm_mail_date'], $m )
			? array( (int) $m[1], (int) $m[2] ) : array( (int) wp_date( 'n' ), (int) wp_date( 'j' ) );
		return $d;
	}
	// the countdown line at the top (as on the website), '' outside the season
	function fika_xm_mail_countdown() {
		list( $mo, $d ) = fika_xm_mail_today();
		if ( 12 === $mo && $d < 24 ) {
			return ( 25 - $d ) . ' sleeps until Christmas';
		}
		if ( 11 === $mo ) {
			return ( 25 + 30 - $d ) . ' sleeps until Christmas';
		}
		if ( 12 === $mo && 24 === $d ) {
			return 'Christmas Eve: God Jul';
		}
		if ( 12 === $mo && 25 === $d ) {
			return 'God Jul from Fika';
		}
		if ( 12 === $mo || ( 1 === $mo && $d <= 13 ) ) {
			return 'Gott Nytt År from Fika';
		}
		return '';
	}
	function fika_xm_mail_new_year() {
		list( $mo, $d ) = fika_xm_mail_today();
		return ( 12 === $mo && $d > 25 ) || 1 === $mo;
	}
	// which customer email this is, from its heading (the heading is the one thing every way of sending shares)
	function fika_xm_mail_kind( $html ) {
		if ( ! preg_match( '#<h1\b[^>]*>(.*?)</h1>#is', $html, $m ) ) {
			return '';
		}
		$h = $m[1];
		if ( preg_match_all( '#\balt="([^"]*)"#i', $h, $alts ) ) {
			$h .= ' ' . implode( ' ', $alts[1] );
		}
		$h = trim( html_entity_decode( wp_strip_all_tags( $h ), ENT_QUOTES, 'UTF-8' ) );
		$rules = array(
			'order'      => '/^Thank you for your order/i',
			'arrived'    => '/^Time for fika/i',
			'fu'         => '/we hope your sweets made you smile/i',
			'bag'        => '/^Your bag is waiting/i',
			'wb1'        => '/We miss you/i',
			'wb2'        => '/We owe you|owes you/i',
			'gift_them'  => '/^A Fika gift card for you/i',
			'gift_buyer' => '/^Your Fika gift card/i',
			'welcome'    => '/^Welcome to Fika!?$/i',
			'sad'        => '/Something went wrong|refund|cancelled/i',
		);
		foreach ( $rules as $kind => $re ) {
			if ( preg_match( $re, $h ) ) {
				return $kind;
			}
		}
		// the Fika Club code email (not the "Confirm your email" one, which stays plain)
		if ( preg_match( '/^Welcome to Fika Club/i', $h ) && false !== stripos( $html, 'Type it at the checkout to join Fika Club' ) ) {
			return 'club';
		}
		return 'plain';
	}
	// the stories: [picture, title, words]
	function fika_xm_mail_story( $key ) {
		$s = array(
			'bowl'   => array( 's-bowl', 'Julgodis, the Swedish way', 'On Christmas Eve, Swedish homes set out a bowl of julgodis, Christmas sweets, for anyone who walks past to take one. When your bag arrives, tip it into your prettiest bowl and leave it where everyone can reach.' ),
			'almond' => array( 's-almond', 'You found the almond', 'Every Swedish Christmas rice pudding hides a single almond, and whoever finds it in their bowl is said to be lucky all year. This Christmas, the almond was in your order.' ),
			'heart'  => array( 's-heart', 'Make a wish, the Swedish way', 'In Sweden you lay a gingerbread heart in your palm, make a wish and press the middle. If it breaks into three pieces, the wish comes true. Share a photo of your Christmas bowl and tag @swedishfika.lb: we would love to see where your sweets ended up.' ),
			'tomte'  => array( 's-tomte', 'The tomte is keeping watch', 'On Christmas Eve, Swedish families leave a bowl of porridge out for the tomte, the little gnome who looks after the house all year. We have looked after your bag the same way: it is just as you left it.' ),
			'tv'     => array( 's-tv', 'Some traditions are worth coming back to', 'At three o’clock on Christmas Eve, millions of Swedes sit down to the same hour of cartoons on TV, as they have every year since 1960, with a bowl of sweets within reach. We hope Fika can be one of your traditions too.' ),
			'door'   => array( 's-door', 'A knock at the door', 'The Swedish word for a Christmas present, julklapp, comes from an old custom: you knocked on the door, threw the present inside and ran before anyone could see who it was from. Consider this our knock.' ),
			'door_g' => array( 's-door', 'A knock at the door', 'The Swedish word for a Christmas present, julklapp, comes from an old custom: you knocked on the door, threw the present inside and ran before anyone could see who it was from. Your gift card knocks by email, and it does say who it is from.' ),
			'rhyme'  => array( 's-rhyme', 'Every Swedish present has a rhyme', 'In Sweden, a Christmas present comes with a julklappsrim, a little poem on the wrapping that hints at what is inside, read aloud before the paper comes off. Ours is short: something sweet, from someone who thought of you.' ),
			'tree'   => array( 's-tree', 'Sweets on the tree', 'Swedish Christmas trees were once hung with sweets wrapped in fringed paper. On 13 January, Christmas is danced out and the tree is picked clean. Fika Club works a little like that tree: every kilogram you order hangs another treat on it for later.' ),
		);
		return isset( $s[ $key ] ) ? $s[ $key ] : null;
	}
	// text put in with preg_replace: its $ and \ stay as they are (a "$5" must not become a back-reference)
	function fika_xm_mail_lit( $t ) {
		return str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), $t );
	}
	// a cream card: a drawing on top, then the story or an offer (with a button when $btn is given)
	function fika_xm_mail_card( $img, $kicker, $title, $text, $btn = null, $size = 96 ) {
		$src  = fika_xm_mail_img( $img );
		$sans = 'font-family:Outfit,\'Helvetica Neue\',Helvetica,Arial,sans-serif;';
		$pic  = $src ? '<img src="' . esc_url( $src ) . '" width="' . $size . '" height="' . $size . '" alt="" style="display:block;width:' . $size . 'px;height:' . $size . 'px;border:0;outline:none;margin:0 auto 8px;">' : '';
		$b    = $btn ? '<div style="margin:14px 0 2px;text-align:center;"><a class="fika-mail-btn" href="' . esc_url( $btn[1] ) . '" style="display:inline-block;background:#b3202c;color:#ffffff;border-radius:999px;padding:12px 26px;' . $sans . 'font-weight:600;font-size:14.5px;line-height:1.2;text-decoration:none;">' . esc_html( $btn[0] ) . '</a></div>' : '';
		return '<table class="fika-xm-card" role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;margin:24px 0 6px;border-collapse:separate;"><tr>'
			. '<td align="center" style="background:#fbf4e8;border:1px solid #ecdcc4;border-radius:20px;padding:20px 22px 22px;text-align:center;">' . $pic
			. '<div style="' . $sans . 'font-weight:600;font-size:11px;line-height:1.3;letter-spacing:.14em;text-transform:uppercase;color:#b3202c;margin:0 0 4px;">' . esc_html( $kicker ) . '</div>'
			. '<div style="font-family:\'Fanwood Text\',Georgia,\'Times New Roman\',serif;font-variant:small-caps;font-size:24px;line-height:1.15;color:#1d5a42;margin:0 0 8px;">' . esc_html( $title ) . '</div>'
			. '<div style="' . $sans . 'font-size:15px;line-height:1.6;color:#3a2a1f;max-width:440px;margin:0 auto;">' . esc_html( $text ) . '</div>' . $b
			. '</td></tr></table>';
	}
	function fika_xm_mail_offer( $what ) {
		if ( 'gift' === $what ) {
			return fika_xm_mail_card( 's-card', 'Still one name on your list?', 'Give them Fika', 'A Fika gift card in any amount from $5, sent to them by email. You choose the amount, they choose the sweets.', array( 'Send a gift card', home_url( '/gift-cards/' ) ), 88 );
		}
		if ( 'dice' === $what ) {
			$cap = function_exists( 'fika_dice_cap_text' ) ? fika_dice_cap_text() : '$30';
			return fika_xm_mail_card( 's-dice', 'The Christmas dice', 'Roll for your candy', 'Every order on our website this Christmas rolls two dice. If they add up to 6, your candy is on us, up to ' . $cap . '.', null, 88 );
		}
		return '';
	}
	// what each kind of email gets: [story, offer, inbox preview line]; $order when there is one
	function fika_xm_mail_plan( $kind, $html, $order = null ) {
		$gift_only = $order && function_exists( 'fika_gc_order_only' ) && fika_gc_order_only( $order );
		$has_gift  = $order && function_exists( 'fika_gc_order_has' ) && fika_gc_order_has( $order );
		$dice      = $order ? $order->get_meta( '_fika_dice' ) : null;
		$won       = ( is_array( $dice ) && ! empty( $dice['win'] ) && function_exists( 'fika_dice_fee' ) && fika_dice_fee( $order ) ) || ( ! $order && false !== strpos( $html, 'on the Christmas dice.' ) && false === strpos( $html, 'Not a 6 this time' ) );
		switch ( $kind ) {
			case 'order':
				if ( $gift_only ) {
					return array( 'door_g', '', 'Thank you for giving Fika this Christmas.' );
				}
				if ( $won ) {
					return array( 'almond', $has_gift ? '' : 'gift', 'Your Christmas dice made 6: the candy is on us.' );
				}
				return array( 'bowl', $has_gift ? '' : 'gift', 'Your Christmas sweets are confirmed. Here is how Swedes serve them on the 24th.' );
			case 'arrived':
				return array( 'heart', 'gift', 'Your Christmas sweets have arrived. Make a wish the Swedish way.' );
			case 'fu':
				return array( 'heart', 'gift', '' );
			case 'bag':
				return array( 'tomte', 'dice', 'We kept your bag just as you left it, and this Christmas every order rolls the dice.' );
			case 'wb1':
				return array( 'tv', 'dice', '' );
			case 'wb2':
				return array( 'door', 'dice', '' );
			case 'gift_them':
				return array( 'rhyme', '', 'Something sweet, from someone who thought of you.' );
			case 'gift_buyer':
				return array( 'door_g', '', 'Thank you for giving Fika this Christmas.' );
			case 'club':
			case 'welcome':
				return array( 'tree', 'dice', '' );
		}
		return array( '', '', '' );
	}
	// the closing line above the footer
	function fika_xm_mail_signoff( $kind ) {
		$ny    = fika_xm_mail_new_year();
		$big   = $ny ? 'Gott Nytt År' : 'God Jul';
		$small = $ny ? 'Swedish for Happy New Year.' : 'Swedish for Merry Christmas.';
		$warm  = 'sad' === $kind ? 'From all of us at Fika.' : 'Thank you for making our year sweeter. From all of us at Fika.';
		return '<tr><td align="center" bgcolor="#ffffff" style="background:#ffffff;padding:8px 28px 28px;text-align:center;">'
			. '<div style="font-family:\'Fanwood Text\',Georgia,\'Times New Roman\',serif;font-variant:small-caps;font-size:30px;line-height:1.15;color:#b3202c;">' . esc_html( $big ) . '</div>'
			. '<div style="font-family:Outfit,\'Helvetica Neue\',Helvetica,Arial,sans-serif;font-size:14px;line-height:1.55;color:#7a6656;margin-top:4px;">' . esc_html( $small . ' ' . $warm ) . '</div>'
			. '</td></tr>';
	}
	// where the story goes: after the email's own words, but above its small print (unsubscribe, "only reminder",
	// the closing "Thank you for choosing Fika")
	function fika_xm_mail_insert_body( $html, $block ) {
		foreach ( array( 'Thank you for choosing Fika', 'You get this email because', 'This is the only reminder we send' ) as $mark ) {
			$at = strpos( $html, $mark );
			if ( false === $at ) {
				continue;
			}
			$p = max( (int) strrpos( substr( $html, 0, $at ), '<p' ), (int) strrpos( substr( $html, 0, $at ), '<div' ) );
			if ( ! $p ) {
				continue;
			}
			// a dividing line just before it stays above it, with the story above both
			$before = substr( $html, 0, $p );
			if ( preg_match( '#<table\b(?:(?!<table\b).)*</table>\s*$#is', $before, $t ) && strlen( $t[0] ) < 1500 && false === stripos( $t[0], '<img' ) ) {
				$p -= strlen( $t[0] );
			}
			return substr( $html, 0, $p ) . $block . substr( $html, $p );
		}
		$n = 0;
		$html = preg_replace( '#(</div>\s*</td>\s*</tr>\s*</table>\s*<!-- End Content -->)#', fika_xm_mail_lit( $block ) . '$1', $html, 1, $n );
		return $html;
	}
	// the Christmas colours, pictures and words for an email's finished HTML (after WooCommerce has inlined its
	// styles); $order when the email is about one
	function fika_xm_mail_html( $html, $order = null ) {
		$pine = '#1d5a42';
		$red  = '#b3202c';
		$map  = array(
			'#fdeaf2' => '#fbf4e8', '#f3dbe6' => '#ecdcc4', '#f3d3e1' => '#ecdcc4', '#f3b7cf' => '#e2c9a6',
			'#1b2a4a' => '#3a2a1f', '#6c7b9c' => '#7a6656', '#8a96b3' => '#a8927c', '#d35d93' => $red,
			'#eaf2ff' => '#f4e6d1', '#eef4fb' => '#f4e6d1', '#003a8a' => '#123d2c',
		);
		// each tag's own colours: on buttons and coloured panels the blue becomes red, on headings red, else pine
		$html = preg_replace_callback( '/<([a-z][a-z0-9]*)\b([^<>]*)>/i', function ( $m ) use ( $pine, $red ) {
			if ( false === stripos( $m[2], '#004aad' ) && false === stripos( $m[2], 'rgba(0, 74, 173' ) && false === stripos( $m[2], 'rgba(0,74,173' ) ) {
				return $m[0];
			}
			$tag   = strtolower( $m[1] );
			$attrs = preg_replace( '/bgcolor="#004aad"/i', 'bgcolor="' . $red . '"', $m[2] );
			$attrs = preg_replace( '/(background(?:-color)?\s*:\s*)#004aad/i', '${1}' . $red, $attrs );
			$attrs = preg_replace( '/(\bcolor\s*:\s*)#004aad/i', '${1}' . ( in_array( $tag, array( 'h1', 'h2' ), true ) ? $red : $pine ), $attrs );
			$attrs = str_ireplace( '#004aad', $pine, $attrs );
			$attrs = preg_replace( '/rgba\(\s*0\s*,\s*74\s*,\s*173\s*,/i', 'rgba(29, 90, 66,', $attrs );
			return '<' . $m[1] . $attrs . '>';
		}, $html );
		// what is left (style blocks): pine
		$html = str_ireplace( '#004aad', $pine, $html );
		$html = preg_replace( '/rgba\(\s*0\s*,\s*74\s*,\s*173\s*,/i', 'rgba(29, 90, 66,', $html );
		foreach ( $map as $from => $to ) {
			$html = str_ireplace( $from, $to, $html );
		}
		// red buttons keep white words (a red button with pine words is hard to read)
		$html = preg_replace_callback( '/<a\b[^<>]*>/i', function ( $m ) use ( $red, $pine ) {
			return preg_match( '/background(?:-color)?\s*:\s*' . preg_quote( $red, '/' ) . '/i', $m[0] ) ? preg_replace( '/(\bcolor\s*:\s*)' . preg_quote( $pine, '/' ) . '/i', '${1}#ffffff', $m[0] ) : $m[0];
		}, $html );
		// the Christmas pictures (same sizes as the normal ones)
		$html = preg_replace_callback( '#https?://[^"\'\s()]*?/wp-content/uploads/2026/10/fika-email-(logo|foot-(?:top|bottom|wa|mail|ig)|h-[a-z-]+|r-[a-z0-9-]+)\.png#', function ( $m ) {
			$url = fika_xm_mail_img( $m[1] );
			return $url ? $url : $m[0];
		}, $html );
		$kind = fika_xm_mail_kind( $html );
		// the garland and the countdown at the top of the card
		$gar  = fika_xm_mail_img( 'garland' );
		$cd   = fika_xm_mail_countdown();
		$top  = ( $gar ? '<tr><td align="center" style="padding:14px 0 0;line-height:0;font-size:0;text-align:center;"><img src="' . esc_url( $gar ) . '" width="600" height="160" alt="" style="display:block;width:100%;max-width:600px;height:auto;border:0;outline:none;margin:0 auto;"></td></tr>' : '' )
			. ( '' !== $cd ? '<tr><td align="center" style="padding:' . ( $gar ? '2px' : '26px' ) . ' 24px 0;text-align:center;"><span style="display:inline-block;background:#fbf4e8;border:1px solid #ecdcc4;border-radius:999px;padding:7px 16px;font-family:Outfit,\'Helvetica Neue\',Helvetica,Arial,sans-serif;font-weight:600;font-size:12px;line-height:1.3;letter-spacing:.1em;text-transform:uppercase;color:' . $red . ';">' . esc_html( $cd ) . '</span></td></tr>' : '' );
		if ( '' !== $top ) {
			$n    = 0;
			$html = preg_replace( '#(<tr>\s*<td id="header_wrapper"[^>]*?)padding:\s*38px 40px 0#', fika_xm_mail_lit( $top ) . '$1padding: 18px 40px 0', $html, 1, $n );
			if ( ! $n ) {
				$html = preg_replace( '#(<tr>\s*<td id="header_wrapper")#', fika_xm_mail_lit( $top ) . '$1', $html, 1 );
			}
		}
		// a few headings say Christmas
		$heads = array( 'order' => 'Your Christmas sweets are confirmed', 'bag' => 'Your bag is waiting under the tree' );
		if ( isset( $heads[ $kind ] ) ) {
			$html = preg_replace( '#(<h1\b[^>]*>)\s*(?:Thank you for your order!?|Your bag is waiting)\s*(</h1>)#i', '${1}' . fika_xm_mail_lit( esc_html( $heads[ $kind ] ) ) . '${2}', $html, 1 );
		}
		// the story and the offer
		list( $story, $offer, $pre ) = fika_xm_mail_plan( $kind, $html, $order );
		$block = '';
		if ( $story && ( $s = fika_xm_mail_story( $story ) ) ) {
			$block .= fika_xm_mail_card( $s[0], 'A Swedish Christmas', $s[1], $s[2] );
		}
		if ( $offer ) {
			$block .= fika_xm_mail_offer( $offer );
		}
		if ( '' !== $block ) {
			$html = fika_xm_mail_insert_body( $html, $block );
		}
		// a hidden inbox preview line where the email has none
		if ( $pre && false === strpos( $html, 'class="fika-pre"' ) ) {
			$html = preg_replace( '#(<body\b[^>]*>)#i', '$1<div class="fika-pre" style="display:none;font-size:1px;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;mso-hide:all;">' . fika_xm_mail_lit( esc_html( $pre ) ) . str_repeat( '&#847;&zwnj;&nbsp;', 40 ) . '</div>', $html, 1 );
		}
		// "God Jul" above the footer
		$html = preg_replace( '#(<tr>\s*<td[^>]*>\s*<img[^>]*(?:fika-xm-email/foot-top-[0-9a-f]+|fika-email-foot-top)\.png)#i', fika_xm_mail_lit( fika_xm_mail_signoff( $kind ) ) . '$1', $html, 1 );
		return $html;
	}
	// a Christmas picture's address, written to uploads/fika-xm-email/ the first time it is needed; '' if it cannot be
	function fika_xm_mail_img( $name ) {
		static $imgs = null;
		if ( null === $imgs ) {
			$imgs = json_decode( fika_xm_mail_imgs(), true );
		}
		if ( empty( $imgs[ $name ] ) ) {
			return '';
		}
		$up = wp_upload_dir( null, false );
		if ( ! empty( $up['error'] ) ) {
			return '';
		}
		$file = $name . '-' . substr( md5( $imgs[ $name ] ), 0, 8 ) . '.png'; // a new name when the picture changes
		$path = trailingslashit( $up['basedir'] ) . 'fika-xm-email/' . $file;
		if ( ! file_exists( $path ) ) {
			if ( ! wp_mkdir_p( dirname( $path ) ) || ! file_put_contents( $path, base64_decode( $imgs[ $name ] ) ) ) {
				return '';
			}
		}
		return trailingslashit( $up['baseurl'] ) . 'fika-xm-email/' . $file;
	}
	// Christmas subjects (no emoji): the order confirmation, the bag reminder, the arrival emails, the win-back emails
	// and a gift card's email to the person it is for; codes, passwords and notes keep theirs
	function fika_xm_mail_subject( $subject ) {
		$subject = (string) $subject;
		if ( preg_match( '/password|code|confirm your email|note about/i', $subject ) ) {
			return $subject;
		}
		$new_year = fika_xm_mail_new_year();
		$rules    = array(
			'/^Your Fika order #(\S+) is confirmed$/u'                     => 'Your Christmas sweets are confirmed, order #$1',
			'/^Your Fika bag is waiting$/u'                                => 'Your Fika bag is waiting under the tree',
			'/^Your Fika sweets have arrived$/u'                           => 'Your Christmas sweets have arrived',
			'/^(.+?), we hope your sweets made you smile\s*\S*$/u'         => '$1, we hope your Christmas sweets made you smile',
			'/^We hope your sweets made you smile\s*\S*$/u'                => 'We hope your Christmas sweets made you smile',
			'/^It.s been a while, (.+?)! A few sweets picked for you$/u'   => $new_year ? '$1, we saved you a seat at the New Year table' : '$1, we saved you a seat at the Christmas table',
			'/^It.s been a while! A few sweets picked for you$/u'          => $new_year ? 'We saved you a seat at the New Year table' : 'We saved you a seat at the Christmas table',
			'/^(.+?), we owe you (\S+)\s*\S*$/u'                           => '$1, there is $2 under the tree for you',
			'/^We owe you (\S+)\s*\S*$/u'                                  => 'There is $1 under the tree for you',
			'/^(.+) sent you a Fika gift card$/u'                          => '$1 sent you a Christmas present',
		);
		foreach ( $rules as $re => $to ) {
			if ( preg_match( $re, $subject ) ) {
				return preg_replace( $re, $to, $subject, 1 );
			}
		}
		return $subject;
	}
}

// which email is being made: WooCommerce asks for its styles (with the email) just before the finished HTML
add_filter( 'woocommerce_email_styles', function ( $css, $email = null ) {
	$GLOBALS['fika_xm_mail_cust']  = fika_xm_mail_on() && ( ! is_object( $email ) || empty( $email->id ) || ( method_exists( $email, 'is_customer_email' ) && $email->is_customer_email() ) );
	$GLOBALS['fika_xm_mail_order'] = is_object( $email ) && isset( $email->object ) && $email->object instanceof WC_Order ? $email->object : null;
	return $css;
}, 99, 2 );
add_filter( 'woocommerce_mail_content', function ( $html ) {
	if ( empty( $GLOBALS['fika_xm_mail_cust'] ) ) {
		return $html;
	}
	$GLOBALS['fika_xm_mail_cust'] = false;
	$order = isset( $GLOBALS['fika_xm_mail_order'] ) ? $GLOBALS['fika_xm_mail_order'] : null;
	$GLOBALS['fika_xm_mail_order'] = null;
	return fika_xm_mail_html( $html, $order );
}, 30 );
add_filter( 'woocommerce_mail_callback_params', function ( $p, $email = null ) {
	if ( ! fika_xm_mail_on() || ( is_object( $email ) && ! empty( $email->id ) && method_exists( $email, 'is_customer_email' ) && ! $email->is_customer_email() ) ) {
		return $p;
	}
	if ( isset( $p[1] ) ) {
		$p[1] = fika_xm_mail_subject( $p[1] );
	}
	return $p;
}, 30, 2 );

// ---------- the shop admin's look at any customer email, Christmas or as today (made, never sent or saved) ----------
// GET /wp-json/fika/v1/xm-email?mail=processing|note|invoice|completed|reset|fu|wb1|wb2|bag|club|dice|giftcard
//   &xmas=1 (Christmas look) or 0 (as today), &date=2026-12-24 (the day it is sent, for the countdown)
//   dice: &result=win|lose; processing: &dice=lose (an order whose roll was not a 6); giftcard: &send=mail|me|confirmed
//   and &amount=. Orders are made in memory with sample details (sara@example.com) and never saved. Emails that are
//   only ever sent by a "send" function (the Fika Club code) are caught before they leave: WooCommerce is handed a
//   mail function that keeps the email instead of sending it, so wp_mail is never called.
add_action( 'rest_api_init', function () {
	register_rest_route( 'fika/v1', '/xm-email', array(
		'methods'             => 'GET',
		'permission_callback' => function () {
			return current_user_can( 'manage_woocommerce' );
		},
		'callback'            => function ( $req ) {
			try {
				$GLOBALS['fika_xm_mail_force'] = (bool) $req->get_param( 'xmas' );
				if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $req->get_param( 'date' ) ) ) {
					$GLOBALS['fika_xm_mail_date'] = (string) $req->get_param( 'date' );
				}
				$mail  = (string) $req->get_param( 'mail' );
				$out   = function ( $subject, $html, $email = null ) {
					$p = apply_filters( 'woocommerce_mail_callback_params', array( 'sara@example.com', $subject, $html, '', array() ), $email ? $email : new WC_Email() );
					return new WP_REST_Response( array( 'subject' => $p[1], 'html' => $p[2] ) );
				};
				$inner = function ( $route, $params ) {
					$r = new WP_REST_Request( 'GET', $route );
					foreach ( $params as $k => $v ) {
						$r->set_param( $k, $v );
					}
					$res = rest_do_request( $r );
					return $res->get_data();
				};
				// the existing previews (they already take xmas)
				if ( 'dice' === $mail ) {
					$d = $inner( '/fika/v1/dice-email', array( 'result' => $req->get_param( 'result' ) ? $req->get_param( 'result' ) : 'win', 'xmas' => $req->get_param( 'xmas' ) ) );
					return new WP_REST_Response( $d );
				}
				if ( 'giftcard' === $mail ) {
					$prm = array( 'xmas' => $req->get_param( 'xmas' ), 'amount' => $req->get_param( 'amount' ) );
					if ( 'confirmed' === $req->get_param( 'send' ) ) {
						$prm['mail'] = 'confirmed';
					} else {
						$prm['send'] = $req->get_param( 'send' ) ? $req->get_param( 'send' ) : 'mail';
					}
					$d = $inner( '/fika/v1/giftcard-email', $prm );
					return is_array( $d ) && isset( $d['html'] ) ? $out( $d['subject'], $d['html'] ) : new WP_REST_Response( $d );
				}
				if ( 'wb1' === $mail || 'wb2' === $mail ) {
					$d = $inner( '/fika/v1/winback-preview', array( 'n' => 'wb2' === $mail ? '2' : '1' ) );
					return $out( $d['subject'], $d['html'] );
				}
				if ( 'bag' === $mail ) {
					$d = $inner( '/fika/v1/saved-bags/sample', array( 'hw' => '0' ) );
					return $out( $d['subject'], $d['html'] );
				}
				if ( 'club' === $mail && function_exists( 'fika_club_send_code' ) ) {
					// caught before it leaves (see above): the last word on the mail function is ours
					$kept = null;
					$keep = function () use ( &$kept ) {
						return function () use ( &$kept ) {
							$kept = func_get_args();
							return true;
						};
					};
					add_filter( 'woocommerce_mail_callback', $keep, PHP_INT_MAX );
					fika_club_send_code( 'sara@example.com', '4821' );
					remove_filter( 'woocommerce_mail_callback', $keep, PHP_INT_MAX );
					return new WP_REST_Response( $kept ? array( 'subject' => $kept[1], 'html' => $kept[2] ) : array( 'error' => 'not made' ) );
				}
				// a sample order in memory: three loose candies in stock and a Ready Mix bag, delivery inside Beirut
				$o = new WC_Order();
				$o->set_billing_first_name( 'Sara' );
				$o->set_billing_last_name( 'Haddad' );
				$o->set_billing_email( 'sara@example.com' );
				$o->set_billing_phone( '+961 70 123 456' );
				foreach ( array( 'billing', 'shipping' ) as $t ) {
					$o->{'set_' . $t . '_first_name'}( 'Sara' );
					$o->{'set_' . $t . '_last_name'}( 'Haddad' );
					$o->{'set_' . $t . '_country'}( 'LB' );
					$o->{'set_' . $t . '_state'}( 'BA' );
					$o->{'set_' . $t . '_city'}( 'Beirut' );
					$o->{'set_' . $t . '_address_1'}( 'Mar Mikhael, Armenia Street, Building 12' );
				}
				$o->set_payment_method( 'cod' );
				$o->set_payment_method_title( 'Cash on delivery' );
				$candy = 0.0;
				$n     = 0;
				foreach ( wc_get_products( array( 'status' => 'publish', 'limit' => 40, 'return' => 'ids', 'stock_status' => 'instock', 'orderby' => 'date', 'order' => 'DESC' ) ) as $pid ) {
					$pr = wc_get_product( $pid );
					if ( ! $pr || $pr->is_virtual() || 'fika-gift-card' === $pr->get_sku() || has_term( 'ready-mix', 'product_cat', $pid ) || $pr->is_type( 'variable' ) ) {
						continue;
					}
					$qty = array( 2, 3, 2 )[ $n ];
					$it  = new WC_Order_Item_Product();
					$it->set_product( $pr );
					$it->set_quantity( $qty );
					$it->set_subtotal( 2.8 * $qty );
					$it->set_total( 2.8 * $qty );
					$it->add_meta_data( 'Weight', ( 100 * $qty ) . ' g' );
					$o->add_item( $it );
					$candy += 2.8 * $qty;
					if ( 3 === ++$n ) {
						break;
					}
				}
				$ship = new WC_Order_Item_Shipping();
				$ship->set_method_title( 'Inside Beirut' );
				$ship->set_method_id( 'flat_rate' );
				$ship->set_total( 5 );
				$o->add_item( $ship );
				if ( 'lose' === $req->get_param( 'dice' ) ) {
					$o->update_meta_data( '_fika_dice', array( 'a' => 3, 'b' => 5, 'win' => false, 'off' => 0, 'at' => time() ) );
				}
				$o->update_meta_data( '_fika_order_number', '1807' ); // the shop's order number (fika-imported-orders.php); never saved
				$o->set_shipping_total( 5 );
				$o->set_total( round( $candy + 5, 2 ) );
				$o->set_customer_note( 'Please call when you are downstairs.' );
				$o->set_date_created( time() );
				$mails = WC()->mailer()->get_emails();
				$cls   = array(
					'processing' => 'WC_Email_Customer_Processing_Order', 'note' => 'WC_Email_Customer_Note', 'invoice' => 'WC_Email_Customer_Invoice',
					'completed'  => 'WC_Email_Customer_Completed_Order', 'reset' => 'WC_Email_Customer_Reset_Password',
				);
				if ( 'fu' === $mail && function_exists( 'fika_fu_email' ) ) {
					$o->set_status( 'completed' );
					list( $subj, $html ) = fika_fu_email( $o );
					$e = new WC_Email();
					return $out( $subj, apply_filters( 'woocommerce_mail_content', $e->style_inline( $html ) ) );
				}
				if ( ! isset( $cls[ $mail ], $mails[ $cls[ $mail ] ] ) ) {
					return new WP_REST_Response( array( 'error' => 'unknown mail' ), 400 );
				}
				$m = $mails[ $cls[ $mail ] ];
				if ( 'reset' === $mail ) {
					$m->object     = new WP_User();
					$m->user_id    = 0;
					$m->user_login = 'sara';
					$m->reset_key  = 'SAMPLE';
					$m->recipient  = 'sara@example.com';
				} else {
					$o->set_status( 'completed' === $mail ? 'completed' : 'processing' );
					$m->object    = $o;
					$m->recipient = 'sara@example.com';
					$m->placeholders['{order_date}']   = wc_format_datetime( new WC_DateTime() );
					$m->placeholders['{order_number}'] = '1807';
					if ( 'note' === $mail ) {
						$m->customer_note = 'Your sweets leave with the driver this afternoon. Please keep your phone close.';
					}
				}
				$html = apply_filters( 'woocommerce_mail_content', $m->style_inline( $m->get_content_html() ) );
				$res  = $out( $m->get_subject(), $html, $m );
				$res->data['enabled'] = $m->is_enabled();
				return $res;
			} catch ( Throwable $e ) {
				return new WP_REST_Response( array( 'error' => $e->getMessage() . ' @' . basename( $e->getFile() ) . ':' . $e->getLine() ), 500 );
			}
		},
	) );
} );

// the Christmas email pictures (PNG, base64), added by build-christmas.py
if ( ! function_exists( 'fika_xm_mail_imgs' ) ) {
	function fika_xm_mail_imgs() {
		return <<<'FIKA_XM_IMGS'
%IMGS%
FIKA_XM_IMGS;
	}
}
