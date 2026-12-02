<?php
namespace mundophpbb\advancedlogin\service;

class devices
{
	public function enabled()
	{
		global $config, $request;
		return $config['auth_method'] === 'advancedlogin' && !empty($config['advancedlogin_devices']) && !empty($config['cookie_secure']) && in_array(strtolower($request->server('HTTPS', '')), ['on', '1'], true);
	}

	public function current_hash($create = false)
	{
		global $request, $user, $config;
		$token = $request->variable($config['cookie_name'] . '_al_device', '', false, \phpbb\request\request_interface::COOKIE);
		if (!preg_match('/^[a-f0-9]{64}$/D', $token))
		{
			if (!$create || !$this->enabled() || headers_sent())
			{
				return '';
			}
			$token = bin2hex(random_bytes(32));
			$user->set_cookie('al_device', $token, time() + 31536000, true);
		}
		return hash('sha256', (int) $user->data['user_id'] . ':' . $token);
	}

	public function prune()
	{
		global $db, $config, $table_prefix;
		$db->sql_query('DELETE FROM ' . $table_prefix . 'al_devices WHERE last_seen < ' . (int) (time() - max(1, min(365, (int) $config['advancedlogin_device_days'])) * 86400));
	}

	public function observe()
	{
		global $db, $user, $request, $table_prefix, $config;
		if (!$this->enabled() || empty($user->data['is_registered']) || !empty($user->data['is_bot']) || empty($user->session_id))
		{
			return;
		}
		$hash = $this->current_hash(true);
		if ($hash === '')
		{
			return;
		}
		$id = (int) $user->data['user_id'];
		$table = $table_prefix . 'al_devices';
		$where = ' WHERE user_id = ' . (int) $id . " AND device_hash = '" . $db->sql_escape($hash) . "'";
		$result = $db->sql_query('SELECT last_seen FROM ' . $table . $where);
		$row = $db->sql_fetchrow($result);
		$db->sql_freeresult($result);
		if ($row && (int) $row['last_seen'] > time() - 3600)
		{
			return;
		}
		$this->prune();
		if ($row && (int) $row['last_seen'] < time() - max(1, min(365, (int) $config['advancedlogin_device_days'])) * 86400)
		{
			$row = false;
		}
		$values = ['last_seen' => time(), 'browser' => substr(preg_replace('/[^\x20-\x7e]/', '', $request->server('HTTP_USER_AGENT', '')), 0, 255)];
		if ($row)
		{
			$db->sql_query('UPDATE ' . $table . ' SET ' . $db->sql_build_array('UPDATE', $values) . $where);
			return;
		}
		$result = $db->sql_query('SELECT COUNT(*) AS total FROM ' . $table . ' WHERE user_id = ' . (int) $id);
		$count = (int) $db->sql_fetchfield('total');
		$db->sql_freeresult($result);
		if ($count >= 100)
		{
			return;
		}
		// Concurrent first requests may race; recognition must not interrupt access.
		$db->sql_return_on_error(true);
		$inserted = $db->sql_query('INSERT INTO ' . $table . ' ' . $db->sql_build_array('INSERT', $values + ['user_id' => $id, 'device_hash' => $hash, 'first_seen' => time()]));
		$db->sql_return_on_error(false);
		if ($inserted !== false)
		{
			(new alerts())->send($id, 'browser');
		}
	}
}
