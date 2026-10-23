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
 * Speed class defines member download and upload ceil and rate speeds for QoS.
 * 
 * @author Ondrej Fibich
 * @package Model
 *
 * @property integer $id
 * @property string $name
 * @property integer $d_ceil
 * @property integer $d_rate
 * @property integer $u_ceil
 * @property integer $u_rate
 * @property boolean $regular_member_default
 * @property boolean $applicant_default
 * @property Member_Model $member
 */
class Speed_class_Model extends ORM
{
	protected $has_many = array('members');
	
	/**
	 * Returns object as string
	 * 
	 * @author Michal Kliment
	 * @return string
	 */
	public function __toString()
	{
		return $this->id ? (string) $this->name : '';
	}
	
	/**
	 * Gets all speed classes
	 * 
	 * !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
	 * This method does not have protection
	 * for SQL injections, security should be made at controller site using
	 * Filter_form class.
	 * !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
	 * 
	 * @param integer $limit_from
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $filter_sql
	 * @return Mysql_Result
	 */
	public function get_all_speed_classes(
			$limit_from = 0, $limit_results = 50, $order_by = 'id',
			$order_by_direction = 'ASC', $filter_sql = '')
	{
		$where = '';
		
		// filter
		if ($filter_sql != '')
		{
			$where = "WHERE $filter_sql";
		}
		
		// order by check
		if ($order_by == 'ceil' || $order_by == 'rate')
		{
			$order_by = 'd_' . $order_by;
		}
		else if ($order_by != 'ip_addresses_count' && !$this->has_column($order_by))
		{
			$order_by = 'id';
		}
		
		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}
		
		return $this->db->query("
			SELECT * FROM
			(
				SELECT sc.*, IFNULL(ip.ip_addresses_count, 0) AS ip_addresses_count
				FROM speed_classes sc
				LEFT JOIN
				(
					SELECT speed_class_id, COUNT(*) AS ip_addresses_count
					FROM ip_addresses
					WHERE speed_class_id IS NOT NULL
					GROUP BY speed_class_id
				) ip ON ip.speed_class_id = sc.id
			) sc
			$where
			ORDER BY " . $this->db->escape_column($order_by) . " $order_by_direction
			LIMIT " . intval($limit_from) . ", " . intval($limit_results) . "
		");
	}
	
