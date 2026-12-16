/* Fika Christmas: decorations only (snow, fairy lights, Santa hats, a gift card, a snowy village).
   Needs body.fika-xm. Every part is optional: if one fails, the page and the rest carry on. */
(function () {
	var b = document.body;
	if (!b || !b.classList.contains('fika-xm')) { return; }
	var reduce = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
	var small = window.matchMedia ? window.matchMedia('(max-width: 760px)').matches : false;
	function safe(f) { try { f(); } catch (e) { if (window.console) { console.warn('fika christmas:', e); } } }
	function div(cls, html) { var d = document.createElement('div'); d.className = cls; if (html) { d.innerHTML = html; } return d; }
	// stretch a part to the full width of the page, whatever column it sits in
	var bleeds = [];
	function bleed(el) {
		bleeds.push(el);
		fit(el);
	}
	function fit(el) {
		el.style.marginLeft = '0px'; el.style.marginRight = '0px'; el.style.width = 'auto'; el.style.maxWidth = 'none';
		var W = document.documentElement.clientWidth, r = el.getBoundingClientRect();
		el.style.width = W + 'px';
		el.style.marginLeft = (-r.left) + 'px';
		el.style.marginRight = '0px';
	}
	var bt;
	window.addEventListener('resize', function () { clearTimeout(bt); bt = setTimeout(function () { bleeds.forEach(fit); }, 120); });
	window.addEventListener('load', function () { bleeds.forEach(fit); });

	// today in Beirut
	var today = (function () {
		try {
			var p = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Beirut', year: 'numeric', month: 'numeric', day: 'numeric' }).formatToParts(new Date()), o = {};
			p.forEach(function (x) { o[x.type] = +x.value; });
			return { y: o.year, m: o.month, d: o.day };
		} catch (e) { var n = new Date(); return { y: n.getFullYear(), m: n.getMonth() + 1, d: n.getDate() }; }
	})();
	var home = b.classList.contains('home') || location.pathname === '/';

	/* ---------- little drawings ---------- */
	var HOLLY = '<svg class="xm-sprig" viewBox="0 0 40 28" aria-hidden="true"><path d="M20 15C14 4 4 6 1 10c4 0 5 3 4 5 3-1 5 1 5 4 2-2 5-2 6 0 1-2 3-3 4-4z" fill="#1d5a42"/>' +
		'<path d="M20 15c6-11 16-9 19-5-4 0-5 3-4 5-3-1-5 1-5 4-2-2-5-2-6 0-1-2-3-3-4-4z" fill="#2b7456"/>' +
		'<path d="M20 15C14 6 8 8 5 11M20 15c6-9 12-7 15-4" fill="none" stroke="#123d2c" stroke-width="1" opacity=".5"/>' +
		'<circle cx="17" cy="18" r="4" fill="#c42634"/><circle cx="23.5" cy="18.5" r="4" fill="#b3202c"/><circle cx="20" cy="13" r="4" fill="#d02f3c"/>' +
		'<circle cx="18.6" cy="11.8" r="1.2" fill="#fff" opacity=".7"/></svg>';
	var HAT = '<svg class="xm-hat" viewBox="0 0 64 54" aria-hidden="true"><path d="M8 40C14 18 30 6 48 6c7 0 12 4 13 10-9-1-16 4-20 18z" fill="#c4202e"/>' +
		'<path d="M8 40C14 18 30 6 48 6c-12 4-22 16-26 32z" fill="#e0353f" opacity=".55"/>' +
		'<rect x="3" y="34" width="44" height="14" rx="7" fill="#fffaf3"/><circle cx="58" cy="18" r="6.5" fill="#fffaf3"/></svg>';
	var BOW = '<svg class="bow" viewBox="0 0 60 38" aria-hidden="true"><path d="M30 19C22 4 6 2 5 12c-1 9 13 10 25 7z" fill="#d6a03e" stroke="#8c6420" stroke-width="2"/>' +
		'<path d="M30 19c8-15 24-17 25-7 1 9-13 10-25 7z" fill="#d6a03e" stroke="#8c6420" stroke-width="2"/><circle cx="30" cy="19" r="5.5" fill="#f4d892" stroke="#8c6420" stroke-width="1.6"/></svg>';
	var STAR = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1.8l2.9 6.6 7.2.7-5.4 4.8 1.6 7.1L12 17.3 5.7 21l1.6-7.1L1.9 9.1l7.2-.7z" fill="currentColor"/></svg>';
	var ICON = {
		candle: '<rect x="20" y="22" width="8" height="20" rx="2" fill="#b3202c"/><path d="M24 8c4 5 4 9 0 12-4-3-4-7 0-12z" fill="#f2b33d"/><path d="M24 12c2 3 2 5 0 7-2-2-2-4 0-7z" fill="#fff1c1"/><rect x="16" y="41" width="16" height="3" rx="1.5" fill="#a3773f"/>',
		star: '<path d="M24 5l5.5 12.4 13.5 1.3-10.2 9 3 13.3L24 34.2 12.2 41l3-13.3L5 18.7l13.5-1.3z" fill="#d6a03e"/>',
		heart: '<path d="M24 41C10 31 5 24 5 17c0-6 5-10 10-10 4 0 7 2 9 6 2-4 5-6 9-6 5 0 10 4 10 10 0 7-5 14-19 24z" fill="#b3202c"/><path d="M12 15c1-3 3-4 5-4" stroke="#fff" stroke-width="2" stroke-linecap="round" opacity=".6"/>',
		tree: '<path d="M24 6l9 12h-5l9 11h-6l9 11H8l9-11h-6l9-11h-5z" fill="#1d5a42"/><rect x="21" y="40" width="6" height="5" fill="#7a4e2a"/><circle cx="19" cy="24" r="2" fill="#b3202c"/><circle cx="29" cy="31" r="2" fill="#d6a03e"/><circle cx="21" cy="35" r="2" fill="#b3202c"/><path d="M24 2l1.3 3 3.2.3-2.4 2.1.7 3.1L24 8.9l-2.8 1.6.7-3.1-2.4-2.1 3.2-.3z" fill="#d6a03e"/>',
		bell: '<path d="M24 7c-7 0-11 6-11 13 0 8-3 11-5 13h32c-2-2-5-5-5-13 0-7-4-13-11-13z" fill="#d6a03e"/><circle cx="24" cy="37" r="4" fill="#a3773f"/><path d="M18 33h12" stroke="#a3773f" stroke-width="2"/><path d="M20 5c1-2 7-2 8 0" stroke="#b3202c" stroke-width="3" fill="none" stroke-linecap="round"/>',
		gift: '<rect x="8" y="18" width="32" height="24" rx="3" fill="#b3202c"/><rect x="6" y="13" width="36" height="8" rx="2" fill="#c42634"/><rect x="21" y="13" width="6" height="29" fill="#d6a03e"/><path d="M24 13c-4-7-12-7-11-2 1 3 7 3 11 2zM24 13c4-7 12-7 11-2-1 3-7 3-11 2z" fill="none" stroke="#d6a03e" stroke-width="2.4"/>',
		flake: '<g fill="none" stroke="#5c8fb0" stroke-width="2.4" stroke-linecap="round"><path d="M24 5v38M7.5 14.5l33 19M7.5 33.5l33-19"/><path d="M19 9l5 5 5-5M19 39l5-5 5 5M7 19.5l6.8-1.8L12 11M41 28.5l-6.8 1.8L36 37M7 28.5l6.8 1.8L12 37M41 19.5l-6.8-1.8L36 11"/></g>',
		cup: '<path d="M10 18h24v12c0 7-5 12-12 12s-12-5-12-12z" fill="#b3202c"/><path d="M34 21h3c4 0 4 9 0 9h-3" fill="none" stroke="#b3202c" stroke-width="3"/><path d="M16 14c-2-3 2-4 0-8M22 14c-2-3 2-4 0-8M28 14c-2-3 2-4 0-8" stroke="#a3773f" stroke-width="2" fill="none" stroke-linecap="round"/><rect x="10" y="21" width="24" height="3" fill="#fff" opacity=".35"/>',
		ginger: '<circle cx="24" cy="12" r="7" fill="#b9793f"/><path d="M14 22h20l6 6-3 3-5-4v8l5 9-4 2-9-8-9 8-4-2 5-9v-8l-5 4-3-3z" fill="#b9793f"/><circle cx="21.5" cy="11" r="1.2" fill="#fff"/><circle cx="26.5" cy="11" r="1.2" fill="#fff"/><path d="M21 14.5c2 1.5 4 1.5 6 0" stroke="#fff" stroke-width="1.3" fill="none" stroke-linecap="round"/><circle cx="24" cy="25" r="1.6" fill="#b3202c"/><circle cx="24" cy="30" r="1.6" fill="#1d5a42"/>',
		goat: '<path d="M12 22c0-5 4-8 9-8h11l4-6 2 1-2 6 4 3-2 3h-4v14h-3V27H19v8h-3V25c-2 0-4-1-4-3z" fill="#d9b36a"/><path d="M33 8c-3-1-5 1-4 4M37 8c3-2 6 0 5 3" stroke="#a3773f" stroke-width="2" fill="none"/><path d="M15 21h20" stroke="#b3202c" stroke-width="2.4"/><path d="M15 25h18" stroke="#b3202c" stroke-width="2.4"/>',
		crown: '<rect x="9" y="30" width="30" height="7" rx="3.5" fill="#2b7456"/><circle cx="12" cy="31" r="2" fill="#b3202c"/><circle cx="36" cy="31" r="2" fill="#b3202c"/><rect x="13" y="18" width="4" height="12" rx="1" fill="#fffaf3"/><rect x="22" y="16" width="4" height="14" rx="1" fill="#fffaf3"/><rect x="31" y="18" width="4" height="12" rx="1" fill="#fffaf3"/><path d="M15 10c2 3 2 5 0 7-2-2-2-4 0-7zM24 8c2 3 2 5 0 7-2-2-2-4 0-7zM33 10c2 3 2 5 0 7-2-2-2-4 0-7z" fill="#f2b33d"/>',
		moon: '<path d="M30 6a18 18 0 1 0 12 30A15 15 0 0 1 30 6z" fill="#d6a03e"/><circle cx="12" cy="12" r="1.6" fill="#d6a03e"/><circle cx="40" cy="10" r="1.2" fill="#d6a03e"/>',
		candy: '<path d="M30 40V17a6 6 0 0 0-12 0" fill="none" stroke="#fffaf3" stroke-width="7" stroke-linecap="round"/><path d="M30 40V17a6 6 0 0 0-12 0" fill="none" stroke="#b3202c" stroke-width="7" stroke-linecap="round" stroke-dasharray="4 5"/>',
		bun: '<path d="M10 30c0-10 8-14 14-14s14 4 14 14c-3 6-25 6-28 0z" fill="#e8a93a"/><path d="M16 24c3-5 10-6 14-2M18 31c4 2 10 2 14-1" stroke="#c2801c" stroke-width="2" fill="none" stroke-linecap="round"/><circle cx="17" cy="23" r="2" fill="#5a2a12"/><circle cx="31" cy="29" r="2" fill="#5a2a12"/>',
		house: '<path d="M8 24l16-14 16 14v18H8z" fill="#b3202c"/><path d="M5 25l19-17 19 17" fill="none" stroke="#fffaf3" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/><rect x="14" y="28" width="7" height="7" fill="#f4d892"/><rect x="27" y="28" width="7" height="14" fill="#7a2a1e"/>'
	};
	function icon(k) { return '<svg viewBox="0 0 48 48" aria-hidden="true">' + ICON[k] + '</svg>'; }

	/* ---------- a gentle snowfall on a canvas (paused when off screen or the tab is hidden) ---------- */
	function snow(host, opt) {
		opt = opt || {};
		var c = document.createElement('canvas');
		c.className = 'xm-snow';
		c.setAttribute('aria-hidden', 'true');
		host.appendChild(c);
		var ctx = c.getContext('2d'), W = 0, H = 0, dpr = Math.min(window.devicePixelRatio || 1, 2), flakes = [], on = false, raf = 0;
		var density = opt.density || (small ? 0.00009 : 0.00007), tint = opt.tint || '255,255,255';
		function size() {
			var r = host.getBoundingClientRect();
			W = Math.max(1, r.width); H = Math.max(1, r.height);
			c.width = Math.round(W * dpr); c.height = Math.round(H * dpr);
			ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
			var n = Math.min(opt.max || 120, Math.round(W * H * density));
			while (flakes.length < n) { flakes.push(make(true)); }
			flakes.length = n;
			if (reduce) { draw(); }
		}
		function make(any) {
			var r = Math.random() * (opt.big || 2.6) + 0.9;
			return { x: Math.random() * W, y: any ? Math.random() * H : -6, r: r, v: 0.25 + r * 0.14 + Math.random() * 0.25, w: Math.random() * Math.PI * 2, a: 0.75 + Math.random() * 0.25, rot: Math.random() * Math.PI, spin: (Math.random() - 0.5) * 0.02 };
		}
		function draw() {
			ctx.clearRect(0, 0, W, H);
			for (var i = 0; i < flakes.length; i++) {
				var f = flakes[i];
				if (opt.crystal && f.r > 2.6) {
					// a real six-armed snowflake, with a soft blue-grey edge so it shows on the pale photos
					var L = f.r * 1.9;
					ctx.save(); ctx.translate(f.x, f.y); ctx.rotate(f.rot);
					for (var pass = 0; pass < 2; pass++) {
						ctx.beginPath();
						for (var k = 0; k < 6; k++) {
							var an = k * Math.PI / 3, cx = Math.cos(an), sy = Math.sin(an);
							ctx.moveTo(0, 0); ctx.lineTo(cx * L, sy * L);
							var m = L * 0.55, bx = cx * m, by = sy * m, bl = L * 0.32;
							ctx.moveTo(bx, by); ctx.lineTo(bx + Math.cos(an + 0.7) * bl, by + Math.sin(an + 0.7) * bl);
							ctx.moveTo(bx, by); ctx.lineTo(bx + Math.cos(an - 0.7) * bl, by + Math.sin(an - 0.7) * bl);
						}
						ctx.lineCap = 'round';
						if (pass === 0) { ctx.lineWidth = 3; ctx.strokeStyle = 'rgba(95,120,155,' + (f.a * 0.45) + ')'; }
						else { ctx.lineWidth = 1.4; ctx.strokeStyle = 'rgba(' + tint + ',' + f.a + ')'; }
						ctx.stroke();
					}
					ctx.restore();
				} else {
					ctx.beginPath(); ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
					ctx.fillStyle = 'rgba(' + tint + ',' + f.a + ')'; ctx.fill();
					if (opt.ring || opt.crystal) { ctx.lineWidth = 0.9; ctx.strokeStyle = 'rgba(95,120,155,' + (f.a * 0.45) + ')'; ctx.stroke(); }
				}
			}
		}
		function step() {
			for (var i = 0; i < flakes.length; i++) {
				var f = flakes[i];
				f.w += 0.012; f.rot += f.spin || 0; f.y += f.v; f.x += Math.sin(f.w) * 0.35 + (opt.wind || 0.08);
				if (f.y > H + 6 || f.x > W + 8 || f.x < -8) { flakes[i] = make(false); flakes[i].x = Math.random() * W; }
			}
			draw();
			raf = on ? requestAnimationFrame(step) : 0;
		}
		function go(v) { on = v && !document.hidden && !reduce; if (on && !raf) { raf = requestAnimationFrame(step); } }
		size();
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (es) { go(es[0].isIntersecting); }).observe(host);
		} else { go(true); }
		document.addEventListener('visibilitychange', function () { go(!document.hidden); });
		var t; window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(size, 200); });
		return c;
	}

	/* ---------- the top strip: a Christmas line, snowflakes between the messages ---------- */
	safe(function () {
		var bn = document.querySelector('.fika-banner'), tk = bn && bn.querySelector('.fika-ticker');
		if (!tk || tk.getAttribute('data-xm')) { return; }
		var w0 = tk.scrollWidth;
		tk.insertAdjacentHTML('afterbegin', '<span class="xm-tk-hi">God Jul from Fika</span> &middot; Swedish Christmas candy, freshly sealed &middot; A bag of pick-and-mix makes the easiest gift &middot; ');
		var walk = document.createTreeWalker(tk, NodeFilter.SHOW_TEXT, null), n, list = [];
		while ((n = walk.nextNode())) { if (n.nodeValue.indexOf('·') !== -1) { list.push(n); } }
		list.forEach(function (t) {
			var parts = t.nodeValue.split('·'), f = document.createDocumentFragment();
			parts.forEach(function (p, i) {
				if (i) { var s = document.createElement('i'); s.className = 'xm-sf'; s.setAttribute('aria-hidden', 'true'); f.appendChild(s); p = p.replace(/^\s+/, ''); }
				if (i < parts.length - 1) { p = p.replace(/\s+$/, ''); }
				f.appendChild(document.createTextNode(p));
			});
			t.parentNode.replaceChild(f, t);
		});
		// the same reading speed as before: a longer line takes longer to cross
		var w1 = tk.scrollWidth, d0 = parseFloat(getComputedStyle(tk).animationDuration) || 22;
		if (w0 > 0 && w1 > w0) { tk.style.animationDuration = (d0 * w1 / w0).toFixed(1) + 's'; }
		tk.setAttribute('data-xm', '1');
	});

	/* ---------- a Santa hat on every Fika logo ---------- */
	safe(function () {
		document.querySelectorAll('.fika-logo, .fika-foot-logo, .fika-shopbar .fs-logo').forEach(function (l) {
			if (l.querySelector('.xm-hat')) { return; }
			var first = l.querySelector('span') || l;
			if (getComputedStyle(first).position === 'static') { first.style.position = 'relative'; }
			first.insertAdjacentHTML('beforeend', HAT);
		});
	});

	/* ---------- heroes: candlelight, fairy lights, snow, a snow bank, the greeting and the countdown ---------- */
	function lights(hero) {
		var box = div('xm-lights'), hd = document.querySelector('.fika-header');
		box.setAttribute('aria-hidden', 'true');
		function place() {
			var top = 0;
			if (hd) { var hr = hero.getBoundingClientRect(), r = hd.getBoundingClientRect(); top = Math.max(0, r.bottom - hr.top - (small ? 10 : 6)); }
			box.style.top = top + 'px';
		}
		var swags = small ? 2 : 3, per = small ? 7 : 9, sag = small ? 34 : 44, cols = [['#fff6d6', '#f2c96a', 'rgba(255,214,120,.75)'], ['#ff8a8a', '#c4202e', 'rgba(255,90,90,.6)'],
			['#9be0a8', '#2b7456', 'rgba(110,210,140,.55)'], ['#ffe08a', '#d6a03e', 'rgba(255,200,90,.7)']];
		var path = '', html = '', k = 0;
		for (var s = 0; s < swags; s++) {
			var x0 = s / swags, x1 = (s + 1) / swags;
			path += 'M' + (x0 * 1000).toFixed(1) + ' 4 Q' + (((x0 + x1) / 2) * 1000).toFixed(1) + ' ' + (sag * 2 - 4) + ' ' + (x1 * 1000).toFixed(1) + ' 4 ';
			for (var i = 1; i < per; i++) {
				var t = i / per, x = x0 + (x1 - x0) * t, y = 4 + (sag - 4) * 4 * t * (1 - t);
				var c = cols[k++ % cols.length];
				html += '<i class="xm-bulb" style="left:' + (x * 100).toFixed(2) + '%;top:' + y.toFixed(1) + 'px;--c:' + c[0] + ';--c2:' + c[1] + ';--g:' + c[2] + ';--d:-' + (Math.random() * 3).toFixed(2) + 's;--t:' + (2.2 + Math.random() * 1.6).toFixed(2) + 's"></i>';
			}
		}
		box.innerHTML = '<svg class="wire" viewBox="0 0 1000 ' + (sag * 2) + '" preserveAspectRatio="none"><path d="' + path + '" fill="none" stroke="#3b3324" stroke-width="2" vector-effect="non-scaling-stroke" opacity=".75"/></svg>' + html;
		hero.appendChild(box);
		place();
		window.addEventListener('resize', place);
		window.addEventListener('load', place);
		setTimeout(place, 600);
	}
	/* Santa and his sleigh, drifting across the top of the hero now and then: a shaded drawing (velvet sack, lacquered
	   sleigh with gold scrollwork, two reindeer in a flying gallop, the lead one with the red nose) */
	function deer(x, y, lead) {
		var g = 'xms' + (lead ? 'D2' : 'D1');
		return '<g class="rd' + (lead ? ' r2' : '') + '" transform="translate(' + x + ' ' + y + ')"><g class="gal">' +
			// the far legs (darker), then the body, the near legs on top
			'<g class="lh" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M22 38 C16 42 12 45 6 47" stroke="#4a2d18" stroke-width="4.4"/><path d="M6 47 L-8 48" stroke="#4a2d18" stroke-width="2.4"/><path d="M-8 48 l-3 1" stroke="#1d130b" stroke-width="3"/></g>' +
			'<g class="lf" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M57 39 C62 44 66 46 71 47" stroke="#4a2d18" stroke-width="4"/><path d="M71 47 L84 49" stroke="#4a2d18" stroke-width="2.3"/><path d="M84 49 l3 0" stroke="#1d130b" stroke-width="3"/></g>' +
			// body: brown back, paler flank, cream belly
			'<path d="M17 25 C25 17 45 16 57 20 C64 22 69 27 69 33 C69 40 63 44 55 44 L31 44 C22 44 14 40 13 33 C12 29 14 26 17 25Z" fill="url(#' + g + ')"/>' +
			'<path d="M24 41 C34 45 48 45 58 41 C52 43 34 44 24 41Z" fill="#efe3cc" opacity=".85"/>' +
			'<path d="M20 26 C30 21 44 20 56 22" stroke="#3b2414" stroke-width="1.2" fill="none" opacity=".45"/>' +
			// rump and white tail
			'<path d="M13 27 C9 24 6 26 7 29 C9 30 11 30 14 30Z" fill="#fbf6ec"/>' +
			// neck with its cream mane, the head and muzzle
			'<path d="M55 24 C59 16 65 9 72 6 L78 11 C73 16 69 24 67 34 C63 33 58 29 55 24Z" fill="url(#' + g + ')"/>' +
			'<path d="M59 27 C62 32 64 37 62 42 C66 38 68 32 68 26 C65 27 62 27 59 27Z" fill="#efe3cc"/>' +
			'<path d="M69 5 C73 1 80 2 84 6 L92 10 C95 11 95 15 92 16 L84 16 C79 16 75 14 72 12Z" fill="url(#' + g + ')"/>' +
			'<path d="M86 14 C89 16 92 16 93 15" stroke="#2a1a0e" stroke-width=".8" fill="none"/>' +
			'<path d="M73 4 L66 0 L75 2Z" fill="#6b4426"/><path d="M74 4 L70 1.5" stroke="#c9a27c" stroke-width=".8"/>' +
			'<circle cx="81.5" cy="7.5" r="1.1" fill="#1a110a"/><circle cx="81.8" cy="7.2" r=".35" fill="#fff"/>' +
			(lead ? '<circle class="nose" cx="93.5" cy="13" r="2.7" fill="url(#xmsNose)"/>' : '<ellipse cx="93" cy="13" rx="1.6" ry="1.4" fill="#2a1a0e"/>') +
			// antlers, branching
			'<g fill="none" stroke="url(#xmsAnt)" stroke-width="1.8" stroke-linecap="round"><path d="M75 3 C73 -5 68 -11 60 -14 M71 -5 L64 -6 M68 -9 L69 -16 M64 -12 L58 -10"/><path d="M78 3 C80 -5 84 -10 84 -17 M82 -7 L88 -9 M84 -12 L89 -16"/></g>' +
			// harness: a red strap with gold bells
			'<path d="M53 21 C56 30 58 37 56 44" stroke="#9e1622" stroke-width="2.6" fill="none"/><path d="M35 18 C36 28 36 36 34 44" stroke="#9e1622" stroke-width="2.6" fill="none"/>' +
			'<circle cx="55.5" cy="29" r="1.7" fill="url(#xmsGold)"/><circle cx="57" cy="36" r="1.7" fill="url(#xmsGold)"/><circle cx="35.6" cy="31" r="1.7" fill="url(#xmsGold)"/>' +
			// the near legs
			'<g class="lh" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M19 37 C14 42 10 45 5 46" stroke="#6b4426" stroke-width="5"/><path d="M5 46 L-10 44" stroke="#6b4426" stroke-width="2.6"/><path d="M-10 44 l-3 -1" stroke="#1d130b" stroke-width="3"/></g>' +
			'<g class="lf" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M61 37 C66 42 70 44 75 44" stroke="#6b4426" stroke-width="4.6"/><path d="M75 44 L89 41" stroke="#6b4426" stroke-width="2.5"/><path d="M89 41 l3 0" stroke="#1d130b" stroke-width="3"/></g>' +
			// the haunch and the shoulder, so the legs grow out of the body
			'<path d="M15 27 C10 33 12 42 21 44 C28 44 31 37 28 29 C25 26 19 25 15 27Z" fill="#6b4426" opacity=".55"/><path d="M52 23 C59 24 64 31 63 39 C60 43 54 43 51 38 C49 33 49 27 52 23Z" fill="#6b4426" opacity=".45"/>' +
			'</g></g>';
	}
	var SLEIGH = '<svg viewBox="0 0 380 120" aria-hidden="true"><defs>' +
		'<linearGradient id="xmsD1" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7a4a26"/><stop offset=".55" stop-color="#9a6a40"/><stop offset="1" stop-color="#c49a6c"/></linearGradient>' +
		'<linearGradient id="xmsD2" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#6e4120"/><stop offset=".55" stop-color="#8e5e36"/><stop offset="1" stop-color="#bf9466"/></linearGradient>' +
		'<linearGradient id="xmsAnt" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#8a6a48"/><stop offset="1" stop-color="#e2cba5"/></linearGradient>' +
		'<radialGradient id="xmsNose" cx=".35" cy=".35" r=".7"><stop offset="0" stop-color="#ff8a80"/><stop offset=".45" stop-color="#e3202c"/><stop offset="1" stop-color="#8c0d16"/></radialGradient>' +
		'<radialGradient id="xmsGold" cx=".35" cy=".35" r=".7"><stop offset="0" stop-color="#fff3c4"/><stop offset=".5" stop-color="#e0ac48"/><stop offset="1" stop-color="#8f6420"/></radialGradient>' +
		'<linearGradient id="xmsGoldL" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f7dc8e"/><stop offset=".5" stop-color="#d6a03e"/><stop offset="1" stop-color="#9a6c22"/></linearGradient>' +
		'<linearGradient id="xmsRed" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#e2474b"/><stop offset=".4" stop-color="#b81f2b"/><stop offset="1" stop-color="#6c0b15"/></linearGradient>' +
		'<linearGradient id="xmsCoat" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#e0383f"/><stop offset=".6" stop-color="#b01b27"/><stop offset="1" stop-color="#7a0f19"/></linearGradient>' +
		'<radialGradient id="xmsSack" cx=".35" cy=".3" r=".8"><stop offset="0" stop-color="#3f9a72"/><stop offset=".6" stop-color="#1f6447"/><stop offset="1" stop-color="#0f3a28"/></radialGradient>' +
		'<linearGradient id="xmsBeard" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset="1" stop-color="#d9d2c8"/></linearGradient>' +
		'<radialGradient id="xmsSkin" cx=".45" cy=".4" r=".7"><stop offset="0" stop-color="#ffe0cc"/><stop offset="1" stop-color="#e9b08f"/></radialGradient>' +
		'</defs>' +
		// a trail of gold sparkle
		'<g class="tr" fill="#f4d892"><circle cx="8" cy="78" r="1.6" opacity=".35"/><circle cx="22" cy="72" r="2" opacity=".5"/><circle cx="36" cy="80" r="1.4" opacity=".45"/><circle cx="50" cy="70" r="2.2" opacity=".7"/><path d="M62 74l1.6 3.6 3.6 1.6-3.6 1.6-1.6 3.6-1.6-3.6-3.6-1.6 3.6-1.6z"/></g>' +
		// the sack, with a present peeping out
		'<path d="M80 56 C74 44 78 30 90 26 C102 22 112 30 112 42 C112 50 108 56 104 58Z" fill="url(#xmsSack)"/>' +
		'<path d="M86 30 C92 34 100 34 106 30" stroke="#0f3a28" stroke-width="1" fill="none" opacity=".6"/><path d="M84 44 C90 42 96 46 100 52" stroke="#0f3a28" stroke-width="1" fill="none" opacity=".5"/>' +
		'<rect x="90" y="16" width="14" height="12" rx="1.5" transform="rotate(-12 97 22)" fill="#f2e6cf"/><path d="M97 15 L95 29 M90 22 L104 20" transform="rotate(-12 97 22)" stroke="#c4202e" stroke-width="2.2"/>' +
		'<path d="M96 15 c-4 -5 -8 -1 -3 1 M96 15 c3 -6 8 -2 2 1" transform="rotate(-12 97 22)" stroke="#c4202e" stroke-width="1.4" fill="none"/>' +
		// Santa: coat, belt, arm on the reins, the beard and the hat
		'<path d="M112 60 C110 44 114 32 126 29 C138 27 146 36 147 50 L147 60Z" fill="url(#xmsCoat)"/>' +
		'<path d="M138 30 C142 40 143 50 142 60" stroke="#fbf6ec" stroke-width="4.5" fill="none" stroke-linecap="round"/>' +
		'<path d="M113 52 L147 51" stroke="#1f1612" stroke-width="4"/><rect x="133" y="48.5" width="6" height="5" rx="1" fill="none" stroke="url(#xmsGoldL)" stroke-width="1.6"/>' +
		'<path d="M128 36 C136 38 146 40 156 40" stroke="url(#xmsCoat)" stroke-width="7" fill="none" stroke-linecap="round"/>' +
		'<path d="M151 36.5 L152 43.5" stroke="#fbf6ec" stroke-width="3.6" stroke-linecap="round"/><ellipse cx="157.5" cy="40" rx="3.6" ry="3.2" fill="#1f1612"/>' +
		'<circle cx="134" cy="19" r="7.5" fill="url(#xmsSkin)"/><circle cx="139.5" cy="20.5" r="2.2" fill="#f19a8c" opacity=".75"/><ellipse cx="141.6" cy="18.6" rx="2" ry="1.7" fill="#eaa287"/>' +
		'<path d="M127 19 C125 30 131 39 139 39 C144 38 146 31 144 22 C141 25 136 25 133 23 C131 22 129 21 127 19Z" fill="url(#xmsBeard)"/>' +
		'<path d="M136 23 C139 21 143 22 145 24 C142 25 139 25 136 23Z" fill="#fff"/><path d="M130 28 C133 31 135 34 134 37 M136 29 C139 32 140 35 139 38" stroke="#cfc6ba" stroke-width=".7" fill="none"/>' +
		'<circle cx="137.5" cy="16.6" r=".9" fill="#2a1a10"/><path d="M135.6 14.6 C136.8 13.9 138.2 14 139.2 14.6" stroke="#f4f0ea" stroke-width="1.1" fill="none" stroke-linecap="round"/>' +
		'<path d="M126 14 C126 5 134 1 142 6 C136 5 128 6 124 12 C121 10 118 9 114 12 C117 8 122 8 126 14Z" fill="url(#xmsRed)"/>' +
		'<path d="M125.5 14.5 C131 11.5 138 11 143.5 13" stroke="#fbf6ec" stroke-width="4.4" stroke-linecap="round" fill="none"/><circle cx="113.5" cy="12.5" r="3.4" fill="#fbf6ec"/>' +
		// the sleigh: lacquered red body, a scroll at the front, gold trim and runners
		'<path d="M74 50 C70 36 78 30 86 34 L88 52Z" fill="url(#xmsRed)"/>' +
		'<path d="M72 50 C70 64 76 78 94 81 L150 81 C166 81 176 71 178 57 L178 54 L72 52Z" fill="url(#xmsRed)"/>' +
		'<path d="M72 52 L178 54" stroke="url(#xmsGoldL)" stroke-width="2.6" stroke-linecap="round"/>' +
		'<path d="M178 56 C183 44 177 35 169 38 C163 41 166 49 172 47" fill="none" stroke="url(#xmsGoldL)" stroke-width="2.8" stroke-linecap="round"/>' +
		'<path d="M96 64 C104 58 112 70 120 64 C126 60 132 66 128 70 M120 64 C130 58 140 72 150 64 C156 60 162 64 160 68" fill="none" stroke="url(#xmsGoldL)" stroke-width="1.5" stroke-linecap="round"/>' +
		'<path d="M80 72 C92 80 140 80 166 74" stroke="#5a0a12" stroke-width="1" fill="none" opacity=".5"/>' +
		'<path d="M96 81 L94 92 M150 81 L152 92" stroke="url(#xmsGoldL)" stroke-width="2.6" stroke-linecap="round"/>' +
		'<path d="M74 93 L168 93 C180 93 186 87 186 79 C186 73 180 71 177 75" fill="none" stroke="url(#xmsGoldL)" stroke-width="3.2" stroke-linecap="round"/>' +
		// the reins, from Santa's hand to the two harnesses
		'<path d="M160 40 C188 34 204 48 222 52 M160 41 C210 34 262 50 308 46" fill="none" stroke="#5b3a1e" stroke-width="1.2"/>' +
		deer(196, 44, false) + deer(282, 38, true) +
		'</svg>';
	function santa(hero) {
		var lane = div('xm-ride', '<div class="xm-santa"><div class="b">' + SLEIGH + '</div></div>'), hd = document.querySelector('.fika-header');
		lane.setAttribute('aria-hidden', 'true');
		function place() {
			var top = 0;
			if (hd) { var hr = hero.getBoundingClientRect(), r = hd.getBoundingClientRect(); top = Math.max(0, r.bottom - hr.top); }
			lane.style.top = (top + (small ? 52 : 70)) + 'px';
		}
		hero.appendChild(lane);
		place();
		window.addEventListener('resize', place);
		setTimeout(place, 600);
	}
	function bank() {
		return div('xm-bank', '<svg viewBox="0 0 1200 60" preserveAspectRatio="none" aria-hidden="true">' +
			'<path d="M0 34 C90 14 170 30 250 22 C340 12 420 34 520 26 C620 18 700 6 800 20 C890 32 980 14 1070 22 C1130 27 1170 18 1200 20 V60 H0 Z" fill="#e9eef3" opacity=".75"/>' +
			'<path d="M0 42 C110 26 200 44 300 34 C400 24 470 44 580 38 C690 32 760 20 870 32 C960 42 1050 28 1130 34 C1170 37 1190 33 1200 32 V60 H0 Z" fill="#fbf4e8"/></svg>');
	}
	function sleeps() {
		if (today.m !== 12 && today.m !== 11) { return ''; }
		if (today.m === 12 && today.d > 25) { return '<i></i>Gott Nytt År from all of us at Fika'; }
		if (today.m === 12 && today.d === 25) { return '<i></i>God Jul from all of us at Fika'; }
		if (today.m === 12 && today.d === 24) { return '<i></i>It is Christmas Eve: God Jul'; }
		var n = today.m === 12 ? 25 - today.d : 25 + (30 - today.d);
		return '<i></i><b>' + n + '</b> sleeps until Christmas';
	}
	safe(function () {
		document.querySelectorAll('.fika-hero').forEach(function (h) {
			if (h.querySelector('.xm-fx')) { return; }
			var fx = div('xm-fx'); fx.setAttribute('aria-hidden', 'true');
			var eyes = h.querySelector('.fika-eyes');
			// under the googly eyes, so they still look around
			var photo = h.querySelector('.fika-photo');
			if (photo && photo.nextSibling) { h.insertBefore(fx, photo.nextSibling); } else { h.appendChild(fx); }
			if (eyes) { eyes.style.zIndex = 2; }
			snow(h, { max: small ? 80 : 160, big: small ? 3.6 : 4.6, crystal: true, density: small ? 0.00024 : 0.00012 });
			lights(h);
			if (!h.querySelector('.xm-ride')) { santa(h); }
			h.appendChild(bank());
			var content = h.querySelector('.fika-content') || h.querySelector('.fsh-in');
			var title = content && (content.querySelector('.fika-title') || content.querySelector('.fsh-title'));
			if (title && !content.querySelector('.xm-kicker')) {
				var k = document.createElement('div');
				k.className = 'xm-kicker';
				// the greeting follows the calendar: Lucia on the 13th, a happy New Year after Christmas
				var greet = 'God Jul from Fika';
				if (today.m === 12 && today.d === 13) { greet = 'Glad Lucia from Fika'; }
				else if (today.m === 12 && today.d > 26) { greet = 'Gott Nytt År from Fika'; }
				else if (today.m === 1 && today.d <= 6) { greet = 'Gott Nytt År from Fika'; }
				k.innerHTML = HOLLY.replace('xm-sprig', 'xm-sprig-k') + '<span>' + greet + '</span>';
				var old = content.querySelector('.fsh-kicker');
				title.parentNode.insertBefore(k, old || title);
				var c = sleeps();
				if (c && home) {
					var p = content.querySelector('.fika-text, .fsh-text');
					var cd = document.createElement('div'); cd.className = 'xm-count'; cd.innerHTML = c;
					if (p && p.nextSibling) { p.parentNode.insertBefore(cd, p.nextSibling); } else if (p) { p.parentNode.appendChild(cd); }
				}
			}
			if (home && !h.classList.contains('fika-shop-hero') && !h.querySelector('.xm-stk')) {
				var a = document.createElement('a');
				a.className = 'xm-stk'; a.href = '/mix-your-own/';
				a.setAttribute('aria-label', 'Swedish Christmas candy: mix your own bag');
				a.innerHTML = BOW + '<span class="a">Swedish</span><span class="b">Julgodis</span><span class="c">Christmas candy, mixed your way</span>';
				h.appendChild(a);
			}
		});
	});

	/* ---------- a sprig of holly before each heading ---------- */
	function sprigs() {
		document.querySelectorAll('.fika-h2, .mx-h1, .fika-shoptitle h1').forEach(function (h) {
			if (h.querySelector('.xm-sprig') || h.closest('.xm-cal, .xm-gift')) { return; }
			h.insertAdjacentHTML('afterbegin', HOLLY);
		});
	}
	safe(sprigs);

	/* ---------- the gift card (home page) ---------- */
	function giftCard() {
		var g = div('xm-gift');
		g.innerHTML = '<div class="xm-gift-card"><div class="txt"><h2>Give the gift of Swedish candy</h2>' +
			'<p>A bag of pick-and-mix is the easiest present to love. Mix one for every friend, colleague and teacher, or choose a Ready Mix bag.</p>' +
			'<div class="btns"><a class="p" href="/mix-your-own/">Mix a gift bag</a><a class="s" href="/ready-mix/">Ready Mix bags</a></div>' +
			'<p class="small">Order early for delivery before Christmas.</p></div>' +
			'<div class="art"><svg viewBox="0 0 300 260" aria-hidden="true">' +
			'<ellipse cx="150" cy="240" rx="120" ry="12" fill="#3a2414" opacity=".18"/>' +
			'<path d="M70 90h160l-12 150H82z" fill="#fffaf3"/><path d="M70 90h160l-3 30H73z" fill="#f4e6d1"/>' +
			'<path d="M118 90c0-40 64-40 64 0" fill="none" stroke="#b3202c" stroke-width="8" stroke-linecap="round"/>' +
			'<rect x="186" y="90" width="22" height="150" fill="#b3202c"/>' +
			'<text x="128" y="186" text-anchor="middle" font-family="NF Le Petit Cochon, cursive" font-size="46" fill="#1d5a42" transform="rotate(-6 128 172)">Fika</text>' +
			'<circle cx="104" cy="216" r="9" fill="#d6a03e"/><circle cx="150" cy="222" r="7" fill="#2b7456"/><circle cx="92" cy="132" r="7" fill="#b3202c"/><circle cx="160" cy="128" r="6" fill="#d6a03e"/>' +
			'<path d="M197 82c-18-26-46-24-44-8 2 14 28 12 44 8zM197 82c18-26 46-24 44-8-2 14-28 12-44 8z" fill="#c4202e" stroke="#8c1620" stroke-width="3"/>' +
			'<path d="M193 86l-14 30 10-2 6 7zM201 86l14 30-10-2-6 7z" fill="#a31b26"/><circle cx="197" cy="82" r="9" fill="#d6a03e" stroke="#8c1620" stroke-width="2.5"/>' +
			'<g transform="translate(226 124) rotate(14)"><rect x="0" y="0" width="46" height="30" rx="5" fill="#f4d892"/><circle cx="8" cy="15" r="3.2" fill="#c9a274"/><text x="27" y="20" text-anchor="middle" font-family="Outfit, Arial" font-size="10" font-weight="700" fill="#8c1620">for you</text></g>' +
			'<path d="M227 130c-10-8-18-10-26-8" fill="none" stroke="#8c6420" stroke-width="1.5"/></svg></div></div>';
		return g;
	}
	safe(function () {
		if (!home || document.querySelector('.xm-gift')) { return; }
		var at = document.getElementById('fkVideos') || document.querySelector('.fika-footer');
		if (!at || !at.parentNode) { return; }
		// the Christmas calendar that stood here was taken out on 15 Dec 2026 (too late in December for it)
		at.parentNode.insertBefore(giftCard(), at);
	});
	// snow in the videos section
	safe(function () { var v = document.getElementById('fkVideos'); if (v && !v.querySelector('.xm-snow')) { snow(v, { max: small ? 40 : 90 }); } });

	/* ---------- the footer: a snowy Swedish village at night, and a greeting ---------- */
	function village() {
		var W = 1200, H = 150, s = '<svg class="v" viewBox="0 0 ' + W + ' ' + H + '" preserveAspectRatio="xMidYMax slice" aria-hidden="true">';
		s += '<path d="M0 108 C120 92 240 104 360 98 C480 90 600 110 720 102 C840 94 960 108 1080 100 C1140 96 1180 100 1200 98 V150 H0 Z" fill="#e8eef0"/>';
		s += '<path d="M0 122 C160 112 300 128 460 120 C620 112 760 130 920 122 C1040 116 1140 126 1200 120 V150 H0 Z" fill="#fbf4e8"/>';
		// fir trees
		var trees = [[40, 1], [96, .75], [300, .9], [352, .62], [610, .8], [660, 1.05], [905, .7], [956, .95], [1150, .85]];
		trees.forEach(function (t) {
			var x = t[0], k = t[1], base = 112;
			s += '<g transform="translate(' + x + ' ' + base + ') scale(' + k + ')"><path d="M0-80 L18-48 H9 L24-22 H12 L28 4 H-28 L-12-22 H-24 L-9-48 H-18 Z" fill="#0d2e21"/>' +
				'<path d="M0-80 L8-64 L0-60 L-8-64 Z M-9-48 L9-48 L4-44 L-4-44 Z M-12-22 L12-22 L6-18 L-6-18 Z" fill="#fbf4e8" opacity=".85"/></g>';
		});
		// little falu-red cottages with warm windows
		var houses = [[150, 1], [228, .82], [440, 1.1], [520, .86], [770, 1], [846, .8], [1040, 1.05]];
		houses.forEach(function (h) {
			var x = h[0], k = h[1];
			s += '<g transform="translate(' + x + ' 114) scale(' + k + ')">' +
				'<rect x="-30" y="-36" width="60" height="38" fill="#8f2a22"/>' +
				'<path d="M-36-34 L0-62 L36-34 Z" fill="#5a1a14"/><path d="M-38-33 L0-64 L38-33 L33-30 L0-56 L-33-30 Z" fill="#fbf4e8"/>' +
				'<rect x="14" y="-58" width="7" height="14" fill="#5a1a14"/><rect x="13" y="-61" width="9" height="4" fill="#fbf4e8"/>' +
				'<rect class="xm-win" x="-21" y="-26" width="12" height="11" fill="#ffd77a"/><rect class="xm-win" x="9" y="-26" width="12" height="11" fill="#ffd77a"/>' +
				'<path d="M-15-26v11M-21-20.5h12M15-26v11M9-20.5h12" stroke="#8f2a22" stroke-width="1.6"/>' +
				'<rect x="-5" y="-16" width="10" height="18" fill="#3a120d"/>' +
				'<path d="M-30-36 H30" stroke="#fffaf3" stroke-width="2" opacity=".6"/></g>';
		});
		s += '</svg>';
		var v = div('xm-village');
		v.setAttribute('aria-hidden', 'true');
		var stars = '';
		for (var i = 0; i < 16; i++) { stars += '<i style="left:' + (3 + Math.random() * 94).toFixed(1) + '%;top:' + (6 + Math.random() * 40).toFixed(1) + '%;animation-delay:-' + (Math.random() * 3.6).toFixed(2) + 's"></i>'; }
		v.innerHTML = '<div class="xm-sky">' + stars + '</div>' + s;
		snow(v, { max: small ? 30 : 70, density: 0.0003, big: 2 });
		return v;
	}
	safe(function () {
		var fb = document.querySelector('.fika-footer .fika-foot-body');
		if (!fb || fb.querySelector('.xm-village')) { return; }
		var g = div('xm-greet', '<b>God Jul &amp; Gott Nytt År</b><span>Merry Christmas and a happy New Year, from all of us at Fika</span>');
		fb.insertBefore(g, fb.firstChild);
		var v = village();
		fb.insertBefore(v, fb.firstChild);
		bleed(v);
	});

	/* ---------- the rewards fish wears a Santa hat (also fish drawn later) ---------- */
	var FHAT = '<g class="xm-fhat"><path d="M15 33 C18 20 30 12 44 11 C50 11 54 13 55 16 C47 15 41 19 39 28 Z" fill="#c4202e" stroke="#8c1620" stroke-width="1.6" stroke-linejoin="round"/>' +
		'<path d="M11 35 Q27 27 43 27 Q45 30 44 33 Q28 33 13 40 Q10 38 11 35 Z" fill="#fffaf3" stroke="#d9cbb5" stroke-width="1"/><circle cx="55.5" cy="16" r="4.6" fill="#fffaf3" stroke="#d9cbb5" stroke-width="1"/></g>';
	function fishHats() {
		var svgs = document.querySelectorAll('svg:not([data-xm])');
		for (var i = 0; i < svgs.length; i++) {
			if (svgs[i].innerHTML.indexOf('M62 38 L90 22') === -1) { continue; }
			svgs[i].setAttribute('data-xm', '1');
			svgs[i].style.overflow = 'visible';
			svgs[i].insertAdjacentHTML('beforeend', FHAT);
		}
	}
	safe(fishHats);
	var mt = null;
	safe(function () {
		new MutationObserver(function () { clearTimeout(mt); mt = setTimeout(function () { safe(fishHats); safe(sprigs); }, 150); }).observe(document.body, { childList: true, subtree: true });
	});

	/* ---------- gift cards: a link in the menu and footer, a button on the home gift card, the form on /gift-cards/ ---------- */
	var GC = { min: 5, max: 250, free: 50, picks: [10, 25, 50, 100] };
	function esc(t) { return String(t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function gcKey() { try { return new URLSearchParams(location.search).get('fika_xm_preview') || ''; } catch (e) { return ''; } }
	function gcBuild(w) {
		w.classList.add('xm-gc');
		w.innerHTML = '<div class="xm-gc-sheet">' +
			'<div class="xm-gc-card"><div class="t"><span class="k">Fika</span><span>God Jul</span></div><div><div class="v" data-o="v">$25</div>' +
			'<div class="w">For <b data-o="to">…</b> · from <b data-o="from">…</b></div><div class="m" data-o="msg"></div></div></div>' +
			'<form novalidate><label>How much?</label><div class="xm-gc-picks">' + GC.picks.map(function (n) { return '<button type="button" data-a="' + n + '">$' + n + '</button>'; }).join('') + '</div>' +
			'<div class="xm-gc-amt"><span>$</span><input id="xmGcA" inputmode="decimal" autocomplete="off" value="25" aria-label="Any amount"></div><p class="xm-gc-hint" data-o="ah"></p>' +
			'<label for="xmGcTo">Who is it for?</label><input id="xmGcTo" maxlength="30" autocomplete="off">' +
			'<label for="xmGcFr">From</label><input id="xmGcFr" maxlength="30" autocomplete="name">' +
			'<label for="xmGcM">A short message (optional)</label><textarea id="xmGcM" maxlength="140" rows="2"></textarea>' +
			'<label>How should it reach them?</label><div class="xm-gc-seg"><button type="button" data-s="mail" aria-pressed="true">Email it to them</button><button type="button" data-s="me" aria-pressed="false">Send it to me</button></div>' +
			'<div data-o="mailrow"><label for="xmGcE">Their email</label><input id="xmGcE" type="email" autocomplete="off" inputmode="email"></div>' +
			'<p class="xm-gc-hint" data-o="sh">They get it by email as soon as your Whish payment is confirmed.</p>' +
			'<p class="xm-gc-err" role="alert" data-o="err"></p><button type="submit" class="xm-gc-go">Add to bag and pay with Whish</button>' +
			'<p class="xm-gc-hint">Gift cards are paid in advance with Whish Money. They pay for candy and delivery, and whatever is not spent stays on the code.</p></form></div>';
		var st = { a: 25, send: 'mail' };
		function o(k) { return w.querySelector('[data-o="' + k + '"]'); }
		function val(id) { return (w.querySelector('#' + id).value || '').trim(); }
		function draw() {
			var a = st.a, ok = a >= GC.min && a <= GC.max, card = w.querySelector('.xm-gc-card');
			card.classList.toggle('tr-rose', a >= GC.free && a < 100); card.classList.toggle('tr-velvet', a >= 100);
			o('v').textContent = '$' + (a ? (Math.round(a) === a ? a : a.toFixed(2)) : '0');
			o('to').textContent = val('xmGcTo') || '…'; o('from').textContent = val('xmGcFr') || '…'; o('msg').textContent = val('xmGcM');
			o('ah').className = ok ? 'xm-gc-hint' : 'xm-gc-err';
			o('ah').textContent = ok ? 'Any amount from $' + GC.min + ' to $' + GC.max + '. From $' + GC.free + ', your own next delivery is free.' : 'Please choose an amount from $' + GC.min + ' to $' + GC.max + '.';
			w.querySelectorAll('.xm-gc-picks button').forEach(function (b) { b.setAttribute('aria-pressed', +b.getAttribute('data-a') === a ? 'true' : 'false'); });
			w.querySelectorAll('.xm-gc-seg button').forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-s') === st.send ? 'true' : 'false'); });
			o('mailrow').hidden = st.send !== 'mail';
			o('sh').textContent = st.send === 'mail' ? 'They get it by email as soon as your Whish payment is confirmed.' : 'You get it by email, to forward on WhatsApp or print.';
		}
		w.addEventListener('input', function (e) {
			if (e.target.id === 'xmGcA') { var n = parseFloat(String(e.target.value).replace(',', '.')); st.a = isFinite(n) ? Math.round(n * 100) / 100 : 0; }
			o('err').textContent = ''; draw();
		});
		w.addEventListener('click', function (e) {
			var t = e.target;
			var pk = t.closest('.xm-gc-picks button'); if (pk) { st.a = +pk.getAttribute('data-a'); w.querySelector('#xmGcA').value = st.a; draw(); return; }
			var sg = t.closest('.xm-gc-seg button'); if (sg) { st.send = sg.getAttribute('data-s'); draw(); }
		});
		w.querySelector('form').addEventListener('submit', function (e) {
			e.preventDefault();
			var go = w.querySelector('.xm-gc-go'), err = o('err');
			if (!(st.a >= GC.min && st.a <= GC.max)) { err.textContent = 'Please choose an amount from $' + GC.min + ' to $' + GC.max + '.'; return; }
			if (!val('xmGcTo') || !val('xmGcFr')) { err.textContent = 'Please write who it is for and who it is from.'; return; }
			if (st.send === 'mail' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val('xmGcE'))) { err.textContent = 'Please check their email address.'; return; }
			var fd = new FormData();
			fd.append('amount', st.a); fd.append('to', val('xmGcTo')); fd.append('from', val('xmGcFr')); fd.append('msg', val('xmGcM'));
			fd.append('send', st.send); fd.append('email', val('xmGcE')); fd.append('fika_xm_preview', gcKey());
			go.disabled = true; go.textContent = 'Adding…';
			fetch('/?wc-ajax=fika_gc_add', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
				if (!r || !r.success) { throw new Error((r && r.data && r.data.msg) || 'The gift card could not be added. Please try again.'); }
				var u = r.data.checkout || '/checkout/', k = gcKey();
				location.href = k ? u + (u.indexOf('?') < 0 ? '?' : '&') + 'fika_xm_preview=' + encodeURIComponent(k) : u;
			}).catch(function (x) {
				err.textContent = x && x.message ? x.message : 'The gift card could not be added. Please try again.';
				go.disabled = false; go.textContent = 'Add to bag and pay with Whish';
			});
		});
		draw();
		return w;
	}
	safe(function () {
		if (/\/checkout\//.test(location.pathname)) { return; }
		var about = document.querySelector('.fika-nav-links a[href*="about-us"]');
		if (about && !document.querySelector('.fika-nav-links .xm-gc-link')) {
			var a = about.cloneNode(false);
			a.className = (about.className ? about.className + ' ' : '') + 'xm-gc-link'; a.removeAttribute('aria-current');
			a.href = '/gift-cards/'; a.textContent = 'Gift cards';
			about.parentNode.insertBefore(a, about);
		}
		var fa = document.querySelector('.fika-foot-shop a[href*="about-us"]');
		if (fa && fa.closest('li') && !document.querySelector('.fika-foot-shop .xm-gc-link')) {
			var li = fa.closest('li').cloneNode(true), l = li.querySelector('a');
			l.href = '/gift-cards/'; l.textContent = 'Gift cards'; l.classList.add('xm-gc-link');
			fa.closest('li').parentNode.insertBefore(li, fa.closest('li'));
		}
		var btns = document.querySelector('.xm-gift .btns');
		if (btns && !btns.querySelector('.xm-gc-btn')) {
			btns.innerHTML = '<a class="p" href="/mix-your-own/">Send a gift bag</a><a class="s xm-gc-btn" href="/gift-cards/">Buy a gift card</a>';
		}
		// the old address of the gift card window goes to the page
		if (home && location.hash === '#gift-cards') { location.replace('/gift-cards/' + location.search); return; }
		var host = document.getElementById('xmGcPage');
		if (host) {
			gcBuild(host);
			document.querySelectorAll('.fika-nav-links a, .fika-foot-shop a').forEach(function (x) {
				var me = x.classList.contains('xm-gc-link');
				x.classList.toggle('on', me);
				if (me) { x.setAttribute('aria-current', 'page'); } else if (/about-us/.test(x.getAttribute('href') || '')) { x.removeAttribute('aria-current'); }
			});
		}
	});
	/* ---------- checkout: the code box takes gift cards too ---------- */
	safe(function () {
		if (!/\/checkout\//.test(location.pathname)) { return; }
		var t;
		function words() {
			document.querySelectorAll('.wc-block-components-totals-coupon-link, .wc-block-components-totals-coupon .wc-block-components-panel__button, .wc-block-components-totals-coupon__input label').forEach(function (el) {
				for (var i = 0; i < el.childNodes.length; i++) {
					var w = el.childNodes[i];
					if (w.nodeType === 3 && /^\s*(Add (a )?coupons?|Enter code)\s*$/i.test(w.nodeValue)) { w.nodeValue = 'Gift card or code'; }
				}
			});
		}
		words();
		new MutationObserver(function () { clearTimeout(t); t = setTimeout(function () { safe(words); }, 120); }).observe(document.body, { childList: true, subtree: true });
	});

	/* ---------- a click: a soft gold ring and a few snowflakes ---------- */
	safe(function () {
		if (reduce) { return; }
		document.addEventListener('pointerdown', function (e) {
			if (e.pointerType !== 'mouse' || e.button !== 0) { return; }
			var p = document.createElement('span');
			p.className = 'xm-pop'; p.setAttribute('aria-hidden', 'true');
			p.style.left = (e.clientX + 8) + 'px'; p.style.top = (e.clientY + 8) + 'px';
			var html = '';
			// little wrapped presents burst out around the candy cane, each a different paper and ribbon
			var PAPER = [['#c4202e', '#f4d892'], ['#1d5a42', '#f4d892'], ['#d6a03e', '#b3202c'], ['#fffaf3', '#c4202e'], ['#2b7456', '#fffaf3'], ['#b3202c', '#fffaf3']];
			var n = 6, off = Math.random() * Math.PI * 2;
			for (var k = 0; k < n; k++) {
				var a = off + k * (Math.PI * 2 / n) + (Math.random() - 0.5) * 0.5, r = 30 + Math.random() * 18, c = PAPER[(k + Math.floor(Math.random() * 6)) % 6];
				var sz = 13 + Math.round(Math.random() * 6), rot = Math.round((Math.random() - 0.5) * 70);
				html += '<b style="--x:' + Math.round(Math.cos(a) * r) + 'px;--y:' + Math.round(Math.sin(a) * r - 12) + 'px;--d:' + (k * 30) + 'ms;--r:' + rot + 'deg;width:' + sz + 'px;height:' + sz + 'px">' +
					'<svg viewBox="0 0 20 20"><rect x="2" y="7" width="16" height="12" rx="1.5" fill="' + c[0] + '" stroke="rgba(0,0,0,.18)" stroke-width=".8"/>' +
					'<rect x="1" y="5" width="18" height="4" rx="1" fill="' + c[0] + '" stroke="rgba(0,0,0,.18)" stroke-width=".8"/>' +
					'<rect x="8.6" y="5" width="2.8" height="14" fill="' + c[1] + '"/><rect x="1" y="6.2" width="18" height="1.6" fill="' + c[1] + '"/>' +
					'<path d="M10 5C8 1 4.5 1.2 5 3.4 5.4 5 8 5 10 5zM10 5c2-4 5.5-3.8 5-1.6C14.6 5 12 5 10 5z" fill="' + c[1] + '" stroke="rgba(0,0,0,.2)" stroke-width=".6"/></svg></b>';
			}
			p.innerHTML = html;
			document.body.appendChild(p);
			setTimeout(function () { if (p.parentNode) { p.parentNode.removeChild(p); } }, 1250);
		}, { passive: true });
	});
})();
