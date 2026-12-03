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
 * What the reader typed into the global search, read before anything is
 * searched: a number is an ID, a house number or a phone, "10.143.1" is
 * a part of an IP address, "#120" a ticket, "aa:bb" a part of a MAC address
 * and anything else is words. Each shape decides where it is looked for.
 * A shape with words ("5.104.16. lipina") filters what the words find.
 *
 * Used by the global search of the new frontend (Search_Engine).
 *
 * @author Jakub Juračka
 */
class Search_Query
{
	/** How long a query is read at most */
	const MAX_LENGTH = 100;

	/** How many words of a query are searched at most */
	const MAX_WORDS = 6;

	/** Shortest part of a phone number that is looked for */
	const MIN_PHONE_DIGITS = 6;

	/** Shortest national part of a phone written with its country code */
	const MIN_NATIONAL_DIGITS = 4;

	/** Digits of a whole national phone number */
	const WHOLE_PHONE_DIGITS = 9;

	/** A bare number this long is also looked for as the end of a phone */
	const PHONE_END_DIGITS = array(4, 5);

	/**
	 * Tags limiting the search to some kinds of records, written before the
	 * query: "@md novak" searches only members and devices.
	 *
	 * @var array
	 */
	public static $tags = array
	(
		'm' => 'member',
		'u' => 'user',
		'a' => 'address_point',
		'd' => 'device',
		'i' => 'ip_address',
		's' => 'subnet',
		'l' => 'link',
		't' => 'town',
		'k' => 'ticket',
		'o' => 'key',
	);

	/** @var string What was typed, tags left out */
	public $text = '';

	/** @var array Kinds of records the tags limit the search to */
	public $types = array();

	/** @var array Normalized words of the query, for searching in text */
	public $words = array();

	/** @var string|NULL The query is a whole number (digits only) */
	public $number = NULL;

	/** @var string|NULL National digits of a phone number, if it can be one */
	public $phone = NULL;

	/** @var string|NULL Last digits of a phone, for a short bare number */
	public $phone_end = NULL;

	/** @var string|NULL Whole IPv4 address or its beginning */
	public $ip = NULL;

	/** @var boolean The IP address is whole (four parts) */
	public $ip_whole = FALSE;

	/** @var string|NULL Beginning of IP addresses to look for, a typed dot kept */
	public $ip_start = NULL;

	/** @var string|NULL Subnet written as address/prefix */
	public $cidr = NULL;

	/** @var string|NULL Hex digits of a whole or partial MAC address */
	public $mac = NULL;

	/** @var string|NULL E-mail address or its part */
	public $email = NULL;

	/** @var integer|NULL Ticket written as #number */
	public $ticket = NULL;

	/** @var string|NULL VAT identifier with its country letters (CZ12345678) */
	public $vat = NULL;

	/** @var string|NULL ZIP code, five digits */
	public $zip = NULL;

	/** @var boolean The words of the query are searched in names and text */
	public $text_search = TRUE;

	/**
	 * @var string|NULL A part of the query with a shape (an IP address, a MAC
	 *		address, a phone with its country code, an e-mail) that filters the
	 *		records its words find: "5.104.16. lipina"
	 */
	public $filter = NULL;

	/** @var array|NULL Calling codes this query is read with */
	private $codes = NULL;

	/**
	 * Calling codes of the countries known to the system (420, 421, 49...),
	 * for leaving the country code out of a phone written with it.
	 *
	 * @var array|NULL
	 */
	private static $country_codes = NULL;

