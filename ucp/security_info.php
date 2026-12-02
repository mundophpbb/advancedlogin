<?php
namespace mundophpbb\advancedlogin\ucp;

class security_info
{
	public function module()
	{
		return [
			'filename' => '\\mundophpbb\\advancedlogin\\ucp\\security_module',
			'title' => 'UCP_AL_SECURITY',
			'modes' => ['passkeys' => ['title' => 'UCP_AL_PASSKEYS', 'auth' => 'ext_mundophpbb/advancedlogin', 'cat' => ['UCP_AL_SECURITY']], 'alerts' => ['title' => 'UCP_AL_ALERTS', 'auth' => 'ext_mundophpbb/advancedlogin', 'cat' => ['UCP_AL_SECURITY']], 'devices' => ['title' => 'UCP_AL_DEVICES', 'auth' => 'ext_mundophpbb/advancedlogin', 'cat' => ['UCP_AL_SECURITY']], 'accounts' => ['title' => 'UCP_AL_ACCOUNTS', 'auth' => 'ext_mundophpbb/advancedlogin', 'cat' => ['UCP_AL_SECURITY']], 'totp' => ['title' => 'UCP_AL_TOTP', 'auth' => 'ext_mundophpbb/advancedlogin', 'cat' => ['UCP_AL_SECURITY']], 'sessions' => ['title' => 'UCP_AL_SESSIONS', 'auth' => 'ext_mundophpbb/advancedlogin', 'cat' => ['UCP_AL_SECURITY']]],
		];
	}
}
