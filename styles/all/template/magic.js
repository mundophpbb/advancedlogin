(function () {
	'use strict';
	var token = window.location.hash.slice(1);
	if (!/^[a-f0-9]{64}$/.test(token)) {
		return;
	}
	var input = document.getElementById('al-token');
	if (!input) {
		return;
	}
	input.value = token;
	if (window.history && window.history.replaceState) {
		window.history.replaceState(null, '', window.location.pathname + window.location.search);
	}
	var requestForm = document.getElementById('al-magic-request');
	if (requestForm) {
		requestForm.hidden = true;
	}
}());
