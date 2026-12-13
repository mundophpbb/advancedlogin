## 2.5.1

New ACP look, shared with Mundophpbb Style Editor.

- Light workspace header with a status chip (green dot when Advanced Login is the active provider, amber when it is not) instead of the blue gradient banner.
- Sidebar navigation in the Style Editor file-list style: icon tiles, hover highlight and a left accent bar on the current tab.
- Each tab is one panel with a title bar; cards have a header strip, flat borders and no shadows.
- Notices use the left-bar style, status pills use coloured dots, and Save sits in a control bar.
- Flat buttons, inputs and tables matching the Style Editor.
- Same settings, forms and field names; no PHP or database changes.

## 2.5.0

Built-in help and FAQ.

- New ACP tab Support > Help with the full tutorial in Portuguese and English: table of contents and 21 sections (provider, panel, HTTPS and cookies, every sign-in method, recovery codes, OAuth secrets, linking, sessions, browsers, alerts, audit, passkeys, troubleshooting, updating and security recommendations).
- A Help button at the top of every ACP tab, including the audit page, opens the matching section.
- A "Sign-in and account security" block in the board FAQ (faq.php) when Advanced Login is the active provider. It only lists questions for the methods the administrator enabled (email login, email link, email code, two-factor and recovery codes, passkeys, social sign-in, recognized browsers, security alerts), plus active sessions and why some accounts cannot use social sign-in or passkeys.
- docs/ folder with the BBCode tutorials (Portuguese and English, updated for 2.4.2: two-step passkey registration, accented passkey names, separate email link and email code pages, the authenticator field kept out of the index quick login, and the Scheduled maintenance tab) and docs/build_help.py, which regenerates the ACP help language files from them.
- No database migration.

## 2.4.2

Passkeys: fixes a second account (or a second try) ending with "Passkey sign-in failed" after a registration that seemed to work.

- Registration now checks the password and the passkey name in the first step, before the browser creates anything. The second step is only the confirmation on the device. Before, both were checked after the device had created the passkey, so a mistyped password or name left a passkey on the device that the forum never stored, and signing in with it failed.
- Clear messages instead of "Reload the page and try again": wrong password, invalid name, too many attempts (wait 5 minutes), registration expired or started in another tab, validation failed, and, at sign-in, a passkey the forum does not know or an account that cannot use passkeys (administrators, moderators, two-step verification).
- Passkey names may contain accented letters.
- Browsers that support the WebAuthn Signal API (Chrome and Edge 132+) are told when a passkey is unknown to the forum, and the passkeys page shares the list of valid passkeys, so stray or removed passkeys disappear from the browser's password manager.
- Password attempts and device confirmations have separate limits, so confirmations no longer use up password attempts.
- New layout for the UCP passkeys page: each passkey on its own row with its name, creation date and last use, and a Remove button that asks for the password only after it is clicked; registration in its own panel with a Continue button; the device step in a highlighted box with Create passkey and Cancel buttons. Buttons use phpBB's standard `button` class with icons, so they follow the active style.

## 2.4.1

- Magic Link and email code are separate again: each has its own button on the login screen and its own page. The improvements from 2.4.0 are kept (collapsed token step, code step after sending, "Request another code", no authenticator field in the index quick login).

## 2.4.0

- One "Sign in by email" screen when both Magic Link and email code are enabled: the user enters the email once and chooses "Send link" or "Send code". The login screen shows a single "Sign in by email" button instead of two.
- Magic Link: the token step is collapsed ("I already received the email and have a token") and opens automatically when arriving from the email link or after requesting a link.
- Email code: the request step is hidden once a code has been sent; "Request another code" starts over.
- The authenticator code field is no longer added to the index quick-login box. An account with two-factor authentication that signs in there is taken to the full login page with a clear message, without spending one of the limited code attempts.

## 2.3.2

- Public and UCP pages use phpBB's standard submit buttons (input.button1/button2) instead of <button>, so styles that only style the standard markup show real buttons. Back links are shown as buttons.

## 2.3.1

- Magic Link: the token field is now visible text and accepts a token pasted with spaces or line breaks, in upper case, or the whole link; the browser no longer rejects it with a format error.
- Email code: spaces in a pasted code (e.g. "123 456") are ignored.

