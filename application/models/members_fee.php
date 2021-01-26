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
 * Member's fees
 *
 * @author Michal Kliment
 * @package Model
 *
 * @property integer $id
 * @property integer $fee_id
 * @property Fee_Model $fee
 * @property integer $service_id
 * @property Members_fee_customer_service_Model $service
 * @property integer $member_id
 * @property Member_Model $member
 * @property integer $contract_id
 * @property Contract_Model $contract
 * @property integer $account_assignment_id
 * @property Account_assignment_Model $account_assignment
 * @property integer $order_id
 * @property Order_Model $order
 * @property integer $speed_class_id
 * @property Speed_class_Model $speed_class
 * @property integer $phone_group_id
 * @property Phone_group_Model $phone_group
 * @property date $activation_date
 * @property date $deactivation_date
 * @property date $free_storno_date
 * @property date $commitment_end_date
 * @property float $amount
 * @property float $benefit_amount
 * @property date $benefit_date_end
 * @property integer $priority
 * @property boolean $invoicing
 * @property boolean $invoicing_auto
 * @property integer $invoicing_period
 * @property integer $invoicing_type
 * @property integer $invoicing_grouped
 * @property integer $invoicing_with_date
 * @property integer $invoicing_with_number
 * @property integer $minimal_invoice_amount
 * @property integer $minimal_fulfilment_amount 
 * @property string $comment
 * @property integer $due_days
 * @property ORM_Iterator $membership_interrupts
 */
class Members_fee_Model extends ORM
{
	protected $belongs_to = array
	(
		'account_assignment',
		'contract',
		'fee',
		'member',
		'service' => 'members_fee_customer_service',
		'order',
		'phone_group',
		'speed_class'
	);

	protected $has_many = array
	(
		'membership_interrupts'
	);

	/** Type of invoicing: Forward */
	const TYPE_FORWARD = 1;
	/** Type of invoicing: Backward */
	const TYPE_BACKWARD = 2;

	/** Invoicing period: MONTHLY */
	const INVOICING_PERIOD_MONTHLY = 1;
	/** Invoicing period: QUARTERLY */
	const INVOICING_PERIOD_QUARTER = 3;
	/** Invoicing period: HALF_YEAR */
	const INVOICING_PERIOD_HALF_YEAR = 6;
	/** Invoicing period: YEAR */
	const INVOICING_PERIOD_YEAR = 12;

	/**
	* Invoicing periods array
	*
	* @var array
	*/
	private static $invoicing_periods = array
	(
		self::INVOICING_PERIOD_MONTHLY => 'monthly',
		self::INVOICING_PERIOD_QUARTER => 'quarterly',
		self::INVOICING_PERIOD_HALF_YEAR => 'half yearly',
		self::INVOICING_PERIOD_YEAR => 'yearly',
	);

	/**
	* Invoicing types array
	*
	* @var array
	*/
	private static $invoicing_types = array
	(
		self::TYPE_FORWARD => 'forward',
		self::TYPE_BACKWARD => 'backward',
	);

	/**
	 * Checks, if invoicing period is valid
	 * 
	 * @param int $period
	 * 
	 * @return boolean
	 */
	public static function is_invoicing_period_valid($period)
	{
		return array_key_exists($period, self::$invoicing_periods);
	}

	/**
	 * Returns array with translated invoicing periods
	 *
	 * @author Jan Dubina
	 * @return array
	 */
	public static function get_invoicing_periods()
	{
		return array_map('__', self::$invoicing_periods);
	}

	/**
	 * Returns array with translated invoicing types
	 *
	 * @author Jan Dubina
	 * @return array
	 */
	public static function get_invoicing_types()
	{
		return array_map('__', self::$invoicing_types);
	}

	/**
	 * Returns period in string from integer
	 *
	 * @param integer|string $period
	 * @return string
	 */
	public static function get_invoicing_period ($period)
	{
		if (isset(self::$invoicing_periods[$period]))
			return __(self::$invoicing_periods[$period]);
		else
			return $period;
	}

	/**
	 * Returns type in string from integer
	 *
	 * @param integer|string $type
	 * @return string
	 */
	public static function get_invoicing_type ($type)
	{
		if (isset(self::$invoicing_types[$type]))
			return __(self::$invoicing_types[$type]);
		else
			return $type;
	}

