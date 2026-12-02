<?php
namespace mundophpbb\advancedlogin\service;

class passkey_environment
{
	/** Relying party identifier: the configured canonical host name. */
	public static function rp_id($config)
	{
		return strtolower((string) $config['server_name']);
	}

	/** Exact HTTPS origin expected in clientDataJSON. */
	public static function origin($config)
	{
		$port = (int) $config['server_port'];
		return 'https://' . self::rp_id($config) . ($port === 443 || $port === 0 ? '' : ':' . $port);
	}

	/** Loads the bundled library only when it is actually needed (PHP 8.0+). */
	public static function library($config)
	{
		require_once __DIR__ . '/../thirdparty/webauthn/src/WebAuthn.php';
		return new \lbuchs\WebAuthn\WebAuthn('Advanced Login', self::rp_id($config), ['none'], true);
	}

	/** Stable per-forum user handle; never an email address or username. */
	public static function user_handle($config, $user_id)
	{
		return hash_hmac('sha256', 'passkey-user:' . (int) $user_id, (string) $config['advancedlogin_magic_secret'], true);
	}

	/** Base64url without padding, as WebAuthn uses for credential and user IDs. */
	public static function base64url($binary)
	{
		return rtrim(strtr(base64_encode((string) $binary), '+/', '-_'), '=');
	}

	public static function checks($config, $request, $with_library = true)
	{
		$host = self::rp_id($config);
		$port = (int) $config['server_port'];
		$checks = [
			'AL_PK_PHP' => PHP_VERSION_ID >= 80000,
			'AL_PK_OPENSSL' => extension_loaded('openssl'),
			'AL_PK_PROVIDER' => $config['auth_method'] === 'advancedlogin',
			'AL_PK_HTTPS' => !empty($config['force_server_vars']) && $config['server_protocol'] === 'https://' && in_array(strtolower($request->server('HTTPS', '')), ['on', '1'], true),
			'AL_PK_COOKIE' => !empty($config['cookie_secure']),
			'AL_PK_HOST' => filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false && strpos($host, '.') !== false && filter_var($host, FILTER_VALIDATE_IP) === false && $port >= 0 && $port <= 65535,
			'AL_PK_SECRET' => !empty($config['advancedlogin_magic_secret']),
			'AL_PK_LIBRARY' => false,
		];
		if (!$with_library)
		{
			unset($checks['AL_PK_LIBRARY']);
			return $checks;
		}
		if ($checks['AL_PK_PHP'] && $checks['AL_PK_OPENSSL'] && $checks['AL_PK_HOST'])
		{
			try
			{
				$checks['AL_PK_LIBRARY'] = self::library($config) instanceof \lbuchs\WebAuthn\WebAuthn;
			}
			catch (\Throwable $e)
			{
				// Do not disclose internal exception details in the ACP.
			}
		}
		return $checks;
	}

	/** Cheap check for page headers; the library is initialised only by the login page itself. */
	public static function login_enabled($config, $request)
	{
		return !empty($config['advancedlogin_passkey_login']) && empty($config['board_disable']) && !in_array(false, self::checks($config, $request, false), true);
	}
}
