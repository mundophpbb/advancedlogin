# Advanced Login 2.5.0

A phpBB 3.3.x extension for username or email login. PHP 7.4 or later is required. A migration installs the ACP module and configuration. No core file edits are required.

## Help and documentation

The ACP has a Support > Help tab with the full tutorial, and every ACP tab has a Help button that opens the matching section. When Advanced Login is the active provider, the board FAQ gets a "Sign-in and account security" block listing only the methods that are enabled.

The help text lives in `language/*/acp_help.php`, generated from the BBCode tutorials in `docs/`. After editing a tutorial, rebuild with:

```
python3 docs/build_help.py docs/tutorial_pt_br.txt language/pt_br/acp_help.php
python3 docs/build_help.py docs/tutorial_en.txt language/en/acp_help.php
```

The FAQ answers are in `language/*/help_faq.php`.

## Installation

1. Extract the `mundophpbb/advancedlogin` directory into `ext/`.
2. Enable Advanced Login in ACP > Customise > Manage extensions.
3. In ACP > General > Client communication > Authentication, select `advancedlogin` as the authentication method and submit.
4. Keep your existing administrator session open while testing in a separate private browser window.

Only switch from the native DB provider. This extension does not combine LDAP, Apache or OAuth authentication with email login. It never switches providers automatically.

## Behavior

Existing usernames take precedence, even when they resemble email addresses. Email addresses must uniquely identify one account. Duplicate addresses are rejected; affected users can still sign in with their usernames. The email lookup is case-insensitive for ordinary ASCII email addresses. Administrative reauthentication uses the existing username and password. The native provider handles passwords, CAPTCHA, account state and attempt accounting; phpBB handles sessions and bans. Native attempt records may contain a submitted email address on unsuccessful lookups. This version does not promise complete resistance to account enumeration through timing or CAPTCHA behavior. The UI label enhancement requires JavaScript; the full login form also includes a non-JavaScript hint.

## Disable or uninstall

First select `Db` in ACP > General > Authentication, then disable Advanced Login. If the provider is unavailable, phpBB 3.3 normally falls back to the database provider. If necessary, restore the configuration using the database administration tool (replace `phpbb_` with your actual prefix): `UPDATE phpbb_config SET config_value = 'db' WHERE config_name = 'auth_method';` Then purge phpBB's cache. Do not delete user data.

## Test checklist

- Existing username and correct password.
- Unique email with correct and incorrect passwords; mixed-case email.
- Unknown and duplicate email; username fallback for duplicate accounts.
- Username resembling another account's email (username takes precedence).
- Inactive and banned accounts, CAPTCHA threshold, remembered login, logout.
- ACP reauthentication, switching back to DB, extension disable/re-enable.
- Full login form and quick login, English and Brazilian Portuguese.

This initial release requires integration testing on a real phpBB installation before production use.

## ACP settings (1.1.0)

Open Extensions > Advanced Login > Settings and diagnostics. The email toggle defaults to enabled. Disabling it preserves username authentication and hides email hints. The status cards report configuration state, not a live authentication test. The provider is still selected in the native authentication page.

For upgrades, disable the extension after switching to DB, replace its files, re-enable it, then select the advancedlogin provider again. Do not delete data.

## Authentication audit

Enable audit in ACP > Extensions > Advanced Login > Authentication audit. Records provider results only, not completed sessions. IP/browser storage is optional and disabled by default. Retention is 1–365 days; pruning runs on recorded attempts and audit page access. Failed attempts do not store account IDs or submitted identifiers. Existing metadata remains until retention expires or extension data is purged.

## Account security (1.3.0)

Open UCP > Account security > Active sessions. Up to 100 recent sessions are shown. Bulk revocation removes all persistent login keys and other sessions belonging to the signed-in user. The current session remains open, but its Remember me key is revoked too. Browser and IP metadata are not trusted device identifiers. No new device notifications or individual revocation are implemented.

## Magic Link (1.4.0)

Enable in ACP > Extensions > Advanced Login > Settings. Requires active advancedlogin provider, board email enabled, HTTPS, secure cookies and forced server settings with HTTPS protocol. The web server must expose HTTPS=on or HTTPS=1 to PHP; configure trusted proxy TLS termination at the server level. The configured canonical server name must match the actual forum.

Links are valid for 5–30 minutes (default 15), stored as SHA-256 hashes, and redeemed once by POST after explicit confirmation. An email or password change invalidates outstanding links. Ordinary active accounts with unique email addresses are eligible; founders and accounts with administrative or moderation permissions are excluded. Native session creation and the core pre-session authentication event are retained. Passwordless authentication does not use the password provider CAPTCHA; independent fixed-window limits apply: 10 requests/IP/hour, 200 requests/board/hour, 3 requests/email/hour and 20 redemptions/IP/15 minutes. Limits may straddle window boundaries. Generic request responses do not eliminate timing-based enumeration. Expired records are removed on visits to the Magic Link page. No scheduled cleanup is provided yet.

