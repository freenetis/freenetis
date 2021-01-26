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
 * Customer request model
 * 
 * @package Model
 * 
 * @property integer $id
 * @property integer $customer_id
 * @property integer $enum_type_id
 * @property string $text
 * @property integer $state
 * @property string $create_date
 * 
 * @property Enum_type_Model $enum_type
 * @property Customer_Model $customer
 * @property ORM_Iterator $customer_request_comment
 */
class Customer_request_Model extends ORM
{
	protected $has_one = array
	(
		'customer',
		'enum_type'
	);
	
	protected $has_many = array
	(
		'customer_request_comment'
	);
	
	/**
	 * Request states
	 */
	const STATE_NEW = 1;
	const STATE_PROCESSING = 2;
	const STATE_RESOLVED = 3;

	/**
	 * Enum states
	 */
	private static $enum_states = array
	(
		self::STATE_NEW => 'New',
		self::STATE_PROCESSING => 'Processing',
		self::STATE_RESOLVED => 'Resolved'
	);

	/**
	 * Returns all states
	 * 
	 * @return array
	 */
	public static function get_all_states()
	{
		return array_map('__', self::$enum_states);
	}

	/**
	 * Returns enum state
	 * 
	 * @param $state_id
	 * 
	 * @return string
	 */
	public function get_state($state_id = NULL)
	{
		if(!$state_id && $this->state)
		{
			$state_id = $this->state;
		}

		if(!$state_id || !array_key_exists($state_id, self::$enum_states))
		{
			return NULL;
		}

		return __(self::$enum_states[$state_id]);
	}

	/**
	 * Returns all request types
	 * 
	 * @return array
	 */
	public static function get_all_types()
	{
		$enum_type_model = new Enum_type_Model();
		return $enum_type_model->get_values(Enum_type_Model::CUSTOMER_REQUEST_ID);
	}

	/**
	 * Returns request type
	 * 
	 * @param int $type_id
	 * 
	 * @return string
	 */
	public function get_request_type($type_id = NULL)
	{
		if(!$type_id && $this->enum_type_id)
		{
			$type_id = $this->enum_type_id;
		}

		if(!$type_id)
		{
			return NULL;
		}

		$enum_model = new Enum_type_Model();
		return $enum_model->get_value($type_id);
	}

