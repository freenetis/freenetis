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
 * One kind of record the global search of the new frontend looks into.
 *
 * A provider reads the query (Search_Query), looks only for the shapes it
 * can answer and returns hits, each with a tier (Search_Text) and the field
 * that matched. Search_Engine merges, ranks and groups them.
 *
 * @author Jakub Juračka
 */
abstract class Search_Provider
{
	/** How many candidates one text search reads at most */
	const CANDIDATES = 300;

	/** @var Database */
	protected $db;

	/** @var boolean Some search of this provider read CANDIDATES rows */
	public $capped = FALSE;

	/** @var callable|NULL Decides whether the reader may see a field, see may() */
	private $allowed = NULL;

	/**
	 * @param Database $db
	 */
	public function __construct($db = NULL)
	{
		$this->db = $db ? $db : Database::instance();
	}

	/**
	 * Sets what decides whether the reader may see a field of the records
	 * (see may()); the engine passes its own.
	 *
	 * @param callable|NULL $allowed Takes an array of an AXO section and
	 *        value; all fields when NULL
	 */
	public function allow($allowed)
	{
		$this->allowed = $allowed;
	}

	/**
	 * Whether the reader may see a field the detail of the record shows only
	 * to whom it may (a comment, a company identifier, a variable symbol):
	 * one they may not is neither searched in nor shown.
	 *
	 * @param string $section AXO section
	 * @param string $value AXO value
	 * @return boolean
	 */
	protected function may($section, $value)
	{
		return $this->allowed === NULL ||
				(bool) call_user_func($this->allowed, array($section, $value));
	}

	/**
	 * Kind of the records, e.g. "member".
	 *
	 * @return string
	 */
	abstract public function type();

	/**
	 * Importance of the kind among the others, 1 to 9; decides between hits
	 * of the same tier.
	 *
	 * @return integer
	 */
	abstract public function weight();

	/**
	 * AXO section and value the reader needs to see the records, or NULL.
	 *
	 * @return array|NULL
	 */
	abstract public function access();

	/**
	 * Whether the provider answers a mixed query, a filter with words (see
	 * Search_Query::$filter); one that does not is left out of it.
	 *
	 * @return boolean
	 */
	public function mixes()
	{
		return FALSE;
	}

	/**
	 * Whether the module the records belong to is enabled.
	 *
	 * @return boolean
	 */
	public function enabled()
	{
		return TRUE;
	}

	/**
	 * Hits for the query.
	 *
	 * @param Search_Query $query
	 * @return array Hits made by hit()
	 */
	abstract public function search(Search_Query $query);

	/**
	 * Builds a hit.
	 *
	 * @param integer $id
	 * @param integer $tier Search_Text::TIER_*
	 * @param string $field Key of the matched field
	 * @param string $value Matched value, shown to the reader
	 * @param array $show title, subtitle, badge, url
	 * @param boolean $demoted A former member or a closed ticket: ranked lower
	 * @return array
	 */
	protected function hit($id, $tier, $field, $value, $show, $demoted = FALSE)
	{
		return array
		(
			'type' => $this->type(),
			'id' => (int) $id,
			'tier' => (int) $tier,
			'field' => $field,
			'value' => $value === NULL ? NULL : self::decode($value),
			'title' => isset($show['title']) ? self::decode($show['title']) : '',
			'subtitle' => isset($show['subtitle']) ? self::decode($show['subtitle']) : '',
			'badge' => isset($show['badge']) ? $show['badge'] : NULL,
			'url' => isset($show['url']) ? $show['url'] : NULL,
			'demoted' => (bool) $demoted,
		);
	}

	/**
	 * Text as the reader reads it: the forms store it HTML-escaped.
	 *
	 * @param string $value
	 * @return string
	 */
	protected static function decode($value)
	{
		return html_entity_decode((string) $value, ENT_QUOTES, 'UTF-8');
	}

	/**
	 * LIKE pattern for a value anywhere.
	 *
	 * @param string $value
	 * @return string
	 */
	protected static function like($value)
	{
		return '%' . self::escape_like($value) . '%';
	}

	/**
	 * LIKE pattern for a value at the beginning.
	 *
	 * @param string $value
	 * @return string
	 */
	protected static function like_start($value)
	{
		return self::escape_like($value) . '%';
	}

	/**
	 * LIKE pattern for a value at the end.
	 *
	 * @param string $value
	 * @return string
	 */
	protected static function like_end($value)
	{
		return '%' . self::escape_like($value);
	}

