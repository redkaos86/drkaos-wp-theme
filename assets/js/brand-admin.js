/**
 * DR.KAOS WP THEME - pagina Aspetto → Brand: selettore immagini della libreria media.
 */
(function () {
	'use strict';

	var cfg = window.drkaosBrandAdmin || {};
	var form = document.querySelector('.dkb-form');
	if (!form) { return; }

	function field(key) { return form.querySelector('[data-dkb="' + key + '"]'); }
	function thumb(key) {
		var f = field(key);
		return f ? f.closest('.dkma-image').querySelector('.dkma-image__thumb') : null;
	}

	form.querySelectorAll('[data-dkb-pick]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			if (!window.wp || !wp.media) { return; }
			var key = btn.getAttribute('data-dkb-pick');
			var frame = wp.media({ title: cfg.pick, button: { text: cfg.use }, library: { type: 'image' }, multiple: false });
			frame.on('select', function () {
				var att = frame.state().get('selection').first().toJSON();
				field(key).value = att.url;
				thumb(key).style.backgroundImage = 'url("' + att.url + '")';
			});
			frame.open();
		});
	});

	form.querySelectorAll('[data-dkb-clear]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var key = btn.getAttribute('data-dkb-clear');
			field(key).value = '';
			var t = thumb(key);
			t.style.backgroundImage = 'url("' + t.getAttribute('data-default') + '")';
		});
	});
})();