	/**
	 * @param string $raw What the reader typed
	 * @param array $country_codes Calling codes to leave out of a phone
	 *		written with "+" or "00"; the system's ones when NULL
	 * @param boolean $filters Whether a part of the query can be a filter of
	 *		its words (see $filter); not for a part itself, nor the words alone
	 */
	public function __construct($raw, $country_codes = NULL, $filters = TRUE)
	{
		$this->codes = $country_codes;

		// Not a text (q[]=...) or no valid UTF-8: nothing to search for
		if (!is_scalar($raw) || !mb_check_encoding((string) $raw, 'UTF-8'))
		{
			$raw = '';
		}

		$text = trim(preg_replace('/\s+/u', ' ', (string) $raw));
		// Cut at a space it would end with one
		$text = rtrim(mb_substr($text, 0, self::MAX_LENGTH, 'UTF-8'));

		if (preg_match('/^@([a-z]+)(?:\s+|$)/i', $text, $matches))
		{
			$letters = str_split(strtolower($matches[1]));
			$known = array_intersect($letters, array_keys(self::$tags));

			$rest = trim(substr($text, strlen($matches[0])));

			if (count($known) == count($letters))
			{
				foreach (array_unique($letters) as $letter)
				{
					$this->types[] = self::$tags[$letter];
				}

				$text = $rest;
			}
			// An unknown tag before a query is left out rather than searched
			// as a word; alone, "@seznam" is a part of an e-mail
			else if ($rest !== '')
			{
				$text = $rest;
			}
		}

		$this->text = $text;
		$this->words = array_slice(Search_Text::words($text), 0, self::MAX_WORDS);
		$this->read_shape($text);

		if ($filters && $this->text_search && strpos($text, ' ') !== FALSE)
		{
			$this->read_filter($text);
		}
	}

	/**
	 * Whether the query is a filter with words, see $filter.
	 *
	 * @return boolean
	 */
	public function mixed()
	{
		return $this->filter !== NULL;
	}

	/**
	 * Splits off a part with a shape that cannot be a word: the first one
	 * found is the filter, the rest of the query its words. Only shapes
	 * nothing else is written like are filters: an IP address of three parts
	 * at least (not a date "1.2." or "5.8"), a subnet, a MAC address of three
	 * bytes with separators, an e-mail and a phone with its country code
	 * ("+420 776 novak"). A bare or a dashed number stays a word.
	 *
	 * @param string $text
	 */
	private function read_filter($text)
	{
		$tokens = explode(' ', $text);

		foreach ($tokens as $at => $token)
		{
			$length = 1;

			// The groups of a phone up to its whole national number
			if ($token[0] == '+')
			{
				while (isset($tokens[$at + $length]) && ctype_digit($tokens[$at + $length]) &&
					strlen(Search_Text::national_phone(implode(' ', array_slice($tokens, $at, $length)),
						$this->codes())) < self::WHOLE_PHONE_DIGITS)
				{
					$length++;
				}
			}

			$part = implode(' ', array_slice($tokens, $at, $length));

			if ($part === $text)
			{
				return;
			}

			$shape = new Search_Query($part, $this->codes, FALSE);

			if ($shape->text_search || !$shape->filters($part))
			{
				continue;
			}

			$rest = implode(' ', array_merge(
					array_slice($tokens, 0, $at),
					array_slice($tokens, $at + $length)
			));
			$words = array_slice(Search_Text::words($rest), 0, self::MAX_WORDS);

			if (!count($words))
			{
				return;
			}

			foreach (array('number', 'phone', 'phone_end', 'ip', 'ip_whole', 'ip_start',
					'cidr', 'mac', 'email', 'ticket', 'vat', 'zip') as $property)
			{
				$this->$property = $shape->$property;
			}

			$this->filter = $part;
			$this->words = $words;
			$this->text_search = TRUE;

			return;
		}
	}

	/**
	 * The same query read as words only, without a filter: "RB 6.48.3" may
	 * be a name after all.
	 *
	 * @return Search_Query
	 */
	public function as_words()
	{
		$words = new Search_Query($this->text, $this->codes, FALSE);
		$words->types = $this->types;

		return $words;
	}

