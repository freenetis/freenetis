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
	 * Gets all speed classes
	 * 
	 * @return Mysql_Result
	 */
	public function get_all_speed_classes()
	{
		return $this->db->query("
			SELECT
				sc.*
			FROM speed_classes sc
			GROUP BY sc.id
		");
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

