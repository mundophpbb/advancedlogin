/* Advanced Login — ACP enhancements (shared with Visibility Center) (progressive; every form still works without JavaScript). */
(function () {
	'use strict';

	function ready(fn) {
		if (document.readyState !== 'loading') {
			fn();
		} else {
			document.addEventListener('DOMContentLoaded', fn);
		}
	}

	ready(function () {
		var root = document.querySelector('.al-admin');
		if (!root) {
			return;
		}

		// Destructive buttons stay disabled until their confirmation checkbox is ticked.
		Array.prototype.forEach.call(root.querySelectorAll('[data-al-arm]'), function (box) {
			var button = document.getElementById(box.getAttribute('data-al-arm'));
			if (!button) {
				return;
			}
			var sync = function () {
				button.disabled = !box.checked;
			};
			box.addEventListener('change', sync);
			sync();
		});

		// Copy-to-clipboard for read-only URL fields.
		Array.prototype.forEach.call(root.querySelectorAll('[data-al-copy]'), function (button) {
			button.addEventListener('click', function () {
				var input = document.getElementById(button.getAttribute('data-al-copy'));
				if (!input) {
					return;
				}
				var done = function () {
					var label = button.getAttribute('data-al-copied');
					if (!label) {
						return;
					}
					var original = button.innerHTML;
					button.textContent = label;
					window.setTimeout(function () {
						button.innerHTML = original;
					}, 1600);
				};
				input.select();
				if (navigator.clipboard && window.isSecureContext) {
					navigator.clipboard.writeText(input.value).then(done, function () {});
				} else {
					try {
						if (document.execCommand('copy')) {
							done();
						}
					} catch (e) {
						// Selection remains so the URL can be copied manually.
					}
				}
			});
		});
	});
})();
