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
 * @property integer $address_point_id
 * @property Address_point_Model $address_point
 * @property integer $type
 * @property string $number
 * @property int $signed
 * @property string $start_date
 * @property string $end_date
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
	 * Type for amendment public IP
	 */
	const TYPE_AMENDMENT_PUBLIC_IP	= 4;
	
	/**
	 * Type for amendment - tariff change
	 */
	const TYPE_AMENDMENT_TARIFF_CHANGE	= 5;
	
	/**
	 * Type for amendment - device replacement
	 */
	const TYPE_AMENDMENT_DEVICE_REPLACEMENT	= 6;


	/**
	 * Specifies, which types are INTERNAL
	 * - INTERNAL type amendments should be for example hidden during adding new fee
	 * 
	 * @return bool
	 */
	public static function is_internal_type($type)
	{
		return $type === self::TYPE_AMENDMENT_MEMBER_EDIT;
	}

	/**
	 * Returns enum type
	 * 
	 * @param int $type
	 * 
	 * @return string
	 */
	public static function get_contract_type($type)
	{
		if(!array_key_exists($type, self::$types))
		{
			return NULL;
		}

		return __(self::$types[$type]);
	}

	/** AMENDMEMT MEMBER EDIT DATA TYPE = PREVIOUS */
	const DATA_TYPE_PREVIOUS = 1;
	/** AMENDMEMT MEMBER EDIT DATA TYPE = CURRENT */
	const DATA_TYPE_CURRENT = 2;
	
	protected $belongs_to = array('member', 'contract', 'address_point');
	
	protected $has_many = array('contracts');
	
	protected $has_and_belongs_to_many = array
	(
		'contracts_scans' => 'files'
	);
        
	/*
	* Contract template types
	*/
	const TEMPLATE_TYPE_INTERNET = 1;
	const TEMPLATE_TYPE_PUBLIC_IP = 2;
	const TEMPLATE_TYPE_TARIFF_CHANGE_INTERNET = 3;
	const TEMPLATE_TYPE_INTERNET_INDIVIDUAL = 4;
	const TEMPLATE_TYPE_AMENDMENT_EDIT = 5;
	const TEMPLATE_TYPE_DEVICE_REPLACEMENT = 6;
	const TEMPLATE_TYPE_CONTRACT_TERMINATION = 7;

	public static $enum_template_types = array
	(
		self::TEMPLATE_TYPE_INTERNET     	=>  'Internet contract', 
		self::TEMPLATE_TYPE_INTERNET_INDIVIDUAL =>  'Internet contract - individual', 
		self::TEMPLATE_TYPE_PUBLIC_IP		=>  'Amendment - public IP',
		self::TEMPLATE_TYPE_TARIFF_CHANGE_INTERNET	=> 	'Amendment - internet tariff change',
		self::TEMPLATE_TYPE_AMENDMENT_EDIT  =>  'Amendment - personal data change',
		self::TEMPLATE_TYPE_DEVICE_REPLACEMENT => 'Amendment - device replacement',
		self::TEMPLATE_TYPE_CONTRACT_TERMINATION => 'Contract termination'
	);

	/**
	 * Checks, if template is fee based
	 * 
	 * @return bool
	 */
	public static function template_is_fee_based($template_type)
	{
		return $template_type == self::TEMPLATE_TYPE_INTERNET ||
		    $template_type == self::TEMPLATE_TYPE_INTERNET_INDIVIDUAL ||
			$template_type == self::TEMPLATE_TYPE_PUBLIC_IP || 
			$template_type == self::TEMPLATE_TYPE_TARIFF_CHANGE_INTERNET || 
			$template_type == self::TEMPLATE_TYPE_DEVICE_REPLACEMENT || 
			$template_type == self::TEMPLATE_TYPE_CONTRACT_TERMINATION;
	}

	/**
	 * Returns all valid templates for given contract id
	 * 
	 * @param int $contract_id
	 * 
	 * @return Database_Result|array
	 */
	public function get_valid_templates($contract_id = NULL)
	{
		$contract = new Contract_Model($contract_id === null ? $this->id : $contract_id);

		if(!$contract->id)
		{
			return [];
		}

		// Internal template
		if($contract->type == self::TYPE_AMENDMENT_MEMBER_EDIT)
		{
			return [self::TEMPLATE_TYPE_AMENDMENT_EDIT];
		}

		$templates = array_filter(self::$enum_template_types, 
			function($a) {return Contract_Model::template_is_fee_based($a);}, 
			ARRAY_FILTER_USE_KEY);

		if(!$contract->end_date && isset($templates[self::TEMPLATE_TYPE_CONTRACT_TERMINATION]))
		{
			unset($templates[self::TEMPLATE_TYPE_CONTRACT_TERMINATION]);
		}

		$result = [];
		foreach($templates as $k => $v)
		{
			$templates[$k] = str_replace(';', ',', Settings::get('contract_template_' . $k . '_fees'));

			if (empty($templates[$k]))
			{
				continue;
			}

			$is_valid = $this->db->query(
				"SELECT f.*
				FROM fees f
				JOIN members_fees mf ON mf.fee_id = f.id AND mf.contract_id = ?
				WHERE f.type_id IN (" . $templates[$k] . ")"
			, array($contract->id))->current();

			if(($is_valid && $is_valid->id))
			{
				$result[] = $k;
			}
		}

		if(!count($result))
		{
			// Add non-fee based if not found
			return array_keys(array_filter(self::$enum_template_types, function($a) {
				return !Contract_Model::template_is_fee_based($a) && $a != self::TEMPLATE_TYPE_AMENDMENT_EDIT;
			}, ARRAY_FILTER_USE_KEY));
		}

		return $result;
	}
	
	/*
	* Array with contract views for export
	* 
	* $var array
	*/
	public static $templates = array
	(
		self::TEMPLATE_TYPE_INTERNET     	=>  'contract_html_internet',  
		self::TEMPLATE_TYPE_INTERNET_INDIVIDUAL =>  'contract_html_internet_individual',  
		self::TEMPLATE_TYPE_PUBLIC_IP		=>  'contract_html_public_ip',
		self::TEMPLATE_TYPE_AMENDMENT_EDIT 	=>  'contract_html_amendment_edit',
		self::TEMPLATE_TYPE_TARIFF_CHANGE_INTERNET	=> 	'contract_html_tariff_change_internet',
		self::TEMPLATE_TYPE_DEVICE_REPLACEMENT => 'contract_html_device_replacement',
		self::TEMPLATE_TYPE_CONTRACT_TERMINATION => 'contract_html_contract_termination'
	);

	/**
	 * Returns template type by name
	 * 
	 * @param string $name
	 * 
	 * @return int|null
	 */
	public static function get_template_by_name($name)
	{
		if(in_array($name, self::$templates))
		{
			return array_flip(self::$templates)[$name];
		}
		return null;
	}

	/**
	 * Returns all template types
	 * 
	 * @var array
	 */
	public static function get_all_template_types()
	{
		return array_keys(self::$templates);
	}
        
	/**
	 * Array with all types
	 * 
	 * @var array 
	 */
	private static $types = array
	(
		self::TYPE_CONTRACT		=> 'Contract',
		self::TYPE_AMENDMENT	=> 'Amendment',
		self::TYPE_AMENDMENT_PUBLIC_IP	=> 'Amendment - public ip',
		self::TYPE_AMENDMENT_TARIFF_CHANGE => 'Amendment - internet tariff change',
		self::TYPE_AMENDMENT_MEMBER_EDIT => "Amendment - personal data change",
		self::TYPE_AMENDMENT_DEVICE_REPLACEMENT => "Amendment - device replacement"
	);
	
	/**
	 * Specifies, which contract types cannot be manually selected
	 * 
	 * @var array
	 */
	private static $internal_types = array
	(
		self::TYPE_AMENDMENT_MEMBER_EDIT
	);

	/**
	 * Defines contract shards, such as "Terms and conditions", ...
	 */
	const TEMPLATE_SHARD_FEES					   = 'fees';
	const TEMPLATE_SHARD_FOOTER					   = 'footer';
	const TEMPLATE_SHARD_INFOTABLE				   = 'infotable';
	const TEMPLATE_SHARD_INSTALL_PRICE			   = 'install_price';
	const TEMPLATE_SHARD_INSTALL_PRICE_INDIVIDUAL  = 'install_price_individual';
	const TEMPLATE_SHARD_LOGO					   = 'logo';
	const TEMPLATE_SHARD_PROTOCOL				   = 'protocol';
	const TEMPLATE_SHARD_TERMS_AND_CONDITIONS 	   = 'terms_conditions';
	const TEMPLATE_SHARD_TEXT_1 				   = 'text_1';
	const TEMPLATE_SHARD_TEXT_2 				   = 'text_2';

	/**
	 * Valid shard?
	 */
	private static $valid_contract_shards = array
	(
		self::TEMPLATE_SHARD_FEES,
		self::TEMPLATE_SHARD_FOOTER,
		self::TEMPLATE_SHARD_INFOTABLE,
		self::TEMPLATE_SHARD_INSTALL_PRICE,
		self::TEMPLATE_SHARD_INSTALL_PRICE_INDIVIDUAL,
		self::TEMPLATE_SHARD_LOGO,
		self::TEMPLATE_SHARD_PROTOCOL,
		self::TEMPLATE_SHARD_TERMS_AND_CONDITIONS,
		self::TEMPLATE_SHARD_TEXT_1,
		self::TEMPLATE_SHARD_TEXT_2,
	);

	/**
	 * Contract shard paths
	 */
	public static $contract_shard_paths = array
	(
		self::TEMPLATE_SHARD_FEES => 'shards/fees',
		self::TEMPLATE_SHARD_FOOTER => 'shards/footer',
		self::TEMPLATE_SHARD_INFOTABLE => 'shards/detail_table',
		self::TEMPLATE_SHARD_INSTALL_PRICE => 'shards/install_price',
		self::TEMPLATE_SHARD_INSTALL_PRICE_INDIVIDUAL => 'shards/install_price_individual',
		self::TEMPLATE_SHARD_LOGO => 'shards/logo',
		self::TEMPLATE_SHARD_PROTOCOL => 'shards/protocol',
		self::TEMPLATE_SHARD_TERMS_AND_CONDITIONS => 'shards/terms_and_conditions',
		self::TEMPLATE_SHARD_TEXT_1 => "shards/text_1",
		self::TEMPLATE_SHARD_TEXT_2 => "shards/text_2"
	);

	/**
	 * Shards, which can be exported independently
	 */
	public static $contract_shard_export = array
	(
		self::TEMPLATE_SHARD_TERMS_AND_CONDITIONS 	=> 'General terms and conditions',
		self::TEMPLATE_SHARD_PROTOCOL				=> 'Installation protocol'
	);


	/**
	 * Returns all types
	 * 
	 * @author Michal Kliment
	 * @return array
	 */
	public static function get_types($include_internal = true)
	{
		if($include_internal)
		{
			return array_map('__', self::$types);
		}
		
		return array_map('__', array_filter(self::$types, function($a){
			return !in_array($a, self::$internal_types);
		},  ARRAY_FILTER_USE_KEY));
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

		$type_id = !$this->type && $this->contract_id ? self::TYPE_AMENDMENT : $this->type; 

		$type = array_key_exists($type_id, self::$types) ? __(self::$types[$type_id]) : '';

		if ($type)
			$val = "*$type*: ";
		
		if ($this->number)
			$val .= __('n.') . ' ' . $this->number . ' (&#8227; ';
		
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
	 * @return Mysql_Result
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
	 * Returns address point assigned to current contract
	 * Following options are returned based on priority corresponding to following order:
	 * - 1) Contract assigned address point
	 * - 2) Address point of parent contract (if exists)
	 * - 3) Member's address point
	 * 
	 * @return Address_point_Model
	 */
	public function get_assigned_address_point()
	{
		if(!$this->id)
		{
			return new Address_point_Model();
		}

		if($this->address_point_id)
		{
			return $this->address_point;
		}

		if($this->contract_id && $this->contract->address_point_id)
		{
			return $this->contract->address_point;
		}

		return $this->member->address_point;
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
				!array_key_exists('prev', $vals) || !array_key_exists('curr', $vals) ||
				($vals['prev'] == $vals['curr']))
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
			if ($amendment->id)
			{
				// If no changes, then delete amendment
				$amendment->delete_throwable();
				status::success(__('Amendment was deleted') . " - " . __("no changes found."));
			}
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
			// Hide internal amendments
			if(self::is_internal_type($contract->type))
			{
				continue;
			}

			$list[$contract->id] = $contract;
		}
		
		return $list;
	}

	/**
	 * Returns all assigned OKU codes
	 * 
	 * @author Jakub Juracka
	 * 
	 * @return Mysql_Result|null
	 */
	public function get_assigned_oku_codes()
	{
		if(!$this->id)
		{
			return null;
		}

		return $this->db->query("
			SELECT mf.id, f.type_id, f.name, mf.oku_code, mf.activation_date, mf.deactivation_date,
				CONCAT(f.name, ' [', et.value ,']', ' (', mf.activation_date, ' - ', mf.deactivation_date, ')') as description
			FROM members_fees mf
			JOIN fees f ON f.id = mf.fee_id
			JOIN enum_types et ON et.id = f.type_id
			LEFT JOIN (
				SELECT mf.id, f.type_id, mf.deactivation_date
				FROM members_fees mf 
				JOIN fees f ON f.id = mf.fee_id 
				WHERE contract_id = ?
			) as mf2 ON mf2.type_id = f.type_id AND mf.deactivation_date < mf2.deactivation_date
			WHERE mf.contract_id = ? AND mf2.deactivation_date IS NULL
			ORDER BY activation_date ASC
		", array($this->id, $this->id));
	}

	/**
	 * Checks, if given contract has any amendments
	 *
	 * @param int $contract_id description
	 * @return boolean
	 */
	public function has_any_amendments($contract_id = NULL)
	{
		if (empty($contract_id)  && isset($this) && $this->id)
		{
			$contract_id = $this->id;
		}

		$amendments = $this->where('contract_id', $contract_id)->orderby('start_date', 'desc')->find_all();

		return $amendments->count() > 0;
	}

	/**
	 * @return Contract_Model[]
	 */
	public function get_all_assigned_amendments($contract_id = NULL)
	{
		if (empty($contract_id)  && isset($this) && $this->id)
		{
			$contract_id = $this->id;
		}

		return $this->where('contract_id', $contract_id)->orderby('start_date', 'desc')->find_all();
	}

	public function get_end_date($contract_id = NULL)
	{
		if (empty($contract_id)  && isset($this) && $this->id)
		{
			$contract_id = $this->id;
		}

		$amendments = $this->where('contract_id', $contract_id)->orderby('end_date', 'desc')->find_all();
		$contract = $this->find($contract_id);

		if($amendments->count() == 0 || (
			$contract->end_date && $contract->end_date !== '2033-12-31' &&
			strtotime($amendments->current()->end_date) < strtotime($contract->end_date))
			)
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
	 * Returns contract HTML shards
	 * 
	 * @param int $shard_type
	 * 
	 * @return string
	 */
	public static function get_contract_shard($shard_type, $var_data = [], $contract_type = self::TYPE_CONTRACT)
	{
		if(!in_array($shard_type, self::$valid_contract_shards))
		{
			return '';
		}

		$path = self::$contract_shard_paths[$shard_type];

		$v = new View('contracts/'.$path);
		$v->contract_type = $contract_type;

		foreach($var_data as $key => $val)
		{
			$v->$key = $val;
		}

		return $v->__toString();
	}

	/**
	 * Computes total fee (without VAT) assigned to the given contract
	 * 
	 * @param int $contract_id
	 * @param bool $include_amendments
	 * 
	 * @return float|false - False, if error contract not exists
	 */
	public function sum_contract_fees($contract_id = NULL, $refer_contract_id = NULL, $include_amendments = true, $start_date = NULL)
	{
		if(!$contract_id)
		{
			$contract_id = $this->id;
		}

		$c = new Contract_Model($contract_id);

		if(!$c->id)
		{
			return False;
		}

		$ref = new Contract_Model($refer_contract_id);

		if ($start_date === NULL)
			$start_date = $ref->id ? $ref->start_date : $c->start_date;

		if($include_amendments)
			return $this->db->query(
				'SELECT SUM(amount) as total_fee
				FROM (SELECT DISTINCT mf.*
					FROM members_fees mf
					JOIN (
						SELECT *
						FROM contracts
						WHERE contract_id = ?
						) as c ON c.id = mf.contract_id OR mf.contract_id = ?
					WHERE mf.invoicing = 1 
						AND mf.activation_date <= ? AND mf.deactivation_date > ?
					) as t
				'
			, array($c->id, $c->id, $start_date, $start_date))->current()->total_fee;
		else
			return $this->db->query(
				'SELECT SUM(amount) as total_fee
				FROM (SELECT DISTINCT mf.*
					FROM members_fees mf
					WHERE mf.invoicing = 1 AND mf.contract_id = ?
						AND mf.activation_date <= ? AND mf.deactivation_date > ?
					) as t
				'
			, array($c->id, $start_date, $start_date))->current()->total_fee;
	}


}