	/**
	 * @param string $value
	 * @return string
	 */
	protected static function escape_like($value)
	{
		return str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), (string) $value);
	}

	/**
	 * SQL condition requiring every word somewhere in the given expressions,
	 * case and diacritics ignored.
	 *
	 * @param array $words
	 * @param array $expressions SQL expressions
	 * @param array $params Parameters, the condition's are appended
	 * @return string
	 */
	protected static function words_condition($words, $expressions, &$params)
	{
		$conditions = array();

		foreach ($words as $word)
		{
			$alternatives = array();

			foreach ($expressions as $expression)
			{
				$alternatives[] = $expression . ' COLLATE utf8_general_ci LIKE ?';
				$params[] = self::like($word);
			}

			$conditions[] = '(' . implode(' OR ', $alternatives) . ')';
		}

		return implode(' AND ', $conditions);
	}

	/**
	 * Whether comments are searched for the query as typed: it is not words
	 * but can be written in a comment (an IP or MAC address, a phone, an
	 * e-mail). A ticket number and a subnet are looked for only as such.
	 *
	 * @param Search_Query $query
	 * @return boolean
	 */
	protected static function searches_comments(Search_Query $query)
	{
		return !$query->text_search && $query->text !== '' &&
				$query->ticket === NULL && $query->cidr === NULL;
	}

	/**
	 * What is looked for in comments when the query is not words (an IP or
	 * MAC address, a written phone, an e-mail): the query as it was typed,
	 * and the digits of a phone.
	 *
	 * @param Search_Query $query
	 * @return array
	 */
	protected static function comment_needles(Search_Query $query)
	{
		$needles = array($query->text);

		if ($query->phone !== NULL && $query->phone !== $query->text &&
			strlen($query->phone) >= Search_Query::MIN_PHONE_DIGITS)
		{
			$needles[] = $query->phone;
		}

		return $needles;
	}

	/**
	 * Words to show a comment's excerpt around, see comment_needles().
	 *
	 * @param Search_Query $query
	 * @return array
	 */
	protected static function comment_words(Search_Query $query)
	{
		$words = array();

		foreach (self::comment_needles($query) as $needle)
		{
			$words[] = mb_strtolower(text::cs_utf2ascii($needle), 'UTF-8');
		}

		return $words;
	}

	/**
	 * SQL condition finding comment_needles() in a comment.
	 *
	 * @param string $column
	 * @param Search_Query $query
	 * @param array $params Parameters, the condition's are appended
	 * @return string
	 */
	protected static function comment_condition($column, Search_Query $query, &$params)
	{
		$alternatives = array();

		foreach (self::comment_needles($query) as $needle)
		{
			$alternatives[] = "$column LIKE ?";
			$params[] = self::like($needle);
		}

		return '(' . implode(' OR ', $alternatives) . ')';
	}

	/**
	 * SQL ordering that reads the likeliest candidates first, so that the
	 * best ones are among the CANDIDATES read: the main value equal to the
	 * query, then starting with its first word, then having a word that
	 * starts with it, then shortest. A record matching only further down,
	 * by a part of a word or by its comment, may be left out when there are
	 * more candidates than CANDIDATES (the group says so by "more").
	 *
	 * @param string $expression Main value
	 * @param Search_Query $query
	 * @param array $params Parameters, the ordering's are appended
	 * @return string
	 */
	protected static function likely_first($expression, Search_Query $query, &$params)
	{
		$params[] = $query->text;
		$params[] = self::like_start($query->words[0]);
		$params[] = '% ' . self::like_start($query->words[0]);

		return "$expression COLLATE utf8_general_ci = ? DESC,
			$expression COLLATE utf8_general_ci LIKE ? DESC,
			CONCAT(' ', $expression) COLLATE utf8_general_ci LIKE ? DESC,
			CHAR_LENGTH($expression)";
	}

	/**
	 * Reads rows and notes whether the limit cut them.
	 *
	 * @param string $sql Without LIMIT
	 * @param array $params
	 * @return array
	 */
	protected function rows($sql, $params)
	{
		$rows = $this->db->query($sql . ' LIMIT ' . self::CANDIDATES, $params)->result_array(FALSE);

		if (count($rows) >= self::CANDIDATES)
		{
			$this->capped = TRUE;
		}

		return $rows;
	}

	/**
	 * The part of a long text around the first word of the query found in it.
	 *
	 * @param string $text
	 * @param array $words Normalized words
	 * @param integer $length
	 * @return string
	 */
	protected static function excerpt($text, $words, $length = 80)
	{
		$text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES, 'UTF-8');
		// A stored text that is no valid UTF-8 has no excerpt
		$text = trim((string) preg_replace('/\s+/u', ' ', $text));

		if (mb_strlen($text, 'UTF-8') <= $length)
		{
			return $text;
		}

		// cs_utf2ascii replaces a letter by a letter, positions stay
		$ascii = mb_strtolower(text::cs_utf2ascii($text), 'UTF-8');
		$position = NULL;

		foreach ($words as $word)
		{
			$found = mb_strpos($ascii, $word, 0, 'UTF-8');

			if ($found !== FALSE && ($position === NULL || $found < $position))
			{
				$position = $found;
			}
		}

		$start = max(0, (int) $position - (int) ($length / 3));
		$excerpt = mb_substr($text, $start, $length, 'UTF-8');

		return ($start > 0 ? '…' : '') . $excerpt .
				($start + $length < mb_strlen($text, 'UTF-8') ? '…' : '');
	}

	/**
	 * Address of a record, as the lists show it: "Street 12, Town-Quarter".
	 *
	 * @param array $row With street, street_number, town and quarter
	 * @return string
	 */
	protected static function address($row)
	{
		$street = trim(
				(isset($row['street']) ? $row['street'] : '') . ' ' .
				(isset($row['street_number']) ? $row['street_number'] : '')
		);
		$town = isset($row['town']) ? (string) $row['town'] : '';

		if (!empty($row['quarter']))
		{
			$town .= '-' . $row['quarter'];
		}

		return implode(', ', array_filter(array($street, $town), 'strlen'));
	}

}
