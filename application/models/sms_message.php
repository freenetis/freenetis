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
 * SMS message
 * 
 * @package Model
 * 
 * @property integer $id
 * @property integer $user_id
 * @property User_Model $user
 * @property integer $sms_message_id
 * @property Sms_message_Model $sms_message
 * @property datetime $stamp
 * @property datetime $send_date
 * @property string $text
 * @property string $sender
 * @property string $receiver
 * @property integer $driver
 * @property integer $type
 * @property integer $state
 * @property string $message
 */
class Sms_message_Model extends ORM
{
	/** Type of SMS: recieved */
	const RECEIVED = 1;
	/** Type of SMS: sent */
	const SENT = 2;

	/** State of recieved SMS: SMS was not readed yet */
	const RECEIVED_UNREAD = 1;
	/** State of recieved SMS: SMS was readed */
	const RECEIVED_READ = 2;
	/** State of sended SMS: SMS was sended */
	const SENT_OK = 3;
	/** State of sended SMS: SMS was not sended yet */
	const SENT_UNSENT = 4;
	/** State of sended SMS: SMS sent failed */
	const SENT_FAILED = 5;
	
	/**
	 * Type names array
	 *
	 * @var array
	 */
	private static $types = array
	(
		self::RECEIVED	=> 'Received',
		self::SENT		=> 'Sent',
	);
	
	/**
	 * State names array
	 *
	 * @var array
	 */
	public static $states = array
	(
		self::RECEIVED => array
		(
			self::RECEIVED_UNREAD	=> 'Unread',
			self::RECEIVED_READ		=> 'Read'
		),
		self::SENT => array
		(
			self::SENT_OK			=> 'Sent',
			self::SENT_UNSENT		=> 'Unsent',
			self::SENT_FAILED		=> 'Failed'
		),
	);
	
	protected $belongs_to = array('user', 'sms_message_id' => 'sms_message');
	
	/**
	 * Gets type names array
	 * 
	 * @param bool $translate
	 * @return array
	 */
	public static function get_types($translate = TRUE)
	{
		if ($translate)
		{
			return array_map('__', self::$types);
		}
		return self::$types;
	}
	
	/**
	 * Gets received state names array
	 * 
	 * @param bool $translate
	 * @return array
	 */
	public static function get_states($type = NULL)
	{
		if ($type && array_key_exists($type, self::$states))
		{
			return array_map('__', self::$states[$type]);
		}
		
		$states = array();
		
		foreach (self::$states as $type => $type_states)
		{
			foreach ($type_states as $key => $val)
				$states[$key] = __($val);
		}
		
		return $states;
	}
	
	/**
	 * Gets sent state names array
	 * 
	 * @param bool $translate
	 * @return array
	 */
	public static function get_sent_states($translate = TRUE)
	{
		if ($translate)
		{
			return array_map('__', self::$sent_states);
		}
		return self::$states;
	}
	
	/**
	 * Gets all SMS messages
	 *
	 * @param integer $limit_from
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param array $filter_values
	 * @return Mysql_Result
	 */
	public function get_all_sms_messages(
			$limit_from = NULL, $limit_results = NULL, $order_by = NULL,
			$order_by_direction = NULL, $filter_values = array())
	{
		$order = "";
		
		if (!is_null($order_by) && !is_null($order_by_direction))
		{
			$order = "ORDER BY $order_by $order_by_direction";
		}
		
		$limit = "";
		
		if (!is_null($limit_from) && !is_null($limit_results))
		{
			$limit = "LIMIT $limit_from, $limit_results";
		}
		
		// filter
		$where = '';
		if (!empty($filter_values))
		{
			$where = ' WHERE ' . $filter_values;
		}
		// query
		return $this->db->query("
			SELECT *
			FROM
			(
				SELECT
				sms.*,
				u_s.id AS sender_id, u_r.id AS receiver_id,
				CONCAT(u_s.surname, ' ', u_s.name) AS sender_name,
				CONCAT(u_r.surname, ' ', u_r.name) AS receiver_name,
				IFNULL(e_s.value, m_s.type) AS sender_type,
				IFNULL(e_r.value, m_r.type) AS receiver_type,
				IF(sms.type = ?, state, NULL) AS sent_state,
				IF(sms.type = ?, state, NULL) AS received_state
				FROM sms_messages sms
				LEFT JOIN contacts c_s ON c_s.type = ? AND INSTR(sms.sender, c_s.value) > 0
				LEFT JOIN users_contacts uc_s ON uc_s.contact_id = c_s.id
				LEFT JOIN users u_s ON uc_s.user_id = u_s.id
				LEFT JOIN members m_s ON u_s.member_id = m_s.id
				LEFT JOIN enum_types e_s ON m_s.type = e_s.id AND e_s.read_only = 0
				LEFT JOIN contacts c_r ON c_r.type = ? AND INSTR(sms.receiver, c_r.value) > 0
				LEFT JOIN users_contacts uc_r ON uc_r.contact_id = c_r.id
				LEFT JOIN users u_r ON uc_r.user_id = u_r.id
				LEFT JOIN members m_r ON u_r.member_id = m_r.id
				LEFT JOIN enum_types e_r ON m_r.type = e_r.id AND e_r.read_only = 0
			) s
			$where
			GROUP BY s.id
			$order
			$limit
		", array
		(
			self::SENT,
			self::RECEIVED,
			Contact_Model::TYPE_PHONE,
			Contact_Model::TYPE_PHONE
		));
	}
	
	/**
	 * Count the number of records in the table.
	 *
	 * @param string $filter_sql
	 * @return  integer
	 */
	public function count_all_messages($filter_sql = '')
	{
		return $this
			->get_all_sms_messages(NULL, NULL, NULL, NULL, $filter_sql)
			->count();
	}

	/**
	 * Gets all unread SMS messages
	 *
	 * @param integer $limit_from
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param array $filter_values
	 * @return Mysql_Result
	 */
	public function get_unread_messages(
			$limit_from = 0, $limit_results = 50,
			$order_by = 'id', $order_by_direction = 'asc',
			$filter_values = array())
	{
		// order by check
		if (!$this->has_column($order_by))
		{
			$order_by = 'id';
		}
		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}
		// query
		return $this->db->query("
				SELECT *
				FROM sms_messages
				WHERE type = ? AND state = ?
				ORDER BY $order_by $order_by_direction
				LIMIT ".intval($limit_from).", ".intval($limit_results)."
		", array
		(
			Sms_message_Model::RECEIVED,
			Sms_message_Model::RECEIVED_UNREAD
		));
	}
	
	/**
	 * Gets count of all unread messages
	 *
	 * @return integer
	 */
	public function count_of_unread_messages()
	{
		return $this->db->query("
				SELECT COUNT(*) AS count
				FROM sms_messages
				WHERE type = ? AND state = ?
		", array
		(
			Sms_message_Model::RECEIVED,
			Sms_message_Model::RECEIVED_UNREAD
		))->current()->count;
	}
	
}