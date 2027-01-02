# WooCommerce setup (2026-10-06)

Installed and activated through the REST API (WooCommerce 11.1.2).

- Store country: Lebanon (LB); sells to Lebanon only; currency USD; taxes off.
- Payments: Cash on delivery enabled ("Pay in cash when your sweets arrive.").
- Shipping: zone "Lebanon" (country LB), flat rate "Delivery" $5.
- Pages created by WooCommerce: Cart (86), Checkout (87), My account (88),
  Refund and Returns Policy (89, draft). The existing Shop page (40) was not changed;
  no WooCommerce shop page is assigned.

## Catalogue (created 2026-10-06)

Categories: Pick & Mix (17, slug pick-and-mix), Ready Mix (18, slug ready-mix).
Tags: Pork Gelatin (19, slug pork-gelatin), Gelatin Free (20, slug gelatin-free).

| ID | Product | Price | Category | Tag | Menu order |
|----|---------|-------|----------|-----|------------|
| 90 | Fizzy Cola | $2.50 / 100 g | Pick & Mix | Pork Gelatin | 1 |
| 91 | Loose Teeth | $2.50 / 100 g | Pick & Mix | Pork Gelatin | 2 |
| 92 | Fizzy Pop | $2.50 / 100 g | Pick & Mix | Pork Gelatin | 3 |
| 93 | Raspberry Bites | $2.50 / 100 g | Pick & Mix | Pork Gelatin | 4 |
| 94 | Ready Sweet & Sour Mix | $12.50 / 500 g bag | Ready Mix | Gelatin Free | 1 |
| 95 | Ready Sour Mix | $12.50 / 500 g bag | Ready Mix | Gelatin Free | 2 |
| 96 | Ready Sweet Mix | $12.50 / 500 g bag | Ready Mix | Gelatin Free | 3 |

The four "Sample candy" placeholders from the page's fallback list were not added.
None of the products has a photo yet; cards show the drawn jelly-bean placeholder.

## Full catalogue published (2026-10-06)

34 products live: 31 Pick & Mix candies ($2.50 / 100 g; sub-categories Sweet (21) and Sour (22))
and 3 Ready Mixes ($12.50 / 500 g bag): Sweet Mix (96), Sweet & Sour Mix (94), Sour Mix (95).
Pork Gelatin: Fizzy Cola (90), Loose Teeth (91), Fizzy Pop (92), Raspberry Bites (93).
Every other product is tagged Gelatin Free. Photo mapping: wordpress/catalogue-images.json.

## Adding a new candy (WordPress dashboard)

1. Products -> Add New Product. Type the name.
2. Product data -> General -> Regular price: price per 100 g (Pick & Mix) or per 500 g bag (Ready Mix).
3. Product categories (right side): tick Pick & Mix or Ready Mix.
4. Product tags: Pork Gelatin or Gelatin Free.
5. Product image (right side): set the photo (square, plain background works best).
6. Product data -> Advanced -> Menu order: position in the carousel (1 = first).
7. Publish. It appears on the home page on the next page load.
To hide a candy without deleting it: set it to Draft, or Inventory -> Stock status -> Out of stock
(out-of-stock products still show; use Draft to hide).

Page fix on 2026-10-06: the gelatin check now treats "gelatin free" / "gelatin-free" / "gelatinless"
as no gelatin (before, only "free gelatin" / "no gelatin" word orders were recognised).

How the home page carousels read products (Store API `/wp-json/wc/store/v1/products`):
- Mix your own: products NOT in a category whose name/slug contains "ready"; price = per 100 g.
- Ready-Mix: products in a category containing "ready"; price = one 500 g bag.
- A tag/category containing "gelatin" shows the Pork Gelatin label
  (unless it says gelatin free / no gelatin / non gelatin).
- First product image is the card photo; order follows Menu order.
- Until WooCommerce has products, the pages show the fallback list written in the page script.

## Checkout connection (2026-10-06)

The bag's Checkout button now copies the bag into the WooCommerce cart through the Store API
(`/wp-json/wc/store/v1/batch`: empty the cart, then add each item), then opens `/checkout/`.
Quantities: Pick & Mix 1 = 100 g; Ready Mix 1 = one 500 g bag. Delivery $5 and Cash on delivery
come from WooCommerce. After an order, the home page sees the empty WooCommerce cart and empties the bag.
The Checkout link has `rel="nofollow"` and class `no-prefetch` so WordPress's link prefetching cannot
cache an empty-cart redirect, and the jump adds `?fika=<time>` to always load a fresh page.

Fixed on the same day:
- Store currency had been switched to LBP with 0 decimals (prices showed as 3 / 13). Set back to USD,
  2 decimals, "." decimal and "," thousands separators, symbol on the left. Re-running the WooCommerce
  setup wizard with Lebanon may switch it to LBP again.
- WooCommerce "Coming soon" mode was on for store pages (cart/checkout showed "launching soon" to
  visitors). Turned off (`woocommerce_coming_soon` = no).

Tested: bag -> checkout shows the right items, $5 delivery, Cash on delivery and the right total.
A real test order was not placed.

## Checkout polish (2026-10-06)

- Code Snippets plugin installed; snippet "Fika checkout: phone required, no postcode, weight labels"
  (source: wordpress/snippets/fika-checkout.php). Phone is required, the postal code is hidden for
  Lebanon, and each line shows "Weight: 300 g" (Pick & Mix) or "Amount: 1 bag (500 g)" (Ready Mix)
  in the cart, checkout, order emails and WooCommerce > Orders.
- Cart (86) and Checkout (87) pages start with a Custom HTML block (wordpress/pages/store-skin-cart.html,
  store-skin-checkout.html): Fika header, page title, pink background, Fika fonts, white cards and blue
  rounded buttons; and end with a help line (store-skin-help.html).

## Delivery areas and checkout bag (2026-10-06)

- Snippet "Fika delivery areas: Lebanon governorates" (wordpress/snippets/fika-delivery-areas.php):
  required "Delivery area" dropdown (Beirut, Mount Lebanon, North Lebanon, Akkar, Bekaa,
  Baalbek-Hermel, South Lebanon, Nabatieh; codes BA, JL, AS, AK, BI, BH, JA, NA).
- Shipping zones: "Beirut" (LB:BA, order 1) flat rate "Delivery in Beirut" $5;
  "Lebanon (outside Beirut)" (LB, order 2) flat rate "Delivery outside Beirut" $6.
- Home page bag drawer: delivery shows "$5 – $6", total reads "Total from", note updated.
- Checkout: the line under the "Checkout" title was removed.
- Snippet "Fika checkout: animated bag illustration" (wordpress/snippets/fika-checkout-bag.php):
  a Fika paper bag with a clear window at the top of the checkout's right column. Mini product
  photos drop in, with pieces in proportion to grams (up to 4 per 100 g, max ~46 pieces);
  Ready Mix bags show 5 candies from their category (Sweet / Sour / both). Updates with the cart.

## Checkout round 2 (2026-10-06)

- Delivery area dropdown now has two options: Inside Beirut (BA, $5) and Outside Beirut (OB, $6).
- Checkout header: Home / Shop links removed, Fika logo centred, "Return to store" link under the
  Checkout heading goes to /#shop (the home page "Mix your own" section now has id="shop").
- Checkout bag: only "Fika" on the bag. Candies are single-piece cut-outs made from each product
  photo (wordpress/assets/pieces/, uploaded to the media library as "Fika piece - <name>").
  Each product's meta "fika_piece" holds its piece URL; the bag snippet reads them and falls back
  to the product photo for products without one (e.g. a newly added candy).
  Pieces settle in staggered rows like a jar; counts stay in proportion to grams.

## Cartoon candies in the checkout bag (2026-10-06)

The bag now drops cartoon illustrations instead of photo cut-outs: one hand-drawn SVG per candy
(wordpress/snippets/fika-cartoons.js, keyed by product slug, embedded in the bag snippet).
Fallbacks for a product without a cartoon: its single-piece cut-out (meta fika_piece), then its photo.
To add a cartoon for a new candy, add an entry for its slug in fika-cartoons.js and update snippet 7.

## Checkout sections (2026-10-06)

- Contact information: Email address + required "Phone number" (additional checkout field
  `fika/phone`, location contact, registered in snippet 5). The phone is copied to the order's
  billing and shipping phone. The address phone field is hidden.
- "Shipping address" step renamed "Delivery address" (block attribute title on the checkout page).
- The "Shipping options" step is removed from the page and hidden with CSS (WooCommerce re-inserts
  it on the frontend); the single delivery rate for the chosen Delivery area is picked automatically
  and still shows in the order summary.

## Home page bag drawer + hover candies (2026-10-06)

- Snippet "Fika cartoons: shared candy cartoons + home bag tweaks" (wordpress/snippets/fika-home-cartoons.php):
  prints the cartoon library on the home page and checkout (the checkout bag snippet now uses it),
  moves the bag drawer / veil / Bag button to <body> so the drawer sits flush with the top of the screen,
  makes the veil invisible (click beside the drawer still closes it), and fills the header bag icon's
  hover burst with cartoon candies (a new random handful on each hover).
- Bag drawer: no delivery line; Total = candy subtotal; note says delivery is added at checkout by area.

## One bag icon (2026-10-06)

The floating "Bag 0 kg" button is hidden; the header bag icon (top right) opens the bag drawer.
It shows a count badge (number of different candies / mixes in the bag) and grows with the grams:
scale = 1 + 0.45 * (1 - e^(-grams / 1500))  (100 g ≈ 1.03, 900 g ≈ 1.2, 1.9 kg ≈ 1.32, 4 kg ≈ 1.42; max 1.45).
Implemented in snippet 8 (wordpress/snippets/fika-home-cartoons.php).

## Bag badge in kg + candies flying into the bag (2026-10-06)

- Header bag badge shows the bag weight (e.g. 0.9 kg) instead of an item count.
- Pressing + on a product sends cartoon candies on an arc from its photo into the header bag
  (3 of that candy; a Ready Mix sends 4 cartoons from its Sweet / Sour category); the bag then
  bounces and the badge pops. Off for reduced-motion users. Snippet 8.
- Bag drawer: the delivery / timing note under the total was removed.

## Bag quantities + checkout trims (2026-10-06)

- Home page bag drawer: each line has − / + (candies in 100 g steps, Ready Mix one 500 g bag at a time;
  − at the last step removes the line), the unit price under the name, and stays in sync with the
  product cards and the kg badge.
- Checkout: terms sentence removed (terms block removed from the page + hidden with CSS) and the
  "Use same address for billing" checkbox hidden (it stays ticked, so billing = delivery address).

## Footer icon animations + sticky checkout column (2026-10-06)

- Footer social icons (snippet 8): Instagram double camera-flash; WhatsApp bubble turns into a bird that
  flaps and bobs; Email flap opens, envelope folds into a paper plane that glides with a dashed trail.
- Checkout (snippet 7): on desktop the form column is sticky, so as you scroll it follows down and its
  bottom (Place Order) lines up with the bottom of the right column. Its sticky top is computed from its
  height so Place Order stays 24 px above the bottom of the screen.

## Phone polish + before-you-go popup (2026-10-07)

Phone polish:
- Ready-Mix card − / + pill: text no longer squeezed (snippet 8).
- Phone checkout: the duplicate collapsed "Order summary" at the top is hidden; the full summary stays above
  Place Order (snippet 7).
- No-hover devices: footer icon animations play in turn when the footer scrolls into view; the header bag
  icon's candy burst plays once after the page opens (snippet 8).

Before-you-go popup (snippet 9, wordpress/snippets/fika-exit-offer.php):
- Opens on the checkout when the shopper clicks "Return to store" or the Fika logo, moves the mouse out of
  the top of the window (desktop), or presses Back (phones). At most once per visit; never with an empty cart.
- Step 1 asks why: Delivery is too expensive / Delivery takes too long / The candies are too expensive /
  I want to change my order / Another reason. "Change my order" goes back to /#shop.
- Any other reason shows a one-time offer: coupon FIKA10 (id 211): 10% off the products (not delivery),
  individual use, usage limit 1 per customer (WooCommerce checks by email). "Apply" applies it to the cart
  in place. The offer is shown once per browser (localStorage fika_exit_offer_v1).
- Reason counts: GET /wp-json/fika/v1/exit-reasons (shop managers); DELETE the same URL resets them.

## Customer accounts (2026-10-07)

Groundwork for loyalty offers such as "the 8th kg is free".

WooCommerce settings (Settings > Accounts & Privacy): sign-up on the My account page and at checkout,
customers choose their own password, guest checkout still allowed, log-in reminder at checkout,
sign-up privacy line "Your details are only used to run your Fika account and deliver your orders."

Snippet 10 "Fika accounts" (wordpress/snippets/fika-accounts.php):
- Sign-up form: first name + phone (both required; phone needs at least 7 digits), email, password.
  The phone is saved as billing/shipping phone and as the checkout contact field fika/phone, so checkout
  and Account details are pre-filled. Earlier guest orders with the same email are linked to the new account.
- Totals per customer, user meta fika_totals {orders, grams, updated}: Completed orders only, 100 g per
  candy unit, 500 g per Ready Mix bag, refunds taken off. Recomputed whenever an order changes status or is
  refunded. Helpers for the reward work: fika_customer_totals( $user_id ), fika_order_grams( $order ).
  **Mark orders Completed once delivered**, otherwise they don't count.
- My account dashboard: "N kg of sweets delivered" and "N orders delivered" cards.
- WordPress Users list: "Phone", "Signed up" (sortable), "Fika orders" and "Kg delivered" columns.
- Log out (header menu or My account) goes straight to the home page, signed out. (The header link used to carry
  HTML-escaped &amp; in its URL, which failed WordPress's security check and showed "Do you really want to log out?".)
- My account menu: Dashboard, Orders, Delivery address, Account details, Log out (Downloads removed, billing
  address hidden since billing always uses the delivery address). Last name optional.
- Home page header: person icon left of the bag (green dot when signed in). On hover it waves and drops down
  a menu: signed out "Log in" / "Sign up" (to /my-account/#login or #register, which scrolls to and focuses
  that form); signed in "Hi <name>!", kg delivered, Orders, Delivery address, Account details, Log out.
  On phones the first tap opens the menu. window.FIKA_USER = {in, name, url, kg, menu} is printed on every page.
- Account notice boxes (e.g. "No order has been made yet"): icon, text and button centred on one line, pill buttons.

My account page (88): Fika skin block wordpress/pages/store-skin-account.html above [woocommerce_my_account]
(centred logo, "Your account", Return to store, white cards, blue pill buttons, phone layout).

## Fika rewards: swim to your free kilo (2026-10-07, updated)

Snippet 11 "Fika rewards" (wordpress/snippets/fika-loyalty.php), needs snippet 10. Signed-in customers only.
- Home page (just above the shop) and My account dashboard: a cartoon Swedish fish swims along a water lane
  towards 8 kg. The lane shows delivered kilos (Completed, deep blue), kilos on their way (Processing /
  On hold, light blue) and what is in the bag right now (candy stripes). As the customer presses + / − in
  the shop the fish swims forwards or turns round and swims back, gram by gram.
- **Undelivered** is a new order status (order screen dropdown and bulk action "Change status to undelivered").
  Undelivered, Cancelled, Failed and Refunded orders do not count. The fish starts from where the customer last
  saw it, so after an order is marked Undelivered it visibly swims back.
- Every 8 kg *delivered* creates a one-time code FREEKG-XXXXXX (Marketing > Coupons, description
  "Fika free kilo #n for ..."), locked to the customer's email. At checkout it is worth exactly 1 kg of the
  sweets in the bag (most expensive first; a smaller bag is simply free); delivery is not included.
  Placed-but-not-delivered orders move the fish but never unlock the code ("unlocks once delivered").
  If delivered kilos fall back below the mark (order marked Undelivered), an unused code is withdrawn.
- The free kilo does not count towards the next 8 kg; anything beyond each 8 kg carries over to the next lap.
- The free kilo does not combine with FIKA10 (both are individual use), and the before-you-go popup skips its
  10% offer for customers holding a free kilo (applied or unused); it still asks the reason.
- Checkout shows "Your free kilo is ready" with a "Use my free kilo" button.
- Header account menu: "x kg to your free kilo" / "Free kilo unlocks on delivery" / "Your free kilo is ready!".
- Shop managers (signed in) can preview on the home page: /?fika_fish=5.2&fika_pending=1.
- Snippet 10 also sets the display name to the first name for accounts created at checkout.

## Email sending (2026-10-07)

Why emails would land in spam: they were sent as cesar.aboulhosn@hotmail.com from Hostinger's web server
(a Hotmail address sent by a non-Microsoft server fails SPF/DMARC), with the temporary site address as name.

Done:
- WooCommerce emails: from "Fika" <hello@swedishfikalb.com>; footer "Fika · Swedish pick-and-mix in Lebanon /
  Questions? Reply to this email or WhatsApp us on 79 411 565."
- Site title: "Fika" (was the temporary hostingersite.com address; used in email subjects and browser tabs).
- Plugin WP Mail SMTP 4.10 installed and preset (wordpress/snippets/one-time-smtp-preset.php): sender forced to
  Fika <hello@swedishfikalb.com> for every email, return path on, SMTP smtp.hostinger.com : 465 SSL, login
  hello@swedishfikalb.com. Mailer is "Default (PHP)" until the mailbox password is entered.

Optional while testing (owner): WP Admin > WP Mail SMTP > Settings > Mailer "Other SMTP" > enter the
hello@swedishfikalb.com mailbox password > Save > Tools > Email Test. This only uses the mailbox to send; it
changes nothing on the live site or the mailbox.
Do NOT change swedishfikalb.com DNS (SPF / DKIM / DMARC) while the Website Builder store is live: that is part
of the launch step, planned separately (see CLAUDE.md).

## Sign-up nudges (2026-10-07)

Snippet 16 "Fika sign-up nudges" (wordpress/snippets/fika-signup-nudge.php). Visitors who are not signed in only.
- Home page cloud: a white speech bubble pointing at the account icon (the person waves while it shows).
  First time something goes into the bag: "Make every gram count. Sign up and the 300 g in your bag starts your
  swim to a free kilo" (grams update live). Otherwise after 20 s of browsing: "Join the Fika crew".
  Perks (desktop): track your orders, member-only offers, bundles before anyone else. Blue "Sign up, it's free"
  button (/my-account/#register) + "Already have an account? Log in".
  Once per visit (sessionStorage fika_nudge_seen_v1); × hides it for 7 days (localStorage fika_nudge_closed_v1);
  fades by itself after 14 s (10 s on phones; pauses while hovered); hovering the account icon replaces it with the menu.
- Checkout card above the form: "Make this order count: create a free account and this 800 g starts your swim
  to a free kilo." "Create my account" ticks WooCommerce's "Create an account with Fika" box and puts the cursor
  in "Create a password"; the card then reads "Your account comes with this order". "Log in" opens WooCommerce's
  login and returns to checkout.

## Fika customers list (2026-10-07)

Snippet 17 (wordpress/snippets/fika-customers-admin.php): WP Admin > WooCommerce > Fika customers.
One table of everyone: people with an account and people who ordered as guests (grouped by email).
Columns: name, email, phone, type (Account / Guest), signed up, orders (Processing, On hold, Completed; links to
their orders), delivered (Completed), kg delivered, spent (minus refunds), last order.
Tabs: All / Accounts / Accounts that ordered / Accounts with no orders yet / Guests. Search box (name, email or phone;
phone digits match with or without spaces) and click-to-sort columns. "Download CSV" exports what is on screen.
WooCommerce's own Customers menu item is hidden (this list replaces it; one block in the snippet brings it back).
Staff accounts (admins, shop managers) only appear if they ordered.

## Max per order (2026-10-07)

Snippet 20 (wordpress/snippets/fika-order-caps.php). Product edit page > Product data > Inventory > "Max per order
(grams)": e.g. 500 = 500 g of a candy; for Ready Mix 1000 = 2 bags. Empty = no cap (product meta fika_max_g).
- Enforced by WooCommerce: adding to the cart / changing quantities beyond the cap is refused with "You can order up
  to 500 g of Peaches per order", and checkout is blocked if a cart is over it.
- Home page: + (card and bag drawer) stops at the cap and shows a short "Max 500 g per order" tip (no label under the
  price); a bag already holding more than the cap is trimmed to it when the page opens.
Caps set: BUBS Forest Berry Ovals (product 121) max 100 g per order (2026-10-07).

## Shop page + Fan favourites (2026-10-07)

Pages are now built from shared parts (WordPress synced patterns, WP Admin > Appearance/Patterns), so the home page and
the shop page use one copy of the header, cards, bag and footer. Source and build: wordpress/pages/build-shop-pages.py,
parts in wordpress/pages/parts/ (ids.json: head 239, fish 240, mix 241, foot 242). Backups of the pages as they were:
wordpress/pages/backup/.
- Home (page 41): hero + eyes, then "Fan favourites": the products starred as Featured in WooCommerce (Products list,
  star column), in shop order, then a pink "31 sweets to mix / Shop all sweets" card. Ready Mix and the rest unchanged.
- Shop (page 40, /shop/): banner with the candy-bowl photo (media 28) that stays still while scrolling, pink wash,
  "Mix your own & Ready mix" and the description. Sticky filter bar under the header: All / Sweet / Sour / Gelatin-free /
  Ready Mix (with counts), search, sort (Most popular = shop order, A to Z, Z to A). Cards in a grid (4 per row desktop,
  3 tablet, 2 phone) in Sweet and Sour sections, Ready Mix section below. Same bag as the home page.
  /shop/#ready-mix opens on Ready Mix (footer link).
- Favourites (featured, shown first everywhere): BUBS Bubblegum Skull, Tutti Frutti Sour Melon, Sour Cherries, Sour
  Watermelon Pacifier, BUBS Banana Toffee Ovals, Tutti Frutti Passion (menu_order -60 ... -10).
- The footer's styles (blue, fonts, spacing; formerly with the home info sections) are part of the shared footer, so
  the footer looks the same on both pages. The shop filter bar slides away when the footer comes into view.
- Snippet 21 (fika-shop-page.php): WooCommerce's own product catalogue is switched off so /shop/ is our page
  (product pages unchanged). Permalinks were refreshed once.
- Snippets 8, 10, 11, 16, 20 now also run on the shop page (header bag + account icon, flying candies, fish tracker,
  sign-up cloud, caps). "Return to store" (checkout, account, before-you-go popup, empty-cart button) goes to /shop/.

## Mix your own, Ready Mix, About us (2026-10-07)

The shop page was split into two pages with the same layout, and an About page was added. Built by
wordpress/pages/build-shop-pages.py (outputs mix-your-own-40, ready-mix-38, about-us, home-41 .raw.html).
- Mix your own (page 40, /mix-your-own/): the 31 candies only. Banner (bowl photo, still while scrolling), sticky filter
  bar All / Sweet / Sour / Gelatin-free with counts and search (the sort menu was removed later; shop order). Pink "Can't decide?" band links to Ready Mix.
- Ready Mix (page 38, /ready-mix/): the 3 Ready Mix bags only, no filters, 3 per row (1 on phones). Banner with the
  jars photo (media 21). "Rather pick your own?" band links to Mix your own.
- About us (page 257, /about-us/): DRAFT copy to edit in WP Admin > Pages. Banner (media 13), Our story (with the
  mascot drawing, media 16), Freshness guaranteed (3 cards), How it works (3 steps), Start your fika buttons. The
  delivery wording follows the FAQ (1-2 / 2-3 business days), not the old Contact page's "forty-eight hours".
- Header menu (pattern 239): Home, Mix your own, Ready Mix, About us; the current page is underlined. On phones the
  links fold into a "Menu" button. Footer links updated the same way.
- /shop/ now redirects (301) to /mix-your-own/ (snippet 21). Hero, Fan favourites card and "Return to store" links go
  to /mix-your-own/.
- Snippets 8, 10, 11, 16, 20 run on all three pages; the fish tracker (11) shows on Mix your own and Ready Mix.
- Old pages 37 (Contact) and 39 (Reviews) still exist; the footer still links to Reviews.
- Update: Mix your own shows one catalogue (no Sweet / Sour headings), narrowed with the filters. The filter bar now
  sits flush under the header. Home: the carousel title is "Mix your own" with a hand-drawn "All pick & mix" link
  to /mix-your-own/ (no arrow, on the title's baseline); the "Sweets made with care" cards, the "31 sweets to mix"
  card, the line under the home title and the "3 products" count over Ready Mix were removed.
- Update: on every page (home, Mix your own, Ready Mix, About us) the blocks fade in as they scroll into view:
  banner text, titles, product cards, About sections and cards, FAQ questions, the pink bands and the footer columns.
  Blocks side by side fade one after another. Changing a filter, search or sort fades the cards in again; adding to
  the bag does not. Visitors who ask their device for reduced motion see everything without the fade. The script is
  in the shared header part (pattern 239). It replaced the earlier drop-in on the shop pages.

## Lighter pages (2026-10-07)

Each page download roughly halved (home about 2.4 MB to 1.2 MB, Mix your own about 2.8 MB to 1.35 MB):
- Snippet 23 (fika-speed.php): on home, Mix your own, Ready Mix and About us the theme's font files (Open Sans,
  Fira Sans, Montserrat as .ttf, about 1.3 MB) are not loaded; Open Sans comes as a small web font from Google Fonts.
  Checkout, cart, account and product pages are unchanged.
- The home hero photo is a file (media 274, phones get the smaller 275) instead of being pasted into the page
  (the home page itself went from 590 KB to 280 KB).
- The cute font is embedded once (header part) instead of three times.
- The product list is downloaded once per page and shared (window.fikaProducts in the header part) by the candies,
  the Ready Mix bags and the flying cartoons (snippet 8); it used to be fetched three times.
- Still photos without the shake: the home photo (with the googly eyes) and the Mix your own / Ready Mix / About us
  banner photos sit on their own fixed layer (.fika-photo) that the hero clips, so the browser keeps them still by
  itself. Before, the photo's position was recalculated on every scroll step, which looked like vibrating on some
  screens. The eyes no longer need moving on scroll either. CSS and the small sizing script: header part (pattern 239).

## No billing address + Checkout leavers screen (2026-10-07)

- Checkout asks for the delivery address only. The "Use same address for billing" box and the billing form are
  hidden for guests and signed-in customers alike (WooCommerce used to untick the box, and show the billing form,
  for customers whose saved billing address differed). The order's billing address is a copy of the delivery
  address; the email and phone stay as entered. Snippet 5 (fika-checkout.php). Tested with a signed-in test
  customer and a test order (both deleted).
- WP Admin > WooCommerce > Checkout leavers (snippet 9, fika-exit-offer.php): the reasons shoppers gave in the
  "Leaving already?" popup with shares, what they did with the 10% offer, the date counting started, and a
  "Reset counts" button. The test counts were reset on 7 October 2026.

## "Your bag is waiting" reminder (2026-10-07)

Snippet 25 (wordpress/snippets/fika-bag-reminder.php):
- The bag is saved with the email as soon as the shopper types it on the checkout (WooCommerce sends it to the
  server), or when a signed-in customer opens the checkout. Later bag changes update the saved copy. (No note is
  shown under the email field.)
- One hour after the last activity, if no order was placed with that email: one email "Your Fika bag is waiting"
  (WooCommerce layout and sender) with the candies, amounts and prices and a "Finish my order" button. The button
  refills the bag on any device (checkout and the shop's bag) and opens the checkout with the email filled in.
- Never after an order; at most one reminder per email per 7 days; "No more reminders" link in the email.
- Saved bags are kept 30 days; WooCommerce > Checkout leavers lists them with their status (waiting, reminder
  sent, ordered after the reminder, ordered, emptied, skipped, no reminders) and counts reminders and orders won back.
- Timing runs on WooCommerce's scheduler, which runs when the site gets visits. With few visitors a reminder can be
  a little late; a server cron job (Hostinger hPanel) makes it exact - part of the launch plan, not set now.
- Shop managers, for testing: GET /wp-json/fika/v1/saved-bags; POST /wp-json/fika/v1/saved-bags/{token}/send
  (?preview=1 returns the email); DELETE /wp-json/fika/v1/saved-bags/test removes test addresses.
- Tested: shop > Checkout > email typed (saved, due in 60 min), email sent, link opened in a fresh browser (bag and
  email restored), order placed (counted as won back); ordering before the hour (no reminder); "No more reminders".
  Test orders 286 and 287 and the saved test bags were deleted.
- Fix: pressing Checkout in the shop replaces the cart with the bag, which used to drop discount codes, so a
  shopper who took the popup's 10% and went back to the shop lost it. The hand-off now puts the codes back (FIKA10,
  a free kilo); a code that no longer applies is skipped. Shared shop part (pattern 241), built by
  build-shop-pages.py. Tested: 10% applied, back to the shop, bag changed, Checkout: FIKA10 still on the order.
- WooCommerce email colour (WooCommerce > Settings > Emails > Base colour) set to Fika blue #004aad
  (was WooCommerce's default purple); applies to order emails and the bag reminder.

## Lördagsmys, hidden products, reviews band, bag suggestions (2026-10-07)

- About us: new section "Lördagsmys, now in Lebanon" (after Our story): the Swedish Saturday-cosiness ritual, the
  bowl everyone picks into, and how it fits Lebanese family weekends; three cards (Everyone picks / One big bowl /
  Slow down together) and a "Build your Saturday bowl" button. Section backgrounds alternate again. DRAFT copy.
- Out of stock and hidden (WooCommerce: stock status "Out of stock", catalogue visibility "Hidden"):
  BUBS Wild Berry Pomegranate Oval (108), BUBS Tutti Frutti Diamond (119), Sour Pineapple (114). The shop now asks
  WooCommerce for shop-visible products only (catalog_visibility=catalog), so hidden products disappear from the
  cards, filters, counts and favourites; bags that held them drop them. To bring one back: set it to In stock and
  visibility "Shop and search results". The candy counts in the copy (banner, About, pink band) follow the shop.
- Home: "Loved across Lebanon" reviews band (after Ready Mix), a slow moving row of review cards that pauses on
  hover. It shows real, approved WooCommerce product reviews with 4 or 5 stars (first name + initial, product,
  "Verified buyer"), and stays hidden while there are none. WooCommerce set to "Reviews can only be left by
  verified owners". Reviews arrive on product pages and are managed in WP Admin > Products > Reviews.
  The old Reviews page (39) holds placeholder testimonials and press quotes written when the site was generated;
  they are not used anywhere.
- BUBS: product names, images and pages already read "BUBS"; only web addresses (slugs) are lower case.
- Bag drawer: "You may also like", eight candies like the ones in the bag in a row to swipe across (arrows on
  computers; the row keeps its place when a candy is added), each with an add button and the reason
  (Also BUBS, Berry flavour, Fish shaped, Also sour...). Scored on brand, flavour and shape (from the name),
  sweet / sour category and gelatin-free; ties keep the shop order. An empty bag shows "Popular picks". The caps
  still apply. Shared shop part (pattern 241).
- Mix your own: the "Most popular / A to Z / Z to A" sort menu and its code were removed; the candies always show in
  the shop order (favourites first), narrowed by the filter chips and the search.
- Footer (all four pages) comes in like a wave instead of fading: as it scrolls into view the blue water rises
  into place with a small swell, the wave on top rolls sideways and grows to full height, and the columns bob up
  one after another. Plays once per visit to a page; skipped for visitors who ask for reduced motion, and on
  pages so short that the footer is already on screen. Shared footer part (pattern 242).

## Email look (2026-10-07)

Snippet 28 (wordpress/snippets/fika-emails.php) styles every WooCommerce email (order confirmed / on hold,
delivered, failed, refunded, cancelled, note, new account, password reset, email check, the shop's own new-order
emails) and the "Your bag is waiting" reminder like the website:
- Pink background, the Fika wordmark with three candy cartoons on top (an image, media 304, so the cute font shows
  in every email app), a white rounded card, small-caps serif headings (Fanwood Text, falling back to Georgia),
  Outfit / Helvetica for text, pink row lines, blue pill buttons, and the wavy blue footer (wave image media 305)
  with WhatsApp, email and Instagram.
- One "Delivery details" box (name, address with delivery area, phone, email) instead of identical billing and
  shipping addresses.
- Subjects, headings and closing lines, e.g. "Your Fika order #123 is confirmed" / "Thank you for your order!" /
  "We are packing your sweets with care..."; "Your Fika sweets have arrived" / "Time for fika!"; "Something went
  wrong"; "Welcome to Fika!" with the free-kilo line. Text typed in WooCommerce > Settings > Emails (other than
  WooCommerce's default wording) wins over these.
- Colours and logo settings are set by the snippet (base #004aad, background #fdeaf2, header image, centred).
- The images were made from the site's font and cartoons: wordpress/email-assets/ (make-email-images.js).
- Checked with WooCommerce's email preview (sample order) on desktop and phone widths; no emails were sent.
- Banner photos: Mix your own uses media 26 (fika-background-tpQWboFmUZ8wZ5Om.jpeg, candies spilling from a Fika
  bag), Ready Mix uses media 27 (fika-background-2-U56KoRAjvfi6k05N.jpeg, a Fika bag pouring into a bowl). Both
  are small portrait photos (about 1024 px wide), so on screens wider than 1024 px they are never stretched to the
  full width: the photo sits on the right at its own shape (at most its real size, 50-70% on common screens) and
  fades into a pink panel matching its background, with the title and text on the left in blue. Up to 1024 px wide
  (tablets, phones) the full-width banner stays, which is already sharp there. banner(..., split=...) in
  build-shop-pages.py.
- Banner type matches the home hero on every page: title in the cute font clamp(40px, 4.4vw, 84px), line 1.15;
  text (and the About kicker) white small-caps Fanwood Text clamp(16px, 1.5vw, 19px), line 1.6, shadow
  0 1px 8px rgba(0,0,0,.35). Checked equal on 1280, 1920 and 390 px wide screens.
- Order email clean-up (checked on order 313, rendered without sending): no "Pay with cash upon delivery." note
  (the cash-on-delivery instructions are left out of emails only); no "Additional information / Phone number"
  block (fika/phone has show_in_order_confirmation false; the phone is in Delivery details); the delivery row reads
  "Delivery: $6.00" without the method's name; "Hi Alan," in the same font as the rest; no closing line on the
  order confirmation / on hold emails; the white card runs straight into the blue wave (no pink gap).
- Delivery details in emails as labelled rows: Name, Location (street, apartment, city, Inside / Outside Beirut,
  repeats left out), Phone number, Email; labels in blue, never wrapping. The gap between "Here's a reminder of
  what you've ordered" and "Order summary" was tightened.

## Order confirmed popup (2026-10-07)

Snippet 31 (wordpress/snippets/fika-order-confirmed.php). After Place order, WooCommerce's "Order received" page
still loads as before (kept for WooCommerce and any tools that work on it), then the browser moves straight on to
the home page, where an "Order confirmed!" popup thanks the customer by first name: order number, bag weight,
total (cash on delivery), delivery time for their area, where the receipt was emailed, "Keep shopping" and, for
signed-in customers, "See my orders"; candy cartoons and a cartoon burst. The order is read through its private
order key, only for orders from the last 24 hours; the popup shows once (the link is cleaned from the address bar).
Without JavaScript, or when the order link is opened later, the Order received page shows as normal.
A "Purchase" event is sent to a Facebook/Meta pixel if one is ever added. Tested with test order 315 (deleted).
- Emails on phones in dark mode: the emails now tell mail apps to keep the light colours (color-scheme "light only",
  respected by iPhone Mail and Outlook), and the pink background is also set as a flat gradient, which Gmail's dark
  mode does not repaint. The footer is made of pictures (media 317-321: wave and Fika band, three linked buttons
  WhatsApp / Email us / Instagram, and the contact line), because dark mode recolours backgrounds but never
  pictures; a coloured band beside the wave picture showed up as a light-blue block. Images and the script that
  makes them: wordpress/email-assets/ (foot-img.js). Phone layout: text back to 15 px (WooCommerce shrank it to
  12 px), long values wrap, nothing wider than the screen (checked at 360 and 390 px).
- Every WooCommerce email (customer and shop emails, 14 types) and the bag reminder share the order-confirmation
  template: checked side by side through WooCommerce's preview (logo, card, headings, picture footer, light-colour
  setting, Delivery details box). The bag reminder is now built from the same parts as the order emails: "Your bag"
  summary with product photos, Weight lines, quantity and price columns, a Candies total, the Finish my order button
  and a pink Delivery box (Inside / Outside Beirut, Cash on delivery). Friendlier subjects added for cancelled,
  note, refunded, invoice and password-reset emails.

## Win-back emails (2026-10-07)

Snippet 35 (wordpress/snippets/fika-winback.php), WP Admin > WooCommerce > Win-back emails.
- Who: everyone who ordered, plus account holders who never ordered; the quiet period starts at their last order
  (or account creation). Shop staff, test addresses and unsubscribed addresses are left out.
- Email 1 at 30 days: "It's been a while, {name}! Here's what's new at Fika" / "We miss you!": New drops (candies
  added in the last 45 days, otherwise the favourites) with photos and prices, the news box (title and text edited in
  WP Admin; default: Lördagsmys), "Pick your mix" button. Never-ordered account holders get their own opening line.
- Email 2, 14 days after email 1 if still no order: "A little treat to welcome you back: 10% off": a personal code
  COMEBACK-XXXXXX (percent off the candies, individual use, one use, only for their email, valid 14 days) and a
  "Use my 10%" button. The link keeps the code in a cookie and adds it as soon as the bag reaches the cart (the
  customer's email is filled in, as WooCommerce requires for personal codes). Tested: $7.50 of candies -> $6.75.
- Ordering again starts over and counts as "came back". Every email has an Unsubscribe link (signed); the list
  is option fika_marketing_stop. Order emails are not affected by unsubscribing.
- Runs daily at about 10:00 Beirut (Action Scheduler, 07:00 UTC), at most 50 emails per run.
- Mode: Test (default: only alan.aboulhosn@gmail.com), Live (everyone due) or Off. Owner (2026-10-07): not rolled out at launch, keep Test until they decide.
  Settings: discount %, validity, timing (30 / 14 days), test addresses, previews of both emails to any address
  (an email 2 preview creates a real code for that address). Lists customers with their next email and date, and
  recent activity. Shop managers: GET /wp-json/fika/v1/winback-preview?n=1|2 renders without sending.
- Checked: timing rules on examples, current audience (5 customers, first emails due 6 Nov 2026), a run in Test
  mode sent nothing.

## Every screen size (2026-10-07)

Rules at the end of the shared footer part (pattern 242), built by build-shop-pages.py:
- One content column: side margin = max(10% of the screen, (screen - 1320 px) / 2), 1480 px from 2200 px wide.
  Header, home hero text, product grids and carousels, filter bar, sections and footer start at the same edge.
  Up to about 1650 px wide this is the same 10% margin as before.
- Heroes: home at most 900 px tall (and at most 92% of the width on upright tablets); page banners between 460 and
  760 px (82% of the screen height before). The home hero text column no longer narrows on wide screens
  (title max 10.6em, text 34em).
- From 2000 px wide the hero title grows to at most 108 px and the text to 24 px.
- Checked at 360-430 (phones), 768x1024, 1024x768, 1280x800, 1440x900, 1680x1050, 1920x1080, 2560x1440 and
  3440x1440: no sideways scrolling, no errors; phones unchanged. On laptops the only visible change: the Mix your
  own / Ready Mix banner text and the filter bar now start at the logo's edge.

## Front-end clean-up after the QA pass (2026-10-07)

Snippet 38 "Fika store pages" (wordpress/snippets/fika-store-pages.php):
- Product pages (/product/...): Fika header, footer, fonts, account menu and bag (patterns 239-242 printed around
  WooCommerce's product template). "Add to cart" is replaced by "Add to bag", which writes the same bag as the shop
  (candies 100 g at a time, Ready Mix one 500 g bag at a time; order caps apply); then a − / + pill and "View bag".
  Breadcrumbs, the category/tag line and Related products are hidden; "More sweets to mix" (the shop carousel without
  this candy) or "More Ready Mixes" sits under the reviews. Hidden or out-of-stock products say "Not available right
  now". The pages stay for reviews, search engines and shared links.
- Redirects: product categories Sweet / Sour -> /mix-your-own/?f=sweet / ?f=sour, tag Gelatin-free -> ?f=gf, Ready
  Mix -> /ready-mix/, other categories and tags -> /mix-your-own/ (301). Searches ?s=... -> /mix-your-own/?q=...
  and /cart/ -> /mix-your-own/?bag=open (302). Mix your own reads ?f= and ?q=; ?bag=open opens the bag on any of
  our pages; the address is then cleaned.
- Missing pages: Fika banner "This page wandered off" (pattern 335, built as part "lost" by build-shop-pages.py)
  with Mix your own / Back home buttons and the shop carousel; still answers 404 (noindex).
- The WordPress emoji script (s.w.org) is no longer loaded.
- The header bag, account menu, cartoons, order caps, rewards, sign-up nudges and lighter fonts (snippets 8, 10,
  11, 16, 20, 23) now also run on product and not-found pages.
Also: old pages Contact (37) and Reviews (39) set to draft (they now show the 404 page); the header bag label reads
"0 kg" / "0.5 kg" like the Bag button; delivery zone 1 is "Outside Beirut" (LB:OB), so checkout shows "Delivery:
Enter address to calculate" until an area is chosen ($5 inside Beirut, $6 outside); the old "TEMP ... (delete)"
snippets were deleted.
Checked at 1440x900 and 390x844: product pages (candy and Ready Mix), add and change amounts, View bag, the bag on
Mix your own, Checkout hand-off, every redirect, the 404 page, and home / shop / About / checkout / account pages:
no sideways scrolling, no script errors, no emoji requests. No test orders were created.

Product pages closed for now (2026-10-07, owner's request: nothing should take a customer there until the product
page is built): /product/... sends customers to /mix-your-own/ (Ready Mix products to /ready-mix/), temporary 302;
product names in My account orders and in emails are not links; the win-back "New drops" items link to the shop
pages; products, categories and tags are out of the sitemap. Shop managers (logged in) still see the styled pages.
To open them later, remove the "closed for now" block in fika-store-pages.php.

## Which emails go out (2026-10-07, owner's rule)

Only these go to customers without the customer asking:
1. Order confirmation (WooCommerce "Processing order", sent when a cash-on-delivery order is placed).
2. "Your Fika bag is waiting" (snippet 25), 1 hour after a shopper leaves the checkout without ordering. Live.
3. Win-back 1 (30 days) and 4. win-back 2 (+14 days, with a code) (snippet 35). Not part of the launch: Test mode,
   only to alan.aboulhosn@gmail.com.
Sent because the customer asked: reset password, new account (only when they sign up), confirm email address.
Sent only when the shop clicks for it: Order details (invoice) and Customer note.
Switched off: Completed order, Refunded order, Failed order, Order on-hold (Cancelled order was already off).
Shop emails to hello@swedishfikalb.com: Cancelled order, Failed order, Payment gateway enabled are on; New order is
off.

## Trial customer data deleted (2026-10-07, owner's request)

All of it was trials: 6 orders (incl. one in the trash), 6 customer accounts (with their addresses, rewards and
totals), saved bags, checkout-leaver answers, the analytics customer list, shopping sessions, a queued bag
reminder, and fika10's "used by" record. Kept: products, pages, settings, the administrator account, the fika10
code itself. Done with a temporary snippet (dry run first, then delete), removed afterwards.

## Back-end tidy-up (2026-10-07)

- Search engines: "Discourage search engines" is ON for the test site (blog_public 0, robots noindex) so the
  temporary address is not listed. TURN IT OFF AT LAUNCH (Settings > Reading), on the real domain.
- Deleted WordPress's sample "Hello world!" post and its sample comment.
- Privacy policy (page 3, /privacy-policy/): written for Fika, built by build-shop-pages.py
  (privacy-policy-3.raw.html) with the Fika header, footer and bag. Kept as a DRAFT (owner, 2026-10-07: do not make it a live page; never publish it, not even
  briefly for previews, unless the owner says so). The old WordPress template text is in pages/backup/privacy-policy-3.before.html.
  The header features (account menu, cartoons, sign-up nudge, caps, lighter fonts) also run on it.
- Inbox icon (the round sender picture that shows "F"): email-assets/fika-logo-icon.svg (square, SVG Tiny PS,
  the BIMI format) and fika-logo-icon-512.png. Ways to show it, all done by the owner (mailbox / DNS):
  1. Gmail, free: create a Google account on hello@swedishfikalb.com ("use my current email address") and set
     fika-logo-icon-512.png as its profile picture. Gmail often shows it for that sender; not guaranteed.
  2. BIMI (Yahoo, AOL, Fastmail and others; Gmail and Apple Mail also need a paid VMC/CMC certificate):
     DMARC on swedishfikalb.com at p=quarantine or p=reject, the SVG uploaded to the live site, and a DNS TXT
     record  default._bimi  "v=BIMI1; l=https://swedishfikalb.com/<path>/fika-logo-icon.svg;".
     Do this only after the site sends through the mailbox (SMTP password set in WP Mail SMTP): with DMARC
     enforced, mail sent by the web server's own mailer would be rejected.

## Meta Pixel + Conversions API (2026-10-07)

Snippet 43 "Fika: Meta pixel + Conversions API" (wordpress/snippets/fika-meta.php). Settings: WP Admin >
WooCommerce > Meta pixel (pixel ID, Conversions API access token, test event code, on/off, skip shop staff).
Off until the owner enters the pixel ID and token there (the token is stored in the database only).
- Browser pixel on every shop page; each event also sent from the server with the same event ID (Meta dedupes):
  PageView (all pages), AddToCart (shop cards, Ready Mix cards, product page; with content_ids = product number),
  InitiateCheckout (bag Checkout button; value, items, content_ids), Purchase (server: in the background when the
  order is placed, with hashed email, phone (961...), name, area, country, IP, browser, _fbp/_fbc; browser: on the
  Order confirmed popup; event ID purchase.<order id>). Each order gets a note "Meta: purchase sent ..." or the
  error Meta gave.
- Shop calls go through window.fikaTrack (mix part via build-shop-pages.py, product page in fika-store-pages.php,
  popup in fika-order-confirmed.php).
- Tested with a dummy pixel ID and token and one test order (deleted): all four events with event IDs in the
  browser, the server copies sent, the Purchase reached Meta (rejected the dummy token as expected).
- Privacy policy draft updated to mention the Meta Pixel (still a draft).
- For testing on the temporary domain: enter the Test event code so server events show under Test events only;
  remove it at launch. Browser events from the test domain do reach the real pixel.

## Launch checklist (collected 2026-10-07; launch is planned with the owner)

1. Domain: screenshot every DNS record of swedishfikalb.com first; change only the website records (A / CNAME);
   MX, SPF, DKIM and DMARC stay as they are; then send and receive a test email on hello@swedishfikalb.com.
2. Email: owner enters the hello@swedishfikalb.com mailbox password in WP Mail SMTP (removes "via
   srv1317.main-hosting.eu"); send a test email.
3. Settings > Reading: untick "Discourage search engines".
4. Meta: WooCommerce > Meta pixel: pixel ID + Conversions API token, tick On, "Save and send a test event", leave
   Test event code empty. (Integration already installed and active, snippet 43.)
5. Win-back emails stay in Test mode (owner: not part of the launch). Bag reminder and order confirmation are live.
6. Privacy policy (page 3) stays a draft until the owner says to publish it.
7. Product pages stay closed to customers until they are designed (fika-store-pages.php "closed for now").
8. Owner decision: the "New order" email to the shop (currently off).
9. Optional: Gmail sender picture (Google account on hello@ with email-assets/fika-logo-icon-512.png).

## Loyalty: checkpoints at 3, 6 and 10 kg (2026-10-08)

Snippet 11 (wordpress/snippets/fika-loyalty.php) replaces the old "1 kg free at 8 kg":
- 10 kg laps (repeating: 13, 16, 20 kg ...). Checkpoints: 3 kg = $5 off the next order (SWIM3-XXXXXX),
  6 kg = 25% off up to 1 kg (SWIM6-, 25% of the customer's own first kilo, most expensive first; $6.25 at
  $25/kg), 10 kg = $25 off the next order (SWIM10-).
- A checkpoint's gift lights up and spins only when its kilos are DELIVERED (Completed); kilos on the way show
  "unlocks once delivered". Tapping the lit gift claims the reward: a personal one-use code (email-locked,
  individual use: no stacking with other rewards, FIKA10 or win-back codes; no 10% before-you-go offer while a
  reward is held). Claimed codes are listed under the tracker and at checkout with a "Use" button (one per order;
  choosing another swaps it). No expiry.
- The part of an order paid by a reward does not count (e.g. $5 = 200 g at the order's price per gram).
- Undelivered / cancelled / refunded orders stop counting; unused rewards above the new total are withdrawn.
- The tracker shows the first lap with an unclaimed reached reward, else the current lap. User meta
  fika_swim_claims; claim endpoint POST /wp-json/fika/v1/swim-claim (signed-in, REST nonce).
- Economics at $16/kg landing cost and $25/kg price ($9/kg margin, $90 per 10 kg). $5 off = 200 g free and
  $25 off = 1 kg free for the customer (all sweets $2.50 / 100 g), so both wordings cost the same. The cost
  depends on how the reward is used: as extra candy on top of the usual order, $3.20 + $6.25 + $16 = $25.45 per
  lap (28% of the profit); on an order the customer would have placed anyway, $5 + $6.25 + $25 = $36.25 (40%).
- Sign-up nudges and the privacy policy draft now say "Fika rewards" instead of "free kilo".
- Tested with a test customer and test orders (deleted): states locked / on its way / ready / claimed / used,
  claim, both codes at checkout ($5.00 and $6.25 off), grams paid by a reward not counted (1.2 kg -> 1.0 kg),
  withdrawal after "Undelivered", 10 kg and the start of lap 2, desktop and phone, My account.

Wording and checkout (2026-10-08): rewards are worded as candy with the value alongside: 3 kg "200 g on us"
(worth $5), 6 kg "25% off a kilo" (up to $6.25), 10 kg "A whole kilo on us" (worth $25); labels 200 g / 25% /
1 kg; delivery not included. Checkout takes off the best claimed reward by itself (the biggest one that fits the
bag: $25 waits for a bag of $25 or more), unless the customer has another code on or tapped "Save for later"
(remembered for the visit); "Use" switches rewards (one per order). The bag drawer says the reward comes off at
checkout. Tested (test data deleted): claim all three, $30 bag -> $25 off, Save for later, switch to $5, $10 bag
-> $5 off (the $25 one says "Best on an order of $25 or more"), order placed with its reward.

Customer's choice (2026-10-08, owner): nothing is applied by itself. At checkout every saved reward has "Use" /
"Remove"; rewards combine with each other in any mix (e.g. 200 g + the free kilo) but not with other codes
(FIKA10, win-back: refused with a message either way; reward coupons are no longer "individual use"). The 25%
reward covers at most 1 kg of the order (the priciest sweets; checkout says so on bigger orders). Tested (test
data deleted): 2 kg bag + 25% = $6.25 off; 1.2 kg bag + 200 g + 1 kg = $30 off (delivery still paid); FIKA10
refused next to rewards; order placed with two rewards.

Rewards in the order that reaches them (2026-10-08, owner): what counts is delivered + on the way (+ the bag at
checkout). A gift reached by placed orders lights up and spins (claim on the tracker); a gift the bag reaches
lights up too ("This bag reaches 3 kg!"). Rewards go ON TOP of the order: what a reward pays for (200 g, 250 g,
1 kg) does not count, so the paid part of the bag must reach the checkpoint. Example: at 2 kg, a 1.2 kg bag pays
1 kg (reaching 3 kg) and the 200 g are free. The bag drawer, tracker, header menu and checkout say how much to add
("Add 500 g more and get 200 g on us in this order", within 1 kg); checkout lists rewards this order unlocks
("New", claimed and applied with one tap) next to saved ones; lowering the bag takes a reward back off with
"Rewards go on top: add 200 g more". A refused (Undelivered) order drops out and unused rewards above the new
total are withdrawn; a reward already used on a later order stays used (accepted risk, $3.20-$16 at most).
Tested (test data deleted): the 2 kg example at 700 g / 1 kg / 1.2 kg, reward applied and placed, tally lands on
3.0 kg; 6 kg reached by an order on its way; that order marked Undelivered -> gift locked again.

Hints count to the checkpoint first (2026-10-08, owner): at 2.2 kg "Add 800 g more to reach 3 kg and get 200 g on
us in this order"; at 3 kg "You reached 3 kg! Add 200 g on top and they are on us"; at 3.2 kg "This bag unlocks
200 g on us!". Same steps in the bag drawer, checkout, tracker and header menu.

Saved rewards (2026-10-08, owner): no "on top" rule once a reward is saved: it can be used on any later order,
even an order of just the free candy (tested: 200 g + "200 g on us" = $0 + $5 delivery; 1 kg + "a whole kilo on
us" = $0 + $5 delivery). The "on top" rule only applies to a reward used in the order that reaches it.

## Loyalty ladder v3 (2026-10-08, owner): 100 g @3 · 200 g @6 · 400 g @10 · 1 kg @15

- 15 kg laps (then 18, 21, 25, 30 kg ...). Rewards are free sweets: 100 g ($2.50 off, SWIM3-), 200 g ($5, SWIM6-),
  400 g ($10, SWIM10-), a whole kilo ($25, SWIM15-). The 25% reward is gone.
- Simple checkout: when the bag reaches a checkpoint, "Use" takes the sweets off that same order (a 3 kg bag at 2.2 kg
  is reached; no "add on top" step). Saved rewards can be used on any later order, also on their own.
- Free sweets do not count towards the next checkpoint (the tracker says so under the lane).
- Hints count to the next checkpoint ahead ("Add 500 g more to reach 10 kg and get 400 g on us in this order");
  reached rewards are listed as waiting. A reward worth more than the bag says "best on a bag of 1 kg or more".
- Economics (landing $16/kg, price $25/kg, about 800 g per order): free sweets 1.7 kg per lap ($27.20 at cost) over
  about 13.3 kg paid ($119.70 profit) = about $2.05 per paid kilo (~23% of profit), only on customers who finish a
  lap. Rewards on about the 4th, 8th, 13th and 19th order.
- Tested (test data deleted): customer at 9.2 kg: 3 and 6 kg ready, 800 g bag unlocks 400 g; checkout with all
  three: $20 bag - $17.50 + $5 delivery = $7.50; desktop and phone.

## 2nd-order mystery taste: spin the wheel (2026-10-08)

Snippet 46 "Fika: 2nd-order mystery taste" (wordpress/snippets/fika-taste.php):
- Signed-in customers with at least one order get one spin (once). Before the first order a teaser card says the
  2nd order comes with a surprise. The card sits above the rewards tracker (home, Mix your own, Ready Mix) and on
  My account.
- The wheel shows every candy in the shop (in stock, visible, not Ready Mix) with its photo. Filters: All sweets,
  Gelatin-free, Gluten-free, Vegan; a filter shows once products carry the tag gelatin-free / gluten-free / vegan
  (today only gelatin-free exists: tag candies "gluten-free" and "vegan" in WP Admin > Products > Tags to add the
  other two). Tap the candy button: the server picks the candy (user meta fika_taste), the wheel lands on it.
- The win goes into the next order by itself: a free line "Mystery taste: 50 g, free" of that candy (price 0,
  quantity locked), added whenever the bag reaches checkout with something else in it; removing it at checkout
  keeps it for a later order. Placing the order uses it. The order line says "Mystery taste: 50 g, free" for packing.
- It does not count towards the rewards track (fika-loyalty.php skips it). Checkout bag and the Order confirmed
  popup count it as 50 g. Cost: 50 g at landing cost, about $0.80, once per customer.
- Tested (test data deleted): teaser, spin with All and Gelatin-free, result card, free line at checkout ($20 bag
  -> $25 with delivery, taste $0, not editable), order placed (line meta), card gone, tracker 0.8 kg; phone view.

Mystery tastes on the lane (2026-10-08, owner): the spin is no longer "the 2nd order"; it is two stops on every
15 kg lap, at 1.5 kg and 12.5 kg (little wheels in the water; gifts stay above). A stop lights up and spins once the
orders, or the bag being filled, reach it; tapping it opens the candy wheel (same filters). The win (user meta
fika_tastes, one per lap and stop) joins the order that reaches the stop, or a later one: the free 50 g line is in
the cart only while the bag reaches the stop (it follows quantity changes at checkout). The bag drawer says "Add
200 g more to reach 1.5 kg and get a mystery spin" / "a mystery spin is waiting on your rewards lane". Cost: 2 x 50 g
per lap, about $1.60 (about 12c per paid kilo). Tested (test data deleted): 1 kg delivered + 300 g / 600 g bag,
spin from the lane, taste in and out at 600 g / 400 g / 600 g, order placed with it (650 g), stop shown as used.
Spin rules (2026-10-08, owner): one spin per account, per stop, per lap; no way round it. The spin is recorded on
the account on the server (user meta fika_tastes, plus an atomic lock option fika_spin_<user>_<lap>_<stop> taken
before the candy is picked), so reloading, leaving, emptying the bag, another browser or device, clearing cookies,
or tapping several times at once cannot spin again ("You already spun this wheel"). The server picks the candy.
Emptying the bag takes the free 50 g out of the cart but keeps the candy saved on the account; it comes back by
itself when the bag reaches the stop again. If an order with the taste is refused / cancelled / refunded, the same
candy is saved again (order note), no new spin. Deleting an account removes its spin locks. Tested (test data
deleted): 3 spins at once -> 1 accepted; reload, second browser, emptied bag -> refused; candy back at 600 g;
order placed; marked Undelivered -> taste saved again, spin still refused, back in the next checkout.

Banner photos swapped (2026-10-08, owner): Mix your own now uses the bag pouring into a bowl (media 27,
fika-background-2-...jpeg), Ready Mix the candies spilling from a bag (media 26, fika-background-...jpeg); each photo
keeps its own position and wide-screen fade colours. Built by build-shop-pages.py, pages 40 and 38 republished.

## Fika dashboard (2026-10-08)

Snippet 49 "Fika: shop dashboard" (wordpress/snippets/fika-dashboard.php): WP Admin > Fika dashboard (left menu,
under Dashboard) + a "Fika: last 7 days" box on the WordPress Dashboard. Periods 7 / 30 / 90 days / all time,
compared with the period before. Shows: sales (sweets after discounts), orders, average order (with delivery), kg
sold, estimated gross profit (landing cost per kg set on the page, default $16), delivery fees, new / returning
customers, refused or cancelled; daily sales chart; launch health (SMTP, search engines, Meta, win-back mode,
privacy page, New order email, background jobs); top sweets by kg; delivery areas; leading customers (all time:
orders, kg, spend, last order, rewards lane); rewards claimed / used / cost and mystery tastes; FIKA10 and win-back
codes used; bag recovery (saved bags, reminders, orders after a reminder); why shoppers left the checkout;
refused / cancelled / refunded orders; latest customer notes. Orders with "TEST ORDER" in the note are left out.
Cached 10 minutes ("Refresh"). WhatsApp / email complaints are not on the site.

Full launch test (2026-10-08): every page on desktop and phone (no script errors, no sideways scrolling, redirects
and not-found pages right), guest order outside Beirut ($20 + $6, phone, area, weights, confirmation email,
popup, bag emptied), signed-in rewards and mystery tastes (tested earlier the same day). Home page 1.6-2.4 s on a
phone; two bursts of rapid requests stalled ~11 s at the hosting CDN (hcdn) - consider turning on page caching at
launch. Real activity seen: alan.aboulhosn@gmail.com had 3 saved bags today (1 reminder sent), left in place.

## Fresh start: customer data wiped (2026-10-08)

- All customer data from testing (including the owner's own trial use of the alan account) was deleted.
  - This covers orders, customer accounts, saved bags, exit reasons, sessions, pending bag reminders, spin locks
    and the admin's loyalty/taste tallies. The dashboard caches were cleared too.
  - Kept: the 34 products, all settings and snippets, and the admin account.
- The temporary wipe snippet was deleted afterwards.

## Rewards lane: stripes follow the bar's curve

- The striped "in your bag" part of the rewards lane was a rectangle sitting on the rounded bar.
- The water, on-the-way and in-bag fills now sit inside a rounded `.fs-clip` layer, so they take the bar's curved shape.
  The stripes also fill the bar's full height.

## Old Website Builder addresses (for the domain switch)

- The only link sent to customers is the swedishfikalb.com homepage. It opens the new home page as-is after the switch.
- Common old addresses redirect (302, and only if no real page has that address):
  - /about, /contact, /contact-us, /reviews, /testimonials go to About us;
  - /store, /products, /all-products go to Mix your own;
  - /faq and /home go to the home page.
- /shop, product addresses, categories, search and /cart were already redirected. Anything else shows the Fika "page not found".
- /privacy-policy still returns "page not found" on purpose (draft).
- To add more, edit the `$map` in fika-store-pages.php (snippet 38).

## Pre-launch polish (2026-10-08)

- **Browser tab icon:** media 400 (email-assets/fika-site-icon-512.png, the logo cropped tighter), set as the Site Icon.
- **Titles:** the tagline is "Swedish candy, delivered in Lebanon". The home page title is now
  "Fika – Swedish candy, delivered in Lebanon"; other pages are "<Page> – Fika".
- **Share previews and Google description:** snippet 53, fika-seo.php. It adds a meta description plus Open Graph and
  Twitter tags on home, Mix your own, Ready Mix and About us. The share picture is media 401
  (email-assets/fika-share-1200x630.jpg, the candy bowl). og:url follows the site address, so it switches to
  swedishfikalb.com with the domain.
- **Page caching:** the LiteSpeed Cache plugin is activated, and snippet 55 (fika-cache.php) makes it work.
  - Problem: the Hostinger theme marked every page "do not cache" on woocommerce_cart_updated, which WooCommerce
    fires on every page for a new visitor. The snippet removes that one hook.
  - Cached: the guest views of the shop pages and the redirects (cached pages answer in about 0.2–0.4 s at the
    server). The checkout, My account, signed-in visitors and the REST API are not cached.
  - Products, prices, stock and the bag load in the browser, so cached pages are never stale.
  - The cache is cleared when a snippet, a synced pattern (header/footer) or the Meta settings change. Otherwise use
    the admin bar: LiteSpeed Cache > Purge All.
  - Tested with a guest order from a cached page ($26; test orders deleted) and a desktop + phone sweep.
- **Meta PageView with caching:** the PageView event ID is now made in the browser, and the server copy goes through
  /fika/v1/meta like the other browser events. A cached page would otherwise give every visitor the same event ID.
- **"New order" email to the shop:** on, to hello@swedishfikalb.com, from WooCommerce > Settings > Emails. It was
  tested by sending to a test address, then the recipient was set back. Until the SMTP password is entered it is sent
  "via srv1317" and may land in spam.

## Past orders join an account once the email is confirmed (2026-10-08)

Owner's rule: orders from before an account (including those imported from the old Website Builder store) count
toward rewards only if the customer makes an account, matched by email.

- Before, sign-up linked guest orders with the same email right away. Account emails are not checked, so anyone
  could have signed up with a customer's email and seen their orders (address, phone) and rewards.
- Now (snippet 10, fika-accounts.php):
  - My account shows a "Ordered from Fika before?" box while there are guest orders under the account's email.
    Its "Email me a link" button sends one email, and only when the customer taps it.
  - The link (48 hours, one use, at most one email per 5 minutes) confirms the email and moves those orders into
    the account. Totals and the rewards lane update at once.
  - A password reset also confirms the email and connects the orders.
  - Once confirmed, later orders placed while logged out with that email join the account automatically.
  - Changing the account email resets the confirmation.
- Tested: sign-up does not link; a wrong token is refused; the link connects 2 orders (3.5 kg, the 3 kg reward
  lit); a reused link is refused; a later guest order joined; emails match case-insensitively. Test data deleted.
- For the import: old orders go in as guest orders (no account) with their real email, date and status Completed,
  and line items mapped to the current products, so the kilos count correctly.

## Accounts confirm their email at sign-up (2026-10-08, replaces the "Email me a link" box above)

Owner's choice: one confirmation email at sign-up. The account works once it's confirmed, and earlier orders with
that email count from then on. Snippet 10 (fika-accounts.php):
- **Sign-up on My account** sends "Confirm your email for Fika" (button "Confirm my email", valid 7 days). This
  replaces WooCommerce's "Welcome" email, which is switched off. The customer is not logged in and sees "Almost
  there! Check your email".
- **Logging in before confirming** is refused with "Please confirm your email first … send it again". The resend
  link is signed and limited to one email per 2 minutes.
- **The link** confirms the email, logs the customer in, and moves every earlier guest order with that email
  (old-store imports included) into the account. The kilos and rewards count at once, and My account says
  "Your account is confirmed – N earlier orders joined". Used or wrong links are refused.
- **Accounts made at checkout** stay logged in so the order goes through. They get the same email, and My account
  shows "Please confirm your email" with "Send the link again". They need the link to log in next time.
- **"Forgot password"** also confirms the email and connects the orders.
- **Later orders** placed while logged out with a confirmed email join the account.
- **Staff accounts** (admin, shop manager) are never held back. Changing a customer's email needs a new confirmation.
- **Tested:** sign-up, blocked log-in, resend, wrong link, real link (2 orders, 3.5 kg, the 3 kg reward lit), reused
  link, log out and log in again, and an account made at checkout. Test data deleted.

## Fish cursor from the first paint, on every page (2026-10-08)

- Problem: the cursor style was in the "fish cursor and header behaviour" pattern (240), about 90 KB into each page,
  so the normal arrow showed while each new page loaded. My account and checkout had no fish at all.
- Now snippet 58 (fika-cursor.php) prints the cursor style at the very top of <head> on every front-end page. The
  pictures are inlined, so no download is needed.
- build-shop-pages.py leaves the style out of pattern 240, which now holds only the bite animation and header
  behaviour. Page sizes are unchanged: the style moved, it wasn't duplicated.
- The cursor pictures are kept in wordpress/cursor/ for reference.
- Checked: the fish (and tilted fish on links) on home, Mix your own, Ready Mix, About us, My account and the 404
  page, a text cursor in fields, and the bite on click.

## No flash of the bare page while loading (2026-10-08)

- Problem: the theme prints the page title (e.g. "Mix your own") first in the page. Our styles that hide it come
  later, after a large inline font, so a loading page showed as a white page with that title.
- Fix: snippet 58 (fika-cursor.php, now "first paint") also hides `.hostinger-ai-page-title` from the very top of
  <head> on every page. The browser keeps the previous page on screen until the new one has its real content.
- Checked on a slowed connection (150 KB/s), clicking a menu link and reloading: no white or title-only frame. The
  old page stays up, then the new page appears with its header and banner. The web fonts arrive a moment later.

## Mystery spin pops up by itself (2026-10-08)

- When a customer reaches a spin stop (1.5 kg or 12.5 kg of the lap), counting what's in the bag, the candy wheel
  now opens by itself in the middle of the page. This happens on any page with the rewards lane: home, Mix your
  own, Ready Mix, My account. It also opens on arrival when a stop is reached but not yet spun.
- Everything else is unchanged: the same wheel, text, filters, one spin per stop per lap, and the same server checks.
- Closed without spinning: it stays on the lane (tap the little wheel) and doesn't pop up again in that browser
  visit (sessionStorage `fika_spin_pop_<user>_<lap>_<g>`). A new visit shows it again until they spin.
- Code: `autoSpin()` in the lane script (fika-loyalty.php, snippet 11). The wheel (fika-taste.php, snippet 46)
  now reports `closed(won)`.
- Tested on desktop and phone with a test customer (deleted afterwards):
  - 1.2 kg + 200 g: no pop-up;
  - + 300 g (1.5 kg): pops up, centred;
  - closed: no pop-up again on bag change or reload;
  - the lane wheel still opens it;
  - new visit: pops up on arrival; spun and won, then no more pop-ups;
  - the 12.5 kg stop works the same.

## "Tap to spin!" label on a waiting spin (2026-10-08)

- While a spin stop is reached but not spun (for example after the pop-up was closed), its little wheel on the
  lane carries a bouncing pink "Tap to spin!" bubble with a pointer. Tapping it opens the wheel, and it disappears
  once they spin.
- On phones (700 px and below) it says "Spin!" because there's little room between the gift badges. The 1.5 kg
  label leans left of its wheel, since the 3 kg badge sits right next to it.
- CSS only (fika-loyalty.php, `.fs-spin.is-ready::before` / `.is-bag::before`, keyframes fsHop / fsHopL). It
  holds still for people who turn off animations.
- Checked on desktop, 390 px and 320 px, at both stops. At 320 px it touches the badges, which already touch each
  other at that width. Test data deleted.

## Finish line at 15 kg; lap 2 starts at 0 (2026-10-08)

- The lane has a checkered finish line at 15 kg, and a small checkered flag next to "15". It replaces the dashed
  line there; the 1 kg gift still sits above it.
- Laps already restarted at 0 (FIKA_SWIM_LAP 15000). The lane moves to the next lap once every reward and spin of
  the lap is taken. What's new is the moment it happens:
  - The first time a customer sees a new lap, the fish swims from where they last saw it to the finish line.
  - The finish line glows, confetti pops, and the title says "Lap 1 finished! You crossed the finish line. Lap 2
    starts at 0 kg, with every reward and mystery spin back on the lane."
  - Then the fish restarts from 0 and swims to their lap-2 total.
  - It's remembered per browser (localStorage `fika_swim_lap_<user>`), so later visits show the normal lap-2
    messages.
- A bag that would take the customer past 15 kg says "This bag crosses the finish line!".
- Tested on desktop and phone with a test customer at 15.5 kg, every lap-1 reward claimed and both spins done
  (deleted afterwards).

## Confirmation email: button text and spam (2026-10-08)

- **Empty button:** the email look's rule `a { color: #004aad !important }` turned the white button text blue on
  blue. The confirm link now uses the `button` class like the other emails, and reads "Verify and confirm my
  email". A "Button not working? Copy this link" line underneath holds the full address.
- **Plain-text copy:** every HTML email now also carries a plain-text version (phpmailer_init in
  fika-emails.php), with links written as "text: address". Spam filters count HTML-only emails against them.
- **Why the site's emails land in spam (checked 2026-10-08):**
  - WP Mail SMTP's mailer is "mail": the web server (fr-int-web1317.main-hosting.eu) sends as
    hello@swedishfikalb.com.
  - The domain's SPF only allows Hostinger's mail servers (`include:_spf.mail.hostinger.com
    include:_spf.builder-mail.hostinger.com ~all`), and the email carries no DKIM signature for
    swedishfikalb.com. DMARC (`p=none`) therefore fails, and Gmail files it under spam.
  - The SMTP settings are ready (smtp.hostinger.com, 465, SSL, user hello@swedishfikalb.com), but no password is
    stored. DKIM keys hostingermail-a/b/c are already in DNS.
  - **Fix (owner):** WP Admin > WP Mail SMTP > Settings: choose "Other SMTP", enter the hello@ mailbox password,
    save, then Tools > Email Test. Mail then goes out through Hostinger's mail servers, signed, and SPF, DKIM and
    DMARC pass. No DNS change is needed.
- At launch, the links in emails switch from the test address to swedishfikalb.com, matching the sender. That
  helps as well.

## My account: Rewards and My details; log in goes home (2026-10-08)

- **Log in** (My account form or the header menu's "Log in") now goes to the home page. If the form asked for a
  different page, such as the checkout's log-in, it keeps that.
  - Note: WooCommerce passes the referring path ("/my-account/"), so paths are compared.
  - The confirmation-email link still opens My account > Rewards, with "Your account is confirmed".
- **Tabs:** Rewards, Orders, My details, Log out. The header dropdown has the same entries: Rewards, Orders,
  My details, Log out.
- **Rewards** (the old Dashboard):
  - WooCommerce's "Hello … From your account dashboard" lines are hidden.
  - It shows the mystery-taste card, the fish lane, the kg and order totals, then two cards.
    - "Ready to use": saved codes (with the code), gifts reached but not unlocked ("tap the glowing gift"), and
      mystery tastes on their way.
    - "Already used": rewards with "Used on order #N, date", and mystery tastes with their order.
  - A gift unlocked on the lane moves into "Ready to use" straight away (event `fikareward`).
  - Code: `fika_rewards_lists()` in fika-loyalty.php. The lane's own code list is hidden on this page.
- **My details** (edit-account): account details, name/email/phone/password, and below them the delivery address
  form.
  - The address form posts to edit-address/shipping, so WooCommerce saves the right address, then comes back here
    with "Address changed successfully".
  - /my-account/edit-address/ redirects here (#delivery).
  - If a save fails validation, WooCommerce shows the errors on the address page itself.
- Tested with a test customer (deleted): log in goes home, dropdown and tab names, the hidden intro, Ready to use →
  unlock → code shown, the code used on an order → "Already used", address saved and back on My details, and the
  old address link redirects.

## Home hero: no pink band above the candies (2026-10-08)

- The original hero photo (1920 x 1072) is plain pink over its top 41 %. On MacBook-shaped screens and phones that
  showed as a big empty band between the header and the candies.
- The home hero now uses media 426 (wordpress/pages/media/fika-hero-candy-1920.jpg): the same photo with its top
  327 px cut off (1920 x 745). A strip of pink about the header's height stays, so the candies start right under
  the menu.
- build-shop-pages.py (HERO_CROP) moves the googly-eye positions up by the same amount. One file for all screens:
  phones zoom into it, so the old 1000 px copy would look soft.
- Checked at 1440 x 820, 1920 x 1080, 1280 x 900, 768 x 1024 and 390 x 844. The eyes stay on the skulls.

## Rewards page: only what's ready, with a button each; login wording; reset-password card (2026-10-08)

- **Rewards page:** the "kg delivered / orders delivered" boxes, the line under them and the "Already used" card
  are gone. One "Ready to use" card lists everything available, each with a button:
  - Saved code → **Use**: remembers the code (sessionStorage `fika_use_code`) and opens the bag. Once the bag is
    at checkout, the checkout's rewards box taps "Use" on that code by itself, with the same checks as a tap.
  - Gift reached but not unlocked → **Unlock**: claims it (POST /fika/v1/swim-claim), shows the code, and reloads
    so the lane shows it claimed.
  - Mystery spin reached but not spun → **Spin**: opens the candy wheel. After a win the page reloads.
  - Mystery taste won → **Use**: opens the bag. It joins the order at checkout by itself.
  - Tested: Unlock (3 kg → SWIM3 code), Spin (won a taste), Use → bag → checkout with the code applied ($2.50
    off) and the free 50 g line. Test data deleted.
- **Wrong email or password:** "The email or password is incorrect. Forgot your password?" (with the link),
  instead of WordPress's "The password you entered for the email address … is incorrect." The unconfirmed-email
  message stays as it is.
- **Wording:** "Lost your password?" is now "Forgot your password?". The reset page says "Enter the email you
  signed up with, and we'll email you a link to set a new password", with "Email address" and "Email me a link".
- **Reset-password page** (store-skin-account.html, page 88): a rule for the log-in forms stripped the reset
  box's padding, corners and centring. It is now a centred white card with the title "Forgot your password?"
  ("Set a new password" on the new-password step), and a full-width button.

## Log in / Create an account: each message in its own box (2026-10-08)

- WooCommerce prints every message in one bar above both boxes. A script on the logged-out account page
  (fika-accounts.php) now moves each message into its box, restyled as a soft panel under the box title:
  - **Create an account:** sign-up errors (e.g. an email already registered), "Almost there! Check your email",
    and "Send the link again". After a successful sign-up the form is emptied, so it isn't sent twice.
  - **Log in:** "The email or password is incorrect. Forgot your password?", plus password-reset and
    confirmation-link messages.
- Tested on desktop and phone: wrong log-in, a taken email at sign-up, and a new sign-up. Test accounts deleted.

## Customer data wiped again (2026-10-08, owner's request: everything so far was trials)

- **Deleted:**
  - every order (#418);
  - every non-staff account: alan.aboul@gmail.com, alan.aboulhosn@gmail.com and sarahnatalieaboulhosn@gmail.com;
  - the personal reward code SWIM3-OBP8AC;
  - saved bags (5), checkout-leaving answers (1), spin locks (5), shopping sessions (5), the pending bag
    reminder (1) and customer lookup rows (3);
  - the admin's reward/taste meta and the dashboard caches.
- **Kept:** the admin account (cesar.aboulhosn@hotmail.com), the 34 products, the FIKA10 code (unused) and all
  settings, pages and snippets.
- Anyone who used the old accounts must sign up again; their email is free to register.
- Done with a temporary snippet (dry run first, then delete), which was then removed.

## Confirmation email: one email-safe button that always works (2026-10-08)

- Removed the "Button not working? Copy this link" line. The plain-text copy of the email still carries the link
  for text-only mail apps.
- The button is now an email-safe ("bulletproof") table button: a blue table cell with the link filling it
  (`bgcolor`, `mso-padding-alt`), so it shows and taps in Gmail, Apple Mail and Outlook for Windows.
- **The link keeps working for its 7 days instead of once.** Mail scanners (Outlook Safe Links, work inboxes)
  open links before the customer does, which used to use the link up. Now every open confirms and logs the
  customer in, landing on Rewards with "Your account is confirmed".
- If someone else is logged in on that browser, the link switches to the right account.
- A newer link (from "send it again") replaces the older one. An old link opened after confirming says "already
  confirmed, log in below".
- Tested: sign-up, a cookie-less "scanner" open, the customer's tap, and a tap in another browser. All were
  confirmed and logged in. Test account deleted.

## Home: video reviews carousel "Loved across Lebanon" (2026-10-08)

- Under the Ready Mix block on the home page. It comes from wordpress/pages/home-videos.html, which
  build-shop-pages.py inserts as `home_videos`. The text-review band below it stays hidden until real reviews exist.
- **Clips:** the owner's 5 TikTok videos (media 431-435) were cut to 20 / 22 / 20 / 22 / 9 s from the start
  (bag, unboxing, first bites).
  - The cuts land on pauses in the speech, or fade out where the sound is continuous.
  - TikTok's end screen is cut off.
  - The TikTok logo and the creator handles stay on the video as credits.
  - Encoding: H.264 576x1024, about 2 MB each, faststart. Files are media 437/439/441/443/445, with posters
    438/440/442/444/446 (copies in wordpress/pages/media/reviews/).
- **Behaviour:**
  - The middle clip plays muted once the carousel is on screen (browsers block autoplay with sound), with a
    "Sound" button and a pink progress bar. It pauses when scrolled away.
  - The clips either side sit smaller, faded (50 %) and turned away (rotateY ±38°, translateZ -260px).
  - Arrows, dots, a tap on a side clip, or a swipe turn the carousel. When a clip ends, the next turns in.
  - Only the middle clip downloads (preload none).
  - Side clips show their poster as an `<img>` over the video: browsers paint a resting video inside the tilted,
    faded cards as a grey box. A clip that moved aside returns to its picture.
- Written without "&&" and " < " (WordPress rewrites them in page content).
- **Tested:** desktop and phone; autoplay, Next, dots, tapping a side clip, sound, auto-advance after the end,
  pause when scrolled away, and the side pictures after scrolling and turning. The test browser cannot play H.264,
  so WebM copies stood in for the test only. Real browsers (Chrome, Safari, Firefox, Edge, iOS, Android) play the MP4s.

## "Verify" goes to the home page, once (2026-10-08)

- Tapping "Verify and confirm my email" now logs the customer in and lands on the **home page** (not My account)
  with a short welcome under the header: "Your account is confirmed, <name>!", plus "N earlier orders joined your
  account…" when old orders were connected.
  - It closes after 7 s or with ×, and the address is cleaned, so a reload doesn't show it again.
- **Verifying happens once.** The first open of the link starts a 30-minute window, so a mail scanner opening it
  first doesn't spoil the customer's tap. After that the link stops working.
  - Opening an old link logged out: "Your email is already confirmed – log in below".
  - Opening it already logged in: the home page.
  - Every later log-in is the usual email + password, which also goes to the home page.
- Tested: sign-up → scanner open → customer tap (home, logged in, welcome; gone after reload) → log out → password
  log-in (home, no welcome) → link after the window (log-in page, or home when logged in). Test account deleted.

## Phones: sharp photos (Hostinger CDN shrinks JPEG/PNG) (2026-10-08)

- **Cause of the blurry hero on phones:** Hostinger's CDN ("Smart Image Optimization") shrinks every JPEG/PNG on the
  way: 800 px wide for phones, 1600 px for computers, plus heavy compression. The 1920 px hero reached an iPhone
  at 800 px and was stretched about 4x.
  - Hostinger: this optimization cannot be changed on a temporary domain. After the switch to swedishfikalb.com,
    hPanel > Websites > Dashboard > Performance > CDN > Manage can turn off "Smart Image Optimization".
  - Source: https://www.hostinger.com/support/7935917-hostinger-cdn-website-optimization/
- **The CDN passes WebP through untouched** (tested with an iPhone user agent), so all page photos are now
  full-size WebP:
  - hero for computers: media 454, 1920x745;
  - hero for phones: media 455, 1920x1490, the middle of the photo enlarged 2x with the EDSR super-resolution
    model. Phones only show that middle part. The googly eyes measure from it.
  - Mix your own banner: 459. Ready Mix banner: 460. Bowl: 461. Jars: 458. Pour: 456. Gang: 457. All at the
    originals' full size, which were fetched from the server because the CDN copies were already shrunk.
  - Sources in wordpress/pages/media/.
- Phone audit (390 pt wide at 3x, every page): no photo is shown larger than its real resolution, nothing spills
  sideways, and no text is under 12 px.
- **BUBS order caps:** all BUBS products are capped at 200 g per order (fika_max_g = 200), except Forest Berry
  Ovals at 100 g. The page cache now clears itself when a product's "Max per order" changes, because the caps are
  written into the shop pages.

## Two product photos on white (2026-10-08)

- BUBS Fruity Lemon Mix Skulls (product 118) and BUBS Forest Berry Ovals (121) were the only product photos with a
  grey background (248 and about 241, with a darker vignette). All the other product photos are white (253-255)
  and were left untouched, at the owner's request.
- The new main photos are media 483 and 484 (wordpress/pages/media/products/).
  - The background connected to the photo's edge became white; the candy and its soft shadow are unchanged.
  - The old photos (129, 128) are still in the media library.
- Cleanup: the temporary snippets and the CDN test uploads (452, 453) were deleted.

## Launch run-through (2026-10-08)

Full check of the shop on desktop and phone, every customer journey, the emails and WP Admin.

**Fixed during the run-through**
- **Checkout delivery wording:** before an area is chosen, WooCommerce said "No available delivery option",
  which reads like an error. It now says "Working out your delivery…" (snippet 5).
- **Duplicate email confirmation:** WooCommerce 11.1 has its own "Confirm your email address" prompt, which
  appeared on the Orders tab next to ours. Ours is the only one now: two filters in snippet 10, and the
  WooCommerce email "Verify email" is off.
- **Empty country for new accounts:** a new account's checkout had no country, so it asked for a postcode and
  region and the order failed. The country now defaults to Lebanon for everyone (snippet 5).
- **Clock:** the site ran on UTC. It is set to Asia/Beirut, so order times and emails show Lebanon time.

**Checked and working**
- Crawl: 8 pages on desktop and phone, every link: no broken page, no failed request, no script error.
- Guest order: bag, delivery fee by area, confirmation popup, "Your Fika order is confirmed" email to the
  customer, "New order" email to the shop.
- Account: sign-up sends one email only ("Confirm your email for Fika"). The button logs the customer in and
  lands on the home page with a welcome message. Later logins are email and password only, and land on the
  home page. Wrong password, forgot password (one email, working link), log out and every My account tab work.
- Rewards: spin pop-up at 1.5 kg, mystery taste on the Rewards tab with "Use".
- Bag reminder: typing an email at the checkout and leaving saves the bag. The reminder email lists the
  bag; "Finish my order" refills it on another device and opens the checkout with the email filled in; a bad
  link goes to the shop; "No more reminders" works.
- Back end: COD is the only payment; delivery zones are Beirut $5 and outside Beirut $6, Lebanon only. The 34
  products all have a price and photo. Three are set to "Out of stock" by hand: BUBS Wild Berry Pomegranate Oval,
  Sour Pineapple, BUBS Tutti Frutti Diamond. The Fika dashboard, Fika customers, Checkout leavers, Win-back
  emails (Test mode) and Meta pixel pages all open without errors. Background jobs run on time; the only failed
  jobs belong to the switched-off Hostinger plugins (harmless).

**Customer data cleared:** every order (including drafts), every customer account, saved bags, reminder
opt-outs, spin locks, the admin's reward totals, sessions, the customer and analytics tables, and the FIKA10 use
count. The store has 0 orders and 0 customers; only the admin account (cesar.aboulhosn@hotmail.com) remains. The
"New order" email goes to hello@swedishfikalb.com again. The temporary test snippets were deleted.

**Still to do at launch** (also on the Fika dashboard under "Launch health"):
- WP Mail SMTP: enter the hello@swedishfikalb.com mailbox password. Until then, emails go out through the web
  server and can land in spam.
- Settings > Reading: untick "Discourage search engines".
- Meta pixel ID and token.
- Hostinger CDN: turn off "Smart Image Optimization" once the domain points here.
- Privacy policy: still a draft.

## Meta pixel: more events (2026-10-08)

Snippet 43 (fika-meta.php) now sends 8 events, each from the browser and from the server with the same event ID
(Meta counts each once):

| Event | When | Why it matters |
| --- | --- | --- |
| Purchase | an order is placed (value, products, hashed email/phone/name) | the main goal for sales ads |
| InitiateCheckout | the bag's Checkout button | shoppers close to buying |
| AddToCart | + on a candy or Ready Mix bag | interest, retargeting |
| ViewContent | opening Mix your own or Ready Mix (new) | retargeting people who browsed |
| CompleteRegistration | a new account confirms its email (new), ID "reg.<user id>" | sign-ups |
| Contact | a tap on WhatsApp, email or phone links (new) | many Lebanese customers order by WhatsApp |
| Search | a word typed in the sweets search (new) | what people look for |
| PageView | every page | audience size |

- Fix: the server copy of browser events did not know a signed-in customer (the request had no REST nonce, so
  WordPress treated it as signed out). Signed-in pages now add one, so those events carry the hashed email and
  phone, which improves Meta's match rate. Signed-out pages, which can be cached, carry none.
- Tested with a cookie-gated fake pixel (nothing sent to Meta): all 8 events fire with matching IDs, the signed-in
  events include the hashed email, no script errors. The test account, its data and the temp snippet were
  deleted; the store is back to 0 orders and 0 customers.
- At launch: WooCommerce > Meta pixel: pixel ID, token, tick "Send events to Meta", then "Save and send a test
  event". In Events Manager, choose Purchase as the optimisation event for sales campaigns.

## Orders imported from the old store (2026-10-09)

- Source: the owner's Website Builder export (455 orders, #1001 to #1455, 13 Aug to 9 Oct 2026, 389 email
  addresses, $11,812). Every order's lines, discount and delivery add up; every product maps to a current product at
  the same price ("Ready … (500g)" = 1 Ready Mix bag, "(1KG)" = 2 bags).
- Imported as guest orders: real email, name, phone, address, area (BA / OB), date (Beirut time), products,
  delivery fee, discount code, total. Fulfilled = Completed (434), Unfulfilled = Processing (4), Canceled = Cancelled
  (17). Order note "Imported from the old Fika store (Website Builder), order #…". No emails were sent.
- Snippet 71 (fika-imported-orders.php) shows the old number (#1455) instead of the new ID everywhere.
- Checked: the site's 455 orders match the file (totals, statuses, emails, quantities); a second run changes
  nothing; a test @example.com order joined a test account when it confirmed its email and its 2.1 kg counted
  (test data deleted).
- Delivered so far: 364.6 kg. 62 customers are past 1.5 kg, so their rewards light up once they make an account
  and confirm the email.
- Tool for the launch top-up: wordpress/tools/import-old-store/ (the CSV is not committed).
- Note: new orders get WooCommerce numbers (the next is about #946), lower than the old #1455.

## Launch: swedishfikalb.com (2026-10-09)

- The owner connected swedishfikalb.com to the WordPress site in hPanel. Hostinger set the WordPress address to
  https://swedishfikalb.com and replaced the old address everywhere (a database scan found no
  lightgoldenrodyellow-skunk-967361.hostingersite.com left). The temporary address now answers 403.
- Hostinger's CDN bot check ("Checking your browser") answers headless browsers first; real browsers, Googlebot,
  facebookexternalhit and WhatsApp get the page directly. Tests store the passed check (qa2/live-state.json).
- Email: WP Mail SMTP sends through smtp.hostinger.com as hello@swedishfikalb.com. Gmail shows DKIM, SPF and DMARC
  pass, inbox. Hostinger refuses mail to @example.com ("data not accepted"), so test-order customer emails show as
  failed; the same email to hello@ went through.
- Search engines: on (blog_public = 1), sitemap at /wp-sitemap.xml.
- Checked on the live domain: 8 pages x desktop/phone, no broken links or errors; old Builder addresses redirect;
  share tags use the new domain; guest order with both emails (links and images on swedishfikalb.com); account
  sign-up, confirm link, login, wrong password, tabs, spin; signed-in checkout handoff.
- Meta pixel was already on during these tests, so test order #946 ($26) reached Meta as a Purchase. Test orders,
  account and saved bags were deleted; 455 imported orders and the admin account remain.

## New orders continue from #1456 (2026-10-09)

- Snippet 71 (fika-imported-orders.php) now also numbers new orders: the first placed order is #1456, then #1457 …
  The counter is option fika_next_order_number, raised in one database step. Numbers are given when an order is
  placed (before the emails), never to unfinished checkouts, so abandoned bags leave no gaps. Imported orders keep
  #1001–#1455. WP Admin order search finds orders by these numbers.
- Tested with throwaway orders (no emails): a draft had no number, placing it gave #1456, the next #1457, a status
  change kept it, search found it. Test orders deleted and the counter set back to 1456.

## The 10% "before you go" offer can't be gamed (2026-10-09)

Owner's rule: once per person, existing customers included. Snippet 9 (fika-exit-offer.php):
- **Only after an offer:** when the popup reaches the 10% step it asks POST /fika/v1/exit-offer, which sets a
  signed cookie (fika_x10, HttpOnly, 2 days). FIKA10 is refused without it ("This code isn't valid"), so a typed
  or shared code does nothing. Staff can still add it to an order in WP Admin.
- **Once per person:** every order placed with FIKA10 stores hashes of its email and phone (option fika_x10_used).
  Phones are compared as Lebanese national numbers (03 123 456 = +961 3 123 456 = 009613123456). An email or
  phone in the list gets no offer in the popup ("Thanks for telling us" instead), the code is refused when
  applied, and placing the order is blocked with "The 10% offer has already been used with this email or phone
  number. Please remove the code to place your order."
- The existing per-email usage limit of the coupon stays as a second lock. The list starts empty (FIKA10 had not
  been used on the new site).
- Tested on the live site without placing orders (Meta beacons blocked): typed code refused; new shopper offered
  and 10% applied; used email gets no offer; the place-order check blocks a used phone and a used email and lets a
  new person through; an order with FIKA10 records the person. Test entries removed.
- Deploy note: Hostinger's firewall answered 403 to the PUT update of this snippet; POST to the same address worked.

## Review videos: 4 instead of 5 (2026-10-09)

- At the owner's request, review clip 1 (fika-review-1, the @rayakhouri car video) was removed from the home page
  carousel: REVIEW_CLIPS in build-shop-pages.py, then page 41 rebuilt and published (live copy matched git first).
  The carousel, dots and arrows work with 4 clips on phone and desktop.
- The clip and its poster are still in the Media Library (and wordpress/pages/media/reviews/); nothing links to them.
- 20 Oct 2026, at the owner's request: review clip 2 (fika-review-2, the @guide.lb video) removed the same way (live
  page matched git first). 3 clips now (3, 4, 5); carousel, dots and arrows checked on phone and desktop, no errors.
  Clip 2 also stays in the Media Library, unlinked.
- 20 Oct 2026: new clip 6 (owner's "swedish candy taste test" video, 2:34) added second, after the @racil clip 3
  (owner's choice): 33 s made of 0:15.5-0:37 (bag on the lap, opening it, the first sweets) + 0.4 s fade + 2:04.5-2:16.5
  (later tasting, a sweet held up to the camera), both ends on pauses in the talking, audio/video fades. Same format as
  the others (H.264 Main 576x1024, 780 kb/s 2-pass, AAC 96k, faststart, 3.7 MB); poster = the frame where the bag reads
  FIKA (it is held backwards, mirrored, in other moments). Media 1164 (mp4) + 1165 (jpg); copies in
  wordpress/pages/media/reviews/. Previewed in an artifact first. Order now 3, 6, 4, 5; checked on phone and desktop:
  4 clips, 4 dots, arrows, no errors.

## Fika Club: email code at checkout + welcome popup (2026-10-09)

The membership is called **Fika Club** everywhere a customer sees it; the My account tab stays "Rewards" (owner's
choice). Snippet 91, fika-club.php (new):
- **Checkout:** ticking "Create a Fika Club account" shows a box: "Email me my code" sends a 6-digit code
  (subject "Your Fika Club code: 123456"). Typing it creates the account already confirmed (password and details
  typed so far kept), joins every earlier order with that email, signs the customer in and reloads the checkout.
  "Resend code" waits 60 s. "Skip, confirm later by email" keeps the old way (account made with the order, link by
  email). Place order with the box ticked and neither done is held, and the box shakes with a hint.
- **Welcome popup:** lane with delivered + on the way + this bag; "Spin now" for each mystery spin reached (the free
  50 g joins the bag); "Use now" for each kilo reward reached (applied to the bag; it replaces the 10% FIKA10 code,
  and the note shows both amounts); the next stop and how far it is.
- **Limits:** codes last 15 min, 5 tries; 1 email a minute and 5 an hour per address, 15 an hour per visitor; codes
  stored hashed. An email that already has an account is told to log in.
- **Switch:** option fika_club_on (now 1). GET/POST /wp-json/fika/v1/club-status (admins) shows the preview link
  and switches it; with it off only browsers with the preview cookie see it.
- **Wording (snippets 10, 11, 16, pages about-us and privacy draft):** "Fika rewards" card -> "Fika Club";
  sign-up nudges "Join Fika Club"; checkout box "Create a Fika Club account"; My account button "Join Fika Club";
  welcome messages "Welcome to Fika Club"; reward clash messages. The confirmation email is now "Confirm your email
  to join Fika Club" and shows "N earlier orders (x kg) are waiting to join your lane" when there are any.
- **Tested** on the live site, Chrome engine, with no orders placed (checkout submissions blocked in the test
  browser, Meta beacons blocked): desktop 1920x1080, laptop 1366x768, iPad, iPhone 14, Pixel 7 and a 360 px
  Android. Cases: 1.6 kg returning customer (spin, free taste in the bag), 3.4 kg regular (spin + 100 g, with and
  without FIKA10 on the bag), new customer, Place order held, wrong code, resend wait, skip, existing account,
  My account sign-up email; then again as a normal visitor after switching on, plus a crawl of every page.
  Test accounts, orders, reward codes, spins and the temp helper were deleted.
- Fixed during testing: a stale "type your email" hint; "Use now" failed while FIKA10 was on the bag (now swapped);
  focus outline on the popup.
- Not tested: real Safari (only Chrome's engine is available here); the owner's iPhone check covers it.

## Emails in junk after launch: SPF and DMARC were missing (2026-10-09)

- Symptom: emails from hello@swedishfikalb.com landing in junk after the domain switch.
- Cause: hPanel > Emails > Domain settings showed the SPF and DMARC records missing (MX and DKIM fine). They were
  most likely removed when the domain was connected to the WordPress site. Without them strict providers (iCloud,
  Outlook) cannot verify the sender.
- Fix (owner, "Connect automatically", no other records touched): TXT @ `v=spf1 include:_spf.mail.hostinger.com ~all`
  and TXT _dmarc `v=DMARC1; p=none`. All four rows green.
- Verified on a WP Mail SMTP test to Gmail: SPF pass, DKIM pass (hostingermail-a), DMARC pass, Inbox; multipart
  (text + HTML); Message-ID on swedishfikalb.com.
- Later (a few weeks, once nothing else sends as @swedishfikalb.com): consider DMARC p=quarantine.

## RT Deliveries parcel tracking (snippet 94, `snippets/fika-rtd.php`) — 2026-10-09
- Parcels are still created by hand in RT's dashboard. RT's webhook posts each status change to
  `/wp-json/fika/v1/rtd-webhook` with header `RTD-Signature: <secret>` (secret on WooCommerce > RT Deliveries).
- Owner's mapping: Delivered -> Completed; Delivered_failed / Return_assign_to_merchant / Cancel -> Failed; every other RT
  status, and any status not in the list (e.g. "checking with merchant"), -> Processing. Cancelled /
  refunded orders are left alone. Private order note, RT history box on the order, "RT" column in Orders (RT's exact
  step + tracking ID). No order emails (customer or shop) on RT's changes, e.g. Failed -> Processing re-sends nothing.
- Linking: tracking ID saved on the order (box on the order page), or the Fika order number in RT's "Invoice no".
  Unmatched parcels wait under "Parcels to link" with same-amount suggestions; "Not a website order" dismisses one.
- Status: installed and active; end-to-end test with test orders pending the owner's OK. Webhook not yet given to RT.
- Past orders from RT's export (Parcels_Export 9 Oct 2026, 419 parcels; not committed, has customer data): matched
  370 to orders by phone + amount + date (order date vs RT parcel sequence). Applied with the WooCommerce REST API
  (no emails: completed -> failed / processing sends none): 18 -> Failed (#1082 1095 1154 1163 1175 1189 1208 1209 1215
  1226 1273 1279 1320 1343 1398 1410 1413 1450), 3 -> Processing (#1423 1446 1449), each with a private note; tracking
  ID + RT status saved on all 370. #1318 (Suzy) kept Completed, linked to the re-sent delivered parcel (owner's call).
  After: 9 processing, 413 completed, 18 failed, 17 cancelled. 49 RT parcels had no website order (mostly $0 cash).
- Orders list (same snippet): the status links are big coloured filter buttons, ordered All, Processing, Failed,
  Completed, then the rest (filter `views_woocommerce_page_wc-orders` + CSS on that screen).
- Owner's test orders deleted (permanently, owner's request, 2026-10-09): #1001, #1435 (Sarah Aboul Hosn), #1004, #1338,
  #1443 (Alan Aboulhosn), all cancelled imports. build-orders.py skips these numbers so a re-import won't bring them
  back. Other Aboulhosn orders (Zeina, Cezar, kingbakraboulhosn@) are real and were kept. 452 orders remain.

## Price raise — 2026-10-09
- All 31 pick-and-mix candies $2.50 -> **$2.75 per 100 g**; the 3 Ready Mix bags $12.50 -> **$13.75 per 500 g**
  (WooCommerce regular price, products batch). Past orders keep the prices they were placed at (line items store them).
- Page texts: Mix your own (page 40) and About (page 257) say $2.75 / $13.75; the mix pattern (block 241) fallbacks
  2.75 / 13.75 (prices otherwise come from the Store API). build-shop-pages.py and the backup source updated to match.
- Fika Club rewards follow the grams: 100 g = $2.75, 200 g = $5.50, 400 g = $11, 1 kg = $27.50 (fika-loyalty.php,
  FIKA_FREE_KG_VALUE fallback 27.5). Codes claimed before keep their old value ($2.50 / $5 / $10 / $25).
- Checked live on desktop and iPhone 14: every page shows only $2.75 / $13.75; a bag of 100 g + one Ready Mix = $16.50
  at checkout (no order placed).
- Categories (2026-10-09, owner): BUBS Forest Berry Ovals (121) moved Sour -> Sweet; BUBS Bubblegum Skull (120) was
  already Sour. Filters now Sweet 14 / Sour 14 (checked on the live Mix your own page).
- Changed again the same day (owner): **$2.80 per 100 g**, **$14.00 per 500 g** Ready Mix bag. Rewards follow the grams:
  100 g = $2.80, 200 g = $5.60, 400 g = $11.20, 1 kg = $28 (FIKA_FREE_KG_VALUE fallback 28). Page texts and the mix
  pattern fallbacks say 2.80 / 14.
- Fix (full test, 2026-10-09): old Builder product links (/product-page/peaches, /product-page/sour-mix) were read by
  WordPress as the photo's page and redirected to the .jpg. fika-store-pages.php (38) now sends /product-page/* and
  /category/* to Mix your own (names ending in "mix": Ready Mix), also when WordPress reads them as a photo's page.

## Full test — 2026-10-09 (after the $2.80 / $14 prices)
- Crawl, desktop + phone: 8 pages, every link answers, no failed requests, no script errors. 34 product addresses
  open the shop (product pages closed for now, by design); /shop, /store, /about, /contact, /category/*,
  /product-page/* redirect to our pages (product-page fix above); missing pages show the Fika 404; sitemap + robots OK.
- Customer journey (qa2/journey.js, scratchpad) on desktop 1920, laptop 1366, iPad, iPhone 14, 360 px phone: all checks
  pass (34-35 each): menu, filters (Sweet 14 / Sour 14 / Gelatin-free 24 / All 28), search, + / - / remove, Ready Mix,
  bag drawer totals, checkout lines, Fika Club box, delivery $5 inside / $6 outside Beirut (about 3.6 s for
  WooCommerce to update the fee; server answers in 0.3 s), form valid up to Place order (request stopped, no order),
  before-you-go popup, My account (log in, Join Fika Club, wrong password message, lost password), contact links.
- Meta: browser events PageView, ViewContent, Search, AddToCart, InitiateCheckout, Contact all fire with their server
  copy (held back in the test). Conversions API Purchase accepted by Meta (HTTP 200) for #1456 and #1457; browser and
  server Purchase share the event ID purchase.<order id>.
- Back end: REST lists 0.6-2.5 s; WP 7.1.3, WC 11.1.2, PHP 8.3, all plugins current; HPOS on; loopback, HTTPS,
  page cache good. Site Health "background updates disabled" = Hostinger manages updates (not changed).
- Clean-up: 12 saved test bags (@example.com) removed with their reminders; no test orders, customers or temp snippets.

## Fika Club invite popup (snippet 96, `snippets/fika-club-invite.php`) — 2026-10-09, LIVE
- Guests on a browser never signed in: visit 1, then every 3rd visit (1, 4, 7, ...; new visit after 30 min away;
  per browser, localStorage fika_visits). First page of the visit only (home, Mix your own, Ready Mix, About);
  never checkout / My account; counted but not shown when the page opens another popup (?fika_order, ?fika_club,
  ?fika_bag, ?bag=open).
- Any signed-in page view marks the browser (localStorage fika_member) for good; "Already a member? Log in" marks it
  too and opens /my-account/#login. "Join Fika Club, it's free" opens /my-account/#register.
- Content (simple, owner's wording): a bobbing skull, wiggling fish and sour strawberry; "Join the Fika Club";
  "Amazing deals and free sweets as you order. Joining is free, the sweets are sweeter!"; button "Join the Fika Club";
  "Already a member? Log in".
- The sign-up cloud (fika-signup-nudge.php) stays away on a visit where the popup showed (sessionStorage flag).
- LIVE since 2026-10-09 (FIKA_INVITE_LIVE true; checked as a new guest on desktop + iPhone). ?fika_invite=preview
  always shows it; ?fika_invite=test runs the real rules.
  Rules tested on the live site (iPhone 14): all pass. Going live = set FIKA_INVITE_LIVE to true (snippet update
  also clears the page cache).

## Final test before the ad boost — 2026-10-09
- Journey on 7 devices incl. Instagram (iOS) and Facebook (Android) in-app browsers, arriving from an ad link
  (?fbclid=...&utm_...): all checks pass (36-37 each), welcome popup shows for a first-time guest and closes.
  Crawl + 34 product addresses clean; no failed requests, no script errors.
- Meta: pixel 2660128037781548 initialises on every page; every browser event (PageView, ViewContent, AddToCart,
  Search, InitiateCheckout, Contact) has its server copy with the same event ID (one fikaTrack call does both), values
  and content_ids correct ($2.80 candy, $14 bag). This sandbox cannot reach connect.facebook.net, so the pixel script's
  own hits to Meta are checked in Events Manager by the owner. Conversions API: last real order's note "Meta:
  purchase sent to the Conversions API" (HTTP 200).
- Speed on a 4G iPhone: home LCP 1.5 s first view / 1.1 s cached; Mix your own and Ready Mix 0.8 s; checkout 1.4 s.
- Clean-up: 14 saved test bags removed; no test orders.
- Meta diagnostics (owner's Events Manager, 9 Oct): all new-site events "Multiple" (browser + server); EMQ Purchase /
  CompleteRegistration 9.3, InitiateCheckout 6.7, PageView / ViewContent / AddToCart 6.5, Contact / Search 4.4.
  Pixel-only events (ViewCart, AddShippingInfo, SelectItem, RemoveFromCart, AddPaymentInfo) are the old Builder
  store's, stopped ~20 h before (domain switch). Warning "server sending 366 fewer AddToCart than pixel (7 days)":
  mostly the Builder's pixel-only AddToCart; fix on our side: fika-meta.php (43) now sends the server copy after the
  visitor's answer has gone out (litespeed_finish_request) and waits for Meta (10 s) instead of a 1 s fire-and-forget,
  and counts accepted / refused per day (settings screen, GET /fika/v1/meta-stats).
- Dedup keys from the first event (9 Oct, before the ad boost): the pixel code sets _fbp (fb.1.<ms>.<random>) and, on
  ?fbclid=, _fbc (fb.1.<ms>.<fbclid>) itself, plus fika_vid (random 64-hex per browser, 90 days) sent as external_id
  by the pixel (fbq init) and by the server (request user, so also the guest Purchase). Checked: the landing PageView
  beacon already carries _fbp, _fbc and fika_vid; journey on desktop, iPhone, Instagram, Facebook still all pass.
- Meta self-test (fika-meta.php): POST /wp-json/fika/v1/meta-selftest (managers) sends one PageView dated 10 days ago
  the background way; Meta refuses it (400, subcode 2804003 "Event timestamp too old"), so nothing reaches the reports,
  and GET shows Meta's answer. 9 Oct: answer as expected = route, token and background sending all work. A beacon
  request answers in ~1.0 s (0.76 s for an ignored event).
- Fix (owner saw a flash of the old bag in a bottom corner on opening the home page): the old floating "Bag 0 kg"
  button (#mxFab, in the mix pattern 241) was only hidden by a rule near the end of the page (fika-home-cartoons.php),
  so it showed for a split second while the page loaded. The mix pattern itself now hides it from the first paint.
  Checked on phone + desktop with a slow connection: the button is display:none from the moment it exists.
- Load-time hunt (9 Oct, all pages, phone + desktop, slow connection):
  - Fixed: the shop grids first drew the script's placeholder list ("Sample candy 5-8", "Ready Sweet & Sour Mix" with no
    photos) for ~0.5 s before the real products. The mix pattern (241) now keeps the grids as same-size shimmer boxes
    (class mx-loading, names / prices / buttons hidden) until the products arrive; the placeholder list shows only if
    the Store API fails (or after 10 s).
  - Improved: fika-speed.php (23) requests the Bebas Neue / Fanwood Text / Outfit Google Fonts CSS from the <head>
    (non-blocking, same URLs as the @imports in the patterns), so the plain-font moment is shorter.
  - Checked, fine: no layout shift on phone pages; small shifts on desktop Mix your own (0.03, the filter chips) and
    the 404 page (0.05), both well under Google's 0.1 "good" limit. No script errors. Journey regression: all pass.
- Guest checkout tested end to end (owner's OK, 9 Oct): temp snippet 97 (for @example.com orders only: number label
  TEST, no Conversions API Purchase, no emails); iPhone, Meta browser requests blocked. Order placed as a guest:
  BUBS Bubblegum Skull $2.80 + Sweet Mix $14.00 + Beirut delivery $5.00 = $21.80, COD; address, phone, note saved;
  "Order confirmed" popup showed #TEST; bag emptied. Then the order, 9 saved test bags and snippet 97 were deleted.
  A real guest order #1458 ($24.60) came in meanwhile: numbered normally, Purchase sent to Meta, not affected.
- Meta Diagnostics "server sending 24 fewer Purchase events than pixel (7 days)": the old Builder store's browser-only
  purchases (about 2-8 Oct). Not backfilled (their event IDs are unknown, Meta would count them twice); clears by ~16 Oct.
- Invite popup timing changed (owner, option 2, 9 Oct): no longer on landing; on a due visit (1, 4, 7, ...) it opens
  ~1.1 s after the first thing goes into the bag (after the candy flies to the bag icon), once per visit; waits while
  the bag drawer (.mx-drawer.on) or another popup is open. Wording unchanged. Counts per day (shown / join / login /
  close) at GET /wp-json/fika/v1/invite-stats (managers; POSTed by the popup with sendBeacon, not in preview/test).
  Tested: rules on iPhone + desktop all pass; journey on 7 devices (incl. Instagram / Facebook in-app) all pass.
- Sign-up cloud timing (owner, 9 Oct): the cloud (fika-signup-nudge.php, 16) now shows 5 s after the page opens:
  "Join Fika Club" (version A) when the bag is empty, "Make every gram count" (version B) when it has sweets. Adding
  the first sweet no longer brings it up (that is when the Fika Club popup opens). The popup now sets
  fika_invite_shown only when it opens (was: at page start on due visits), closes a cloud that is still showing and
  stops the account icon waving. Unchanged: once per visit (per tab), × hides it 7 days, fades after 10 s / 14 s.
  Tested on iPhone + desktop (A at 5 s, B with sweets, popup on first sweet closes the cloud, no cloud after the popup,
  × keeps it away); journey on 4 devices all pass.
- Fika Club invite popup switched OFF entirely (owner, 9 Oct: too many Fika Club asks in one visit). FIKA_INVITE_LIVE
  false in fika-club-invite.php (96); the snippet stays active only to mark signed-in browsers (fika_member). What a
  guest sees now: the speech-bubble cloud 5 s after landing (A / B) and the "Make this order count" card at checkout.
- Sign-up cloud timing put back as it was before 9 Oct (owner): first sweet in the bag -> version B ~0.9 s later, or
  after 20 s of browsing -> version A (B if the bag has sweets). fika-signup-nudge.php restored from 351b77f^.
  Checked live on iPhone + desktop: no cloud at 6 s or 15 s, B after the first sweet, A at 22 s, no popup.

## Fika Club rewards in the bag (snippet 98, `snippets/fika-bag-rewards.php`) — 2026-10-10
- Signed-in customers. In "Your bag" (top of the list): the won mystery taste ("Mystery taste: <candy>, 50 g, Free")
  while orders + bag reach its spin stop (1.5 / 12.5 kg) and the bag has sweets; checkpoint rewards chosen with
  "Use now" ("100 g on us  -$2.80", a "Fika Club rewards" row, total lowered) while orders + bag reach the checkpoint;
  below it the reward leaves the bag (back when the bag goes back up); rewards not chosen show "Use now" (reminder).
- Popup when orders + bag reach a checkpoint (3 / 6 / 10 / 15 kg, each lap) for the first time: "You reached 3 kg!
  100 g on us", "Use now" / "Use later" (once per reward per browser; waits for the mystery wheel and other popups).
- Checkout: chosen rewards are applied by themselves through fika-loyalty.php's rewards box (claimed there if needed,
  only while the order reaches them); applied rows greyed with "Unapply"; unapplying takes it out of the bag choice.
  The free taste line at checkout is fika-taste.php's (same rule). Choice kept in localStorage fika_rw_use_<user>.
- GET /wp-json/fika/v1/bag-rewards (signed in) refreshes the bag data when the bag opens. Read only (no withdrawing).
- Fixes found while testing (fika-loyalty.php, 11): checkout "Remove" sent the code in capitals (cart keeps small
  letters); fika_swim_sync no longer withdraws a reward that is applied on the customer's own cart right now (going
  from checkout back to the shop deleted the reward just claimed there, and the order could not be placed with it).
- Tested on the live site with a temporary @example.com account (no orders; a 3 kg bag): iPhone 19/19 (wheel at
  1.5 kg, taste line, popup at 3 kg, Use now, discount, below / above both stops, checkout auto-apply greyed +
  Unapply, shop and back, bag after Unapply), desktop Use later path 4/4. Test account, its codes and bags deleted.
- Fix (owner, 10 Oct): the bag flickered on every + / - when the mystery-taste line was in it. The shop redraws the
  bag list on each change; our lines were put back a tick later (setTimeout), after the browser had painted the list
  without them, so it jumped. Now they go back in the MutationObserver callback (before the paint) and the same
  elements are reused (the candy photo is not reloaded). Measured over ~300 frames per device while pressing + / -:
  0 frames without the line, the candy lines never moved. Rewards test still 19/19. Test account deleted.

### Tapping the gifts on the progress lane (11 Oct 2026)
- fika-bag-rewards.php (snippet 98): a bouncing gift (reached with this bag) or a green gift (claimed) on the progress
  lane opens the reward popup: "Use now" / "Use later". If the reward is already in the bag, the popup says
  "✓ In your bag" with "Keep it" / "Take it out". Glowing gifts (reached by the orders) keep their confetti claim;
  the spin wheels are unchanged. Works on the home page and on the account page (Rewards tab); on the account page
  the popup never opens by itself, only on a tap.
- Tested live on phone and desktop with a hidden test customer and a REST test order (emails muted, no Meta, no
  order number) under a temporary safety snippet; all deleted after the test.
- Removed the reward code box under the progress lane (code + "Copy code"), on the home page and on claim
  (fika-loyalty.php, snippet 11). The tap popup and the milestone popup are unchanged; rewards are used through the
  bag and the checkout rewards box.
- Rule: when the fish swims back behind a gift, the gift is withdrawn (fika-loyalty.php, 11 Oct 2026). A reward claimed
  at checkout for a bag stayed green after the bag got smaller, because the code was still applied in the customer's
  saved cart. Now: a code on the cart is kept only while orders + that cart still reach it (else it is taken off the
  cart and deleted), and on the lane a bag-claimed gift turns grey as soon as the bag no longer reaches it (green
  again if the bag goes back up). Spin wheels keep their colour; the mystery taste still joins an order only when it
  reaches the stop. Tested live with a test account (no order placed), deleted after.
- Mystery taste line at checkout (fika-taste.php, snippet 46): the crossed-out price and "Save" showed $2.80 (a full
  100 g unit). The line's "was" price is now half the candy's 100 g price (50 g: $1.40); it still costs $0.
- The free taste line no longer shows the candy's "Price per 100 g." label (that line only).

### Gift states on the progress lane (11 Oct 2026) — live
- Deployed to snippets 11 and 98 after the owner's "go live". Tested live with hidden REST test orders (safety snippet:
  no emails, no Meta, label TEST): pink -> claim (confetti, popup) -> order with the code: green "On its way" ->
  failed: pink again, code freed -> processing again: green -> completed: faded "Enjoyed" -> failed + the other
  order cancelled: fish behind the gift, gift grey, code deleted -> crossed again: pink. All test data deleted.
- Pink striped: unlocked, not in a placed order (popup state 1 "Use now / Use later", state 2 "In your bag" with
  Keep it / Take it out, swapping in place). First tap on a new gift: confetti, then the popup.
- Green: the code is in an order on its way ("On its way!" popup). Faded, label crossed out: in a delivered order
  ("Enjoyed!" popup).
- Failed / undelivered / refunded orders give their reward codes back (WooCommerce does it itself for cancelled);
  then the usual withdraw runs if the fish is back behind the gift.
- Reward code <-> order, verified 11 Oct 2026 on every status (test order walked through processing, on hold, completed,
  failed, cancelled, refunded, undelivered and back; each time: use count, "used by", the gift, and whether checkout
  accepts the code). WooCommerce's own count drifted (cancelled -> placed -> refunded kept the code taken; a stale
  "used by" line kept checkout refusing a freed code). Now, after every status change, fika-loyalty.php sets both
  from the orders themselves with WooCommerce's own add/remove: taken (1) while an order on its way or delivered
  carries the code, free (0) otherwise.
- Deleted the owner's test account alan.aboul@gmail.com (user 71): account, its cancelled order #1388, reward codes
  SWIM3-Y9XIJL and SWIM6-U8KW34; checked the shop's own records (saved bags, reminder stop list, 10% list, win-back
  log, spin locks): nothing else held it.
- Full customer sweep, 11 Oct 2026 (no orders placed, nothing sent to Meta):
  - Guest journey on 7 screens (desktop, laptop, iPad, iPhone, Instagram and Facebook in-app, small phone): browse,
    filters, search, bag, ready mix, checkout form and delivery fees, exit popup, account pages, contact links, pixel
    events. All pass (iPad needed a second run after one slow page load; one stray font request on iPhone did not
    repeat).
  - Member journey on phone and desktop (27 checks each): spin, taste line, 3 kg popup with Use now <-> In your bag,
    bag discount up/down the checkpoint, checkout auto-apply / Unapply, Rewards / Orders / My details tabs, lane taps.
  - Every page crawled on phone and desktop (home, mix, ready mix, about, account, lost password, cart/checkout
    redirects, old /product-page/ and /category/ links, 404): no JS errors, no broken images, no sideways scroll;
    pages checked by eye screen by screen.
- Ready Mix page on wide screens (11 Oct 2026, reported from a customer's desktop): the 3 bags got narrower as the
  screen got wider (272 px at 1440, 167 px at 1920, 7 px at 2560) because the grid's side spacing grows with the
  screen while the grid was capped at 1180 px. From 761 px up the bags now keep the 892 px row they have at 1440 px,
  centred (271 px each at any width). Page 38 + build-shop-pages.py. Home, Mix your own, About and My account checked
  at 1920 and 2560: fine.
- Tablet and laptop sweep, 11 Oct 2026: 30 screen sizes (iPad Mini, iPad 7, iPad Air, iPad Pro 11 and 13, Galaxy Tab
  S4 and S9, Surface Pro, each portrait and landscape; Nexus 7, Kindle Fire; laptops/desktops 1024x768 to 2560x1440),
  each with 15 pages/states signed out and in (home, mix, ready mix, about, account, lost password, 404, phone menu,
  Rewards / Orders / My details, bag drawer, checkout with a bag). Automatic checks (sideways scroll, squeezed or
  overlapping cards, header items touching, cut-off text, broken images, JS errors), verified first against planted
  faults, plus screen-by-screen review: no problems found. Only a stray failed font request now and then: Chrome's
  preloader misreading an inline @import url('...') while the page streams in; the fonts themselves load normally.

### Packaging column in Orders (12 Oct 2026)
- fika-packing.php (snippet 103): WooCommerce > Orders gets a "Packaging" column after Status and RT. Each order shows
  Unfulfilled or Fulfilled; one click switches it (saved at once, the row does not open). Order meta _fika_packed
  (yes / no), saved on its own: no status change, no emails, no order note, rewards and RT untouched. Orders never
  marked show Fulfilled once Completed, otherwise Unfulfilled. Saved via POST /fika/v1/packed (shop managers only).
- Tested with a hidden REST test order (deleted): switching changed only that value; refused without login.
- 12 Oct 2026: marked all 478 orders numbered up to #1484 as packaged (Fulfilled) at the owner's request, through
  /fika/v1/packed; no order status changed. #1485 onwards left as they were.

### Fika customers: Rewards column (12 Oct 2026)
- fika-customers-admin.php (snippet 17): "Kg delivered" replaced by "Rewards": the kg that count in Fika Club
  (delivered + on the way, rewards-paid grams excluded, same as the lane), the lap and the next gift not yet claimed;
  chips for codes still available (personal, email-restricted codes not used up or expired: claimed rewards, win-back
  ...), gifts reached but not claimed, codes on an order on its way, codes used on a delivered order (with the order
  number), and the mystery taste. Guests: kg and codes, marked "guest, not in Fika Club". Sortable by kg. CSV export
  keeps Kg delivered and adds kg in Fika Club, next gift, codes available, codes used.
- 12 Oct 2026: "Delivery" column (same snippet 103), after Packaging: clicking Fulfilled saves the time
  (_fika_packed_at, Beirut time; switching back to Unfulfilled clears it). Due by the end of: the next day if packed
  before 17:00, the day after that from 17:00 (Inside Beirut, state BA); one more day Outside Beirut. Completed by the
  due day = "On time", after = "Late" (from the order's completed time); not delivered yet = "On time, due ..." until
  the due day ends, then "Late". Dash for: not packed, packed before times were saved (the 478 marked up to #1484),
  failed / cancelled / refunded / undelivered. Calendar days (Sundays count). Tested on 10 hidden test orders (deleted).
- 12 Oct 2026: #1485-#1494 were marked Fulfilled (15:54-17:03) before the Delivery column went live; their packing time was filled in from the order's last-changed time (the click). #1484 was switched back to Unfulfilled at 15:30 (left as is).
- 12 Oct 2026: Sundays no longer count as delivery days (due date skips them). #1493 and #1494 (clicked 17:01 / 17:03) counted as packed at 16:59 at the owner's request, like the rest of #1485-#1494.
- 13 Oct 2026: RT export of 13 Oct (470 parcels) applied through fika_rtd_apply (the webhook's code: RT column, order
  note, no emails), via a temporary admin-only endpoint (deleted). Matching: tracking already on the order (370), then
  phone + cash (45), then by name for 6 where RT's amount or phone differed (#1487; #1482 + #1483 sent as one parcel
  RTL86028171; #1497, #1503, #1505 with RT cash $1.80-$2.80 below the order). 38 status changes (37 processing ->
  completed, #1450 failed -> completed after a later delivery), 22 parcels linked / RT step updated. Delivered orders
  got the export time (13 Oct 23:51) as completed time, for the Delivery column. Cancelled #1148, #1151, #1284 left
  alone; old pre-WordPress parcels ignored. No parcel yet: #1484, #1509, #1510.

### Fizzy Pop hidden (14 Oct 2026, out of stock)
- Product 92 kept as published in WP Admin, set to catalog visibility "Hidden" and "Out of stock": gone from the
  shop grids, search, home carousel, bag suggestions and the mystery-taste wheel; its old product URL already redirects
  to Mix your own. To bring it back: Stock status "In stock" and Catalog visibility "Shop and search results".
- mix.html (pattern 241): a sweet no longer in the shop list now leaves a saved bag when the page loads (before, the
  bag's remembered name kept it, and checkout would have refused it).
- 14 Oct 2026: BUBS Forest Berry Ovals (product 121) got a new photo (media 1100, BUBS-Forest-Berry-Ovals-mini.webp,
  copy in wordpress/images/): 16 ovals cut from the old photo, laid out like the Fruity Lemon Mix Skulls photo (same
  1024 px picture, same pile size and coverage), so they read as minis. The old photo (media 484) stays in the Media
  Library. Both renamed with "(Mini)": "BUBS Forest Berry Ovals (Mini)", "BUBS Fruity Lemon Mix Skulls (Mini)"; slugs
  unchanged (the cartoons find products by slug). Checked: shop on phone and desktop, search "mini", bag, checkout.

## Checkout Fika Club invite redesign (2026-10-14)
- Snippet 16 (`fika-signup-nudge.php`): the guest invite on checkout is now "Turn this order into free sweets" with a
  "Free to join" ribbon, a line built from the bag weight (what this order counts toward and the next reward), a mini
  reward lane (Spin 1.5 kg, 100 g at 3 kg, 200 g at 6 kg, 400 g at 10 kg, 1 kg at 15 kg) with the fish at the bag
  weight, perk chips, and a pulsing "Join free & earn" button. Tapping it ticks "create account" as before and turns the
  card green ("You're joining Fika Club"). Sign-up logic unchanged. Live and checked on phone and desktop the same day.

## A customer's guest orders joined to their account (2026-10-14)
- Owner confirmed a customer's account (user 133) and a guest email of theirs (removed from these notes) are the same
  person. Guest orders #1067, #1191, #1270, #1407 (all completed) set to customer 133 the way fika_link_past_orders
  does (order note added, totals and lane refreshed). Billing emails on those orders unchanged. Rewards reach
  0.5 kg -> 2.8 kg. Done with a one-off REST endpoint (snippet 112), deleted afterwards.
- Later the same day customer 133 placed #1521 (processing) with the 3 kg gift (SWIM3, $2.80), reached only because #1519
  was still processing; #1519 was then cancelled (she is at 2.8 kg). Owner chose to honour the gift: #1521 left as is.
- The "no stacking pending orders" rule (owner's final version: rewards unlock from delivered orders, + the bag
  only while no order is on its way; the fish still swims with orders on their way, and a gift it passes thanks to
  one shows a waiting sign "unlocks once order #N is delivered"; cancelled / failed orders: the fish swims back and
  a code on that order is free again): LIVE since 2026-10-15 (snippets 11, 98, 91, 46; each matched git before).
  Before: no unused gift codes were affected; 14 won mystery tastes not yet in an order (3 of those customers have an
  order on its way: their taste joins once it is delivered). Checked after: customer 133 (2.3 kg delivered, #1521 on its way)
  unlocks nothing from a bag, her honoured SWIM3 on #1521 untouched; a test account with no orders and a 4.4 kg bag
  gets the gift for that bag at checkout, phone and desktop, no errors. No orders placed; test account, test saved
  bags and temp check snippets deleted.
- End-to-end check, 2026-10-15 (owner asked): hidden test account + two TEST orders (product 123, no stock
  tracking; safety snippet: no emails, no Meta, no order number), 2.5 kg delivered + 0.6 kg on its way. Passed:
  3 kg gift waits on the lane (tap: "unlocks once order #… is delivered"); the server refuses to unlock it; a 0.7 kg
  bag does not unlock it (drawer + checkout say it waits, no Use button); a saved code typed at checkout is refused
  with the same message; after the order is marked Completed the code applies; reopening the order withdraws the
  unused code again; cancelling the order on its way puts the fish back at 2.5 kg and the gift grey. No page errors on
  phone or desktop. (The lane heading shows an unspun mystery spin before the waiting gift: by design.) Test orders,
  customer, coupon, saved bag and temp snippets deleted afterwards.

## RT API key field (snippet 94) — 2026-10-16, LIVE
- WooCommerce > RT Deliveries has a new "RT API key" box: paste the key RT gave, Save (or Remove). Stored in the
  option fika_rtd_api_key (not autoloaded), shown only as its last 4 characters; saving/removing is logged.
  fika_rtd_api_key() returns it. Nothing uses it yet: parcel creation / status checks wait for RT's API docs.
- Live matched git before; after deploy the site and the webhook (401 without the secret, as before) respond normally.

## RT (Road Train Deliveries) API — docs received 2026-10-16 (wordpress/docs/RTD-Deliveries-API-v1.pdf)
- Base URL (live): https://app.rtdeliveries.net/api/v10 (reachable from the site: 401 without login, as expected).
  The sandbox URL in the docs (sendbox.rtdeliveries.net/api/v10) answers 404, so there is no working test server.
- Every request: headers apiKey (the key, saved in WooCommerce > RT Deliveries), Content-Type/Accept application/json,
  plus "Authentication: Bearer <auth_token>" from POST /merchant/signin {email, password} (the RT dashboard login).
- GET /get-shops (pickup points, shop_id), GET /get-package (packaging ids), POST /parcel-create, POST /parcel-bulk-create.
- parcel-create: shop_id, delivery_type_id (3 inside city / 4 outside), delivery_priority_id (1 express / 2 normal),
  special_request_id (4 none), invoice_no (our order number), customer_name, customer_phone ("11 digits"),
  customer_address (<=191 chars), cash_collection, currency_type (1 USD), optional packaging_id, note.
  Response gives tracking_id (links with the existing webhook). No cancel or status endpoint in the docs.
- Not built yet: needs the RT dashboard email + password (to sign in), the shop/pickup id, and RT's answer on phone
  format and on testing without a real parcel.
- 2026-10-16 (snippet 94, LIVE): the box is now "RT API login": API key + RT dashboard email/phone + password
  (options fika_rtd_api_key / _email / _password, not autoloaded; key and password never shown). "Test connection"
  signs in (POST /merchant/signin) and lists the RT shops with their IDs (GET /get-shops): read-only. Owner's choice:
  parcels will always be sent with Normal priority. Sending orders is not built yet.
- 2026-10-16: connection test OK (signed in with the owner's RT login). RT shop: "Swedish Mums", Aley, id 2392
  (default, active) = the pickup point for parcels. RT packaging list: "Box" id 3 (price 0). The saved API key is
  19 characters ending in 3456, the same shape as the key printed in RT's docs (RTD-merchant-123456), and RT's live
  server accepted it: confirm with RT it is the key meant for us. Test result now kept in an option (the site's cache
  dropped the transient).
- 2026-10-16 (snippet 94, LIVE but switched OFF): sending new orders to RT built (see the snippet header). Dry run on
  orders #1528-1530 built the right data (type 3/4, invoice = order number, COD total, note). Validation probe (a
  request missing customer_name, so RT refused it and created nothing): RT accepts 10-digit numbers (961 + 3xxxxxx).
  ONE test parcel created with the owner's OK: tracking RTL39012367, RT order 0303529, invoice FIKA-TEST-1, status
  Pending, delivery fee $5, cash 0, pickup date 16 Oct. The owner deletes it in RT's dashboard. Its webhook updates
  will wait under "Parcels to link" (no order matches): "Not a website order" clears them.
- 2026-10-16: owner's changes: no invoice number and no note sent to RT (name kept: RT requires it). Bags: 1 up to
  1.5 kg, +1 per started 1.5 kg; RT's API has no documented bags field, so 2+ bag orders get the private note
  "N bags: set the bag count in RT" (ask RT for the field name). Owner asked to send today's orders: #1526-#1530 sent
  (all 1 bag): RTL64834184 (#1526), RTL33197061 (#1527), RTL48810151 (#1528), RTL60502637 (#1529),
  RTL18444083 (#1530); tracking IDs saved on the orders. The automatic switch is still OFF.

### 2026-10-16 – RT parcels not made on the website (snippet 94)
- Parcels that reach the RT webhook but match no website order (made by hand in RT's dashboard) are now
  filed quietly under "RT parcels not from the website" on the RT Deliveries page: no menu badge, no to-do.
  The list is collapsed ("Show the list"); each row has a "Remove from list" button.
- Matching by invoice number (old manual parcels) still works as before.
- Orders the owner delivers personally are handled by hand in RT (change status or delete the parcel there).

### 2026-10-16 – Win-back emails: which name they greet (snippet 35)
- Real emails now greet the person who ordered (billing first name); the delivery name is used only when the billing
  name is empty. Checked: 455 people in the audience, 1 without a name ("Hi there,"); no order so far has a different
  billing and delivery first name, so nobody's greeting changes today.
- "Send a preview" now greets the person it is sent to (their account's first name, else their latest order's
  billing first name) and falls back to the sample name "Sara" when neither exists. alan.aboulhosn@gmail.com has no
  account or order, and the admin account has no first name, so previews to those still say "Sara".
- Later the same day: "Send a preview" has a "Name to greet (optional)" box. Order of choice: the name typed in,
  the recipient's account first name, their latest order's billing first name, the start of the address
  (alan.aboulhosn@gmail.com -> "Alan"), and only then "Sara".

### 2026-10-16 – Win-back email 1 in three parts (snippet 35)
- Designed with the owner on an interactive preview page (claude.ai artifact "Fika Reminder Email").
- Part 1 (unchanged): "We miss you!", the candy grid, the news box, "Pick your mix".
- Candy grid: new setting "Candies (email 1)" in WP Admin > WooCommerce > Win-back emails: four product pickers,
  set to BUBS Fruity Lemon Mix Skulls (Mini) 118, BUBS Forest Berry Ovals (Mini) 121, BUBS Bubblegum Skull 120,
  BUBS Raspberry Salty Licorice Skulls 107. Sold-out picks are skipped; all on "(automatic)" = the old rule.
- Part 2 "What fika means": illustration (media 1120, fika-email-friends.jpg), "Made for sharing", three boxes
  (Family time, Real quality, The warmth of sharing), bowl photo (media 1121, fika-email-bowl.jpg).
- Part 3 "Your rewards": the customer's delivered kilos in the current 15 kg lap (fika_swim_totals for accounts;
  Completed orders with that billing email for guests), a bar, the next reward and how far it is, the six stops
  (1.5 mystery taste, 3, 6, 10, 12.5 mystery taste, 15 kg) marked Reached / Next / to go. Members: "Your Fika Club",
  "See my rewards" (My account). No account: "Join the Fika Club", "your X kg count straight away", button to sign up.
  Staff accounts are treated as no account.
- Titles use the email's own h2 / .fika-mail-box styles (fika-emails.php forces p/td fonts and colours).
- Checked by rendering (not sending) for customer 133 (user 133, 2.3 kg) and the preview sample. Mode stays Test
  (only alan.aboulhosn@gmail.com); nothing was sent.
- Later the same day (owner: "the fonts are great", keep the grid): headings in the website's cute font
  (NF Le Petit Cochon) as pictures, media 1122-1126 (fika-email-h-we-miss-you / fresh-from-sweden /
  made-for-sharing / your-fika-club / join-the-fika-club .png, 2x, made by wordpress/email-assets/
  make-email-headings.js). "We miss you!" replaces the header text after wrap_message (alt text keeps the words).
  Opening line: "It's been a while since your last fika! While you were away, a few new sweets found their way onto
  our candy wall. Let us introduce them." Grid heading "Fresh from Sweden" + "Four new friends on the candy wall",
  the same 2x2 grid, then "Mix them with your old favourites. Every scoop is 100 g, so a little of everything is
  easy." (the "Fan favourites" fallback keeps its text heading and has no closing line). Rendered for customer 133, not sent.
- Later the same day (owner: the bar should look like the one on the website): part 3 shows the website's fish lane
  as a picture. The real lane (fika_swim_html with the manager preview) was drawn at phone size, 3x, three times:
  empty (wheels grey), full (gifts lit, wheels ticked) and the fish alone (turned to face right): media 1130-1132
  (fika-email-lane-empty / -full / -fish .png; wordpress/email-assets/make-email-lane.js). fika_wb_lane_url($g)
  combines them with GD for the grams in the current lap (100 g steps): water up to the fish, gifts reached lit,
  wheels the water has passed lit, the fish on top; saved once as uploads/fika-lane/lane-v2-<g>.png (a plain file,
  loads for Gmail's image proxy). Without GD or the pictures it falls back to the plain bar. Earlier test uploads
  1127-1129 were deleted; uploads/fika-lane/lane-v1-2300.png is a harmless leftover.
- Lane v3 (owner: the bar must be visible; add "kg" to the numbers): the track is white with a light blue edge
  (the website's lane is pink, the same as the email box), the marked numbers read "0 kg ... 15 kg" (the little
  chequered flag after 15 is dropped, the finish flag on the lane stays). Media 1133-1135 replace 1130-1132 (deleted);
  files are now uploads/fika-lane/lane-v3-<g>.png (v1/v2 files there are unused leftovers).

### 2026-10-16 – Website lane: "kg" after the numbers (snippet 11)
- The marked numbers under the fish lane (0, 3, 6, 10, 15) now read "0 kg ... 15 kg"; the other numbers (shown on
  wide screens only) stay plain. Tick labels no longer wrap. On phones the small chequered flag after "15 kg" is
  hidden (it would poke past the card edge); the finish flag on the lane stays.
- Checked before going live with the live lane CSS at phone (358 px) and computer (1000 px) widths, and after: home,
  Mix your own, Ready Mix, My account return 200 and the lane prints the new labels.
- Reward list (owner-approved preview): names in the cute font as pictures, media 1137-1141
  (fika-email-r-mystery-taste / 100-g-on-us / 200-g-on-us / 400-g-on-us / a-whole-kilo-on-us .png, 2x, 111 px tall,
  shown 22 px; wordpress/email-assets/make-email-rewards.js), alt text = the words. Mystery taste line is now
  "A free 50 g surprise". The "Delivered orders count towards the lane..." line under the list is removed.
- Greeting names (owner: make sure each name matches the customer): fika_wb_first_name() keeps the first word with
  a capital letter ("galia" -> "Galia", "SARA" -> "Sara", "Henriette rawady" -> "Henriette", "jean-paul" ->
  "Jean-Paul"); used for the audience (latest order's billing first name, else the account's first name) and the
  admin preview. Audit of the 457 people before: 67 lowercase, 3 in capitals, 6 full names, 1 empty ("Hi there,");
  after: all clean. Each email still uses that customer's own name and kilos (looked up by their email).
- The "Mix them with your old favourites..." line under the candy grid is removed (owner).
- Review fixes (owner: fix 1-6 and the tweaks; progress moved up):
  - Order: what's new, then the Fika Club progress (with a plain dotted divider, no "Your rewards" label), then
    What fika means.
  - Candies chosen in WP Admin are "Picked for you" / "A few favourites from our candy wall" (all products date from
    the 7 October import, so "new" was not true); automatic picks from the last 45 days keep "Fresh from Sweden".
    Opening line and subject follow: "We picked a few sweets from our candy wall we think you'll love:" /
    "It's been a while, customer 133! A few sweets picked for you" (new: "Here's what's new:" / "Here's what's new at Fika").
  - Inbox preview text (hidden div at the top of the body): "Your fish is only 700 g away from 100 g of free sweets
    🍬" for members, "You already have 2.3 kg towards free sweets 🍬" without an account, else "New sweets on the
    candy wall, and free sweets to swim for 🍬".
  - Plain-text copy (snippet 28, fika-emails.php): pictures with class fika-t keep their alt text (headings, reward
    names, lane); the hidden preview text is left out. Grid names and prices sit in their own blocks, so each
    becomes its own line.
  - Candy photos: JPG copies with off-white turned white (uploads/fika-email-img/p<id>-v1.jpg, GD), alt = product
    name; names shortened in the email ("BUBS ... (Mini)" dropped); name row 52 px tall so prices line up.
  - Box titles in the cute font (media 1146-1150: picked-for-you, lordagsmys-is-here, family-time, real-quality,
    the-warmth-of-sharing); a news title without a picture falls back to the text heading.
  - Lane v4: the website lane drawn 300 px wide (media 1143-1145, fika-email-lane4-*), shown up to 400 px, so gifts
    and kg labels read better on phones; files uploads/fika-lane/lane-v4-<g>.png.
- Checked by rendering (never sent) customer 133 (member, 2.3 kg) and nobody@example.com (no account), HTML and plain text.

### 2026-10-16 – Win-back email 1 goes Live on 17 October, 9:00 Beirut (snippet 35)
- Owner: this design is email 1; go live tomorrow 9:00 Lebanon time for everyone due for email 1; email 2 not live.
- New setting "Email 2" (email2, default 0, checkbox in WP Admin > WooCommerce > Win-back emails): while off, the
  run skips email 2 also in Live mode.
- One-off Action Scheduler action fika_winback_golive at 1792216800 (2026-10-17 06:00 UTC = 09:00 Beirut, EEST):
  switches the mode to Live and runs fika_winback_batch; each batch sends up to 50 (the run's cap) and schedules the
  next one 30 minutes later while 50 went out. At scheduling time: 248 due for email 1, 0 for email 2, so about five
  batches, done around 11:00; the daily run is next at 13:04 Beirut. The settings page shows the planned switch.
- Session check-ins at 09:02 and 11:15 Beirut to confirm (read-only).
- Cancelled the same night (owner: send nothing tomorrow, keep the current not-live status, more tests first):
  fika_winback_golive and any fika_winback_batch unscheduled; mode Test, email 2 off; nothing was sent (log empty,
  no send state). The daily run (13:04 Beirut) stays scheduled but in Test mode only reaches the test address,
  which is not due. The session check-ins were removed. The go-live code stays in snippet 35, unused until the
  owner says go.
- Note: one REST call at 00:12 UTC hit "Error establishing a database connection" (a Hostinger hiccup); it
  answered again 20 s later.
- New order (owner): the Fika Club progress opens the email (right after the greeting, no dotted line above it),
  then a dotted line and the candies with the news box and "Pick your mix", then What fika means. Opening line:
  "It's been a while since your last fika! Here's how close your Swedish fish is to free sweets, plus a few treats
  we picked for you." (new candies: "plus what's new on our candy wall."; never ordered: "Here's how our free sweets
  work, and what's on our candy wall right now."). Still Test mode, email 2 off, nothing scheduled, nothing sent.
- Progress check (owner: everyone has ordered, so everyone should show progress): of the 251 due for email 1,
  5 have an account and 246 do not; all 251 have delivered kilos (guest orders, old-store imports included, are
  found by billing email). The 0 kg version only appeared in previews to alan.aboulhosn@gmail.com (no orders).
- Preview: new box "Show it as this customer (their email)" - the preview uses that customer's name and Fika Club
  progress (fika_wb_email1( $to, $p, $as )) and still goes only to the preview address. The side-panel preview's
  "No account" example is now a real due customer without an account (4 kg), rendered for preview@example.com.
- Customers without an account: a reward their kilos have passed reads "Unlocks when you join" (pink) instead of
  "Reached ✓" (they cannot claim it before signing up). Of the 10 sample customers only Assil (2.4 kg) shows it.
- Checked for the loss-aversion idea: rewards on the website do not expire (no expiry anywhere in fika-loyalty.php /
  fika-taste.php). Of the 5 due members, Riwa, Zeina and Elena hold a won-but-unused mystery taste (user meta
  fika_tastes status "won"); none holds an unused gift code. Waiting on the owner's choice before any expiry wording.
- "Waiting for you" box (owner-approved; no expiry wording, since rewards do not expire): right after the greeting,
  only for members with something unused - mystery tastes won (fika_tastes status "won": "A free 50 g of Sour
  Cherries", "Fill your bag and your free 50 g is added at checkout."), claimed reward codes not used yet
  (fika_swim_open_codes), and gifts their delivered kilos reached but not claimed (fika_swim_unclaimed). Yellow
  dashed box, the candy photo, "Waiting for you" heading (media 1152, cute font), "Use it now" button (Mix your own).
  Their preview text becomes "A free 50 g of Sour Cherries is waiting for you on your Fika account 🍬".
  Of the 5 due members: Riwa, Zeina, Elena get the box.
- Opening line shortened: "It's been a while since your last fika! Here's how close your Swedish fish is to free
  sweets." (the "plus a few treats..." part removed).
- The three waiting mystery tastes were spun by the customers themselves on the website (Riwa 9 Oct, Zeina 11 Oct,
  Elena 13 Oct, Beirut time); nothing was spun or changed for them. The box line is now exact: the free 50 g joins
  the bag once delivered kilos + the bag reach the wheel's stop (fika_taste_need), so Elena (1.1 kg delivered, wheel
  at 1.5 kg) reads "Add at least 400 g to your bag and your free 50 g is added at checkout."; Riwa and Zeina
  (past 1.5 kg) keep "Fill your bag and your free 50 g is added at checkout."
- Wording (owner): "kilogram", never "kilo", in the email: "Every kilogram you order...", "A whole kilogram on us"
  (new reward-name picture, media 1153, fika-email-r-a-whole-kilogram-on-us.png; reward-name pictures may now shrink
  to fit a phone column), preview text "a whole free kilogram"; reward titles taken from the website are switched
  too. "kg" after numbers stays. Checked: no "kilo"/"kilos" left in the 10 rendered emails. The website itself
  still says "A whole kilo on us" (not changed).

### 2026-10-17 – "kilogram" instead of "kilo" on the website (snippets 10, 11, 16, 28, 91)
- Owner: never "kilo". Changed "every kilo" / "a whole kilo" to "kilogram" in the texts customers see:
  fika-loyalty.php (15 kg reward title "A whole kilogram on us", unlock text), fika-accounts.php (sign-up and
  confirm texts, welcome line), fika-club.php (club code email text; the welcome popup's "1 KG" badge regex now
  matches "a whole kilogram"), fika-emails.php (new-account email line "Every kilogram you order now swims you closer
  to a free one."), fika-signup-nudge.php (checkout invite lines and chip). Comments untouched; "kg" after numbers
  stays. Live copies matched git before; all five active without errors; home, Mix your own, Ready Mix, My account,
  About us return 200. Existing reward coupons keep their old description text (internal only).
- Win-back email: all reward-name pictures shown 17 px tall (one size, so "A whole kilogram on us" fits a phone
  column like the others).
- 2026-10-17: on the owner's request, one preview of email 1 shown as Riwa (account, 1.7 kg, waiting taste) was sent
  to alan.aboulhosn@gmail.com only (subject "[Preview] It's been a while, Riwa! A few sweets picked for you").
  No customer was emailed; mode stays Test.
- 2026-10-17: on the owner's request, six scenario previews of email 1 sent to alan.aboulhosn@gmail.com only, each
  shown as a real due customer: 1 account + reward waiting (Riwa), 2 account + waiting, needs more in the bag
  (Elena), 3 account, nothing waiting (Leen), 4 no account, below 1.5 kg (Sarah), 5 no account, passed a reward
  (Suzy), 6 signed up, never ordered (sample "Alan", 0 kg). Subjects start "[Preview n/6: scenario]". Mode Test.
- Link check before roll-out (all six scenarios rendered, not sent): "Join the Fika Club" and the lane picture for
  customers without an account now go to /my-account/#register (the page jumps to the sign-up form; with
  ?action=register it opened on the Log in form with sign-up below the fold). "See my rewards" and the members'
  lane go to /my-account/ (the Rewards page; signed-out customers see Log in first, then land on Rewards).
  "Use it now", the candy photos and names and "Pick your mix" go to /mix-your-own/. Footer: WhatsApp, mailto,
  Instagram (as in every order email). Shop links return 200; a wrong unsubscribe key shows "Link not recognised"
  and changes nothing. Mode still Test, email 2 off, nothing scheduled.

### 2026-10-17 – Win-back email 1 is Live (snippet 35)
- Owner's green light: email 1 to everyone who has not ordered in 30 days; email 2 stays off. Checked first:
  first_days 30, email2 0, 252 due for email 1, 0 for email 2. Started with fika_winback_golive at 16:23 Beirut
  (13:23 UTC): mode Live, first batch 50 sent, then a batch of 50 every 30 minutes (16:53, 17:23, 17:53, 18:23).
- One unsubscribe 30 s after the first batch, from a university address (queensu.ca, Microsoft 365): very likely a
  link scanner opening every link. Left unsubscribed (owner can decide). Fix: the unsubscribe link now opens a page
  "Unsubscribe from Fika emails?" with an "Unsubscribe me" button; only the button (a POST) unsubscribes. Checked
  with claude.unsub.test@example.com: opening the link did not unsubscribe; a wrong key still says "Link not
  recognised".
- TMP status snippet 168 ("TMP send status (Claude)") stays until the last batch is checked, then is deleted.

## Win-back email 1: stuck batch (2026-10-17/18)
- Batch 2 (17 Oct 17:03 Beirut) sent 21 emails and then hung before saving who had them; no batch 3 was scheduled.
  The daily run on 18 Oct 13:04 re-sent to 18 of those 21, then hung again at a different point in the list (so not
  one bad address; most likely the Hostinger SMTP server stalling after a burst, until PHP's 300 s limit ends the run).
- Fixed: win-back switched to Off; the 21 marked as sent (71 have email 1 now, 181 still due); fika_wb_run now saves
  the state after every email, so a run cut off part-way can never send anyone the same email twice.
- Owner's rule (18 Oct): never send anyone the same email twice; none is better than two. fika_wb_run now marks
  the email as sent and saves it BEFORE sending (a failed send is logged "not sent (mail error), not retried"), and
  only one run can go at a time (option fika_winback_lock; a lock older than 15 min, from a cut-off run, is taken over).
- Smaller batches (18 Oct): 10 emails per batch, 4 s apart, one batch an hour between 10:00 and 20:00 Beirut, at most
  60 a day (counted from the log); a mail error stops that batch. The daily action only starts the batch chain, and
  "is a batch waiting" counts pending actions only (the running batch is "in progress", which had stopped the old
  chain from planning its next batch). The 181 still due go out over about 3 days.
- 18 Oct 13:34: the first small batch froze again after 2 emails (a 3rd customer was marked and not retried). Cause
  is most likely Hostinger's per-mailbox sending limit (about 100 emails in any 24 hours on the free/legacy email
  plan; order emails count too): win-back had sent 91 in 24 h. Now: at most 50 win-back emails in any 24 hours
  (counted from the log), and a 30-second SMTP timeout on win-back sends so a held email fails instead of freezing.
  Win-back left Off until the owner says to resume.
- 19 Oct 17:11: a batch froze again on its 2nd email (only 41 sent in 24 h, so not only the mailbox limit; the
  30 s mail timeout did not end it). That customer stays marked (never retried). Fix: each batch now plans the next
  one BEFORE it sends, so a cut-off run no longer stops the chain; a batch that finds nobody due ends it.
  Two orders already came back after email 1 (#1539, #1540, 19 Oct).
- Why the 30 s timeout did not help: PHPMailer's SMTP Timelimit (wait for the server's answer) stays at 300 s;
  only Timeout (connect / each read) was 30. Now both are 30 s for win-back sends. Each send also records its steps
  with the mail server (option fika_winback_trace; a send that never reached "done" is kept in
  fika_winback_trace_stuck, the last 5), using PHPMailer's debug output filtered to commands and answers (no login
  lines, no email content). Checked with a send to an @example.com address, which Hostinger refuses at the end of
  DATA (nothing delivered): all steps recorded in 0.6 s.
- 19 Oct 2026: RT export of 19 Oct 17:12 (502 parcels) applied the same way (fika_rtd_apply, RT column + order note,
  no emails; temporary endpoint deleted). Matching: tracking already on the order, then phone + cash, and #1514 by
  name + phone (RT cash $27.80, order $27.40). 38 status changes: 35 processing -> completed (completed time = export
  time), #1461 and #1473 -> failed (RT: Cancel), #1529 -> failed (RT: Delivery failed). RT step updated on 12 open
  orders (#1507, #1522, #1531-#1540; #1532 "Return to warehouse"). #1530 is linked to RTL18444083 ($0 parcel); RT
  also has RTL74930512 ($27.40, delivered) for the same customer. Cancelled #1148, #1151, #1284 left alone; parcels
  not from the website ignored.
- 21 Oct 2026: cause of the frozen batches found. Every failed batch (7, 17-21 Oct) had been started by Action
  Scheduler "via Async Request"; every batch started "via WP Cron" finished. The async request is a loopback HTTP
  call the web server (LiteSpeed) ends part-way (no "noabort" for it). The 21 Oct 16:34 trace proves it was not the
  mail server: the 2nd email was accepted ("250 queued"), the 3rd customer was marked, and the run died before that
  email was even built. Fix: fika_winback_batch sends only when wp_doing_cron(); a run started any other way plans
  the batch again a minute later. The customers marked in a frozen batch (5 since mark-before-send) did not get the
  email (at least the last one provably not); they are not retried (owner's rule).

## Skeptical-buyer fixes (2026-10-22)
- Banner (synced pattern head, 239): "Order by 5 pm: delivered tomorrow in Beirut, in 2 days across Lebanon · Cash on
  delivery · Freshly sealed Swedish sweets" instead of the Nabatieh notice (which moved to checkout; the FAQ keeps it).
- Snippet 182 "Fika: product list in the page" (fika-products-inline.php): the Store API product list is written into
  every shop page as window.fikaProductsData (transient fika_products_json, 12 h; cleared + LiteSpeed purge on a
  product save, stock-status change or trash). window.fikaProducts() in pattern 239 uses it, else fetches as before.
  Grids list the sweets ~20 ms after the page is ready instead of ~330 ms (more on slow phones; the Store API call
  alone took ~2 s cold).
- Snippet 183 "Fika: delivery date at checkout" (fika-delivery-estimate.php): expected delivery above the Place order
  row (owner's rule: Beirut next day before 17:00 Beirut, 2 days from 17:00; outside 2 / 3 days; Sundays skipped like
  the Delivery column), both dates until an area is picked; "We can't deliver to Nabatieh and bordering cities for
  now." under the delivery area; the country field hidden (Lebanon is preset).
- About (page 257): "every kilogram swims you closer to free sweets".
- Previewed first by rewriting the live pages in a test browser only (Playwright route), then made live; the live
  copies matched git before they were replaced.

## Nightly candy sales into the FIKA Google Sheet (2026-10-22, not live yet)

- Shop side: snippet "Fika: daily candy sales for the FIKA sheet" (wordpress/snippets/fika-daily-sales.php).
  GET /wp-json/fika/v1/daily-sales?from=&to= (Beirut days, header X-Fika-Key) answers kg per candy per day under the
  Inventory tab's names. Counting: processing / on hold / completed, no TEST ORDER, 100 g per unit, mystery taste 50 g,
  refunded units off. Ready Mix stays its own line ("Ready Mix: <name>") until FIKA_DS_MIXES holds each bag's contents.
  The key is option fika_ds_key; admins read it at /wp-json/fika/v1/daily-sales-key. Never commit it.
- Sheet side: wordpress/google-sheet/fika-daily-sales.gs, pasted into FIKA > Extensions > Apps Script with the key.
  setup() once: Daily Sales tab (Date | Candy | Sold (kg) | Orders) filled from 2026-10-09; Inventory N "Sold since
  count" (orders after the candy's count date: Inventory System Q, else B8); Inventory E = C + D - N; Inventory System
  D (projected stock) = stock at count - sold since count instead of minus the forecast; nightly trigger 00:30 Beirut.
  nightly(): rewrites the last 7 days, then one Stock Log row per candy (Source "nightly orders").
- Name mapping agreed with the owner: Fizzy Blue = FIZZYPOP BLUE 6 KG LÖSVIKT, Fizzy Pop = Bubbliz Original.
- Preview from real orders 2026-10-09..22: 88 orders, 82.55 kg, all 31 candies matched; Ready Mix 21 kg unsplit.
- Tested offline (wordpress/google-sheet/test/): the snippet on the real orders matches the preview row for row; edge
  cases (refunds, 23:50 / 00:10, test / failed / cancelled, mystery taste, unmapped candy, a mix split) right; the .gs
  on a copy of FIKA recalculated in LibreOffice: setup 247 rows, nightly adds the new days, a second run the same
  night changes nothing, Cola N 0.5 -> E 31.265 to 30.765 and Inventory System D the same, no new error cells, wrong
  key = error (Google emails the owner). Google-style requests reach WordPress through the CDN; 3 tries 20 s apart.
- Go live (owner's word): fill FIKA_DS_MIXES (grams of each candy per 500 g bag, product ids), re-run the tests, then
  WORK=<scratch> wordpress/google-sheet/golive.sh (installs with POST, checks the link, writes the owner's script
  with the key), send that file, owner follows wordpress/google-sheet/README.md, then read the sheet to confirm.
- FIZZYPOP BLUE has no Est. Quant., so it gets no nightly Stock Log row (Inventory System D still subtracts its sales).
- Inventory E25 (FIZZYPOP BLUE) has no formula; setup leaves it, so the Inventory System flags it "Est. Quant. blank".

## Halloween week look (2026-10-23: installed as snippet 184, look OFF until the owner clicks)

- Snippet "Fika: Halloween week look" (wordpress/snippets/fika-halloween.php), built by build-halloween.py from
  fika-halloween.css + fika-halloween.js. Adds body class fika-hw, the Creepster font, the CSS (wp_head) and the
  decorations (wp_footer). Colours and decorations only; no markup, text, links or shop code change.
- Look: night background, pumpkin orange instead of the blue, Creepster section titles with a skull, candy photos in
  tombstone frames, banner dots as skulls, bats, cobwebs and a dangling spider in every hero, glowing googly eyes,
  skull row in the footer. Cart / checkout / My account: night page, forms stay light, orange Place order.
- On from activation until FIKA_HW_END = 2026-11-01 00:00 Beirut, then off by itself; LiteSpeed purged once on
  activation (option fika_hw_live = version) and by the one-off cron event fika_hw_ended at the end.
- Tested in a test browser (HTML rewritten, nothing live): home, Mix your own, Ready Mix, About, My account, phone
  and desktop; add to bag, the bag drawer, checkout via the bag's button, cart, phone menu: no page errors, no order.
- Every fish SVG (identified by its tail path 'M62 38 L90 22': rewards lane, sign-up card, Fika Club card and pop-up)
  is swapped for a spider, also when added later (MutationObserver). Cursor: jack-o'-lantern PNGs in
  wordpress/cursor/halloween (draw.py), lit + tilted over links; the fish bite on click is hidden.
- Off / on in one click: "Halloween look" in the WP admin top bar (option fika_hw_on, absent = off; nonce, admins only,
  purges LiteSpeed). Status for admins: GET /wp-json/fika/v1/halloween.
- 2026-10-23: snippet 184 "Fika: Halloween week look" installed active (POST), live copy = git, status on:false; all
  shop pages 200 with no theme markup; checked on phone and desktop: unchanged for customers. Switching the snippet off removes it entirely; the normal site underneath is never changed.
- Noticed, not changed: the My account page says "Every kilo you order" (owner rule: kilogram).

- Fixed in wordpress/google-sheet/golive.sh: the app password has spaces, so curl gets it as one quoted -u argument.

## About page: Lördagsmys -> Fredagsmys (2026-10-23, live)

- Owner: the section should be about fredagsmys (Friday), not lördagsmys. Changed in about-us.raw.html and
  build-shop-pages.py: heading "Fredagsmys, now in Lebanon"; "Fredagsmys (say "fray-dahgs-mees") means "Friday
  cosiness""; "When Friday evening comes ... after the week"; the Saturday-sweets sentence replaced with "All over
  Sweden, Friday night means the sofa, a film and a bowl of sweets, and the whole week builds up to it."; "We think
  fredagsmys fits right in"; "make Friday night the sweetest night of the week"; "Build your Friday bowl". The delivery
  line "Monday to Saturday" stays. Live page 257 matched git before the change.
- Still says lördagsmys: the win-back email (fika-winback.php: "Lördagsmys is here" block, "Family time" text).
- 2026-10-23 win-back email: Fredagsmys instead of Lördagsmys. Code (snippet 35, POST, live = git): defaults
  "Fredagsmys is here" / "Make Friday night the sweetest night of the week: ...", "Family time" now "Friday evening ...
  In Sweden it is called fredagsmys ...", heading picture fika-email-h-fredagsmys-is-here.png (media 1175, 817 x 104,
  drawn like the others). Saved settings (option fika_winback_settings) news_title / news_text changed by a temporary
  admin route (removed). At the change: mode live, no batch pending, lock free, next daily run 2026-10-24 08:55 UTC.
  Whole email shown in the "Fika Win-back Email" artifact (10 real customers, rendered by the shop's code, not sent).
- 2026-10-23 15:07: About page 257 updated (POST, saved text = git, live matched the checked copy first); the page
  shows Fredagsmys, no Lördagsmys; checked on phone and desktop; Halloween look still off.
- 2026-10-24 Halloween look fixes (owner's review of the preview), installed in snippet 184, still OFF:
  flat night section backgrounds (no lighter boxes); badges as a pill at the top middle of the tombstone; Ready Mix
  photos swapped (only while the look is on) for white-background copies, media 1178-1180
  (wordpress/media/halloween, made by whiten.py: only the neutral grey backdrop is whitened, bag and sweets kept);
  "Can't decide?" / "Rather pick your own?" box black with orange; About "How it works" cards, links, number circles
  and buttons themed; footer copyright readable; phones: no cobwebs (they read as patches under the fixed header),
  smaller spider between Menu and the bag icon, two bats. Preview: googly eyes placed by the live home page's own
  eye script (home-skull-eyes.html in git is an older version), photo sizing script kept.

## Fika inbox at checkout (2026-10-24, preview only, not live)

- Snippet "Fika: customer texts at checkout" (wordpress/snippets/fika-checkout-texts.php): a card just under Place
  order (.wc-block-checkout__actions_row) that plays real customer WhatsApp messages (owner's screenshots, word for
  word, no names) like a chat: typing dots + "a customer is typing...", the bubbles with their times, the pink heart.
- The fitting message first: BUBS Wild Berry Pomegranate (108) in the bag -> the Wild Berry message (left out while
  108 is out of stock); sweet and sour candies or the Sweet & Sour Mix (94) -> "loved both the sweet and the sour".
- One fixed height (the tallest message, measured at the page width), messages anchored at the bottom: the Place order
  button never moves (tested: phone and computer, 21 s, button position constant). Plays only on screen; a mouse
  or keyboard focus pauses it (touch does not); tap / arrow = next; reduced motion = no typing, no auto-play.
- "N orders delivered since August" = wc_orders_count('completed'), cached 6 h (488 on 2026-10-24).
- Halloween look: avatar fish becomes the spider by itself; fika-halloween.css tints the card's blue to the
  checkout's purple (in git, goes into snippet 184 with its next update).
- 2026-10-24 owner: switch to the next chat automatically, 1 second after each chat's animation ends. Now: next
  customer 1.32 s after the heart is added (its pop takes .32 s) -> measured 1.32 s every time; the mouse-over pause
  is gone (it made the card look stuck); keyboard focus still pauses; reduced motion: a new message every 4 s.
  After the arrow, the heading shows "Real texts from customers" again (it kept "typing...").
- Working checkout copy for the owner: wordpress/checkout-preview (capture-co.js, assemble-co.py).

## 2026-10-24: Fika inbox checkout card, where it sits (NOT live)

- Computer (two-column checkout): top of the right-hand column, sticky (top 24px), so it is 80-100% on screen while the
  whole form is filled in; the order summary scrolls under it. Tried under the summary instead: unseen for the first
  two thirds of the form, so not used.
- Phone: card stays just under Place order; a slim message (short texts only) slides up from the bottom 8 s in, then
  4.5 s every 18 s. Hidden while typing in a field, while the card or Place order is on screen, and for the visit once
  closed with x (sessionStorage fikaToastOff).
- The counter updates as soon as the next text is chosen, so a tap on the arrow during the fade moves one step.
- Preview: https://claude.ai/artifact/Cvhdgb4AqaeNancaP52jTQ (version 2). Going live: create the snippet from
  wordpress/snippets/fika-checkout-texts.php, and update Halloween snippet 184 with the .fika-texts CSS (stays OFF).

## 2026-10-24: Fika inbox LIVE; full journey; speed work (in progress)

- Customer texts at checkout went live as snippet 190 ("Fika: customer texts at checkout"), from
  wordpress/snippets/fika-checkout-texts.php. Checked on the live checkout (bag with two sweets, no order): computer card
  in the right column 80-100% on screen while scrolling; phone message slides up while filling the form, hides while
  typing and near Place order; no page errors.
- Halloween snippet 184 updated with the .fika-texts purple (live copy matched git first); look still OFF
  (GET /fika/v1/halloween on:false, no fika-hw on the home page).
- Journey on 7 devices (desktop, laptop, iPad, iPhone, Instagram, Facebook, small phone): all pass (38-39 checks
  each), no failed requests, no script errors, order request stopped (no orders). 7 saved test bags removed.
- Speed, snippet 23 (fika-speed.php) LIVE:
  - Theme fonts at checkout / cart / account (Open Sans, Fira Sans, Roboto: up to 580 KB .ttf) replaced by Latin
    .woff2 copies of the same files (Open Sans at normal width only): media 1181 (Fira Sans 32 KB), 1183 (Roboto 25 KB),
    1184 (Open Sans 54 KB); sources in wordpress/fonts. The theme's rules for those three are left out (else the full
    files were still fetched for a ✓ or an emoji); other theme fonts unchanged. Uploaded through temporary admin-only
    woff2 snippets 191 and 192 (both deleted); an earlier 94 KB Open Sans (media 1182) was deleted.
  - Shop pages: the Open Sans copy replaces Google's Open Sans style sheet (it held up the first paint).
  - Each shop page's top photo (.fika-photo) is preloaded at high priority, read from the page's own styles (home:
    phone or computer copy by width; placed after the viewport tag, else phones took the computer photo too).
  - A/B in the test browser (same page copy, 4 runs, median, first visit), main picture (LCP), phone 4G / computer:
    home 1.25 -> 1.12 s / 0.61 -> 0.64 s; Mix your own 1.12 -> 0.84 / 0.69 -> 0.59; Ready Mix 0.98 -> 0.80 /
    0.66 -> 0.63; About 1.21 -> 0.88 / 1.08 -> 0.71. Photo request starts at ~0.07 s instead of ~0.7 s.
    Phone home first text +0.13 s (the photo now shares the start). Checkout fonts on a phone 250 KB -> 32 KB.
  - Checkout and account screenshots pixel-identical before / after (phone and computer).

## 2026-10-26: Halloween look, quality pass (owner: "below par, keep the normal site's standards")

- Eyes off in the preview on computers: the captured copy kept the capture window's width (1400 px) on the hero,
  sections and shop grids, so on any other screen the photo filled the window but the eyes were laid out for 1400 px
  (20 px off at 1440). The preview now re-fits them per screen (wordpress/halloween-preview/keep-fit.js.html, the
  shop's own fitX); eyes match the shop to 0.0 px at 1280, 1366, 1536, 1920 and phones 360, 390, 430. On the live
  site the eyes were already right.
- Look fixes (fika-halloween.css/.js, in git, NOT yet in snippet 184; look still off): photos no longer washed out
  (dark band only behind the header, night fade at the bottom); webs smaller and under the header (not over the
  logo / icons); spider drops between logo and menu; bats fly below the menu; scrolled header solid (no blurred
  buttons behind it); account icon bone like the bag; video slider arrows / dots / Sound in orange; reviews card at
  checkout pale lilac with a night-purple avatar.
- Preview republished (version 5) from a fresh capture; checked every screen on computer and phone side by side
  with the normal site; no errors, no broken images, no sideways scroll.
- Owner saw a gap between the menu and the stuck filter bar on Mix your own (preview only: the shop and the live
  look have 0 px at 1280, 1440, 1920 and phone). The capture froze the bar's top (130 px, from the taller menu at the
  top of the page); keep-fit.js.html now keeps it 1 px under the menu as you scroll, like the shop. Search
  magnifier and focus ring orange in the look. assemble.py takes HW_CSS=<hw.css> to apply a CSS-only change without
  a new capture. Preview version 6.
- Owner's notes (26 Oct): the hanging spider has googly eyes (own layer <b> above the legs); the webs sit right in the
  photo's top corners again (top 0); room under the "All pick & mix" squiggle (#shop .mx-head margin 18 px: 12-13 px
  clear of the arched cards on computer, 10-42 px on phones). Preview version 7. Snippet 184 not yet updated.
- Pumpkin click (owner, 26 Oct): each left mouse click with the look on shows a soft orange glow ring from the middle
  of the pumpkin cursor and four embers (orange / slime green) drifting up, ~0.55-0.75 s, then removed. Mouse only
  (not touch), none with reduced motion, pointer-events none (links and buttons unaffected; tested). Preview
  version 8 (assemble.py HW_JS adds the boo:start..boo:end part of hw.js). Snippet 184 not yet updated.

## 2026-10-26: "Two new drops" arrival popup (preview, NOT live)

- Owner: a popup on arrival with two offers, both 500 g and $14: (1) Limited Edition Drop, sweet & sour bundle: the new
  BUBS Sour Strawberry Vanilla Diamond (not in the shop yet, no photo: drawn stand-in) with BUBS Wild Berry Pomegranate
  Ovals (product 108, now out of stock) back with limited supply; (2) Skull Mix: the 5 BUBS skulls (120 Bubblegum,
  124 Cola, 122 Lemon Raspberry, 118 Fruity Lemon Mix (Mini), 107 Raspberry Salty Licorice) in a skull-shaped bag.
- wordpress/snippets/fika-drops-popup.php: shows 0.4 s after arrival, once per visit (sessionStorage fika_drops_seen),
  home / Mix your own / Ready Mix / About only, never right after an order (?fika_order, the Order confirmed popup);
  closes with x, Keep browsing, tap outside, Esc. Bag illustrations drawn in SVG with the shop's cut-out candy photos.
  Night colours under the Halloween look. "Add to bag" only says Added in the preview.
- To go live: two products (Ready Mix category, 500 g, $14) for the bags, the Add to bag hand-off to the Fika bag,
  product 108 back in stock, the Diamond product + photo.
- Preview: https://claude.ai/artifact/FtuVBAcKfELbevxULmaetB (wordpress/drops-preview).
- Owner (26 Oct): Halloween themed, realistic pictures with the skulls (and the pomegranate drop) coming out of the
  bag. Redone: the popup shows only while the Halloween look is on (fika_hw_on(); managers: ?fika_drops=preview),
  night card with cobweb and bats, Creepster title, the arched Halloween photo frames, orange buttons; phones get the
  two offers side by side (fits 360-430 px phones and a 1280x720 laptop without scrolling). Pictures: real photo
  composites (wordpress/images/drops): the Fika bag from the Sweet Mix photo recoloured black (Skull Mix, bone skull
  sticker) and night purple (Limited Edition sticker), orange logo, real candy cut-outs inside the opening and spilling
  out. Preview version 2 (Halloween look only).
- Preview on the real site (owner, 26 Oct): snippet 193 "Fika: Halloween drops popup (hidden until FIKA_DROPS_LIVE)"
  installed with FIKA_DROPS_LIVE false: customers never see it, also when the Halloween look is switched on; photos
  media 1195 (Skull Mix) and 1196 (Limited Edition Drop). Snippet 184 updated with all the Halloween fixes since 24 Oct
  (live copy matched git first; the look stays off: /fika/v1/halloween on:false) and a private preview link:
  https://swedishfikalb.com/?fika_preview=5d13fcd594 shows the Halloween look (and the drops popup, once per visit)
  to whoever opens it, no login needed; links on the page keep the key; a note at the top says it is a preview.
  Checked on the live site, phone and computer: normal visit = normal shop, no popup; wrong key = normal shop;
  preview link = look + popup + both photos, next page keeps the look, popup not repeated; no script errors.
- Going live with the drops: create the two 500 g products (Ready Mix), connect Add to bag, stock for product 108,
  then set FIKA_DROPS_LIVE to true in snippet 193.
- Owner (26 Oct): the drop is the classic Sweet & Sour Mix with the limited candies in the bag; the Skull Mix label is
  "Halloween offer"; both bags in the Ready Mix tab, 500 g, $14 like the other Ready Mixes.
  - Products 1200 Limited Edition Drop (menu order -2) and 1201 Skull Mix (-1): simple, $14, Ready Mix, Gelatin Free,
    "One 500 g bag: ...", photos 1204 / 1205; published but catalog visibility HIDDEN, so customers' Ready Mix tab
    still shows the 3 mixes (checked: Store API catalog list and the in-page product list).
  - New drop picture from the real Sweet & Sour Mix photo (classic candies kept, limited candies mixed in), popup
    media 1199; earlier media 1196, 1197, 1198, 1202, 1203 (my own uploads, unused) deleted.
  - Snippet 193: copy "Our classic Sweet & Sour Mix with this season's limited candies in the bag: the NEW ... and
    BACK ...", sub "Sweet & sour mix, 500 g"; Skull Mix badge "Halloween offer"; Add to bag puts rw1200 / rw1201
    (500 g) in the Fika bag like the Ready Mix tab, "See my bag" opens the bag; in the preview the tab lists the two
    bags first with "Limited edition" / "Halloween offer" labels.
  - Tested on the live site through the preview link, phone + computer: popup -> bag (both $14) -> checkout (both
    bags, $28; the order request was stopped, nothing ordered); normal visit unchanged; no script errors.
  - Going live: catalog visibility of 1200 / 1201 to visible, FIKA_DROPS_LIVE true (snippet 193), stock for 108.
- Owner (26 Oct): one click on the Halloween switch should bring the updated version. Snippet 193 now has
  FIKA_DROPS_LIVE true and follows the switch: popup with the look; products 1200 / 1201 visible in the Ready Mix tab
  while the look is on (option fika_hw_on and before 1 Nov), hidden again when it is switched off or ends (checked
  on init, changed only when the switch moved, then product list + page cache cleared; option fika_drops_visibility).
  Logic tested offline (off / on / off / on / ended). Snippet 184 already held all of today's Halloween fixes.
- At install the switch was already ON (/fika/v1/halloween on:true, switched from the admin bar), so it went live at
  once: checked as a customer, phone + computer: look, popup on arrival (not again on the next page), both bags first
  in the Ready Mix tab with labels, Add to bag -> bag -> checkout $28 (order request stopped, nothing ordered), no
  script errors.
- Owner (26 Oct): the drop picture "more concentrated with the new releases", and the name "Fan Favourites Mix".
  - Picture: 21 Pomegranate Ovals / Strawberry Vanilla Diamonds packed into the spill (was a handful), sticker now
    "FAN FAVOURITES · LIMITED EDITION · 500 G" (images/drops/compose2.py, stickers.html). Popup media 1206
    (fika-drop-fan-favourites.webp), product photo 1207 (fika-ready-fan-favourites-mix.jpg, pure white); the old
    1199 and 1204 deleted (nothing used them any more).
  - Product 1200 renamed "Fan Favourites Mix", slug ready-fan-favourites-mix (product pages send customers to the
    Ready Mix tab anyway, old and new link alike); short description "...packed with this season's limited fan
    favourites...". The "Limited edition" badge and the grid label stay.
  - Snippet 193: card title, Add to bag name, picture and alt text (live copy matched git first; POST).
- Customer journey on the live site, Halloween look on, phone (390 px iPhone) + computer (1440 px), no orders
  (tools/journey: journey-halloween.js, checkout-place.js): home with the look (eyes, header, pumpkin click), popup on
  arrival with both new pictures, closes, not again in the visit; Mix your own + / -; Ready Mix: Fan Favourites Mix and
  Skull Mix first with their labels and the new photo, Add to bag 500 g; About us; bag drawer (3 lines, remove one,
  totals update); checkout: same lines and total as the bag, Inside Beirut delivery $5 priced in ~5 s, form filled,
  Place order sent the order request (stopped in the browser: the "something went wrong" message after it is the
  stop); My account login; 404 page with the shop header; no sideways scroll, no broken pictures, no script errors.
  Noted: one stray 404 for "/ready-mix/url(https:/fonts.googleap..." once on the phone, not seen again in 5 more
  visits, page unaffected; the checkout takes ~5 s to price delivery after the area is chosen (button works after).
- Owner (26 Oct): the candies' eyes red "to resemble Halloween". Previewed two options on the live home page (red iris
  on white / fully glowing red); owner chose the glowing red: .fika-eye blood-red gradient with a red glow, black
  pupils with a pale highlight (fika-halloween.css, rebuilt snippet 184; live copy matched git first, POST). Only with
  the Halloween look; the normal site keeps its white googly eyes. Checked live on phone and computer (cached pages
  carry it too).
- Owner (27 Oct): the home page's READY-MIX heading kept the normal font in the Halloween look. Its font is written
  on the heading in the page (inline font-family !important, which no style sheet can beat). Halloween snippet 184
  now sets Creepster on that heading itself while the look is on (fika-halloween.js heads(); the page is not
  touched, the normal site unchanged). Live copy matched git first, POST. Checked live, phone + computer: all four
  home section headings (Mix your own, READY-MIX, Loved across Lebanon, FAQ) in Creepster, no script errors.
- Fan Favourites picture: owner said do not put the redesigns live (v2 and v3 stay in git only); the live picture
  is still the one from 26 Oct.

### Customer note envelope in Orders (27 Oct 2026)
- Snippet 194 "Fika: customer note envelope in Orders" (fika-order-note-icon.php, admin only): in WooCommerce >
  Orders a small golden envelope next to the customer's name when the order has a customer note (the note typed at
  checkout); hovering it shows the note. Printed in a narrow column after Order, then moved next to the name by a few
  lines of script (WooCommerce's Order cell takes no extra HTML); without script it stays in that column. Orders are
  only read. Works for the HPOS orders page and the old posts page.
- Checked on the real orders list (rendered through a temporary admin-only route, snippet 195, deleted): 20 rows,
  envelopes on exactly the 2 orders with a note, none on the others. The first version of that temporary route hit a
  PHP error inside its own request (shop unaffected); WordPress may have emailed the site admin address about it.
- 27 Oct (owner: "send this one live"): the Fan Favourites picture from the owner's reference (images/drops/v3,
  final-d: their bag, sticker FAN FAVOURITES, real-look Strawberry Vanilla Diamonds and Pomegranate Ovals in front,
  classics mixed in). Product photo media 1213 (fika-ready-fan-favourites-mix-v3.jpg, 1024x1280, white); popup
  media 1212 (fika-drop-fan-favourites-v3.webp, 720x745, on the popup's bone table). Product 1200 image and snippet
  193 (picture + alt; live copy matched git first, POST) updated; old media 1206, 1207 deleted (nothing used them).
  Checked live, phone + computer: popup and Ready Mix card show the new picture, no script errors.

### 2026-10-27 – Bag reminder: Halloween version (PREVIEW, NOT LIVE)
- Owner: all the Halloween ideas for the "Your bag is waiting" reminder, preview first.
- wordpress/snippets/fika-bag-reminder.php (git) now holds the Halloween version, switched off by FIKA_BAG_HW_LIVE
  false; it is NOT installed yet: live snippet 25 is still the previous version (git differs from live until the
  owner approves; installing was held back as a change to live sending code without approval).
  - While FIKA_BAG_HW_LIVE is true, the Halloween look is on (option fika_hw_on) and before 1 Nov: night purple and
    orange, the logo with bats and a cobweb, Creepster headings as pictures, "Something sweet is still lurking in
    your bag...", orange button, "New this Halloween" panel with Fan Favourites Mix and Skull Mix (only those on
    sale), subject "Your Fika bag is waiting... 🎃". Otherwise the normal reminder (rendered pixel-identical).
  - Also in that version: the reminder is marked as sent before it goes out (CLAUDE.md rule; today it is marked
    after the send).
  - Preview route in that version: GET /fika/v1/saved-bags/sample?hw=1|0 (never sends).
- Pictures uploaded (unused until it goes live): media 1214 fika-email-hw-logo.png, 1215-1219
  fika-email-hw-foot-top/wa/mail/ig/bottom.png, 1220-1223 fika-email-hw-h-your-bag-is-waiting / your-bag / delivery /
  new-this-halloween.png (sources and tools: wordpress/email-assets/halloween).
- Preview rendered from the new code through temporary admin-only snippets 196-198 (each deleted; no sending, no
  saving), shown on the "Fika Win-back Email" artifact (now "Fika emails": Halloween + normal bag reminder, then the
  win-back customers).
- Owner (27 Oct): "Add to bag" under each Halloween bag in the email. The link is the bag's own link plus
  &fika_add=<product>: the saved bag comes back with that Halloween bag added (one more if already there), then the
  checkout opens with the email filled in. Only 1200 / 1201, only while on sale. If the bag link no longer works
  (ordered, too old), the Halloween bag is added to the cart as it is and the checkout opens. Price and button on
  their own row, so both buttons sit level. Still preview only (snippet 25 not installed); the link itself can be
  tested only once installed (plan: a saved test bag @example.com, no order).
- Owner (27 Oct): footer text orange. Footer pictures redone: all text orange (Fika wordmark, tagline, WhatsApp /
  Email us / Instagram, bottom line), icon badges bone. New names fika-email-hw2-foot-top/wa/mail/ig/bottom.png,
  media 1229-1233 (the server kept serving a cached bone copy under the old name); old 1215-1219 and 1224-1228
  deleted. Code: the footer swap now points at hw2. Still preview only.
- Owner (27 Oct): orange icon badges in the footer too (icons dark on orange): media 1234-1236
  fika-email-hw3-foot-wa / mail / ig.png; the bone-badge versions 1230-1232 deleted. Still preview only.
- 28 Oct (owner: "send it live"): snippet 25 installed with FIKA_BAG_HW_LIVE true (live copy matched the previous
  git version first; POST). Halloween look is on (until 1 Nov 00:00 Beirut), so reminders now go out in the
  Halloween look, marked as sent before the send. Checked: sample = Halloween subject, logo, 2 Add to bag buttons,
  orange icons; home / Mix your own / checkout respond normally.
  End-to-end test (claude.bagtest@example.com, no order): checkout email typed -> bag saved (2 x Bubblegum Skull);
  the email's "Add to bag" links opened in fresh browsers: phone -> checkout with Bubblegum Skull + Fan Favourites
  Mix, $19.60, email filled in; computer (Skull Mix link) -> + Skull Mix, $33.60; the shop's bag matched. Test bags
  removed (DELETE /fika/v1/saved-bags/test: 7 removed, none left), so no reminder goes to the test address.

### Order source and Meta ad results in Orders (28 Oct 2026)
- Snippet 203 "Fika: order source in Orders (Meta ad badge)" (fika-order-source.php, admin only, orders only read):
  a "Source" column after Order (Meta ad · campaign / Instagram / Facebook / Google / Direct / Other), from
  WooCommerce's own order attribution (_wc_order_attribution_*: on all orders, the script loads on every page).
  Meta ad = utm_source ig / fb / facebook / instagram + utm_medium paid (Meta adds these with campaign / ad set /
  ad numbers to every ad click); the Instagram bio link is utm_medium=social, link_in_bio.
- Box above the list: Meta ad orders and sales, today and in total, per campaign (processing, completed, on hold,
  pending; cancelled / failed / refunded not counted; cached 5 min, transient fika_src_ads2). Campaign names in
  FIKA_SRC_CAMPAIGNS: 120250075140790390 = Halloween, 120249990307440473 = Launch (10-14 Oct).
- Checked on the real list (temporary admin-only route 204, deleted): Halloween ad 2 orders $90.40 today (#1569,
  #1571), launch campaign 13 orders $573.20 (#1460-#1522, one failed not counted).
- Same day (owner: WooCommerce's Origin column already shows the source): the Source column is removed; orders from
  a Meta ad get a "Meta ad · campaign" tag under their Origin (Origin says "Ig" for the ad and the bio link alike).
  The Meta ads box above the list stays. Checked: #1569 and #1571 tagged, #1568 / #1570 / #1572 not.

### 2026-10-28 – Meta pixel / Conversions API check; Halloween look found switched off by Code Snippets
- Pixel + CAPI (snippet 43, live == git): Meta accepted every server event 21-28 Oct, none refused (28 Oct: 790,
  about double a normal day = the ad). Every order 26-28 Oct has "Meta: purchase sent to the Conversions API",
  including the two ad orders #1569 / #1571. Ad-visitor journey (phone + computer, Meta requests stopped so nothing
  reached Meta): pixel 2660128037781548 inits; PageView, ViewContent, AddToCart, InitiateCheckout fire in the browser
  and each has its server copy with the same event ID (dedup); _fbp, _fbc (from fbclid) and fika_vid set. Halloween
  popup "Add to bag": AddToCart $14, content_ids 1200, browser + server, same ID.
- Found while testing: the Halloween look, the drops popup and GET /fika/v1/halloween were gone from the live site.
  Snippet 184 active and its code intact in the database (72,860 bytes, == git), but Code Snippets 3.10.2 loaded it
  as EMPTY (get_snippet code ''), so it never ran. Bisected with inactive copies: the comment line `/* boo:end */`
  alone makes the plugin blank a snippet (the plugin must have changed: the line had been there since 26 Oct). No other
  active snippet affected (all checked: database length == loaded length). Fix: comment reworded in
  fika-halloween.js ("// end of the pumpkin click glow"), rebuilt (version 59257bc078), POST to 184: loads 72,877
  bytes, /fika/v1/halloween on:true, look + popup back on home / Ready Mix / ad links (LiteSpeed purged by the new
  version). Down for part of 28 Oct (after ~00:40 UTC, when it was last seen working, until 18:40 UTC); the Halloween
  bags stayed in the Ready Mix tab and kept selling. Rule: never write `/* name:end */` style comments in snippets.
- Temporary diagnostic snippets 207, 208 and the bisect copies deleted; earlier temp snippets 195-206 are in the
  Code Snippets trash, inactive.
- Owner (28 Oct): "never again; Halloween stays until I click the button".
  - No end date: FIKA_HW_END 2099-12-31 (build-halloween.py); /fika/v1/halloween shows ends 2099. The look, the
    drops popup, the two bags in the Ready Mix tab (193) and the Halloween bag reminder (25) all follow the admin-bar
    switch only. Snippet 184 reinstalled (live == git first).
  - Snippet 221 "Fika: snippet guard" (fika-guard.php, global, priority 99, runs after the others): watches
    184 fika_hw_on, 193 fika_drops_img, 25 fika_bags, 43 fika_meta_send, 11 fika_swim_totals. If a watched snippet is
    active but its function is missing (the plugin skipped it), the guard runs its code from the snippets table
    (rescue), logs it (option fika_guard_log) and emails the admin address (at most once per 6 h, marked before
    sending). Hourly cron (fika_guard_hourly) compares every active snippet's saved code with what the plugin loads;
    differences logged + emailed. Status: GET /wp-json/fika/v1/guard (?scan=1 for a fresh scan).
  - Proven: a throwaway active snippet with `/* boo:end */` (blanked by the plugin, so it never ran) ran via the
    guard as soon as it was watched (option fika_guard_test, test ids never alert). Test snippets 222, 223 trashed
    (inactive), option removed; scan clean, log empty, no email sent.
- 28 Oct 2026: RT export of 28 Oct 22:19 (537 parcels) applied the same way (fika_rtd_apply, RT column + order note,
  no emails; temporary admin-only endpoint, snippet 224, trashed after). Live snippet 94 checked against git first;
  each order was re-checked against the dry run (status, RT step, tracking) before it was changed: all 53 unchanged.
  All matched by tracking number. 35 status changes: 32 -> completed (#1507, #1522, #1531, #1533-#1540,
  #1542-#1544, #1546-#1548, #1550-#1558, #1560, #1561, #1563, #1564, #1566, and #1529 from failed; completed time =
  export time), #1468, #1532, #1541 -> failed (RT: return received by merchant). RT step only on 18 (#1343, #1461,
  #1473 stay failed, Cancel -> return received; 8 pending #1569-#1575, #1577; pickup #1545, #1559, #1568; back to
  warehouse #1549, #1562, #1565; at warehouse #1567). Flagged to the owner: RT cash $0 on #1533 and #1543, $26.16 vs
  $23.64 on #1574, 2 returned parcels with no website order. Parcels not from the website ignored.

## Editing Processing orders (2026-10-29)
- Owner: customers ask to change their order. WooCommerce locks the products of Processing orders (every
  cash-on-delivery order); new snippet 225 "Fika: Processing orders editable" (admin only,
  wordpress/snippets/fika-order-edit.php) adds Processing to wc_order_is_editable. Completed / failed / cancelled /
  refunded stay locked. Editing sends no email. Stock is adjusted by WooCommerce; Fika Club grams follow the
  products. Orders already created in RT get a notice: RT keeps the old cash amount, change it in the RT dashboard.
- Checked without changing any order (temporary admin-only route, snippet 226, trashed): the saved code loads
  (2205 bytes), 3 Processing orders editable after (not before), a Completed order still locked. Shop pages and the
  guard (all watched snippets running, scan clean) fine.
- Owner (screenshot of #1574): products added in the order screen had no "Weight" label (it is only added at
  checkout). Snippet 225 now gives added products the checkout's label (fika_weight_label) on
  woocommerce_ajax_order_items_added, and refreshes it on woocommerce_saved_order_items (quantity changes) for
  editable orders; mystery-taste items are skipped. Dry run over all Processing orders (temporary route, snippet 227,
  trashed): only 3 lines differed, all added by edits (#1574 Bubblegum Skull, #1580 Sour Cherries and Sour
  Watermelon Pacifier); those labels were saved (labels only, no totals, no emails). #1574's total is now $26.16,
  the amount RT has.

## Gluten-free filter on Mix your own (2026-10-29)
- Owner: a Gluten-free filter on the shop page. Page 40 (Mix your own) filter bar (mix_bar in
  wordpress/pages/build-shop-pages.py, same text in mix-your-own-40.raw.html) has a "Gluten-free" chip after
  Gelatin-free: candies with the product tag gluten-free, read from the product list the page already has
  (window.fikaProducts, no extra request). The chip hides itself while no shown candy has the tag. The shared pattern
  241 is unchanged.
- Preview first (live page in a test browser with only the bar swapped), then sent live at the owner's word; live
  page checked against git before and after. Checked live on computer (1440) and phone (390): no errors, the chip
  shows 18 (the owner tagged 4 more meanwhile: Sugared Strawberries, Swedish Fish, Forest Berries, Sour Swedish Fish).

## Pork gelatin labels back (2026-11-01)
- Owner: the gelatin candies had lost their "Pork Gelatin" label. Cause: the shop cards (pattern 241,
  wordpress/pages/parts/mix.html) joined all tag and category names of a candy into one line and treated any
  "free ... gelatin" in it as gelatin-free. Once Raspberry Bites, Fizzy Pop, Loose Teeth and Fizzy Cola were also
  tagged gluten-free, their line read "gluten-free pork gelatin" -> "free pork gelatin" -> no label, and Gelatin-free
  counted every candy (27 = All; visible in the 29 Oct gluten-free preview and missed then). Now each tag / category
  is checked on its own (pick & mix and Ready Mix cards). Tested on the live page with only that code swapped, then
  pattern 241 updated (live checked against git before and after). Live: Pork Gelatin on the 4 tagged candies,
  Gelatin-free 24 of 27, Gluten-free 18, no errors.

## Halloween off, Fan Favourites limited edition live (2026-11-02)
- Owner: back to the pre-Halloween site, keep only the Fan Favourites offer; Skull Mix removed; the normal
  Sweet & Sour Mix replaced by the Fan Favourites Mix until the limited edition ends; bag reminder normal + a
  Fan Favourites box. Previewed first in a test browser (live pages with the Halloween layer stripped on our side) and
  the email in the "Fika emails" artifact (rendered by the shop's email code through a temporary route, 229-231, trashed).
- Live: snippet 193 FIKA_DROPS_MODE 'limited' (popup in shop colours, Fan Favourites only, "Add to bag · $14";
  product 1200 visible, 1201 Skull Mix and 94 Sweet & Sour Mix hidden from the shop, still purchasable from saved
  bags); snippet 25 with fika_bag_ff_box (normal reminder) and old Halloween "Add to bag" links limited to bags
  still in the shop; Halloween switch off (option fika_hw_on 0 + LiteSpeed purge, temporary route 232, trashed).
  Snippet 184 stays installed, off (the admin-bar button still works).
- Incident: updating 25 and 193 by POST made Code Snippets test-run the new code in a request where the old copy was
  already loaded ("Cannot redeclare function"), and it deactivated both. Re-activated at once (POST .../activate)
  with the new code; the guard (221) ran both from the saved code in the meantime (its log: "rescued ... 25", "193",
  so it may have emailed the admin address). No saved bag was waiting then (no reminder lost). Next time: update
  these two with active:false then activate, or check the response's active flag straight away.
- Checked live, computer and phone: no Halloween CSS/JS/font/body class on home, Mix your own, Ready Mix, About us;
  new popup opens, Add to bag works; Mix your own 27 candies, Sweet 14, Sour 13, Gelatin-free 24, Gluten-free 18,
  Pork Gelatin on Raspberry Bites, Loose Teeth, Fizzy Cola (same as before the switch); Ready Mix: Fan Favourites
  (Limited edition) / Sweet Mix / Sour Mix; bag -> Checkout shows Fan Favourites "Amount: 1 bag (500 g)" and a candy
  "Weight: 100 g" (no order placed); reminder sample: normal look with the Limited edition box; guard scan clean.
- To end the limited edition: FIKA_DROPS_MODE 'off' (no popup, no box, 1200 hidden, 94 back).
- Same day: product 1200's short description (checkout summary) now says "our top-selling Sweet & Sour Mix" instead
  of "our classic" (owner). Only that text changed; visibility, price and stock unchanged.
- Same day (owner): the popup's "Add to bag" now closes the popup at once and sends cartoon candies of the bag
  (Pomegranate Ovals, a BUBS diamond, a Sour Swedish Fish; FIKA_CARTOON drawings from the cartoons snippet) flying
  from its picture into the header bag, which wobbles and shows the new weight, like the + on a candy card. Tested
  with the popup swapped into the live page first, then snippet 193 updated (saved with active:false, then
  activated, so the plugin's code check cannot leave it off unnoticed); checked live on computer and phone.

## Mix your own: filters combine (2026-11-02)
- Owner: e.g. Sour + Gelatin-free together. Page 40's filter bar (mix_bar in build-shop-pages.py, same text in
  mix-your-own-40.raw.html): the chips toggle on and off; Sweet / Sour are tastes (either), Gelatin-free /
  Gluten-free must all hold; All clears them. Each number = candies that chip gives together with the other filters
  as they are now. Chips are buttons with aria-pressed (was a tablist). Search still narrows on top.
- Tested on the live page with only the bar swapped, then page 40 updated (live = git before and after). Live,
  computer and phone: All 27 / Sweet 14 / Sour 13 / Gelatin-free 24 / Gluten-free 18; Sour -> 13; Sour +
  Gelatin-free -> 12 (no Fizzy Cola); + Gluten-free -> 7; All -> 27; no errors.
- Same day (owner): Sweet and Sour can no longer be on together; picking one switches the other off. Gelatin-free and
  Gluten-free still combine with either. Tested swapped, then page 40 updated (live = git before and after); live on
  computer and phone: Sour + Gelatin-free 12, then Sweet -> Sour off, Sweet + both diets 8, All 27, no errors.
- Same day (owner): Vegan filter on Mix your own (candies with the product tag vegan; combines like the other diet
  filters; hides itself if no candy shown has the tag). Tested swapped, then page 40 updated (live = git before and
  after). Live, computer and phone: Vegan 16, Vegan + Sour 10, + Gluten-free 6, All 27, no errors.
- Same day (owner): Sweet Mix / Sour Mix photos without the grey studio background, white like the Fan Favourites
  photo (wordpress/images/ready-mix-white). New media 1338 / 1339 (and 1340 for the hidden Sweet & Sour Mix, ready for
  its return) set as product images of 96 / 95 / 94; old media 155-157 kept. Previewed in the test browser first.
  Changing only a product's image through the REST API does not fire save_post_product, so the in-page product list
  (fika_pi) kept the old photos until fika_pi_clear() was run once (temporary route 233, trashed). Checked live on
  computer and phone: Ready Mix, home and Mix your own use the new photos.
- 2 Nov 2026: RT export of 2 Nov 23:23 (617 parcels) applied the same way (fika_rtd_apply: RT column + order note, no
  emails; temporary admin-only endpoint, snippet 234, trashed). Live snippet 94 = git; every order re-checked against
  the dry run first (93/93 unchanged). All matched by tracking. 59 status changes: 55 processing -> completed
  (completed time = export time), #1545, #1549, #1559, #1575 -> failed (RT: return received by merchant). RT step
  only on 34 open orders (21 at warehouse, 8 return to warehouse, 4 parcel created, 1 picked up by driver).
  Left alone: #1589 (cancelled on the website, RT: collected by pickup) - flagged. Flagged: RT cash below the order on
  #1562 ($17.68 / $28.68), #1568 ($0 / $36.80), #1570 ($3 / $20), #1640 ($0 / $39.60); the same 2 parcels with no
  website order as on 28 Oct; parcels not from the website ignored.

## Full customer test (2026-11-02, after Halloween)
- Owner: test every feature as a customer, as before Halloween, without breaking snippets. Live site, test browser,
  computer (1440) and phone (390), Meta beacons blocked, no order placed.
- Passed: home (banner, no Halloween, Fan Favourites popup + Keep browsing, cards, footer WhatsApp/email/Instagram);
  Mix your own (filters 27/14/13/24/18/16, combinations, Sweet/Sour exclusive, search, Pork Gelatin on 3, + flies
  cartoon candies, cap 100 g on Forest Berry Ovals with "Max 100 g" note); Ready Mix (3 bags, add 500 g); About us;
  product pages closed to customers (-> Mix your own, by design); category -> Mix your own; /shop/; ?s= -> search
  filled; ?f= -> filter on; 404 page; bag drawer -> Checkout with weight labels; checkout: Inside Beirut $5 / Outside
  $6 (about 3.7 s to update), expected delivery dates, no postcode/country, Nabatieh notice, Fika inbox, bag
  illustration, Fika Club box (code), before-you-go popup (closed without a reason, nothing counted); sign-up (first
  name + phone, confirm-email message, log in refused before confirming), log in -> home with the rewards lane (by
  design), My account pages, phone view, log out; bag reminder sample (normal + Fan Favourites box); win-back preview
  (Fredagsmys, no Halloween); guard scan clean; RT webhook refuses calls without the secret; no page errors.
- Notes: the very first request of an automated browser gets Hostinger CDN's "Checking your browser" page (403, then
  the real page); the Fika Club invite popup has been off since 9 Oct (owner).
- Not tested (would place a real order): placing an order, the Order confirmed popup, order emails, order numbers.
- Clean-up: test account (@example.com, id 226) deleted; test saved bags removed; all 82 snippets unchanged (code
  fingerprints before and after).

## Retention analysis and win-back email 2 preview (2026-11-03)
- Numbers (611 valid orders 16 Aug - 3 Nov, customers matched by email or phone, 509 customers): 14.5% ordered
  twice or more; 29% of orders and 26% of revenue from returning customers; median 30 days from 1st to 2nd order;
  about 10% reorder within 30 days, about 20% within 60 (August cohort). Old store: 358 customers, 32 came back on the
  new site; win-back log: 13 old-store customers ordered again after email 1. Fika Club account holders reorder 30%,
  guests 11%. Of the 326 old-store customers not back: all have email + phone, 312 got email 1, 50 already have
  1.5-3 kg delivered (mystery taste reached), 5 over 3 kg.
- Email 2 (personal code) is still off (email2 0). Prepared (snippet 35 NOT updated yet): fika_wb_claim() under the
  code: "Already earned", the kilograms with Fika, the lane picture, the reward reached or next, "Create my account"
  (members: next reward, "See my rewards"); nothing when no delivered order. Shown on the "Fika emails" artifact for
  6 real customers (temporary route 236 with a renamed copy of the new code and a dummy code COMEBACK-PREVIEW, no
  coupon created, trashed). Temporary read-only route 235 (win-back state) trashed.
- Owner: email 2 as "We owe you $5 on your next kilogram" instead of a 10% code, eye-catching, shop colours. Prepared
  (snippet 35 NOT updated, pictures NOT uploaded yet): settings owe 5 / owe_min 28 (1 kg); coupon IOU5-XXXXXX,
  fixed_cart $5, minimum $28, individual use, once, email-restricted, 14 days. Email: the IOU voucher picture as the
  heading (wordpress/email-assets/owe, make-email-owe.js: site fonts + cartoon candies), "Name, we put $5 aside for
  you", deadline pill, "Claim my $5", "A kilogram is easy" (ten scoops, $28 -> $23), fine print, Already earned
  (fika_wb_claim), the Fan Favourites card while the limited edition runs (fika_wb_ff_box), the "sleep" customer
  messages from the checkout inbox (fika_wb_quote), "Claim my $5" again. Subject "Name, we owe you $5 🍬".
  Preview: temporary routes 237-238 (renamed copy, dummy code IOU5-PREVIEW, no coupon), trashed; shown on the
  "Fika emails" artifact for 6 real customers. Phone overflow found and fixed (a section label too long to fit).
- Before going live: the code is applied when the bag reaches the checkout; with a 1 kg minimum a smaller bag would
  get WooCommerce's minimum-spend error and lose the code, so it must wait until the bag holds 1 kg (with a nudge).

## Email tracking (2026-11-03, prepared, NOT live)
- Owner: "we definitely need tracking ... the best data base". New wordpress/snippets/fika-email-tracking.php: send ids
  per email (option fika_et_sends), UTM tags + fika_e on every shop link of win-back 1/2 and the bag reminder
  (fika_et_tag; unsubscribe/no-more-reminders and WhatsApp/email/Instagram links untouched; link names from the
  button words or picture alt without numbers), click log (option fika_et_clicks, bots/HEAD skipped, 30-day cookie
  fika_e, redirect without fika_e), order stamp (_fika_email, _fika_email_send, _fika_email_link,
  _fika_email_click, _fika_email_how: click / code / click+code; email 2 coupons carry _fika_et_send), results page
  WooCommerce > Email results and GET /fika/v1/email-stats. Hooks added in fika-winback.php (fika_wb_send,
  fika_wb_coupon) and fika-bag-reminder.php (send + fika_et_carry for the checkout link); fika-order-source.php
  shows "Email · ..." under Origin.
- Tested on the live site with a temporary route (240, trashed): tagging of the real email 1 and bag reminder
  previews (16 and 8 links, right ones tagged), carry, id check. Installing the snippet live was held for the
  owner's go (permission prompt).
- Owner: animate "From our inbox". Email 2 now shows the checkout's Fika inbox card as a looping GIF
  (wordpress/email-assets/owe/fika-email-owe-inbox.gif, 124 KB, 663 x 389, 7.3 s; make-email-inbox.js draws the
  frames with the checkout CSS and fish avatar, make-email-inbox.py joins them with one palette): typing dots, the
  three "sleep" messages popping in, the pink heart. It starts on the finished chat (Outlook on Windows shows only
  the first frame). Alt text has the messages. Not live yet (with the rest of email 2; picture to be uploaded to
  /2026/11/).
- Owner: let it flick through the texts like the checkout. The GIF now plays 7 customers one after another (keys
  sleep, ten, again, obsessed, loved, themm, delivery from fika_ct_messages): typing, messages, heart, a pause, fade,
  next; n/7 counter; the card keeps the tallest conversation's height. 32 s loop, 505 KB, 64 colours with the brand
  colours pinned; the heart drawn flat pink (the emoji turned muddy in a GIF). Starts on the first customer's
  finished chat. Usage: node make-email-inbox.js <out> <fish.svg> <messages.json> sleep,ten,again,obsessed,loved,themm,delivery
  then python3 make-email-inbox.py <out>.
- Rollout prep (3 Nov): pictures uploaded (media 1343 voucher, 1344 kilo, 1345 inbox GIF; the GIF checked identical,
  210 frames); the tracking snippet installed as 242 (active; inert until a tagged link is clicked); shop pages and
  the guard fine. Updating 25 / 203 / 35 (checked: live = 8387e60 / 51cc0a3 / 6a8292a) was held at the permission
  prompt: not changed. Win-back email 2 still off (email2 0).
- Owner: remove "A kilogram is easy" from email 2. Removed (the ten scoops, $28 -> $23); the email now goes from
  "Claim my $5" to "Already earned". Rebuilt for the 6 preview customers (temporary route 243, trashed) and shown on
  the "Fika emails" artifact. Media 1344 (the ten scoops picture) is no longer used by any email.
- Owner: to claim the $5 they need an account. fika_wb_member_ok: the code goes on only for a signed-in customer
  (joining at checkout with the 6-digit code signs them in); validity check refuses it for guests with "Your $5 is
  waiting in your Fika Club account: log in, or join for free at checkout"; bag/checkout strip tells guests to join
  (checkout: "tick Create a Fika Club account below") or log in. Email copy: "there is $5 waiting in your Fika Club
  account" + "Create your free account when you order (10 seconds at checkout)" or, for members, "Log in when you
  order". Preview rebuilt (temporary route 244, trashed). Still open: the minimum (1 kg now; $15 floor or none
  suggested) and the voucher's "on your next kilogram" wording that goes with it.

### Win-back email 2: member / guest claim (3 Nov 2026, git only, not live yet)
- Email 2 is now "we owe you $5" in **store credit** (voucher image fika-email-owe-voucher2.png, "I.O.U. / Fika owes you
  / $5 / in store credit"). The $5 needs a Fika Club account.
- Customers with an account: "It is in your Fika Club account as store credit" and the button **"Claim my $5 store
  credit"**. Customers without one: "It becomes your store credit the moment you join Fika Club: free, 10 seconds, right
  at checkout" and the button **"Join free & claim my $5"** (top, in the "Already earned" box, bottom). The hidden
  preheader also differs.
- Minimum: $15 of sweets (about 550 g), setting `owe_min` (can be set to 0 in the admin).
- Rollout still to do: upload voucher2.png to /2026/11/, update snippets 25 / 203 / 35 (save inactive, then activate),
  live test with an @example.com test coupon (no order), then switch email 2 on with the owner's go.

### BUBS Forest Berry Ovals (Mini) hidden (3 Nov 2026, out of stock)
- Product 121 kept as published in WP Admin, set to catalog visibility "Hidden" and "Out of stock" (same as Fizzy Pop).
  Checked live on phone and desktop: gone from Mix your own (All 26, was 27), home and search; Forest Berries (106)
  still shown; old product URL redirects to Mix your own; no page errors. To bring it back: Stock status "In stock" and
  Catalog visibility "Shop and search results".
- 3 Nov, later: email 2 codes last **2 days** (setting valid_days, default 2, was 14), until 11:59 pm Beirut time on the
  last day. The pill reads "Only 2 days left · ends Thursday"; the preheader "…, only until Thursday 5 November."
  Rollout: the live settings may still hold 14 days; set it to 2 in the Win-back settings.
- 3 Nov, later (git only): non-members' email-2 buttons open the **sign-up page** (/my-account/?fika_coupon=CODE#register):
  a pink banner at the top of the sign-up form ("We owe you $5. Create your free Fika Club account below…"), their
  email filled in. After signing up: "Last step for your $5: tap the link we just emailed you". The confirmation link
  logs them in and opens Mix your own with the bag open and "Welcome to Fika Club! We owe you $5: add … more" (instead
  of the home page). Logging in with an existing account while a $5 waits also opens Mix your own.
- The $5 follows the account: option fika_wb_owed (email → code) is filled when the code is made, so a logged-in
  customer gets their $5 on any phone or computer, with or without the email link's cookie. Removed when used/expired.
- The bag/checkout strip for non-members: "Create your free account to claim it (your bag stays saved), or log in"
  (no "tick create account at checkout": that made the account only when the order was placed, too late for the $5).
- Email text for non-members: "It is free and takes a minute" (signing up includes confirming the email).
- 4 Nov (git only): headline "Name, don't lose your $5" (loss aversion), text "It is already yours… before it runs out,
  or it is gone", preheader "Your $5 … runs out on <date>".
- 4 Nov (git only, owner's decision): signing up from the email-2 button **with the email we wrote to** skips the
  "confirm your email" step: the email counts as confirmed (earlier orders join), the customer is logged in and goes
  to Mix your own (bag open, "Welcome to Fika Club! We owe you $5…"). User meta fika_joined_from = winback-2. Anyone
  signing up any other way, or with another email, still confirms by email.
- 4 Nov (git only): **no minimum** for email 2's $5 (owner): store credit on any order. Setting owe_min default 0
  (still settable); email-2 codes are marked with coupon meta _fika_owe. Bag strip: "add any sweets and it comes off
  at checkout" (empty bag) / "✓ We owe you $5: it comes off at checkout". WooCommerce never takes off more than the
  sweets cost (not the delivery fee); what is left of the $5 on a very small order is not kept.
- 4 Nov (git only): the $5 shows **in the bag** (owner): for a logged-in customer with sweets in the bag, a green line
  "Fika store credit −$5.00" above Total and the Total less $5 (never below $0), redrawn whenever the bag changes
  (MutationObserver on #mxSub; Mix your own page itself unchanged). Strip: "✓ Your $5 store credit is taken off your
  total." At the checkout (blocks) the discount line is labelled "Fika store credit" instead of the code
  (registerCheckoutFilters 'coupons'); to check in the live test.
- 4 Nov 2026, **live**: snippet 35 updated to the git version (owner: "yes, deploy it"; checked = 6a8292a before;
  saved inactive, then activated; matches git). Media 1349 /2026/11/fika-email-owe-voucher2.png. Settings: valid_days
  2, owe_min 0; email 2 stays **off** for customers (email2 = 0); mode live (email 1 as before).
  Test: one email 2 sent to alan.aboulhosn@gmail.com (owner's address; no account, no orders, not in the win-back
  list), subject "[Test] Alan, we owe you $5 🍬", code IOU5-LAEZ1V (note "TEST (Claude email 2 test) - safe to
  delete"), tracking send wb2.atsduxhl. Temporary routes 246/247 trashed. Checked live on phone and desktop: no
  errors; the link opens the sign-up form with the box and the email filled in. To delete after the owner's test:
  the code, its fika_wb_owed entry, the test send/clicks, option fika_tmp_wb2test_sent (and the account if not kept).
- 4 Nov (git only, not live yet): the progress box is always email 2's second part (owner): with nothing delivered
  yet it shows "Name, your lane starts at 0 kg", the fish at the start and "Every kilogram you order moves your fish
  along the lane to free sweets: 1.5 kg to go until a free mystery taste". Divider "Your Fika Club".
- 4 Nov (git only, not live yet): Fan Favourites card in email 2: "Two bags make your kilogram." removed; the claim
  button under it ("Join for free & claim my $5" / "Claim my $5 store credit"). Previews rendered from this code with
  a temporary route (248 failed to switch on: fika_wb_is_member already live, renamed in the copy; 249 used; both
  trashed). alan.aboulhosn@gmail.com now has an account (made in the owner's test).
- 4 Nov (git only, not live yet): each part of email 2 has its own button words (owner). Top: "Claim my $5 store
  credit" / "Join for free & claim my $5". Progress: members "Move my fish forward" (0 kg: "Start my lane"), to the
  shop; non-members "Unlock my free mystery taste" / "Unlock my free sweets" (reward reached), "Save my 0.9 kg & claim
  $5", 0 kg "Start my lane & claim my $5", to the sign-up page. Fan Favourites: "Get it for $9" (members, to Ready Mix
  with the code) / "Join for free & get it for $9" ($14 bag less the $5). Inbox: "Get obsessed too" / "Join & get obsessed too" (was "Try them, $5 on us" / "Join & try
  them, $5 on us". All one line on phones (360/390 px). Previews rendered with temporary route 250 (trashed).
- 4 Nov (git only, not live yet): email 2 links (owner): non-members, every button and picture (lane, Fan Favourites)
  to the sign-up page; members, every button and the lane picture to Mix your own, and the Fan Favourites picture and
  "Get it for $9" to /ready-mix/?fika_add=1200&bag=open: one 500 g Fan Favourites bag goes into the bag (not twice)
  and the bag opens with "Fika store credit −$5.00", Total $9.00 (checked as a mock-up on the live Ready Mix page).
  Previews rendered with temporary routes 252/253 (trashed).
- 4 Nov 2026, **live** (owner: "upload this new email ... make this the new version and save it"): snippet 35 =
  git (checked live = 7318494 first; saved inactive, activated; matches git), renamed "Fika: win-back emails (30 days,
  then $5 store credit)". Its description and the admin page (WooCommerce > Win-back emails: intro, email 2 box,
  "Email 2: store credit" row, preview note, log "Email 2 sent ($5 store credit, code …)") rewritten for the new email 2.
  Email 2 still **off** for customers (email2 = 0). Checked on phone and desktop (home, Mix your own, Ready Mix, My
  account, About us): no errors, nothing new for visitors without a $5.
  Owner's first test worked: account 232 (alan.aboulhosn@gmail.com) confirmed without the email, fika_joined_from
  winback-2. First test code IOU5-LAEZ1V (unused) deleted. Trial: email 2 (member version) sent to that address,
  code IOU5-J5N9RI (note "TEST (Claude email 2 trial) - safe to delete"), tracking send wb2.yli50rmw. Temporary routes
  254 (failed: submit_button not loaded in REST) and 255 trashed. Options fika_tmp_wb2test_sent / fika_tmp_wb2trial_sent
  to delete in the clean-up.
- 4 Nov: test on the owner's 2 addresses (live code): alan.aboulhosn@gmail.com (member, account 232, 0 kg) code
  IOU5-GKXZTW, send wb2.mckeagcq; alan.aboul@gmail.com (no account, no orders) code IOU5-MN6FTQ, send wb2.3zflmohj.
  Both "[Test] Alan, we owe you $5 🍬", until Friday 6 Nov 23:59. Earlier trial code IOU5-J5N9RI (unused) deleted.
  Temporary routes 256/257 trashed; option fika_tmp_wb2two_sent to delete in the clean-up. Note: account 232 is now in
  the win-back list (an account that never ordered gets email 1 after 30 days): delete it or unsubscribe it in the
  clean-up so the owner never gets the real emails twice.
- 4 Nov: trial 3 to alan.aboulhosn@gmail.com (member): code IOU5-IODXFZ, send wb2.e2kchlym, until Fri 6 Nov 23:59;
  previous code IOU5-GKXZTW (unused) deleted. Temporary route 258 trashed; option fika_tmp_wb2three_sent to delete.
- 4 Nov: email 1 preview to alan.aboulhosn@gmail.com ("[Preview] It's been a while, Alan! A few sweets picked for
  you"), live code, no code or tracking. Temporary route 259 trashed; option fika_tmp_wb1prev_sent to delete.
- 4 Nov, live setting (owner): email 1's four candies (win-back setting "products") now 118 Fruity Lemon Mix Skulls,
  **110 BUBS Banana Toffee Ovals** (was 121 Forest Berry Ovals, out of stock), 120 Bubblegum Skull, 107 Raspberry
  Salty Licorice Skulls. Done with temporary route 260 (trashed); email 1 rendered from the live code to check.
- 4 Nov 2026, full check before going live (owner: "no mistakes"), live:
  - Who gets email 2: only people who got email 1 and have not ordered since, **7 days** after email 1 (setting
    second_days 7, was 14; default 7). Fixed: an order no longer clears the win-back record at checkout (a cancelled or
    failed order would have made the customer due for email 1 again, the same email twice); the record restarts by
    itself once an order counts (processing, completed, on hold, undelivered).
  - At switch-on: 317 people got email 1 and have not ordered; 242 of them are due email 2 at once (50 a day with
    email 1, so about 5 days).
  - End-to-end on the live shop with member-e2e@ / guest-e2e@example.com (phone browser, Meta blocked, no order):
    content per version right; every non-member link -> sign-up form with box and email; sign-up -> logged in at once,
    confirmed, joined_from winback-2, Mix your own "Welcome to Fika Club!", bag −$5, checkout −$5; member: logged out
    -> "Log in to use it" (fixed: it said "Create your free account"), log in -> Mix your own, every link right, Fan
    Favourites -> Ready Mix with the bag in, $9.00, checkout Total $9.00, discount labelled "Fika store credit" (fixed:
    it showed the code; the checkout filter was not taken up, the page words are changed now). Clicks recorded per button.
  - Cleaned: 2 test accounts, 2 codes, 27 test clicks, 2 test saved bags; temporary route 261 trashed. Snippet 35 = git.
- 4 Nov 2026 18:29 Beirut: **email 2 switched on** (owner). Test addresses alan.aboulhosn@gmail.com and
  alan.aboul@gmail.com unsubscribed (fika_marketing_stop, as the email's link). Leftover test codes IOU5-MN6FTQ and
  IOU5-IODXFZ (unused) deleted, the others were gone; owner's test sends/clicks (5 sends, 4 clicks) removed from the
  email results; fika_tmp_* options deleted. Settings: live, email2 1, $5, no minimum, valid 2 days, email 1 after
  30 days, email 2 7 days after email 1. Due at switch-on: email 1: 3, email 2: 242 (50 a day, 10:00-20:00 Beirut).
  First batch planned 18:31. Temporary route 262 trashed.
- 4 Nov 18:32-18:33 Beirut: first email 2 batch sent, 10 emails (8 non-member, 2 member versions), no mail errors;
  each code is for the address it went to, marked _fika_owe, ends Fri 6 Nov 23:59. Next batch 19:32; then from 10:00
  tomorrow (50 a day, email 1 included). Checked with temporary routes 263/264 (trashed).
- 4 Nov evening, **live** (owner: "yes, deploy it"): email 2's $5 store credit combines with Fika Club rewards (SWIM
  codes), the one exception to "rewards don't combine with other codes" (fika-loyalty.php, snippet 11) and to the $5
  code's individual use (fika-winback.php: woocommerce_apply_individual_use_coupon / ..._with_individual_use_coupon
  keep the SWIM codes). Bag: "Fika store credit −$5.00" comes off what is left after "Fika Club rewards".
  Bug in that deploy, fixed about 15 minutes later: the bag watcher compared the credit line's markup ("&minus;" reads
  back as "−"), rewrote it on every change it caused and froze the page, only for a logged-in customer with a $5
  waiting and sweets in the bag. Now compared as text; checked idle (no runaway), pages load normally.
  Tested live (combo-e2e@example.com, Store API as the checkout uses it, no order): $14 bag + SWIM3 ($2.80) + $5 ->
  Discount −$7.80, Total $6.20, the $5 labelled "Fika store credit"; another code refused; reward first then $5 keeps
  the reward; bag $14 − $5 − $2.80 = $6.20, reward out -> $9.00. Test user, 3 codes, saved bag deleted; route 265 trashed.
- 4 Nov: COMEBACK test codes (old win-back previews for alan.aboulhosn@gmail.com, unused) deleted: 1350, 1119, 1091.
  Discounts on the shop now: FIKA10 (checkout exit popup, 10% candies, individual use, once per person; the popup is not
  offered while any code or a SWIM reward is on), Fika Club rewards SWIM3/6/10/15 (combine with each other and with
  the $5 only), mystery taste (free 50 g line, price 0, not a code: goes with everything), email 2 $5 IOU codes
  (individual use except SWIM rewards). No discount touches delivery.
- 4 Nov ~19:20, **live** (owner: "yes, deploy it"): snippet 9 (checkout before-you-go popup) = git (live was cc3dd72
  before): with email 2's $5 (an IOU code) on the order, any reason but "change my order" shows "Wait! Don't lose your
  $5 · Your Fika store credit is on this order. It's yours until <day> 11:59 pm, then it runs out. · $5 OFF · Already
  taken off your total ✓ · Keep checking out / Leave anyway" instead of the FIKA10 offer (window.FIKA_OWE_EXIT printed
  by the snippet); "Leave anyway" there is not counted as declining the 10% offer.
- Full check after it (phone + desktop, test accounts, Meta and exit counts blocked, no order): all pages 200, no page
  errors; filters All 26 / Sweet 13 / Sour 13 / Gelatin-free 23 / Gluten-free 17 / Vegan 15; add to bag; search,
  product links, /cart/ -> Mix your own; 404 page; Fan Favourites popup. Shopper without $5: 10% offer as before.
  Non-member from email 2: sign-up box + email, logged in at once, confirmed, joined_from winback-2, welcome strip, bag
  and checkout −$5 ("Fika store credit"), popup "Don't lose your $5". Member: Fan Favourites link -> bag $9.00; with a
  SWIM3 reward checkout Discount −$7.80, Total $6.20; popup "Don't lose your $5". Test users/codes/bags deleted
  (route 270 trashed). Email 2: 2nd batch 19:34 (10 sent; 20 in all, codes right), next tomorrow 10:00; #1668 ordered
  again after email 1.

## Delivery follow-up email (4 Nov 2026, git only, not live)
- New snippet wordpress/snippets/fika-followup.php (not installed yet; starts with mode Off). 5 days after an order is
  marked Completed (window: completed 5-8 days ago), one email per order, at most one per customer in 14 days; not to
  unsubscribed (fika_marketing_stop), @example.com or staff; marked _fika_fu before sending; batches of 5 an hour
  10:00-20:00 Beirut (Action Scheduler fika_fu_tick, WordPress cron runs only), at most 20 a day and 70 a day with the
  win-back emails. Would be due if switched on 4 Nov: 31 orders.
- Email: heading "Name, how were your sweets?", the ten-candies strip (media 1344), "Your Fika bag reached you a few
  days ago… did the sour ones make you pucker? Did anyone steal the last Swedish fish?", "Tap one": 😍 Loved them /
  🙂 Pretty good / 😕 Not quite, "What you picked" (photos, weights, mystery taste), "Thank you for choosing Fika…
  With love, the Fika family", P.S. "Pick your next mix", unsubscribe. Subject "Name, how were your sweets? 🍬".
- Answer: /?fika_fb=<order>.<sig>&r=3|2|1 shows a card on the home page (answer chosen, a box for a few words,
  Send; other popups hidden). Opening saves nothing; Send (POST) saves order meta _fika_fb, an order note, option
  fika_fu_feedback; thank-you card by answer (Instagram @swedishfika.lb / next mix / WhatsApp 79 411 565).
- WP Admin > WooCommerce > Delivery follow-up: On / Test / Off, test addresses, days, preview, answers, log.
- Tracking: fika-email-tracking.php kind "fu" (delivery-follow-up); the kind is now read up to the dot (was the first
  3 letters, which "fu" does not fit); fika-order-source.php names it "Delivery follow-up". Both git only.
- Previews rendered with temporary routes 272-274 (trashed); "Fika emails" artifact has 3 follow-up emails.
- 4 Nov 2026, **live** (owner): snippet 94 (RT) sends the customer's phone exactly as they typed it (only extra spaces
  trimmed), no longer 961 + the number. If RT refuses the number (an error mentioning the phone; RT then creates
  nothing), the order is sent once more as 961 + the number and the order note says so. Live checked = git before the
  change; dry run on #1665-#1670 (no parcel created): every number goes exactly as typed. Route 275 trashed.
- 4 Nov (git only): follow-up opening made personal (owner): "Hi Name, we hope your sweets brought a little extra joy
  to your week… shared them with the people you love most", a pink box "In Sweden we say · “Delad glädje är dubbel
  glädje.” · Shared joy is double joy.", "That is what fika is about: slowing down, and sharing something sweet with
  the people around you…", then "Every bag is weighed and packed by hand…". Preheader: the saying. Route 276 trashed.
- 4 Nov (git only): detailed feedback on the answer card (owner): after the overall answer, all optional: 1-5 stars for
  The sweets (taste and freshness), Delivery (time and the rider), Packing (arrived in good shape), Value for money;
  "Your favourite this time" (the candies of that order); "Would you order from Fika again?" (Yes, for sure / Maybe /
  Probably not); "Anything else?". Saved in _fika_fb {r, s, fav, again, text, t}, the order note and the admin page
  (average stars, order-again split, favourites, every answer). Email line: "One tap, then a few quick questions
  (about 30 seconds)". Admin "Send a preview" emails carry fika_fb_test: their card saves nothing on the real order
  behind the preview. Route 277 trashed.
- 4 Nov (git only): the follow-up is email only (owner: "nothing shall pop up on our webpage"): the answer card, its
  saving and the home-page code are removed. The three buttons are mailto links: a ready-made reply to
  hello@swedishfikalb.com, subject "My Fika order #1640: Loved them", body with the answer and the questions (stars
  1-5 for the sweets, delivery, packing, value for money; favourite; order again yes/maybe/no; anything else). Email
  line: "Tap one and a short reply opens in your email… or simply reply to this email." Admin page: settings, preview,
  log, and a note that answers arrive in hello@. Taps on these buttons are not counted (mail links). Route 278 trashed.
- 4 Nov (git only): feedback removed entirely (owner: replying is too much friction). The follow-up is a warm
  thank-you: subject/heading "Name, we hope your sweets made you smile", the personal note and the Swedish saying,
  "Swedish tips": "Keep them soft and fresh" (bag closed or a glass jar, cool, out of the sun) and "Try a Swedish
  tradition: lördagsgodis" (Saturday sweets), what they picked, thank-you, P.S. next mix, unsubscribe. Preheader
  "Delad glädje är dubbel glädje: shared joy is double joy. A little note from all of us at Fika." Admin page: no
  answers section. Routes 279-280 trashed.
- 4 Nov (git only): the follow-up's P.S. ("Running low already? Pick your next mix") removed (owner). Route 281 trashed.
- 4 Nov (git only, deploy needs the owner's OK): email 2's store credit **once in a lifetime** per address (owner):
  option fika_wb_owe_got (md5(email) => time), filled once (fika_wb_owe_backfill, flag fika_wb_owe_got_v) from the
  win-back state (s2), the log ("Email 2 sent") and _fika_owe codes described "Win-back email 2"; marked before each
  email 2 goes out; fika_wb_due returns nothing for email 2 if the address had it. A new cycle after another order
  still gets email 1. Tested with the real functions (PHP stubs). The follow-up is named **Email 0** (admin menu
  "Email 0 (follow-up)", Email results "Email 0 (delivery follow-up)", order source "Email 0 (follow-up)"), not live.
- 4 Nov (git only, with the once-in-a-lifetime rule, deploy needs the owner's OK): WooCommerce > Win-back emails made
  simple (owner): three cards side by side, Email 0 (delivery follow-up; "Not installed yet" until fika-followup.php is
  installed; its switch sets fika_fu_settings mode live/off), Email 1 (new setting email1, default on) and Email 2
  (email2), each with a description, "Due now: N" and an On/Off switch (admin_post fika_wb_toggle, logged). Below:
  "Who is next": every address, what it is due for (Email 0 with the order number) and when (Now / date), soonest
  first. Everything else (sending mode, test addresses, news, candies, store credit, timing, previews, recent activity)
  folded under "More settings, previews and recent activity". Preview rendered read-only (route 283, trashed): Email 1
  due 3, Email 2 due 221, 547 in the list.
- 4 Nov 2026, **live** (owner: "yes, deploy it"): snippet 35 = git (live was 742865f before): email 2 once in a
  lifetime (fika_wb_owe_got saved with the 20 addresses that had it) and the simple admin page. Checked: Email 1 On,
  Email 2 On, Email 0 "Not installed yet"; due now 3 (email 1) and 221 (email 2); 547 in "Who is next"; mode live;
  next batch Thu 5 Nov 10:00 Beirut; site pages load on phone and desktop, no errors. Route 284 trashed.
- 4 Nov 2026, **live** (owner: "yes, deploy it"): snippet 25 (bag reminder) = git (was 8387e60): its links get the
  tracking tags (fika_et_tag, kind "bag") and carry them on to the checkout, so bag-reminder clicks and orders count in
  WooCommerce > Email results. Snippet 203 (order source, admin only) = git (was 51cc0a3): "Email · Win-back email
  1/2 / Bag reminder" in the Origin column. Both checked = the old versions first; saved inactive, activated, match
  git. Bag reminder preview renders. Note: a check route calling fika_src_of (admin-only) gave a REST "critical
  error" for that request only; route deleted, every snippet still active, site 200. Email results before: wb2 20
  sent, 1 click; wb1 and bag 0 (email 1 tagged since today's deploy, bag from now).
- 4 Nov (git only): Email 0's saying changes with each order of the same customer (owner): fika_fu_quotes() has six
  real Swedish sayings (Delad glädje är dubbel glädje / Den som väntar på något gott väntar aldrig för länge / Liten men
  naggande god / Borta bra men hemma bäst / Lagom är bäst / Ingen ko på isen), each with its English line, same box;
  fika_fu_quote_for() counts the customer's earlier orders with email 0 (_fika_fu, same billing email, this order left
  out) and takes the next one, starting again after the sixth. The preheader follows the saying. Six versions in the
  "Fika emails" artifact (route 286, trashed).
- 4/5 Nov 2026, **live**: Email 0 installed as snippet 287 (fika-followup.php) and snippet 242 (tracking: kind "fu",
  kind read up to the dot) updated; both = git. Email 0 switched **on** (owner: "start only with the customers set to
  complete within the past 5 days"): setting start = 31 Oct 00:28 (orders completed before are never emailed),
  mode live, hourly fika_fu_tick scheduled. Due then: 0 now; 55 orders (all completed 2 Nov) due Sat 7 Nov, sent ~20 a
  day within their 5-8 day window. Cards: Email 0 On (due 0), Email 1 On (4), Email 2 On (221).
- Device check (owner: phone and computer), from the live code: Email 0, Email 1, Email 2 member and non-member at 320,
  375, 390, 430, 768, 1280 and 1680 px: nothing sideways or outside, no missing pictures, no button on two lines, no
  text under 11.5 px: 28 of 28 after the fixes: email buttons' side padding 32 -> 22 px, "Limited edition" badge 11 ->
  12 px, "Unlock my free mystery taste" -> "Unlock my mystery taste" (snippet 35 redeployed, = git). On a computer the
  emails sit in a 600 px column (576 px content). Routes 288-291 trashed.
- 5 Nov 2026 00:41 Beirut, **live** (owner): Email 0 goes **3 days** after Completed (was 5): setting days 3 (window
  3: until 6 days after), code default and texts 3, snippets 35 and 287 redeployed (= git). Start stays 31 Oct 00:28.
  The 55 orders completed on 2 Nov become due during 5 Nov; batches 10:00-20:00, at most 20 a day. Route 292 trashed.
- 5 Nov 2026: RT export of 5 Nov 00:46 (630 parcels) applied the same way (fika_rtd_apply: RT column + order note, no
  emails; temporary admin-only endpoint, snippet 294, trashed). Every order re-checked against the dry run first
  (46/46 unchanged). All matched by tracking. 29 status changes: 28 processing -> completed (#1587, #1590, #1609,
  #1613, #1615, #1623, #1624, #1627, #1629, #1631, #1633, #1636, #1639, #1641, #1643, #1644, #1646-#1653, #1655-#1658;
  completed time = export time), #1565 -> failed (RT: return received by merchant). RT step only on 17 open orders
  (9 parcel created #1662-#1670, 3 at warehouse #1659-#1661, 3 return to warehouse #1628, #1630, #1654, 2 picked up by
  driver #1637, #1645). Left alone: #1589 (cancelled on the website, RT: collected by pickup). Flagged: RT cash $22.40
  vs order $27.40 on #1652; the same 2 parcels with no website order. The 28 newly completed orders get Email 0
  3 days after this (from 8 Nov), within its daily limit.
- 5 Nov 2026, **live** (owner: personal, their name and their order): Email 0 now lists every item of the order (was
  capped at 8; the biggest order due has 14) and, if one customer has two orders due, takes the latest (newest first).
  Snippet 287 redeployed (= git). Checked from the live code on all 83 orders lined up (one per customer, their
  latest): subject, heading and "Hi Name," = the order's billing first name; "What you picked" = exactly the order's
  items in order with their weight (Weight / Amount / Mystery taste), nothing missing or extra: 83 of 83 correct
  (53 with Ready Mix bags, 5 with a mystery taste, none without a name). The 14-item email checked on a phone.
  Routes 295-296 trashed.

## 5 Nov 2026: Email 0 merged into the win-back snippet; sent counts on the admin cards (live)

- Owner: one place for the three emails. The Email 0 code (fika-followup.php, snippet 287) now lives at the end of
  fika-winback.php (snippet 35), same function names, same options (fika_fu_settings, fika_fu_log, _fika_fu), same
  hourly job (fika_fu_tick). The separate "Email 0 (follow-up)" admin page is gone: its timing and preview are under
  "More settings" on WooCommerce > Win-back emails, and its log is part of the one "Recent activity" list.
  Deploy order: 287 switched off first, then 35 updated and switched on (live code = git), then 287 deleted (trash).
- Each card now shows "Sent so far · last 24 hours · Due now". Email 0: orders marked _fika_fu. Emails 1 and 2: new
  counter fika_wb_sent_n, counted when the email is marked as sent; filled once from the state (email 1: 320 still
  recorded + 17 who came back under the old code that cleared their record = 337) and the lifetime list (email 2: 50).
  The Email results page showed email 1 as 0 because tracking started after the email 1 sends.
- Email 0 now sends the oldest delivery first: with at most 20 a day, the 55 orders completed 2 Nov (due from
  10:00 Fri 6 Nov) and the 28 completed 5 Nov would otherwise have pushed about 15 past the 6-day window.
- Checked after deploy: home and shop pages 200, Email 0 functions and its job present (next tick hourly), no Email 0
  due before Fri 10:00, admin page rendered on desktop and phone.
- 11 Nov 2026: RT export of 11 Nov 23:00 (667 parcels) applied the same way (fika_rtd_apply: RT column + order note, no
  emails; temporary admin-only endpoint, snippet 300, trashed). Live snippet 94 = git first; each order re-checked
  against the dry run (status, RT step, tracking) before it changed: 54/54 unchanged, all matched by tracking, all 54
  verified after. 39 status changes: 36 processing -> completed (#1628, #1630, #1637, #1642, #1654, #1659-#1666,
  #1668-#1684, #1686, #1688-#1691, #1695; completed time = export time), #1594, #1645, #1667 -> failed (RT: return
  received by merchant). RT step only on 15 open orders (#1685, #1692, #1698 return to warehouse; #1693, #1694, #1696,
  #1697, #1699-#1705 at warehouse; #1706 parcel created). Left alone: #1589 (cancelled here, RT: collected by pickup).
  After: 639 completed, 16 processing, 29 failed, 15 cancelled. Flagged to the owner: RT cash differs from the order
  on 18 delivered parcels (new: #1679 $0 vs $34, #1669 $34 vs $22.80, #1665 $18.60 vs $24.60). The 36 newly completed
  orders get Email 0 from 14 Nov, oldest delivery first.

## 13 Nov 2026: security hardening (live, snippet 301 "Fika: security hardening")

- Outside-in check first (logged out, read-only): orders / customers / Fika stats endpoints answer 401, the order
  received page shows nothing without its key, public pages hold only hello@ and the WhatsApp number, uploads are not
  listable, config / backup / log files are blocked, uploads hold no documents. Weak points found: the account name
  "admin" public (/wp-json/wp/v2/users, ?author=1, users sitemap), XML-RPC on, no login limit, no security headers,
  PHP version announced, readme.html / license.txt public (left: needs the file manager), no privacy policy page
  (/privacy-policy/ is a 404).
- wordpress/snippets/fika-security.php, installed off, then on (POST; live = git): user list only for staff who can
  list users; author pages and ?author= go home (301); users sitemap and oEmbed author removed; xmlrpc.php answers 403;
  login pauses 15 min after 8 wrong passwords for one account or 20 from one address (REMOTE_ADDR is the visitor's
  own address behind Hostinger's CDN, checked); HSTS 180 days (this domain only), X-Frame-Options SAMEORIGIN,
  nosniff, Referrer-Policy, Permissions-Policy; X-Powered-By removed; LiteSpeed purged once.
- Checked after: the four fixes from outside; 9 wrong passwords for a made-up account -> the 9th shows the pause
  message; shop API with the application password still 200; home, Mix your own, Ready Mix, My account on a phone and a
  desktop browser load with no page errors and adding a candy to the bag works (no order placed). Hostinger's
  "Checking your browser" page answers headless browsers with 403 for a few seconds; it is not this snippet.
- Removed a customer's email addresses from these notes (they remain in git history; owner to decide on a rewrite).

## Mix your own page blank (fixed 2026-11-16)

- **What customers saw:** /mix-your-own/ (also reached from /shop/, /cart/ and the menu) showed only "Home / Mix your
  own" and the Fan Favourites popup: no header, no candies, no footer. The home page, Ready Mix and checkout worked.
- **Cause:** page 40 was WooCommerce's "Shop page" (Settings > Products). WooCommerce 11.3 forces its product-catalogue
  template (archive-product) onto the Shop page, and with the catalogue switched off that template shows nothing. Page
  40's own content and snippet 21 were unchanged (live = git). The WooCommerce REST setting will not accept "no page".
- **Fix:** snippet 21 (fika-shop-page.php) now returns -1 for `woocommerce_get_shop_page_id`, so no page is the Shop
  page; page 40 then uses the default template again ('' like Ready Mix, page 38). "Return to store" already goes to
  /mix-your-own/ (fika-accounts.php). The snippet save cleared the LiteSpeed cache.
- **Checked after:** phone and desktop, /mix-your-own/ shows banner, filters and candies; Add to bag fills the bag; the
  bag's Checkout opens checkout with the fields and Place order (no order placed); home, Ready Mix, About us, /shop/,
  /cart/ fine; no JS errors. To undo: remove the filter from snippet 21.
- **Order dip:** 2 orders on 13 Nov, 0 on 14 Nov, 1 on 15 Nov, 0 on 16 Nov until the fix (about 5 a day before).
- **Timeline:** WooCommerce 11.3.0 released 11 Nov. Site still on 11.2.0 on 12 Nov 23:13 UTC; /mix-your-own/ checked
  working on phone and desktop on 13 Nov 08:31 UTC (10:31 Beirut, after the security snippet went live). Found broken
  16 Nov ~11:40 UTC, fixed 11:42 UTC (13:42 Beirut). The update was not done by WordPress auto-update (off for
  WooCommerce; update emails go to the admin Hotmail address); most likely Hostinger's automatic updates.
- **Impact:** Meta events forwarded per day (fika/v1/meta-stats, all event types): 3-12 Nov about 350 a day (4 Nov
  1,020), then 13 Nov 148, 14 Nov 133, 15 Nov 259, 16 Nov 159. Orders in the ~3 days: 2, against about 17 expected at
  the 2-12 Nov rate (5.5 a day, $21 candy per order). The site keeps no visitor log; Meta Events Manager (ViewContent
  for Mix your own) and Hostinger's visitor stats have the visit counts.

## Customer walkthrough (2026-11-16)

Phone (iPhone 13) and desktop, as a customer, after the Mix your own fix. No order placed (the order request was
blocked in the test browser), no email typed at checkout, no exit-survey answer sent, no account created.
- Working: every linked page (no broken images, no JS errors, no sideways scroll); arrival popup (×, Keep browsing,
  once per visit); phone menu; videos (next / previous / sound); footer WhatsApp, Instagram, email links; filters
  (combine, counts right) and search (empty message); all 26 candies add themselves; + / − / remove / Empty bag;
  limits ("Max 200 g per order" on BUBS); suggestions; Ready Mix 500 g bags; bag kept across pages and reloads;
  checkout lines, $5 Beirut / $6 outside, totals, delivery-date box, cash on delivery, FIKA10 typed refused, empty
  form errors, "Leaving already?" popup; log-in error, lost password, sign-up form checks, 404 page.
- Fixed: My account page text "Every kilo" -> "Every kilogram" (page 88, store-skin-account.html; live = git).
- For the owner (not changed): delivery promise differs (banner and checkout: tomorrow in Beirut / 2 days elsewhere;
  FAQ and About: 1-2 / 2-3 business days); every Ready Mix card has a "Gelatin Free" badge and the home hero says
  "gelatin-free" while Raspberry Bites, Loose Teeth and Fizzy Cola are marked pork gelatin (depends on the Ready Mix
  recipes); Ready Mix price shows "From $14.00" though there is one price; no privacy policy page or link yet.

## Test order (2026-11-16, owner asked)

- Snippet 43 (fika-meta.php): orders with a billing email @example.com are never sent to Meta (order note "Meta: test
  order (@example.com), purchase not sent."). Live = git. Saving it with POST switched the snippet off for about a
  minute (Code Snippets' check: "Cannot redeclare function fika_meta_active"); POST /code-snippets/v1/snippets/43/activate
  switched it back on, no error. After any snippet update, check `active` and re-activate if needed.
- Phone, guest: Swedish Fish 100 g + Sour Mix 500 g, Inside Beirut, cash on delivery, note "TEST ORDER (Claude site
  test) - safe to delete". Placed in 9 s; "Order confirmed" popup (#1716, 600 g, $21.80, 1-2 business days); order
  1744 processing, $5 Delivery in Beirut, weights on the lines; "New order" and "Processing order" emails sent; Meta
  skipped. Order deleted (force), saved bag removed (saved-bags/test), no customer account made. Site check after the
  snippet change: OK 45 pass.

## KPIs page (2026-11-16)

WP Admin > Fika dashboard > KPIs (snippet 303, wordpress/snippets/fika-kpis.php, admin only, read-only). AOV without
delivery, LTV so far (sweets and gross profit at the landing cost), orders per customer, new customers (30 days,
weekly bars), repeat rate, came back within 30 / 60 / 90 days, month-by-month table, retention by first-order month,
and retention / value per group. Filters: delivery area, account or guest, how they found us, device, first order
size, first-order months. A customer = one phone number (email if none). Age / gender are not collected by the shop.
Checked: local render with the real orders and a live render through a temporary staff-only route (snippet 305,
trashed after); both 555 customers, 663 orders, $14,668.87 sweets, 83 repeat customers on 16 Nov.

## Fan Favourites off, Sweet & Sour Mix back (2026-11-17, owner)

- Snippet 193 (fika-drops-popup.php): FIKA_DROPS_MODE 'limited' -> 'off'. Live = git before and after. The save switched
  the snippet off ("Cannot redeclare function fika_drops_ff_preview"); re-activated at once, no error. On the next
  request the switch made product 94 Sweet & Sour Mix visible and 1200 Fan Favourites Mix hidden (1201 stays hidden).
- Checked live, phone and computer: no arrival popup on Home / Mix your own / Ready Mix / About; Ready Mix shows Sweet
  Mix, Sweet & Sour Mix, Sour Mix; no "Fan Favourites" text left; Sweet & Sour adds a 500 g bag. Site check OK 46/46.
- Emails: the bag reminder lost its "Limited edition" box and win-back email 2 its limited edition bag (both follow
  the mode). Rendered from the live code (winback-preview n=1/2, saved-bags/sample hw=0; nothing sent) and added to the
  "Fika emails" artifact (version 48). The sample bag of the reminder preview still lists a Fan Favourites Mix (made-up
  sample data in fika-bag-reminder.php).
- Preview before going live was made in the test browser only (page HTML rewritten in the browser, nothing changed).
- Batch 3 order still has Strawberry Vanilla Diamonds 24.7 kg and part of Pomegranate Ovals for the Fan Favourites
  Mix (about 14 kg each over the batch): owner to decide.

## RT export of 17 Nov applied

- 694 parcels; 260 orders already in sync; 40 updated with fika_rtd_apply through a temporary staff-only route
  (snippet 307, trashed): 22 Completed (Delivered), 1 Failed (#1710, Return received by merchant), 17 RT step only.
  No emails sent by the status changes. #1714 Delivered with cash collection 0 against an order total of $27.40.
- RT's live updates (webhook) stopped: 61 arrived 2-5 Nov, none since 5 Nov 00:46. Parcels are still created
  automatically (tracking IDs on every new order).

## Loyalty audit (2026-11-17, owner asked)

wordpress/tools/loyalty-audit.py recounts every account from its orders. Result after the RT export of 17 Nov:
193 accounts (157 confirmed, 117 with delivered kg; 36 past 1.5 kg, 5 past 3 kg, none past 6 kg). Stored totals
(fika_totals) equal the delivered orders for every account (updated by woocommerce_order_status_changed, so the RT
updates refreshed them); no guest order left unjoined on a confirmed account; every reward code locked to its owner's
email, one use, none used twice or by someone else; no unused reward above what the customer has delivered; all 25
mystery tastes given were reached; the 2 tastes in a cancelled / failed order went back to "won" and were used later.
One past exception: SWIM3-82UQ5D (account 133) was used on 14 Oct at about 2.8 kg delivered (order #1521; an order
#1519 the same day was cancelled), before pending orders stopped unlocking rewards. Cost $2.80; left as is.

## Owner gift: 3 kg reward for account 125 on order #1734 (2026-11-18)

Owner's choice (option A): the customer was just short of 3 kg; 100 g BUBS Pomegranate Ovals ($2.80) and 100 g BUBS
Banana Toffee Ovals (her free 100 g) added to order #1734 (id 1765), and her 3 kg reward created and used on it:
code SWIM3-TZ3MGS ($2.80, locked to her email, use count 1), claim {lap 1, g 3000} on her account. Order total
$19.00 -> $21.80 (the fixed $2.80 discount is spread over the lines by WooCommerce; the line note marks Banana Toffee
as the free 100 g). No email sent. Done through a temporary staff-only route (snippet 308, trashed); its reply failed
after the changes were saved, every change checked afterwards. Her lane (fika_swim_totals, read live): 2.4 kg
delivered + 0.6 kg counting on this order (700 g, the 100 g paid by the reward does not count) = 3.0 kg, with the 3 kg
gift received. (Corrected: a hand count first said 2.2 kg / 2.8 kg; the owner's 2.9 kg before the change was right.) The RT parcel
(RTL25723815) was created with $19.00 cash: the owner updates it to $21.80 in RT.
Found on the way: the admin customer list (fika_totals, fika_order_grams) counts a free 50 g mystery taste line as
100 g, so it shows 2.5 kg delivered where the lane counts 2.4 kg.

## Customer kg now counted like the rewards lane (2026-11-18, owner)

- Snippet 10 (fika-accounts.php) fika_customer_totals and snippet 17 (fika-customers-admin.php) "Delivered" column now
  add fika_swim_order_grams (the lane's count: no free mystery taste, no part paid by a reward) instead of
  fika_order_grams (packed weight, taste line as 100 g). fika_order_grams itself is unchanged (RT bags, packing).
  Live = git before; both saved with POST, still active, no error.
- Totals refreshed for all 200 accounts (temporary route, trashed): 25 went down by 100-200 g; afterwards stored
  totals, the Fika customers list (delivered and reach) and fika_swim_totals agree for all 200. Shown to customers:
  the kg in the header account menu (same total).
- Checked after: site check OK 46/46; loyalty audit (expects the lane's count since today) shows only the known,
  expected items; account 125: list 2.4 kg delivered, 3.0 kg reach, next "3 kg to 200 g on us".

## Sales invoices for the accountant (18 Nov 2026, template v3, draft)
- Tools in wordpress/tools/invoices (customer data and the invoices themselves stay out of git):
  `python3 make_invoice.py orders.json out [--vat] [--ids ...] [--draft]` writes one A4 invoice (HTML) per completed
  order; `node render_pdf.js out` turns them into PDFs (page footer: company, invoice no., contact, "Page x of y");
  `node check_invoices.js out --pdf` lays every invoice out in Chromium and fails on overlapping text, anything wider
  than its box or the margins, or a last page without invoice lines. Fonts embedded (Inter, Noto Sans Arabic; OFL).
- Layout after the owner's reference, plain corporate style (19 Nov: no logo image, no pink, company name as the
  wordmark in Inter): company lines and INVOICE title, registration strip; Bill to
  / Invoice details; lines Description | Qty | Unit (100 g, 500 g bag, 50 g taste) | Unit price | Amount; thank-you
  notes (weight, amount in words, LBP at 89,500, VAT status) beside the totals; payment information (cash on delivery
  with RT tracking, bank transfer for wholesale, stamp box). Orders over 14 lines (12 with VAT) take two pages: page 2
  opens with a "continued" line and the last lines, then the totals.
- Data rules: number INV-<order no.> (old-site numbers kept, all 661 unique); invoice date = order date, Beirut time
  (delivery dates only from RT's live updates: spreadsheet imports stamp the import day; old-site completion dates are
  the 9-13 Oct import); Ready Mix found by product id (94/95/96/1200/1201; old site $12.50, website $14.00), all other
  lines 100 g ($2.50 old site, $2.80 website); names unescaped (Sweet &amp; Sour Mix), all-lower/upper names
  capitalised, Lebanese phone numbers spaced. Tax invoice (--vat): lines as charged, VAT taken out of the total
  (31.20 = 28.11 + 3.09), VAT also in LBP; no rounding lines.
- Checked on all 661 completed orders: 0 layout problems (VAT version too); 649 on one page, 12 on two; every
  invoice adds up; totals $18,173.67, 565.35 kg (Aug $7,143.75, Sep $2,910.50, Oct $5,946.02, Nov $2,173.40).
- Before the real run: company details and bank details at the top of make_invoice.py (a full run refuses while
  [placeholders] are left); the accountant's choices (invoice date, numbering, rate); order #1056 (joke name) to keep
  or leave out.
- 19 Nov (owner): the invoices are for the Ministry of Finance, not the customer: no thank-you or customer-service
  lines, no WhatsApp/contact line in the footer, neutral wording (promotional / loyalty discount, free sample).
  Everything in English with Arabic beside or under it (headings, labels, table header, totals, notes, amount in
  Arabic words "فقط ... لا غير"); Arabic company name "فيكا ش.م.م." to confirm from the commercial register. Bank
  block dropped (cash sales already paid); tracking no. and delivery date in the invoice details; stamp box under the
  totals. Page split now measured by render_pdf.js (last lines, at least 3, go to page 2 with the totals when page 1
  overflows). Re-checked all 661: 0 problems; 635 on one page, 26 on two (VAT version 566 / 95).

## 2026-11-19: hero googly eyes sat off the skulls on some screens (owner)
- Cause: the eye script placed the eyes for the hero box's size, but the photo is painted on the still-photo layer
  (position: fixed, height set by the header script). Whenever the two differ (page still settling, a desktop
  scrollbar, some phone browsers) the eyes slid off the eye holes: up to 20 eye-widths with the layer 160 px taller,
  about one eye-width beside a 17 px scrollbar.
- Fix (page 41, live = git): the script measures the layer it sits on (layer.parentElement) and also re-places the
  eyes when that layer resizes. The 22 eye-hole positions were already right (checked on 3x zooms of the photo).
- Checked live: every eye exactly on its hole (0 off) on iPhone SE / 13 / 15 Pro Max, Pixel 7, Galaxy S9+, iPad Mini,
  1280x800, 1366x768, 1920x1080, also with the photo layer made taller or narrower; site check OK 45/45 (WordPress
  updated itself 7.1.4 -> 7.1.5, recorded).

## 2026-11-19: owner's note on every order (personal message + Instagram question)
- Owner: a note in each bag that fits only that customer (from their order history and the patterns in it), plus a
  question for them to answer on Instagram; no codes or offers. Written in the owner's own voice
  (wordpress/tools/notes/owner-voice.md, studied from the owner's messages).
- Snippet 311 "Fika: owner's note on each order" (wordpress/snippets/fika-owner-notes.php, scope everywhere):
  box "Owner's note" on the order page, under the order: "Message to <name>" and "Question for Instagram",
  editable (Update keeps the edit, with who and when). Stored in order meta _fika_owner_note. Staff-only route
  GET/POST /wp-json/fika/v1/owner-note/{id} for the notes agent. Saving a note writes only that meta (checked:
  status, totals, items and order notes unchanged, no email; only "last modified" moves). Never shown to customers.
- Facts per order: wordpress/tools/notes/order_facts.py (history, favourites by grams, sweet/sour leaning, what is
  a favourite again or new to them, gift, town, customer note). First notes saved on #1714, #1736-#1743.
- Site check OK 46/46 after installing; 311 added to _active_snippets.
- Owner couldn't find the box: it was registered, but the admin's saved order-page layout (meta-box-order) listed only
  WooCommerce's boxes, so it fell to the bottom under Custom Fields. Snippet 311 now places it right after the order
  items for every admin (filter on that saved layout). Checked from inside the shop (temporary routes 312/313,
  trashed): admin layout = order data, order items, Owner's note, downloads, custom fields. Site check after.
- Owner (19 Nov): the note belongs in the order PREVIEW (eye icon on the Orders list), not on the order page; plus an
  arrow to the next order. Snippet 311 now: no box on the order page; the preview shows "Owner's note" under the
  products (message + question, editable, "Save note" -> POST fika/v1/owner-note with the admin's REST nonce, saved
  as written by that admin); header arrows ‹ › and the left / right keys open the previous / next order of the list
  (greyed at the ends; keys ignored while typing). Checked: preview data and template carry the note (temporary
  routes 314/315, trashed; 314 errored on loading the list-table class, the shop was unaffected); arrows, keys and
  save tested on a stand-in of the preview (first version's arrows could open disabled: fixed by reading the open
  order from the preview). Site check OK 46/46.
- Hourly notes agent (19 Nov, owner): scheduled task "Fika owner's notes (hourly)" (fresh session each hour). It
  runs wordpress/tools/notes/notes_agent.py pending (orders not yet packed, processing / on hold, without a note),
  writes the message + Instagram question from the facts in the owner's voice (owner-voice.md), and saves each
  with notes_agent.py save (refuses if a note exists: the owner's or the team's edits are never overwritten).
  Customer data only in the session's scratch folder. Before switching it on: site check OK 46/46, 42 snippets on
  without errors, admin pages and orders API fine.
- Invoices, owner's changes (19 Nov): Bill to with labels (Name, Address, Phone, Email, each with its Arabic); no
  Status row (every invoice is paid); unit is the weight only (500 g, no "bag"); NO delivery on invoices (the courier
  charges and keeps it, not Fika's revenue): invoice total = sweets - discounts (661 invoices $14,615.67 + delivery
  $3,558.00 = orders $18,173.67); amount in words in formal title case without "only" / "فقط ... لا غير";
  "Additional information" as a bordered table (weight, amount in words EN + AR, LBP with the rate, VAT status).
  All 661 checked, both versions: 0 layout problems; 637 on one page, 24 on two (VAT 618 / 43).
- Owner (19 Nov): removed the line above the table ("Pick-and-mix priced per 100 g..." / "Amounts in US dollars"),
  also from page 2's "continued" line; the currency now sits in the invoice details ("Currency: US dollar (USD)").
  All 661 checked, both versions: 0 layout problems; 646 on one page, 15 on two (VAT 629 / 32).
- Owner (19 Nov): Tracking no. and Delivered on rows removed from the invoice details. All 661 checked, both
  versions: 0 layout problems; 648 on one page, 13 on two (VAT 637 / 24).

## 2026-11-24: order caps lowered to 100 g (owner)
- BUBS Banana Toffee Ovals (110): 200 g -> 100 g per order. Swedish Fish (100, not Sour Swedish Fish 115): no cap ->
  100 g. Set in product meta fika_max_g (REST, POST); the page cache cleared itself (fika-cache) and the shop pages
  carry the new caps. Checked through the Store API with a throwaway bag (no order): 100 g accepted, 200 g refused
  with "You can order up to 100 g of ... per order." Site check OK 46/46.

## 2026-11-24: 100 g Pomegranate Ovals added to #1755 (owner)
- Customer's note asked for "the pink bubs 100g": BUBS Wild Berry Pomegranate Oval (108, hidden / out of stock in the
  shop) added to order #1755 (id 1885) as its own line, 1 x $2.80 (Weight 100 g); totals recalculated: $53.60 ->
  $56.40 (delivery $6.00 unchanged). Private order note, no email. Done through temporary staff-only route
  (snippet 316, trashed). RT parcel RTL71827180 was created with $53.60 cash: the owner updates it to $56.40 in RT.

## 2026-11-24: #1757 raised to 9.9 kg; loyalty for #1755 and #1757 (owner)
- #1757 (id 1891, guest): as the customer's note asked, the five 200 g lines (BUBS Bubblegum Skull, Fruity Lemon Mix
  Skulls (Mini), Lemon Raspberry Skull, Fruity Pear Ovals, Cola Skull) set to 1.1 kg (qty 11, $30.80, Weight 1.1 kg);
  9 candies x 1.1 kg = 9.9 kg. Total $156.20 -> $282.20 (delivery $5.00). Over the BUBS 200 g cap on purpose (owner).
  Private order note, no email. RT parcel RTL62824303 created with $156.20 and the old bag count: owner updates RT.
- Her loyalty: no account exists for her email, so the order counts nowhere yet. If she makes an account with the
  same email and confirms it, her guest orders (this one included, 9.9 kg) join it automatically (fika_link_past_orders).
- #1755 Maria Khairallah (account 316): the added 100 g already counts: lane 1.8 kg on its way (fika_swim_totals,
  live), delivered once the order is Completed. fika_swim_sync run for 316 (prunes claims only, sends nothing).
- Temporary staff-only route snippet 317 (trashed).
- Owner: no account for Nadine; keep the 9.9 kg for her in case she signs up. Already covered by the confirmed-email
  flow (fika_link_past_orders): checked with a temporary route (snippet 318, trashed) that fika_past_orders(her email)
  returns #1757 (9,900 g), so confirming an account with that email moves it in at once. Private order note added.
  A different email would not match: link it by hand then.

## RT export of 24 Nov applied (owner)
- 720 parcels, 665 matched to website orders. Dry run (rtplan.py) then fika_rtd_apply through a temporary staff-only
  route (snippet 319, trashed); live snippet 94 = git first; each order re-checked against the dry run before it
  changed (42/42 unchanged), all 42 re-read after: match. RT time = the export time (24 Nov 18:42 Beirut), note "from
  the RT export of 24 Nov". No emails from the status changes (newly completed orders get Email 0 3 days later, as
  designed).
- 28 Completed (Delivered): #1717-#1724, #1726-#1741, #1744-#1747. 1 Failed: #1711 (RT: Cancel). RT step only on 13:
  #1742 Return to warehouse; #1743, #1749, #1757 collected by pickup; #1748, #1750-#1756, #1758 at RT warehouse.
  Left alone: #1589 (cancelled here; RT now says return received by merchant). After: 689 completed, 14 processing,
  31 failed, 15 cancelled. All open website orders are in the export.
- RT cash to fix (owner, in RT): #1755 RT $53.60 vs order $56.40; #1757 RT $156.20 vs $282.20 (and bags). New cash
  difference on a delivered parcel: #1728 RT collected $16.20 vs order $10.60. #1734 already corrected to $21.80.
- Loyalty audit after (loyalty-audit.py, fresh data): 217 accounts (178 confirmed, 130 with delivered kg; 39 past
  1.5 kg, 7 past 3 kg). Stored totals match the orders for every account; no guest order left unjoined on a confirmed
  account; reward codes all locked, single use. Only the expected items: 28 tastes "won" above current kg (by
  design), SWIM3-82UQ5D (account 133, known past exception) and SWIM3-28BXGY (account 112: 2.9 kg = 3 kg less the
  100 g the reward paid, by design).

## 2026-11-24: Black Friday deal, installed OFF (snippet 320, owner: not live until they say)
- Snippet 320 "Fika: Black Friday deal" (wordpress/snippets/fika-black-friday.php, scope everywhere), switched like
  the Halloween look: "Black Friday deal" in the WP admin top bar (option fika_bf_on, page cache cleared at each
  click). Installed with the switch OFF: customers see and pay as before (checked: normal visitor's bag has no
  discount; site check OK 46/46).
- Deal (owner): 10% off the sweets, 20% from 1 kg in the bag (Ready Mix bag = 500 g; free mystery taste not counted);
  a discount line "Black Friday 10% / 20% off" (negative fee) on bag, checkout and order; delivery never discounted.
  Combines with Fika Club rewards and tastes (owner) and the $5 win-back store credit (FIKA_BF_IOU_STACKS true:
  money promised to those customers; one line to change). Percentage codes (FIKA10) refused while on; the
  before-you-go popup skips its 10% (window.FIKA_FREEKG), its question keeps running. Caps stay; kg count in full.
- Bag drawer: a "Black Friday 10% off -$x / Add N g more for 20% off" line and the lower total.
- Preview: any page with ?fika_bf_preview=bf7c41e9a2 turns it on for that browser only (signed cookie, 3 h, not
  cached). Tested (Store API, throwaway bags, no order): 900 g $25.20 -> $22.68; 1 kg $28.00 -> $22.40; 1 kg + Ready
  Mix $42.00 -> $33.60; normal visitor unchanged. Checkout on a phone: Subtotal $28.00, Black Friday 20% off -$5.60,
  Delivery $5.00, Total $27.40. No page errors.
- Invoices (make_invoice.py): negative fee lines now show as discounts, not delivery. 320 added to _active_snippets.
- 24 Nov (owner): home hero sticker "UP TO 20% OFF" (gold "20%" in the hero's NF Le Petit Cochon, "20% from 1 kg"
  under it), black disc with a dashed gold ring, tilted, links to /mix-your-own/; part of snippet 320, so it shows
  only while the deal is on (or in the preview). Computer: right of the photo beside the headline; phone: above the
  headline on the right; never over the headline (checked at 390x664, 1280x760, 1440x900; no page errors). Switch
  still OFF; public home page has no sticker.
- 24 Nov, before going live (owner: check everything, make the approach to 20% obvious): bag drawer now has a gold
  progress bar to 1 kg ("400 g in your bag ... 1 kg = 20% off", "Add 600 g more for 20% off"; full and "20% off
  unlocked" at 1 kg); with the bag closed, each change shows a short note for 3 s ("800 g in your bag · 200 g more for
  20% off"). FIKA10 refusal now shows the Black Friday message (filter priority 5, before the exit-offer one).
  Full preview test (switch still OFF): 1 kg incl. a Ready Mix bag $28.00 -> $22.40; + a $2.80 fixed test code
  (testbf280, deleted after) -> $19.60 (rewards combine); FIKA10 refused with the message; BUBS cap still refuses
  300 g; checkout 900 g outside Beirut: Subtotal $25.20, Black Friday 10% off -$2.52, Delivery $6.00, Total $28.68;
  before-you-go 10% skipped (FIKA_FREEKG = blackfriday); no page errors; normal visitor unchanged; site check OK.
- 24 Nov (owner): checkout note added to snippet 320, at the top of the order summary: under 1 kg "You're 200 g away
  from 20% off", gold bar, "800 g in your bag · 1 kg = 20% off", "Add more" (gold, to /mix-your-own/); from 1 kg
  "20% off unlocked with 1.1 kg". Grams from the cart on the server (fika_bf_bag). Preview checked on a phone at 800 g
  (Subtotal $22.40, 10% -$2.24, delivery $5, total $25.16) and 1.1 kg (20% -$6.16, total $29.64); no page errors.
  Switch still OFF; site check OK 46/46.
- 24 Nov (owner): NOTHING combines with the Black Friday deal. Rewards, $5 store credit (IOU), FIKA10 and any code are
  refused while it is on, each with a message that it is saved for the next order after Black Friday (refused codes
  are not used up). Free mystery tastes are kept out of the bag (fika-taste.php, snippet 46: fika_taste_ensure removes
  them while fika_bf_on(); status stays "won", added to the first order after). Every gram counts in Fika Club (no
  reward on the order, the BF line is a fee). Checkout note adds, for signed-in customers: "Your Fika Club rewards
  are saved for your next order after Black Friday. Every gram here still counts." FIKA_BF_IOU_STACKS removed.
  Tested in preview with temporary codes swim3-testbf and testbf280 (deleted): refused with the messages; normal
  visitor unchanged (reward-style code accepted as before). Snippets 46 and 320: live = git before, active after.
  Switch still OFF; site check OK.
- 24 Nov (owner): the $5 emails pause while the Black Friday switch is on, and the $5 points to the deal. Snippet 35
  (fika-winback.php): fika_wb_due returns nothing for email 2 while option fika_bf_on is set (those due get it after
  the switch goes off; once-ever and mark-before-send rules unchanged; emails 0 and 1 keep going); fika_wb_sync_code
  does not put a held $5 on (takes it off if on) and the $5 bag note is hidden while fika_bf_on(). Snippet 320: a $5
  code typed in -> "Black Friday is on, so instead of your $5 you get 10% off your sweets, and 20% off from 1 kg."
  Tested: fika_wb_due with the switch pretended on for one request (temporary route 321, trashed): '2' off, '' on,
  email 1 still '1'; temporary $5 test code iou5-testbf (deleted): preview -> the message, normal visitor -> as before.
  Note: email-2 codes are valid 2 days, so codes sent just before the switch can expire during the deal.
  Snippets 35 and 320: live = git before, active after. Switch still OFF; site check OK.

## Black Friday switched on, full customer check (24 Nov 2026)

- Switched on at the owner's word (option fika_bf_on = 1, cache purged). Ad images for Meta: square 1080x1080 and
  horizontal 1200x628 made from the owner's vertical design (not in git: scratchpad).
- Member gaps found and fixed (rewards and the mystery taste are saved for the first order after Black Friday):
  - fika-bag-rewards.php (98): the bag shows rewards as "Saved for your next order after Black Friday" (no "Use now",
    nothing off the total, Black Friday owns the total), no taste line, the checkpoint popup says the reward is saved
    ("Got it"), and nothing is applied by itself at checkout (before: a chosen reward was re-tried every 0.7 s and refused).
  - fika-loyalty.php (11): no rewards box at checkout while it is on; the lane, the bag note and My account > Rewards say
    the rewards / taste wait for after Black Friday (no "Use" on saved codes or tastes). Helper fika_swim_bf().
  - fika-taste.php (46): the taste card, the bag note and the wheel result say it joins the first order after Black Friday.
  - fika-club.php (91): the welcome popup after joining at checkout lists rewards as saved (no "Use now"); spins say the
    taste joins the first order after Black Friday.
- fika-black-friday.php (320): the checkout note was missing for everyone: WooCommerce now keeps a hidden copy of the
  order summary first in the page (no totals). The note now goes into every summary that has totals.
- Code Snippets refused saving snippet 11 once ("Cannot redeclare fika_swim_is_code") and switched it off; switched back
  on with POST .../11/activate within a minute, the new code in place. Check `active` after every save of 11.
- Checked (no order placed; test account, a 3.2 kg test order and test codes made with @example.com, emails to them
  blocked by a temporary snippet, all deleted after): guest and member, phone and computer:
  - prices: 100 g / 900 g 10% off, 1 kg / 1.5 kg 20% off, Ready Mix = 500 g (alone 10%, + 500 g or two bags 20%);
    delivery never discounted ($2.52 sweets + $5.00 Beirut = $7.52); caps hold (Swedish Fish, Banana Toffee 100 g);
  - codes: FIKA10, a $5 store-credit code, a Fika Club reward code all refused with their Black Friday message; made-up
    code "does not exist"; leaving popup offers no 10%;
  - home sticker (no overlap, goes to Mix your own), bag note while closed, bag box and bar, checkout note and "Add more";
  - member: spin works (taste saved), reward claim works (saved), bag / checkout / My account texts as above.
- No $5 store-credit codes created since the switch (last one 13:12 UTC). Site check OK 46/46 after the changes.
- Member card at checkout (owner: the saved-rewards line must be more apparent): fika-black-friday.php has a gold
  "Your Fika Club rewards are saved" card listing each reward / mystery taste by name (fika_bf_saved()). Previewed, then
  put live at the owner's go (24 Nov, live = git, active). Checked with a test member (test account + 3.2 kg test order,
  emails blocked, all deleted after): phone and computer show the card with "100 g on us (worth $2.80)"; guests get no
  card; no order placed, no page errors. Site check OK 46/46.
- End date of the deal (owner asked for a preview of point 5): FIKA_BF_ENDS ('2026-11-29' as a placeholder, the owner
  has not set the end yet) shown on the top strip, under the home sticker ("ENDS SUN 29 NOV"), in the bag box and in
  the checkout note; "Ends tomorrow" / "Ends tonight" on the last two days, worked out in the browser (Beirut time).
  Committed, previewed in a test browser only; NOT live (snippet 320 live = commit 763db3c's version until approved).
- End date put live at the owner's word (FIKA_BF_ENDS 2026-11-29; live = git, active, cache cleared by the save).
  Full check after (24 Nov, 20:45 UTC): site check OK 46/46; prices, caps and codes by Store API; guest phone +
  computer (strip on every shop page and the 404, sticker ribbon inside the screen, bag box, checkout note under and
  over 1 kg, delivery not discounted, leaving popup without 10%); member phone + computer (spin, reward saved, card at
  checkout, codes refused, My account); test data deleted after. Checkout and My account have no top strip (as before).
- Owner reported customers saying the site does not open (24 Nov ~22:50 Beirut): all pages 200 in < 1 s from here and
  from outside (www and bare domain), phone included. The retired temporary address does not open: old links to it fail.
- Speed (owner: make sure the site loads quickly, 24 Nov): pages cached (LiteSpeed hit) and Brotli-compressed, server
  answers in 0.2-0.7 s; repeat visits use the browser cache (45 of 49 files). The slow spot was the home page photo on
  phones (1920 px, 226 KB): replaced by a 1170 px copy (media 1913, 95 KB, wordpress/pages/media); page 41 live = git.
  Home page on a phone, slow 4G: main picture 4.9 s -> 2.7 s first visit, 2.2 s repeat; normal 4G 1.8 s -> 0.8 s.
  Mix your own (ad landing page): 0.8 s on 4G, 1.5 s on slow 4G. Site check OK. Old media 455 left in place (unused).
- Bag: green "You save with Black Friday -$x" row above the Total (owner, 25 Nov), live at the owner's word; checked on
  phone and computer (600 g -$1.68 / $15.12, 1 kg -$5.60 / $22.40, row gone when the bag is emptied), site check OK.
- Hero sticker also on Mix your own, Ready Mix and About us (owner, 25 Nov), live at the owner's word: computer under
  the text (Mix your own, Ready Mix, so the photo stays clear) or on the right (About us); phone bottom-right corner.
  Checked live phone + computer: one sticker per page, Mix your own scrolls to the sweets, the others go to Mix your
  own, no page errors; site check OK.
- Test orders at the owner's request (25 Nov): two real guest orders through the live checkout on a phone, Meta blocked
  in the browser, @example.com, emails blocked by a temporary snippet (trashed after). #1774 600 g: $16.80 - BF 10%
  $1.68 + Beirut $5.00 = $20.12; #1775 1 kg: $28.00 - BF 20% $5.60 + $5.00 = $27.40. Both: cash on delivery,
  "Meta: test order, purchase not sent", nothing to RT. Both deleted, saved bags of test addresses removed.
- 25 Nov, owner: end date moved to Tuesday 1 December (FIKA_BF_ENDS 2026-12-01, live). Top strip: the Black Friday
  line and the delivery line take turns (deal line fades in for 5 s, fades out, delivery line scrolls across once,
  repeat), live at the owner's word. Checked live on home, Mix your own, Ready Mix, About us and the 404, phone and
  computer ("Ends Tue 1 Dec" on phones, "Ends Tuesday 1 December" on computers); no page errors; site check OK.
- 25 Nov, bug and fix: the alternating top strip set `.fika-banner { position: relative !important }`, but the strip is
  position: fixed (pinned to the top), so it scrolled away with the page (owner noticed, about 40 minutes live). Rule
  removed (live = git, active); checked pinned on every shop page, phone and computer. The site check now scrolls
  and fails if the strip does not stay on screen ("top strip stays on screen while scrolling").
- 25 Nov, owner: the top strip lines now both travel across (Black Friday line, then the delivery line as soon as it
  has left, and so on), same speed for both (each pass timed by its length). Live at the owner's word; checked live on
  home, Mix your own, Ready Mix, About us, phone and computer: lines alternate, strip pinned while scrolling, no page
  errors; site check OK 48/48. (Testing note: the strip pauses under a resting mouse, so test browsers move the
  pointer away first.)
- 25 Nov, order numbers: gaps 1716, 1760, 1762-1764, 1767, 1774-1776 are all Claude's deleted test orders (no real
  order missing; failed/cancelled orders keep their numbers). Owner: the Ministry of Finance needs an unbroken series:
  proposed a separate invoice series (INV-0001...) for delivered orders, a register, and a list of order numbers
  without an invoice and why; waiting on the accountant (series start, invoice date = delivery or order, company
  details). Done now: fika-imported-orders.php (snippet 71) gives test orders (@example.com/.org/.net) no number from
  the counter, they show as TEST-<id>. Tested live: TEST-1930, counter 1778 before and after, deleted. Site check OK.
- #1777 not linked to RT: RT's API timed out (25 s, no answer) at 13:54 and on the retry at 14:04; nothing came back
  from RT (no unmatched parcel). Owner to check the RT dashboard for a parcel before pressing "Send to RT now".
- 25 Nov, owner: Swedish Fish (product 100) taken off the shop: catalog visibility hidden + out of stock (the shop's
  way for removed candies; past orders and reports keep it). Checked: not on the home page, Mix your own or in search
  (Sour Swedish Fish stays); a bag that still held it drops it quietly and checks out with the rest; Mix your own
  says 25 sweets (All 25, Sweet 12, Sour 13); site check OK 48/48. To bring it back: visible + in stock.
- 25 Nov, order #1778 (id 1931): customer added 300 g BUBS Raspberry Salty Licorice Skulls + 200 g BUBS Lemon
  Raspberry Skull (owner), through a temporary route (trashed after), no emails. Now 1 kg: Black Friday 20% off;
  $28.00 - $5.60 + $5.00 delivery = $27.40 (was $17.60). Owner to update the cash amount in RT (RTL96266277).
- 25 Nov, order #1778 changed again (owner): licorice removed, Lemon Raspberry Skull 100 g, 600 g in all, Black Friday
  10% (-$1.68), fee "Rounded to $20" (-$0.12): $16.80 - $1.68 - $0.12 + $5.00 = $20.00. Temporary route trashed after,
  no emails. Fika Club reads the order itself: 600 g on its way (rounding is not a reward code, so all 600 g count).
  Owner changes the RT cash amount.
- 25 Nov, "Edit my bag" at checkout (owner asked for a preview): new wordpress/snippets/fika-checkout-edit.php (button
  at the top of the order summary, panel with - / + / remove, suggestions, Black Friday bar; edits WooCommerce's own
  cart, keeps the typed form, syncs the shop bag) and fika-black-friday.php: the checkout note now follows the live
  cart (waits for WooCommerce's cart data to load). NOT LIVE: previewed by serving the live checkout to a test browser
  with the new code added (deploying it, even switched off, was stopped by the permission check). Found and fixed in
  the preview: the closed panel's veil blocked taps on the checkout; the note did not follow the cart; suggestion cards
  too tall on phones. Live snippet 320 = commit 70bf671's code (the strip changes), not this commit, until approved.
- 25 Nov, order #1771 (id 1921, guest, no account with that email): corrected to what was delivered (owner): 200 g
  BUBS Banana Toffee Ovals + 200 g BUBS Wild Berry Pomegranate Oval, Black Friday 10%: $11.20 - $1.12 + $5.00 =
  $15.08 (was $7.52). Temporary route trashed after, no emails. Her guest orders join Fika Club (with these 400 g)
  if she signs up and confirms this email. Owner to change the RT cash amount (RTL75792210).

### KPIs: aMER, CAC and LTGP : CAC (26 Nov 2026)
Snippet 303 (fika-kpis.php) adds three cards and an "Ads" table to WP Admin > Fika dashboard > KPIs. The owner types
the ad spend for each week (Monday to Sunday, last 12 weeks) and it is saved in option fika_kpi_ad_spend
(week "2026-W48" => $). Only the weeks that have spend count: aMER = new customers' first-order sweets (no delivery) /
spend; CAC = spend / new customers; LTGP = lifetime sweets minus grams x landing cost per customer, for customers whose
first order is 60+ days old (LTGP was $10.09 over 300 customers on 26 Nov). These ignore the page filters.
The snippet only runs in WP Admin, so a REST preview route has to eval it first.
- 27 Nov, owner: BUBS Fruity Pear Ovals (product 123) taken off the shop the same way: catalog visibility hidden + out
  of stock. Checked: not on the home page, Mix your own (All 24), Ready Mix or search; site check OK 48/48. Order #1757
  (Nadine Rayess) still holds 1.1 kg of it: the owner is deciding the change to 2 kg of each (not saved yet).
  To bring it back: visible + in stock.
- 27 Nov, owner: Fizzy Cola (product 90) taken off the shop the same way (hidden + out of stock; BUBS Cola Skull 124
  stays). Checked: gone from home, Mix your own (All 23), Ready Mix and search; site check OK 48/48. Order #1757 also
  holds 1.1 kg of it.
- 27 Nov, owner: BUBS Banana Toffee Ovals (product 110) taken off the shop the same way (hidden + out of stock).
  Checked: gone from home, Mix your own (All 22), Ready Mix; search says "No sweets match toffee"; site check OK 48/48.

## RT export of 29 Nov applied (owner)
- 755 parcels, 697 matched to website orders. Dry run (rtplan.py; it now also reads RT's "Pickup Assign") then
  fika_rtd_apply through a temporary staff-only route (snippet 337, trashed); live snippet 94 = git first; customer
  "completed" / "failed" emails are off, so no emails. All 46 re-read after: match. Note "from the RT export of 29 Nov"
  (RT time 29 Nov 17:07 Beirut).
- 28 Completed (Delivered): #1742, #1748-#1753, #1756, #1758, #1759, #1761, #1765, #1766, #1768, #1769, #1771-#1773,
  #1778-#1784, #1790-#1792. RT step only on 18: #1711 (failed; now Return received by merchant); Return to warehouse
  #1754 (no answer), #1755 (customer travelling), #1787; Collected by pickup #1770, #1788, #1789; at RT warehouse
  #1785, #1786; Pickup assigned #1793-#1795; Pending #1796-#1801. Still waiting at pickup from before: #1725, #1743,
  #1757. #1777 is not in RT (owner still to send it).
- RT cash to fix (owner, in RT): #1757 RT $156.20 vs order $282.20 (owner now packing 17.1 kg, $483.80: order not
  changed yet, waiting for which candy is the 1.1 kg one). #1771 collected $15.00 vs order $15.08 (8 cents short).
  Older delivered differences unchanged (same list as before).
- Loyalty audit after (loyalty-audit.py, fresh data): 239 accounts (196 confirmed, 140 with delivered kg; 43 past
  1.5 kg, 7 past 3 kg, none past 6 kg). Stored totals match the orders for every account; no guest order left
  unjoined on a confirmed account; reward codes all locked to their owner, single use. Only the expected items:
  32 tastes "won" above current kg (by design) and the two known past exceptions (SWIM3-28BXGY, SWIM3-82UQ5D).
- 30 Nov, owner: BUBS Raspberry Salty Licorice Skulls (product 107) taken off the shop (out of stock): hidden + out
  of stock. Checked: gone from home, Mix your own (All 21), Ready Mix; search "No sweets match licorice"; site check
  OK 48/48.
- 30 Nov, owner: BUBS Bubblegum Skull (product 120) taken off the shop (out of stock): hidden + out of stock.
  Checked: gone from home, Mix your own (All 20), Ready Mix; search "No sweets match bubblegum"; site check OK 48/48.
  20 open orders hold it (2.3 kg, plus #1757's 1.1 kg on the order).
- 30 Nov, order #1794 (id 1947, account 333): customer added 100 g BUBS Wild Berry Pomegranate Oval (owner; product
  hidden on the shop, added by hand). Now 2.0 kg, Black Friday 20%: $56.00 - $11.20 + $5.00 = $49.80 (was $47.56).
  Temporary route 338 (trashed), no emails. Loyalty reads the order itself: 2.0 kg on its way, counts when delivered.
  Owner to change the RT cash amount (RTL96772905) to $49.80.
- Invoices, owner's changes (30 Nov): Additional information keeps only the total weight (no amount in words, no LBP
  equivalent, no VAT row); discounts print as "Discount" / "Discount 10%" (percentage from the Black Friday line or
  FIKA10), no reason and no code; no Arabic for the company name or the INVOICE title; Invoice details keep only
  Invoice no. and Invoice date (no order no., payment or currency). Samples #1790, #1794 (2 pages), #1734 (loyalty
  code), #1753 (mystery taste): 0 layout problems. Still needed for the real run: company details, numbering, date.
- 30 Nov, owner: order #1545 (id 1169, account 116) was delivered although RT had it as returned: Failed ->
  Completed by hand (temporary route 339, trashed), order note added. Before the status change it was marked
  _fika_fu = "skipped: marked delivered late..." so Email 0 (thank-you 3 days after delivery) does not go out for an
  October order. Loyalty totals refreshed by the status change: 1 order / 1.5 kg -> 2 orders / 2.5 kg.
  RT still shows it as returned (owner to settle the $34.00 with RT if RT collected it). Future RT exports leave it
  alone (its RT status is unchanged).
- 30 Nov, owner: order #1757 (id 1891, Nadine Rayess, guest) delivered by the owner in person, not by RT. Lines set
  to what she took: 2 kg of each candy except BUBS Fruity Pear Ovals 1.1 kg (17.1 kg, $478.80) + $5.00 delivery +
  fee "Rounded to $485.00" (+$1.20, what she paid) = $485.00 (was 9.9 kg, $282.20). Processing -> Completed by hand
  (temporary route 340, trashed), notes added, no emails. No account yet: the 17.1 kg joins her progress when she
  makes one with the order's email. Owner to cancel the RT parcel RTL62824303 (RT still has it at pickup, $156.20).
  Invoices: make_invoice.py counts positive fees with delivery, so this $1.20 is left out of the invoice total.
- Invoices (30 Nov, owner): company = "Swedish Mums S.A.R.L." (owner: it is an S.A.R.L.; the إذاعة تجارية page says توصية بسيطة), address
  "Main Road, Btekhnay, Baabda, Lebanon" (articles art. 4), commercial register "2080458 Baabda" (إذاعة تجارية, 9 Dec
  2025; handwritten number, owner to confirm). Still blank: Ministry of Finance tax no.
- 1 Dec, owner: #1808 (id 1961) customer note extended: "...The sweets are to be vegan, gelatin free." (Rhubarb Bites
  and BUBS Fruity Lemon Mix Skulls in it are not tagged vegan: owner told.) #1811 (id 1964, Maria Ch): 200 g Sour
  Watermelon Pacifier -> 100 g + 100 g BUBS Bubblegum Skull (hidden product, added by hand), total unchanged $28.40
  (temporary route 341, trashed, no emails).
- 1 Dec, owner: Fizzy Blue (product 125) taken off the shop (hidden + out of stock). Checked: gone from home, Mix your
  own (All 19), Ready Mix; search "No sweets match fizzy"; site check OK 48/48. Unpacked open orders holding it:
  #1806, #1811, #1812 (300 g).
- 1 Dec, owner: the Black Friday hero sticker's "Ends tonight" ribbon was cut off at the bottom of the Mix your own /
  Ready Mix / About us heroes (phones: 2 px; 1280-1366 px computers: the whole lower part, as the hero is shorter than
  text + sticker). Fix in snippet 320: phone shop stickers 20 px from the bottom (was 12); on a computer the sticker
  sits under the text only when it fits (text bottom + 30 + 196 px <= hero height), else on the photo. Live = commit
  849b7c0's code + this fix (git HEAD also carries the not-live checkout changes + this fix). Previewed by swapping
  the code into the live page, then saved; checked live at 7 sizes x 4 pages: sticker and ribbon inside the hero
  everywhere; site check OK 48/48.
- 2 Dec 02:05 Beirut, owner: Black Friday switched OFF (option fika_bf_on 1 -> 0, cache purged, the same as the admin
  bar switch; temporary route 344, trashed). Snippet 320 stays active (needed for the switch). Checked live, phone and
  computer: no sticker or Black Friday text on home / Mix your own / Ready Mix / About us; a 1 kg bag $28.00 in the
  bag and at checkout, no discount line or note; no page errors, no order placed; site check OK 48/48. Win-back email
  2 resumes by itself; the rewards / taste texts go back to normal (they follow fika_bf_on).

## RT export of 2 Dec applied (owner)
- 771 parcels, 713 matched. Dry run (rtplan.py) then fika_rtd_apply through temporary route 345 (trashed); snippet 94
  live = git; no emails. All 30 re-read after: match. Note "from the RT export of 2 Dec" (RT time 2 Dec 17:40).
- 21 Completed (Delivered): #1785-#1787, #1793-#1808, #1812, #1814. 2 Failed: #1754 (RT Cancel, no answer), #1755 (Return
  received by merchant, customer travelling). RT step only: Return to warehouse #1809, #1813 (no answer); Collected by
  pickup #1810; at RT warehouse #1811; Pickup assigned #1815-#1817. #1545 and #1757 (owner marked delivered by hand)
  left as they are although RT still shows them returned / at pickup. #1777 still not in RT.
- RT cash: #1794 RT collected $50.00 vs order $49.80 (20 cents over). #1757 RT still $156.20 (owner to cancel the parcel).
- 2 Dec, owner: Sour Swedish Fish (product 115) taken off the shop (hidden + out of stock): gone from home, Mix your own
  (All 18), Ready Mix, search ("No sweets match swedish"); site check OK 48/48. Open orders holding it: #1725, #1777,
  #1789, #1811, #1815, #1816, #1817 (200 g).
- Invoices (2 Dec, owner): Ministry of Finance tax no. 4093529 (شهادة تسجيل شركة, Ministry of Finance, 9 Dec 2025;
  same certificate lists the form as توصية بسيطة, owner keeps "S.A.R.L."). All placeholders filled: a full run now works
  without --draft (the VAT no. is only required with --vat). Still to decide: numbering, invoice date, which orders, #1056.
- 2 Dec, owner: order #1818 (id 1990) placed for customer account 125 at her request, through the WooCommerce REST API
  (the two BUBS candies are hidden / out of stock, so the shop checkout could not take them): 200 g BUBS Bubblegum
  Skull, 200 g BUBS Wild Berry Pomegranate Oval, 100 g BUBS Cola Skull, $14.00 + $5.00 Delivery in Beirut = $19.00,
  cash on delivery, details copied from #1778. Created Pending, note added, then Processing: one "Processing order"
  email to her, one "New order" email to the owner, sent to RT (RTL98883065). Counts in her Fika Club when delivered.
- Invoices made (2 Dec, owner): every order (801: 740 completed, 32 failed, 15 cancelled, 14 processing), oldest first,
  INV-0001 to INV-0801 with no gaps (make_invoice.py --ids <all> --fillable --series; render_pdf.js; add_fields.py),
  each with a typeable date box (owner fills in the real dates from their records), 0 layout problems (794 one page, 7
  two). Owner will filter out the orders not needed; then the set is renumbered so it stays gapless. Uploaded to the
  Google Drive folder "Swedish Mums – Invoices" (Drive of the connected account): register spreadsheet (with order status
  and an empty date column), INV-0001..0010 as single PDFs, and 11 ZIPs of 72 / 81 invoices (connector limit ~7.5 MB per
  file). Customer data and the invoices stay out of git.

## Christmas look installed switched off (3 Dec 2026)
- Snippet 346 "Fika: Christmas look (switched off; preview link only)", source wordpress/snippets/fika-christmas.php
  (built by build-christmas.py from fika-christmas.css/.js + christmas_recolour.py). Active, but option fika_xm_on is
  unset, so customers see nothing. Private preview: https://swedishfikalb.com/?fika_xm_preview=7c2e94b1d8
- Switch on/off: "Christmas look" in the WP admin top bar (clears LiteSpeed cache). Site check OK 48/48 after install.

## 3 Dec 2026: Christmas click presents; overview of every email (nothing sent)
- Christmas look (snippet 346, still switched off): a click with the candy-cane cursor now pops six little wrapped
  presents (red, green, gold, cream papers with ribbon and bow) around it instead of snowflakes; off under reduced motion.
  Site check OK 48/48.
- Owner asked to see every email the shop sends, to plan Christmas changes. Rendered from the live code through
  temporary staff-only route snippet 347 (WooCommerce's mail function replaced by a capture, wp_mail short-circuited,
  order saves blocked, a made-up customer on a copy of order #1807 that was never saved); 347 deactivated and deleted
  right after (route 404). Win-back 1/2 and the bag reminder came from their existing preview routes (fake code
  IOU5-PREVIEW, no real code). Site check OK 48/48. Artifact "Fika Emails Today":
  https://claude.ai/artifact/BAjqy9wcNHUALWEdPzSuZk
- Sent today: order confirmed, customer note, Email 0, invoice (by hand only), Fika Club confirm email, Fika Club code,
  reset password, bag reminder, win-back 1 and 2; to the shop: new order, cancelled, failed, payment method enabled,
  guard alerts (plain text). Off: WooCommerce completed, on-hold, refunded, customer cancelled/failed, new account,
  verify email, POS.
- Owner (3 Dec): a Christmas version of every customer email, built into the Christmas snippet (346), active only
  when the look is switched on ("UNTIL THEN DONT TOUCH ANYTHING WITHIN THE EXISTING WEBSITE"). New source
  wordpress/snippets/fika-christmas-emails.php, appended by build-christmas.py (version 98fd3c6a61, live = git):
  - Only while option fika_xm_on is set (the preview link does not count) and only for customer emails (WooCommerce
    customer emails and the shop's own: Email 0, win-back 1/2, bag reminder, Fika Club confirm and code); the shop's
    own emails (new order, cancelled, failed, payment method) are untouched. Hooks: woocommerce_email_styles (notes
    whether the email is for a customer), woocommerce_mail_content (colours, pictures, "God Jul!" line above the
    footer), woocommerce_mail_callback_params (🎄 in the subject of the order confirmation, Email 0, bag reminder
    "…waiting under the tree 🎄", win-back 1 and 2).
  - Pictures (red logo with the Santa hat, pine footer, red headings and reward labels; same sizes as the normal
    ones) from wordpress/email-assets/christmas (make-xm-images.py, hat-logo.js), carried in the snippet as base64
    and written to uploads/fika-xm-email/ the first time a Christmas email needs one. Uploading them to the media
    library now was refused (no changes to the site before Christmas goes on), so nothing is written while it is off.
  - Checked: with the look off the live preview routes still give the normal emails (blue, no "God Jul", no
    Christmas pictures); locally, the built code changes all 10 customer emails with it on, none of the 4 shop emails,
    and nothing with it off. Site check OK 48/48.
  - Preview: "Fika Win-back Email" artifact, version 50 (Christmas / as today, phone / computer). Email 0 there is
    shown in the order email's wrapper (its capture had no inlined styles).
  - Not recoloured (pictures): sweets photos, the $5 voucher, the Fika Club lane and the inbox picture.

## 4 Dec 2026: one "Seasonal looks" drop-down in the admin top bar (live)
- Owner: the three top-bar switches (Halloween look, Christmas look, Black Friday deal) in one drop-down. New snippet
  348 "Fika: Seasonal looks drop-down (admin top bar)" (wordpress/snippets/fika-seasons-menu.php): at admin_bar_menu
  priority 200 it moves the nodes fika-hw, fika-xm and fika-bf under a new menu "✨ Seasonal looks: all off" (or
  "Christmas ON" etc.). The switches stay in their own snippets, unchanged; staff only, nothing for customers.
  Tested locally with a stub admin bar; site check OK (Code Snippets had updated itself to 4.1.1, recorded).

## Email deliverability: one-click unsubscribe and bounced addresses (5 Dec 2026)

- Why: the owner felt the emails were "not opened at all". Click rates say otherwise (win-back 2 7.4%, bag reminder
  5.9%, win-back 1 3.8%, Email 0 1.1%); the shop's own Gmail files Fika emails in the Inbox (Primary / Updates, marked
  Important), not spam. Two real problems: no List-Unsubscribe header (Gmail / Yahoo bulk-sender requirement, so
  people press "Report spam" instead), and 82 bounces since 12 Oct to 31 addresses the shop kept mailing.
- One-click unsubscribe: win-back emails 1 and 2 and Email 0 (snippet 35) and the bag reminder (snippet 25) now send
  `List-Unsubscribe: <link>` and `List-Unsubscribe-Post: List-Unsubscribe=One-Click`. The links are the emails' own
  unsubscribe / "No more reminders" links. Tested live with sara@example.com: a GET (browser, link scanner) only shows
  the "Unsubscribe from Fika emails?" question; the one-click POST unsubscribes. Test entry removed afterwards (a
  "sara@example.com Unsubscribed" line stays in the win-back activity log).
- Bounced addresses: option `fika_email_bounced` (email => t, code, why). fika_wb_stopped() and fika_bag_stopped()
  skip them, so no win-back, Email 0 or bag reminder goes to them; order emails still go. Shop managers:
  GET / POST {"emails":[{email,code,why}]} / DELETE ?email= on /wp-json/fika/v1/email-bounced (DELETE of an
  @example address also clears it from fika_marketing_stop and fika_bag_stop, for tests).
- Loaded 5 Dec: 28 addresses from the bounce notices in the hello@ inbox (read only, nothing moved or deleted):
  every permanent failure (no such user, mailbox disabled / unavailable, refused, typo domains gmail.con / icloud.con
  / hot.com), plus "mailbox full" addresses that bounced 2+ times. Three "mailbox full" addresses that bounced once are
  not blocked. The list itself (customer addresses) is not in git.
- Not automatic yet: new bounces are not read by the shop (it has no access to the mailbox). Add them with the POST
  above after reading new "Undelivered Mail Returned to Sender" notices.

## 7 Dec 2026: Christmas game "The Fika bag hunt" (preview only, not on the site)
- Owner's idea: a game for customers who create an account. 4 × 4 board (16 cards, 3 Fika bags, 13 Christmas
  pictures), 3 tries of 3 cards; all three Fika bags in one try wins a Christmas mystery treat packed with the next
  order (no code, no discount). Bags stay put between tries (memory helps): about 1 in 21 wins (simulated).
- Three of a kind that is not a bag: its own animation and line (trees twinkle, gingerbread men dance, candy canes
  spin, presents pop, stars shine, baubles swing, mittens wave with snow, candles flicker); no prize.
- Bags drawn as the shop's pink paper bag with "Fika" in NF Le Petit Cochon (font embedded from the live site).
- Playable preview: wordpress/snippets/fika-christmas-game-preview.html, artifact
  https://claude.ai/artifact/2hudHmFG1yFhXqrP7SyeYE (preview controls: board size, always win, three of a kind).
- Not built into the shop yet. To do when the owner comes back: put it in the Christmas snippet (346, only while the
  look is on), board dealt by the server, one game per account, win saved on the account and shown on the order.

## 7 Dec 2026: Fika Books (the money tabs in the FIKA sheet)

- Owner asked for a "CFO": every expense and all revenue in one place. Chose the FIKA Google Sheet; past expenses
  the owner tells Claude (no records elsewhere).
- Shop side: snippet 349 "Fika: shop money for the FIKA sheet" (wordpress/snippets/fika-books.php), active, in
  _active_snippets. GET /wp-json/fika/v1/books?from=&to= (header X-Fika-Key, option fika_books_key; admins read it
  at /fika/v1/books-key; never commit it): per Beirut day orders, sweets at full price, discounts, sweets sold
  (total - delivery - refunds), delivery fees, kg, delivered / still with the courier / cancelled-refused-undelivered.
  Live check 7 Dec: 104 days, $17,224.71, 667.05 kg = the offline run on the orders API, no key = 401.
  Site check after install: OK (47 pass, 0 fail, 1 warn).
- Sheet side: wordpress/google-sheet/fika-books.gs (owner pastes it as Books.gs; steps in BOOKS.md). booksSetup makes
  Money Out (Paid / Due, 12 cost categories + Owner took out / Loan repaid, dropdowns; batch 3 arrival payments
  pre-filled as Due: $432 BUBS, $300 documents, $2,750 transport), Money In (Received / Expected; Owner put in and
  Loan received are not income), Shop Sales (from 1 Aug 2026), Money Summary (formulas: headline this / last month /
  since start; month table Aug 2026 - Dec 2027; profit = income - kg sold x landing cost (B3, default $16) - running
  costs, i.e. costs other than Stock: candy and Stock: shipping & customs; cash result = income - costs paid; where
  the money goes; due / expected / still with the courier; Due list). Nightly trigger booksNightly ~01:00 Beirut
  rewrites the last 30 days. Menu "Fika Books": refresh last 30 days / all. Tested offline (wordpress/google-sheet/
  test/books). Delivery fees are not income (the courier keeps them).
- Not live until the owner pastes the script; Claude cannot edit the FIKA sheet (Drive connector: canEdit false).
- Monthly CFO report (owner, 7 Dec 2026): scheduled task "Fika monthly CFO report" (trig_01YM5YEM3An1PhMRHh4tq19b),
  1st of each month 11:13 Beirut, fresh session, push notification. Read-only: website money from /fika/v1/books and
  wc/v3 orders, books from the FIKA sheet (Drive export as xlsx), report saved to wordpress/reports/cfo/YYYY-MM.md.
  Created without connectors (not passable from this session): Google Drive must be added to the task in the
  claude.ai scheduled tasks page, otherwise the report covers website money only and says so.

## RT export of 8 Dec applied (owner) + full check
- 785 parcels, 727 matched by tracking. Dry run (rt8 plan.py, scratch) then fika_rtd_apply through temporary route 350
  (deleted); snippet 94 live = git; each order re-checked against the dry run before it changed; all 21 re-read after:
  match. Note "from the RT export of 8 Dec" (RT time 8 Dec 12:03 Beirut). No emails.
- 10 Completed (Delivered): #1809, #1813, #1815-#1820, #1822, #1824. 1 Failed: #1811 (RT: Cancel). RT step only:
  #1754 (failed; now Return received by merchant), picked up by driver #1821, #1823; at RT warehouse #1825, #1826;
  pickup assigned #1827-#1830; parcel created #1831. #1545 / #1757 unchanged. #1777 still not in RT.
- RT cash: #1823 RT $0.00 vs order $39.60 (owner to fix in RT). After: 750 completed, 16 processing, 33 failed,
  15 cancelled. Still at pickup since November: #1725, #1743, #1770, #1788, #1789, #1810.
- Full check (owner): site-check OK 47 pass (WooCommerce 11.3.0 -> 11.3.1 recorded); every page + My account, lost
  password, cart, Christmas preview on phone and computer: 200, no script errors, no sideways scroll; loyalty audit
  (254 accounts, 206 confirmed, 150 with delivered kg): stored totals match, codes locked; only expected items (33 tastes
  won above kg; SWIM3-MGZND6 at 2.9 kg = 3 kg less the 100 g it paid, like SWIM3-28BXGY; SWIM3-82UQ5D known). Member
  test (user 360, @example.com, made through wp/v2 so no email): unconfirmed login refused with the confirm-email
  message; confirmed login lands on home with the rewards lane; deleted after.

## 8 Dec 2026: customer avatar and cold-to-loyal marketing plan (owner asked)
- Page (private to the owner): https://claude.ai/artifact/E71dKY2TxnVPw6oXwGLKiE "Fika Customer Avatar". Built from
  the shop's orders 16 Aug to 8 Dec 2026 (paid or on the way; TEST ORDERs left out; source and device from 9 Oct, when
  the new shop went live) plus research on Lebanon's market. Totals only, no customer named.
- Holds: the "Customer facts" label, what to act on first (stock-outs of the best sellers, spike-and-fade new
  customers, Fika Club accounts and repeat orders, the day-30 return window, gifting), weekly orders chart, the avatar
  ("the sour sharer"), six more customer types, the stranger-to-fan journey, two always-on Meta campaigns with a
  "what can you pay for a new customer" calculator, five content pillars and a weekly rhythm, the retention ladder
  (live pieces and ideas), the 2027 calendar, competitors, a 30-day checklist and the Monday numbers.
- Not in git on purpose: this repo is public and the page carries sales, profit and cost figures. Customer-level data
  used for it stayed in the session scratchpad. Age and gender are not recorded at checkout: the page treats 18 to 30
  as likely until the owner's Instagram Insights confirm it.
- Ideas on the page (day-21 note, restock email, "tell me when it's back", "give a friend a taste" card) are not built;
  each needs the owner's go-ahead, and any new email is shown in full first.

## 14 Dec 2026: Fika money, the shop's money book (owner asked)
- Page (private to the owner): https://claude.ai/artifact/KTuHTKKZ93UvYQ2mbzpa9r "Fika money". The owner could not keep
  track of the cash; the sheet side of Fika Books (fika-books.gs, BOOKS.md) was never installed, and the FIKA sheet's
  "Cash Flow" tab is an empty template. This page replaces both, made for logging on a phone.
- How it works: places where the money sits (Cash box, Bank account, RT (courier), Own pocket; more in Settings), each
  counted every Sunday. The latest count is the anchor and everything logged after it moves the balance; a count
  that differs shows as short or over. Money in, Money out (paid now, or a bill "to pay later"), Move between
  places, Count. RT between counts = the last count from RT's app + sweets delivered since (from the shop; RT keeps
  the delivery fee) - what RT paid. Own pocket = what Fika owes an owner who paid a cost themselves. Free to spend =
  counted money - bills to pay - owed to owners - the next batch (kilograms sold since the last candy order was
  logged x the landed cost per kilogram, a setting). A month view: website sales (delivered), other income, costs
  by category, estimated profit. Every entry can be edited, deleted or undone; each shows who logged it.
- Database (the page's own; Claude reads and writes it with ArtifactData): `pots/{id}` {name, kind: cash | bank |
  wallet | courier | person | owner, order, archived}; `entries/{id}` {kind: in | out | move | count, amount (USD),
  cur, orig (LBP), status: done | due | expected, pot or from + to, cat, party, what, note, at (local
  YYYY-MM-DDTHH:MM:SS), due, created, by and settled_by (user ids), shop_delivered (RT counts), source: app |
  claude}; `meta/settings` {start, landing_cost, lbp_rate}; `meta/shop` {synced_at, first_day, delivered_total,
  open_total, open_orders, lost_total, cols, days: rows of [date, orders, sweets, delivered_sweets, open_sweets,
  lost_sweets, kg, delivery]}. Categories are the ones in fika-books.gs.
- Website numbers: GET /wp-json/fika/v1/books (snippet 349) from 2026-08-01 to today with the key from
  /fika/v1/books-key (never printed or committed), rebuilt into `meta/shop` and written with its last version. The
  page asks for an update when they are more than 2 days old.
- Loaded 14 Dec: the four places, settings (the book starts 14 Dec), website numbers to 13 Dec, and the three
  batch 3 bills the owner listed on 7 Dec as "to pay" (ERT extra BUBS, documents, transport). Opening counts come
  from the owner.
- Not in git on purpose: the page shows sales, profit and cost figures, and this repo is public. Checked before
  publishing with a stand-in database at phone and laptop width, light and dark: logging, undo, counts, paying a
  bill, LBP amounts, filters and search; no script errors.
- The "Fika monthly CFO report" scheduled task still reads money tabs in the FIKA sheet that do not exist; pointing
  it at this page waits for the owner.

## RT export of 14 Dec applied (owner)
- 794 parcels, 736 matched by tracking. Dry run (rt8 plan.py, scratch) then fika_rtd_apply through temporary route
  351 (deleted; route answers 404 after); snippet 94 live = git; each order re-checked against the dry run before it
  changed; all 19 re-read after: match. Note "from the RT export of 14 Dec" (RT time 14 Dec 17:57 Beirut). No emails.
- 11 Completed (Delivered): #1821, #1823, #1825-#1828, #1830-#1834. 1 Failed: #1835 (RT: Delivery failed, "bokra";
  its mystery taste was saved again for the customer). RT step only: #1811 (failed; now Return received by merchant);
  collected by pickup #1836-#1840; parcel created #1841.
- RT cash to fix (owner, in RT): #1823 RT $0.00 vs $39.60 (again); #1833 RT $0.00 vs $34.00; #1828 RT $67.00 vs
  $52.60. Still at pickup since November: #1725, #1743, #1770, #1788, #1789, #1810. Not in RT: #1777; #1829 (shop:
  pickup assigned) missing from the export.
- Loyalty (loyalty-audit.py, fresh data): 260 accounts (211 confirmed, 156 with delivered kg): stored totals match;
  only expected items (35 tastes won above kg; SWIM3-28BXGY, SWIM3-MGZND6, SWIM3-82UQ5D known). Progress is read
  live from completed orders. Of the 11 delivered, 5 belong to accounts; 6 are guest orders with no account for
  their email (they join automatically if the customer confirms an account with that email).
- Owner: the Orders tab of the FIKA sheet is not to be edited by Claude.

## 22 Dec 2026: Fika inventory, the stock page (owner asked)
- Page (private to the owner): https://claude.ai/artifact/9essoNYKhsQYsRr3ZzU4pS "Fika inventory". It replaces the
  inventory tabs of the FIKA sheet (which is only read, never changed). Page source and data are not in git: the repo is
  public.
- How it counts: the last count of a candy + what came in - what left. Website orders leave the shelf when they are
  packed (`_fika_packed_at`), 100 g a unit; Ready Mix 500 g a bag by the recipe entered in Setup (a guess until then);
  mystery taste 50 g. Owner's rule (22 Dec 2026): ONLY orders marked
  Fulfilled on the WP Admin orders page change any figure (stock, pace, days left, sales, order point); the rest are
  only listed as not fulfilled yet, even when the courier has them. A failed or cancelled order that was packed waits
  for the owner to say where the bag went.
- `wordpress/tools/inventory/`: `engine.js` the maths (the page has the same file inside; tests in `engine.test.js`),
  `sync.js` reads the shop's orders and products (kilograms only, nothing about customers) and prints the documents to
  write, `summary.js` prints a short stock report for the agents.
- Database (the page's own, ArtifactData): `candies/{id}`, `moves/{id}` (kind count | in | out | back), `batches/{id}`,
  `mixes/{product id}` (recipes), `packs/{id}` (packaging), `web/{YYYY-MM}` (orders in grams), `meta/shop`
  (products, when each was off the shop), `meta/settings`, `meta/report` {at, text}: the stock report in words, written
  by every sync, for agents (one ArtifactData get).
- Updates: the scheduled task "Fika inventory sync" runs `sync.js` three times a day; "Update now" on the page starts
  it at once.
- Live connection, installed 22 Dec 2026 with the owner's OK: snippet 356 (`wordpress/snippets/fika-stock-feed.php`,
  matches git, active, in `_active_snippets`), a read-only connector (MCP over HTTP, one tool `stock_feed`) behind a
  secret link. The link is under WooCommerce > Stock link (or GET /wp-json/fika/v1/stock-link as an admin); never print
  or commit it. "Make a new link" there stops the old one. The owner adds it in Claude as a custom connector named
  exactly "Fika shop"; the page then reads orders every minute while it is open, and falls back to the three daily
  updates without it. Checked live: same 206 orders and 37 products as `sync.js`, no customer data, no login = 401,
  wrong key = 404; site check after it: 47 pass, 0 fail.
  The owner added the connector the same evening (no sign-in: the secret is in the link); the page saved the shop's
  orders by itself at 21:55 (`meta/shop` by: live), with two orders marked packed at 21:51.
- The Team Lead (daily) and the monthly CFO report read `meta/report`.
- Agent "Fika Inventory Specialist" (scheduled task, every day 21:08 Beirut; owner's request, 22 Dec 2026). It runs
  `wordpress/tools/inventory/review.js`: compares every order with the shop's raw orders, works out each candy's shelf a
  second way, reads demand per candy, and gives each candy an order point, an order-by date and its part of the next order.
  Its words and the figures go to `meta/review` (Batches screen, "Inventory Specialist") and into `meta/report`, which the
  Team Lead reads. It never changes stock, orders or the shop.
- Demand forecast (22 Dec 2026, owner: base it on all orders; `engine.js` `demand` and `apply`): learns from every order marked
  Fulfilled since 16 August; days holding an unfulfilled order wait until it is fulfilled. Total = average of (a) the rush and
  fade after a batch lands and (b) the recent daily level, both corrected for the share of wanted candies on the shelf. Split =
  each candy's weight against the others on the shelf the same days; Ready Mixes by recipe. Orders of 5 kg or more are spread out.
  Tried on past dates (`selfTest`, run again every day): off by 34% four weeks ahead, the earlier way (average since the batch,
  +10% a month, December x 1.5) by 62% and always too high, so those two assumptions are gone. The split was off by about 19%.
  Order date: first best seller at its order point, or candies making up 15% of sales at theirs, with the longest recent
  delivery time (34 days for batch 3). Every candy has the same 95% reserve. Size: every
  candy on the shelf `cover_days` (90) after landing, plus a reserve. `review.js` checks all orders since August against the shop.
- Order plan (22 Dec 2026, owner: no order yet, learn from this batch first, as few candies as possible may run out): stages
  learning, draft, ready (`R.fc.plan`). Two weeks after the batch lands its sales are read against the forecast made before it
  landed (kept in `meta/review` hist); the plan is ready two days later, or nine days before the order-by date when there is
  time. `D.risk` plays the coming months 300 times (sales, each candy, stock, late batch, 10 to 34 days of delivery) and gives
  each candy's chance of running out and what each week of waiting costs. The agent never orders: the owner decides.

## 23 Dec 2026: "Find my mix" taste quiz, installed OFF (preview link only)
- Owner: put the quiz on the website, not live, viewable through a preview link like Christmas; at the bottom left (the
  help chat is bottom right), opening only when clicked. Snippet 357 "Fika: Find my mix quiz (switched off; preview link
  only)", source wordpress/snippets/fika-quiz.php, built by build-quiz.py from wordpress/snippets/quiz/.
- Private preview: https://swedishfikalb.com/?fika_quiz_preview=4b9e07c6a2 (also shows the help chat, to see both
  corners; ?fika_quiz_preview=off ends it for someone logged in). Active in Code Snippets on purpose: an inactive
  snippet does not run, so no link could work. Customers get nothing: no button, no script, and the quiz's own routes
  answer 401 without the key. Switch: WooCommerce > Fika quiz (option fika_quiz_mode, unset = preview).
- **Goes on with Christmas (owner, 23 Dec 2026):** "activated with the christmas drop, and will not end when the
  christmas event ends, instead similar to the chat bot, itll continue". The first time the Christmas look is switched
  on (option fika_xm_on) the quiz goes on for everyone, once (option fika_quiz_xmas_done), and stays on after Christmas
  is switched off, until changed in WooCommerce > Fika quiz. Same rule as the help chat (fika_help_xmas_start). The
  Christmas preview link alone does not start it. GET /fika/v1/quiz (admin) says "waits for the Christmas look".
- Both previews together, as on the day of the drop:
  https://swedishfikalb.com/?fika_xm_preview=7c2e94b1d8&fika_quiz_preview=4b9e07c6a2 (links keep both keys). The quiz and
  the help chat keep their pink and blue in the Christmas look.
- **Three questions, one tap each (owner, 24 Dec 2026).** Five were "too many for a first time buyer" (23 Dec), then one
  was "definitely not enough and to the customer will look scammy": sweet or sour, then texture, then flavour, with 3-4
  answers each. Five taps from the shop page to a full bag. "I like them all" skips a texture or flavour. Labels
  (gelatin-free on from the start), swaps and the allergy line sit under the mix.
- **What falls where** (quiz/palate.js; an answer shows only while a candy for it is on the shelf). One texture each:
  Soft = Peaches, Tutti Frutti Rings, Lemon Raspberry Skull, Tutti Frutti Sour Melon, Loose Teeth, BUBS ovals, the
  diamond, Cola and Bubblegum Skull. Chewy = Forest Berries, Tutti Frutti Passion, Tutti Frutti Sour, Fruity Lemon Mix
  Skulls, Swedish Fish, Raspberry Salty Licorice Skulls. Sugar-coated = Sugared Strawberries, Sugared Apples, Sour
  Cherries, Watermelon Pacifier, Raspberry Bites, Sour Pineapple, Sour Swedish Fish, the three Fizzy ones. Filled = Red
  Ammo, Rhubarb Bites, Sour Strawberries. Flavours: Berries (with cherry), Peach & apple (with rhubarb, pear), Melon &
  lemon (with pineapple), Tutti frutti (with cola, bubblegum, banana toffee). Our own sorting: the owner has not
  confirmed it yet.
- **What the answers do:** candies with their flavour AND texture lead and get 200 g (up to two), then their flavour, then
  their texture, then what customers pick most. Each candy in the list says why it is there. Asked for both: the last two
  left are one sweet and one sour.
- **How much (owner):** the suggestion is the first 100 g step at least 5% over the average order of the last 30 days (by
  the day it was placed, without delivery; 90 days if fewer than 30 orders), kept between 500 g and 2 kg. It moves with
  the average by itself. A returning customer who orders more is offered 5% over their own average. Under the mix a slider
  and a box to type in (1.2, 1,2, 800 g, 800), 100 g to 3 kg.
- **Smaller = the least sure candy goes first (owner), never at random.** The mix is a ladder, surest candy first
  (ladder() in quiz/mix.js); an amount is always the first steps of it, so sliding back brings the same candies back.
  Bigger: the next surest candies come in, then second scoops. A candy they swap in themselves is the last to go.
- **How sure:** their answers first; between candies that fit equally well, fika_quiz_learn() decides. It works out
  once a day from 180 days of orders: how often a candy is in a bag on days it is on sale, for mixed, only-sweet and
  only-sour bags (free mystery tastes and Ready Mixes left out). Returning customers: loved and often bought come
  first, "Not again" never comes back, at least three new ones where the shelf allows. To see the numbers: GET
  /fika/v1/quiz?learnt=1 (admin). The public data has the scores and the suggested amount, never the average.
- Returning customers: rate the last bag or skip, then the next mix; "Change my taste" is there for who wants it. In the
  preview the bar at the top switches between the two; "made up" is an invented customer, for a visitor without orders.
- "Add mix to bag" fills the shop's own bag (fika_bag_v1) at the shop's prices and within "Max per order"; the bag
  drawer opens. No order is made by the quiz. Nothing goes to Meta from the preview.
- Stock, prices and labels are live. A new candy needs its texture and flavour in quiz/palate.js, its line in
  quiz/mix.js (sweets) and a tray picture in wordpress/quiz-pictures (uploaded as fika-quiz-<product id>.webp, 36 files, ids
  2180-2215 in the media library). When Batch 3 candies go back in stock they join the quiz by themselves.
- 24 Dec: the candy list written into every page (fika_products_json, kept 12 hours) had been put together while a preview
  was open, so the add-to-cart addresses in it held the preview key on customers' pages for a few minutes. Nothing uses
  those addresses and the quiz stayed hidden. The quiz snippet now takes preview keys out of that list.
- Checked: 10,482 mixes at every slider position (280,210): the candy taken out is always the least sure one left; dragging,
  arrow keys, typing, limits, swaps, labels, bag amount and price the same as the button; phone / tablet / computer, live
  preview, Christmas preview. Nobody has tried the returning version logged in as a real customer yet.
- 25 Dec, owner: BUBS Fruity Lemon Mix Skulls (Mini) (product 118) taken off the shop (hidden + out of stock). Checked:
  gone from home, Mix your own (All 16) and Ready Mix; site check OK 48/48. Unpacked open orders holding it: #1847,
  #1850 (100 g each).

## RT export of 26 Dec applied (owner)
- 808 parcels, 750 matched by tracking. Dry run (rt8 plan.py, scratch) then fika_rtd_apply through temporary route 358
  (deleted; route answers 404 after); snippet 94 live = git; each order re-checked against the dry run before it
  changed; all 21 re-read after: match. Note "from the RT export of 26 Dec" (RT time 26 Dec 17:40 Beirut).
- 14 Completed (Delivered): #1835 (was Failed on 14 Dec, delivered after all), #1836-#1846, #1848, #1849. RT step only:
  #1847 collected by pickup; #1850-#1854 at RT warehouse; #1855 parcel created. After: 775 completed, 15 processing,
  33 failed, 15 cancelled. Site check OK 48/48; loyalty audit: stored totals match, only the known items.
- #1835's mystery taste went out with the parcel, but it had been saved again on 14 Dec, so the customer still has it
  for their next order: owner to decide.
- RT cash: #1848 $22.40 vs $27.40; #1850 $30.00 vs $30.20 on the shop (owner: 100 g Lemon Mix Skulls taken off the same day, was $33.00).
  Still at pickup since November: #1725, #1743, #1770, #1788, #1789, #1810. Not in RT: #1777, #1829.
- WhatsApp codes 19-26 Dec: 7 customers asked for a code, all 7 confirmed and each then placed an order. All sends accepted.
- 26 Dec 2026, owner: the quiz is now called "Help me choose" for customers (button, dialog name, Meta content_name); it
  was "Find my mix". The snippet title in WP admin keeps the old name. Version 564ab0fd11, still off.
- 28 Dec 2026, owner: BUBS Cola Skull (124) back on the shop, some still on the shelf (in stock + visible).

## RT export of 28 Dec applied (owner)
- 810 parcels, 752 matched by tracking. Same way as 26 Dec (dry run, then fika_rtd_apply through temporary route 359,
  deleted; route answers 404 after); snippet 94 live = git; all 8 orders re-read after: match. Note "from the RT export
  of 28 Dec" (RT time 28 Dec 23:52 Beirut).
- 4 Completed (Delivered): #1850, #1852, #1853, #1854. RT step only: #1851 return to warehouse (customer did not answer
  the driver; stays Processing), #1855 and #1856 collected by pickup, #1857 parcel created. After: 779 completed,
  13 processing, 33 failed, 15 cancelled. Site check OK 48/48; loyalty audit: only the known items.
- RT cash: #1850 $30.00 vs $30.20 on the shop (known). Not in RT: #1777, #1829.

## RT export of 30 Dec applied (owner, file of 00:27 Beirut)
- 812 parcels, 754 matched by tracking. Same way as 28 Dec (temporary snippet 373, deleted; route 404 after); snippet 94
  live = git; all 7 orders re-read after: match. Note "from the RT export of 30 Dec".
- #1851 Completed (Delivered). #1770 Failed (return received by merchant). RT step only: #1855 to #1859 at RT warehouse.
  After: 780 completed, 13 processing, 34 failed, 15 cancelled. Site check 69 pass, 0 fail, 0 warn; loyalty audit: only the known items.
- Club: the live shop's own totals (fika_swim_totals) for all 270 members equal a recount from the orders. Nothing to
  update by hand: the lane counts Completed orders by itself.
- Follow-up page: every "Just delivered" card now also says how many days ago the order arrived (counts up by itself).
- Still at pickup: #1725, #1743, #1788, #1789, #1810 (since November), #1847 (order of 21 Dec). Not in RT: #1777, #1829.

## Follow-up app (29 Dec 2026, owner)
- Private page "Fika follow-up" (Artifact https://claude.ai/artifact/NUVezAgBaXUpTS8drw2euN, owner-only database): customers
  to ask about the candies 2 to 5 days after delivery, by WhatsApp, by hand. Nothing is sent automatically; separate
  from the shop's emails. Tabs: To message, Coming up, Waiting, Feedback, Passed.
- wordpress/tools/followup/sync.js (read-only) builds the document feed/current (orders delivered in the last 14 days;
  names and phones, never in git). The owner's answers are in logs/<order id>, the message in settings/message: the
  sync never touches those. A scheduled task runs it every morning; **run it also right after every RT export is applied**.
- Delivery day: RT's live updates stopped on 5 Nov, so it is the order day + 3, kept between the last RT list that said
  not delivered and the list that said Delivered; the owner can correct it on the card. RT lists must come at least
  every 2 days for the window to work.
- **After every RT export: add its time to wordpress/tools/followup/rt-lists.json** (Beirut time, also when nothing
  changed), commit and push, then run sync.js and save feed/current
  and feed/once. The owner sends the list daily; the scheduled task "Fika RT list reminder" (20:37 Beirut) runs rt-due.js and reminds the owner only when that day's list is missing.

### Merged with the call list (29 Dec 2026, owner)
- "Fika follow-up" now has two parts, each with its own page, colour and three steps, and a Today page showing both:
  **Just delivered** (pink; feedback on the candies, days 2 to 5; To message, Waiting, Answers) and **Didn't come back**
  (blue; ordered once, 30 days ago or more, a call to find out why; To call, Try again, Answers).
- The former artifact "Fika call list" (https://claude.ai/artifact/W63CVNKkhhpmPYYtQmayxR) only links there now. Its 17
  call notes were copied unchanged to calls/<first order id>; its own database is kept as it was.
- sync.js writes a second document, feed/once: everyone who ordered on one single day, and everyone who came back. One
  person = orders sharing a phone, an e-mail or a customer account; only Completed and Processing count. The page itself
  decides who is due (30 days, not delivered yet, called, call-back day), so the list needs no hand work.
- calls/<id>: s (talked, none, back, asked, stop, bad), on (day), cb (call-back day), tried (days without an answer),
  why, how, think, after, note, who. logs/<id> as before, plus s "stop". "Don't contact again" and "Wrong number" in
  either part count in both (same phone number). settings/message and settings/call hold the two texts.
- Known from the first run: 3 people did order again, but that second parcel came back undelivered (first
  orders #1139, #1234, #1263); they come first in To call.
- 29 Dec, owner: "Member" next to everyone with a Fika Club account (mb: 1 in both documents). The account is on one of
  their orders, or has the same e-mail or phone (they ordered as a guest). sync.js reads the customer accounts for this.
- 29 Dec, owner: new feedback message (holiday wish drops out after 31 Dec 2026 by itself); "What they said" box at the top
  of each person in Just delivered (logs/<id>.note). "Add screenshots": the page asks Claude (sample capability, images) for
  the key points of a chat and adds them to the note in either part, plus how it was, candies or reasons when clearly said;
  Undo; the pictures are not stored. It uses the owner's own Claude plan.

## The theme's header on the home page, 29 Dec 2026 (owner: "We can not have instances like this happening")

- Seen: a white strip with a second plain "Fika" and the theme's icons behind our header, and the theme's footer under
  ours, on the home page (and /faq/, which only leads there), from 05:43 to 21:50 Beirut time. The bag, the checkout and
  orders were not touched.
- Why: Hostinger's theme (hostinger-ai-theme 2.1.12, includes/Builder/TemplatePartVisibility.php) hides its own header and
  footer on our pages except when wp_is_json_request() is true: a request with application/json, activity+json, ld+json or
  json+oembed in Accept or Content-Type. At 05:43:03 something from outside asked for the home page that way, just when
  LiteSpeed held no copy, and that copy was kept for everyone (a page may be kept for 7 days). Reproduced on throwaway
  addresses (?t=...): of 26 kinds of request only the JSON ones did it. Who asked is not known (no visit log here).
- Fixed for good in fika-cache.php (snippet 55), four layers: (1) the theme's header and footer template parts are never
  printed on the shop (pre_render_block at 999: WordPress's own filter at 10 gives back null); (2) a page asked for as JSON
  is never kept, and who asked is noted; (3) at shutdown -5, just before LiteSpeed decides, a page that is cut off, shows
  the theme's parts or WooCommerce's catalogue, or lacks our header or footer is not kept, nor any error page, nor "page
  not found" at one of our own addresses; (4) every hour, with fika_guard_hourly, the shop opens its own pages as a
  visitor: a fault clears the page cache, two minutes later it looks again, and emails the admin address if it is still
  there. Status: GET /wp-json/fika/v1/pages (?look=1), guard log: GET /fika/v1/guard.
- A new page of our own goes into fika_pages() in fika-cache.php and into the page list of tools/site-check.js.
- The nightly check said OK on the 29th: it ran at 00:07, before it began, and did not look for this. It now does, on every
  page: only Fika's own headers and footers, one of each, our header right under the strip, nothing over the top picture,
  the strip's text runs; a page asked for as JSON on a throwaway address stays right for the next visitor; the shop's own
  hourly look; a warning if the shop had to stop or clear a page in the last day. Proved with the faulty copy of 05:43 and
  with pages broken on purpose. The parts run at the same time: about 60 seconds instead of 110.
- Checked after it: every page on phone and computer by eye (home, Mix your own, Ready Mix, About us, page not found, log in,
  lost password, signed-in account, bag, checkout), all addresses that lead elsewhere, site check 69 pass, 0 fail, 0 warn.
  No order placed, no email sent; the test customers and temporary snippets are deleted.
- For a test browser: the pointer starts at 0,0, on the strip, which pauses its text; move the mouse away first.

## Everyday gift card, 29 Dec 2026 (owner: "create a normal, nonchristma version of it"): INACTIVE since 30 Dec 2026

- Snippet 371, fika-gift-cards.php, built by snippets/build-gift-cards.py from snippets/gift-cards/ (edit there, never the
  built file). It now holds everything a gift card does, all year. The Christmas snippet (346) keeps only its own look,
  its own email and the buyer's free delivery from $50 until 31 January.
- **The snippet is OFF** (see "Gift card: switched off" below), so nothing in this section runs now, the private link included.
- **Hidden, once the snippet is active:** /gift-cards/ is "page not found" for customers, no link in the menu or the footer. Look at it with
  /gift-cards/?fika_gc_preview=9d3f61b2ae ; its pay page with samples: add &pay=sample&as=wait|told|paid|off
  (&send=me&amount=50). Switch: WooCommerce > Fika gift cards > "Switch on for everyone". Only after the owner's yes.
- How it goes: amount $5 to $250, who for, a few words, "To them" or "To me" > checkout (Whish only, no address; the heading
  says "Your name") > order on hold, the page and an email show the Whish number, the amount and what to write in the note >
  the buyer presses "I have sent it" (the owner gets an email) > the owner looks in Whish and presses "Payment arrived" in
  WooCommerce > Fika gift cards > the card is made and emailed, once; the order completes itself. No payment in 24 hours:
  cancelled, unless the buyer said it was sent. A card is valid 3 months and pays for candy and delivery, in one order or
  several. Blue under $50, pink from $50, gold from $100.
- A gift card is always an order of its own, never in one bag with candy (candy is still paid in cash). It weighs nothing
  for the Club, no code works on it, Meta counts it once it is paid.
- Money: a card sold is owed in candy, not earned: the admin page shows "Still owed in candy". An order paid in full by a
  card goes to RT with nothing to collect, so RT's delivery fee is paid by the shop.
- Emails (all in the "Fika Win-back Email" artifact, group "Gift card, everyday look"): One step left, Paid thank you, Your
  order was cancelled, the card itself (to them or to the buyer), and two to the owner. "One step left" and "cancelled" are
  switched off in WooCommerce for candy orders, so the snippet sends them for gift cards only. Each goes out once per
  order, marked before it is sent. Preview route (sends nothing): GET /fika/v1/giftcard-email?mail=hold|confirmed|cancelled|
  card|new|told&send=mail|me&amount=25 (&xmas=1 for the Christmas card).
- Faults found by testing and fixed before it went up: the note on a used card lost its first digits ("$6.60" became
  ".60"); an order paid in full by a card went straight to "completed" (WooCommerce does that to $0 cash orders), so it
  would never have been packed; the "how to pay" email was off on the live shop.
- Tested on the local copy: buying, paying, spending on several orders, cancelling, refunds, two people using one card at
  the same moment, rewards and codes beside a card, expiry, the app's feed, phone and computer. On the live shop: page,
  pay page, checkout with a card in the bag (no order placed), customers see nothing. Site check 69 pass, 0 fail, 0 warn.
- Before it is switched on: one real $5 card paid with Whish, emailed and spent (tell the owner first). At the switch: add
  /gift-cards/ to fika_pages() in fika-cache.php and to the page list of tools/site-check.js; look that the money sync
  takes Whish orders; the app's Gift cards tab in this look. Small, later: the "Order confirmed" popup says "cash on
  delivery $0.00" when a card paid for everything.
- For tests: Hostinger's CDN answers a burst from one address (several pages opened in the same second) with 403 "Checking
  your browser" for a few files; at a visitor's pace nothing is refused. Open live pages one after the other for pictures.

### Gift card: the live test order (29 Dec 2026, 23:51 Beirut, owner said yes)

- One $5 gift card bought on the live shop as a buyer on a phone (hidden preview), buyer an @example.com address, card to
  hello@swedishfikalb.com. A temporary snippet sent the emails for that one test address to hello@ and ran the same code as
  the button "Payment arrived". No money moved.
- Right: checkout asks only for email, phone and name; the order is numbered TEST-2274 (the real order numbers are not used
  up); Whish page; "I have sent it"; "Payment arrived" makes the card once (valid until 29 March 2027), emails it once and
  closes the order; nothing to RT, no "how was it?" email, no purchase to Meta. Five emails arrived in hello@, each once: new
  gift card order, One step left, Whish payment sent, the card, Paid thank you. The code took $5 off a $14 Ready Mix at
  checkout (no order placed).
- Found and fixed: the first press on "I have sent it" never reached the shop, most likely the host's robot check on the test
  browser. A request refused that way (403 with a web page) is now sent again by the page, twice at most, and the button says
  "One moment" while it works (it takes about 5 seconds: the shop writes to the owner first). Local test gcretry: 7 checks.
- Deleted afterwards: order, card, its 24-hour job, two saved test bags, the options fika_gc_sold and fika_gc_seen (the first
  one changes the wording at checkout to "Gift card or code" for everyone, so it must not stay behind before the start), the
  temporary snippet. Orders, coupons, order counter and product sales are the same as before.
- site-check.js: when the host's robot check refuses a script or a style, the page is loaded once more and judged on that
  load (refused every time still fails). One run at 21:56 UTC had failed for that reason only.

### Gift card: switched off until the owner says so (30 Dec 2026, 00:20 Beirut)

- Owner: "keep it as an inactive snippet, and i will let you know when to activate it." Snippet 371 is inactive and named
  "Fika: gift cards (OFF, activate only when the owner says so)"; code live == git; 371 taken out of `_active_snippets`.
  /gift-cards/ is "page not found", with the private link too; the Whish payment method, the admin page and
  /fika/v1/app/season are gone with it (only the unreleased iPhone app reads that route). Nothing else needs the snippet:
  the Christmas snippet asks first whether its functions exist. Site check after it: 69 pass, 0 fail, 0 warn.
- Saving new code to 371 must leave it inactive. To switch on, only at the owner's word: activate 371, put it back in
  `_active_snippets`, then "Switch on for everyone" and the list "Before it is switched on" above, then the site check.

### Paying a gift card with Whish in one go (looked up 30 Dec 2026, nothing built)

- Owner asks: can the buyer land in Whish with the number and the amount filled in, so only "send" is left?
- **Whish Pay** is Whish's own checkout for websites (whish.money/faq-new, whish.money/whish-app: Shopify, WordPress and custom
  websites). The shop asks Whish for a payment of the exact amount and gets a link; the buyer sees the amount and the shop
  already filled in, types their own Whish number and the code the Whish app shows them (Whish's Shopify listing). Whish then
  tells the shop it is paid, so nobody has to press "Payment arrived".
- Whish's app opens links under whish.money/app/pay/ by itself (whish.money/.well-known/apple-app-site-association). Whether
  the payment link of Whish Pay is one of those: to be seen with the test account.
- Needs a Whish corporate account: any registered company, applied for in the Whish app, 3 to 5 working days once the papers
  are in; a personal account can be turned into one. Holds up to $30,000 (personal $3,000). Whish then gives three
  details: channel, secret, website URL. **The secret is typed by the owner into a WordPress settings field, never in chat or git.**
- Cost: 1% for own websites according to leb.business (June 2026); Whish's fee page no longer names the rate, so ask.
- Technical, from an unofficial package (github.com/Mohammad-AlBaker-Zaytoun/whish-pay), to be checked against Whish's own
  papers: POST https://whish.money/itel-service/api/payment/whish (test: lb.sandbox.whish.money) with the headers channel,
  secret, websiteurl and amount, currency, invoice, externalId, success/failure callback and redirect addresses; answer
  data.collectUrl. POST /payment/collect/status with currency and externalId says success. Always ask the status, never
  trust the return address; make the card once per externalId.
- For a normal Whish number: no link with number and amount filled in is published anywhere I looked. The app has a "Whish Me"
  QR code (sends to that wallet) and a "payment link" that the payer pays by bank card (3%, made by hand each time). If the QR
  code turns out to hold a link, a button could open it: that needs a picture of the owner's code.

### 31 Dec 2026: the team works in the "Fika office" page

- Owner: every operative is also an improvement agent (what works, what does not, ideas, questions) and reports to the Team Lead;
  the Team Lead brings the key points; the CFO makes a PDF at the beginning of every month; all of it is found only in the
  private page "Fika office" (https://claude.ai/artifact/DAt91jZ1MyFf9QoSgTNiuL). The page's source is not in this repo.
- Its database: `reports/<agent>-<weekday>-<hour>` (each shift), `notebook/<agent>` (works, fails, ideas, questions, agreed),
  `briefs/<date>` (Team Lead, 8:30), `library/<id>` + `files/<id>` (CFO report, money review, with the PDF), and written by the
  owner on the page: `answers/<agent>` (yes, not now, own words, by id) and `asks/<time>` (notes to the Team Lead).
- **"Do the approved ideas"** (the owner says it in the main Fika chat): read `answers/*`, take every item with say "yes", by
  "claude" and no `done`, do it under the rules in CLAUDE.md, then add `done: "<what was done, one sentence>"` to that item.
- `wordpress/tools/office/report.js <report.json> --out <folder> --id <id>` checks the lengths (the owner wants brevity), makes the
  A4 PDF (at most 2 pages) and the two documents for the page. Figures never go into this public repo: the CFO report is no
  longer committed to `wordpress/reports/cfo/`.
- **Who does what since 31 Dec (owner):** Rami (Bookkeeper) keeps the nightly money sync and also does the whole money review on
  the 1st and 15th ("Fika money review", trig_01SvFgMoHGDWSQgC3Sbw4RBu): one person, two tasks, one notebook, all under the key
  `money-sync`. Freja is now the Accountant ("Fika invoices", trig_01HDh4ELYh2e3Vj9qzU2a1jM, every day at 8:11 Beirut, key
  `invoices`). The page knows a second task as `more` in its staff list.

### 31 Dec 2026: an invoice for every fulfilled order, made by Freja every morning

- Owner: one invoice in the existing template for **every order marked Fulfilled in WP (status completed), starting with #1812,
  the first order of December**. Nothing before 1 December. Orders that are not fulfilled yet get theirs once they are.
- `python3 wordpress/tools/invoices/office.py --office <db_list of "invoices", as_file> --work <folder outside git>` reads the
  orders, makes the new invoices with the next numbers, checks every page (layout, totals), and writes `<work>/calls.json`: the
  database writes in order. Running it again changes nothing ("Nothing to save"). An order the template cannot print exactly
  (gift card lines, odd prices, refunds, totals that do not add up) is held and listed with the reason. Options for the owner's
  wishes: `--hold`, `--free`, `--name`, `--no-email`, `--redo`. First run only: `--from`, `--first`, `--own`.
- Office database, written only by Freja: `invoices/index` (next number, held orders, private rules), `invoices/<YYYY-MM>` (one row
  per invoice), `files/inv-<number>-<stamp>` (each PDF), `files/invoices-<YYYY-MM>-<stamp>-<part>` (the month as one PDF, in parts).
  Customer names, invoices and the rules for whom not to invoice never go into this public repo. The page does not keep them on
  the device either.
- Numbers (owner, 31 Dec: "start with invoice number 792"): #1812 is **INV-0792**, the first set runs to INV-0832, 8 orders were not
  fulfilled yet. The older set of 2 Dec in the owner's Drive (INV-0001 to INV-0801, orders up to #1818) is untouched, so INV-0792 to
  INV-0801 exist in both sets for different orders. To number again, only when the owner asks: `office.py ... --renumber <n>`.
- Still for the owner to confirm: commercial register no. and tax no. on the invoices against the company papers.
- Space: about 4.6 MB for a December-size month, 100 MB in all. If it gets tight, drop the single PDFs of old months and keep the
  month PDF (not built).

## 2 Jan 2027: customers could not always order (owner: "make sure the entire operation is fully functional")
- A customer's order never arrived (bag saved at the checkout at 14:06, no order, no email); order placed by hand (#1863).
- **Found 1:** a tap on Place order right after the last field was lost. Leaving the field makes WooCommerce save the
  address and switch the button off for a moment, between press and release: no click, no message. Reproduced live on a
  phone size, every time unless one waits about 5 s. Most likely cause of the lost order (not provable afterwards).
- **Found 2:** a saved bag holding a Ready Mix that no longer exists made Checkout fail for good ("Sorry, we could not open
  the checkout"). parts/mix.html (pattern 241): a line that cannot be bought is taken out with a message, the rest goes on.
- **Found 3:** the host refuses single requests now and then (403 with a web page), seen in several test visits today.
- New snippet 375 "no order gets lost" (fika-order-safe.php): keeps the tap; sends refused requests again (3 times, never
  an order the shop may already have); asks again for refused styles and pictures; a note with the WhatsApp number when
  an order really fails; log at GET /fika/v1/trouble; email to the order address when someone pressed Place order and has
  no order 20 minutes later, and when an order is not at RT after 45 minutes (one email each). Arabic digits in the phone work.
- Tests: local shop 11 situations (refused twice / always, answer lost, connection lost, page open too long, ...), one
  order each; live 8 situations with the order stopped in the browser; one real test order, deleted.
- site-check.js: one quick press sends one order; every order of the last 4 days is at RT; failed orders are reported.
