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
 * Invoice
 *
 * @package Model
 *
 * @property integer $id
 * @property integer $member_id
 * @property Member_Model $partner
 * @property integer $account_assignment_id
 * @property Account_assignment_Model $account_assignment
 * @property integer $sequence_id
 * @property Sequence_Model $sequence
 * @property integer $rounding_transfer_id
 * @property Transfer_Model $rounding_transfer
 * @property integer $order_id
 * @property Order_Model $order
 * @property integer $issuer_id
 * @property User_Model $issuer
 * @property string $partner_company
 * @property string $partner_name
 * @property string $partner_street
 * @property string $partner_street_number
 * @property string $partner_town
 * @property string $partner_zip_code
 * @property string $partner_country_id
 * @property Country_Model $partner_country
 * @property string $partner_organization_identifier
 * @property string $partner_vat_organization_identifier
 * @property string $partner_phone_number
 * @property string $partner_email
 * @property string $assoc_name
 * @property string $assoc_street
 * @property string $assoc_street_number
 * @property string $assoc_town
 * @property string $assoc_zip_code
 * @property string $assoc_country_id
 * @property Country_Model $assoc_country
 * @property string $assoc_organization_identifier
 * @property string $assoc_vat_organization_identifier
 * @property string $assoc_phone_number
 * @property string $assoc_email
 * @property string $text
 * @property string $invoice_nr
 * @property integer $invoice_type
 * @property integer $rounding_type
 * @property integer $automatically_generated
 * @property integer $status
 * @property integer $payment_method
 * @property string $bank
 * @property string $swift
 * @property string $iban
 * @property string $account_nr
 * @property double $var_sym
 * @property double $con_sym
 * @property double $spec_sym
 * @property date $date_inv
 * @property date $date_due
 * @property date $date_vat
 * @property integer $vat
 * @property double $discount
 * @property double $order_nr
 * @property string $currency
 * @property string $note
 * @property ORM_Iterator $invoice_items
 * @property ORM_Iterator $email_queues
 * @property integer $notification_count
 */
class Invoice_Model extends ORM
{
	protected $belongs_to = array
	(
		'partner' => 'member',
		'partner_country' => 'country',
		'assoc_country' => 'country',
		'sequence' => 'sequence',
		'rounding_transfer' => 'transfer',
		'issuer' => 'user',
		'account_assignment',
		'order'
	);

	protected $has_many = array
	(
		'invoice_items'
	);

	protected $has_and_belongs_to_many = array
	(
		'email_queues'
	);

	/** Type of invoice: issued */
	const TYPE_ISSUED = 1;
	/** Type of invoice: received */
	const TYPE_RECEIVED = 2;

	//constants for invoice status
	const STATUS_CREATED = 1;
	const STATUS_SENT = 2;
	const STATUS_PARTIALLY_PAID = 3;
	const STATUS_PAID = 4;

	//constants for payment method
	const PM_NOT_SPECIFIED = 1;
	const PM_CASH = 2;
	const PM_CARD = 3;
	const PM_TRANSFER = 4;
	const PM_COD = 5;
	const PM_CHEQUE = 6;
	const PM_POSTAL_ORDER = 7;
	const PM_CREDIT = 8;

	//constants for rounding type
	const RT_NONE = 1;
	const RT_MATH2ONE = 2;
	const RT_MATH2HALF = 3;
	const RT_MATH2TENTH = 4;
	const RT_UP2ONE = 5;
	const RT_UP2HALF = 6;
	const RT_UP2TENTH = 7;
	const RT_DOWN2ONE = 8;
	const RT_DOWN2HALF = 9;
	const RT_DOWN2TENTH = 10;

	/**
	* Payment methods of invoice
	*
	* @var array
	*/
	private static $payment_methods = array
	(
		self::PM_NOT_SPECIFIED => 'Not specified',
		self::PM_CASH => 'Cash',
		self::PM_CARD => 'Card',
		self::PM_TRANSFER => 'Transfer',
		self::PM_COD => 'Cash on delivery',
		self::PM_CHEQUE => 'Cheque',
		self::PM_POSTAL_ORDER => 'Postal order',
		self::PM_CREDIT => 'Credit',
	);