	/**
	 * Returns comments to the chat
	 * 
	 * @return ORM_iterator
	 */
	public function get_chat_data()
	{
		if(!$this)
		{
			return NULL;
		}

		return $this->db->query('
			SELECT *
			FROM
			(
				SELECT rc.text, rc.create_date, IF(u.id IS NOT NULL, CONCAT(u.name, " ", u.surname), c.name) as name, IF(rc.user_id IS NOT NULL, 1, 0) as r
					FROM customer_request_comments rc
					LEFT JOIN customer_requests cr ON cr.id = rc.customer_request_id
					LEFT JOIN customers c ON c.id = cr.customer_id
					LEFT JOIN users u ON u.id = rc.user_id
					WHERE rc.customer_request_id = ?
				
				UNION
				
				SELECT cr.text, cr.create_date, c.name, 0 as r
					FROM customer_requests cr
					LEFT JOIN customers c ON c.id = cr.customer_id
					WHERE cr.id = ?
			) as tab
			ORDER BY create_date ASC
		', array($this->id, $this->id));
	}

	/**
	 * Returns all requests
	 * 
	 * @author Jakub Juracka
	 */
	public function get_all($sql_offset = 0, $limit_results = 40, $order_by = 'last_edit_date', $order_by_direction = 'DESC', $filter_sql = NULL)
	{
		$where = '';
		if($filter_sql)
		{
			$where = 'WHERE ' . $filter_sql;
		}

		return $this->db->query("
			SELECT *
			FROM
			(
				SELECT cr.*, c.name, c.member_id, m.name as member_name, IF(crc.create_date IS NOT NULL, crc.create_date, cr.create_date) as last_edit_date, IF(crc.user_id IS NULL, 1, 0) as waiting
				FROM customer_requests cr
				LEFT JOIN customer_request_comments crc ON crc.customer_request_id = cr.id AND crc.id IN 
				(
					SELECT MAX(id)
					FROM customer_request_comments
					GROUP BY customer_request_id
				) 
				JOIN customers c ON c.id = cr.customer_id
				LEFT JOIN members m ON m.id = c.member_id
			) as tab
			$where
			ORDER BY $order_by $order_by_direction
			LIMIT $sql_offset, $limit_results
		");
	}

	/**
	 * Returns all member's requests
	 * 
	 * @param int $member_id 
	 * 
	 * @author Jakub Juracka
	 */
	public function get_by_member($member_id, $limit = NULL)
	{
		if($limit)
		{
			$limit = 'LIMIT ' . $limit;
		}

		return $this->db->query("
			SELECT cr.*, c.name, c.member_id, m.name as member_name, IF(crc.create_date IS NOT NULL, crc.create_date, cr.create_date) as last_edit_date, IF(crc.user_id IS NULL, 1, 0) as waiting
			FROM customer_requests cr
			LEFT JOIN customer_request_comments crc ON crc.customer_request_id = cr.id AND crc.id IN 
			(
				SELECT MAX(id)
				FROM customer_request_comments
				GROUP BY customer_request_id
			) 
			JOIN customers c ON c.id = cr.customer_id
			JOIN members m ON m.id = c.member_id
			WHERE m.id = ?
			ORDER BY last_edit_date DESC 
			$limit
		", array($member_id));
	}

	/**
	 * Returns count of all requests
	 * 
	 * @author Jakub Juracka
	 */
	public function count_all($filter_sql = NULL)
	{
		$where = '';
		if($filter_sql)
		{
			$where = 'WHERE ' . $filter_sql;
		}

		return $this->db->query("
			SELECT COUNT(*) as count
			FROM 
			(
				SELECT cr.*, c.name, c.member_id, m.name as member_name, IF(crc.create_date IS NOT NULL, crc.create_date, cr.create_date) as last_edit_date, IF(crc.user_id IS NULL, 1, 0) as waiting
				FROM customer_requests cr
				LEFT JOIN customer_request_comments crc ON crc.customer_request_id = cr.id AND crc.id IN 
				(
					SELECT MAX(id)
					FROM customer_request_comments
					GROUP BY customer_request_id
				) 
				JOIN customers c ON c.id = cr.customer_id
				LEFT JOIN members m ON m.id = c.member_id
			) as tab
			$where
		")->current()->count;
	}

	/**
	 * Returns all by customer_id
	 * 
	 * @param int $customer_id
	 * 
	 * @author Jakub Juracka
	 */
	public function get_all_by_customer($customer_id, $sql_offset = 0, $limit_results = 40, $order_by = 'last_edit_date', $order_by_direction = 'DESC')
	{	
		if(strtoupper($order_by_direction) !== 'ASC')
		{
			$order_by_direction = 'DESC';
		}
		else
		{
			$order_by_direction = "ASC";
		}

		return $this->db->query("
			SELECT *
			FROM
			(
				SELECT c.*, IF(crc.create_date IS NOT NULL, crc.create_date, c.create_date) as last_edit_date, IF(crc.user_id IS NULL, 1, 0) as waiting
				FROM customer_requests c
				LEFT JOIN customer_request_comments crc ON crc.customer_request_id = c.id AND crc.id IN 
				(
					SELECT MAX(id)
					FROM customer_request_comments
					GROUP BY customer_request_id
				) 
				WHERE c.customer_id = ?
			) as tab
			ORDER BY $order_by $order_by_direction
			LIMIT $sql_offset, $limit_results
		", array($customer_id));
	}

	/**
	 * Returns count of all requests by customer_id
	 * 
	 * @param int $customer_id
	 * 
	 * @author Jakub Juracka
	 * @return int
	 */
	public function get_all_count_by_customer($customer_id)
	{	
		return $this->db->query('
			SELECT COUNT(*) as count
			FROM
			(
				SELECT c.*, IF(crc.create_date IS NOT NULL, crc.create_date, c.create_date) as last_edit_date, IF(crc.user_id IS NULL, 1, 0) as waiting
				FROM customer_requests c
				LEFT JOIN customer_request_comments crc ON crc.customer_request_id = c.id AND crc.id IN 
				(
					SELECT MAX(id)
					FROM customer_request_comments
					GROUP BY customer_request_id
				) 
				WHERE c.customer_id = ?
			) as tab
		', array($customer_id))->current()->count;
	}
}
