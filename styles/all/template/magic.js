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
	// Arrived from the email link: show only the confirmation step.
	var box = document.getElementById('al-magic-redeem-box');
	if (box) {
		box.open = true;
	}
	var requestForm = document.getElementById('al-magic-request');
	if (requestForm) {
		requestForm.hidden = true;
	}
}());
