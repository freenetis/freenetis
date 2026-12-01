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
 * How well a found record answers the words of a search, told as one of a
 * few tiers rather than a sum of weights: a better tier always ranks above a
 * worse one, so many weak matches never outrank one exact match.
 *
 * Used by the global search of the new frontend (Search_Engine).
 *
 * @author Jakub Juračka
 */
class Search_Text
{
	/** The query is the record's identifier: ID, phone, VS, MAC, IP, e-mail */
	const TIER_IDENTIFIER = 6;

	/** The query is the whole main value of the record (its name) */
	const TIER_EXACT = 5;

	/** Every word of the query starts a word of the record's main value */
	const TIER_PRIMARY = 4;

	/** Every word of the query starts a word of some value of the record */
	const TIER_WORDS = 3;

	/** Every word of the query is somewhere inside the record's values */
	const TIER_PARTIAL = 2;

	/** The query is found only in a comment of the record */
	const TIER_COMMENT = 1;

	/**
	 * Lower case, without diacritics and HTML entities (the forms store text
	 * escaped), anything but letters and digits turned into single spaces.
	 *
	 * @param string $value
	 * @return string
	 */
	public static function normalize($value)
	{
		$value = html_entity_decode((string) $value, ENT_QUOTES, 'UTF-8');
		$value = text::cs_utf2ascii($value);

		if (function_exists('iconv'))
		{
			$ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);

			if ($ascii !== FALSE)
			{
				$value = $ascii;
			}
		}

		$value = mb_strtolower($value, 'UTF-8');
		$value = preg_replace('/[^a-z0-9]+/', ' ', $value);

		return trim($value);
	}

	/**
	 * The distinct words of a value, normalized.
	 *
	 * @param string $value
	 * @return array
	 */
	public static function words($value)
	{
		$normalized = self::normalize($value);

		if ($normalized === '')
		{
			return array();
		}

		return array_values(array_unique(explode(' ', $normalized)));
	}

	/**
	 * Tier of a record for the words of a query.
	 *
	 * Each group of values is keyed by the field it comes from, so that the
	 * caller can tell the reader which field was matched.
	 *
	 * @param array $words Normalized words of the query
	 * @param array $primary Main value(s) of the record, e.g. its name
	 * @param array $others Other values, e.g. its address
	 * @param array $comments Comments of the record
	 * @return array Tier (0 when the record does not match) and the field
	 */
	public static function tier($words, $primary, $others = array(), $comments = array())
	{
		if (!count($words))
		{
			return array(0, NULL);
		}

		$phrase = implode(' ', $words);
		$primary_n = self::normalize_all($primary);
		$others_n = self::normalize_all($others);
		$comments_n = self::normalize_all($comments);

		foreach ($primary_n as $field => $value)
		{
			if ($value !== '' && $value === $phrase)
			{
				return array(self::TIER_EXACT, $field);
			}
		}

		$primary_tokens = self::tokens($primary_n);

		if (self::all_start_tokens($words, $primary_tokens))
		{
			return array(self::TIER_PRIMARY, self::first_key($primary_n));
		}

		if (self::all_start_tokens($words, self::tokens($primary_n + $others_n)))
		{
			return array(self::TIER_WORDS, self::best_field($words, $others_n, $primary_n));
		}

		$haystack = implode(' ', $primary_n + $others_n);

		if (self::all_inside($words, $haystack))
		{
			return array(self::TIER_PARTIAL, self::best_field($words, $others_n, $primary_n, TRUE));
		}

		if (count($comments_n) &&
			self::all_inside($words, $haystack . ' ' . implode(' ', $comments_n)))
		{
			return array(self::TIER_COMMENT, self::first_key($comments_n));
		}

		return array(0, NULL);
	}

	/**
	 * Digits of a value only.
	 *
	 * @param string $value
	 * @return string
	 */
	public static function digits($value)
	{
		return preg_replace('/\D+/', '', (string) $value);
	}

	/**
	 * National part of a phone number, the way the contacts store it: the
	 * country code of a phone written with "+" or "00" is left out when it is
	 * one of the given calling codes (the longest that fits: 1264 before 1),
	 * and the first three digits of any twelve digit number.
	 *
	 * @param string $value
	 * @param array $country_codes Calling codes, e.g. 420, 421, 49
	 * @return string
	 */
	public static function national_phone($value, $country_codes = array())
	{
		$digits = self::digits($value);
		$international = preg_match('/^\s*(?:\+|00)/', (string) $value);

		if (strncmp($digits, '00', 2) == 0)
		{
			$digits = substr($digits, 2);
		}

		if ($international)
		{
			// The longest first: the codes of the table are not prefix free
			usort($country_codes, function ($a, $b)
			{
				return strlen($b) - strlen($a);
			});

			foreach ($country_codes as $code)
			{
				$code = (string) $code;

				if ($code !== '' && strncmp($digits, $code, strlen($code)) == 0)
				{
					return substr($digits, strlen($code));
				}
			}
		}

		if (strlen($digits) == 12)
		{
			$digits = substr($digits, 3);
		}

		return $digits;
	}

	/**
	 * @param array $values
	 * @return array
	 */
	private static function normalize_all($values)
	{
		$normalized = array();

		foreach ((array) $values as $field => $value)
		{
			if ($value === NULL || $value === '')
			{
				continue;
			}

			$normalized[$field] = self::normalize($value);
		}

		return $normalized;
	}

	/**
	 * @param array $values
	 * @return array
	 */
	private static function tokens($values)
	{
		$tokens = array();

		foreach ($values as $value)
		{
			if ($value !== '')
			{
				$tokens = array_merge($tokens, explode(' ', $value));
			}
		}

		return $tokens;
	}

	/**
	 * @param array $words
	 * @param array $tokens
	 * @return boolean
	 */
	private static function all_start_tokens($words, $tokens)
	{
		foreach ($words as $word)
		{
			if (!self::starts_some($word, $tokens))
			{
				return FALSE;
			}
		}

		return TRUE;
	}

	/**
	 * @param string $word
	 * @param array $tokens
	 * @return boolean
	 */
	private static function starts_some($word, $tokens)
	{
		foreach ($tokens as $token)
		{
			if (strncmp($token, $word, strlen($word)) == 0)
			{
				return TRUE;
			}
		}

		return FALSE;
	}

	/**
	 * @param array $words
	 * @param string $haystack
	 * @return boolean
	 */
	private static function all_inside($words, $haystack)
	{
		foreach ($words as $word)
		{
			if (strpos($haystack, $word) === FALSE)
			{
				return FALSE;
			}
		}

		return TRUE;
	}

	/**
	 * The field of the record that holds most of the words, the other values
	 * before the main one: the main value alone did not answer the query.
	 *
	 * @param array $words
	 * @param array $others
	 * @param array $primary
	 * @param boolean $inside Count words found inside, not only at a start
	 * @return string|NULL
	 */
	private static function best_field($words, $others, $primary, $inside = FALSE)
	{
		$best = NULL;
		$best_count = 0;

		foreach ($others + $primary as $field => $value)
		{
			$tokens = explode(' ', $value);
			$count = 0;

			foreach ($words as $word)
			{
				if ($inside ? strpos($value, $word) !== FALSE : self::starts_some($word, $tokens))
				{
					$count++;
				}
			}

			if ($count > $best_count)
			{
				$best = $field;
				$best_count = $count;
			}
		}

		return $best;
	}

	/**
	 * @param array $values
	 * @return string|NULL
	 */
	private static function first_key($values)
	{
		foreach ($values as $field => $value)
		{
			return $field;
		}

		return NULL;
	}

}
