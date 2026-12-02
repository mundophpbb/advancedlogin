<?php
namespace mundophpbb\advancedlogin\migrations;

class v1120 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\advancedlogin\\migrations\\v1110'];
	}

	public function update_data()
	{
		return [
			['config.add', ['advancedlogin_alerts', 0]],
			['module.add', ['ucp', 'UCP_AL_SECURITY', ['module_basename' => '\\mundophpbb\\advancedlogin\\ucp\\security_module', 'modes' => ['alerts']]]],
		];
	}

	public function update_schema()
	{
		return ['add_columns' => [USERS_TABLE => ['user_al_alerts' => ['UINT', 0]]]];
	}

	public function revert_schema()
	{
		return ['drop_columns' => [USERS_TABLE => ['user_al_alerts']]];
	}
}
