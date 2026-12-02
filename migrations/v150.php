<?php
namespace mundophpbb\advancedlogin\migrations;

class v150 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\advancedlogin\\migrations\\v140'];
	}

	public function update_schema()
	{
		return ['add_tables' => [$this->table_prefix . 'al_otp' => [
			'COLUMNS' => ['challenge' => ['VCHAR:64', ''], 'code_hash' => ['VCHAR:64', ''], 'user_id' => ['UINT', 0], 'fingerprint' => ['VCHAR:64', ''], 'expires' => ['TIMESTAMP', 0], 'attempts' => ['UINT', 0]],
			'PRIMARY_KEY' => 'challenge', 'KEYS' => ['expires' => ['INDEX', 'expires']],
		]]];
	}

	public function revert_schema()
	{
		return ['drop_tables' => [$this->table_prefix . 'al_otp']];
	}

	public function update_data()
	{
		return [['config.add', ['advancedlogin_otp', 0]], ['config.add', ['advancedlogin_otp_ttl', 10]]];
	}
}
