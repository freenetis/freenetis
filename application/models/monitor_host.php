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
 * Monitored hosts
 * 
 * @package Model
 * 
 * @property integer $id
 * @property integer $device_id
 * @property Device_Model $device
 * @property integer $state
 * @property integer $state_changed
 * @property string $state_changed_date
 * @property string $last_attempt_date
 * @property string $last_notification_date
 */
class Monitor_host_Model extends ORM
{
	protected $belongs_to = array('device');
	
	/**
	 * State of host is unknown 
	 */
	const STATE_UNKNOWN = 0;
	
	/**
	 * State of host is up
	 */
	const STATE_UP = 1;
	
	/**
	 * State of host is down 
	 */
	const STATE_DOWN = 2;
	
	/**
	 * States which returns fping
	 * 
	 * @var array 
	 */
	private static $states = array
	(
		self::STATE_UP		=> 'alive',
		self::STATE_DOWN	=> 'unreachable'
	);
	
	/**
	 * Human format of states
	 * 
	 * @var array 
	 */
	private static $labels = array
	(
		self::STATE_UP		=> 'online',
		self::STATE_DOWN	=> 'offline',
		self::STATE_UNKNOWN	=> 'unknown'
	);
	
	/**
	 * Color format of states
	 * 
	 * @var array 
	 */
	private static $colors = array
	(
		self::STATE_UP		=> 'green',
		self::STATE_DOWN	=> 'red',
		self::STATE_UNKNOWN	=> 'red'
	);
	
	/**
	 * Return state as number from string format
	 * 
	 * @author Michal Kliment
	 * @param type $text
	 * @return type 
	 */
	public static function get_state($text)
	{
		if (($key = arr::search($text, self::$states)) !== FALSE)
			return $key;
		else
			return self::STATE_UNKNOWN;
	}
	
	/**
	 * Return state as label from number format
	 * 
	 * @author Michal Kliment
	 * @param type $state
	 * @return boolean 
	 */
	public static function get_label($state)
	{
		if (isset(self::$labels[$state]))
			return __(self::$labels[$state]);
		else
			return FALSE;
	}
	
	/**
	 * Return state as color from number format
	 * 
	 * @author Michal Kliment
	 * @param type $state
	 * @return boolean 
	 */
	public static function get_color($state)
	{
		if (isset(self::$colors[$state]))
			return __(self::$colors[$state]);
		else
			return FALSE;
	}
	
