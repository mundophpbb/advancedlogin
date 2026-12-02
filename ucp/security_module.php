<?php
namespace mundophpbb\advancedlogin\ucp;

class security_module
{
	public $u_action;
	public $tpl_name;
	public $page_title;

	public function main($id, $mode)
	{
		global $db, $user, $request, $template, $config, $phpbb_container;
		$language = $phpbb_container->get('language');
		$language->add_lang('info_ucp_advancedlogin', 'mundophpbb/advancedlogin');
		if (empty($user->data['is_registered']) || empty($user->session_id))
		{
			trigger_error('NOT_AUTHORISED');
		}
		if ($mode === 'passkeys')
		{
			$this->tpl_name = 'ucp_advancedlogin_passkeys';
			$this->page_title = 'UCP_AL_PASSKEYS';
			passkeys::manage($this->u_action);
			return;
		}
		if ($mode === 'alerts')
		{
			$this->alerts();
			return;
		}
		if ($mode === 'devices')
		{
			$this->devices();
			return;
		}
		if ($mode === 'accounts')
		{
			$this->accounts();
			return;
		}
		if ($mode === 'totp')
		{
			$this->totp();
			return;
		}
		$this->tpl_name = 'ucp_advancedlogin_sessions';
		$this->page_title = 'UCP_AL_SESSIONS';
		add_form_key('advancedlogin_sessions');
		$owner = (int) $user->data['user_id'];
		$current = (string) $user->session_id;
		if ($request->is_set_post('revoke_all') || $request->is_set_post('revoke_one'))
		{
			if (!check_form_key('advancedlogin_sessions'))
			{
				trigger_error('FORM_INVALID');
			}
			if (!$request->variable('confirm_revoke', false))
			{
				trigger_error('AL_CONFIRM_REQUIRED');
			}
			$target = '';
			$single = $request->is_set_post('revoke_one');
			if ($single)
			{
				$selector = $request->variable('revoke_one', '', false, \phpbb\request\request_interface::POST);
				if (!preg_match('/^[a-f0-9]{64}$/D', $selector))
				{
					trigger_error('NOT_AUTHORISED');
				}
				$result = $db->sql_query_limit('SELECT session_id FROM ' . SESSIONS_TABLE . ' WHERE session_user_id = ' . (int) $owner . ' AND session_time >= ' . (int) (time() - (int) $config['session_length']) . ' ORDER BY session_time DESC', 100);
				while ($row = $db->sql_fetchrow($result))
				{
					if ($row['session_id'] !== $current && hash_equals(hash_hmac('sha256', $row['session_id'], $current), $selector))
					{
						$target = $row['session_id'];
						break;
					}
				}
				$db->sql_freeresult($result);
				if ($target === '')
				{
					trigger_error('AL_SESSION_UNAVAILABLE');
				}
			}
			$db->sql_transaction('begin');
			// Revoke persistent credentials first to prevent automatic sign-in.
			$db->sql_query('DELETE FROM ' . SESSIONS_KEYS_TABLE . ' WHERE user_id = ' . (int) $owner);
			$sql = 'DELETE FROM ' . SESSIONS_TABLE . ' WHERE session_user_id = ' . (int) $owner . " AND session_id <> '" . $db->sql_escape($current) . "'";
			if ($single)
			{
				$sql .= " AND session_id = '" . $db->sql_escape($target) . "'";
			}
			$db->sql_query($sql);
			$db->sql_transaction('commit');
			$template->assign_var('S_AL_REVOKED', true);
		}
		$sql = 'SELECT session_id, session_ip, session_browser, session_start, session_time, session_autologin FROM ' . SESSIONS_TABLE . ' WHERE session_user_id = ' . (int) $owner . ' AND session_time >= ' . (int) (time() - (int) $config['session_length']) . ' ORDER BY session_time DESC';
		$result = $db->sql_query_limit($sql, 101);
		$count = 0;
		while ($row = $db->sql_fetchrow($result))
		{
			if (++$count > 100)
			{
				$template->assign_var('S_AL_TRUNCATED', true);
				break;
			}
			$template->assign_block_vars('al_session', [
				'S_CURRENT' => $row['session_id'] === $current,
				'SELECTOR' => $row['session_id'] === $current ? '' : hash_hmac('sha256', $row['session_id'], $current),
				'IP' => $row['session_ip'],
				'BROWSER' => $row['session_browser'],
				'START' => $user->format_date($row['session_start']),
				'ACTIVITY' => $user->format_date($row['session_time']),
				'S_AUTOLOGIN' => (bool) $row['session_autologin'],
			]);
		}
		$db->sql_freeresult($result);
		$template->assign_var('U_ACTION', $this->u_action);
	}

