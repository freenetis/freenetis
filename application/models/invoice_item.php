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
 * Invoice items
 * 
 * @package Model
 * 
 * @property integer $id
 * @property integer $invoice_id
 * @property Invoice_model $invoice
 * @property integer $members_fee_id
 * @property Members_fee_Model $members_fee
 * @property integer $account_assignment_id
 * @property Account_assignment_Model $account_assignment
 * @property integer $order_id
 * @property Order_Model $order
 * @property date $start_date
 * @property date $start_end
 * @property string $name
 * @property string $code
 * @property double $quantity
 * @property double $author_fee
 * @property double $contractual_increase
 * @property boolean $service
 * @property double $price
 * @property integer $vat_included
 * @property integer $vat_rate_id
 * @property ORM_Iterator $transfers
 * @property Vat_rate_model $vat_rate
 */
class Invoice_item_Model extends ORM
{
	/**
	 * .Type for invoicing of members fee
	 */
	const TYPE_MEMBERS_FEE = 1;
	
	/**
	 * Type for invoicing of phone invoice
	 */
	const TYPE_PHONE_INVOICE = 2;
	
	/**
	 * Type for invoicing of minimal fulfilment
	 */
	const TYPE_MINIMAL_FULFILMENT = 3;

	/**
	 * SQL condition (aliases ii, i) for tariff items of unsent
	 * automatically generated issued invoices, parameters: status,
	 * invoice type, item type
	 */
	const UNSENT_GENERATED_CONDITION = 'i.status = ? AND i.automatically_generated = 1 AND i.invoice_type = ? AND ii.type = ?';
	
    protected $belongs_to = array
	(
		'account_assignment',
		'invoice',
		'order',
		'phone_invoice_user',
		'vat_rate',
	);
	
	protected $has_and_belongs_to_many = array
	(
		'invoice_items_transfers' => 'transfers',
		'phone_invoice_users'
	);
	
	/**
	 * Returns types
	 * 
	 * @author Michal Kliment
	 * @return array
	 */
	public static function get_types()
	{
		return array_map('__', self::$types);
	}

