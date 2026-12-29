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
