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
 * @property integer $sender_id
 * @property User_Model $sender
 * @property integer $receiver_id
 * @property User_Model $receiver
 * @property integer $user_id
 * @property User_Model $user
 * @property integer $sms_message_id
 * @property Sms_message_Model $sms_message
 * @property datetime $stamp
 * @property datetime $send_date
 * @property string $text
 * @property string $sender_number
 * @property string $receiver_number
 * @property integer $driver
 * @property integer $type
 * @property integer $state
 * @property string $error_message
 * @property integer $driver_message_id
 * @property integer $parts
 * @property double $billed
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
	/** State of sended SMS: SMS is queued */
	const SENT_QUEUED = 6;
	/** State of sended SMS: SMS was delivered */
	const SENT_DELIVERED = 7;

	protected $belongs_to = array
	(
		'sender' => 'user',
		'receiver' => 'user',
		'user',
		'sms_message_id' => 'sms_message'
	);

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
                        self::SENT_DELIVERED		=> 'Delivered',
			self::SENT_OK			=> 'Sent',
			self::SENT_UNSENT		=> 'Unsent',
			self::SENT_QUEUED		=> 'In queue',
			self::SENT_FAILED		=> 'Failed'
		),
	);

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
			$where = 'WHERE ' . $filter_values;
		}
		// query
		return $this->db->query("
			SELECT *
			FROM
			(
				SELECT
					s.*,
					CONCAT(su.name,' ',su.surname) AS sender_name,
					CONCAT(ru.name,' ',ru.surname) AS receiver_name,
					CONCAT(au.name,' ',au.surname) AS user_name
				FROM sms_messages s
				LEFT JOIN users su ON s.sender_id = su.id
				LEFT JOIN users ru ON s.receiver_id = ru.id
				LEFT JOIN users au ON s.user_id = au.id
			) s
			$where
			GROUP BY s.id
			$order
			$limit
		");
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
	 * Sum the total number of parts in all messages.
	 * 
	 * @author Michal Kliment
	 * @param string $filter_sql
	 * @return integer
	 */
	public function sum_all_parts($filter_sql = '')
	{
		$where = '';
		
		if ($filter_sql)
			$where = 'WHERE ' . $filter_sql;
		
		return $this->db->query("
			SELECT IFNULL(SUM(parts), 0) AS total_parts
			FROM
			(
				SELECT
					s.*,
					CONCAT(su.name,' ',su.surname) AS sender_name,
					CONCAT(ru.name,' ',ru.surname) AS receiver_name,
					CONCAT(au.name,' ',au.surname) AS user_name
				FROM sms_messages s
				LEFT JOIN users su ON s.sender_id = su.id
				LEFT JOIN users ru ON s.receiver_id = ru.id
				LEFT JOIN users au ON s.user_id = au.id
			) s
			$where
		")->current()->total_parts;
	}
        
        
    /**
	 * Returns messages for checking delivery status
	 *
	 * @author Jakub Juračka
	 */
	public function get_sms_for_deliverycheck()
	{
		return $this->db->query('
			SELECT * FROM sms_messages'
			. ' WHERE type = ? AND state = ? AND DATEDIFF(CURRENT_TIMESTAMP(), `send_date`) < ?'
			. ' LIMIT 10', array(Sms_message_Model::SENT, Sms_message_Model::SENT_OK, 2));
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
	
	/**
	 * Gets a list of all authors of SMS messages
	 *
	 * @author Michal Kliment
	 * @return array
	 */
	public function select_list_authors()
	{
		$authors = ORM::factory('user')
			->join('sms_messages', 'sms_messages.user_id', 'users.id')
			->groupby('user_id')
			->orderby('users.surname')
			->select('users.*')
			->find_all();
		
		$list = array();
		foreach ($authors as $author)
		{
			$list[$author->id] = (string) $author;
		}
		
		return $list;
	}

}
