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
 * Defines fees
 *
 * @package Model
 *
 * @property integer $id
 * @property boolean $readonly
 * @property boolean $enabled
 * @property integer $type_id
 * @property Enum_type_Model $type
 * @property string $name
 * @property integer $special_type_id
 * @property double $default_amount
 * @property boolean $default_duration
 * @property boolean $default_invoicing
 * @property boolean $default_invoicing_auto
 * @property integer $default_invoicing_period
 * @property integer $default_invoicing_type
 * @property integer $default_invoicing_grouped_type
 * @property boolean $default_invoicing_with_date
 * @property integer $default_account_assignment_id
 * @property Account_assignment_Model $default_account_assignment
 * @property integer $default_order_id
 * @property Order_Model $default_order
 * @property integer $default_speed_class_id
 * @property Speed_class_Model $default_speed_class
 * @property integer $default_cto_connection_type
 * @property double $default_discount_amount
 * @property string $default_discount_end_date
 * @property integer $default_discount_months
 */
class Fee_Model extends ORM
{
	/** special type constants */
	const MEMBERSHIP_INTERRUPT = 1;

	protected $belongs_to = array
	(
		'default_account_assignment' => 'account_assignment',
		'default_order' => 'order',
		'speed_class',
		'type' => 'enum_type',
		'cto_connection_type'
	);

	protected $has_many = array
	(
		'members_fees',
	);
	
	/** Czech telecommunication Office form data types */
	const CTO_TYPE_ALL = 1;
	const CTO_TYPE_NON_BUSINESS = 2;

	/* Main fees constants */
	const MINIWIFI = 5;
	const MINIOPT = 6;
	const OPT30 = 7;
	const WIFI16 = 8;

	private static $applicant_form_fees = array
	(
		self::MINIWIFI,
		self::MINIOPT,
		self::WIFI16,
		self::OPT30
	);

	/**
	 * Returns whether fee has default time-limited discount
	 *
	 * @author Michal Kliment
	 * @return boolean
	 */
	public function has_default_discount()
	{
		return $this->default_discount_amount !== NULL &&
			$this->default_discount_amount !== '' &&
			($this->default_discount_end_date || $this->default_discount_months);
	}

