<?php
namespace mundophpbb\advancedlogin\service;

class otp extends magic
{
	private $db;
	private $config;
	private $table;

	public function __construct(\phpbb\db\driver\driver_interface $db, \phpbb\config\config $config, \phpbb\auth\auth $auth, $prefix)
	{
		parent::__construct($db, $config, $auth, $prefix);
		$this->db = $db;
		$this->config = $config;
		$this->table = $prefix . 'al_otp';
	}

	public function enabled()
	{
		return !empty($this->config['advancedlogin_otp']) && !in_array(false, $this->availability_checks(), true);
	}

	private function code_hash($challenge, $code)
	{
		return hash_hmac('sha256', 'otp:' . $challenge . ':' . $code, $this->config['advancedlogin_magic_secret']);
	}

	public function prune()
	{
		parent::prune();
		$this->db->sql_query('DELETE FROM ' . $this->table . ' WHERE expires <= ' . (int) time());
	}

	public function issue_code($email, $challenge)
	{
		if (!$this->enabled() || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
			|| !$this->allow('otp-email', strtolower($email), 3, 3600))
		{
			return false;
		}
		$row = $this->unique_account($email);
		if (!$row)
		{
			return false;
		}
		$code = sprintf('%06d', random_int(0, 999999));
		$ttl = max(5, min(15, (int) $this->config['advancedlogin_otp_ttl']));
		$this->db->sql_query('INSERT INTO ' . $this->table . ' ' . $this->db->sql_build_array('INSERT', [
			'challenge' => $challenge, 'code_hash' => $this->code_hash($challenge, $code), 'user_id' => (int) $row['user_id'],
			'fingerprint' => $this->fingerprint($row), 'expires' => time() + $ttl * 60, 'attempts' => 0,
		]));
		return ['code' => $code, 'account' => $row, 'ttl' => $ttl];
	}

	public function consume_code($challenge, $code)
	{
		if (!$this->enabled() || !preg_match('/\A[a-f0-9]{64}\z/D', $challenge) || !preg_match('/\A[0-9]{6}\z/D', $code))
		{
			return false;
		}
		$where = " WHERE challenge = '" . $this->db->sql_escape($challenge) . "' AND expires > " . (int) time();
		$this->db->sql_query('UPDATE ' . $this->table . ' SET attempts = attempts + 1' . $where . ' AND attempts < 5');
		if ((int) $this->db->sql_affectedrows() !== 1)
		{
			return false;
		}
		$match = $where . " AND code_hash = '" . $this->db->sql_escape($this->code_hash($challenge, $code)) . "'";
		$result = $this->db->sql_query('SELECT * FROM ' . $this->table . $match);
		$grant = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$grant)
		{
			return false;
		}
		$this->db->sql_query('DELETE FROM ' . $this->table . $match);
		if ((int) $this->db->sql_affectedrows() !== 1)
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
		$this->db->sql_query('DELETE FROM ' . $this->table);
	}
}
