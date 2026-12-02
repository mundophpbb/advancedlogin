<?php
namespace mundophpbb\advancedlogin\migrations;

class v170 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\advancedlogin\\migrations\\v160'];
	}

	public function update_schema()
	{
		return ['add_columns' => [$this->table_prefix . 'al_totp' => ['recovery_hashes' => ['TEXT', '']]]];
	}

	public function revert_schema()
	{
		return ['drop_columns' => [$this->table_prefix . 'al_totp' => ['recovery_hashes']]];
	}
}