	/**
	 * Counts all speed classes
	 * 
	 * @param string $filter_sql
	 * @return integer
	 */
	public function count_all_speed_classes($filter_sql = '')
	{
		$where = '';
		
		// filter
		if ($filter_sql != '')
		{
			$where = "WHERE $filter_sql";
		}
		
		return $this->db->query("
			SELECT COUNT(*) AS total FROM
			(
				SELECT sc.*, IFNULL(ip.ip_addresses_count, 0) AS ip_addresses_count
				FROM speed_classes sc
				LEFT JOIN
				(
					SELECT speed_class_id, COUNT(*) AS ip_addresses_count
					FROM ip_addresses
					WHERE speed_class_id IS NOT NULL
					GROUP BY speed_class_id
				) ip ON ip.speed_class_id = sc.id
			) sc
			$where
		")->current()->total;
	}
	
	/**
	 * Gets IP addresses of speed class (with their subnets, devices and members)
	 * 
	 * !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
	 * This method does not have protection
	 * for SQL injections, security should be made at controller site using
	 * Filter_form class.
	 * !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
	 * 
	 * @param integer $speed_class_id
	 * @param integer $limit_from
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $filter_sql
	 * @return Mysql_Result
	 */
	public function get_ip_addresses_of_speed_class(
			$speed_class_id, $limit_from = 0, $limit_results = 50,
			$order_by = 'ip_address', $order_by_direction = 'ASC',
			$filter_sql = '')
	{
		$where = '';
		
		// filter
		if ($filter_sql != '')
		{
			$where = "WHERE $filter_sql";
		}
		
		// order by check
		$order_by_columns = array
		(
			'id', 'ip_address', 'subnet_name', 'device_name', 'member_name'
		);
		
		if (!in_array($order_by, $order_by_columns))
		{
			$order_by = 'ip_address';
		}
		
		if ($order_by == 'ip_address')
		{
			$order_by = 'INET_ATON(ip.ip_address)';
		}
		else
		{
			$order_by = $this->db->escape_column($order_by);
		}
		
		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}
		
		return $this->db->query("
			SELECT * FROM
			(
				" . $this->get_ip_addresses_of_speed_class_sql($speed_class_id) . "
			) ip
			$where
			ORDER BY $order_by $order_by_direction
			LIMIT " . intval($limit_from) . ", " . intval($limit_results) . "
		");
	}
	
	/**
	 * Counts IP addresses of speed class
	 * 
	 * @param integer $speed_class_id
	 * @param string $filter_sql
	 * @return integer
	 */
	public function count_ip_addresses_of_speed_class(
			$speed_class_id, $filter_sql = '')
	{
		$where = '';
		
		// filter
		if ($filter_sql != '')
		{
			$where = "WHERE $filter_sql";
		}
		
		return $this->db->query("
			SELECT COUNT(*) AS total FROM
			(
				" . $this->get_ip_addresses_of_speed_class_sql($speed_class_id) . "
			) ip
			$where
		")->current()->total;
	}
	
	/**
	 * Returns SQL query of IP addresses of speed class (both IP addresses
	 * of devices and IP addresses of members)
	 * 
	 * @param integer $speed_class_id
	 * @return string
	 */
	private function get_ip_addresses_of_speed_class_sql($speed_class_id)
	{
		return "
				SELECT
					ip.id, ip.id AS ip_address_id, ip.ip_address,
					ip.subnet_id, s.name AS subnet_name,
					d.id AS device_id, d.name AS device_name,
					m.id AS member_id, m.name AS member_name
				FROM ip_addresses ip
				LEFT JOIN subnets s ON s.id = ip.subnet_id
				LEFT JOIN ifaces i ON i.id = ip.iface_id
				LEFT JOIN devices d ON d.id = i.device_id
				LEFT JOIN users u ON u.id = d.user_id
				LEFT JOIN members m ON m.id = IFNULL(u.member_id, ip.member_id)
				WHERE ip.speed_class_id = " . intval($speed_class_id) . "
		";
	}
	
	/**
	 * Get IP addresses and users logins of a the given speed class
	 * 
	 * @param integer $class_id
	 * @param boolean $no_association Display devices of the association?
	 * @return Mysql_Result
	 */
	public function get_ip_addresses_to_class($class_id, $no_association = TRUE)
	{
		$assoc = '';
		
		if ($no_association)
		{
			$assoc = ' AND m.id <> ' . Member_Model::ASSOCIATION;
		}
		
		return $this->db->query("
			SELECT m.id AS member_id, ip.ip_address, u.login AS user_login
			FROM members m
			JOIN users u ON u.member_id = m.id
			LEFT JOIN devices d ON d.user_id = u.id
			LEFT JOIN ifaces i ON i.device_id = d.id
			JOIN ip_addresses ip ON ip.iface_id = i.id OR ip.member_id = m.id
			WHERE ip.speed_class_id = ? $assoc
			GROUP BY ip.ip_address
			ORDER BY m.id, ip.id
		", $class_id);
	}

	/**
	 * Returns all speed classes grouped to speed groups
	 * 
	 * @author Michal Kliment
	 * @return Mysql_Result
	 */
	public function get_grouped_speed_classes()
	{
		$result = $this->db->query("
			SELECT
				IFNULL(ip.speed_group_id, s.speed_group_id) AS speed_group_id,
				ip.member_id,
				m.name AS member_name,
				ip.speed_class_id,
				sc.name AS speed_class_name,
				sc.d_ceil,
				sc.u_ceil,
				sc.d_rate,
				sc.u_rate,
				GROUP_CONCAT(
					ip.ip_address
					ORDER BY INET_ATON(ip.ip_address)
				) AS ip_addresses
			FROM
			(
				SELECT
					ip.ip_address,
					u.member_id,
					ip.subnet_id,
					ip.speed_class_id,
					ip.speed_group_id
				FROM ip_addresses ip
				JOIN ifaces i ON ip.iface_id = i.id
				JOIN devices d ON i.device_id = d.id
				JOIN users u ON d.user_id = u.id
				WHERE ip.speed_class_id IS NOT NULL
				UNION
				SELECT
					ip.ip_address,
					ip.member_id,
					ip.subnet_id,
					ip.speed_class_id,
					ip.speed_group_id
				FROM ip_addresses ip
				WHERE
					ip.speed_class_id IS NOT NULL AND
					ip.member_id IS NOT NULL
			) ip
			JOIN subnets s ON ip.subnet_id = s.id
			JOIN members m ON ip.member_id = m.id
			JOIN speed_classes sc ON ip.speed_class_id = sc.id
			WHERE IFNULL(ip.speed_group_id, s.speed_group_id) IS NOT NULL
			GROUP BY IFNULL(ip.speed_group_id, s.speed_group_id), ip.member_id, ip.speed_class_id
			ORDER BY IFNULL(ip.speed_group_id, s.speed_group_id), sc.d_ceil DESC
		");

		$speed_classes = array();

		foreach ($result as $speed_class)
		{
			if (!array_key_exists($speed_class->speed_group_id, $speed_classes))
				$speed_classes[$speed_class->speed_group_id] = array();

			$speed_classes[$speed_class->speed_group_id][] = $speed_class;
		}

		return $speed_classes;
	}
}

