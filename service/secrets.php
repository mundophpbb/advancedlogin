<?php
/**
 * @copyright (c) Mundo phpBB
 * @license GPL-2.0-only
 */
namespace mundophpbb\advancedlogin\service;

/**
 * Reads server-side secrets.
 * Order: server environment (via phpBB request), Apache REDIRECT_ copy (SetEnv through mod_rewrite),
 * constant in phpBB's config.php, then (OAuth client secrets only) a value saved in the ACP.
 * ACP values are encrypted with Sodium using a key derived from ADVANCEDLOGIN_TOTP_KEY,
 * so a database dump alone does not reveal them.
 */
class secrets
{
	/** Secrets that may be stored through the ACP. The TOTP key itself never is. */
	const STORABLE = [
		'ADVANCEDLOGIN_GITHUB_SECRET' => 'advancedlogin_secret_github',
		'ADVANCEDLOGIN_DISCORD_SECRET' => 'advancedlogin_secret_discord',
		'ADVANCEDLOGIN_GOOGLE_SECRET' => 'advancedlogin_secret_google',
	];

	private static $cache = [];

	/** @return array [source ('env'|'config'|'acp'|'acp_locked'|null), trimmed value or null] */
	public static function source($name)
	{
		foreach ([$name, 'REDIRECT_' . $name] as $key)
		{
			$value = self::server_value($key);
			if (trim($value) !== '')
			{
				return ['env', trim($value)];
			}
		}
		if (defined($name) && is_string(constant($name)) && trim(constant($name)) !== '')
		{
			return ['config', trim(constant($name))];
		}
		if ($name === 'ADVANCEDLOGIN_TOTP_KEY')
		{
			$value = self::key_file_value();
			if ($value !== null)
			{
				return ['file', $value];
			}
		}
		if (isset(self::STORABLE[$name]))
		{
			$stored = self::stored(self::STORABLE[$name]);
			if ($stored !== '')
			{
				$value = self::decrypt($stored);
				return $value === false ? ['acp_locked', null] : ['acp', $value];
			}
		}
		return [null, null];
	}

	/**
	 * Server/environment value read through phpBB's request service
	 * (SetEnv, fastcgi_param, PHP-FPM env[...]). Raw read: secrets must not be HTML-escaped.
	 */
	private static function server_value($key)
	{
		global $phpbb_container;
		if (!isset($phpbb_container) || !$phpbb_container->has('request'))
		{
			return '';
		}
		$request = $phpbb_container->get('request');
		$value = method_exists($request, 'raw_variable')
			? $request->raw_variable($key, '', \phpbb\request\request_interface::SERVER)
			: $request->server($key, '');
		return is_string($value) ? $value : '';
	}

	/** @return string|false */
	public static function get($name)
	{
		$value = self::source($name)[1];
		return $value === null ? false : $value;
	}

	/** True when ACP storage can encrypt (Sodium and a valid TOTP key). */
	public static function can_store()
	{
		return self::storage_key() !== false;
	}

	public static function store($name, $value)
	{
		if (!isset(self::STORABLE[$name]) || !self::can_store())
		{
			return false;
		}
		$value = trim((string) $value);
		if ($value === '' || strlen($value) > 512 || preg_match('/[\x00-\x20\x7F]/', $value))
		{
			return false;
		}
		$nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
		$blob = 'v1:' . base64_encode($nonce . sodium_crypto_secretbox($value, $nonce, self::storage_key()));
		self::config_text()->set(self::STORABLE[$name], $blob);
		self::$cache[self::STORABLE[$name]] = $blob;
		return true;
	}

	public static function forget($name)
	{
		if (isset(self::STORABLE[$name]))
		{
			self::config_text()->set(self::STORABLE[$name], '');
			self::$cache[self::STORABLE[$name]] = '';
		}
	}

	private static function stored($key)
	{
		if (!array_key_exists($key, self::$cache))
		{
			$value = self::config_text() ? self::config_text()->get($key) : '';
			self::$cache[$key] = is_string($value) ? $value : '';
		}
		return self::$cache[$key];
	}

	private static function decrypt($blob)
	{
		$key = self::storage_key();
		if ($key === false || strpos($blob, 'v1:') !== 0)
		{
			return false;
		}
		$raw = base64_decode(substr($blob, 3), true);
		if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES)
		{
			return false;
		}
		$plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $key);
		return is_string($plain) && $plain !== '' ? $plain : false;
	}

	/** Separate key derived from the TOTP key, so the TOTP key is never used directly here. */
	private static function storage_key()
	{
		if (!function_exists('sodium_crypto_secretbox'))
		{
			return false;
		}
		$master = self::source('ADVANCEDLOGIN_TOTP_KEY')[1];
		if ($master === null || !preg_match('/\A[0-9a-fA-F]{64}\z/D', $master))
		{
			return false;
		}
		return hash_hmac('sha256', 'advancedlogin-oauth-secrets-v1', hex2bin($master), true);
	}

	private static function config_text()
	{
		global $phpbb_container;
		return isset($phpbb_container) && $phpbb_container->has('config_text') ? $phpbb_container->get('config_text') : null;
	}

	/*
	 * TOTP key saved from the ACP. It is written to a PHP file inside phpBB's store/
	 * directory, never to the database, so a database dump alone cannot decrypt the
	 * TOTP secrets or the OAuth secrets. The file only returns the value when included
	 * by phpBB and exits if requested directly over HTTP.
	 */
	public static function key_file()
	{
		global $phpbb_root_path;
		return (isset($phpbb_root_path) ? $phpbb_root_path : './') . 'store/advancedlogin_totp_key.php';
	}

	private static function key_file_value()
	{
		$file = self::key_file();
		if (!is_file($file) || !is_readable($file))
		{
			return null;
		}
		$value = (static function ($f) {
			return include $f;
		})($file);
		return is_string($value) && trim($value) !== '' ? trim($value) : null;
	}

	public static function key_file_writable()
	{
		$file = self::key_file();
		return is_file($file) ? is_writable($file) : is_writable(dirname($file));
	}

	/** @return bool */
	public static function write_key_file($hex)
	{
		if (!preg_match('/\A[0-9a-fA-F]{64}\z/D', $hex) || !self::key_file_writable())
		{
			return false;
		}
		$file = self::key_file();
		$content = "<?php\n// Advanced Login TOTP key. Keep a private backup; changing or losing it disables existing TOTP enrollments.\nif (!defined('IN_PHPBB'))\n{\n\texit;\n}\nreturn '" . strtolower($hex) . "';\n";
		$tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
		if (@file_put_contents($tmp, $content, LOCK_EX) === false)
		{
			return false;
		}
		@chmod($tmp, 0600);
		if (!@rename($tmp, $file))
		{
			@unlink($tmp);
			return false;
		}
		if (function_exists('opcache_invalidate'))
		{
			@opcache_invalidate($file, true);
		}
		return self::key_file_value() === strtolower($hex);
	}

	public static function delete_key_file()
	{
		$file = self::key_file();
		if (function_exists('opcache_invalidate'))
		{
			@opcache_invalidate($file, true);
		}
		return !is_file($file) || @unlink($file);
	}

	/** True when values protected by the current key exist (changing it would lock them). */
	public static function key_in_use($db, $prefix)
	{
		$result = $db->sql_query_limit('SELECT user_id FROM ' . $prefix . 'al_totp', 1);
		$row = $db->sql_fetchrow($result);
		$db->sql_freeresult($result);
		if ($row)
		{
			return true;
		}
		foreach (self::STORABLE as $key)
		{
			if (self::stored($key) !== '')
			{
				return true;
			}
		}
		return false;
	}
}
