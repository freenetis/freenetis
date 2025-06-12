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
 * @author Jakub Juračka, Michal Kliment
 * 
 * @package Model
 * 
 * @property integer $id
 * @property string $name
 * @property integer $sequence_id
 * @property Sequence_Model $sequence
 * @property integer $address_point_id
 * @property Address_point_Model $address_point
 * @property integer $key_borrowing_id
 * @property Key_borrowing_Model $key_borrowing
 * @property string $sequence_number
 * @property string $note
 * @property integer $user_id
 * @property User_Model $user
 * @property string $datetime
 */
class Key_Model extends ORM
{
	protected $belongs_to = array
	(
		'sequence',
		'address_point', 
		'key_borrowing',
		'user',
	);

	/**
	 * Get string representation of key
	 * 
	 * @return string
	 */
	public function __toString()
	{
		return $this->id ? $this->name : '';
	}

	
	/**
	 * Get current borrowing for this key
	 * 
	 * @return Key_borrowing_Model
	 */
	public function get_borrowing()
	{
		return ORM::factory('key_borrowing')
			->where('key_id', $this->id)
			->where('return_datetime IS ', NULL)
			->find();
	}

	/**
	 * Check if key is borrowed
	 * 
	 * @author Michal Kliment
	 * @return boolean
	 */
	public function is_borrowed()
	{
		$borrowing = $this->get_borrowing();

		return $borrowing->id ? TRUE : FALSE;
	}

	/**
	 * Borrow the given key
	 * 
	 * @author Michal Kliment
	 * @param integer $user_id - ID of the user borrowing the key
	 * @param string $comment - Note or comment about the borrowing
	 * @return Key_borrowing_Model|boolean - The saved borrowing record or FALSE if the key is not found
	 * 
	 * @throws Exception If saving the borrowing record fails
	 */
	public function borrow($user_id, $comment)
	{
		// check if key exists
		if (!$this->id)
			return FALSE;

		$key_borrow = new Key_borrowing_Model();

		$key_borrow->key_id = $this->id;
		$key_borrow->user_id = $user_id;
		$key_borrow->note = $comment;
		$key_borrow->borrow_datetime = date('Y-m-d H:i:s');

		$key_borrow->save_throwable();

		return $key_borrow;
	}

	/**
	 * Return the given key
	 * 
	 * @author Michal Kliment
	 * @return boolean - Was the state successfully changed?
	 */
	public function return()
	{
		$borrowing = $this->get_borrowing();

		if (!$borrowing->id)
			return FALSE;

		$borrowing->return_datetime = date('Y-m-d H:i:s');
        $borrowing->save_throwable();

		return TRUE;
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
	public function get_all_keys($sql_offset = NULL, $limit_results = NULL,
			$order_by = NULL, $order_by_direction = NULL, $filter_sql = '')
	{
		$where = " WHERE 1 ";
		$limit = $order = '';

		if(!is_null($order_by) && !is_null($order_by_direction))
		{
			$order = 'ORDER BY ' . $this->db->escape_column($order_by) . $order_by_direction;
		}
		
		if ($filter_sql != '')
		{
			$where .= " AND $filter_sql ";
		}
		
		if(!is_null($sql_offset) && !is_null($limit_results))
		{
			$limit = "LIMIT " . intval($sql_offset) . "," . intval($limit_results);
		}
		
		return $this->db->query("
			SELECT *
			FROM
			(
				SELECT
					k.id,
					k.sequence_id,
					s.name AS sequence_name,
					s.prefix AS sequence_prefix,
					s.num_length AS sequence_length,
					k.sequence_number,
					k.name,
					k.note,
					k.address_point_id,
					CONCAT(
						IFNULL(st.street, t.quarter),
						IF(
							IFNULL(ap.street_number, '') <> '',
							CONCAT(' ', ap.street_number),
							''
						), ', ',
						t.town, ' ', t.zip_code
					) AS address_point,
					SUBSTRING_INDEX(
						GROUP_CONCAT(
							kb.user_id
							ORDER BY kb.borrow_datetime DESC
						), ',', 1
					) AS user_id,
					SUBSTRING_INDEX(
						GROUP_CONCAT(
							CONCAT(u.name, ' ', u.surname)
							ORDER BY kb.borrow_datetime DESC
						), ',', 1
					) AS user_name,
					(
						SELECT COUNT(*)
						FROM key_borrowings kb
						WHERE kb.key_id = k.id AND kb.return_datetime IS NULL
					) AS borrowed,
					SUBSTRING_INDEX(
						GROUP_CONCAT(
							IFNULL(kb.note, '')
							ORDER BY kb.borrow_datetime DESC
						), ',', 1
					) AS borrow_note,
					SUBSTRING_INDEX(
						GROUP_CONCAT(
							kb.borrow_datetime
							ORDER BY kb.borrow_datetime DESC
						), ',', 1
					) AS borrow_datetime,
					SUBSTRING_INDEX(
						GROUP_CONCAT(
							IFNULL(kb.return_datetime, '')
							ORDER BY kb.borrow_datetime DESC
						), ',', 1
					) AS return_datetime
				FROM `keys` k
				JOIN sequences s ON k.sequence_id = s.id
				JOIN address_points ap ON ap.id = k.address_point_id
				JOIN towns t ON t.id = ap.town_id
				LEFT JOIN key_borrowings kb ON kb.key_id = k.id
				LEFT JOIN users u ON kb.user_id = u.id
				LEFT JOIN streets st ON ap.street_id = st.id
				GROUP BY k.id
			) k
			$where
			$order
			$limit
		");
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
		return $this->get_all_keys(filter_sql: $filter_sql)
			->count();
	}

	public function get_keys_by_address_point($address_point_id)
	{
		return $this->db->query("
			SELECT
					k.id,
					k.sequence_id,
					s.name AS sequence_name,
					k.sequence_number,
					k.name,
					k.note,
					SUBSTRING_INDEX(
						GROUP_CONCAT(
							kb.user_id
							ORDER BY kb.borrow_datetime DESC
						), ',', 1
					) AS user_id,
					SUBSTRING_INDEX(
						GROUP_CONCAT(
							CONCAT(u.name, ' ', u.surname)
							ORDER BY kb.borrow_datetime DESC
						), ',', 1
					) AS user_name,
					(
						SELECT COUNT(*)
						FROM key_borrowings kb
						WHERE kb.key_id = k.id AND kb.return_datetime IS NULL
					) AS borrowed,
					SUBSTRING_INDEX(
						GROUP_CONCAT(
							IFNULL(kb.note, '')
							ORDER BY kb.borrow_datetime DESC
						), ',', 1
					) AS borrow_note,
					SUBSTRING_INDEX(
						GROUP_CONCAT(
							kb.borrow_datetime
							ORDER BY kb.borrow_datetime DESC
						), ',', 1
					) AS borrow_datetime,
					SUBSTRING_INDEX(
						GROUP_CONCAT(
							IFNULL(kb.return_datetime, '')
							ORDER BY kb.borrow_datetime DESC
						), ',', 1
					) AS return_datetime
			FROM `keys` k
			JOIN sequences s ON k.sequence_id = s.id
			LEFT JOIN key_borrowings kb ON kb.key_id = k.id
			LEFT JOIN users u ON kb.user_id = u.id
			WHERE k.address_point_id = ?
			GROUP BY k.id
		", $address_point_id);
	}
}
