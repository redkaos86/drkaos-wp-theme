/**
 * DR.KAOS WP THEME - pulsante "Torna su".
 */
(function () {
	'use strict';

	function init() {
		var b = document.querySelector('button.dkt');
		if (!b) { return; }
		var root = document.documentElement;
		var fill = b.querySelector('.dkt-ring-fill');
		var grad = b.querySelector('.dkt-grad');
		var after = parseInt(b.getAttribute('data-after'), 10) || 0;
		var queued = false;

		function update() {
			queued = false;
			var y = window.pageYOffset || root.scrollTop;
			var max = root.scrollHeight - window.innerHeight;
			b.classList.toggle('is-visible', y > after && max > 0);
			var done = max > 0 ? Math.min(1, y / max) : 0;
			if (fill) { fill.style.strokeDashoffset = (131.95 * (1 - done)).toFixed(2); }
			if (grad) { grad.style.setProperty('--p', (done * 360).toFixed(1) + 'deg'); }
		}
		function schedule() {
			if (!queued) { queued = true; requestAnimationFrame(update); }
		}

		window.addEventListener('scroll', schedule, { passive: true });
		window.addEventListener('resize', schedule);

		b.addEventListener('click', function () {
			var still = window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
				root.classList.contains('dka-still') || root.classList.contains('a11y-still');
			if (b.classList.contains('dkt-icon-rocket') && !still) {
				b.classList.add('is-launching');
				setTimeout(function () { b.classList.remove('is-launching'); }, 850);
			}
			window.scrollTo({ top: 0, behavior: still ? 'auto' : 'smooth' });
			// Il focus torna all'inizio della pagina per chi naviga da tastiera.
			var main = document.getElementById('content');
			if (main) {
				main.setAttribute('tabindex', '-1');
				main.focus({ preventScroll: true });
			}
		});

		update();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
