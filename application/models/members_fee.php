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
 * @property integer $member_id
 * @property Member_Model $member
 * @property integer $contract_id
 * @property Contract_Model $contract
 * @property integer $account_assignment_id
 * @property Account_assignment_Model $account_assignment
 * @property integer $oku_code
 * @property integer $order_id
 * @property Order_Model $order
 * @property integer $speed_class_id
 * @property Speed_class_Model $speed_class
 * @property integer $phone_group_id
 * @property Phone_group_Model $phone_group
 * @property string $activation_date
 * @property string $deactivation_date
 * @property double $amount
 * @property double $discount_amount
 * @property string $discount_end_date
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
 * @property string $data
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
		'order',
		'phone_group',
		'speed_class',
		'cto_connection_type'
	);

	protected $has_many = array
	(
		'membership_interrupts'
	);

	/** Type of invoicing: Forward */
	const TYPE_FORWARD = 1;
	/** Type of invoicing: Backward */
	const TYPE_BACKWARD = 2;

	/** State of activation: Past */
	const ACTIVATION_STATE_PAST = 1;
	/** State of activation: Present */
	const ACTIVATION_STATE_PRESENT = 2;
	/** State of activation: Future */
	const ACTIVATION_STATE_FUTURE = 3;

	/**
	* Invoicing periods array
	*
	* @var array
	*/
	private static $invoicing_periods = array
	(
		1 => 'monthly',
		3 => 'quarterly',
		6 => 'half yearly',
		12 => 'yearly',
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
	 * Activation states arary
	 * 
	 * @var array
	 */
	private static $activation_states = array
	(
		self::ACTIVATION_STATE_PAST => 'past',
		self::ACTIVATION_STATE_PRESENT => 'present',
		self::ACTIVATION_STATE_FUTURE => 'future',
	);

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
	 * Returns array with translated activation states
	 *
	 * @author Michal Kliment
	 * @return array
	 */
	public static function get_activation_states()
	{
		return array_map('__', self::$activation_states);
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
		if ($this->is_internet())
		{
			return vsprintf(
				"%s (%s, %s, %s, %d %s)",
				array
				(
					$this->fee->name,
					$this->fee->type->value,
					$this->fee->cto_connection_type->short_name,
					$this->fee->speed_class->name,
					$this->amount,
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
					$this->fee->name,
					$this->amount,
					Settings::get('currency')
				)
			);
		}
	}
	
	public function is_internet()
	{
		return in_array(
			$this->fee->type_id,
			explode(';', Settings::get('fee_types_internet'))
		);
	}

	/**
	 * Test whether tariff is infinity
	 * 
	 * @author Michal Kliment
	 */
	public function is_infinity()
	{
		return date::is_infinity($this->deactivation_date);
	}

	/**
	 * Test whether tariff has time-limited discount
	 *
	 * @return boolean
	 */
	public function has_discount()
	{
		return !empty($this->discount_end_date) &&
			$this->discount_end_date != '0000-00-00';
	}

	/**
	 * Calculates last day of discount which starts on given activation date
	 * and lasts given count of months (e.g. 2026-01-01 + 3 months = 2026-03-31,
	 * 2026-01-15 + 3 months = 2026-04-14)
	 *
	 * @param string $activation_date Y-m-d
	 * @param integer $months
	 * @return string Y-m-d
	 */
	public static function calculate_discount_end_date($activation_date, $months)
	{
		// last day before activation, discount ends on its "monthly anniversary"
		$time = strtotime($activation_date) - date::DAY_SECONDS / 2;

		$day = (int) date('j', $time);
		$month = (int) date('n', $time) + (int) $months;
		$year = (int) date('Y', $time);

		$year += (int) floor(($month - 1) / 12);
		$month = (($month - 1) % 12) + 1;

		$days_of_month = date::days_of_month($month, $year);

		// the day before activation is the last day of month => end of month
		if ($day == date('t', $time) || $day > $days_of_month)
		{
			$day = $days_of_month;
		}

		return sprintf('%04d-%02d-%02d', $year, $month, $day);
	}

	/**
	 * Returns price of tariff for part of month from $start_date to $end_date
	 * (both inclusive, within one month). Time-limited discount is taken
	 * into account.
	 *
	 * @param integer $month
	 * @param integer $year
	 * @param integer $days_count Count of days from start date to end date
	 * @param string $start_date Y-m-d
	 * @param string $end_date Y-m-d
	 * @return double
	 */
	public function get_price_for_days($month, $year, $days_count, $start_date, $end_date)
	{
		$days_of_month = date::days_of_month($month, $year);

		if (!$this->has_discount() || $start_date > $this->discount_end_date)
		{
			return round($days_count / $days_of_month * $this->amount, 2);
		}

		$discount_end_date = min($end_date, $this->discount_end_date);

		$discount_days = (int) round(
			(strtotime($discount_end_date) - strtotime($start_date)) /
			date::DAY_SECONDS
		) + 1;

		$discount_days = max(0, min($days_count, $discount_days));

		return round(
			($discount_days * $this->discount_amount +
			($days_count - $discount_days) * $this->amount) / $days_of_month, 2
		);
	}

	/**
	 * Generates/returns OKU code
	 * 
	 * @author Jakub Juracka
	 */
	public function get_oku_code($force_create = false)
	{
		if($this->oku_code && !$force_create)
		{
			return $this->oku_code;
		}

		$f = new Fee_Model($this->fee_id);

		if(!$this->member_id || !$f->id)
		{
			return null;
		}
		return oku::generate($this->member_id, $f->type_id);
	}

	/**
	 * Returns members fees with given OKU code
	 */

	/**
	 * Fills missing OKU codes
	 * 
	 * @author Jakub Juracka
	 */
	public function fill_missing_oku_codes($member_id)
	{
		$m = new Member_Model($member_id);

		if(!$m->id)
		{
			return null;
		}

		$mfs = $this->db->query('
			SELECT *
			FROM members_fees
			WHERE member_id = ? AND oku_code IS NULL
		', array($m->id));

		foreach($mfs as $mf)
		{
			$mf = new Members_fee_Model($mf->id);

			$mf->oku_code = $mf->get_oku_code();
			$mf->save_throwable();
		}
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
					IF(
						deactivation_date < CURDATE(),
						?,
						IF(activation_date > CURDATE(), ?, ?)
					) AS activation_state
				FROM members_fees mf
				JOIN members m ON mf.member_id = m.id
				JOIN fees f ON mf.fee_id = f.id
			) mf
			$where
			$order
			$limit
		", array
		(
			self::ACTIVATION_STATE_PAST,
			self::ACTIVATION_STATE_FUTURE,
			self::ACTIVATION_STATE_PRESENT,
		));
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
	public function get_all_invoicing_member_fees($start_date, $end_date, $filter_sql = '')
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
					IFNULL(m.organization_identifier, '') AS organization_identifier,
					ap.town_id,
					f.cto_connection_type_id,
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
				) sc ON f.speed_class_id = sc.id
			) mf
			WHERE mf.invoicing = 1 AND mf.amount > 0 AND mf.deactivation_date >= ? AND mf.activation_date <= ? $where
		", array($start_date, $end_date));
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
	public function get_all_fees_by_member($member_id, $states)
	{
		return $this->db->query("
			SELECT *
			FROM
			(
				SELECT 
					mf.id,
					mf.amount,
					mf.discount_amount,
					mf.discount_end_date,
					IF(activation_date <= CURDATE() AND deactivation_date >= CURDATE(), 1, 0) AS state,
					IF(
						deactivation_date < CURDATE(),
						?,
						IF(activation_date > CURDATE(), ?, ?)
					) AS activation_state,
					mf.contract_id,
					f.type_id AS type,
					f.name,
					mf.activation_date,
					mf.deactivation_date,
					mf.invoicing,
					mf.invoicing_auto,
					mf.invoicing_period,
					mf.invoicing_type,
					mf.oku_code
				FROM members_fees mf
				JOIN fees f ON mf.fee_id = f.id
				WHERE member_id = ?
			) mf
			WHERE activation_state IN (". implode(',', $states) .")
			ORDER BY activation_date DESC
		", array
		(
			self::ACTIVATION_STATE_PAST,
			self::ACTIVATION_STATE_FUTURE,
			self::ACTIVATION_STATE_PRESENT,
			$member_id
		));
	}

	/**
	 * Returns all members_fees belonging to contract - including amendment related ones
	 *
	 * @author Jakub Juračka
	 * @param numeric $member_id
	 * @return Mysql_Result object
	 */
	public function get_all_fees_by_contract($contract_id, $states)
	{
		return $this->db->query("
			SELECT *
			FROM
			(
				SELECT 
					mf.id,
					mf.amount,
					IF(activation_date <= CURDATE() AND deactivation_date >= CURDATE(), 1, 0) AS state,
					IF(
						deactivation_date < CURDATE(),
						?,
						IF(activation_date > CURDATE(), ?, ?)
					) AS activation_state,
					mf.contract_id,
					f.type_id AS type,
					f.name,
					mf.activation_date,
					mf.deactivation_date,
					mf.invoicing,
					mf.invoicing_auto,
					mf.invoicing_period,
					mf.invoicing_type,
					mf.oku_code
				FROM members_fees mf
				JOIN fees f ON mf.fee_id = f.id
				WHERE contract_id IN (
					SELECT id FROM contracts WHERE id = ? OR contract_id = ?
				)
			) mf
			WHERE activation_state IN (". implode(',', $states) .")
			ORDER BY activation_date DESC
		", array
		(
			self::ACTIVATION_STATE_PAST,
			self::ACTIVATION_STATE_FUTURE,
			self::ACTIVATION_STATE_PRESENT,
			$contract_id,
			$contract_id,
		));
	}

	/**
	 * Return active fee detail for contract export
	 *
	 * @author Jakub Juračka
	 * @param numeric $member_id
	 * @param numeric $contract_id
	 * @return Database_Result object
	 */
        public function get_active_fee_to_contract($member_id, $contract_id, $oku_code)
        {
			return $this->db->query('
					SELECT mf.*, sc.d_ceil as download_max, sc.u_ceil as upload_max, sc.d_normal as download_normal,
						sc.u_normal as upload_normal, sc.u_rate as upload_min, sc.d_rate as download_min,
						f.id as tarif_id,  f.name as tarif, c.start_date, c.duration
					FROM members_fees mf
					JOIN fees f ON mf.fee_id = f.id
					LEFT JOIN speed_classes sc ON sc.id = f.speed_class_id
					JOIN contracts as c ON c.id = mf.contract_id
					WHERE mf.member_id = ? AND mf.contract_id = ? AND mf.oku_code LIKE ?
						AND (mf.deactivation_date >= CURDATE() OR mf.deactivation_date IS NULL)
					ORDER BY mf.activation_date DESC
					LIMIT 1
					', array($member_id, $contract_id, $oku_code))
					->current();
        }

	/**
	 * Return active fee detail for contract export
	 *
	 * @author Jakub Juračka
	 * @param numeric $member_id
	 * @param numeric $contract_id
	 * @return Database_Result object
	 */
        public function get_fee_to_contract($member_id, $contract_id, $oku_code)
        {
			return $this->db->query('
					SELECT mf.*, sc.d_ceil as download_max, sc.u_ceil as upload_max, sc.d_normal as download_normal,
						sc.u_normal as upload_normal, sc.u_rate as upload_min, sc.d_rate as download_min,
						f.id as tarif_id,  f.name as tarif, c.start_date, c.end_date, c.duration,
						ct.short_name AS cto_connection_type
					FROM members_fees mf
					JOIN fees f ON mf.fee_id = f.id
					LEFT JOIN speed_classes sc ON sc.id = f.speed_class_id
					JOIN contracts as c ON c.id = mf.contract_id
					LEFT JOIN cto_connection_types ct ON ct.id = f.cto_connection_type_id
					WHERE mf.member_id = ? AND mf.contract_id = ? AND mf.oku_code LIKE ?
					ORDER BY mf.activation_date DESC
					LIMIT 1
					', array($member_id, $contract_id, $oku_code))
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
	public function get_all_invoicing_periods($from_date = NULL, $to_date = NULL)
	{
		$invoicing_periods = date::invoicing_periods(
			$this->invoicing_period,
			$this->invoicing_type,
			$this->activation_date,
			$this->deactivation_date,
			$from_date,
			$to_date
		);

		$invoice_item_model = new Invoice_item_Model();

		$periods = array();
		foreach ($invoicing_periods as $period)
		{
			$period['members_fee_id'] = $this->id;

			$invoice_items = $invoice_item_model
				->get_invoice_items_by_member_fee_type_and_dates(
					$this->member_id,
					$this->fee->type_id,
					$period['from'],
					$period['to']
				);

			$period['invoice_id'] = NULL;

			// invoice exists
			if ($invoice_items->count())
			{
				$period['invoice_id'] = $invoice_items->current()->invoice_id;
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
			JOIN fees f ON mf.fee_id = f.id
			JOIN members m ON mf.member_id = m.id
			LEFT JOIN speed_classes sc ON f.speed_class_id = sc.id
			WHERE f.id = ?
		", $fee_id);
	}

	public function get_invoicing_period_interval_times($year, $invoicing_period_number)
	{
		$start_month = ($invoicing_period_number - 1) * $this->invoicing_period + 1;
		$end_month = ($invoicing_period_number * $this->invoicing_period);

		$start_time = mktime(0, 0, 0, $start_month, 1, $year);
		$end_time = mktime(0, 0, 0, $end_month, date::days_of_month($end_month, $year), $year);

		// strtotime() is slow and it is called for each invoicing period
		static $times = array();

		if (!isset($times[$this->activation_date]))
			$times[$this->activation_date] = strtotime($this->activation_date);

		if (!isset($times[$this->deactivation_date]))
			$times[$this->deactivation_date] = strtotime($this->deactivation_date);

		$activation_time = $times[$this->activation_date];
		$deactivation_time = $times[$this->deactivation_date];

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
