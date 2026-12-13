<?php
namespace mundophpbb\advancedlogin\acp;

class main_module
{
	public $u_action;
	public $tpl_name;
	public $page_title;

	public function main($id, $mode)
	{
		global $config, $language, $template, $request, $phpbb_container, $user;

		$language->add_lang('acp_advancedlogin', 'mundophpbb/advancedlogin');
		if ($mode === 'audit')
		{
			$this->audit();
			return;
		}
		$this->tpl_name = 'acp_advancedlogin';
		$this->page_title = 'ACP_ADVANCEDLOGIN_SETTINGS';
		add_form_key('advancedlogin_settings');
		$tabs = ['overview' => 'AL_OVERVIEW', 'general' => 'ACP_ADVANCEDLOGIN_SETTINGS', 'maintenance' => 'AL_CLEANUP_TITLE', 'passkeys' => 'AL_PK_TITLE', 'totp' => 'AL_TOTP_TITLE', 'email' => 'AL_TAB_EMAIL', 'github' => 'GitHub', 'discord' => 'Discord', 'google' => 'Google', 'help' => 'AL_HELP'];
		$tab = $request->variable('al_tab', 'overview');
		$tab = isset($tabs[$tab]) ? $tab : 'overview';
		$this->navigation($tab);
		$base = $this->u_action;
		$this->u_action .= '&amp;al_tab=' . $tab;

		// Built-in help: the tutorial, generated into language/*/acp_help.php from docs/tutorial_*.txt.
		if ($tab === 'help')
		{
			$language->add_lang('acp_help', 'mundophpbb/advancedlogin');
			$number = 2;
			foreach (explode(',', $language->lang('AL_HELP_SECTIONS')) as $slug)
			{
				$template->assign_block_vars('help_sections', ['ID' => 'al-help-' . strtolower($slug), 'NUMBER' => $number++, 'TITLE' => $language->lang('AL_HELP_' . $slug . '_TITLE'), 'BODY' => $language->lang('AL_HELP_' . $slug . '_BODY')]);
			}
			$template->assign_vars(['AL_TAB' => 'help', 'U_ACTION' => $this->u_action]);
			return;
		}

		if ($tab === 'totp' && ($request->is_set_post('totp_key_generate') || $request->is_set_post('totp_key_save') || $request->is_set_post('totp_key_remove')))
		{
			if (!check_form_key('advancedlogin_settings'))
			{
				trigger_error('FORM_INVALID' . adm_back_link($this->u_action), E_USER_WARNING);
			}
			global $db, $table_prefix;
			$secrets = '\\mundophpbb\\advancedlogin\\service\\secrets';
			$source = $secrets::source('ADVANCEDLOGIN_TOTP_KEY')[0];
			$in_use = $secrets::key_in_use($db, $table_prefix);
			$confirmed = (bool) $request->variable('totp_key_confirm', 0);
			// A key from the server environment or config.php is managed there, never from here.
			if ($source !== null && $source !== 'file')
			{
				trigger_error($language->lang('AL_TOTP_KEY_EXTERNAL') . adm_back_link($this->u_action), E_USER_WARNING);
			}
			// Replacing or removing a key in use would lock every TOTP enrollment and saved OAuth secret.
			if ($source === 'file' && ($in_use || !$confirmed))
			{
				trigger_error($language->lang($in_use ? 'AL_TOTP_KEY_LOCKED' : 'AL_TOTP_KEY_CONFIRM_REQUIRED') . adm_back_link($this->u_action), E_USER_WARNING);
			}
			if ($request->is_set_post('totp_key_remove'))
			{
				if ($source !== 'file' || !$secrets::delete_key_file())
				{
					trigger_error($language->lang('AL_TOTP_KEY_WRITE_FAILED') . adm_back_link($this->u_action), E_USER_WARNING);
				}
				trigger_error($language->lang('AL_TOTP_KEY_REMOVED') . adm_back_link($this->u_action));
			}
			$hex = $request->is_set_post('totp_key_generate') ? bin2hex(random_bytes(32)) : strtolower(trim($request->variable('totp_key_value', '')));
			if (!preg_match('/\A[0-9a-f]{64}\z/D', $hex))
			{
				trigger_error($language->lang('AL_TOTP_KEY_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}
			if (!$secrets::write_key_file($hex))
			{
				trigger_error($language->lang('AL_TOTP_KEY_WRITE_FAILED') . adm_back_link($this->u_action), E_USER_WARNING);
			}
			trigger_error($language->lang('AL_TOTP_KEY_SAVED') . adm_back_link($this->u_action));
		}

		if ($request->is_set_post('submit'))
		{
			if (!check_form_key('advancedlogin_settings'))
			{
				trigger_error('FORM_INVALID' . adm_back_link($this->u_action), E_USER_WARNING);
			}
			// Each tab saves only its own fields, so other tabs are never reset.
			if ($tab === 'general')
			{
				$config->set('advancedlogin_email', (int) (bool) $request->variable('advancedlogin_email', 0));
				$config->set('advancedlogin_alerts', (int) (bool) $request->variable('alerts_enabled', 0));
				$config->set('advancedlogin_devices', (int) (bool) $request->variable('devices_enabled', 0));
				$config->set('advancedlogin_device_days', max(1, min(365, $request->variable('device_days', 90))));
				(new \mundophpbb\advancedlogin\service\devices())->prune();
			}
			else if ($tab === 'passkeys')
			{
				$config->set('advancedlogin_passkey_enroll', (int) (bool) $request->variable('pk_enroll', 0));
				$config->set('advancedlogin_passkey_login', (int) (bool) $request->variable('pk_login', 0));
			}
			else if ($tab === 'totp')
			{
				$config->set('advancedlogin_totp_enroll', (int) (bool) $request->variable('totp_enroll', 0));
			}
			else if ($tab === 'email')
			{
				$magic = (int) (bool) $request->variable('magic_enabled', 0);
				$ttl = max(5, min(30, $request->variable('magic_ttl', 15)));
				if ($magic !== (int) $config['advancedlogin_magic'] || $ttl !== (int) $config['advancedlogin_magic_ttl'])
				{
					$phpbb_container->get('mundophpbb.advancedlogin.magic')->invalidate();
				}
				$otp = (int) (bool) $request->variable('otp_enabled', 0);
				$otp_ttl = max(5, min(15, $request->variable('otp_ttl', 10)));
				if ($otp !== (int) $config['advancedlogin_otp'] || $otp_ttl !== (int) $config['advancedlogin_otp_ttl'])
				{
					$phpbb_container->get('mundophpbb.advancedlogin.otp')->invalidate();
				}
				$config->set('advancedlogin_magic', $magic);
				$config->set('advancedlogin_magic_ttl', $ttl);
				$config->set('advancedlogin_otp', $otp);
				$config->set('advancedlogin_otp_ttl', $otp_ttl);
			}
			else if (in_array($tab, ['github', 'discord', 'google'], true))
			{
				// Write-only secret field: empty keeps the saved value; values are encrypted before storage.
				$name = 'ADVANCEDLOGIN_' . strtoupper($tab) . '_SECRET';
				$secret = trim($request->variable($tab . '_secret', '', true));
				if ($request->variable($tab . '_secret_forget', 0))
				{
					\mundophpbb\advancedlogin\service\secrets::forget($name);
				}
				else if ($secret !== '' && !\mundophpbb\advancedlogin\service\secrets::store($name, $secret))
				{
					trigger_error($language->lang('AL_SECRET_STORE_FAILED') . adm_back_link($this->u_action), E_USER_WARNING);
				}
				$config->set('advancedlogin_' . $tab, (int) (bool) $request->variable($tab . '_enabled', 0));
				$config->set('advancedlogin_' . $tab . '_id', substr(trim($request->variable($tab . '_id', '')), 0, 255));
			}
			trigger_error($language->lang('CONFIG_UPDATED') . adm_back_link($this->u_action));
		}

		$magic_service = $phpbb_container->get('mundophpbb.advancedlogin.magic');
		foreach ($magic_service->availability_checks() as $label => $passed)
		{
			$template->assign_block_vars('email_checks', [
				'LABEL' => $language->lang($label),
				'S_PASSED' => $passed,
			]);
		}

		$passkey_checks = \mundophpbb\advancedlogin\service\passkey_environment::checks($config, $request);
		foreach ($passkey_checks as $label => $passed)
		{
			$template->assign_block_vars('passkey_checks', [
				'LABEL' => $language->lang($label),
				'S_PASSED' => $passed,
			]);
		}

		foreach (['GITHUB', 'DISCORD', 'GOOGLE'] as $provider)
		{
			$source = (string) \mundophpbb\advancedlogin\service\secrets::source('ADVANCEDLOGIN_' . $provider . '_SECRET')[0];
			$template->assign_var($provider . '_SECRET_STATUS', $language->lang('AL_SECRET_SOURCE_' . strtoupper($source !== '' ? $source : 'none')));
		}
		$template->assign_vars([
			'S_SECRET_STORE' => \mundophpbb\advancedlogin\service\secrets::can_store(),
			'U_ACTION' => $this->u_action,
			'AL_TAB' => $tab,
			'AL_STAT_TOTAL' => 8,
			'AL_STAT_ACTIVE' => count(array_filter([
				$config['auth_method'] === 'advancedlogin' && !empty($config['advancedlogin_email']),
				\mundophpbb\advancedlogin\service\passkey_environment::login_enabled($config, $request),
				!empty($config['advancedlogin_totp_enroll']) && $phpbb_container->get('mundophpbb.advancedlogin.totp')->ready(),
				$phpbb_container->get('mundophpbb.advancedlogin.magic')->enabled(),
				$phpbb_container->get('mundophpbb.advancedlogin.otp')->enabled(),
				\mundophpbb\advancedlogin\controller\github::enabled(),
				\mundophpbb\advancedlogin\controller\discord::enabled(),
				\mundophpbb\advancedlogin\controller\google::enabled(),
			])),
			'S_PK_ENROLL' => !empty($config['advancedlogin_passkey_enroll']),
			'S_PK_LOGIN' => !empty($config['advancedlogin_passkey_login']),
			'S_PK_LOGIN_EFFECTIVE' => \mundophpbb\advancedlogin\service\passkey_environment::login_enabled($config, $request),
			'AL_CLEANUP_LAST' => !empty($config['advancedlogin_last_cleanup']) ? $user->format_date((int) $config['advancedlogin_last_cleanup']) : $language->lang('AL_CLEANUP_NEVER'),
			'S_AL_CLEANUP_DUE' => (int) $config['advancedlogin_last_cleanup'] <= time() - 3600,
			'S_ALERTS_ENABLED' => !empty($config['advancedlogin_alerts']),
			'S_ALERTS_MAIL' => !empty($config['email_enable']),
			'S_DEVICES_ENABLED' => !empty($config['advancedlogin_devices']),
			'DEVICE_DAYS' => (int) $config['advancedlogin_device_days'],
			'S_GITHUB_ENABLED' => !empty($config['advancedlogin_github']),
			'S_GITHUB_EFFECTIVE' => \mundophpbb\advancedlogin\controller\github::enabled(),
			'GITHUB_ID' => $config['advancedlogin_github_id'],
			'GITHUB_CALLBACK' => \mundophpbb\advancedlogin\controller\github::callback_url(),
			'S_DISCORD_ENABLED' => !empty($config['advancedlogin_discord']),
			'S_DISCORD_EFFECTIVE' => \mundophpbb\advancedlogin\controller\discord::enabled(),
			'DISCORD_ID' => $config['advancedlogin_discord_id'],
			'DISCORD_CALLBACK' => \mundophpbb\advancedlogin\controller\discord::callback_url(),
			'S_GOOGLE_ENABLED' => !empty($config['advancedlogin_google']),
			'S_GOOGLE_EFFECTIVE' => \mundophpbb\advancedlogin\controller\google::enabled(),
			'GOOGLE_ID' => $config['advancedlogin_google_id'],
			'GOOGLE_CALLBACK' => \mundophpbb\advancedlogin\controller\google::callback_url(),
			'S_AL_HTTPS' => in_array(strtolower($request->server('HTTPS', '')), ['on', '1'], true),
			'S_AL_SECURE_COOKIE' => !empty($config['cookie_secure']),
			'S_AL_SODIUM' => function_exists('sodium_crypto_secretbox'),
			'S_TOTP_ENROLL' => !empty($config['advancedlogin_totp_enroll']),
			'S_TOTP_KEY' => $phpbb_container->get('mundophpbb.advancedlogin.totp')->ready(),
			'S_TOTP_KEY_FOUND' => \mundophpbb\advancedlogin\service\totp::key_source()[0] !== null,
			'S_TOTP_KEY_VALID' => \mundophpbb\advancedlogin\service\totp::key_valid(),
			'AL_TOTP_KEY_SOURCE' => (string) \mundophpbb\advancedlogin\service\totp::key_source()[0],
			// A fresh suggestion on every page view; it is never stored by the extension.
			'AL_TOTP_KEY_SUGGESTION' => \mundophpbb\advancedlogin\service\totp::key_source()[0] === null ? bin2hex(random_bytes(32)) : '',
			'S_TOTP_KEY_FILE' => \mundophpbb\advancedlogin\service\totp::key_source()[0] === 'file',
			'S_TOTP_KEY_EXTERNAL' => in_array(\mundophpbb\advancedlogin\service\totp::key_source()[0], ['env', 'config'], true),
			'S_TOTP_KEY_WRITABLE' => \mundophpbb\advancedlogin\service\secrets::key_file_writable(),
			'S_TOTP_KEY_IN_USE' => \mundophpbb\advancedlogin\service\secrets::key_in_use($GLOBALS['db'], $GLOBALS['table_prefix']),
			// Shown only to administrators on this page, for backup of a key saved from the ACP.
			'AL_TOTP_KEY_BACKUP_VALUE' => \mundophpbb\advancedlogin\service\totp::key_source()[0] === 'file' ? \mundophpbb\advancedlogin\service\totp::key_source()[1] : '',
			'S_OTP_ENABLED' => !empty($config['advancedlogin_otp']),
			'S_OTP_EFFECTIVE' => $phpbb_container->get('mundophpbb.advancedlogin.otp')->enabled(),
			'OTP_TTL' => (int) $config['advancedlogin_otp_ttl'],
			'S_MAGIC_ENABLED' => !empty($config['advancedlogin_magic']),
			'S_MAGIC_EFFECTIVE' => $magic_service->enabled(),
			'S_AL_DIAG_SMTP' => !empty($config['smtp_delivery']),
			'MAGIC_TTL' => (int) $config['advancedlogin_magic_ttl'],
			'S_EMAIL_ENABLED' => !empty($config['advancedlogin_email']),
			'S_PROVIDER_ACTIVE' => $config['auth_method'] === 'advancedlogin',
			'S_EMAIL_EFFECTIVE' => $config['auth_method'] === 'advancedlogin' && !empty($config['advancedlogin_email']),
			'AUTH_METHOD' => $config['auth_method'],
			'PHP_VERSION' => PHP_VERSION,
			'BOARD_VERSION' => $config['version'],
		]);
	}

	/** Grouped sidebar navigation shared by the settings and audit pages (same design as Visibility Center). */
	private function navigation($current)
	{
		global $language, $template, $phpbb_container;
		$settings = preg_replace('/(&amp;|&)mode=[a-z_]+/', '$1mode=settings', $this->u_action);
		$audit = preg_replace('/(&amp;|&)mode=[a-z_]+/', '$1mode=audit', $this->u_action);
		$icons = ['overview' => 'fa-tachometer', 'general' => 'fa-sliders', 'maintenance' => 'fa-wrench', 'passkeys' => 'fa-key', 'totp' => 'fa-mobile', 'email' => 'fa-envelope', 'github' => 'fa-github', 'discord' => 'fa-comments', 'google' => 'fa-google', 'audit' => 'fa-list-alt', 'help' => 'fa-question-circle'];
		$groups = [
			'general' => ['AL_GROUP_GENERAL', ['overview' => 'AL_OVERVIEW', 'general' => 'ACP_ADVANCEDLOGIN_SETTINGS', 'maintenance' => 'AL_CLEANUP_TITLE']],
			'passwordless' => ['AL_GROUP_PASSWORDLESS', ['passkeys' => 'AL_PK_TITLE', 'totp' => 'AL_TOTP_TITLE', 'email' => 'AL_TAB_EMAIL']],
			'social' => ['AL_GROUP_SOCIAL', ['github' => 'GitHub', 'discord' => 'Discord', 'google' => 'Google']],
			'records' => ['AL_GROUP_RECORDS', ['audit' => 'ACP_ADVANCEDLOGIN_AUDIT']],
			'support' => ['AL_GROUP_SUPPORT', ['help' => 'AL_HELP']],
		];
		$topics = ['overview' => 'panel', 'general' => 'email_login', 'maintenance' => 'panel', 'passkeys' => 'passkeys', 'totp' => 'totp', 'email' => 'magic', 'github' => 'github', 'discord' => 'discord', 'google' => 'google', 'audit' => 'audit'];
		$current_title = '';
		foreach ($groups as $key => $group)
		{
			$template->assign_block_vars('al_groups', ['TITLE' => $language->lang($group[0]), 'KEY' => $key]);
			foreach ($group[1] as $tab => $title)
			{
				if ($tab === $current)
				{
					$current_title = $language->lang($title);
				}
				$template->assign_block_vars('al_groups.tabs', [
					'TITLE' => $language->lang($title),
					'URL' => $tab === 'audit' ? $audit : $settings . '&amp;al_tab=' . $tab,
					'ACTIVE' => $tab === $current,
					'ICON' => $icons[$tab],
				]);
			}
		}
		$version = '';
		try
		{
			$version = (string) $phpbb_container->get('ext.manager')->create_extension_metadata_manager('mundophpbb/advancedlogin')->get_metadata('version');
		}
		catch (\Exception $e)
		{
			$version = '';
		}
		global $config;
		$template->assign_vars([
			'S_PROVIDER_ACTIVE' => $config['auth_method'] === 'advancedlogin',
			'AL_TAB_TITLE' => $current_title,
			'AL_TAB_ICON' => $icons[$current] ?? 'fa-cog',
			'AL_EXT_VERSION' => $version,
			'U_AL_TAB_BASE' => $settings,
			// Contextual link to the matching help section.
			'U_AL_HELP' => isset($topics[$current]) ? $settings . '&amp;al_tab=help#al-help-' . $topics[$current] : '',
		]);
	}

	private function audit()
	{
		global $config, $language, $template, $request, $db, $table_prefix, $user, $phpbb_container;
		$this->tpl_name = 'acp_advancedlogin_audit';
		$this->navigation('audit');
		$this->page_title = 'ACP_ADVANCEDLOGIN_AUDIT';
		add_form_key('advancedlogin_audit');
		$table = $table_prefix . 'al_audit';
		$service = $phpbb_container->get('mundophpbb.advancedlogin.audit');
		if ($request->is_set_post('save_audit'))
		{
			if (!check_form_key('advancedlogin_audit'))
			{
				trigger_error('FORM_INVALID' . adm_back_link($this->u_action), E_USER_WARNING);
			}
			$config->set('advancedlogin_audit', (int) (bool) $request->variable('audit_enabled', 0));
			$config->set('advancedlogin_audit_metadata', (int) (bool) $request->variable('audit_metadata', 0));
			$config->set('advancedlogin_retention', max(1, min(365, $request->variable('retention', 30))));
			$service->prune();
			trigger_error($language->lang('CONFIG_UPDATED') . adm_back_link($this->u_action));
		}
		$service->prune();
		$outcome = $request->variable('outcome', '');
		$method = $request->variable('method', '');
		$outcome = in_array($outcome, ['accepted', 'rejected'], true) ? $outcome : '';
		$method = in_array($method, ['username', 'email', 'magic', 'otp', 'totp', 'recovery', 'github', 'discord', 'google', 'passkey'], true) ? $method : '';
		$where = ' WHERE 1=1';
		if ($outcome !== '')
		{
			$where .= " AND outcome = '" . $db->sql_escape($outcome) . "'";
		}
		if ($method !== '')
		{
			$where .= " AND method = '" . $db->sql_escape($method) . "'";
		}
		$result = $db->sql_query('SELECT COUNT(*) AS total FROM ' . $table . $where);
		$total = (int) $db->sql_fetchfield('total');
		$db->sql_freeresult($result);
		$start = max(0, min((int) (floor(max(0, $total - 1) / 25) * 25), $request->variable('start', 0)));
		$start = (int) (floor($start / 25) * 25);
		$result = $db->sql_query_limit('SELECT * FROM ' . $table . $where . ' ORDER BY audit_id DESC', 25, $start);
		while ($row = $db->sql_fetchrow($result))
		{
			$template->assign_block_vars('audit', [
				'TIME' => $user->format_date((int) $row['audit_time']),
				'USER_ID' => (int) $row['user_id'],
				'METHOD' => $language->lang(['passkey' => 'AL_PK_LOGIN_TITLE', 'discord' => 'AL_DISCORD_TITLE', 'github' => 'AL_GITHUB_TITLE', 'google' => 'AL_GOOGLE_TITLE', 'otp' => 'AL_OTP_TITLE', 'magic' => 'AL_MAGIC_TITLE', 'email' => 'AL_EMAIL', 'totp' => 'AL_AUDIT_TOTP', 'recovery' => 'AL_AUDIT_RECOVERY'][$row['method']] ?? 'AL_USERNAME'),
				'OUTCOME' => $language->lang($row['outcome'] === 'accepted' ? 'AL_ACCEPTED' : 'AL_REJECTED'),
				'S_ACCEPTED' => $row['outcome'] === 'accepted',
				'IP' => utf8_htmlspecialchars($row['ip']),
				'AGENT' => utf8_htmlspecialchars($row['agent']),
			]);
		}
		$db->sql_freeresult($result);
		$base = $this->u_action . '&amp;outcome=' . rawurlencode($outcome) . '&amp;method=' . rawurlencode($method);
		$template->assign_vars([
			'U_ACTION' => $this->u_action,
			'S_AUDIT_ENABLED' => !empty($config['advancedlogin_audit']),
			'S_METADATA' => !empty($config['advancedlogin_audit_metadata']),
			'RETENTION' => (int) $config['advancedlogin_retention'],
			'OUTCOME' => $outcome,
			'METHOD' => $method,
			'TOTAL' => $total,
			'U_PREV' => $start > 0 ? $base . '&amp;start=' . max(0, $start - 25) : '',
			'U_NEXT' => $start + 25 < $total ? $base . '&amp;start=' . ($start + 25) : '',
		]);
	}
}
