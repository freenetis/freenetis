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
 */
class Fee_Model extends ORM
{
	/** special type constants */
	const MEMBERSHIP_INTERRUPT = 1;

	protected $belongs_to = array
	(
		'default_account_assignment' => 'account_assignment',
		'default_order' => 'order',
		'default_speed_class' => 'speed_class',
		'type' => 'enum_type',
	);

	protected $has_many = array
	(
		'members_fees'
	);

	/** Czech telecommunication Office communication types */
	const CTO_ADSL = 1;
	const CTO_VDSL = 2;
	const CTO_xDSL = 3;
	const CTO_WIFI = 4;
	const CTO_FWA  = 5;
	const CTO_CABEL = 6;
	const CTO_FTTH = 8;
	const CTO_FTTB = 9;
	const CTO_FTTCab = 10;
	const CTO_SAT = 11;
	const CTO_PLC = 12;
	const CTO_OTHER = 13;
	
	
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
	 * Czech telecommunication office connection types
	 *
	 * @var array
	 */
	private static $cto_connection_types = array
	(
		self::CTO_ADSL => 'CTO_ADSL',
		self::CTO_VDSL => 'CTO_VDSL',
		self::CTO_xDSL => 'CTO_xDSL',
		self::CTO_WIFI => 'CTO_WIFI',
		self::CTO_FWA  => 'CTO_FWA',
		self::CTO_CABEL => 'CTO_CABEL',
		self::CTO_FTTH => 'CTO_FTTH',
		self::CTO_FTTB => 'CTO_FTTB',
		self::CTO_FTTCab => 'CTO_FTTCab',
		self::CTO_SAT => 'CTO_SAT',
		self::CTO_PLC => 'CTO_PLC',
		self::CTO_OTHER => 'CTO_OTHER'
	);
	
	private static $cto_adm_flags = array
	(
		self::CTO_ADSL => 's2_xdsl',
		self::CTO_VDSL => 's2_xdsl',
		self::CTO_xDSL => 's2_xdsl',
		self::CTO_WIFI => 's2_wifi',
		self::CTO_FWA  => 's2_fwa',
		self::CTO_CABEL => 's2_catv',
		self::CTO_FTTH => 's2_ftth',
		self::CTO_FTTB => 's2_fttb',
		self::CTO_FTTCab => 's2_xdsl',
		self::CTO_SAT => 's2_other',
		self::CTO_PLC => 's2_other',
		self::CTO_OTHER => 's2_other'
	);

	/**
	 * Czech telecommunication office - VHCN
	 * 
	 * @var array
	 */
	private static $cto_is_vhcn = array
	(
		self::CTO_ADSL => FALSE,
		self::CTO_VDSL => FALSE,
		self::CTO_xDSL => FALSE,
		self::CTO_WIFI => FALSE,
		self::CTO_FWA  => FALSE,
		self::CTO_CABEL => FALSE,
		self::CTO_FTTH => TRUE,
		self::CTO_FTTB => TRUE,
		self::CTO_FTTCab => FALSE,
		self::CTO_SAT => FALSE,
		self::CTO_PLC => FALSE,
		self::CTO_OTHER => FALSE
	);

	/**
	 * Czech telecommunication office - DOCSIS
	 * 
	 * @var array
	 */
	private static $cto_is_docsis = array
	(
		self::CTO_ADSL => FALSE,
		self::CTO_VDSL => FALSE,
		self::CTO_xDSL => FALSE,
		self::CTO_WIFI => FALSE,
		self::CTO_FWA  => FALSE,
		self::CTO_CABEL => FALSE,
		self::CTO_FTTH => FALSE,
		self::CTO_FTTB => FALSE,
		self::CTO_FTTCab => FALSE,
		self::CTO_SAT => FALSE,
		self::CTO_PLC => FALSE,
		self::CTO_OTHER => FALSE
	);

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
	 * Returns array with translated CTO connection types
	 *
	 * @author David Raška
	 * @return array
	 */
	public static function get_cto_connection_type($cto_connection_type)
	{
		if (array_key_exists($cto_connection_type, self::$cto_connection_types))
		{
			return __(self::$cto_connection_types[$cto_connection_type]);
		}
		else
		{
			return $cto_connection_type;
		}
	}
	
