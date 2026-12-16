/* Fika Christmas dice: the throw after an order (home page, right after "Place order").
   The data (window.FIKA_DICE_ROLL) is printed by fika-christmas-dice.php: the order's details and the throw the server
   made when the order was placed (a + b). These dice only show that throw: nothing on this page can change it.
   Two real 3D dice (CSS 3D, no library): thrown onto a felt tray, they tumble, bounce, tip over an edge and settle on
   the server's numbers, lit by a lamp above (each face is shaded from its angle to the light, as it turns).
   With "reduce motion" the dice simply appear on their numbers. Preview (?fika_dice_demo=1|win|lose with the
   Christmas preview link): a made-up order, any number of throws, nothing saved. */
(function () {
	'use strict';
	var D = window.FIKA_DICE_ROLL;
	if (!D || !window.requestAnimationFrame || !document.body) { return; }
	var demo = D.demo || '';
	var reduce = false;
	try { reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches; } catch (e) {}

	// this popup replaces the usual "Order confirmed" one (fika-order-confirmed.php) for this order: its own "shown"
	// mark stops it, and the browser's Purchase event goes from here (same event ID as the server's, so Meta counts once)
	if (!demo) {
		var seen = false;
		try { seen = !!sessionStorage.getItem('fika_oc_' + D.id); sessionStorage.setItem('fika_oc_' + D.id, '1'); } catch (e) {}
		try { history.replaceState(null, '', location.pathname + location.hash); } catch (e) {}
		if (seen) { return; }
		try {
			if (typeof window.fikaTrack === 'function') { window.fikaTrack('Purchase', { value: D.value, currency: D.cur }, 'purchase.' + D.id); }
			else if (typeof window.fbq === 'function') { window.fbq('track', 'Purchase', { value: D.value, currency: D.cur }); }
		} catch (e) {}
	}

	/* ---------- little helpers ---------- */
	function el(tag, cls, text) { var n = document.createElement(tag); if (cls) { n.className = cls; } if (text != null) { n.textContent = text; } return n; }
	function money(n) { return '$' + (Math.round(n * 100) / 100).toFixed(2); }
	function rnd(a, b) { return a + Math.random() * (b - a); }
	function pick(list) { return list[Math.floor(Math.random() * list.length)]; }
	var PIPS = { 1: [4], 2: [0, 8], 3: [0, 4, 8], 4: [0, 2, 6, 8], 5: [0, 2, 4, 6, 8], 6: [0, 2, 3, 5, 6, 8] };

	/* ---------- 3D maths: vectors, quaternions [w, x, y, z], rotation matrices (rows) ---------- */
	function dot(a, b) { return a[0] * b[0] + a[1] * b[1] + a[2] * b[2]; }
	function cross(a, b) { return [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]]; }
	function unit(a) { var l = Math.sqrt(dot(a, a)) || 1; return [a[0] / l, a[1] / l, a[2] / l]; }
	function qAx(ax, ang) { var s = Math.sin(ang / 2); return [Math.cos(ang / 2), ax[0] * s, ax[1] * s, ax[2] * s]; }
	function qMul(a, b) {
		return [a[0] * b[0] - a[1] * b[1] - a[2] * b[2] - a[3] * b[3],
			a[0] * b[1] + a[1] * b[0] + a[2] * b[3] - a[3] * b[2],
			a[0] * b[2] - a[1] * b[3] + a[2] * b[0] + a[3] * b[1],
			a[0] * b[3] + a[1] * b[2] - a[2] * b[1] + a[3] * b[0]];
	}
	function qInv(q) { return [q[0], -q[1], -q[2], -q[3]]; }
	function qMat(q) {
		var w = q[0], x = q[1], y = q[2], z = q[3];
		return [[1 - 2 * (y * y + z * z), 2 * (x * y - w * z), 2 * (x * z + w * y)],
			[2 * (x * y + w * z), 1 - 2 * (x * x + z * z), 2 * (y * z - w * x)],
			[2 * (x * z - w * y), 2 * (y * z + w * x), 1 - 2 * (x * x + y * y)]];
	}
	function mv(m, v) { return [dot(m[0], v), dot(m[1], v), dot(m[2], v)]; }
	// the rotation from a to b, as an axis and an angle in [0, pi]
	function between(a, b) {
		var d = qMul(b, qInv(a));
		if (d[0] < 0) { d = [-d[0], -d[1], -d[2], -d[3]]; }
		var s = Math.sqrt(Math.max(0, 1 - d[0] * d[0]));
		return s < 1e-6 ? { ax: [1, 0, 0], ang: 0 } : { ax: [d[1] / s, d[2] / s, d[3] / s], ang: 2 * Math.acos(Math.min(1, d[0])) };
	}
	// on the tray: x to the right, y towards the customer, z up from the felt. A face's outward direction on the die:
	var NORMAL = { 1: [0, 0, 1], 6: [0, 0, -1], 2: [1, 0, 0], 5: [-1, 0, 0], 3: [0, -1, 0], 4: [0, 1, 0] };
	// the turn that puts each number on top (same turns as the faces in the CSS)
	var UP = {
		1: [1, 0, 0, 0], 6: qAx([1, 0, 0], Math.PI), 2: qAx([0, 1, 0], -Math.PI / 2), 5: qAx([0, 1, 0], Math.PI / 2),
		3: qAx([1, 0, 0], -Math.PI / 2), 4: qAx([1, 0, 0], Math.PI / 2)
	};
	var LIGHT = unit([-0.35, 0.45, 0.82]);                 // a lamp above, a little to the left and in front
	var TILT = 42;                                         // the tray leans back this many degrees (CSS --fkd-tilt)
	var VIEW = unit([0, Math.sin(TILT * Math.PI / 180), Math.cos(TILT * Math.PI / 180)]);
	var HALF = unit([LIGHT[0] + VIEW[0], LIGHT[1] + VIEW[1], LIGHT[2] + VIEW[2]]);

	/* ---------- a die: six faces with pips, and three inner planes that fill the rounded edges ---------- */
	function makeDie(kind) {
		var d = el('div', 'fkd-die fkd-' + kind), faces = {};
		for (var v = 1; v <= 6; v++) {
			var f = el('b', 'f' + v);
			for (var i = 0; i < 9; i++) { f.appendChild(el(PIPS[v].indexOf(i) > -1 ? 'i' : 'u')); }
			faces[v] = f; d.appendChild(f);
		}
		for (var k = 0; k < 3; k++) { d.appendChild(el('em')); }
		return { el: d, faces: faces, q: [1, 0, 0, 0], c: [0, 0, 0], sh: el('div', 'fkd-sh') };
	}
	// how high the die's centre sits when its lowest corner or edge touches the felt
	function rest(m, h) { return h * (Math.abs(m[2][0]) + Math.abs(m[2][1]) + Math.abs(m[2][2])); }
	function draw(die, h) {
		var m = qMat(die.q), c = die.c;
		die.el.style.transform = 'matrix3d(' + [m[0][0], m[1][0], m[2][0], 0, m[0][1], m[1][1], m[2][1], 0, m[0][2], m[1][2], m[2][2], 0,
			c[0].toFixed(2), c[1].toFixed(2), c[2].toFixed(2), 1].map(function (x) { return typeof x === 'number' ? +x.toFixed(5) : x; }).join(',') + ')';
		for (var v = 1; v <= 6; v++) {
			var n = mv(m, NORMAL[v]), lit = Math.max(0, dot(n, LIGHT)), gl = Math.pow(Math.max(0, dot(n, HALF)), 18);
			var st = die.faces[v].style;
			st.setProperty('--d', (0.42 * (1 - lit)).toFixed(3));
			st.setProperty('--g', (0.12 + 0.55 * gl).toFixed(3));
		}
		// its shadow on the felt: under the die, pushed away from the lamp, softer and paler as it rises
		var air = Math.max(0, c[2] - h), k = 1 + air / (h * 5), o = 0.62 * Math.max(0, 1 - air / (h * 7));
		die.sh.style.transform = 'translate3d(' + (c[0] - LIGHT[0] / LIGHT[2] * air * 0.6).toFixed(1) + 'px,' + (c[1] - LIGHT[1] / LIGHT[2] * air * 0.6).toFixed(1) + 'px,0.5px) scale(' + k.toFixed(3) + ')';
		die.sh.style.opacity = o.toFixed(3);
	}

	/* ---------- the popup ---------- */
	var won = false, rolled = false, busy = false, hinted = false;
	var veil = el('div', 'fkd-veil');
	veil.setAttribute('role', 'dialog'); veil.setAttribute('aria-modal', 'true'); veil.setAttribute('aria-labelledby', 'fkdTitle');
	var card = el('div', 'fkd-card'); card.tabIndex = -1; veil.appendChild(card);
	var x = el('button', 'fkd-x', '×'); x.type = 'button'; x.setAttribute('aria-label', 'Close'); card.appendChild(x);
	if (demo) { var tag = el('div', 'fkd-demo', 'Preview'); tag.appendChild(el('span', null, ' · no order placed')); card.appendChild(tag); }
	var title = el('h2', 'fkd-h', 'Order confirmed'); title.id = 'fkdTitle'; card.appendChild(title);
	card.appendChild(el('p', 'fkd-thanks', 'Thank you' + (D.first ? ', ' + D.first : '') + '. We are packing your sweets with care.'));

	var stage = el('div', 'fkd-stage'); stage.setAttribute('aria-hidden', 'true');
	var scene = el('div', 'fkd-scene'), tray = el('div', 'fkd-tray');
	tray.appendChild(el('div', 'fkd-rim')); tray.appendChild(el('div', 'fkd-lip'));
	var felt = el('div', 'fkd-felt'); felt.appendChild(el('span', 'fkd-mark', 'Fika')); tray.appendChild(felt);
	var glow = el('div', 'fkd-glow'); tray.appendChild(glow);
	var dice = [makeDie('snow'), makeDie('berry')];
	dice.forEach(function (d) { tray.appendChild(d.sh); });
	dice.forEach(function (d) { tray.appendChild(d.el); });
	scene.appendChild(tray); stage.appendChild(scene);
	var chip = el('div', 'fkd-chip'); stage.appendChild(chip);
	card.appendChild(stage);

	var play = el('div', 'fkd-play');
	play.appendChild(el('div', 'fkd-label', 'Your Christmas roll'));
	play.appendChild(el('p', 'fkd-lead', 'Roll two dice. If they add up to ' + D.sum + ', your candy is on us, up to ' + D.cap + '.'));
	var roll = el('button', 'fkd-roll'); roll.type = 'button';
	roll.innerHTML = '<span class="fkd-roll-ic" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="2.5" y="6.5" width="11" height="11" rx="2.6" transform="rotate(-12 8 12)"/><rect x="10.5" y="4.5" width="11" height="11" rx="2.6" transform="rotate(14 16 10)"/></svg></span><span class="fkd-roll-t">Roll the dice</span>';
	play.appendChild(roll);
	var hint = el('p', 'fkd-hint', 'Your roll is waiting: it takes two seconds.'); hint.hidden = true; play.appendChild(hint);
	card.appendChild(play);

	var res = el('div', 'fkd-res'); res.hidden = true; res.tabIndex = -1;
	var rh = el('h3', 'fkd-rh'), rp = el('p', 'fkd-rp');
	res.appendChild(rh); res.appendChild(rp); card.appendChild(res);

	var after = el('div', 'fkd-after'); after.hidden = true;
	var box = el('div', 'fkd-sum'); after.appendChild(box);
	if (D.email) { after.appendChild(el('p', 'fkd-note', 'Your receipt is on its way to ' + D.email + '.')); }
	var go = el('button', 'fkd-go', 'Keep shopping'); go.type = 'button'; after.appendChild(go);
	if (D.account) { var my = el('a', 'fkd-link', 'See my orders'); my.href = D.account; after.appendChild(my); }
	var again = null;
	if (demo) { again = el('button', 'fkd-again', 'Roll again (preview)'); again.type = 'button'; after.appendChild(again); }
	card.appendChild(after);
	var live = el('div', 'fkd-sr'); live.setAttribute('aria-live', 'polite'); card.appendChild(live);

	/* ---------- sizes, and where the dice wait ---------- */
	var S = 56, H = 28, W = 300, DEP = 210;
	function measure() {
		var w = stage.clientWidth || 300;
		S = w >= 380 ? 62 : (w >= 330 ? 58 : 52); H = S / 2;
		W = tray.clientWidth || w; DEP = tray.clientHeight || 210;
		card.style.setProperty('--fkd-s', S + 'px');
		card.style.setProperty('--fkd-tilt', TILT + 'deg');
	}
	function home(i) { return [(i ? 1 : -1) * S * 0.95, DEP / 2 - S * 0.78, H]; }
	// where the card sits: placed once, so that it is centred and the result (which makes it taller) still fits below
	// without moving it; the tray never jumps. The height with the result is measured unseen, with the longest words.
	var gap = null, tall = 0;
	function tallest() {
		if (rolled) { return card.offsetHeight; }
		rh.textContent = '$30.00 off your candy';
		rp.textContent = '6 + 6 = 12, the top prize of the Christmas dice. Your new total is $99.99, cash on delivery.';
		for (var i = 0; i < 5; i++) { box.appendChild(row('Total, cash on delivery', '$99.99')); }
		play.hidden = true; res.hidden = false; after.hidden = false;
		var h = card.offsetHeight;
		play.hidden = false; res.hidden = true; after.hidden = true;
		rh.textContent = ''; rp.textContent = ''; box.innerHTML = '';
		return h;
	}
	function seat() {
		var room = veil.clientHeight - 28, h = card.offsetHeight;
		if (gap === null) { gap = Math.min((room - h) / 2, room - Math.min(room, tall)); }
		gap = Math.max(0, Math.min(gap, room - h));
		card.style.marginTop = Math.round(gap) + 'px';
	}

	/* ---------- the dice waiting: resting on the felt, now and then a little hop ---------- */
	var raf = 0, idleOn = false, t0 = 0;
	function idle() {
		idleOn = true; t0 = performance.now();
		dice.forEach(function (d, i) {
			d.base = d.q; d.at = d.c.slice(); d.hop = 1.2 + i * 1.5;
		});
		if (!raf) { raf = requestAnimationFrame(tick); }
	}
	function tick(now) {
		raf = 0;
		if (!idleOn) { return; }
		var t = (now - t0) / 1000;
		dice.forEach(function (d, i) {
			var p = ((t - d.hop) % 3.6 + 3.6) % 3.6, q = d.base, z = 0;
			if (!reduce && t > d.hop && p < 0.42) {
				var u = p / 0.42;
				z = 4 * H * 0.42 * u * (1 - u);
				q = qMul(qAx([1, 0, 0], Math.sin(u * Math.PI * 2) * 0.16 * (1 - u)), d.base);
			}
			d.q = q; d.c = [d.at[0], d.at[1], rest(qMat(q), H) + z];
			draw(d, H);
		});
		raf = requestAnimationFrame(tick);
	}

	/* ---------- a throw that lands on the numbers a and b ----------
	   Thrown away from the customer with backspin: the die flies to the back of the tray, comes down there, bounces
	   twice coming back a little, then rolls once over its front edge onto the number. */
	function plan(d, i, v) {
		var side = i ? 1 : -1;
		// each die ends turned a little towards its own side, so that the last roll brings the two in towards each other
		var qEnd = qMul(qAx([0, 0, 1], side * rnd(0.06, 0.38)), UP[v]), mEnd = qMat(qEnd);
		// the last roll is towards the customer: a turn about the side face that points most to the left (-x)
		var best = null;
		[1, 2, 3, 4, 5, 6].forEach(function (k) {
			var n = mv(mEnd, NORMAL[k]);
			if (Math.abs(n[2]) > 0.5) { return; }
			if (!best || n[0] < best[0]) { best = n; }
		});
		var axis = unit([best[0], best[1], 0]), dir = cross(axis, [0, 0, 1]); // the roll moves the die along dir
		// on the felt, a die stays at least 1.15 dice from the back edge: any further back and, seen from the front, its
		// top would show above the tray's back rim (it would look off the tray). The first touch is there, at the back;
		// the two bounces bring it a little forward and the last roll (one die length) into the front half.
		var hitY = -DEP / 2 + S * rnd(1.15, 1.3), landY = hitY + S * rnd(0.04, 0.12);
		var shift = Math.min(0, DEP / 2 - S * 0.8 - (landY + dir[1] * S));    // keeps the end clear of the front rim
		var end = [side * S * rnd(0.8, 1), landY + dir[1] * S + shift, H];
		var land = [end[0] - dir[0] * S, end[1] - dir[1] * S, H];              // where it comes down last, one roll before the end
		var hit = [land[0] + side * rnd(0, 0.18) * S, Math.min(land[1], hitY + shift), H]; // the first touch, at the back
		var t1 = rnd(0.45, 0.48), r = rnd(0.22, 0.27), t2 = t1 + t1 * Math.sqrt(r), t3 = Math.min(0.86, t2 + t1 * r);
		var qPre = qMul(qAx(axis, -Math.PI / 2), qEnd), from = between(d.q, qPre);
		var spin = Math.PI * 2 * (Math.random() < 0.5 ? 2 : 3);
		// the spin slows down so that, at the last bounce, it turns as fast as the roll that follows
		var k = Math.max(0, Math.min(0.6, 1 - (Math.PI / 2) * (1.4 / 0.8) * t3 / ((1 - t3) * spin)));
		return {
			q0: d.q, c0: d.c.slice(), qPre: qPre, ax: from.ax, ang: from.ang + (Math.random() < 0.6 ? Math.PI * 2 : 0),
			axis: axis, dir: dir, hit: hit, land: land, end: end, t1: t1, t2: t2, t3: t3, r: r, top: S * rnd(1, 1.15),
			spin: spin, k: k, bend: side * rnd(0, 0.25) * S, delay: i ? rnd(0.02, 0.07) : 0
		};
	}
	function airAt(p, t) {
		if (t < p.t1) { return 4 * p.top * t * (p.t1 - t) / (p.t1 * p.t1); }
		if (t < p.t2) { return 4 * p.top * p.r * (t - p.t1) * (p.t2 - t) / ((p.t2 - p.t1) * (p.t2 - p.t1)); }
		if (t < p.t3) { return 4 * p.top * p.r * p.r * (t - p.t2) * (p.t3 - t) / ((p.t3 - p.t2) * (p.t3 - p.t2)); }
		return 0;
	}
	// where it is over the felt: straight to the back wall in the first flight (a little curve outwards), then back
	// towards the middle, slower at each bounce
	function overAt(p, t) {
		if (t < p.t1) {
			var u = t / p.t1;
			return [p.c0[0] + (p.hit[0] - p.c0[0]) * u + Math.sin(u * Math.PI) * p.bend, p.c0[1] + (p.hit[1] - p.c0[1]) * u];
		}
		var f = t < p.t2 ? 0.72 * (t - p.t1) / (p.t2 - p.t1) : Math.min(1, 0.72 + 0.28 * (t - p.t2) / (p.t3 - p.t2));
		return [p.hit[0] + (p.land[0] - p.hit[0]) * f, p.hit[1] + (p.land[1] - p.hit[1]) * f];
	}
	function place(d, p, t) {
		if (t <= p.t3) {
			var u = t / p.t3, sm = u * u * (3 - 2 * u);
			var spin = p.spin * (u * (1 + p.k) - p.k * u * u);
			d.q = qMul(qAx(p.axis, spin), qMul(qAx(p.ax, p.ang * sm), p.q0));
			var o = overAt(p, t);
			d.c = [o[0], o[1], rest(qMat(d.q), H) + airAt(p, t)];
			return;
		}
		// the roll: over the front bottom edge, landing flat on the number; then a small rock back and still
		var tau = (t - p.t3) / (1 - p.t3), phi;
		if (tau < 0.8) { var s2 = tau / 0.8; phi = (Math.PI / 2) * (1.4 * s2 - s2 * s2 + 0.6 * s2 * s2 * s2); }
		else { var y = (tau - 0.8) / 0.2; phi = Math.PI / 2 - 0.07 * Math.sin(y * Math.PI) * (1 - y * 0.5); }
		d.q = qMul(qAx(p.axis, phi), p.qPre);
		var piv = [p.land[0] + p.dir[0] * H, p.land[1] + p.dir[1] * H, 0];
		var off = mv(qMat(qAx(p.axis, phi)), [-p.dir[0] * H, -p.dir[1] * H, H]);
		d.c = [piv[0] + off[0], piv[1] + off[1], off[2]];
	}
	function throwDice(a, b, done) {
		idleOn = false;
		if (raf) { cancelAnimationFrame(raf); raf = 0; }
		var vals = [a, b];
		if (reduce) {
			dice.forEach(function (d, i) {
				var e = plan(d, i, vals[i]).end;
				d.q = qMul(qAx([0, 0, 1], rnd(-0.3, 0.3)), UP[vals[i]]); d.c = [e[0], e[1], H]; draw(d, H);
			});
			stage.classList.add('fkd-fade');
			setTimeout(function () { stage.classList.remove('fkd-fade'); done(); }, 260);
			return;
		}
		var plans = dice.map(function (d, i) { return plan(d, i, vals[i]); });
		var T = 1850, start = performance.now();
		stage.classList.add('fkd-rolling');
		function step(now) {
			var all = true;
			dice.forEach(function (d, i) {
				var p = plans[i], t = Math.max(0, Math.min(1, (now - start) / T - p.delay));
				if ((now - start) / T - p.delay < 1) { all = false; }
				place(d, p, t); draw(d, H);
			});
			if (all) {
				dice.forEach(function (d, i) { place(d, plans[i], 1); draw(d, H); });
				stage.classList.remove('fkd-rolling');
				done();
				return;
			}
			requestAnimationFrame(step);
		}
		requestAnimationFrame(step);
	}
	// a win: both dice jump and turn once around, still showing their numbers
	function twirl() {
		if (reduce) { return; }
		var base = dice.map(function (d) { return { q: d.q, c: d.c.slice() }; }), start = performance.now(), T = 720;
		function step(now) {
			var u = Math.min(1, (now - start) / T), e = u < 1 ? u : 1;
			dice.forEach(function (d, i) {
				var lift = 4 * S * 0.55 * e * (1 - e), turn = (i ? -1 : 1) * Math.PI * 2 * (1 - Math.pow(1 - e, 2.2));
				d.q = qMul(qAx([0, 0, 1], turn), base[i].q); d.c = [base[i].c[0], base[i].c[1], base[i].c[2] + lift]; draw(d, H);
			});
			if (u < 1) { requestAnimationFrame(step); }
		}
		requestAnimationFrame(step);
	}

	/* ---------- the result ---------- */
	function burst() {
		if (reduce) { return; }
		var r = stage.getBoundingClientRect(), wrap = el('div', 'fkd-burst');
		wrap.style.left = (r.left + r.width / 2) + 'px'; wrap.style.top = (r.top + r.height * 0.52) + 'px';
		var toon = window.FIKA_CARTOON, slugs = (window.FIKA_CARTOON_SLUGS || []).slice().sort(function () { return Math.random() - 0.5; }).slice(0, 10);
		var bits = [];
		slugs.forEach(function (s) { if (toon) { bits.push({ html: toon(s), cls: 'toon' }); } });
		for (var i = 0; i < 22; i++) { bits.push({ cls: pick(['red', 'gold', 'pine', 'cream', 'gold']) + (i % 4 ? '' : ' star') }); }
		bits.forEach(function (b, i) {
			var n = el('i', 'fkd-bit ' + b.cls), ang = (i / bits.length) * Math.PI * 2 + rnd(-0.2, 0.2), dist = rnd(120, 230);
			if (b.html) { n.innerHTML = b.html; }
			n.style.cssText = '--dx:' + Math.round(Math.cos(ang) * dist) + 'px;--dy:' + Math.round(Math.sin(ang) * dist * 0.85 - 40) + 'px;--r:' + Math.round(rnd(-540, 540)) + 'deg;animation-delay:' + (i * 0.012).toFixed(3) + 's';
			wrap.appendChild(n);
		});
		veil.appendChild(wrap);
		setTimeout(function () { if (wrap.parentNode) { wrap.parentNode.removeChild(wrap); } }, 2600);
	}
	function row(label, value, cls) {
		var r = el('div', cls || ''), l = el('span', null, label), v = el('b');
		if (value && value.nodeType) { v.appendChild(value); } else { v.textContent = value; }
		r.appendChild(l); r.appendChild(v); return r;
	}
	function show(a, b, n) {
		var sum = a + b, win = sum === D.sum, cod = !!D.cod;
		var off = win ? n.off : 0, total = win ? n.after : n.before;
		won = win; rolled = true;
		chip.textContent = a + ' + ' + b + ' = ' + sum;
		chip.className = 'fkd-chip on' + (win ? ' win' : '');
		card.classList.toggle('fkd-won', win);
		if (win) {
			var full = n.left <= 0.004;
			rh.textContent = full ? 'Your candy is on us' : money(off) + ' off your candy';
			rp.textContent = full
				? a + ' + ' + b + ' = ' + sum + '. We have taken ' + money(off) + ' off, so you pay only the delivery: ' + money(total) + (cod ? ', cash on delivery.' : '.')
				: a + ' + ' + b + ' = ' + sum + ', the top prize of the Christmas dice. Your new total is ' + money(total) + (cod ? ', cash on delivery.' : '.');
			glow.classList.add('on'); burst(); twirl();
		} else {
			rh.textContent = sum === D.sum - 1 || sum === D.sum + 1 ? 'One away from ' + D.sum : 'Not a ' + D.sum + ' this time';
			rp.textContent = a + ' + ' + b + ' = ' + sum + '. Every order while Christmas lasts gets a fresh roll.';
		}
		box.innerHTML = '';
		box.appendChild(row('Order', '#' + D.number));
		box.appendChild(row('Your bag', D.weight));
		if (win) { box.appendChild(row('Christmas dice', '−' + money(off), 'is-dice')); }
		var tv = document.createElement('span');
		if (win) { var was = el('s', null, money(n.before)); tv.appendChild(was); tv.appendChild(document.createTextNode(' ')); }
		tv.appendChild(document.createTextNode(money(total)));
		box.appendChild(row(cod ? 'Total, cash on delivery' : 'Total', tv, 'is-total'));
		box.appendChild(row('Delivery', D.days));
		play.hidden = true; res.hidden = false; after.hidden = false;
		card.classList.add('fkd-done');
		seat();
		live.textContent = rh.textContent + '. ' + rp.textContent;
		setTimeout(function () { try { res.focus({ preventScroll: true }); } catch (e) { res.focus(); } }, 60);
	}
	function numbers() {
		// the money for this order (a preview makes up its own bag)
		if (!demo) { return { off: D.off, after: D.total, before: D.before, left: D.left }; }
		var off = Math.min(D.capn, D.candy);
		return { off: off, after: D.candy + D.delivn - off, before: D.candy + D.delivn, left: D.candy - off };
	}
	function go1() {
		if (busy) { return; }
		var a = D.a, b = D.b;
		if (demo) {
			if (demo === 'win') { var w = pick([[1, 5], [2, 4], [3, 3], [4, 2], [5, 1]]); a = w[0]; b = w[1]; }
			else if (demo === 'lose') { do { a = 1 + Math.floor(Math.random() * 6); b = 1 + Math.floor(Math.random() * 6); } while (a + b === D.sum); }
			else { a = 1 + Math.floor(Math.random() * 6); b = 1 + Math.floor(Math.random() * 6); }
		}
		busy = true; hint.hidden = true;
		roll.disabled = true; roll.querySelector('.fkd-roll-t').textContent = 'Rolling…';
		if (rolled) {
			// preview only: back to the start for another throw
			res.hidden = true; after.hidden = true; play.hidden = false; chip.className = 'fkd-chip';
			glow.classList.remove('on'); card.classList.remove('fkd-won', 'fkd-done');
		}
		throwDice(a, b, function () {
			setTimeout(function () { busy = false; show(a, b, numbers()); }, reduce ? 0 : 140);
		});
	}
	roll.addEventListener('click', go1);
	stage.addEventListener('click', function () { if (!rolled) { go1(); } });
	if (again) {
		again.addEventListener('click', function () {
			roll.disabled = false; roll.querySelector('.fkd-roll-t').textContent = 'Roll the dice';
			go1();
		});
	}

	/* ---------- opening and closing ---------- */
	function close() {
		if (!rolled && !hinted && !busy) {
			// the first close before the throw: a gentle reminder, the next one closes
			hinted = true; hint.hidden = false;
			roll.classList.remove('fkd-nudge'); void roll.offsetWidth; roll.classList.add('fkd-nudge');
			try { roll.focus({ preventScroll: true }); } catch (e) { roll.focus(); }
			return;
		}
		idleOn = false;
		veil.classList.remove('on');
		document.removeEventListener('keydown', key);
		setTimeout(function () { if (veil.parentNode) { veil.parentNode.removeChild(veil); } }, 320);
	}
	function key(e) {
		if (e.key === 'Escape') { close(); return; }
		if (e.key !== 'Tab') { return; }
		var f = [].filter.call(card.querySelectorAll('button, a[href], [tabindex="-1"]'), function (n) { return n.offsetParent !== null && !n.disabled && n.tabIndex >= 0; });
		if (!f.length) { return; }
		var first = f[0], last = f[f.length - 1];
		if (e.shiftKey && (document.activeElement === first || !card.contains(document.activeElement))) { e.preventDefault(); last.focus(); }
		else if (!e.shiftKey && (document.activeElement === last || !card.contains(document.activeElement))) { e.preventDefault(); first.focus(); }
	}
	veil.addEventListener('click', function (e) { if (e.target === veil || e.target === x || e.target === go) { close(); } });
	function open() {
		// the usual "Order confirmed" popup, if it opened anyway (no session storage in this browser)
		[].forEach.call(document.querySelectorAll('.fkoc-veil'), function (n) { n.parentNode.removeChild(n); });
		document.body.appendChild(veil);
		measure(); tall = tallest(); seat();
		dice.forEach(function (d, i) {
			d.q = qMul(qAx([0, 0, 1], rnd(-0.25, 0.25)), UP[1 + Math.floor(Math.random() * 6)]);
			d.c = home(i); draw(d, H);
		});
		idle();
		document.addEventListener('keydown', key);
		requestAnimationFrame(function () {
			veil.classList.add('on');
			try { roll.focus({ preventScroll: true }); } catch (e) { roll.focus(); }
		});
		// the usual popup is drawn on "load" too: take it away if it still came
		if (window.MutationObserver) {
			var mo = new MutationObserver(function () { [].forEach.call(document.querySelectorAll('.fkoc-veil'), function (n) { n.parentNode.removeChild(n); }); });
			mo.observe(document.body, { childList: true });
			setTimeout(function () { mo.disconnect(); }, 4000);
		}
		window.addEventListener('resize', function () {
			if (!veil.parentNode) { return; }
			var s0 = S; measure(); tall = tallest(); gap = null; seat();
			if (S !== s0 && !busy) { dice.forEach(function (d, i) { d.c = rolled ? [d.c[0] * S / s0, d.c[1], H] : home(i); draw(d, H); }); if (!rolled) { idle(); } }
		});
	}
	if (document.readyState === 'complete') { open(); } else { window.addEventListener('load', open); }
})();
