<?php
namespace mundophpbb\advancedlogin\controller;

class google
{
	public static function enabled()
	{
		global $config;
		return !empty($config['advancedlogin_google']) && !empty($config['advancedlogin_google_id']) && \mundophpbb\advancedlogin\service\secrets::get('ADVANCEDLOGIN_GOOGLE_SECRET') && function_exists('curl_init') && $config['auth_method'] === 'advancedlogin' && !empty($config['cookie_secure']) && !empty($config['force_server_vars']) && $config['server_protocol'] === 'https://' && empty($config['board_disable']);
	}

	public static function callback_url()
	{
		global $phpEx;
		return rtrim(generate_board_url(), '/') . '/app.' . $phpEx . '/advancedlogin/google-callback';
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
		if ($token !== '') { curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $token]); }
		$body = curl_exec($ch);
		$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);
		return $status === 200 && is_string($body) ? json_decode($body, true) : null;
	}

	public function handle()
	{
		global $config, $db, $table_prefix, $request, $user, $auth, $template, $language, $phpbb_container, $phpEx;
		$language->add_lang('common', 'mundophpbb/advancedlogin');
		$helper = $phpbb_container->get('controller.helper');
		$magic = $phpbb_container->get('mundophpbb.advancedlogin.magic');
		if (!self::enabled() || !in_array(strtolower($request->server('HTTPS', '')), ['on', '1'], true)) { throw new \phpbb\exception\http_exception(403, 'AL_GOOGLE_UNAVAILABLE'); }
		$id = (int) $user->data['user_id'];
		$guest = $id === ANONYMOUS;
		$links = $table_prefix . 'al_google';
		$states = $table_prefix . 'al_google_state';
		$binding = hash('sha256', $user->session_id . ':' . $id . ':' . $config['advancedlogin_google_id']);
		$db->sql_query('DELETE FROM ' . $states . ' WHERE expires <= ' . (int) time());
		add_form_key('advancedlogin_google');
		$magic->prune();
		if ($request->is_set_post('google_start') || $request->is_set_post('google_unlink'))
		{
			if (!check_form_key('advancedlogin_google')) { throw new \phpbb\exception\http_exception(400, 'FORM_INVALID'); }
			if (!$magic->allow('google-start', $user->ip, 15, 900)) { throw new \phpbb\exception\http_exception(403, 'AL_GOOGLE_FAILED'); }
			if (!$guest)
			{
				$password = $request->variable('password', '', true, \phpbb\request\request_interface::POST);
				if (!$magic->allow('google-password', (string) $id, 5, 300) || !$phpbb_container->get('passwords.manager')->check($password, $user->data['user_password'])) { throw new \phpbb\exception\http_exception(403, 'AL_GOOGLE_FAILED'); }
			}
			if ($request->is_set_post('google_unlink') && !$guest)
			{
				$db->sql_query('DELETE FROM ' . $links . ' WHERE user_id = ' . (int) $id);
				if ($db->sql_affectedrows() > 0) { (new \mundophpbb\advancedlogin\service\alerts())->send($id, 'unlinked'); }
				$db->sql_query('DELETE FROM ' . $states . ' WHERE user_id = ' . (int) $id);
				return $this->redirect($helper->route('mundophpbb_advancedlogin_google'));
			}
			if (!$guest && !$magic->eligible($user->data)) { throw new \phpbb\exception\http_exception(403, 'AL_GOOGLE_FAILED'); }
			$state = bin2hex(random_bytes(32));
			$verifier = bin2hex(random_bytes(32));
			$db->sql_query('INSERT INTO ' . $states . ' ' . $db->sql_build_array('INSERT', ['state_hash' => hash('sha256', $state), 'binding' => $binding, 'verifier' => $verifier, 'user_id' => $id, 'expires' => time() + 300]));
			return $this->redirect('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query(['client_id' => $config['advancedlogin_google_id'], 'redirect_uri' => self::callback_url(), 'response_type' => 'code', 'scope' => 'openid', 'state' => $state, 'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='), 'code_challenge_method' => 'S256', 'prompt' => 'select_account']));
		}
		if ($request->is_set('state'))
		{
			$state = $request->variable('state', '');
			$code = $request->variable('code', '');
			if (!preg_match('/\A[a-f0-9]{64}\z/D', $state) || !$magic->allow('google-callback', $user->ip, 20, 900)) { throw new \phpbb\exception\http_exception(403, 'AL_GOOGLE_FAILED'); }
			$where = " WHERE state_hash = '" . $db->sql_escape(hash('sha256', $state)) . "' AND binding = '" . $db->sql_escape($binding) . "' AND expires > " . (int) time();
			$result = $db->sql_query('SELECT * FROM ' . $states . $where);
			$row = $db->sql_fetchrow($result); $db->sql_freeresult($result);
			$db->sql_query('DELETE FROM ' . $states . $where);
			if (!$row || $db->sql_affectedrows() !== 1 || !$code || (int) $row['user_id'] !== $id) { throw new \phpbb\exception\http_exception(403, 'AL_GOOGLE_FAILED'); }
			$token = $this->remote('https://oauth2.googleapis.com/token', ['code' => $code, 'client_id' => $config['advancedlogin_google_id'], 'client_secret' => \mundophpbb\advancedlogin\service\secrets::get('ADVANCEDLOGIN_GOOGLE_SECRET'), 'redirect_uri' => self::callback_url(), 'grant_type' => 'authorization_code', 'code_verifier' => $row['verifier']]);
			if (empty($token['access_token']) || !is_string($token['access_token']) || preg_match('/[\r\n]/', $token['access_token'])) { throw new \phpbb\exception\http_exception(403, 'AL_GOOGLE_FAILED'); }
			$info = $this->remote('https://openidconnect.googleapis.com/v1/userinfo', [], $token['access_token']);
			if (empty($info['sub']) || !is_string($info['sub'])) { throw new \phpbb\exception\http_exception(403, 'AL_GOOGLE_FAILED'); }
			$subject = hash('sha256', $info['sub']);
			if (!$guest)
			{
				if (!$magic->eligible($user->data)) { throw new \phpbb\exception\http_exception(403, 'AL_GOOGLE_FAILED'); }
				$db->sql_return_on_error(true);
				try { $ok = $db->sql_query('INSERT INTO ' . $links . ' ' . $db->sql_build_array('INSERT', ['user_id' => $id, 'subject_hash' => $subject])); }
				finally { $db->sql_return_on_error(false); }
				if (!$ok) { throw new \phpbb\exception\http_exception(403, 'AL_GOOGLE_FAILED'); }
				(new \mundophpbb\advancedlogin\service\alerts())->send($id, 'linked');
				return $this->redirect($helper->route('mundophpbb_advancedlogin_google'));
			}
			$result = $db->sql_query('SELECT u.* FROM ' . USERS_TABLE . ' u JOIN ' . $links . " g ON g.user_id = u.user_id WHERE g.subject_hash = '" . $db->sql_escape($subject) . "'");
			$account = $db->sql_fetchrow($result); $db->sql_freeresult($result);
			if ($magic->eligible($account))
			{
				$provider = $phpbb_container->get('auth.provider_collection')->get_provider();
				if ($provider instanceof \mundophpbb\advancedlogin\auth\provider\advancedlogin)
				{
					$login = $auth->login($account['username'], $provider->grant_magic($account, 'google'), false, true, false);
					if ($login['status'] === LOGIN_SUCCESS) { return $this->redirect(rtrim(generate_board_url(), '/') . '/index.' . $phpEx); }
				}
			}
			throw new \phpbb\exception\http_exception(403, 'AL_GOOGLE_FAILED');
		}
		$result = $db->sql_query('SELECT user_id FROM ' . $links . ' WHERE user_id = ' . (int) $id);
		$linked = (bool) $db->sql_fetchrow($result); $db->sql_freeresult($result);
		$template->assign_var('U_AL_ACCOUNTS', !$guest ? append_sid(rtrim(generate_board_url(), '/') . '/ucp.' . $phpEx, 'i=-mundophpbb-advancedlogin-ucp-security_module&amp;mode=accounts') : '');
		$template->assign_vars(['U_GOOGLE_ACTION' => $helper->route('mundophpbb_advancedlogin_google'), 'S_GOOGLE_GUEST' => $guest, 'S_GOOGLE_LINKED' => $linked]);
		$response = $helper->render('advancedlogin_google.html', $language->lang('AL_GOOGLE_TITLE'));
		$response->headers->set('Cache-Control', 'no-store, private');
		$response->headers->set('Referrer-Policy', 'no-referrer');
		return $response;
	}
}
