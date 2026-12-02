<?php
/** @copyright (c) Mundo phpBB
 * @license GPL-2.0-only
 */
namespace mundophpbb\advancedlogin\migrations;

class v110 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\phpbb\\db\\migration\\data\\v310\\alpha1'];
	}

	public function update_data()
	{
		return [
			['config.add', ['advancedlogin_email', 1]],
			['module.add', ['acp', 'ACP_CAT_DOT_MODS', 'ACP_ADVANCEDLOGIN']],
			['module.add', ['acp', 'ACP_ADVANCEDLOGIN', ['module_basename' => '\\mundophpbb\\advancedlogin\\acp\\main_module', 'modes' => ['settings']]]],
		];
	}
}
