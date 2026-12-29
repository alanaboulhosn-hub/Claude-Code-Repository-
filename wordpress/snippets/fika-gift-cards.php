<?php
/**
 * Fika: gift cards in Fika's normal look, all year (owner, 29 Dec 2026: "create a normal, nonchristma version of it").
 * - INSTALLED OFF: customers see nothing (swedishfikalb.com/gift-cards/ stays "page not found", no link in the menu).
 *   Private preview: /gift-cards/?fika_gc_preview=<FIKA_GC_KEY> shows it to whoever opens that link, nobody else; links on
 *   the page keep the key and these pages are never cached. WooCommerce > Fika gift cards: Preview only / On for everyone.
 * - Any amount from $5 to $250, valid 3 months, paid in advance with Whish Money to 79 411 565 (owner). The page turns
 *   with the amount: blue, pink from $50, gold from $100. A bag holds either candy or gift cards, never both: candy is
 *   paid in cash at the door, a gift card before it is sent (the candy bag in the shopper's browser stays as it is).
 * - After "Place order" the buyer lands on their own pay page (/gift-cards/?pay=<order>&key=<its private key>): number,
 *   amount and note to copy, "I have sent it" (one email to the owner, and the order is no longer cancelled by itself),
 *   then the code once it is paid. Not paid and not told after 24 hours: cancelled, nothing sent.
 * - THE OWNER CONFIRMS THE PAYMENT: WooCommerce > Fika gift cards > "Payment arrived" (or the order to Processing or
 *   Completed by hand). Each card is then made once: its line is marked BEFORE the code is made and the email goes out,
 *   so a card is never made or emailed twice (a failed email is noted on the order, not retried). Nothing goes to RT.
 * - A card is a WooCommerce coupon (FIKA-XXXX-XXXX). It pays candy first, then delivery (a negative fee); what is not
 *   spent stays on it. What each order took from which card is kept on the order (_fika_gc_spent) and corrected by
 *   itself when the order is changed, cancelled or refunded (fika_gc_settle). If the order that BOUGHT a card is
 *   cancelled or refunded, the card stops working.
 * - It goes together with Fika Club rewards and other codes (it is money, not a discount), it cannot buy a gift card,
 *   and no code lowers the price of one.
 * - Meta counts a gift card order once it is paid, not when it is placed.
 * - The app: GET /fika/v1/app/season says whether gift cards are on; cart/extensions "fika-giftcard" adds one.
 * - At Christmas the same shop shows in the Christmas look (fika-christmas-giftcards.php, part of snippet 346).
 * Built from wordpress/snippets/gift-cards/ by build-gift-cards.py (edit those, rebuild).
 * Installed with the Code Snippets plugin. Source: wordpress/snippets/fika-gift-cards.php
 */