The email link carries its token in the URL fragment, not the HTTP query. JavaScript copies it into the confirmation field and clears the fragment; without JavaScript the recipient can paste the token. Avoid third-party scripts on the authentication page. The email system and recipient mailbox necessarily handle the token in plaintext. Audit records classify redeemed credentials as magic; requests and invalid tokens are not audited in this release.

Test on a staging board before enabling: delivery, expiry, replay, concurrent redemption, duplicate addresses, disabled accounts, bans, password/email changes, privileged accounts, HTTPS enforcement, rate limits, and normal password and ACP login. Do not enable alongside an authentication extension that requires password-based CAPTCHA or MFA until compatibility is verified.

## Email codes (1.5.0)

Enable email codes in the ACP after migration. Requires the same canonical HTTPS and secure cookie settings as Magic Link, and the active Advanced Login provider. Codes are six digits, valid for 5–15 minutes (default 10), and tied to a random challenge retained on the request page. Five attempts per challenge, with separate rate buckets. Codes are HMAC-protected and single-use. Privileged accounts must use passwords. Provider decisions are audited as OTP; invalid codes before provider login are not audited. Expired rows are pruned on passwordless page access (OTP rows on OTP access). Test on a staging board before enabling.

## TOTP (1.7.0, development preview)

Before enabling enrollment, configure PHP Sodium and a persistent 32-byte random key as 64 hexadecimal characters in the PHP worker environment variable `ADVANCEDLOGIN_TOTP_KEY`. Generate locally with `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'`. Keep the key outside the database, source repository and web root, and back it up securely. All workers must use the same key. Do not rotate or lose it while accounts are enrolled. HTTPS and secure cookies are required for enrollment.

Enable new enrollments in ACP settings, then use UCP > Account security > Two-factor authentication. Add the displayed Base32 key manually to an authenticator (SHA-1, 6 digits, 30 seconds). Confirm with your current password and a fresh code. Wait for the next code before attempting login. Removal requires password and an unused code. Enrollment/removal revoke other sessions and persistent login keys. Enrolled accounts cannot use email links or email codes. The login form uses JavaScript; test both the full and quick login forms, and ACP reauthentication, before enrolling privileged accounts. Generate eight recovery codes in the UCP with your password and a fresh authenticator code. Copy them immediately; regeneration invalidates previous codes. Enter a recovery code in the second-factor login field with your normal password. With your password and another unused recovery code, you can disable TOTP and enroll a replacement authenticator. Recovery codes cannot generate new codes directly. QR rendering is not provided yet. Disabling enrollment does not turn off existing factors. Switching away from the Advanced Login provider or disabling the extension bypasses its TOTP enforcement; do so only for controlled recovery/maintenance. Audit records primary credential validation and second-factor validation separately, not session creation.

This preview has not been tested on a running phpBB installation. Test enrollment, replay, concurrency, password resets, remember-me, remote sessions and administrator reauthentication before production use.

## Recovery code export (1.7.1)

Newly generated codes can be copied or downloaded locally in supported browsers. The TXT file is unencrypted; store it securely. No codes are transmitted to an external service. The ACP shows HTTPS, secure-cookie and Sodium status; these are configuration indicators, not end-to-end security tests. QR rendering remains deferred.

## Local QR enrollment (1.7.2)

The UCP renders the QR code locally in the browser with a fixed version 6-L encoder. No CDN or remote QR service is used. The label uses a board identifier and account ID, not a username. Manual Base32 setup remains available if JavaScript or canvas is unavailable. Complete enrollment within ten minutes; refreshing the page generates a different key. The challenge is authenticated with the server key and bound to the current user and session. Do not share the QR code. Other scripts on the UCP page can access the enrollment secret; only use trusted extensions and assets. Test scanning in your authenticator and the full authentication lifecycle on a staging board. No migration is required for this update.

## Google OAuth (experimental)

Create a Web application OAuth client in Google Cloud. Copy the exact Redirect URI displayed in ACP, set the client ID there and set `ADVANCEDLOGIN_GOOGLE_SECRET` in the PHP server environment. Enable Google only on a test board. HTTPS, secure cookies, forced HTTPS server URL and PHP cURL are required. Link from the public footer while signed in, confirming the forum password. No automatic registration or email matching. Google login is unavailable for privileged or TOTP accounts. Tokens are not persisted. Unlinking removes the local association, not the Google grant.

## GitHub and Discord OAuth (experimental)
Create a GitHub OAuth App or a Discord application, register the exact callback displayed in ACP and enter the client ID. Set `ADVANCEDLOGIN_GITHUB_SECRET` or `ADVANCEDLOGIN_DISCORD_SECRET` in the server environment. Enable each provider separately. Link while signed in with your forum password. No automatic registration or email matching. Privileged and TOTP accounts cannot use these methods. Unlinking is local only. Live provider integration and phpBB tests are required before production use.

### Linked accounts (1.10.0)

Open UCP > Account security > Linked accounts to view Google, GitHub and Discord connections. Management opens the existing password-confirmed provider page. Disabled or unavailable providers remain visible but cannot be managed until available. No new OAuth scopes or credential storage are introduced.

## Browser recognition

