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
