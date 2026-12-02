<?php
/**
 * @copyright (c) Mundo phpBB
 * @license GPL-2.0-only
 */
namespace mundophpbb\advancedlogin;

class ext extends \phpbb\extension\base
{
	public function is_enableable()
	{
		$config = $this->container->get('config');
		return PHP_VERSION_ID >= 70400 && phpbb_version_compare($config['version'], '3.3.0', '>=') && phpbb_version_compare($config['version'], '4.0.0-dev', '<');
	}
}
