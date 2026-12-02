<?php
namespace mundophpbb\advancedlogin\migrations;
class v160 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\advancedlogin\\migrations\\v150'];
	}
	public function update_schema()
	{
		return ['add_tables' => [$this->table_prefix . 'al_totp' => ['COLUMNS' => ['user_id' => ['UINT', 0], 'secret_box' => ['VCHAR:255', ''], 'last_step' => ['UINT', 0]], 'PRIMARY_KEY' => 'user_id']]];
	}
	public function revert_schema()
	{
		return ['drop_tables' => [$this->table_prefix . 'al_totp']];
	}
	public function update_data()
	{
		return [['config.add', ['advancedlogin_totp_enroll', 0]], ['module.add', ['ucp', 'UCP_AL_SECURITY', ['module_basename' => '\\mundophpbb\\advancedlogin\\ucp\\security_module', 'modes' => ['totp']]]]];
	}
}
