<?php
namespace mundophpbb\advancedlogin\service;

class totp
{
	private $db;
	private $table;
	public function __construct(\phpbb\db\driver\driver_interface $db, $prefix)
	{
		$this->db = $db;
		$this->table = $prefix . 'al_totp';
	}

	/**
	 * Locate the raw key text. Order: environment variable, Apache REDIRECT_ copy
	 * (set when SetEnv passes through mod_rewrite), then a constant in phpBB's config.php.
	 * Returns [source, value] or [null, null].
	 */
	public static function key_source()
	{
		return secrets::source('ADVANCEDLOGIN_TOTP_KEY');
	}

	public static function key_valid()
	{
		$source = self::key_source();
		return $source[1] !== null && preg_match('/\A[0-9a-fA-F]{64}\z/D', $source[1]) === 1;
	}

	private function key()
	{
		$source = self::key_source();
		return self::key_valid() ? hex2bin($source[1]) : false;
	}

	public function ready()
	{
		return function_exists('sodium_crypto_secretbox') && $this->key() !== false;
	}

	// Bind enrollment to the current account, session and short-lived server challenge.
	public function enrollment_signature($id, $session, $hex, $expires)
	{
		$key = $this->key();
		if ($key === false)
		{
			return '';
		}
		return hash_hmac('sha256', 'advancedlogin-enroll-v1:' . (int) $id . ':' . $session . ':' . $hex . ':' . (int) $expires, $key);
	}

	public function valid_enrollment($id, $session, $hex, $expires, $signature)
	{
		$now = time();
		return $expires >= $now && $expires <= $now + 600 && preg_match('/\A[a-f0-9]{40}\z/D', $hex) && preg_match('/\A[a-f0-9]{64}\z/D', $signature) && hash_equals($this->enrollment_signature($id, $session, $hex, $expires), $signature);
	}

	public function row($id)
	{
		$result = $this->db->sql_query('SELECT * FROM ' . $this->table . ' WHERE user_id = ' . (int) $id);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		return $row;
	}

	public static function base32($bytes)
	{
		$bits = '';
		foreach (str_split($bytes) as $byte)
		{
			$bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
		}
		$out = '';
		foreach (str_split($bits, 5) as $chunk)
		{
			$out .= 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'[bindec(str_pad($chunk, 5, '0'))];
		}
		return $out;
	}

	public static function code($secret, $step)
	{
		$hash = hash_hmac('sha1', pack('N2', (int) floor($step / 4294967296), $step % 4294967296), $secret, true);
		$offset = ord($hash[19]) & 15;
		$value = unpack('N', substr($hash, $offset, 4))[1] & 0x7fffffff;
		return sprintf('%06d', $value % 1000000);
	}

	public static function match_step($secret, $code, $now)
	{
		if (!preg_match('/\A[0-9]{6}\z/D', $code))
		{
			return false;
		}
		$step = (int) floor($now / 30);
		foreach ([$step, $step - 1, $step + 1] as $candidate)
		{
			if (hash_equals(self::code($secret, $candidate), $code))
			{
				return $candidate;
			}
		}
		return false;
	}

	public function verify($id, $code)
	{
		$row = $this->row($id);
		if (!$row || !$this->ready())
		{
			return false;
		}
		$blob = base64_decode($row['secret_box'], true);
		if ($blob === false || strlen($blob) !== 60)
		{
			return false;
		}
		$secret = sodium_crypto_secretbox_open(substr($blob, 24), substr($blob, 0, 24), $this->key());
		$step = $secret === false ? false : self::match_step($secret, $code, time());
		if ($step === false)
		{
			return false;
		}
		$this->db->sql_query('UPDATE ' . $this->table . ' SET last_step = ' . (int) $step . ' WHERE user_id = ' . (int) $id . ' AND last_step < ' . (int) $step . " AND secret_box = '" . $this->db->sql_escape($row['secret_box']) . "'");
		return $this->db->sql_affectedrows() === 1;
	}

	public function enroll($id, $secret, $code)
	{
		$step = self::match_step($secret, $code, time());
		if (!$this->ready() || strlen($secret) !== 20 || $step === false || $this->row($id))
		{
			return false;
		}
		$nonce = random_bytes(24);
		$box = base64_encode($nonce . sodium_crypto_secretbox($secret, $nonce, $this->key()));
		$this->db->sql_return_on_error(true);
		try
		{
			$result = $this->db->sql_query('INSERT INTO ' . $this->table . ' ' . $this->db->sql_build_array('INSERT', ['user_id' => (int) $id, 'secret_box' => $box, 'last_step' => $step]));
		}
		finally
		{
			$this->db->sql_return_on_error(false);
		}
		return $result !== false;
	}

	// Recovery codes contain 128 random bits each. Only digests are persisted.
	public function regenerate_recovery($id, $code)
	{
		$row = $this->row($id);
		if (!$row || !$this->verify($id, $code))
		{
			return false;
		}
		$codes = [];
		$hashes = [];
		for ($i = 0; $i < 8; $i++)
		{
			$raw = bin2hex(random_bytes(16));
			$codes[] = implode('-', str_split($raw, 8));
			$hashes[] = hash('sha256', $raw);
		}
		$this->db->sql_query('UPDATE ' . $this->table . ' SET ' . $this->db->sql_build_array('UPDATE', ['recovery_hashes' => implode(',', $hashes)]) . ' WHERE user_id = ' . (int) $id . " AND secret_box = '" . $this->db->sql_escape($row['secret_box']) . "' AND recovery_hashes = '" . $this->db->sql_escape($row['recovery_hashes']) . "'");
		return $this->db->sql_affectedrows() === 1 ? $codes : false;
	}

	public static function normalize_recovery($code)
	{
		if (!preg_match('/\A(?:[a-fA-F0-9]{32}|[a-fA-F0-9]{8}(?:-[a-fA-F0-9]{8}){3})\z/D', $code))
		{
			return false;
		}
		return strtolower(str_replace('-', '', $code));
	}

	public function consume_recovery($id, $code)
	{
		$raw = self::normalize_recovery($code);
		$row = $this->row($id);
		if ($raw === false || !$row || !$this->ready() || empty($row['recovery_hashes']))
		{
			return false;
		}
		$hashes = explode(',', $row['recovery_hashes']);
		$hash = hash('sha256', $raw);
		foreach ($hashes as $index => $stored)
		{
			if (hash_equals($stored, $hash))
			{
				unset($hashes[$index]);
				$this->db->sql_query('UPDATE ' . $this->table . ' SET ' . $this->db->sql_build_array('UPDATE', ['recovery_hashes' => implode(',', $hashes)]) . ' WHERE user_id = ' . (int) $id . " AND secret_box = '" . $this->db->sql_escape($row['secret_box']) . "' AND recovery_hashes = '" . $this->db->sql_escape($row['recovery_hashes']) . "'");
				return $this->db->sql_affectedrows() === 1;
			}
		}
		return false;
	}

	public function remove($id)
	{
		$this->db->sql_query('DELETE FROM ' . $this->table . ' WHERE user_id = ' . (int) $id);
	}
}