	/**
	 * Returns array with translated CTO connection types
	 *
	 * @author David Raška
	 * @return array
	 */
	public static function get_cto_connection_types()
	{
		return array_map('__', self::$cto_connection_types);
	}
	
	/**
	 * Returns array with translated CTO connection types
	 *
	 * @author David Raška
	 * @return array
	 */
	public static function get_cto_adm_flag($cto_type)
	{
		if(!array_key_exists($cto_type, self::$cto_adm_flags))
		{
			return NULL;
		}
		
		return self::$cto_adm_flags[$cto_type];
	}

	/**
	 * Returns whether given connection type is VHCN
	 *
	 * @author Michal Kliment
	 * @return bool
	 */
	public static function get_cto_is_vhcn($cto_type)
	{
		if(!array_key_exists($cto_type, self::$cto_is_vhcn))
		{
			return NULL;
		}
		
		return self::$cto_is_vhcn[$cto_type];
	}

	/**
	 * Returns whether given connection type is DOCSIS
	 *
	 * @author Michal Kliment
	 * @return bool
	 */
	public static function get_cto_is_docsis($cto_type)
	{
		if(!array_key_exists($cto_type, self::$cto_is_docsis))
		{
			return NULL;
		}
		
		return self::$cto_is_docsis[$cto_type];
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
		$text = self::get_fee_name($fee)
			. " (". $fee->type . ", " . $fee->default_amount ." "
			. Settings::get('currency') . ")";

		return $text;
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
	 * Returns CTO data
	 * 
	 * @param string $from datetime
	 * @param string $to datetime
	 * @param integer $data_type
	 * @return array
	 */
	public function get_cto_data($from, $to, $data_type = self::CTO_TYPE_ALL)
	{
		$cto_types = self::get_cto_connection_types();
		
		// Speeds
		$M2 = network::transfer_unit(2, 'M', 1);
		$M10 = network::transfer_unit(10, 'M', 1);
		$M30 = network::transfer_unit(30, 'M', 1);
		$M100 = network::transfer_unit(100, 'M', 1);
		$G1 = network::transfer_unit(1, 'G', 1);
		
		$result = array();
		
		if($data_type === self::CTO_TYPE_ALL)
		{
			foreach($cto_types as $type_id => $cto_type)
			{
				$result[] = $this->db->query(
					"SELECT SUM(s.d_normal > 0) as total, SUM(s.d_normal < ?) as t2, SUM(s.d_normal = ?) as e2,
						SUM(s.d_normal > ? AND s.d_normal < ?) as f2t10, SUM(s.d_normal >= ? AND s.d_normal < ?) as f10t30,
						SUM(s.d_normal >= ? AND s.d_normal < ?) as f30t100, SUM(s.d_normal >= ? AND s.d_normal < ?) as f100t1000,
						SUM(s.d_normal >= ?) as f1000, '" . $type_id . "' as cto_type
					FROM address_points ap 
					JOIN 
					(
						SELECT DISTINCT s.d_normal, ap.adm_code, ap.id as address_point_id, m.id
							FROM address_points ap
							JOIN members m ON m.address_point_id = ap.id
							JOIN members_fees mf ON mf.member_id = m.id
							JOIN fees f ON f.id = mf.fee_id
							JOIN speed_classes s ON (s.id = mf.speed_class_id)
							WHERE adm_code IS NOT NULL AND mf.cto_connection_type = ? 
								AND mf.deactivation_date >= ? AND mf.activation_date <= ?
					) as s ON s.address_point_id = ap.id
					WHERE ap.adm_code IS NOT NULL  
					", array
					(
						$M2, $M2, $M2, $M10, $M10, $M30, $M30, $M100,
						$M100, $G1, $G1,
						$type_id,
						$from, 
						$to
					)
				)->current();
			}
		}
		
		elseif($data_type === self::CTO_TYPE_NON_BUSINESS)
		{
			foreach($cto_types as $type_id => $cto_type)
			{
				$result[] = $this->db->query(
					"SELECT DISTINCT SUM(s.d_normal < ?) as t30,
						SUM(s.d_normal >= ? AND s.d_normal < ?) as f30t100, SUM(s.d_normal >= ?) as f100,
						'" . $type_id . "' as cto_type, SUM(s.d_normal > 0) as total
					FROM address_points ap
					JOIN 
					(
						SELECT DISTINCT s.d_normal, ap.adm_code, ap.id as address_point_id, m.id
							FROM address_points ap
							JOIN members m ON m.address_point_id = ap.id
							JOIN members_fees mf ON mf.member_id = m.id
							JOIN fees f ON f.id = mf.fee_id
							JOIN speed_classes s ON (s.id = mf.speed_class_id)
							WHERE adm_code IS NOT NULL AND mf.cto_connection_type = ? 
								AND mf.deactivation_date >= ? AND mf.activation_date <= ?
								AND (m.organization_identifier = '' OR m.organization_identifier IS NULL) 
					) as s ON s.address_point_id = ap.id
					WHERE ap.adm_code IS NOT NULL  
					",
					array(
						$M30, $M30, $M100, $M100,
						$type_id,
						$from,
						$to
					)
				)->current();
			}
		}
		
		return $result;
	}
	
	/**
	 * @author Jakub Juračka
	 * 
	 * @param integer $cto_type
	 * @param string $from datetime
	 * @param string $to datetime
	 * @return Mysql_Result
	 */
	public function get_cto_address_point_data($cto_type, $from, $to)
	{
		// Speeds
		$M2 = network::transfer_unit(2, 'M', 1);
		$M10 = network::transfer_unit(10, 'M', 1);
		$M30 = network::transfer_unit(30, 'M', 1);
		$M100 = network::transfer_unit(100, 'M', 1);
		$M300 = network::transfer_unit(300, 'M', 1);
		$M1000 = network::transfer_unit(1000, 'M', 1);
		
		return $this->db->query("
			SELECT
				ap.id,
				ap.adm_code,
				SUM(mf.active_download_l30) AS active_download_l30,
				SUM(mf.active_download_ge30_l100) AS active_download_ge30_l100,
				SUM(mf.active_download_ge100) AS active_download_ge100,
				SUM(mf.nonbusiness) AS active_nonbusiness,
				GREATEST(ap.dwelling_count, COUNT(mf.id)) AS total,
				IF(
					GREATEST(MAX(mf.d_normal), sc.d_normal) >= ?,
					IF(
						GREATEST(MAX(mf.d_normal), sc.d_normal) >= ?,
						IF(
							GREATEST(MAX(mf.d_normal), sc.d_normal) >= ?,
							IF(
								GREATEST(MAX(mf.d_normal), sc.d_normal) >= ?,
								IF(
									GREATEST(MAX(mf.d_normal), sc.d_normal) >= ?,
									IF(
										GREATEST(MAX(mf.d_normal), sc.d_normal) >= ?,
										'1000',
										'300_1000'
									),
									'100_300'
								),
								'30_100'
							),
							'10_30'
						),
						'2_10'
					),
					''
				) AS total_download,
				IF(
					GREATEST(MAX(mf.u_normal), sc.u_normal) >= ?,
					IF(
						GREATEST(MAX(mf.u_normal), sc.u_normal) >= ?,
						IF(
							GREATEST(MAX(mf.u_normal), sc.u_normal) >= ?,
							IF(
								GREATEST(MAX(mf.u_normal), sc.u_normal) >= ?,
								IF(
									GREATEST(MAX(mf.u_normal), sc.u_normal) >= ?,
									IF(
										GREATEST(MAX(mf.u_normal), sc.u_normal) >= ?,
										'1000',
										'300_1000'
									),
									'100_300'
								),
								'30_100'
							),
							'10_30'
						),
						'2_10'
					),
					''
				) AS total_upload,
				IF(
					GREATEST(MAX(mf.d_ceil), sc.d_ceil) >= ?,
					IF(
						GREATEST(MAX(mf.d_ceil), sc.d_ceil) >= ?,
						IF(
							GREATEST(MAX(mf.d_ceil), sc.d_ceil) >= ?,
							IF(
								GREATEST(MAX(mf.d_ceil), sc.d_ceil) >= ?,
								IF(
									GREATEST(MAX(mf.d_ceil), sc.d_ceil) >= ?,
									IF(
										GREATEST(MAX(mf.d_ceil), sc.d_ceil) >= ?,
										'1000',
										'300_1000'
									),
									'100_300'
								),
								'30_100'
							),
							'10_30'
						),
						'2_10'
					),
					''
				) AS total_max_download,
				IF(
					GREATEST(MAX(mf.u_ceil), sc.u_ceil) >= ?,
					IF(
						GREATEST(MAX(mf.u_ceil), sc.u_ceil) >= ?,
						IF(
							GREATEST(MAX(mf.u_ceil), sc.u_ceil) >= ?,
							IF(
								GREATEST(MAX(mf.u_ceil), sc.u_ceil) >= ?,
								IF(
									GREATEST(MAX(mf.u_ceil), sc.u_ceil) >= ?,
									IF(
										GREATEST(MAX(mf.u_ceil), sc.u_ceil) >= ?,
										'1000',
										'300_1000'
									),
									'100_300'
								),
								'30_100'
							),
							'10_30'
						),
						'2_10'
					),
					''
				) AS total_max_upload,
				CONCAT(
					IFNULL(s.street, t.quarter), ' ', ap.street_number, ', ',
					t.town, IF(t.town <> t.quarter, CONCAT(' - ', t.quarter), ''), ' ',
					t.zip_code
				) AS address
			FROM address_points ap
			JOIN
			(
				SELECT
					mf.id,
					m.address_point_id,
					(sc.d_normal < ?) AS active_download_l30,
					(sc.d_normal >= ? AND sc.d_normal < ?) AS active_download_ge30_l100,
					(sc.d_normal >= ?) AS active_download_ge100,
					(IFNULL(m.organization_identifier, '') = '') AS nonbusiness,
					sc.d_normal,
					sc.u_normal,
					sc.d_ceil,
					sc.u_ceil
				FROM members_fees mf
				JOIN speed_classes sc ON mf.speed_class_id = sc.id
				JOIN fees f ON mf.fee_id = f.id
				JOIN members m ON mf.member_id = m.id
				WHERE
					mf.activation_date <= ? AND
					mf.deactivation_date >= ? AND
					mf.cto_connection_type = ?
				GROUP BY m.address_point_id, m.id, sc.d_normal
			) mf ON mf.address_point_id = ap.id
			JOIN towns t ON ap.town_id = t.id
			LEFT JOIN streets s ON ap.street_id = s.id
			LEFT JOIN speed_classes sc ON sc.regular_member_default = 1
			WHERE ap.adm_code IS NOT NULL
			GROUP BY ap.id
			ORDER BY ap.adm_code
		", array
		(
			$M2,
			$M10,
			$M30,
			$M100,
			$M300,
			$M1000,
			$M2,
			$M10,
			$M30,
			$M100,
			$M300,
			$M1000,
			$M2,
			$M10,
			$M30,
			$M100,
			$M300,
			$M1000,
			$M2,
			$M10,
			$M30,
			$M100,
			$M300,
			$M1000,
			$M30,
			$M30, $M100,
			$M100,
			$to,
			$from,
			$cto_type,
		));
		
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
				SELECT *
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
						f.default_speed_class_id,
						f.default_cto_connection_type,
						enabled,
						COUNT(mf.id) AS count
					FROM fees f
					LEFT JOIN members_fees mf ON mf.fee_id = f.id
					LEFT JOIN enum_types et on et.id = f.type_id
					LEFT JOIN translations t on t.original_term = et.value
						and t.lang = ?
					GROUP BY f.id
				) f
				$where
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
	 * @author Michal Kliment
	 */
	public function select_list_enabled($order_by = 'name', $order_by_direction = 'ASC')
	{
		$fees = $this->db->query("
			SELECT
				f.id,
				f.readonly,
				f.name,
				IFNULL(t.translated_term, et.value) as type,
				f.default_amount,
				COUNT(mf.id) AS count
			FROM fees f
			LEFT JOIN members_fees mf ON mf.fee_id = f.id
			LEFT JOIN enum_types et on et.id = f.type_id
			LEFT JOIN translations t on t.original_term = et.value and t.lang = ?
			WHERE enabled = 1
			GROUP BY f.id
			ORDER BY $order_by $order_by_direction
		", array(Config::get('lang')));

		$list = array();
		foreach ($fees as $fee)
		{
			$list[$fee->id] = Fee_Model::get_fee_string($fee);
		}

		return $list;
	}
}