	/**
	* Statuses of invoice
	*
	* @var array
	*/
	private static $statuses = array
	(
		self::STATUS_CREATED => 'Created',
		self::STATUS_SENT => 'Sent'
	);

	/**
	* Types of invoice
	*
	* @var array
	*/
	private static $types = array
	(
		self::TYPE_ISSUED		=> 'Issued',
		self::TYPE_RECEIVED		=> 'Received'
	);

	/**
	* Rounding types of invoice
	*
	* @var array
	*/
	private static $rounding_types = array
	(
		self::RT_NONE => 'Nonei',
		self::RT_MATH2ONE => 'Math to one',
		self::RT_MATH2HALF => 'Math to half',
		self::RT_MATH2TENTH => 'Math to tenth',
		self::RT_UP2ONE => 'Up to one',
		self::RT_UP2HALF => 'Up to half',
		self::RT_UP2TENTH => 'Up to tenth',
		self::RT_DOWN2ONE => 'Down to one',
		self::RT_DOWN2HALF => 'Down to half',
		self::RT_DOWN2TENTH => 'Down to tenth',
	);

	/**
	 * Returns payment method in string from integer
	 *
	 * @author Jan Dubina
	 * @param integer|string $method
	 * @return string
	 */
	public static function get_payment_method ($method)
	{
		if (isset(self::$payment_methods[$method]))
			return __(self::$payment_methods[$method]);
		else
			return $method;
	}

	/**
	 * Returns status in string from integer
	 *
	 * @author Jan Dubina
	 * @param integer|string $type
	 * @return string
	 */
	public static function get_status ($status)
	{
		if (isset(self::$statuses[$status]))
			return __(self::$statuses[$status]);
		else
			return $status;
	}

	/**
	 * Returns type in string from integer
	 *
	 * @author Jan Dubina
	 * @param integer|string $type
	 * @return string
	 */
	public static function get_type ($type)
	{
		if (isset(self::$types[$type]))
			return __(self::$types[$type]);
		else
			return $type;
	}

	/**
	 * Returns rounding type in string from integer
	 *
	 * @author Jan Dubina
	 * @param integer|string $type
	 * @return string
	 */
	public static function get_rounding_type ($type)
	{
		if (isset(self::$rounding_types[$type]))
			return __(self::$rounding_types[$type]);
		else
			return $type;
	}

	/**
	 * Return translated payment methods array
	 *
	 * @author Jan Dubina
	 * @return array
	 */
	public static function payment_methods()
	{
		return array_map('__', self::$payment_methods);
	}

	/**
	 * Return translated invoice status array
	 *
	 * @author Jan Dubina
	 * @return array
	 */
	public static function statuses()
	{
		return array_map('__', self::$statuses);
	}

	/**
	 * Return translated invoice type array
	 *
	 * @author Jan Dubina
	 * @return array
	 */
	public static function types()
	{
		return array_map('__', self::$types);
	}

	/**
	 * Return translated rounding type array
	 *
	 * @author Jan Dubina
	 * @return array
	 */
	public static function rounding_types()
	{
		return array_map('__', self::$rounding_types);
	}

	/**
	 * Return translated rounding type array for cash payments
	 *
	 * @author Jan Dubina
	 * @return array
	 */
	public static function rounding_types_cash()
	{
		return array
		(
			self::RT_MATH2ONE => __('Math to one'),
			self::RT_UP2ONE => __('Up to one'),
			self::RT_DOWN2ONE => __('Down to one'),
		);
	}

	/**
	 * Prints object as string
	 *
	 * @author Michal Kliment
	 * @return string
	 */
	public function __toString()
	{
		return __('Invoice') . ' (' . $this->invoice_nr . ')';
	}

