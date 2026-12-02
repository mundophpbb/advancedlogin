<?php
/**
 * @copyright (c) Mundo phpBB
 * @license GPL-2.0-only
 */
namespace mundophpbb\advancedlogin\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class listener implements EventSubscriberInterface
{
	protected $config;
	protected $language;
	protected $template;
	protected $magic;
	protected $helper;
	protected $otp;

	public function __construct(\phpbb\config\config $config, \phpbb\language\language $language, \phpbb\template\template $template, \mundophpbb\advancedlogin\service\magic $magic, \phpbb\controller\helper $helper, \mundophpbb\advancedlogin\service\otp $otp)
	{
		$this->config = $config;
		$this->language = $language;
		$this->template = $template;
		$this->magic = $magic;
		$this->helper = $helper;
		$this->otp = $otp;
	}

	public static function getSubscribedEvents()
	{
		return ['core.page_header' => 'page_header', 'core.auth_login_session_create_before' => 'require_totp'];
	}

	public function require_totp($event)
	{
		global $phpbb_container, $request, $user;
		$login = $event['login'];
		if ($this->config['auth_method'] !== 'advancedlogin' || $login['status'] !== LOGIN_SUCCESS)
		{
			return;
		}
		$service = $phpbb_container->get('mundophpbb.advancedlogin.totp');
		$id = (int) $login['user_row']['user_id'];
		if (!$service->row($id))
		{
			return;
		}
		$event['autologin'] = false;
		$code = trim($request->variable('al_totp_code', '', false, \phpbb\request\request_interface::POST));
		if ($code === '')
		{
			// Password was right but no code was sent (e.g. quick login on the index): ask for it
			// without spending one of the limited code attempts.
			$this->language->add_lang('common', 'mundophpbb/advancedlogin');
			$event['login'] = ['status' => LOGIN_ERROR_PASSWORD, 'error_msg' => 'AL_TOTP_ENTER_CODE', 'user_row' => ['user_id' => ANONYMOUS]];
			return;
		}
		$method = $service::normalize_recovery($code) !== false ? 'recovery' : 'totp';
		$accepted = $this->magic->allow('totp-login', (string) $id, 5, 300) && ($method === 'totp' ? $service->verify($id, $code) : $service->consume_recovery($id, $code));
		if ($accepted && $method === 'recovery')
		{
			(new \mundophpbb\advancedlogin\service\alerts())->send($id, 'recovery');
		}
		if (!$accepted)
		{
			$this->language->add_lang('common', 'mundophpbb/advancedlogin');
			$event['login'] = ['status' => LOGIN_ERROR_PASSWORD, 'error_msg' => 'AL_TOTP_REQUIRED', 'user_row' => ['user_id' => ANONYMOUS]];
		}
		$phpbb_container->get('mundophpbb.advancedlogin.audit')->record($method, $event['login'], $user->ip, $request->server('HTTP_USER_AGENT', ''));
	}

	/** The second-factor field is needed while enrollment is open or any account is still enrolled. */
	private function totp_in_use()
	{
		if (!empty($this->config['advancedlogin_totp_enroll']))
		{
			return true;
		}
		global $db, $table_prefix;
		// Cached for five minutes to avoid a query on every page view.
		$result = $db->sql_query_limit('SELECT user_id FROM ' . $table_prefix . 'al_totp', 1, 0, 300);
		$row = $db->sql_fetchrow($result);
		$db->sql_freeresult($result);
		return (bool) $row;
	}

	public function page_header($event)
	{
		if ($this->config['auth_method'] !== 'advancedlogin')
		{
			return;
		}
		(new \mundophpbb\advancedlogin\service\devices())->observe();
		$this->language->add_lang('common', 'mundophpbb/advancedlogin');
		$this->template->assign_vars([
			'S_AL_TOTP' => $this->totp_in_use(),
			'S_AL_GITHUB' => \mundophpbb\advancedlogin\controller\github::enabled(),
			'U_AL_GITHUB' => $this->helper->route('mundophpbb_advancedlogin_github'),
			'S_AL_DISCORD' => \mundophpbb\advancedlogin\controller\discord::enabled(),
			'U_AL_DISCORD' => $this->helper->route('mundophpbb_advancedlogin_discord'),
			'S_AL_GOOGLE' => \mundophpbb\advancedlogin\controller\google::enabled(),
			'U_AL_GOOGLE' => $this->helper->route('mundophpbb_advancedlogin_google'),
			'S_ADVANCEDLOGIN' => !isset($this->config['advancedlogin_email']) || !empty($this->config['advancedlogin_email']),
			'S_AL_OTP' => $this->otp->enabled(),
			'U_AL_OTP' => $this->helper->route('mundophpbb_advancedlogin_otp'),
			'S_AL_PASSKEY' => \mundophpbb\advancedlogin\service\passkey_environment::login_enabled($this->config, $GLOBALS['request']),
			'U_AL_PASSKEY' => $this->helper->route('mundophpbb_advancedlogin_passkey'),
			'S_AL_MAGIC' => $this->magic->enabled(),
			'U_AL_MAGIC' => $this->helper->route('mundophpbb_advancedlogin_magic'),
		]);
	}
}