	private function alerts()
	{
		global $db, $user, $request, $template, $config;
		$this->tpl_name = 'ucp_advancedlogin_alerts';
		$this->page_title = 'UCP_AL_ALERTS';
		add_form_key('advancedlogin_alerts');
		$mask = (int) $user->data['user_al_alerts'];
		if ($request->is_set_post('save_alerts'))
		{
			if (!check_form_key('advancedlogin_alerts'))
			{
				trigger_error('FORM_INVALID');
			}
			$mask = 0;
			foreach (['browser' => 1, 'accounts' => 2, 'totp' => 4, 'recovery' => 8] as $name => $bit)
			{
				if ($request->variable('alert_' . $name, false, false, \phpbb\request\request_interface::POST))
				{
					$mask |= $bit;
				}
			}
			$db->sql_query('UPDATE ' . USERS_TABLE . ' SET user_al_alerts = ' . (int) $mask . ' WHERE user_id = ' . (int) $user->data['user_id']);
			redirect($this->u_action);
		}
		$template->assign_vars(['U_ACTION' => $this->u_action, 'S_ALERTS_ENABLED' => !empty($config['advancedlogin_alerts']) && !empty($config['email_enable']) && $config['auth_method'] === 'advancedlogin', 'S_ALERT_BROWSER' => (bool) ($mask & 1), 'S_ALERT_ACCOUNTS' => (bool) ($mask & 2), 'S_ALERT_TOTP' => (bool) ($mask & 4), 'S_ALERT_RECOVERY' => (bool) ($mask & 8)]);
	}

	private function devices()
	{
		global $db, $user, $request, $template, $table_prefix;
		$this->tpl_name = 'ucp_advancedlogin_devices';
		$this->page_title = 'UCP_AL_DEVICES';
		add_form_key('advancedlogin_devices');
		$service = new \mundophpbb\advancedlogin\service\devices();
		$owner = (int) $user->data['user_id'];
		$table = $table_prefix . 'al_devices';
		$current = $service->current_hash();
		$service->prune();
		if ($request->is_set_post('forget'))
		{
			if (!check_form_key('advancedlogin_devices'))
			{
				trigger_error('FORM_INVALID');
			}
			$hash = $request->variable('device', '');
			if (!preg_match('/^[a-f0-9]{64}$/D', $hash))
			{
				trigger_error('NOT_AUTHORISED');
			}
			$db->sql_query('DELETE FROM ' . $table . ' WHERE user_id = ' . $owner . " AND device_hash = '" . $db->sql_escape($hash) . "'");
			redirect($this->u_action);
		}
		$result = $db->sql_query_limit('SELECT * FROM ' . $table . ' WHERE user_id = ' . $owner . ' ORDER BY last_seen DESC', 100);
		while ($row = $db->sql_fetchrow($result))
		{
			$template->assign_block_vars('al_device', [
				'HASH' => $row['device_hash'],
				'S_CURRENT' => $current === $row['device_hash'],
				'BROWSER' => $row['browser'],
				'FIRST' => $user->format_date($row['first_seen']),
				'LAST' => $user->format_date($row['last_seen']),
			]);
		}
		$db->sql_freeresult($result);
		$template->assign_vars(['U_ACTION' => $this->u_action, 'S_AL_DEVICES_ENABLED' => $service->enabled()]);
	}

	private function accounts()
	{
		global $db, $user, $request, $template, $table_prefix, $phpbb_container;
		$this->tpl_name = 'ucp_advancedlogin_accounts';
		$this->page_title = 'UCP_AL_ACCOUNTS';
		if (!headers_sent())
		{
			header('Cache-Control: no-store, private');
			header('Referrer-Policy: no-referrer');
		}
		$owner = (int) $user->data['user_id'];
		$providers = ['google' => 'Google', 'github' => 'GitHub', 'discord' => 'Discord'];
		$magic = $phpbb_container->get('mundophpbb.advancedlogin.magic');
		$eligible = $magic->eligible($user->data);
		$https = in_array(strtolower($request->server('HTTPS', '')), ['on', '1'], true);
		$helper = $phpbb_container->get('controller.helper');
		$template->assign_var('S_AL_ELIGIBLE', $eligible);
		foreach ($providers as $name => $label)
		{
			// Provider names are fixed, never taken from request data.
			$result = $db->sql_query('SELECT user_id FROM ' . $table_prefix . 'al_' . $name . ' WHERE user_id = ' . (int) $owner);
			$linked = (bool) $db->sql_fetchrow($result);
			$db->sql_freeresult($result);
			$class = '\\mundophpbb\\advancedlogin\\controller\\' . $name;
			$available = $https && $class::enabled();
			$template->assign_block_vars('al_provider', [
				'NAME' => $label,
				'S_LINKED' => $linked,
				'S_AVAILABLE' => $available,
				'S_CAN_MANAGE' => $available && ($linked || $eligible),
				'U_MANAGE' => $helper->route('mundophpbb_advancedlogin_' . $name),
			]);
		}
	}

