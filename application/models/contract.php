<?php

use Mpdf\Tag\Address;

defined('SYSPATH') or die('No direct script access.');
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
 * @property int $signed
 * @property date $start_date
 * @property date $end_date
 * @property integer $duration
 * @property boolean $auto_switch_to_indefinite
 * @property string $remote_access_hash
 * @property string $comment
 * @property string $data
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
	
	/**
	 * Type for amendment_member_edit of contract
	 */
	const TYPE_AMENDMENT_MEMBER_EDIT	= 3;

	/**
	 * Type of amendment for new fee/service activation
	 */
	const TYPE_AMENDMENT_FEE_ACTIVATION = 4;

	private static $enum_types = array
	(
		self::TYPE_CONTRACT => 'Contract',
		self::TYPE_AMENDMENT => 'Basic amendment',
		self::TYPE_AMENDMENT_MEMBER_EDIT => 'Member edit amendment',
		self::TYPE_AMENDMENT_FEE_ACTIVATION => "Fee/service activation",
	);

	/**
	 * Returns enum type
	 * 
	 * @param int $type
	 * 
	 * @return string
	 */
	public static function get_contract_type($type)
	{
		if(!array_key_exists($type, self::$enum_types))
		{
			return NULL;
		}

		return __(self::$enum_types[$type]);
	}


	/** AMENDMEMT MEMBER EDIT DATA TYPE = PREVIOUS */
	const DATA_TYPE_PREVIOUS = 1;
	/** AMENDMEMT MEMBER EDIT DATA TYPE = CURRENT */
	const DATA_TYPE_CURRENT = 2;
	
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
	const TYPE_AMENDMENT_EDIT = 5;
	
	/*
	* Array with contract views for export
	* 
	* $var array
	*/
	public static $templates = array
	(
		self::TYPE_MINIWIFI     	=>  'contract_html_miniwifi',  
		self::TYPE_MINIOPT      	=>  'contract_html_miniopt',
		self::TYPE_WIFI         	=>  'contract_html_wifi',
		self::TYPE_OPT          	=>  'contract_html_opt',
		self::TYPE_AMENDMENT_EDIT 	=>  'contract_html_amendment_edit',
		self::TYPE_AMENDMENT_FEE_ACTIVATION => 'contract_html_fee_activation',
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
		self::TYPE_AMENDMENT_MEMBER_EDIT => "Amendment personal data change",
		self::TYPE_AMENDMENT_FEE_ACTIVATION => 'Amendment fee/service activation',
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
	 * Creates/edits amendment with changes of member detail info
	 * Just edit amendment, if last amendment is not signed yet
	 * 
	 * Data = array('key' => ['prev' => $val1, 'curr' => $val2])
	 * 
	 * Valid data keys - email, phone, name, address_point_id, address_point_domicile_id, 
	 * 
	 * @param int $member_id
	 * @param int $contract_id
	 * @param array $data
	 */
	public function make_member_edit_amendment($member_id, $contract_id, $data)
	{
		$member = new Member_Model($member_id);
		$contract = new Contract_Model($contract_id);

		if(!$member->id)
		{
			throw new Exception('Invalid member.');
		}

		if(!$contract->id)
		{
			throw new Exception('Invalid contract.');
		}

		if($contract->type !== self::TYPE_CONTRACT)
		{
			throw new Exception('Invalid contract type.');
		}

		$valid_keys = array
		(
			'email', 'phone', 'name', 'address_point_id', 'address_point_domicile_id', 'order_number',
			'organization_identifier', 'vat_organization_identifier', 'identity_card_number', 'birth_certificate_number'
		);

		// Try to find existing UNSIGNED amendment
		$exists = $this->db->query('
			SELECT *
			FROM contracts 
			WHERE type = ? AND member_id = ? AND signed IS NULL
			ORDER BY id DESC
			LIMIT 1
		', array(self::TYPE_AMENDMENT_MEMBER_EDIT, $member_id))->current();

		$amendment = new Contract_Model($exists ? $exists->id : NULL);

		// Find all diffs from last sumbited change
		$prev_values = self::get_amendment_member_data($amendment, self::DATA_TYPE_PREVIOUS);
		$curr_values = self::get_amendment_member_data($amendment, self::DATA_TYPE_CURRENT);

		foreach($data as $key => $vals)
		{
			if(!in_array($key, $valid_keys) || !is_array($vals) ||
				!array_key_exists('prev', $vals) || !array_key_exists('curr', $vals))
			{
				continue;
			}

			if(!array_key_exists($key, $prev_values))
			{
				$prev_values[$key] = trim(strval($vals['prev']));
			}

			$curr_values[$key] = trim(strval($vals['curr']));
		}

		// Make final array
		$final = [];

		foreach($prev_values as $key => $val)
		{
			if(array_key_exists($key, $curr_values) && $val !== $curr_values[$key])
			{
				$final[$key] = array
				(
					'prev' => $val,
					'curr' => $curr_values[$key]
				);
			}
		}

		// Check final data
		if(!empty($final))
		{
			// Save final amendment
			$amendment->member_id = $member->id;
			$amendment->contract_id = $contract->id;
			$amendment->type = self::TYPE_AMENDMENT_MEMBER_EDIT;
			$amendment->number = NULL;
			$amendment->signed = NULL;
			$amendment->start_date = $amendment->start_date ? $amendment->start_date : date('Y-m-d');
			$amendment->end_date = $contract->end_date;
			$amendment->duration = $contract->duration;
			$amendment->auto_switch_to_indefinite = $contract->auto_switch_to_indefinite;
			$amendment->data = json_encode($final);

			$amendment->save_throwable();

			if($exists && $exists->id)
			{
				status::success(
					__('Amendment %s was edited', array(html::anchor('contracts/show/' . $amendment->id, $amendment->id))) 
					. " - " . __("ready for sign."));
			}
			else
			{
				status::success(
					__('New amendment %s was created', array(html::anchor('contracts/show/' . $amendment->id, $amendment->id))) 
					. " - " . __("ready for sign."));
			}
		}
		else
		{
			// If no changes, then delete amendment
			$amendment->delete_throwable();
			status::success(__('Amendment was deleted') . " - " . __("no changes found."));
		}
	}

	/**
	 * Returns values from amendment data
	 * 
	 * @param Contract_Model $amendment
	 * @param int $type
	 * 
	 * @return array
	 */
	public static function get_amendment_member_data($amendment, $type)
	{
		$valid_keys = array
		(
			'email', 'phone', 'name', 'address_point_id', 'address_point_domicile_id', 'order_number',
			'organization_identifier', 'vat_organization_identifier', 'identity_card_number', 'birth_certificate_number'
		);

		if(!$amendment || !$amendment->id || !$amendment->data)
		{
			return array();
		}

		$data = json_decode($amendment->data, TRUE);

		if(!is_array($data))
		{
			return array();
		}

		$result = [];

		if($type === self::DATA_TYPE_PREVIOUS)
		{
			foreach($valid_keys as $key)
			{
				if(!array_key_exists($key, $data) || !is_array($data[$key]) || !array_key_exists('prev', $data[$key]))
				{
					continue;
				}

				$result[$key] = $data[$key]['prev'];
			}
		}
		else if ($type === self::DATA_TYPE_CURRENT)
		{
			foreach($valid_keys as $key)
			{
				if(!array_key_exists($key, $data) || !is_array($data[$key]) || !array_key_exists('curr', $data[$key]))
				{
					continue;
				}

				$result[$key] = $data[$key]['curr'];
			}
		}

		return $result;
	}


	/**
	 * Returns values from amendment data
	 * 
	 * @param Contract_Model $amendment
	 * @param int $ap_to_string - Transform address_point to string
	 * 
	 * @return array
	 */
	public static function get_all_amendment_member_data($amendment, $ap_to_string = FALSE)
	{
		$valid_keys = array
		(
			'email', 'phone', 'name', 'address_point_id', 'address_point_domicile_id', 'order_number',
			'organization_identifier', 'vat_organization_identifier', 'identity_card_number', 'birth_certificate_number'
		);

		if(!$amendment || !$amendment->id || !$amendment->data)
		{
			return array();
		}

		$data = json_decode($amendment->data, TRUE);

		if(!is_array($data))
		{
			return array();
		}

		$result = [];

		foreach($valid_keys as $key)
		{
			if(!array_key_exists($key, $data) || !is_array($data[$key]) || !array_key_exists('prev', $data[$key]) || !array_key_exists('curr', $data[$key]))
			{
				continue;
			}

			$prev = $data[$key]['prev'];
			$curr = $data[$key]['curr'];

			if($ap_to_string && in_array($key, ['address_point_id', 'address_point_domicile_id']))
			{
				$ap_prev = new Address_point_Model($prev);
				$ap_curr = new Address_point_Model($curr);

				$prev = $ap_prev->to_str();
				$curr = $ap_curr->to_str();
			}

			if($prev == $curr)
			{
				continue;
			}

			$result[] = (object)array
			(
				'type' => $key,
				'previous_state' => $prev,
				'current_state' => $curr 
			);
		}

		return $result;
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
	 * @return Contract_Model
	 */
	public function get_active_contract_by_member($member_id)
	{
		$row = $this->db->query('
			SELECT *
			FROM contracts
			WHERE member_id = ? AND ((? BETWEEN start_date AND end_date) OR (? > start_date AND auto_switch_to_indefinite = 1))
			ORDER BY auto_switch_to_indefinite DESC, end_date DESC
			LIMIT 1
		', array($member_id, date('Y-m-d H:i:s'), date('Y-m-d H:i:s')))->current();

		if($row)
		{
			if($row->contract_id)
				return new Contract_Model($row->contract_id);
			else
				return new Contract_Model($row->id);
		}

		return new Contract_Model();
	}
}
