<?php
/**
 * @copyright (c) Mundo phpBB
 * @license GPL-2.0-only
 */
namespace mundophpbb\advancedlogin\auth\provider;

class advancedlogin extends \phpbb\auth\provider\db
{
	private $audit;
	private $method = 'username';
	private $magic_grant;

	// The controller supplies a redeemed grant only within the current request.
	public function grant_magic(array $row, $method = 'magic')
	{
		$marker = bin2hex(random_bytes(32));
		$this->magic_grant = ['marker' => $marker, 'row' => $row, 'method' => in_array($method, ['otp', 'github', 'discord', 'google', 'passkey'], true) ? $method : 'magic'];
		return $marker;
	}

	public function set_audit(\mundophpbb\advancedlogin\service\audit $audit)
	{
		$this->audit = $audit;
	}

	public function login($username, $password)
	{
		$this->method = 'username';
		if ($this->magic_grant !== null)
		{
			$grant = $this->magic_grant;
			$this->magic_grant = null;
			$this->method = $grant['method'];
			$login = $this->invalid_credentials();
			if (hash_equals($grant['marker'], $password) && $username === $grant['row']['username'] && !(defined('IN_ADMIN') && IN_ADMIN))
			{
				// Re-read account state before accepting any passwordless grant.
				$result = $this->db->sql_query('SELECT * FROM ' . USERS_TABLE . ' WHERE user_id = ' . (int) $grant['row']['user_id']);
				$row = $this->db->sql_fetchrow($result);
				$this->db->sql_freeresult($result);
				$magic = $GLOBALS['phpbb_container']->get('mundophpbb.advancedlogin.magic');
				if ($row && $row['username'] === $username && $row['user_password'] === $grant['row']['user_password'] && $row['user_email'] === $grant['row']['user_email'] && $row['user_passchg'] === $grant['row']['user_passchg'] && $magic->eligible($row))
				{
					$login = ['status' => LOGIN_SUCCESS, 'error_msg' => false, 'user_row' => $row];
				}
			}
		}
		else
		{
			$login = $this->authenticate($username, $password);
		}
		$this->audit->record($this->method, $login, $this->user->ip, $this->request->server('HTTP_USER_AGENT', ''));
		return $login;
	}

	private function authenticate($username, $password)
	{
		// Preserve administrative authentication and ordinary usernames.
		if (empty($this->config['advancedlogin_email']) && isset($this->config['advancedlogin_email']))
		{
			return parent::login($username, $password);
		}

		if ((defined('IN_ADMIN') && IN_ADMIN) || (defined('IN_CHECK_BAN') && IN_CHECK_BAN) || !filter_var($username, FILTER_VALIDATE_EMAIL) || !trim($password))
		{
			return parent::login($username, $password);
		}

		// Existing usernames always take precedence over email aliases.
		$sql = 'SELECT user_id FROM ' . USERS_TABLE . " WHERE username_clean = '" . $this->db->sql_escape(utf8_clean_string($username)) . "'";
		$result = $this->db->sql_query_limit($sql, 1);
		$existing = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if ($existing)
		{
			return parent::login($username, $password);
		}

		$this->method = 'email';
		// Read at most two rows; shared addresses cannot identify an account.
		$sql = 'SELECT user_id, username FROM ' . USERS_TABLE . " WHERE LOWER(user_email) = '" . $this->db->sql_escape(strtolower($username)) . "'";
		$result = $this->db->sql_query_limit($sql, 2);
		$account = $this->db->sql_fetchrow($result);
		$duplicate = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$account || $duplicate)
		{
			// Delegate failures too, so native IP attempt accounting still runs.
			$login = parent::login($username, $password);
			if ($login['status'] === LOGIN_SUCCESS)
			{
				return $this->invalid_credentials();
			}
		}
		else
		{
			$login = parent::login($account['username'], $password);
			// Fail closed if the username was reassigned during authentication.
			if ($login['status'] === LOGIN_SUCCESS && (int) $login['user_row']['user_id'] !== (int) $account['user_id'])
			{
				return $this->invalid_credentials();
			}
		}

		// Use the same public message for unknown, shared and incorrect aliases.
		if (in_array($login['status'], [LOGIN_ERROR_USERNAME, LOGIN_ERROR_PASSWORD], true))
		{
			return $this->invalid_credentials();
		}
		return $login;
	}

	private function invalid_credentials()
	{
		return [
			'status' => LOGIN_ERROR_PASSWORD,
			'error_msg' => 'LOGIN_ERROR_PASSWORD',
			'user_row' => ['user_id' => ANONYMOUS],
		];
	}
}