## 2.3.0

- TOTP encryption key can be generated or pasted in the ACP, like the OAuth secrets. It is saved in a protected PHP file in phpBB's store/ folder (never in the database), mode 0600, and the file exits when requested over HTTP.
- Priority: server environment, then config.php, then the key saved from the ACP.
- The ACP refuses to replace or remove a saved key while TOTP enrollments or ACP-saved OAuth secrets depend on it; otherwise an explicit confirmation is required. The key can be displayed for backup.

## 2.2.2

- ACP tab for Magic Link and email codes renamed to "Email link and code" so it is not confused with the username-or-email sign-in option.

## 2.2.1

- GitHub, Discord and Google tabs: instructions under the Client secret field again, describing both ways to store it (ACP field, encrypted; or a define() line in config.php) and which one takes precedence.

## 2.2.0

- ACP redesigned with the Visibility Center 3.1 design system: gradient header with version and provider status, sidebar navigation with icons, cards, Yes/No switches, status pills, requirement tables, copy buttons for redirect URIs and the TOTP key line, sticky save bar. The audit page uses the same layout.
- Public pages use the same hero panel and rounded chips as Visibility Center; colours come from the active style.
- Slightly smaller ACP font sizes, matching Visibility Center 3.1.1.

## 2.1.2

- Smaller metric values in the ACP, matching Visibility Center 3.0.1.

## 2.1.1

- Interface aligned with Visibility Center: ACP grouped tab navigation (General, Passwordless and 2FA, Social sign-in, Records), metric cards and native phpBB fieldsets; the audit page shares the same navigation.
- Each ACP tab now saves only its own settings, so saving one tab never resets another.
- Public and UCP pages use native prosilver panels and fieldsets; alternative sign-in methods are shown as bordered link chips. Public stylesheet reduced to a few rules.

## 2.1.0

- New interface: ACP reorganised into overview cards, status badges, per-method panels and collapsible requirement tables; audit outcomes shown as badges; extension version shown in the ACP title.
- Public sign-in pages (passkey, email link, email code, GitHub, Discord, Google) redesigned as centred cards with step numbering and a back-to-login link.
- Login form: authenticator field placed under the password row; alternative methods shown as an "or sign in with" button grid with provider colours.
- UCP: passkeys listed as cards; TOTP and linked-account status shown as badges.
- New public stylesheet `styles/all/theme/advancedlogin.css` loaded through `overall_header_head_append`.

- Add experimental passwordless sign-in with passkeys (discoverable WebAuthn credentials).
- New route `/advancedlogin/passkey`, ACP switch and migration `v2002` (`advancedlogin_passkey_login`, off by default).
- Session-bound single-use challenges, exact origin check, required user verification, user-handle ownership check and atomic signature-counter update.
- Audit method `passkey`, login page link and en/pt_br strings.
- Registration and sign-in now share RP ID, origin and user-handle helpers.
- TOTP key can also be defined in phpBB config.php (`define('ADVANCEDLOGIN_TOTP_KEY', '...')`); Apache `REDIRECT_` variables and surrounding spaces are accepted.
- OAuth client secrets (GitHub, Discord, Google) can also be defined in config.php, or saved in the ACP encrypted with Sodium under a key derived from the TOTP key (migration v2003).
- The login form shows the authenticator code field only while TOTP enrollment is enabled or any account is still enrolled.
- ACP shows Sodium, key presence/source and key format separately, and suggests a random key when none is set.

## 2.0.1

- Add experimental passkey enrollment, listing and removal in the UCP.
- Add administrator enrollment switch and single-use session-bound challenges.
- Validate exact HTTPS origin and require user verification. Passkey login remains unavailable.

# Advanced Login 2.0.0

- Bundle WebAuthn 2.2.0 under its original MIT license.
- Add optional runtime initialization diagnostics in ACP.
- Prepare a credential table without enabling enrollment or authentication.
- Keep existing authentication paths unchanged.

## 1.14.1

- Add persistent ACP diagnostics for Magic Link and email OTP, including individual prerequisites and configured mail transport.
- Share the prerequisite checks with both authentication services without weakening existing requirements.
- Distinguish disabled methods from methods blocked by configuration.

## 1.14.0

