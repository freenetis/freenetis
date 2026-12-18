<?php defined('SYSPATH') or die('No direct script access.');
/*
 * This file is part of open source system FreenetIS
 * and it is released under GPLv3 licence.
 *
 * More info about licence can be found:
 * http://www.gnu.org/licenses/gpl-3.0.html
 *
 * More info about project can be found:
 * http://www.freenetis.org/
 *
 */

/**
 * Signed, short-lived links to the redirection preview (redirection/).
 *
 * The redirection page runs outside the framework, without session and ACL,
 * so it cannot tell who is asking. A preview of another IP address or of
 * a message is therefore allowed only with a token issued by a controller
 * that checked the user's rights. Everything except key() works without
 * the framework, the standalone scripts in redirection/ use it too.
 *
 * @see Redirect_Controller::preview()
 * @see Messages_Controller::preview()
 * @since 1.2
 */
class Redirection_Preview
{
	/**
	 * Name of the key in the config table
	 */
	const CONFIG_KEY = 'redirection_preview_key';

	/**
	 * How long a preview link is valid [s]
	 */
	const TTL = 300;

	/**
	 * Tolerated clock difference between the issuer and the checker [s],
	 * only for links that seem issued in the future
	 */
	const CLOCK_SKEW = 60;

	/**
	 * Token of a preview.
	 *
	 * @param string $key          Secret key
	 * @param string|null $ip_address IP address of the preview or NULL
	 * @param int|null $message_id    Message of the preview or NULL
	 * @param int $expires         Unix time the link expires
	 * @return string
	 */
	public static function sign($key, $ip_address, $message_id, $expires)
	{
		// "-" marks a missing value, so that no other value of a link
		// (empty IP address, id=0) matches a token issued without it
		$data = 'redirection_preview'
				. '|ip:' . (($ip_address === NULL) ? '-' : (string) $ip_address)
				. '|id:' . (($message_id === NULL) ? '-' : (string) (int) $message_id)
				. '|' . (int) $expires;

		return hash_hmac('sha256', $data, (string) $key);
	}

	/**
	 * Checks a token of a preview.
	 *
	 * @param string $key          Secret key
	 * @param string|null $ip_address IP address of the preview or NULL
	 * @param int|null $message_id    Message of the preview or NULL
	 * @param mixed $expires       Expiration from the link
	 * @param mixed $token         Token from the link
	 * @param int|null $now        Current time, defaults to time()
	 * @return bool
	 */
	public static function verify($key, $ip_address, $message_id, $expires,
			$token, $now = NULL)
	{
		if ($now === NULL)
		{
			$now = time();
		}

		// values come straight from GET, arrays included
		if (empty($key) || !is_string($token) ||
			($ip_address !== NULL &&
				(!is_string($ip_address) || $ip_address === '')) ||
			($message_id !== NULL &&
				(!is_scalar($message_id) || !ctype_digit((string) $message_id) ||
				(int) $message_id < 1)) ||
			(!is_string($expires) && !is_int($expires)) ||
			!preg_match('/^[0-9]{1,12}$/', (string) $expires))
		{
			return FALSE;
		}

		$expires = (int) $expires;

		// expired, or issued further ahead than a link ever is
		if ($expires < $now ||
			$expires > $now + self::TTL + self::CLOCK_SKEW)
		{
			return FALSE;
		}

		return hash_equals(
				self::sign($key, $ip_address, $message_id, $expires), $token
		);
	}

	/**
	 * Query string of a signed preview link.
	 *
	 * @param string $key          Secret key
	 * @param string|null $ip_address IP address of the preview or NULL
	 * @param int|null $message_id    Message of the preview or NULL
	 * @param int|null $now        Current time, defaults to time()
	 * @return string
	 */
	public static function query($key, $ip_address, $message_id, $now = NULL)
	{
		$expires = (($now === NULL) ? time() : $now) + self::TTL;

		$params = array();

		if ($ip_address !== NULL)
		{
			$params['ip_address'] = $ip_address;
		}

		if ($message_id !== NULL)
		{
			$params['id'] = (int) $message_id;
		}

		$params['expires'] = $expires;
		$params['token'] = self::sign($key, $ip_address, $message_id, $expires);

		return http_build_query($params);
	}

	/**
	 * Secret key from the config table, created when missing.
	 * Needs the framework (Settings).
	 *
	 * @return string
	 */
	public static function key()
	{
		$key = Settings::get(self::CONFIG_KEY, FALSE);

		if (empty($key))
		{
			Settings::set(self::CONFIG_KEY, bin2hex(random_bytes(32)));
			// read again, a concurrent first preview may have stored its own
			$key = Settings::get(self::CONFIG_KEY, FALSE);
		}

		// a link signed with no key would only be refused
		if (empty($key))
		{
			throw new Exception('Cannot store the key of redirection previews');
		}

		return $key;
	}

	/**
	 * Sends the user to a signed preview, or hands its URL to the new
	 * frontend as JSON (it calls the backend server-side and the browser
	 * has no backend session to follow a redirect with).
	 * Needs the framework. Rights must be checked by the caller.
	 *
	 * @param string|null $ip_address IP address of the preview or NULL
	 * @param int|null $message_id    Message of the preview or NULL
	 */
	public static function send($ip_address, $message_id)
	{
		$url = url::base() . 'redirection/?'
				. self::query(self::key(), $ip_address, $message_id);

		if (Request::accepts_json())
		{
			header('Content-Type: application/json');
			header('Cache-Control: no-store');
			echo json_encode(array('url' => $url));
			die();
		}

		url::redirect($url);
	}

}
