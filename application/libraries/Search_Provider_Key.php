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
 * Keys of the office: by their number (A104 whole or its start, A3 for A003
 * without the leading zeros, a bare 104 by the number without the sequence's
 * prefix), by the words of their name
 * and address and by their note. A borrowed key tells who has it.
 *
 * @author Jakub Juračka
 */
class Search_Provider_Key extends Search_Provider
{
	/** The longest bare number compared with the number of a key */
	const MAX_NUMBER_DIGITS = 9;

	/** The number of a key without its sequence's prefix and leading zeros equals the parameter */
	const NUMBER_EQUALS = "k.sequence_number LIKE CONCAT(s.prefix, '%') AND
			SUBSTRING(k.sequence_number, CHAR_LENGTH(s.prefix) + 1) REGEXP '^[0-9]+$' AND
			CAST(SUBSTRING(k.sequence_number, CHAR_LENGTH(s.prefix) + 1) AS UNSIGNED) = ?";

	public function type()
	{
		return 'key';
	}

	public function weight()
	{
		return 7;
	}

	public function access()
	{
		return array('Keys_Controller', 'keys');
	}

	public function enabled()
	{
		return (bool) Settings::get('keys_enabled');
	}

	public function search(Search_Query $query)
	{
		$hits = array();

		if (preg_match('/\d/', $query->text))
		{
			$typed = self::compact($query->text);

			foreach ($this->keys('k.sequence_number LIKE ?', array(self::like_start($query->text))) as $row)
			{
				$hits[] = $this->key_hit($row,
						self::compact($row['sequence_number']) === $typed
							? Search_Text::TIER_IDENTIFIER : Search_Text::TIER_PARTIAL,
						'sequence_number', $row['sequence_number']);
			}
		}

		if ($query->number === NULL)
		{
			foreach ($this->numbers_in_sequences($query->text) as $sequence => $number)
			{
				list($number, $tier) = $number;

				foreach ($this->keys('k.sequence_id = ? AND ' . self::NUMBER_EQUALS,
						array($sequence, $number)) as $row)
				{
					$hits[] = $this->key_hit($row,
							self::compact($row['sequence_number']) === self::compact($query->text)
								? Search_Text::TIER_IDENTIFIER : $tier,
							'sequence_number', $row['sequence_number']);
				}
			}
		}

		if ($query->number !== NULL && strlen($query->number) <= self::MAX_NUMBER_DIGITS)
		{
			foreach ($this->keys(self::NUMBER_EQUALS, array((int) $query->number)) as $row)
			{
				$hits[] = $this->key_hit($row, Search_Text::TIER_EXACT,
						'sequence_number', $row['sequence_number']);
			}
		}

		if ($query->text_search && count($query->words))
		{
			$params = array();
			$where = self::words_condition($query->words, array
			(
				'k.name', 'st.street', 'ap.street_number', 'tw.town', 'tw.quarter', 'k.note'
			), $params);
			$order = self::likely_first('k.name', $query, $params);

			foreach ($this->keys($where, $params, $order) as $row)
			{
				list($tier, $field) = Search_Text::tier(
						$query->words,
						array('name' => $row['name']),
						array('address' => trim($row['street'] . ' ' . $row['street_number'] . ' ' .
								$row['town'] . ' ' . $row['quarter'])),
						array('note' => $row['note'])
				);

				if (!$tier)
				{
					continue;
				}

				if ($field == 'note')
				{
					$value = self::excerpt($row['note'], $query->words);
				}
				else if ($field == 'address')
				{
					$value = self::address($row);
				}
				else
				{
					$value = $row['name'];
				}

				$hits[] = $this->key_hit($row, $tier, $field, $value);
			}
		}

		return $hits;
	}

	/**
	 * A key number without what separates its parts, lower case.
	 *
	 * @param string $value
	 * @return string
	 */
	private static function compact($value)
	{
		return str_replace(' ', '', Search_Text::normalize($value));
	}

	/**
	 * What number the text is in each sequence of keys whose prefix it starts
	 * with, by the ID of the sequence. The prefix is compared without
	 * diacritics, case and separators ("kl3" in "KL-", "b23" in "B2-"); one
	 * of digits only has to be written whole ("2026/3"), an IP address or a
	 * date would start with it too. A prefix with a digit is the weaker match:
	 * "b208" is rather B208 than B2-008.
	 *
	 * @param string $text
	 * @return array Of each the number and Search_Text::TIER_* of the match
	 */
	private function numbers_in_sequences($text)
	{
		$numbers = array();
		$compact = self::compact($text);
		$lower = mb_strtolower($text, 'UTF-8');

		if (!preg_match('/\d$/', $compact))
		{
			return $numbers;
		}

		foreach ($this->db->query('SELECT id, prefix FROM sequences WHERE type = ?',
				array(Sequence_Model::TYPE_KEY))->result_array(FALSE) as $sequence)
		{
			$typed = $compact;
			$prefix = self::compact($sequence['prefix']);

			if (!preg_match('/[a-z]/', $prefix))
			{
				$typed = $lower;
				$prefix = mb_strtolower($sequence['prefix'], 'UTF-8');
			}

			if ($prefix !== '' && strpos($typed, $prefix) === 0 &&
				preg_match('/^0*(\d{1,' . self::MAX_NUMBER_DIGITS . '})$/',
						substr($typed, strlen($prefix)), $parts))
			{
				$numbers[(int) $sequence['id']] = array((int) $parts[1],
					preg_match('/\d/', $prefix) ? Search_Text::TIER_EXACT : Search_Text::TIER_IDENTIFIER);
			}
		}

		return $numbers;
	}

	/**
	 * Keys with their address and who has them now.
	 *
	 * @param string $where
	 * @param array $params
	 * @param string $order
	 * @return array
	 */
	private function keys($where, $params, $order = 'k.sequence_number')
	{
		return $this->rows("
				SELECT k.id, k.name, k.sequence_number, k.note,
					st.street, ap.street_number, tw.town, tw.quarter,
					(
						SELECT CONCAT_WS(' ', u.name, u.surname)
						FROM key_borrowings kb
						LEFT JOIN users u ON u.id = kb.user_id
						WHERE kb.key_id = k.id AND kb.return_datetime IS NULL
						ORDER BY kb.borrow_datetime DESC
						LIMIT 1
					) AS holder
				FROM `keys` k
				JOIN sequences s ON s.id = k.sequence_id
				LEFT JOIN address_points ap ON ap.id = k.address_point_id
				LEFT JOIN streets st ON st.id = ap.street_id
				LEFT JOIN towns tw ON tw.id = ap.town_id
				WHERE $where
				ORDER BY $order", $params);
	}

	/**
	 * @param array $row
	 * @param integer $tier
	 * @param string $field
	 * @param string $value
	 * @return array
	 */
	private function key_hit($row, $tier, $field, $value)
	{
		$name = trim((string) $row['name']);

		return $this->hit($row['id'], $tier, $field, $value, array
		(
			'title' => $name !== '' ? $name : $row['sequence_number'],
			'subtitle' => implode(' · ', array_filter(array
			(
				$name !== '' ? $row['sequence_number'] : '',
				self::address($row),
				(string) $row['holder'],
			), 'strlen')),
			'badge' => $row['holder'] !== NULL ? __('Borrowed') : NULL,
			'url' => 'keys/show/' . $row['id'],
		));
	}

}
