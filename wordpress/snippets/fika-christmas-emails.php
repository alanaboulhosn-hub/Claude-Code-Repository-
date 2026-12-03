<?php
// ---------- Christmas emails (part of the Christmas look; build-christmas.py appends this to fika-christmas.php) ----------
// Only while the Christmas look is switched ON for everyone (option fika_xm_on; the private preview link does not
// count), and only for emails to customers: shop emails (new order, cancelled, failed, payment method) stay as they
// are. Nothing about when or to whom an email goes changes: only its look and, for a few, the subject line.
// - Colours as on the Christmas website: the Fika blue becomes pine green (text) and Christmas red (buttons, headings,
//   coloured panels), pink becomes warm cream, navy text warm ink.
// - Pictures: the red logo with the Santa hat, the pine-green footer and red headings, same sizes as the normal ones
//   (made by wordpress/email-assets/christmas/make-xm-images.py and hat-logo.js). They travel inside this snippet
//   and are written to uploads/fika-xm-email/ the first time a Christmas email needs them, so nothing is added to the
//   site while the look is off. A picture that cannot be written stays the normal one.
// - A "God Jul!" line at the end of every customer email, above the footer.
// - Subjects: a 🎄 on the order confirmation, the bag reminder, Email 0 and the win-back emails (the 🍬 becomes 🎄).

if ( ! function_exists( 'fika_xm_mail_on' ) ) {
	function fika_xm_mail_on() {
		return (bool) get_option( 'fika_xm_on' ) || ! empty( $GLOBALS['fika_xm_mail_force'] );
	}
	// the Christmas colours and pictures for an email's finished HTML (after WooCommerce has inlined its styles)
	function fika_xm_mail_html( $html ) {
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
		// the Christmas pictures (same sizes as the normal ones)
		$html = preg_replace_callback( '#https?://[^"\'\s()]*?/wp-content/uploads/2026/10/fika-email-(logo|foot-(?:top|bottom|wa|mail|ig)|h-[a-z-]+|r-[a-z0-9-]+)\.png#', function ( $m ) {
			$url = fika_xm_mail_img( $m[1] );
			return $url ? $url : $m[0];
		}, $html );
		// "God Jul!" above the footer
		$jul = '<tr><td align="center" bgcolor="#ffffff" style="background:#ffffff;padding:6px 24px 26px;text-align:center;">'
			. '<div style="font-family:\'Fanwood Text\',Georgia,\'Times New Roman\',serif;font-variant:small-caps;font-size:26px;line-height:1.2;color:' . $red . ';">God Jul!</div>'
			. '<div style="font-family:Outfit,\'Helvetica Neue\',Helvetica,Arial,sans-serif;font-size:14px;line-height:1.5;color:#7a6656;margin-top:2px;">Merry Christmas from all of us at Fika &#127876;</div>'
			. '</td></tr>';
		$html = preg_replace( '#(<tr>\s*<td[^>]*>\s*<img[^>]*(?:fika-xm-email/foot-top-[0-9a-f]+|fika-email-foot-top)\.png)#i', $jul . '$1', $html, 1 );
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
	function fika_xm_mail_subject( $subject ) {
		$subject = (string) $subject;
		if ( false !== strpos( $subject, '🎄' ) || preg_match( '/password|code|confirm your email|note about/i', $subject ) ) {
			return $subject;
		}
		if ( 'Your Fika bag is waiting' === $subject ) {
			return 'Your Fika bag is waiting under the tree 🎄';
		}
		if ( false !== strpos( $subject, '🍬' ) ) {
			return str_replace( '🍬', '🎄', $subject );
		}
		if ( preg_match( '/is confirmed$|It.s been a while/u', $subject ) ) {
			return $subject . ' 🎄';
		}
		return $subject;
	}
}

// which email is being made: WooCommerce asks for its styles (with the email) just before the finished HTML
add_filter( 'woocommerce_email_styles', function ( $css, $email = null ) {
	$GLOBALS['fika_xm_mail_cust'] = fika_xm_mail_on() && ( ! is_object( $email ) || empty( $email->id ) || ( method_exists( $email, 'is_customer_email' ) && $email->is_customer_email() ) );
	return $css;
}, 99, 2 );
add_filter( 'woocommerce_mail_content', function ( $html ) {
	if ( empty( $GLOBALS['fika_xm_mail_cust'] ) ) {
		return $html;
	}
	$GLOBALS['fika_xm_mail_cust'] = false;
	return fika_xm_mail_html( $html );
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

// the Christmas email pictures (PNG, base64), added by build-christmas.py
if ( ! function_exists( 'fika_xm_mail_imgs' ) ) {
	function fika_xm_mail_imgs() {
		return <<<'FIKA_XM_IMGS'
%IMGS%
FIKA_XM_IMGS;
	}
}
