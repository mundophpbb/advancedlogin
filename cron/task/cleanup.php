<?php
/**
 * @copyright (c) Mundo phpBB
 * @license GPL-2.0-only
 */
namespace mundophpbb\advancedlogin\cron\task;

class cleanup extends \phpbb\cron\task\base
{
	private $config;
	private $db;
	private $prefix;

	public function __construct(\phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, $prefix)
	{
		$this->config = $config;
		$this->db = $db;
		$this->prefix = $prefix;
	}

	public function is_runnable()
	{
		return isset($this->config['advancedlogin_last_cleanup']);
	}

	public function should_run()
	{
		return (int) $this->config['advancedlogin_last_cleanup'] <= time() - 3600;
	}

	public function run()
	{
		$now = time();
		foreach (['al_magic', 'al_magic_rate', 'al_otp', 'al_google_state', 'al_github_state', 'al_discord_state', 'al_pk_challenges'] as $suffix)
		{
			$this->db->sql_query('DELETE FROM ' . $this->prefix . $suffix . ' WHERE expires <= ' . (int) $now);
		}
		$audit_cutoff = $now - max(1, min(365, (int) $this->config['advancedlogin_retention'])) * 86400;
		$device_cutoff = $now - max(1, min(365, (int) $this->config['advancedlogin_device_days'])) * 86400;
		$this->db->sql_query('DELETE FROM ' . $this->prefix . 'al_audit WHERE audit_time < ' . (int) $audit_cutoff);
		$this->db->sql_query('DELETE FROM ' . $this->prefix . 'al_devices WHERE last_seen < ' . (int) $device_cutoff);
		$this->config->set('advancedlogin_last_cleanup', $now, true);
	}
}
