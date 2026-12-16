/**
 * DR.KAOS WP THEME - pannello di accessibilità.
 * Preferenze salvate solo sul dispositivo (localStorage), nessun cookie.
 */
(function () {
	'use strict';

	function init() {
		var KEY = 'drkaos_a11y';
		var root = document.documentElement;
		var fab = document.getElementById('dka-fab');
		var panel = document.getElementById('dka-panel');
		if (!fab || !panel) { return; }

		// Il pannello sta fuori dai contenitori del sito: così zoom ed effetti non lo toccano.
		var box = fab.parentElement;
		if (box.parentElement !== document.body) { document.body.appendChild(box); }

		var words = window.drkaosA11y || { on: 'attivata', off: 'disattivata' };
		// chiave salvata -> classe sull'elemento html
		var MAP = { ct: 'contrast', ln: 'links', ft: 'font', sp: 'space', st: 'still', cu: 'cursor', rl: 'reading', dx: 'calm', hd: 'headings', sr: 'sr' };
		// profili: impostazioni attivate con un tocco (fs = livello del testo)
		var PROFILES = {
			adhd: { dx: 1, st: 1, rl: 1, hd: 1 },
			cog: { ft: 1, sp: 1, ln: 1, st: 1, dx: 1, hd: 1, fs: 1 },
			sr: { sr: 1, st: 1, dx: 1, cu: 1, ln: 1 }
		};
		var SIZES = ['100%', '112%', '125%', '150%'];
		var DEF = { fs: 0, ct: 0, ln: 0, ft: 0, sp: 0, st: 0, cu: 0, rl: 0, dx: 0, hd: 0, sr: 0, pf: '' };
		var st;
		try { st = Object.assign({}, DEF, JSON.parse(localStorage.getItem(KEY) || '{}')); } catch (e) { st = Object.assign({}, DEF); }
		st.fs = Math.min(3, Math.max(0, parseInt(st.fs, 10) || 0));
		if (!Object.prototype.hasOwnProperty.call(PROFILES, st.pf)) { st.pf = ''; }

		var live = document.getElementById('dka-status');
		function announce(msg) {
			if (!live) { return; }
			live.textContent = '';
			setTimeout(function () { live.textContent = msg; }, 50);
		}
		function save() {
			try { localStorage.setItem(KEY, JSON.stringify(st)); } catch (e) { /* senza memoria le scelte valgono per la visita */ }
		}

		// Riga di lettura: oscura la pagina lasciando libera una fascia attorno al puntatore o all'elemento con il focus.
		var mask = null, ry = 0, raf = 0;
		function paint() { raf = 0; if (mask) { mask.style.setProperty('--ry', ry + 'px'); } }
		function moveMask(y) { ry = y; if (!raf) { raf = requestAnimationFrame(paint); } }
		function onPointer(e) { moveMask(e.clientY); }
		function onFocus(e) {
			var r = e.target.getBoundingClientRect ? e.target.getBoundingClientRect() : null;
			if (r && r.height) { moveMask(r.top + r.height / 2); }
		}
		function setMask(on) {
			if (on && !mask) {
				mask = document.createElement('div');
				mask.className = 'dka-mask';
				mask.setAttribute('aria-hidden', 'true');
				document.body.appendChild(mask);
				ry = window.innerHeight / 2;
				paint();
				document.addEventListener('pointermove', onPointer, { passive: true });
				document.addEventListener('focusin', onFocus);
			} else if (!on && mask) {
				mask.remove();
				mask = null;
				document.removeEventListener('pointermove', onPointer);
				document.removeEventListener('focusin', onFocus);
			}
		}

		// "Ferma le animazioni" mette in pausa anche i video che partono da soli.
		function setVideos(still) {
			document.querySelectorAll('video[autoplay]').forEach(function (v) {
				if (still) {
					v.pause();
					v.dataset.dkaPaused = '1';
				} else if (v.dataset.dkaPaused) {
					delete v.dataset.dkaPaused;
					var p = v.play();
					if (p && p.catch) { p.catch(function () {}); }
				}
			});
		}

		function apply() {
			[1, 2, 3].forEach(function (n) { root.classList.toggle('dka-fs-' + n, st.fs === n); });
			Object.keys(MAP).forEach(function (k) { root.classList.toggle('dka-' + MAP[k], !!st[k]); });
			panel.querySelectorAll('.dka-opt').forEach(function (b) { b.setAttribute('aria-pressed', st[b.dataset.dka] ? 'true' : 'false'); });
			panel.querySelectorAll('.dka-prof').forEach(function (b) { b.setAttribute('aria-pressed', st.pf === b.dataset.profile ? 'true' : 'false'); });
			document.getElementById('dka-size-val').textContent = SIZES[st.fs];
			panel.querySelector('[data-dka="smaller"]').disabled = st.fs === 0;
			panel.querySelector('[data-dka="bigger"]').disabled = st.fs === 3;
			setMask(!!st.rl);
			setVideos(!!st.st);
			document.getElementById('dka-sr-info').hidden = st.pf !== 'sr';
		}

		function setProfile(name) {
			if (st.pf) { Object.keys(PROFILES[st.pf]).forEach(function (k) { st[k] = 0; }); }
			if (st.pf === name) { st.pf = ''; return; }
			st.pf = name;
			Object.keys(PROFILES[name]).forEach(function (k) { st[k] = k === 'fs' ? Math.max(st.fs, PROFILES[name][k]) : PROFILES[name][k]; });
		}

		function open() {
			panel.hidden = false;
			fab.setAttribute('aria-expanded', 'true');
			var first = panel.querySelector('button:not([disabled])');
			if (first) { first.focus(); }
		}
		function close(back) {
			panel.hidden = true;
			fab.setAttribute('aria-expanded', 'false');
			if (back) { fab.focus(); }
		}

		fab.addEventListener('click', function () { if (panel.hidden) { open(); } else { close(true); } });

		panel.addEventListener('click', function (e) {
			var b = e.target.closest('[data-dka]');
			if (!b) { return; }
			var a = b.dataset.dka;
			if (a === 'close') { close(true); return; }
			if (a === 'bigger') {
				st.fs = Math.min(3, st.fs + 1);
			} else if (a === 'smaller') {
				st.fs = Math.max(0, st.fs - 1);
			} else if (a === 'reset') {
				st = Object.assign({}, DEF);
			} else if (a === 'pf') {
				setProfile(b.dataset.profile);
				announce(b.querySelector('b').textContent + ' ' + (st.pf === b.dataset.profile ? words.on : words.off));
			} else if (Object.prototype.hasOwnProperty.call(MAP, a)) {
				st[a] = st[a] ? 0 : 1;
			}
			save();
			apply();
		});

		document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) { close(true); } });
		document.addEventListener('click', function (e) {
			if (!panel.hidden && !panel.contains(e.target) && !fab.contains(e.target)) { close(false); }
		});

		apply();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
