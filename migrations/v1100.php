<?php
namespace mundophpbb\advancedlogin\migrations;

class v1100 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\advancedlogin\\migrations\\v190'];
	}

	public function update_data()
	{
		return [
			['module.add', ['ucp', 'UCP_AL_SECURITY', ['module_basename' => '\\mundophpbb\\advancedlogin\\ucp\\security_module', 'modes' => ['accounts']]]],
		];
	}
}
