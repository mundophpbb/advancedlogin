<?php
namespace mundophpbb\advancedlogin\ucp;

/**
 * Registration and removal; authentication is handled by controller\passkey.
 *
 * Registration has two steps. Step 1 checks the password and the credential name before
 * anything is created, then issues a single-use challenge bound to the session, the
 * password hash and the name. Step 2 is only the device ceremony, so a typing mistake can
 * no longer leave a passkey on the device that the forum never stored.
 */
class passkeys
{
	const LIMIT = 10;
	const LABEL_PATTERN = '/^[\p{L}\p{N} _.\-]{1,60}$/uD';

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
		$eligible = $magic->eligible($user->data);
		$ready = $secure && !in_array(false, $checks, true) && $port > 0 && $port <= 65535 && !empty($config['advancedlogin_passkey_enroll']) && empty($config['board_disable']) && $eligible;
		$bind = static function ($label) use ($id, $user, $origin, $config) {
			return hash_hmac('sha256', $id . ':' . $user->session_id . ':' . $user->data['user_password'] . ':' . $origin . ':' . $label, (string) $config['advancedlogin_magic_secret']);
		};
		add_form_key('advancedlogin_passkeys');

		$rows = [];
		$accepted = [];
		$result = $db->sql_query_limit('SELECT * FROM ' . $table . ' WHERE user_id = ' . (int) $id . ' ORDER BY created_at DESC', 100);
		while ($row = $db->sql_fetchrow($result))
		{
			$rows[] = $row;
			if ($row['rp_id'] === $host)
			{
				$accepted[] = $env::base64url(base64_decode($row['credential_id'], true));
			}
			$template->assign_block_vars('al_passkey', [
				'HASH' => $row['credential_hash'],
				'LABEL' => $row['label'],
				// Only shown for passkeys made under another host name, which cannot be used here.
				'OTHER_RP' => $row['rp_id'] !== $host ? $row['rp_id'] : '',
				'CREATED' => $user->format_date($row['created_at']),
				'LAST_USED' => $row['last_used'] ? $user->format_date($row['last_used']) : '',
			]);
		}
		$db->sql_freeresult($result);
		$template->assign_vars([
			'U_ACTION' => $action,
			'S_PK_READY' => $ready && count($rows) < self::LIMIT,
			'S_PK_MANAGE' => $secure && $eligible,
			'S_PK_LIMIT' => count($rows) >= self::LIMIT,
			'S_PK_INELIGIBLE' => $secure && !$eligible,
			// Lets browsers that support the WebAuthn Signal API drop passkeys this forum no longer knows.
			'PK_SIGNAL_RP' => $secure && $eligible ? $host : '',
			'PK_SIGNAL_USER' => $env::base64url($env::user_handle($config, $id)),
			'PK_SIGNAL_ACCEPTED' => implode(',', $accepted),
		]);

		$start = $request->is_set_post('pk_start');
		$finish = $request->is_set_post('pk_finish');
		$remove = $request->is_set_post('pk_remove');
		if (!$start && !$finish && !$remove)
		{
			return;
		}
		$label = trim($request->variable('pk_label', '', true, $post));
		$fail = static function ($key, $orphan = '') use ($template, $label, $host) {
			$template->assign_vars(['PK_ERROR' => $key, 'PK_LABEL_VALUE' => $label, 'PK_ORPHAN' => $orphan, 'PK_ORPHAN_RP' => $orphan !== '' ? $host : '']);
		};
		if (!check_form_key('advancedlogin_passkeys'))
		{
			return $fail('FORM_INVALID');
		}
		if (!$secure || !$eligible)
		{
			return $fail('AL_PK_UNAVAILABLE');
		}

		// Password attempts: starting a registration and removing a passkey.
		if ($start || $remove)
		{
			if (!$magic->allow('pk-settings', (string) $id, 10, 300))
			{
				return $fail('AL_PK_RATE_LIMIT');
			}
			if (!$phpbb_container->get('passwords.manager')->check($request->variable('pk_password', '', true, $post), $user->data['user_password']))
			{
				return $fail('AL_PK_BAD_PASSWORD');
			}
		}
		if ($remove)
		{
			$hash = $request->variable('pk_remove', '', false, $post);
			if (!preg_match('/^[a-f0-9]{64}$/D', $hash))
			{
				return $fail('AL_PK_FAILED');
			}
			$db->sql_query('DELETE FROM ' . $table . ' WHERE user_id = ' . (int) $id . " AND credential_hash = '" . $db->sql_escape($hash) . "'");
			redirect($action);
		}
		if (!$ready || count($rows) >= self::LIMIT)
		{
			return $fail(count($rows) >= self::LIMIT ? 'AL_PK_LIMIT' : 'AL_PK_UNAVAILABLE');
		}
		if (!preg_match(self::LABEL_PATTERN, $label))
		{
			return $fail('AL_PK_BAD_LABEL');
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
			$args = $library->getCreateArgs($handle, $user->data['username'], $user->data['username'], 120, true, true, null, $exclude);
			$challenge = $library->getChallenge()->getBinaryString();
			$db->sql_query('DELETE FROM ' . $challenges . ' WHERE expires <= ' . (int) time());
			$db->sql_query('INSERT INTO ' . $challenges . ' ' . $db->sql_build_array('INSERT', ['challenge_hash' => hash('sha256', $challenge), 'user_id' => $id, 'binding' => $bind($label), 'expires' => time() + 300]));
			$template->assign_vars(['S_PK_STEP' => true, 'PK_OPTIONS' => base64_encode(json_encode($args)), 'PK_CHALLENGE' => bin2hex($challenge), 'PK_LABEL_VALUE' => $label]);
			return;
		}

		// Finish: the challenge was issued only after the password check above.
		if (!$magic->allow('pk-finish', (string) $id, 20, 300))
		{
			return $fail('AL_PK_RATE_LIMIT');
		}
		$hex = $request->variable('pk_challenge', '', false, $post);
		$id64 = $request->variable('pk_id', '', false, $post);
		$client64 = $request->variable('pk_client', '', false, $post);
		$att64 = $request->variable('pk_attestation', '', false, $post);
		$raw_id = base64_decode($id64, true);
		// The device has already created this credential; if it is not stored, ask the browser to forget it.
		$orphan = $raw_id !== false && $raw_id !== '' && strlen($raw_id) <= 1023 ? $env::base64url($raw_id) : '';
		if (!preg_match('/^[a-f0-9]{64}$/D', $hex) || strlen($client64) > 16384 || strlen($att64) > 65536)
		{
			return $fail('AL_PK_FAILED', $orphan);
		}
		$challenge = hex2bin($hex);
		// Consume exactly one valid, session-bound challenge before verification.
		$db->sql_query('DELETE FROM ' . $challenges . ' WHERE user_id = ' . (int) $id . " AND challenge_hash = '" . $db->sql_escape(hash('sha256', $challenge)) . "' AND binding = '" . $db->sql_escape($bind($label)) . "' AND expires > " . (int) time());
		if ($db->sql_affectedrows() !== 1)
		{
			return $fail('AL_PK_EXPIRED', $orphan);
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
			return $fail('AL_PK_VERIFY_FAILED', $orphan);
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
			return $fail('AL_PK_VERIFY_FAILED', $env::base64url($credential->credentialId));
		}
		redirect($action);
	}
}
