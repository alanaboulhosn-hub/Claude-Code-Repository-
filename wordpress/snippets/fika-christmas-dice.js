/* Fika Christmas dice: the throw after an order (home page, right after "Place order").
   The data (window.FIKA_DICE_ROLL) is printed by fika-christmas-dice.php: the order's details and the throw the server
   made when the order was placed (a + b). These dice only show that throw: nothing on this page can change it.
   Two 3D dice thrown onto a felt tray: they tumble, bounce, tip over an edge and settle on the server's numbers.
   The throw is worked out here; the dice are drawn by three.js (WebGL, loaded when the popup opens) as glossy resin
   dice, and by CSS 3D (each face shaded from its angle to the lamp) until then, or if WebGL is not there.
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

	var G = { on: false };                                 // the WebGL dice, once three.js has loaded (below)

	/* ---------- a die: six faces with pips, and three inner planes that fill the rounded edges ---------- */
	function makeDie(kind) {
		var d = el('div', 'fkd-die fkd-' + kind), faces = {};
		for (var v = 1; v <= 6; v++) {
			var f = el('b', 'f' + v);
			for (var i = 0; i < 9; i++) { f.appendChild(el(PIPS[v].indexOf(i) > -1 ? 'i' : 'u')); }
			faces[v] = f; d.appendChild(f);
		}
		for (var k = 0; k < 3; k++) { d.appendChild(el('em')); }
		return { el: d, kind: kind, faces: faces, q: [1, 0, 0, 0], c: [0, 0, 0], sh: el('div', 'fkd-sh') };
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
		if (G.on) { glPut(die); }
	}

	/* ---------- the popup ---------- */
	var won = false, rolled = false, busy = false, hinted = false;
	var veil = el('div', 'fkd-veil');
	veil.setAttribute('role', 'dialog'); veil.setAttribute('aria-modal', 'true'); veil.setAttribute('aria-labelledby', 'fkdTitle');
	var card = el('div', 'fkd-card'); card.tabIndex = -1; veil.appendChild(card);
	var x = el('button', 'fkd-x', '×'); x.type = 'button'; x.setAttribute('aria-label', 'Close'); card.appendChild(x);
	if (demo) { var tag = el('div', 'fkd-demo', 'Preview'); tag.appendChild(el('span', null, ' · no order placed')); card.appendChild(tag); }
	var title = el('h2', 'fkd-h', 'Order confirmed'); title.id = 'fkdTitle'; card.appendChild(title);
	var thanks = el('p', 'fkd-thanks', 'Thank you' + (D.first ? ', ' + D.first : '') + '. We are packing your sweets with care.'); card.appendChild(thanks);

	var stage = el('div', 'fkd-stage'); stage.setAttribute('aria-hidden', 'true');
	var scene = el('div', 'fkd-scene'), tray = el('div', 'fkd-tray');
	tray.appendChild(el('div', 'fkd-rim')); tray.appendChild(el('div', 'fkd-lip'));
	var felt = el('div', 'fkd-felt'); felt.appendChild(el('span', 'fkd-belt')); felt.appendChild(el('span', 'fkd-mark', 'Fika')); tray.appendChild(felt);
	var glow = el('div', 'fkd-glow'); tray.appendChild(glow);
	var dice = [makeDie('pink'), makeDie('blue')];
	dice.forEach(function (d) { tray.appendChild(d.sh); });
	dice.forEach(function (d) { tray.appendChild(d.el); });
	scene.appendChild(tray); stage.appendChild(scene);
	var chip = el('div', 'fkd-chip'); stage.appendChild(chip);
	card.appendChild(stage);

	var play = el('div', 'fkd-play');
	play.appendChild(el('div', 'fkd-label', 'Your Christmas roll'));
	// the owner's words; the small line under them keeps the promise exact (candy up to the cap, delivery paid)
	play.appendChild(el('p', 'fkd-lead', 'It is time to test your Christmas luck. Get a ' + D.sum + ' and get your order for free.'));
	play.appendChild(el('p', 'fkd-fine', 'Two dice, added together. Free candy up to ' + D.cap + '; delivery is paid as usual.'));
	var roll = el('button', 'fkd-roll'); roll.type = 'button';
	roll.innerHTML = '<span class="fkd-roll-ic" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="2.5" y="6.5" width="11" height="11" rx="2.6" transform="rotate(-12 8 12)"/><rect x="10.5" y="4.5" width="11" height="11" rx="2.6" transform="rotate(14 16 10)"/></svg></span><span class="fkd-roll-t">Roll the dice</span>';
	play.appendChild(roll);
	var hint = el('p', 'fkd-hint', 'Your roll is waiting: it takes two seconds.'); hint.hidden = true; play.appendChild(hint);
	card.appendChild(play);

	var res = el('div', 'fkd-res'); res.hidden = true; res.tabIndex = -1;
	var rh = el('h3', 'fkd-rh'), rp = el('p', 'fkd-rp');
	res.appendChild(rh); res.appendChild(rp); card.appendChild(res);

	var after = el('div', 'fkd-after'); after.hidden = true;
	after.appendChild(el('div', 'fkd-label fkd-conf', 'Your order confirmation'));
	var box = el('div', 'fkd-sum'); after.appendChild(box);
	if (D.email) { after.appendChild(el('p', 'fkd-note', 'Your receipt is on its way to ' + D.email + '.')); }
	// the owner: after the roll, thank them and show the confirmation; nothing sends them off to shop.
	// The button only closes the popup and brings the order page underneath back to its top.
	var go = el('button', 'fkd-go', 'See my order details'); go.type = 'button'; after.appendChild(go);
	var again = null;
	if (demo) { again = el('button', 'fkd-again', 'Roll again (preview)'); again.type = 'button'; after.appendChild(again); }
	card.appendChild(after);
	var live = el('div', 'fkd-sr'); live.setAttribute('aria-live', 'polite'); card.appendChild(live);

	/* ---------- the dice drawn for real: three.js (WebGL), loaded only when this popup opens ----------
	   The same throw as above; only the drawing changes. A canvas lies over the tray and draws the two dice as solid
	   resin dice: rounded edges and corners, drilled and painted pips, a glossy clear coat, a studio light and its
	   reflections, and a real shadow on the felt. Its camera matches the CSS perspective of the tray exactly, so the
	   dice sit where the CSS dice would. If three.js does not load, or the phone has no WebGL, the CSS dice stay. */
	var THREE_URL = 'https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.min.js';
	var GL_TOP = 50;                                       // the canvas reaches this far above the tray's box (dice in the air)
	function glLoad() {
		if (G.on || G.loading) { return; }
		try { if (!('noModule' in document.createElement('script'))) { return; } } catch (e) { return; }
		G.loading = true;
		function ready() {
			window.removeEventListener('fkd-three', ready);
			var T = window.__fkdThree;
			(function start() {
				if (!T || !veil.parentNode) { return; }
				if (busy) { setTimeout(start, 250); return; }    // never swap the dice in the middle of a throw
				try { glStart(T); } catch (e) { glStop(); }
			})();
		}
		if (window.__fkdThree) { ready(); return; }
		window.addEventListener('fkd-three', ready);
		var s = document.createElement('script'); s.type = 'module';
		s.textContent = 'import * as T from "' + THREE_URL + '";window.__fkdThree=T;window.dispatchEvent(new Event("fkd-three"));';
		document.head.appendChild(s);
	}
	// a studio around the dice, as light: a large soft lamp where LIGHT points, a weaker one opposite, a warm room
	function glEnv(T) {
		var w = 256, h = 128, data = new Float32Array(w * h * 4);
		function world(v) {                                // tray direction -> three.js world direction
			var a = TILT * Math.PI / 180, y = Math.cos(a) * v[1] - Math.sin(a) * v[2], z = Math.sin(a) * v[1] + Math.cos(a) * v[2];
			return unit([v[0], -y, z]);
		}
		var lamps = [
			{ d: world(LIGHT), size: 0.32, rgb: [9, 8.6, 8] },
			{ d: unit([-0.32, 0.92, 0.2]), size: 0.13, rgb: [3.2, 3.1, 3] },   // a lamp overhead: the glint on the top faces
			{ d: world(unit([0.75, -0.2, 0.62])), size: 0.42, rgb: [1.6, 1.7, 1.9] },
			{ d: world(unit([0.1, -0.9, 0.45])), size: 0.5, rgb: [1.1, 1.0, 0.9] }
		];
		for (var j = 0; j < h; j++) {
			var e = ((j + 0.5) / h - 0.5) * Math.PI;
			for (var i = 0; i < w; i++) {
				var th = ((i + 0.5) / w - 0.5) * Math.PI * 2, dir = [Math.cos(th) * Math.cos(e), Math.sin(e), Math.sin(th) * Math.cos(e)];
				var up = dir[1], k = (j * w + i) * 4;
				// the room: light from above, warm walls, dark below
				var r = 0.32 + 0.22 * Math.max(0, up), g = 0.28 + 0.2 * Math.max(0, up), b = 0.24 + 0.2 * Math.max(0, up);
				if (up < 0) { r *= 1 + up * 0.7; g *= 1 + up * 0.6; b *= 1 + up * 0.7; }
				lamps.forEach(function (L) {
					var c = Math.acos(Math.max(-1, Math.min(1, dot(dir, L.d)))), f = Math.exp(-Math.pow(c / L.size, 4));
					r += L.rgb[0] * f; g += L.rgb[1] * f; b += L.rgb[2] * f;
				});
				data[k] = r; data[k + 1] = g; data[k + 2] = b; data[k + 3] = 1;
			}
		}
		var t = new T.DataTexture(data, w, h, T.RGBAFormat, T.FloatType);
		t.mapping = T.EquirectangularReflectionMapping; t.magFilter = T.LinearFilter; t.minFilter = T.LinearFilter; t.needsUpdate = true;
		return t;
	}
	// one face picture per number, in a 3 x 2 sheet: the colour (body and painted pips) and the depth of the drilled pips
	function glFaces(T, kind, aniso) {
		var C = 512, pink = kind === 'pink';
		var body = pink ? '#f084b4' : '#0b4cb0', paint = pink ? ['#1c5fc4', '#0a4aa8', '#052f73'] : ['#ffffff', '#f6f1ea', '#c9c3bc'];
		var col = document.createElement('canvas'), dep = document.createElement('canvas');
		col.width = dep.width = C * 3; col.height = dep.height = C * 2;
		var a = col.getContext('2d'), b = dep.getContext('2d');
		a.fillStyle = body; a.fillRect(0, 0, C * 3, C * 2);
		// a faint mottle in the resin, so the faces are not flat colour
		for (var n = 0; n < (pink ? 900 : 300); n++) {
			a.fillStyle = pink ? 'rgba(255,255,255,' + (Math.random() * 0.035).toFixed(3) + ')' : 'rgba(120,170,255,' + (Math.random() * 0.018).toFixed(3) + ')';
			a.beginPath(); a.arc(Math.random() * C * 3, Math.random() * C * 2, 10 + Math.random() * 40, 0, Math.PI * 2); a.fill();
		}
		b.fillStyle = '#fff'; b.fillRect(0, 0, C * 3, C * 2);
		for (var v = 1; v <= 6; v++) {
			var x0 = ((v - 1) % 3) * C, y0 = Math.floor((v - 1) / 3) * C;
			PIPS[v].forEach(function (p) {
				var x = x0 + C / 2 + ((p % 3) - 1) * C * 0.265, y = y0 + C / 2 + (Math.floor(p / 3) - 1) * C * 0.265, R = C * (v === 1 ? 0.112 : 0.088);
				var gc = a.createRadialGradient(x - R * 0.2, y - R * 0.25, 0, x, y, R);
				gc.addColorStop(0, paint[0]); gc.addColorStop(0.7, paint[1]); gc.addColorStop(1, paint[2]);
				a.fillStyle = gc; a.beginPath(); a.arc(x, y, R, 0, Math.PI * 2); a.fill();
				var gd = b.createRadialGradient(x, y, 0, x, y, R * 1.04);
				gd.addColorStop(0, '#3a3a3a'); gd.addColorStop(0.55, '#5c5c5c'); gd.addColorStop(0.82, '#9a9a9a'); gd.addColorStop(0.96, '#f2f2f2'); gd.addColorStop(1, '#fff');
				b.fillStyle = gd; b.beginPath(); b.arc(x, y, R * 1.04, 0, Math.PI * 2); b.fill();
			});
		}
		var map = new T.CanvasTexture(col), bump = new T.CanvasTexture(dep);
		map.colorSpace = T.SRGBColorSpace;
		[map, bump].forEach(function (t) { t.flipY = false; t.anisotropy = aniso; });
		return { map: map, bump: bump };
	}
	// a die of size 1: a cube with rounded edges and corners (every face a fine grid, bent round near its edges)
	function glShape(T) {
		var h = 0.5, rr = 0.09, ts = [], i, j;
		for (i = 0; i <= 8; i++) { ts.push(-h + rr * i / 8); }
		for (i = 1; i < 6; i++) { ts.push(-(h - rr) + 2 * (h - rr) * i / 6); }
		for (i = 8; i >= 0; i--) { ts.push(h - rr * i / 8); }
		var axes = { 1: [[0, 0, 1], [1, 0, 0]], 6: [[0, 0, -1], [1, 0, 0]], 2: [[1, 0, 0], [0, 1, 0]], 5: [[-1, 0, 0], [0, 1, 0]],
			3: [[0, -1, 0], [1, 0, 0]], 4: [[0, 1, 0], [1, 0, 0]] };
		var pos = [], nor = [], uv = [], idx = [], N = ts.length;
		for (var v = 1; v <= 6; v++) {
			var nn = axes[v][0], uu = axes[v][1], vv = cross(nn, uu), base = pos.length / 3;
			var u0 = ((v - 1) % 3) / 3, v0 = Math.floor((v - 1) / 3) / 2;
			for (j = 0; j < N; j++) {
				for (i = 0; i < N; i++) {
					var a = ts[i], b = ts[j], p = [nn[0] * h + uu[0] * a + vv[0] * b, nn[1] * h + uu[1] * a + vv[1] * b, nn[2] * h + uu[2] * a + vv[2] * b];
					var c = p.map(function (q) { return Math.max(-(h - rr), Math.min(h - rr, q)); });
					var d = unit([p[0] - c[0], p[1] - c[1], p[2] - c[2]]);
					pos.push(c[0] + d[0] * rr, c[1] + d[1] * rr, c[2] + d[2] * rr);
					nor.push(d[0], d[1], d[2]);
					uv.push(u0 + (a + h) / (2 * h) / 3, v0 + (b + h) / (2 * h) / 2);
				}
			}
			for (j = 0; j < N - 1; j++) {
				for (i = 0; i < N - 1; i++) {
					var q0 = base + j * N + i;
					idx.push(q0, q0 + 1, q0 + N + 1, q0, q0 + N + 1, q0 + N);
				}
			}
		}
		var g = new T.BufferGeometry();
		g.setIndex(idx);
		g.setAttribute('position', new T.Float32BufferAttribute(pos, 3));
		g.setAttribute('normal', new T.Float32BufferAttribute(nor, 3));
		g.setAttribute('uv', new T.Float32BufferAttribute(uv, 2));
		return g;
	}
	function glStart(T) {
		var cv = document.createElement('canvas'); cv.className = 'fkd-cv';
		var r = new T.WebGLRenderer({ canvas: cv, antialias: true, alpha: true, powerPreference: 'low-power' });
		r.setClearColor(0x000000, 0);
		r.toneMapping = T.ACESFilmicToneMapping; r.toneMappingExposure = 1.05;
		r.shadowMap.enabled = true; r.shadowMap.type = T.VSMShadowMap;
		var sc = new T.Scene();
		// everything below is in the page's own pixels (x right, y down, z towards the eye): the root turns y up
		var root = new T.Group(); root.matrixAutoUpdate = false; root.matrix.makeScale(1, -1, 1); sc.add(root);
		var trayN = new T.Group(); trayN.matrixAutoUpdate = false; root.add(trayN);
		var pm = new T.PMREMGenerator(r), env = glEnv(T);
		sc.environment = pm.fromEquirectangular(env).texture; env.dispose(); pm.dispose();
		var key = new T.DirectionalLight(0xfff3e6, 1.6); key.castShadow = true;
		key.shadow.mapSize.set(512, 512); key.shadow.bias = -0.0005; key.shadow.radius = 9; key.shadow.blurSamples = 16;
		trayN.add(key); trayN.add(key.target);
		var catcher = new T.Mesh(new T.PlaneGeometry(1, 1), new T.ShadowMaterial({ color: 0x24020a, opacity: 0.6 }));
		catcher.receiveShadow = true; catcher.matrixAutoUpdate = false; trayN.add(catcher);
		var shape = glShape(T), aniso = r.capabilities.getMaxAnisotropy();
		dice.forEach(function (d) {
			var f = glFaces(T, d.kind, aniso);
			var mat = new T.MeshPhysicalMaterial({ map: f.map, bumpMap: f.bump, bumpScale: 3, roughness: 0.3, metalness: 0,
				clearcoat: 1, clearcoatRoughness: 0.05, envMapIntensity: 1 });
			var m = new T.Mesh(shape, mat); m.matrixAutoUpdate = false; m.castShadow = true; trayN.add(m);
			d.mesh = m; d.glKey = '';
		});
		cv.addEventListener('webglcontextlost', function (e) { e.preventDefault(); glStop(); });
		G = { on: true, T: T, r: r, sc: sc, cam: new T.PerspectiveCamera(), trayN: trayN, key: key, catcher: catcher, cv: cv, raf: 0 };
		scene.appendChild(cv);
		glSize();
		G.r.render(G.sc, G.cam);
		stage.classList.add('fkd-gl');
	}
	// sizes and the camera, from the page: the eye of the CSS perspective (720px, at 50% / -30% of the scene)
	function glSize() {
		var T = G.T, sw = scene.clientWidth, sh = scene.clientHeight, P = 720, top = GL_TOP;
		var ex = sw * 0.5, ey = sh * 0.3, near = 20, far = 4000;
		G.cv.style.cssText = 'top:' + (-top) + 'px;width:' + sw + 'px;height:' + (sh + top) + 'px';
		G.r.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
		G.r.setSize(sw, sh + top, false);
		G.cam.position.set(ex, ey, P); G.cam.updateMatrixWorld();
		G.cam.projectionMatrix.makePerspective(-ex * near / P, (sw - ex) * near / P, (top - ey) * near / P, (-sh - ey) * near / P, near, far);
		G.cam.projectionMatrixInverse.copy(G.cam.projectionMatrix).invert();
		// the tray: its box in the scene, leaning back about its bottom edge
		var tw = tray.offsetWidth, th = tray.offsetHeight, ox = tray.offsetLeft + tw / 2, oy = tray.offsetTop + th;
		var a = TILT * Math.PI / 180, R = new T.Matrix4().makeRotationX(a);
		G.trayN.matrix.makeTranslation(ox, oy, 0).multiply(R).multiply(new T.Matrix4().makeTranslation(-tw / 2, -th, 0));
		G.trayN.matrixWorldNeedsUpdate = true;
		G.tw = tw; G.th = th;
		G.catcher.matrix.makeTranslation(tw / 2, th / 2, 0.3).multiply(new T.Matrix4().makeScale(tw, th, 1));
		G.catcher.matrixWorldNeedsUpdate = true;
		var K = unit([-0.3, 0.22, 0.93]);                  // the shadow lamp: more overhead than LIGHT, for short shadows
		G.key.position.set(tw / 2 + K[0] * 900, th / 2 + K[1] * 900, K[2] * 900);
		G.key.target.position.set(tw / 2, th / 2, 0);
		var c = G.key.shadow.camera, ext = Math.max(tw, th) * 0.75;
		c.left = -ext; c.right = ext; c.top = ext; c.bottom = -ext; c.near = 300; c.far = 1600; c.updateProjectionMatrix();
		dice.forEach(function (d) { d.glKey = ''; glPut(d); });
	}
	function glPut(d) {
		var m = qMat(d.q), c = d.c, s = S, k = d.q.join() + c.join() + s;
		if (k === d.glKey) { return; }
		d.glKey = k;
		d.mesh.matrix.set(m[0][0] * s, m[0][1] * s, m[0][2] * s, G.tw / 2 + c[0],
			m[1][0] * s, m[1][1] * s, m[1][2] * s, G.th / 2 + c[1],
			m[2][0] * s, m[2][1] * s, m[2][2] * s, c[2],
			0, 0, 0, 1);
		d.mesh.matrixWorldNeedsUpdate = true;
		if (!G.raf) { G.raf = requestAnimationFrame(glFrame); }
	}
	function glFrame() {
		G.raf = 0;
		if (!G.on) { return; }
		try { G.r.render(G.sc, G.cam); } catch (e) { glStop(); }
	}
	function glStop() {
		var g = G;
		G = { on: false, loading: g.loading && !g.on };
		stage.classList.remove('fkd-gl');
		if (g.raf) { cancelAnimationFrame(g.raf); }
		if (g.r) {
			try {
				g.sc.traverse(function (o) { if (o.geometry) { o.geometry.dispose(); } if (o.material) { ['map', 'bumpMap'].forEach(function (t) { if (o.material[t]) { o.material[t].dispose(); } }); o.material.dispose(); } });
				if (g.sc.environment) { g.sc.environment.dispose(); }
				g.r.dispose(); g.r.forceContextLoss();
			} catch (e) {}
		}
		if (g.cv && g.cv.parentNode) { g.cv.parentNode.removeChild(g.cv); }
	}

	/* ---------- sizes, and where the dice wait ---------- */
	var S = 56, H = 28, W = 300, DEP = 210;
	function measure() {
		var w = stage.clientWidth || 300;
		S = w >= 380 ? 62 : (w >= 330 ? 58 : 52); H = S / 2;
		W = tray.clientWidth || w; DEP = tray.clientHeight || 210;
		card.style.setProperty('--fkd-s', S + 'px');
		card.style.setProperty('--fkd-tilt', TILT + 'deg');
		if (G.on) { glSize(); }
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
		var qEnd = qMul(qAx([0, 0, 1], side * rnd(0.3, 0.6)), UP[v]), mEnd = qMat(qEnd);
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
		title.textContent = 'Thank you for your order';
		thanks.textContent = (D.first ? D.first + ', w' : 'W') + 'e are packing your sweets with care.';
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
			glow.classList.remove('on'); card.classList.remove('fkd-won', 'fkd-done'); title.textContent = 'Order confirmed'; thanks.textContent = 'Thank you' + (D.first ? ', ' + D.first : '') + '. We are packing your sweets with care.';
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
		setTimeout(function () { glStop(); if (veil.parentNode) { veil.parentNode.removeChild(veil); } }, 320);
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
	veil.addEventListener('click', function (e) {
		if (e.target === veil || e.target === x || e.target === go) {
			close();
			if (e.target === go) { try { window.scrollTo({ top: 0, behavior: 'smooth' }); } catch (er) { window.scrollTo(0, 0); } }
		}
	});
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
		glLoad();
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