Enable in ACP settings (off by default). HTTPS and secure cookies are required. A random browser cookie is hashed with the account ID; no IP or fingerprint is collected. Authenticated page visits are observed, with hourly updates and a 100-record per-account soft cap. Retention is enforced on relevant activity or settings access, not by cron. Forgetting a browser does not revoke sessions and it may be recorded again.

## Security alerts (1.12.0)

Enable alerts in ACP and select events in UCP > Account security > Security alerts. Both are off by default. Browser alerts require browser recognition. Messages use the native messenger and fixed-window limits (one per event per 15 minutes, five per user per hour, 200 per board per hour). Delivery is best effort; queue processing depends on phpBB configuration. Recovery alerts indicate factor acceptance, not session creation. No secrets or IP addresses are included.


### Scheduled cleanup (1.13.0)

The native phpBB cron task `mundophpbb.advancedlogin.cron.cleanup` becomes due hourly. It removes expired Magic Link and OTP records, rate buckets, OAuth states, and audit/browser records beyond their configured retention even when those methods are disabled. Actual execution depends on the board cron configuration. Existing on-demand cleanup remains available. No active sessions, account links, TOTP secrets or recovery codes are removed by this task.

Passwordless grants now re-read the local account and check eligibility and unchanged credentials before acceptance. This is a defense-in-depth measure, not a complete security audit or proof against concurrent account changes.

## Individual session revocation and maintenance (1.14.0)

The UCP allows ending one of the displayed remote sessions. All persistent login keys for the account are revoked, including the current browser key; other active sessions are preserved. The ACP shows the last completed cleanup and whether another run is due. No schema change is required.

## Email authentication diagnostics

ACP settings always show the saved Magic Link and email OTP availability, shared prerequisites and configured mail transport. SMTP is optional; configuration checks do not test message delivery. No schema changes are required for 1.14.1.

## Passkeys preparation (2.0.0)

The bundled WebAuthn 2.2.0 library requires PHP 8.0 or later and OpenSSL. Existing methods retain their PHP 7.4 minimum. The ACP reports preliminary environment checks; enrollment and authentication are not implemented in this release. No authentication path loads the library. Third-party code and its MIT license are in `thirdparty/webauthn`.


### Experimental passkey registration (2.0.1)

Enable enrollment in the ACP after satisfying all WebAuthn diagnostics. Use a normal account without TOTP or administrative/moderation privileges. Open UCP > Account security > Passkeys, confirm the password, choose an ASCII label, confirm the password again and create a credential. Registration requires HTTPS, a configured DNS hostname and PHP 8.0+. Login remains unavailable. Credentials are bound to the configured RP ID; local test credentials do not transfer to a different online domain. Removal requires password confirmation.

### Passkey sign-in (2.1.0)

Enable "Allow passkey sign-in" in ACP > Extensions > Advanced Login > Settings after all WebAuthn diagnostics pass. The login page then shows "Sign in with a passkey" (route `/advancedlogin/passkey`). Sign-in is usernameless: the browser offers the discoverable passkeys registered in the UCP. Requirements and eligibility match registration: HTTPS, secure cookies, PHP 8.0+, OpenSSL, configured DNS host, normal accounts without TOTP or administrative/moderation permissions.

Each page view issues a 5-minute, single-use challenge bound to the guest session and exact origin (30 per IP/15 min, 1000 per board/hour). Assertions require user verification; the server checks origin, RP ID hash, signature, the owner's user handle and the signature counter (compare-and-set, so a replayed or cloned assertion fails). 20 sign-in attempts per IP/15 min. The account is re-read and re-checked by the provider before the native session is created; "Remember me" follows the board setting. Results are audited as `passkey`. Run migration `v2002` (disable/enable the extension) to add the setting.

### TOTP key without shell access (2.1.0)

If you cannot run commands or set server environment variables, open ACP > Extensions > Advanced Login > Settings. When no key is found, the TOTP section shows a ready-made line with a random key. Add it to the end of phpBB's `config.php` using the hosting file manager or FTP:

    define('ADVANCEDLOGIN_TOTP_KEY', '<64 hexadecimal characters>');

The environment variable still takes precedence. `config.php` is outside the database and the web-served extension directory; back it up and never change the key while accounts are enrolled.

### OAuth client secrets in the ACP (2.1.0)

Client secrets can be typed into write-only fields in the ACP. They are stored in `config_text` encrypted (Sodium secretbox) with a key derived from `ADVANCEDLOGIN_TOTP_KEY`, so a database dump alone does not reveal them. This requires the TOTP key to be configured. If the TOTP key changes, the ACP reports the saved secret as unreadable; enter it again. Environment variables and `config.php` constants still take precedence.

### TOTP key from the ACP (2.3.0)

In ACP > Advanced Login > TOTP, use "Generate and save key" (or paste an existing key). The key is written to `store/advancedlogin_totp_key.php`, outside the database. Back up this file or copy the key shown under "Show key for backup". Environment variables and `config.php` still take precedence. The key cannot be replaced or removed from the ACP while it protects TOTP enrollments or saved OAuth secrets.
