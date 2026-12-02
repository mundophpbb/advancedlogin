<?php
namespace mundophpbb\advancedlogin\migrations;

class v2001 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\advancedlogin\\migrations\\v2000'];
	}

	public function update_data()
	{
		return [
			['config.add', ['advancedlogin_passkey_enroll', 0]],
			['module.add', ['ucp', 'UCP_AL_SECURITY', ['module_basename' => '\\mundophpbb\\advancedlogin\\ucp\\security_module', 'modes' => ['passkeys']]]],
		];
	}

	public function update_schema()
	{
		return ['add_tables' => [$this->table_prefix . 'al_pk_challenges' => [
			'COLUMNS' => ['challenge_hash' => ['VCHAR:64', ''], 'user_id' => ['UINT', 0], 'binding' => ['VCHAR:64', ''], 'expires' => ['TIMESTAMP', 0]],
			'PRIMARY_KEY' => 'challenge_hash',
			'KEYS' => ['expiry' => ['INDEX', 'expires']],
		]]];
	}

	public function revert_schema()
	{
		return ['drop_tables' => [$this->table_prefix . 'al_pk_challenges']];
	}
}
