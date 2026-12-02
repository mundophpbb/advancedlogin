<?php
/**
 * @copyright (c) Mundo phpBB
 * @license GPL-2.0-only
 */
namespace mundophpbb\advancedlogin\controller;

use mundophpbb\advancedlogin\service\passkey_environment as env;

/**
 * Passwordless sign-in with a discoverable WebAuthn credential (passkey).
 * The challenge is single-use, short-lived and bound to the guest session and exact origin.
 */
class passkey
{
	const ANONYMOUS_OWNER = 0;

	/** @var string Why the last verify() failed: 'unknown' when the forum does not know the passkey. */
	private $reason = '';

	/** @var string Base64url ID of a passkey the forum does not know, for the browser signal. */
	private $unknown = '';

	public function handle()
	{
		global $phpbb_container, $config, $request, $user, $auth, $template, $language, $table_prefix, $phpEx;
		$helper = $phpbb_container->get('controller.helper');
		$magic = $phpbb_container->get('mundophpbb.advancedlogin.magic');
		$language->add_lang('common', 'mundophpbb/advancedlogin');
		if (!env::login_enabled($config, $request) || (int) $user->data['user_id'] !== ANONYMOUS || empty($user->session_id))
		{
			throw new \phpbb\exception\http_exception(403, 'AL_PK_LOGIN_UNAVAILABLE');
		}
		$challenges = $table_prefix . 'al_pk_challenges';
		$credentials = $table_prefix . 'al_passkeys';
		$origin = env::origin($config);
		$host = env::rp_id($config);
		$binding = hash_hmac('sha256', 'login:' . $user->session_id . ':' . $origin, (string) $config['advancedlogin_magic_secret']);
		$post = \phpbb\request\request_interface::POST;
		add_form_key('advancedlogin_passkey');
		$db = $phpbb_container->get('dbal.conn');
		$db->sql_query('DELETE FROM ' . $challenges . ' WHERE expires <= ' . (int) time());
		$message = '';
		$unknown = '';

		try
		{
			$library = env::library($config);
		}
		catch (\Throwable $e)
		{
			throw new \phpbb\exception\http_exception(403, 'AL_PK_LOGIN_UNAVAILABLE');
		}

		if ($request->is_set_post('pk_login'))
		{
			$message = 'AL_PK_LOGIN_FAILED';
			if (!check_form_key('advancedlogin_passkey'))
			{
				throw new \phpbb\exception\http_exception(400, 'FORM_INVALID');
			}
			if (!$magic->allow('pk-login-ip', $user->ip, 20, 900))
			{
				$message = 'AL_PK_LOGIN_LIMIT';
			}
			else
			{
				$row = $this->verify($library, $db, $config, $request, $challenges, $credentials, $binding, $origin, $host, $post);
				$eligible = $row && $magic->eligible($row);
				if ($row && !$eligible)
				{
					// Administrators, moderators and accounts with two-factor authentication must use their password.
					$message = 'AL_PK_LOGIN_INELIGIBLE';
				}
				else if (!$row && $this->reason === 'unknown')
				{
					$message = 'AL_PK_LOGIN_UNKNOWN';
					$unknown = $this->unknown;
				}
				if ($eligible)
				{
					$provider = $phpbb_container->get('auth.provider_collection')->get_provider();
					if ($provider instanceof \mundophpbb\advancedlogin\auth\provider\advancedlogin)
					{
						$autologin = !empty($config['allow_autologin']) && $request->variable('autologin', false, false, $post);
						$marker = $provider->grant_magic($row, 'passkey');
						$result = $auth->login($row['username'], $marker, $autologin, true, false);
						if ($result['status'] === LOGIN_SUCCESS)
						{
							$response = new \Symfony\Component\HttpFoundation\RedirectResponse(rtrim(generate_board_url(), '/') . '/index.' . $phpEx, 303);
							$response->headers->set('Cache-Control', 'no-store');
							return $response;
						}
					}
				}
				else
				{
					// Provider-level outcomes are audited by the provider; record pre-provider rejections here.
					$phpbb_container->get('mundophpbb.advancedlogin.audit')->record('passkey', ['status' => LOGIN_ERROR_PASSWORD, 'user_row' => ['user_id' => ANONYMOUS]], $user->ip, $request->server('HTTP_USER_AGENT', ''));
				}
			}
		}

		// Issue a fresh challenge for this page view, with IP and board-wide limits.
		$options = '';
		if ($magic->allow('pk-challenge-ip', $user->ip, 30, 900) && $magic->allow('pk-challenge-board', 'all', 1000, 3600))
		{
			$args = $library->getGetArgs([], 120, true, true, true, true, true, true);
			$challenge = $library->getChallenge()->getBinaryString();
			$db->sql_query('INSERT INTO ' . $challenges . ' ' . $db->sql_build_array('INSERT', [
				'challenge_hash' => hash('sha256', $challenge),
				'user_id' => self::ANONYMOUS_OWNER,
				'binding' => $binding,
				'expires' => time() + 300,
			]));
			$options = base64_encode(json_encode($args));
		}
		else if ($message === '')
		{
			$message = 'AL_PK_LOGIN_LIMIT';
		}

		$template->assign_vars([
			'U_PK_LOGIN_ACTION' => $helper->route('mundophpbb_advancedlogin_passkey'),
			'PK_LOGIN_OPTIONS' => $options,
			'PK_LOGIN_MESSAGE' => $message ? $language->lang($message) : '',
			'S_PK_AUTOLOGIN' => !empty($config['allow_autologin']),
			'PK_UNKNOWN_ID' => $unknown,
			'PK_RP_ID' => $host,
		]);
		$response = $helper->render('advancedlogin_passkey.html', $language->lang('AL_PK_LOGIN_TITLE'));
		$response->headers->set('Cache-Control', 'no-store, private');
		$response->headers->set('Referrer-Policy', 'no-referrer');
		return $response;
	}