	/**
	 * Returns members fee as string
	 *
	 * @return type
	 */
	public function __toString()
	{
		return vsprintf(
			"%s (%d %s)",
			array
			(
				$this->fee->name,
				$this->amount,
				Settings::get('currency')
			)
		);
	}

	/**
	 * Checks, if given fee was already invoiced
	 * 
	 * @return boolean
	 */
	public function was_invoiced()
	{
		$res = $this->db->query('
			SELECT *
			FROM invoice_items_members_fees
			WHERE members_fee_id = ?
		', array($this->id));

		return count($res) ? TRUE : FALSE; 
	}

	/**
	 * Returns all members fees and services
	 *
	 * @param string $date
	 * 
	 * @author Jakub Juracka
	 */
	public function get_all_active_service_fees($date)
	{
		return $this->db->query("
			SELECT
				mf.id,
				mf.member_id,
				'" . __('Service') ."' as fee_type_name,
				mf.activation_date,
				mf.deactivation_date,
				mf.invoicing,
				mf.invoicing_auto,
				mf.invoicing_period,
				mf.invoicing_type,
				mf.contract_id,
				m.name AS member_name,
				f.type_id AS type,
				mf.amount,
				cs.name,
				IFNULL(mf.order_id, '') AS order_id
			FROM members_fees mf
			JOIN members m ON mf.member_id = m.id
			JOIN fees f ON mf.fee_id = f.id
			JOIN members_fee_customer_services mfcs ON mfcs.id = mf.service_id 
			JOIN customer_services cs ON cs.id = mfcs.customer_service_id
			WHERE mf.activation_date <= ? AND mf.activation_date <> '0000-00-00'
			GROUP BY customer_service_id
		", array($date));
	}

	/**
	 * Returns all members fees and services
	 *
	 * @param int $member_id
	 * 
	 * @author Jakub Juracka
	 */
	public function get_all_active_service_fees_by_member($member_id)
	{
		return $this->db->query("
			SELECT
				mf.id,
				mf.member_id,
				mf.activation_date,
				mf.deactivation_date,
				mf.invoicing,
				mf.invoicing_auto,
				mf.invoicing_period,
				mf.invoicing_type,
				mf.contract_id,
				m.name AS member_name,
				mf.free_storno_date, 
				mf.commitment_end_date,
				f.type_id AS type,
				mf.amount,
				mfcs.name,
				IFNULL(mf.order_id, '') AS order_id
			FROM members_fees mf
			JOIN members m ON mf.member_id = m.id
			JOIN fees f ON mf.fee_id = f.id
			JOIN members_fee_customer_services mfcs ON mfcs.id = mf.service_id
			JOIN customer_services cs ON cs.id = mfcs.customer_service_id
			WHERE mf.activation_date <> '0000-00-00' 
				AND mf.deactivation_date >= ? AND mf.member_id = ?
			GROUP BY service_id

			UNION

			SELECT
				mf.id,
				mf.member_id,
				mf.activation_date,
				mf.deactivation_date,
				mf.invoicing,
				mf.invoicing_auto,
				mf.invoicing_period,
				mf.invoicing_type,
				mf.contract_id,
				m.name AS member_name,
				mf.free_storno_date, 
				mf.commitment_end_date,
				f.type_id AS type,
				mf.amount,
				f.name,
				IFNULL(mf.order_id, '') AS order_id
			FROM members_fees mf
			JOIN members m ON mf.member_id = m.id
			JOIN fees f ON mf.fee_id = f.id
			WHERE mf.activation_date <> '0000-00-00' 
				AND mf.deactivation_date >= ?
				AND mf.member_id = ? AND mf.service_id IS NULL
		", array(date('Y-m-d'), $member_id, date('Y-m-d'), $member_id));
	}

	/**
	 * Returns all fees for given member and service
	 * 
	 * @param int $service_id
	 * @param int $member_id
	 * 
	 */
	public function get_all_service_fees_by_member($service_id, $member_id)
	{
		return $this->db->query('
			SELECT mf.*, f.name as name
			FROM members_fees mf
			JOIN fees f ON f.id = mf.fee_id
			JOIN members_fee_customer_services mfcs ON mfcs.id = mf.service_id
			JOIN customer_services cs ON cs.id = mfcs.customer_service_id
			WHERE member_id = ? AND service_id = ?
		', array($member_id, $service_id));
	}

	/**
	 * Returns all members fees for invoicing
	 * 
	 * @param int $fee_type_id
	 * @param int $invoicing_type
	 * @param int $member_id
	 * @param int $year
	 * @param array $invoicing_month
	 * 
	 * @return array
	 */
	public function get_fees_for_invoicing($fee_type_id, $invoicing_type, $member_id, $year)
	{
		$last_date = "$year-12-31";
		$first_date = "$year-01-01";

		$fees = $this->db->query('
			SELECT mf.*, f.name as service_name
			FROM members_fees mf
			JOIN fees f ON f.id = mf.fee_id AND f.type_id = ?
			WHERE member_id= ? AND customer_service_id IS NULL
			AND ? >= activation_date AND deactivation_date >= ? AND mf.invoicing_type = ?
			AND mf.invoicing = 1
			
			UNION
			
			SELECT mf.*, cs.name as fee_name
			FROM members_fees mf
			JOIN fees f ON f.id = mf.fee_id AND f.type_id = ?
			LEFT JOIN customer_services cs ON cs.id = mf.customer_service_id
			WHERE member_id= ? AND customer_service_id IS NOT NULL AND ? >= activation_date AND deactivation_date >= ? 
				AND mf.invoicing_type = ? AND mf.invoicing = 1
			GROUP BY customer_service_id
		', array
		(
			$fee_type_id, $member_id, $last_date, $first_date, $invoicing_type, 
		 	$fee_type_id, $member_id, $last_date, $first_date, $invoicing_type
		));

		$result = array();

		foreach($fees as $f)
		{
			$result[] = new Members_fee_Model($f->id);
		}

		return $result;
	}

	/**
	 * Returns all fees
	 *
	 * @author Michal Kliment
	 * @param integer $limit_from
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $filter_sql
	 * @return MySQL_Iterator object
	 */
	public function get_all_fees($limit_from = NULL, $limit_results = NULL,
			$order_by = NULL, $order_by_direction = NULL, $filter_sql = '')
	{
		$limit = "";
		$order = "";
		$where = "";

		if (!is_null($limit_from) && !is_null($limit_results))
			$limit = "LIMIT $limit_from, $limit_results";

		if (!is_null($order_by) && !is_null($order_by_direction))
			$order = "ORDER BY $order_by $order_by_direction";

		if ($filter_sql != "")
			$where = "WHERE $filter_sql";

		return $this->db->query("
			SELECT *
			FROM
			(
				SELECT
					mf.id,
					mf.member_id,
					IFNULL(t.translated_term,et.value) AS fee_type_name,
					mf.activation_date,
					mf.deactivation_date,
					mf.invoicing,
					mf.invoicing_auto,
					mf.invoicing_period,
					mf.invoicing_type,
					mf.contract_id,
					m.name AS member_name,
					f.type_id AS type,
					mf.amount,
					f.name,
					IF(activation_date <= CURDATE() AND deactivation_date >= CURDATE(), 1, 0) AS state,
					IFNULL(mf.order_id, '') AS order_id
				FROM members_fees mf
				JOIN members m ON mf.member_id = m.id
				JOIN fees f ON mf.fee_id = f.id
				LEFT JOIN enum_types et ON f.type_id = et.id
				LEFT JOIN translations t ON et.value = t.original_term
			) mf
			$where
			$order
			$limit
		");
	}

	/**
	 * Counts all fees
	 *
	 * @author Michal Kliment
	 * @param string $filter_sql
	 * @return integer
	 */
	public function count_all_fees($filter_sql = '')
	{
		return $this->get_all_fees(NULL, NULL, NULL, NULL, $filter_sql)
			->count();
	}

	/**
	* Returs all members fees for invoicing
	*
	* @author Michal Kliment
	* @param string $filter_sql
	*/
	public function get_all_invoicing_member_fees($filter_sql = '')
	{
		$where = "";

		if ($filter_sql != "")
			$where = "AND $filter_sql";

		return $this->db->query("
			SELECT *
			FROM
			(
				SELECT
					mf.id,
					mf.member_id,
					mf.activation_date,
					mf.deactivation_date,
					mf.invoicing,
					mf.invoicing_auto,
					mf.invoicing_period,
					mf.invoicing_type,
					mf.contract_id,
					m.name AS member_name,
					f.type_id AS type,
					mf.amount,
					f.name,
					IF(activation_date <= CURDATE() AND deactivation_date >= CURDATE(), 1, 0) AS state,
					IFNULL(mf.order_id, '') AS order_id,
					m.sequence_id,
					m.organization_identifier,
					ap.town_id,
					f.cto_connection_type,
					max_speed,
					min_speed
				FROM members_fees mf
				JOIN members m ON mf.member_id = m.id
				JOIN fees f ON mf.fee_id = f.id
				JOIN address_points ap ON m.address_point_id = ap.id
				LEFT JOIN
				(
					SELECT
						id,
						ROUND(d_ceil/1048576) AS max_speed,
						ROUND(d_rate/1048576) AS min_speed
					FROM speed_classes
				) sc ON mf.speed_class_id = sc.id
			) mf
			WHERE mf.invoicing = 1 AND mf.amount > 0 $where
		");
	}

	/**
	 * Checks whether exists another tariff for this member and this fee type in the same time
	 *
	 * @author Michal Kliment
	 * @param numeric $member_id
	 * @param numeric $fee_type_id
	 * @param string $activation_date
	 * @param string $deactivation_date
	 * @param numeric $members_fee_id
	 * @return Mysql_Result object
	 */
	public function exists(
			$member_id, $fee_type_id, $activation_date,
			$deactivation_date = '9999-12-31 23:59:59',
			$members_fee_id = NULL, $priority = 1)
	{
		$edit_clause = ($members_fee_id) ? ' AND members_fees.id <> ' . intval($members_fee_id) : '';

		return $this->db->query("
				SELECT *
				FROM members_fees
				LEFT JOIN fees ON members_fees.fee_id = fees.id
				WHERE member_id = ? AND fees.type_id = ? AND
					(
						(
							? BETWEEN activation_date AND deactivation_date OR
							? BETWEEN activation_date AND deactivation_date
						) OR (
							activation_date BETWEEN ? AND ? AND deactivation_date BETWEEN ? AND ?
						)
					) AND priority = ?
					$edit_clause
		", array
		(
			$member_id, $fee_type_id, $activation_date, $deactivation_date,
			$activation_date, $deactivation_date, $activation_date, $deactivation_date,
			$priority,
		));
	}

	/**
	 * Returns all fees belongs to member
	 *
	 * @author Michal Kliment
	 * @param numeric $member_id
	 * @return Mysql_Result object
	 */
	public function get_all_fees_by_member_id($member_id)
	{
		return $this->db->query("
				SELECT mf.*, f.readonly, f.type_id AS fee_type_id,
					IFNULL(t.translated_term,et.value) AS fee_type_name,
					cs.id as customer_service_id,
					mfcs.id as service_id,
					cs.name as customer_service_name,
					f.name AS fee_name, mf.amount AS fee_fee,
					f.special_type_id,
					sc.name AS speed_class,
					pg.name AS phone_group,
					mf.due_days,
					IF(? >= activation_date AND ? <= deactivation_date, 1, 0) as status
				FROM members_fees mf
				LEFT JOIN fees f ON mf.fee_id = f.id
				LEFT JOIN enum_types et ON f.type_id = et.id
				LEFT JOIN translations t ON et.value = t.original_term
				LEFT JOIN speed_classes sc ON mf.speed_class_id = sc.id
				LEFT JOIN phone_groups pg ON mf.phone_group_id = pg.id
				LEFT JOIN members_fee_customer_services mfcs ON mfcs.id = mf.service_id
				LEFT JOIN customer_services cs ON cs.id = mfcs.customer_service_id
				WHERE mf.member_id = ?
				ORDER BY fee_type_id, mf.activation_date, mf.priority
		", array(date('Y-m-d'), date('Y-m-d'), $member_id));
	}

	/**
	 * Return active fee detail for contract export
	 *
	 * @author Jakub Juračka
	 * @param numeric $member_id
	 * @param numeric $contract_id
	 * @return Database_Result object
	 */
        public function get_active_fee_to_contract($member_id, $contract_id)
        {
                return $this->db->query('
                        SELECT mf.*, sc.d_ceil as download_max, sc.u_ceil as upload_max, sc.d_normal as download_normal,
						sc.u_normal as upload_normal, sc.u_rate as upload_min, sc.d_rate as download_min,
                        f.id as tarif_id,  f.name as tarif, c.start_date, c.duration
                        FROM members_fees mf
                        JOIN fees f ON mf.fee_id = f.id
                        JOIN speed_classes sc ON sc.id = mf.speed_class_id
                        JOIN contracts as c ON c.id = mf.contract_id

                        WHERE mf.member_id = ? AND mf.contract_id = ?
                            AND (mf.deactivation_date >= CURDATE() OR mf.deactivation_date IS NULL) AND f.type_id = 82
                        ORDER BY mf.activation_date DESC
                        LIMIT 1
                        ', array($member_id, $contract_id))
                        ->current();
        }

	/**
	 * Return active fee for current date by member and fee type
	 *
	 * @author Michal Kliment
	 * @param numeric $member_id
	 * @param numeric $type_id
	 * @return Database_Result object
	 */
	public function get_active_fee_by_member_type($member_id, $type_id)
	{
		$result = $this->db->query("
				SELECT mf.*
				FROM members_fees mf
				LEFT JOIN fees f ON mf.fee_id = f.id
				WHERE mf.activation_date <= ? AND mf.deactivation_date >=  ?
					AND f.type_id = ? AND mf.member_id = ?
				ORDER BY priority LIMIT 0,1
		", date('Y-m-d'), date('Y-m-d'), $type_id, $member_id);

		return ($result && $result->count()) ? $result->current() : null;
	}

	/**
	 * @param string $date
	 * 
	 * @author Jakub Juracka
	 */
	public function get_all_members_and_types_to_autoinvoicing($date)
	{
		return $this->db->query('
			SELECT DISTINCT m.id as member_id, f.type_id as fee_type_id, MIN(mf.activation_date) as activation_date, MAX(mf.deactivation_date) as deactivation_date
			FROM members_fees mf
			JOIN members m ON m.id = mf.member_id
			JOIN fees f ON f.id = mf.fee_id
			WHERE mf.invoicing = 1 AND mf.invoicing_auto = 1 AND mf.activation_date <= ? AND mf.activation_date <> "0000-00-00"
			GROUP BY member_id, type_id
			ORDER BY m.order_number
		', array($date));
	}

	/**
	 * Returns voip fees to invoice
	 *
	 * @author Jan Dubina
	 * @return Database_Result	object
	 */
	public function get_voip_fees_to_invoice()
	{
		$fee_types = array();

		foreach (Voip_sip_Model::get_providers() as $provider)
		{
			$settings = Voip_Settings::factory($provider);
			$settings->load_data(Settings::get('voip_settings_' . strtolower($provider)));

			if (!empty($settings->fee))
				$fee_types[] = $settings->fee;
		}

		$fee_types_str = implode(',', $fee_types);

		return $this->db->query("
				SELECT mf.*, f.name, f.fee, f.type_id
				FROM members_fees mf
				LEFT JOIN fees f ON mf.fee_id = f.id
				WHERE mf.activation_date <= DATE_SUB(CAST(DATE_FORMAT(NOW() ,'%Y-%m-01') as DATE), INTERVAL 1 DAY)
					AND
						mf.deactivation_date >= CAST(DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL invoicing_period MONTH) ,'%Y-%m-01') as DATE)
					AND
						f.type_id IN ($fee_types_str)
					AND
						 ((MOD(MONTH(DATE_SUB(CURDATE(),INTERVAL 1 MONTH)), invoicing_period) = 0
							AND mf.deactivation_date >= CAST(DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH) ,'%Y-%m-01') as DATE))
						 OR
						 (mf.deactivation_date < CAST(DATE_FORMAT(NOW() ,'%Y-%m-01') as DATE)
							AND mf.deactivation_date > CAST(DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH) ,'%Y-%m-01') as DATE)))
		");
	}

	/**
	 * Returns fees that will expire next month
	 *
	 * @author Jan Dubina
	 * @param array $type_ids
	 * @return Database_Result object
	 */
	public function get_fees_close_to_expiration()
	{
		return $this->db->query("
				SELECT mf.*, f.name AS fee_name, m.name AS member_name
				FROM members_fees mf
				LEFT JOIN fees f ON mf.fee_id = f.id
				LEFT JOIN members m on m.id = mf.member_id
				WHERE mf.invoicing = 1 AND
					(DATE_SUB(LAST_DAY(DATE_ADD(NOW(), INTERVAL 1 MONTH)),
						INTERVAL DAY(LAST_DAY(DATE_ADD(NOW(), INTERVAL 1 MONTH)))-1 DAY)
						<= mf.deactivation_date) AND
					(LAST_DAY(DATE_ADD(NOW(),
							 INTERVAL 1 MONTH)) >= mf.deactivation_date)
				ORDER BY deactivation_date
		");
	}

	/**
	 * Caclulate additional payment for services before membership
	 *
	 * @author Ondřej Fibich
	 * @see Members_Controller#approve_applicant
	 * @param integer $applicant_id	Member ID
	 * @param string $connected_from Y-m-d format
	 * @param string $entrance_date	Y-m-d format
	 * @return double
	 */
	public function calculate_additional_payment_of_applicant($connected_from, $entrance_date)
	{
		if (empty($connected_from) || ($connected_from == '0000-00-00'))
		{
			return 0;
		}

		$fee_model = new Fee_Model();
		$amount = 0;
		$current_year = date('Y', strtotime($entrance_date));
		$current_month = date('m', strtotime($entrance_date));
		$year = date('Y', strtotime($connected_from));
		$month = date('m', strtotime($connected_from));
		$deduct_day = max(1, min(31, Settings::get('deduct_day')));

		// will be payed later in ordinary member fees
		if (date('d', strtotime($entrance_date)) <= $deduct_day)
		{
			if (--$current_month <= 0)
			{
				$current_month = 12;
				$year--;
			}
		}

		// get payment (loop gets default regular member fees)
		while ($year <= $current_year)
		{
			$to_month = ($year == $current_year) ? $current_month : 12;

			while ($month <= $to_month)
			{
				$date = date('Y-m-d', mktime(0, 0, 0, $month, $deduct_day, $year));
				$fee = $fee_model->get_default_fee_by_date_type($date, 'regular member fee');

				if ($fee && $fee->id)
				{
					$amount += $fee->fee;
				}

				$month++;
			}

			$month = 1;
			$year++;
		}

		return $amount;
	}

	/**
	 * Returns all invoicing periods of member fee (tariff)
	 *
	 * @author Michal Kliment
	 * @return array
	 */
	public function get_all_invoicing_periods()
	{
		$invoicing_periods = date::invoicing_periods(
			$this->invoicing_period,
			$this->invoicing_type,
			$this->activation_date,
			$this->deactivation_date
		);

		$invoice_item_model = new Invoice_item_Model();

		$periods = array();
		foreach ($invoicing_periods as $period)
		{
			$period['members_fee_id'] = $this->id;
			$period['members_fee_type'] = $this->fee->type_id;

			$invoice_items = $invoice_item_model
				->get_invoice_items_by_member_fee_and_dates(
					$this->member_id,
					$this->id,
					$period['from'],
					$period['to']
				);

			$period['invoice_ids'] = [];

			foreach($invoice_items as $item)
			{
				if(!in_array($item->invoice_id, $period['invoice_ids']))
				{
					$period['invoice_ids'][] = $item->invoice_id;
				}
			}

			$periods[] = arr::to_object($period);
		}

		return $periods;
	}

	/**
	 * Returns all members fees belongs to given phone group
	 *
	 * @author Michal Kliment
	 * @param integer $phone_group_id
	 * @return MySQL_Iterator
	 */
	public function get_all_members_fees_by_phone_group_id ($phone_group_id)
	{
		return $this->db->query("
			SELECT
				mf.*,
				f.readonly,
				f.name AS fee_name,
				f.type_id AS fee_type_id,
				f.special_type_id
			FROM members_fees mf
			JOIN fees f ON mf.fee_id = f.id
			WHERE mf.phone_group_id = ?
			ORDER BY mf.activation_date
		", array($phone_group_id));
	}

	/**
	 * Returns all members fees by given fee
	 *
	 * @param integer $fee_id
	 * @return MySQL_Iterator
	 */
	public function get_all_members_fees_by_fee_id ($fee_id)
	{
		return $this->db->query("
			SELECT
				mf.*,
				m.name AS member_name,
				IF(
					mf.activation_date <= CURDATE() AND
					mf.deactivation_date >= CURDATE(), 1, 0
				) AS state,
				sc.name AS speed_class_name
			FROM members_fees mf
			JOIN members m ON mf.member_id = m.id
			LEFT JOIN speed_classes sc ON mf.speed_class_id = sc.id
			WHERE mf.fee_id = ?
		", $fee_id);
	}

	public function get_invoicing_period_interval_times($year, $invoicing_period_number)
	{
		$start_month = ($invoicing_period_number - 1) * $this->invoicing_period + 1;
		$end_month = ($invoicing_period_number * $this->invoicing_period);

		$start_time = mktime(0, 0, 0, $start_month, 1, $year);
		$end_time = mktime(0, 0, 0, $end_month, date::days_of_month($end_month, $year), $year);

		$activation_time = strtotime($this->activation_date);
		$deactivation_time = strtotime($this->deactivation_date);

		if ($start_time < $activation_time)
			$start_time = $activation_time;

		if ($start_time > $deactivation_time)
			$start_time = $deactivation_time;

		if ($end_time < $activation_time)
			$end_time = $activation_time;

		if ($end_time > $deactivation_time)
			$end_time = $deactivation_time;

		return array
		(
			'start_time' => $start_time,
			'end_time' => $end_time,
		);
	}

	public function get_invoicing_period_months($year, $invoicing_period_number)
	{
		$months = array();

		$invoicing_period_interval_times = $this->get_invoicing_period_interval_times(
			$year,
			$invoicing_period_number
		);

		$start_month = date(
			'n',
			$invoicing_period_interval_times['start_time']
		);

		$end_month = date(
			'n',
			$invoicing_period_interval_times['end_time']
		);

		for($month = $start_month; $month <= $end_month; $month++)
		{
			$days_count = date::days_of_month($month, $year);

			$months[$month] = array
			(
				'days_count' => $days_count,
				'start_date' => date::create(1, $month, $year),
				'end_date' => date::create($days_count, $month, $year)
			);
		}

		$months[$start_month]['days_count'] -= (date(
			'j',
			$invoicing_period_interval_times['start_time']
		) - 1);

		$months[$end_month]['days_count'] -= (date::days_of_month(
			$end_month,
			$year
		) - date('j', $invoicing_period_interval_times['end_time']));

		$months[$start_month]['start_date'] = date(
			'Y-m-d',
			$invoicing_period_interval_times['start_time']
		);

		$months[$end_month]['end_date'] = date(
			'Y-m-d',
			$invoicing_period_interval_times['end_time']
		);

		return $months;
	}


	public function get_maximal_deactivation_date_by_member_and_fee_type ($member_id, $fee_type_id)
	{
		return $this->db->query("
			SELECT MAX(deactivation_date) AS deactivation_date
			FROM members_fees mf
			JOIN fees f ON mf.fee_id = f.id
			WHERE mf.member_id = ? AND f.type_id = ?
		", array
		(
			$member_id,
			$fee_type_id
		))->current()->deactivation_date;
	}
	
	/**
	* Returns VAT date for given year and period
	*
	* @author Michal Kliment
	*/
	public function get_vat_date($year, $invoicing_period_number)
	{
		$times = $this->get_invoicing_period_interval_times(
			$year,
			$invoicing_period_number
		);
		
		$time = (
			$this->invoicing_type == self::TYPE_FORWARD
		) ? $times['start_time'] : $times['end_time'];
		
		return date('Y-m-d', $time);
	}
}