	/**
	 * Return all monitored hosts
	 * 
	 * @author Michal Kliment
	 * @param type $priority
	 * @param string $order_by
	 * @param type $filter_sql
	 * @return Mysql_result 
	 */
	public function get_all_monitored_hosts(
		 $order_by = NULL, $filter_sql = '')
	{
		$where = '';
		
		// filter
		if ($filter_sql != '')
			$where = ($where != '') ? $where.' AND '. $filter_sql : 'WHERE '.$filter_sql;
		
		// default order by host's ip address
		if (!$order_by)
			$order_by = 'INET_ATON(ip_address)';
		
		return $this->db->query("
			SELECT mh.*, SUBSTRING_INDEX(GROUP_CONCAT(ip_address ORDER BY service DESC), ',', 1) AS ip_address
			FROM
			(
			SELECT
				mh.*, d.name AS device_name,
				ip_address, ip.id AS ip_address_id, service,
				CONCAT(
						IF(
							ap.name IS NOT NULL AND ap.name <> '', CONCAT(ap.name,' ('), ''
						),
						IF(
							s.street IS NOT NULL, CONCAT(s.street, ' '), ''
						),
						IF(
							ap.street_number IS NOT NULL, CONCAT(ap.street_number,', '), ''
						),
						t.town,
						IF(
							t.quarter IS NOT NULL, CONCAT('-',t.quarter), ''
						),
						', ',
						t.zip_code,
						IF(
							ap.gps IS NOT NULL AND ap.gps <>'', CONCAT(', GPS ', X(ap.gps),'″N ',Y(ap.gps),'″E'), ''
						),
						IF(
							ap.name IS NOT NULL AND ap.name <> '', ')', ''
						)
				) AS address_point_name, ap.town_id,
				CONCAT(
					t.town,
					IF(
						t.quarter <> '', CONCAT('-',t.quarter), ''
					),
					', ',
					t.zip_code
				) AS town_name,town,street,d.type,
				IFNULL(tr.translated_term, et.value) AS type_name,
				u.member_id, m.name AS member_name,
				IF(state <> ?, IF(state <> ?, ?, ?), ?) AS state_name,
				0 AS host_id, d.address_point_id
			FROM devices d
			JOIN ifaces i ON i.device_id = d.id
			JOIN ip_addresses ip ON ip.iface_id = i.id
			JOIN monitor_hosts mh ON mh.device_id = d.id
			LEFT JOIN address_points ap ON d.address_point_id = ap.id
			LEFT JOIN towns t ON ap.town_id = t.id
			LEFT JOIN streets s ON ap.street_id = s.id
			LEFT JOIN enum_types et ON d.type = et.id
			LEFT JOIN translations tr ON et.value = tr.original_term AND lang = 'cs'
			LEFT JOIN users u ON d.user_id = u.id
			LEFT JOIN members m ON u.member_id = m.id
			) mh
			$where
			GROUP BY mh.device_id
			ORDER BY $order_by DESC
		", array(self::STATE_UNKNOWN, self::STATE_UP, __('Offline'), __('Online'), __('Unknown')));
	}
	
	/**
	 * Returns all hosts by given state to notification
	 * 
	 * @author Michal Kliment
	 * @param type $state
	 * @return type 
	 */
	public function get_all_hosts_by_state($state)
	{	
		$minimum_interval = Settings::get('monitoring_notification_minimum_down_host_time');
		
		return $this->db->query("
			SELECT * FROM
			(
				SELECT
					mh.*,
					d.name,
					d.name AS device_name,
					ip_address,
					CEIL(
						(
							UNIX_TIMESTAMP(last_attempt_date)
							- UNIX_TIMESTAMP(state_changed_date)
						)/60
					) AS state_changed_diff
				FROM monitor_hosts mh
				JOIN devices d ON mh.device_id = d.id
				JOIN ifaces i ON i.device_id = d.id
				JOIN
				(
					SELECT ip_address, ip.id AS ip_address_id,
					ip.iface_id
					FROM ip_addresses ip
					ORDER BY ip.service = 1 DESC
				) ip ON ip.iface_id = i.id
				WHERE state = ? 
				GROUP BY d.id
			) h
			WHERE last_notification_date > NOW() AND state_changed_diff > " . intval($minimum_interval) . "
			ORDER BY state_changed_diff
		", array($state));
	}

	/**
	 * Counts monitored hosts by their state
	 *
	 * @return array	state => count, every state present
	 */
	public function count_hosts_by_state()
	{
		$counts = array
		(
			self::STATE_UNKNOWN	=> 0,
			self::STATE_UP		=> 0,
			self::STATE_DOWN	=> 0
		);

		$rows = $this->db->query("
			SELECT state, COUNT(*) AS total
			FROM monitor_hosts
			GROUP BY state
		");

		foreach ($rows as $row)
		{
			$counts[$row->state] = (int) $row->total;
		}

		return $counts;
	}
	
	/**
	 * Adds hosts to monitoring
	 * 
	 * @author Michal Kliment
	 * @param type $ids
	 * @return type 
	 */
	public function insert_hosts($ids = array())
	{
		if (!is_array($ids) || !count($ids)){
			return;
		}
		
		$rows = array();
		foreach ($ids as $id)
		{
			// device IDs only, skip invalid values
			if (!is_numeric($id) || intval($id) <= 0)
			{
				continue;
			}

			$rows[] = '('.intval($id).', NOW(), NOW(), 0, 0)';
		}

		if (!count($rows))
		{
			return;
		}

		return $this->db->query("
			INSERT INTO monitor_hosts (device_id, state_changed_date, last_notification_date, state, state_changed) VALUES
			".implode(', ',$rows)
		);
	}
	
	/**
	 * Deletes given hosts by IDS from monitoring
	 * 
	 * @author Michal Kliment <kliment@freenetis.org>
	 * @param array $ids
	 * @param string $column
	 * @return MySQL_Result
	 */
	public function delete_hosts($ids = array(), $column = 'device_id')
	{
		if (!count($ids))
			return;
		
		if (!$this->has_column($column))
			$column = 'device_id';
		
		return $this->db->query("
			DELETE FROM monitor_hosts
			WHERE ".$this->db->escape_column($column)." IN
			(
				".implode(', ', array_map('intval', $ids))."
			)
		");
	}
	
	/**
	 * Function updates host in monitoring_host table
	 * 
	 * @param array $host_ips
	 * @param type $state
	 * @return type
	 * 
	 * @author Filip Miskarik
	 */
	public function update_hosts($host_ips, $state)
	{
		// invalid data
		if (!is_array($host_ips) || !count($host_ips))
			return FALSE;

		// host is down
		if ($state != self::STATE_UP)
		{
			$interval = Settings::get('monitoring_notification_down_host_interval');
		}
		else
		{
			$interval = Settings::get('monitoring_notification_up_host_interval');
		}
		
		return $this->db->query("
			UPDATE monitor_hosts mh 
				JOIN devices d ON d.id = mh.device_id 
				JOIN ifaces i ON i.device_id = d.id 
				JOIN ip_addresses ip ON ip.iface_id = i.id 
			SET 
				mh.state = ?, 
				mh.state_changed = ( mh.state != ? ), 
				mh.state_changed_date = IF( mh.state != ?, CURRENT_TIMESTAMP, mh.state_changed_date ),
				mh.last_attempt_date = CURRENT_TIMESTAMP,
				mh.last_notification_date = IF(state <> ?, NOW() + INTERVAL ".intval($interval)." MINUTE, last_notification_date)
			WHERE 
				ip.ip_address IN ('" . implode("','", $host_ips) . "')

		", $state, $state, $state, $state);
	}
	
	/**
	 * Function selecting host from monitor host table
	 * 
	 * @param type $device_id
	 * @return type
	 * 
	 * @author Filip Miskarik
	 */
	public function get_host($device_id)
	{
		return $this->db->query("
			SELECT *
			FROM monitor_hosts mh
			WHERE mh.device_id = ?
		", array($device_id))->current();
	}
}
