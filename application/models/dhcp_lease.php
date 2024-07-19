<?php defined('SYSPATH') or die('No direct script access.');
/*
 * This file is part of open source system FreenetIS
 * and it is release under GPLv3 licence.
 * 
 * More info about licence can be found:
 * http://www.gnu.org/licenses/gpl-3.0.html
 * 
 * More info about project can be found:
 * http://www.freenetis.org/
 * 
 */

/**
 * DHCP lease contains information from DHCP servers.
 * 
 * @package Model
 * 
 */
class Dhcp_lease_Model extends ORM
{	
	protected $belongs_to = array
	(
		'device'
	);
	
	/**
	 * Gets all DHCP leases
	 * 
	 * @param array $params
	 * @param integer $user_id
	 * @return Mysql_Result
	 */
	public function get_all_dhcp_leases(
		$limit_from = NULL,
		$limit_results = NULL,
		$order_by = NULL,
		$order_by_direction = NULL,
		$filter_sql = ''
	)
	{
		$where = '';
		$order = '';
		$limit = '';

		if ($filter_sql != '')
			$where = "WHERE $filter_sql";
		
		if ($order_by && $order_by_direction)
		{
			if ($order_by == 'ip_address')
				$order = "ORDER BY INET_ATON(" . $this->db->escape_column($order_by) . ") $order_by_direction";
			else
				$order = "ORDER BY " . $this->db->escape_column($order_by) . " $order_by_direction";
		}

		if (!is_null($limit_from) && !is_null($limit_results))
		{
			$limit = "LIMIT $limit_from, $limit_results";
		}

		return $this->db->query("
			SELECT *
			FROM
			(
				SELECT
					dl.id,
					dl.device_id AS dhcp_server_id,
					d.name AS dhcp_server_name,
					dl.ip_address,
					dl.mac_address,
					dl.hostname,
					dl.start,
					dl.end,
					dl.count,
					IFNULL(i.device_id, oi.device_id) AS device_id,
					IFNULL(cd.name, '') AS device_name,
					IFNULL(u.member_id, ip.member_id) AS member_id,
					IFNULL(IFNULL(m.name, mip.name), '') AS member_name,
					s.id AS subnet_id,
					s.name AS subnet_name
				FROM dhcp_leases dl
				JOIN devices d ON dl.device_id = d.id
				LEFT JOIN subnets s ON INET_ATON(s.netmask) & INET_ATON(dl.ip_address) = INET_ATON(s.network_address)
				LEFT JOIN ip_addresses ip ON ip.ip_address = dl.ip_address
				LEFT JOIN ifaces oi ON oi.mac = dl.mac_address
				LEFT JOIN ifaces i ON ip.iface_id = i.id
				LEFT JOIN devices cd ON IFNULL(i.device_id, oi.device_id) = cd.id
				LEFT JOIN users u ON cd.user_id = u.id
				LEFT JOIN members m ON u.member_id = m.id
				LEFT JOIN members mip ON ip.member_id = mip.id
				GROUP BY dl.id
			) dl
			$where
			$order
			$limit
		");
	}
	
	/**
	 * Count of all devices
	 * @param array $filter_values
	 * @return integer
	 */
	public function count_all_dhcp_leases($filter_sql = '')
	{
		return $this
			->get_all_dhcp_leases(NULL, NULL, NULL, NULL, $filter_sql)
			->count();
	}

	/**
	 * Returns subnet which belongs to lease
	 * 
	 * @author Michal Kliment
	 */
	public function get_subnet()
	{
		return ORM::factory('subnet')
			->get_subnet_of_ip_address($this->ip_address);
	}

	/**
	 * Returns member which belongs to lease (by IP address or by MAC)
	 * 
	 * @author Michal Kliment
	 */
	public function get_member()
	{
		$ip_address = ORM::factory('ip_address')
			->where('ip_address', $this->ip_address)
			->find();

		if ($ip_address->id)
		{
			if ($ip_address->iface_id)
				return $ip_address->iface->device->user->member;
			else
				return $ip_address->member;
		}
		
		$iface = ORM::factory('iface')
			->where('mac', $this->mac_address)
			->find();

		if ($iface->id)
			return $iface->device->user->member;
		else
			return FALSE;
	}

	/**
	 * Returns device which belongs to lease (by IP address or by MAC)
	 * 
	 * @author Michal Kliment
	 */
	public function get_device()
	{
		$ip_address = ORM::factory('ip_address')
			->where('ip_address', $this->ip_address)
			->find();

		if ($ip_address->id && $ip_address->iface_id)
			return $ip_address->iface->device;
		
		$iface = ORM::factory('iface')
			->where('mac', $this->mac_address)
			->find();

		if ($iface->id)
			return $iface->device;
		else
			return FALSE;
	}

	/**
	 * Returns select list of all DHCP servers
	 * 
	 * @author Michal Kliment
	 */
	public function dhcp_servers_select_list()
	{
		$dhcp_servers = $this->select_list('device_id', 'device_id');

		if (count($dhcp_servers))
		{
			return ORM::factory('device')
				->in('id', $dhcp_servers)
				->select_list();
		}
		else
			return array();
	}

	/**
	* Update leases
	* First truncate table and than insert new leases
	*
	* @author Michal Kliment
	* @return int|bool
	*/
	public function update_leases($leases)
	{
		$count = 0;

		try
		{
			$this->transaction_start();
			$this->delete_all();

			foreach ($leases as $lease)
			{
				$this->db->insert("dhcp_leases", $lease);
				$count += 1;
			}

			$this->transaction_commit();
			return $count;
		}
		catch (Exception $e)
		{
			$this->transaction_rollback();
			return FALSE;
		}
	}
}
