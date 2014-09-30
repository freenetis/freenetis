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
 * @property integer $fee_id
 * @property integer $account_id
 * @property Account_model $account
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
    protected $belongs_to = array('invoice', 'account', 'vat_rate');
	protected $has_and_belongs_to_many = array('invoice_items_transfers' => 'transfers');

	/**
	 * Gets items of invoice
	 *
	 * @param integer $invoice_id
	 * @return Mysql_Result
	 */
	public function get_items_of_invoice($invoice_id)
	{
		return $this->db->query("
				SELECT id, invoice_id, fee_id, name, code, quantity, vat_rate_perc,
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
					vat_rate_perc, vat_rate, vr.type, currency, fee_id, 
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
					vr.vat_rate_perc, vr.vat_rate, vr.type, pohoda
				FROM invoice_items it
				LEFT JOIN vat_rates vr
				ON vr.id = it.vat_rate_id
				LEFT JOIN account_external_ids e
				ON e.account_id = it.account_id
				WHERE invoice_id = ?
		", $invoice_id);
	}
}