	/**
	 * Returns array with applicant form fees
	 * 
	 * @author Jakub Juračka
	 * @return array
	 */
	public function get_applicant_form_fee_ids()
	{
		$data = $this->db->query('
			SELECT id 
			FROM fees
			WHERE special_type_id IN ("' . implode('","', self::$applicant_form_fees) . '")
		');

		$res = array();

		foreach($data as $row)
		{
			$res[] = $row->id;
		}

		return $res;
	}

	/**
	 * Prints object as string
	 *
	 * @author Michal Kliment
	 * @return string
	 */
	public function __toString()
	{
		return Fee_Model::get_fee_string($this);
	}
	
	public function is_internet()
	{
		return self::is_fee_internet($this);
	}
	
	public static function is_fee_internet($fee)
	{
		return in_array(
			$fee->type_id,
			explode(';', Settings::get('fee_types_internet'))
		);
	}

	/**
	 * Returns all enabled fee names
	 * 
	 * @return array
	 */
	public static function get_all_fee_names($enabled_only = TRUE)
	{
		$fees = ORM::factory('fee');
		if ($enabled_only)
		{
			$fees->where('enabled', 1);
		}
		$fee_data = $fees->find_all();
		$result = [];

		foreach($fee_data as $fee)
		{
			$result[$fee->id] = $fee->get_name();
		}
		return $result;

	}

	/**
	 * Returns given fee as string
	 * 
	 * @author Michal Kliment
	 */
	public static function get_fee_string($fee)
	{
		if (self::is_fee_internet($fee))
		{
			return vsprintf(
				"%s (%s, %s, %s, %d %s)",
				array
				(
					self::get_fee_name($fee),
					$fee->type->value,
					$fee->cto_connection_type->short_name,
					$fee->speed_class->name,
					$fee->default_amount,
					Settings::get('currency')
				)
			);
		}
		else
		{
			return vsprintf(
				"%s (%d %s)",
				array
				(
					self::get_fee_name($fee),
					$fee->default_amount,
					Settings::get('currency')
				)
			);
		}
	}

	/**
	 * Return name of fee
	 *
	 * @author Michal Kliment
	 * @return string
	 */
	public function get_name()
	{
		return Fee_Model::get_fee_name($this);
	}

	/**
	 * Return name of fee
	 *
	 * @author Michal Kliment
	 * @return string
	 */
	public static function get_fee_name($fee = NULL)
	{
		if ($fee->readonly)
		{
			$name = __($fee->name);
		}
		elseif (!$fee->name)
		{
			$name = ORM::factory('translation')->get_translation(
				($fee->name) ? $fee->name : $fee->type->value
			);
		}
		else
		{
			$name = $fee->name;
		}

		return $name;
	}

	/**
	 * Returns all fees with translated type names
	 *
	 * @author Michal Kliment
	 * @param integer $limit_from
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $filter_sql
	 * @return MySQL_Iterator
	 */
	public function get_all_fees($limit_from = NULL, $limit_results = NULL,
			$order_by = NULL, $order_by_direction = NULL, $filter_sql = '')
	{
		$order = '';
		$limit = '';
		$where = '';

		if (!is_null($order_by) && !is_null($order_by_direction))
		{
			$order = "ORDER BY " . $this->db->escape_column($order_by) . " " . $order_by_direction;
		}

		if (!is_null($limit_from) && !is_null($limit_results))
		{
			$limit = "LIMIT " . intval($limit_from) . ", " . intval($limit_results);
		}

		if ($filter_sql != '')
		{
			$where = "WHERE " . $filter_sql;
		}

		return $this->db->query("
				SELECT
					f.*,
					COUNT(member_fee_id) AS count,
					f.speed_class_id,
					f.speed_class_name,
					f.cto_connection_type_id,
					f.cto_connection_type_name
				FROM
				(
					SELECT
						f.id,
						f.readonly,
						f.special_type_id,
						f.type_id,
						f.default_amount,
						f.name,
						IFNULL(t.translated_term, et.value) as type,
						f.default_duration,
						f.default_invoicing,
						f.default_invoicing_auto,
						f.default_invoicing_period,
						f.default_invoicing_type,
						f.default_invoicing_grouped_type,
						f.default_invoicing_with_date,
						f.default_account_assignment_id,
						f.default_order_id,
						f.enabled,
						mf.id AS member_fee_id,
						f.speed_class_id,
						sc.name AS speed_class_name,
						f.cto_connection_type_id,
						cct.short_name AS cto_connection_type_name,
						f.vat_rate_type
					FROM fees f
					LEFT JOIN members_fees mf ON mf.fee_id = f.id
					LEFT JOIN enum_types et on et.id = f.type_id
					LEFT JOIN translations t on t.original_term = et.value
						and t.lang = ?
					LEFT JOIN speed_classes sc ON f.speed_class_id = sc.id
					LEFT JOIN cto_connection_types cct ON f.cto_connection_type_id = cct.id
					$where
				) f
				LEFT JOIN speed_classes sc ON f.speed_class_id = sc.id
				LEFT JOIN cto_connection_types cct ON f.cto_connection_type_id = cct.id
				GROUP BY f.id
				$order
				$limit
		", Config::get('lang'));
	}

	/**
	 * Counts all fees
	 *
	 * @author Michal Kliment
	 * @param string $filter_sql
	 * @return type
	 */
	public function count_all_fees($filter_sql = '')
	{
		return $this->get_all_fees(NULL, NULL, NULL, NULL, $filter_sql)
			->count();
	}

	/**
	 * Funkce vrací poplatek typu $type, který byl platný k datu $datetime
	 *
	 * @author Tomas Dulik
	 * @param $datetime datum a čas, SQL typ DATETIME
	 * @param $type - textový typ z tabulky enum_types, např. "transfer fee"
	 * @return object obsahující řádek tabulky fees
	 */
	public function get_by_date_type($datetime, $type)
	{
		$result = $this->db->query("
				SELECT fees.*
				FROM fees
				JOIN enum_types ON fees.type_id = enum_types.id
					AND enum_types.value = ?
					AND fees.from <= ?
					AND fees.to >= ?
		", $type, $datetime, $datetime);

		if ($result && $result->count() > 0)
		{
			return $result->current();
		}

		return null;
	}

	/**
	 * Returns all fees belongs to fee type
	 *
	 * @author Michal Kliment
	 * @param numeric $fee_type_id
	 * @return Mysql_Result object
	 */
	public function get_all_fees_by_fee_type_id($fee_type_id)
	{
		return $this->db->query("
				SELECT f.id, f.readonly, f.special_type_id,
					IFNULL(translations.translated_term, enum_types.value) as type, f.name
				FROM fees f
				LEFT JOIN enum_types on enum_types.id = f.type_id
				LEFT JOIN translations on translations.original_term = enum_types.value
					and translations.lang = ?
				WHERE f.type_id = ?
				ORDER BY f.readonly DESC, f.special_type_id ASC
		", Config::get('lang'), $fee_type_id);
	}

	/**
	 * Returns fee by member, date and type
	 *
	 * @author Michal Kliment
	 * @param numeric $member_id
	 * @param date $date
	 * @param numeric $type
	 * @return Mysql_Result object
	 */
	public function get_fee_by_member_date_type($member_id, $date, $type)
	{
		$result = $this->db->query("
				SELECT f.*
				FROM members_fees mf
				LEFT JOIN fees f ON mf.fee_id = f.id
				LEFT JOIN enum_types et ON f.type_id = et.id
				WHERE mf.member_id = ?
					AND et.value = ?
					AND mf.activation_date <= ?
					AND mf.deactivation_date >= ?
				ORDER BY mf.priority LIMIT 0,1
		", $member_id, $type, $date, $date);

		if ($result && $result->count() > 0)
		{
			return $result->current();
		}

		return null;
	}

	/**
	 * Returns default fee by date (for member with ID = 1 = association)
	 *
	 * @author Michal Kliment
	 * @param date $date
	 * @param numeric $type
	 * @return Mysql_Result object
	 */
	public function get_default_fee_by_date_type($date, $type)
	{
		return $this->get_fee_by_member_date_type(1, $date, $type);
	}

	/**
	 * Returns regular member fee of member in date
	 *
	 * @author Michal Kliment
	 * @param int $member_id
	 * @param string $date
	 * @return int
	 */
	public function get_regular_member_fee_by_member_date($member_id, $date)
	{
		$fee = $this->get_fee_by_member_date_type($member_id, $date, 'regular member fee');

		if ($fee && $fee->id)
		{
			return $fee->default_amount;
		}

		$default_fee = $this->get_default_fee_by_date_type($date, 'regular member fee');

		if ($default_fee && $default_fee->id)
			return $default_fee->default_amount;

		return 0;
	}

	/**
	 * Returns regular member fee name of member in date
	 *
	 * @author David Raška
	 * @param int $member_id
	 * @param string $date
	 * @return string|NULL
	 */
	public function get_regular_member_fee_name_by_member_date($member_id, $date)
	{
		$fee = $this->get_fee_by_member_date_type($member_id, $date, 'regular member fee');

		if ($fee && $fee->id)
		{
			return $fee->name;
		}

		return NULL;
	}

	/**
	 * Gets transfer fee by date
	 *
	 * @author Michal Kliment
	 * @param string $date
	 * @return integer
	 */
	public function get_transfer_fee_by_date($date)
	{
		$default_fee = $this->get_default_fee_by_date_type($date, 'transfer fee');

		if ($default_fee && $default_fee->id)
			return $default_fee->fee;

		return 0;
	}

	/**
	 * Returns fee by special type
	 *
	 * @author Michal Kliment
	 * @param numeric $special_type
	 * @return Mysql_Result object
	 */
	public function get_by_special_type($special_type)
	{
		return $this->db->query("
				SELECT f.*
				FROM fees f
				WHERE special_type_id = ?
		", $special_type)->current();
	}

	/**
	 * Helper method for finding min/max from/to date of fees
	 *
	 * @author Michal Kliment
	 * @param integer $type
	 * @param integer $col
	 * @param string $$order_by_direction
	 * @return Mysql_Result object
	 */
	private function _get_date_fee($type, $col, $order_by_direction)
	{
		if ($this->has_column($col))
		{
			// order by direction check
			if (strtolower($order_by_direction) != 'desc')
			{
				$order_by_direction = 'asc';
			}
			// query
			$result = $this->db->query("
					SELECT f.$col FROM fees f
					LEFT JOIN enum_types et ON f.type_id = et.id
					WHERE et.value = ?
					ORDER BY f.$col $order_by_direction LIMIT 0,1
			", array($type));

			if ($result && $result->count() > 0)
			{
				return $result->current()->$col;
			}
		}
		return null;
	}

	/**
	 * Returns max to date of fees
	 *
	 * @author Michal Kliment
	 * @param integer $type
	 * @return string
	 */
	public function get_max_todate_fee_by_type($type)
	{
		return $this->_get_date_fee($type, 'to', 'DESC');
	}

	/**
	 * Returns min from date of fees
	 *
	 * @author Michal Kliment
	 * @param integer $type
	 * @return string
	 */
	public function get_min_fromdate_fee_by_type($type)
	{
		return $this->_get_date_fee($type, 'from', 'ASC');
	}

	/**
	 * Returns select list without membership interrupt
	 *
	 * @author Michal Kliment
	 * @param type $type_id
	 * @return string
	 */
	public function select_list_without_membership_interrupt($type_id = NULL)
	{
		$list = array();

		if ($type_id)
		{
			$fees = $this->orderby('name')
				->orderby('default_amount')
				->where('type_id', $type_id)
				->find_all();
		}
		else
		{
			$fees = $this->orderby('name')
				->find_all();
		}

		foreach ($fees as $fee)
		{
			if ($fee->special_type_id === self::MEMBERSHIP_INTERRUPT)
				continue;

			$list[$fee->id] = $fee;
		}

		return $list;
	}

	/**
	 * Return select list only from enabled fees
	 * 
	 * @param string $order_by Column name by which data are sorted
	 * @param boolean $ascending_direction Direction of order in ascending way (Default: TRUE)
	 * @param array|NULL $types Array of type IDs
	 * @return array returned array containing fee ID as key and string data as value
	 * @author Michal Kliment
	 */
	public function select_list_enabled($order_by = 'name', $ascending_direction = TRUE, $types = NULL)
	{
		$order_by_direction = $ascending_direction ? 'ASC' : 'DESC';
		
		$query = $this->where('enabled', TRUE)
			->orderby($order_by, $order_by_direction)
			->join('members_fees', 'members_fees.fee_id', 'fees.id')
			->select('fees.*', 'COUNT(members_fees.id) AS count')
			->groupby('id');
			
		if (is_array($types))
		{
			$query->in('type_id', $types);
		}
		
		$fees = $query->find_all();
		
		$list = [];
		foreach ($fees as $fee)
		{
			$list[$fee->id] = (string) $fee;
		}
		
		return $list;
	}	
	
}
