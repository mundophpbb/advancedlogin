(function () {
	'use strict';
	var options = document.getElementById('al-login-options');
	if (!options) { return; }
	var totp = options.getAttribute('data-totp') === '1';
	var links = options.querySelectorAll('a');
	Array.prototype.forEach.call(document.forms, function (form) {
		var password = form.querySelector('input[name="password"]');
		if (!password || !form.querySelector('[name="login"]') || form.querySelector('[name="al_totp_code"]')) { return; }
		var holder = document.createElement('div');
		holder.className = 'al-login-extra';
		// The authenticator field belongs to the full login page only. The index quick-login box
		// (prosilver "headerspace" form) posts to ucp.php?mode=login, which shows the full form
		// with the field when an account needs a code.
		var quick = form.classList && form.classList.contains('headerspace');
		if (totp && !quick) {
			var wrap = document.createElement('div');
			wrap.className = 'al-login-totp';
			var label = document.createElement('label');
			var id = 'al-totp-' + Math.random().toString(36).slice(2, 8);
			label.htmlFor = id;
			label.textContent = options.getAttribute('data-code');
			var field = document.createElement('input');
			field.type = 'text'; field.name = 'al_totp_code'; field.id = id; field.maxLength = 35; field.size = 18;
			field.className = 'inputbox autowidth';
			field.setAttribute('autocapitalize', 'off'); field.setAttribute('spellcheck', 'false'); field.setAttribute('autocomplete', 'one-time-code');
			field.title = options.getAttribute('data-hint');
			var row = password.closest ? password.closest('dl') : null;
			if (row && row.parentNode) {
				// Full login page: same dt/dd layout as the password row, placed right below it.
				var dl = document.createElement('dl'), dt = document.createElement('dt'), dd = document.createElement('dd');
				dl.className = 'al-login-totp-row';
				dt.appendChild(label); dd.appendChild(field); dl.appendChild(dt); dl.appendChild(dd);
				row.parentNode.insertBefore(dl, row.nextSibling);
			} else {
				wrap.appendChild(label); wrap.appendChild(field); holder.appendChild(wrap);
			}
		}
		if (links.length && form.querySelector('input[name="username"]')) {
			var alt = document.createElement('div');
			alt.className = 'al-login-alt';
			var title = document.createElement('strong');
			title.textContent = options.getAttribute('data-alt');
			alt.appendChild(title);
			var list = document.createElement('ul');
			list.className = 'al-chips';
			Array.prototype.forEach.call(links, function (link) {
				var item = document.createElement('li');
				item.appendChild(link.cloneNode(true));
				list.appendChild(item);
			});
			alt.appendChild(list); holder.appendChild(alt);
		}
		if (holder.firstChild) { form.appendChild(holder); }
	});
}());