	/**
	 * Gets items of invoice
	 *
	 * @param integer $invoice_id
	 * @return Mysql_Result
	 */
	public function get_items_of_invoice(
		$invoice_id,
		$order_by = NULL,
		$order_by_direction = NULL
	)
	{
		$order = "";
		
		if ($order_by && $order_by_direction)
		{
			$order = "ORDER BY $order_by $order_by_direction";
		}
		
		return $this->db->query("
				SELECT id, invoice_id, name, code, quantity, vat_rate_perc,
					author_fee, contractual_increase, service,
					price, vat_included,  total_vat, currency, type,
					ROUND(
							IF(vat_included = 1, 
								(price * quantity - total_vat),
								price * quantity)
							, 2) AS total_price, 
					ROUND(
							IF(vat_included = 1,
								price * quantity, 
								price * quantity + total_vat)
							, 2) AS total_price_vat
				FROM
				(
					SELECT it.id, invoice_id, it.name, code, quantity, author_fee, 
					contractual_increase, service, price, vat_included, 
					vat_rate_perc, vat_rate, vr.type, currency, 
						ROUND(
								IF(vat_included = 1, 
									(price * quantity * ROUND(vat_rate / (vat_rate + 1), 4)),
									price * quantity * vat_rate)
								, 2) AS total_vat
					FROM invoice_items it
					LEFT JOIN vat_rates vr
					ON vr.id = it.vat_rate_id
					LEFT JOIN
					(
						SELECT id, currency
						FROM invoices io
					) iv
					ON iv.id = it.invoice_id
					WHERE invoice_id = ?
				) ii
				$order
		", $invoice_id);
	}
	
	/**
	 * Gets items of invoice
	 *
	 * @param integer $invoice_id
	 * @return Mysql_Result
	 */
	public function get_items_of_invoice_export($invoice_id)
	{
		return $this->db->query("
				SELECT it.id, invoice_id, it.name, code, quantity, author_fee, 
					contractual_increase, service, price, vat_included, 
					vr.vat_rate_perc, vr.vat_rate, vr.type, i.currency,
					paei.value AS pohoda_accounting,
					poei.value AS pohoda_contract
				FROM invoice_items it
				JOIN invoices i ON i.id = it.invoice_id
				LEFT JOIN vat_rates vr ON vr.id = it.vat_rate_id
				LEFT JOIN account_assignments_external_ids aai ON it.account_assignment_id = aai.account_assignment_id
				LEFT JOIN external_ids paei ON aai.external_id_id = paei.id AND paei.type = ?
				LEFT JOIN external_ids_orders oi ON it.order_id = oi.order_id
				LEFT JOIN external_ids poei ON oi.external_id_id = poei.id AND poei.type = ?
				WHERE invoice_id = ?
		", array
		(
			External_id_Model::TYPE_POHODA,
			External_id_Model::TYPE_POHODA,
			$invoice_id
		));
	}
	
	/**
	 * Returns unit price of item without VAT
	 * 
	 * @author Michal Kliment
	 * @return integer
	 */
	public function get_unit_price()
	{
		return money::get_price(
			$this->price, 
			$this->vat_included, 
			$this->vat_rate->vat_rate,
			$this->invoice->discount
		);
	}
	
	/**
	 * Returns final price of item without VAT
	 * 
	 * @author Michal Kliment
	 * @return integer
	 */
	public function get_price()
	{
		return money::get_price(
			$this->price * $this->quantity, 
			$this->vat_included, 
			$this->vat_rate->vat_rate,
			$this->invoice->discount
		);
	}
	
	/**
	 * Returns final price of item with VAT
	 * 
	 * @author Michal Kliment
	 * @return integer
	 */
	public function get_price_vat()
	{
		return money::get_price_with_vat(
			$this->price * $this->quantity, 
			$this->vat_included, 
			$this->vat_rate->vat_rate,
			$this->invoice->discount
		);
	}
	
	/**
	 * Returns final VAT of item
	 * 
	 * @author Michal Kliment
	 * @return integer
	 */
	public function get_vat()
	{
		return money::get_vat(
			$this->price * $this->quantity,
			$this->vat_included, 
			$this->vat_rate->vat_rate,
			$this->invoice->discount
		);
	}
	
	/**
	 * Returns SQL condition (alias i for invoices) for given member
	 * or members
	 *
	 * @param integer|array|NULL $member_id NULL for all members
	 * @return string
	 */
	private static function members_condition($member_id)
	{
		if ($member_id === NULL)
		{
			return '';
		}

		$ids = array_map('intval', (array) $member_id);

		return count($ids) ? 'AND i.member_id IN (' . implode(',', $ids) . ')' : 'AND 0';
	}

	/**
	 * Returns end dates of the last invoiced tariff items of members
	 * by fee types
	 *
	 * @param integer|array $member_id Only for this member (or members),
	 *                                 NULL for all members
	 * @return array Member ID => fee type ID => Y-m-d
	 */
	public function get_last_invoiced_dates($member_id = NULL)
	{
		$where = self::members_condition($member_id);

		$result = $this->db->query("
			SELECT i.member_id, ii.fee_type_id, MAX(ii.end_date) AS end_date
			FROM invoice_items ii
			JOIN invoices i ON ii.invoice_id = i.id
			WHERE
				i.invoice_type = ?
				AND ii.type = ?
				$where
			GROUP BY i.member_id, ii.fee_type_id
		", array
		(
			Invoice_Model::TYPE_ISSUED,
			self::TYPE_MEMBERS_FEE
		));

		$dates = array();

		foreach ($result as $row)
		{
			$dates[$row->member_id][$row->fee_type_id] = $row->end_date;
		}

		return $dates;
	}

	/**
	 * Returns tariff items starting on given date or later of unsent
	 * automatically generated invoices (they are generated again
	 * by recalculation of invoices)
	 *
	 * @param string $from_date Y-m-d
	 * @param integer|array $member_id Only for this member (or members),
	 *                                 NULL for all members
	 * @return array Member ID => list of items (id, invoice_id, fee_type_id)
	 */
	public function get_unsent_members_fee_items($from_date, $member_id = NULL)
	{
		$where = self::members_condition($member_id);

		$result = $this->db->query("
			SELECT ii.id, ii.invoice_id, ii.fee_type_id, i.member_id
			FROM invoice_items ii
			JOIN invoices i ON ii.invoice_id = i.id
			WHERE
				" . self::UNSENT_GENERATED_CONDITION . "
				AND ii.start_date >= ?
				$where
			ORDER BY ii.id
		", array
		(
			Invoice_Model::STATUS_CREATED,
			Invoice_Model::TYPE_ISSUED,
			self::TYPE_MEMBERS_FEE,
			$from_date
		));

		$items = array();

		foreach ($result as $row)
		{
			$items[$row->member_id][] = $row;
		}

		return $items;
	}

	/**
	 * Returns all invoice items belong to given members fee and date of invoice in given interval
	 * 
	 * @author Michal Kliment
	 * @param integer $members_fee_id
	 * @param string $from_date
	 * @param string $to_date
	 * @return MySQL_Result object
	 */
	public function get_invoice_items_by_member_fee_type_and_dates($member_id, $fee_type_id, $from_date, $to_date)
	{
		return $this->db->query("
			SELECT ii.*, i.status AS invoice_status
			FROM invoice_items ii
			JOIN invoices i ON ii.invoice_id = i.id
			WHERE i.member_id = ? AND ii.fee_type_id = ? AND ii.start_date >= ? AND ii.end_date <= ?
		", array($member_id, $fee_type_id, $from_date, $to_date));
	}
	
	/**
	 * Cache of invoiced tariff items used by get_invoiced_price():
	 * member ID => fee type ID => list of (start day, end day, price),
	 * NULL if cache is not loaded
	 *
	 * @var array|NULL
	 */
	private static $invoiced_items_cache = NULL;

	/**
	 * First date covered by cache of invoiced tariff items
	 *
	 * @var string|NULL
	 */
	private static $invoiced_items_cache_from = NULL;

	/**
	 * Members (ID => index) whose invoiced items are cached, NULL for all
	 *
	 * @var array|NULL
	 */
	private static $invoiced_items_cache_member_ids = NULL;

	/**
	 * Loads all invoiced tariff items which end on given date or later
	 * to the cache, get_invoiced_price() then does not need to query
	 * database for intervals starting on this date or later. Cache has to be
	 * cleared by clear_invoiced_items_cache() before any invoice item is
	 * changed.
	 *
	 * @param string $from_date Y-m-d
	 * @param integer|array $member_id Load only items of this member or
	 *                                 members (and use cache only for them)
	 * @param boolean $exclude_unsent Exclude items starting on given date
	 *                                or later of unsent automatically
	 *                                generated invoices (see
	 *                                get_unsent_members_fee_items())
	 */
	public function load_invoiced_items_cache($from_date, $member_id = NULL, $exclude_unsent = FALSE)
	{
		$where = self::members_condition($member_id);
		$params = array(self::TYPE_MEMBERS_FEE, $from_date);

		if ($exclude_unsent)
		{
			$where .= ' AND NOT (' . self::UNSENT_GENERATED_CONDITION . ' AND ii.start_date >= ?)';
			$params = array_merge($params, array
			(
				Invoice_Model::STATUS_CREATED,
				Invoice_Model::TYPE_ISSUED,
				self::TYPE_MEMBERS_FEE,
				$from_date
			));
		}

		$items = $this->db->query("
			SELECT i.member_id, ii.fee_type_id, ii.start_date, ii.end_date, ii.price
			FROM invoice_items ii
			JOIN invoices i ON ii.invoice_id = i.id
			WHERE ii.type = ? AND ii.start_date IS NOT NULL AND ii.end_date >= ?
				$where
			ORDER BY ii.id
		", $params);

		$cache = array();

		foreach ($items as $item)
		{
			$cache[$item->member_id][(int) $item->fee_type_id][] = array
			(
				self::day_number($item->start_date),
				self::day_number($item->end_date),
				(double) $item->price
			);
		}

		self::$invoiced_items_cache = $cache;
		self::$invoiced_items_cache_from = $from_date;
		self::$invoiced_items_cache_member_ids = ($member_id === NULL) ?
				NULL : array_flip(array_map('intval', (array) $member_id));
	}

	/**
	 * Clears cache of invoiced tariff items
	 */
	public static function clear_invoiced_items_cache()
	{
		self::$invoiced_items_cache = NULL;
		self::$invoiced_items_cache_from = NULL;
		self::$invoiced_items_cache_member_ids = NULL;
	}

	/**
	 * Returns number of day since Unix epoch of given date
	 *
	 * @param string $date Y-m-d
	 * @return integer
	 */
	private static function day_number($date)
	{
		static $cache = array();

		if (!isset($cache[$date]))
		{
			$parts = explode('-', $date);

			$cache[$date] = (int) round(gmmktime(0, 0, 0, $parts[1], $parts[2], $parts[0]) / 86400);
		}

		return $cache[$date];
	}

	/**
	 * Rounds number to 2 decimal places in the same way as MySQL ROUND()
	 * of double (rint(), i.e. halves to even)
	 *
	 * @param double $value
	 * @return double
	 */
	private static function mysql_round2($value)
	{
		$value = $value * 100;
		$floor = floor($value);
		$diff = $value - $floor;

		if ($diff > 0.5 || ($diff == 0.5 && fmod($floor, 2) != 0))
		{
			$floor += 1;
		}

		return $floor / 100;
	}

	/**
	 * Returns already invoiced price of tariffs of given fee type of member
	 * in given interval (items partially overlapping the interval are
	 * counted proportionally by days)
	 *
	 * @param integer $member_id
	 * @param integer $fee_type_id
	 * @param string $start_date Y-m-d
	 * @param string $end_date Y-m-d
	 * @return double|string|NULL
	 */
	public function get_invoiced_price ($member_id, $fee_type_id, $start_date, $end_date)
	{
		if (self::$invoiced_items_cache !== NULL &&
			$start_date >= self::$invoiced_items_cache_from &&
			(self::$invoiced_items_cache_member_ids === NULL ||
			isset(self::$invoiced_items_cache_member_ids[(int) $member_id])))
		{
			return self::get_cached_invoiced_price(
				$member_id, $fee_type_id, $start_date, $end_date
			);
		}

		$result = $this->db->query("
			SELECT
			SUM(
				ROUND(
					(
						DATEDIFF(
							LEAST(
								ii.end_date,
								?
							),
							GREATEST(
								ii.start_date,
								?
							)
						) + 1
					)
					/
					(
						DATEDIFF(
							ii.end_date,
							ii.start_date
						) + 1
					)
					* ii.price,
					2
				)
			) AS invoiced_price
			FROM invoice_items ii
			JOIN invoices i ON ii.invoice_id = i.id
			WHERE
				i.member_id = ?
				AND ii.type = ?
				AND ii.start_date <= ?
				AND ii.end_date >= ?
				AND ii.fee_type_id = ?
		", array
		(
			$end_date,
			$start_date,
			$member_id,
			Invoice_item_Model::TYPE_MEMBERS_FEE,
			$end_date,
			$start_date,
			$fee_type_id
		));
		
		return $result->current()->invoiced_price;
	}

	/**
	 * Same as get_invoiced_price() but computed from cache, the result
	 * matches the SQL computation (DECIMAL division truncated to 9 decimal places,
	 * ROUND() of double, sum formatted to 2 decimal places)
	 *
	 * @param integer $member_id
	 * @param integer $fee_type_id
	 * @param string $start_date Y-m-d
	 * @param string $end_date Y-m-d
	 * @return double|NULL NULL if nothing has been invoiced
	 */
	private static function get_cached_invoiced_price($member_id, $fee_type_id, $start_date, $end_date)
	{
		if (!isset(self::$invoiced_items_cache[$member_id][(int) $fee_type_id]))
		{
			return NULL;
		}

		$start = self::day_number($start_date);
		$end = self::day_number($end_date);

		$sum = NULL;

		foreach (self::$invoiced_items_cache[$member_id][(int) $fee_type_id] as $item)
		{
			if ($item[0] > $end || $item[1] < $start)
			{
				continue;
			}

			$days = min($item[1], $end) - max($item[0], $start) + 1;
			$item_days = $item[1] - $item[0] + 1;

			// MySQL divides DECIMALs with 9 decimal places (truncated),
			// integer arithmetic gives exactly the same result
			if ($days == $item_days)
			{
				$ratio = 1;
			}
			else
			{
				$scaled = $days * 1000000000;
				$ratio = (($scaled - $scaled % $item_days) / $item_days) / 1000000000;
			}

			$sum += self::mysql_round2($ratio * $item[2]);
		}

		// SUM() of ROUND() results is DOUBLE(19,2) in MySQL, it is passed
		// to PHP formatted to 2 decimal places
		return ($sum === NULL) ? NULL : round($sum, 2);
	}
}
