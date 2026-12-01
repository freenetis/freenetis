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
 * Links: by the words of their name and SSID.
 *
 * @author Jakub Juračka
 */
class Search_Provider_Link extends Search_Provider
{
	public function type()
	{
		return 'link';
	}

	public function weight()
	{
		return 4;
	}

	public function access()
	{
		return array('Links_Controller', 'link');
	}

	public function enabled()
	{
		return (bool) Settings::get('networks_enabled');
	}

	public function search(Search_Query $query)
	{
		if (!$query->text_search || !count($query->words))
		{
			return array();
		}

		$params = array();
		$where = self::words_condition($query->words, array('l.name', 'l.wireless_ssid'), $params);
		$order = self::likely_first('l.name', $query, $params);

		$rows = $this->rows("
				SELECT l.id, l.name, l.wireless_ssid
				FROM links l
				WHERE $where
				ORDER BY $order", $params);

		$hits = array();

		foreach ($rows as $row)
		{
			list($tier, $field) = Search_Text::tier(
					$query->words,
					array('name' => $row['name']),
					array('ssid' => $row['wireless_ssid'])
			);

			if (!$tier)
			{
				continue;
			}

			$hits[] = $this->hit($row['id'], $tier, $field,
					$field == 'ssid' ? $row['wireless_ssid'] : $row['name'], array
			(
				'title' => $row['name'],
				'subtitle' => (string) $row['wireless_ssid'],
				'url' => 'links/show/' . $row['id'],
			));
		}

		return $hits;
	}

}
