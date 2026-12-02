<?php
namespace mundophpbb\advancedlogin\migrations;

class v140 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\advancedlogin\\migrations\\v130'];
	}

	public function update_schema()
	{
		return ['add_tables' => [
			$this->table_prefix . 'al_magic' => [
				'COLUMNS' => ['token_hash' => ['VCHAR:64', ''], 'user_id' => ['UINT', 0], 'fingerprint' => ['VCHAR:64', ''], 'expires' => ['TIMESTAMP', 0]],
				'PRIMARY_KEY' => 'token_hash',
				'KEYS' => ['expires' => ['INDEX', 'expires']],
			],
			$this->table_prefix . 'al_magic_rate' => [
				'COLUMNS' => ['bucket_key' => ['VCHAR:64', ''], 'hits' => ['UINT', 0], 'expires' => ['TIMESTAMP', 0]],
				'PRIMARY_KEY' => 'bucket_key',
				'KEYS' => ['expires' => ['INDEX', 'expires']],
			],
		]];
	}

	public function revert_schema()
	{
		return ['drop_tables' => [$this->table_prefix . 'al_magic', $this->table_prefix . 'al_magic_rate']];
	}

	public function update_data()
	{
		return [
			['config.add', ['advancedlogin_magic', 0]],
			['config.add', ['advancedlogin_magic_ttl', 15]],
			['config.add', ['advancedlogin_magic_secret', bin2hex(random_bytes(32))]],
		];
	}
}
