<?php
namespace mundophpbb\advancedlogin\migrations;

class v1130 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\advancedlogin\\migrations\\v1120'];
	}

	public function update_data()
	{
		return [['config.add', ['advancedlogin_last_cleanup', 0, true]]];
	}
}
