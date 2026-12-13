<?php
/**
 * @copyright (c) Mundo phpBB
 * @license GPL-2.0-only
 */
namespace mundophpbb\advancedlogin\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Adds a "Sign-in and account security" block to the board FAQ (faq.php), before the
 * "phpBB issues" block, when Advanced Login is the active authentication provider.
 * Only the questions for methods the administrator enabled are shown.
 */
class help_listener implements EventSubscriberInterface
{
	protected $manager;
	protected $language;
	protected $config;
	protected $added = false;

	public function __construct($manager, $language, $config)
	{
		$this->manager = $manager;
		$this->language = $language;
		$this->config = $config;
	}

	public static function getSubscribedEvents()
	{
		return ['core.help_manager_add_block_before' => 'add_block'];
	}

	/** Question keys in display order, each with the condition that makes it relevant. */
	public function questions()
	{
		$c = $this->config;
		$social = !empty($c['advancedlogin_github']) || !empty($c['advancedlogin_discord']) || !empty($c['advancedlogin_google']);
		$totp = !empty($c['advancedlogin_totp_enroll']);
		$conditions = [
			'EMAIL_LOGIN' => !empty($c['advancedlogin_email']),
			'MAGIC' => !empty($c['advancedlogin_magic']),
			'OTP' => !empty($c['advancedlogin_otp']),
			'TOTP' => $totp,
			'RECOVERY' => $totp,
			'PASSKEYS' => !empty($c['advancedlogin_passkey_enroll']) || !empty($c['advancedlogin_passkey_login']),
			'SOCIAL' => $social,
			'SESSIONS' => true,
			'DEVICES' => !empty($c['advancedlogin_devices']),
			'ALERTS' => !empty($c['advancedlogin_alerts']),
			'RESTRICTED' => $social || !empty($c['advancedlogin_passkey_login']),
		];
		return array_keys(array_filter($conditions));
	}

	public function add_block($event)
	{
		if ($this->added || $event['block_name'] !== 'HELP_FAQ_BLOCK_ISSUES' || $this->config['auth_method'] !== 'advancedlogin')
		{
			return;
		}
		$this->added = true;
		$this->language->add_lang('help_faq', 'mundophpbb/advancedlogin');
		$questions = [];
		foreach ($this->questions() as $key)
		{
			$questions['AL_FAQ_' . $key . '_QUESTION'] = 'AL_FAQ_' . $key . '_ANSWER';
		}
		$this->manager->add_block('AL_FAQ_BLOCK', false, $questions);
	}
}
