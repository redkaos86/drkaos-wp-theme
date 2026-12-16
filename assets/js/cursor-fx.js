/**
 * DR.KAOS WP THEME - effetti che seguono il mouse.
 * Configurazione in window.drkaosFx (impostata da inc/cursor-effects.php).
 */
(function () {
	'use strict';

	var cfg = window.drkaosFx;
	if (!cfg || !window.matchMedia) { return; }
	if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) { return; }
	if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }

	var root = document.documentElement;
	var intensity = (cfg.intensity || 5) / 5; // 1 = valore medio
	var size = (cfg.size || 5) / 5;

	function paused() {
		var c = root.classList;
		return document.hidden || ['still', 'calm', 'cursor', 'sr'].some(function (k) { return c.contains('dka-' + k) || c.contains('a11y-' + k); });
	}

	function rgb(hex) {
		var h = hex.replace('#', '');
		if (h.length === 3) { h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2]; }
		return [parseInt(h.substr(0, 2), 16), parseInt(h.substr(2, 2), 16), parseInt(h.substr(4, 2), 16)];
	}
	var base = rgb(cfg.color);
	var rippleBase = rgb(cfg.rippleColor || cfg.color);

	function hue(h) {
		var f = function (n) {
			var k = (n + h * 6) % 6;
			return Math.round(255 * (1 - Math.max(0, Math.min(k, 4 - k, 1)) * 0.85));
		};
		return [f(5), f(3), f(1)];
	}
	function color(own) { return cfg.rainbow ? hue((performance.now() / 4000) % 1) : (own || base); }
	function rgba(c, a) { return 'rgba(' + c[0] + ',' + c[1] + ',' + c[2] + ',' + a + ')'; }

	function makeCanvas() {
		var c = document.createElement('canvas');
		c.className = 'dk-fx' + (cfg.blend === 'screen' ? ' is-screen' : '');
		c.setAttribute('aria-hidden', 'true');
		document.body.appendChild(c);
		return c;
	}

	/* ------------------------------------------------------------------ */
	/* Nebbia fluida: piccola simulazione di fluido in WebGL2             */
	/* ------------------------------------------------------------------ */
	function fog() {
		var canvas = makeCanvas();
		var gl = canvas.getContext('webgl2', { alpha: true, premultipliedAlpha: true, depth: false, antialias: false });
		if (!gl || !(gl.getExtension('EXT_color_buffer_float') || gl.getExtension('EXT_color_buffer_half_float'))) {
			canvas.remove();
			return flat('glow'); // browser senza supporto: ripiega sull'alone
		}

		var VS = '#version 300 es\nin vec2 p; out vec2 uv; void main(){ uv = p * .5 + .5; gl_Position = vec4(p, 0., 1.); }';
		var HEAD = '#version 300 es\nprecision highp float; precision highp sampler2D; in vec2 uv; out vec4 o; uniform vec2 px;\n';
		var NB = 'vec2 L = uv - vec2(px.x, 0.), R = uv + vec2(px.x, 0.), B = uv - vec2(0., px.y), T = uv + vec2(0., px.y);\n';
		var FS = {
			splat: 'uniform sampler2D s; uniform vec2 point; uniform vec3 value; uniform float radius, aspect;\nvoid main(){ vec2 d = uv - point; d.x *= aspect; o = vec4(texture(s, uv).xyz + value * exp(-dot(d, d) / radius), 1.); }',
			advect: 'uniform sampler2D vel, s; uniform float dt, decay, aspectFix;\nvoid main(){ vec2 c = uv - dt * texture(vel, uv).xy * px; o = texture(s, c) / (1. + decay * dt); }',
			curl: 'uniform sampler2D vel;\nvoid main(){ ' + NB + 'o = vec4(.5 * (texture(vel, R).y - texture(vel, L).y - texture(vel, T).x + texture(vel, B).x), 0., 0., 1.); }',
			vort: 'uniform sampler2D vel, cur; uniform float dt, force;\nvoid main(){ ' + NB + 'float C = texture(cur, uv).x; vec2 f = .5 * vec2(abs(texture(cur, T).x) - abs(texture(cur, B).x), abs(texture(cur, R).x) - abs(texture(cur, L).x)); f /= length(f) + .0001; f *= force * C; f.y *= -1.; o = vec4(clamp(texture(vel, uv).xy + f * dt, -1000., 1000.), 0., 1.); }',
			div: 'uniform sampler2D vel;\nvoid main(){ ' + NB + 'o = vec4(.5 * (texture(vel, R).x - texture(vel, L).x + texture(vel, T).y - texture(vel, B).y), 0., 0., 1.); }',
			pres: 'uniform sampler2D p, d;\nvoid main(){ ' + NB + 'o = vec4((texture(p, L).x + texture(p, R).x + texture(p, B).x + texture(p, T).x - texture(d, uv).x) * .25, 0., 0., 1.); }',
			grad: 'uniform sampler2D p, vel;\nvoid main(){ ' + NB + 'o = vec4(texture(vel, uv).xy - vec2(texture(p, R).x - texture(p, L).x, texture(p, T).x - texture(p, B).x), 0., 1.); }',
			scale: 'uniform sampler2D s; uniform float k;\nvoid main(){ o = texture(s, uv) * k; }',
			show: 'uniform sampler2D s; uniform float opacity;\nvoid main(){ vec3 c = texture(s, uv).rgb; float m = max(c.r, max(c.g, c.b)); float a = clamp(m, 0., 1.) * opacity; o = vec4(c / max(m, .0001) * a, a); }'
		};

		function compile(type, src) {
			var s = gl.createShader(type);
			gl.shaderSource(s, src);
			gl.compileShader(s);
			return s;
		}
		var vs = compile(gl.VERTEX_SHADER, VS), programs = {};
		Object.keys(FS).forEach(function (k) {
			var p = gl.createProgram();
			gl.attachShader(p, vs);
			gl.attachShader(p, compile(gl.FRAGMENT_SHADER, HEAD + FS[k]));
			gl.bindAttribLocation(p, 0, 'p');
			gl.linkProgram(p);
			var u = {};
			var n = gl.getProgramParameter(p, gl.ACTIVE_UNIFORMS) || 0;
			for (var i = 0; i < n; i++) {
				var name = gl.getActiveUniform(p, i).name;
				u[name] = gl.getUniformLocation(p, name);
			}
			programs[k] = { p: p, u: u, ok: gl.getProgramParameter(p, gl.LINK_STATUS) };
		});
		if (Object.keys(programs).some(function (k) { return !programs[k].ok; })) {
			canvas.remove();
			return flat('glow');
		}

		var buf = gl.createBuffer();
		gl.bindBuffer(gl.ARRAY_BUFFER, buf);
		gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
		gl.enableVertexAttribArray(0);
		gl.vertexAttribPointer(0, 2, gl.FLOAT, false, 0, 0);

		function target(w, h, internal, format) {
			var tex = gl.createTexture();
			gl.bindTexture(gl.TEXTURE_2D, tex);
			gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
			gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
			gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
			gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
			gl.texImage2D(gl.TEXTURE_2D, 0, internal, w, h, 0, format, gl.HALF_FLOAT, null);
			var fbo = gl.createFramebuffer();
			gl.bindFramebuffer(gl.FRAMEBUFFER, fbo);
			gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, tex, 0);
			return { tex: tex, fbo: fbo, w: w, h: h };
		}
		function pair(w, h, internal, format) {
			var a = target(w, h, internal, format), b = target(w, h, internal, format);
			return { w: w, h: h, get read() { return a; }, get write() { return b; }, swap: function () { var t = a; a = b; b = t; } };
		}

		var vel, dye, pres, div, cur, aspect = 1;
		function resize() {
			aspect = window.innerWidth / Math.max(1, window.innerHeight);
			// La nebbia è sfumata: basta una tela a risoluzione ridotta.
			canvas.width = Math.max(2, Math.round(window.innerWidth * 0.6));
			canvas.height = Math.max(2, Math.round(window.innerHeight * 0.6));
			var sim = function (r) { return aspect >= 1 ? [Math.round(r * aspect), r] : [r, Math.round(r / aspect)]; };
			var s = sim(128), d = sim(384);
			vel = pair(s[0], s[1], gl.RG16F, gl.RG);
			dye = pair(d[0], d[1], gl.RGBA16F, gl.RGBA);
			pres = pair(s[0], s[1], gl.R16F, gl.RED);
			div = target(s[0], s[1], gl.R16F, gl.RED);
			cur = target(s[0], s[1], gl.R16F, gl.RED);
		}

		function run(name, out, textures, values) {
			var pr = programs[name];
			gl.useProgram(pr.p);
			var unit = 0;
			Object.keys(textures).forEach(function (k) {
				gl.activeTexture(gl.TEXTURE0 + unit);
				gl.bindTexture(gl.TEXTURE_2D, textures[k].tex);
				gl.uniform1i(pr.u[k], unit++);
			});
			Object.keys(values).forEach(function (k) {
				var v = values[k];
				if (pr.u[k] === undefined) { return; }
				if (typeof v === 'number') { gl.uniform1f(pr.u[k], v); } else if (v.length === 2) { gl.uniform2fv(pr.u[k], v); } else { gl.uniform3fv(pr.u[k], v); }
			});
			if (out) {
				gl.viewport(0, 0, out.w, out.h);
				gl.bindFramebuffer(gl.FRAMEBUFFER, out.fbo);
			} else {
				gl.viewport(0, 0, canvas.width, canvas.height);
				gl.bindFramebuffer(gl.FRAMEBUFFER, null);
			}
			gl.drawArrays(gl.TRIANGLES, 0, 3);
		}

		function step(dt) {
			var px = [1 / vel.w, 1 / vel.h];
			run('curl', cur, { vel: vel.read }, { px: px });
			run('vort', vel.write, { vel: vel.read, cur: cur }, { px: px, dt: dt, force: 24 }); vel.swap();
			run('div', div, { vel: vel.read }, { px: px });
			run('scale', pres.write, { s: pres.read }, { k: 0.8 }); pres.swap();
			for (var i = 0; i < 18; i++) { run('pres', pres.write, { p: pres.read, d: div }, { px: px }); pres.swap(); }
			run('grad', vel.write, { p: pres.read, vel: vel.read }, { px: px }); vel.swap();
			run('advect', vel.write, { vel: vel.read, s: vel.read }, { px: px, dt: dt, decay: 1.1 }); vel.swap();
			run('advect', dye.write, { vel: vel.read, s: dye.read }, { px: px, dt: dt, decay: 1.7 }); dye.swap();
		}

		function splat(x, y, dx, dy) {
			var c = color(), point = [x / window.innerWidth, 1 - y / window.innerHeight];
			var radius = 0.0007 * size * size + 0.0002;
			run('splat', vel.write, { s: vel.read }, { point: point, value: [dx * 6, -dy * 6, 0], radius: radius, aspect: aspect });
			vel.swap();
			var k = 0.19 * intensity;
			run('splat', dye.write, { s: dye.read }, { point: point, value: [c[0] / 255 * k, c[1] / 255 * k, c[2] / 255 * k], radius: radius, aspect: aspect });
			dye.swap();
		}

		var queue = [], running = false, last = 0, lastInput = 0, lx = null, ly = null;
		function frame(now) {
			var dt = Math.min((now - last) / 1000 || 0.016, 0.033);
			last = now;
			if (paused() || now - lastInput > 4500) {
				gl.bindFramebuffer(gl.FRAMEBUFFER, null);
				gl.clearColor(0, 0, 0, 0);
				gl.clear(gl.COLOR_BUFFER_BIT);
				running = false;
				return;
			}
			queue.splice(0).forEach(function (s) { splat(s[0], s[1], s[2], s[3]); });
			step(dt);
			run('show', null, { s: dye.read }, { opacity: Math.min(0.9, 0.4 * intensity + 0.15) });
			requestAnimationFrame(frame);
		}
		function wake() {
			lastInput = performance.now();
			if (!running) { running = true; last = lastInput; requestAnimationFrame(frame); }
		}

		window.addEventListener('pointermove', function (e) {
			if (paused()) { return; }
			var dx = lx === null ? 0 : e.clientX - lx, dy = ly === null ? 0 : e.clientY - ly;
			lx = e.clientX; ly = e.clientY;
			if (queue.length < 6) { queue.push([e.clientX, e.clientY, dx, dy]); }
			wake();
		}, { passive: true });

		var timer;
		window.addEventListener('resize', function () {
			clearTimeout(timer);
			timer = setTimeout(resize, 250);
		});
		resize();
	}

	/* ------------------------------------------------------------------ */
	/* Alone, scia, scintille, bolle, onde al clic: canvas 2D             */
	/* ------------------------------------------------------------------ */
	function flat(effect) {
		var canvas = makeCanvas(), ctx = canvas.getContext('2d');
		var items = [], rings = [], mouse = null, pos = null, running = false, trail = [];

		function resize() { canvas.width = window.innerWidth; canvas.height = window.innerHeight; }
		resize();
		window.addEventListener('resize', resize);

		function spawn(x, y) {
			var n = effect === 'sparkle' ? Math.ceil(2 * intensity) : 1;
			for (var i = 0; i < n && items.length < 220; i++) {
				items.push(effect === 'sparkle'
					? { x: x, y: y, vx: (Math.random() - 0.5) * 3 * size, vy: (Math.random() - 0.7) * 3 * size, g: 0.08, life: 1, r: (2 + Math.random() * 3) * size, c: color() }
					: { x: x + (Math.random() - 0.5) * 14, y: y, vx: (Math.random() - 0.5) * 0.6, vy: -0.6 - Math.random(), g: -0.004, life: 1, r: (4 + Math.random() * 9) * size, c: color() });
			}
		}

		function star(p) {
			var r = p.r * p.life;
			ctx.fillStyle = rgba(p.c, p.life);
			ctx.beginPath();
			for (var i = 0; i < 8; i++) {
				var a = i * Math.PI / 4, q = i % 2 ? r * 0.35 : r;
				ctx.lineTo(p.x + Math.cos(a) * q, p.y + Math.sin(a) * q);
			}
			ctx.fill();
		}

		function draw() {
			ctx.clearRect(0, 0, canvas.width, canvas.height);
			if (paused()) { items = []; rings = []; trail = []; running = false; return; }
			var alive = false;

			if (effect === 'glow' && mouse) {
				pos = pos || { x: mouse.x, y: mouse.y };
				pos.x += (mouse.x - pos.x) * 0.16;
				pos.y += (mouse.y - pos.y) * 0.16;
				var c = color(), R = 130 * size + 40;
				var g = ctx.createRadialGradient(pos.x, pos.y, 0, pos.x, pos.y, R);
				g.addColorStop(0, rgba(c, 0.34 * Math.min(2, intensity)));
				g.addColorStop(1, rgba(c, 0));
				ctx.fillStyle = g;
				ctx.fillRect(pos.x - R, pos.y - R, R * 2, R * 2);
				alive = cfg.rainbow || Math.abs(mouse.x - pos.x) + Math.abs(mouse.y - pos.y) > 0.5;
				if (!alive) { running = false; }
			}

			if (effect === 'trail' && mouse) {
				var head = trail[0] || mouse;
				trail.unshift({ x: head.x + (mouse.x - head.x) * 0.45, y: head.y + (mouse.y - head.y) * 0.45 });
				trail.length = Math.min(trail.length, Math.round(14 + 10 * intensity));
				var col = color();
				trail.forEach(function (t, i) {
					var k = 1 - i / trail.length;
					ctx.fillStyle = rgba(col, k * 0.75);
					ctx.beginPath();
					ctx.arc(t.x, t.y, Math.max(0.5, 9 * size * k), 0, 7);
					ctx.fill();
				});
				var tail = trail[trail.length - 1];
				alive = Math.abs(tail.x - mouse.x) + Math.abs(tail.y - mouse.y) > 1;
			}

			items = items.filter(function (p) {
				p.x += p.vx; p.y += p.vy; p.vy += p.g; p.life -= effect === 'sparkle' ? 0.022 : 0.012;
				if (p.life <= 0) { return false; }
				if (effect === 'sparkle') {
					star(p);
				} else {
					ctx.strokeStyle = rgba(p.c, p.life * 0.8);
					ctx.lineWidth = 1.5;
					ctx.beginPath();
					ctx.arc(p.x, p.y, p.r, 0, 7);
					ctx.stroke();
				}
				return true;
			});

			rings = rings.filter(function (r) {
				r.t += 0.028;
				if (r.t >= 1) { return false; }
				ctx.strokeStyle = rgba(r.c, 1 - r.t);
				ctx.lineWidth = 3 * (1 - r.t) + 0.5;
				ctx.beginPath();
				ctx.arc(r.x, r.y, 8 + r.t * 70 * size, 0, 7);
				ctx.stroke();
				return true;
			});

			if (alive || items.length || rings.length) {
				requestAnimationFrame(draw);
			} else {
				running = false;
			}
		}
		function kick() { if (!running) { running = true; requestAnimationFrame(draw); } }

		if (effect !== 'ripple') {
			window.addEventListener('pointermove', function (e) {
				if (paused()) { return; }
				mouse = { x: e.clientX, y: e.clientY };
				if (effect === 'sparkle' || effect === 'bubbles') { spawn(mouse.x, mouse.y); }
				kick();
			}, { passive: true });
		}

		return {
			ripple: function (x, y) { rings.push({ x: x, y: y, t: 0, c: color(rippleBase) }); kick(); }
		};
	}

	/* ------------------------------------------------------------------ */
	/* Pulsanti magnetici                                                  */
	/* ------------------------------------------------------------------ */
	function magnetic() {
		var SEL = '[data-cursor="magnet"], button:not(.dka-root button):not(#wpadminbar button), .elementor-button, .wp-block-button__link';
		var current = null;
		function release() { if (current) { current.style.translate = ''; current = null; } }
		document.addEventListener('pointermove', function (e) {
			var el = !paused() && e.target.closest ? e.target.closest(SEL) : null;
			if (el !== current) {
				release();
				current = el;
				if (el) { el.classList.add('dk-magnet'); }
			}
			if (current) {
				var r = current.getBoundingClientRect();
				current.style.translate = ((e.clientX - r.left - r.width / 2) * 0.22).toFixed(1) + 'px ' + ((e.clientY - r.top - r.height / 2) * 0.3).toFixed(1) + 'px';
			}
		}, { passive: true });
		document.documentElement.addEventListener('mouseleave', release);
	}

	function init() {
		var layer = null;
		if (cfg.effect === 'fog') {
			fog();
		} else if (cfg.effect !== 'none') {
			layer = flat(cfg.effect);
		}
		if (cfg.ripple) {
			layer = layer || flat('ripple');
			window.addEventListener('pointerdown', function (e) {
				if (!paused()) { layer.ripple(e.clientX, e.clientY); }
			}, { passive: true });
		}
		if (cfg.magnetic) { magnetic(); }
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
