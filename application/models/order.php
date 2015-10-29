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
 * Order is used to collect and report costs and revenues according to well-defined purposes
 * 
 * @author Michal Kliment
 * @package Model
 * 
 * @property integer $id
 * @property string $name
 * @property integer $state
 * @property string $comment
 * @property ORM_Iterator $external_ids
 */
class Order_Model extends ORM
{
	protected $has_and_belongs_to_many = array('external_ids');
	
	/**
	 * Order is planned
	 */
	const STATE_PLANNED = 1;
	
	/**
	 * Order started
	 */
	const STATE_STARTED = 2;
	
	/**
	 * Order is submitted to purchaser
	 */
	const STATE_SUBMITTED = 3;
	
	/**
	 * Order is closed
	 */
	const STATE_CLOSED = 4;
	
	/**
	 * Array with states of order
	 * 
	 * @var array 
	 */
	private static $states = array
	(
		self::STATE_PLANNED		=> 'planned',
		self::STATE_STARTED		=> 'started',
		self::STATE_SUBMITTED	=> 'submitted',
		self::STATE_CLOSED		=> 'closed'
	);
	
	/**
	 * Returns all states of order
	 * 
	 * @author Michal Kliment
	 * @return array
	 */
	public static function get_states()
	{
		return array_map('__', self::$states);
	}
	
	/**
	 * Returns state
	 * 
	 * @author Michal Kliment
	 * @param integer $state
	 * @return string
	 */
	public static function get_state($state)
	{
		if (array_key_exists($state, self::$states))
		{
			return __(self::$states[$state]);
		}
		else
		{
			return NULL;
		}
	}
	
	/**
	 * Returns object as string
	 * 
	 * @author Michal Kliment
	 * @return string
	 */
	public function __toString()
	{
		return $this->name;
	}
	
	/**
	 * Gets all orders
	 * 
	 * @author Michal Kliment
	 * @param type $limit_from
	 * @param type $limit_results
	 * @param type $order_by
	 * @param type $order_by_direction
	 * @param type $filter_sql
	 * @return type
	 */
	public function get_all_orders($limit_from = NULL, $limit_results = NULL,
			$order_by = NULL, $order_by_direction = NULL, $filter_sql = '')
	{
		$where = "";
		$limit = "";
		$order = "";
		
		if ($filter_sql != "")
			$where = "WHERE $filter_sql";
		
		if (!is_null($limit_from) && !is_null($limit_results))
			$limit = "LIMIT $limit_from, $limit_results";
		
		if (!is_null($order_by) && !is_null($order_by_direction))
			$order = "ORDER BY $order_by $order_by_direction";
		
		return $this->db->query("
			SELECT *
			FROM orders o
			$where
			$order
			$limit
		");
	}
	
	/**
	 * Counts all orders
	 * 
	 * @author Michal Kliment
	 * @param type $filter_sql
	 * @return type
	 */
	public function count_all_orders($filter_sql = '')
	{
		return $this->get_all_orders(NULL, NULL, NULL, NULL, $filter_sql)
			->count();
	}
}

