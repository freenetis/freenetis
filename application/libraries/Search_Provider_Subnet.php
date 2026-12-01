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
 * Subnets: written as address/prefix, the subnet a whole IP address belongs
 * to, subnets whose address starts with a part of an IP address, and the
 * words of their name.
 *
 * @author Jakub Juračka
 */
class Search_Provider_Subnet extends Search_Provider
{
	public function type()
	{
		return 'subnet';
	}

	public function weight()
	{
		return 5;
	}

	public function access()
	{
		return array('Subnets_Controller', 'subnet');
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
			return $this->mixed($query);
		}

		$hits = array();

		if ($query->cidr !== NULL)
		{
			foreach ($this->subnets(self::CIDR . ' = ?', array($query->cidr)) as $row)
			{
				$hits[] = $this->subnet_hit($row, Search_Text::TIER_IDENTIFIER, 'network', $row['cidr']);
			}
		}
		else if ($query->ip !== NULL && $query->ip_whole)
		{
			$rows = $this->subnets(
					'INET_ATON(?) & INET_ATON(s.netmask) = INET_ATON(s.network_address)',
					array($query->ip), 'INET_ATON(s.netmask) DESC'
			);

			foreach ($rows as $row)
			{
				$hits[] = $this->subnet_hit($row, Search_Text::TIER_PRIMARY, 'network', $row['cidr']);
			}
		}
		else if ($query->ip !== NULL)
		{
			foreach ($this->subnets('s.network_address LIKE ?', array(self::like_start($query->ip_start))) as $row)
			{
				$hits[] = $this->subnet_hit($row, Search_Text::TIER_PARTIAL, 'network', $row['cidr']);
			}
		}

		if ($query->text_search && count($query->words))
		{
			$params = array();
			$where = self::words_condition($query->words, array('s.name'), $params);
			$order = self::likely_first('s.name', $query, $params);

			foreach ($this->subnets($where, $params, $order) as $row)
			{
				list($tier, $field) = Search_Text::tier($query->words, array('name' => $row['name']));

				if ($tier)
				{
					$hits[] = $this->subnet_hit($row, $tier, $field, $row['name']);
				}
			}
		}

		return $hits;
	}

	/**
	 * Of a mixed query: the subnets its IP address or subnet finds whose
	 * name has every word.
	 *
	 * @param Search_Query $query
	 * @return array
	 */
	private function mixed(Search_Query $query)
	{
		$params = array();
		$where = self::words_condition($query->words, array('s.name'), $params);

		if ($query->cidr !== NULL)
		{
			$where .= ' AND ' . self::CIDR . ' = ?';
			$params[] = $query->cidr;
		}
		else if ($query->ip !== NULL && $query->ip_whole)
		{
			$where .= ' AND INET_ATON(?) & INET_ATON(s.netmask) = INET_ATON(s.network_address)';
			$params[] = $query->ip;
		}
		else if ($query->ip !== NULL)
		{
			$where .= ' AND s.network_address LIKE ?';
			$params[] = self::like_start($query->ip_start);
		}
		else
		{
			return array();
		}

		$order = self::likely_first('s.name', $query, $params);
		$hits = array();

		foreach ($this->subnets($where, $params, $order) as $row)
		{
			list($tier) = Search_Text::tier($query->words, array('name' => $row['name']));

			if ($tier)
			{
				$hits[] = $this->subnet_hit($row, $tier, 'network', $row['cidr']);
			}
		}

		return $hits;
	}

	/** The subnet written as address/prefix */
	const CIDR = "CONCAT(s.network_address, '/', 32 - LOG2((~INET_ATON(s.netmask) & 0xffffffff) + 1))";

	/**
	 * @param string $where
	 * @param array $params
	 * @param string $order
	 * @return array
	 */
	private function subnets($where, $params, $order = 'INET_ATON(s.network_address)')
	{
		$sql = "
				SELECT s.id, s.name, " . self::CIDR . " AS cidr
				FROM subnets s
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
	private function subnet_hit($row, $tier, $field, $value)
	{
		return $this->hit($row['id'], $tier, $field, $value, array
		(
			'title' => $row['name'],
			'subtitle' => $row['cidr'],
			'url' => 'subnets/show/' . $row['id'],
		));
	}

}
