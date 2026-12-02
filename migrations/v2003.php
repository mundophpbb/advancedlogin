<?php
namespace mundophpbb\advancedlogin\migrations;

/** Encrypted OAuth client secrets saved from the ACP (removed again on purge). */
class v2003 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\advancedlogin\\migrations\\v2002'];
	}

	public function update_data()
	{
		return [
			['config_text.add', ['advancedlogin_secret_github', '']],
			['config_text.add', ['advancedlogin_secret_discord', '']],
			['config_text.add', ['advancedlogin_secret_google', '']],
		];
	}
}
