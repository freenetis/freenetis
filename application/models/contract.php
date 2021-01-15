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
 * @property integer $contract_id
 * @property Contract_Model $contract
 * @property integer $type
 * @property string $number
 * @property date $start_date
 * @property date $end_date
 * @property integer $duration
 * @property boolean $auto_switch_to_indefinite
 * @property string $remote_access_hash
 * @property string $comment
 * @property ORM_Iterator $files
 */
class Contract_Model extends ORM
{
	/**
	 * Type for original contract
	 */
	const TYPE_CONTRACT		= 1;
	
	/**
	 * Type for amendment of contract
	 */
	const TYPE_AMENDMENT	= 2;
	
	protected $belongs_to = array('member', 'contract');
	
	protected $has_many = array('contracts');
	
	protected $has_and_belongs_to_many = array
	(
		'contracts_scans' => 'files'
	);
        
	/*
		* Contract types
		*/
	const TYPE_MINIWIFI = 1;
	const TYPE_MINIOPT = 2;
	const TYPE_WIFI = 3;
	const TYPE_OPT = 4;

	/*
		* Array with contract views for export
		* 
		* $var array
		*/
	public static $templates = array
	(
			self::TYPE_MINIWIFI     =>  'contract_html_miniwifi',  
			self::TYPE_MINIOPT      =>  'contract_html_miniopt',
			self::TYPE_WIFI         =>  'contract_html_wifi',
			self::TYPE_OPT          =>  'contract_html_opt'
	);
        
	/**
	 * Array with all types
	 * 
	 * @var array 
	 */
	private static $types = array
	(
		self::TYPE_CONTRACT		=> 'Contract',
		self::TYPE_AMENDMENT	=> 'Amendment',
	);
	
	/**
	 * Returns all types
	 * 
	 * @author Michal Kliment
	 * @return array
	 */
	public static function get_types()
	{
		return array_map('__', self::$types);
	}
	
	/**
	 * Prints ORM object as string
	 * 
	 * @author Michal Kliment
	 * @return string
	 */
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
	public function get_all_contracts_by_member($member_id, $type)
	{		
		return $this->db->query("
			SELECT *
			FROM
			(
				SELECT
					c.id,
					c.member_id,
					IFNULL(c.number, '') AS number,
					c.start_date,
					IFNULL(a.end_date, c.end_date) AS end_date,
					c.duration,
					c.auto_switch_to_indefinite,
					c.type,
					a.amendments_count,
					a.amendments
				FROM contracts c
				LEFT JOIN members m ON c.member_id = m.id
				LEFT JOIN
				(
					SELECT
						a.*,
						COUNT(*) AS amendments_count,
						GROUP_CONCAT(
							a.start_date
							ORDER BY a.start_date
							SEPARATOR '\n'
						) AS amendments
					FROM
					(
						SELECT
							a.*
						FROM contracts a
						WHERE type = ?
						ORDER BY a.start_date DESC
					) a
					GROUP BY a.contract_id
				) a ON a.contract_id = c.id
			) c
			WHERE c.member_id = ? AND c.type = ?
			ORDER BY start_date
		", array
		(
			Contract_Model::TYPE_AMENDMENT,
			$member_id,
			$type
		));
	}
	
	/**
	 * Returns select list
	 * 
	 * @author Michal Kliment
	 * @return array
	 */
	public function select_type_member_list($type = NULL, $member_id = NULL)
	{
		$list = array();
		
		$where = array();
		
		if ($type)
		{	
			$where['type'] = $type;
		}
		
		if ($member_id)
		{
			$where['member_id'] = $member_id;
		}
		
		if (count($where))
		{
			$contracts = $this
				->where($where)
				->orderby('start_date')
				->find_all();
		}
		else
		{
			$contracts = $this
				->orderby('start_date')
				->find_all();
		}
		
		foreach ($contracts as $contract)
		{
			$list[$contract->id] = $contract;
		}
		
		return $list;
	}

	public function has_any_amendments($contract_id = NULL)
	{
		if (empty($contract_id)  && isset($this) && $this->id)
		{
			$contract_id = $this->id;
		}

		$amendments = $this->where('contract_id', $contract_id)->orderby('start_date', 'desc')->find_all();

		return $amendments->count() > 0;
	}

	public function get_end_date($contract_id = NULL)
	{
		if (empty($contract_id)  && isset($this) && $this->id)
		{
			$contract_id = $this->id;
		}

		$amendments = $this->where('contract_id', $contract_id)->orderby('start_date', 'desc')->find_all();

		if ($amendments->count() == 0)
		{
			return $this->find($contract_id)->end_date;
		}

		return $amendments->current()->end_date;
	}
	
	public function is_ending_in_interval($from_time, $to_time)
	{
		return (strtotime($this->end_date) >= $from_time &&
			strtotime($this->end_date) <= $to_time);
	}
	
	public function get_with_pretty_dates()
	{
		$data = arr::to_object($this->as_array());

		$data->start_date = date::pretty($this->start_date);
		$data->end_date = date::pretty($this->end_date);
		
		return $data;
	}

	/**
	 * Returns active contracts for given member
	 * 
	 * @param int $member_id
	 * 
	 * @return ORM_iterator
	 */
	public function get_active_contracts_by_member($member_id)
	{
		return $this->db->query('
			SELECT *
			FROM contracts
			WHERE member_id = ? AND ? BETWEEN start_date AND end_date
		', array($member_id, date('Y-m-d H:i:s')));
	}
}
