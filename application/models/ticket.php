<?php

defined('SYSPATH') or die('No direct script access.');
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
 * Ticket model. 
 * 
 * @author Jakub Juračka
 * 
 * @package Model
 * 
 * @property integer $id
 * @property integer $remote_identifier
 * @property integer $user_id
 * @property integer $member_id
 * @property integer $address_point_id
 * @property integer $email_queue_id
 * @property integer $type
 * @property string $title
 * @property string $name
 * @property string $email
 * @property string $phone
 * @property string $comment
 * @property float $duration
 * @property integer $state
 * @property integer $priority
 * @property string $planned_date_start
 * @property string $planned_date_end
 * @property string $agreed_date
 * @property string $done_date
 * @property string $auto_close_date
 * @property string $create_date
 * @property Address_point_Model $address_point
 * @property Member_Model $member
 * @property Email_queue_Model $email
 * @property User_Model $user
 * @property Job_report_Model[] $job_reports
 * @property Job_Model[] $jobs
 */
class Ticket_Model extends ORM
{

	/** Ticket state: NEW */
	const STATE_NEW = 1;

	/** Ticket state: PLANNED */
	const STATE_PLANNED = 2;

	/** Ticket state: IN PROGRESS */
	const STATE_IN_PROGRESS = 3;
	
	/** Ticket state: DONE */
	const STATE_DONE = 4;
	
	/** Ticket state: FOR INVOICING */
	const STATE_FOR_INVOICING = 5;
	
	/** Ticket state: AGREED */
	const STATE_AGREED = 6;
	
	/** Ticket state: MAKE A CONCTRACT */
	const STATE_MAKE_CONTRACT = 7;

	/** Ticket state: WAITING - waiting for interaction of another people*/
	const STATE_WAITING = 8;


	/** Ticket priority low */
	const PRIORITY_LOW = 1;

	/** Ticket priority medium */
	const PRIORITY_MEDIUM = 2;

	/** Ticket priority high */
	const PRIORITY_HIGH = 3;

	
	
	private static $enum_states = array
	(
		self::STATE_NEW => 'New',
		self::STATE_PLANNED => 'Planned',
		self::STATE_AGREED => 'Agreed',
		self::STATE_IN_PROGRESS => 'In progress',
		self::STATE_WAITING => 'Waiting',
		self::STATE_DONE => 'Done',
		self::STATE_FOR_INVOICING => 'For invoicing',
		self::STATE_MAKE_CONTRACT => 'Make contract'
	);

	public static $ticket_colors = array
	(
		self::STATE_NEW => '#000',
		self::STATE_PLANNED => '#005cf0',
		self::STATE_AGREED => '#7f00ba',
		self::STATE_IN_PROGRESS => '#f00',
		self::STATE_WAITING => '#c77716',
		self::STATE_DONE => '#009c29',
		self::STATE_FOR_INVOICING => '#9c0278',
		self::STATE_MAKE_CONTRACT => '#9c0278'
	);

	private static $enum_priorities = array
	(
		self::PRIORITY_LOW => 'Low',
		self::PRIORITY_MEDIUM => 'Medium priority',
		self::PRIORITY_HIGH => 'High'
	);
	
	private static $enum_attributes = array
	(
		'member_id'			=> 'Member',
		'address_point_id'	=> 'Address point',
		'type_id'			=> 'Type',
		'type'				=> 'Type',
		'title'				=> 'Subject',
		'name'				=> 'Name',
		'phone'				=> 'Phone',
		'email'				=> 'Email',
		'comment'			=> 'Comment',
		'duration'			=> 'Duration',
		'state'				=> 'State',
		'priority'			=> 'Priority',
		'planned_date_start'		=> 'Planned from',
		'planned_date_end'	=> 'Planned to',
		'done_date'			=> 'Date of completion',
		'agreed_date'		=> 'Agreed on',
		'upper_limit_date'	=> 'Finish by',
		'create_date'		=> 'Created',
		'added_comment'		=> 'Added comment',
		'auto_close_date'	=> 'Auto-close'
	);
	
	private static $attributes_callbacks = array
	(
		'type' => 'Ticket_Model::get_ticket_type',
		'state' => 'Ticket_Model::get_ticket_state',
		'priority' => 'Ticket_Model::get_ticket_priority',
		'member_id'	=> 'Ticket_Model::callback_member',
		'address_point_id'	=> 'Ticket_Model::callback_address_point'
	);
	
	protected $has_many = array
	(
		'users', 'job_reports', 'jobs'
	);
	
	protected $belongs_to = array
	(
		'user', 
		'address_point', 
		'email_queue',
		'member',
		'files'
	);
	
	protected $has_and_belongs_to_many = array
	(
		'tickets_users' => 'users',
		'tickets_files' => 'files'
	);

	/**
	 * Prepare data for JSON parser - the default ORM jsonSerialize() only
	 * exposes this model's own columns, so the relations (and the
	 * computed type label, matching callback::ticket_type_field()) the new
	 * frontend's work_reports/show page needs for a ticket-backed report are
	 * added explicitly here.
	 *
	 * @return array
	 */
	public function jsonSerialize() : mixed
	{
		$enum_model = new Enum_type_Model();

		return $this->as_array() + [
			'member' => $this->member,
			'address_point' => $this->address_point,
			'type_value' => $this->type ? $enum_model->get_value($this->type) : NULL,
		];
	}

	/**
	 * Checks ticket type validity
	 * 
	 * @param int $type
	 * 
	 * @return bool
	 */
	public static function is_valid_type($type)
	{
		$enum_type_model = new Enum_type_Model();

		$types = $enum_type_model->get_values(Enum_type_Model::TICKET_TYPE_ID);

		return array_key_exists($type, $types);
	}

	/**
	 * Checks ticket state validity
	 * 
	 * @param int $state
	 * 
	 * @return bool
	 */
	public static function is_valid_state($state)
	{
		return array_key_exists($state, self::$enum_states);
	}

	/**
	 * Returns default auto-close date for WAITING state
	 * 
	 * @return string - Date
	 */
	public static function get_default_waiting_end_date()
	{
		$days = Settings::get('default_ticket_waiting_days');
		$days = $days && $days > 0 ? $days : 14;
		return date('Y-m-d', strtotime("+$days days"));
	}

	/**
	 * Gets all ARO_GROUPS with access to ticket_system
	 */
	public function get_all_aros_with_access()
	{
		$data = $this->db->query(
			'SELECT ag.id, ag.name
			FROM axo ax
			JOIN axo_map am ON am.value = ax.value
			JOIN aro_groups_map agm ON agm.acl_id = am.acl_id
			JOIN aro_groups ag ON ag.id = agm.group_id
			WHERE ax.value LIKE "ticket"'
		);

		// Default add administrators
		$result = array
		(
			Aro_group_Model::ADMINS => "Admins"
		);

		foreach($data as $row)
		{
			$result[$row->id] = $row->name;
		}

		return $result;
	}

