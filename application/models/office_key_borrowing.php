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
 * Office key borrowings model.
 * 
 * @package Model
 * 
 * @property integer $id
 * @property integer $key_id
 * @property integer $user_id
 * @property string $note
 * @property integer $active
 * @property string $borrow_datetime
 * @property string $return_datetime
 * 
 * @property Ticket_Model $ticket
 * @property User_Model $user
 */

class Office_key_borrowing_Model extends ORM
{       
	protected $belongs_to = array
	(
		'user', 
		'office_key'
	);

	/**
	 * Count all borrowings for given key ID
	 * 
	 * @param int $id
	 * 
	 * @return int|null
	 */
	public function count_borrowings($id)
	{
		if(!$id)
		{
			return null;
		}

		return $this->where('key_id', $id)->count_all();
	}

	/**
	 * Get all possible borrowing authors
	 * 
	 * @return array
	 */
	public function get_all_authors()
	{
		$data = $this->db->query(
			'SELECT DISTINCT o.user_id, CONCAT(u.name, " ", u.surname) as user_name 
			FROM office_key_borrowings o
			JOIN users as u ON u.id = o.user_id'
		);

		$res = [];

		foreach($data as $row)
		{
			$res[$row->user_id] = $row->user_name;
		}

		return $res;
	}

	/**
	 * Returns all borrowings for given settings
	 * 
	 * @param int $id - Key ID
	 * @param int $sql_offset
	 * @param int $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * 
	 */
	public function get_all($id, $sql_offset = 0, $limit_results = NULL, $order_by = 'borrow_datetime', $order_by_direction = 'DESC')
	{
		// Check direction
		if(strtolower($order_by_direction) !== 'desc')
		{
			$order_by_direction = 'ASC';
		}

		$limit = $order = '';
		if($limit_results)
		{
			$limit = 'LIMIT ' . intval($sql_offset) . ',' . $limit_results;
		}

		if($order_by)
		{
			$order = "ORDER BY $order_by $order_by_direction";
		}
		else
		{
			$order = "ORDER BY id $order_by_direction";
		}

		return $this->db->query("
			SELECT b.*, CONCAT(u.name, ' ', u.surname) as user_name
			FROM office_key_borrowings b
			LEFT JOIN users u ON b.user_id = u.id
			WHERE key_id = ?
			$order
			$limit
		", array($id));
	}
	
}   