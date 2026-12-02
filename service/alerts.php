<?php
namespace mundophpbb\advancedlogin\service;

class alerts
{
	const EVENTS = ['browser' => 1, 'linked' => 2, 'unlinked' => 2, 'totp_on' => 4, 'totp_off' => 4, 'recovery' => 8];

	public function send($id, $event)
	{
		global $config, $db, $phpbb_container, $phpbb_root_path, $phpEx;
		if (empty($config['advancedlogin_alerts']) || empty($config['email_enable']) || $config['auth_method'] !== 'advancedlogin' || !isset(self::EVENTS[$event]) || (int) $id === ANONYMOUS)
		{
			return;
		}
		try
		{
			$result = $db->sql_query('SELECT user_email, user_lang, user_al_alerts, user_type FROM ' . USERS_TABLE . ' WHERE user_id = ' . (int) $id);
			$row = $db->sql_fetchrow($result);
			$db->sql_freeresult($result);
			if (!$row || empty($row['user_email']) || !in_array((int) $row['user_type'], [USER_NORMAL, USER_FOUNDER], true) || !((int) $row['user_al_alerts'] & self::EVENTS[$event]))
			{
				return;
			}
			$rate = $phpbb_container->get('mundophpbb.advancedlogin.magic');
			if (!$rate->allow('alert-event-' . $event, (string) $id, 1, 900) || !$rate->allow('alert-user', (string) $id, 5, 3600) || !$rate->allow('alert-board', 'all', 200, 3600))
			{
				return;
			}
			if (!class_exists('messenger'))
			{
				include($phpbb_root_path . 'includes/functions_messenger.' . $phpEx);
			}
			$locale = $row['user_lang'] === 'pt_br' ? 'pt_br' : 'en';
			$messenger = new \messenger(true);
			$messenger->template('advancedlogin_alert_' . $event, $locale, __DIR__ . '/../language/' . $locale . '/email');
			$messenger->to($row['user_email']);
			$messenger->send(NOTIFY_EMAIL);
			$messenger->save_queue();
		}
		catch (\Throwable $e)
		{
			// Delivery is best effort and must not reject a valid authentication.
		}
	}
}
