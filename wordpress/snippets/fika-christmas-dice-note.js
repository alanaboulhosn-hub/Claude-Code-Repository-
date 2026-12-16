/* ---------- Christmas dice: the notes before ordering (fika-christmas-dice.php) ----------
   A line with two small 3D dice on the home page and shop page headers, in the bag (above Checkout) and at the
   checkout (above the delivery date and Place order), so shoppers know the roll is coming. Not for a bag of gift
   cards only (nothing to make free). */
(function () {
	var C = window.FIKA_DICE || {};
	var cap = C.cap || '$30', sum = C.sum || 6;
	var PIPS = { 1: [4], 2: [0, 8], 3: [0, 4, 8], 4: [0, 2, 6, 8], 5: [0, 2, 4, 6, 8], 6: [0, 2, 3, 5, 6, 8] };
	function face(v) {
		var h = '<b class="f' + v + '">';
		for (var i = 0; i < 9; i++) { h += PIPS[v].indexOf(i) > -1 ? '<i></i>' : '<u></u>'; }
		return h + '</b>';
	}
	function die(kind) { return '<span class="xm-die xm-die-' + kind + '">' + [1, 2, 3, 4, 5, 6].map(face).join('') + '<em></em><em></em><em></em></span>'; }
	function pair() { return '<span class="xm-dice2" aria-hidden="true">' + die('snow') + die('berry') + '</span>'; }
	function safe(f) { try { f(); } catch (e) { if (window.console) { console.warn('fika dice:', e); } } }

	// the home page and shop page headers: under the countdown (or the words)
	safe(function () {
		document.querySelectorAll('.fika-hero').forEach(function (h) {
			var content = h.querySelector('.fika-content') || h.querySelector('.fsh-in');
			if (!content || content.querySelector('.xm-dice-pill')) { return; }
			var shop = h.classList.contains('fika-shop-hero');
			var a = document.createElement(shop ? 'div' : 'a');
			a.className = 'xm-dice-pill';
			if (!shop) { a.href = '/mix-your-own/'; }
			a.innerHTML = pair() + '<span><b>Christmas dice:</b> roll a total of ' + sum + ' after you order, and your candy is free</span>';
			var at = content.querySelector('.xm-count') || content.querySelector('.fika-text, .fsh-text');
			if (at && at.parentNode) { at.parentNode.insertBefore(a, at.nextSibling); } else { content.appendChild(a); }
		});
	});

	function note(id, cls, html) {
		var n = document.createElement('div');
		n.id = id; n.className = 'xm-dice-note ' + cls;
		n.innerHTML = pair() + '<div>' + html + '</div>';
		return n;
	}
	// the bag (Mix your own, Ready Mix): just above Checkout
	safe(function () {
		var goBtn = document.getElementById('mxGo');
		if (!goBtn || document.getElementById('xmDiceBag')) { return; }
		goBtn.parentNode.insertBefore(note('xmDiceBag', 'is-bag', '<b>Christmas dice</b><span>After you order, you roll two dice. A total of ' + sum + ' makes your candy free, up to ' + cap + '.</span>'), goBtn);
	});

	// the checkout: above the delivery date and the Place order button (the checkout draws itself and redraws)
	function checkout() {
		if (document.body.classList.contains('xm-gc-only')) {
			var gone = document.getElementById('xmDiceCo'); if (gone) { gone.remove(); }
			return;
		}
		var row = document.querySelector('.wc-block-checkout__actions_row');
		if (!row) { return; }
		var eta = document.getElementById('fika-eta'), before = eta && eta.parentNode === row.parentNode ? eta : row;
		var n = document.getElementById('xmDiceCo');
		if (n && n.nextElementSibling === before) { return; }
		if (!n) { n = note('xmDiceCo', 'is-co', '<b>Christmas dice</b><span>After you place your order, you roll two dice. If they add up to ' + sum + ', your candy is free, up to ' + cap + '. Delivery is paid as usual.</span>'); }
		before.parentNode.insertBefore(n, before);
	}
	if (document.querySelector('.wc-block-checkout, .woocommerce-checkout')) {
		var t = null;
		safe(checkout);
		new MutationObserver(function () { clearTimeout(t); t = setTimeout(function () { safe(checkout); }, 140); }).observe(document.body, { childList: true, subtree: true });
	}
})();