	/**
	 * Returns data of invoice, used in sending of invoice
	 *
	 * @author Michal Kliment
	 * @return array Data of invoice
	 */
	public function get_data()
	{
		$total_price_vat = $this->get_total_price_vat();

		$total_payment = self::get_rounded_price(
			$total_price_vat,
			$this->rounding_type
		);

		$member_variable_symbol = ORM::factory('symbol')
			->where(array
			(
				'member_id' => $this->member_id,
				'type' => Symbol_Model::TYPE_VARIABLE
			))
			->find()
			->symbol;

		return array_merge(
			$this->as_array(),
			array
			(
				'member_name' => $this->member->name,
				'account_assignment_name' => $this->account_assignment->name,
				'order_name' => $this->order->name,
				'sequence_name' => $this->sequence->name,
				'partner_country_name' => $this->partner_country->country_name,
				'assoc_country_name' => $this->assoc_country->country_name,
				'invoice_type' => self::get_type($this->invoice_type),
				'rounding_type' => self::get_rounding_type(
					$this->rounding_type
				),
				'status' => self::get_status($this->status),
                                'debt' => $this->debt,
				'payment_method' => self::get_payment_method(
					$this->payment_method
				),
				'date_inv' => date::pretty($this->date_inv),
                                'date_due' => date::pretty($this->date_due),
                                'date_vat' => date::pretty($this->date_vat),
                                'date_pay' => date::pretty($this->date_pay),
				'issuer_name' => $this->issuer->get_full_name(),
				'total_price' => $this->get_total_price(),
				'total_price_vat' => $total_price_vat,
				'total_vat' => $this->get_total_vat(),
				'rounding' => round($total_payment - $total_price_vat, 2),
				'total_payment' => $total_payment,
				'member_variable_symbol' => $member_variable_symbol,
			)
		);
	}

