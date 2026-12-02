<?php
namespace mundophpbb\advancedlogin\migrations;

class v2000 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\advancedlogin\\migrations\\v1130'];
	}

	public function update_schema()
	{
		return ['add_tables' => [
			$this->table_prefix . 'al_passkeys' => [
				'COLUMNS' => [
					'credential_hash' => ['VCHAR:64', ''],
					'user_id' => ['UINT', 0],
					'credential_id' => ['TEXT', ''],
					'public_key' => ['TEXT', ''],
					'label' => ['VCHAR_UNI:255', ''],
					'rp_id' => ['VCHAR:255', ''],
					'sign_count' => ['BINT', 0],
					'created_at' => ['TIMESTAMP', 0],
					'last_used' => ['TIMESTAMP', 0],
				],
				'PRIMARY_KEY' => 'credential_hash',
				'KEYS' => ['owner' => ['INDEX', 'user_id']],
			],
		]];
	}

	public function revert_schema()
	{
		return ['drop_tables' => [$this->table_prefix . 'al_passkeys']];
	}
}
