(function () {
	'use strict';
	var list = document.getElementById('al-recovery-codes');
	var actions = document.getElementById('al-recovery-actions');
	var status = document.getElementById('al-recovery-status');
	if (!list || !actions || !status) { return; }
	var text = Array.prototype.map.call(list.querySelectorAll('code'), function (code) {
		return code.textContent.trim();
	}).join('\n') + '\n';
	var copy = document.getElementById('al-copy-codes');
	var download = document.getElementById('al-download-codes');
	copy.hidden = !(navigator.clipboard && navigator.clipboard.writeText);
	download.hidden = !(window.URL && window.URL.createObjectURL && window.Blob);
	actions.hidden = copy.hidden && download.hidden;
	copy.addEventListener('click', function () {
		navigator.clipboard.writeText(text).then(function () {
			status.textContent = status.getAttribute('data-success');
		}, function () {
			status.textContent = status.getAttribute('data-error');
		});
	});
	download.addEventListener('click', function () {
		var url = URL.createObjectURL(new Blob([text], {type: 'text/plain;charset=utf-8'}));
		var link = document.createElement('a');
		link.href = url;
		link.download = 'advancedlogin-recovery-codes.txt';
		document.body.appendChild(link);
		link.click();
		link.remove();
		window.setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
	});
}());
