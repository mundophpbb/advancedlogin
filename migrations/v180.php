<?php
namespace mundophpbb\advancedlogin\migrations;

class v180 extends \phpbb\db\migration\migration
{
	public static function depends_on() { return ['\\mundophpbb\\advancedlogin\\migrations\\v170']; }
	public function update_data() { return [['config.add', ['advancedlogin_google', 0]], ['config.add', ['advancedlogin_google_id', '']]]; }
	public function update_schema()
	{
		return ['add_tables' => [
			$this->table_prefix . 'al_google' => ['COLUMNS' => ['user_id' => ['UINT', 0], 'subject_hash' => ['VCHAR:64', '']], 'PRIMARY_KEY' => 'user_id', 'KEYS' => ['subject' => ['UNIQUE', 'subject_hash']]],
			$this->table_prefix . 'al_google_state' => ['COLUMNS' => ['state_hash' => ['VCHAR:64', ''], 'binding' => ['VCHAR:64', ''], 'verifier' => ['VCHAR:64', ''], 'user_id' => ['UINT', 0], 'expires' => ['TIMESTAMP', 0]], 'PRIMARY_KEY' => 'state_hash', 'KEYS' => ['expiry' => ['INDEX', 'expires']]],
		]];
	}
	public function revert_schema() { return ['drop_tables' => [$this->table_prefix . 'al_google', $this->table_prefix . 'al_google_state']]; }
}
