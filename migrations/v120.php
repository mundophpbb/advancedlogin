<?php
namespace mundophpbb\advancedlogin\migrations;

class v120 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\advancedlogin\\migrations\\v110'];
	}

	public function update_schema()
	{
		return ['add_tables' => [$this->table_prefix . 'al_audit' => [
			'COLUMNS' => [
				'audit_id' => ['UINT', null, 'auto_increment'],
				'audit_time' => ['TIMESTAMP', 0],
				'user_id' => ['UINT', 0],
				'method' => ['VCHAR:16', ''],
				'outcome' => ['VCHAR:16', ''],
				'ip' => ['VCHAR:40', ''],
				'agent' => ['VCHAR:255', ''],
			],
			'PRIMARY_KEY' => 'audit_id',
			'KEYS' => ['audit_time' => ['INDEX', 'audit_time'], 'outcome' => ['INDEX', 'outcome']],
		]]];
	}

	public function revert_schema()
	{
		return ['drop_tables' => [$this->table_prefix . 'al_audit']];
	}

	public function update_data()
	{
		return [
			['config.add', ['advancedlogin_audit', 0]],
			['config.add', ['advancedlogin_retention', 30]],
			['config.add', ['advancedlogin_audit_metadata', 0]],
			['module.add', ['acp', 'ACP_ADVANCEDLOGIN', ['module_basename' => '\\mundophpbb\\advancedlogin\\acp\\main_module', 'modes' => ['audit']]]],
		];
	}
}
