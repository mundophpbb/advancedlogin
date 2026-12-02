<?php
namespace mundophpbb\advancedlogin\migrations;

class v1110 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\advancedlogin\\migrations\\v1100'];
	}

	public function update_data()
	{
		return [
			['config.add', ['advancedlogin_devices', 0]],
			['config.add', ['advancedlogin_device_days', 90]],
			['module.add', ['ucp', 'UCP_AL_SECURITY', ['module_basename' => '\\mundophpbb\\advancedlogin\\ucp\\security_module', 'modes' => ['devices']]]],
		];
	}

	public function update_schema()
	{
		return ['add_tables' => [$this->table_prefix . 'al_devices' => [
			'COLUMNS' => ['user_id' => ['UINT', 0], 'device_hash' => ['VCHAR:64', ''], 'first_seen' => ['TIMESTAMP', 0], 'last_seen' => ['TIMESTAMP', 0], 'browser' => ['VCHAR:255', '']],
			'PRIMARY_KEY' => ['user_id', 'device_hash'],
			'KEYS' => ['expiry' => ['INDEX', 'last_seen']],
		]]];
	}

	public function revert_schema()
	{
		return ['drop_tables' => [$this->table_prefix . 'al_devices']];
	}
}
