(function () {
    'use strict';
    var form = document.getElementById('al-pk-form');
    if (!form) { return; }
    var button = document.getElementById('al-pk-create');
    var status = document.getElementById('al-pk-status');
    function decode(value) {
        var raw = atob(value.replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from(raw, function (c) { return c.charCodeAt(0); });
    }
    function encode(value) {
        var bytes = new Uint8Array(value), raw = '';
        for (var i = 0; i < bytes.length; i++) { raw += String.fromCharCode(bytes[i]); }
        return btoa(raw);
    }
    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        button.disabled = true;
        status.textContent = '';
        try {
            if (!window.isSecureContext || !window.PublicKeyCredential || !navigator.credentials) { throw new Error('Unavailable'); }
            var options = JSON.parse(new TextDecoder().decode(decode(form.dataset.options)));
            options.publicKey.challenge = decode(options.publicKey.challenge);
            options.publicKey.user.id = decode(options.publicKey.user.id);
            options.publicKey.excludeCredentials.forEach(function (entry) { entry.id = decode(entry.id); });
            var credential = await navigator.credentials.create(options);
            if (!credential) { throw new Error('No credential'); }
            form.elements.pk_client.value = encode(credential.response.clientDataJSON);
            form.elements.pk_attestation.value = encode(credential.response.attestationObject);
            HTMLFormElement.prototype.submit.call(form);
        } catch (error) {
            status.textContent = form.dataset.error;
            button.disabled = false;
        }
    });
}());