	/**
	 * Returns ORM_Iterator of all invoices
	 *
	 * @author Michal Kliment
	 * @param $limit_from
	 * @param $limit_results
	 * @param $order_by
	 * @param $order_by_direction
	 * @return Mysql_Result
	 */
	public function get_all_invoices(
			$limit_from = NULL, $limit_results = NULL,
			$order_by = NULL, $order_by_direction = NULL,
			$filter_sql = '')
	{
		$where = '';
		$order = '';
		$limit = '';

		if ($filter_sql != '')
		{
			$where = "WHERE $filter_sql";
		}

		if (!is_null($limit_from) && !is_null($limit_results))
		{
			$limit = 'LIMIT ' . intval($limit_from) . ', '. intval($limit_results);
		}

		if (!is_null($order_by) && !is_null($order_by_direction))
		{
			// order by direction check
			if (strtolower($order_by_direction) != 'desc')
			{
				$order_by_direction = 'asc';
			}

			$order = 'ORDER BY ' . $this->db->escape_column($order_by) . ' ' . $order_by_direction;
		}

		// query
		return $this->db->query("
				SELECT *
				FROM
				(
					SELECT iv.id, iv.member_id, partner_company, partner_name, partner_street,
						partner_street_number, partner_town, partner_zip_code,
						co.country_name AS partner_country_name,
						partner_organization_identifier,
						partner_vat_organization_identifier, partner_phone_number,
						partner_email,invoice_nr, invoice_type, account_nr,
						var_sym, con_sym, spec_sym, date_inv, date_due, date_vat, date_pay,
						vat, order_nr, currency, text, note, automatically_generated,
						status, debt, payment_method, discount, rounding_type, notification_count,
						1 AS redirection, 1 AS email, 1 AS sms, COUNT(it.id) AS items_count,
						GROUP_CONCAT(
							DISTINCT it.name ORDER BY it.name SEPARATOR '\n'
						) AS items_count_title,
						ROUND(
							SUM(
								IF(it.vat_included = 1,
									((it.price * it.quantity) / ROUND((vr.vat_rate + 1), 4)),
									it.price * it.quantity)
								) * (1 - discount),
							2) AS price,
						ROUND(
							SUM(
								IF(it.vat_included = 1,
									it.price * it.quantity,
									it.price * it.quantity * (1 + vr.vat_rate))
								)* (1 - discount),
							2) AS price_vat
					FROM invoices iv
					LEFT JOIN invoice_items it ON it.invoice_id = iv.id
					LEFT JOIN vat_rates vr ON it.vat_rate_id = vr.id
					LEFT JOIN countries co ON iv.partner_country_id = co.id
					GROUP BY iv.id
				) iv
				$where
				$order
				$limit
			");
	}




	/**
	 * Returns ORM_Iterator of members invoices except the ones with type issued
	 *
	 * @author Jan Dubina
	 * @param $member_id
	 * @param $limit_from
	 * @param $limit_results
	 * @param $order_by
	 * @param $order_by_direction
	 * @return Mysql_Result
	 */
	public function get_members_sent_invoices(
			$member_id, $limit_from = 0, $limit_results = 50,
			$order_by = 'id', $order_by_direction = 'ASC')
	{
		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}

		// query
		return $this->db->query("
				SELECT iv.id, invoice_nr, date_inv, date_due,
					note, status, COUNT(it.id) AS comments_count, notification_count,
					GROUP_CONCAT(DISTINCT it.name ORDER BY it.name SEPARATOR '\n') AS comments,
					ROUND(
						SUM(
							IF(it.vat_included = 1,
								((it.price * it.quantity) / ROUND((it.vat_rate + 1), 4)),
								it.price * it.quantity)
							) * (1 - discount),
						2) AS price,
					ROUND(
						SUM(
							IF(it.vat_included = 1,
								it.price * it.quantity,
								it.price * it.quantity * (1 + it.vat_rate))
							)* (1 - discount),
						2) AS price_vat
				FROM invoices iv
				LEFT JOIN
				(
					SELECT it.id, it.name, price, quantity, vat_included,
						vr.vat_rate, invoice_id
					FROM invoice_items it
					LEFT JOIN vat_rates vr
					ON vr.id = it.vat_rate_id
				) it ON iv.id = it.invoice_id
				WHERE member_id = ? AND invoice_type = ? AND status <> ?
				GROUP BY iv.id
				ORDER BY " . $this->db->escape_column($order_by) . " $order_by_direction
			", $member_id, self::TYPE_ISSUED, self::STATUS_CREATED);
	}

	/**
	 * Returns ORM_Iterator of members invoices
	 *
	 * @author Jan Dubina
	 * @param $member_id
	 * @param $limit_from
	 * @param $limit_results
	 * @param $order_by
	 * @param $order_by_direction
	 * @return Mysql_Result
	 */
	public function get_members_invoices(
			$member_id, $limit_from = 0, $limit_results = 50,
			$order_by = 'id', $order_by_direction = 'ASC')
	{
		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}

		// query
		return $this->db->query("
				SELECT iv.id, invoice_nr, date_inv, date_due, notification_count,
					note, status, COUNT(it.id) AS comments_count,
					GROUP_CONCAT(DISTINCT it.name ORDER BY it.name SEPARATOR '\n') AS comments,
					ROUND(
						SUM(
							IF(it.vat_included = 1,
								((it.price * it.quantity) / ROUND((it.vat_rate + 1), 4)),
								it.price * it.quantity)
							) * (1 - discount),
						2) AS price,
					ROUND(
						SUM(
							IF(it.vat_included = 1,
								it.price * it.quantity,
								it.price * it.quantity * (1 + it.vat_rate))
							)* (1 - discount),
						2) AS price_vat
				FROM invoices iv
				LEFT JOIN
				(
					SELECT it.id, it.name, price, quantity, vat_included,
						vr.vat_rate, invoice_id
					FROM invoice_items it
					LEFT JOIN vat_rates vr
					ON vr.id = it.vat_rate_id
				) it ON iv.id = it.invoice_id
				WHERE member_id = ?
				GROUP BY iv.id
				ORDER BY " . $this->db->escape_column($order_by) . " $order_by_direction
			", $member_id);
	}

	/**
	 * Returns ORM_Iterator of all invoices
	 *
	 * @author Jan Dubina
	 * @param $filter_sql
	 * @return Mysql_Result
	 */
	public function get_all_invoices_export($filter_sql = '')
	{
		$where = '';

		if ($filter_sql != '')
			$where = "WHERE $filter_sql";

		// query
		return $this->db->query("
				SELECT *
				FROM
				(
					SELECT iv.id, partner_company, partner_name, partner_street,
						partner_street_number, partner_town, partner_zip_code, debt,
						cp.country_name AS partner_country_name,
						cp.country_iso AS partner_country_code,
						cp.country_iso2 AS partner_country_code2,
						partner_organization_identifier,
						partner_vat_organization_identifier, partner_phone_number,
						partner_email, assoc_name, assoc_street,
						assoc_street_number, assoc_town, assoc_zip_code,
						ca.country_name AS assoc_country_name,
						ca.country_iso AS assoc_country_code,
						ca.country_iso2 AS assoc_country_code2,
						assoc_organization_identifier,
						assoc_vat_organization_identifier, assoc_phone_number,
						assoc_email, invoice_nr, invoice_type, account_nr,
						var_sym, con_sym, spec_sym, date_inv, date_due, date_vat,
						vat, order_nr, currency, text, note, automatically_generated,
						status, payment_method, discount, rounding_type,
						COUNT(it.id) AS comments_count,
						GROUP_CONCAT(DISTINCT it.name ORDER BY it.name SEPARATOR '\n') AS comments,
						ROUND(
							SUM(
								IF(it.vat_included = 1,
									((it.price * it.quantity) / ROUND((it.vat_rate + 1), 4)),
									it.price * it.quantity)
								) * (1 - discount),
							2) AS price,
						ROUND(
							SUM(
								IF(it.vat_included = 1,
									it.price * it.quantity,
									it.price * it.quantity * (1 + it.vat_rate))
								)* (1 - discount),
							2) AS price_vat,
						paei.value AS pohoda_accounting,
						poei.value AS pohoda_contract
					FROM invoices iv
					JOIN
					(
						SELECT it.id, it.name, price, quantity, vat_included,
							vr.vat_rate, invoice_id
						FROM invoice_items it
						LEFT JOIN vat_rates vr
						ON vr.id = it.vat_rate_id
					) it ON iv.id = it.invoice_id
					LEFT JOIN countries cp ON iv.partner_country_id = cp.id
					LEFT JOIN countries ca ON iv.assoc_country_id = ca.id
					LEFT JOIN account_assignments_external_ids aai ON iv.account_assignment_id = aai.account_assignment_id
					LEFT JOIN external_ids paei ON aai.external_id_id = paei.id AND paei.type = ?
					LEFT JOIN external_ids_orders oi ON iv.order_id = oi.order_id
					LEFT JOIN external_ids poei ON oi.external_id_id = poei.id AND poei.type = ?
					GROUP BY iv.id
				) iv $where
				ORDER BY iv.id
			", array(External_id_Model::TYPE_POHODA, External_id_Model::TYPE_POHODA));
	}

	/**
	 * Function counts all invoices.
	 *
	 * !!!!!! SECURITY WARNING !!!!!!
	 * Be careful when you using this method, param $filter_sql is unprotected
	 * for SQL injections, security should be made at controller site using
	 * Filter_form class.
	 * !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
	 *
	 * @param string $filter_values
	 * @return integer
	 */
	public function count_all_invoices($filter_sql = "")
	{
		return $this
			->get_all_invoices(NULL, NULL, NULL, NULL, $filter_sql)
			->count();
	}

	/**
	 * Function counts members invoices.
	 *
	 * @param integer $member_id
	 * @return integer
	 */
	public function count_members_invoices($member_id)
	{
		// query
		return $this->db->query("
				SELECT COUNT(*) AS total
				FROM invoices
				WHERE member_id = ? AND status <> ? AND invoice_type = ?
			", $member_id, self::STATUS_CREATED, self::TYPE_ISSUED)
				->current()->total;
	}

	/**
	 * Returns all partner names by given like
	 *
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result
	 */
	public function get_all_names ($like)
	{
		return $this->db->query("
			SELECT DISTINCT partner_name
			FROM invoices
			WHERE partner_name LIKE ".$this->db->escape("%$like%"));
	}

	/**
	 * Returns all streets by given like
	 *
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result
	 */
	public function get_all_streets ($like)
	{
		return $this->db->query("
			SELECT DISTINCT partner_street
			FROM invoices
			WHERE partner_street LIKE ".$this->db->escape("%$like%"));
	}

	/**
	 * Returns all towns by given like
	 *
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result
	 */
	public function get_all_towns ($like)
	{
		return $this->db->query("
			SELECT DISTINCT partner_town
			FROM invoices
			WHERE partner_town LIKE ".$this->db->escape("%$like%"));
	}

	/**
	 * Returns all zip codes by given like
	 *
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result
	 */
	public function get_all_zip_codes ($like)
	{
		return $this->db->query("
			SELECT DISTINCT partner_zip_code
			FROM invoices
			WHERE partner_zip_code LIKE ".$this->db->escape("%$like%"));
	}

	/**
	 * Returns all street numbers by given like
	 *
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result
	 */
	public function get_all_street_numbers ($like)
	{
		return $this->db->query("
			SELECT DISTINCT partner_street_number
			FROM invoices
			WHERE partner_street_number LIKE ".$this->db->escape("%$like%"));
	}

	/**
	 * Returns all countries by given like
	 *
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result
	 */
	public function get_all_countries ($like)
	{
		return $this->db->query("
			SELECT DISTINCT partner_country_name
			FROM invoices i
			LEFT JOIN
			(
				SELECT id, country_name AS partner_country_name
				FROM countries
			) co ON i.partner_country_id = co.id
			WHERE partner_country_name LIKE ".$this->db->escape("%$like%"));
	}

	/**
	 * Returns all organization ids by given like
	 *
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result
	 */
	public function get_all_organization_ids ($like)
	{
		return $this->db->query("
			SELECT DISTINCT organization_identifier
			FROM invoices
			WHERE organization_identifier IS NOT NULL AND organization_identifier LIKE " .
				$this->db->escape("%$like%"));
	}

	/**
	 * Returns all VAT organization ids by given like
	 *
	 * @author Michal Kliment
	 * @param string $like
	 * @return MySQL_Result
	 */
	public function get_all_vat_organization_ids ($like)
	{
		return $this->db->query("
			SELECT DISTINCT vat_organization_identifier
			FROM invoices
			WHERE vat_organization_identifier IS NOT NULL AND vat_organization_identifier LIKE " .
				$this->db->escape("%$like%"));
	}

	/**
	 * Returns all account numbers by given like
	 *
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result
	 */
	public function get_all_account_nrs ($like)
	{
		return $this->db->query("
			SELECT DISTINCT account_nr
			FROM invoices
			WHERE account_nr IS NOT NULL AND account_nr LIKE " .
				$this->db->escape("%$like%"));
	}

	/**
	 * Returns all emails by given like
	 *
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result
	 */
	public function get_all_emails ($like)
	{
		return $this->db->query("
			SELECT DISTINCT email
			FROM invoices
			WHERE email IS NOT NULL AND email LIKE " .
				$this->db->escape("%$like%"));
	}

	/**
	 * Returns all phone numbers by given like
	 *
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result
	 */
	public function get_all_phone_numbers ($like)
	{
		return $this->db->query("
			SELECT DISTINCT phone_number
			FROM invoices
			WHERE phone_number IS NOT NULL AND phone_number LIKE " .
				$this->db->escape("%$like%"),
				array(Contact_Model::TYPE_PHONE));
	}

	/**
	 * Returns all companies by given like
	 *
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result
	 */
	public function get_all_companies ($like)
	{
		return $this->db->query("
			SELECT DISTINCT partner_company
			FROM invoices
			WHERE partner_company LIKE ".$this->db->escape("%$like%"));
	}

	/**
	 * Returns all invoice numbers
	 *
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result
	 */
	public function get_all_invoice_nrs ($like)
	{
		return $this->db->query("
			SELECT invoice_nr
			FROM invoices
			WHERE invoice_nr LIKE ".$this->db->escape("%$like%"));
	}

	/**
	 * Returns total price without VAT of invoice
	 *
	 * @author Michal Kliment
	 * @return integer
	 */
	public function get_total_price()
	{
		$total_price = 0;

		foreach ($this->invoice_items as $invoice_item)
		{
			$total_price += $invoice_item->get_price();
		}

		return $total_price;
	}

	/**
	 * Returns total price with VAT of invoice
	 *
	 * @author Michal Kliment
	 * @return integer
	 */
	public function get_total_price_vat()
	{
		$total_price_vat = 0;

		foreach ($this->invoice_items as $invoice_item)
		{
			$total_price_vat += $invoice_item->get_price_vat();
		}

		return $total_price_vat;
	}

	/**
	 * Returns total VAT of invoice
	 *
	 * @author Michal Kliment
	 * @return integer
	 */
	public function get_total_vat()
	{
		$total_vat = 0;

		foreach ($this->invoice_items as $invoice_item)
		{
			$total_vat += $invoice_item->get_vat();
		}

		return $total_vat;
	}

	/**
	 * Returns all sums of VAT prices of invoice
	 *
	 * @author Jan Dubina, Michal Kliment
	 * @return array
	 */
	public function get_vat_prices()
	{
		$vat_rate_model = new Vat_rate_Model();
		$vat_rates = $vat_rate_model->get_active_vat_rates($this->date_vat);

		$prices = array();

		foreach($vat_rates as $vat_rate)
		{
			$prices[$vat_rate->type] = array
			(
				'vat_rate_perc'	=> $vat_rate->vat_rate_perc,
				'price'			=> 0,
				'vat'			=> 0,
				'price_vat'		=> 0,
			);
		}

		if (!count($this->invoice_items))
			return $prices;

		foreach ($this->invoice_items as $invoice_item)
		{
			$prices[$invoice_item->vat_rate->type]['price'] += $invoice_item->get_price();
			$prices[$invoice_item->vat_rate->type]['price_vat'] += $invoice_item->get_price_vat();
			$prices[$invoice_item->vat_rate->type]['vat'] += $invoice_item->get_vat();
		}

		return $prices;
	}


        public function update_debits($debt, $invoice_nrs)
        {
            return $this->db->query("UPDATE invoices SET debt = ? WHERE IFNULL(debt, 0) != ? AND invoice_nr IN ('" . implode("','", $invoice_nrs) . "')", array($debt, $debt));
        }


        public function update_dates($date, $invoice_nrs)
        {
                return $this->db->query("UPDATE invoices SET date_pay = ? WHERE invoice_nr IN ('" . implode("','", $invoice_nrs) . "')", array($date));
        }


        public function update_statuses($status, $invoice_nrs)
        {
            if(in_array($status, array_keys(self::$statuses)))
            {
                    return $this->db->query("UPDATE invoices SET status = ? WHERE invoice_nr IN ('" . implode("','", $invoice_nrs) . "')", array($status));
            }
        }


        public function increase_count_notif($invoice_nrs)
        {
                return $this->db->query(""
                        . "UPDATE invoices "
                        . "SET notification_count = notification_count+1 "
                        . "WHERE invoice_nr IN ('" . implode("','", $invoice_nrs) . "')");
        }


				/**
				 * Returns all unpaid invoices
				 *
				 * @author Jakub Juracka, Michal Kliment
				 * @return array
				 */
        public function get_all_unpaid_invoices()
        {
						return $this->db->query("
								SELECT
									i.id,
									(i.status = ?) AS notif_new,
									IF(
											DATEDIFF(CURRENT_DATE(), date_due) > ?,
											DATEDIFF(CURRENT_DATE(), date_due),
											0
									) as notif_first,
									IF(
										DATEDIFF(CURRENT_DATE(), date_due) > ?,
										DATEDIFF(CURRENT_DATE(), date_due),
										0
									) as notif_second,
									IF(
										DATEDIFF(CURRENT_DATE(), date_due) > ?,
										DATEDIFF(CURRENT_DATE(), date_due),
										0
									) as notif_third,
									IF(
										DATEDIFF(CURRENT_DATE(), date_due) > ?,
										DATEDIFF(CURRENT_DATE(), date_due),
										0
									) as notif_fourth,
									IF(
										DATEDIFF(CURRENT_DATE(), date_due) > ?,
										DATEDIFF(CURRENT_DATE(), date_due),
										0
									) as notif_last
								FROM invoices i
								WHERE
									(debt > ? OR status = ?) AND
									DATEDIFF(CURRENT_DATE(), date_due) < ?
						",
						array
						(
							Invoice_Model::STATUS_CREATED,
							Settings::get('invoice_notification_first_reminder_days'),
							Settings::get('invoice_notification_second_reminder_days'),
							Settings::get('invoice_notification_third_reminder_days'),
							Settings::get('invoice_notification_fourth_reminder_days'),
							Settings::get('invoice_notification_last_reminder_days'),
							10,
							Invoice_Model::STATUS_CREATED,
							Settings::get('invoice_notification_limit_days'))
						);
        }



	/**
	 * Returns rounded price by given rounding type
	 *
	 * @author Michal Kliment
	 * @param float $price
	 * @param integer $rounding_type
	 * @return float
	 */
	public static function get_rounded_price($price, $rounding_type)
	{
		$rounded_price = round($price, 4);

		switch ($rounding_type)
		{
			case self::RT_MATH2ONE:
				return round($rounded_price);
			case self::RT_MATH2HALF:
				return num::round($rounded_price, 0.5);
			case self::RT_MATH2TENTH:
				return num::round($rounded_price, 0.1);
			case self::RT_UP2ONE:
				return ceil($rounded_price);
			case self::RT_UP2HALF:
				return num::round_up($rounded_price, 0.5);
			case self::RT_UP2TENTH:
				return num::round_up($rounded_price, 0.1);
			case self::RT_DOWN2ONE:
				return floor($rounded_price);
			case self::RT_DOWN2HALF:
				return num::round_down($rounded_price, 0.5);
			case self::RT_DOWN2TENTH:
				return num::round_down($rounded_price, 0.1);
			default:
				return round($rounded_price, 2);
		}
	}
        
         
        /**
	 * Function for resaving files saved in database save to disc
	 *
	 * @author Filip Miskarik
	 * 
	 */
        
        public static function export_all_invoices_to_file()
        {
                $file_model = new File_Model();
                $files = $file_model->get_all_files_for_export();
                
                try
                {
                        $file_model->transaction_start();
                        
                        foreach ($files as $file)
                        {       
                                $invoice_number = substr($file->name, strpos($file->name, 'č. ') + 4, -4);
                                if($invoice_number == NULL){
                                    throw new Exception('Error - Invoice number is null');
                                }
                                
                                $sql_where = 'invoice_nr = ' . $invoice_number;
                                $invoice_model = new Invoice_Model();
                                $invoices = $invoice_model->get_all_invoices(NULL, NULL, NULL, NULL, $sql_where);
                                $invoice_id = 0;
                                
                                foreach($invoices as $invoice)
                                {
                                        $invoice_id = $invoice->id;
                                }
                                
                                $invoice = new Invoice_Model($invoice->id);
                                $directory = '';
                                if (File_Model::check_path($invoice->member->id, 'invoices'))
                                {
                                        $directory = DOCROOT . 'media/upload/members/'.$invoice->member->id.'/invoices/';
                                }
                                else
                                {
                                        status::error('permission denied');
                                        throw new Exception('Permission denied');
                                }
                                
                                $file_data = $file->data;
                       
                                $file_name = $invoice->invoice_nr.'_'.date("Y-m-d_H-i-s").'.pdf';
                      
                                $new_file = fopen($directory.$file_name, 'wb');
                                               
                                fwrite($new_file, $file_data);
                                fclose($new_file);
                                if(file_exists($directory.$file_name))
                                {
                                        $file->path = $directory.$file_name;
                                        echo 'Success on file '.$file->path.'</br>';
                                        $file->data = NULL;
                                }
                                $file->save_throwable();
                        }
                        $file_model->transaction_commit();
                } 
                catch (Exception $ex) 
                {
                        $file_model->transaction_rollback();
                        print_r($ex->getMessage());
                }
        }
}
