<?php
namespace mundophpbb\advancedlogin\controller;

class discord
{
	public static function enabled()
	{
		global $config;
		return !empty($config['advancedlogin_discord']) && !empty($config['advancedlogin_discord_id']) && \mundophpbb\advancedlogin\service\secrets::get('ADVANCEDLOGIN_DISCORD_SECRET') && function_exists('curl_init') && $config['auth_method'] === 'advancedlogin' && !empty($config['cookie_secure']) && !empty($config['force_server_vars']) && $config['server_protocol'] === 'https://' && empty($config['board_disable']);
	}

	public static function callback_url()
	{
		global $phpEx;
		return rtrim(generate_board_url(), '/') . '/app.' . $phpEx . '/advancedlogin/discord-callback';
	}

	private function redirect($url)
	{
		$response = new \Symfony\Component\HttpFoundation\RedirectResponse($url, 303);
		$response->headers->set('Cache-Control', 'no-store');
		$response->headers->set('Referrer-Policy', 'no-referrer');
		return $response;
	}

	private function remote($url, array $fields = [], $token = '')
	{
		$ch = curl_init($url);
		curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15, CURLOPT_FOLLOWLOCATION => false, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS]);
		if ($fields) { curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields)); }
		$headers = ['Accept: application/json', 'User-Agent: Mundo-phpBB-AdvancedLogin'];
		if ($token !== '') { $headers[] = 'Authorization: Bearer ' . $token; }
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		$body = curl_exec($ch);
		$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);
		return $status === 200 && is_string($body) ? json_decode($body, true, 32, JSON_BIGINT_AS_STRING) : null;
	}

	public function handle()
	{
		global $config, $db, $table_prefix, $request, $user, $auth, $template, $language, $phpbb_container, $phpEx;
		$language->add_lang('common', 'mundophpbb/advancedlogin');
		$helper = $phpbb_container->get('controller.helper');
		$magic = $phpbb_container->get('mundophpbb.advancedlogin.magic');
		if (!self::enabled() || !in_array(strtolower($request->server('HTTPS', '')), ['on', '1'], true)) { throw new \phpbb\exception\http_exception(403, 'AL_DISCORD_UNAVAILABLE'); }
		$id = (int) $user->data['user_id'];
		$guest = $id === ANONYMOUS;
		$links = $table_prefix . 'al_discord';
		$states = $table_prefix . 'al_discord_state';
		$binding = hash('sha256', $user->session_id . ':' . $id . ':' . $config['advancedlogin_discord_id'] . ':' . hash('sha256', \mundophpbb\advancedlogin\service\secrets::get('ADVANCEDLOGIN_DISCORD_SECRET')));
		$db->sql_query('DELETE FROM ' . $states . ' WHERE expires <= ' . (int) time());
		add_form_key('advancedlogin_discord');
		$magic->prune();
		if ($request->is_set_post('discord_start') || $request->is_set_post('discord_unlink'))
		{
			if (!check_form_key('advancedlogin_discord')) { throw new \phpbb\exception\http_exception(400, 'FORM_INVALID'); }
			if (!$magic->allow('discord-start', $user->ip, 15, 900)) { throw new \phpbb\exception\http_exception(403, 'AL_DISCORD_FAILED'); }
			if (!$guest)
			{
				$password = $request->variable('password', '', true, \phpbb\request\request_interface::POST);
				if (!$magic->allow('discord-password', (string) $id, 5, 300) || !$phpbb_container->get('passwords.manager')->check($password, $user->data['user_password'])) { throw new \phpbb\exception\http_exception(403, 'AL_DISCORD_FAILED'); }
			}
			if ($request->is_set_post('discord_unlink') && !$guest)
			{
				$db->sql_query('DELETE FROM ' . $links . ' WHERE user_id = ' . (int) $id);
				if ($db->sql_affectedrows() > 0) { (new \mundophpbb\advancedlogin\service\alerts())->send($id, 'unlinked'); }
				$db->sql_query('DELETE FROM ' . $states . ' WHERE user_id = ' . (int) $id);
				return $this->redirect($helper->route('mundophpbb_advancedlogin_discord'));
			}
			if (!$guest && !$magic->eligible($user->data)) { throw new \phpbb\exception\http_exception(403, 'AL_DISCORD_FAILED'); }
			$state = bin2hex(random_bytes(32));
			$verifier = bin2hex(random_bytes(32));
			$db->sql_query('INSERT INTO ' . $states . ' ' . $db->sql_build_array('INSERT', ['state_hash' => hash('sha256', $state), 'binding' => $binding, 'verifier' => $verifier, 'user_id' => $id, 'expires' => time() + 300]));
			return $this->redirect('https://discord.com/oauth2/authorize?' . http_build_query(['client_id' => $config['advancedlogin_discord_id'], 'redirect_uri' => self::callback_url(), 'response_type' => 'code', 'scope' => 'identify', 'state' => $state, 'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='), 'code_challenge_method' => 'S256']));
		}
		if ($request->is_set('state'))
		{
			$state = $request->variable('state', '');
			$code = $request->variable('code', '');
			if (!preg_match('/\A[a-f0-9]{64}\z/D', $state) || !$magic->allow('discord-callback', $user->ip, 20, 900)) { throw new \phpbb\exception\http_exception(403, 'AL_DISCORD_FAILED'); }
			$where = " WHERE state_hash = '" . $db->sql_escape(hash('sha256', $state)) . "' AND binding = '" . $db->sql_escape($binding) . "' AND expires > " . (int) time();
			$result = $db->sql_query('SELECT * FROM ' . $states . $where);
			$row = $db->sql_fetchrow($result); $db->sql_freeresult($result);
			$db->sql_query('DELETE FROM ' . $states . $where);
			if (!$row || $db->sql_affectedrows() !== 1 || !$code || (int) $row['user_id'] !== $id) { throw new \phpbb\exception\http_exception(403, 'AL_DISCORD_FAILED'); }
			$token = $this->remote('https://discord.com/api/v10/oauth2/token', ['code' => $code, 'client_id' => $config['advancedlogin_discord_id'], 'client_secret' => \mundophpbb\advancedlogin\service\secrets::get('ADVANCEDLOGIN_DISCORD_SECRET'), 'redirect_uri' => self::callback_url(), 'grant_type' => 'authorization_code', 'code_verifier' => $row['verifier']]);
			if (empty($token['access_token']) || !is_string($token['access_token']) || preg_match('/[\r\n]/', $token['access_token'])) { throw new \phpbb\exception\http_exception(403, 'AL_DISCORD_FAILED'); }
			$info = $this->remote('https://discord.com/api/v10/users/@me', [], $token['access_token']);
			if (!isset($info['id']) || (!is_string($info['id']) && !is_int($info['id'])) || !preg_match('/\A[1-9][0-9]{0,29}\z/D', (string) $info['id'])) { throw new \phpbb\exception\http_exception(403, 'AL_DISCORD_FAILED'); }
			$subject = hash('sha256', (string) $info['id']);
			if (!$guest)
			{
				if (!$magic->eligible($user->data)) { throw new \phpbb\exception\http_exception(403, 'AL_DISCORD_FAILED'); }
				$db->sql_return_on_error(true);
				try { $ok = $db->sql_query('INSERT INTO ' . $links . ' ' . $db->sql_build_array('INSERT', ['user_id' => $id, 'subject_hash' => $subject])); }
				finally { $db->sql_return_on_error(false); }
				if (!$ok) { throw new \phpbb\exception\http_exception(403, 'AL_DISCORD_FAILED'); }
				(new \mundophpbb\advancedlogin\service\alerts())->send($id, 'linked');
				return $this->redirect($helper->route('mundophpbb_advancedlogin_discord'));
			}
			$result = $db->sql_query('SELECT u.* FROM ' . USERS_TABLE . ' u JOIN ' . $links . " g ON g.user_id = u.user_id WHERE g.subject_hash = '" . $db->sql_escape($subject) . "'");
			$account = $db->sql_fetchrow($result); $db->sql_freeresult($result);
			if ($magic->eligible($account))
			{
				$provider = $phpbb_container->get('auth.provider_collection')->get_provider();
				if ($provider instanceof \mundophpbb\advancedlogin\auth\provider\advancedlogin)
				{
					$login = $auth->login($account['username'], $provider->grant_magic($account, 'discord'), false, true, false);
					if ($login['status'] === LOGIN_SUCCESS) { return $this->redirect(rtrim(generate_board_url(), '/') . '/index.' . $phpEx); }
				}
			}
			throw new \phpbb\exception\http_exception(403, 'AL_DISCORD_FAILED');
		}
		$result = $db->sql_query('SELECT user_id FROM ' . $links . ' WHERE user_id = ' . (int) $id);
		$linked = (bool) $db->sql_fetchrow($result); $db->sql_freeresult($result);
		$template->assign_var('U_AL_ACCOUNTS', !$guest ? append_sid(rtrim(generate_board_url(), '/') . '/ucp.' . $phpEx, 'i=-mundophpbb-advancedlogin-ucp-security_module&amp;mode=accounts') : '');
		$template->assign_vars(['U_DISCORD_ACTION' => $helper->route('mundophpbb_advancedlogin_discord'), 'S_DISCORD_GUEST' => $guest, 'S_DISCORD_LINKED' => $linked]);
		$response = $helper->render('advancedlogin_discord.html', $language->lang('AL_DISCORD_TITLE'));
		$response->headers->set('Cache-Control', 'no-store, private');
		$response->headers->set('Referrer-Policy', 'no-referrer');
		return $response;
	}
}
