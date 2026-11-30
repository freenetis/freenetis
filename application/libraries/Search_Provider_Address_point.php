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
 * Named address points ("Slavičín Charita"): by the words of their name and
 * address. An address point without a name is only an address, and members
 * living there are found by it (Search_Provider_Member).
 *
 * @author Jakub Juračka
 */
class Search_Provider_Address_point extends Search_Provider
{
	public function type()
	{
		return 'address_point';
	}

	public function weight()
	{
		return 8;
	}

	public function access()
	{
		return array('Address_points_Controller', 'address_point');
	}

	public function search(Search_Query $query)
	{
		if (!$query->text_search || !count($query->words))
		{
			return array();
		}

		$params = array();
		$where = self::words_condition($query->words, array
		(
			'ap.name', 's.street', 'ap.street_number', 'tw.town', 'tw.quarter'
		), $params);
		$order = self::likely_first('ap.name', $query, $params);

		$rows = $this->rows("
				SELECT ap.id, ap.name, s.street, ap.street_number, tw.town, tw.quarter
				FROM address_points ap
				LEFT JOIN streets s ON s.id = ap.street_id
				LEFT JOIN towns tw ON tw.id = ap.town_id
				WHERE ap.name IS NOT NULL AND ap.name <> '' AND ($where)
				ORDER BY $order", $params);

		$hits = array();

		foreach ($rows as $row)
		{
			list($tier, $field) = Search_Text::tier(
					$query->words,
					array('name' => $row['name']),
					array('address' => trim($row['street'] . ' ' . $row['street_number'] . ' ' .
							$row['town'] . ' ' . $row['quarter']))
			);

			if (!$tier)
			{
				continue;
			}

			$hits[] = $this->hit($row['id'], $tier, $field,
					$field == 'name' ? $row['name'] : self::address($row), array
			(
				'title' => $row['name'],
				'subtitle' => self::address($row),
				'url' => 'address_points/show/' . $row['id'],
			));
		}

		return $hits;
	}

}
