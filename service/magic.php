<?php
namespace mundophpbb\advancedlogin\service;

class magic
{
	private $db;
	private $config;
	private $auth;
	private $tokens;
	private $rates;

	public function __construct(\phpbb\db\driver\driver_interface $db, \phpbb\config\config $config, \phpbb\auth\auth $auth, $prefix)
	{
		$this->db = $db;
		$this->config = $config;
		$this->auth = $auth;
		$this->tokens = $prefix . 'al_magic';
		$this->rates = $prefix . 'al_magic_rate';
	}

	/** Shared prerequisites for both passwordless email methods. */
	public function availability_checks()
	{
		return [
			'AL_DIAG_PROVIDER' => $this->config['auth_method'] === 'advancedlogin',
			'AL_DIAG_MAIL' => !empty($this->config['email_enable']),
			'AL_DIAG_COOKIE' => !empty($this->config['cookie_secure']),
			'AL_DIAG_FORCE' => !empty($this->config['force_server_vars']),
			'AL_DIAG_PROTOCOL' => strtolower($this->config['server_protocol']) === 'https://',
			'AL_DIAG_SECRET' => !empty($this->config['advancedlogin_magic_secret']),
			'AL_DIAG_BOARD' => empty($this->config['board_disable']),
		];
	}

	public function enabled()
	{
		return !empty($this->config['advancedlogin_magic']) && !in_array(false, $this->availability_checks(), true);
	}

	private function digest($value)
	{
		return hash_hmac('sha256', $value, $this->config['advancedlogin_magic_secret']);
	}

	public function prune()
	{
		$this->db->sql_query('DELETE FROM ' . $this->tokens . ' WHERE expires <= ' . (int) time());
		$this->db->sql_query('DELETE FROM ' . $this->rates . ' WHERE expires <= ' . (int) time());
	}

	// Fixed windows, with atomic increments and a unique bucket key.
	public function allow($scope, $value, $limit, $seconds)
	{
		$now = time();
		$window = (int) floor($now / $seconds);
		$key = $this->digest($scope . ':' . $window . ':' . $value);
		$where = " WHERE bucket_key = '" . $this->db->sql_escape($key) . "' AND hits < " . (int) $limit;
		$this->db->sql_query('UPDATE ' . $this->rates . ' SET hits = hits + 1' . $where);
		if ($this->db->sql_affectedrows() === 1)
		{
			return true;
		}
		$this->db->sql_return_on_error(true);
		try
		{
			$insert = $this->db->sql_query('INSERT INTO ' . $this->rates . ' ' . $this->db->sql_build_array('INSERT', ['bucket_key' => $key, 'hits' => 1, 'expires' => ($window + 1) * $seconds]));
		}
		finally
		{
			$this->db->sql_return_on_error(false);
		}
		if ($insert !== false)
		{
			return true;
		}
		$this->db->sql_query('UPDATE ' . $this->rates . ' SET hits = hits + 1' . $where);
		return $this->db->sql_affectedrows() === 1;
	}

	public function eligible($row)
	{
		if (!$row || (int) $row['user_id'] === ANONYMOUS || (int) $row['user_type'] !== USER_NORMAL)
		{
			return false;
		}
		global $phpbb_container;
		if ($phpbb_container->get('mundophpbb.advancedlogin.totp')->row((int) $row['user_id']))
		{
			return false;
		}
		// Conservatively reject any administrative or moderation permission.
		foreach ($this->auth->acl_get_list((int) $row['user_id']) as $permissions)
		{
			foreach ($permissions as $option => $users)
			{
				if ((strpos($option, 'a_') === 0 || strpos($option, 'm_') === 0) && in_array((int) $row['user_id'], array_map('intval', $users), true))
				{
					return false;
				}
			}
		}
		return true;
	}

	protected function unique_account($email)
	{
		$result = $this->db->sql_query_limit('SELECT * FROM ' . USERS_TABLE . " WHERE LOWER(user_email) = '" . $this->db->sql_escape(strtolower($email)) . "'", 2);
		$row = $this->db->sql_fetchrow($result);
		$duplicate = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		return !$duplicate && $this->eligible($row) ? $row : false;
	}

	protected function fingerprint($row)
	{
		return $this->digest($row['user_id'] . ':' . $row['user_email'] . ':' . $row['user_password'] . ':' . $row['user_passchg']);
	}

	public function issue($email)
	{
		if (!$this->enabled() || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL))
		{
			return false;
		}
		if (!$this->allow('email', strtolower($email), 3, 3600))
		{
			return false;
		}
		$row = $this->unique_account($email);
		if (!$row)
		{
			return false;
		}
		$token = bin2hex(random_bytes(32));
		$ttl = max(5, min(30, (int) $this->config['advancedlogin_magic_ttl']));
		$this->db->sql_query('INSERT INTO ' . $this->tokens . ' ' . $this->db->sql_build_array('INSERT', [
			'token_hash' => hash('sha256', $token), 'user_id' => (int) $row['user_id'], 'fingerprint' => $this->fingerprint($row), 'expires' => time() + $ttl * 60,
		]));
		return ['token' => $token, 'account' => $row, 'ttl' => $ttl];
	}

	public function consume($token)
	{
		if (!$this->enabled() || !preg_match('/\A[a-f0-9]{64}\z/D', $token))
		{
			return false;
		}
		$where = " WHERE token_hash = '" . $this->db->sql_escape(hash('sha256', $token)) . "' AND expires > " . (int) time();
		$result = $this->db->sql_query('SELECT * FROM ' . $this->tokens . $where);
		$grant = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$grant)
		{
			return false;
		}
		// Only one concurrent request can delete and redeem this token.
		$this->db->sql_query('DELETE FROM ' . $this->tokens . $where);
		if ($this->db->sql_affectedrows() !== 1)
		{
			return false;
		}
		$result = $this->db->sql_query('SELECT * FROM ' . USERS_TABLE . ' WHERE user_id = ' . (int) $grant['user_id']);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$row || !hash_equals($grant['fingerprint'], $this->fingerprint($row)))
		{
			return false;
		}
		$account = $this->unique_account($row['user_email']);
		return $account && (int) $account['user_id'] === (int) $row['user_id'] && hash_equals($grant['fingerprint'], $this->fingerprint($account)) ? $account : false;
	}

	public function invalidate()
	{
		$this->db->sql_query('DELETE FROM ' . $this->tokens);
	}
}
