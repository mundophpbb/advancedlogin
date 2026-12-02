<?php
namespace mundophpbb\advancedlogin\acp;

class main_info
{
	public function module()
	{
		return [
			'filename' => '\\mundophpbb\\advancedlogin\\acp\\main_module',
			'title' => 'ACP_ADVANCEDLOGIN',
			'modes' => [
				'audit' => ['title' => 'ACP_ADVANCEDLOGIN_AUDIT', 'auth' => 'ext_mundophpbb/advancedlogin && acl_a_board', 'cat' => ['ACP_ADVANCEDLOGIN']],
				'settings' => ['title' => 'ACP_ADVANCEDLOGIN_SETTINGS', 'auth' => 'ext_mundophpbb/advancedlogin && acl_a_board', 'cat' => ['ACP_ADVANCEDLOGIN']],
			],
		];
	}
}