	/**
	 * Whether the part of a query read as this one filters its words.
	 *
	 * @param string $part
	 * @return boolean
	 */
	private function filters($part)
	{
		return $this->cidr !== NULL ||
				($this->ip !== NULL && substr_count($this->ip, '.') >= 2) ||
				($this->mac !== NULL && strlen($this->mac) >= 6 && preg_match('/[:\-.]/', $part)) ||
				($this->email !== NULL && preg_match('/^[^@]+@|^@[^@]*\./', $part)) ||
				($this->phone !== NULL && $part[0] == '+');
	}

	/**
	 * Whether records of the given kind are searched.
	 *
	 * @param string $type
	 * @return boolean
	 */
	public function wants($type)
	{
		return !count($this->types) || in_array($type, $this->types);
	}

	/**
	 * Whether only the given kind of records is searched, by a tag.
	 *
	 * @param string $type
	 * @return boolean
	 */
	public function only($type)
	{
		return count($this->types) == 1 && $this->types[0] == $type;
	}

	/**
	 * The same words but the last one, for a search that found nothing with
	 * all of them.
	 *
	 * @return Search_Query|NULL NULL when there is one word or none
	 */
	public function without_last_word()
	{
		// The filter stays; without its last word it is searched alone
		if ($this->mixed() && count($this->words) == 1)
		{
			$alone = new Search_Query($this->filter, $this->codes, FALSE);
			$alone->types = $this->types;

			return $alone;
		}

		// A phone written with a slash is not left to its first digits
		if (!$this->text_search || count($this->words) < 2 ||
			(!$this->mixed() && $this->phone !== NULL && $this->number === NULL))
		{
			return NULL;
		}

		$relaxed = clone $this;
		array_pop($relaxed->words);
		$relaxed->text = implode(' ', $relaxed->words);

		if ($this->mixed())
		{
			$relaxed->text = $this->filter . ' ' . $relaxed->text;

			return $relaxed;
		}

		$relaxed->number = NULL;
		$relaxed->phone = NULL;
		$relaxed->phone_end = NULL;
		$relaxed->mac = NULL;
		$relaxed->vat = NULL;

		return $relaxed;
	}

	/**
	 * Calling codes this query is read with, the system's ones unless given.
	 *
	 * @return array
	 */
	public function codes()
	{
		if ($this->codes === NULL)
		{
			$this->codes = self::country_codes();
		}

		return $this->codes;
	}

