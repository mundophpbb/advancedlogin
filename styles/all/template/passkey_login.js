(function () {
    'use strict';
    var form = document.getElementById('al-pk-login');
    if (!form) { return; }
    var button = document.getElementById('al-pk-login-button');
    var status = document.getElementById('al-pk-login-status');
    function decode(value) {
        var raw = atob(value.replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from(raw, function (c) { return c.charCodeAt(0); });
    }
    function encode(value) {
        var bytes = new Uint8Array(value), raw = '';
        for (var i = 0; i < bytes.length; i++) { raw += String.fromCharCode(bytes[i]); }
        return btoa(raw);
    }
    function hex(bytes) {
        return Array.prototype.map.call(bytes, function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
    }
    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        button.disabled = true;
        status.textContent = '';
        try {
            if (!window.isSecureContext || !window.PublicKeyCredential || !navigator.credentials) { throw new Error('Unavailable'); }
            var options = JSON.parse(new TextDecoder().decode(decode(form.dataset.options)));
            var challenge = decode(options.publicKey.challenge);
            options.publicKey.challenge = challenge;
            (options.publicKey.allowCredentials || []).forEach(function (entry) { entry.id = decode(entry.id); });
            var credential = await navigator.credentials.get(options);
            if (!credential || !credential.response || !credential.response.userHandle) { throw new Error('No credential'); }
            form.elements.pk_challenge.value = hex(challenge);
            form.elements.pk_id.value = encode(credential.rawId);
            form.elements.pk_client.value = encode(credential.response.clientDataJSON);
            form.elements.pk_auth.value = encode(credential.response.authenticatorData);
            form.elements.pk_sig.value = encode(credential.response.signature);
            form.elements.pk_user.value = encode(credential.response.userHandle);
            HTMLFormElement.prototype.submit.call(form);
        } catch (error) {
            status.textContent = form.dataset.error;
            button.disabled = false;
        }
    });
}());