	/** Returns the fresh account row for a valid assertion, or false. */
	private function verify($library, $db, $config, $request, $challenges, $credentials, $binding, $origin, $host, $post)
	{
		$hex = $request->variable('pk_challenge', '', false, $post);
		$id64 = $request->variable('pk_id', '', false, $post);
		$client64 = $request->variable('pk_client', '', false, $post);
		$auth64 = $request->variable('pk_auth', '', false, $post);
		$sig64 = $request->variable('pk_sig', '', false, $post);
		$handle64 = $request->variable('pk_user', '', false, $post);
		if (!preg_match('/^[a-f0-9]{64}$/D', $hex) || strlen($id64) > 1400 || strlen($client64) > 16384 || strlen($auth64) > 16384 || strlen($sig64) > 2048 || strlen($handle64) > 256)
		{
			return false;
		}
		$challenge = hex2bin($hex);
		// Consume exactly one valid, session-bound challenge before any verification work.
		$db->sql_query('DELETE FROM ' . $challenges . " WHERE challenge_hash = '" . $db->sql_escape(hash('sha256', $challenge)) . "' AND user_id = " . self::ANONYMOUS_OWNER . " AND binding = '" . $db->sql_escape($binding) . "' AND expires > " . (int) time());
		if ($db->sql_affectedrows() !== 1)
		{
			return false;
		}
		$raw_id = base64_decode($id64, true);
		$client = base64_decode($client64, true);
		$authenticator = base64_decode($auth64, true);
		$signature = base64_decode($sig64, true);
		$handle = base64_decode($handle64, true);
		if ($raw_id === false || $raw_id === '' || strlen($raw_id) > 1023 || $client === false || $authenticator === false || $signature === false || $handle === false || $handle === '')
		{
			return false;
		}
		$data = json_decode($client, true);
		if (!is_array($data) || ($data['type'] ?? '') !== 'webauthn.get' || ($data['origin'] ?? '') !== $origin || !empty($data['crossOrigin']) || isset($data['topOrigin']))
		{
			return false;
		}
		$result = $db->sql_query('SELECT * FROM ' . $credentials . " WHERE credential_hash = '" . $db->sql_escape(hash('sha256', $raw_id)) . "'");
		$credential = $db->sql_fetchrow($result);
		$db->sql_freeresult($result);
		if (!$credential || $credential['rp_id'] !== $host || !hash_equals((string) $credential['credential_id'], base64_encode($raw_id)))
		{
			// Typically a passkey whose registration never finished, or that was removed in the UCP.
			$this->reason = 'unknown';
			$this->unknown = env::base64url($raw_id);
			return false;
		}
		// The authenticator's user handle must belong to the credential owner.
		if (!hash_equals(env::user_handle($config, (int) $credential['user_id']), $handle))
		{
			return false;
		}
		$previous = (int) $credential['sign_count'];
		try
		{
			$library->processGet($client, $authenticator, $signature, $credential['public_key'], $challenge, $previous, true, true);
		}
		catch (\Throwable $e)
		{
			return false;
		}
		$counter = $library->getSignatureCounter();
		$counter = $counter === null ? $previous : (int) $counter;
		// Compare-and-set on the stored counter so concurrent replays cannot both succeed.
		$db->sql_query('UPDATE ' . $credentials . ' SET sign_count = ' . (int) $counter . ', last_used = ' . (int) time() . " WHERE credential_hash = '" . $db->sql_escape($credential['credential_hash']) . "' AND sign_count = " . $previous);
		if ($db->sql_affectedrows() !== 1)
		{
			return false;
		}
		$result = $db->sql_query('SELECT * FROM ' . USERS_TABLE . ' WHERE user_id = ' . (int) $credential['user_id']);
		$row = $db->sql_fetchrow($result);
		$db->sql_freeresult($result);
		return $row ?: false;
	}
}
