<?php
namespace mundophpbb\advancedlogin\controller;

class otp
{
	public function handle()
	{
		global $phpbb_container, $config, $request, $user, $auth, $template, $language, $phpbb_root_path, $phpEx;
		$service = $phpbb_container->get('mundophpbb.advancedlogin.otp');
		$helper = $phpbb_container->get('controller.helper');
		$language->add_lang('common', 'mundophpbb/advancedlogin');
		// Do not trust arbitrary forwarded headers for transport security.
		$https = strtolower($request->server('HTTPS', ''));
		if (!$service->enabled() || !in_array($https, ['on', '1'], true) || (int) $user->data['user_id'] !== ANONYMOUS)
		{
			throw new \phpbb\exception\http_exception(403, 'AL_OTP_UNAVAILABLE');
		}
		add_form_key('advancedlogin_otp');
		$service->prune();
		$message = '';
		$challenge = $request->variable('challenge', '');
		if (!preg_match('/\A[a-f0-9]{64}\z/D', $challenge))
		{
			$challenge = '';
		}
		if ($request->is_set_post('otp_request') || $request->is_set_post('otp_redeem'))
		{
			if (!check_form_key('advancedlogin_otp'))
			{
				throw new \phpbb\exception\http_exception(400, 'FORM_INVALID');
			}
			if ($request->is_set_post('otp_request'))
			{
				$message = 'AL_OTP_SENT';
				$challenge = bin2hex(random_bytes(32));
				if ($service->allow('otp-request-ip', $user->ip, 10, 3600) && $service->allow('otp-request-board', 'all', 200, 3600))
				{
					$grant = $service->issue_code(trim($request->variable('email', '')), $challenge);
					if ($grant)
					{
						if (!class_exists('messenger'))
						{
							include($phpbb_root_path . 'includes/functions_messenger.' . $phpEx);
						}
						$messenger = new \messenger(false);
						$locale = $grant['account']['user_lang'] === 'pt_br' ? 'pt_br' : 'en';
						$messenger->template('advancedlogin_otp', $locale, __DIR__ . '/../language/' . $locale . '/email');
						$messenger->to($grant['account']['user_email']);
						$messenger->assign_vars(['OTP_CODE' => $grant['code'], 'OTP_TTL' => $grant['ttl']]);
						$messenger->send(NOTIFY_EMAIL);
					}
				}
			}
			else
			{
				$message = 'AL_OTP_INVALID';
				if ($service->allow('otp-redeem-ip', $user->ip, 20, 900))
				{
					// Accept a code pasted with spaces or line breaks (e.g. "123 456").
					$row = $service->consume_code($challenge, (string) preg_replace('/\s+/', '', (string) $request->variable('code', '')));
					if ($row)
					{
						$provider = $phpbb_container->get('auth.provider_collection')->get_provider();
						if ($provider instanceof \mundophpbb\advancedlogin\auth\provider\advancedlogin)
						{
							$marker = $provider->grant_magic($row, 'otp');
							$result = $auth->login($row['username'], $marker, false, true, false);
							if ($result['status'] === LOGIN_SUCCESS)
							{
								$response = new \Symfony\Component\HttpFoundation\RedirectResponse(rtrim(generate_board_url(), '/') . '/index.' . $phpEx, 303);
								$response->headers->set('Cache-Control', 'no-store');
								return $response;
							}
						}
					}
				}
			}
		}
		$template->assign_vars([
			'U_OTP_ACTION' => $helper->route('mundophpbb_advancedlogin_otp'),
			'OTP_CHALLENGE' => $challenge,
			'OTP_MESSAGE' => $message ? $language->lang($message) : '',
		]);
		$response = $helper->render('advancedlogin_otp.html', $language->lang('AL_OTP_TITLE'));
		$response->headers->set('Cache-Control', 'no-store, private');
		$response->headers->set('Referrer-Policy', 'no-referrer');
		return $response;
	}
}
