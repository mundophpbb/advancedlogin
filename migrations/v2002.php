<?php
namespace mundophpbb\advancedlogin\migrations;

class v2002 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['advancedlogin_passkey_login']);
	}

	public static function depends_on()
	{
		return ['\\mundophpbb\\advancedlogin\\migrations\\v2001'];
	}

	public function update_data()
	{
		return [['config.add', ['advancedlogin_passkey_login', 0]]];
	}
}
