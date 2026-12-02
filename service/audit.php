<?php
namespace mundophpbb\advancedlogin\service;

class audit
{
	private $db;
	private $config;
	private $table;

	public function __construct(\phpbb\db\driver\driver_interface $db, \phpbb\config\config $config, $prefix)
	{
		$this->db = $db;
		$this->config = $config;
		$this->table = $prefix . 'al_audit';
	}

	public function prune()
	{
		$cutoff = time() - max(1, min(365, (int) $this->config['advancedlogin_retention'])) * 86400;
		$this->db->sql_query('DELETE FROM ' . $this->table . ' WHERE audit_time < ' . (int) $cutoff);
	}

	public function record($method, $login, $ip, $agent)
	{
		if (empty($this->config['advancedlogin_audit']))
		{
			return;
		}
		$success = $login['status'] === LOGIN_SUCCESS;
		$metadata = !empty($this->config['advancedlogin_audit_metadata']);
		$row = [
			'audit_time' => time(),
			'user_id' => $success ? (int) $login['user_row']['user_id'] : 0,
			'method' => $method,
			'outcome' => $success ? 'accepted' : 'rejected',
			'ip' => $metadata && filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '',
			'agent' => $metadata ? substr(preg_replace('/[^\x20-\x7E]/', '', $agent), 0, 255) : '',
		];
		// Audit storage must not prevent authentication on a database write failure.
		$this->db->sql_return_on_error(true);
		try
		{
			$this->db->sql_query('INSERT INTO ' . $this->table . ' ' . $this->db->sql_build_array('INSERT', $row));
			$this->prune();
		}
		finally
		{
			$this->db->sql_return_on_error(false);
		}
	}
}
