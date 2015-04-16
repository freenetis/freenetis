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
 * Contracts are used for evidence relationships with members/costumers
 * 
 * @author Michal Kliment
 * @package Model
 * 
 * @property integer $id
 * @property integer $member_id
 * @property Member_Model $member
 * @property string $number
 * @property date $start_date
 * @property date $end_date
 * @property integer $duration
 * @property boolean $auto_switch_to_indefinite
 * @property ORM_Iterator $files
 */
class Contract_Model extends ORM
{
	protected $belongs_to = array('member');
	
	protected $has_and_belongs_to_many = array('files');
	
	public function __toString()
	{
		$val = '';
		
		if ($this->number)
			$val .= __('n.') . ' ' . $this->number . ' (';
		
		$val .= date::pretty($this->start_date) . ' - ';
		
		if ($this->duration)
			$val .= date::pretty($this->end_date);
		else
			$val .= '???';
		
		if ($this->number)
			$val .= ')';
		
		return $val;
	}
	
	/**
	 * Returns all contracts
	 * 
	 * @author Michal Kliment
	 * @param type $sql_offset
	 * @param type $limit_results
	 * @param type $order_by
	 * @param type $order_by_direction
	 * @param type $filter_sql
	 * @return type
	 */
	public function get_all_contracts(
		$sql_offset = NULL, $limit_results = NULL, $order_by = NULL,
		$order_by_direction = NULL, $filter_sql = '')
	{
		$where = "";
		
		if ($filter_sql != '')
			$where = "WHERE $filter_sql";
		
		$order = "";
		
		if (!is_null($order_by) && !is_null($order_by_direction))
			$order = "ORDER BY $order_by $order_by_direction";
		
		$limit = "";
		
		if (!is_null($sql_offset) && !is_null($limit_results))
			$limit = "LIMIT  $sql_offset, $limit_results";
		
		return $this->db->query("
			SELECT *
			FROM
			(
				SELECT
					c.id,
					m.id AS member_id,
					m.name AS member_name,
					IFNULL(c.number, '') AS number,
					start_date,
					end_date,
					duration,
					auto_switch_to_indefinite
				FROM contracts c
				LEFT JOIN members m ON c.member_id = m.id
			) c
			$where
			$order
			$limit
		");
	}
	
	/**
	 * Counts all contracts
	 * 
	 * @author Michal Kliment
	 * @param type $filter_sql
	 * @return type
	 */
	public function count_all_contracts($filter_sql = '')
	{
		return $this->get_all_contracts(NULL, NULL, NULL, 
			NULL, $filter_sql)->count();
	}
	
	/**
	 * Returns all contracts belong to given member
	 * 
	 * @author Michal Kliment
	 * @param type $member_id
	 * @return type
	 */
	public function get_all_contracts_by_member($member_id)
	{		
		return $this->db->query("
			SELECT *
			FROM
			(
				SELECT
					c.id,
					m.id AS member_id,
					m.name AS member_name,
					IFNULL(c.number, '') AS number,
					start_date,
					end_date,
					duration,
					auto_switch_to_indefinite
				FROM contracts c
				LEFT JOIN members m ON c.member_id = m.id
			) c
			WHERE c.member_id = ?
			ORDER BY start_date
		", $member_id);
	}
	
	/**
	 * Returns select list
	 * 
	 * @author Michal Kliment
	 * @return array
	 */
	public function select_list()
	{
		$list = array();
		
		$contracts = $this
			->orderby('start_date')
			->find_all();
		
		foreach ($contracts as $contract)
		{
			$list[$contract->id] = $contract;
		}
		
		return $list;
	}
}
