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
 * Devices: by MAC and IP address of their interfaces, in any notation and
 * in part, and by the words of their name, SSID and comment. By ID only
 * when the search is limited to devices (@d 12).
 *
 * @author Jakub Juračka
 */
class Search_Provider_Device extends Search_Provider
{
	public function type()
	{
		return 'device';
	}

	public function weight()
	{
		return 6;
	}

	public function access()
	{
		return array('Devices_Controller', 'devices');
	}

	public function enabled()
	{
		return (bool) Settings::get('networks_enabled');
	}

	public function search(Search_Query $query)
	{
		$hits = array();

		if ($query->number !== NULL && $query->only('device'))
		{
			foreach ($this->devices('d.id = ?', array($query->number)) as $row)
			{
				$hits[] = $this->device_hit($row, Search_Text::TIER_IDENTIFIER, 'id', $row['id']);
			}
		}

		if ($query->mac !== NULL)
		{
			$rows = $this->devices(
					"d.id IN (SELECT i.device_id FROM ifaces i
						WHERE REPLACE(REPLACE(REPLACE(LOWER(i.mac), ':', ''), '-', ''), '.', '') LIKE ?)",
					array(self::like($query->mac)), 'd.id', TRUE, 'mac'
			);

			foreach ($rows as $row)
			{
				foreach (explode(',', (string) $row['matched']) as $mac)
				{
					$hex = strtolower(preg_replace('/[^0-9a-f]/i', '', $mac));

					if ($hex === '' || strpos($hex, $query->mac) === FALSE)
					{
						continue;
					}

					$hits[] = $this->device_hit($row,
							$hex === $query->mac ? Search_Text::TIER_IDENTIFIER : Search_Text::TIER_PARTIAL,
							'mac', $mac);
				}
			}
		}

		if ($query->ip !== NULL)
		{
			$rows = $this->devices(
					"d.id IN (SELECT i.device_id FROM ifaces i
						JOIN ip_addresses ip ON ip.iface_id = i.id
						WHERE ip.ip_address LIKE ?)",
					array(self::like_start($query->ip)), 'd.id', TRUE, 'ip'
			);

			foreach ($rows as $row)
			{
				foreach (explode(',', (string) $row['matched']) as $ip)
				{
					if (strpos($ip, $query->ip) !== 0)
					{
						continue;
					}

					$hits[] = $this->device_hit($row,
							$ip === $query->ip ? Search_Text::TIER_IDENTIFIER : Search_Text::TIER_PARTIAL,
							'ip_address', $ip);
				}
			}
		}

		if ($query->text_search && count($query->words))
		{
			$params = array();
			$where = self::words_condition($query->words, array
			(
				'd.name', 'd.comment',
				"(SELECT GROUP_CONCAT(l.wireless_ssid SEPARATOR ' ')
					FROM ifaces i JOIN links l ON l.id = i.link_id
					WHERE i.device_id = d.id AND l.wireless_ssid IS NOT NULL)"
			), $params);
			$order = self::likely_first('d.name', $query, $params);

			foreach ($this->devices($where, $params, $order, TRUE, 'ssid') as $row)
			{
				list($tier, $field) = Search_Text::tier(
						$query->words,
						array('name' => $row['name']),
						array('ssid' => $row['matched']),
						array('comment' => $row['comment'])
				);

				if (!$tier)
				{
					continue;
				}

				$values = array
				(
					'name' => $row['name'],
					'ssid' => $row['matched'],
					'comment' => self::excerpt($row['comment'], $query->words),
				);

				$hits[] = $this->device_hit($row, $tier, $field, $values[$field]);
			}
		}
		else
		{
			$params = array();
			$where = self::comment_condition('d.comment', $query, $params);

			foreach ($this->devices($where, $params) as $row)
			{
				$hits[] = $this->device_hit($row, Search_Text::TIER_COMMENT, 'comment',
						self::excerpt($row['comment'], self::comment_words($query)));
			}
		}

		return $hits;
	}

	/**
	 * Devices with their owner and the values of their interfaces the hit
	 * may show (matched).
	 *
	 * @param string $where
	 * @param array $params
	 * @param string $order
	 * @param boolean $limited
	 * @param string $matched mac, ip or ssid
	 * @return array
	 */
	private function devices($where, $params, $order = 'd.id', $limited = FALSE, $matched = NULL)
	{
		$columns = array
		(
			'mac' => "(SELECT GROUP_CONCAT(i.mac) FROM ifaces i WHERE i.device_id = d.id AND i.mac IS NOT NULL)",
			'ip' => "(SELECT GROUP_CONCAT(ip.ip_address) FROM ifaces i
					JOIN ip_addresses ip ON ip.iface_id = i.id WHERE i.device_id = d.id)",
			'ssid' => "(SELECT GROUP_CONCAT(DISTINCT l.wireless_ssid SEPARATOR ' ')
					FROM ifaces i JOIN links l ON l.id = i.link_id
					WHERE i.device_id = d.id AND l.wireless_ssid IS NOT NULL)",
		);

		$sql = "
				SELECT d.id, d.name, d.comment,
					" . ($matched ? $columns[$matched] : 'NULL') . " AS matched,
					m.name AS member_name, m.type AS member_type,
					CONCAT(u.name, ' ', u.surname) AS user_name
				FROM devices d
				LEFT JOIN users u ON u.id = d.user_id
				LEFT JOIN members m ON m.id = u.member_id
				WHERE $where
				ORDER BY $order";

		if ($limited)
		{
			return $this->rows($sql, $params);
		}

		return $this->db->query($sql . ' LIMIT ' . self::CANDIDATES, $params)->result_array(FALSE);
	}

	/**
	 * @param array $row
	 * @param integer $tier
	 * @param string $field
	 * @param string $value
	 * @return array
	 */
	private function device_hit($row, $tier, $field, $value)
	{
		return $this->hit($row['id'], $tier, $field, $value, array
		(
			'title' => $row['name'],
			'subtitle' => $row['member_name'] ? $row['member_name'] : (string) $row['user_name'],
			'url' => 'devices/show/' . $row['id'],
		), $row['member_type'] == Member_Model::TYPE_FORMER);
	}

}