	private function totp()
	{
		global $db, $user, $request, $template, $config, $phpbb_container;
		$this->tpl_name = 'ucp_advancedlogin_totp';
		$this->page_title = 'UCP_AL_TOTP';
		$service = $phpbb_container->get('mundophpbb.advancedlogin.totp');
		$id = (int) $user->data['user_id'];
		$factor = $service->row($id);
		$active = (bool) $factor;
		$codes = [];
		if (!headers_sent())
		{
			header('Cache-Control: no-store, private');
			header('Referrer-Policy: no-referrer');
		}
		$ready = $service->ready() && $config['auth_method'] === 'advancedlogin' && !empty($config['cookie_secure']) && in_array(strtolower($request->server('HTTPS', '')), ['on', '1'], true);
		$can_enroll = $ready && !empty($config['advancedlogin_totp_enroll']);
		add_form_key('advancedlogin_totp');
		if ($request->is_set_post('enroll') || $request->is_set_post('remove') || $request->is_set_post('recovery'))
		{
			if (!check_form_key('advancedlogin_totp') || !$ready)
			{
				trigger_error('FORM_INVALID');
			}
			$rate = $phpbb_container->get('mundophpbb.advancedlogin.magic');
			$password = $request->variable('al_password', '', true);
			if (!$rate->allow('totp-settings', (string) $id, 5, 300) || !$phpbb_container->get('passwords.manager')->check($password, $user->data['user_password']))
			{
				trigger_error('AL_TOTP_FAILED');
			}
			$code = $request->variable('al_totp_code', '');
			if ($request->is_set_post('recovery') && $active)
			{
				$codes = $service->regenerate_recovery($id, $code);
				if (!$codes)
				{
					trigger_error('AL_TOTP_FAILED');
				}
			}
			else if ($request->is_set_post('remove') && $active && ($service->verify($id, $code) || $service->consume_recovery($id, $code)))
			{
				$service->remove($id);
				(new \mundophpbb\advancedlogin\service\alerts())->send($id, 'totp_off');
			}
			else if ($request->is_set_post('enroll') && !$active && $can_enroll)
			{
				$hex = $request->variable('al_secret', '');
				if (!$service->valid_enrollment($id, $user->session_id, $hex, $request->variable('al_expires', 0), $request->variable('al_signature', '')) || !$service->enroll($id, hex2bin($hex), $code))
				{
					trigger_error('AL_TOTP_FAILED');
				}
				(new \mundophpbb\advancedlogin\service\alerts())->send($id, 'totp_on');
			}
			else
			{
				trigger_error('AL_TOTP_FAILED');
			}
			$db->sql_query('DELETE FROM ' . SESSIONS_KEYS_TABLE . ' WHERE user_id = ' . (int) $id);
			$db->sql_query('DELETE FROM ' . SESSIONS_TABLE . ' WHERE session_user_id = ' . (int) $id . " AND session_id <> '" . $db->sql_escape($user->session_id) . "'");
			if (!$codes)
			{
				redirect($this->u_action);
			}
		}
		foreach ($codes as $recovery_code)
		{
			$template->assign_block_vars('al_recovery', ['CODE' => $recovery_code]);
		}
		$factor = $service->row($id);
		$template->assign_var('S_AL_RECOVERY_NEW', !empty($codes));
		$template->assign_var('AL_RECOVERY_COUNT', empty($factor['recovery_hashes']) ? 0 : count(explode(',', $factor['recovery_hashes'])));
		$secret = !$active && $can_enroll ? random_bytes(20) : '';
		// A bounded ASCII label keeps the local QR encoder independent of user-supplied names.
		$issuer = 'phpBB-' . substr(hash('sha256', $config['server_name'] . ':' . $config['server_port'] . $config['script_path']), 0, 12);
		$expires = time() + 600;
		$uri = $secret ? 'otpauth://totp/' . $issuer . ':' . $id . '?secret=' . $service::base32($secret) . '&issuer=' . $issuer : '';
		$template->assign_vars(['AL_QR_URI' => $uri, 'AL_EXPIRES' => $expires, 'AL_SIGNATURE' => $secret ? $service->enrollment_signature($id, $user->session_id, bin2hex($secret), $expires) : '', 'U_ACTION' => $this->u_action, 'S_TOTP_ACTIVE' => $active, 'S_TOTP_READY' => $ready, 'S_TOTP_ENROLL' => $can_enroll, 'AL_SECRET' => bin2hex($secret), 'AL_BASE32' => $secret ? $service::base32($secret) : '']);
	}
}
