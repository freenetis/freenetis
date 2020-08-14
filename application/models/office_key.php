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
 * Office keys model. 
 * 
 * @author Jakub Juračka
 * 
 * @package Model
 * 
 * @property integer $id
 * @property string $name
 * @property integer $office_key_order_id
 * @property integer $address_point_id
 * @property integer $office_key_borrowing_id
 * @property string $note
 * @property integer $key_number - Office identifier
 * @property integer $user_id
 * 
 * @property Address_point_Model $address_point
 * @property Office_key_borrowing_Model $office_key_borrowing
 * @property Office_key_order_Model $office_key_order
 * @property User_Model $user
 */
class Office_key_Model extends ORM
{
	protected $belongs_to = array
	(
		'address_point', 
		'office_key_borrowing',
		'user',
		'office_key_order'
	);

	/**
	 * Returns new key number if available
	 * 
	 * @param int $order_id
	 * 
	 * @return int
	 */
	public function generate_new_key_number($order_id)
	{
		$order = new Office_key_order_Model($order_id);

		if(!$order->id)
		{
			return NULL;
		}

		$all = $this->orderby('key_number')->find_all();
		$current = 1;

		foreach($all as $key)
		{
			if(intval($key->office_key_order_id) !== intval($order_id))
			{
				continue;
			}

			if(intval($key->key_number) === $current)
			{
				$current++;
				continue;
			}
		}

		return $current;
	}


	/**
	 * Checks, if key is currently borrowed
	 * 
	 * @return bool
	 */
	public function is_borrowed()
	{
		if(!$this || !$this->id)
		{
			return NULL;
		}

		return $this->office_key_borrowing->id && !$this->office_key_borrowing->return_datetime;
	}

	/**
	 * Returns number of all keys after filter application
	 * 
	 * @param string $filter_sql
	 * 
	 * @return integer
	 */
	public function count_all_keys($filter_sql = '')
	{
		$where = '';

		if($filter_sql && $filter_sql != '')
		{
			$where = 'WHERE ' . $filter_sql;
		}

		return $this->db->query("
			SELECT COUNT(id) count
			FROM
				(SELECT ok.id, ok.name, ok.address_point_id, ok.office_key_borrowing_id,
				ok.note, ok.key_number, CONCAT(oko.prefix, ok.key_number) full_key_number, ok.datetime, IF(okb.return_datetime IS NULL, 1, 0) as borrowed, CONCAT(u.name, ' ', u.surname) as author,
				CONCAT(IF(s.street IS NULL, t.quarter, s.street), ' ', ap.street_number, ', ', t.town) as address_point, okb.note as borrow_note, oko.name as order_name
					FROM office_keys ok
					LEFT JOIN address_points ap ON ok.address_point_id = ap.id
					LEFT JOIN streets s ON s.id = ap.street_id
					LEFT JOIN towns t ON t.id = ap.town_id
					LEFT JOIN office_key_borrowings okb ON okb.id = ok.office_key_borrowing_id
					LEFT JOIN office_key_orders oko ON oko.id = ok.office_key_order_id
					LEFT JOIN users u ON u.id = okb.user_id
				) as t
			$where
			")->current()->count;
	}


	/**
	 * Function gets list of all physical keys.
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
	public function get_all_keys($sql_offset = 0, $limit_results = 50,
			$order_by = 'id', $order_by_direction = 'asc', $filter_sql = '')
	{
		$where = " WHERE 1 ";
		$limit = $order = '';

		if($order_by)
		{
			if($order_by == 'full_key_number')
			{
				$order = 'ORDER BY `key_number` ' . $order_by_direction;
			}
			else
			{
				$order = 'ORDER BY ' . $this->db->escape_column($order_by) . $order_by_direction;
			}
		}
		
		if ($filter_sql != '')
		{
			$where .= " AND $filter_sql ";
		}
		
		if(intval($limit_results) > 0)
		{
			$limit = "LIMIT " . intval($sql_offset) . "," . intval($limit_results);
		}
		
		return $this->db->query("
			SELECT t.*
			FROM
				(SELECT ok.id, ok.name, ok.address_point_id, ok.office_key_borrowing_id,
				ok.note, ok.office_key_order_id, ok.key_number, CONCAT(oko.prefix, ok.key_number) full_key_number, ok.datetime,
				IF(okb.return_datetime IS NULL AND okb.id IS NOT NULL, 1, 0) as borrowed, CONCAT(u.name, ' ', u.surname) as author,
				okb.user_id as user_id, CONCAT(IF(s.street IS NULL, t.quarter, s.street), ' ', ap.street_number, ', ', t.town) as address_point,
				okb.return_datetime, okb.borrow_datetime, okb.note as borrow_note, oko.name as order_name
					FROM office_keys ok
					LEFT JOIN address_points ap ON ok.address_point_id = ap.id
					LEFT JOIN streets s ON s.id = ap.street_id
					LEFT JOIN towns t ON t.id = ap.town_id
					LEFT JOIN office_key_borrowings okb ON okb.id = ok.office_key_borrowing_id
					LEFT JOIN office_key_orders oko ON oko.id = ok.office_key_order_id
					LEFT JOIN users u ON u.id = okb.user_id
				) as t
			$where
			$order
			$limit"
			);
	}
}
