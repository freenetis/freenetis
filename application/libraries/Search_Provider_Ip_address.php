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
 * IP addresses: a whole address is its own record, to be opened. A part of
 * an address finds the devices that have it (Search_Provider_Device) and
 * the IP addresses only when the search is limited to them (@i 10.143.1).
 *
 * @author Jakub Juračka
 */
class Search_Provider_Ip_address extends Search_Provider
{
	public function type()
	{
		return 'ip_address';
	}

	public function weight()
	{
		return 5;
	}

	public function access()
	{
		return array('Ip_addresses_Controller', 'ip_address');
	}

	public function enabled()
	{
		return (bool) Settings::get('networks_enabled');
	}

	public function search(Search_Query $query)
	{
		if ($query->ip === NULL || (!$query->ip_whole && !$query->only('ip_address')))
		{
			return array();
		}

		$rows = $this->rows("
				SELECT ip.id, ip.ip_address, d.name AS device_name,
					IFNULL(m.name, im.name) AS member_name,
					IFNULL(m.type, im.type) AS member_type
				FROM ip_addresses ip
				LEFT JOIN ifaces i ON i.id = ip.iface_id
				LEFT JOIN devices d ON d.id = i.device_id
				LEFT JOIN users u ON u.id = d.user_id
				LEFT JOIN members m ON m.id = u.member_id
				LEFT JOIN members im ON im.id = ip.member_id
				WHERE " . ($query->ip_whole ? 'ip.ip_address = ?' : 'ip.ip_address LIKE ?') . "
				ORDER BY INET_ATON(ip.ip_address)",
				array($query->ip_whole ? $query->ip : self::like_start($query->ip_start)));

		$hits = array();

		foreach ($rows as $row)
		{
			if ($query->ip_whole ? $row['ip_address'] !== $query->ip
					: strpos($row['ip_address'], $query->ip_start) !== 0)
			{
				continue;
			}

			$hits[] = $this->hit($row['id'],
					$row['ip_address'] === $query->ip ? Search_Text::TIER_IDENTIFIER : Search_Text::TIER_PARTIAL,
					'ip_address', $row['ip_address'], array
			(
				'title' => $row['ip_address'],
				'subtitle' => implode(' · ', array_filter(array
				(
					(string) $row['device_name'],
					(string) $row['member_name'],
				), 'strlen')),
				'url' => 'ip_addresses/show/' . $row['id'],
			), $row['member_type'] == Member_Model::TYPE_FORMER);
		}

		return $hits;
	}

}
