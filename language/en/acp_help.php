<?php
/**
 * Advanced Login — ACP help. Generated from docs/tutorial_*.txt by docs/build_help.py; edit the tutorial and rebuild.
 */
if (!defined('IN_PHPBB')) { exit; }
if (empty($lang) || !is_array($lang)) { $lang = []; }

$lang = array_merge($lang, [
	'AL_HELP_SECTIONS' => 'PROVIDER,PANEL,HTTPS,EMAIL_LOGIN,MAGIC,OTP,TOTP,RECOVERY,SECRETS,GOOGLE,GITHUB,DISCORD,LINKING,SESSIONS,DEVICES,ALERTS,AUDIT,PASSKEYS,TROUBLESHOOTING,UPDATING,SECURITY',
	'AL_HELP_PROVIDER_TITLE' => 'Activating the authentication provider',
	'AL_HELP_PROVIDER_BODY' => '<p>Installing the extension does not change the board\'s authentication provider automatically.</p>
<p>To activate it:</p>
<ol><li>Open the ACP.</li><li>Go to the General tab.</li><li>Find Client communication.</li><li>Open Authentication.</li><li>Select the advancedlogin provider.</li><li>Save the settings.</li><li>Open Extensions &gt; Advanced Login.</li></ol>
<p><strong><span style="color:#BF0000">Important:</span></strong> keep your administrator session open and use a private browser window to test sign-in.</p>',
	'AL_HELP_PANEL_TITLE' => 'Getting to know the ACP',
	'AL_HELP_PANEL_BODY' => '<p>The Advanced Login ACP is split into tabs, grouped in the side menu:</p>
<ul><li><strong>General:</strong> Overview, Settings and diagnostics, Scheduled maintenance.</li><li><strong>Passwordless and 2FA:</strong> Passkeys (WebAuthn), Two-factor authentication (TOTP), Email link and code.</li><li><strong>Social sign-in:</strong> GitHub, Discord and Google.</li><li><strong>Records:</strong> Authentication audit.</li><li><strong>Support:</strong> Help (this tutorial).</li></ul>
<p>The <strong>Overview</strong> shows the state of each authentication method:</p>
<ul><li><span style="color:#1E7B45"><strong>Available:</strong></span> the method is enabled and every requirement is met.</li><li><span style="color:#9A5B00"><strong>Blocked by requirements:</strong></span> the method is enabled, but a requirement is not met yet. Open the method\'s tab and check the requirements table.</li><li><strong>Disabled:</strong> the method is not enabled.</li></ul>
<p>Options are turned on with the <strong>Yes / No</strong> buttons. Each tab saves only its own options, so click <strong>Submit</strong> before switching tabs.</p>
<p>The <strong>Scheduled maintenance</strong> tab shows when the last automatic cleanup ran. It removes expired email links and codes, expired attempt limits, expired social sign-in and passkey steps, and audit and recognized-browser records past their retention period. The cleanup runs through the phpBB cron, at most once an hour; there is nothing to configure there.</p>',
	'AL_HELP_HTTPS_TITLE' => 'Setting up HTTPS and cookies',
	'AL_HELP_HTTPS_BODY' => '<p>Some authentication methods require additional security settings.</p>
<p>Go to:</p>
<p><strong>ACP &gt; General &gt; Server configuration &gt; Server settings</strong></p>
<p>Check these settings:</p>
<ul><li>Force server URL settings: Yes.</li><li>Server protocol: https://</li><li>Domain name: the board\'s correct domain.</li><li>Server port: 443, when using the standard HTTPS port.</li><li>Script path: the correct path of the phpBB installation.</li></ul>
<p>Then go to:</p>
<p><strong>ACP &gt; General &gt; Server configuration &gt; Cookie settings</strong></p>
<p>Check:</p>
<ul><li>Cookie domain set correctly.</li><li>Cookie path set correctly.</li><li>Secure cookies enabled.</li></ul>
<p><strong><span style="color:#BF8000">Warning:</span></strong> do not enable secure cookies on a board that only runs over HTTP. It can break sign-in.</p>
<p>On localhost, some methods may stay unavailable until HTTPS is set up.</p>',
	'AL_HELP_EMAIL_LOGIN_TITLE' => 'Signing in with username or email',
	'AL_HELP_EMAIL_LOGIN_BODY' => '<p>This is the simplest method to set up.</p>
<ol><li>Go to ACP &gt; Extensions &gt; Advanced Login.</li><li>In the side menu, open <strong>General &gt; Settings and diagnostics</strong>.</li><li>Choose <strong>Yes</strong> for Email login.</li><li>Click Submit.</li><li>Open the board\'s login page.</li><li>Enter your username or email address.</li><li>Enter your password as usual.</li></ol>
<p>The username keeps working when email sign-in is enabled.</p>
<p>If several accounts use the same email address, use the username to avoid an ambiguous sign-in.</p>',
	'AL_HELP_MAGIC_TITLE' => 'Setting up the Magic Link',
	'AL_HELP_MAGIC_BODY' => '<p>The Magic Link lets users sign in without typing a password, using a temporary link sent to their registered email address.</p>
<p><strong>Requirements</strong></p>
<ul><li>advancedlogin provider selected.</li><li>Board email enabled.</li><li>Working SMTP or PHP mail.</li><li>HTTPS set up.</li><li>Secure cookies enabled.</li><li>Server URL settings forced.</li></ul>
<p><strong>Setup</strong></p>
<ol><li>Go to ACP &gt; Extensions &gt; Advanced Login.</li><li>In the side menu, open <strong>Passwordless and 2FA &gt; Email link and code</strong>.</li><li>In the Sign in with an email link card, choose <strong>Yes</strong> to enable the Magic Link.</li><li>Set how long the link is valid (5 to 30 minutes).</li><li>Click Submit.</li><li>Check the requirements table at the end of the page.</li></ol>
<p><strong>How to use it</strong></p>
<ol><li>Open the board\'s login page.</li><li>Below the form, under <strong>Or sign in with:</strong>, click Sign in with an email link.</li><li>Enter your email address and click <strong>Send sign-in link</strong>.</li><li>Open the email and click the link.</li><li>On the page that opens, click <strong>Confirm sign-in</strong>.</li></ol>
<p>Alternatively, open <strong>I already received the email and have a token</strong> and paste the token you received. You can also paste the whole link; spaces, line breaks and upper case are ignored.</p>
<p>The link is valid for a limited time and can only be used once.</p>',
	'AL_HELP_OTP_TITLE' => 'Setting up the email code (OTP)',
	'AL_HELP_OTP_BODY' => '<p>This method lets users sign in with a temporary six-digit numeric code.</p>
<p><strong>Setup</strong></p>
<ol><li>Go to ACP &gt; Extensions &gt; Advanced Login.</li><li>In the side menu, open <strong>Passwordless and 2FA &gt; Email link and code</strong>.</li><li>In the Sign in with an email code card, choose <strong>Yes</strong> to enable the email code.</li><li>Set how long the code is valid (5 to 15 minutes).</li><li>Click Submit.</li></ol>
<p><strong>How to use it</strong></p>
<ol><li>Open the login page.</li><li>Under <strong>Or sign in with:</strong>, choose Sign in with an email code.</li><li>Enter your email address and click <strong>Send sign-in code</strong>.</li><li>Check your inbox.</li><li>Type the code on the same page, which now shows only the code field.</li><li>Confirm the sign-in.</li></ol>
<p>Spaces in a pasted code (for example "123 456") are ignored. To get a new code, click <strong>Request another code</strong>.</p>
<p>The code is invalidated once used or expired.</p>
<p><strong>What is the difference between the Magic Link and OTP?</strong></p>
<ul><li><strong>Magic Link:</strong> the user receives a temporary link.</li><li><strong>OTP:</strong> the user receives a temporary numeric code.</li></ul>
<p>Both allow passwordless sign-in for eligible accounts. Each has its own button on the login screen and its own page.</p>',
	'AL_HELP_TOTP_TITLE' => 'Setting up two-factor authentication (2FA)',
	'AL_HELP_TOTP_BODY' => '<p>Two-factor authentication uses the account password plus a temporary code generated by an authenticator app.</p>
<p><strong>Preparing the server</strong></p>
<p>The extension uses PHP\'s Sodium library to protect secret keys and needs a 256-bit encryption key (64 hexadecimal characters).</p>
<ol><li>Check that the PHP <strong>sodium</strong> extension is active. On cPanel hosting, it is usually under Select PHP Version &gt; Extensions. It must be active for the same PHP version used by the board\'s domain.</li><li>Choose one of the options below to set the key.</li></ol>
<p><strong>Option A — from the ACP (recommended, no file editing)</strong></p>
<ol><li>Go to ACP &gt; Extensions &gt; Advanced Login &gt; <strong>Passwordless and 2FA &gt; Two-factor authentication (TOTP)</strong>.</li><li>In the <strong>TOTP encryption key</strong> card, click <strong>Generate and save key</strong>.</li><li>If you already have a key (for example from a backup), paste it in the <strong>Or paste an existing key</strong> field and click <strong>Save key</strong>.</li><li>Open <strong>Show key for backup</strong>, click <strong>Copy</strong> and keep the key somewhere safe.</li></ol>
<p>The key is saved in the file <strong>store/advancedlogin_totp_key.php</strong>, outside the database. The file is protected: even if it is opened in a browser, it does not show the key. Include this file in your backups.</p>
<p>If the store/ folder is not writable, the ACP will tell you. In that case, use Option B or ask your host to allow writing.</p>
<p>While there are accounts with TOTP enabled or OAuth secrets saved from the ACP, the key cannot be replaced or removed from the ACP, so those accounts are not locked out.</p>
<p><strong>Option B — in config.php</strong></p>
<ol><li>Open <strong>Passwordless and 2FA &gt; Two-factor authentication (TOTP)</strong>.</li><li>While no key is set, item 2 of the <strong>TOTP encryption key</strong> card shows a ready-made line with a random key. Click <strong>Copy</strong>.</li><li>Open the <strong>config.php</strong> file in the board root with your host\'s file manager or by FTP.</li><li>Paste the line right below the <strong>$acm_type</strong> line and save the file.</li><li>Reload the ACP page and check the requirements table.</li></ol>
<p>The end of config.php should look like this example:</p>
<pre class="al-help-code">$acm_type = \'phpbb\\\\cache\\\\driver\\\\file\';
define(\'ADVANCEDLOGIN_TOTP_KEY\', \'YOUR_64_CHARACTER_KEY\');

@define(\'PHPBB_INSTALLED\', true);
@define(\'PHPBB_ENVIRONMENT\', \'production\');</pre>
<p><strong><span style="color:#BF0000">Warning:</span></strong> the line must start with <strong>define(</strong> and end with <strong>);</strong>. An incomplete line, such as <strong>\'ADVANCEDLOGIN_TOTP_KEY\', \'...\';</strong>, causes a "Parse error" and takes the board offline until it is fixed.</p>
<p>The ACP shows a different key each time the page loads. Use only one and keep it.</p>
<p><strong>Option C — with a server environment variable</strong></p>
<p>If you have access to the server terminal, generate the key with:</p>
<pre class="al-help-code">php -r \'echo bin2hex(random_bytes(32)), PHP_EOL;\'</pre>
<p>Set the result in the environment variable:</p>
<pre class="al-help-code">ADVANCEDLOGIN_TOTP_KEY</pre>
<p>Examples:</p>
<ul><li><strong>PHP-FPM:</strong> env[ADVANCEDLOGIN_TOTP_KEY] = your_key (in the pool file, then restart PHP-FPM).</li><li><strong>Apache:</strong> SetEnv ADVANCEDLOGIN_TOTP_KEY your_key (in the VirtualHost or .htaccess).</li><li><strong>Nginx:</strong> fastcgi_param ADVANCEDLOGIN_TOTP_KEY your_key;</li></ul>
<p>If the key is set in more than one place, the priority is: environment variable, config.php and, last, the key saved from the ACP. The key card and the requirements table show where it is read from.</p>
<p><strong><span style="color:#BF0000">IMPORTANT:</span></strong></p>
<ul><li>Do not publish the encryption key.</li><li>Do not send the key to other people.</li><li>Do not put the key in a public repository.</li><li>Keep a safe copy of the key.</li><li>Do not change or regenerate the key without a proper recovery or migration plan.</li></ul>
<p>Losing or changing this key makes the TOTP keys already enrolled and the OAuth secrets saved from the ACP unusable.</p>
<p><strong>Setup in the ACP</strong></p>
<ol><li>Open <strong>Passwordless and 2FA &gt; Two-factor authentication (TOTP)</strong>.</li><li>Check the requirements table: HTTPS, secure cookies, Sodium, TOTP key set and key format.</li><li>Choose <strong>Yes</strong> for Allow new TOTP enrollments.</li><li>Click Submit.</li></ol>
<p><strong>Setup by the user</strong></p>
<ol><li>Open the User Control Panel (UCP).</li><li>Go to Account security.</li><li>Select Two-factor authentication.</li><li>Open your authenticator app.</li><li>Add a new account.</li><li>Scan the QR code shown by the extension or use the manual key.</li><li>Enter your current password.</li><li>Enter the code generated by the app.</li><li>Confirm the activation.</li></ol>
<p>From then on, signing in requires the password and the authenticator code.</p>
<p>The <strong>Authenticator or recovery code</strong> field appears on the login screen only while TOTP enrollments are allowed or some account has TOTP enabled. Users without TOTP can leave it empty.</p>
<p>The field is not added to the quick-login box on the board index. An account with TOTP that signs in there is taken to the full login page with a message explaining why, without spending one of its code attempts.</p>
<p><strong>Compatible apps</strong></p>
<ul><li>Google Authenticator.</li><li>Microsoft Authenticator.</li><li>Authy.</li><li>Aegis Authenticator.</li><li>Other TOTP-compatible apps.</li></ul>',
	'AL_HELP_RECOVERY_TITLE' => 'Recovery codes',
	'AL_HELP_RECOVERY_BODY' => '<p>Recovery codes are essential if you lose access to your authenticator app.</p>
<ol><li>Go to UCP &gt; Account security.</li><li>Open Two-factor authentication.</li><li>Find Recovery codes.</li><li>Confirm the requested credentials.</li><li>Generate the codes.</li><li>Copy or download the codes.</li><li>Keep them somewhere safe.</li></ol>
<p>Each code can be used only once.</p>
<p>Generating new codes invalidates all previous ones.</p>
<p><strong>How to recover access</strong></p>
<ol><li>Enter your username or email.</li><li>Enter your password.</li><li>In the authenticator field, enter a recovery code.</li><li>Sign in.</li></ol>
<p>If you need to turn off the old authenticator, use the options in the UCP. Another valid recovery code may be required.</p>
<p><strong><span style="color:#BF8000">Recommendation:</span></strong> do not store your recovery codes on the same device you use as your only authenticator.</p>',
	'AL_HELP_SECRETS_TITLE' => 'Social sign-in: where to store the Client Secret',
	'AL_HELP_SECRETS_BODY' => '<p>The Google, GitHub and Discord providers use two values:</p>
<ul><li><strong>Client ID:</strong> the application\'s public identifier. It goes in the Client ID field of the ACP.</li><li><strong>Client Secret:</strong> the application\'s password. It must never be put in the Client ID field.</li></ul>
<p>The Client Secret can be stored in one of two ways, also explained right under the field in the ACP:</p>
<ol><li><strong>In the ACP field:</strong> paste the secret in the Client secret field and click Submit. It is saved encrypted in the database. This option requires the TOTP key (section 8), which can be generated from the ACP itself. Once saved, the field shows empty again. Leave it empty to keep the value, type another one to replace it, or tick Remove saved secret.</li><li><strong>In config.php:</strong> add the provider\'s line, below the TOTP key: <pre class="al-help-code">define(\'ADVANCEDLOGIN_GOOGLE_SECRET\', \'your secret\');
define(\'ADVANCEDLOGIN_GITHUB_SECRET\', \'your secret\');
define(\'ADVANCEDLOGIN_DISCORD_SECRET\', \'your secret\');</pre></li></ol>
<p>Server environment variables with the same names can also be used.</p>
<p>If the secret is set in more than one place, the priority is: environment variable, config.php and, last, the ACP. The indicator next to <strong>Client secret</strong> shows which one is in use: server environment, config.php or saved here (encrypted).</p>
<p>Each provider\'s <strong>Redirect URI</strong> is shown at the end of its tab, with a <strong>Copy</strong> button. It must be registered exactly as shown.</p>
<p><strong><span style="color:#BF8000">Warning:</span></strong> if a secret is exposed (for example in a screenshot), generate a new one on the provider\'s site and replace the old one.</p>',
	'AL_HELP_GOOGLE_TITLE' => 'Setting up Google sign-in',
	'AL_HELP_GOOGLE_BODY' => '<ol><li>Open the <a href="https://console.cloud.google.com/" target="_blank" rel="noopener">Google Cloud Console</a>.</li><li>Create or select a project.</li><li>Set up the OAuth consent screen.</li><li>Create an OAuth client of type Web application.</li><li>In the ACP, open <strong>Social sign-in &gt; Google</strong> and copy the Redirect URI.</li><li>Add that URI under Authorized redirect URIs.</li><li>Copy the Client ID and enter it in the Client ID field of the ACP.</li><li>Store the Client Secret in the ACP field or in config.php (section 10).</li><li>Choose <strong>Yes</strong> to enable Google sign-in.</li><li>Click Submit.</li></ol>
<p>If the Google application is in testing mode, you may need to add the users allowed to use it.</p>',
	'AL_HELP_GITHUB_TITLE' => 'Setting up GitHub sign-in',
	'AL_HELP_GITHUB_BODY' => '<ol><li>Sign in to your GitHub account.</li><li>Open <a href="https://github.com/settings/developers" target="_blank" rel="noopener">Developer Settings</a>.</li><li>Go to OAuth Apps.</li><li>Create a new OAuth App.</li><li>Enter the application name.</li><li>In Homepage URL, enter the board address with <strong>https://</strong>.</li><li>In the ACP, open <strong>Social sign-in &gt; GitHub</strong> and copy the Redirect URI.</li><li>Enter that URI in Authorization callback URL.</li><li>Register the application.</li><li>Copy the Client ID (the value shown under "Client ID" at the top of the app page) and enter it in the Client ID field of the ACP.</li><li>Click Generate a new client secret and store the secret in the ACP field or in config.php (section 10).</li><li>Choose <strong>Yes</strong> to enable GitHub sign-in.</li><li>Click Submit.</li></ol>',
	'AL_HELP_DISCORD_TITLE' => 'Setting up Discord sign-in',
	'AL_HELP_DISCORD_BODY' => '<ol><li>Open the <a href="https://discord.com/developers/applications" target="_blank" rel="noopener">Discord Developer Portal</a>.</li><li>Create a new application.</li><li>Open the OAuth2 area.</li><li>In the ACP, open <strong>Social sign-in &gt; Discord</strong> and copy the Redirect URI.</li><li>Add that URI under Redirects.</li><li>Copy the Client ID and enter it in the Client ID field of the ACP.</li><li>Get the Client Secret and store it in the ACP field or in config.php (section 10).</li><li>Choose <strong>Yes</strong> to enable Discord sign-in.</li><li>Click Submit.</li></ol>
<p>You do not need to create a Discord bot to use this sign-in method.</p>',
	'AL_HELP_LINKING_TITLE' => 'Linking external accounts',
	'AL_HELP_LINKING_BODY' => '<p>For security, the extension never links an external account automatically just because its email address matches a board account.</p>
<p>The user must link it explicitly.</p>
<ol><li>Sign in to your board account as usual.</li><li>Open the UCP.</li><li>Go to Account security.</li><li>Select Linked accounts.</li><li>Choose Google, GitHub or Discord.</li><li>Confirm your password.</li><li>Authorize the connection with the chosen provider.</li><li>Check the link status.</li></ol>
<p>Once linked, the provider\'s button can be used on the login page, under <strong>Or sign in with:</strong>.</p>
<p><strong><span style="color:#BF8000">Accounts that cannot use social sign-in:</span></strong> accounts with two-factor authentication enabled and accounts with administrator or moderator permissions (including the founder). These accounts keep signing in with username and password. To test, use a regular account from the Registered users group.</p>',
	'AL_HELP_SESSIONS_TITLE' => 'Managing sessions',
	'AL_HELP_SESSIONS_BODY' => '<p>Go to:</p>
<p><strong>UCP &gt; Account security &gt; Active sessions</strong></p>
<p>There you can:</p>
<ul><li>Identify the current session.</li><li>See other sessions.</li><li>See browser and IP information.</li><li>See the last activity.</li><li>End a remote session.</li><li>End all other sessions.</li></ul>
<p>Ending remote sessions also revokes the account\'s auto-login keys.</p>
<p>The current session is kept.</p>',
	'AL_HELP_DEVICES_TITLE' => 'Browser recognition',
	'AL_HELP_DEVICES_BODY' => '<p>The administrator must enable browser recognition in <strong>ACP &gt; Advanced Login &gt; General &gt; Settings and diagnostics</strong>, in the Browser recognition card, where they also set how many days records are kept.</p>
<p>Users can see the records in:</p>
<p><strong>UCP &gt; Account security &gt; Recognized browsers</strong></p>
<p>The extension uses random identifiers to recognize browsers used in signed-in visits.</p>
<ul><li>Date first recognized.</li><li>Date of the last recorded activity.</li><li>Identification of the current browser.</li><li>Removal of individual records.</li></ul>
<p>Recognition does not replace authentication and does not skip the second factor.</p>
<p>Removing a recognized browser does not end its sessions automatically.</p>',
	'AL_HELP_ALERTS_TITLE' => 'Setting up security alerts',
	'AL_HELP_ALERTS_BODY' => '<p><strong>By the administrator</strong></p>
<ol><li>Go to ACP &gt; Extensions &gt; Advanced Login.</li><li>Open <strong>General &gt; Settings and diagnostics</strong>.</li><li>In the Security alerts card, choose <strong>Yes</strong>.</li><li>Click Submit.</li></ol>
<p><strong>By the user</strong></p>
<ol><li>Go to UCP &gt; Account security.</li><li>Open Security alerts.</li><li>Select the events you want to be notified about.</li><li>Save your preferences.</li></ol>
<p>Alerts depend on the phpBB email system working.</p>
<p>Browser recognition notifications also require that feature to be enabled.</p>',
	'AL_HELP_AUDIT_TITLE' => 'Setting up the authentication audit',
	'AL_HELP_AUDIT_BODY' => '<ol><li>Go to ACP &gt; Extensions &gt; Advanced Login.</li><li>In the side menu, open <strong>Records &gt; Authentication audit</strong>.</li><li>Choose <strong>Yes</strong> for Enable audit.</li><li>Decide whether to store IP and browser information.</li><li>Set how long records are kept (1 to 365 days).</li><li>Click Submit.</li></ol>
<p>The administrator can filter by result and by method (including passkey sign-in) to follow sign-in attempts.</p>
<p>The audit never stores passwords, temporary codes or secret keys.</p>
<p>The results shown match the validation steps performed by the extension and do not always confirm that a session was created.</p>',
	'AL_HELP_PASSKEYS_TITLE' => 'Passkeys (WebAuthn)',
	'AL_HELP_PASSKEYS_BODY' => '<p>Passkeys are a modern alternative to traditional authentication methods.</p>
<p>They use the device\'s own security, such as fingerprint, face recognition, PIN or a physical key, to sign in to the board without typing a username or password.</p>
<p><strong>Requirements</strong></p>
<ul><li>PHP 8.0 or later.</li><li>OpenSSL available.</li><li>HTTPS.</li><li>Secure cookies.</li><li>Domain set correctly (does not work with an IP address).</li><li>WebAuthn-compatible browser.</li><li>WebAuthn library initialized correctly.</li></ul>
<p><strong>Setup by the administrator</strong></p>
<ol><li>Go to ACP &gt; Extensions &gt; Advanced Login.</li><li>In the side menu, open <strong>Passwordless and 2FA &gt; Passkeys (WebAuthn)</strong>.</li><li>Check the requirements table.</li><li>Choose <strong>Yes</strong> for Allow new passkey registrations.</li><li>Choose <strong>Yes</strong> for Allow passkey sign-in.</li><li>Click Submit.</li></ol>
<p>The two options are independent. You can first allow registration only, so users enroll their keys, and enable sign-in later. In that case, the Overview shows the method as <strong>Registration only</strong>.</p>
<p><strong>Registration by the user</strong></p>
<ol><li>Open the UCP.</li><li>Go to Account security.</li><li>Select Passkeys.</li><li>In the <strong>Register a new passkey</strong> panel, give the key a name (for example "Phone" or "Work laptop"; up to 60 characters: letters, including accented ones, numbers, spaces, dot, underscore or hyphen).</li><li>Enter your current board password and click <strong>Continue</strong>.</li><li>In the highlighted box that appears, click <strong>Create passkey</strong>.</li><li>Confirm on the device (fingerprint, face, PIN or security key).</li></ol>
<p>The password and name are checked before the device creates the key. This way, a mistyped password never leaves an "orphan" key on the device.</p>
<p>Users can register up to ten credentials. Each key is shown on its own row, with its name, creation date and last use. The <strong>Remove</strong> button asks for the password only after it is clicked.</p>
<p>In browsers that support the WebAuthn Signal API (Chrome and Edge 132 or later), keys removed or unknown to the board also disappear from the browser\'s password manager.</p>
<p><strong>Signing in with a passkey</strong></p>
<ol><li>Open the board\'s login page.</li><li>Under <strong>Or sign in with:</strong>, click <strong>Sign in with a passkey</strong>.</li><li>If you like, tick Remember me.</li><li>Click <strong>Use passkey</strong>.</li><li>Pick the key offered by the browser and confirm on the device (fingerprint, face, PIN or physical key).</li></ol>
<p>You do not need to enter a username: the browser offers the keys registered for the board.</p>
<p><strong><span style="color:#BF8000">Warning:</span></strong></p>
<ul><li>Passkey sign-in is experimental. Always keep the account password as an alternative way in.</li><li>Accounts with two-factor authentication enabled and accounts with administrator or moderator permissions cannot use passkeys.</li><li>Credentials are tied to the domain used when registering. A credential registered on a test domain does not work on another domain.</li></ul>',
	'AL_HELP_TROUBLESHOOTING_TITLE' => 'Troubleshooting',
	'AL_HELP_TROUBLESHOOTING_BODY' => '<p><strong>A method shows "Blocked by requirements"</strong></p>
<p>Open the method\'s tab in the ACP and check the requirements table. Items marked <strong>Not met</strong> show what needs to be fixed.</p>
<p><strong>Magic Link or OTP shows as unavailable</strong></p>
<p>Check:</p>
<ul><li>Whether the advancedlogin provider is selected.</li><li>Whether board email is enabled.</li><li>Whether HTTPS is set up correctly.</li><li>Whether secure cookies are enabled.</li><li>Whether server URL settings are forced.</li><li>Whether the internal security key is available.</li><li>Whether the board is enabled.</li><li>Whether the authentication method is enabled.</li></ul>
<p><strong>I do not receive the emails</strong></p>
<ul><li>Check the SMTP or PHP mail settings.</li><li>Check the spam folder.</li><li>Check the registered email address.</li><li>Check the phpBB error logs.</li><li>Check the email queue.</li><li>Check the request limits.</li></ul>
<p>The extension\'s diagnostics check the settings, but cannot guarantee that the mail server actually delivers messages.</p>
<p><strong>The OAuth provider shows as unavailable</strong></p>
<ul><li>Check that the Client ID field contains the Client ID, not the Client Secret.</li><li>Check the indicator next to Client secret. If it says "not set", the secret was not saved in the ACP nor found in config.php.</li><li>Check that the cURL library is available.</li><li>Check the HTTPS and secure cookie settings.</li></ul>
<p><strong>OAuth redirect error</strong></p>
<ul><li>Check that the Redirect URI registered with the provider is exactly the one shown in the ACP.</li><li>Check the Client ID and Client Secret.</li><li>Check that the board address uses https://.</li></ul>
<p><strong>Linking Google, GitHub or Discord fails after entering the password</strong></p>
<p>Check that the account has no two-factor authentication enabled and no administrator or moderator permissions. Test with a regular account.</p>
<p><strong>The secret saved in the ACP shows as "cannot be decrypted"</strong></p>
<p>The TOTP key was changed or removed (in config.php, in the server environment or in the store/advancedlogin_totp_key.php file). Restore the previous key from your backup or enter the secret again in the ACP field.</p>
<p><strong>I cannot enroll the TOTP authenticator</strong></p>
<ul><li>Check that the Sodium library is available.</li><li>Check that the TOTP key is set and has 64 hexadecimal characters (ACP requirements table).</li><li>Check that new enrollments are allowed.</li><li>Check the time synchronization of the device and the server.</li><li>Start the enrollment again if the request expired.</li></ul>
<p><strong>The board shows "Parse error" in config.php</strong></p>
<p>The line added to config.php is incomplete. It must have exactly this format:</p>
<pre class="al-help-code">define(\'ADVANCEDLOGIN_TOTP_KEY\', \'YOUR_KEY\');</pre>
<p>Fix the line with the file manager or by FTP. If you prefer, remove it temporarily so the board works again.</p>
<p><strong>The "Authenticator or recovery code" field appears on the login page although I do not use TOTP</strong></p>
<p>The field is shown while TOTP enrollments are allowed or while some account has TOTP enabled. Disable enrollment in the ACP and remove TOTP from test accounts. After purging the cache, the field disappears within five minutes.</p>
<p><strong>I cannot register a passkey</strong></p>
<ul><li>Check the PHP version.</li><li>Check that OpenSSL is available.</li><li>Check the requirements table in the Passkeys tab.</li><li>Check HTTPS and secure cookies.</li><li>Check that registration is enabled.</li><li>Use a compatible browser.</li><li>Check that the account has no TOTP enabled and no administrator or moderator permissions.</li><li>Read the message shown: it says whether the password is wrong, the name is invalid, there were too many attempts (wait 5 minutes), or the registration expired or was started in another tab.</li><li>If the browser does not create the key, the confirmation may have been cancelled, time may have run out, or the device may already have a key for this account on this board.</li></ul>
<p><strong>I cannot sign in with a passkey</strong></p>
<ul><li>Check that Allow passkey sign-in is set to Yes and that the method shows as Available in the Overview.</li><li>Check that the credential was registered on the same domain being used now.</li><li>Check that the credential still appears in UCP &gt; Account security &gt; Passkeys.</li><li>Reload the login page and try again: each attempt is valid for five minutes.</li><li>After many attempts in a row, wait a few minutes.</li><li>If the message says the key is not registered on this board, registration was not completed or the key was removed in the UCP. Sign in with your password, register a new key and delete the old one from the browser\'s password manager.</li><li>Administrator, moderator and two-factor accounts always sign in with the password.</li></ul>',
	'AL_HELP_UPDATING_TITLE' => 'Updating the extension',
	'AL_HELP_UPDATING_BODY' => '<p>Before updating, back up the files and the database.</p>
<ol><li>Keep an administrator session open.</li><li>Temporarily switch back to the Db authentication provider.</li><li>Disable the extension.</li><li>Replace the files with the new version.</li><li>Enable the extension again.</li><li>Wait for the migrations to run.</li><li>Select the advancedlogin provider again.</li><li>Purge the phpBB cache.</li><li>Test sign-in.</li></ol>
<p><strong><span style="color:#BF0000">Do not use the Delete data option during an update.</span></strong></p>
<p>Deleting the data can remove settings, credentials and records belonging to the extension.</p>
<p><strong><span style="color:#BF8000">Do not forget to disable and enable again:</span></strong> the migrations, which create new options and tables, only run at that moment. Replacing the files while the extension is enabled can leave options missing or wrong menu names in the ACP.</p>
<p>If there are accounts protected by TOTP, consider doing the maintenance in a restricted-access window, because temporarily switching providers can disable that protection.</p>',
	'AL_HELP_SECURITY_TITLE' => 'Final security recommendations',
	'AL_HELP_SECURITY_BODY' => '<ul><li>Run the first tests on localhost or a development board.</li><li>Enable authentication methods gradually.</li><li>Test with a regular account first.</li><li>Do not use your founder account as the first test account.</li><li>Keep backups up to date, including the store/advancedlogin_totp_key.php file when the TOTP key was generated from the ACP.</li><li>Protect the encryption keys and OAuth secrets.</li><li>Do not publish screenshots showing the Client Secret, the TOTP key or the content of config.php.</li><li>Keep recovery codes somewhere safe.</li><li>Use HTTPS with a valid certificate.</li><li>Keep PHP and phpBB up to date.</li><li>Check the audit records regularly.</li><li>Do not offer experimental methods on a live board without proper testing.</li></ul>',
]);
