(function () {
	'use strict';
	var label = document.getElementById('advancedlogin-label');
	if (!label) {
		return;
	}
	var caption = label.textContent.trim();
	Array.prototype.forEach.call(document.forms, function (form) {
		var input = form.querySelector('input[name="username"]');
		if (!input || !form.querySelector('input[name="password"]') || !form.querySelector('[name="login"]')) {
			return;
		}
		Array.prototype.forEach.call(form.querySelectorAll('label'), function (item) {
			if (item.control !== input && !(input.id && item.htmlFor === input.id) && !item.contains(input)) {
				return;
			}
			// Preserve nested inputs and other markup in quick-login labels.
			for (var node = item.firstChild; node; node = node.nextSibling) {
				if (node.nodeType === 3 && node.nodeValue.trim()) {
					node.nodeValue = node.nodeValue.replace(/\S[\s\S]*?\s*$/, function (original) {
						return caption + ':' + (original.match(/\s*$/) || [''])[0];
					});
					break;
				}
			}
		});
		input.setAttribute('placeholder', caption);
	});
}());
