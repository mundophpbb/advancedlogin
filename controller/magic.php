<?php
namespace mundophpbb\advancedlogin\controller;

class magic
{
	public function handle()
	{
		global $phpbb_container, $config, $request, $user, $auth, $template, $language, $phpbb_root_path, $phpEx;
		$service = $phpbb_container->get('mundophpbb.advancedlogin.magic');
		$helper = $phpbb_container->get('controller.helper');
		$language->add_lang('common', 'mundophpbb/advancedlogin');
		// Do not trust arbitrary forwarded headers for transport security.
		$https = strtolower($request->server('HTTPS', ''));
		if (!$service->enabled() || !in_array($https, ['on', '1'], true) || (int) $user->data['user_id'] !== ANONYMOUS)
		{
			throw new \phpbb\exception\http_exception(403, 'AL_MAGIC_UNAVAILABLE');
		}
		add_form_key('advancedlogin_magic');
		$service->prune();
		$message = '';
		if ($request->is_set_post('magic_request') || $request->is_set_post('magic_redeem'))
		{
			if (!check_form_key('advancedlogin_magic'))
			{
				throw new \phpbb\exception\http_exception(400, 'FORM_INVALID');
			}
			if ($request->is_set_post('magic_request'))
			{
				$message = 'AL_MAGIC_SENT';
				if ($service->allow('request-ip', $user->ip, 10, 3600) && $service->allow('request-board', 'all', 200, 3600))
				{
					$grant = $service->issue(trim($request->variable('email', '')));
					if ($grant)
					{
						if (!class_exists('messenger'))
						{
							include($phpbb_root_path . 'includes/functions_messenger.' . $phpEx);
						}
						$messenger = new \messenger(false);
						$locale = $grant['account']['user_lang'] === 'pt_br' ? 'pt_br' : 'en';
						$messenger->template('advancedlogin_magic', $locale, __DIR__ . '/../language/' . $locale . '/email');
						$messenger->to($grant['account']['user_email']);
						$messenger->assign_vars(['MAGIC_URL' => rtrim(generate_board_url(), '/') . '/app.' . $phpEx . '/advancedlogin/magic#' . $grant['token'], 'MAGIC_TOKEN' => $grant['token'], 'MAGIC_TTL' => $grant['ttl']]);
						$messenger->send(NOTIFY_EMAIL);
					}
				}
			}
			else
			{
				$message = 'AL_MAGIC_INVALID';
				if ($service->allow('redeem-ip', $user->ip, 20, 900))
				{
					// Accept a token pasted with spaces/line breaks, in upper case, or the whole link (token after '#').
					$pasted = (string) $request->variable('token', '');
					if (strpos($pasted, '#') !== false)
					{
						$pasted = substr($pasted, strrpos($pasted, '#') + 1);
					}
					$row = $service->consume(strtolower((string) preg_replace('/\s+/', '', $pasted)));
					if ($row)
					{
						$provider = $phpbb_container->get('auth.provider_collection')->get_provider();
						if ($provider instanceof \mundophpbb\advancedlogin\auth\provider\advancedlogin)
						{
							$marker = $provider->grant_magic($row);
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
			'U_MAGIC_ACTION' => $helper->route('mundophpbb_advancedlogin_magic'),
			'MAGIC_MESSAGE' => $message ? $language->lang($message) : '',
		]);
		$response = $helper->render('advancedlogin_magic.html', $language->lang('AL_MAGIC_TITLE'));
		$response->headers->set('Cache-Control', 'no-store, private');
		$response->headers->set('Referrer-Policy', 'no-referrer');
		return $response;
	}
}
