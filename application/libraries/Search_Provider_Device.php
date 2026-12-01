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
 * in part, and by the words of their name, SSID, owner, address and
 * comment, also both at once ("5.104.16. lipina"). By ID only when the
 * search is limited to devices (@d 12).
 *
 * @author Jakub Juračka
 */
class Search_Provider_Device extends Search_Provider
{
	/** The SSIDs of the device's links */
	const SSIDS = "(SELECT GROUP_CONCAT(DISTINCT l.wireless_ssid SEPARATOR ' ')
			FROM ifaces i JOIN links l ON l.id = i.link_id
			WHERE i.device_id = d.id AND l.wireless_ssid IS NOT NULL)";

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

	public function mixes()
	{
		return TRUE;
	}

	public function search(Search_Query $query)
	{
		if ($query->mixed())
		{
			return $this->by_words($query);
		}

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
					array(self::like($query->mac)), 'd.id', 'mac'
			);

			foreach ($rows as $row)
			{
				foreach (explode(',', (string) $row['matched']) as $mac)
				{
					$hex = strtolower(preg_replace('/[^0-9a-f]/i', '', $mac));

					if (!self::within_octets($hex, $query->mac))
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
						WHERE " . ($query->ip_whole ? 'ip.ip_address = ?' : 'ip.ip_address LIKE ?') . ")",
					array($query->ip_whole ? $query->ip : self::like_start($query->ip_start)),
					'd.id', 'ip'
			);

			foreach ($rows as $row)
			{
				foreach (explode(',', (string) $row['matched']) as $ip)
				{
					if ($query->ip_whole ? $ip !== $query->ip : strpos($ip, $query->ip_start) !== 0)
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
			$hits = array_merge($hits, $this->by_words($query));
		}
		else if (self::searches_comments($query))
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
	 * By every word of the query in the device's name, SSID, owner, address
	 * or comment; of a mixed query only among the devices its filter (an IP
	 * or a MAC address) finds, the hit then shows the address filtered by.
	 *
	 * @param Search_Query $query
	 * @return array
	 */
	private function by_words(Search_Query $query)
	{
		$params = array();
		$where = self::words_condition($query->words, array
		(
			'd.name', 'd.comment', 'm.name', 'u.name', 'u.surname',
			's.street', 'ap.street_number', 'tw.town', 'tw.quarter', self::SSIDS
		), $params);
		$matched = NULL;

		if ($query->mixed())
		{
			if ($query->ip !== NULL)
			{
				$where .= " AND d.id IN (SELECT i.device_id FROM ifaces i
						JOIN ip_addresses ip ON ip.iface_id = i.id
						WHERE " . ($query->ip_whole ? 'ip.ip_address = ?' : 'ip.ip_address LIKE ?') . ")";
				$params[] = $query->ip_whole ? $query->ip : self::like_start($query->ip_start);
				$matched = 'ip';
			}
			else if ($query->mac !== NULL)
			{
				$where .= " AND d.id IN (SELECT i.device_id FROM ifaces i
						WHERE REPLACE(REPLACE(REPLACE(LOWER(i.mac), ':', ''), '-', ''), '.', '') LIKE ?)";
				$params[] = self::like($query->mac);
				$matched = 'mac';
			}
			else
			{
				return array();
			}
		}

		$order = self::likely_first('d.name', $query, $params);
		$hits = array();

		foreach ($this->devices($where, $params, $order, $matched) as $row)
		{
			$owner = trim($row['member_name'] . ' ' . $row['user_name']);
			$address = self::address($row);

			list($tier, $field) = Search_Text::tier(
					$query->words,
					array('name' => $row['name']),
					array('ssid' => $row['ssid'], 'member' => $owner, 'address' => $address),
					array('comment' => $row['comment'])
			);

			if (!$tier)
			{
				continue;
			}

			if ($matched)
			{
				$value = $this->filtered($query, $matched, $row['matched']);

				if ($value === NULL)
				{
					continue;
				}

				$hits[] = $this->device_hit($row, $tier, $matched == 'ip' ? 'ip_address' : 'mac', $value);
				continue;
			}

			$values = array
			(
				'name' => $row['name'],
				'ssid' => $row['ssid'],
				'member' => self::owners($row),
				'address' => $address,
				'comment' => self::excerpt($row['comment'], $query->words),
			);

			$hits[] = $this->device_hit($row, $tier, $field, $values[$field]);
		}

		return $hits;
	}

	/**
	 * The address of the device a filter found it by.
	 *
	 * @param Search_Query $query
	 * @param string $matched ip or mac
	 * @param string $addresses The device's addresses, comma separated
	 * @return string|NULL NULL when none fits (a MAC across bytes)
	 */
	private function filtered(Search_Query $query, $matched, $addresses)
	{
		foreach (explode(',', (string) $addresses) as $address)
		{
			if ($matched == 'ip'
					? ($query->ip_whole ? $address === $query->ip : strpos($address, $query->ip_start) === 0)
					: self::within_octets(strtolower(preg_replace('/[^0-9a-f]/i', '', $address)), $query->mac))
			{
				return $address;
			}
		}

		return NULL;
	}

	/**
	 * The member owning the device and its user, when the user is not the
	 * member itself ("UnArt Slavičín (Jan Novák)").
	 *
	 * @param array $row
	 * @return string
	 */
	private static function owners($row)
	{
		$user = trim((string) $row['user_name']);

		if (!$row['member_name'] || $user === '' || $user === trim($row['member_name']))
		{
			return self::owner($row);
		}

		return $row['member_name'] . ' (' . $user . ')';
	}

	/**
	 * @param array $row
	 * @return string
	 */
	private static function owner($row)
	{
		return $row['member_name'] ? $row['member_name'] : (string) $row['user_name'];
	}

	/**
	 * Whether a part of a MAC address is in an address, starting at a byte
	 * ("50:3d" is not in "a5:03:d0").
	 *
	 * @param string $hex Hex digits of the address
	 * @param string $part Hex digits looked for
	 * @return boolean
	 */
	private static function within_octets($hex, $part)
	{
		for ($at = strpos($hex, $part); $at !== FALSE; $at = strpos($hex, $part, $at + 1))
		{
			if ($at % 2 == 0)
			{
				return TRUE;
			}
		}

		return FALSE;
	}

	/**
	 * Devices with their owner and the values of their interfaces the hit
	 * may show (matched).
	 *
	 * @param string $where
	 * @param array $params
	 * @param string $order
	 * @param string $matched mac or ip
	 * @return array
	 */
	private function devices($where, $params, $order = 'd.id', $matched = NULL)
	{
		$columns = array
		(
			'mac' => "(SELECT GROUP_CONCAT(i.mac) FROM ifaces i WHERE i.device_id = d.id AND i.mac IS NOT NULL)",
			'ip' => "(SELECT GROUP_CONCAT(ip.ip_address) FROM ifaces i
					JOIN ip_addresses ip ON ip.iface_id = i.id WHERE i.device_id = d.id)",
		);

		$sql = "
				SELECT d.id, d.name, d.comment,
					" . ($matched ? $columns[$matched] : 'NULL') . " AS matched,
					" . self::SSIDS . " AS ssid,
					m.name AS member_name, m.type AS member_type,
					CONCAT(u.name, ' ', u.surname) AS user_name,
					s.street, ap.street_number, tw.town, tw.quarter
				FROM devices d
				LEFT JOIN users u ON u.id = d.user_id
				LEFT JOIN members m ON m.id = u.member_id
				LEFT JOIN address_points ap ON ap.id = d.address_point_id
				LEFT JOIN streets s ON s.id = ap.street_id
				LEFT JOIN towns tw ON tw.id = ap.town_id
				WHERE $where
				ORDER BY $order";

		return $this->rows($sql, $params);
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
			'subtitle' => implode(' · ', array_filter(array(self::owner($row), self::address($row)), 'strlen')),
			'url' => 'devices/show/' . $row['id'],
		), $row['member_type'] == Member_Model::TYPE_FORMER);
	}

}
