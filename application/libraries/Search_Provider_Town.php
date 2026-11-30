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
 * Towns and their quarters: by the words of their name and by ZIP code.
 *
 * @author Jakub Juračka
 */
class Search_Provider_Town extends Search_Provider
{
	public function type()
	{
		return 'town';
	}

	public function weight()
	{
		return 3;
	}

	public function access()
	{
		return array('Address_points_Controller', 'town');
	}

	public function search(Search_Query $query)
	{
		$hits = array();

		if ($query->number !== NULL && strlen($query->number) == 5)
		{
			$rows = $this->db->query("
					SELECT tw.id, tw.town, tw.quarter, tw.zip_code
					FROM towns tw
					WHERE REPLACE(tw.zip_code, ' ', '') = ?
					ORDER BY tw.town, tw.quarter
					LIMIT " . self::CANDIDATES, array($query->number))->result_array(FALSE);

			foreach ($rows as $row)
			{
				$hits[] = $this->town_hit($row, Search_Text::TIER_IDENTIFIER, 'zip_code', $row['zip_code']);
			}
		}

		if ($query->text_search && count($query->words))
		{
			$params = array();
			$where = self::words_condition($query->words, array('tw.town', 'tw.quarter'), $params);
			$order = self::likely_first('tw.town', $query, $params);

			$rows = $this->rows("
					SELECT tw.id, tw.town, tw.quarter, tw.zip_code
					FROM towns tw
					WHERE $where
					ORDER BY $order", $params);

			foreach ($rows as $row)
			{
				list($tier, $field) = Search_Text::tier(
						$query->words,
						array('name' => self::name($row))
				);

				if ($tier)
				{
					$hits[] = $this->town_hit($row, $tier, $field, self::name($row));
				}
			}
		}

		return $hits;
	}

	/**
	 * @param array $row
	 * @return string
	 */
	private static function name($row)
	{
		return trim($row['town'] . ($row['quarter'] ? ' ' . $row['quarter'] : ''));
	}

	/**
	 * @param array $row
	 * @param integer $tier
	 * @param string $field
	 * @param string $value
	 * @return array
	 */
	private function town_hit($row, $tier, $field, $value)
	{
		return $this->hit($row['id'], $tier, $field, $value, array
		(
			'title' => $row['town'] . ($row['quarter'] ? '-' . $row['quarter'] : ''),
			'subtitle' => (string) $row['zip_code'],
			'url' => 'towns/show/' . $row['id'],
		));
	}

}