	/**
	 * Calling codes of the countries in the system, read once.
	 *
	 * @return array
	 */
	public static function country_codes()
	{
		if (self::$country_codes === NULL)
		{
			self::$country_codes = array();

			$rows = Database::instance()->query("
					SELECT DISTINCT country_code FROM countries
					WHERE country_code <> ''
			")->result_array(FALSE);

			foreach ($rows as $row)
			{
				if (ctype_digit($row['country_code']))
				{
					self::$country_codes[] = $row['country_code'];
				}
			}
		}

		return self::$country_codes;
	}

	/**
	 * Whether there is anything to search for.
	 *
	 * @return boolean
	 */
	public function is_empty()
	{
		return $this->text === '';
	}

	/**
	 * Reads what the query looks like. A shape that cannot be a name (an IP
	 * address, an e-mail, a ticket number, a written phone number) is looked
	 * for only where it can be; a number and a part of a MAC address are
	 * searched as words too.
	 *
	 * @param string $text
	 */
	private function read_shape($text)
	{
		if ($text === '')
		{
			$this->text_search = FALSE;
			return;
		}

		if (preg_match('/^#\s*(\d{1,9})$/', $text, $matches))
		{
			$this->ticket = (int) $matches[1];
			$this->text_search = FALSE;
			return;
		}

		if (preg_match('/^(\d{1,3}(?:\.\d{1,3}){3})\/(\d{1,2})$/', $text, $matches) &&
			$this->valid_ip($matches[1]) && (int) $matches[2] <= 32)
		{
			// The address of the subnet, also when a host's was written
			$prefix = (int) $matches[2];
			$mask = $prefix ? (~0 << (32 - $prefix)) & 0xffffffff : 0;
			$this->cidr = long2ip(ip2long($matches[1]) & $mask) . '/' . $prefix;
			$this->text_search = FALSE;
			return;
		}

		if (preg_match('/^\d{1,3}(?:\.\d{1,3}){1,3}\.?$/', $text) &&
			$this->valid_ip(rtrim($text, '.')))
		{
			$this->ip = rtrim($text, '.');
			$this->ip_whole = substr_count($this->ip, '.') == 3;
			$this->ip_start = $this->ip_whole ? $this->ip : $text;
			$this->text_search = FALSE;
			return;
		}

		if (strpos($text, '@') !== FALSE && strpos($text, ' ') === FALSE)
		{
			$this->email = mb_strtolower($text, 'UTF-8');
			$this->text_search = FALSE;
			return;
		}

		if (preg_match('/^[a-z]{2}\s?\d{6,10}$/i', $text))
		{
			$this->vat = strtoupper(str_replace(' ', '', $text));
		}

		if (preg_match('/^\d{3}\s?\d{2}$/', $text))
		{
			$this->zip = str_replace(' ', '', $text);
		}

		if (ctype_digit($text))
		{
			$this->number = ltrim($text, '0') === '' ? '0' : $text;

			if (in_array(strlen($text), self::PHONE_END_DIGITS))
			{
				$this->phone_end = $text;
			}
		}

		$digits = Search_Text::digits($text);
		$phone_like = preg_match('/^\+?[\d\s\-\/().]+$/', $text);
		$national = Search_Text::national_phone($text);
		$code_left_out = FALSE;

		if ($phone_like && preg_match('/^(?:\+|00)/', $text))
		{
			$without_code = Search_Text::national_phone($text, $this->codes());

			// "00" glued to the digits is a country code only before a whole
			// phone, "0012345" or a date "00.12.2026" are not phones of Canada
			if (strlen($without_code) < strlen(preg_replace('/^00/', '', $digits)) &&
				($text[0] == '+' || strpos($text, ' ') !== FALSE ||
					strlen($without_code) >= self::WHOLE_PHONE_DIGITS))
			{
				$national = $without_code;
				$code_left_out = TRUE;
			}
		}

		if ($phone_like &&
			($code_left_out
				? strlen($national) >= self::MIN_NATIONAL_DIGITS
				: strlen($digits) >= self::MIN_PHONE_DIGITS))
		{
			$this->phone = $national;

			// A number written the way phones are written is not a name,
			// house numbers "357/358" are; a phone with its country code is
			// never one
			if ($this->number === NULL &&
				($code_left_out || !preg_match('/^\d+\/\d+$/', $text)))
			{
				$this->text_search = FALSE;
			}
		}
		// A phone being typed with its country code is not words either
		else if ($phone_like && $text[0] == '+')
		{
			$this->text_search = FALSE;
		}

		$hex = strtolower(preg_replace('/[\s:.\-]+/', '', $text));

		if (preg_match('/^[0-9a-f]{2}(?:[:\-.][0-9a-f]{2})+$/i', $text) ||
			preg_match('/^[0-9a-f]{4}(?:\.[0-9a-f]{4}){1,2}$/i', $text) ||
			preg_match('/^[0-9a-f]{12}$/i', $text) ||
			preg_match('/^(?=[0-9a-f]*\d)(?=[0-9a-f]*[a-f])[0-9a-f]{6,12}$/i', $text))
		{
			if (strlen($hex) <= 12)
			{
				$this->mac = $hex;

				// Written with separators it is a MAC and not a name
				if (preg_match('/[:\-.]/', $text))
				{
					$this->text_search = FALSE;
				}
			}
		}
	}

	/**
	 * @param string $ip Whole or partial IPv4 address
	 * @return boolean
	 */
	private function valid_ip($ip)
	{
		foreach (explode('.', $ip) as $part)
		{
			if ($part === '' || (int) $part > 255)
			{
				return FALSE;
			}
		}

		return TRUE;
	}

}