	/**
	 * Returns calendar tickets
	 * 
	 * @return Mysql_Result
	 */
	public function get_calendar_events($from = NULL, $to = NULL)
	{
		$where = '';

		if($from)
		{
			$where .= "WHERE (agreed_date >= '" . date('Y-m-d H:i', strtotime($from)) . "'"; 
			if($to)
			{
				$where .= "AND agreed_date <= '" . date('Y-m-d H:i', strtotime($to)) . "'"; 
			}
			$where .= ") OR (done_date >= '" . date('Y-m-d H:i', strtotime($from)) . "'"; 
			if($to)
			{
				$where .= "AND done_date <= '" . date('Y-m-d H:i', strtotime($to)) . "'"; 
			}
			$where .= ')';
		}

		return $this->db->query('
			SELECT t.*
			FROM tickets t
			' . $where);
	}

	/**
	 * Returns last update datetime
	 * 
	 * @return Mysql_Result|null
	 */
	public function get_last_update_info()
	{
		if(!$this->id)
		{
			return null;
		}

		return $this->db->query('SELECT *
			FROM 
			(
				SELECT t.id, t.create_date, CONCAT(u.name, " ", u.surname) as username
				FROM tickets t
				JOIN users u ON u.id = t.user_id 
				WHERE t.id = ?
			
				UNION 
			
				SELECT tc.id, tc.create_date, CONCAT(u.name, " ", u.surname) as username
				FROM tickets_changes tc
				JOIN users u ON u.id = tc.user_id 
				WHERE ticket_id = ?
			) as ticket
			ORDER BY create_date DESC
			LIMIT 1;', array($this->id, $this->id))->current();
	}

	/**
	 * Returns next APPROVED ticket for given technician
	 * 
	 * @param int $tech_id
	 * 
	 * @author Jakub Juracka
	 */
	public function get_following_technician_ticket($tech_id)
	{
		$res = $this->db->query('
			SELECT t.id
			FROM tickets t
			JOIN tickets_users tu ON tu.ticket_id = t.id AND tu.user_id = ?
			WHERE t.state = ? AND t.agreed_date >= ?
			LIMIT 1
		', array
		(
			$tech_id,
			Ticket_Model::STATE_AGREED,
			date('Y-m-d H:i:s')
		))->current();

		if($res)
			$id = $res->id;
		else
			$id = null;
		
		return new Ticket_Model($id);
	}

	/**
	 * Returns active approved ticket for given technician
	 * 
	 * @param int $tech_id
	 * 
	 * @author Jakub Juracka
	 */
	public function get_active_technician_ticket($tech_id)
	{
		$res = $this->db->query('
			SELECT t.id
			FROM tickets t
			JOIN tickets_users tu ON tu.ticket_id = t.id AND tu.user_id = ?
			WHERE t.state = ? AND t.agreed_date <= ? AND t.agreed_date >= ?
			LIMIT 1
		', array
		(
			$tech_id,
			Ticket_Model::STATE_AGREED,
			date('Y-m-d H:i:s'),
			date('Y-m-d H:i:s', strtotime("-1 week")),
		))->current();

		if($res)
			$id = $res->id;
		else
			$id = null;
		
		return new Ticket_Model($id);
	}

	/**
	 * Returns number of approved tickets for given technician in current day
	 * 
	 * @param int $tech_id
	 * 
	 * @author Jakub Juracka
	 */
	public function get_number_of_approved_tickets($tech_id)
	{
		return $this->db->query('
			SELECT COUNT(t.id) as count
			FROM tickets t
			JOIN tickets_users tu ON tu.ticket_id = t.id AND tu.user_id = ?
			WHERE t.state = ? AND t.agreed_date >= ? AND t.agreed_date <= ?
			LIMIT 1
		', array
		(
			$tech_id,
			Ticket_Model::STATE_AGREED,
			date('Y-m-d 00:00:00'),
			date('Y-m-d 23:59:59')
		))->current()->count;
	}

	/**
	 * Returns tickets for given interval
	 * 
	 * @param int $from - Timestamp
	 * @param int $to - Timestamp
	 * @param $state - Optionally can be specified ticket state
	 * @param string $techs
	 * 
	 * @return Mysql_result
	 */
	public function get_tickets_in_interval($from, $to, $state = NULL, $techs = NULL, $types = NULL)
	{
		$stateVal = ' t.state = ' . $state;
		$techsVal = "1";
		$typesVal = '1';
		$params = [];

		$from = date('Y-m-d H:i:s', (int) $from);
		$to = date('Y-m-d H:i:s', (int) $to);

		if($techs || text::trim($techs) != '')
		{
			$techsVal = " tu.user_id IN ($techs) ";
		}

		if($types || text::trim($types) != '')
		{
			$typesVal = " t.type IN ($types) ";
		}

		if($state === self::STATE_PLANNED)
		{
			$stateVal .= " AND ((? BETWEEN t.planned_date_start AND t.planned_date_end) OR (? BETWEEN t.planned_date_start AND t.planned_date_end))";
		}
		else if($state === self::STATE_AGREED)
		{
			$stateVal .= " AND (t.agreed_date BETWEEN ? AND ?)";
		}
		else
		{
			if(!$state)
				$stateVal = 'state != 0';

			$stateVal .= " AND ((t.agreed_date BETWEEN ? AND ?) OR (t.done_date BETWEEN ? AND ?) OR (? BETWEEN t.planned_date_start AND t.planned_date_end) OR (? BETWEEN t.planned_date_start AND t.planned_date_end))";
			$params[] = $from;
			$params[] = $to;
			$params[] = $from;
			$params[] = $to;
		}

		$params[] = $from;
		$params[] = $to;

		return $this->db->query("
			SELECT DISTINCT t.*
			FROM tickets t
			LEFT JOIN tickets_users tu ON tu.ticket_id = t.id
			WHERE $stateVal AND $techsVal AND $typesVal
			ORDER BY agreed_date ASC, planned_date_start ASC
		", $params);
	}

	/**
	 * Checks planned dates interval
	 * 
	 * @param string $from
	 * @param string $to
	 * 
	 * @author Jakub Juracka
	 * 
	 * @return object [$from, $to]
	 */
	public static function check_planned_dates_interval($from, $to)
	{
		// Cannot be planned more then one year ago
		$today = strtotime('now');
		$from = strtotime($from);
		$to = strtotime($to);

		if($from <= strtotime('- 1 year', $today))
		{
			$from = $today;
		}

		if($to < $from)
		{
			$to = strtotime('+ 10 days', $from);
		}

		return (object)array
		(
			'from'  => date('Y-m-d', $from),
			'to'	=> date('Y-m-d', $to)
		);
	}

	
	/**
	 * Function gets list of all tickets from database.
	 * 
	 * !!!!!! SECURITY WARNING !!!!!!
	 * Be careful when you using this method, param $filter_sql is unprotected
	 * for SQL injections, security should be made at controller site using
	 * Filter_form class.
	 * !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
	 * 
	 * @param integer $sql_offset starting row
	 * @param integer $limit_results number of rows
	 * @param string $order_by sorting column
	 * @param string $order_by_direction sorting direction
	 * @param string $filter_sql 
	 * @return Mysql_Result
	 */
	public function get_all_tickets($sql_offset = 0, $limit_results = 50,
			$order_by = 'id', $order_by_direction = 'asc', $filter_sql = '', $user_id = NULL)
	{
		$where = " WHERE 1 ";
		$limit = '';
		
		if ($filter_sql != '')
		{
			$where .= " AND $filter_sql ";
		}
		
		if($user_id)
		{
			$where .= " AND t.technician_id = $user_id ";
		}
		
		if(intval($limit_results) > 0)
		{
			$limit = "LIMIT " . intval($sql_offset) . "," . intval($limit_results);
		}
		
		return $this->db->query("
			SELECT DISTINCT t.id, t.user_id, t.member_id, t.address_point_id, t.type, t.name, t.email, t.phone, t.title,
				t.comment, t.duration, t.state, t.priority, t.planned_date_start, t.planned_date_end, t.agreed_date, t.done_date, t.create_date, t.user, IF(t.last_change = 0000-00-00, NULL, t.last_change) as last_change,
				t.member_name, t.filter_create_date, t.filter_planned_date_start, t.filter_planned_date_end, t.filter_agreed_date, t.filter_done_date, t.address_point, gps_x, gps_y, type_name, street_number, 
				IF(t.filter_last_change = 0000-00-00, NULL, DATE(t.filter_last_change)) as filter_last_change
			FROM
			(
				SELECT tab.*,
					CONCAT(tab.name, ' ', tab.email, ' ', tab.phone, ' ', tab.comment, ' ', tab.member_name, ' ', tab.address_point) as ft
				FROM
				(
				SELECT t.*, CONCAT(u.name, ' ', u.surname) user, IF(m.name IS NULL, t.name, m.name) AS member_name, DATE(t.create_date) as filter_create_date,
					DATE(t.planned_date_start) as filter_planned_date_start, DATE(t.planned_date_end) as filter_planned_date_end, DATE(t.agreed_date) as filter_agreed_date,
					DATE(t.done_date) as filter_done_date,
					CONCAT(IF(s.street != '', s.street, tn.quarter), ' ', COALESCE(ap.street_number, ''), ', ', 
						tn.town, IF(tn.quarter != tn.town AND s.street != '', CONCAT(' - ', tn.quarter), ''), ', ', tn.zip_code) address_point,
                        tu.user_id as technician_id, t.user_id as author, X(ap.gps) AS gps_x, Y(ap.gps) AS gps_y, et.value AS type_name, ap.street_number AS street_number,
						GREATEST(IFNULL(tc.create_date, 0000-00-00), IFNULL(tcom.create_date, 0000-00-00)) as last_change,
						DATE(GREATEST(IFNULL(tc.create_date, 0000-00-00), IFNULL(tcom.create_date, 0000-00-00))) as filter_last_change
				FROM tickets t
				LEFT JOIN members m ON m.id = t.member_id
				LEFT JOIN address_points ap ON t.address_point_id = ap.id
				LEFT JOIN towns tn ON tn.id = ap.town_id
				LEFT JOIN streets s ON s.id = ap.street_id
                LEFT JOIN tickets_users tu ON tu.ticket_id = t.id
				LEFT JOIN users ut ON ut.id = tu.user_id
				LEFT JOIN users u ON u.id = t.user_id
				LEFT JOIN enum_types et ON et.id = t.type
				LEFT JOIN (
					SELECT DISTINCT ticket_id, MAX(create_date) as create_date
					FROM tickets_changes
					GROUP BY ticket_id
					) as tc ON tc.ticket_id = t.id
                LEFT JOIN (
                    SELECT DISTINCT ticket_id, MAX(create_date) as create_date
                    FROM tickets_comments 
                    GROUP BY ticket_id
                    ) as tcom ON tcom.ticket_id = t.id
				) as tab
			) as t
			$where
			ORDER BY " . $this->db->escape_column($order_by) . " $order_by_direction, planned_date_start ASC, planned_date_end ASC
			$limit"
			);
	}

	/**
	 * Returns all tickets with state = NEW
	 * 
	 * @return Mysql_Result
	 */
	public function get_new_tickets($filter = NULL)
	{
		$where = 'WHERE t.state = ?';

		if($filter)
		{
			$where .= ' AND ' . $filter;
		}

		return $this->db->query("
			SELECT DISTINCT t.id, t.user_id, t.member_id, t.address_point_id, t.type, t.name, t.email, t.phone,
				t.comment, t.duration, t.state, t.priority, t.planned_date_start, t.planned_date_end, t.agreed_date, t.done_date, t.create_date, t.user,
				t.member_name, t.filter_create_date, t.filter_planned_date_start, t.filter_agreed_date, t.filter_planned_date_end, t.filter_done_date, t.address_point
			FROM
				(
				SELECT t.*, CONCAT(u.name, ' ', u.surname) user, m.name as member_name, DATE(t.create_date) as filter_create_date,
					DATE(t.planned_date_start) as filter_planned_date_start, DATE(t.planned_date_end) as filter_planned_date_end,
					DATE(t.agreed_date) as filter_agreed_date, DATE(t.done_date) as filter_done_date,
					CONCAT(IF(s.street != '', s.street, tn.quarter), ' ', ap.street_number, ', ', 
						tn.town, IF(tn.quarter != tn.town AND s.street != '', CONCAT(' - ', tn.quarter), ''), ', ', tn.zip_code) address_point,
                        tu.user_id as technician_id
				FROM tickets t
				LEFT JOIN members m ON m.id = t.member_id
				LEFT JOIN address_points ap ON t.address_point_id = ap.id
				LEFT JOIN towns tn ON tn.id = ap.town_id
				LEFT JOIN streets s ON s.id = ap.street_id
                LEFT JOIN tickets_users tu ON tu.ticket_id = t.id
				LEFT JOIN users ut ON ut.id = tu.user_id
				LEFT JOIN users u ON u.id = t.user_id
				) as t
			$where
			ORDER BY name
			", array(self::STATE_NEW));
	}
	
	/**
	 * Returns all tickets assigned to the member
	 * 
	 * @param integer $member_id
	 * @param integer $sql_offset
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @return Mysql_Result
	 */
	public function get_all_member_tickets($member_id, $sql_offset = 0, $limit_results = 25,
			$order_by = 'id', $order_by_direction = 'asc', $filter_sql = '')
	{
		$where = '';
		
		if ($filter_sql != '')
		{
			$where = "WHERE $filter_sql AND t.member_id = ?";
		}
		else
		{
			$where = "WHERE t.member_id = ?";
		}
		
		return $this->db->query("
			SELECT t.*
			FROM
				(
				SELECT t.*, CONCAT(u.name, ' ', u.surname) user, DATE(t.create_date) as filter_create_date,
					DATE(t.planned_date_start) as filter_planned_date_start, DATE(t.planned_date_end) as filter_planned_date_end,  DATE(t.agreed_date) as filter_agreed_date,
					DATE(t.done_date) as filter_done_date, t.name as member_name,
					CONCAT(IF(s.street != '', s.street, tn.quarter), ' ', ap.street_number, ', ', 
						tn.town, IF(tn.quarter != tn.town AND s.street != '', CONCAT(' - ', tn.quarter), ''), ', ', tn.zip_code) address_point
				FROM tickets t
				LEFT JOIN members m ON m.id = t.member_id
				LEFT JOIN address_points ap ON t.address_point_id = ap.id
				LEFT JOIN towns tn ON tn.id = ap.town_id
				LEFT JOIN streets s ON s.id = ap.street_id
				LEFT JOIN users u ON u.id = t.user_id
				) as t
			$where
			ORDER BY $order_by $order_by_direction, planned_date_start ASC, agreed_date ASC
			LIMIT " . intval($sql_offset) . "," . intval($limit_results)
			, array($member_id));
	}

	/**
	 * Checks, if ticket has assigned attachment with given ID
	 * 
	 * @param int $attachment_id
	 * 
	 * @return bool
	 */
	public function has_attachment($attachment_id)
	{
		if(!$this)
		{
			return false;
		}

		$attachs = $this->get_ticket_attachments();

		foreach($attachs as $a)
		{
			if(intval($a->id) === intval($attachment_id))
			{
				return true;
			}
		}

		return false;
	}
	
	/**
	 * Returns distinct authors of all tickets
	 * 
	 * @return array
	 */
	public function get_all_authors()
	{
		$rows = $this->db->query("
			SELECT DISTINCT u.id, CONCAT(u.name, ' ', u.surname) as name
			FROM tickets t 
			JOIN users u ON t.user_id = u.id
			ORDER BY name
		");

		$res = [];

		foreach($rows as $r)
		{
			$res[$r->id] = $r->name;
		}

		return $res;
	}
	
	/**
	 * Returns all tickets assigned to the address_point
	 * 
	 * @param integer $member_id
	 * @param integer $sql_offset
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @return Mysql_Result
	 */
	public function get_all_address_point_tickets($address_point_id, $sql_offset = 0, $limit_results = 25,
			$order_by = 'id', $order_by_direction = 'asc', $filter_sql = '')
	{
		$where = '';
		
		if ($filter_sql != '')
		{
			$where = "WHERE $filter_sql AND t.address_point_id = ?";
		}
		else
		{
			$where = "WHERE t.address_point_id = ?";
		}
		
		return $this->db->query("
			SELECT t.*
			FROM
				(
				SELECT t.*, CONCAT(u.name, ' ', u.surname) user, DATE(t.create_date) as filter_create_date,
				DATE(t.planned_date_start) as filter_planned_date_start, DATE(t.planned_date_end) as filter_planned_date_end,  DATE(t.agreed_date) as filter_agreed_date,
				DATE(t.done_date) as filter_done_date, t.name as member_name,
					CONCAT(IF(s.street != '', s.street, tn.quarter), ' ', ap.street_number, ', ', 
						tn.town, IF(tn.quarter != tn.town AND s.street != '', CONCAT(' - ', tn.quarter), ''), ', ', tn.zip_code) address_point
				FROM tickets t
				LEFT JOIN members m ON m.id = t.member_id
				LEFT JOIN address_points ap ON t.address_point_id = ap.id
				LEFT JOIN towns tn ON tn.id = ap.town_id
				LEFT JOIN streets s ON s.id = ap.street_id
				LEFT JOIN users u ON u.id = t.user_id
				) as t
			$where
			ORDER BY $order_by $order_by_direction, planned_date_start ASC, agreed_date ASC
			LIMIT " . intval($sql_offset) . "," . intval($limit_results)
			, array($address_point_id));
	}	
	
	/**
	 * Function for counting all tickets
	 * 
	 * @param integer $member_id
	 * 
	 * @return integer
	 */
	public function count_all_member_tickets($member_id, $filter_sql = '')
	{
		$where = '';
		
		if ($filter_sql != '')
		{
			$where = "WHERE $filter_sql AND t.member_id = ?";
		}
		else
		{
			$where = "WHERE t.member_id = ?";
		}
		
		return $this->db->query("
			SELECT COUNT(*) count
				FROM
					(SELECT t.*, m.name as member_name, DATE(t.create_date) as filter_create_date,
					DATE(t.planned_date_start) as filter_planned_date_start, DATE(t.planned_date_end) as filter_planned_date_end,  DATE(t.agreed_date) as filter_agreed_date,
					DATE(t.done_date) as filter_done_date,
						CONCAT(IF(s.street != '', s.street, tn.quarter), ' ', ap.street_number, ', ', 
						tn.town, IF(tn.quarter != tn.town AND s.street != '', CONCAT(' - ', tn.quarter), ''), ', ', tn.zip_code) address_point
					FROM tickets t
					LEFT JOIN members m ON m.id = t.member_id
					LEFT JOIN address_points ap ON t.address_point_id = ap.id
					LEFT JOIN towns tn ON tn.id = ap.town_id
					LEFT JOIN streets s ON s.id = ap.street_id
					) as t
			$where
			", array($member_id))->current()->count;
	}

	/**
	 * Function for counting all tickets
	 * 
	 * @param integer $member_id
	 * 
	 * @return integer
	 */
	public function count_all_address_point_tickets($address_point_id, $filter_sql = '')
	{
		$where = '';
		
		if ($filter_sql != '')
		{
			$where = "WHERE $filter_sql AND t.address_point_id = ?";
		}
		else
		{
			$where = "WHERE t.address_point_id = ?";
		}
		
		return $this->db->query("
			SELECT COUNT(*) count
				FROM
					(SELECT t.*, m.name as member_name, DATE(t.create_date) as filter_create_date,
					DATE(t.planned_date_start) as filter_planned_date_start, DATE(t.planned_date_end) as filter_planned_date_end,  DATE(t.agreed_date) as filter_agreed_date,
					DATE(t.done_date) as filter_done_date,
						CONCAT(IF(s.street != '', s.street, tn.quarter), ' ', ap.street_number, ', ', 
						tn.town, IF(tn.quarter != tn.town AND s.street != '', CONCAT(' - ', tn.quarter), ''), ', ', tn.zip_code) address_point
					FROM tickets t
					LEFT JOIN members m ON m.id = t.member_id
					LEFT JOIN address_points ap ON t.address_point_id = ap.id
					LEFT JOIN towns tn ON tn.id = ap.town_id
					LEFT JOIN streets s ON s.id = ap.street_id
					) as t
			$where
			", array($address_point_id))->current()->count;
	}
	
	
	/**
	 * Function for counting all tickets
	 * 
	 * @param string $filter_sql 
	 * 
	 * @return integer
	 */
	public function count_all_tickets($filter_sql = '', $user_id = NULL)
	{
		$where = 'WHERE 1';
		$user = '';

		if ($filter_sql != '')
		{
			$where .= " AND $filter_sql ";
		}

		if($user_id)
		{
			$user = ' AND technician_id = ' . $user_id;
		}

		return $this->db->query("
			SELECT COUNT(DISTINCT id) count
			FROM
				(SELECT t.*, IF(m.name IS NULL, t.name, m.name) AS member_name, DATE(t.create_date) as filter_create_date,
					DATE(t.planned_date_start) as filter_planned_date_start, DATE(t.planned_date_end) as filter_planned_date_end,
					DATE(t.agreed_date) as filter_agreed_date, DATE(t.done_date) as filter_done_date,
					CONCAT(IF(s.street != '', s.street, tn.quarter), ' ', ap.street_number, ', ', 
					tn.town, IF(tn.quarter != tn.town AND s.street != '', CONCAT(' - ', tn.quarter), ''), ', ', tn.zip_code) address_point,
					tu.user_id as technician_id, t.user_id as author, DATE(GREATEST(IFNULL(tc.create_date, 0000-00-00), IFNULL(tcom.create_date, 0000-00-00))) as filter_last_change
				FROM tickets t
				LEFT JOIN members m ON m.id = t.member_id
				LEFT JOIN address_points ap ON t.address_point_id = ap.id
				LEFT JOIN towns tn ON tn.id = ap.town_id
				LEFT JOIN streets s ON s.id = ap.street_id
				LEFT JOIN tickets_users tu ON tu.ticket_id = t.id
				LEFT JOIN (
					SELECT DISTINCT ticket_id, MAX(create_date) as create_date
					FROM tickets_changes
					GROUP BY ticket_id
					) as tc ON tc.ticket_id = t.id
                LEFT JOIN (
                    SELECT DISTINCT ticket_id, MAX(create_date) as create_date
                    FROM tickets_comments 
                    GROUP BY ticket_id
                    ) as tcom ON tcom.ticket_id = t.id
				) as t
				$where $user
				")->current()->count;
	}

	
	/**
	 * Returns all tickets assigned to the member
	 * 
	 * @param integer $limit 
	 * 
	 * @return Mysql_Result
	 */
	public function get_tickets_by_member($member_id, $limit = NULL)
	{
		if($limit)
		{
			$limit = intval($limit);
		}
		
		return $this->where('member_id', $member_id)->orderby('create_date', "DESC")->find_all($limit);
	}
	
	
	/**
	 * Returns all tickets assigned to address point
	 * 
	 * @param integer $limit 
	 * 
	 * @return Mysql_Result
	 */
	public function get_tickets_by_address_point($address_point_id, $limit = NULL)
	{
		if($limit)
		{
			$limit = 'LIMIT ' . intval($limit);
		}

		return $this->db->query(
			"SELECT t.*, m.name as member_name, CONCAT(u.name, ' ', u.surname) as user_name
			FROM tickets t
			LEFT JOIN members m ON m.id = t.member_id
			LEFT JOIN users u ON u.id = t.user_id
			WHERE t.address_point_id = ?
			ORDER BY t.create_date DESC
			$limit"
		, array($address_point_id));
	}
	
	/**
	 * Returns count of all tickets assigned to address point
	 * 
	 * @return Mysql_Result
	 */
	public function count_tickets_by_address_point($address_point_id, $limit = NULL)
	{
		if($limit)
		{
			$limit = intval($limit);
		}
		
		return $this->where('address_point_id', $address_point_id)
			->find_all()
			->count();
	}

	/**
	 * Gets users (technicians) assigned to the ticket
	 * 
	 * @param integer $ticket_id
	 * @return Mysql_Result
	 */
	public function get_assigned_users($ticket_id = null)
	{
		if ($ticket_id == NULL && !$this->id)
		{
			return NULL;
		}

		if ($ticket_id == NULL)
		{
			$ticket_id = $this->id;
		}

		return $this->db->query('
				SELECT tu.user_id, CONCAT(u.name, " ", u.surname) as name
				FROM tickets_users tu
				JOIN users u ON u.id = tu.user_id
				WHERE ticket_id = ?
				', array($ticket_id));
	}

	/**
	 * Gets the technicians assigned to each of several tickets, in one query.
	 *
	 * get_assigned_users() answers for one ticket, which a calendar month would
	 * ask a few hundred times over.
	 *
	 * @param array $ticket_ids
	 * @return array ticket id => array of array('id' => , 'name' => )
	 */
	public function get_assigned_users_of($ticket_ids)
	{
		$ticket_ids = array_values(array_unique(array_map('intval', (array) $ticket_ids)));

		if (!count($ticket_ids))
		{
			return array();
		}

		$placeholders = implode(',', array_fill(0, count($ticket_ids), '?'));

		$rows = $this->db->query('
				SELECT tu.ticket_id, tu.user_id, CONCAT(u.name, " ", u.surname) AS name
				FROM tickets_users tu
				JOIN users u ON u.id = tu.user_id
				WHERE tu.ticket_id IN (' . $placeholders . ')
				ORDER BY u.surname, u.name
				', $ticket_ids);

		$assigned = array();

		foreach ($rows as $row)
		{
			$assigned[$row->ticket_id][] = array
			(
				'id' => (int) $row->user_id,
				'name' => $row->name
			);
		}

		return $assigned;
	}

	/**
	 * Tickets that are waiting to be given a time.
	 *
	 * An appointment is agreed_date, so a ticket without one has not been
	 * arranged with anybody yet, however far along it otherwise is. What is
	 * finished or gone to invoicing is not waiting for anything.
	 *
	 * @param integer $limit
	 * @param string $states comma separated state ids, or NULL for all
	 * @param integer $user_id only the tickets this user is assigned to, and
	 *                         the ones nobody is
	 * @return Mysql_Result
	 */
	public function get_unplanned_tickets($limit = 100, $states = NULL, $user_id = NULL)
	{
		list($where, $params) = $this->unplanned_where($states, $user_id);

		return $this->db->query('
				SELECT t.*
				FROM tickets t
				WHERE ' . $where . '
				ORDER BY t.priority DESC, t.create_date ASC
				LIMIT ' . (int) $limit, $params);
	}

	/**
	 * How many tickets get_unplanned_tickets() would answer with uncapped.
	 *
	 * @param string $states comma separated state ids, or NULL for all
	 * @param integer $user_id only the tickets this user is assigned to, and
	 *                         the ones nobody is
	 * @return integer
	 */
	public function count_unplanned_tickets($states = NULL, $user_id = NULL)
	{
		list($where, $params) = $this->unplanned_where($states, $user_id);

		return (int) $this->db->query('
				SELECT COUNT(*) AS total
				FROM tickets t
				WHERE ' . $where, $params)->current()->total;
	}

	/**
	 * The condition of a ticket waiting for a time, with its bound values.
	 *
	 * The states are narrowed in the query rather than after the fact: the list
	 * is capped, and a state picked out of a capped list would come back empty
	 * whenever its tickets all sat below the cap. They are checked here as well
	 * as by the caller, because they are put into the statement and the next
	 * caller will not know that from the signature.
	 *
	 * @param string $states
	 * @param integer $user_id
	 * @return array (where, params)
	 */
	private function unplanned_where($states, $user_id)
	{
		$where = 't.agreed_date IS NULL AND t.state NOT IN (?, ?)';
		$params = array(self::STATE_DONE, self::STATE_FOR_INVOICING);

		if ($states AND preg_match('/^\d+(,\d+)*$/', $states))
		{
			$where .= ' AND t.state IN (' . $states . ')';
		}

		// A ticket nobody has been given yet is everybody's to plan, so it
		// stays in the reader's own list.
		if ($user_id)
		{
			$where .= ' AND (
					EXISTS (
						SELECT 1 FROM tickets_users tu
						WHERE tu.ticket_id = t.id AND tu.user_id = ?)
					OR NOT EXISTS (
						SELECT 1 FROM tickets_users tu
						WHERE tu.ticket_id = t.id))';
			$params[] = (int) $user_id;
		}

		return array($where, $params);
	}

	/**
	 * Tickets of any state matching what the reader typed, for the new
	 * frontend's calendar to find work by.
	 *
	 * Every word has to be found somewhere - in the ticket's title, contact
	 * name or comment, or in the name of its member, as typed or as the forms
	 * store it escaped - and a number is also the ticket's id, which is
	 * answered with first. Open work comes before finished, the newest before
	 * the old.
	 *
	 * @param string $term
	 * @param integer $limit
	 * @return Mysql_Result|array
	 */
	public function search_tickets($term, $limit = 20)
	{
		$words = array_slice(preg_split('/\s+/u', trim((string) $term), -1, PREG_SPLIT_NO_EMPTY), 0, 5);

		if (!count($words))
		{
			return array();
		}

		$conditions = array();
		$params = array();

		foreach ($words as $word)
		{
			$matches = array();

			// The forms save text escaped, so "->" is stored as "-&gt;".
			foreach (array_unique(array($word, htmlspecialchars($word, ENT_QUOTES, 'UTF-8'))) as $variant)
			{
				$like = '%' . str_replace(
						array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $variant
				) . '%';

				$matches = array_merge($matches, array(
					't.title LIKE ?', 't.name LIKE ?', 't.comment LIKE ?', 'm.name LIKE ?'
				));
				$params = array_merge($params, array($like, $like, $like, $like));
			}

			if (ctype_digit($word))
			{
				$matches[] = 't.id = ?';
				$params[] = (int) $word;
			}

			$conditions[] = '(' . implode(' OR ', $matches) . ')';
		}

		$exact_id = (count($words) == 1 AND ctype_digit($words[0])) ? (int) $words[0] : 0;

		return $this->db->query('
				SELECT t.*
				FROM tickets t
				LEFT JOIN members m ON m.id = t.member_id
				WHERE ' . implode(' AND ', $conditions) . '
				ORDER BY t.id = ? DESC,
					t.state IN (?, ?) ASC,
					t.create_date DESC
				LIMIT ' . (int) $limit,
				array_merge($params, array(
					$exact_id, self::STATE_DONE, self::STATE_FOR_INVOICING
				)));
	}

	/**
	 * Returns tickets whose planned window touches the given interval
	 *
	 * get_tickets_in_interval() matches a planned ticket only when one end of
	 * the interval falls inside its window, so a window lying wholly inside the
	 * period - three planned days inside a month - is not among its answers.
	 * A calendar that draws a plan as a band across its days needs every window
	 * that touches the period at all.
	 *
	 * @param int $from - Timestamp
	 * @param int $to - Timestamp
	 * @param string $techs
	 * @param string $types
	 *
	 * @return Mysql_result
	 */
	public function get_planned_tickets_in_interval($from, $to, $techs = NULL, $types = NULL)
	{
		$techsVal = '1';
		$typesVal = '1';

		// Put into the statement rather than bound, as get_tickets_in_interval()
		// does and for the same reason - a list is not one placeholder - so what
		// reaches here has to be integers already. Checked here as well as by
		// the caller: the next one will not know that from the signature.
		if ($techs AND preg_match('/^\d+(,\d+)*$/', $techs))
		{
			$techsVal = ' tu.user_id IN (' . $techs . ') ';
		}

		if ($types AND preg_match('/^\d+(,\d+)*$/', $types))
		{
			$typesVal = ' t.type IN (' . $types . ') ';
		}

		return $this->db->query('
				SELECT DISTINCT t.*
				FROM tickets t
				LEFT JOIN tickets_users tu ON tu.ticket_id = t.id
				WHERE t.state = ?
					AND t.planned_date_start IS NOT NULL
					AND t.planned_date_end IS NOT NULL
					AND t.planned_date_start <= ?
					AND t.planned_date_end >= ?
					AND ' . $techsVal . ' AND ' . $typesVal . '
				ORDER BY t.planned_date_start ASC, t.priority DESC
		', array(self::STATE_PLANNED, date('Y-m-d', (int) $to), date('Y-m-d', (int) $from)));
	}
	
	/**
	 * Returns all enum attributes
	 * 
	 * @return array
	 */
	public static function get_enum_attributes()
	{
		return self::$enum_attributes;
	}

	/**
	 * Gets comments assigned to the ticket
	 * 
	 * @param type $ticket_id
	 * @param type $limit
	 * @param type $order_by
	 * @param string $order_direction
	 * @return Mysql_Result
	 */
	public function get_comments($ticket_id = NULL, $limit = 0, $order_by = 'create_date', $order_direction = 'DESC')
	{
		if ($ticket_id == NULL && !$this->id)
		{
			return NULL;
		}

		if ($ticket_id == NULL)
		{
			$ticket_id = $this->id;
		}

		$limit_sql = '';

		if ($limit)
		{
			$limit_sql = 'LIMIT ' . $limit;
		}

		if (strtolower($order_direction) !== 'asc')
		{
			$order_direction = 'DESC';
		}

		return $this->db->query("
				SELECT tu.*, CONCAT(u.name, ' ', u.surname) as user_name
				FROM tickets_comments tu
				JOIN users u ON u.id = tu.user_id
				WHERE tu.ticket_id = ?
				ORDER BY $order_by $order_direction
				$limit_sql
				", array($ticket_id));
	}

	/** Function for fulltext ticket searchnig
	 * 
	 * @param string $searchText
	 * 
	 * @author Jakub Juračka
	 * @return Mysql_Result
	 */
	public function search_fulltext($query, $limit = 0)
	{
		//Remove special chars and multispaces
		$query = preg_replace('/[().,;:><\-]/', ' ', $query);
		$query = preg_replace('/ +/', " ", $query);
		
		$parts = explode(' ', $query);
		
		if(!count($parts) || trim($parts[0]) == '')
		{
			return array();
		}
					
		$select = 'SELECT *, (';
		
		foreach($parts as $part)
		{
			$select .= 'IF(text LIKE "%' . $part . '%", 1, 0) + ';
		}
		
		$select = rtrim(rtrim($select), '+') . ') cnt' ;
		
		$limit = $limit ? " LIMIT $limit " : '';
		
		return $this->db->query(
				"SELECT * FROM
					($select FROM
						(SELECT DISTINCT tt.id, tt.create_date, CONCAT(tt.id, ' ',et.value, ' ', IFNULL(tt.phone, ''), ' ', IFNULL(tt.email, ''), ' ', 
                                IFNULL(tt.comment, ''), ' ', IFNULL(m.name, ''), ' ', IFNULL(t.quarter, ''), ' ',
								IFNULL(t.town, ''), ' ', IFNULL(s.street, ''), ' ', IFNULL(ap.street_number, ''),
								' ', IFNULL(t.zip_code, '')) text
						FROM tickets tt
                        LEFT JOIN members m ON m.id = tt.member_id
                        LEFT JOIN enum_types et ON et.id = tt.type
						LEFT JOIN address_points ap ON tt.address_point_id = ap.id
						LEFT JOIN towns t ON t.id = ap.town_id
						LEFT JOIN streets s ON s.id = ap.street_id) tab
					) tab2
					WHERE cnt > 0
					ORDER BY cnt, create_date DESC
					$limit");
	}

	/** Function for fulltext ticket searchnig
	 * 
	 * @param string $searchText
	 * 
	 * @author Jakub Juračka
	 * @return Mysql_Result
	 */
	public function search_by_member($query, $limit = 0)
	{
		//Remove special chars and multispaces
		$query = preg_replace('/[().,;:><\-]/', ' ', $query);
		$query = preg_replace('/ +/', " ", $query);
		
		$parts = explode(' ', $query);
		
		if(!count($parts) || trim($parts[0]) == '')
		{
			return array();
		}
					
		$select = 'SELECT *, (';
		
		foreach($parts as $part)
		{
			$select .= 'IF(text LIKE "%' . $part . '%", 1, 0) + ';
		}
		
		$select = rtrim(rtrim($select), '+') . ') cnt' ;
		
		$limit = $limit ? " LIMIT $limit " : '';
		
		return $this->db->query(
				"SELECT * FROM
					($select FROM
						(SELECT DISTINCT tt.id, tt.create_date, m.name as text
						FROM tickets tt
                        JOIN members m ON m.id = tt.member_id
						) tab1
					) tab2
					WHERE cnt > 0
					ORDER BY cnt, create_date DESC
					$limit");
	}


	/** Function for fulltext ticket searchnig
	 * 
	 * @param string $searchText
	 * 
	 * @author Jakub Juračka
	 * @return Mysql_Result
	 */
	public function search_by_address_point($query, $limit = 0)
	{
		//Remove special chars and multispaces
		$query = preg_replace('/[().,;:><\-]/', ' ', $query);
		$query = preg_replace('/ +/', " ", $query);
		
		$parts = explode(' ', $query);
		
		if(!count($parts) || trim($parts[0]) == '')
		{
			return array();
		}
					
		$select = 'SELECT *, (';
		
		foreach($parts as $part)
		{
			$select .= 'IF(text LIKE "%' . $part . '%", 1, 0) + ';
		}
		
		$select = rtrim(rtrim($select), '+') . ') cnt' ;
		
		$limit = $limit ? " LIMIT $limit " : '';
		
		return $this->db->query(
			"SELECT * FROM
				($select FROM
					(SELECT DISTINCT tt.id, tt.create_date, CONCAT(IFNULL(ap.name, ''), ' ', IFNULL(t.quarter, ''), ' ',
							IFNULL(t.town, ''), ' ', IFNULL(s.street, ''), ' ', IFNULL(ap.street_number, ''),
							' ', IFNULL(t.zip_code, '')) text
					FROM tickets tt
					LEFT JOIN members m ON m.id = tt.member_id
					LEFT JOIN enum_types et ON et.id = tt.type
					LEFT JOIN address_points ap ON tt.address_point_id = ap.id
					LEFT JOIN towns t ON t.id = ap.town_id
					LEFT JOIN streets s ON s.id = ap.street_id) tab
				) tab2
				WHERE cnt > 0
				ORDER BY cnt DESC
				$limit");
	}

	/** Function for fulltext ticket searchnig
	 * 
	 * @param string $searchText
	 * 
	 * @author Jakub Juračka
	 * @return Mysql_Result
	 */
	public function search_by_device($query, $limit = 0)
	{
		//Remove special chars and multispaces
		$query = preg_replace('/[().,;:><\-]/', ' ', $query);
		$query = preg_replace('/ +/', " ", $query);
		
		$parts = explode(' ', $query);
		
		if(!count($parts) || trim($parts[0]) == '')
		{
			return array();
		}
					
		$select = 'SELECT *, (';
		
		foreach($parts as $part)
		{
			$select .= 'IF(text LIKE "%' . $part . '%", 1, 0) + ';
		}
		
		$select = rtrim(rtrim($select), '+') . ') cnt' ;
		
		$limit = $limit ? " LIMIT $limit " : '';
		
		return $this->db->query(
			"SELECT * FROM
				($select FROM
					(SELECT DISTINCT tt.id, tt.create_date, CONCAT(IFNULL(t.quarter, ''), ' ',
							IFNULL(t.town, ''), ' ', IFNULL(s.street, ''), ' ', IFNULL(ap.street_number, ''),
							' ', IFNULL(t.zip_code, '')) text
					FROM tickets tt
					JOIN members m ON m.id = tt.member_id
					LEFT JOIN enum_types et ON et.id = tt.type
					LEFT JOIN address_points ap ON tt.address_point_id = ap.id
					LEFT JOIN towns t ON t.id = ap.town_id
					LEFT JOIN streets s ON s.id = ap.street_id) tab
				) tab2
				WHERE cnt > 0
				ORDER BY cnt DESC
				$limit");
	}

	/**
	 * Deletes all assigned technicians
	 * 
	 * @param integer $ticket_id
	 * @return boolean
	 */
	public function delete_assigned_technicians($ticket_id = NULL)
	{
		if ($ticket_id == NULL && !$this->id)
		{
			return FALSE;
		}

		if ($ticket_id == NULL)
		{
			$ticket_id = $this->id;
		}

		$this->db->query('
				DELETE FROM tickets_users
				WHERE ticket_id = ?
				', array($ticket_id));

		return TRUE;
	}

	/**
	 * Returns ticket state
	 * 
	 * @param integer $state_id
	 * @return string
	 */
	public static function get_ticket_state($state_id)
	{
		if (!array_key_exists($state_id, self::$enum_states))
		{
			return null;
		}

		return __(self::$enum_states[$state_id]);
	}

	/**
	 * Returns all ticket states
	 * 
	 * @return array
	 */
	public static function get_all_ticket_states()
	{
		return self::$enum_states;
	}

	/**
	 * Checks, if ticket was auto-closed
	 * 
	 * @return bool
	 */
	public function is_auto_closed()
	{
		if(!$this->id || !$this->auto_close_date || !$this->done_date)
		{
			return FALSE;
		}

		// Check, if dates are valid
		if($this->auto_close_date != date('Y-m-d', strtotime($this->done_date)))
		{
			return false;
		}

		// Check, if done state was not set by user
		$history = $this->db->query('SELECT td.*, tc.user_id
			FROM tickets_changes tc 
			JOIN tickets_changes_details td ON td.tickets_change_id = tc.id AND tc.ticket_id = ?
			JOIN tickets t ON t.id = tc.ticket_id
			WHERE attribute LIKE "done_date" AND DATE(new_value) = t.auto_close_date;',
		array($this->id))->current();

		if($history && $history->user_id)
		{
			return false;
		}

		return TRUE;
	}

	/**
	 * Returns ticket priority
	 * 
	 * @param integer $id
	 * 
	 * @return string
	 */
	public static function get_ticket_priority($priority)
	{
		if ($priority == null || !isset(self::$enum_priorities[$priority]))
		{
			return null;
		}

		return __(self::$enum_priorities[$priority]);
	}

	/**
	 * Returns all ticket priorities
	 * 
	 * @return array
	 */
	public static function get_all_ticket_priorities()
	{
		return self::$enum_priorities;
	}
	
	
	/**
	 * Gets ticket changes comparing old x new values
	 * and adding different values to array
	 * 
	 * @return array
	 */
	public function get_ticket_changes()
	{
		if(!$this->id)
		{
			return array();
		}
		
		$old = new Ticket_Model($this->id);
		
		$changes = array();
		
		foreach($this->table_columns as $key => $value)
		{	
			if($this->$key !== $old->$key)
			{
				$changes[$key] = array
				(
					'old' => $old->$key,
					'new' => $this->$key
				);
			}
		}
		
		return $changes;
	}
	
	/**
	 * Returns enum ticket type
	 * 
	 * @param integer $type_id
	 * @return string
	 */
	public static function get_ticket_type($type_id)
	{
		if(!$type_id)
		{
			return null;
		}

		$enum = new Enum_type_Model();
		
		return $enum->get_value($type_id);
	}
	
	/**
	 * Callback for creating anchor from member_id
	 * Used during creating ticket comment from ticket changes
	 * 
	 * @param integer $member_id
	 * @return HTML anchor
	 */
	private static function callback_member($member_id)
	{
		$member = new Member_Model($member_id);
		
		if(!$member->id)
		{
			return $member_id;
		}
		
		return html::anchor_html('members/show/' . $member->id, $member->name, array('target' => '_blank'));
	}
	
	/**
	 * Callback for creating anchor from address_point_id
	 * Used during creating ticket comment from ticket changes
	 * 
	 * @param integer $ap_id
	 * @return HTML anchor
	 */
	private static function callback_address_point($ap_id)
	{
		$ap = new Address_point_Model($ap_id);
		
		if(!$ap->id)
		{
			return $ap;
		}
		
		$ap_shortcut = $ap->street->street != '' ? $ap->street->street : $ap->town->quarter;
		$ap_shortcut .= ' ' . $ap->street_number . ', ' . $ap->town->town;
		
		return html::anchor_html('address_points/show/' . $ap->id, $ap_shortcut, array('class' => 'popup_link'));
	}
	
	/** 
	 * 
	 * @param string $attr
	 * @param $value
	 * @return string
	 */
	public static function call_attribute_callback($attr, $value)
	{
		if(!array_key_exists($attr, self::$attributes_callbacks))
		{
			return $value;
		}
		
		$result = call_user_func(self::$attributes_callbacks[$attr], $value);
		//Translate if $result DOESNT contain HTML entities
		if($result == strip_tags($result ?? ""))
		{
			return __($result);
		}
		
		return $result;
	}

	/**
	 * Function to get attachments assigned to ticket
	 * 
	 * @param integer $ticket_id
	 * @author Filip Miskarik
	 * @return Mysql_Result
	 */
	public function get_ticket_attachments($ticket_id = NULL)
	{
		if(!$ticket_id)
		{
			$ticket_id = $this->id;
		}

		return $this->db->query("
			SELECT f.id, f.name, f.comment, f.mime, f.created, CONCAT(u.name, ' ' ,u.surname) as added_by, f.size, f.path
			FROM tickets_files tf
			JOIN files f ON tf.file_id = f.id
			JOIN users u ON f.creator_id = u.id
			WHERE tf.ticket_id = ? AND f.file_category_id = ?
			ORDER BY f.created DESC, f.id DESC
		", array($ticket_id, File_category_Model::T_TICKET_ATTACHMENTS));
	}

	/**
	 * Returns all tickets, which should be auto-closed this day
	 * 
	 * @return Ticket_Model[]
	 */
	public function get_closing_tickets()
	{
		$d = $this->db->query('SELECT *
			FROM tickets
			WHERE state = ? AND auto_close_date <= ?
		', array
		(
			self::STATE_WAITING,
			date('Y-m-d')
		));

		$res = [];

		foreach($d as $t)
		{
			$res[] = new Ticket_Model($t);
		}

		return $res;
	}
}
