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
	 * Returns end date of the last invoiced tariff item of given member
	 * and fee type
	 *
	 * @param integer $member_id
	 * @param integer $fee_type_id
	 * @return string|NULL Y-m-d
	 */
	public function get_last_invoiced_date($member_id, $fee_type_id)
	{
		$result = $this->db->query("
			SELECT MAX(ii.end_date) AS end_date
			FROM invoice_items ii
			JOIN invoices i ON ii.invoice_id = i.id
			WHERE
				i.member_id = ?
				AND i.invoice_type = ?
				AND ii.type = ?
				AND ii.fee_type_id = ?
		", array
		(
			$member_id,
			Invoice_Model::TYPE_ISSUED,
			self::TYPE_MEMBERS_FEE,
			$fee_type_id
		));

		return $result->current() ? $result->current()->end_date : NULL;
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
	
	public function get_invoiced_price ($member_id, $fee_type_id, $start_date, $end_date)
	{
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
}
