/*
 * WebAuthn Signal API: tell the browser or password manager which passkeys this forum knows,
 * so a passkey that was never stored, or was removed here, stops being offered at login.
 * Browsers without the API ignore this.
 */
(function () {
	'use strict';
	var node = document.getElementById('al-pk-signal');
	var api = window.PublicKeyCredential;
	if (!node || !api || !node.dataset.rp) { return; }
	var rpId = node.dataset.rp;
	try {
		if (node.dataset.unknown && typeof api.signalUnknownCredential === 'function') {
			api.signalUnknownCredential({ rpId: rpId, credentialId: node.dataset.unknown }).catch(function () {});
		}
		if (node.dataset.sync && node.dataset.user && typeof api.signalAllAcceptedCredentials === 'function') {
			api.signalAllAcceptedCredentials({
				rpId: rpId,
				userId: node.dataset.user,
				allAcceptedCredentialIds: node.dataset.accepted ? node.dataset.accepted.split(',') : []
			}).catch(function () {});
		}
	} catch (error) {
		// Optional feature; never block the page.
	}
}());
