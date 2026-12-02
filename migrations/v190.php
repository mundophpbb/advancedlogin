<?php
namespace mundophpbb\advancedlogin\migrations;

class v190 extends \phpbb\db\migration\migration
{
	public static function depends_on() { return ['\\mundophpbb\\advancedlogin\\migrations\\v180']; }
	public function update_data() { return [['config.add', ['advancedlogin_github', 0]], ['config.add', ['advancedlogin_github_id', '']], ['config.add', ['advancedlogin_discord', 0]], ['config.add', ['advancedlogin_discord_id', '']]]; }
	public function update_schema()
	{
		return ['add_tables' => [
			$this->table_prefix . 'al_github' => ['COLUMNS' => ['user_id' => ['UINT', 0], 'subject_hash' => ['VCHAR:64', '']], 'PRIMARY_KEY' => 'user_id', 'KEYS' => ['subject' => ['UNIQUE', 'subject_hash']]],
			$this->table_prefix . 'al_github_state' => ['COLUMNS' => ['state_hash' => ['VCHAR:64', ''], 'binding' => ['VCHAR:64', ''], 'verifier' => ['VCHAR:64', ''], 'user_id' => ['UINT', 0], 'expires' => ['TIMESTAMP', 0]], 'PRIMARY_KEY' => 'state_hash', 'KEYS' => ['expiry' => ['INDEX', 'expires']]],
			$this->table_prefix . 'al_discord' => ['COLUMNS' => ['user_id' => ['UINT', 0], 'subject_hash' => ['VCHAR:64', '']], 'PRIMARY_KEY' => 'user_id', 'KEYS' => ['subject' => ['UNIQUE', 'subject_hash']]],
			$this->table_prefix . 'al_discord_state' => ['COLUMNS' => ['state_hash' => ['VCHAR:64', ''], 'binding' => ['VCHAR:64', ''], 'verifier' => ['VCHAR:64', ''], 'user_id' => ['UINT', 0], 'expires' => ['TIMESTAMP', 0]], 'PRIMARY_KEY' => 'state_hash', 'KEYS' => ['expiry' => ['INDEX', 'expires']]],
		]];
	}
	public function revert_schema() { return ['drop_tables' => [$this->table_prefix . 'al_github', $this->table_prefix . 'al_github_state', $this->table_prefix . 'al_discord', $this->table_prefix . 'al_discord_state']]; }
}
