<?php
namespace mundophpbb\advancedlogin\ucp;

/** Registration and removal; authentication is handled by controller\passkey. */
class passkeys
{
	public static function manage($action)
	{
		global $db, $user, $request, $template, $config, $table_prefix, $phpbb_container;
		if (!headers_sent())
		{
			header('Cache-Control: no-store, private');
			header('Referrer-Policy: no-referrer');
		}
		$id = (int) $user->data['user_id'];
		$table = $table_prefix . 'al_passkeys';
		$challenges = $table_prefix . 'al_pk_challenges';
		$post = \phpbb\request\request_interface::POST;
		$env = '\\mundophpbb\\advancedlogin\\service\\passkey_environment';
		$host = $env::rp_id($config);
		$port = (int) $config['server_port'];
		$origin = $env::origin($config);
		$magic = $phpbb_container->get('mundophpbb.advancedlogin.magic');
		$checks = $env::checks($config, $request);
		$secure = $checks['AL_PK_HTTPS'] && $checks['AL_PK_COOKIE'] && $checks['AL_PK_PROVIDER'] && !empty($config['advancedlogin_magic_secret']);
		$ready = $secure && !in_array(false, $checks, true) && $port > 0 && $port <= 65535 && !empty($config['advancedlogin_passkey_enroll']) && empty($config['board_disable']) && $magic->eligible($user->data);
		$binding = hash_hmac('sha256', $id . ':' . $user->session_id . ':' . $user->data['user_password'] . ':' . $origin, (string) $config['advancedlogin_magic_secret']);
		add_form_key('advancedlogin_passkeys');
		$rows = [];
		$result = $db->sql_query_limit('SELECT * FROM ' . $table . ' WHERE user_id = ' . (int) $id . ' ORDER BY created_at DESC', 100);
		while ($row = $db->sql_fetchrow($result))
		{
			$rows[] = $row;
			$template->assign_block_vars('al_passkey', ['HASH' => $row['credential_hash'], 'LABEL' => $row['label'], 'RP' => $row['rp_id'], 'CREATED' => $user->format_date($row['created_at'])]);
		}
		$db->sql_freeresult($result);
		$template->assign_vars(['U_ACTION' => $action, 'S_PK_READY' => $ready && count($rows) < 10, 'S_PK_MANAGE' => $secure && $magic->eligible($user->data), 'S_PK_LIMIT' => count($rows) >= 10]);
		$start = $request->is_set_post('pk_start');
		$finish = $request->is_set_post('pk_finish');
		$remove = $request->is_set_post('pk_remove');
		if (!$start && !$finish && !$remove)
		{
			return;
		}
		if (!check_form_key('advancedlogin_passkeys') || !$secure || !$magic->eligible($user->data))
		{
			trigger_error('AL_PK_FAILED');
		}
		if (!$magic->allow('pk-settings', (string) $id, 10, 300))
		{
			trigger_error('AL_PK_FAILED');
		}
		// Require password confirmation for every state-changing operation.
		if (!$phpbb_container->get('passwords.manager')->check($request->variable('pk_password', '', true, $post), $user->data['user_password']))
		{
			trigger_error('AL_PK_FAILED');
		}
		if ($remove)
		{
			$hash = $request->variable('pk_remove', '', false, $post);
			if (!preg_match('/^[a-f0-9]{64}$/D', $hash))
			{
				trigger_error('AL_PK_FAILED');
			}
			$db->sql_query('DELETE FROM ' . $table . ' WHERE user_id = ' . (int) $id . " AND credential_hash = '" . $db->sql_escape($hash) . "'");
			redirect($action);
		}
		if (!$ready || count($rows) >= 10)
		{
			trigger_error('AL_PK_FAILED');
		}
		$library = $env::library($config);
		if ($start)
		{
			$exclude = [];
			foreach ($rows as $row)
			{
				if ($row['rp_id'] === $host)
				{
					$exclude[] = base64_decode($row['credential_id'], true);
				}
			}
			// The handle is stable per forum and account, not an email address.
			$handle = $env::user_handle($config, $id);
			$args = $library->getCreateArgs($handle, $user->data['username'], $user->data['username'], 60, true, true, null, $exclude);
			$challenge = $library->getChallenge()->getBinaryString();
			$db->sql_query('INSERT INTO ' . $challenges . ' ' . $db->sql_build_array('INSERT', ['challenge_hash' => hash('sha256', $challenge), 'user_id' => $id, 'binding' => $binding, 'expires' => time() + 300]));
			$template->assign_vars(['S_PK_STEP' => true, 'PK_OPTIONS' => base64_encode(json_encode($args)), 'PK_CHALLENGE' => bin2hex($challenge)]);
			return;
		}
		$hex = $request->variable('pk_challenge', '', false, $post);
		$client64 = $request->variable('pk_client', '', false, $post);
		$att64 = $request->variable('pk_attestation', '', false, $post);
		if (!preg_match('/^[a-f0-9]{64}$/D', $hex) || strlen($client64) > 16384 || strlen($att64) > 65536)
		{
			trigger_error('AL_PK_FAILED');
		}
		$challenge = hex2bin($hex);
		// Consume exactly one valid, session-bound challenge before verification.
		$db->sql_query('DELETE FROM ' . $challenges . ' WHERE user_id = ' . (int) $id . " AND challenge_hash = '" . $db->sql_escape(hash('sha256', $challenge)) . "' AND binding = '" . $db->sql_escape($binding) . "' AND expires > " . (int) time());
		if ($db->sql_affectedrows() !== 1)
		{
			trigger_error('AL_PK_FAILED');
		}
		try
		{
			$client = base64_decode($client64, true);
			$att = base64_decode($att64, true);
			$data = $client !== false ? json_decode($client, true) : null;
			if (!is_array($data) || ($data['origin'] ?? '') !== $origin || !empty($data['crossOrigin']) || isset($data['topOrigin']) || !$att)
			{
				throw new \RuntimeException('Invalid origin or data');
			}
			$credential = $library->processCreate($client, $att, $challenge, true, true);
			if (strlen($credential->credentialId) < 1 || strlen($credential->credentialId) > 1023 || empty($credential->credentialPublicKey))
			{
				throw new \RuntimeException('Invalid credential');
			}
		}
		catch (\Throwable $e)
		{
			trigger_error('AL_PK_FAILED');
		}
		$label = trim($request->variable('pk_label', '', true, $post));
		if (!preg_match('/^[a-zA-Z0-9 _.-]{1,60}$/D', $label))
		{
			trigger_error('AL_PK_FAILED');
		}
		$db->sql_return_on_error(true);
		try
		{
			$insert = $db->sql_query('INSERT INTO ' . $table . ' ' . $db->sql_build_array('INSERT', ['credential_hash' => hash('sha256', $credential->credentialId), 'user_id' => $id, 'credential_id' => base64_encode($credential->credentialId), 'public_key' => $credential->credentialPublicKey, 'label' => $label, 'rp_id' => $host, 'sign_count' => (int) $credential->signatureCounter, 'created_at' => time(), 'last_used' => 0]));
		}
		finally
		{
			$db->sql_return_on_error(false);
		}
		if ($insert === false)
		{
			trigger_error('AL_PK_FAILED');
		}
		redirect($action);
	}
}