if ( ! defined( 'FIKA_GC_VERSION' ) ) {
	define( 'FIKA_GC_VERSION', 'ebac41a1d4' );
	define( 'FIKA_GC_KEY', '9d3f61b2ae' );
	define( 'FIKA_GC_SKU', 'fika-gift-card' );
	define( 'FIKA_GC_MIN', 5 );
	define( 'FIKA_GC_MAX', 250 );
	define( 'FIKA_GC_PICKS', array( 10, 25, 50, 100 ) );
	define( 'FIKA_GC_MONTHS', 3 );
	define( 'FIKA_GC_WHISH', '79 411 565' );
	define( 'FIKA_GC_HOLD_HOURS', 24 );
	define( 'FIKA_GC_FRAME', 257 ); // the page is drawn in About us's place, with its own content
	define( 'FIKA_GC_FILES', '/wp-content/uploads/2026/12/fika-gift-card-' );
	define( 'FIKA_GC_ART', FIKA_GC_FILES . 'candies.webp' );
	define( 'FIKA_GC_LOGO', '<svg class="fgc-logo" viewBox="0 0 896 445" role="img" aria-label="Fika"><path fill="currentColor" fill-rule="evenodd" d="M 83.5 9.7 C 80.2 10.5 73.9 12 69.5 13 C 45.6 18.8 30.4 35.3 22.6 64 C 17.6 82.4 16.8 94.3 16 162 C 14.9 246 12.4 319.8 10.2 331 C 8.3 341.1 7.3 367.5 8.9 369.4 C 9.5 370.1 10.9 374.9 12 380 C 16.4 400.8 26.7 414.6 47.5 427.8 C 51.9 430.6 56.6 433.8 58.1 434.9 C 62 437.9 80.6 438 84.1 435 C 85.4 433.9 88.5 431.5 91 429.7 C 108.5 416.8 120.3 378.1 124.5 319.6 C 125.5 305.9 125.4 306 140.2 308.6 C 179.6 315.4 208.1 294.1 217 251.1 C 225.7 209.4 209.2 187.3 166.5 183 C 153.5 181.7 136 179.1 131.9 177.9 C 111.7 172.1 109.1 151.3 126.7 136.7 C 133.3 131.3 150.5 129.2 171.3 131.4 C 252.5 139.7 296.4 123.6 296.2 85.4 C 296.1 53.7 274.4 31.2 233.5 20.4 C 213.3 15.1 194.2 12.9 155 11.5 C 132.7 10.7 119.7 9.9 118.3 9.1 C 115.2 7.5 91 7.8 83.5 9.7 M 349 89.1 C 321.4 93.5 297.9 129.2 305.8 154.8 C 314.5 182.5 338.5 189.5 365.2 172.1 C 387.2 157.6 395.7 137.4 391.5 109.6 C 389.6 96.9 367.5 86.3 349 89.1 M 748.5 137.7 C 722 143.8 705.1 157.7 693.8 182.5 C 685.4 201.2 657.9 291.7 649.4 329 C 648.7 332 647 338.7 645.5 344 C 636 377.2 633.9 393.8 637.5 408.8 C 640.1 419.9 648.5 429 659.3 432.5 C 662.1 433.4 665.2 434.8 666 435.6 C 667.8 437.1 695 437.6 695 436.1 C 695 435.6 697.2 434.1 699.9 432.6 C 710.6 426.7 715.1 418.8 719.4 397.3 C 726.8 361.1 728 360.2 764.9 361.3 C 806.4 362.5 807.2 363 817 392.9 C 824.4 415.7 830.1 424.3 841.2 429.5 C 854.7 435.8 875.3 425.9 883.8 409.2 C 885 406.9 886.4 404.8 886.9 404.5 C 888.5 403.5 888.2 388.3 886.5 385.7 C 885.7 384.4 883.7 379.4 882.1 374.5 C 880.5 369.5 873.3 349 866.1 329 C 859 308.9 850.6 285.3 847.5 276.5 C 844.4 267.7 841 258.2 840 255.5 C 835.9 244.7 824 210.9 824 210.1 C 824 209.7 821.9 203.1 819.4 195.5 C 805.2 152.3 789.5 136.7 760.6 137.1 C 755 137.1 749.6 137.4 748.5 137.7 M 441.4 144.9 C 430.9 146.5 422.4 152.9 417.5 162.7 C 412.1 173.5 411.8 177 410.9 248.5 C 410.4 292.8 409.7 317.6 408.9 324 C 406.8 339 407 379.3 409.3 391 C 418.4 439.3 461.4 436 472.1 386.1 C 474.3 375.8 474.3 375.8 472.6 355.1 C 468.7 309.8 471.3 305.5 483.4 337.6 C 503.4 390.8 521 419.8 540.2 431.7 C 543.3 433.6 546 435.6 546 436.1 C 546 436.6 551.6 437 558.5 437 C 565.6 437 571 436.5 571 436 C 571 435.5 574.1 433.4 578 431.4 C 604.1 417.6 607.6 391.7 588.5 352.5 C 577.2 329.2 556 301.6 537.7 286.3 C 527.7 278 528 276.9 541.7 268.6 C 547.6 265.1 554.9 260.9 558 259.4 C 600.9 238 627.3 206.8 620.5 185.8 C 609.5 151.4 563.1 170.9 491.8 239.8 C 473.2 257.8 472.2 257.5 476 235.5 C 479.5 214.8 479.6 181 476.1 170 C 469.5 148.8 460 142 441.4 144.9 M 338.8 195.3 C 330.6 197.6 323.2 204.8 318.8 215 C 313.6 226.8 311.4 241.3 307.9 289.5 C 307.4 296.1 306.5 306 305.8 311.5 C 303.6 329.1 304.1 374.3 306.6 388 C 310.7 409.7 318.6 424.3 330.5 431.7 C 332.7 433.1 334.8 434.9 335.3 435.6 C 336.5 437.7 354.3 437.5 356 435.4 C 356.7 434.5 359 433 361 431.9 C 374.4 425.1 379.5 410.9 387.5 358 C 388.3 352.7 389.2 347.8 389.4 347 C 390.5 343.5 393.9 301.6 393.9 292 C 393.9 261.7 386.6 228.8 376.4 213.4 C 367.2 199.5 351.2 191.8 338.8 195.3 M 762.5 270.2 C 760.2 273.4 754.8 291.6 755.1 294.8 C 755.4 297.4 755.6 297.4 761.6 297.3 C 774 296.9 775.6 294.4 771.4 281.7 C 766.8 267.7 765.4 266 762.5 270.2"/></svg>' );
	define( 'FIKA_GC_CSS', <<<'FIKA_GC_CSS'
.fgc-in :where(h1, h2, p, dl, dd, fieldset, legend) { margin: 0; padding: 0; }
.fgc-cw { position: relative; container-type: inline-size; }
.fgc-card { --bg: #004aad; --ink: #fff; --soft: #cfe0fa; --big: #fcd34d; --logo: #fff;
position: relative; z-index: 1; overflow: hidden; isolation: isolate; aspect-ratio: 1.586; border-radius: 16px; border-radius: 4.4cqw; background: var(--bg); color: var(--ink);
box-shadow: 0 1px 3px rgba(0, 32, 84, .18), 0 26px 40px -24px rgba(0, 32, 84, .55); transition: background-color .45s ease; }
.fgc-card.is-pink { --bg: #f9bfd5; --ink: #12357a; --soft: #2b5596; --big: #004aad; --logo: #004aad; }
.fgc-card.is-gold { --bg: #fcd34d; --ink: #12357a; --soft: #37547f; --big: #004aad; --logo: #004aad; }
.fgc-card::before { content: ""; position: absolute; inset: 0; opacity: .5; mix-blend-mode: soft-light; pointer-events: none;
background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='220' height='220'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.8' numOctaves='3' stitchTiles='stitch'/%3E%3CfeColorMatrix type='saturate' values='0'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E"); }
.fgc-card .fgc-art { position: absolute; inset: 0; display: block; width: 100%; height: 100%; max-width: none; margin: 0; border-radius: 0; pointer-events: none; }
.fgc-logo { position: absolute; left: 6.6%; top: 9.6%; width: 25%; height: auto; color: var(--logo); transition: color .45s ease; }
.fgc-face { position: absolute; left: 6.6%; bottom: 8.4%; width: 45.5%; display: grid; font-family: 'Outfit', 'Open Sans', Arial, sans-serif; text-align: left; }
.fgc-face > * { display: block; min-width: 0; margin: 0; transition: color .45s ease; }
.fgc-k { font-weight: 500; font-size: 11px; font-size: max(10.5px, 2.75cqw); line-height: 1.2; letter-spacing: .16em; text-transform: uppercase; color: var(--soft); }
.fgc-v { font-family: 'Bebas Neue', Impact, sans-serif; font-weight: 400; font-size: 58px; font-size: 17.5cqw; line-height: 1; letter-spacing: .005em; color: var(--big); }
.fgc-v.is-long { font-size: 48px; font-size: 14.2cqw; line-height: 1.2; }
.fgc-n { overflow: hidden; white-space: nowrap; text-overflow: ellipsis; font-weight: 400; font-size: 15px; font-size: 4.3cqw; line-height: 1.34; color: var(--soft); }
.fgc-n.is-long { font-size: 13px; font-size: 3.55cqw; line-height: 1.62; }
.fgc-n b { font-weight: 600; color: var(--ink); }
.fgc-slip { position: relative; z-index: 0; width: 88%; margin: -16px auto 0; padding: 32px 20px 16px; border-radius: 0 0 16px 16px; background: #fff; color: #1b2a4a; text-align: center; text-wrap: balance; overflow-wrap: anywhere;
font-family: 'Fanwood Text', Georgia, serif; font-style: italic; font-size: 20px; line-height: 1.4; box-shadow: 0 16px 30px -20px rgba(0, 32, 84, .5); }
.fgc-slip:empty { display: none; }
@media (max-width: 959px) { [data-fgc-live] .fgc-slip { display: none; } } 
.fgc-more { display: grid; gap: 22px; }
#shop, #rmPage { display: none !important; } 
body .fika-hero.fgc-hero { display: block; min-height: 0; overflow: visible; clip-path: none; background: #fdeaf2; color: #1b2a4a; }
.fgc-in { max-width: 1160px; margin: 0 auto; padding: 124px 20px 52px; display: grid; grid-template-columns: minmax(0, 1fr); gap: 24px; font: 400 16px/1.5 'Outfit', 'Open Sans', Arial, sans-serif; }
.fgc-top { text-align: center; }
.fgc-h1 { font-family: 'NF Le Petit Cochon', cursive; font-variant: small-caps; font-weight: 400; font-size: clamp(40px, 4.6vw, 72px); line-height: 1.08; color: #004aad; text-wrap: balance; }
.fgc-in .fgc-lead { margin: 10px auto 0; max-width: 33em; font-family: 'Fanwood Text', Georgia, serif; font-variant: small-caps; font-size: 19px; line-height: 1.42; color: #1b2a4a; text-wrap: pretty; }
.fgc-left { display: contents; }
.fgc-show { width: 100%; max-width: 480px; margin: 0 auto; }
@media (min-width: 960px) {
.fgc-in { grid-template-columns: minmax(0, 1.12fr) minmax(0, 1fr); column-gap: clamp(48px, 5vw, 84px); align-items: start; padding: 178px max(40px, calc((100vw - 1320px) / 2 + 20px)) 96px; max-width: 1320px; }
.fgc-left { display: grid; gap: 30px; position: sticky; top: 132px; }
.fgc-top { text-align: left; }
.fgc-in .fgc-lead { margin: 16px 0 0; font-size: 22px; }
.fgc-show { max-width: 600px; margin: 0; }
.fgc-slip { font-size: 22px; }
}
.fgc-sheet { position: relative; padding: 24px 20px 22px; border-radius: 26px; background: #fff; box-shadow: 0 18px 44px -20px rgba(0, 74, 173, .28); }
@media (min-width: 600px) { .fgc-sheet { padding: 34px 34px 30px; border-radius: 30px; } }
.fgc-sheet fieldset { min-width: 0; border: 0; }
.fgc-sheet fieldset + fieldset { margin-top: 26px; }
.fgc-h { display: block; margin-bottom: 12px; font-family: 'Bebas Neue', Impact, sans-serif; font-weight: 400; font-size: 26px; line-height: 1.1; letter-spacing: .02em; color: #004aad; }
.fgc-l { display: block; margin: 0 0 6px; font-weight: 500; font-size: 15px; line-height: 1.3; color: #1b2a4a; }
.fgc-l small { font-weight: 400; font-size: 14px; color: #5a6a8e; }
.fgc-two { display: grid; gap: 14px; }
@media (min-width: 440px) { .fgc-two { grid-template-columns: 1fr 1fr; } }
.fgc-row { margin-top: 14px; }
.fgc-sheet .fgc-f { display: block; width: 100%; height: 52px; margin: 0; padding: 0 16px; box-sizing: border-box; border: 1.5px solid #cbd7ec; border-radius: 16px; background: #fff; color: #1b2a4a; box-shadow: none;
font: 400 16px/1.4 'Outfit', 'Open Sans', Arial, sans-serif; transition: border-color .15s, box-shadow .15s; -webkit-appearance: none; appearance: none; }
.fgc-sheet textarea.fgc-f { height: auto; min-height: 84px; padding: 13px 16px; resize: vertical; }
.fgc-sheet ::placeholder { color: #8492b1; opacity: 1; }
.fgc-sheet .fgc-f:focus { outline: none; border-color: #004aad; box-shadow: 0 0 0 3px rgba(0, 74, 173, .16); }
.fgc-sheet .fgc-f.is-bad { border-color: #c4183c; }
.fgc-hint { margin-top: 8px; font-size: 14px; line-height: 1.45; color: #5a6a8e; }
.fgc-err { margin-top: 8px; font-weight: 500; font-size: 15px; line-height: 1.4; color: #b3132f; }
.fgc-err:empty { display: none; }
.fgc-count { float: right; font-variant-numeric: tabular-nums; }
.fgc-opt { position: relative; display: block; cursor: pointer; }
.fgc-opt input { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; }
.fgc-opt span { box-sizing: border-box; border: 1.5px solid #cbd7ec; background: #fff; color: #004aad; transition: background .15s, border-color .15s, color .15s; }
.fgc-opt:hover span { border-color: #004aad; }
.fgc-opt input:focus-visible + span { box-shadow: 0 0 0 3px rgba(0, 74, 173, .28); }
.fgc-picks { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
.fgc-picks span { display: flex; align-items: center; justify-content: center; height: 54px; padding-top: 3px; border-radius: 999px; font-family: 'Bebas Neue', Impact, sans-serif; font-size: 25px; line-height: 1; letter-spacing: .02em; }
.fgc-picks input:checked + span { border-color: #004aad; background: #004aad; color: #fff; }
.fgc-own { position: relative; margin-top: 10px; }
.fgc-own b { position: absolute; left: 18px; top: 0; height: 52px; display: flex; align-items: center; font-weight: 500; font-size: 17px; color: #004aad; pointer-events: none; }
.fgc-sheet .fgc-own .fgc-f { padding-left: 36px; border-radius: 999px; }
.fgc-send { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.fgc-send span { display: block; height: 100%; padding: 13px 14px 12px; border-radius: 18px; }
.fgc-send span b { display: block; font-weight: 500; font-size: 16px; line-height: 1.25; }
.fgc-send span small { display: block; margin-top: 3px; font-size: 13.5px; line-height: 1.35; color: #5a6a8e; }
.fgc-send input:checked + span { border-color: #004aad; background: #eef4fd; box-shadow: inset 0 0 0 .5px #004aad; }
.fgc-go { display: flex; align-items: center; justify-content: center; width: 100%; min-height: 56px; margin: 24px 0 0; padding: 10px 24px; box-sizing: border-box; border: 0; border-radius: 999px; background: #004aad; color: #fff; text-decoration: none; cursor: pointer;
font: 600 15.5px/1.2 'Outfit', 'Open Sans', Arial, sans-serif; letter-spacing: .04em; text-transform: uppercase; transition: background .15s; }
.fgc-go:hover { background: #003a8a; color: #fff; }
.fgc-go:focus-visible, .fgc-copy:focus-visible, .fgc-sheet a:focus-visible, .fgc-x:focus-visible { outline: 3px solid #fcd34d; outline-offset: 2px; }
.fgc-go[disabled] { opacity: .65; cursor: default; }
.fgc-go.is-line { border: 2px solid #004aad; background: #fff; color: #004aad; }
.fgc-go.is-line:hover { background: #fdeaf2; }
.fgc-note { margin-top: 14px; text-align: center; font-size: 14.5px; line-height: 1.5; color: #5a6a8e; text-wrap: pretty; }
.fgc-bag { margin: 0 0 22px; padding: 6px 8px 6px 16px; border-radius: 18px; background: #fdeaf2; font-size: 15px; }
.fgc-bag[hidden] { display: none; }
.fgc-bag div { display: flex; align-items: center; gap: 10px; min-height: 44px; }
.fgc-bag div + div { border-top: 1px solid #f3cfde; }
.fgc-bag span { flex: 1; min-width: 0; overflow-wrap: anywhere; line-height: 1.35; }
.fgc-bag b { font-weight: 600; color: #004aad; }
.fgc-x { min-height: 44px; padding: 0 12px; border: 0; border-radius: 999px; background: none; color: #004aad; font: 500 15px/1 'Outfit', 'Open Sans', Arial, sans-serif; text-decoration: underline; text-underline-offset: 3px; cursor: pointer; }
.fgc-how .fgc-steps { display: grid; grid-template-columns: minmax(0, 1fr); gap: 22px; max-width: 480px; margin: 0 auto; padding: 0; list-style: none; counter-reset: fgc; }
.fgc-steps li { position: relative; min-height: 46px; padding: 0 0 0 64px; counter-increment: fgc; font-family: 'Fanwood Text', Georgia, serif; font-size: 19px; line-height: 1.5; color: #1b2a4a; }
.fgc-steps li::before { content: counter(fgc); position: absolute; left: 0; top: 0; width: 46px; height: 46px; padding-top: 2px; box-sizing: border-box; border-radius: 50%; background: #004aad; color: #fff; font: 400 26px/44px 'Bebas Neue', Impact, sans-serif; text-align: center; }
.fgc-steps b { display: block; font-family: 'Bebas Neue', Impact, sans-serif; font-weight: 400; font-size: 27px; line-height: 1.2; letter-spacing: .02em; color: #004aad; }
@media (min-width: 960px) {
.fgc-how .fgc-steps { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 30px; max-width: none; }
.fgc-steps li { padding: 62px 0 0; }
.fgc-steps b { margin-bottom: 4px; }
}
@media (max-width: 959px) { .fgc-payhero .fgc-show { order: 2; } } 
.fgc-pay { margin: 0; border-radius: 20px; background: #fdeaf2; padding: 4px 8px 4px 18px; }
.fgc-pay > div { display: flex; align-items: center; justify-content: space-between; gap: 12px; min-height: 68px; }
.fgc-pay > div + div { border-top: 1px solid #f3cfde; }
.fgc-pay dt { font-size: 14px; line-height: 1.3; color: #5a6a8e; }
.fgc-pay dd { font-weight: 600; font-size: 20px; line-height: 1.3; color: #004aad; overflow-wrap: anywhere; }
.fgc-copy { flex: none; min-width: 84px; min-height: 44px; padding: 0 16px; border: 0; border-radius: 999px; background: #fff; color: #004aad; font: 500 15px/1 'Outfit', 'Open Sans', Arial, sans-serif; cursor: pointer; box-shadow: 0 1px 4px rgba(0, 74, 173, .16); }
.fgc-copy.is-done { background: #004aad; color: #fff; }
.fgc-sheet .fgc-p { margin-top: 12px; font-size: 16.5px; line-height: 1.5; color: #1b2a4a; }
.fgc-sheet .fgc-p a { color: #004aad; font-weight: 500; text-underline-offset: 3px; }
.fgc-sheet .fgc-h2 { font-family: 'NF Le Petit Cochon', cursive; font-variant: small-caps; font-weight: 400; font-size: clamp(30px, 2.6vw, 40px); line-height: 1.12; color: #004aad; text-wrap: balance; }
.fgc-sheet .fgc-h2 + .fgc-p { margin-top: 8px; }
.fgc-sheet .fgc-h2 + .fgc-pay, .fgc-sheet .fgc-p + .fgc-pay { margin-top: 18px; }
.fgc-no { display: inline-block; margin-bottom: 10px; padding: 5px 13px 4px; border-radius: 999px; background: #fdeaf2; color: #004aad; font-weight: 500; font-size: 14px; line-height: 1.4; }
.fgc-fold { margin-top: 18px; }
.fgc-fold summary { display: inline-flex; align-items: center; min-height: 44px; color: #004aad; font-weight: 500; cursor: pointer; }
.fgc-fold .fgc-pay { margin-top: 6px; }
@media (prefers-reduced-motion: reduce) { .fgc-card, .fgc-card *, .fgc-sheet * { transition: none !important; } }
FIKA_GC_CSS
	);
	define( 'FIKA_GC_JS', <<<'FIKA_GC_JS'
/* Fika gift cards: the form on /gift-cards/ and the pay page (/gift-cards/?pay=...). FIKA_GC comes from the page. */
(function () {
	'use strict';
	var C = window.FIKA_GC || {};
	function all(sel, el) { return [].slice.call((el || document).querySelectorAll(sel)); }
	// the host's robot check can refuse a single request (403 with a web page): the shop never saw it, so it is sent again, twice at most
	function post(action, data, left) {
		var fd = new FormData();
		Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
		if (C.key) { fd.append('fika_gc_preview', C.key); }
		return fetch('/?wc-ajax=' + action, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) {
			if (r.status !== 403 || left === 0 || /json/.test(r.headers.get('content-type') || '')) { return r.json(); }
			return new Promise(function (ok) { setTimeout(ok, 1500); }).then(function () { return post(action, data, (left || 2) - 1); });
		});
	}

	/* ---------- copy buttons ---------- */
	document.addEventListener('click', function (e) {
		var b = e.target.closest && e.target.closest('.fgc-copy');
		if (!b) { return; }
		var t = b.getAttribute('data-copy'), was = b.getAttribute('data-was') || b.textContent;
		function done(ok) {
			b.setAttribute('data-was', was); b.textContent = ok ? 'Copied' : 'Press and hold'; b.classList.toggle('is-done', ok);
			clearTimeout(b._t); b._t = setTimeout(function () { b.textContent = was; b.classList.remove('is-done'); }, 1600);
		}
		function old() {
			var a = document.createElement('textarea'), ok = false;
			a.value = t; a.setAttribute('readonly', ''); a.style.cssText = 'position:fixed;left:0;top:0;opacity:0'; document.body.appendChild(a); a.select();
			try { ok = document.execCommand('copy'); } catch (x) {}
			a.parentNode.removeChild(a); done(ok);
		}
		if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(t).then(function () { done(true); }, old); } else { old(); }
	});

	/* ---------- the pay page: "I have sent it", and the page turns by itself once the shop has seen the payment ---------- */
	var pay = document.querySelector('[data-fgc-pay]');
	if (pay) {
		var P = { id: pay.getAttribute('data-id'), key: pay.getAttribute('data-key') }, state = pay.getAttribute('data-fgc-pay'), told = pay.querySelector('[data-fgc-told]');
		if (told) {
			told.addEventListener('click', function () {
				if (P.id === 'sample') { location.search = location.search.replace(/&as=\w*/, '') + '&as=told'; return; } // the private preview
				var was = told.textContent;
				told.disabled = true; told.textContent = 'One moment'; // the shop writes to the owner first: a few seconds
				post('fika_gc_told', P).then(function (r) { if (!r || !r.success) { throw 0; } location.reload(); }).catch(function () {
					told.disabled = false; told.textContent = was;
					var er = pay.querySelector('.fgc-err'); if (er) { er.textContent = 'That did not go through. Please try again.'; }
				});
			});
		}
		if ((state === 'wait' || state === 'told') && P.id !== 'sample') {
			var look = function () {
				if (document.hidden) { return; }
				post('fika_gc_state', P).then(function (r) { if (r && r.success && r.data.state !== state) { location.reload(); } }).catch(function () {});
			};
			setInterval(look, 45000);
			document.addEventListener('visibilitychange', look);
		}
		return;
	}

	/* ---------- the form ---------- */
	var f = document.getElementById('fgcForm');
	if (!f) { return; }
	var show = document.querySelector('[data-fgc-live]'), card = show.querySelector('.fgc-card'), own = f.elements.own, go = f.querySelector('.fgc-go'), goText = go.textContent;
	function o(k) { return document.querySelector('[data-o="' + k + '"]'); }
	function val(n) { return (f.elements[n].value || '').replace(/\s+/g, ' ').trim(); }
	function picked() { var p = f.querySelector('input[name=pick]:checked'); return p ? +p.value : 0; }
	function amount() {
		if (own.value.trim() === '') { return picked(); }
		var n = parseFloat(own.value.replace(',', '.').replace(/[^\d.]/g, ''));
		return isFinite(n) ? Math.round(n * 100) / 100 : 0;
	}
	function money(n) { return '$' + (Math.round(n) === n ? n : n.toFixed(2)); }
	function byMail() { return f.elements.send.value !== 'me'; }
	function draw() {
		var a = amount(), ok = a >= C.min && a <= C.max, v = o('v');
		card.classList.toggle('is-pink', ok && a >= 50 && a < 100);
		card.classList.toggle('is-gold', ok && a >= 100);
		if (ok) { v.textContent = money(a); v.classList.toggle('is-long', v.textContent.length > 4); }
		[['to', 'someone sweet'], ['from', 'you']].forEach(function (n) {
			var b = o(n[0]); b.textContent = val(n[0]) || n[1]; b.parentNode.classList.toggle('is-long', b.textContent.length > 14);
		});
		o('msg').textContent = val('msg');
		o('count').textContent = f.elements.msg.value.length + ' / 140';
		o('mail').hidden = !byMail();
	}
	function bad(name, text) {
		var el = f.elements[name], er = o('e-' + name);
		if (er) { er.textContent = text || ''; }
		if (el && el.classList) { el.classList.toggle('is-bad', !!text); el.setAttribute('aria-invalid', text ? 'true' : 'false'); }
		return !text;
	}
	function check(only) {
		var a = amount(), first = null, tests = [
			['own', a >= C.min && a <= C.max ? '' : 'Please choose an amount from $' + C.min + ' to $' + C.max + '.'],
			['to', val('to') ? '' : 'Please write their name.'],
			['from', val('from') ? '' : 'Please write your name.'],
			['email', !byMail() || /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(val('email')) ? '' : 'Please check their email address.']
		];
		tests.forEach(function (t) {
			if (only && t[0] !== only) { return; }
			if (!bad(t[0], t[1]) && !first) { first = f.elements[t[0]]; }
		});
		return first;
	}
	f.addEventListener('input', function (e) {
		if (e.target.name === 'own' && own.value.trim() !== '') { all('input[name=pick]', f).forEach(function (p) { p.checked = +p.value === amount(); }); }
		if (e.target.classList.contains('is-bad')) { check(e.target.name); }
		draw();
	});
	f.addEventListener('change', function (e) {
		if (e.target.name === 'pick') { own.value = ''; bad('own', ''); }
		if (e.target.name === 'send') { bad('email', ''); }
		if (e.target === own && own.value.trim() !== '') { check('own'); }
		draw();
	});
	f.addEventListener('submit', function (e) {
		e.preventDefault();
		if (go.disabled) { return; }
		var er = o('e-all'), first = check(); er.textContent = '';
		if (first) { first.focus({ preventScroll: true }); (first.closest('fieldset') || first).scrollIntoView({ block: 'center', behavior: 'smooth' }); return; }
		go.disabled = true; go.textContent = 'One moment…';
		post('fika_gc_add', { amount: amount(), to: val('to'), from: val('from'), msg: val('msg'), send: byMail() ? 'mail' : 'me', email: byMail() ? val('email') : '' }).then(function (r) {
			if (!r || !r.success) { throw new Error((r && r.data && r.data.msg) || ''); }
			location.href = r.data.checkout;
		}).catch(function (x) {
			er.textContent = (x && x.message && !/JSON|fetch|network|load/i.test(x.message)) ? x.message : 'The gift card could not be added. Please try again.';
			ready();
		});
	});
	function ready() { go.disabled = false; go.textContent = goText; }

	/* ---------- a gift card already in the bag (someone who came back to change something) ---------- */
	var bag = o('bag');
	function bagShow(list) {
		bag.innerHTML = '';
		list.forEach(function (g) {
			var row = document.createElement('div'), s = document.createElement('span'), b = document.createElement('b'), x = document.createElement('button');
			b.textContent = g.a + ' for ' + g.to; s.appendChild(document.createTextNode('In your bag: ')); s.appendChild(b);
			x.type = 'button'; x.className = 'fgc-x'; x.textContent = 'Remove'; x.setAttribute('aria-label', 'Remove the gift card for ' + g.to);
			x.addEventListener('click', function () { x.disabled = true; post('fika_gc_drop', { k: g.k }).then(function (r) { bagShow(r && r.success ? r.data : list); }).catch(function () { x.disabled = false; }); });
			row.appendChild(s); row.appendChild(x); bag.appendChild(row);
		});
		if (list.length) {
			var row = document.createElement('div'), a = document.createElement('a');
			row.className = 'fgc-bag-go'; a.href = C.checkout; a.textContent = 'Go to checkout'; row.appendChild(a); bag.appendChild(row);
		}
		bag.hidden = !list.length;
	}
	function bagLook() {
		if (!/(^|;\s*)woocommerce_items_in_cart=1/.test(document.cookie)) { bag.hidden = true; return; }
		post('fika_gc_bag', {}).then(function (r) { if (r && r.success) { bagShow(r.data); } }).catch(function () {});
	}
	window.addEventListener('pageshow', function () { ready(); draw(); bagLook(); });
	draw();
})();
FIKA_GC_JS
	);
}

if ( ! function_exists( 'fika_gc_product_id' ) ) {

	// =============================================== small helpers =====================================================
	function fika_gc_product_id() {
		static $id = null;
		if ( null === $id ) {
			$id = function_exists( 'wc_get_product_id_by_sku' ) ? (int) wc_get_product_id_by_sku( FIKA_GC_SKU ) : 0;
		}
		return $id;
	}
	// a line of the bag or of an order that is a gift card
	function fika_gc_is_item( $item ) {
		$pid = is_array( $item ) ? (int) ( $item['product_id'] ?? 0 ) : ( is_object( $item ) && method_exists( $item, 'get_product_id' ) ? (int) $item->get_product_id() : 0 );
		return $pid && $pid === fika_gc_product_id();
	}
	function fika_gc_cart_has() {
		foreach ( did_action( 'wp_loaded' ) && function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart() : array() as $ci ) {
			if ( fika_gc_is_item( $ci ) ) {
				return true;
			}
		}
		return false;
	}
	function fika_gc_cart_only() {
		$n = 0;
		foreach ( did_action( 'wp_loaded' ) && function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart() : array() as $ci ) {
			if ( ! fika_gc_is_item( $ci ) ) {
				return false;
			}
			$n++;
		}
		return $n > 0;
	}
	// the gift card lines of an order: [ line, what was chosen ]
	function fika_gc_lines( $order ) {
		$out = array();
		foreach ( $order instanceof WC_Order ? $order->get_items() : array() as $it ) {
			$g = $it->get_meta( '_fika_gc' );
			if ( is_array( $g ) ) {
				$out[] = array( $it, $g );
			}
		}
		return $out;
	}
	function fika_gc_order_has( $order ) {
		return (bool) fika_gc_lines( $order );
	}
	function fika_gc_order_only( $order ) {
		$n = count( fika_gc_lines( $order ) );
		return $n > 0 && count( $order->get_items() ) === $n;
	}
	function fika_gc_money( $n ) {
		return '$' . number_format( (float) $n, 2 );
	}
	// $25, $137.50
	function fika_gc_amount( $amt ) {
		return '$' . ( floor( $amt ) == $amt ? number_format( $amt, 0 ) : number_format( $amt, 2 ) ); // phpcs:ignore Universal.Operators.StrictComparisons
	}
	function fika_gc_clean( $s, $max ) {
		$s = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( is_scalar( $s ) ? (string) $s : '' ) ) );
		return function_exists( 'mb_substr' ) ? mb_substr( $s, 0, $max ) : substr( $s, 0, $max );
	}
	function fika_gc_code() {
		$abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
		do {
			$c = 'FIKA-';
			for ( $i = 0; $i < 8; $i++ ) {
				$c .= $abc[ random_int( 0, strlen( $abc ) - 1 ) ] . ( 3 === $i ? '-' : '' );
			}
		} while ( wc_get_coupon_id_by_code( $c ) );
		return $c;
	}
	function fika_gc_is_card( $coupon ) {
		return $coupon instanceof WC_Coupon && (int) $coupon->get_id() && $coupon->get_meta( '_fika_gc' );
	}
	function fika_gc_wa( $text ) {
		return 'https://wa.me/961' . str_replace( ' ', '', FIKA_GC_WHISH ) . '?text=' . rawurlencode( $text );
	}
	// the message a buyer passes on by themselves
	function fika_gc_share( $c ) {
		return 'https://wa.me/?text=' . rawurlencode( $c['to'] . ', this is for you: a Fika gift card for ' . fika_gc_amount( $c['amount'] ) . ' of Swedish pick-and-mix, delivered to you. '
			. ( '' !== $c['msg'] ? '"' . $c['msg'] . '" ' : '' ) . 'Your code is ' . $c['code'] . ', valid until ' . $c['until'] . '. Pick your candy on ' . home_url( '/mix-your-own/' ) . ' and type the code at checkout. From ' . $c['from'] );
	}

	// ============================================== who sees it ========================================================
	function fika_gc_live() {
		return 'on' === get_option( 'fika_gc_mode', 'preview' );
	}
	function fika_gc_previewing() {
		// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		foreach ( array( $_GET['fika_gc_preview'] ?? '', $_POST['fika_gc_preview'] ?? '', $_SERVER['HTTP_X_FIKA_PREVIEW'] ?? '' ) as $v ) {
			if ( is_string( $v ) && hash_equals( FIKA_GC_KEY, $v ) ) {
				return true;
			}
		}
		return false;
	}
	// the Christmas look shows for this visitor (snippet 346: on for everyone, or its own preview link): then the page, card
	// and email wear it. The everyday preview link always shows the everyday look.
	function fika_gc_xmas() {
		if ( ! function_exists( 'fika_xm_gc_page_html' ) || ! defined( 'FIKA_XM_PREVIEW_KEY' ) ) {
			return false;
		}
		if ( get_option( 'fika_xm_on' ) ) {
			return true;
		}
		if ( fika_gc_previewing() ) {
			return false;
		}
		foreach ( array( $_GET['fika_xm_preview'] ?? '', $_POST['fika_xm_preview'] ?? '', $_COOKIE['fika_xm_preview'] ?? '', $_SERVER['HTTP_X_FIKA_PREVIEW'] ?? '' ) as $v ) {
			if ( is_string( $v ) && hash_equals( FIKA_XM_PREVIEW_KEY, $v ) ) {
				return true;
			}
		}
		// phpcs:enable
		return false;
	}
	function fika_gc_open() {
		return fika_gc_product_id() && ( fika_gc_live() || fika_gc_previewing() || fika_gc_xmas() );
	}
	foreach ( array( 'update_option_fika_gc_mode', 'add_option_fika_gc_mode' ) as $fika_gc_h ) {
		add_action( $fika_gc_h, function () { do_action( 'litespeed_purge_all', 'Fika gift cards: setting changed' ); } );
	}
	unset( $fika_gc_h );

	// ============================================ into the bag =========================================================
	// $d: amount, to, from, msg, send (mail / me), email. Gives back '' when the card is in the bag, else what is wrong.
	function fika_gc_add( $d, $app = false ) {
		if ( ! fika_gc_open() ) {
			return 'Gift cards are not available right now.';
		}
		$d    = is_array( $d ) ? $d : array();
		$amt  = is_scalar( $d['amount'] ?? null ) ? round( (float) str_replace( ',', '.', (string) $d['amount'] ), 2 ) : 0;
		$to   = fika_gc_clean( $d['to'] ?? '', 30 );
		$from = fika_gc_clean( $d['from'] ?? '', 30 );
		$msg  = fika_gc_clean( $d['msg'] ?? '', 140 );
		$send = 'me' === ( $d['send'] ?? '' ) ? 'me' : 'mail';
		$mail = is_string( $d['email'] ?? null ) ? sanitize_email( $d['email'] ) : '';
		if ( $amt < FIKA_GC_MIN || $amt > FIKA_GC_MAX ) {
			return 'Please choose an amount from $' . FIKA_GC_MIN . ' to $' . FIKA_GC_MAX . '.';
		}
		if ( '' === $to || '' === $from ) {
			return 'Please write who it is for and who it is from.';
		}
		if ( 'mail' === $send && ! is_email( $mail ) ) {
			return 'Please check their email address.';
		}
		if ( ! WC()->cart ) {
			return 'The gift card could not be added. Please try again.';
		}
		$g = array( 'amount' => $amt, 'to' => $to, 'from' => $from, 'msg' => $msg, 'send' => $send, 'email' => 'mail' === $send ? $mail : '', 'k' => wp_generate_password( 8, false ) );
		if ( $app ) {
			$g['app'] = 1;
		}
		if ( fika_gc_xmas() ) {
			$g['xm'] = 1; // bought in the Christmas look (its buyer's free delivery: fika-christmas-giftcards.php)
		}
		WC()->cart->remove_coupons(); // codes are for candy; they are asked for again on the next candy order
		$GLOBALS['fika_gc_adding'] = true;
		$key = WC()->cart->add_to_cart( fika_gc_product_id(), 1, 0, array(), array( 'fika_gc' => $g ) );
		unset( $GLOBALS['fika_gc_adding'] );
		wc_clear_notices();
		return $key ? '' : 'The gift card could not be added. Please try again.';
	}
	function fika_gc_bag() {
		$out = array();
		foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $ci ) {
			if ( fika_gc_is_item( $ci ) && ! empty( $ci['fika_gc'] ) ) {
				$out[] = array( 'k' => $ci['fika_gc']['k'], 'a' => fika_gc_amount( $ci['fika_gc']['amount'] ), 'to' => $ci['fika_gc']['to'] );
			}
		}
		return $out;
	}
	// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- the shopper's own bag; every field is cleaned in fika_gc_add
	add_action( 'wc_ajax_fika_gc_add', function () {
		$bad = fika_gc_add( wp_unslash( $_POST ) );
		if ( '' !== $bad ) {
			wp_send_json_error( array( 'msg' => $bad ) );
		}
		wp_send_json_success( array( 'checkout' => fika_gc_checkout_url() ) );
	} );
	add_action( 'wc_ajax_fika_gc_bag', function () {
		wp_send_json_success( fika_gc_bag() );
	} );
	add_action( 'wc_ajax_fika_gc_drop', function () {
		$k = is_string( $_POST['k'] ?? null ) ? wp_unslash( $_POST['k'] ) : '';
		foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $key => $ci ) {
			if ( fika_gc_is_item( $ci ) && '' !== $k && ( $ci['fika_gc']['k'] ?? '' ) === $k ) {
				WC()->cart->remove_cart_item( $key );
			}
		}
		WC()->cart->calculate_totals();
		wp_send_json_success( fika_gc_bag() );
	} );
	// phpcs:enable
	function fika_gc_checkout_url() {
		$u = wc_get_checkout_url();
		return ! fika_gc_live() && fika_gc_previewing() ? add_query_arg( 'fika_gc_preview', FIKA_GC_KEY, $u ) : $u;
	}

	// a gift card gets in only through fika_gc_add (its product is private: not in the shop, its lists or its search)
	add_filter( 'woocommerce_add_to_cart_validation', function ( $ok, $product_id ) {
		return (int) $product_id === fika_gc_product_id() && empty( $GLOBALS['fika_gc_adding'] ) ? false : $ok;
	}, 99, 2 );
	add_action( 'woocommerce_store_api_validate_add_to_cart', function ( $product ) {
		if ( $product && (int) $product->get_id() === fika_gc_product_id() && empty( $GLOBALS['fika_gc_adding'] ) ) {
			throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'fika_gc_window_only', 'Gift cards are bought on the Gift cards page.', 400 );
		}
	} );
	add_filter( 'woocommerce_is_purchasable', function ( $ok, $product ) {
		if ( ! $product || (int) $product->get_id() !== fika_gc_product_id() ) {
			return $ok;
		}
		return ! doing_action( 'fika_bag_reminder' ); // no "your bag is waiting" email about a gift card
	}, 20, 2 );
	// candy or gift cards, never both: whatever is added last stays. The free mystery taste follows candy by itself (fika-taste.php).
	add_action( 'woocommerce_add_to_cart', function ( $key, $pid, $qty = 1, $vid = 0, $var = array(), $data = array() ) {
		if ( ! empty( $data['fika_taste'] ) ) {
			return;
		}
		$mine = (int) $pid === fika_gc_product_id();
		foreach ( WC()->cart->get_cart() as $k => $ci ) {
			if ( $k !== $key && fika_gc_is_item( $ci ) !== $mine ) {
				WC()->cart->remove_cart_item( $k );
			}
		}
	}, 5, 6 );
	add_action( 'woocommerce_before_calculate_totals', function ( $cart ) {
		foreach ( $cart->get_cart() as $k => $ci ) {
			if ( ! fika_gc_is_item( $ci ) ) {
				continue;
			}
			$a = (float) ( $ci['fika_gc']['amount'] ?? 0 );
			if ( $a < FIKA_GC_MIN || $a > FIKA_GC_MAX ) {
				$cart->remove_cart_item( $k );
				continue;
			}
			if ( 1 !== (int) $ci['quantity'] ) {
				$cart->set_quantity( $k, 1, false );
			}
			$ci['data']->set_price( $a );
			$ci['data']->set_regular_price( $a );
		}
	}, 20 );
	add_filter( 'woocommerce_cart_item_name', function ( $name, $ci ) {
		return fika_gc_is_item( $ci ) && ! empty( $ci['fika_gc'] ) ? 'Fika gift card ' . fika_gc_amount( $ci['fika_gc']['amount'] ) : $name;
	}, 20, 2 );
	add_filter( 'woocommerce_get_item_data', function ( $data, $ci ) {
		if ( ! fika_gc_is_item( $ci ) || empty( $ci['fika_gc'] ) ) {
			return $data;
		}
		$g    = $ci['fika_gc'];
		$data = array( array( 'key' => 'For', 'value' => $g['to'] ), array( 'key' => 'From', 'value' => $g['from'] ) );
		if ( '' !== $g['msg'] ) {
			$data[] = array( 'key' => 'Message', 'value' => $g['msg'] );
		}
		$data[] = array( 'key' => 'Sent to', 'value' => 'mail' === $g['send'] ? $g['email'] : 'you, to pass on' );
		return $data;
	}, 30, 2 );
	add_filter( 'woocommerce_store_api_product_quantity_editable', function ( $editable, $product ) {
		return $product && (int) $product->get_id() === fika_gc_product_id() ? false : $editable;
	}, 10, 2 );
	add_action( 'woocommerce_checkout_create_order_line_item', function ( $item, $key, $values ) {
		if ( empty( $values['fika_gc'] ) || ! fika_gc_is_item( $values ) ) {
			return;
		}
		$g = $values['fika_gc'];
		$item->delete_meta_data( 'Weight' );
		$item->set_name( 'Fika gift card ' . fika_gc_amount( $g['amount'] ) );
		$item->add_meta_data( 'For', $g['to'], true );
		$item->add_meta_data( 'From', $g['from'], true );
		if ( '' !== $g['msg'] ) {
			$item->add_meta_data( 'Message', $g['msg'], true );
		}
		$item->add_meta_data( 'Sent to', 'mail' === $g['send'] ? $g['email'] : 'the buyer, to pass on', true );
		$item->add_meta_data( '_fika_gc', $g, true );
	}, 30, 3 );

	// ============================================== the app ============================================================
	add_action( 'rest_api_init', function () {
		register_rest_route( 'fika/v1', '/app/season', array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => function () {
				$xm  = fika_gc_xmas();
				$out = array( 'christmas' => $xm ? 1 : 0, 'preview' => ( $xm && ! get_option( 'fika_xm_on' ) ) || ( ! $xm && ! fika_gc_live() && fika_gc_previewing() ) ? 1 : 0 );
				if ( fika_gc_open() ) {
					$out['gift'] = array( 'min' => FIKA_GC_MIN, 'max' => FIKA_GC_MAX, 'picks' => FIKA_GC_PICKS, 'months' => FIKA_GC_MONTHS, 'whish' => FIKA_GC_WHISH, 'hold_hours' => FIKA_GC_HOLD_HOURS );
					$out['gift'] = apply_filters( 'fika_gc_app_gift', $out['gift'], $xm );
				}
				$r = new WP_REST_Response( $out );
				$r->header( 'Cache-Control', 'no-store' );
				return $r;
			},
		) );
	} );
	add_action( 'init', function () {
		if ( function_exists( 'woocommerce_store_api_register_update_callback' ) ) {
			woocommerce_store_api_register_update_callback( array(
				'namespace' => 'fika-giftcard',
				'callback'  => function ( $data ) {
					$bad = fika_gc_add( $data, true );
					if ( '' !== $bad ) {
						throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'fika_gc', $bad, 400 );
					}
				},
			) );
		}
	}, 20 );

	// ================================ Whish Money, offered only for a bag of gift cards =================================
	// the payment method's classes are declared only once WooCommerce's own base classes exist
	function fika_gc_define_gateway() {
		if ( ! class_exists( 'WC_Payment_Gateway' ) || class_exists( 'Fika_GC_Whish' ) ) {
			return;
		}
		class Fika_GC_Whish extends WC_Payment_Gateway {
			public function __construct() {
				$this->id                 = 'fika_whish';
				$this->method_title       = 'Whish Money (gift cards)';
				$this->method_description = 'Paid in advance with Whish to ' . FIKA_GC_WHISH . '. Offered only for Fika gift cards. The order waits On hold until you confirm the payment in WooCommerce > Fika gift cards.';
				$this->title              = 'Whish Money';
				$this->description        = 'Pay from your Whish app. The number and the amount show after you place the order.';
				$this->has_fields         = false;
				$this->supports           = array( 'products' );
				$this->enabled            = 'yes';
			}
			public function is_available() {
				return fika_gc_cart_has();
			}
			public function process_payment( $order_id ) {
				$order = wc_get_order( $order_id );
				$order->update_status( 'on-hold', 'Waiting for the Whish payment (' . FIKA_GC_WHISH . ').' );
				if ( WC()->cart ) {
					WC()->cart->empty_cart();
				}
				return array( 'result' => 'success', 'redirect' => fika_gc_pay_url( $order ) );
			}
		}
	}
	function fika_gc_define_block() {
		if ( class_exists( 'Fika_GC_Whish_Block' ) || ! class_exists( 'Automattic\\WooCommerce\\Blocks\\Payments\\Integrations\\AbstractPaymentMethodType' ) ) {
			return;
		}
		final class Fika_GC_Whish_Block extends \Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType {
			protected $name = 'fika_whish';
			public function initialize() {}
			public function is_active() {
				return true;
			}
			public function get_payment_method_script_handles() {
				wp_register_script( 'fika-gc-whish', false, array( 'wc-blocks-registry', 'wp-element' ), FIKA_GC_VERSION, true );
				wp_add_inline_script( 'fika-gc-whish', '(function(){var r=window.wc&&window.wc.wcBlocksRegistry,e=window.wp&&window.wp.element;if(!r||!e)return;var d=(window.wc.wcSettings&&window.wc.wcSettings.getSetting)?window.wc.wcSettings.getSetting("fika_whish_data",{}):{};var t=e.createElement("div",{style:{fontSize:"14px"}},d.description||"");r.registerPaymentMethod({name:"fika_whish",label:e.createElement("span",null,d.title||"Whish Money"),ariaLabel:d.title||"Whish Money",content:t,edit:t,canMakePayment:function(){return true},supports:{features:["products"]}});})();' );
				return array( 'fika-gc-whish' );
			}
			public function get_payment_method_data() {
				return array( 'title' => 'Whish Money', 'description' => 'Pay from your Whish app. The number and the amount show after you place the order.' );
			}
		}
	}
	add_filter( 'woocommerce_payment_gateways', function ( $g ) {
		fika_gc_define_gateway();
		if ( class_exists( 'Fika_GC_Whish' ) ) {
			$g[] = 'Fika_GC_Whish';
		}
		return $g;
	} );
	add_filter( 'woocommerce_available_payment_gateways', function ( $g ) {
		if ( ( is_admin() && ! wp_doing_ajax() ) || ! is_array( $g ) ) {
			return $g;
		}
		return fika_gc_cart_has() ? array_intersect_key( $g, array( 'fika_whish' => 1 ) ) : array_diff_key( $g, array( 'fika_whish' => 1 ) );
	}, 50 );
	add_action( 'woocommerce_blocks_payment_method_type_registration', function ( $registry ) {
		fika_gc_define_block();
		if ( class_exists( 'Fika_GC_Whish_Block' ) ) {
			$registry->register( new Fika_GC_Whish_Block() );
		}
	} );

	// ================================= the buyer's pay page: /gift-cards/?pay=<id>&key=<key> ============================
	function fika_gc_pay_url( $order ) {
		return add_query_arg( array( 'pay' => $order->get_id(), 'key' => $order->get_order_key() ), home_url( '/gift-cards/' ) );
	}
	// the order behind a pay page: the private key has to match
	function fika_gc_order_by( $a ) {
		$id    = is_scalar( $a['pay'] ?? null ) ? absint( $a['pay'] ) : 0;
		$key   = is_string( $a['key'] ?? null ) ? wc_clean( wp_unslash( $a['key'] ) ) : '';
		$order = $id && '' !== $key ? wc_get_order( $id ) : null;
		return $order instanceof WC_Order && hash_equals( (string) $order->get_order_key(), $key ) && fika_gc_order_has( $order ) ? $order : null;
	}
	function fika_gc_order_state( $order ) {
		if ( $order->has_status( array( 'processing', 'completed' ) ) ) {
			return 'paid';
		}
		return $order->has_status( array( 'on-hold', 'pending', 'checkout-draft' ) ) ? ( $order->get_meta( '_fika_gc_told' ) ? 'told' : 'wait' ) : 'off';
	}
	function fika_gc_order_view( $order ) {
		$cards = array();
		foreach ( fika_gc_lines( $order ) as list( $it, $g ) ) {
			$cards[] = array( 'amount' => (float) $g['amount'], 'to' => $g['to'], 'from' => $g['from'], 'msg' => $g['msg'], 'send' => $g['send'], 'email' => $g['email'],
				'code' => (string) $it->get_meta( 'Gift card code' ), 'until' => (string) $it->get_meta( 'Valid until' ), 'sent' => (bool) $it->get_meta( '_fika_gc_mailed' ) );
		}
		return array( 'state' => fika_gc_order_state( $order ), 'id' => $order->get_id(), 'key' => $order->get_order_key(), 'no' => $order->get_order_number(), 'total' => (float) $order->get_total(), 'cards' => $cards );
	}
	// the preview link can look at every state without an order: /gift-cards/?fika_gc_preview=<key>&pay=sample&as=wait|told|paid|off
	function fika_gc_sample( $as = 'wait', $send = 'mail', $amt = 25 ) {
		return array( 'state' => in_array( $as, array( 'told', 'paid', 'off' ), true ) ? $as : 'wait', 'id' => 'sample', 'key' => '', 'no' => '1234', 'total' => (float) $amt, 'cards' => array( array(
			'amount' => (float) $amt, 'to' => 'Maya', 'from' => 'Lea', 'msg' => 'Happy birthday. For your next movie night, sour ones only.', 'send' => $send, 'email' => 'mail' === $send ? 'maya@example.com' : '',
			'code' => 'FIKA-SAMP-LE25', 'until' => ( new DateTime( 'now', wp_timezone() ) )->modify( '+' . FIKA_GC_MONTHS . ' months' )->format( 'j F Y' ), 'sent' => true ) ) );
	}
	function fika_gc_pay_rows( $no, $total ) {
		return array(
			array( 'Whish number', FIKA_GC_WHISH, str_replace( ' ', '', FIKA_GC_WHISH ) ),
			array( 'Amount', fika_gc_money( $total ), number_format( $total, 2, '.', '' ) ),
			array( 'Write in the note', 'Fika ' . $no, 'Fika ' . $no ),
		);
	}
	add_action( 'template_redirect', function () {
		if ( ! function_exists( 'is_wc_endpoint_url' ) || ! is_wc_endpoint_url( 'order-received' ) ) {
			return;
		}
		$order = fika_gc_order_by( array( 'pay' => get_query_var( 'order-received' ), 'key' => $_GET['key'] ?? '' ) ); // phpcs:ignore WordPress.Security
		if ( $order ) {
			nocache_headers();
			wp_safe_redirect( fika_gc_pay_url( $order ) );
			exit;
		}
	}, 1 );
	// phpcs:disable WordPress.Security.NonceVerification -- the order's own private key is checked
	add_action( 'wc_ajax_fika_gc_state', function () {
		$order = fika_gc_order_by( array( 'pay' => $_POST['id'] ?? '', 'key' => $_POST['key'] ?? '' ) );
		$order ? wp_send_json_success( array( 'state' => fika_gc_order_state( $order ) ) ) : wp_send_json_error();
	} );
	add_action( 'wc_ajax_fika_gc_told', function () {
		$order = fika_gc_order_by( array( 'pay' => $_POST['id'] ?? '', 'key' => $_POST['key'] ?? '' ) );
		if ( ! $order || ! in_array( fika_gc_order_state( $order ), array( 'wait', 'told' ), true ) ) {
			wp_send_json_error();
		}
		if ( ! $order->get_meta( '_fika_gc_told' ) ) {
			$order->update_meta_data( '_fika_gc_told', time() ); // marked first: the owner gets one email about it, ever
			$order->save_meta_data();
			$order->add_order_note( 'The buyer says the Whish payment is on its way: ' . fika_gc_money( $order->get_total() ) . ', note "Fika ' . $order->get_order_number() . '". This order is no longer cancelled by itself.' );
			fika_gc_tell_owner( $order );
		}
		wp_send_json_success();
	} );
	// phpcs:enable

	// not paid and not told after 24 hours: cancelled, nothing sent
	add_action( 'woocommerce_order_status_on-hold', function ( $order_id, $order = null ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
		if ( $order && 'fika_whish' === $order->get_payment_method() && ! $order->get_meta( '_fika_gc_expiry_set' ) && function_exists( 'as_schedule_single_action' ) ) {
			$order->update_meta_data( '_fika_gc_expiry_set', time() );
			$order->save_meta_data();
			as_schedule_single_action( time() + FIKA_GC_HOLD_HOURS * HOUR_IN_SECONDS, 'fika_gc_unpaid', array( (int) $order_id ), 'fika' );
		}
	}, 10, 2 );
	add_action( 'fika_gc_unpaid', function ( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( $order && $order->has_status( 'on-hold' ) && 'fika_whish' === $order->get_payment_method() && ! $order->get_meta( '_fika_gc_told' ) ) {
			$order->update_status( 'cancelled', 'No Whish payment within ' . FIKA_GC_HOLD_HOURS . ' hours: cancelled by itself. No gift card was made or sent.' );
		}
	} );

	// ============================ the payment is confirmed: each card is made and sent once ============================
	foreach ( array( 'processing', 'completed' ) as $fika_gc_st ) {
		add_action( 'woocommerce_order_status_' . $fika_gc_st, function ( $order_id, $order = null ) {
			$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
			if ( ! $order || ! fika_gc_order_has( $order ) ) {
				return;
			}
			if ( fika_gc_order_only( $order ) ) {
				// nothing to deliver: RT's sender skips orders marked as queued, and the "how was it?" email after a delivery those with _fika_fu
				foreach ( array( '_fika_rtd_queued', '_fika_fu' ) as $k ) {
					if ( ! $order->get_meta( $k ) ) {
						$order->update_meta_data( $k, 'gift cards only' );
					}
				}
				$order->save_meta_data();
			}
			fika_gc_issue( $order );
			fika_gc_void( $order, false );
			fika_gc_meta_paid( $order );
		}, 1, 2 );
	}
	unset( $fika_gc_st );
	add_action( 'woocommerce_order_status_changed', function ( $order_id, $from, $to, $order = null ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
		if ( ! $order || ! fika_gc_order_has( $order ) ) {
			return;
		}
		if ( 'processing' === $to && fika_gc_order_only( $order ) ) {
			$order->update_status( 'completed', 'Gift cards only: nothing to deliver.' );
		} elseif ( in_array( $to, array( 'cancelled', 'refunded' ), true ) ) {
			fika_gc_void( $order, true );
		}
	}, 30, 4 );
	function fika_gc_issue( $order ) {
		foreach ( fika_gc_lines( $order ) as list( $item, $g ) ) {
			if ( $item->get_meta( '_fika_gc_issued' ) ) {
				continue;
			}
			// marked first: whatever happens next, this card is never made or sent again
			$item->update_meta_data( '_fika_gc_issued', time() );
			$item->save();
			$amt  = (float) $g['amount'];
			$code = fika_gc_code();
			$exp  = ( new DateTime( 'now', wp_timezone() ) )->modify( '+' . FIKA_GC_MONTHS . ' months' )->setTime( 23, 59, 59 );
			$c    = new WC_Coupon();
			$c->set_code( $code );
			$c->set_discount_type( 'fixed_cart' );
			$c->set_amount( $amt );
			$c->set_date_expires( $exp->getTimestamp() );
			$c->set_individual_use( false );
			$c->set_description( 'Fika gift card ' . fika_gc_money( $amt ) . ' for ' . $g['to'] . ' from ' . $g['from'] . ', order #' . $order->get_order_number() . '. Balance left: ' . fika_gc_money( $amt ) . '.' );
			$c->update_meta_data( '_fika_gc', 1 );
			$c->update_meta_data( '_fika_gc_value', $amt );
			$c->update_meta_data( '_fika_gc_order', $order->get_id() );
			$c->save();
			$item->update_meta_data( 'Gift card code', $code );
			$item->update_meta_data( 'Valid until', $exp->format( 'j F Y' ) );
			$item->save();
			if ( ! get_option( 'fika_gc_sold' ) ) {
				update_option( 'fika_gc_sold', time(), true ); // from now on checkout says "Gift card or code", even if the sale is paused
			}
			$to   = 'mail' === $g['send'] && is_email( $g['email'] ) ? $g['email'] : $order->get_billing_email();
			$sent = is_email( $to ) ? fika_gc_send( $g, $code, $amt, $exp, $to, $order ) : false;
			if ( $sent ) {
				$item->update_meta_data( '_fika_gc_mailed', time() );
				$item->save();
			}
			$order->add_order_note( 'Gift card ' . $code . ' (' . fika_gc_money( $amt ) . ', valid until ' . $exp->format( 'j F Y' ) . ') made for ' . $g['to'] . '. ' . ( $sent ? 'Emailed once to ' . $to . '.' : 'The email could NOT be sent to ' . ( $to ? $to : 'no address' ) . ' and is not tried again: send the code by hand.' ) );
		}
	}
	// the order that bought the card was cancelled or refunded: the card stops working (and works again if the order comes back)
	function fika_gc_void( $order, $void ) {
		foreach ( fika_gc_lines( $order ) as list( $item, $g ) ) {
			$code = (string) $item->get_meta( 'Gift card code' );
			$c    = '' !== $code ? new WC_Coupon( $code ) : null;
			if ( ! fika_gc_is_card( $c ) || (bool) $c->get_meta( '_fika_gc_void' ) === $void ) {
				continue;
			}
			$void ? $c->update_meta_data( '_fika_gc_void', time() ) : $c->delete_meta_data( '_fika_gc_void' );
			$c->save();
			$order->add_order_note( 'Gift card ' . $code . ( $void ? ' no longer works (' . fika_gc_money( $c->get_amount() ) . ' was left on it).' : ' works again.' ) );
		}
	}

	// ================================================== the emails =====================================================
	function fika_gc_tone( $amt ) {
		return $amt >= 100 ? 'gold' : ( $amt >= 50 ? 'pink' : 'blue' );
	}
	// the card, for an email: a table (Outlook and Gmail draw nothing else the same way), the candies as one picture
	function fika_gc_mail_card( $amt, $to, $from, $msg ) {
		list( $bg, $ink, $soft, $big, $logo ) = array(
			'blue' => array( '#004aad', '#ffffff', '#cfe0fa', '#fcd34d', 'white' ),
			'pink' => array( '#f9bfd5', '#12357a', '#2b5596', '#004aad', 'blue' ),
			'gold' => array( '#fcd34d', '#12357a', '#37547f', '#004aad', 'blue' ),
		)[ fika_gc_tone( $amt ) ];
		$f = "font-family:'Outfit','Helvetica Neue',Helvetica,Arial,sans-serif !important;";
		$n = function ( $word, $name ) use ( $f, $ink, $soft ) {
			return '<div style="' . $f . 'font-size:16px;line-height:1.4;color:' . $soft . ' !important">' . $word . ' <b style="font-weight:600;color:' . $ink . ' !important">' . esc_html( $name ) . '</b></div>';
		};
		return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:separate;width:100%;margin:6px 0 0"><tr><td bgcolor="' . $bg . '" style="background:' . $bg . ';border-radius:20px;padding:0;overflow:hidden">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%"><tr>'
			. '<td valign="middle" style="padding:24px 0 24px 24px;vertical-align:middle;text-align:left">'
			. '<img src="' . esc_url( home_url( FIKA_GC_FILES . 'logo-' . $logo . '.png' ) ) . '" width="92" height="46" alt="Fika" style="display:block;width:92px;height:46px;border:0;margin:0 0 18px">'
			. '<div style="' . $f . 'font-size:12px;line-height:1.2;letter-spacing:2px;color:' . $soft . ' !important">GIFT CARD</div>'
			. '<div style="' . $f . 'font-size:46px;line-height:1.15;font-weight:600;color:' . $big . ' !important;margin:0 0 6px">' . esc_html( fika_gc_amount( $amt ) ) . '</div>'
			. $n( 'For', $to ) . $n( 'From', $from ) . '</td>'
			. '<td width="44%" valign="middle" align="right" style="width:44%;padding:0;vertical-align:middle;text-align:right;line-height:0;font-size:0"><img src="' . esc_url( home_url( FIKA_GC_FILES . 'mail.png' ) ) . '" width="222" alt="" style="display:block;width:100%;max-width:222px;height:auto;border:0;margin:0 0 0 auto"></td>'
			. '</tr></table></td></tr></table>'
			. ( '' !== $msg ? '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%"><tr><td style="padding:18px 18px 0;text-align:center;' . "font-family:'Fanwood Text',Georgia,serif !important;" . 'font-style:italic;font-size:21px;line-height:1.4;color:#1b2a4a !important">' . esc_html( $msg ) . '</td></tr></table>' : '' );
	}
	function fika_gc_mail_box( $label, $value, $under = '' ) {
		return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;margin:22px 0 0"><tr><td bgcolor="#fdeaf2" style="background:#fdeaf2;border-radius:18px;padding:18px 20px;text-align:center">'
			. '<div style="font-size:14px;line-height:1.4;color:#5a6a8e">' . esc_html( $label ) . '</div><div style="font-size:24px;line-height:1.35;font-weight:600;letter-spacing:1.5px;color:#004aad;white-space:nowrap">' . esc_html( $value ) . '</div>'
			. ( '' !== $under ? '<div style="font-size:14px;line-height:1.4;color:#5a6a8e">' . esc_html( $under ) . '</div>' : '' ) . '</td></tr></table>';
	}
	function fika_gc_mail_button( $text, $url ) {
		return '<p style="text-align:center;margin:24px 0 6px !important"><a class="fika-mail-btn" href="' . esc_url( $url ) . '" style="color:#ffffff !important">' . esc_html( $text ) . '</a></p>';
	}
	function fika_gc_email_html( $g, $code, $amt, $exp, $order = null ) {
		$them  = 'mail' === $g['send'];
		$until = $exp->format( 'j F Y' );
		$e     = 'esc_html';
		$how   = array( 'Fill your bag on <a href="' . esc_url( home_url( '/mix-your-own/' ) ) . '">swedishfikalb.com</a>.', 'At checkout, open "Gift card or code" and type the code.', 'It pays for the candy and the delivery. What you do not spend stays on the code for next time.' );
		return ( $them
				? '<p>Hi ' . $e( $g['to'] ) . ',</p><p>' . $e( $g['from'] ) . ' sent you a Fika gift card. Pick your own Swedish candy, by weight, and we deliver it to you anywhere in Lebanon.</p>'
				: '<p>Hi ' . $e( $g['from'] ) . ',</p><p>Here is your gift card for ' . $e( $g['to'] ) . '. Forward this email, or send the card on WhatsApp.</p>' )
			. fika_gc_mail_card( $amt, $g['to'], $g['from'], $g['msg'] )
			. fika_gc_mail_box( $them ? 'Your code' : 'The code', $code, 'Valid until ' . $until )
			. ( $them ? fika_gc_mail_button( 'Pick your candy', home_url( '/mix-your-own/' ) ) : fika_gc_mail_button( 'Send it on WhatsApp', fika_gc_share( array( 'to' => $g['to'], 'from' => $g['from'], 'msg' => $g['msg'], 'amount' => $amt, 'code' => $code, 'until' => $until ) ) ) )
			. '<h2>How to use it</h2><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">'
			. implode( '', array_map( function ( $n, $t ) { return '<tr><td width="30" valign="top" style="width:30px;padding:3px 0;vertical-align:top;font-weight:600;color:#004aad !important">' . $n . '</td><td valign="top" style="padding:3px 0;vertical-align:top">' . $t . '</td></tr>'; }, array( 1, 2, 3 ), $how ) ) . '</table>'
			. ( ! $them && $order instanceof WC_Order ? '<p style="margin:22px 0 0 !important;font-size:14px;color:#5a6a8e !important">Order #' . $e( $order->get_order_number() ) . ', ' . $e( fika_gc_money( $order->get_total() ) ) . ' paid with Whish Money.</p>' : '' );
	}
	// a plain WooCommerce email (header, footer, the shop's styles and filters), made for gift cards
	function fika_gc_mailer_email() {
		if ( ! function_exists( 'WC' ) ) {
			return null;
		}
		WC()->mailer();
		if ( ! class_exists( 'Fika_GC_Email' ) ) {
			class Fika_GC_Email extends WC_Email {
				public function __construct() {
					$this->id             = 'fika_gift_card';
					$this->title          = 'Fika gift card';
					$this->customer_email = true;
					parent::__construct();
					$this->enabled = 'yes';
				}
			}
		}
		return new Fika_GC_Email();
	}
	function fika_gc_frame( $email, $heading, $html ) {
		ob_start();
		do_action( 'woocommerce_email_header', $heading, $email );
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped when built
		do_action( 'woocommerce_email_footer', $email );
		return ob_get_clean();
	}
	// [ subject, the whole email ] for one card
	function fika_gc_render( $email, $g, $code, $amt, $exp, $order = null ) {
		$them = 'mail' === $g['send'];
		$xm   = function_exists( 'fika_xm_mail_on' ) && fika_xm_mail_on() && function_exists( 'fika_xm_gc_email_html' );
		$html = $xm ? fika_xm_gc_email_html( $g, $code, $amt, $exp, $them ) : fika_gc_email_html( $g, $code, $amt, $exp, $order );
		return array( $them ? $g['from'] . ' sent you a Fika gift card' : 'Your Fika gift card for ' . $g['to'], fika_gc_frame( $email, $them ? 'A gift card for you' : 'Your gift card for ' . $g['to'], $html ) );
	}
	function fika_gc_send( $g, $code, $amt, $exp, $to, $order ) {
		try {
			$email = fika_gc_mailer_email();
			if ( ! $email ) {
				return false;
			}
			list( $subj, $html ) = fika_gc_render( $email, $g, $code, $amt, $exp, $order );
			return (bool) $email->send( $to, $subj, $html, "Content-Type: text/html\r\n", array() );
		} catch ( Throwable $e ) {
			return false;
		}
	}
	function fika_gc_admin_url( $order = null ) {
		return admin_url( 'admin.php?page=fika-gift-cards' ) . ( $order ? '#o' . $order->get_id() : '' );
	}
	function fika_gc_owner_html( $order, $told ) {
		$l = fika_gc_lines( $order );
		return '<p>' . ( $told ? 'The buyer of gift card order #' . esc_html( $order->get_order_number() ) . ' says the payment is sent.' : 'This is a gift card, paid in advance with Whish.' ) . ' Look in Whish for:</p>'
			. fika_gc_mail_box( trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) . ', ' . $order->get_billing_phone(), fika_gc_money( $order->get_total() ), 'Note: Fika ' . $order->get_order_number() )
			. '<p style="margin:18px 0 0 !important">When it is there, press "Payment arrived". The ' . ( 1 === count( $l ) ? 'card is' : 'cards are' ) . ' then made and emailed by the shop. Nothing goes to RT.</p>'
			. fika_gc_mail_button( 'Open gift cards', fika_gc_admin_url( $order ) );
	}
	function fika_gc_tell_owner( $order ) {
		try {
			$all   = WC()->mailer()->get_emails();
			$to    = isset( $all['WC_Email_New_Order'] ) ? $all['WC_Email_New_Order']->get_recipient() : get_option( 'admin_email' );
			$email = fika_gc_mailer_email();
			return $to && $email && $email->send( $to, 'Whish payment sent: gift card order #' . $order->get_order_number() . ', ' . fika_gc_money( $order->get_total() ), fika_gc_frame( $email, 'Please check Whish', fika_gc_owner_html( $order, true ) ), "Content-Type: text/html\r\n", array() );
		} catch ( Throwable $e ) {
			return false;
		}
	}

	// WooCommerce's own order emails, for an order of gift cards
	function fika_gc_names( $order ) {
		$n = array_values( array_unique( array_map( function ( $l ) { return $l[1]['to']; }, fika_gc_lines( $order ) ) ) );
		return count( $n ) > 1 ? implode( ', ', array_slice( $n, 0, -1 ) ) . ' and ' . end( $n ) : (string) ( $n[0] ?? '' );
	}
	function fika_gc_mail_words( $id, $part, $order ) {
		$no  = $order->get_order_number();
		$who = fika_gc_names( $order );
		$one = 1 === count( fika_gc_lines( $order ) );
		$w   = array(
			'customer_on_hold_order'    => array( 'subject' => 'One step left: pay for your gift card with Whish (order #' . $no . ')', 'heading' => 'One step left', 'additional_content' => '' ),
			'customer_processing_order' => array( 'subject' => 'Paid, thank you: the gift card for ' . $who . ' is sent', 'heading' => 'Paid, thank you', 'additional_content' => '' ),
			'customer_cancelled_order'  => array( 'subject' => 'Your gift card order #' . $no . ' was cancelled', 'heading' => 'Your order was cancelled', 'additional_content' => 'If you did pay, please reply to this email or write to us on WhatsApp, 79 411 565, and we put it right.' ),
			'new_order'                 => array( 'subject' => 'Gift card order #' . $no . ': waiting for ' . fika_gc_money( $order->get_total() ) . ' with Whish', 'heading' => $one ? 'New gift card order' : 'New gift cards order' ),
		);
		return $w[ $id ][ $part ] ?? null;
	}
	foreach ( array( 'customer_on_hold_order', 'customer_processing_order', 'customer_cancelled_order', 'new_order' ) as $fika_gc_id ) {
		foreach ( array( 'subject', 'heading', 'additional_content' ) as $fika_gc_part ) {
			add_filter( 'woocommerce_email_' . $fika_gc_part . '_' . $fika_gc_id, function ( $v, $object = null ) use ( $fika_gc_id, $fika_gc_part ) {
				$w = $object instanceof WC_Order && fika_gc_order_only( $object ) ? fika_gc_mail_words( $fika_gc_id, $fika_gc_part, $object ) : null;
				return null === $w ? $v : $w;
			}, 40, 2 );
		}
	}
	unset( $fika_gc_id, $fika_gc_part );
	// each of these goes to the buyer once per order, ever: marked the moment the shop is about to send it, so an order that is
	// moved back and forth never sends it again
	function fika_gc_once( $order, $what ) {
		$id = $order->get_id();
		if ( ! $id || isset( $GLOBALS['fika_gc_once'][ $id . $what ] ) ) {
			return true; // a preview, or the same sending
		}
		if ( $order->get_meta( '_fika_gc_mail_' . $what ) ) {
			return false;
		}
		$GLOBALS['fika_gc_once'][ $id . $what ] = 1;
		$order->update_meta_data( '_fika_gc_mail_' . $what, time() );
		$order->save_meta_data();
		return true;
	}
	// "One step left" (how to pay) and "cancelled": the shop has both switched off for candy, a gift card buyer needs them
	foreach ( array( 'hold' => 'customer_on_hold_order', 'cancelled' => 'customer_cancelled_order' ) as $fika_gc_what => $fika_gc_id ) {
		add_filter( 'woocommerce_email_enabled_' . $fika_gc_id, function ( $on, $order = null ) use ( $fika_gc_what ) {
			return $order instanceof WC_Order && 'fika_whish' === $order->get_payment_method() && fika_gc_order_only( $order ) ? fika_gc_once( $order, $fika_gc_what ) : $on;
		}, 40, 2 );
	}
	unset( $fika_gc_what, $fika_gc_id );
	// paid: the buyer gets one email. A card sent to them is that email; "delivered" says nothing for a gift card
	add_filter( 'woocommerce_email_enabled_customer_processing_order', function ( $on, $order = null ) {
		if ( ! $order instanceof WC_Order || ! fika_gc_order_only( $order ) ) {
			return $on;
		}
		foreach ( fika_gc_lines( $order ) as list( $it, $g ) ) {
			if ( 'mail' === $g['send'] ) {
				return $on && fika_gc_once( $order, 'paid' );
			}
		}
		return false;
	}, 40, 2 );
	add_filter( 'woocommerce_email_enabled_customer_completed_order', function ( $on, $order = null ) {
		return $order instanceof WC_Order && fika_gc_order_only( $order ) ? false : $on;
	}, 40, 2 );
	// their first words: WooCommerce's sentences talk about packing and holding, not about a gift card. What it prints between
	// the header and the order table is held back, and ours goes out instead
	add_action( 'woocommerce_email_header', function ( $heading, $email = null ) {
		$o = $email instanceof WC_Email ? $email->object : null;
		if ( $o instanceof WC_Order && in_array( $email->id, array( 'customer_on_hold_order', 'customer_processing_order', 'customer_cancelled_order', 'new_order' ), true ) && fika_gc_order_only( $o ) ) {
			$GLOBALS['fika_gc_intro'] = $email;
			ob_start();
		}
	}, 999, 2 );
	add_action( 'woocommerce_email_order_details', function () {
		$email = $GLOBALS['fika_gc_intro'] ?? null;
		if ( $email ) {
			$GLOBALS['fika_gc_intro'] = null;
			ob_end_clean();
			echo '<div class="email-introduction">' . fika_gc_mail_intro( $email ) . fika_gc_mail_what( $email->object, $email->id ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped there
			$GLOBALS['fika_gc_table'] = 1;
		}
	}, 1 );
	add_action( 'woocommerce_email_order_details', function () {
		$GLOBALS['fika_gc_table'] = 0;
	}, 999 );
	// who it is for and the words on it: in a box of their own. In the order table they would be a thin column on a phone
	add_filter( 'woocommerce_display_item_meta', function ( $html, $item = null ) {
		return ! empty( $GLOBALS['fika_gc_table'] ) && $item instanceof WC_Order_Item && is_array( $item->get_meta( '_fika_gc' ) ) ? '' : $html;
	}, 40, 2 );
	function fika_gc_mail_what( $order, $id ) {
		$h = '';
		foreach ( fika_gc_lines( $order ) as list( $it, $g ) ) {
			$rows = array();
			foreach ( $it->get_formatted_meta_data( '_', true ) as $m ) {
				$k = wp_strip_all_tags( $m->display_key );
				$v = trim( wp_strip_all_tags( $m->display_value ) );
				if ( 'Sent to' === $k ) {
					if ( 'customer_cancelled_order' === $id ) {
						continue; // nothing was sent
					}
					$k = 'customer_processing_order' === $id ? $k : 'Goes to';
					$v = 'new_order' !== $id && 'the buyer, to pass on' === $v ? 'you, to pass on' : $v;
				}
				$rows[] = array( $k, $v );
			}
			$h .= fika_gc_mail_rows( $rows, 'The gift card' );
		}
		return $h;
	}
	function fika_gc_mail_rows( $rows, $title = '' ) {
		$h = '';
		foreach ( $rows as $r ) {
			$h .= '<tr><td class="k">' . esc_html( $r[0] ) . ':</td><td' . ( '' === $title ? ' style="font-weight:600;color:#004aad !important"' : '' ) . '>' . esc_html( $r[1] ) . '</td></tr>';
		}
		return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;margin:' . ( '' === $title ? '6px' : '22px' ) . ' 0 0"><tr><td class="fika-mail-box">' . ( '' === $title ? '' : '<h2>' . esc_html( $title ) . '</h2>' )
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">' . $h . '</table></td></tr></table>';
	}
	// nothing is delivered: the "Delivery details" box (fika-emails.php) says whose order it is
	add_action( 'woocommerce_email_customer_details', function ( $order ) {
		if ( $order instanceof WC_Order && fika_gc_order_only( $order ) ) {
			$GLOBALS['fika_gc_who'] = 1;
			ob_start();
		}
	}, 1 );
	add_action( 'woocommerce_email_customer_details', function ( $order, $admin = false ) {
		if ( ! empty( $GLOBALS['fika_gc_who'] ) ) {
			$GLOBALS['fika_gc_who'] = 0;
			echo str_ireplace( 'Delivery details', $admin ? 'The buyer' : 'Your details', ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce's own part of the email
		}
	}, 99, 2 );
	function fika_gc_mail_intro( $email ) {
		$o   = $email->object;
		$who = esc_html( fika_gc_names( $o ) );
		$one = 1 === count( fika_gc_lines( $o ) );
		$hi  = '<p>Hi ' . esc_html( $o->get_billing_first_name() ? $o->get_billing_first_name() : 'there' ) . ',</p>';
		if ( 'customer_on_hold_order' === $email->id ) {
			return $hi . '<p>Thank you for your order. Send the payment from your Whish app and we email the ' . ( $one ? 'gift card' : 'gift cards' ) . ' as soon as we see it.</p>'
				. fika_gc_mail_rows( fika_gc_pay_rows( $o->get_order_number(), (float) $o->get_total() ) )
				. fika_gc_mail_button( 'I have sent it', fika_gc_pay_url( $o ) )
				. '<p style="text-align:center;font-size:14px;color:#5a6a8e !important">We keep your order for ' . FIKA_GC_HOLD_HOURS . ' hours. If no payment arrives, it is cancelled and nothing is sent.</p>';
		}
		if ( 'customer_processing_order' === $email->id ) {
			return $hi . '<p>Your payment arrived and the ' . ( $one ? 'gift card for ' . $who . ' is' : 'gift cards for ' . $who . ' are' ) . ' sent. ' . ( $one ? 'The code is' : 'The codes are' ) . ' below too, in case an email does not turn up.</p>';
		}
		if ( 'customer_cancelled_order' === $email->id ) {
			return $hi . '<p>No payment arrived for your gift card order, so it was cancelled and nothing was sent. You can choose a new gift card any time.</p>';
		}
		return fika_gc_owner_html( $o, false ); // "New order", to the shop
	}

	// ============================== spending a card: candy first, then delivery; the rest stays on it ===================
	add_filter( 'woocommerce_coupon_is_valid', function ( $valid, $coupon, $discounts = null ) {
		$card = fika_gc_is_card( $coupon );
		$obj  = $discounts instanceof WC_Discounts ? $discounts->get_object() : null;
		if ( $card && $obj instanceof WC_Order ) {
			return $valid; // an order that already carries the card (fika_gc_settle keeps the books)
		}
		if ( $card && $coupon->get_meta( '_fika_gc_void' ) ) {
			throw new Exception( 'This gift card is not active. Please write to us on WhatsApp, ' . FIKA_GC_WHISH . '.' );
		}
		if ( $card && (float) $coupon->get_amount() <= 0 ) {
			throw new Exception( 'This gift card has been used up.' );
		}
		if ( fika_gc_cart_only() ) {
			throw new Exception( $card ? 'A gift card pays for candy and delivery, not for another gift card.' : 'Codes work on candy, not on gift cards.' );
		}
		return $valid;
	}, 15, 3 );
	// a gift card counts last, on what is left after rewards and codes, and lives next to any of them
	add_filter( 'woocommerce_coupon_sort', function ( $sort, $coupon ) {
		return fika_gc_is_card( $coupon ) ? 99 : $sort;
	}, 20, 2 );
	add_filter( 'woocommerce_apply_individual_use_coupon', function ( $keep, $the_coupon, $applied ) {
		foreach ( (array) $applied as $code ) {
			if ( fika_gc_is_card( new WC_Coupon( $code ) ) ) {
				$keep[] = $code;
			}
		}
		return $keep;
	}, 30, 3 );
	add_filter( 'woocommerce_apply_with_individual_use_coupon', function ( $ok, $the_coupon ) {
		return $ok || fika_gc_is_card( $the_coupon );
	}, 30, 2 );
	add_action( 'woocommerce_cart_calculate_fees', function ( $cart ) {
		$ship = (float) $cart->get_shipping_total() + (float) $cart->get_shipping_tax();
		foreach ( $cart->get_fees() as $f ) { // delivery already taken off by something else (a free delivery code)
			$ship += 0 === strpos( (string) $f->id, 'fika-ship-' ) ? (float) $f->amount : 0;
		}
		$used = $cart->get_coupon_discount_totals();
		foreach ( $ship > 0 ? $cart->get_applied_coupons() : array() as $code ) {
			$c = new WC_Coupon( $code );
			if ( ! fika_gc_is_card( $c ) || $ship <= 0 ) {
				continue;
			}
			$take = round( min( (float) $c->get_amount() - (float) ( $used[ $code ] ?? 0 ), $ship ), 2 );
			if ( $take > 0 ) {
				$cart->fees_api()->add_fee( array( 'id' => 'fika-gc-' . sanitize_title( $code ), 'name' => 'Gift card ' . strtoupper( $code ) . ' (delivery)', 'amount' => -$take, 'taxable' => false ) );
				$ship = round( $ship - $take, 2 );
			}
		}
	}, 99 );

	// what an order takes from each card: its coupon lines and its "Gift card ... (delivery)" lines
	function fika_gc_order_use( $order ) {
		$use = array();
		foreach ( $order->get_items( 'coupon' ) as $ci ) {
			$c = new WC_Coupon( $ci->get_code() );
			if ( fika_gc_is_card( $c ) ) {
				$k         = strtolower( $c->get_code() );
				$use[ $k ] = round( ( $use[ $k ] ?? 0 ) + (float) $ci->get_discount() + (float) $ci->get_discount_tax(), 2 );
			}
		}
		foreach ( $order->get_fees() as $fee ) {
			if ( preg_match( '/^Gift card (FIKA-[A-Z0-9-]+) \(delivery\)$/i', $fee->get_name(), $m ) ) {
				$k         = strtolower( $m[1] );
				$use[ $k ] = round( ( $use[ $k ] ?? 0 ) + abs( (float) $fee->get_total() ), 2 );
			}
		}
		return $use;
	}
	// a card in this order has less left than the order takes (spent in another order a moment ago), or was cancelled
	function fika_gc_short( $order ) {
		$had = $order->get_meta( '_fika_gc_spent' );
		foreach ( fika_gc_order_use( $order ) as $code => $amt ) {
			$id = wc_get_coupon_id_by_code( $code );
			clean_post_cache( $id );
			$c = new WC_Coupon( $id );
			if ( $c->get_meta( '_fika_gc_void' ) || $amt - (float) ( is_array( $had ) ? ( $had[ $code ] ?? 0 ) : 0 ) > (float) $c->get_amount() + 0.004 ) {
				return true;
			}
		}
		return false;
	}
	// Moves money between the cards and an order until they agree. Can run any number of times: only the difference with
	// what this order took before (_fika_gc_spent) is moved. $placing: the order is being placed right now.
	function fika_gc_settle( $order, $placing = false ) {
		global $wpdb;
		$off  = ! $placing && $order->has_status( array( 'cancelled', 'refunded', 'failed', 'undelivered', 'trash', 'checkout-draft' ) );
		$want = $off ? array() : fika_gc_order_use( $order );
		$had  = $order->get_meta( '_fika_gc_spent' );
		$had  = is_array( $had ) ? $had : array();
		if ( ! array_filter( $want ) && ! array_filter( $had ) ) {
			return;
		}
		$lock = $wpdb->get_var( "SELECT GET_LOCK('fika_gift_cards', 10)" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one order at a time
		try {
			$move = array();
			foreach ( array_unique( array_merge( array_keys( $want ), array_keys( $had ) ) ) as $code ) {
				$diff = round( ( $want[ $code ] ?? 0 ) - ( $had[ $code ] ?? 0 ), 2 );
				$id   = wc_get_coupon_id_by_code( $code );
				if ( abs( $diff ) < 0.005 || ! $id ) {
					continue;
				}
				clean_post_cache( $id );
				$c    = new WC_Coupon( $id );
				$left = (float) $c->get_amount();
				$move[] = array( $c, $code, $diff, $left );
			}
			if ( ! $move ) {
				return;
			}
			$order->update_meta_data( '_fika_gc_spent', $want ); // written first: never taken twice
			$order->save_meta_data();
			foreach ( $move as list( $c, $code, $diff, $left ) ) {
				$new = max( 0, round( $left - $diff, 2 ) );
				$c->set_amount( $new );
				$c->set_description( preg_replace_callback( '/Balance left: \$[0-9.,]+\./', function () use ( $new ) { return 'Balance left: ' . fika_gc_money( $new ) . '.'; }, (string) $c->get_description() ) );
				$c->save();
				$order->add_order_note( 'Gift card ' . strtoupper( $code ) . ': ' . fika_gc_money( abs( $diff ) ) . ( $diff > 0 ? ' spent on this order, ' : ' given back, ' ) . fika_gc_money( $new ) . ' left on it.'
					. ( $diff > $left + 0.004 ? ' CHECK: it only had ' . fika_gc_money( $left ) . ', so ' . fika_gc_money( $diff - $left ) . ' of this order is not covered.' : '' ) );
			}
		} finally {
			if ( $lock ) {
				$wpdb->query( "SELECT RELEASE_LOCK('fika_gift_cards')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}
	}
	// placing an order: looked at before anything else happens with it, taken after everything else agreed
	add_action( 'woocommerce_store_api_checkout_order_processed', function ( $order ) {
		if ( fika_gc_short( $order ) ) {
			$GLOBALS['fika_gc_failed'][ $order->get_id() ] = 1;
			throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'fika_gc_short', 'This gift card has less left on it than when you opened the page. Please reload the page and try again.', 409 );
		}
	}, 1 );
	add_action( 'woocommerce_store_api_checkout_order_processed', function ( $order ) { fika_gc_settle( $order, true ); }, 999 );
	add_action( 'woocommerce_checkout_order_processed', function ( $order_id, $data = null, $order = null ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
		if ( $order && fika_gc_short( $order ) ) {
			$GLOBALS['fika_gc_failed'][ $order->get_id() ] = 1;
			throw new Exception( 'This gift card has less left on it than when you opened the page. Please reload the page and try again.' );
		}
		$order ? fika_gc_settle( $order, true ) : null;
	}, 1, 3 );
	// an order with nothing left to pay still has to be packed: WooCommerce's cash on delivery calls it "completed" at once,
	// so it would never be packed or sent to RT
	add_filter( 'woocommerce_payment_complete_order_status', function ( $status, $order_id = 0, $order = null ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
		return 'completed' === $status && $order && (float) $order->get_total() <= 0 && $order->needs_processing() && ! fika_gc_order_only( $order ) ? 'processing' : $status;
	}, 20, 3 );
	// any later change to an order (its products, a cancellation, a refund, a parcel that came back): settled again at the end of the request
	function fika_gc_later( $order ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order );
		if ( ! $order instanceof WC_Order || $order->has_status( 'checkout-draft' ) || ! empty( $GLOBALS['fika_gc_settling'] ) ) {
			return;
		}
		if ( ! $order->get_meta( '_fika_gc_spent' ) && ! $order->get_items( 'coupon' ) ) {
			return;
		}
		if ( empty( $GLOBALS['fika_gc_touched'] ) ) {
			add_action( 'shutdown', function () {
				$GLOBALS['fika_gc_settling'] = true;
				foreach ( array_keys( $GLOBALS['fika_gc_touched'] ) as $id ) {
					$o = isset( $GLOBALS['fika_gc_failed'][ $id ] ) ? null : wc_get_order( $id );
					if ( $o instanceof WC_Order && ! $o->has_status( 'checkout-draft' ) ) {
						fika_gc_settle( $o );
					}
				}
			}, 1 );
		}
		$GLOBALS['fika_gc_touched'][ $order->get_id() ] = 1;
	}
	add_action( 'woocommerce_update_order', function ( $id, $order = null ) { fika_gc_later( $order instanceof WC_Order ? $order : $id ); }, 20, 2 );
	add_action( 'woocommerce_trash_order', 'fika_gc_later', 20 );
	add_action( 'woocommerce_untrash_order', 'fika_gc_later', 20 );
	// "Recalculate" on an order (the owner changes its products): the card counts with what this order already took from it
	add_filter( 'woocommerce_order_recalculate_coupons_coupon_object', function ( $c, $code, $item = null, $order = null ) {
		if ( fika_gc_is_card( $c ) && $order instanceof WC_Order ) {
			$had = $order->get_meta( '_fika_gc_spent' );
			$fee = 0;
			foreach ( $order->get_fees() as $f ) { // its delivery line stays as it is, so that part is not free for candy
				$fee += 0 === strcasecmp( $f->get_name(), 'Gift card ' . $code . ' (delivery)' ) ? abs( (float) $f->get_total() ) : 0;
			}
			$c->set_amount( max( 0, round( (float) $c->get_amount() + (float) ( is_array( $had ) ? ( $had[ strtolower( $code ) ] ?? 0 ) : 0 ) - $fee, 2 ) ) );
		}
		return $c;
	}, 20, 4 );

	// the totals of an order (emails, My account): one line for the gift card, and what is left on it
	add_filter( 'woocommerce_get_order_item_totals', function ( $rows, $order ) {
		$use = $order instanceof WC_Order ? array_filter( fika_gc_order_use( $order ) ) : array();
		if ( ! $use || ! isset( $rows['order_total'] ) ) {
			return $rows;
		}
		$cur   = array( 'currency' => $order->get_currency() );
		$other = round( (float) $order->get_total_discount() - array_sum( $use ), 2 );
		foreach ( $order->get_fees() as $id => $fee ) {
			if ( preg_match( '/^Gift card FIKA-.* \(delivery\)$/i', $fee->get_name() ) ) {
				$other += abs( (float) $fee->get_total() );
				unset( $rows[ 'fee_' . $id ] );
			}
		}
		if ( isset( $rows['discount'] ) ) {
			if ( $other > 0.004 ) {
				$rows['discount']['value'] = '-' . wc_price( $other, $cur );
			} else {
				unset( $rows['discount'] );
			}
		}
		$mine = array();
		foreach ( $use as $code => $amt ) {
			$c            = new WC_Coupon( $code );
			$mine[ 'gift_card_' . sanitize_key( $code ) ] = array( 'type' => 'discount', 'label' => 'Gift card:', 'value' => '-' . wc_price( $amt, $cur ), 'meta' => strtoupper( $code ) . ', ' . fika_gc_money( $c->get_amount() ) . ' left on it' );
		}
		$at = array_search( isset( $rows['payment_method'] ) && array_search( 'payment_method', array_keys( $rows ), true ) < array_search( 'order_total', array_keys( $rows ), true ) ? 'payment_method' : 'order_total', array_keys( $rows ), true );
		return array_slice( $rows, 0, $at, true ) + $mine + array_slice( $rows, $at, null, true );
	}, 40, 2 );

	// ======================================= the checkout of a bag of gift cards ========================================
	// nothing is delivered, so no address is asked for. Checkout hides the billing form for every order (fika-checkout.php
	// copies the delivery address into it); for these bags it shows again, with the first and last name only.
	add_filter( 'woocommerce_get_country_locale', function ( $locale ) {
		if ( fika_gc_cart_only() ) {
			foreach ( array( 'company', 'address_1', 'address_2', 'city', 'state', 'postcode' ) as $f ) {
				$locale['LB'][ $f ] = array_merge( $locale['LB'][ $f ] ?? array(), array( 'required' => false, 'hidden' => true ) );
			}
		}
		return $locale;
	}, 40 );
	add_filter( 'body_class', function ( $classes ) {
		if ( function_exists( 'is_checkout' ) && is_checkout() && fika_gc_cart_only() ) {
			$classes[] = 'xm-gc-only'; // the name the Christmas dice know it by, too
		}
		return $classes;
	} );
	add_action( 'wp_footer', function () {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return;
		}
		if ( fika_gc_cart_only() ) {
			// no Fika Club grams, bag drawing, delivery date, "Edit my bag", codes or 10% offer for a gift card; on a phone the summary shows instead of the drawing
			echo '<style>body.xm-gc-only .wp-block-woocommerce-checkout-billing-address-block, body.xm-gc-only .wc-block-checkout__billing-fields { display: block !important; }
body.xm-gc-only :is(.fika-signcard, .fika-freekg, .fika-bagviz, .fika-eta, .fke-btn, .wp-block-woocommerce-checkout-order-summary-coupon-form-block, .wc-block-components-totals-coupon) { display: none !important; }
body.xm-gc-only .wc-block-checkout__sidebar:not(:has(> :not(.fika-bagviz))) { display: none !important; }
body.xm-gc-only .wc-block-checkout:is(.is-mobile, .is-small) .wc-block-checkout__sidebar .wp-block-woocommerce-checkout-order-summary-block { display: block !important; }
</style><script>window.FIKA_FREEKG = window.FIKA_FREEKG || "gift"; (function () { var t; function names() { document.querySelectorAll(".wc-block-checkout__billing-fields .wc-block-components-title, .wc-block-checkout__billing-fields legend").forEach(function (el) { if (/^\s*Billing (address|details)\s*$/i.test(el.textContent)) { el.textContent = "Your name"; } }); } names(); new MutationObserver(function () { clearTimeout(t); t = setTimeout(names, 60); }).observe(document.body, { childList: true, subtree: true }); })();</script>';
		}
		if ( fika_gc_open() || get_option( 'fika_gc_sold' ) ) {
			echo '<script>(function () { var t; function words() { document.querySelectorAll(".wc-block-components-totals-coupon-link, .wc-block-components-totals-coupon .wc-block-components-panel__button, .wc-block-components-totals-coupon__input label").forEach(function (el) { for (var i = 0; i < el.childNodes.length; i++) { var w = el.childNodes[i]; if (w.nodeType === 3 && /^\s*(Add (a )?coupons?|Enter code)\s*$/i.test(w.nodeValue)) { w.nodeValue = "Gift card or code"; } } }); } words(); new MutationObserver(function () { clearTimeout(t); t = setTimeout(words, 120); }).observe(document.body, { childList: true, subtree: true }); })();</script>' . "\n";
		}
	}, 40 );

	// ===================================================== Meta ========================================================
	// Snippet 43 sends "Purchase" when an order is placed. A gift card is only bought once Whish has the money: the shopper's
	// browser details are kept with the order, marked as waiting, and the event goes out when the payment is confirmed.
	add_action( 'woocommerce_store_api_checkout_order_processed', function ( $order ) {
		if ( ! fika_gc_order_has( $order ) || $order->get_meta( '_fika_meta_purchase' ) || ! function_exists( 'fika_meta_active' ) || ! fika_meta_active() || preg_match( '/@example\.com$/i', (string) $order->get_billing_email() ) ) {
			return;
		}
		$order->update_meta_data( '_fika_meta_user', fika_meta_request_user() );
		$order->update_meta_data( '_fika_meta_url', wc_get_checkout_url() );
		$order->update_meta_data( '_fika_meta_purchase', 'wait' );
		$order->save_meta_data();
	}, 5 );
	function fika_gc_meta_paid( $order ) {
		if ( 'wait' === $order->get_meta( '_fika_meta_purchase' ) && function_exists( 'as_enqueue_async_action' ) ) {
			$order->delete_meta_data( '_fika_meta_purchase' );
			$order->save_meta_data();
			as_enqueue_async_action( 'fika_meta_purchase', array( $order->get_id() ), 'fika' );
		}
	}

	// ============================================ the page /gift-cards/ ================================================
	function fika_gc_name_html( $word, $key, $name ) {
		$n = function_exists( 'mb_strlen' ) ? mb_strlen( $name ) : strlen( $name );
		return '<span class="fgc-n' . ( $n > 14 ? ' is-long' : '' ) . '">' . $word . ' <b data-o="' . $key . '">' . esc_html( $name ) . '</b></span>';
	}
	function fika_gc_card_html( $amt, $to, $from, $msg = '' ) {
		$a = fika_gc_amount( $amt );
		return '<div class="fgc-cw"><div class="fgc-card is-' . fika_gc_tone( $amt ) . '">'
			. '<img class="fgc-art" src="' . esc_url( FIKA_GC_ART ) . '" width="1120" height="706" alt="" decoding="async" fetchpriority="high">'
			. FIKA_GC_LOGO
			. '<div class="fgc-face"><span class="fgc-k">Gift card</span><span class="fgc-v' . ( strlen( $a ) > 4 ? ' is-long' : '' ) . '" data-o="v">' . esc_html( $a ) . '</span>'
			. fika_gc_name_html( 'For', 'to', $to ) . fika_gc_name_html( 'From', 'from', $from ) . '</div></div>'
			. '<p class="fgc-slip" data-o="msg">' . esc_html( $msg ) . '</p></div>';
	}
	function fika_gc_steps_html() {
		$steps = array(
			array( 'Choose', 'Pick the amount and write a few words of your own.' ),
			array( 'Pay with Whish', 'Send it to ' . FIKA_GC_WHISH . '. Your order waits until we see the payment.' ),
			array( 'We email the card', 'To them or to you, as soon as the payment is confirmed.' ),
			array( 'They pick their candy', 'It pays for candy and delivery, in one order or several, for ' . FIKA_GC_MONTHS . ' months.' ),
		);
		$out = '';
		foreach ( $steps as $s ) {
			$out .= '<li><b>' . esc_html( $s[0] ) . '</b>' . esc_html( $s[1] ) . '</li>';
		}
		return '<section class="fika-sec fika-whitebg fgc-how"><div class="fika-inner"><h2 class="fika-h2">How it works</h2><ol class="fgc-steps">' . $out . '</ol></div></section>';
	}
	function fika_gc_form_html() {
		$picks = '';
		foreach ( FIKA_GC_PICKS as $n ) {
			$picks .= '<label class="fgc-opt"><input type="radio" name="pick" value="' . (int) $n . '"' . checked( 25, $n, false ) . '><span>$' . (int) $n . '</span></label>';
		}
		return '<form class="fgc-sheet" id="fgcForm" novalidate>'
			. '<div class="fgc-bag" data-o="bag" hidden></div>'
			. '<fieldset><legend class="fgc-h">How much?</legend><div class="fgc-picks">' . $picks . '</div>'
			. '<div class="fgc-own"><b aria-hidden="true">$</b><input class="fgc-f" type="text" name="own" inputmode="decimal" autocomplete="off" maxlength="7" placeholder="Or any amount from ' . FIKA_GC_MIN . ' to ' . FIKA_GC_MAX . '" aria-label="Or any amount from ' . FIKA_GC_MIN . ' to ' . FIKA_GC_MAX . ' dollars"></div><p class="fgc-err" role="alert" data-o="e-own"></p></fieldset>'
			. '<fieldset><legend class="fgc-h">Who is it for?</legend><div class="fgc-two">'
			. '<div><label class="fgc-l" for="fgcTo">Their name</label><input class="fgc-f" type="text" id="fgcTo" name="to" maxlength="30" autocomplete="off"><p class="fgc-err" role="alert" data-o="e-to"></p></div>'
			. '<div><label class="fgc-l" for="fgcFrom">Your name</label><input class="fgc-f" type="text" id="fgcFrom" name="from" maxlength="30" autocomplete="given-name"><p class="fgc-err" role="alert" data-o="e-from"></p></div></div>'
			. '<div class="fgc-row"><label class="fgc-l" for="fgcMsg">A few words <small>(optional)</small><small class="fgc-count" data-o="count" aria-hidden="true">0 / 140</small></label><textarea class="fgc-f" id="fgcMsg" name="msg" maxlength="140" rows="2"></textarea></div></fieldset>'
			. '<fieldset><legend class="fgc-h">Where do we send it?</legend><div class="fgc-send">'
			. '<label class="fgc-opt"><input type="radio" name="send" value="mail" checked><span><b>To them</b><small>We email it as soon as your payment is confirmed</small></span></label>'
			. '<label class="fgc-opt"><input type="radio" name="send" value="me"><span><b>To me</b><small>You pass it on yourself, on WhatsApp or printed</small></span></label></div>'
			. '<div class="fgc-row" data-o="mail"><label class="fgc-l" for="fgcMail">Their email</label><input class="fgc-f" type="email" id="fgcMail" name="email" maxlength="120" autocomplete="off" inputmode="email" autocapitalize="off" spellcheck="false"><p class="fgc-err" role="alert" data-o="e-email"></p></div></fieldset>'
			. '<p class="fgc-err" role="alert" data-o="e-all"></p><button type="submit" class="fgc-go">Continue to checkout</button>'
			. '<p class="fgc-note">Gift cards are paid in advance with Whish Money.</p>'
			. '<noscript><p class="fgc-err">Please switch on JavaScript to buy a gift card.</p></noscript></form>';
	}
	function fika_gc_page_html() {
		return '<div class="fika-hero fgc-hero" id="gift-cards"><div class="fgc-in"><div class="fgc-left">'
			. '<div class="fgc-top"><h1 class="fgc-h1">A Fika gift card</h1><p class="fgc-lead">They choose their own Swedish pick-and-mix, delivered across Lebanon.</p></div>'
			. '<div class="fgc-show" data-fgc-live>' . fika_gc_card_html( 25, 'someone sweet', 'you' ) . '</div></div>'
			. fika_gc_form_html() . '</div></div><!--fgc-split-->' . fika_gc_steps_html();
	}
	// the pay page; $o: fika_gc_order_view() or fika_gc_sample()
	function fika_gc_pay_html( $o ) {
		$e    = 'esc_html';
		$one  = 1 === count( $o['cards'] ) ? $o['cards'][0] : null;
		$mine = $one && 'me' === $one['send'];
		$rows = function () use ( $o ) {
			$out = '';
			foreach ( fika_gc_pay_rows( $o['no'], $o['total'] ) as $r ) {
				$out .= '<div><div><dt>' . esc_html( $r[0] ) . '</dt><dd>' . esc_html( $r[1] ) . '</dd></div><button type="button" class="fgc-copy" data-copy="' . esc_attr( $r[2] ) . '" aria-label="Copy: ' . esc_attr( $r[0] ) . '">Copy</button></div>';
			}
			return '<dl class="fgc-pay">' . $out . '</dl>';
		};
		$after = $one ? ( $mine ? 'the card is emailed to you, to pass on' : 'the card is emailed to ' . $one['to'] ) : 'the cards are emailed';
		$help = '<p class="fgc-note">Need a hand? <a href="' . esc_url( fika_gc_wa( 'Hi Fika, about my gift card, order ' . $o['no'] . ': ' ) ) . '" target="_blank" rel="noopener">Write to us on WhatsApp</a></p>';
		if ( 'wait' === $o['state'] ) {
			$in = '<h1 class="fgc-h2">Send $' . $e( number_format( $o['total'], 2 ) ) . ' with Whish</h1><p class="fgc-p">Open your Whish app and send the payment to us. As soon as we see it, ' . $e( $after ) . '.</p>' . $rows()
				. '<p class="fgc-err" role="alert"></p><button type="button" class="fgc-go" data-fgc-told>I have sent it</button>'
				. '<p class="fgc-note">We keep your order for ' . FIKA_GC_HOLD_HOURS . ' hours. If no payment arrives, it is cancelled and nothing is sent.</p>' . $help;
		} elseif ( 'told' === $o['state'] ) {
			$in = '<h1 class="fgc-h2">Thank you, we are checking</h1><p class="fgc-p">You are done here. We look for your payment ourselves, and once we see it, ' . $e( $after ) . '.</p>'
				. '<details class="fgc-fold"><summary>Show the payment details again</summary>' . $rows() . '</details>' . $help;
		} elseif ( 'paid' === $o['state'] ) {
			$in = '<h1 class="fgc-h2">Paid, thank you</h1>';
			foreach ( $o['cards'] as $c ) {
				$in .= '<p class="fgc-p">' . ( 'me' === $c['send'] ? 'The card for ' . $e( $c['to'] ) . ' is in your email. Forward it, or send the code yourself.' : ( $c['sent'] ? 'We emailed the card to ' . $e( $c['to'] ) . ', at ' . $e( $c['email'] ) . '. If it does not turn up, you can send the code yourself.' : 'We could not email the card to ' . $e( $c['to'] ) . '. Please send the code yourself.' ) ) . '</p>'
					. '<dl class="fgc-pay"><div><div><dt>Code for ' . $e( fika_gc_amount( $c['amount'] ) ) . '</dt><dd>' . $e( $c['code'] ) . '</dd></div><button type="button" class="fgc-copy" data-copy="' . esc_attr( $c['code'] ) . '" aria-label="Copy the code">Copy</button></div><div><div><dt>Valid until</dt><dd>' . $e( $c['until'] ) . '</dd></div></div></dl>'
					. ( 'me' === $c['send'] || ! $c['sent'] ? '<a class="fgc-go" href="' . esc_url( fika_gc_share( $c ) ) . '" target="_blank" rel="noopener">Send it on WhatsApp</a>' : '' );
			}
			$in .= $help;
		} else {
			$in = '<h1 class="fgc-h2">This order was cancelled</h1><p class="fgc-p">No payment arrived, so nothing was sent. If you did pay, please write to us and we put it right.</p><a class="fgc-go" href="/gift-cards/">Choose a gift card</a>' . $help;
		}
		$cards = '';
		foreach ( $o['cards'] as $c ) {
			$cards .= fika_gc_card_html( $c['amount'], $c['to'], $c['from'], $c['msg'] );
		}
		return '<div class="fika-hero fgc-hero fgc-payhero"><div class="fgc-in"><div class="fgc-left"><div class="fgc-show fgc-more">' . $cards . '</div></div>'
			. '<div class="fgc-sheet" data-fgc-pay="' . esc_attr( $o['state'] ) . '" data-id="' . esc_attr( $o['id'] ) . '" data-key="' . esc_attr( $o['key'] ) . '"><p class="fgc-no">Order #' . $e( $o['no'] ) . '</p>' . $in . '</div></div></div>';
	}

	function fika_gc_page() {
		return ! empty( $GLOBALS['fika_gc_page'] );
	}
	// /gift-cards/ is no page of its own in WordPress: it is drawn in About us's place, with its own content. 'form', or an
	// order's pay page (which works for its buyer even when gift cards are hidden). Else the address stays "page not found".
	add_filter( 'request', function ( $vars ) {
		// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		if ( is_admin() || 'gift-cards' !== trim( (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' ) ) {
			return $vars;
		}
		$pay = null;
		if ( isset( $_GET['pay'] ) ) {
			$order = fika_gc_order_by( $_GET );
			if ( $order ) {
				$pay = fika_gc_order_view( $order );
			} elseif ( 'sample' === $_GET['pay'] && fika_gc_previewing() ) {
				$pay = fika_gc_sample( $_GET['as'] ?? 'wait', 'me' === ( $_GET['send'] ?? '' ) ? 'me' : 'mail', max( FIKA_GC_MIN, min( FIKA_GC_MAX, (float) ( $_GET['amount'] ?? 25 ) ) ) );
			}
		}
		// phpcs:enable
		if ( ! $pay && ! fika_gc_open() ) {
			return $vars;
		}
		$GLOBALS['fika_gc_page'] = $pay ? $pay : 'form';
		return array( 'page_id' => FIKA_GC_FRAME );
	} );
	add_action( 'template_redirect', function () {
		if ( fika_gc_previewing() || ( fika_gc_page() && ( is_array( $GLOBALS['fika_gc_page'] ) || ! fika_gc_live() ) ) ) {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			do_action( 'litespeed_control_set_nocache', 'fika gift cards: private page' );
			nocache_headers();
		}
	}, 0 );
	// its own name, address and share picture; no "this is About us" signs
	add_action( 'wp', function () {
		if ( fika_gc_page() ) {
			foreach ( array( 'rel_canonical' => 10, 'wp_shortlink_wp_head' => 10, 'wp_oembed_add_discovery_links' => 10, 'rest_output_link_wp_head' => 10, 'feed_links_extra' => 3 ) as $f => $p ) {
				remove_action( 'wp_head', $f, $p );
			}
			remove_action( 'template_redirect', 'rest_output_link_header', 11 );
			remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
		}
	} );
	add_action( 'wp_head', function () {
		if ( ! fika_gc_page() ) {
			return;
		}
		$title = 'Gift cards · Fika';
		$desc  = 'A Fika gift card: Swedish pick-and-mix they choose themselves, delivered across Lebanon. Any amount from $' . FIKA_GC_MIN . ' to $' . FIKA_GC_MAX . ', sent by email.';
		$url   = home_url( '/gift-cards/' );
		$img   = home_url( FIKA_GC_FILES . 'share.jpg' );
		foreach ( array(
			array( 'name', 'description', $desc ),
			array( 'property', 'og:type', 'website' ),
			array( 'property', 'og:site_name', 'Fika' ),
			array( 'property', 'og:locale', 'en_US' ),
			array( 'property', 'og:title', $title ),
			array( 'property', 'og:description', $desc ),
			array( 'property', 'og:url', $url ),
			array( 'property', 'og:image', $img ),
			array( 'property', 'og:image:width', 1200 ),
			array( 'property', 'og:image:height', 630 ),
			array( 'property', 'og:image:alt', 'A Fika gift card with Swedish candy on it' ),
			array( 'name', 'twitter:card', 'summary_large_image' ),
			array( 'name', 'twitter:title', $title ),
			array( 'name', 'twitter:description', $desc ),
			array( 'name', 'twitter:image', $img ),
		) as $t ) {
			printf( "<meta %s=\"%s\" content=\"%s\" />\n", $t[0], esc_attr( $t[1] ), esc_attr( $t[2] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
	}, 2 );
	add_filter( 'wp_robots', function ( $r ) {
		return fika_gc_page() && ( is_array( $GLOBALS['fika_gc_page'] ) || ! fika_gc_live() ) ? array( 'noindex' => true, 'nofollow' => true ) : $r;
	}, 99 );
	add_filter( 'document_title_parts', function ( $parts ) {
		if ( fika_gc_page() ) {
			$parts['title'] = is_array( $GLOBALS['fika_gc_page'] ) ? 'Your gift card order' : 'Gift cards';
		}
		return $parts;
	}, 99 );
	add_filter( 'body_class', function ( $classes ) {
		if ( fika_gc_page() ) {
			$classes   = array_values( array_diff( $classes, array( 'page-id-' . FIKA_GC_FRAME ) ) );
			$classes[] = fika_gc_xmas() && ! is_array( $GLOBALS['fika_gc_page'] ) ? 'xm-gc-pagebody' : 'fgc-page';
		}
		return $classes;
	} );
	// put together like every Fika page: top, first screen, header script, the rest, bag, footer
	add_filter( 'the_content', function ( $content ) {
		if ( ! fika_gc_page() || ! in_the_loop() || ! is_main_query() || get_the_ID() !== FIKA_GC_FRAME ) {
			return $content;
		}
		$pay   = is_array( $GLOBALS['fika_gc_page'] ) ? $GLOBALS['fika_gc_page'] : null;
		$block = function ( $id ) { return '<!-- wp:block {"ref":' . $id . '} /-->' . "\n\n"; };
		$html  = function ( $h ) { return '' === $h ? '' : "<!-- wp:html -->\n" . $h . "\n<!-- /wp:html -->\n\n"; };
		if ( ! $pay && fika_gc_xmas() ) {
			return $block( 239 ) . $html( fika_xm_gc_page_html() ) . $block( 242 );
		}
		list( $hero, $rest ) = array_pad( explode( '<!--fgc-split-->', $pay ? fika_gc_pay_html( $pay ) : fika_gc_page_html(), 2 ), 2, '' );
		return $block( 239 ) . $html( '<style>' . FIKA_GC_CSS . '</style>' . $hero ) . $block( 240 ) . $html( $rest ) . $block( 241 ) . $block( 242 );
	}, 0 );
	add_action( 'wp_footer', function () {
		$key = ! fika_gc_live() && fika_gc_previewing() ? FIKA_GC_KEY : '';
		if ( fika_gc_page() && ( is_array( $GLOBALS['fika_gc_page'] ) || ! fika_gc_xmas() ) ) {
			echo '<script>window.FIKA_GC = ' . wp_json_encode( array( 'min' => FIKA_GC_MIN, 'max' => FIKA_GC_MAX, 'checkout' => fika_gc_checkout_url(), 'key' => $key ) ) . ';</script><script>' . FIKA_GC_JS . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( $key ) { // the preview link: links on the page keep the key
			echo '<script>document.addEventListener("click", function (e) { var a = e.target.closest ? e.target.closest("a[href]") : null, k = ' . wp_json_encode( $key ) . '; if (!a || a.host !== location.host || a.getAttribute("href").charAt(0) === "#" || /^\/wp-/.test(a.pathname)) { return; } var u = new URL(a.href); u.searchParams.set("fika_gc_preview", k); a.href = u.href; }, true);</script>' . "\n";
		}
	}, 45 );
	// "Gift cards" in the menu and the footer of every page, before About us (in the Christmas look its own script adds them)
	add_filter( 'render_block_core/block', function ( $html, $block ) {
		$ref = (int) ( $block['attrs']['ref'] ?? 0 );
		if ( ( 239 !== $ref && 242 !== $ref ) || ! fika_gc_open() || fika_gc_xmas() || false !== strpos( $html, 'xm-gc-link' ) ) {
			return $html;
		}
		$a = '<a class="xm-gc-link" href="/gift-cards/">Gift cards</a>';
		return 239 === $ref
			? preg_replace( '#(?=<a\b[^>]*\bhref="/about-us/")#', $a . "\n", $html, 1 )
			: preg_replace( '#(?=<li\b[^>]*>\s*<a\b[^>]*\bhref="/about-us/")#', '<li>' . $a . '</li>' . "\n", $html, 1 );
	}, 10, 2 );

	// ============================================ WooCommerce > Fika gift cards =========================================
	add_action( 'admin_menu', function () {
		$n = 0;
		if ( current_user_can( 'manage_woocommerce' ) && get_option( 'fika_gc_seen' ) ) {
			$n = count( fika_gc_waiting() );
		}
		add_submenu_page( 'woocommerce', 'Fika gift cards', 'Fika gift cards' . ( $n ? ' <span class="awaiting-mod">' . $n . '</span>' : '' ), 'manage_woocommerce', 'fika-gift-cards', 'fika_gc_admin' );
	}, 61 );
	// orders waiting for Whish, and those cancelled for not paying in the last 14 days (a payment can arrive late)
	function fika_gc_waiting( $late = false ) {
		return array_values( array_filter( wc_get_orders( array( 'limit' => 100, 'type' => 'shop_order', 'payment_method' => 'fika_whish', 'status' => $late ? array( 'wc-cancelled' ) : array( 'wc-on-hold', 'wc-pending' ), 'date_created' => '>' . ( time() - ( $late ? 14 : 120 ) * DAY_IN_SECONDS ) ) ), function ( $o ) { return fika_gc_order_has( $o ); } ) );
	}
	add_action( 'woocommerce_order_status_on-hold', function ( $id, $order = null ) {
		if ( $order instanceof WC_Order && 'fika_whish' === $order->get_payment_method() && ! get_option( 'fika_gc_seen' ) ) {
			update_option( 'fika_gc_seen', 1, true );
		}
	}, 20, 2 );
	add_action( 'admin_post_fika_gc', function () {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'Not allowed.', 403 );
		}
		check_admin_referer( 'fika_gc' );
		$say = '';
		if ( isset( $_POST['mode'] ) ) {
			update_option( 'fika_gc_mode', 'on' === $_POST['mode'] ? 'on' : 'preview', true );
			$say = 'on' === $_POST['mode'] ? 'on' : 'off';
		} elseif ( isset( $_POST['paid'] ) ) {
			$o = wc_get_order( absint( $_POST['paid'] ) );
			if ( $o instanceof WC_Order && fika_gc_order_has( $o ) && $o->has_status( array( 'on-hold', 'pending', 'cancelled' ) ) ) {
				$o->set_date_paid( time() );
				$o->update_status( 'processing', 'Whish payment confirmed in WooCommerce > Fika gift cards.', true );
				$say = 'paid-' . $o->get_order_number();
			}
		} elseif ( isset( $_POST['drop'] ) ) {
			$o = wc_get_order( absint( $_POST['drop'] ) );
			if ( $o instanceof WC_Order && fika_gc_order_has( $o ) && $o->has_status( array( 'on-hold', 'pending' ) ) ) {
				$o->update_status( 'cancelled', 'No payment: cancelled in WooCommerce > Fika gift cards.', true );
				$say = 'drop-' . $o->get_order_number();
			}
		}
		wp_safe_redirect( add_query_arg( 'say', $say, fika_gc_admin_url() ) );
		exit;
	} );
	function fika_gc_admin() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$say  = isset( $_GET['say'] ) ? sanitize_text_field( wp_unslash( $_GET['say'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$form = function ( $name, $value, $text, $class, $ask = '' ) {
			return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:0 6px 0 0"' . ( $ask ? ' onsubmit="return confirm(' . esc_attr( wp_json_encode( $ask ) ) . ')"' : '' ) . '><input type="hidden" name="action" value="fika_gc">' . wp_nonce_field( 'fika_gc', '_wpnonce', true, false )
				. '<button class="button ' . $class . '" name="' . $name . '" value="' . esc_attr( $value ) . '">' . esc_html( $text ) . '</button></form>';
		};
		$link = home_url( '/gift-cards/?fika_gc_preview=' . FIKA_GC_KEY );
		echo '<div class="wrap"><h1>Fika gift cards</h1>';
		if ( preg_match( '/^(paid|drop)-(\w+)$/', $say, $m ) ) {
			echo '<div class="notice notice-success"><p>' . esc_html( 'paid' === $m[1] ? 'Order #' . $m[2] . ': the payment is confirmed and the card is made. Its code and email are below and in the order notes.' : 'Order #' . $m[2] . ' is cancelled. No card was made.' ) . '</p></div>';
		} elseif ( 'on' === $say || 'off' === $say ) {
			echo '<div class="notice notice-success"><p>' . ( 'on' === $say ? 'Gift cards are on for everyone.' : 'Gift cards are hidden again. Cards already sold keep working.' ) . '</p></div>';
		}
		if ( ! fika_gc_product_id() ) {
			echo '<div class="notice notice-error"><p>The product with SKU "' . esc_html( FIKA_GC_SKU ) . '" is missing, so gift cards cannot be sold.</p></div>';
		}
		$live = fika_gc_live();
		echo '<div class="card" style="max-width:none"><h2>' . ( $live ? 'On for everyone' : 'Preview only: customers do not see gift cards' ) . '</h2><p>Page: <a href="' . esc_url( $live ? home_url( '/gift-cards/' ) : $link ) . '" target="_blank" rel="noopener">' . esc_html( $live ? home_url( '/gift-cards/' ) : 'open the private preview' ) . '</a>. '
			. '$' . (int) FIKA_GC_MIN . ' to $' . (int) FIKA_GC_MAX . ', valid ' . (int) FIKA_GC_MONTHS . ' months, paid with Whish to ' . esc_html( FIKA_GC_WHISH ) . '.</p><p>'
			. ( $live ? $form( 'mode', 'preview', 'Hide gift cards', '', 'Hide gift cards from customers? Cards already sold keep working.' ) : $form( 'mode', 'on', 'Switch on for everyone', 'button-primary', 'Show gift cards to every customer?' ) ) . '</p></div>';

		$row = function ( $o, $late ) use ( $form ) {
			$l = array_map( function ( $x ) { return fika_gc_amount( $x[1]['amount'] ) . ' for ' . $x[1]['to'] . ' (' . ( 'mail' === $x[1]['send'] ? $x[1]['email'] : 'sent to the buyer' ) . ')'; }, fika_gc_lines( $o ) );
			$t = (int) $o->get_meta( '_fika_gc_told' );
			echo '<tr id="o' . (int) $o->get_id() . '"><td><a href="' . esc_url( $o->get_edit_order_url() ) . '"><b>#' . esc_html( $o->get_order_number() ) . '</b></a><br>' . esc_html( $o->get_date_created() ? $o->get_date_created()->date_i18n( 'j M, H:i' ) : '' ) . '</td><td>' . esc_html( trim( $o->get_billing_first_name() . ' ' . $o->get_billing_last_name() ) ) . '<br>' . esc_html( $o->get_billing_phone() ) . '</td><td>' . esc_html( implode( '; ', $l ) )
				. '</td><td><b>' . esc_html( fika_gc_money( $o->get_total() ) ) . '</b><br>note: Fika ' . esc_html( $o->get_order_number() ) . '</td><td>' . ( $t ? '<b>Says it is sent</b><br>' . esc_html( wp_date( 'j M, H:i', $t ) ) : ( $late ? 'Cancelled' : 'Not yet' ) ) . '</td><td>'
				. $form( 'paid', $o->get_id(), 'Payment arrived', 'button-primary', 'Has ' . fika_gc_money( $o->get_total() ) . ' arrived in Whish for order #' . $o->get_order_number() . '? The card is made and emailed right away.' ) . ( $late ? '' : $form( 'drop', $o->get_id(), 'Cancel', '', 'Cancel order #' . $o->get_order_number() . '? No card is made.' ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		};
		$head = '<table class="widefat striped"><thead><tr><th>Order</th><th>Buyer</th><th>Gift card</th><th>In Whish</th><th>Buyer says</th><th></th></tr></thead><tbody>';
		$wait = fika_gc_waiting();
		echo '<h2>Waiting for a Whish payment</h2>';
		if ( $wait ) {
			usort( $wait, function ( $a, $b ) { return (int) (bool) $b->get_meta( '_fika_gc_told' ) <=> (int) (bool) $a->get_meta( '_fika_gc_told' ) ?: $a->get_id() <=> $b->get_id(); } );
			echo $head; // phpcs:ignore WordPress.Security.EscapeOutput
			foreach ( $wait as $o ) {
				$row( $o, false );
			}
			echo '</tbody></table>';
		} else {
			echo '<p>None.</p>';
		}
		$late = fika_gc_waiting( true );
		if ( $late ) {
			echo '<h2>Cancelled in the last 14 days</h2><p>If the money arrives after all, "Payment arrived" still makes and sends the card.</p>' . $head; // phpcs:ignore WordPress.Security.EscapeOutput
			foreach ( $late as $o ) {
				$row( $o, true );
			}
			echo '</tbody></table>';
		}

		$ids  = get_posts( array( 'post_type' => 'shop_coupon', 'post_status' => 'any', 'numberposts' => 500, 'fields' => 'ids', 'meta_key' => '_fika_gc', 'orderby' => 'ID', 'order' => 'DESC' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$sum  = array( 0, 0, 0 );
		$body = '';
		foreach ( $ids as $id ) {
			$c    = new WC_Coupon( $id );
			$v    = (float) $c->get_meta( '_fika_gc_value' );
			$left = (float) $c->get_amount();
			$exp  = $c->get_date_expires();
			$dead = $c->get_meta( '_fika_gc_void' ) ? 'not active' : ( $exp && $exp->getTimestamp() < time() ? 'expired' : ( $left <= 0 ? 'used up' : '' ) );
			$o    = wc_get_order( (int) $c->get_meta( '_fika_gc_order' ) );
			$sum[0] += $v;
			$sum[1] += $v - $left;
			$sum[2] += '' === $dead ? $left : 0;
			$who   = preg_match( '/ for (.+), order #/', (string) $c->get_description(), $m ) ? $m[1] : '';
			$body .= '<tr><td><a href="' . esc_url( get_edit_post_link( $id ) ) . '"><code>' . esc_html( strtoupper( $c->get_code() ) ) . '</code></a></td><td>' . esc_html( $who ) . '</td><td>' . esc_html( fika_gc_money( $v ) ) . '</td><td><b>' . esc_html( fika_gc_money( $left ) ) . '</b></td><td>' . esc_html( $exp ? $exp->date_i18n( 'j M Y' ) : '' ) . ( $dead ? '<br><b>' . esc_html( $dead ) . '</b>' : '' ) . '</td><td>' . ( $o instanceof WC_Order ? '<a href="' . esc_url( $o->get_edit_order_url() ) . '">#' . esc_html( $o->get_order_number() ) . '</a>' : '' ) . '</td></tr>';
		}
		echo '<h2>Cards sold</h2>';
		if ( $body ) {
			echo '<p>Sold: <b>' . esc_html( fika_gc_money( $sum[0] ) ) . '</b>. Spent: <b>' . esc_html( fika_gc_money( $sum[1] ) ) . '</b>. Still owed in candy: <b>' . esc_html( fika_gc_money( $sum[2] ) ) . '</b>.</p><table class="widefat striped"><thead><tr><th>Code</th><th>For, from</th><th>Value</th><th>Left</th><th>Valid until</th><th>Order</th></tr></thead><tbody>' . $body . '</tbody></table>'; // phpcs:ignore WordPress.Security.EscapeOutput
		} else {
			echo '<p>None yet.</p>';
		}
		echo '</div>';
	}

	// every gift card email as the shop makes it, never sent (shop managers): GET /wp-json/fika/v1/giftcard-email?mail=card|confirmed|hold|cancelled|new|told&send=mail|me&amount=25&xmas=1
	add_action( 'rest_api_init', function () {
		register_rest_route( 'fika/v1', '/giftcard-email', array(
			'methods'             => 'GET',
			'permission_callback' => function () { return current_user_can( 'manage_woocommerce' ); },
			'callback'            => function ( $req ) {
				try {
					if ( $req->get_param( 'xmas' ) ) {
						$GLOBALS['fika_xm_mail_force'] = true;
					}
					$send = 'me' === $req->get_param( 'send' ) ? 'me' : 'mail';
					$amt  = max( FIKA_GC_MIN, min( FIKA_GC_MAX, (float) ( $req->get_param( 'amount' ) ? $req->get_param( 'amount' ) : 25 ) ) );
					$g    = fika_gc_sample( 'wait', $send, $amt )['cards'][0];
					$mail = 'confirmed' === $req->get_param( 'send' ) ? 'confirmed' : (string) $req->get_param( 'mail' );
					// an order that is never saved
					$o = new WC_Order();
					foreach ( array( 'billing_first_name' => 'Lea', 'billing_last_name' => 'Test', 'billing_email' => 'lea@example.com', 'billing_phone' => '70 000 000', 'payment_method' => 'fika_whish', 'payment_method_title' => 'Whish Money', 'currency' => 'USD' ) as $k => $v ) {
						$o->{'set_' . $k}( $v );
					}
					$it = new WC_Order_Item_Product();
					$it->set_product( wc_get_product( fika_gc_product_id() ) );
					$it->set_name( 'Fika gift card ' . fika_gc_amount( $amt ) );
					$it->set_quantity( 1 );
					$it->set_subtotal( $amt );
					$it->set_total( $amt );
					$show = array( 'For' => $g['to'], 'From' => $g['from'], 'Message' => $g['msg'], 'Sent to' => 'mail' === $send ? $g['email'] : 'the buyer, to pass on' );
					if ( 'confirmed' === $mail ) {
						$show += array( 'Gift card code' => $g['code'], 'Valid until' => $g['until'] );
					}
					foreach ( $show + array( '_fika_gc' => $g ) as $k => $v ) {
						$it->add_meta_data( $k, $v );
					}
					foreach ( $it->get_meta_data() as $k => $m ) {
						$m->id = $k + 1; // WooCommerce prints only saved lines; these never are
					}
					$o->add_item( $it );
					$o->set_total( $amt );
					$o->set_date_created( time() );
					$o->set_status( 'confirmed' === $mail ? 'processing' : ( 'cancelled' === $mail ? 'cancelled' : 'on-hold' ) );
					add_filter( 'woocommerce_order_number', $no = function () { return '1234'; }, 99 );
					$cls = array( 'confirmed' => 'WC_Email_Customer_Processing_Order', 'hold' => 'WC_Email_Customer_On_Hold_Order', 'cancelled' => 'WC_Email_Customer_Cancelled_Order', 'new' => 'WC_Email_New_Order' )[ $mail ] ?? '';
					if ( '' !== $cls ) {
						$all = WC()->mailer()->get_emails();
						if ( empty( $all[ $cls ] ) ) {
							return new WP_REST_Response( array( 'error' => 'WooCommerce has no such email' ), 404 );
						}
						$m         = $all[ $cls ];
						$m->object = $o;
						$m->placeholders['{order_date}']   = wc_format_datetime( new WC_DateTime() );
						$m->placeholders['{order_number}'] = '1234';
						$subject = $m->get_subject();
						$html    = $m->get_content_html();
						$on      = $m->is_enabled();
					} else {
						$m = fika_gc_mailer_email();
						if ( 'told' === $mail ) {
							$subject = 'Whish payment sent: gift card order #1234, ' . fika_gc_money( $amt );
							$html    = fika_gc_frame( $m, 'Please check Whish', fika_gc_owner_html( $o, true ) );
						} else {
							$exp = ( new DateTime( 'now', wp_timezone() ) )->modify( '+' . FIKA_GC_MONTHS . ' months' );
							list( $subject, $html ) = fika_gc_render( $m, $g, $g['code'], $amt, $exp, $o );
						}
						$on = true;
					}
					remove_filter( 'woocommerce_order_number', $no, 99 );
					return new WP_REST_Response( array( 'subject' => $subject, 'enabled' => $on, 'html' => apply_filters( 'woocommerce_mail_content', $m->style_inline( $html ) ) ) );
				} catch ( Throwable $e ) {
					return new WP_REST_Response( array( 'error' => $e->getMessage() . ' @' . basename( $e->getFile() ) . ':' . $e->getLine() ), 500 );
				}
			},
		) );
	} );
}