- Add individual remote session revocation using a session-bound HMAC selector.
- Revoke all persistent login keys on individual revocation; preserve other active sessions.
- Display last completed cleanup and scheduling status in ACP.

## 1.13.0

- Add hourly phpBB cron cleanup for expired passwordless tokens, rate buckets, OAuth states, audit records and browser records.
- Re-read account state and recheck eligibility for all passwordless grants before accepting authentication.
- Retain existing on-demand cleanup as a fallback.

## 1.12.0

- Add opt-in security email alerts for browser recognition, external account changes, TOTP enrollment/removal, and accepted recovery codes.
- Add ACP master switch, UCP preferences and bounded delivery attempts.
- Notifications are best effort; browser events are authenticated visits, not confirmed logins.

## 1.11.0

- Added optional browser recognition, UCP management, and configurable retention. Recognition never grants authentication.

## 1.10.0

- Add a unified linked-account overview in the UCP with provider availability and account eligibility indicators.
- Reuse existing password-confirmed OAuth connection pages and add return navigation.

## 1.9.0
- Add experimental GitHub and Discord OAuth with explicit account linking, PKCE and separate provider identities.

## 1.8.0

- Add experimental Google OAuth authorization-code flow with PKCE and session-bound single-use state.
- Add explicit password-confirmed account linking and unlinking; never match email addresses.
- Restrict Google login to eligible non-privileged accounts without TOTP.

## 1.7.2

- Add local TOTP QR rendering without external services or dependencies.
- Bind enrollment challenges to the account and session, expiring after ten minutes.
- Add a no-referrer policy to the TOTP settings page.
- Preserve manual setup as a fallback.

## 1.7.1

- Add local clipboard and TXT download actions for newly generated recovery codes.
- Add ACP indicators for HTTPS, secure cookies and Sodium.
- Keep manual TOTP enrollment; QR rendering remains deferred.

## 1.7.0

- Add eight high-entropy single-use recovery codes with atomic redemption and replacement.
- Require password and a fresh TOTP to generate codes in the UCP.
- Allow TOTP removal with password and an unused recovery code.
- Display recovery codes once; store SHA-256 digests only.
- Record second-factor validation separately in the optional audit.
- QR rendering remains deferred.

## 1.6.0

- Add opt-in TOTP enrollment and removal in the UCP.
- Encrypt secrets using Sodium and an external server key.
- Enforce TOTP before native session creation, with per-account limits and atomic replay protection.
- Disable passwordless grants and persistent login for enrolled accounts.
- Add a footer-based login form enhancement for phpBB 3.3.19.
- Manual authenticator setup; recovery codes and QR rendering are deferred.

## 1.5.0

- Added optional email OTP authentication with independent settings, five attempts per challenge and single-use redemption.
- Added OTP audit method and English and Brazilian Portuguese translations.
- Preserved the quick login field fix.

# Changelog

## 1.4.1

- Preserve nested username inputs when updating login labels, including the forum index quick-login form.

## 1.4.0

- Add optional Magic Link sign-in for eligible ordinary accounts.
- Add single-use hashed tokens, explicit POST confirmation and configurable expiry.
- Require HTTPS, secure cookies and canonical server configuration.
- Add request and redemption rate limits and Magic Link audit classification.
- Add English and Brazilian Portuguese email templates.
- Exclude founders and users with administrative or moderation permissions.

# 1.3.0

- Added UCP session overview and bulk remote session revocation.
- Revoke all persistent login keys while retaining the current session.
- Added English and Brazilian Portuguese UCP translations.

## 1.2.0

- Added optional provider authentication audit with result and method filters, pagination, optional IP/browser metadata and configurable retention.
- Added audit ACP module and database migration.

# Changelog

## 1.1.0

- Added an ACP settings and diagnostics module.
- Added an independent email login toggle.
- Added provider and environment status indicators.
- Added English and Brazilian Portuguese ACP translations.
- Added a migration for the ACP module and configuration.


## 1.0.0 - 2026-12-01

- Added an opt-in database authentication provider accepting usernames or unique email addresses.
- Preserved native password validation, CAPTCHA, attempt tracking and session handling.
- Retained username precedence and administrative username authentication.
- Added English and Brazilian Portuguese login hints and labels.
- Added installation and recovery documentation.
